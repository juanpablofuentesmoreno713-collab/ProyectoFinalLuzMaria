<?php

declare(strict_types=1);

namespace App\DAO;

use App\Helpers\Decimal;
use PDO;

final class DashboardDAO extends AbstractDAO
{
    /** @return array<string, int|float|string> */
    public function metrics(string $dateFrom, string $dateTo): array
    {
        $statement = $this->pdo()->prepare(
            "SELECT
                (SELECT COUNT(*) FROM productos p INNER JOIN categorias c ON c.id = p.categoria_id WHERE p.activo = 1 AND c.activo = 1) AS productos_activos,
                (SELECT COUNT(*) FROM categorias WHERE activo = 1) AS categorias_activas,
                (SELECT COUNT(*) FROM almacenes WHERE activo = 1) AS almacenes_activos,
                (SELECT COUNT(*) FROM usuarios WHERE activo = 1) AS usuarios_activos,
                (SELECT COUNT(*) FROM evidencias WHERE estado = 'ACTIVA') AS evidencias_activas,
                (SELECT COALESCE(SUM(tamano_bytes), 0) FROM evidencias WHERE estado = 'ACTIVA') AS evidencias_bytes,
                (SELECT COUNT(*) FROM movimientos WHERE fecha_movimiento BETWEEN :date_from_movements AND :date_to_movements) AS movimientos_periodo,
                (
                    SELECT COALESCE(SUM(e.cantidad * p.precio_unitario), 0)
                    FROM existencias e
                    INNER JOIN productos p ON p.id = e.producto_id AND p.activo = 1
                    INNER JOIN categorias c ON c.id = p.categoria_id AND c.activo = 1
                    INNER JOIN almacenes a ON a.id = e.almacen_id AND a.activo = 1
                ) AS valor_inventario,
                (
                    SELECT COUNT(*)
                    FROM (
                        SELECT p.id, p.stock_minimo,
                               COALESCE(SUM(CASE WHEN a.activo = 1 THEN e.cantidad ELSE 0 END), 0) AS cantidad_total
                        FROM productos p
                        INNER JOIN categorias c ON c.id = p.categoria_id AND c.activo = 1
                        LEFT JOIN existencias e ON e.producto_id = p.id
                        LEFT JOIN almacenes a ON a.id = e.almacen_id
                        WHERE p.activo = 1
                        GROUP BY p.id, p.stock_minimo
                        HAVING cantidad_total > 0 AND cantidad_total <= p.stock_minimo
                    ) low_products
                ) AS productos_stock_bajo,
                (
                    SELECT COUNT(*)
                    FROM (
                        SELECT p.id,
                               COALESCE(SUM(CASE WHEN a.activo = 1 THEN e.cantidad ELSE 0 END), 0) AS cantidad_total
                        FROM productos p
                        INNER JOIN categorias c ON c.id = p.categoria_id AND c.activo = 1
                        LEFT JOIN existencias e ON e.producto_id = p.id
                        LEFT JOIN almacenes a ON a.id = e.almacen_id
                        WHERE p.activo = 1
                        GROUP BY p.id
                        HAVING cantidad_total = 0
                    ) empty_products
                ) AS productos_agotados"
        );
        $statement->bindValue(':date_from_movements', $dateFrom);
        $statement->bindValue(':date_to_movements', $dateTo);
        $statement->execute();
        $row = $statement->fetch() ?: [];

        return [
            'productos_activos' => (int) ($row['productos_activos'] ?? 0),
            'categorias_activas' => (int) ($row['categorias_activas'] ?? 0),
            'almacenes_activos' => (int) ($row['almacenes_activos'] ?? 0),
            'usuarios_activos' => (int) ($row['usuarios_activos'] ?? 0),
            'evidencias_activas' => (int) ($row['evidencias_activas'] ?? 0),
            'evidencias_bytes' => (int) ($row['evidencias_bytes'] ?? 0),
            'movimientos_periodo' => (int) ($row['movimientos_periodo'] ?? 0),
            'valor_inventario' => (string) ($row['valor_inventario'] ?? '0.00'),
            'productos_stock_bajo' => (int) ($row['productos_stock_bajo'] ?? 0),
            'productos_agotados' => (int) ($row['productos_agotados'] ?? 0),
        ];
    }

    /** @return list<array{fecha:string,entradas:string,salidas:string,transferencias:string}> */
    public function movementSeries(string $dateFrom, string $dateTo): array
    {
        $statement = $this->pdo()->prepare(
            "SELECT DATE(m.fecha_movimiento) AS fecha,
                    COALESCE(SUM(CASE WHEN m.tipo = 'ENTRADA' THEN d.cantidad ELSE 0 END), 0) AS entradas,
                    COALESCE(SUM(CASE WHEN m.tipo = 'SALIDA' THEN d.cantidad ELSE 0 END), 0) AS salidas,
                    COALESCE(SUM(CASE WHEN m.tipo = 'TRANSFERENCIA' THEN d.cantidad ELSE 0 END), 0) AS transferencias
             FROM movimientos m
             INNER JOIN detalle_movimientos d ON d.movimiento_id = m.id
             WHERE m.estado = 'CONFIRMADO'
               AND m.fecha_movimiento BETWEEN :date_from AND :date_to
             GROUP BY DATE(m.fecha_movimiento)
             ORDER BY fecha ASC"
        );
        $statement->bindValue(':date_from', $dateFrom);
        $statement->bindValue(':date_to', $dateTo);
        $statement->execute();

        return array_map(static fn (array $row): array => [
            'fecha' => (string) $row['fecha'],
            'entradas' => (string) $row['entradas'],
            'salidas' => (string) $row['salidas'],
            'transferencias' => (string) $row['transferencias'],
        ], $statement->fetchAll());
    }

    /** @return list<array<string, mixed>> */
    public function warehouseDistribution(int $limit): array
    {
        $statement = $this->pdo()->prepare(
            'SELECT a.id, a.codigo, a.nombre,
                    COALESCE(SUM(CASE WHEN p.activo = 1 AND c.activo = 1 THEN e.cantidad ELSE 0 END), 0) AS cantidad,
                    COALESCE(SUM(CASE WHEN p.activo = 1 AND c.activo = 1 THEN e.cantidad * p.precio_unitario ELSE 0 END), 0) AS valor
             FROM almacenes a
             LEFT JOIN existencias e ON e.almacen_id = a.id
             LEFT JOIN productos p ON p.id = e.producto_id
             LEFT JOIN categorias c ON c.id = p.categoria_id
             WHERE a.activo = 1
             GROUP BY a.id, a.codigo, a.nombre
             ORDER BY valor DESC, a.nombre ASC
             LIMIT :limit'
        );
        $statement->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $statement->execute();

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'codigo' => (string) $row['codigo'],
            'nombre' => (string) $row['nombre'],
            'cantidad' => (string) $row['cantidad'],
            'valor' => (string) $row['valor'],
        ], $statement->fetchAll());
    }

    /** @return list<array<string, mixed>> */
    public function latestMovements(int $limit): array
    {
        $statement = $this->pdo()->prepare(
            "SELECT m.id, m.folio, m.tipo, m.estado, m.es_compensatorio,
                    m.fecha_movimiento, m.motivo, u.nombre AS usuario,
                    ao.codigo AS origen_codigo, ao.nombre AS origen_nombre,
                    ad.codigo AS destino_codigo, ad.nombre AS destino_nombre,
                    COALESCE(det.productos, 0) AS productos,
                    COALESCE(det.cantidad_total, 0) AS cantidad_total,
                    COALESCE(ev.evidencias, 0) AS evidencias
             FROM movimientos m
             INNER JOIN usuarios u ON u.id = m.usuario_id
             LEFT JOIN almacenes ao ON ao.id = m.almacen_origen_id
             LEFT JOIN almacenes ad ON ad.id = m.almacen_destino_id
             LEFT JOIN (
                 SELECT movimiento_id, COUNT(*) AS productos, SUM(cantidad) AS cantidad_total
                 FROM detalle_movimientos
                 GROUP BY movimiento_id
             ) det ON det.movimiento_id = m.id
             LEFT JOIN (
                 SELECT movimiento_id, COUNT(*) AS evidencias
                 FROM evidencias
                 WHERE estado = 'ACTIVA'
                 GROUP BY movimiento_id
             ) ev ON ev.movimiento_id = m.id
             ORDER BY m.fecha_movimiento DESC, m.id DESC
             LIMIT :limit"
        );
        $statement->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $statement->execute();

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'folio' => (string) $row['folio'],
            'tipo' => (string) $row['tipo'],
            'estado' => (string) $row['estado'],
            'es_compensatorio' => (bool) $row['es_compensatorio'],
            'fecha_movimiento' => (string) $row['fecha_movimiento'],
            'motivo' => (string) $row['motivo'],
            'usuario' => (string) $row['usuario'],
            'origen' => $row['origen_codigo'] !== null
                ? (string) $row['origen_codigo'] . ' · ' . (string) $row['origen_nombre']
                : null,
            'destino' => $row['destino_codigo'] !== null
                ? (string) $row['destino_codigo'] . ' · ' . (string) $row['destino_nombre']
                : null,
            'productos' => (int) $row['productos'],
            'cantidad_total' => (string) $row['cantidad_total'],
            'evidencias' => (int) $row['evidencias'],
        ], $statement->fetchAll());
    }

    /** @return list<array<string, mixed>> */
    public function lowStockProducts(int $limit): array
    {
        $statement = $this->pdo()->prepare(
            'SELECT p.id, p.sku, p.nombre, p.unidad_medida, p.stock_minimo,
                    COALESCE(SUM(CASE WHEN a.activo = 1 THEN e.cantidad ELSE 0 END), 0) AS cantidad_total
             FROM productos p
             INNER JOIN categorias c ON c.id = p.categoria_id AND c.activo = 1
             LEFT JOIN existencias e ON e.producto_id = p.id
             LEFT JOIN almacenes a ON a.id = e.almacen_id
             WHERE p.activo = 1
             GROUP BY p.id, p.sku, p.nombre, p.unidad_medida, p.stock_minimo
             HAVING cantidad_total <= p.stock_minimo
             ORDER BY cantidad_total ASC, p.nombre ASC
             LIMIT :limit'
        );
        $statement->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $statement->execute();

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'sku' => (string) $row['sku'],
            'nombre' => (string) $row['nombre'],
            'unidad_medida' => (string) $row['unidad_medida'],
            'stock_minimo' => (string) $row['stock_minimo'],
            'cantidad_total' => (string) $row['cantidad_total'],
            'estado' => Decimal::compare((string) $row['cantidad_total'], '0.000') <= 0 ? 'agotado' : 'bajo',
        ], $statement->fetchAll());
    }
}
