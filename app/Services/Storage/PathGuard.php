<?php

declare(strict_types=1);

namespace App\Services\Storage;

use InvalidArgumentException;

/**
 * Normaliza rutas relativas y evita escapes del directorio remoto autorizado.
 */
final class PathGuard
{
    public function normalize(string $path, bool $allowEmpty = true): string
    {
        $path = trim(str_replace('\\', '/', $path));

        if ($path === '') {
            if ($allowEmpty) {
                return '';
            }

            throw new InvalidArgumentException('La ruta no puede estar vacía.');
        }

        if (str_contains($path, "\0") || preg_match('/[\x00-\x1F\x7F]/u', $path) === 1) {
            throw new InvalidArgumentException('La ruta contiene caracteres de control no permitidos.');
        }

        if (str_starts_with($path, '/')
            || preg_match('/^[A-Za-z]:/', $path) === 1
            || str_contains($path, '://')) {
            throw new InvalidArgumentException('Solo se permiten rutas relativas al directorio autorizado.');
        }

        $segments = explode('/', preg_replace('#/+#', '/', $path) ?: $path);
        $normalized = [];

        foreach ($segments as $segment) {
            $segment = trim($segment);

            if ($segment === '' || $segment === '.') {
                continue;
            }

            if ($segment === '..') {
                throw new InvalidArgumentException('No se permite navegar fuera del directorio autorizado.');
            }

            $length = function_exists('mb_strlen') ? mb_strlen($segment, 'UTF-8') : strlen($segment);

            if ($length > 180) {
                throw new InvalidArgumentException('Un segmento de la ruta es demasiado largo.');
            }

            if (preg_match('/[<>:"|?*]/u', $segment) === 1) {
                throw new InvalidArgumentException('La ruta contiene caracteres no permitidos.');
            }

            $normalized[] = $segment;
        }

        if ($normalized === [] && !$allowEmpty) {
            throw new InvalidArgumentException('La ruta no puede estar vacía.');
        }

        return implode('/', $normalized);
    }

    public function join(string ...$parts): string
    {
        $clean = [];

        foreach ($parts as $part) {
            $normalized = $this->normalize($part);

            if ($normalized !== '') {
                $clean[] = $normalized;
            }
        }

        return implode('/', $clean);
    }

    public function safeSegment(string $value, string $fallback = 'archivo'): string
{
    $value = trim($value);

    // Normalización determinista de caracteres latinos comunes.
    // Evita diferencias de transliteración entre Linux y Windows.
    $value = strtr($value, [
        'Á' => 'A',
        'À' => 'A',
        'Â' => 'A',
        'Ä' => 'A',
        'Ã' => 'A',
        'á' => 'a',
        'à' => 'a',
        'â' => 'a',
        'ä' => 'a',
        'ã' => 'a',

        'É' => 'E',
        'È' => 'E',
        'Ê' => 'E',
        'Ë' => 'E',
        'é' => 'e',
        'è' => 'e',
        'ê' => 'e',
        'ë' => 'e',

        'Í' => 'I',
        'Ì' => 'I',
        'Î' => 'I',
        'Ï' => 'I',
        'í' => 'i',
        'ì' => 'i',
        'î' => 'i',
        'ï' => 'i',

        'Ó' => 'O',
        'Ò' => 'O',
        'Ô' => 'O',
        'Ö' => 'O',
        'Õ' => 'O',
        'ó' => 'o',
        'ò' => 'o',
        'ô' => 'o',
        'ö' => 'o',
        'õ' => 'o',

        'Ú' => 'U',
        'Ù' => 'U',
        'Û' => 'U',
        'Ü' => 'U',
        'ú' => 'u',
        'ù' => 'u',
        'û' => 'u',
        'ü' => 'u',

        'Ñ' => 'N',
        'ñ' => 'n',
        'Ç' => 'C',
        'ç' => 'c',
    ]);

    // Mantiene compatibilidad con otros caracteres que iconv pueda transliterar.
    if (function_exists('iconv')) {
        $transliterated = iconv(
            'UTF-8',
            'ASCII//TRANSLIT//IGNORE',
            $value
        );

        if (is_string($transliterated) && $transliterated !== '') {
            $value = $transliterated;
        }
    }

    // Todo carácter no seguro se convierte en guion.
    $value = preg_replace('/[^A-Za-z0-9._-]+/', '-', $value) ?? '';

    // Evita puntos, guiones o guiones bajos en los extremos.
    $value = trim($value, '.-_');

    if ($value === '' || $value === '.' || $value === '..') {
        $value = $fallback;
    }

    return substr($value, 0, 120);
}
}
