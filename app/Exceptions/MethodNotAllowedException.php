<?php

declare(strict_types=1);

namespace App\Exceptions;

final class MethodNotAllowedException extends HttpException
{
    /** @param list<string> $allowedMethods */
    public function __construct(array $allowedMethods)
    {
        $allowedMethods = array_values(array_unique($allowedMethods));
        sort($allowedMethods);

        parent::__construct(
            405,
            'El método HTTP no está permitido para esta ruta.',
            [
                'code' => 'method_not_allowed',
                'allowed_methods' => $allowedMethods,
            ],
            ['Allow' => implode(', ', $allowedMethods)]
        );
    }
}
