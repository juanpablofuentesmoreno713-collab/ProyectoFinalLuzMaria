<?php

declare(strict_types=1);

namespace App\Helpers;

use InvalidArgumentException;

/**
 * Operaciones exactas con decimales de escala fija sin depender de ext-bcmath.
 * Las existencias usan DECIMAL(15,3), por lo que sus valores caben en enteros
 * de 64 bits cuando se convierten a milésimas.
 */
final class Decimal
{
    public static function add(string $left, string $right, int $scale = 3): string
    {
        return self::fromScaledInt(
            self::toScaledInt($left, $scale) + self::toScaledInt($right, $scale),
            $scale
        );
    }

    public static function subtract(string $left, string $right, int $scale = 3): string
    {
        $result = self::toScaledInt($left, $scale) - self::toScaledInt($right, $scale);

        if ($result < 0) {
            throw new InvalidArgumentException('El resultado decimal no puede ser negativo.');
        }

        return self::fromScaledInt($result, $scale);
    }

    public static function compare(string $left, string $right, int $scale = 3): int
    {
        return self::toScaledInt($left, $scale) <=> self::toScaledInt($right, $scale);
    }

    public static function toScaledInt(string $value, int $scale = 3): int
    {
        $value = trim($value);

        if ($scale < 0 || preg_match('/^\d+(?:\.\d+)?$/', $value) !== 1) {
            throw new InvalidArgumentException('Decimal no válido.');
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $fraction = substr(str_pad($fraction, $scale, '0'), 0, $scale);
        $factor = 10 ** $scale;
        $wholeInt = (int) $whole;

        if ($wholeInt > intdiv(PHP_INT_MAX - (int) $fraction, $factor)) {
            throw new InvalidArgumentException('El decimal excede el rango admitido.');
        }

        return ($wholeInt * $factor) + (int) $fraction;
    }

    public static function fromScaledInt(int $value, int $scale = 3): string
    {
        if ($value < 0 || $scale < 0) {
            throw new InvalidArgumentException('Valor escalado no válido.');
        }

        if ($scale === 0) {
            return (string) $value;
        }

        $factor = 10 ** $scale;
        $whole = intdiv($value, $factor);
        $fraction = str_pad((string) ($value % $factor), $scale, '0', STR_PAD_LEFT);

        return $whole . '.' . $fraction;
    }
}
