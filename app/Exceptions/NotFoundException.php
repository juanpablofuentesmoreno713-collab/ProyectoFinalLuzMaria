<?php

declare(strict_types=1);

namespace App\Exceptions;

final class NotFoundException extends HttpException
{
    public function __construct(string $message = 'La ruta solicitada no existe.')
    {
        parent::__construct(404, $message, ['code' => 'route_not_found']);
    }
}
