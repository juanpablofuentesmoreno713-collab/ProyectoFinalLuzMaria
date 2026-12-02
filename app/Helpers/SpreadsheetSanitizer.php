<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Neutraliza fórmulas en archivos tabulares. Excel, LibreOffice y otros
 * programas pueden interpretar como fórmula una celda que inicia con =, +,
 * -, @, tabulador o un salto de línea.
 */
final class SpreadsheetSanitizer
{
    public static function text(mixed $value): string
    {
        $text = self::normalize((string) ($value ?? ''));

        if ($text !== '' && preg_match('/^[=+\-@\t\r\n]/u', $text) === 1) {
            return "'" . $text;
        }

        return $text;
    }

    public static function normalize(string $value): string
    {
        $value = str_replace(["\0", "\r\n", "\r"], ['', "\n", "\n"], $value);

        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    }

    public static function filename(string $value, string $fallback = 'informe'): string
{
    $value = trim($value);

    // Normalización determinista para evitar diferencias
    // de transliteración entre Windows y Linux.
    $value = strtr($value, [
        'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ä' => 'A', 'Ã' => 'A',
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a',

        'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',

        'Í' => 'I', 'Ì' => 'I', 'Î' => 'I', 'Ï' => 'I',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',

        'Ó' => 'O', 'Ò' => 'O', 'Ô' => 'O', 'Ö' => 'O', 'Õ' => 'O',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o',

        'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',

        'Ñ' => 'N', 'ñ' => 'n',
        'Ç' => 'C', 'ç' => 'c',
    ]);

    // Compatibilidad con otros caracteres que iconv sí pueda convertir.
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

    $value = strtolower($value);
    $value = preg_replace('/[^a-z0-9._-]+/', '-', $value) ?? '';
    $value = trim($value, '.-_');

    return $value !== ''
        ? substr($value, 0, 120)
        : $fallback;
}
}
