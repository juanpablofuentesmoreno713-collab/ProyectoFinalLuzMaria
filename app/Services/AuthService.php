<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Request;
use App\Core\SessionManager;
use App\DAO\LoginAttemptDAO;
use App\DAO\UserDAO;
use App\DTO\AuthenticationResult;
use App\Exceptions\ValidationException;
use App\Security\CsrfTokenManager;
use App\Security\PasswordPolicy;
use DateTimeImmutable;

final class AuthService
{
    private static ?string $dummyHash = null;

    /** @var array<string, mixed>|null */
    private ?array $resolvedUser = null;
    private bool $userResolved = false;

    public function __construct(
        private readonly UserDAO $userDAO,
        private readonly LoginAttemptDAO $loginAttemptDAO,
        private readonly AuditService $auditService,
        private readonly SessionManager $session,
        private readonly CsrfTokenManager $csrf,
        private readonly PasswordPolicy $passwordPolicy,
        private readonly Database $database,
        private readonly Config $config
    ) {
    }

    public function attempt(string $email, string $password, Request $request): AuthenticationResult
    {
        $email = strtolower(trim($email));
        $now = new DateTimeImmutable();
        $windowMinutes = max(1, (int) $this->config->get('security.login_window_minutes', 15));
        $windowSeconds = $windowMinutes * 60;
        $cutoff = $now->modify("-{$windowMinutes} minutes");
        $summary = $this->loginAttemptDAO->recentFailureSummary($email, $request->ip(), $cutoff);
        $maxEmailAttempts = max(1, (int) $this->config->get('security.login_max_attempts_email', 5));
        $maxIpAttempts = max($maxEmailAttempts, (int) $this->config->get('security.login_max_attempts_ip', 20));

        if ($summary['email_count'] >= $maxEmailAttempts || $summary['ip_count'] >= $maxIpAttempts) {
            $retryAfter = $this->retryAfter($summary['latest_at'], $windowSeconds, $now);
            $this->auditService->record(
                null,
                'autenticacion',
                'login_bloqueado',
                'usuarios',
                null,
                'Intento de acceso bloqueado por límite de intentos.',
                ['email_hash' => hash('sha256', $email), 'retry_after_seconds' => $retryAfter],
                $request
            );

            return AuthenticationResult::throttled($retryAfter);
        }

        $validEmail = filter_var($email, FILTER_VALIDATE_EMAIL) !== false && strlen($email) <= 190;
        $maximumPasswordLength = max(32, (int) $this->config->get('security.password_max_length', 128));
        $validPasswordInput = strlen($password) <= $maximumPasswordLength;
        $user = $validEmail ? $this->userDAO->findByEmail($email) : null;
        $hash = is_array($user) ? (string) $user['password_hash'] : $this->dummyHash();
        // Incluso una entrada inválida ejecuta una verificación de hash para reducir diferencias de tiempo.
        $validPassword = password_verify($validPasswordInput ? $password : '', $hash)
            && $validPasswordInput;
        $active = is_array($user) && (bool) $user['activo'];

        if (!$validEmail || !$validPassword || !$active) {
            $this->loginAttemptDAO->record($email, $request->ip(), $request->userAgent(), false);
            $newEmailCount = $summary['email_count'] + 1;
            $newIpCount = $summary['ip_count'] + 1;
            $reason = !$validEmail || $user === null
                ? 'cuenta_no_encontrada'
                : (!$active ? 'cuenta_inactiva' : 'password_incorrecto');

            $this->auditService->record(
                isset($user['id']) ? (int) $user['id'] : null,
                'autenticacion',
                'login_fallido',
                'usuarios',
                $user['id'] ?? null,
                'Intento de inicio de sesión no válido.',
                ['email_hash' => hash('sha256', $email), 'reason' => $reason],
                $request
            );

            if ($newEmailCount >= $maxEmailAttempts || $newIpCount >= $maxIpAttempts) {
                return AuthenticationResult::throttled($windowSeconds);
            }

            return AuthenticationResult::failure();
        }

        $userId = (int) $user['id'];

        if ($this->passwordPolicy->needsRehash($hash)) {
            $this->userDAO->rehashPassword($userId, $this->passwordPolicy->hash($password));
        }

        $this->loginAttemptDAO->clearFailuresForEmail($email);
        $this->loginAttemptDAO->record($email, $request->ip(), $request->userAgent(), true);
        $this->userDAO->updateLastAccess($userId);
        $profile = $this->userDAO->findAccessProfileById($userId);

        if ($profile === null || !(bool) $profile['activo']) {
            return AuthenticationResult::failure();
        }

        $this->session->authenticate($profile);
        $this->csrf->rotate();
        $this->resolvedUser = $profile;
        $this->userResolved = true;

        $this->auditService->record(
            $userId,
            'autenticacion',
            'login_exitoso',
            'usuarios',
            $userId,
            'Inicio de sesión correcto.',
            ['roles' => $profile['roles']],
            $request
        );

        return AuthenticationResult::success($profile);
    }

    public function logout(Request $request): void
    {
        $user = $this->session->user();
        $userId = isset($user['id']) ? (int) $user['id'] : null;

        if ($userId !== null) {
            $this->auditService->record(
                $userId,
                'autenticacion',
                'logout',
                'usuarios',
                $userId,
                'El usuario cerró su sesión.',
                [],
                $request
            );
        }

        $this->session->logout();
        $this->csrf->rotate();
        $this->resolvedUser = null;
        $this->userResolved = true;
    }

    /** @return array<string, mixed>|null */
    public function currentUser(bool $refresh = false): ?array
    {
        if (!$refresh && $this->userResolved) {
            return $this->resolvedUser;
        }

        $sessionUser = $this->session->user();

        if (!is_array($sessionUser) || !isset($sessionUser['id'])) {
            $this->resolvedUser = null;
            $this->userResolved = true;

            return null;
        }

        if (!$refresh) {
            $this->resolvedUser = $sessionUser;
            $this->userResolved = true;

            return $sessionUser;
        }

        $profile = $this->userDAO->findAccessProfileById((int) $sessionUser['id']);

        if ($profile === null || !(bool) $profile['activo']) {
            $this->session->logout();
            $this->csrf->rotate();
            $this->resolvedUser = null;
            $this->userResolved = true;

            return null;
        }

        $this->session->updateAuthenticatedUser($profile);
        $this->resolvedUser = $profile;
        $this->userResolved = true;

        return $profile;
    }

    public function check(string $permission): bool
    {
        $user = $this->currentUser();
        $permissions = is_array($user['permissions'] ?? null) ? $user['permissions'] : [];

        return in_array($permission, $permissions, true);
    }

    public function refreshCurrentUser(): ?array
    {
        $this->userResolved = false;

        return $this->currentUser(true);
    }

    public function changePassword(
        int $userId,
        string $currentPassword,
        string $newPassword,
        string $confirmation,
        Request $request
    ): void {
        $errors = [];
        $user = $this->userDAO->findById($userId);

        if ($user === null || !(bool) $user['activo']) {
            throw new ValidationException(['current_password' => ['La cuenta ya no está disponible.']]);
        }

        if (!password_verify($currentPassword, (string) $user['password_hash'])) {
            $errors['current_password'][] = 'La contraseña actual no es correcta.';
        }

        if (!hash_equals($newPassword, $confirmation)) {
            $errors['password_confirmation'][] = 'La confirmación no coincide.';
        }

        foreach ($this->passwordPolicy->validate($newPassword, (string) $user['email'], (string) $user['nombre']) as $error) {
            $errors['password'][] = $error;
        }

        if (password_verify($newPassword, (string) $user['password_hash'])) {
            $errors['password'][] = 'La nueva contraseña debe ser diferente de la actual.';
        }

        if ($errors !== []) {
            $this->auditService->record(
                $userId,
                'autenticacion',
                'cambio_password_fallido',
                'usuarios',
                $userId,
                'No se completó el cambio de contraseña.',
                [],
                $request
            );
            throw new ValidationException($errors);
        }

        $this->database->transaction(function (\PDO $pdo) use ($userId, $newPassword, $request): void {
            $this->userDAO->updatePassword($userId, $this->passwordPolicy->hash($newPassword), $pdo);
            $this->auditService->record(
                $userId,
                'autenticacion',
                'password_actualizado',
                'usuarios',
                $userId,
                'El usuario actualizó su contraseña desde el perfil.',
                [],
                $request,
                $pdo,
                true
            );
        });

        $this->session->regenerate();
        $this->csrf->rotate();
        $this->refreshCurrentUser();
    }

    private function dummyHash(): string
    {
        if (self::$dummyHash === null) {
            $hash = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);
            self::$dummyHash = is_string($hash) ? $hash : '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        }

        return self::$dummyHash;
    }

    private function retryAfter(?string $latestAt, int $windowSeconds, DateTimeImmutable $now): int
    {
        if ($latestAt === null) {
            return $windowSeconds;
        }

        try {
            $latest = new DateTimeImmutable($latestAt);

            return max(1, ($latest->getTimestamp() + $windowSeconds) - $now->getTimestamp());
        } catch (\Throwable) {
            return $windowSeconds;
        }
    }
}
