<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/** Error técnico producido por el almacenamiento remoto. */
final class StorageException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly string $operation = 'storage',
        private readonly bool $retryable = false,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function operation(): string
    {
        return $this->operation;
    }

    public function retryable(): bool
    {
        return $this->retryable;
    }
}
