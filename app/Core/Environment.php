<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Cargador pequeño de archivos .env.
 *
 * Admite líneas CLAVE=VALOR, comentarios con # o ;, valores vacíos y cadenas
 * entre comillas. No realiza expansión de variables: la configuración debe ser
 * explícita para conservar un comportamiento predecible.
 */
final class Environment
{
    public static function load(string $file): void
    {
        if (!is_file($file)) {
            return;
        }

        $lines = file($file, FILE_IGNORE_NEW_LINES);

        if ($lines === false) {
            throw new RuntimeException("No fue posible leer el archivo de entorno {$file}.");
        }

        foreach ($lines as $lineNumber => $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#') || str_starts_with($line, ';')) {
                continue;
            }

            if (str_starts_with($line, 'export ')) {
                $line = ltrim(substr($line, 7));
            }

            if (!str_contains($line, '=')) {
                throw new RuntimeException(sprintf(
                    'Línea %d no válida en %s: falta el signo =.',
                    $lineNumber + 1,
                    $file
                ));
            }

            [$key, $rawValue] = explode('=', $line, 2);
            $key = trim($key);

            if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $key)) {
                throw new RuntimeException(sprintf(
                    'Variable no válida en %s, línea %d: %s',
                    $file,
                    $lineNumber + 1,
                    $key
                ));
            }

            // Apache, el sistema operativo o la consola tienen prioridad.
            if (array_key_exists($key, $_ENV)
                || array_key_exists($key, $_SERVER)
                || getenv($key) !== false) {
                continue;
            }

            $value = self::parseValue(trim($rawValue), $file, $lineNumber + 1);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }

    private static function parseValue(string $value, string $file, int $lineNumber): string
    {
        if ($value === '') {
            return '';
        }

        $first = $value[0];

        if ($first === '"' || $first === "'") {
            if (strlen($value) < 2 || !str_ends_with($value, $first)) {
                throw new RuntimeException(sprintf(
                    'Cadena sin cerrar en %s, línea %d.',
                    $file,
                    $lineNumber
                ));
            }

            $inner = substr($value, 1, -1);

            if ($first === "'") {
                return str_replace(["\\'", '\\\\'], ["'", '\\'], $inner);
            }

            return strtr($inner, [
                '\\n' => "\n",
                '\\r' => "\r",
                '\\t' => "\t",
                '\\"' => '"',
                '\\\\' => '\\',
            ]);
        }

        // Quita comentarios en línea solo cuando están precedidos por espacio.
        $value = preg_replace('/\s+[\#;].*$/', '', $value) ?? $value;

        return trim($value);
    }
}
