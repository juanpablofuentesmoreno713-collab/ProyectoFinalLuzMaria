<?php

declare(strict_types=1);

namespace App\DAO;

use PDO;
use PDOStatement;

final class WarehouseDAO extends AbstractDAO
{
    /**
     * @param array{q?: string, status?: string, responsible_id?: int|null} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $parameters] = $this->buildFilters($filters);
        $count = $this->pdo()->prepare(
            'SELECT COUNT(*)
             FROM almacenes a
             LEFT JOIN usuarios u ON u.id = a.responsable_usuario_id
             ' . $where
        );
        $this->bind($count, $parameters);
        $count->execute();
        $total = (int) $count->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);

        $statement = $this->pdo()->prepare(
            'SELECT a.id, a.codigo, a.nombre, a.ubicacion, a.responsable_usuario_id,
                    u.nombre AS responsable_nombre, u.activo AS responsable_activo,
                    a.activo, a.created_at, a.updated_at,
                    COALESCE(SUM(e.cantidad), 0.000) AS existencia_total,
                    COUNT(DISTINCT CASE WHEN e.cantidad > 0 THEN e.producto_id END) AS productos_con_stock
             FROM almacenes a
             LEFT JOIN usuarios u ON u.id = a.responsable_usuario_id
             LEFT JOIN existencias e ON e.almacen_id = a.id
             ' . $where . '
             GROUP BY a.id, a.codigo, a.nombre, a.ubicacion, a.responsable_usuario_id,
                      u.nombre, u.activo, a.activo, a.created_at, a.updated_at
             ORDER BY a.activo DESC, a.nombre ASC, a.id ASC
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
            'SELECT a.id, a.codigo, a.nombre, a.ubicacion, a.responsable_usuario_id,
                    u.nombre AS responsable_nombre, u.activo AS responsable_activo,
                    a.activo, a.created_at, a.updated_at,
                    COALESCE(SUM(e.cantidad), 0.000) AS existencia_total,
                    COUNT(DISTINCT CASE WHEN e.cantidad > 0 THEN e.producto_id END) AS productos_con_stock
             FROM almacenes a
             LEFT JOIN usuarios u ON u.id = a.responsable_usuario_id
             LEFT JOIN existencias e ON e.almacen_id = a.id
             WHERE a.id = :id
             GROUP BY a.id, a.codigo, a.nombre, a.ubicacion, a.responsable_usuario_id,
                      u.nombre, u.activo, a.activo, a.created_at, a.updated_at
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
            'SELECT id, codigo, nombre, ubicacion, responsable_usuario_id,
                    activo, created_at, updated_at
             FROM almacenes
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
        $row['responsable_usuario_id'] = $row['responsable_usuario_id'] !== null
            ? (int) $row['responsable_usuario_id']
            : null;
        $row['activo'] = (bool) $row['activo'];

        return $row;
    }

    public function codeExists(string $code, ?int $exceptId = null, ?PDO $pdo = null): bool
    {
        $pdo ??= $this->pdo();
        $sql = 'SELECT 1 FROM almacenes WHERE codigo = :codigo';

        if ($exceptId !== null) {
            $sql .= ' AND id <> :except_id';
        }

        $sql .= ' LIMIT 1';
        $statement = $pdo->prepare($sql);
        $statement->bindValue(':codigo', $code);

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
            'INSERT INTO almacenes (
                codigo, nombre, ubicacion, responsable_usuario_id, activo
             ) VALUES (
                :codigo, :nombre, :ubicacion, :responsable_usuario_id, 1
             )'
        );
        $this->bindWarehouseData($statement, $data);
        $statement->execute();

        return (int) $pdo->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data, PDO $pdo): void
    {
        $statement = $pdo->prepare(
            'UPDATE almacenes
             SET codigo = :codigo,
                 nombre = :nombre,
                 ubicacion = :ubicacion,
                 responsable_usuario_id = :responsable_usuario_id
             WHERE id = :id'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $this->bindWarehouseData($statement, $data);
        $statement->execute();
    }

    public function setActive(int $id, bool $active, PDO $pdo): void
    {
        $statement = $pdo->prepare('UPDATE almacenes SET activo = :activo WHERE id = :id');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':activo', $active ? 1 : 0, PDO::PARAM_INT);
        $statement->execute();
    }

    public function responsibleIsActive(int $userId, ?PDO $pdo = null, bool $forUpdate = false): bool
    {
        $pdo ??= $this->pdo();
        $sql = 'SELECT activo FROM usuarios WHERE id = :id LIMIT 1';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $statement = $pdo->prepare($sql);
        $statement->bindValue(':id', $userId, PDO::PARAM_INT);
        $statement->execute();
        $value = $statement->fetchColumn();

        return $value !== false && (bool) $value;
    }

    public function totalStock(int $warehouseId, PDO $pdo): string
    {
        $statement = $pdo->prepare(
            'SELECT COALESCE(SUM(cantidad), 0.000) FROM existencias WHERE almacen_id = :warehouse_id'
        );
        $statement->bindValue(':warehouse_id', $warehouseId, PDO::PARAM_INT);
        $statement->execute();

        return (string) $statement->fetchColumn();
    }

    /** @return list<array{id: int, nombre: string, activo: bool}> */
    public function responsibleOptions(bool $includeInactive = true): array
    {
        $sql = 'SELECT id, nombre, activo FROM usuarios';

        if (!$includeInactive) {
            $sql .= ' WHERE activo = 1';
        }

        $sql .= ' ORDER BY activo DESC, nombre ASC, id ASC';
        $rows = $this->pdo()->query($sql)->fetchAll();

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'nombre' => (string) $row['nombre'],
            'activo' => (bool) $row['activo'],
        ], $rows);
    }

    /** @param array<string, mixed> $data */
    private function bindWarehouseData(PDOStatement $statement, array $data): void
    {
        $statement->bindValue(':codigo', $data['codigo']);
        $statement->bindValue(':nombre', $data['nombre']);
        $statement->bindValue(
            ':ubicacion',
            $data['ubicacion'],
            $data['ubicacion'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
        $statement->bindValue(
            ':responsable_usuario_id',
            $data['responsable_usuario_id'],
            $data['responsable_usuario_id'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT
        );
    }

    /** @param array<string, mixed> $row @return array<string, mixed> */
    private function mapRow(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $row['responsable_usuario_id'] = $row['responsable_usuario_id'] !== null
            ? (int) $row['responsable_usuario_id']
            : null;
        $row['responsable_activo'] = $row['responsable_activo'] !== null
            ? (bool) $row['responsable_activo']
            : null;
        $row['activo'] = (bool) $row['activo'];
        $row['existencia_total'] = (string) ($row['existencia_total'] ?? '0.000');
        $row['productos_con_stock'] = (int) ($row['productos_con_stock'] ?? 0);
        $row['ubicacion'] = $row['ubicacion'] !== null ? (string) $row['ubicacion'] : null;

        return $row;
    }

    /**
     * @param array{q?: string, status?: string, responsible_id?: int|null} $filters
     * @return array{0: string, 1: array<string, string|int>}
     */
    private function buildFilters(array $filters): array
    {
        $conditions = ['1 = 1'];
        $parameters = [];
        $q = trim((string) ($filters['q'] ?? ''));
        $status = (string) ($filters['status'] ?? 'all');
        $responsibleId = $filters['responsible_id'] ?? null;

        if ($q !== '') {
            $conditions[] = '(
                a.codigo LIKE :q_code
                OR a.nombre LIKE :q_name
                OR a.ubicacion LIKE :q_location
                OR u.nombre LIKE :q_responsible
            )';
            $parameters['q_code'] = '%' . $q . '%';
            $parameters['q_name'] = '%' . $q . '%';
            $parameters['q_location'] = '%' . $q . '%';
            $parameters['q_responsible'] = '%' . $q . '%';
        }

        if ($status === 'active') {
            $conditions[] = 'a.activo = 1';
        } elseif ($status === 'inactive') {
            $conditions[] = 'a.activo = 0';
        }

        if (is_int($responsibleId) && $responsibleId > 0) {
            $conditions[] = 'a.responsable_usuario_id = :responsible_id';
            $parameters['responsible_id'] = $responsibleId;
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
