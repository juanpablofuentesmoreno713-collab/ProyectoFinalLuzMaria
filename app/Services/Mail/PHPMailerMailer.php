<?php

declare(strict_types=1);

namespace App\Services\Mail;

use App\Core\Config;
use App\Exceptions\MailDeliveryException;
use App\Helpers\Logger;
use App\Mail\MailMessage;
use PHPMailer\PHPMailer\PHPMailer;
use Throwable;

/**
 * Transporte SMTP basado en PHPMailer.
 */
final class PHPMailerMailer implements MailerInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly Logger $logger
    ) {
    }

    public function send(MailMessage $message): void
    {
        $mailer = new PHPMailer(true);

        try {
            $mailer->isSMTP();
            $mailer->Host = (string) $this->config->get('mail.host', '');
            $mailer->Port = (int) $this->config->get('mail.port', 587);
            $mailer->SMTPAuth = (bool) $this->config->get('mail.auth', true);
            $mailer->Username = (string) $this->config->get('mail.username', '');
            $mailer->Password = (string) $this->config->get('mail.password', '');
            $mailer->Timeout = max(1, (int) $this->config->get('mail.timeout_seconds', 15));
            $mailer->SMTPDebug = max(0, (int) $this->config->get('mail.debug_level', 0));
            $mailer->Debugoutput = function (string $line, int $level): void {
                $this->logger->debug('Traza del cliente SMTP.', [
                    'smtp_level' => $level,
                    'smtp_message' => $this->sanitizeDebugLine($line),
                ]);
            };
            $mailer->CharSet = 'UTF-8';
            $mailer->Encoding = 'base64';
            $mailer->SMTPKeepAlive = false;

            $encryption = strtolower(trim((string) $this->config->get('mail.encryption', 'tls')));

            if (!in_array($encryption, ['none', 'tls', 'starttls', 'ssl', 'smtps'], true)) {
                throw new \InvalidArgumentException('MAIL_ENCRYPTION debe ser none, tls, starttls, ssl o smtps.');
            }

            $mailer->SMTPAutoTLS = $encryption !== 'none';
            $mailer->SMTPSecure = match ($encryption) {
                'ssl', 'smtps' => PHPMailer::ENCRYPTION_SMTPS,
                'tls', 'starttls' => PHPMailer::ENCRYPTION_STARTTLS,
                'none' => '',
            };

            if (!(bool) $this->config->get('mail.verify_peer', true)) {
                $mailer->SMTPOptions = [
                    'ssl' => [
                        'verify_peer' => false,
                        'verify_peer_name' => false,
                        'allow_self_signed' => true,
                    ],
                ];
            }

            $fromAddress = (string) $this->config->get('mail.from_address', 'noreply@example.test');
            $fromName = (string) $this->config->get('mail.from_name', 'SIGIMO');
            $mailer->setFrom($fromAddress, $fromName, false);
            $mailer->addAddress($message->toAddress, $message->toName);

            $replyTo = trim((string) $this->config->get('mail.reply_to_address', ''));

            if ($replyTo !== '') {
                $mailer->addReplyTo(
                    $replyTo,
                    (string) $this->config->get('mail.reply_to_name', $fromName)
                );
            }

            foreach ($message->headers as $name => $value) {
                $mailer->addCustomHeader($name, $value);
            }

            $mailer->isHTML(true);
            $mailer->Subject = $message->subject;
            $mailer->Body = $message->htmlBody;
            $mailer->AltBody = $message->textBody;
            $mailer->send();
        } catch (Throwable $exception) {
            $this->logger->error('Falló la entrega de correo por SMTP.', [
                'recipient_hash' => hash('sha256', strtolower($message->toAddress)),
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            throw new MailDeliveryException('No fue posible entregar el correo configurado.', 0, $exception);
        } finally {
            try {
                $mailer->smtpClose();
            } catch (Throwable) {
                // El cierre no debe ocultar el resultado principal del envío.
            }
        }
    }

    private function sanitizeDebugLine(string $line): string
    {
        $username = (string) $this->config->get('mail.username', '');
        $password = (string) $this->config->get('mail.password', '');
        $sensitive = array_values(array_filter([
            $username,
            $password,
            $username !== '' ? base64_encode($username) : '',
            $password !== '' ? base64_encode($password) : '',
        ], static fn (string $value): bool => $value !== ''));
        $sanitized = $sensitive !== []
            ? str_replace($sensitive, '[REDACTED]', $line)
            : $line;
        $sanitized = preg_replace(
            '/(AUTH\s+(?:PLAIN|LOGIN|XOAUTH2)\s+)[A-Za-z0-9+\/=._-]+/i',
            '$1[REDACTED]',
            $sanitized
        ) ?? $sanitized;

        return trim($sanitized);
    }
}
