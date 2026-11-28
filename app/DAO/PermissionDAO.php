<?php

declare(strict_types=1);

namespace App\DAO;

use PDO;

final class PermissionDAO extends AbstractDAO
{
    /** @return list<array<string, mixed>> */
    public function allActiveGrouped(): array
    {
        $statement = $this->pdo()->query(
            'SELECT id, clave, nombre, modulo, descripcion
             FROM permisos
             WHERE activo = 1
             ORDER BY modulo, nombre'
        );
        $rows = $statement->fetchAll();

        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
        }
        unset($row);

        return $rows;
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $statement = $this->pdo()->prepare(
            'SELECT id, clave, nombre, modulo, descripcion, activo, created_at, updated_at
             FROM permisos WHERE id = :id LIMIT 1'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $permission = $statement->fetch();

        if (!is_array($permission)) {
            return null;
        }

        $permission['id'] = (int) $permission['id'];
        $permission['activo'] = (bool) $permission['activo'];

        return $permission;
    }

    /**
     * @param array{q?: string, status?: string, module?: string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $parameters] = $this->buildFilters($filters);
        $count = $this->pdo()->prepare('SELECT COUNT(*) FROM permisos p ' . $where);
        $this->bind($count, $parameters);
        $count->execute();
        $total = (int) $count->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);

        $statement = $this->pdo()->prepare(
            'SELECT p.id, p.clave, p.nombre, p.modulo, p.descripcion, p.activo,
                    p.created_at, p.updated_at,
                    COUNT(DISTINCT rp.rol_id) AS roles_count
             FROM permisos p
             LEFT JOIN rol_permiso rp ON rp.permiso_id = p.id
             ' . $where . '
             GROUP BY p.id, p.clave, p.nombre, p.modulo, p.descripcion, p.activo,
                      p.created_at, p.updated_at
             ORDER BY p.modulo, p.clave
             LIMIT :limit OFFSET :offset'
        );
        $this->bind($statement, $parameters);
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        $items = $statement->fetchAll();

        foreach ($items as &$item) {
            $item['id'] = (int) $item['id'];
            $item['activo'] = (bool) $item['activo'];
            $item['roles_count'] = (int) $item['roles_count'];
        }
        unset($item);

        return ['items' => $items, 'total' => $total];
    }

    /** @return list<string> */
    public function modules(): array
    {
        $statement = $this->pdo()->query(
            'SELECT DISTINCT modulo FROM permisos ORDER BY modulo'
        );

        return array_values(array_map('strval', $statement->fetchAll(PDO::FETCH_COLUMN)));
    }

    public function keyExists(string $key, ?int $exceptId = null, ?PDO $pdo = null): bool
    {
        $pdo ??= $this->pdo();
        $sql = 'SELECT 1 FROM permisos WHERE clave = :clave';

        if ($exceptId !== null) {
            $sql .= ' AND id <> :except_id';
        }

        $sql .= ' LIMIT 1';
        $statement = $pdo->prepare($sql);
        $statement->bindValue(':clave', $key);

        if ($exceptId !== null) {
            $statement->bindValue(':except_id', $exceptId, PDO::PARAM_INT);
        }

        $statement->execute();

        return $statement->fetchColumn() !== false;
    }

    public function create(
        string $key,
        string $name,
        string $module,
        ?string $description,
        bool $active,
        PDO $pdo
    ): int {
        $statement = $pdo->prepare(
            'INSERT INTO permisos (clave, nombre, modulo, descripcion, activo)
             VALUES (:clave, :nombre, :modulo, :descripcion, :activo)'
        );
        $statement->execute([
            'clave' => $key,
            'nombre' => $name,
            'modulo' => $module,
            'descripcion' => $description,
            'activo' => $active ? 1 : 0,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public function update(
        int $id,
        string $key,
        string $name,
        string $module,
        ?string $description,
        bool $active,
        PDO $pdo
    ): void {
        $statement = $pdo->prepare(
            'UPDATE permisos
             SET clave = :clave, nombre = :nombre, modulo = :modulo,
                 descripcion = :descripcion, activo = :activo
             WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'clave' => $key,
            'nombre' => $name,
            'modulo' => $module,
            'descripcion' => $description,
            'activo' => $active ? 1 : 0,
        ]);
    }

    /** @param list<int> $ids @return list<int> */
    public function validActiveIds(array $ids, ?PDO $pdo = null): array
    {
        if ($ids === []) {
            return [];
        }

        $pdo ??= $this->pdo();
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $statement = $pdo->prepare(
            "SELECT id FROM permisos WHERE activo = 1 AND id IN ({$placeholders}) ORDER BY id"
        );

        foreach (array_values($ids) as $index => $id) {
            $statement->bindValue($index + 1, $id, PDO::PARAM_INT);
        }

        $statement->execute();

        return array_values(array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN)));
    }

    /** @return list<int> */
    public function activeIds(?PDO $pdo = null): array
    {
        $pdo ??= $this->pdo();
        $statement = $pdo->query('SELECT id FROM permisos WHERE activo = 1 ORDER BY id');

        return array_values(array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN)));
    }

    public function assignToRole(int $permissionId, int $roleId, PDO $pdo): void
    {
        $statement = $pdo->prepare(
            'INSERT IGNORE INTO rol_permiso (rol_id, permiso_id)
             VALUES (:rol_id, :permiso_id)'
        );
        $statement->execute(['rol_id' => $roleId, 'permiso_id' => $permissionId]);
    }

    /** @param array{q?: string, status?: string, module?: string} $filters @return array{0: string, 1: array<string, string>} */
    private function buildFilters(array $filters): array
    {
        $conditions = ['1 = 1'];
        $parameters = [];
        $q = trim((string) ($filters['q'] ?? ''));
        $status = (string) ($filters['status'] ?? 'all');
        $module = trim((string) ($filters['module'] ?? ''));

        if ($q !== '') {
            $conditions[] = '(p.clave LIKE :q_key OR p.nombre LIKE :q_name OR p.descripcion LIKE :q_description)';
            $parameters['q_key'] = '%' . $q . '%';
            $parameters['q_name'] = '%' . $q . '%';
            $parameters['q_description'] = '%' . $q . '%';
        }

        if ($status === 'active') {
            $conditions[] = 'p.activo = 1';
        } elseif ($status === 'inactive') {
            $conditions[] = 'p.activo = 0';
        }

        if ($module !== '') {
            $conditions[] = 'p.modulo = :module';
            $parameters['module'] = $module;
        }

        return ['WHERE ' . implode(' AND ', $conditions), $parameters];
    }

    /** @param array<string, string> $parameters */
    private function bind(\PDOStatement $statement, array $parameters): void
    {
        foreach ($parameters as $name => $value) {
            $statement->bindValue(':' . $name, $value, PDO::PARAM_STR);
        }
    }
}
