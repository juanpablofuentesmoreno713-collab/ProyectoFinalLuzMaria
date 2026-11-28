<?php

declare(strict_types=1);

namespace App\Validation;

/**
 * Validaciones de entrada comunes. Las reglas de negocio permanecen en los
 * servicios; esta clase se limita a formato y presencia de datos.
 */
final class Validator
{
    public static function length(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }

    public static function validName(string $value, int $min = 3, int $max = 120): bool
    {
        $length = self::length(trim($value));

        return $length >= $min && $length <= $max;
    }

    public static function validEmail(string $value): bool
    {
        return self::length($value) <= 190
            && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function positiveId(mixed $value): ?int
    {
        if (is_int($value) && $value > 0) {
            return $value;
        }

        if (is_string($value) && ctype_digit($value) && (int) $value > 0) {
            return (int) $value;
        }

        return null;
    }

    /** @param mixed $value @return list<int> */
    public static function positiveIds(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $ids = [];

        foreach ($value as $item) {
            $id = self::positiveId($item);

            if ($id !== null) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }

    public static function page(mixed $value): int
    {
        $page = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        return $page === false ? 1 : (int) $page;
    }

    public static function perPage(mixed $value, int $default = 15, int $maximum = 100): int
    {
        $perPage = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => $maximum],
        ]);

        return $perPage === false ? $default : (int) $perPage;
    }
}
