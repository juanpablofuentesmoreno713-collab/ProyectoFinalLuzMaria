<?php

declare(strict_types=1);

namespace App\Core;

use JsonException;

/**
 * Respuesta HTTP inmutable en su contenido principal y mutable mediante
 * withHeader() para permitir que el middleware agregue encabezados.
 */
final class Response
{
    /** @param array<string, string> $headers */
    public function __construct(
        private readonly string $body = '',
        private readonly int $status = 200,
        private array $headers = []
    ) {
    }

    /** @param array<string, string> $headers */
    public static function html(string $html, int $status = 200, array $headers = []): self
    {
        return new self(
            $html,
            $status,
            ['Content-Type' => 'text/html; charset=UTF-8', ...$headers]
        );
    }

    /**
     * @param array<string, mixed>|list<mixed> $payload
     * @param array<string, string> $headers
     */
    public static function json(array $payload, int $status = 200, array $headers = []): self
    {
        try {
            $json = json_encode(
                $payload,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        } catch (JsonException $exception) {
            $json = json_encode([
                'success' => false,
                'message' => 'No se pudo serializar la respuesta JSON.',
                'data' => null,
                'errors' => ['serialization' => $exception->getMessage()],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
            $status = 500;
        }

        return new self(
            $json,
            $status,
            ['Content-Type' => 'application/json; charset=UTF-8', ...$headers]
        );
    }

    /** @param array<string, string> $headers */
    public static function redirect(string $url, int $status = 302, array $headers = []): self
    {
        return new self('', $status, ['Location' => $url, ...$headers]);
    }

    /**
     * Construye una respuesta binaria para descargas de tamaño acotado. Las
     * evidencias se validan con un límite configurable antes de llegar aquí.
     *
     * @param array<string, string> $headers
     */
    public static function binary(
        string $content,
        string $contentType = 'application/octet-stream',
        int $status = 200,
        array $headers = []
    ): self {
        return new self(
            $content,
            $status,
            [
                'Content-Type' => $contentType,
                'Content-Length' => (string) strlen($content),
                ...$headers,
            ]
        );
    }

    public function withHeader(string $name, string $value): self
    {
        $clone = clone $this;
        $clone->headers[$name] = $value;

        return $clone;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        return $this->body;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);

            foreach ($this->headers as $name => $value) {
                // Set-Cookie admite varias líneas. No reemplazamos la cookie de
                // sesión que PHP pudo emitir durante session_start().
                $replace = strtolower($name) !== 'set-cookie';
                header("{$name}: {$value}", $replace);
            }
        }

        echo $this->body;
    }
}
