<?php

declare(strict_types=1);

namespace App\DAO;

use App\Exceptions\NotFoundException;
use PDO;
use PDOStatement;

final class ReportDAO extends AbstractDAO
{
    /**
     * @param array<string, mixed> $filters
     * @return array{items:list<array<string,mixed>>,total:int,summary:array<string,mixed>}
     */
    public function paginate(string $report, array $filters, int $page, int $perPage): array
    {
        $plan = $this->plan($report, $filters);
        $total = $this->count($plan['base'], $plan['parameters']);
        $offset = max(0, ($page - 1) * $perPage);
        $statement = $this->pdo()->prepare(
            $plan['base'] . ' ORDER BY ' . $plan['order'] . ' LIMIT :limit OFFSET :offset'
        );
        $this->bind($statement, $plan['parameters']);
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => $statement->fetchAll(),
            'total' => $total,
            'summary' => $this->summary($plan['base'], $plan['parameters'], $plan['summary']),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{items:list<array<string,mixed>>,total:int,summary:array<string,mixed>,truncated:bool}
     */
    public function export(string $report, array $filters, int $maximumRows): array
    {
        $plan = $this->plan($report, $filters);
        $total = $this->count($plan['base'], $plan['parameters']);
        $limit = max(1, $maximumRows);
        $statement = $this->pdo()->prepare(
            $plan['base'] . ' ORDER BY ' . $plan['order'] . ' LIMIT :limit'
        );
        $this->bind($statement, $plan['parameters']);
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => $statement->fetchAll(),
            'total' => $total,
            'summary' => $this->summary($plan['base'], $plan['parameters'], $plan['summary']),
            'truncated' => $total > $limit,
        ];
    }

    /** @return array<string, list<array<string, mixed>>|list<string>> */
    public function options(): array
    {
        $products = $this->pdo()->query(
            'SELECT p.id, p.sku, p.nombre, p.activo
             FROM productos p
             ORDER BY p.nombre ASC, p.id ASC'
        )->fetchAll();
        $categories = $this->pdo()->query(
            'SELECT id, nombre, activo FROM categorias ORDER BY nombre ASC, id ASC'
        )->fetchAll();
        $warehouses = $this->pdo()->query(
            'SELECT id, codigo, nombre, activo FROM almacenes ORDER BY nombre ASC, id ASC'
        )->fetchAll();
        $users = $this->pdo()->query(
            'SELECT id, nombre, activo FROM usuarios ORDER BY nombre ASC, id ASC'
        )->fetchAll();
        $modules = $this->pdo()->query(
            'SELECT DISTINCT modulo FROM bitacora ORDER BY modulo ASC'
        )->fetchAll(PDO::FETCH_COLUMN);
        $actions = $this->pdo()->query(
            'SELECT DISTINCT accion FROM bitacora ORDER BY accion ASC'
        )->fetchAll(PDO::FETCH_COLUMN);

        return [
            'products' => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'],
                'sku' => (string) $row['sku'],
                'nombre' => (string) $row['nombre'],
                'activo' => (bool) $row['activo'],
            ], $products),
            'categories' => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'],
                'nombre' => (string) $row['nombre'],
                'activo' => (bool) $row['activo'],
            ], $categories),
            'warehouses' => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'],
                'codigo' => (string) $row['codigo'],
                'nombre' => (string) $row['nombre'],
                'activo' => (bool) $row['activo'],
            ], $warehouses),
            'users' => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'],
                'nombre' => (string) $row['nombre'],
                'activo' => (bool) $row['activo'],
            ], $users),
            'modules' => array_values(array_map('strval', $modules)),
            'actions' => array_values(array_map('strval', $actions)),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{base:string,order:string,parameters:array<string,mixed>,summary:array<string,string>}
     */
    private function plan(string $report, array $filters): array
    {
        return match ($report) {
            'catalogo-productos' => $this->catalogPlan($filters),
            'inventario-general' => $this->generalInventoryPlan($filters),
            'inventario-almacen' => $this->warehouseInventoryPlan($filters),
            'existencias-categoria' => $this->categoryInventoryPlan($filters),
            'stock-bajo' => $this->stockStatusPlan($filters, false),
            'agotados' => $this->stockStatusPlan($filters, true),
            'entradas' => $this->movementPlan($filters, 'ENTRADA'),
            'salidas' => $this->movementPlan($filters, 'SALIDA'),
            'transferencias' => $this->movementPlan($filters, 'TRANSFERENCIA'),
            'kardex' => $this->kardexPlan($filters),
            'valor-inventario' => $this->inventoryValuePlan($filters),
            'bitacora' => $this->auditPlan($filters),
            default => throw new NotFoundException('El informe solicitado no existe.'),
        };
    }

    /** @param array<string, mixed> $filters */
    private function catalogPlan(array $filters): array
    {
        $conditions = ['1 = 1'];
        $parameters = [];
        $this->productFilters($conditions, $parameters, $filters, 'p', 'c');
        $base = 'SELECT p.id, p.sku, p.nombre, p.descripcion, c.nombre AS categoria,
                        p.unidad_medida, p.precio_unitario, p.stock_minimo, p.activo,
                        COALESCE(SUM(CASE WHEN a.activo = 1 THEN e.cantidad ELSE 0 END), 0) AS existencia_total,
                        COALESCE(SUM(CASE WHEN a.activo = 1 THEN e.cantidad * p.precio_unitario ELSE 0 END), 0) AS valor_referencial,
                        p.created_at, p.updated_at
                 FROM productos p
                 INNER JOIN categorias c ON c.id = p.categoria_id
                 LEFT JOIN existencias e ON e.producto_id = p.id
                 LEFT JOIN almacenes a ON a.id = e.almacen_id
                 WHERE ' . implode(' AND ', $conditions) . '
                 GROUP BY p.id, p.sku, p.nombre, p.descripcion, c.nombre,
                          p.unidad_medida, p.precio_unitario, p.stock_minimo, p.activo,
                          p.created_at, p.updated_at';

        return $this->makePlan($base, 'p.nombre ASC, p.id ASC', $parameters, [
            'filas' => 'COUNT(*)',
            'activos' => 'COALESCE(SUM(CASE WHEN activo = 1 THEN 1 ELSE 0 END), 0)',
            'inactivos' => 'COALESCE(SUM(CASE WHEN activo = 0 THEN 1 ELSE 0 END), 0)',
            'cantidad_total' => 'COALESCE(SUM(existencia_total), 0)',
            'valor_total' => 'COALESCE(SUM(valor_referencial), 0)',
        ]);
    }

    /** @param array<string, mixed> $filters */
    private function generalInventoryPlan(array $filters): array
    {
        $conditions = ['p.activo = 1', 'c.activo = 1'];
        $parameters = [];
        $this->productFilters($conditions, $parameters, $filters, 'p', 'c', false);
        $base = 'SELECT p.id, p.sku, p.nombre, c.nombre AS categoria, p.unidad_medida,
                        p.stock_minimo, p.precio_unitario,
                        COALESCE(SUM(CASE WHEN a.activo = 1 THEN e.cantidad ELSE 0 END), 0) AS cantidad_total,
                        COUNT(DISTINCT CASE WHEN a.activo = 1 AND e.cantidad > 0 THEN a.id END) AS almacenes_con_stock,
                        COALESCE(SUM(CASE WHEN a.activo = 1 THEN e.cantidad * p.precio_unitario ELSE 0 END), 0) AS valor_referencial,
                        CASE
                            WHEN COALESCE(SUM(CASE WHEN a.activo = 1 THEN e.cantidad ELSE 0 END), 0) = 0 THEN \'AGOTADO\'
                            WHEN COALESCE(SUM(CASE WHEN a.activo = 1 THEN e.cantidad ELSE 0 END), 0) <= p.stock_minimo THEN \'STOCK_BAJO\'
                            ELSE \'DISPONIBLE\'
                        END AS estado_stock
                 FROM productos p
                 INNER JOIN categorias c ON c.id = p.categoria_id
                 LEFT JOIN existencias e ON e.producto_id = p.id
                 LEFT JOIN almacenes a ON a.id = e.almacen_id
                 WHERE ' . implode(' AND ', $conditions) . '
                 GROUP BY p.id, p.sku, p.nombre, c.nombre, p.unidad_medida,
                          p.stock_minimo, p.precio_unitario';

        return $this->makePlan($base, 'nombre ASC, id ASC', $parameters, [
            'filas' => 'COUNT(*)',
            'cantidad_total' => 'COALESCE(SUM(cantidad_total), 0)',
            'valor_total' => 'COALESCE(SUM(valor_referencial), 0)',
            'stock_bajo' => "COALESCE(SUM(CASE WHEN estado_stock = 'STOCK_BAJO' THEN 1 ELSE 0 END), 0)",
            'agotados' => "COALESCE(SUM(CASE WHEN estado_stock = 'AGOTADO' THEN 1 ELSE 0 END), 0)",
        ]);
    }

    /** @param array<string, mixed> $filters */
    private function warehouseInventoryPlan(array $filters): array
    {
        $conditions = ['p.activo = 1', 'c.activo = 1', 'a.activo = 1'];
        $parameters = [];
        $this->productFilters($conditions, $parameters, $filters, 'p', 'c', false);
        $this->warehouseFilter($conditions, $parameters, $filters, 'a');
        $base = 'SELECT a.id AS almacen_id, a.codigo AS almacen_codigo, a.nombre AS almacen,
                        p.id AS producto_id, p.sku, p.nombre AS producto, c.nombre AS categoria,
                        p.unidad_medida, p.stock_minimo, p.precio_unitario,
                        COALESCE(e.cantidad, 0) AS cantidad,
                        COALESCE(e.cantidad, 0) * p.precio_unitario AS valor_referencial,
                        CASE
                            WHEN COALESCE(e.cantidad, 0) = 0 THEN \'AGOTADO\'
                            WHEN COALESCE(e.cantidad, 0) <= p.stock_minimo THEN \'STOCK_BAJO\'
                            ELSE \'DISPONIBLE\'
                        END AS estado_stock,
                        e.updated_at
                 FROM productos p
                 INNER JOIN categorias c ON c.id = p.categoria_id
                 CROSS JOIN almacenes a
                 LEFT JOIN existencias e ON e.producto_id = p.id AND e.almacen_id = a.id
                 WHERE ' . implode(' AND ', $conditions);

        return $this->makePlan($base, 'almacen ASC, producto ASC, producto_id ASC', $parameters, [
            'filas' => 'COUNT(*)',
            'cantidad_total' => 'COALESCE(SUM(cantidad), 0)',
            'valor_total' => 'COALESCE(SUM(valor_referencial), 0)',
            'stock_bajo' => "COALESCE(SUM(CASE WHEN estado_stock = 'STOCK_BAJO' THEN 1 ELSE 0 END), 0)",
            'agotados' => "COALESCE(SUM(CASE WHEN estado_stock = 'AGOTADO' THEN 1 ELSE 0 END), 0)",
        ]);
    }

    /** @param array<string, mixed> $filters */
    private function categoryInventoryPlan(array $filters): array
    {
        $conditions = ['c.activo = 1', 'p.activo = 1'];
        $parameters = [];
        $categoryId = $filters['category_id'] ?? null;
        $warehouseId = $filters['warehouse_id'] ?? null;
        $productId = $filters['product_id'] ?? null;
        $q = trim((string) ($filters['q'] ?? ''));

        if (is_int($categoryId)) {
            $conditions[] = 'c.id = :category_id';
            $parameters['category_id'] = $categoryId;
        }
        if (is_int($productId)) {
            $conditions[] = 'p.id = :product_id';
            $parameters['product_id'] = $productId;
        }
        if ($q !== '') {
            $conditions[] = '(c.nombre LIKE :q_category OR p.sku LIKE :q_sku OR p.nombre LIKE :q_product)';
            $parameters['q_category'] = '%' . $q . '%';
            $parameters['q_sku'] = '%' . $q . '%';
            $parameters['q_product'] = '%' . $q . '%';
        }

        $warehouseJoin = 'LEFT JOIN almacenes a ON a.id = e.almacen_id AND a.activo = 1';
        if (is_int($warehouseId)) {
            $warehouseJoin .= ' AND a.id = :warehouse_id';
            $parameters['warehouse_id'] = $warehouseId;
        }

        $base = 'SELECT c.id AS categoria_id, c.nombre AS categoria,
                        COUNT(DISTINCT p.id) AS productos,
                        COUNT(DISTINCT CASE WHEN a.id IS NOT NULL AND e.cantidad > 0 THEN a.id END) AS almacenes_con_stock,
                        COALESCE(SUM(CASE WHEN a.id IS NOT NULL THEN e.cantidad ELSE 0 END), 0) AS cantidad_total,
                        COALESCE(SUM(CASE WHEN a.id IS NOT NULL THEN e.cantidad * p.precio_unitario ELSE 0 END), 0) AS valor_referencial
                 FROM categorias c
                 INNER JOIN productos p ON p.categoria_id = c.id
                 LEFT JOIN existencias e ON e.producto_id = p.id
                 ' . $warehouseJoin . '
                 WHERE ' . implode(' AND ', $conditions) . '
                 GROUP BY c.id, c.nombre';

        return $this->makePlan($base, 'categoria ASC, categoria_id ASC', $parameters, [
            'filas' => 'COUNT(*)',
            'productos' => 'COALESCE(SUM(productos), 0)',
            'cantidad_total' => 'COALESCE(SUM(cantidad_total), 0)',
            'valor_total' => 'COALESCE(SUM(valor_referencial), 0)',
        ]);
    }

    /** @param array<string, mixed> $filters */
    private function stockStatusPlan(array $filters, bool $out): array
    {
        $conditions = ['p.activo = 1', 'c.activo = 1', 'a.activo = 1'];
        $parameters = [];
        $this->productFilters($conditions, $parameters, $filters, 'p', 'c', false);
        $this->warehouseFilter($conditions, $parameters, $filters, 'a');
        $conditions[] = $out
            ? 'COALESCE(e.cantidad, 0) = 0'
            : 'COALESCE(e.cantidad, 0) > 0 AND COALESCE(e.cantidad, 0) <= p.stock_minimo';
        $base = 'SELECT a.id AS almacen_id, a.codigo AS almacen_codigo, a.nombre AS almacen,
                        p.id AS producto_id, p.sku, p.nombre AS producto, c.nombre AS categoria,
                        p.unidad_medida, p.stock_minimo, COALESCE(e.cantidad, 0) AS cantidad,
                        p.precio_unitario, COALESCE(e.cantidad, 0) * p.precio_unitario AS valor_referencial,
                        e.updated_at
                 FROM productos p
                 INNER JOIN categorias c ON c.id = p.categoria_id
                 CROSS JOIN almacenes a
                 LEFT JOIN existencias e ON e.producto_id = p.id AND e.almacen_id = a.id
                 WHERE ' . implode(' AND ', $conditions);

        return $this->makePlan($base, 'cantidad ASC, producto ASC, almacen ASC', $parameters, [
            'filas' => 'COUNT(*)',
            'cantidad_total' => 'COALESCE(SUM(cantidad), 0)',
            'valor_total' => 'COALESCE(SUM(valor_referencial), 0)',
        ]);
    }

    /** @param array<string, mixed> $filters */
    private function movementPlan(array $filters, string $type): array
    {
        $conditions = ['m.tipo = :fixed_type'];
        $parameters = ['fixed_type' => $type];
        $this->movementFilters($conditions, $parameters, $filters, 'm', 'p', 'c', 'u', 'ao', 'ad');
        $base = 'SELECT m.id AS movimiento_id, m.folio, m.fecha_movimiento, m.estado,
                        m.es_compensatorio, m.motivo, m.observaciones,
                        u.id AS usuario_id, u.nombre AS usuario,
                        ao.codigo AS origen_codigo, ao.nombre AS origen,
                        ad.codigo AS destino_codigo, ad.nombre AS destino,
                        p.id AS producto_id, p.sku, p.nombre AS producto, c.nombre AS categoria,
                        p.unidad_medida, d.cantidad, d.precio_unitario_referencia,
                        d.cantidad * COALESCE(d.precio_unitario_referencia, p.precio_unitario) AS valor_referencial,
                        COALESCE(ev.evidencias, 0) AS evidencias
                 FROM movimientos m
                 INNER JOIN detalle_movimientos d ON d.movimiento_id = m.id
                 INNER JOIN productos p ON p.id = d.producto_id
                 INNER JOIN categorias c ON c.id = p.categoria_id
                 INNER JOIN usuarios u ON u.id = m.usuario_id
                 LEFT JOIN almacenes ao ON ao.id = m.almacen_origen_id
                 LEFT JOIN almacenes ad ON ad.id = m.almacen_destino_id
                 LEFT JOIN (
                     SELECT movimiento_id, COUNT(*) AS evidencias
                     FROM evidencias
                     WHERE estado = \'ACTIVA\'
                     GROUP BY movimiento_id
                 ) ev ON ev.movimiento_id = m.id
                 WHERE ' . implode(' AND ', $conditions);

        return $this->makePlan($base, 'fecha_movimiento DESC, movimiento_id DESC, producto ASC', $parameters, [
            'filas' => 'COUNT(*)',
            'movimientos' => 'COUNT(DISTINCT movimiento_id)',
            'cantidad_total' => 'COALESCE(SUM(cantidad), 0)',
            'valor_total' => 'COALESCE(SUM(valor_referencial), 0)',
        ]);
    }

    /** @param array<string, mixed> $filters */
    private function kardexPlan(array $filters): array
    {
        $parameters = [];
        $conditions = ['1 = 1'];
        $productId = $filters['product_id'] ?? null;
        $warehouseId = $filters['warehouse_id'] ?? null;
        $userId = $filters['user_id'] ?? null;
        $movementType = (string) ($filters['movement_type'] ?? 'all');
        $movementStatus = (string) ($filters['movement_status'] ?? 'all');
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $q = trim((string) ($filters['q'] ?? ''));

        if (is_int($productId)) {
            $conditions[] = 'k.producto_id = :product_id';
            $parameters['product_id'] = $productId;
        }
        if (is_int($warehouseId)) {
            $conditions[] = 'k.almacen_id = :warehouse_id';
            $parameters['warehouse_id'] = $warehouseId;
        }
        if (is_int($userId)) {
            $conditions[] = 'k.usuario_id = :user_id';
            $parameters['user_id'] = $userId;
        }
        if ($movementType !== 'all') {
            $conditions[] = 'k.tipo = :movement_type';
            $parameters['movement_type'] = $movementType;
        }
        if ($movementStatus !== 'all') {
            $conditions[] = 'k.estado = :movement_status';
            $parameters['movement_status'] = $movementStatus;
        }
        if (is_string($dateFrom)) {
            $conditions[] = 'k.fecha_movimiento >= :date_from';
            $parameters['date_from'] = $dateFrom . ' 00:00:00';
        }
        if (is_string($dateTo)) {
            $conditions[] = 'k.fecha_movimiento <= :date_to';
            $parameters['date_to'] = $dateTo . ' 23:59:59';
        }
        if ($q !== '') {
            $conditions[] = '(k.folio LIKE :q_folio OR k.motivo LIKE :q_reason OR p.sku LIKE :q_sku OR p.nombre LIKE :q_product OR a.codigo LIKE :q_warehouse)';
            $parameters['q_folio'] = '%' . $q . '%';
            $parameters['q_reason'] = '%' . $q . '%';
            $parameters['q_sku'] = '%' . $q . '%';
            $parameters['q_product'] = '%' . $q . '%';
            $parameters['q_warehouse'] = '%' . $q . '%';
        }

        $union = "SELECT m.id AS movimiento_id, m.folio, m.fecha_movimiento, m.tipo, m.estado,
                         m.es_compensatorio, m.motivo, m.usuario_id, d.producto_id,
                         m.almacen_destino_id AS almacen_id, d.cantidad AS cantidad,
                         d.cantidad AS delta, d.stock_destino_anterior AS stock_anterior,
                         d.stock_destino_resultante AS stock_resultante
                  FROM movimientos m
                  INNER JOIN detalle_movimientos d ON d.movimiento_id = m.id
                  WHERE m.tipo = 'ENTRADA'
                  UNION ALL
                  SELECT m.id, m.folio, m.fecha_movimiento, m.tipo, m.estado,
                         m.es_compensatorio, m.motivo, m.usuario_id, d.producto_id,
                         m.almacen_origen_id, d.cantidad, -d.cantidad,
                         d.stock_origen_anterior, d.stock_origen_resultante
                  FROM movimientos m
                  INNER JOIN detalle_movimientos d ON d.movimiento_id = m.id
                  WHERE m.tipo = 'SALIDA'
                  UNION ALL
                  SELECT m.id, m.folio, m.fecha_movimiento, m.tipo, m.estado,
                         m.es_compensatorio, m.motivo, m.usuario_id, d.producto_id,
                         m.almacen_origen_id, d.cantidad, -d.cantidad,
                         d.stock_origen_anterior, d.stock_origen_resultante
                  FROM movimientos m
                  INNER JOIN detalle_movimientos d ON d.movimiento_id = m.id
                  WHERE m.tipo = 'TRANSFERENCIA'
                  UNION ALL
                  SELECT m.id, m.folio, m.fecha_movimiento, m.tipo, m.estado,
                         m.es_compensatorio, m.motivo, m.usuario_id, d.producto_id,
                         m.almacen_destino_id, d.cantidad, d.cantidad,
                         d.stock_destino_anterior, d.stock_destino_resultante
                  FROM movimientos m
                  INNER JOIN detalle_movimientos d ON d.movimiento_id = m.id
                  WHERE m.tipo = 'TRANSFERENCIA'";
        $base = 'SELECT k.movimiento_id, k.folio, k.fecha_movimiento, k.tipo, k.estado,
                        k.es_compensatorio, k.motivo, u.nombre AS usuario,
                        p.id AS producto_id, p.sku, p.nombre AS producto, p.unidad_medida,
                        a.id AS almacen_id, a.codigo AS almacen_codigo, a.nombre AS almacen,
                        k.cantidad, k.delta, k.stock_anterior, k.stock_resultante
                 FROM (' . $union . ') k
                 INNER JOIN productos p ON p.id = k.producto_id
                 INNER JOIN almacenes a ON a.id = k.almacen_id
                 INNER JOIN usuarios u ON u.id = k.usuario_id
                 WHERE ' . implode(' AND ', $conditions);

        return $this->makePlan($base, 'fecha_movimiento ASC, movimiento_id ASC, delta ASC', $parameters, [
            'filas' => 'COUNT(*)',
            'entradas' => 'COALESCE(SUM(CASE WHEN delta > 0 THEN delta ELSE 0 END), 0)',
            'salidas' => 'COALESCE(SUM(CASE WHEN delta < 0 THEN ABS(delta) ELSE 0 END), 0)',
            'saldo_neto' => 'COALESCE(SUM(delta), 0)',
        ]);
    }

    /** @param array<string, mixed> $filters */
    private function inventoryValuePlan(array $filters): array
    {
        $conditions = ['p.activo = 1', 'c.activo = 1', 'a.activo = 1', 'COALESCE(e.cantidad, 0) > 0'];
        $parameters = [];
        $this->productFilters($conditions, $parameters, $filters, 'p', 'c', false);
        $this->warehouseFilter($conditions, $parameters, $filters, 'a');
        $base = 'SELECT a.id AS almacen_id, a.codigo AS almacen_codigo, a.nombre AS almacen,
                        c.id AS categoria_id, c.nombre AS categoria,
                        p.id AS producto_id, p.sku, p.nombre AS producto, p.unidad_medida,
                        COALESCE(e.cantidad, 0) AS cantidad, p.precio_unitario,
                        COALESCE(e.cantidad, 0) * p.precio_unitario AS valor_referencial
                 FROM productos p
                 INNER JOIN categorias c ON c.id = p.categoria_id
                 CROSS JOIN almacenes a
                 LEFT JOIN existencias e ON e.producto_id = p.id AND e.almacen_id = a.id
                 WHERE ' . implode(' AND ', $conditions);

        return $this->makePlan($base, 'valor_referencial DESC, almacen ASC, producto ASC', $parameters, [
            'filas' => 'COUNT(*)',
            'cantidad_total' => 'COALESCE(SUM(cantidad), 0)',
            'valor_total' => 'COALESCE(SUM(valor_referencial), 0)',
        ]);
    }

    /** @param array<string, mixed> $filters */
    private function auditPlan(array $filters): array
    {
        $conditions = ['1 = 1'];
        $parameters = [];
        $q = trim((string) ($filters['q'] ?? ''));
        $userId = $filters['user_id'] ?? null;
        $module = trim((string) ($filters['module'] ?? ''));
        $action = trim((string) ($filters['action'] ?? ''));
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        if ($q !== '') {
            $conditions[] = '(b.descripcion LIKE :q_description OR b.entidad LIKE :q_entity OR b.entidad_id LIKE :q_entity_id OR u.nombre LIKE :q_user OR b.ip LIKE :q_ip)';
            $parameters['q_description'] = '%' . $q . '%';
            $parameters['q_entity'] = '%' . $q . '%';
            $parameters['q_entity_id'] = '%' . $q . '%';
            $parameters['q_user'] = '%' . $q . '%';
            $parameters['q_ip'] = '%' . $q . '%';
        }
        if (is_int($userId)) {
            $conditions[] = 'b.usuario_id = :user_id';
            $parameters['user_id'] = $userId;
        }
        if ($module !== '') {
            $conditions[] = 'b.modulo = :module';
            $parameters['module'] = $module;
        }
        if ($action !== '') {
            $conditions[] = 'b.accion = :action';
            $parameters['action'] = $action;
        }
        if (is_string($dateFrom)) {
            $conditions[] = 'b.created_at >= :date_from';
            $parameters['date_from'] = $dateFrom . ' 00:00:00';
        }
        if (is_string($dateTo)) {
            $conditions[] = 'b.created_at <= :date_to';
            $parameters['date_to'] = $dateTo . ' 23:59:59';
        }

        $base = 'SELECT b.id, b.created_at, b.modulo, b.accion, b.entidad, b.entidad_id,
                        b.descripcion, u.nombre AS usuario, u.email AS usuario_email,
                        b.ip, b.user_agent
                 FROM bitacora b
                 LEFT JOIN usuarios u ON u.id = b.usuario_id
                 WHERE ' . implode(' AND ', $conditions);

        return $this->makePlan($base, 'created_at DESC, id DESC', $parameters, [
            'filas' => 'COUNT(*)',
        ]);
    }

    /**
     * @param list<string> $conditions
     * @param array<string, mixed> $parameters
     * @param array<string, mixed> $filters
     */
    private function productFilters(
        array &$conditions,
        array &$parameters,
        array $filters,
        string $productAlias,
        string $categoryAlias,
        bool $includeStatus = true
    ): void {
        $q = trim((string) ($filters['q'] ?? ''));
        $productId = $filters['product_id'] ?? null;
        $categoryId = $filters['category_id'] ?? null;
        $status = (string) ($filters['status'] ?? 'all');

        if ($q !== '') {
            $conditions[] = "({$productAlias}.sku LIKE :q_sku OR {$productAlias}.nombre LIKE :q_product OR {$categoryAlias}.nombre LIKE :q_category)";
            $parameters['q_sku'] = '%' . $q . '%';
            $parameters['q_product'] = '%' . $q . '%';
            $parameters['q_category'] = '%' . $q . '%';
        }
        if (is_int($productId)) {
            $conditions[] = "{$productAlias}.id = :product_id";
            $parameters['product_id'] = $productId;
        }
        if (is_int($categoryId)) {
            $conditions[] = "{$categoryAlias}.id = :category_id";
            $parameters['category_id'] = $categoryId;
        }
        if ($includeStatus && $status !== 'all') {
            $conditions[] = "{$productAlias}.activo = :product_active";
            $parameters['product_active'] = $status === 'active' ? 1 : 0;
        }
    }

    /** @param list<string> $conditions @param array<string,mixed> $parameters @param array<string,mixed> $filters */
    private function warehouseFilter(array &$conditions, array &$parameters, array $filters, string $alias): void
    {
        $warehouseId = $filters['warehouse_id'] ?? null;

        if (is_int($warehouseId)) {
            $conditions[] = "{$alias}.id = :warehouse_id";
            $parameters['warehouse_id'] = $warehouseId;
        }
    }

    /**
     * @param list<string> $conditions
     * @param array<string, mixed> $parameters
     * @param array<string, mixed> $filters
     */
    private function movementFilters(
        array &$conditions,
        array &$parameters,
        array $filters,
        string $movementAlias,
        string $productAlias,
        string $categoryAlias,
        string $userAlias,
        string $originAlias,
        string $destinationAlias
    ): void {
        $q = trim((string) ($filters['q'] ?? ''));
        $productId = $filters['product_id'] ?? null;
        $categoryId = $filters['category_id'] ?? null;
        $warehouseId = $filters['warehouse_id'] ?? null;
        $userId = $filters['user_id'] ?? null;
        $status = (string) ($filters['movement_status'] ?? 'all');
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        if ($q !== '') {
            $conditions[] = "({$movementAlias}.folio LIKE :q_folio OR {$movementAlias}.motivo LIKE :q_reason OR {$productAlias}.sku LIKE :q_sku OR {$productAlias}.nombre LIKE :q_product OR {$userAlias}.nombre LIKE :q_user)";
            $parameters['q_folio'] = '%' . $q . '%';
            $parameters['q_reason'] = '%' . $q . '%';
            $parameters['q_sku'] = '%' . $q . '%';
            $parameters['q_product'] = '%' . $q . '%';
            $parameters['q_user'] = '%' . $q . '%';
        }
        if (is_int($productId)) {
            $conditions[] = "{$productAlias}.id = :product_id";
            $parameters['product_id'] = $productId;
        }
        if (is_int($categoryId)) {
            $conditions[] = "{$categoryAlias}.id = :category_id";
            $parameters['category_id'] = $categoryId;
        }
        if (is_int($warehouseId)) {
            $conditions[] = "({$originAlias}.id = :warehouse_id_origin OR {$destinationAlias}.id = :warehouse_id_destination)";
            $parameters['warehouse_id_origin'] = $warehouseId;
            $parameters['warehouse_id_destination'] = $warehouseId;
        }
        if (is_int($userId)) {
            $conditions[] = "{$movementAlias}.usuario_id = :user_id";
            $parameters['user_id'] = $userId;
        }
        if ($status !== 'all') {
            $conditions[] = "{$movementAlias}.estado = :movement_status";
            $parameters['movement_status'] = $status;
        }
        if (is_string($dateFrom)) {
            $conditions[] = "{$movementAlias}.fecha_movimiento >= :date_from";
            $parameters['date_from'] = $dateFrom . ' 00:00:00';
        }
        if (is_string($dateTo)) {
            $conditions[] = "{$movementAlias}.fecha_movimiento <= :date_to";
            $parameters['date_to'] = $dateTo . ' 23:59:59';
        }
    }

    /**
     * @param array<string, mixed> $parameters
     * @param array<string, string> $summary
     * @return array{base:string,order:string,parameters:array<string,mixed>,summary:array<string,string>}
     */
    private function makePlan(string $base, string $order, array $parameters, array $summary): array
    {
        return compact('base', 'order', 'parameters', 'summary');
    }

    /** @param array<string, mixed> $parameters */
    private function count(string $base, array $parameters): int
    {
        $statement = $this->pdo()->prepare('SELECT COUNT(*) FROM (' . $base . ') report_count');
        $this->bind($statement, $parameters);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    /** @param array<string, mixed> $parameters @param array<string,string> $expressions @return array<string,mixed> */
    private function summary(string $base, array $parameters, array $expressions): array
    {
        $select = [];

        foreach ($expressions as $alias => $expression) {
            $select[] = $expression . ' AS ' . $alias;
        }

        $statement = $this->pdo()->prepare(
            'SELECT ' . implode(', ', $select) . ' FROM (' . $base . ') report_summary'
        );
        $this->bind($statement, $parameters);
        $statement->execute();
        $row = $statement->fetch();

        return is_array($row) ? $row : [];
    }

    /** @param array<string, mixed> $parameters */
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
