<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Excepción HTTP controlada que conserva código de estado, errores y headers.
 */
class HttpException extends RuntimeException
{
    /**
     * @param array<string, mixed> $errors
     * @param array<string, string> $headers
     */
    public function __construct(
        private readonly int $status,
        string $message,
        private readonly array $errors = [],
        private readonly array $headers = []
    ) {
        parent::__construct($message);
    }

    public function status(): int
    {
        return $this->status;
    }

    /** @return array<string, mixed> */
    public function errors(): array
    {
        return $this->errors;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }
}
