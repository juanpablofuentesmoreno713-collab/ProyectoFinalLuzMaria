<?php

declare(strict_types=1);

namespace App\Exceptions;

final class UnauthorizedException extends HttpException
{
    public function __construct(string $message = 'Debes iniciar sesión para acceder a este recurso.')
    {
        parent::__construct(
            401,
            $message,
            ['code' => 'authentication_required'],
            ['WWW-Authenticate' => 'Session']
        );
    }
}
