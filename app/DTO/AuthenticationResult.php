<?php

declare(strict_types=1);

namespace App\DTO;

final class AuthenticationResult
{
    /** @param array<string, mixed>|null $user */
    private function __construct(
        public readonly bool $success,
        public readonly string $message,
        public readonly ?array $user = null,
        public readonly int $retryAfterSeconds = 0
    ) {
    }

    /** @param array<string, mixed> $user */
    public static function success(array $user): self
    {
        return new self(true, 'Inicio de sesión correcto.', $user);
    }

    public static function failure(string $message = 'El correo o la contraseña no son válidos.'): self
    {
        return new self(false, $message);
    }

    public static function throttled(int $retryAfterSeconds): self
    {
        return new self(
            false,
            'Se alcanzó el límite de intentos. Intenta nuevamente más tarde.',
            null,
            max(1, $retryAfterSeconds)
        );
    }
}
