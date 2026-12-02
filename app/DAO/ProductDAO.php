<?php

declare(strict_types=1);

namespace App\DAO;

use PDO;
use PDOStatement;

final class ProductDAO extends AbstractDAO
{
    /**
     * @param array{q?: string, status?: string, category_id?: int|null} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $parameters] = $this->buildFilters($filters);
        $count = $this->pdo()->prepare(
            'SELECT COUNT(*)
             FROM productos p
             INNER JOIN categorias c ON c.id = p.categoria_id
             ' . $where
        );
        $this->bind($count, $parameters);
        $count->execute();
        $total = (int) $count->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);

        $statement = $this->pdo()->prepare(
            'SELECT p.id, p.sku, p.nombre, p.descripcion, p.categoria_id,
                    c.nombre AS categoria_nombre, c.activo AS categoria_activa,
                    p.unidad_medida, p.precio_unitario, p.stock_minimo, p.activo,
                    p.created_at, p.updated_at,
                    COALESCE(SUM(e.cantidad), 0.000) AS existencia_total,
                    COUNT(DISTINCT CASE WHEN e.cantidad > 0 THEN e.almacen_id END) AS almacenes_con_stock
             FROM productos p
             INNER JOIN categorias c ON c.id = p.categoria_id
             LEFT JOIN existencias e ON e.producto_id = p.id
             ' . $where . '
             GROUP BY p.id, p.sku, p.nombre, p.descripcion, p.categoria_id,
                      c.nombre, c.activo, p.unidad_medida, p.precio_unitario,
                      p.stock_minimo, p.activo, p.created_at, p.updated_at
             ORDER BY p.activo DESC, p.nombre ASC, p.id ASC
             LIMIT :limit OFFSET :offset'
        );
        $this->bind($statement, $parameters);
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => array_map([$this, 'mapRow'], $statement->fetchAll()),
            'total' => $total,
        ];
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id, ?PDO $pdo = null): ?array
    {
        $pdo ??= $this->pdo();
        $statement = $pdo->prepare(
            'SELECT p.id, p.sku, p.nombre, p.descripcion, p.categoria_id,
                    c.nombre AS categoria_nombre, c.activo AS categoria_activa,
                    p.unidad_medida, p.precio_unitario, p.stock_minimo, p.activo,
                    p.created_at, p.updated_at,
                    COALESCE(SUM(e.cantidad), 0.000) AS existencia_total,
                    COUNT(DISTINCT CASE WHEN e.cantidad > 0 THEN e.almacen_id END) AS almacenes_con_stock
             FROM productos p
             INNER JOIN categorias c ON c.id = p.categoria_id
             LEFT JOIN existencias e ON e.producto_id = p.id
             WHERE p.id = :id
             GROUP BY p.id, p.sku, p.nombre, p.descripcion, p.categoria_id,
                      c.nombre, c.activo, p.unidad_medida, p.precio_unitario,
                      p.stock_minimo, p.activo, p.created_at, p.updated_at
             LIMIT 1'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();

        return is_array($row) ? $this->mapRow($row) : null;
    }

    /** @return array<string, mixed>|null */
    public function findByIdForUpdate(int $id, PDO $pdo): ?array
    {
        $statement = $pdo->prepare(
            'SELECT id, sku, nombre, descripcion, categoria_id, unidad_medida,
                    precio_unitario, stock_minimo, activo, created_at, updated_at
             FROM productos
             WHERE id = :id
             FOR UPDATE'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();

        if (!is_array($row)) {
            return null;
        }

        $row['id'] = (int) $row['id'];
        $row['categoria_id'] = (int) $row['categoria_id'];
        $row['activo'] = (bool) $row['activo'];
        $row['precio_unitario'] = (string) $row['precio_unitario'];
        $row['stock_minimo'] = (string) $row['stock_minimo'];

        return $row;
    }

    public function skuExists(string $sku, ?int $exceptId = null, ?PDO $pdo = null): bool
    {
        $pdo ??= $this->pdo();
        $sql = 'SELECT 1 FROM productos WHERE sku = :sku';

        if ($exceptId !== null) {
            $sql .= ' AND id <> :except_id';
        }

        $sql .= ' LIMIT 1';
        $statement = $pdo->prepare($sql);
        $statement->bindValue(':sku', $sku);

        if ($exceptId !== null) {
            $statement->bindValue(':except_id', $exceptId, PDO::PARAM_INT);
        }

        $statement->execute();

        return $statement->fetchColumn() !== false;
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, PDO $pdo): int
    {
        $statement = $pdo->prepare(
            'INSERT INTO productos (
                sku, nombre, descripcion, categoria_id, unidad_medida,
                precio_unitario, stock_minimo, activo
             ) VALUES (
                :sku, :nombre, :descripcion, :categoria_id, :unidad_medida,
                :precio_unitario, :stock_minimo, 1
             )'
        );
        $statement->bindValue(':sku', $data['sku']);
        $statement->bindValue(':nombre', $data['nombre']);
        $statement->bindValue(
            ':descripcion',
            $data['descripcion'],
            $data['descripcion'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
        $statement->bindValue(':categoria_id', $data['categoria_id'], PDO::PARAM_INT);
        $statement->bindValue(':unidad_medida', $data['unidad_medida']);
        $statement->bindValue(':precio_unitario', $data['precio_unitario']);
        $statement->bindValue(':stock_minimo', $data['stock_minimo']);
        $statement->execute();

        return (int) $pdo->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data, PDO $pdo): void
    {
        $statement = $pdo->prepare(
            'UPDATE productos
             SET sku = :sku,
                 nombre = :nombre,
                 descripcion = :descripcion,
                 categoria_id = :categoria_id,
                 unidad_medida = :unidad_medida,
                 precio_unitario = :precio_unitario,
                 stock_minimo = :stock_minimo
             WHERE id = :id'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':sku', $data['sku']);
        $statement->bindValue(':nombre', $data['nombre']);
        $statement->bindValue(
            ':descripcion',
            $data['descripcion'],
            $data['descripcion'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
        $statement->bindValue(':categoria_id', $data['categoria_id'], PDO::PARAM_INT);
        $statement->bindValue(':unidad_medida', $data['unidad_medida']);
        $statement->bindValue(':precio_unitario', $data['precio_unitario']);
        $statement->bindValue(':stock_minimo', $data['stock_minimo']);
        $statement->execute();
    }

    public function setActive(int $id, bool $active, PDO $pdo): void
    {
        $statement = $pdo->prepare('UPDATE productos SET activo = :activo WHERE id = :id');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':activo', $active ? 1 : 0, PDO::PARAM_INT);
        $statement->execute();
    }

    public function totalStock(int $productId, PDO $pdo): string
    {
        $statement = $pdo->prepare(
            'SELECT COALESCE(SUM(cantidad), 0.000) FROM existencias WHERE producto_id = :product_id'
        );
        $statement->bindValue(':product_id', $productId, PDO::PARAM_INT);
        $statement->execute();

        return (string) $statement->fetchColumn();
    }

    /** @param array<string, mixed> $row @return array<string, mixed> */
    private function mapRow(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $row['categoria_id'] = (int) $row['categoria_id'];
        $row['categoria_activa'] = (bool) $row['categoria_activa'];
        $row['activo'] = (bool) $row['activo'];
        $row['precio_unitario'] = (string) $row['precio_unitario'];
        $row['stock_minimo'] = (string) $row['stock_minimo'];
        $row['existencia_total'] = (string) ($row['existencia_total'] ?? '0.000');
        $row['almacenes_con_stock'] = (int) ($row['almacenes_con_stock'] ?? 0);
        $row['descripcion'] = $row['descripcion'] !== null ? (string) $row['descripcion'] : null;

        return $row;
    }

    /**
     * @param array{q?: string, status?: string, category_id?: int|null} $filters
     * @return array{0: string, 1: array<string, string|int>}
     */
    private function buildFilters(array $filters): array
    {
        $conditions = ['1 = 1'];
        $parameters = [];
        $q = trim((string) ($filters['q'] ?? ''));
        $status = (string) ($filters['status'] ?? 'all');
        $categoryId = $filters['category_id'] ?? null;

        if ($q !== '') {
            $conditions[] = '(
                p.sku LIKE :q_sku
                OR p.nombre LIKE :q_name
                OR p.descripcion LIKE :q_description
                OR c.nombre LIKE :q_category
            )';
            $parameters['q_sku'] = '%' . $q . '%';
            $parameters['q_name'] = '%' . $q . '%';
            $parameters['q_description'] = '%' . $q . '%';
            $parameters['q_category'] = '%' . $q . '%';
        }

        if ($status === 'active') {
            $conditions[] = 'p.activo = 1';
        } elseif ($status === 'inactive') {
            $conditions[] = 'p.activo = 0';
        }

        if (is_int($categoryId) && $categoryId > 0) {
            $conditions[] = 'p.categoria_id = :category_id';
            $parameters['category_id'] = $categoryId;
        }

        return ['WHERE ' . implode(' AND ', $conditions), $parameters];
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
