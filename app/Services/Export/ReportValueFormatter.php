<?php

declare(strict_types=1);

namespace App\Services\Export;

use DateTimeImmutable;

final class ReportValueFormatter
{
    public function display(mixed $value, string $type): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return match ($type) {
            'integer' => number_format((float) $value, 0, '.', ','),
            'decimal' => number_format((float) $value, 3, '.', ','),
            'signed_decimal' => sprintf('%+.3f', (float) $value),
            'currency' => '$' . number_format((float) $value, 2, '.', ','),
            'date' => $this->date((string) $value, 'd/m/Y'),
            'datetime' => $this->date((string) $value, 'd/m/Y H:i'),
            'active' => (bool) $value ? 'Activo' : 'Inactivo',
            'stock_status' => match ((string) $value) {
                'AGOTADO' => 'Agotado',
                'STOCK_BAJO' => 'Stock bajo',
                'DISPONIBLE' => 'Disponible',
                default => (string) $value,
            },
            'movement_type' => match ((string) $value) {
                'ENTRADA' => 'Entrada',
                'SALIDA' => 'Salida',
                'TRANSFERENCIA' => 'Transferencia',
                default => (string) $value,
            },
            'movement_status' => match ((string) $value) {
                'CONFIRMADO' => 'Confirmado',
                'ANULADO' => 'Anulado',
                'BORRADOR' => 'Borrador',
                default => (string) $value,
            },
            default => (string) $value,
        };
    }

    public function isNumeric(string $type): bool
    {
        return in_array($type, ['integer', 'decimal', 'signed_decimal', 'currency'], true);
    }

    private function date(string $value, string $format): string
    {
        try {
            return (new DateTimeImmutable($value))->format($format);
        } catch (\Throwable) {
            return $value;
        }
    }
}
