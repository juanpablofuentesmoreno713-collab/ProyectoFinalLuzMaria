<?php

declare(strict_types=1);

namespace App\DAO;

use PDO;
use PDOStatement;

final class MovementDAO extends AbstractDAO
{
    /**
     * @param array<string, mixed> $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $parameters] = $this->buildFilters($filters);
        $count = $this->pdo()->prepare(
            'SELECT COUNT(*)
             FROM movimientos m
             INNER JOIN usuarios u ON u.id = m.usuario_id
             LEFT JOIN almacenes ao ON ao.id = m.almacen_origen_id
             LEFT JOIN almacenes ad ON ad.id = m.almacen_destino_id
             ' . $where
        );
        $this->bind($count, $parameters);
        $count->execute();
        $total = (int) $count->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);

        $statement = $this->pdo()->prepare(
            'SELECT m.id, m.folio, m.tipo, m.estado, m.motivo, m.observaciones,
                    m.fecha_movimiento, m.created_at, m.updated_at,
                    m.es_compensatorio, m.movimiento_compensado_id,
                    m.idempotency_key,
                    u.id AS usuario_id, u.nombre AS usuario_nombre,
                    ao.id AS origen_id, ao.codigo AS origen_codigo, ao.nombre AS origen_nombre,
                    ad.id AS destino_id, ad.codigo AS destino_codigo, ad.nombre AS destino_nombre,
                    original.folio AS folio_original,
                    compensacion.id AS compensacion_id,
                    compensacion.folio AS folio_compensacion,
                    COALESCE(agg.productos_count, 0) AS productos_count,
                    COALESCE(agg.cantidad_total, 0.000) AS cantidad_total,
                    COALESCE(agg.valor_referencial, 0.00) AS valor_referencial
             FROM movimientos m
             INNER JOIN usuarios u ON u.id = m.usuario_id
             LEFT JOIN almacenes ao ON ao.id = m.almacen_origen_id
             LEFT JOIN almacenes ad ON ad.id = m.almacen_destino_id
             LEFT JOIN movimientos original ON original.id = m.movimiento_compensado_id
             LEFT JOIN movimientos compensacion ON compensacion.movimiento_compensado_id = m.id
             LEFT JOIN (
                SELECT movimiento_id,
                       COUNT(*) AS productos_count,
                       SUM(cantidad) AS cantidad_total,
                       SUM(cantidad * COALESCE(precio_unitario_referencia, 0.00)) AS valor_referencial
                FROM detalle_movimientos
                GROUP BY movimiento_id
             ) agg ON agg.movimiento_id = m.id
             ' . $where . '
             ORDER BY m.fecha_movimiento DESC, m.id DESC
             LIMIT :limit OFFSET :offset'
        );
        $this->bind($statement, $parameters);
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => array_map([$this, 'mapHeader'], $statement->fetchAll()),
            'total' => $total,
        ];
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id, ?PDO $pdo = null): ?array
    {
        $pdo ??= $this->pdo();
        $statement = $pdo->prepare(
            'SELECT m.id, m.folio, m.tipo, m.estado, m.motivo, m.observaciones,
                    m.fecha_movimiento, m.created_at, m.updated_at,
                    m.es_compensatorio, m.movimiento_compensado_id,
                    m.idempotency_key,
                    u.id AS usuario_id, u.nombre AS usuario_nombre,
                    ao.id AS origen_id, ao.codigo AS origen_codigo, ao.nombre AS origen_nombre,
                    ad.id AS destino_id, ad.codigo AS destino_codigo, ad.nombre AS destino_nombre,
                    original.folio AS folio_original,
                    compensacion.id AS compensacion_id,
                    compensacion.folio AS folio_compensacion,
                    COALESCE(agg.productos_count, 0) AS productos_count,
                    COALESCE(agg.cantidad_total, 0.000) AS cantidad_total,
                    COALESCE(agg.valor_referencial, 0.00) AS valor_referencial
             FROM movimientos m
             INNER JOIN usuarios u ON u.id = m.usuario_id
             LEFT JOIN almacenes ao ON ao.id = m.almacen_origen_id
             LEFT JOIN almacenes ad ON ad.id = m.almacen_destino_id
             LEFT JOIN movimientos original ON original.id = m.movimiento_compensado_id
             LEFT JOIN movimientos compensacion ON compensacion.movimiento_compensado_id = m.id
             LEFT JOIN (
                SELECT movimiento_id,
                       COUNT(*) AS productos_count,
                       SUM(cantidad) AS cantidad_total,
                       SUM(cantidad * COALESCE(precio_unitario_referencia, 0.00)) AS valor_referencial
                FROM detalle_movimientos
                GROUP BY movimiento_id
             ) agg ON agg.movimiento_id = m.id
             WHERE m.id = :id
             LIMIT 1'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();

        if (!is_array($row)) {
            return null;
        }

        $movement = $this->mapHeader($row);
        $movement['detalles'] = $this->details($id, $pdo);

        return $movement;
    }

    /** @return array<string, mixed>|null */
    public function findByIdForUpdate(int $id, PDO $pdo): ?array
    {
        $statement = $pdo->prepare(
            'SELECT id, folio, tipo, estado, almacen_origen_id, almacen_destino_id,
                    usuario_id, movimiento_compensado_id, es_compensatorio,
                    motivo, observaciones, fecha_movimiento, idempotency_key,
                    created_at, updated_at
             FROM movimientos
             WHERE id = :id
             FOR UPDATE'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();

        return is_array($row) ? $this->mapLockedHeader($row) : null;
    }

    /** @return array<string, mixed>|null */
    public function findByIdempotency(int $userId, string $key, ?PDO $pdo = null): ?array
    {
        $pdo ??= $this->pdo();
        $statement = $pdo->prepare(
            'SELECT id
             FROM movimientos
             WHERE usuario_id = :user_id AND idempotency_key = :idempotency_key
             LIMIT 1'
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->bindValue(':idempotency_key', $key);
        $statement->execute();
        $id = $statement->fetchColumn();

        return $id !== false ? $this->findById((int) $id, $pdo) : null;
    }

    /** @return list<array<string, mixed>> */
    public function details(int $movementId, ?PDO $pdo = null, bool $forUpdate = false): array
    {
        $pdo ??= $this->pdo();
        $sql = 'SELECT d.id, d.movimiento_id, d.producto_id,
                       p.sku, p.nombre AS producto_nombre, p.unidad_medida,
                       d.cantidad, d.precio_unitario_referencia,
                       d.stock_origen_anterior, d.stock_origen_resultante,
                       d.stock_destino_anterior, d.stock_destino_resultante,
                       d.created_at
                FROM detalle_movimientos d
                INNER JOIN productos p ON p.id = d.producto_id
                WHERE d.movimiento_id = :movement_id
                ORDER BY p.nombre ASC, p.id ASC';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $statement = $pdo->prepare($sql);
        $statement->bindValue(':movement_id', $movementId, PDO::PARAM_INT);
        $statement->execute();

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'movimiento_id' => (int) $row['movimiento_id'],
            'producto_id' => (int) $row['producto_id'],
            'sku' => (string) $row['sku'],
            'producto_nombre' => (string) $row['producto_nombre'],
            'unidad_medida' => (string) $row['unidad_medida'],
            'cantidad' => (string) $row['cantidad'],
            'precio_unitario_referencia' => $row['precio_unitario_referencia'] !== null
                ? (string) $row['precio_unitario_referencia']
                : null,
            'stock_origen_anterior' => $row['stock_origen_anterior'] !== null ? (string) $row['stock_origen_anterior'] : null,
            'stock_origen_resultante' => $row['stock_origen_resultante'] !== null ? (string) $row['stock_origen_resultante'] : null,
            'stock_destino_anterior' => $row['stock_destino_anterior'] !== null ? (string) $row['stock_destino_anterior'] : null,
            'stock_destino_resultante' => $row['stock_destino_resultante'] !== null ? (string) $row['stock_destino_resultante'] : null,
            'created_at' => (string) $row['created_at'],
        ], $statement->fetchAll());
    }

    /**
     * @param list<int> $ids
     * @return array<int, array<string, mixed>>
     */
    public function lockProducts(PDO $pdo, array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids, SORT_NUMERIC);

        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $statement = $pdo->prepare(
            "SELECT p.id, p.sku, p.nombre, p.unidad_medida, p.precio_unitario,
                    p.stock_minimo, p.activo, c.activo AS categoria_activa
             FROM productos p
             INNER JOIN categorias c ON c.id = p.categoria_id
             WHERE p.id IN ({$placeholders})
             ORDER BY p.id ASC
             FOR UPDATE"
        );
        $statement->execute($ids);
        $result = [];

        foreach ($statement->fetchAll() as $row) {
            $id = (int) $row['id'];
            $result[$id] = [
                'id' => $id,
                'sku' => (string) $row['sku'],
                'nombre' => (string) $row['nombre'],
                'unidad_medida' => (string) $row['unidad_medida'],
                'precio_unitario' => (string) $row['precio_unitario'],
                'stock_minimo' => (string) $row['stock_minimo'],
                'activo' => (bool) $row['activo'],
                'categoria_activa' => (bool) $row['categoria_activa'],
            ];
        }

        return $result;
    }

    /**
     * @param list<int> $ids
     * @return array<int, array<string, mixed>>
     */
    public function lockWarehouses(PDO $pdo, array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids, SORT_NUMERIC);

        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $statement = $pdo->prepare(
            "SELECT id, codigo, nombre, ubicacion, activo
             FROM almacenes
             WHERE id IN ({$placeholders})
             ORDER BY id ASC
             FOR UPDATE"
        );
        $statement->execute($ids);
        $result = [];

        foreach ($statement->fetchAll() as $row) {
            $id = (int) $row['id'];
            $result[$id] = [
                'id' => $id,
                'codigo' => (string) $row['codigo'],
                'nombre' => (string) $row['nombre'],
                'ubicacion' => $row['ubicacion'] !== null ? (string) $row['ubicacion'] : null,
                'activo' => (bool) $row['activo'],
            ];
        }

        return $result;
    }

    public function nextFolio(PDO $pdo, string $sequenceType, string $prefix, \DateTimeImmutable $date): string
    {
        $statement = $pdo->prepare(
            'INSERT INTO folio_secuencias (fecha, tipo, ultimo_numero)
             VALUES (:fecha, :tipo, 1)
             ON DUPLICATE KEY UPDATE ultimo_numero = ultimo_numero + 1'
        );
        $statement->bindValue(':fecha', $date->format('Y-m-d'));
        $statement->bindValue(':tipo', $sequenceType);
        $statement->execute();

        $select = $pdo->prepare(
            'SELECT ultimo_numero
             FROM folio_secuencias
             WHERE fecha = :fecha AND tipo = :tipo
             FOR UPDATE'
        );
        $select->bindValue(':fecha', $date->format('Y-m-d'));
        $select->bindValue(':tipo', $sequenceType);
        $select->execute();
        $number = (int) $select->fetchColumn();

        return sprintf('%s-%s-%06d', $prefix, $date->format('Ymd'), $number);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, PDO $pdo): int
    {
        $statement = $pdo->prepare(
            'INSERT INTO movimientos (
                folio, tipo, estado, almacen_origen_id, almacen_destino_id,
                usuario_id, movimiento_compensado_id, es_compensatorio,
                motivo, observaciones, fecha_movimiento, idempotency_key
             ) VALUES (
                :folio, :tipo, :estado, :origin_id, :destination_id,
                :user_id, :compensated_id, :is_compensatory,
                :reason, :notes, :movement_date, :idempotency_key
             )'
        );
        $statement->bindValue(':folio', $data['folio']);
        $statement->bindValue(':tipo', $data['tipo']);
        $statement->bindValue(':estado', $data['estado'] ?? 'CONFIRMADO');
        $this->bindNullableInt($statement, ':origin_id', $data['almacen_origen_id'] ?? null);
        $this->bindNullableInt($statement, ':destination_id', $data['almacen_destino_id'] ?? null);
        $statement->bindValue(':user_id', $data['usuario_id'], PDO::PARAM_INT);
        $this->bindNullableInt($statement, ':compensated_id', $data['movimiento_compensado_id'] ?? null);
        $statement->bindValue(':is_compensatory', !empty($data['es_compensatorio']) ? 1 : 0, PDO::PARAM_INT);
        $statement->bindValue(':reason', $data['motivo']);
        $statement->bindValue(
            ':notes',
            $data['observaciones'] ?? null,
            ($data['observaciones'] ?? null) === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
        $statement->bindValue(':movement_date', $data['fecha_movimiento']);
        $statement->bindValue(
            ':idempotency_key',
            $data['idempotency_key'] ?? null,
            ($data['idempotency_key'] ?? null) === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
        $statement->execute();

        return (int) $pdo->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function addDetail(array $data, PDO $pdo): int
    {
        $statement = $pdo->prepare(
            'INSERT INTO detalle_movimientos (
                movimiento_id, producto_id, cantidad, precio_unitario_referencia,
                stock_origen_anterior, stock_origen_resultante,
                stock_destino_anterior, stock_destino_resultante
             ) VALUES (
                :movement_id, :product_id, :quantity, :reference_price,
                :origin_before, :origin_after,
                :destination_before, :destination_after
             )'
        );
        $statement->bindValue(':movement_id', $data['movimiento_id'], PDO::PARAM_INT);
        $statement->bindValue(':product_id', $data['producto_id'], PDO::PARAM_INT);
        $statement->bindValue(':quantity', $data['cantidad']);
        $statement->bindValue(':reference_price', $data['precio_unitario_referencia']);
        $this->bindNullableString($statement, ':origin_before', $data['stock_origen_anterior'] ?? null);
        $this->bindNullableString($statement, ':origin_after', $data['stock_origen_resultante'] ?? null);
        $this->bindNullableString($statement, ':destination_before', $data['stock_destino_anterior'] ?? null);
        $this->bindNullableString($statement, ':destination_after', $data['stock_destino_resultante'] ?? null);
        $statement->execute();

        return (int) $pdo->lastInsertId();
    }

    /** @return array<string, mixed>|null */
    public function findCompensationForUpdate(int $movementId, PDO $pdo): ?array
    {
        $statement = $pdo->prepare(
            'SELECT id, folio, estado, usuario_id, movimiento_compensado_id
             FROM movimientos
             WHERE movimiento_compensado_id = :movement_id
             LIMIT 1
             FOR UPDATE'
        );
        $statement->bindValue(':movement_id', $movementId, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();

        if (!is_array($row)) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'folio' => (string) $row['folio'],
            'estado' => (string) $row['estado'],
            'usuario_id' => (int) $row['usuario_id'],
            'movimiento_compensado_id' => (int) $row['movimiento_compensado_id'],
        ];
    }

    public function markAnnulled(int $movementId, PDO $pdo): void
    {
        $statement = $pdo->prepare(
            "UPDATE movimientos SET estado = 'ANULADO' WHERE id = :id AND estado = 'CONFIRMADO'"
        );
        $statement->bindValue(':id', $movementId, PDO::PARAM_INT);
        $statement->execute();
    }

    /** @return array{products: list<array<string, mixed>>, warehouses: list<array<string, mixed>>, users: list<array<string, mixed>>} */
    public function options(bool $includeInactive = false): array
    {
        $productWhere = $includeInactive ? '1 = 1' : 'p.activo = 1 AND c.activo = 1';
        $warehouseWhere = $includeInactive ? '1 = 1' : 'activo = 1';
        $products = $this->pdo()->query(
            'SELECT p.id, p.sku, p.nombre, p.unidad_medida, p.precio_unitario,
                    p.stock_minimo, p.activo, c.activo AS categoria_activa
             FROM productos p
             INNER JOIN categorias c ON c.id = p.categoria_id
             WHERE ' . $productWhere . '
             ORDER BY p.nombre ASC, p.id ASC'
        )->fetchAll();
        $warehouses = $this->pdo()->query(
            'SELECT id, codigo, nombre, ubicacion, activo
             FROM almacenes
             WHERE ' . $warehouseWhere . '
             ORDER BY nombre ASC, id ASC'
        )->fetchAll();
        $users = $this->pdo()->query(
            'SELECT DISTINCT u.id, u.nombre
             FROM usuarios u
             INNER JOIN movimientos m ON m.usuario_id = u.id
             ORDER BY u.nombre ASC, u.id ASC'
        )->fetchAll();

        return [
            'products' => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'],
                'sku' => (string) $row['sku'],
                'nombre' => (string) $row['nombre'],
                'unidad_medida' => (string) $row['unidad_medida'],
                'precio_unitario' => (string) $row['precio_unitario'],
                'stock_minimo' => (string) $row['stock_minimo'],
                'activo' => (bool) $row['activo'] && (bool) $row['categoria_activa'],
            ], $products),
            'warehouses' => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'],
                'codigo' => (string) $row['codigo'],
                'nombre' => (string) $row['nombre'],
                'ubicacion' => $row['ubicacion'] !== null ? (string) $row['ubicacion'] : null,
                'activo' => (bool) $row['activo'],
            ], $warehouses),
            'users' => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'],
                'nombre' => (string) $row['nombre'],
            ], $users),
        ];
    }

    /** @param array<string, mixed> $filters @return array{0: string, 1: array<string, string|int>} */
    private function buildFilters(array $filters): array
    {
        $conditions = ['1 = 1'];
        $parameters = [];
        $q = trim((string) ($filters['q'] ?? ''));
        $type = (string) ($filters['type'] ?? 'all');
        $state = (string) ($filters['state'] ?? 'all');
        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);
        $productId = (int) ($filters['product_id'] ?? 0);
        $userId = (int) ($filters['user_id'] ?? 0);
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        if ($q !== '') {
            $conditions[] = '(m.folio LIKE :q_folio OR m.motivo LIKE :q_reason OR m.observaciones LIKE :q_notes
                OR u.nombre LIKE :q_user OR ao.nombre LIKE :q_origin OR ad.nombre LIKE :q_destination
                OR EXISTS (
                    SELECT 1 FROM detalle_movimientos dq
                    INNER JOIN productos pq ON pq.id = dq.producto_id
                    WHERE dq.movimiento_id = m.id
                      AND (pq.sku LIKE :q_sku OR pq.nombre LIKE :q_product)
                ))';
            foreach (['q_folio', 'q_reason', 'q_notes', 'q_user', 'q_origin', 'q_destination', 'q_sku', 'q_product'] as $name) {
                $parameters[$name] = '%' . $q . '%';
            }
        }

        if (in_array($type, ['ENTRADA', 'SALIDA', 'TRANSFERENCIA'], true)) {
            $conditions[] = 'm.tipo = :type';
            $parameters['type'] = $type;
        }

        if (in_array($state, ['CONFIRMADO', 'ANULADO'], true)) {
            $conditions[] = 'm.estado = :state';
            $parameters['state'] = $state;
        }

        if ($warehouseId > 0) {
            $conditions[] = '(m.almacen_origen_id = :warehouse_origin OR m.almacen_destino_id = :warehouse_destination)';
            $parameters['warehouse_origin'] = $warehouseId;
            $parameters['warehouse_destination'] = $warehouseId;
        }

        if ($productId > 0) {
            $conditions[] = 'EXISTS (
                SELECT 1 FROM detalle_movimientos dp
                WHERE dp.movimiento_id = m.id AND dp.producto_id = :product_id
            )';
            $parameters['product_id'] = $productId;
        }

        if ($userId > 0) {
            $conditions[] = 'm.usuario_id = :user_id';
            $parameters['user_id'] = $userId;
        }

        if (is_string($dateFrom) && $dateFrom !== '') {
            $conditions[] = 'm.fecha_movimiento >= :date_from';
            $parameters['date_from'] = $dateFrom . ' 00:00:00';
        }

        if (is_string($dateTo) && $dateTo !== '') {
            $conditions[] = 'm.fecha_movimiento < DATE_ADD(:date_to, INTERVAL 1 DAY)';
            $parameters['date_to'] = $dateTo;
        }

        return ['WHERE ' . implode(' AND ', $conditions), $parameters];
    }

    /** @param array<string, mixed> $row @return array<string, mixed> */
    private function mapHeader(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'folio' => (string) $row['folio'],
            'tipo' => (string) $row['tipo'],
            'estado' => (string) $row['estado'],
            'motivo' => (string) $row['motivo'],
            'observaciones' => $row['observaciones'] !== null ? (string) $row['observaciones'] : null,
            'fecha_movimiento' => (string) $row['fecha_movimiento'],
            'created_at' => (string) $row['created_at'],
            'updated_at' => (string) $row['updated_at'],
            'es_compensatorio' => (bool) $row['es_compensatorio'],
            'movimiento_compensado_id' => $row['movimiento_compensado_id'] !== null ? (int) $row['movimiento_compensado_id'] : null,
            'idempotency_key' => $row['idempotency_key'] !== null ? (string) $row['idempotency_key'] : null,
            'usuario' => [
                'id' => (int) $row['usuario_id'],
                'nombre' => (string) $row['usuario_nombre'],
            ],
            'origen' => $row['origen_id'] !== null ? [
                'id' => (int) $row['origen_id'],
                'codigo' => (string) $row['origen_codigo'],
                'nombre' => (string) $row['origen_nombre'],
            ] : null,
            'destino' => $row['destino_id'] !== null ? [
                'id' => (int) $row['destino_id'],
                'codigo' => (string) $row['destino_codigo'],
                'nombre' => (string) $row['destino_nombre'],
            ] : null,
            'folio_original' => $row['folio_original'] !== null ? (string) $row['folio_original'] : null,
            'compensacion' => $row['compensacion_id'] !== null ? [
                'id' => (int) $row['compensacion_id'],
                'folio' => (string) $row['folio_compensacion'],
            ] : null,
            'productos_count' => (int) ($row['productos_count'] ?? 0),
            'cantidad_total' => (string) ($row['cantidad_total'] ?? '0.000'),
            'valor_referencial' => (string) ($row['valor_referencial'] ?? '0.00'),
        ];
    }

    /** @param array<string, mixed> $row @return array<string, mixed> */
    private function mapLockedHeader(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'folio' => (string) $row['folio'],
            'tipo' => (string) $row['tipo'],
            'estado' => (string) $row['estado'],
            'almacen_origen_id' => $row['almacen_origen_id'] !== null ? (int) $row['almacen_origen_id'] : null,
            'almacen_destino_id' => $row['almacen_destino_id'] !== null ? (int) $row['almacen_destino_id'] : null,
            'usuario_id' => (int) $row['usuario_id'],
            'movimiento_compensado_id' => $row['movimiento_compensado_id'] !== null ? (int) $row['movimiento_compensado_id'] : null,
            'es_compensatorio' => (bool) $row['es_compensatorio'],
            'motivo' => (string) $row['motivo'],
            'observaciones' => $row['observaciones'] !== null ? (string) $row['observaciones'] : null,
            'fecha_movimiento' => (string) $row['fecha_movimiento'],
            'idempotency_key' => $row['idempotency_key'] !== null ? (string) $row['idempotency_key'] : null,
            'created_at' => (string) $row['created_at'],
            'updated_at' => (string) $row['updated_at'],
        ];
    }

    private function bindNullableInt(PDOStatement $statement, string $name, mixed $value): void
    {
        $statement->bindValue($name, $value, $value === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    }

    private function bindNullableString(PDOStatement $statement, string $name, ?string $value): void
    {
        $statement->bindValue($name, $value, $value === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
    }

    /** @param array<string, string|int> $parameters */
    private function bind(PDOStatement $statement, array $parameters): void
    {
        foreach ($parameters as $name => $value) {
            $statement->bindValue(
                ':' . $name,
                $value,
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }
    }
}
