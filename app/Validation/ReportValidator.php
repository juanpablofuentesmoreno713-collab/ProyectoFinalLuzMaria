<?php

declare(strict_types=1);

namespace App\Validation;

use App\Core\Config;
use App\Exceptions\ValidationException;
use DateTimeImmutable;

final class ReportValidator
{
    /**
     * @param array<string, mixed> $filters
     * @param list<string> $allowedReports
     * @return array<string, mixed>
     */
    public function normalize(string $report, array $filters, array $allowedReports, Config $config): array
    {
        if (!in_array($report, $allowedReports, true)) {
            throw new ValidationException(['report' => ['El informe solicitado no existe.']]);
        }

        $errors = [];
        $dateFrom = $this->date($filters['date_from'] ?? null, 'date_from', $errors);
        $dateTo = $this->date($filters['date_to'] ?? null, 'date_to', $errors);

        if ($dateFrom !== null && $dateTo !== null) {
            $from = new DateTimeImmutable($dateFrom);
            $to = new DateTimeImmutable($dateTo);

            if ($from > $to) {
                $errors['date_to'][] = 'La fecha final debe ser igual o posterior a la fecha inicial.';
            } else {
                $maximum = max(1, (int) $config->get('reports.max_date_range_days', 366));

                if ((int) $from->diff($to)->format('%a') > $maximum) {
                    $errors['date_to'][] = "El rango no puede exceder {$maximum} días.";
                }
            }
        }

        $q = trim((string) ($filters['q'] ?? ''));

        if (Validator::length($q) > 160) {
            $errors['q'][] = 'La búsqueda no puede exceder 160 caracteres.';
        }

        $status = strtolower(trim((string) ($filters['status'] ?? 'all')));
        $movementType = strtoupper(trim((string) ($filters['movement_type'] ?? 'ALL')));
        $movementStatus = strtoupper(trim((string) ($filters['movement_status'] ?? 'ALL')));
        $module = trim((string) ($filters['module'] ?? ''));
        $action = trim((string) ($filters['action'] ?? ''));

        if (!in_array($status, ['all', 'active', 'inactive'], true)) {
            $status = 'all';
        }

        if (!in_array($movementType, ['ALL', 'ENTRADA', 'SALIDA', 'TRANSFERENCIA'], true)) {
            $errors['movement_type'][] = 'El tipo de movimiento no es válido.';
        }

        if (!in_array($movementStatus, ['ALL', 'BORRADOR', 'CONFIRMADO', 'ANULADO'], true)) {
            $errors['movement_status'][] = 'El estado de movimiento no es válido.';
        }

        if (Validator::length($module) > 80) {
            $errors['module'][] = 'El módulo no puede exceder 80 caracteres.';
        }

        if (Validator::length($action) > 120) {
            $errors['action'][] = 'La acción no puede exceder 120 caracteres.';
        }

        $productId = Validator::positiveId($filters['product_id'] ?? null);
        $warehouseId = Validator::positiveId($filters['warehouse_id'] ?? null);

        if ($report === 'kardex' && $productId === null) {
            $errors['product_id'][] = 'Selecciona un producto para generar el Kardex.';
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return [
            'q' => $q,
            'product_id' => $productId,
            'category_id' => Validator::positiveId($filters['category_id'] ?? null),
            'warehouse_id' => $warehouseId,
            'user_id' => Validator::positiveId($filters['user_id'] ?? null),
            'status' => $status,
            'movement_type' => $movementType === 'ALL' ? 'all' : $movementType,
            'movement_status' => $movementStatus === 'ALL' ? 'all' : $movementStatus,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'module' => $module,
            'action' => $action,
        ];
    }

    /** @param array<string, list<string>> $errors */
    private function date(mixed $value, string $field, array &$errors): ?string
    {
        $date = trim((string) ($value ?? ''));

        if ($date === '') {
            return null;
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $valid = $parsed instanceof DateTimeImmutable
            && $parsed->format('Y-m-d') === $date;

        if (!$valid) {
            $errors[$field][] = 'La fecha debe utilizar el formato AAAA-MM-DD.';

            return null;
        }

        return $date;
    }
}
