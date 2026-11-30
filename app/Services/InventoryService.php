<?php

declare(strict_types=1);

namespace App\Services;

use App\DAO\InventoryDAO;
use App\DTO\PaginatedResult;
use App\Exceptions\ConflictException;
use App\Exceptions\ValidationException;
use App\Validation\InventoryValidator;
use App\Validation\Validator;

final class InventoryService
{
    public function __construct(private readonly InventoryDAO $inventoryDAO)
    {
    }

    /** @param array<string, mixed> $filters */
    public function paginate(array $filters, int $page, int $perPage): PaginatedResult
    {
        $normalized = $this->normalizeInventoryFilters($filters);
        $result = $this->inventoryDAO->paginate($normalized, $page, $perPage);

        return new PaginatedResult($result['items'], $result['total'], $page, $perPage);
    }

    /** @param array<string, mixed> $filters @return array<string, mixed> */
    public function summary(array $filters): array
    {
        return $this->inventoryDAO->summary($this->normalizeInventoryFilters($filters));
    }

    /** @return array<string, mixed> */
    public function options(bool $includeInactive = false): array
    {
        return $this->inventoryDAO->options($includeInactive);
    }

    /** @return list<array<string, mixed>> */
    public function availability(int $warehouseId, ?string $query = null): array
    {
        if ($warehouseId <= 0) {
            throw new ValidationException([
                'warehouse_id' => ['Selecciona un almacén válido.'],
            ]);
        }

        $warehouse = $this->inventoryDAO->warehouseById($warehouseId);

        if ($warehouse === null) {
            throw new ValidationException([
                'warehouse_id' => ['El almacén seleccionado no existe.'],
            ]);
        }

        if (!(bool) $warehouse['activo']) {
            throw new ConflictException(
                "El almacén {$warehouse['codigo']} - {$warehouse['nombre']} está inactivo.",
                ['warehouse_id' => $warehouseId]
            );
        }

        return $this->inventoryDAO->availability($warehouseId, $query);
    }

    /** @param array<string, mixed> $filters */
    public function kardex(array $filters, int $page, int $perPage): PaginatedResult
    {
        $errors = [];
        $productId = Validator::positiveId($filters['product_id'] ?? null);
        $warehouseId = Validator::positiveId($filters['warehouse_id'] ?? null);
        $type = strtoupper(trim((string) ($filters['type'] ?? 'all')));
        $dateFrom = InventoryValidator::date($filters['date_from'] ?? null, 'date_from', 'La fecha inicial', $errors);
        $dateTo = InventoryValidator::date($filters['date_to'] ?? null, 'date_to', 'La fecha final', $errors);

        if ($productId === null) {
            $errors['product_id'][] = 'Selecciona un producto válido.';
        }

        if ($warehouseId === null) {
            $errors['warehouse_id'][] = 'Selecciona un almacén válido.';
        }

        if (!in_array($type, ['ALL', 'ENTRADA', 'SALIDA', 'TRANSFERENCIA'], true)) {
            $errors['type'][] = 'El tipo de movimiento no es válido.';
        }

        if ($dateFrom !== null && $dateTo !== null && $dateFrom > $dateTo) {
            $errors['date_to'][] = 'La fecha final debe ser igual o posterior a la fecha inicial.';
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $normalized = [
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'type' => $type === 'ALL' ? 'all' : $type,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];
        $result = $this->inventoryDAO->kardex($normalized, $page, $perPage);

        return new PaginatedResult($result['items'], $result['total'], $page, $perPage);
    }

    /** @param array<string, mixed> $filters @return array<string, mixed> */
    private function normalizeInventoryFilters(array $filters): array
    {
        $status = strtolower(trim((string) ($filters['stock_status'] ?? 'all')));

        return [
            'q' => trim((string) ($filters['q'] ?? '')),
            'product_id' => Validator::positiveId($filters['product_id'] ?? null),
            'warehouse_id' => Validator::positiveId($filters['warehouse_id'] ?? null),
            'category_id' => Validator::positiveId($filters['category_id'] ?? null),
            'stock_status' => in_array($status, ['all', 'available', 'low', 'out'], true)
                ? $status
                : 'all',
        ];
    }
}
