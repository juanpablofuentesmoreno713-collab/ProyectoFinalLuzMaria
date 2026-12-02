<?php

declare(strict_types=1);

namespace App\Exceptions;

final class ServiceUnavailableException extends HttpException
{
    /** @param array<string, mixed> $errors */
    public function __construct(
        string $message = 'El servicio externo no está disponible temporalmente.',
        array $errors = []
    ) {
        parent::__construct(503, $message, $errors, ['Retry-After' => '30']);
    }
}
