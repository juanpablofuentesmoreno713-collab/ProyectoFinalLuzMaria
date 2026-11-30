<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Request;
use App\Core\SessionManager;
use App\DAO\PasswordTokenDAO;
use App\DAO\UserDAO;
use App\Exceptions\ConflictException;
use App\Exceptions\MailDeliveryException;
use App\Exceptions\ValidationException;
use App\Helpers\Logger;
use App\Helpers\Url;
use App\Security\CsrfTokenManager;
use App\Security\PasswordPolicy;
use App\Security\TokenHasher;
use DateTimeImmutable;
use PDO;
use Throwable;

/**
 * Orquesta recuperación, confirmación y actualización segura de contraseñas.
 */
final class PasswordService
{
    public const TYPE_RECOVERY = 'RECUPERACION';
    public const TYPE_CHANGE_CONFIRMATION = 'CAMBIO_CONFIRMACION';

    public function __construct(
        private readonly UserDAO $userDAO,
        private readonly PasswordTokenDAO $tokenDAO,
        private readonly PasswordPolicy $passwordPolicy,
        private readonly TokenHasher $tokenHasher,
        private readonly NotificationService $notifications,
        private readonly AuditService $auditService,
        private readonly Database $database,
        private readonly Config $config,
        private readonly Url $url,
        private readonly SessionManager $session,
        private readonly CsrfTokenManager $csrf,
        private readonly Logger $logger
    ) {
    }

    /**
     * Responde de forma indistinguible aunque el correo no exista, esté
     * inactivo, haya alcanzado el límite o falle el transporte.
     */
    public function requestRecovery(string $email, Request $request): void
    {
        $email = strtolower(trim($email));
        $validEmail = filter_var($email, FILTER_VALIDATE_EMAIL) !== false && strlen($email) <= 190;
        $user = $validEmail ? $this->userDAO->findByEmail($email) : null;
        $userId = is_array($user) ? (int) $user['id'] : null;
        $allowed = $this->recordAndCheckRequest($email, self::TYPE_RECOVERY, $userId, $request);

        $this->auditService->record(
            $userId,
            'autenticacion',
            'recuperacion_solicitada',
            'usuarios',
            $userId,
            'Se recibió una solicitud de recuperación de contraseña.',
            ['email_hash' => hash('sha256', $email), 'accepted_for_delivery' => $allowed && is_array($user)],
            $request
        );

        if (!$allowed || !is_array($user) || !(bool) $user['activo']) {
            return;
        }

        $rawToken = $this->tokenHasher->generate();
        $tokenHash = $this->tokenHasher->hash($rawToken);
        $ttl = max(5, (int) $this->config->get('mail.password_reset_ttl_minutes', 30));
        $expiresAt = new DateTimeImmutable("+{$ttl} minutes");

        $this->database->transaction(function (PDO $pdo) use ($userId, $tokenHash, $expiresAt, $request): void {
            $this->tokenDAO->revokeActiveForUser($userId, self::TYPE_RECOVERY, $pdo);
            $this->tokenDAO->create(
                $userId,
                self::TYPE_RECOVERY,
                $tokenHash,
                null,
                $expiresAt,
                $request->ip(),
                $request->userAgent(),
                $pdo
            );
        });

        $link = $this->url->absolute('/restablecer-password?token=' . rawurlencode($rawToken));

        try {
            $this->notifications->sendPasswordResetLink($user, $link, $expiresAt);
            $this->auditService->record(
                $userId,
                'correo',
                'recuperacion_enviada',
                'usuarios',
                $userId,
                'Se entregó la notificación de recuperación al transporte configurado.',
                ['transport' => (string) $this->config->get('mail.transport', 'log')],
                $request
            );
        } catch (MailDeliveryException $exception) {
            $this->tokenDAO->revokeByHash($tokenHash);
            $this->auditService->record(
                $userId,
                'correo',
                'recuperacion_envio_fallido',
                'usuarios',
                $userId,
                'No fue posible entregar la notificación de recuperación.',
                ['transport' => (string) $this->config->get('mail.transport', 'log')],
                $request
            );
            $this->logger->error('Falló el correo de recuperación; el token fue revocado.', [
                'user_id' => $userId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    public function requestAuthenticatedChange(
        int $userId,
        string $currentPassword,
        string $newPassword,
        string $confirmation,
        Request $request
    ): void {
        $user = $this->userDAO->findById($userId);

        if ($user === null || !(bool) $user['activo']) {
            throw new ValidationException(['current_password' => ['La cuenta ya no está disponible.']]);
        }

        $errors = $this->validateNewPassword($user, $currentPassword, $newPassword, $confirmation, true);

        if ($errors !== []) {
            $this->auditService->record(
                $userId,
                'autenticacion',
                'cambio_password_solicitud_fallida',
                'usuarios',
                $userId,
                'La solicitud autenticada de cambio de contraseña no pasó las validaciones.',
                [],
                $request
            );
            throw new ValidationException($errors);
        }

        if (!$this->recordAndCheckRequest((string) $user['email'], self::TYPE_CHANGE_CONFIRMATION, $userId, $request)) {
            throw new ConflictException(
                'Se alcanzó temporalmente el límite de solicitudes. Intenta de nuevo más tarde.'
            );
        }

        $rawToken = $this->tokenHasher->generate();
        $tokenHash = $this->tokenHasher->hash($rawToken);
        $pendingHash = $this->passwordPolicy->hash($newPassword);
        $ttl = max(5, (int) $this->config->get('mail.password_change_ttl_minutes', 20));
        $expiresAt = new DateTimeImmutable("+{$ttl} minutes");

        $this->database->transaction(function (PDO $pdo) use (
            $userId,
            $tokenHash,
            $pendingHash,
            $expiresAt,
            $request
        ): void {
            $this->tokenDAO->revokeActiveForUser($userId, self::TYPE_CHANGE_CONFIRMATION, $pdo);
            $this->tokenDAO->create(
                $userId,
                self::TYPE_CHANGE_CONFIRMATION,
                $tokenHash,
                $pendingHash,
                $expiresAt,
                $request->ip(),
                $request->userAgent(),
                $pdo
            );
        });

        $link = $this->url->absolute('/confirmar-cambio-password?token=' . rawurlencode($rawToken));

        try {
            $this->notifications->sendPasswordChangeConfirmation($user, $link, $expiresAt);
        } catch (MailDeliveryException $exception) {
            $this->tokenDAO->revokeByHash($tokenHash);
            $this->auditService->record(
                $userId,
                'correo',
                'confirmacion_password_envio_fallido',
                'usuarios',
                $userId,
                'No fue posible entregar el correo de confirmación del cambio.',
                [],
                $request
            );

            throw new ConflictException(
                'No fue posible enviar el correo de confirmación. Inténtalo nuevamente o contacta al administrador.'
            );
        }

        $this->auditService->record(
            $userId,
            'autenticacion',
            'cambio_password_confirmacion_solicitada',
            'usuarios',
            $userId,
            'Se envió un enlace de un solo uso para confirmar el cambio de contraseña.',
            ['expires_at' => $expiresAt->format(DATE_ATOM)],
            $request
        );
    }

    public function isTokenValid(string $token, string $type): bool
    {
        if (!$this->tokenHasher->isWellFormed($token) || !$this->validType($type)) {
            return false;
        }

        try {
            $record = $this->tokenDAO->findActiveByHash($this->tokenHasher->hash($token), $type);
        } catch (Throwable) {
            return false;
        }

        if ($record === null || !(bool) $record['activo']) {
            return false;
        }

        return $type !== self::TYPE_CHANGE_CONFIRMATION
            || is_string($record['password_hash_pendiente'])
            && $record['password_hash_pendiente'] !== '';
    }

    public function resetPassword(
        string $token,
        string $newPassword,
        string $confirmation,
        Request $request
    ): void {
        $record = $this->activeTokenOrFail($token, self::TYPE_RECOVERY);
        $user = [
            'id' => (int) $record['usuario_id'],
            'nombre' => (string) $record['nombre'],
            'email' => (string) $record['email'],
            'password_hash' => (string) $record['password_hash'],
            'activo' => (bool) $record['activo'],
        ];
        $errors = $this->validateNewPassword($user, '', $newPassword, $confirmation, false);

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $tokenHash = $this->tokenHasher->hash($token);
        $updatedUser = $this->consumeAndUpdate(
            $tokenHash,
            self::TYPE_RECOVERY,
            $this->passwordPolicy->hash($newPassword),
            $request,
            'recuperacion_password_completada'
        );

        $this->invalidateCurrentSession();
        $this->sendChangedNotificationSafely($updatedUser, $request, 'Recuperación por correo');
    }

    public function confirmAuthenticatedChange(string $token, Request $request): void
    {
        $this->activeTokenOrFail($token, self::TYPE_CHANGE_CONFIRMATION);

        $updatedUser = $this->consumeAndUpdate(
            $this->tokenHasher->hash($token),
            self::TYPE_CHANGE_CONFIRMATION,
            '',
            $request,
            'cambio_password_confirmado'
        );

        $this->invalidateCurrentSession();
        $this->sendChangedNotificationSafely($updatedUser, $request, 'Confirmación desde el perfil');
    }

    /** @return array<string, mixed> */
    private function activeTokenOrFail(string $token, string $type): array
    {
        if (!$this->tokenHasher->isWellFormed($token)) {
            throw $this->invalidTokenException();
        }

        $record = $this->tokenDAO->findActiveByHash($this->tokenHasher->hash($token), $type);

        if ($record === null || !(bool) $record['activo']) {
            throw $this->invalidTokenException();
        }

        return $record;
    }

    /** @return array<string, mixed> */
    private function consumeAndUpdate(
        string $tokenHash,
        string $type,
        string $passwordHash,
        Request $request,
        string $auditAction
    ): array {
        return $this->database->transaction(function (PDO $pdo) use (
            $tokenHash,
            $type,
            $passwordHash,
            $request,
            $auditAction
        ): array {
            $token = $this->tokenDAO->findForUpdate($tokenHash, $type, $pdo);

            if (!$this->usableLockedToken($token)) {
                throw $this->invalidTokenException();
            }

            $userId = (int) $token['usuario_id'];
            $user = $this->userDAO->findByIdForUpdate($userId, $pdo);

            if ($user === null || !(bool) $user['activo']) {
                throw $this->invalidTokenException();
            }

            $effectivePasswordHash = $type === self::TYPE_CHANGE_CONFIRMATION
                ? (string) ($token['password_hash_pendiente'] ?? '')
                : $passwordHash;

            if ($effectivePasswordHash === '') {
                throw $this->invalidTokenException();
            }

            $this->userDAO->updatePassword($userId, $effectivePasswordHash, $pdo);
            $this->tokenDAO->markUsed((int) $token['id'], $pdo);
            $this->tokenDAO->revokeOtherTokens($userId, (int) $token['id'], $pdo);
            $this->auditService->record(
                $userId,
                'autenticacion',
                $auditAction,
                'usuarios',
                $userId,
                'La contraseña se actualizó mediante un token de un solo uso.',
                ['token_type' => $type],
                $request,
                $pdo,
                true
            );

            return [
                'id' => $userId,
                'nombre' => (string) $user['nombre'],
                'email' => (string) $user['email'],
            ];
        });
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, list<string>>
     */
    private function validateNewPassword(
        array $user,
        string $currentPassword,
        string $newPassword,
        string $confirmation,
        bool $requireCurrent
    ): array {
        $errors = [];

        if ($requireCurrent && !password_verify($currentPassword, (string) $user['password_hash'])) {
            $errors['current_password'][] = 'La contraseña actual no es correcta.';
        }

        if (!hash_equals($newPassword, $confirmation)) {
            $errors['password_confirmation'][] = 'La confirmación no coincide.';
        }

        foreach ($this->passwordPolicy->validate(
            $newPassword,
            (string) $user['email'],
            (string) $user['nombre']
        ) as $error) {
            $errors['password'][] = $error;
        }

        if (password_verify($newPassword, (string) $user['password_hash'])) {
            $errors['password'][] = 'La nueva contraseña debe ser diferente de la actual.';
        }

        return $errors;
    }

    private function recordAndCheckRequest(
        string $email,
        string $type,
        ?int $userId,
        Request $request
    ): bool {
        $emailHash = hash('sha256', strtolower(trim($email)));
        $window = max(1, (int) $this->config->get('security.password_request_window_minutes', 15));
        $summary = $this->tokenDAO->requestSummary(
            $emailHash,
            $request->ip(),
            $type,
            new DateTimeImmutable("-{$window} minutes")
        );
        $this->tokenDAO->recordRequest($emailHash, $request->ip(), $type, $userId, $request->userAgent());
        $maxEmail = max(1, (int) $this->config->get('security.password_request_max_email', 3));
        $maxIp = max($maxEmail, (int) $this->config->get('security.password_request_max_ip', 10));

        return $summary['email_count'] < $maxEmail && $summary['ip_count'] < $maxIp;
    }

    /** @param array<string, mixed>|null $token */
    private function usableLockedToken(?array $token): bool
    {
        if ($token === null || $token['usado_at'] !== null || $token['revocado_at'] !== null) {
            return false;
        }

        try {
            return new DateTimeImmutable((string) $token['expira_at']) > new DateTimeImmutable();
        } catch (Throwable) {
            return false;
        }
    }

    /** @param array<string, mixed> $user */
    private function sendChangedNotificationSafely(array $user, Request $request, string $origin): void
    {
        try {
            $this->notifications->sendPasswordChanged($user, $request, $origin);
        } catch (MailDeliveryException $exception) {
            $this->logger->error('La contraseña cambió, pero la notificación final no pudo entregarse.', [
                'user_id' => $user['id'] ?? null,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
            $this->auditService->record(
                isset($user['id']) ? (int) $user['id'] : null,
                'correo',
                'notificacion_password_fallida',
                'usuarios',
                $user['id'] ?? null,
                'La contraseña cambió, pero falló la notificación posterior.',
                [],
                $request
            );
        }
    }

    private function invalidateCurrentSession(): void
    {
        if ($this->session->isAuthenticated()) {
            $this->session->logout();
        }

        $this->csrf->rotate();
    }

    private function invalidTokenException(): ValidationException
    {
        return new ValidationException(
            ['token' => ['El enlace no es válido, ya fue utilizado o expiró.']],
            'El enlace de contraseña no está disponible.'
        );
    }

    private function validType(string $type): bool
    {
        return in_array($type, [self::TYPE_RECOVERY, self::TYPE_CHANGE_CONFIRMATION], true);
    }
}
