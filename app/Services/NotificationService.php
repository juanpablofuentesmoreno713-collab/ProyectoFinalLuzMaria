<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Request;
use App\Mail\MailMessage;
use App\Services\Mail\MailerInterface;
use DateTimeImmutable;

final class NotificationService
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly Config $config
    ) {
    }

    /** @param array<string, mixed> $user */
    public function sendPasswordResetLink(array $user, string $link, DateTimeImmutable $expiresAt): void
    {
        $name = (string) ($user['nombre'] ?? 'Usuario');
        $minutes = max(1, (int) $this->config->get('mail.password_reset_ttl_minutes', 30));
        $html = $this->layout(
            'Recuperación de contraseña',
            sprintf(
                '<p>Hola, <strong>%s</strong>.</p><p>Se solicitó restablecer la contraseña de tu cuenta SIGIMO.</p>'
                . '<p><a href="%s" style="display:inline-block;padding:12px 18px;background:#0d6efd;color:#fff;text-decoration:none;border-radius:6px">Restablecer contraseña</a></p>'
                . '<p>El enlace vence en %d minutos, aproximadamente a las %s.</p>'
                . '<p>Si no realizaste esta solicitud, ignora este mensaje. Tu contraseña actual continuará vigente.</p>',
                $this->e($name),
                $this->e($link),
                $minutes,
                $this->e($expiresAt->format('d/m/Y H:i T'))
            )
        );
        $text = "Hola, {$name}.\n\nRestablece tu contraseña desde: {$link}\n"
            . "El enlace vence en {$minutes} minutos.\n\nSi no solicitaste el cambio, ignora este mensaje.";

        $this->mailer->send(new MailMessage(
            (string) $user['email'],
            $name,
            'Restablece tu contraseña de SIGIMO',
            $html,
            $text,
            ['X-SIGIMO-Notification' => 'password-reset-requested']
        ));
    }

    /** @param array<string, mixed> $user */
    public function sendPasswordChangeConfirmation(array $user, string $link, DateTimeImmutable $expiresAt): void
    {
        $name = (string) ($user['nombre'] ?? 'Usuario');
        $minutes = max(1, (int) $this->config->get('mail.password_change_ttl_minutes', 20));
        $html = $this->layout(
            'Confirma el cambio de contraseña',
            sprintf(
                '<p>Hola, <strong>%s</strong>.</p><p>Recibimos una solicitud autenticada para cambiar tu contraseña.</p>'
                . '<p><a href="%s" style="display:inline-block;padding:12px 18px;background:#198754;color:#fff;text-decoration:none;border-radius:6px">Confirmar cambio</a></p>'
                . '<p>El enlace vence en %d minutos, aproximadamente a las %s.</p>'
                . '<p>Si no reconoces la solicitud, no abras el enlace y comunícate con el administrador.</p>',
                $this->e($name),
                $this->e($link),
                $minutes,
                $this->e($expiresAt->format('d/m/Y H:i T'))
            )
        );
        $text = "Hola, {$name}.\n\nConfirma el cambio de contraseña desde: {$link}\n"
            . "El enlace vence en {$minutes} minutos.\n\nSi no reconoces la solicitud, ignórala y reporta el evento.";

        $this->mailer->send(new MailMessage(
            (string) $user['email'],
            $name,
            'Confirma tu cambio de contraseña en SIGIMO',
            $html,
            $text,
            ['X-SIGIMO-Notification' => 'password-change-confirmation']
        ));
    }

    /** @param array<string, mixed> $user */
    public function sendPasswordChanged(array $user, Request $request, string $origin): void
    {
        $name = (string) ($user['nombre'] ?? 'Usuario');
        $when = date('d/m/Y H:i T');
        $html = $this->layout(
            'Tu contraseña fue actualizada',
            sprintf(
                '<p>Hola, <strong>%s</strong>.</p><p>La contraseña de tu cuenta SIGIMO fue actualizada correctamente.</p>'
                . '<ul><li>Fecha: %s</li><li>Origen: %s</li><li>Dirección IP: %s</li></ul>'
                . '<p>Las sesiones anteriores quedaron invalidadas. Si no realizaste esta acción, contacta inmediatamente al administrador.</p>',
                $this->e($name),
                $this->e($when),
                $this->e($origin),
                $this->e($request->ip())
            )
        );
        $text = "Hola, {$name}.\n\nTu contraseña fue actualizada el {$when}.\n"
            . "Origen: {$origin}. IP: {$request->ip()}.\n"
            . "Las sesiones anteriores quedaron invalidadas. Si no reconoces la acción, contacta al administrador.";

        $this->mailer->send(new MailMessage(
            (string) $user['email'],
            $name,
            'La contraseña de tu cuenta SIGIMO cambió',
            $html,
            $text,
            ['X-SIGIMO-Notification' => 'password-changed']
        ));
    }

    private function layout(string $title, string $content): string
    {
        $appName = $this->e((string) $this->config->get('app.name', 'SIGIMO'));

        return '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>' . $this->e($title) . '</title></head><body style="margin:0;background:#f5f7fb;font-family:Arial,sans-serif;color:#212529">'
            . '<div style="max-width:640px;margin:24px auto;background:#fff;border:1px solid #dee2e6;border-radius:10px;overflow:hidden">'
            . '<div style="padding:20px 24px;background:#212529;color:#fff"><strong>' . $appName . '</strong></div>'
            . '<div style="padding:24px"><h1 style="font-size:22px;margin-top:0">' . $this->e($title) . '</h1>' . $content
            . '<hr style="border:0;border-top:1px solid #dee2e6;margin:24px 0"><p style="font-size:12px;color:#6c757d">Este mensaje fue generado automáticamente. No respondas con contraseñas ni códigos.</p></div></div></body></html>';
    }

    private function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
