<?php

declare(strict_types=1);

namespace App\Services\Mail;

use App\Core\Config;
use App\Exceptions\MailDeliveryException;
use App\Helpers\Logger;
use App\Mail\MailMessage;

/**
 * Transporte de desarrollo: conserva cada mensaje como .eml en storage/mail
 * sin conectarse a un proveedor externo.
 */
final class LogMailer implements MailerInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly Logger $logger
    ) {
    }

    public function send(MailMessage $message): void
    {
        $fromAddress = trim((string) $this->config->get('mail.from_address', 'noreply@example.test'));

        if (filter_var($message->toAddress, FILTER_VALIDATE_EMAIL) === false) {
            throw new MailDeliveryException('La dirección destinataria no es válida.');
        }

        if (filter_var($fromAddress, FILTER_VALIDATE_EMAIL) === false) {
            throw new MailDeliveryException('La dirección remitente no es válida.');
        }

        $path = (string) $this->config->get('mail.log_path', 'storage/mail');
        $basePath = dirname(__DIR__, 3);

        if (!str_starts_with($path, '/') && !preg_match('/^[A-Za-z]:[\\\\\/]/', $path)) {
            $path = $basePath . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        }

        if (!is_dir($path) && !mkdir($path, 0775, true) && !is_dir($path)) {
            throw new MailDeliveryException('No fue posible crear el directorio local de correo.');
        }

        $safeRecipient = preg_replace('/[^a-z0-9._-]+/i', '-', strtolower($message->toAddress)) ?: 'destinatario';
        $filename = sprintf(
            '%s-%s-%s.eml',
            date('Ymd-His'),
            trim($safeRecipient, '-'),
            bin2hex(random_bytes(6))
        );
        $target = rtrim($path, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
        $boundary = 'sigimo_' . bin2hex(random_bytes(12));
        $headers = [
            'Date: ' . date(DATE_RFC2822),
            sprintf(
                'To: %s <%s>',
                $this->encodeHeader($message->toName),
                $this->sanitizeHeader($message->toAddress)
            ),
            sprintf(
                'From: %s <%s>',
                $this->encodeHeader((string) $this->config->get('mail.from_name', 'SIGIMO')),
                $this->sanitizeHeader($fromAddress)
            ),
            'Subject: ' . $this->encodeHeader($message->subject),
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            'X-SIGIMO-Transport: log',
        ];

        foreach ($message->headers as $name => $value) {
            $safeName = preg_replace('/[^A-Za-z0-9-]/', '', $this->sanitizeHeader($name)) ?? '';

            if ($safeName !== '') {
                $headers[] = $safeName . ': ' . $this->sanitizeHeader($value);
            }
        }

        $body = [
            '--' . $boundary,
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            rtrim(chunk_split(base64_encode($message->textBody))),
            '--' . $boundary,
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
            '',
            rtrim(chunk_split(base64_encode($message->htmlBody))),
            '--' . $boundary . '--',
            '',
        ];
        $content = implode("\r\n", $headers) . "\r\n\r\n" . implode("\r\n", $body);
        $written = @file_put_contents($target, $content, LOCK_EX);

        if ($written === false) {
            $this->logger->error('No se pudo guardar el correo de desarrollo.', [
                'target' => $target,
            ]);
            throw new MailDeliveryException('No fue posible guardar el mensaje de desarrollo.');
        }

        $this->logger->info('Correo almacenado mediante transporte local.', [
            'recipient_hash' => hash('sha256', strtolower($message->toAddress)),
            'subject' => $message->subject,
            'file' => $filename,
        ]);
    }

    private function sanitizeHeader(string $value): string
    {
        return trim(str_replace(["\r", "\n"], '', $value));
    }

    private function encodeHeader(string $value): string
    {
        $value = $this->sanitizeHeader($value);

        if ($value === '' || preg_match('/[^\x20-\x7E]/', $value) !== 1) {
            return $value;
        }

        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }
}
