<?php

declare(strict_types=1);

namespace App\Exceptions;

final class ForbiddenException extends HttpException
{
    public function __construct(string $message = 'No cuentas con permiso para realizar esta operación.')
    {
        parent::__construct(403, $message, ['code' => 'permission_denied']);
    }
}
