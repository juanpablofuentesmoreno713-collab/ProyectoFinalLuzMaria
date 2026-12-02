<?php

declare(strict_types=1);

namespace App\DAO;

use PDO;
use PDOStatement;

final class CategoryDAO extends AbstractDAO
{
    /**
     * @param array{q?: string, status?: string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $parameters] = $this->buildFilters($filters);
        $count = $this->pdo()->prepare('SELECT COUNT(*) FROM categorias c ' . $where);
        $this->bind($count, $parameters);
        $count->execute();
        $total = (int) $count->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);

        $statement = $this->pdo()->prepare(
            'SELECT c.id, c.nombre, c.descripcion, c.activo, c.created_at, c.updated_at,
                    COUNT(p.id) AS productos_count,
                    SUM(CASE WHEN p.activo = 1 THEN 1 ELSE 0 END) AS productos_activos_count
             FROM categorias c
             LEFT JOIN productos p ON p.categoria_id = c.id
             ' . $where . '
             GROUP BY c.id, c.nombre, c.descripcion, c.activo, c.created_at, c.updated_at
             ORDER BY c.activo DESC, c.nombre ASC, c.id ASC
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
            'SELECT c.id, c.nombre, c.descripcion, c.activo, c.created_at, c.updated_at,
                    COUNT(p.id) AS productos_count,
                    SUM(CASE WHEN p.activo = 1 THEN 1 ELSE 0 END) AS productos_activos_count
             FROM categorias c
             LEFT JOIN productos p ON p.categoria_id = c.id
             WHERE c.id = :id
             GROUP BY c.id, c.nombre, c.descripcion, c.activo, c.created_at, c.updated_at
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
            'SELECT id, nombre, descripcion, activo, created_at, updated_at
             FROM categorias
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
        $row['activo'] = (bool) $row['activo'];

        return $row;
    }

    public function nameExists(string $name, ?int $exceptId = null, ?PDO $pdo = null): bool
    {
        $pdo ??= $this->pdo();
        $sql = 'SELECT 1 FROM categorias WHERE nombre = :nombre';

        if ($exceptId !== null) {
            $sql .= ' AND id <> :except_id';
        }

        $sql .= ' LIMIT 1';
        $statement = $pdo->prepare($sql);
        $statement->bindValue(':nombre', $name);

        if ($exceptId !== null) {
            $statement->bindValue(':except_id', $exceptId, PDO::PARAM_INT);
        }

        $statement->execute();

        return $statement->fetchColumn() !== false;
    }

    public function create(string $name, ?string $description, PDO $pdo): int
    {
        $statement = $pdo->prepare(
            'INSERT INTO categorias (nombre, descripcion, activo)
             VALUES (:nombre, :descripcion, 1)'
        );
        $statement->bindValue(':nombre', $name);
        $statement->bindValue(':descripcion', $description, $description === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->execute();

        return (int) $pdo->lastInsertId();
    }

    public function update(int $id, string $name, ?string $description, PDO $pdo): void
    {
        $statement = $pdo->prepare(
            'UPDATE categorias
             SET nombre = :nombre, descripcion = :descripcion
             WHERE id = :id'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':nombre', $name);
        $statement->bindValue(':descripcion', $description, $description === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->execute();
    }

    public function setActive(int $id, bool $active, PDO $pdo): void
    {
        $statement = $pdo->prepare('UPDATE categorias SET activo = :activo WHERE id = :id');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':activo', $active ? 1 : 0, PDO::PARAM_INT);
        $statement->execute();
    }

    public function activeProductCount(int $categoryId, PDO $pdo): int
    {
        $statement = $pdo->prepare(
            'SELECT COUNT(*) FROM productos WHERE categoria_id = :category_id AND activo = 1'
        );
        $statement->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function isActive(int $categoryId, ?PDO $pdo = null, bool $forUpdate = false): bool
    {
        $pdo ??= $this->pdo();
        $sql = 'SELECT activo FROM categorias WHERE id = :id LIMIT 1';

        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $statement = $pdo->prepare($sql);
        $statement->bindValue(':id', $categoryId, PDO::PARAM_INT);
        $statement->execute();
        $value = $statement->fetchColumn();

        return $value !== false && (bool) $value;
    }

    /** @return list<array{id: int, nombre: string, activo: bool}> */
    public function options(bool $includeInactive = true): array
    {
        $sql = 'SELECT id, nombre, activo FROM categorias';

        if (!$includeInactive) {
            $sql .= ' WHERE activo = 1';
        }

        $sql .= ' ORDER BY activo DESC, nombre ASC';
        $rows = $this->pdo()->query($sql)->fetchAll();

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'nombre' => (string) $row['nombre'],
            'activo' => (bool) $row['activo'],
        ], $rows);
    }

    /** @param array<string, mixed> $row @return array<string, mixed> */
    private function mapRow(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $row['activo'] = (bool) $row['activo'];
        $row['productos_count'] = (int) ($row['productos_count'] ?? 0);
        $row['productos_activos_count'] = (int) ($row['productos_activos_count'] ?? 0);
        $row['descripcion'] = $row['descripcion'] !== null ? (string) $row['descripcion'] : null;

        return $row;
    }

    /**
     * @param array{q?: string, status?: string} $filters
     * @return array{0: string, 1: array<string, string>}
     */
    private function buildFilters(array $filters): array
    {
        $conditions = ['1 = 1'];
        $parameters = [];
        $q = trim((string) ($filters['q'] ?? ''));
        $status = (string) ($filters['status'] ?? 'all');

        if ($q !== '') {
            $conditions[] = '(c.nombre LIKE :q_name OR c.descripcion LIKE :q_description)';
            $parameters['q_name'] = '%' . $q . '%';
            $parameters['q_description'] = '%' . $q . '%';
        }

        if ($status === 'active') {
            $conditions[] = 'c.activo = 1';
        } elseif ($status === 'inactive') {
            $conditions[] = 'c.activo = 0';
        }

        return ['WHERE ' . implode(' AND ', $conditions), $parameters];
    }

    /** @param array<string, string> $parameters */
    private function bind(PDOStatement $statement, array $parameters): void
    {
        foreach ($parameters as $name => $value) {
            $statement->bindValue(':' . $name, $value, PDO::PARAM_STR);
        }
    }
}
