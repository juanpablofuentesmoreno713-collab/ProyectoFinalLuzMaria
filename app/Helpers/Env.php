<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Acceso tipado a variables de entorno.
 *
 * La clase se usa solamente desde los archivos de configuración. El resto de
 * la aplicación debe leer valores desde App\Core\Config para evitar depender
 * directamente de $_ENV, $_SERVER o getenv().
 */
final class Env
{
    public static function get(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        if ($value === false || $value === null) {
            return $default;
        }

        if (!is_string($value)) {
            return $value;
        }

        $normalized = trim($value);

        return match (strtolower($normalized)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            'empty', '(empty)' => '',
            default => $normalized,
        };
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key, $default);

        if (is_bool($value)) {
            return $value;
        }

        $filtered = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        return $filtered ?? $default;
    }

    public static function int(string $key, int $default = 0): int
    {
        $value = self::get($key, $default);

        return is_numeric($value) ? (int) $value : $default;
    }
}
