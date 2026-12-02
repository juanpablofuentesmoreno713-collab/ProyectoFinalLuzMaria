<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Request;
use App\DAO\InventoryDAO;
use App\DAO\MovementDAO;
use App\DTO\PaginatedResult;
use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Helpers\Decimal;
use App\Validation\CatalogValidator;
use App\Validation\InventoryValidator;
use App\Validation\Validator;
use DateTimeImmutable;
use PDO;
use PDOException;

final class MovementService
{
    private const MAX_STOCK = '999999999999.999';

    public function __construct(
        private readonly MovementDAO $movementDAO,
        private readonly InventoryDAO $inventoryDAO,
        private readonly AuditService $auditService,
        private readonly Database $database,
        private readonly Config $config
    ) {
    }

    /** @param array<string, mixed> $filters */
    public function paginate(array $filters, int $page, int $perPage): PaginatedResult
    {
        $normalized = $this->normalizeListFilters($filters);
        $result = $this->movementDAO->paginate($normalized, $page, $perPage);

        return new PaginatedResult($result['items'], $result['total'], $page, $perPage);
    }

    /** @return array<string, mixed> */
    public function find(int $id): array
    {
        $movement = $this->movementDAO->findById($id);

        if ($movement === null) {
            throw new NotFoundException('El movimiento solicitado no existe.');
        }

        return $movement;
    }

    /** @return array<string, mixed> */
    public function options(bool $includeInactive = false): array
    {
        return $this->movementDAO->options($includeInactive);
    }

    /** @param array<string, mixed> $data @return array{movement: array<string, mixed>, replayed: bool} */
    public function createEntry(array $data, int $actorId, Request $request): array
    {
        return $this->create('ENTRADA', $data, $actorId, $request);
    }

    /** @param array<string, mixed> $data @return array{movement: array<string, mixed>, replayed: bool} */
    public function createExit(array $data, int $actorId, Request $request): array
    {
        return $this->create('SALIDA', $data, $actorId, $request);
    }

    /** @param array<string, mixed> $data @return array{movement: array<string, mixed>, replayed: bool} */
    public function createTransfer(array $data, int $actorId, Request $request): array
    {
        return $this->create('TRANSFERENCIA', $data, $actorId, $request);
    }

    /**
     * Anula un movimiento confirmado mediante otro movimiento que revierte su
     * efecto. El original permanece inmutable y cambia a estado ANULADO.
     *
     * @param array<string, mixed> $data
     * @return array{original: array<string, mixed>, compensation: array<string, mixed>, replayed: bool}
     */
    public function cancel(int $movementId, array $data, int $actorId, Request $request): array
    {
        $normalized = $this->normalizeCancellation($data, $request);
        $key = $normalized['idempotency_key'];

        if ($key !== null) {
            $existing = $this->movementDAO->findByIdempotency($actorId, $key);

            if ($existing !== null) {
                $this->assertCancellationReplay($existing, $movementId, $normalized);

                return [
                    'original' => $this->find($movementId),
                    'compensation' => $existing,
                    'replayed' => true,
                ];
            }
        }

        try {
            $compensationId = $this->database->transaction(
                function (PDO $pdo) use ($movementId, $normalized, $actorId, $request): int {
                    $original = $this->movementDAO->findByIdForUpdate($movementId, $pdo);

                    if ($original === null) {
                        throw new NotFoundException('El movimiento que se intenta anular no existe.');
                    }

                    if ((bool) $original['es_compensatorio']) {
                        throw new ConflictException('Un movimiento compensatorio no puede anularse directamente.');
                    }

                    if ($original['estado'] !== 'CONFIRMADO') {
                        throw new ConflictException('El movimiento ya no se encuentra confirmado y no puede anularse.');
                    }

                    $existingCompensation = $this->movementDAO->findCompensationForUpdate($movementId, $pdo);

                    if ($existingCompensation !== null) {
                        throw new ConflictException(
                            'El movimiento ya cuenta con una anulación compensatoria.',
                            ['compensation_id' => $existingCompensation['id'], 'folio' => $existingCompensation['folio']]
                        );
                    }

                    $originalDetails = $this->movementDAO->details($movementId, $pdo, true);

                    if ($originalDetails === []) {
                        throw new ConflictException('El movimiento no contiene detalles que puedan revertirse.');
                    }

                    $productIds = array_map(
                        static fn (array $detail): int => (int) $detail['producto_id'],
                        $originalDetails
                    );
                    $products = $this->movementDAO->lockProducts($pdo, $productIds);
                    $this->assertProductsAvailable($products, $productIds, false);

                    [$compensationType, $originId, $destinationId] = $this->compensationRouting($original);
                    $warehouseIds = array_values(array_filter([$originId, $destinationId], static fn (?int $id): bool => $id !== null));
                    $warehouses = $this->movementDAO->lockWarehouses($pdo, $warehouseIds);
                    $this->assertWarehousesAvailable($warehouses, $warehouseIds, false);

                    $items = array_map(static fn (array $detail): array => [
                        'producto_id' => (int) $detail['producto_id'],
                        'cantidad' => (string) $detail['cantidad'],
                        'precio_unitario_referencia' => (string) ($detail['precio_unitario_referencia'] ?? '0.00'),
                    ], $originalDetails);
                    usort($items, static fn (array $a, array $b): int => $a['producto_id'] <=> $b['producto_id']);
                    $pairs = $this->stockPairs($items, $originId, $destinationId);
                    $stocks = $this->inventoryDAO->lockStockRows($pdo, $pairs);
                    $now = new DateTimeImmutable('now');
                    $folio = $this->movementDAO->nextFolio(
                        $pdo,
                        'ANULACION',
                        $this->folioPrefix('ANULACION'),
                        $now
                    );
                    $compensationId = $this->movementDAO->create([
                        'folio' => $folio,
                        'tipo' => $compensationType,
                        'estado' => 'CONFIRMADO',
                        'almacen_origen_id' => $originId,
                        'almacen_destino_id' => $destinationId,
                        'usuario_id' => $actorId,
                        'movimiento_compensado_id' => $movementId,
                        'es_compensatorio' => true,
                        'motivo' => $normalized['motivo'],
                        'observaciones' => $normalized['observaciones'],
                        'fecha_movimiento' => $now->format('Y-m-d H:i:s'),
                        'idempotency_key' => $normalized['idempotency_key'],
                    ], $pdo);

                    $snapshots = $this->applyStockChanges(
                        $pdo,
                        $compensationId,
                        $compensationType,
                        $items,
                        $products,
                        $stocks,
                        $originId,
                        $destinationId
                    );
                    $this->movementDAO->markAnnulled($movementId, $pdo);
                    $this->auditService->record(
                        $actorId,
                        'movimientos',
                        'movimiento_anulado',
                        'movimientos',
                        $movementId,
                        'Se anuló un movimiento mediante una operación compensatoria.',
                        [
                            'original_folio' => $original['folio'],
                            'compensation_id' => $compensationId,
                            'compensation_folio' => $folio,
                            'reason' => $normalized['motivo'],
                            'stock_changes' => $snapshots,
                        ],
                        $request,
                        $pdo,
                        true
                    );

                    return $compensationId;
                },
                $this->deadlockRetries()
            );
        } catch (ConflictException $exception) {
            // Dos anulaciones idénticas pueden competir por el mismo original.
            // La segunda ve el estado ANULADO después de esperar el bloqueo;
            // si la misma clave ya quedó confirmada, debe responder como replay.
            if ($key !== null) {
                $existing = $this->movementDAO->findByIdempotency($actorId, $key);

                if ($existing !== null) {
                    $this->assertCancellationReplay($existing, $movementId, $normalized);

                    return [
                        'original' => $this->find($movementId),
                        'compensation' => $existing,
                        'replayed' => true,
                    ];
                }
            }

            throw $exception;
        } catch (PDOException $exception) {
            if ($key !== null && $this->isDuplicateKey($exception)) {
                $existing = $this->movementDAO->findByIdempotency($actorId, $key);

                if ($existing !== null) {
                    $this->assertCancellationReplay($existing, $movementId, $normalized);

                    return [
                        'original' => $this->find($movementId),
                        'compensation' => $existing,
                        'replayed' => true,
                    ];
                }
            }

            throw $exception;
        }

        return [
            'original' => $this->find($movementId),
            'compensation' => $this->find($compensationId),
            'replayed' => false,
        ];
    }

    /** @param array<string, mixed> $data @return array{movement: array<string, mixed>, replayed: bool} */
    private function create(string $type, array $data, int $actorId, Request $request): array
    {
        $normalized = $this->normalizeMovement($type, $data, $request);
        $key = $normalized['idempotency_key'];

        if ($key !== null) {
            $existing = $this->movementDAO->findByIdempotency($actorId, $key);

            if ($existing !== null) {
                $this->assertCreationReplay($existing, $type, $normalized);

                return ['movement' => $existing, 'replayed' => true];
            }
        }

        try {
            $movementId = $this->database->transaction(
                function (PDO $pdo) use ($type, $normalized, $actorId, $request): int {
                    $warehouseIds = array_values(array_filter([
                        $normalized['almacen_origen_id'],
                        $normalized['almacen_destino_id'],
                    ], static fn (?int $id): bool => $id !== null));
                    $warehouses = $this->movementDAO->lockWarehouses($pdo, $warehouseIds);
                    $this->assertWarehousesAvailable($warehouses, $warehouseIds);

                    $productIds = array_map(
                        static fn (array $item): int => $item['producto_id'],
                        $normalized['detalles']
                    );
                    $products = $this->movementDAO->lockProducts($pdo, $productIds);
                    $this->assertProductsAvailable($products, $productIds);

                    $pairs = $this->stockPairs(
                        $normalized['detalles'],
                        $normalized['almacen_origen_id'],
                        $normalized['almacen_destino_id']
                    );
                    $stocks = $this->inventoryDAO->lockStockRows($pdo, $pairs);
                    $now = new DateTimeImmutable('now');
                    $folio = $this->movementDAO->nextFolio(
                        $pdo,
                        $type,
                        $this->folioPrefix($type),
                        $now
                    );
                    $movementId = $this->movementDAO->create([
                        'folio' => $folio,
                        'tipo' => $type,
                        'estado' => 'CONFIRMADO',
                        'almacen_origen_id' => $normalized['almacen_origen_id'],
                        'almacen_destino_id' => $normalized['almacen_destino_id'],
                        'usuario_id' => $actorId,
                        'movimiento_compensado_id' => null,
                        'es_compensatorio' => false,
                        'motivo' => $normalized['motivo'],
                        'observaciones' => $normalized['observaciones'],
                        'fecha_movimiento' => $now->format('Y-m-d H:i:s'),
                        'idempotency_key' => $normalized['idempotency_key'],
                    ], $pdo);
                    $snapshots = $this->applyStockChanges(
                        $pdo,
                        $movementId,
                        $type,
                        $normalized['detalles'],
                        $products,
                        $stocks,
                        $normalized['almacen_origen_id'],
                        $normalized['almacen_destino_id']
                    );
                    $this->auditService->record(
                        $actorId,
                        'movimientos',
                        'movimiento_confirmado',
                        'movimientos',
                        $movementId,
                        'Se registró y confirmó un movimiento de inventario.',
                        [
                            'folio' => $folio,
                            'type' => $type,
                            'origin_id' => $normalized['almacen_origen_id'],
                            'destination_id' => $normalized['almacen_destino_id'],
                            'reason' => $normalized['motivo'],
                            'stock_changes' => $snapshots,
                        ],
                        $request,
                        $pdo,
                        true
                    );

                    return $movementId;
                },
                $this->deadlockRetries()
            );
        } catch (PDOException $exception) {
            if ($key !== null && $this->isDuplicateKey($exception)) {
                $existing = $this->movementDAO->findByIdempotency($actorId, $key);

                if ($existing !== null) {
                    $this->assertCreationReplay($existing, $type, $normalized);

                    return ['movement' => $existing, 'replayed' => true];
                }
            }

            throw $exception;
        }

        return ['movement' => $this->find($movementId), 'replayed' => false];
    }

    /**
     * @param list<array<string, mixed>> $items
     * @param array<int, array<string, mixed>> $products
     * @param array<string, string> $stocks
     * @return list<array<string, mixed>>
     */
    private function applyStockChanges(
        PDO $pdo,
        int $movementId,
        string $type,
        array $items,
        array $products,
        array $stocks,
        ?int $originId,
        ?int $destinationId
    ): array {
        $changes = [];

        foreach ($items as $item) {
            $productId = (int) $item['producto_id'];
            $quantity = (string) $item['cantidad'];
            $product = $products[$productId];
            $originSnapshot = null;
            $destinationSnapshot = null;

            if ($type === 'ENTRADA') {
                $destinationKey = $this->stockKey((int) $destinationId, $productId);
                $this->assertStockCapacity(
                    $product,
                    $stocks[$destinationKey],
                    $quantity,
                    (int) $destinationId
                );
                $destinationSnapshot = $this->inventoryDAO->increase(
                    $pdo,
                    $productId,
                    (int) $destinationId,
                    $quantity,
                    $stocks[$destinationKey]
                );
                $stocks[$destinationKey] = $destinationSnapshot['after'];
            } elseif ($type === 'SALIDA') {
                $originKey = $this->stockKey((int) $originId, $productId);
                $originSnapshot = $this->inventoryDAO->decrease(
                    $pdo,
                    $productId,
                    (int) $originId,
                    $quantity,
                    $stocks[$originKey]
                );

                if ($originSnapshot === null) {
                    throw $this->insufficientStock($product, $quantity, $stocks[$originKey], (int) $originId);
                }

                $stocks[$originKey] = $originSnapshot['after'];
            } else {
                $originKey = $this->stockKey((int) $originId, $productId);
                $destinationKey = $this->stockKey((int) $destinationId, $productId);
                $originSnapshot = $this->inventoryDAO->decrease(
                    $pdo,
                    $productId,
                    (int) $originId,
                    $quantity,
                    $stocks[$originKey]
                );

                if ($originSnapshot === null) {
                    throw $this->insufficientStock($product, $quantity, $stocks[$originKey], (int) $originId);
                }

                $stocks[$originKey] = $originSnapshot['after'];
                $this->assertStockCapacity(
                    $product,
                    $stocks[$destinationKey],
                    $quantity,
                    (int) $destinationId
                );
                $destinationSnapshot = $this->inventoryDAO->increase(
                    $pdo,
                    $productId,
                    (int) $destinationId,
                    $quantity,
                    $stocks[$destinationKey]
                );
                $stocks[$destinationKey] = $destinationSnapshot['after'];
            }

            $referencePrice = (string) ($item['precio_unitario_referencia'] ?? $product['precio_unitario']);
            $this->movementDAO->addDetail([
                'movimiento_id' => $movementId,
                'producto_id' => $productId,
                'cantidad' => $quantity,
                'precio_unitario_referencia' => $referencePrice,
                'stock_origen_anterior' => $originSnapshot['before'] ?? null,
                'stock_origen_resultante' => $originSnapshot['after'] ?? null,
                'stock_destino_anterior' => $destinationSnapshot['before'] ?? null,
                'stock_destino_resultante' => $destinationSnapshot['after'] ?? null,
            ], $pdo);
            $changes[] = [
                'product_id' => $productId,
                'sku' => $product['sku'],
                'quantity' => $quantity,
                'origin' => $originSnapshot,
                'destination' => $destinationSnapshot,
            ];
        }

        return $changes;
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function normalizeMovement(string $type, array $data, Request $request): array
    {
        $errors = [];
        $originId = Validator::positiveId($data['almacen_origen_id'] ?? null);
        $destinationId = Validator::positiveId($data['almacen_destino_id'] ?? null);
        $reason = CatalogValidator::text($data['motivo'] ?? null, 'motivo', 'El motivo', 3, 255, $errors);
        $notes = CatalogValidator::text(
            $data['observaciones'] ?? null,
            'observaciones',
            'Las observaciones',
            0,
            4000,
            $errors,
            false
        );
        $idempotencyKey = InventoryValidator::idempotencyKey(
            $request->header('idempotency-key') ?? ($data['idempotency_key'] ?? null),
            $errors
        );

        if ($type === 'ENTRADA') {
            $originId = null;

            if ($destinationId === null) {
                $errors['almacen_destino_id'][] = 'Selecciona el almacén de destino.';
            }
        } elseif ($type === 'SALIDA') {
            $destinationId = null;

            if ($originId === null) {
                $errors['almacen_origen_id'][] = 'Selecciona el almacén de origen.';
            }
        } else {
            if ($originId === null) {
                $errors['almacen_origen_id'][] = 'Selecciona el almacén de origen.';
            }

            if ($destinationId === null) {
                $errors['almacen_destino_id'][] = 'Selecciona el almacén de destino.';
            }

            if ($originId !== null && $destinationId !== null && $originId === $destinationId) {
                $errors['almacen_destino_id'][] = 'El almacén destino debe ser diferente del almacén origen.';
            }
        }

        $rawItems = $data['detalles'] ?? null;
        $maxItems = max(1, (int) $this->config->get('inventory.max_movement_items', 100));

        if (!is_array($rawItems) || $rawItems === []) {
            $errors['detalles'][] = 'Agrega al menos un producto al movimiento.';
            $rawItems = [];
        } elseif (count($rawItems) > $maxItems) {
            $errors['detalles'][] = "Un movimiento admite como máximo {$maxItems} productos.";
        }

        $items = [];
        $seen = [];

        foreach ($rawItems as $index => $rawItem) {
            if (!is_array($rawItem)) {
                $errors["detalles.{$index}"][] = 'El detalle no es válido.';
                continue;
            }

            $productId = Validator::positiveId($rawItem['producto_id'] ?? null);
            $quantity = InventoryValidator::positiveQuantity(
                $rawItem['cantidad'] ?? null,
                "detalles.{$index}.cantidad",
                'La cantidad',
                $errors
            );

            if ($productId === null) {
                $errors["detalles.{$index}.producto_id"][] = 'Selecciona un producto válido.';
            } elseif (isset($seen[$productId])) {
                $errors["detalles.{$index}.producto_id"][] = 'El producto está repetido en el movimiento.';
            } else {
                $seen[$productId] = true;
            }

            if ($productId !== null && $quantity !== null && !InventoryValidator::isZero($quantity)) {
                $items[] = ['producto_id' => $productId, 'cantidad' => $quantity];
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        usort($items, static fn (array $a, array $b): int => $a['producto_id'] <=> $b['producto_id']);

        return [
            'almacen_origen_id' => $originId,
            'almacen_destino_id' => $destinationId,
            'motivo' => $reason,
            'observaciones' => $notes !== '' ? $notes : null,
            'detalles' => $items,
            'idempotency_key' => $idempotencyKey,
        ];
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function normalizeCancellation(array $data, Request $request): array
    {
        $errors = [];
        $reason = CatalogValidator::text(
            $data['motivo'] ?? null,
            'motivo',
            'El motivo de anulación',
            3,
            255,
            $errors
        );
        $notes = CatalogValidator::text(
            $data['observaciones'] ?? null,
            'observaciones',
            'Las observaciones',
            0,
            4000,
            $errors,
            false
        );
        $key = InventoryValidator::idempotencyKey(
            $request->header('idempotency-key') ?? ($data['idempotency_key'] ?? null),
            $errors
        );

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return [
            'motivo' => $reason,
            'observaciones' => $notes !== '' ? $notes : null,
            'idempotency_key' => $key,
        ];
    }

    /** @param array<string, mixed> $filters @return array<string, mixed> */
    private function normalizeListFilters(array $filters): array
    {
        $errors = [];
        $type = strtoupper(trim((string) ($filters['type'] ?? 'all')));
        $state = strtoupper(trim((string) ($filters['state'] ?? 'all')));
        $dateFrom = InventoryValidator::date($filters['date_from'] ?? null, 'date_from', 'La fecha inicial', $errors);
        $dateTo = InventoryValidator::date($filters['date_to'] ?? null, 'date_to', 'La fecha final', $errors);

        if ($dateFrom !== null && $dateTo !== null && $dateFrom > $dateTo) {
            $errors['date_to'][] = 'La fecha final debe ser igual o posterior a la fecha inicial.';
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return [
            'q' => trim((string) ($filters['q'] ?? '')),
            'type' => in_array($type, ['ENTRADA', 'SALIDA', 'TRANSFERENCIA'], true) ? $type : 'all',
            'state' => in_array($state, ['CONFIRMADO', 'ANULADO'], true) ? $state : 'all',
            'warehouse_id' => Validator::positiveId($filters['warehouse_id'] ?? null),
            'product_id' => Validator::positiveId($filters['product_id'] ?? null),
            'user_id' => Validator::positiveId($filters['user_id'] ?? null),
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];
    }

    /** @param array<int, array<string, mixed>> $products @param list<int> $requestedIds */
    private function assertProductsAvailable(
        array $products,
        array $requestedIds,
        bool $requireActive = true
    ): void
    {
        foreach (array_values(array_unique($requestedIds)) as $productId) {
            $product = $products[$productId] ?? null;

            if ($product === null) {
                throw new ValidationException([
                    'detalles' => ["El producto con ID {$productId} no existe."],
                ]);
            }

            if ($requireActive && (!(bool) $product['activo'] || !(bool) $product['categoria_activa'])) {
                throw new ConflictException(
                    "El producto {$product['sku']} - {$product['nombre']} está inactivo y no puede participar en el movimiento.",
                    ['product_id' => $productId]
                );
            }
        }
    }

    /** @param array<int, array<string, mixed>> $warehouses @param list<int> $requestedIds */
    private function assertWarehousesAvailable(
        array $warehouses,
        array $requestedIds,
        bool $requireActive = true
    ): void
    {
        foreach (array_values(array_unique($requestedIds)) as $warehouseId) {
            $warehouse = $warehouses[$warehouseId] ?? null;

            if ($warehouse === null) {
                throw new ValidationException([
                    'almacenes' => ["El almacén con ID {$warehouseId} no existe."],
                ]);
            }

            if ($requireActive && !(bool) $warehouse['activo']) {
                throw new ConflictException(
                    "El almacén {$warehouse['codigo']} - {$warehouse['nombre']} está inactivo.",
                    ['warehouse_id' => $warehouseId]
                );
            }
        }
    }

    /**
     * @param list<array<string, mixed>> $items
     * @return list<array{producto_id: int, almacen_id: int}>
     */
    private function stockPairs(array $items, ?int $originId, ?int $destinationId): array
    {
        $pairs = [];

        foreach ($items as $item) {
            $productId = (int) $item['producto_id'];

            if ($originId !== null) {
                $pairs[] = ['producto_id' => $productId, 'almacen_id' => $originId];
            }

            if ($destinationId !== null) {
                $pairs[] = ['producto_id' => $productId, 'almacen_id' => $destinationId];
            }
        }

        return $pairs;
    }

    /** @param array<string, mixed> $original @return array{0: string, 1: ?int, 2: ?int} */
    private function compensationRouting(array $original): array
    {
        return match ($original['tipo']) {
            'ENTRADA' => ['SALIDA', (int) $original['almacen_destino_id'], null],
            'SALIDA' => ['ENTRADA', null, (int) $original['almacen_origen_id']],
            'TRANSFERENCIA' => [
                'TRANSFERENCIA',
                (int) $original['almacen_destino_id'],
                (int) $original['almacen_origen_id'],
            ],
            default => throw new ConflictException('El tipo del movimiento original no puede compensarse.'),
        };
    }

    /** @param array<string, mixed> $product */
    private function assertStockCapacity(
        array $product,
        string $current,
        string $quantity,
        int $warehouseId
    ): void {
        $result = Decimal::add($current, $quantity);

        if (Decimal::compare($result, self::MAX_STOCK) > 0) {
            throw new ConflictException(
                "La existencia resultante para {$product['sku']} - {$product['nombre']} excede el máximo admitido.",
                [
                    'product_id' => $product['id'],
                    'warehouse_id' => $warehouseId,
                    'current' => $current,
                    'requested' => $quantity,
                    'maximum' => self::MAX_STOCK,
                ]
            );
        }
    }

    /** @param array<string, mixed> $product */
    private function insufficientStock(array $product, string $requested, string $available, int $warehouseId): ConflictException
    {
        return new ConflictException(
            "Existencia insuficiente para {$product['sku']} - {$product['nombre']}.",
            [
                'product_id' => $product['id'],
                'warehouse_id' => $warehouseId,
                'requested' => $requested,
                'available' => $available,
            ]
        );
    }

    /**
     * Una clave de idempotencia solo puede repetirse con el mismo contenido
     * lógico. Esto evita devolver silenciosamente un movimiento diferente si
     * el cliente reutiliza por error una clave después de editar el formulario.
     *
     * @param array<string, mixed> $existing
     * @param array<string, mixed> $normalized
     */
    private function assertCreationReplay(array $existing, string $expectedType, array $normalized): void
    {
        $sameOperation = !(bool) $existing['es_compensatorio']
            && $existing['tipo'] === $expectedType
            && ($existing['origen']['id'] ?? null) === $normalized['almacen_origen_id']
            && ($existing['destino']['id'] ?? null) === $normalized['almacen_destino_id']
            && (string) $existing['motivo'] === (string) $normalized['motivo']
            && ($existing['observaciones'] ?? null) === ($normalized['observaciones'] ?? null)
            && $this->sameDetails($existing['detalles'] ?? [], $normalized['detalles']);

        if (!$sameOperation) {
            throw new ConflictException(
                'La clave de idempotencia ya fue utilizada para una solicitud diferente.',
                ['movement_id' => $existing['id'], 'folio' => $existing['folio']]
            );
        }
    }

    /**
     * @param array<string, mixed> $existing
     * @param array<string, mixed> $normalized
     */
    private function assertCancellationReplay(array $existing, int $originalId, array $normalized): void
    {
        $sameOperation = (bool) $existing['es_compensatorio']
            && (int) ($existing['movimiento_compensado_id'] ?? 0) === $originalId
            && (string) $existing['motivo'] === (string) $normalized['motivo']
            && ($existing['observaciones'] ?? null) === ($normalized['observaciones'] ?? null);

        if (!$sameOperation) {
            throw new ConflictException(
                'La clave de idempotencia ya fue utilizada para una solicitud diferente.',
                ['movement_id' => $existing['id'], 'folio' => $existing['folio']]
            );
        }
    }

    /**
     * @param list<array<string, mixed>> $existingDetails
     * @param list<array<string, mixed>> $requestedDetails
     */
    private function sameDetails(array $existingDetails, array $requestedDetails): bool
    {
        if (count($existingDetails) !== count($requestedDetails)) {
            return false;
        }

        $existingByProduct = [];

        foreach ($existingDetails as $detail) {
            $existingByProduct[(int) ($detail['producto_id'] ?? 0)] = (string) ($detail['cantidad'] ?? '0.000');
        }

        foreach ($requestedDetails as $detail) {
            $productId = (int) ($detail['producto_id'] ?? 0);

            if (!isset($existingByProduct[$productId])
                || Decimal::compare($existingByProduct[$productId], (string) $detail['cantidad']) !== 0) {
                return false;
            }
        }

        return true;
    }

    private function folioPrefix(string $type): string
    {
        $prefixes = $this->config->get('inventory.folio_prefixes', []);

        return is_array($prefixes) && isset($prefixes[$type])
            ? (string) $prefixes[$type]
            : substr($type, 0, 3);
    }

    private function deadlockRetries(): int
    {
        return max(1, (int) $this->config->get('inventory.deadlock_retries', 3));
    }

    private function stockKey(int $warehouseId, int $productId): string
    {
        return $warehouseId . ':' . $productId;
    }

    private function isDuplicateKey(PDOException $exception): bool
    {
        $driverCode = isset($exception->errorInfo[1]) ? (int) $exception->errorInfo[1] : 0;

        return (string) $exception->getCode() === '23000' && $driverCode === 1062;
    }
}
