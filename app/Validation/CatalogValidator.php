<?php

declare(strict_types=1);

namespace App\Validation;

/**
 * Normaliza y valida campos comunes de los catálogos.
 *
 * Esta clase solo comprueba formato, longitud y tipo. Las reglas que requieren
 * consultar la base de datos permanecen en los servicios de negocio.
 */
final class CatalogValidator
{
    /**
     * @param array<string, list<string>> $errors
     */
    public static function text(
        mixed $value,
        string $field,
        string $label,
        int $min,
        int $max,
        array &$errors,
        bool $required = true
    ): string {
        $normalized = trim(is_scalar($value) ? (string) $value : '');
        $length = Validator::length($normalized);

        if ($normalized === '') {
            if ($required) {
                $errors[$field][] = "{$label} es obligatorio.";
            }

            return '';
        }

        if ($length < $min || $length > $max) {
            $errors[$field][] = "{$label} debe contener entre {$min} y {$max} caracteres.";
        }

        return $normalized;
    }

    /**
     * @param array<string, list<string>> $errors
     */
    public static function code(
        mixed $value,
        string $field,
        string $label,
        int $min,
        int $max,
        array &$errors
    ): string {
        $normalized = strtoupper(trim(is_scalar($value) ? (string) $value : ''));
        $length = Validator::length($normalized);

        if ($normalized === '') {
            $errors[$field][] = "{$label} es obligatorio.";

            return '';
        }

        if ($length < $min || $length > $max) {
            $errors[$field][] = "{$label} debe contener entre {$min} y {$max} caracteres.";
        }

        if (preg_match('/^[A-Z0-9][A-Z0-9._-]*$/', $normalized) !== 1) {
            $errors[$field][] = "{$label} solo puede contener letras, números, punto, guion y guion bajo.";
        }

        return $normalized;
    }

    /**
     * Devuelve un decimal canónico con punto y escala fija, o null si el valor
     * no es válido. No usa float para evitar pérdidas antes de enviarlo a PDO.
     *
     * @param array<string, list<string>> $errors
     */
    public static function decimal(
        mixed $value,
        string $field,
        string $label,
        int $integerDigits,
        int $scale,
        array &$errors
    ): ?string {
        if (!is_int($value) && !is_float($value) && !is_string($value)) {
            $errors[$field][] = "{$label} debe ser un número válido.";

            return null;
        }

        $normalized = trim((string) $value);

        if ($normalized === '') {
            $errors[$field][] = "{$label} es obligatorio.";

            return null;
        }

        // La API usa punto decimal. Una coma única se acepta para facilitar el
        // uso manual desde formularios en español.
        if (str_contains($normalized, ',') && !str_contains($normalized, '.')) {
            $normalized = str_replace(',', '.', $normalized);
        }

        $pattern = '/^\d{1,' . $integerDigits . '}(?:\.\d{1,' . $scale . '})?$/';

        if (preg_match($pattern, $normalized) !== 1) {
            $errors[$field][] = "{$label} debe ser mayor o igual a cero y admitir hasta {$scale} decimales.";

            return null;
        }

        [$integerPart, $decimalPart] = array_pad(explode('.', $normalized, 2), 2, '');
        $integerPart = ltrim($integerPart, '0');
        $integerPart = $integerPart === '' ? '0' : $integerPart;
        $decimalPart = str_pad(substr($decimalPart, 0, $scale), $scale, '0');

        return $scale > 0 ? $integerPart . '.' . $decimalPart : $integerPart;
    }

    /**
     * @param array<string, list<string>> $errors
     */
    public static function positiveId(
        mixed $value,
        string $field,
        string $label,
        array &$errors,
        bool $required = true
    ): ?int {
        if (($value === null || $value === '') && !$required) {
            return null;
        }

        $id = Validator::positiveId($value);

        if ($id === null) {
            $errors[$field][] = "{$label} no es válido.";
        }

        return $id;
    }

    /**
     * @param list<string> $allowed
     * @param array<string, list<string>> $errors
     */
    public static function choice(
        mixed $value,
        string $field,
        string $label,
        array $allowed,
        array &$errors
    ): string {
        $normalized = strtolower(trim(is_scalar($value) ? (string) $value : ''));

        if (!in_array($normalized, $allowed, true)) {
            $errors[$field][] = "{$label} no pertenece a las opciones permitidas.";
        }

        return $normalized;
    }
}
