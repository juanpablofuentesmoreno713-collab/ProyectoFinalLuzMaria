<?php

declare(strict_types=1);

namespace App\DAO;

use PDO;

final class RoleDAO extends AbstractDAO
{
    /** @return list<array{id: int, nombre: string, descripcion: string|null}> */
    public function allActive(): array
    {
        $statement = $this->pdo()->query(
            'SELECT id, nombre, descripcion FROM roles WHERE activo = 1 ORDER BY nombre'
        );

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'nombre' => (string) $row['nombre'],
            'descripcion' => $row['descripcion'] !== null ? (string) $row['descripcion'] : null,
        ], $statement->fetchAll());
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $statement = $this->pdo()->prepare(
            'SELECT id, nombre, descripcion, activo, created_at, updated_at
             FROM roles WHERE id = :id LIMIT 1'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $role = $statement->fetch();

        if (!is_array($role)) {
            return null;
        }

        $role['id'] = (int) $role['id'];
        $role['activo'] = (bool) $role['activo'];
        $role['permission_ids'] = $this->permissionIds($id);

        return $role;
    }

    /**
     * @param array{q?: string, status?: string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $parameters] = $this->buildFilters($filters);
        $count = $this->pdo()->prepare('SELECT COUNT(*) FROM roles r ' . $where);
        $this->bind($count, $parameters);
        $count->execute();
        $total = (int) $count->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);

        $statement = $this->pdo()->prepare(
            'SELECT r.id, r.nombre, r.descripcion, r.activo, r.created_at, r.updated_at,
                    COUNT(DISTINCT ur.usuario_id) AS usuarios_count,
                    COUNT(DISTINCT rp.permiso_id) AS permisos_count
             FROM roles r
             LEFT JOIN usuario_rol ur ON ur.rol_id = r.id
             LEFT JOIN rol_permiso rp ON rp.rol_id = r.id
             ' . $where . '
             GROUP BY r.id, r.nombre, r.descripcion, r.activo, r.created_at, r.updated_at
             ORDER BY r.nombre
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
            $item['usuarios_count'] = (int) $item['usuarios_count'];
            $item['permisos_count'] = (int) $item['permisos_count'];
        }
        unset($item);

        return ['items' => $items, 'total' => $total];
    }

    public function nameExists(string $name, ?int $exceptId = null, ?PDO $pdo = null): bool
    {
        $pdo ??= $this->pdo();
        $sql = 'SELECT 1 FROM roles WHERE nombre = :nombre';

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

    public function create(string $name, ?string $description, bool $active, PDO $pdo): int
    {
        $statement = $pdo->prepare(
            'INSERT INTO roles (nombre, descripcion, activo)
             VALUES (:nombre, :descripcion, :activo)'
        );
        $statement->execute([
            'nombre' => $name,
            'descripcion' => $description,
            'activo' => $active ? 1 : 0,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public function update(int $id, string $name, ?string $description, bool $active, PDO $pdo): void
    {
        $statement = $pdo->prepare(
            'UPDATE roles
             SET nombre = :nombre, descripcion = :descripcion, activo = :activo
             WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'nombre' => $name,
            'descripcion' => $description,
            'activo' => $active ? 1 : 0,
        ]);
    }

    /** @param list<int> $permissionIds */
    public function syncPermissions(int $roleId, array $permissionIds, PDO $pdo): void
    {
        $delete = $pdo->prepare('DELETE FROM rol_permiso WHERE rol_id = :rol_id');
        $delete->bindValue(':rol_id', $roleId, PDO::PARAM_INT);
        $delete->execute();

        if ($permissionIds === []) {
            return;
        }

        $insert = $pdo->prepare(
            'INSERT INTO rol_permiso (rol_id, permiso_id) VALUES (:rol_id, :permiso_id)'
        );

        foreach (array_values(array_unique($permissionIds)) as $permissionId) {
            $insert->bindValue(':rol_id', $roleId, PDO::PARAM_INT);
            $insert->bindValue(':permiso_id', $permissionId, PDO::PARAM_INT);
            $insert->execute();
        }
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
            "SELECT id FROM roles WHERE activo = 1 AND id IN ({$placeholders}) ORDER BY id"
        );

        foreach (array_values($ids) as $index => $id) {
            $statement->bindValue($index + 1, $id, PDO::PARAM_INT);
        }

        $statement->execute();

        return array_values(array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN)));
    }

    public function administratorRoleId(string $roleName, ?PDO $pdo = null): ?int
    {
        $pdo ??= $this->pdo();
        $statement = $pdo->prepare('SELECT id FROM roles WHERE nombre = :nombre LIMIT 1');
        $statement->execute(['nombre' => $roleName]);
        $id = $statement->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    /** @return list<int> */
    private function permissionIds(int $roleId): array
    {
        $statement = $this->pdo()->prepare(
            'SELECT permiso_id FROM rol_permiso WHERE rol_id = :role_id ORDER BY permiso_id'
        );
        $statement->bindValue(':role_id', $roleId, PDO::PARAM_INT);
        $statement->execute();

        return array_values(array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN)));
    }

    /** @param array{q?: string, status?: string} $filters @return array{0: string, 1: array<string, string>} */
    private function buildFilters(array $filters): array
    {
        $conditions = ['1 = 1'];
        $parameters = [];
        $q = trim((string) ($filters['q'] ?? ''));
        $status = (string) ($filters['status'] ?? 'all');

        if ($q !== '') {
            $conditions[] = '(r.nombre LIKE :q_name OR r.descripcion LIKE :q_description)';
            $parameters['q_name'] = '%' . $q . '%';
            $parameters['q_description'] = '%' . $q . '%';
        }

        if ($status === 'active') {
            $conditions[] = 'r.activo = 1';
        } elseif ($status === 'inactive') {
            $conditions[] = 'r.activo = 0';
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
