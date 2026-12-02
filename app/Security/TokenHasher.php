<?php

declare(strict_types=1);

namespace App\Security;

use App\Core\Config;
use RuntimeException;

final class TokenHasher
{
    public function __construct(private readonly Config $config)
    {
    }

    public function generate(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function isWellFormed(string $token): bool
    {
        return preg_match('/^[a-f0-9]{64}$/D', strtolower(trim($token))) === 1;
    }

    public function hash(string $token): string
    {
        $key = trim((string) $this->config->get('security.app_key', ''));

        if (strlen($key) < 32) {
            throw new RuntimeException('APP_KEY debe contener al menos 32 caracteres para proteger tokens de contraseña.');
        }

        return hash_hmac('sha256', strtolower(trim($token)), $key);
    }
}
