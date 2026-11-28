<?php

declare(strict_types=1);

namespace App\Exceptions;

final class ValidationException extends HttpException
{
    /** @param array<string, list<string>|string> $errors */
    public function __construct(array $errors, string $message = 'Los datos proporcionados no son válidos.')
    {
        parent::__construct(422, $message, $errors);
    }
}
