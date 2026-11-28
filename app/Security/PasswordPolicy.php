<?php

declare(strict_types=1);

namespace App\Security;

use App\Core\Config;

final class PasswordPolicy
{
    public function __construct(private readonly Config $config)
    {
    }

    /** @return list<string> */
    public function validate(string $password, ?string $email = null, ?string $name = null): array
    {
        $errors = [];
        $minimum = max(10, (int) $this->config->get('security.password_min_length', 12));
        $maximum = max($minimum, (int) $this->config->get('security.password_max_length', 128));
        $length = strlen($password);

        if ($length < $minimum) {
            $errors[] = "Debe contener al menos {$minimum} caracteres.";
        }

        if ($length > $maximum) {
            $errors[] = "No puede exceder {$maximum} caracteres.";
        }

        if (preg_match('/[a-z]/', $password) !== 1) {
            $errors[] = 'Debe incluir al menos una letra minúscula.';
        }

        if (preg_match('/[A-Z]/', $password) !== 1) {
            $errors[] = 'Debe incluir al menos una letra mayúscula.';
        }

        if (preg_match('/\d/', $password) !== 1) {
            $errors[] = 'Debe incluir al menos un número.';
        }

        if (preg_match('/[^A-Za-z0-9]/', $password) !== 1) {
            $errors[] = 'Debe incluir al menos un símbolo.';
        }

        $normalized = strtolower($password);
        $localPart = is_string($email) ? strtolower((string) strstr($email, '@', true)) : '';

        if ($localPart !== '' && strlen($localPart) >= 4 && str_contains($normalized, $localPart)) {
            $errors[] = 'No debe contener la parte principal del correo electrónico.';
        }

        if (is_string($name) && $name !== '') {
            $tokens = preg_split('/\s+/u', strtolower(trim($name))) ?: [];

            foreach ($tokens as $token) {
                if (strlen($token) >= 4 && str_contains($normalized, $token)) {
                    $errors[] = 'No debe contener el nombre del usuario.';
                    break;
                }
            }
        }

        return array_values(array_unique($errors));
    }

    public function hash(string $password): string
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        if (!is_string($hash)) {
            throw new \RuntimeException('No fue posible generar el hash de la contraseña.');
        }

        return $hash;
    }

    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_DEFAULT);
    }
}
