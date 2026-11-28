<?php

declare(strict_types=1);

namespace App\Security;

use App\Core\Request;
use App\Core\SessionManager;

final class CsrfTokenManager
{
    private const SESSION_KEY = '_csrf_token';

    public function __construct(private readonly SessionManager $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get(self::SESSION_KEY);

        if (!is_string($token) || strlen($token) < 64) {
            $token = bin2hex(random_bytes(32));
            $this->session->put(self::SESSION_KEY, $token);
        }

        return $token;
    }

    public function rotate(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->session->put(self::SESSION_KEY, $token);

        return $token;
    }

    public function validate(?string $token): bool
    {
        if (!is_string($token) || $token === '') {
            return false;
        }

        return hash_equals($this->token(), $token);
    }

    public function validateRequest(Request $request): bool
    {
        $token = $request->header('x-csrf-token');

        if (!is_string($token) || $token === '') {
            $bodyToken = $request->input('_token');
            $token = is_string($bodyToken) ? $bodyToken : null;
        }

        return $this->validate($token);
    }
}
