<?php

declare(strict_types=1);

namespace App\DAO;

use App\Helpers\Decimal;
use PDO;
use PDOStatement;

final class InventoryDAO extends AbstractDAO
{
    /**
     * @param array<string, mixed> $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $parameters] = $this->buildFilters($filters);
        $from = $this->inventoryFrom();
        $count = $this->pdo()->prepare('SELECT COUNT(*) ' . $from . ' ' . $where);
        $this->bind($count, $parameters);
        $count->execute();
        $total = (int) $count->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);

        $statement = $this->pdo()->prepare(
            'SELECT p.id AS producto_id, p.sku, p.nombre AS producto_nombre,
                    p.unidad_medida, p.precio_unitario, p.stock_minimo,
                    c.id AS categoria_id, c.nombre AS categoria_nombre,
                    a.id AS almacen_id, a.codigo AS almacen_codigo,
                    a.nombre AS almacen_nombre, a.ubicacion AS almacen_ubicacion,
                    COALESCE(e.cantidad, 0.000) AS cantidad,
                    COALESCE(e.cantidad, 0.000) * p.precio_unitario AS valor_referencial,
                    e.updated_at
             ' . $from . ' ' . $where . '
             ORDER BY a.nombre ASC, p.nombre ASC, p.id ASC
             LIMIT :limit OFFSET :offset'
        );
        $this->bind($statement, $parameters);
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => array_map([$this, 'mapInventoryRow'], $statement->fetchAll()),
            'total' => $total,
        ];
    }

    /** @param array<string, mixed> $filters @return array<string, mixed> */
    public function summary(array $filters): array
    {
        [$where, $parameters] = $this->buildFilters($filters);
        $statement = $this->pdo()->prepare(
            'SELECT COUNT(*) AS combinaciones,
                    COUNT(DISTINCT p.id) AS productos,
                    COUNT(DISTINCT a.id) AS almacenes,
                    COALESCE(SUM(COALESCE(e.cantidad, 0.000)), 0.000) AS unidades_totales,
                    COALESCE(SUM(COALESCE(e.cantidad, 0.000) * p.precio_unitario), 0.00) AS valor_referencial,
                    SUM(CASE WHEN COALESCE(e.cantidad, 0.000) = 0 THEN 1 ELSE 0 END) AS agotados,
                    SUM(CASE
                        WHEN COALESCE(e.cantidad, 0.000) > 0
                         AND COALESCE(e.cantidad, 0.000) <= p.stock_minimo
                        THEN 1 ELSE 0 END) AS stock_bajo
             ' . $this->inventoryFrom() . ' ' . $where
        );
        $this->bind($statement, $parameters);
        $statement->execute();
        $row = $statement->fetch() ?: [];

        return [
            'combinaciones' => (int) ($row['combinaciones'] ?? 0),
            'productos' => (int) ($row['productos'] ?? 0),
            'almacenes' => (int) ($row['almacenes'] ?? 0),
            'unidades_totales' => (string) ($row['unidades_totales'] ?? '0.000'),
            'valor_referencial' => (string) ($row['valor_referencial'] ?? '0.00'),
            'agotados' => (int) ($row['agotados'] ?? 0),
            'stock_bajo' => (int) ($row['stock_bajo'] ?? 0),
        ];
    }

    /** @return array{products: list<array<string, mixed>>, warehouses: list<array<string, mixed>>, categories: list<array<string, mixed>>} */
    public function options(bool $includeInactive = false): array
    {
        $productWhere = $includeInactive ? '1 = 1' : 'p.activo = 1 AND c.activo = 1';
        $warehouseWhere = $includeInactive ? '1 = 1' : 'activo = 1';
        $categoryWhere = $includeInactive ? '1 = 1' : 'activo = 1';
        $products = $this->pdo()->query(
            'SELECT p.id, p.sku, p.nombre, p.unidad_medida, p.stock_minimo,
                    p.activo, c.activo AS categoria_activa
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
        $categories = $this->pdo()->query(
            'SELECT id, nombre, activo
             FROM categorias
             WHERE ' . $categoryWhere . '
             ORDER BY nombre ASC, id ASC'
        )->fetchAll();

        return [
            'products' => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'],
                'sku' => (string) $row['sku'],
                'nombre' => (string) $row['nombre'],
                'unidad_medida' => (string) $row['unidad_medida'],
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
            'categories' => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'],
                'nombre' => (string) $row['nombre'],
                'activo' => (bool) $row['activo'],
            ], $categories),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function availability(int $warehouseId, ?string $query = null): array
    {
        $sql = 'SELECT p.id AS producto_id, p.sku, p.nombre AS producto_nombre,
                       p.unidad_medida, p.stock_minimo,
                       COALESCE(e.cantidad, 0.000) AS cantidad
                FROM productos p
                INNER JOIN categorias c ON c.id = p.categoria_id
                LEFT JOIN existencias e
                  ON e.producto_id = p.id AND e.almacen_id = :warehouse_id
                WHERE p.activo = 1 AND c.activo = 1';
        $parameters = ['warehouse_id' => $warehouseId];
        $query = trim((string) $query);

        if ($query !== '') {
            $sql .= ' AND (p.sku LIKE :q_sku OR p.nombre LIKE :q_name)';
            $parameters['q_sku'] = '%' . $query . '%';
            $parameters['q_name'] = '%' . $query . '%';
        }

        $sql .= ' ORDER BY p.nombre ASC, p.id ASC';
        $statement = $this->pdo()->prepare($sql);
        $this->bind($statement, $parameters);
        $statement->execute();

        return array_map(static fn (array $row): array => [
            'producto_id' => (int) $row['producto_id'],
            'sku' => (string) $row['sku'],
            'producto_nombre' => (string) $row['producto_nombre'],
            'unidad_medida' => (string) $row['unidad_medida'],
            'stock_minimo' => (string) $row['stock_minimo'],
            'cantidad' => (string) $row['cantidad'],
        ], $statement->fetchAll());
    }

    /** @return array<string, mixed>|null */
    public function warehouseById(int $warehouseId): ?array
    {
        $statement = $this->pdo()->prepare(
            'SELECT id, codigo, nombre, activo
             FROM almacenes
             WHERE id = :id
             LIMIT 1'
        );
        $statement->bindValue(':id', $warehouseId, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();

        if (!is_array($row)) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'codigo' => (string) $row['codigo'],
            'nombre' => (string) $row['nombre'],
            'activo' => (bool) $row['activo'],
        ];
    }

    /**
     * Garantiza que cada combinación exista y bloquea las filas en un orden
     * determinista para reducir interbloqueos.
     *
     * @param list<array{producto_id: int, almacen_id: int}> $pairs
     * @return array<string, string> mapa "almacen:producto" => cantidad
     */
    public function lockStockRows(PDO $pdo, array $pairs): array
    {
        $unique = [];

        foreach ($pairs as $pair) {
            $key = $pair['almacen_id'] . ':' . $pair['producto_id'];
            $unique[$key] = $pair;
        }

        uasort($unique, static fn (array $left, array $right): int =>
            [$left['almacen_id'], $left['producto_id']] <=> [$right['almacen_id'], $right['producto_id']]
        );

        $insert = $pdo->prepare(
            'INSERT INTO existencias (producto_id, almacen_id, cantidad)
             VALUES (:producto_id, :almacen_id, 0.000)
             ON DUPLICATE KEY UPDATE id = id'
        );
        $lock = $pdo->prepare(
            'SELECT cantidad
             FROM existencias
             WHERE producto_id = :producto_id AND almacen_id = :almacen_id
             FOR UPDATE'
        );
        $stocks = [];

        foreach ($unique as $key => $pair) {
            $insert->bindValue(':producto_id', $pair['producto_id'], PDO::PARAM_INT);
            $insert->bindValue(':almacen_id', $pair['almacen_id'], PDO::PARAM_INT);
            $insert->execute();

            $lock->bindValue(':producto_id', $pair['producto_id'], PDO::PARAM_INT);
            $lock->bindValue(':almacen_id', $pair['almacen_id'], PDO::PARAM_INT);
            $lock->execute();
            $stocks[$key] = (string) $lock->fetchColumn();
        }

        return $stocks;
    }

    /** @return array{before: string, after: string} */
    public function increase(PDO $pdo, int $productId, int $warehouseId, string $quantity, string $before): array
    {
        $after = Decimal::add($before, $quantity);
        $statement = $pdo->prepare(
            'UPDATE existencias
             SET cantidad = :after
             WHERE producto_id = :product_id AND almacen_id = :warehouse_id'
        );
        $statement->bindValue(':after', $after);
        $statement->bindValue(':product_id', $productId, PDO::PARAM_INT);
        $statement->bindValue(':warehouse_id', $warehouseId, PDO::PARAM_INT);
        $statement->execute();

        return ['before' => $before, 'after' => $after];
    }

    /** @return array{before: string, after: string}|null */
    public function decrease(PDO $pdo, int $productId, int $warehouseId, string $quantity, string $before): ?array
    {
        if (Decimal::compare($before, $quantity) < 0) {
            return null;
        }

        $after = Decimal::subtract($before, $quantity);
        $statement = $pdo->prepare(
            'UPDATE existencias
             SET cantidad = :after
             WHERE producto_id = :product_id
               AND almacen_id = :warehouse_id
               AND cantidad >= :quantity'
        );
        $statement->bindValue(':after', $after);
        $statement->bindValue(':quantity', $quantity);
        $statement->bindValue(':product_id', $productId, PDO::PARAM_INT);
        $statement->bindValue(':warehouse_id', $warehouseId, PDO::PARAM_INT);
        $statement->execute();

        if ($statement->rowCount() !== 1) {
            return null;
        }

        return ['before' => $before, 'after' => $after];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function kardex(array $filters, int $page, int $perPage): array
    {
        [$where, $parameters] = $this->buildKardexFilters($filters);
        $count = $this->pdo()->prepare(
            'SELECT COUNT(*)
             FROM detalle_movimientos d
             INNER JOIN movimientos m ON m.id = d.movimiento_id
             ' . $where
        );
        $this->bind($count, $parameters);
        $count->execute();
        $total = (int) $count->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);

        $statement = $this->pdo()->prepare(
            'SELECT m.id AS movimiento_id, m.folio, m.tipo, m.estado,
                    m.es_compensatorio, m.movimiento_compensado_id,
                    m.motivo, m.observaciones, m.fecha_movimiento,
                    u.id AS usuario_id, u.nombre AS usuario_nombre,
                    p.id AS producto_id, p.sku, p.nombre AS producto_nombre,
                    p.unidad_medida, d.cantidad, d.precio_unitario_referencia,
                    ao.id AS origen_id, ao.codigo AS origen_codigo, ao.nombre AS origen_nombre,
                    ad.id AS destino_id, ad.codigo AS destino_codigo, ad.nombre AS destino_nombre,
                    d.stock_origen_anterior, d.stock_origen_resultante,
                    d.stock_destino_anterior, d.stock_destino_resultante
             FROM detalle_movimientos d
             INNER JOIN movimientos m ON m.id = d.movimiento_id
             INNER JOIN usuarios u ON u.id = m.usuario_id
             INNER JOIN productos p ON p.id = d.producto_id
             LEFT JOIN almacenes ao ON ao.id = m.almacen_origen_id
             LEFT JOIN almacenes ad ON ad.id = m.almacen_destino_id
             ' . $where . '
             ORDER BY m.fecha_movimiento DESC, m.id DESC, d.id DESC
             LIMIT :limit OFFSET :offset'
        );
        $this->bind($statement, $parameters);
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);

        return [
            'items' => array_map(
                fn (array $row): array => $this->mapKardexRow($row, $warehouseId),
                $statement->fetchAll()
            ),
            'total' => $total,
        ];
    }

    private function inventoryFrom(): string
    {
        return 'FROM productos p
                INNER JOIN categorias c ON c.id = p.categoria_id
                CROSS JOIN almacenes a
                LEFT JOIN existencias e
                  ON e.producto_id = p.id AND e.almacen_id = a.id';
    }

    /** @param array<string, mixed> $filters @return array{0: string, 1: array<string, string|int>} */
    private function buildFilters(array $filters): array
    {
        $conditions = ['p.activo = 1', 'c.activo = 1', 'a.activo = 1'];
        $parameters = [];
        $q = trim((string) ($filters['q'] ?? ''));
        $productId = (int) ($filters['product_id'] ?? 0);
        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);
        $categoryId = (int) ($filters['category_id'] ?? 0);
        $stockStatus = (string) ($filters['stock_status'] ?? 'all');

        if ($q !== '') {
            $conditions[] = '(p.sku LIKE :q_sku OR p.nombre LIKE :q_product OR a.codigo LIKE :q_code OR a.nombre LIKE :q_warehouse)';
            $parameters['q_sku'] = '%' . $q . '%';
            $parameters['q_product'] = '%' . $q . '%';
            $parameters['q_code'] = '%' . $q . '%';
            $parameters['q_warehouse'] = '%' . $q . '%';
        }

        if ($productId > 0) {
            $conditions[] = 'p.id = :product_id';
            $parameters['product_id'] = $productId;
        }

        if ($warehouseId > 0) {
            $conditions[] = 'a.id = :warehouse_id';
            $parameters['warehouse_id'] = $warehouseId;
        }

        if ($categoryId > 0) {
            $conditions[] = 'p.categoria_id = :category_id';
            $parameters['category_id'] = $categoryId;
        }

        if ($stockStatus === 'available') {
            $conditions[] = 'COALESCE(e.cantidad, 0.000) > 0';
        } elseif ($stockStatus === 'low') {
            $conditions[] = 'COALESCE(e.cantidad, 0.000) > 0 AND COALESCE(e.cantidad, 0.000) <= p.stock_minimo';
        } elseif ($stockStatus === 'out') {
            $conditions[] = 'COALESCE(e.cantidad, 0.000) = 0';
        }

        return ['WHERE ' . implode(' AND ', $conditions), $parameters];
    }

    /** @param array<string, mixed> $filters @return array{0: string, 1: array<string, string|int>} */
    private function buildKardexFilters(array $filters): array
    {
        $conditions = [
            "m.estado IN ('CONFIRMADO', 'ANULADO')",
            'd.producto_id = :product_id',
            '(
                (m.tipo = \'ENTRADA\' AND m.almacen_destino_id = :warehouse_destination)
                OR (m.tipo = \'SALIDA\' AND m.almacen_origen_id = :warehouse_origin)
                OR (m.tipo = \'TRANSFERENCIA\' AND (
                    m.almacen_origen_id = :warehouse_transfer_origin
                    OR m.almacen_destino_id = :warehouse_transfer_destination
                ))
            )',
        ];
        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);
        $parameters = [
            'product_id' => (int) ($filters['product_id'] ?? 0),
            'warehouse_destination' => $warehouseId,
            'warehouse_origin' => $warehouseId,
            'warehouse_transfer_origin' => $warehouseId,
            'warehouse_transfer_destination' => $warehouseId,
        ];
        $type = (string) ($filters['type'] ?? 'all');
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        if (in_array($type, ['ENTRADA', 'SALIDA', 'TRANSFERENCIA'], true)) {
            $conditions[] = 'm.tipo = :movement_type';
            $parameters['movement_type'] = $type;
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
    private function mapInventoryRow(array $row): array
    {
        $quantity = (string) $row['cantidad'];
        $minimum = (string) $row['stock_minimo'];
        $status = Decimal::compare($quantity, '0.000') === 0
            ? 'agotado'
            : (Decimal::compare($quantity, $minimum) <= 0 ? 'bajo' : 'disponible');

        return [
            'producto_id' => (int) $row['producto_id'],
            'sku' => (string) $row['sku'],
            'producto_nombre' => (string) $row['producto_nombre'],
            'unidad_medida' => (string) $row['unidad_medida'],
            'precio_unitario' => (string) $row['precio_unitario'],
            'stock_minimo' => $minimum,
            'categoria_id' => (int) $row['categoria_id'],
            'categoria_nombre' => (string) $row['categoria_nombre'],
            'almacen_id' => (int) $row['almacen_id'],
            'almacen_codigo' => (string) $row['almacen_codigo'],
            'almacen_nombre' => (string) $row['almacen_nombre'],
            'almacen_ubicacion' => $row['almacen_ubicacion'] !== null ? (string) $row['almacen_ubicacion'] : null,
            'cantidad' => $quantity,
            'valor_referencial' => (string) $row['valor_referencial'],
            'estado_stock' => $status,
            'updated_at' => $row['updated_at'] !== null ? (string) $row['updated_at'] : null,
        ];
    }

    /** @param array<string, mixed> $row @return array<string, mixed> */
    private function mapKardexRow(array $row, int $warehouseId): array
    {
        $isOrigin = (int) ($row['origen_id'] ?? 0) === $warehouseId;
        $isDestination = (int) ($row['destino_id'] ?? 0) === $warehouseId;
        $delta = (string) $row['cantidad'];
        $direction = 'entrada';
        $before = $row['stock_destino_anterior'];
        $after = $row['stock_destino_resultante'];

        if ($row['tipo'] === 'SALIDA' || ($row['tipo'] === 'TRANSFERENCIA' && $isOrigin)) {
            $direction = 'salida';
            $delta = '-' . ltrim($delta, '+-');
            $before = $row['stock_origen_anterior'];
            $after = $row['stock_origen_resultante'];
        } elseif ($row['tipo'] === 'TRANSFERENCIA' && $isDestination) {
            $direction = 'entrada';
        }

        return [
            'movimiento_id' => (int) $row['movimiento_id'],
            'folio' => (string) $row['folio'],
            'tipo' => (string) $row['tipo'],
            'estado' => (string) $row['estado'],
            'es_compensatorio' => (bool) $row['es_compensatorio'],
            'movimiento_compensado_id' => $row['movimiento_compensado_id'] !== null ? (int) $row['movimiento_compensado_id'] : null,
            'motivo' => (string) $row['motivo'],
            'observaciones' => $row['observaciones'] !== null ? (string) $row['observaciones'] : null,
            'fecha_movimiento' => (string) $row['fecha_movimiento'],
            'usuario_id' => (int) $row['usuario_id'],
            'usuario_nombre' => (string) $row['usuario_nombre'],
            'producto_id' => (int) $row['producto_id'],
            'sku' => (string) $row['sku'],
            'producto_nombre' => (string) $row['producto_nombre'],
            'unidad_medida' => (string) $row['unidad_medida'],
            'cantidad' => (string) $row['cantidad'],
            'delta' => $delta,
            'direccion' => $direction,
            'stock_anterior' => $before !== null ? (string) $before : null,
            'stock_resultante' => $after !== null ? (string) $after : null,
            'precio_unitario_referencia' => $row['precio_unitario_referencia'] !== null ? (string) $row['precio_unitario_referencia'] : null,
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
        ];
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
