<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Neutraliza fórmulas en archivos tabulares. Excel, LibreOffice y otros
 * programas pueden interpretar como fórmula una celda que inicia con =, +,
 * -, @, tabulador o retorno de carro.
 */
final class SpreadsheetSanitizer
{
    public static function text(mixed $value): string
    {
        $text = self::normalize((string) ($value ?? ''));

        if ($text !== '' && preg_match('/^[=+\-@\t\r]/u', $text) === 1) {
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
        $value = strtolower(trim($value));
        $value = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;
        $value = preg_replace('/[^a-z0-9._-]+/', '-', $value) ?? '';
        $value = trim($value, '.-_');

        return $value !== '' ? substr($value, 0, 120) : $fallback;
    }
}
