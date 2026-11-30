<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * Mensaje de correo independiente del transporte utilizado.
 */
final class MailMessage
{
    /** @param array<string, string> $headers */
    public function __construct(
        public readonly string $toAddress,
        public readonly string $toName,
        public readonly string $subject,
        public readonly string $htmlBody,
        public readonly string $textBody,
        public readonly array $headers = []
    ) {
    }
}
