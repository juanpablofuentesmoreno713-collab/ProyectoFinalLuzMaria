<?php

declare(strict_types=1);

namespace App\Helpers;

use JsonException;

/**
 * Registrador de eventos en formato JSON Lines.
 */
final class Logger
{
    private const SENSITIVE_KEYS = [
        'password',
        'password_hash',
        'password_hash_pendiente',
        'token',
        'raw_token',
        'secret',
        'authorization',
        'cookie',
        'db_password',
        'mail_password',
        'ftp_password',
    ];

    public function __construct(private readonly string $logFile)
    {
    }

    /** @param array<string, mixed> $context */
    public function debug(string $message, array $context = []): void
    {
        $this->write('DEBUG', $message, $context);
    }

    /** @param array<string, mixed> $context */
    public function info(string $message, array $context = []): void
    {
        $this->write('INFO', $message, $context);
    }

    /** @param array<string, mixed> $context */
    public function warning(string $message, array $context = []): void
    {
        $this->write('WARNING', $message, $context);
    }

    /** @param array<string, mixed> $context */
    public function error(string $message, array $context = []): void
    {
        $this->write('ERROR', $message, $context);
    }

    /** @param array<string, mixed> $context */
    private function write(string $level, string $message, array $context): void
    {
        $directory = dirname($this->logFile);

        if (!is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }

        $record = [
            'timestamp' => (new \DateTimeImmutable())->format(DATE_ATOM),
            'level' => $level,
            'message' => $message,
            'context' => $this->redact($context),
        ];

        try {
            $line = json_encode(
                $record,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        } catch (JsonException) {
            $line = sprintf(
                '{"timestamp":"%s","level":"%s","message":"No se pudo serializar el registro"}',
                date(DATE_ATOM),
                $level
            );
        }

        @file_put_contents($this->logFile, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
    }

    private function redact(mixed $value, ?string $key = null): mixed
    {
        if ($key !== null && in_array(strtolower($key), self::SENSITIVE_KEYS, true)) {
            return '[REDACTED]';
        }

        if (!is_array($value)) {
            return $value;
        }

        $sanitized = [];

        foreach ($value as $itemKey => $itemValue) {
            $sanitized[$itemKey] = $this->redact($itemValue, (string) $itemKey);
        }

        return $sanitized;
    }
}
