<?php

declare(strict_types=1);

namespace App\Validation;

/**
 * Validaciones de formato para existencias y movimientos. Las comprobaciones
 * que dependen del estado real de inventario permanecen en los servicios.
 */
final class InventoryValidator
{
    /** @param array<string, list<string>> $errors */
    public static function positiveQuantity(
        mixed $value,
        string $field,
        string $label,
        array &$errors
    ): ?string {
        $normalized = CatalogValidator::decimal(
            $value,
            $field,
            $label,
            12,
            3,
            $errors
        );

        if ($normalized !== null && self::isZero($normalized)) {
            $errors[$field][] = "{$label} debe ser mayor que cero.";
        }

        return $normalized;
    }

    /** @param array<string, list<string>> $errors */
    public static function movementType(mixed $value, array &$errors): string
    {
        $type = strtoupper(trim(is_scalar($value) ? (string) $value : ''));

        if (!in_array($type, ['ENTRADA', 'SALIDA', 'TRANSFERENCIA'], true)) {
            $errors['tipo'][] = 'El tipo de movimiento no es válido.';
        }

        return $type;
    }

    /** @param array<string, list<string>> $errors */
    public static function date(mixed $value, string $field, string $label, array &$errors): ?string
    {
        $normalized = trim(is_scalar($value) ? (string) $value : '');

        if ($normalized === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $normalized);
        $valid = $date instanceof \DateTimeImmutable
            && $date->format('Y-m-d') === $normalized;

        if (!$valid) {
            $errors[$field][] = "{$label} debe usar el formato AAAA-MM-DD.";

            return null;
        }

        return $normalized;
    }

    /** @param array<string, list<string>> $errors */
    public static function idempotencyKey(mixed $value, array &$errors): ?string
    {
        $key = trim(is_scalar($value) ? (string) $value : '');

        if ($key === '') {
            return null;
        }

        if (strlen($key) < 16 || strlen($key) > 64 || preg_match('/^[A-Za-z0-9._:-]+$/', $key) !== 1) {
            $errors['idempotency_key'][] = 'La clave de idempotencia debe contener entre 16 y 64 caracteres seguros.';

            return null;
        }

        return $key;
    }

    public static function isZero(string $decimal): bool
    {
        return preg_match('/^0+(?:\.0+)?$/', $decimal) === 1;
    }
}
