<?php

declare(strict_types=1);

namespace App\DAO;

use PDO;

final class UserDAO extends AbstractDAO
{
    /** @return array<string, mixed>|null */
    public function findByEmail(string $email): ?array
    {
        $statement = $this->pdo()->prepare(
            'SELECT id, nombre, email, password_hash, activo, ultimo_acceso_at,
                    password_cambiado_at, session_version, created_at, updated_at
             FROM usuarios
             WHERE email = :email
             LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        return is_array($user) ? $user : null;
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $statement = $this->pdo()->prepare(
            'SELECT id, nombre, email, password_hash, activo, ultimo_acceso_at,
                    password_cambiado_at, session_version, created_at, updated_at
             FROM usuarios
             WHERE id = :id
             LIMIT 1'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $user = $statement->fetch();

        return is_array($user) ? $user : null;
    }

    /** @return array<string, mixed>|null */
    public function findByIdForUpdate(int $id, PDO $pdo): ?array
    {
        $statement = $pdo->prepare(
            'SELECT id, nombre, email, password_hash, activo, ultimo_acceso_at,
                    password_cambiado_at, session_version, created_at, updated_at
             FROM usuarios
             WHERE id = :id
             LIMIT 1
             FOR UPDATE'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $user = $statement->fetch();

        return is_array($user) ? $user : null;
    }

    /** @return array<string, mixed>|null */
    public function findAccessProfileById(int $id): ?array
    {
        $statement = $this->pdo()->prepare(
            'SELECT id, nombre, email, activo, ultimo_acceso_at, password_cambiado_at, session_version
             FROM usuarios
             WHERE id = :id
             LIMIT 1'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $user = $statement->fetch();

        if (!is_array($user)) {
            return null;
        }

        $user['id'] = (int) $user['id'];
        $user['activo'] = (bool) $user['activo'];
        $user['session_version'] = (int) ($user['session_version'] ?? 1);
        $user['roles'] = $this->roleNames($id);
        $user['role_ids'] = $this->roleIds($id);
        $user['permissions'] = $this->permissionKeys($id);

        return $user;
    }

    /** @return array<string, mixed>|null */
    public function findDetailedById(int $id): ?array
    {
        $user = $this->findById($id);

        if ($user === null) {
            return null;
        }

        $user['id'] = (int) $user['id'];
        $user['activo'] = (bool) $user['activo'];
        $user['session_version'] = (int) ($user['session_version'] ?? 1);
        $user['roles'] = $this->roleNames($id, false);
        $user['role_ids'] = $this->roleIds($id, false);
        $user['permissions'] = $this->permissionKeys($id);

        return $user;
    }

    /**
     * @param array{q?: string, status?: string, role_id?: int|null} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $parameters] = $this->buildFilters($filters);
        $countSql = 'SELECT COUNT(DISTINCT u.id)
                     FROM usuarios u
                     LEFT JOIN usuario_rol ur ON ur.usuario_id = u.id
                     LEFT JOIN roles r ON r.id = ur.rol_id
                     ' . $where;
        $count = $this->pdo()->prepare($countSql);
        $this->bindFilterParameters($count, $parameters);
        $count->execute();
        $total = (int) $count->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $sql = 'SELECT u.id, u.nombre, u.email, u.activo, u.ultimo_acceso_at,
                       u.password_cambiado_at, u.created_at, u.updated_at,
                       GROUP_CONCAT(DISTINCT r.nombre ORDER BY r.nombre SEPARATOR ", ") AS roles
                FROM usuarios u
                LEFT JOIN usuario_rol ur ON ur.usuario_id = u.id
                LEFT JOIN roles r ON r.id = ur.rol_id
                ' . $where . '
                GROUP BY u.id, u.nombre, u.email, u.activo, u.ultimo_acceso_at,
                         u.password_cambiado_at, u.created_at, u.updated_at
                ORDER BY u.nombre ASC, u.id ASC
                LIMIT :limit OFFSET :offset';
        $statement = $this->pdo()->prepare($sql);
        $this->bindFilterParameters($statement, $parameters);
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        $items = $statement->fetchAll();

        foreach ($items as &$item) {
            $item['id'] = (int) $item['id'];
            $item['activo'] = (bool) $item['activo'];
        }
        unset($item);

        return ['items' => $items, 'total' => $total];
    }

    /** @return list<array{id: int, nombre: string, email: string}> */
    public function allForFilters(): array
    {
        $statement = $this->pdo()->query(
            'SELECT id, nombre, email FROM usuarios ORDER BY nombre ASC, id ASC'
        );
        $rows = $statement->fetchAll();

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'nombre' => (string) $row['nombre'],
            'email' => (string) $row['email'],
        ], $rows);
    }

    public function emailExists(string $email, ?int $exceptId = null, ?PDO $pdo = null): bool
    {
        $pdo ??= $this->pdo();
        $sql = 'SELECT 1 FROM usuarios WHERE email = :email';

        if ($exceptId !== null) {
            $sql .= ' AND id <> :except_id';
        }

        $sql .= ' LIMIT 1';
        $statement = $pdo->prepare($sql);
        $statement->bindValue(':email', $email);

        if ($exceptId !== null) {
            $statement->bindValue(':except_id', $exceptId, PDO::PARAM_INT);
        }

        $statement->execute();

        return $statement->fetchColumn() !== false;
    }

    public function create(
        string $name,
        string $email,
        string $passwordHash,
        bool $active,
        PDO $pdo
    ): int {
        $statement = $pdo->prepare(
            'INSERT INTO usuarios (nombre, email, password_hash, activo, password_cambiado_at)
             VALUES (:nombre, :email, :password_hash, :activo, NOW())'
        );
        $statement->execute([
            'nombre' => $name,
            'email' => $email,
            'password_hash' => $passwordHash,
            'activo' => $active ? 1 : 0,
        ]);

        return (int) $pdo->lastInsertId();
    }

    public function update(int $id, string $name, string $email, bool $active, PDO $pdo): void
    {
        $statement = $pdo->prepare(
            'UPDATE usuarios
             SET nombre = :nombre, email = :email, activo = :activo
             WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'nombre' => $name,
            'email' => $email,
            'activo' => $active ? 1 : 0,
        ]);
    }

    public function updateProfile(int $id, string $name, PDO $pdo): void
    {
        $statement = $pdo->prepare('UPDATE usuarios SET nombre = :nombre WHERE id = :id');
        $statement->execute(['id' => $id, 'nombre' => $name]);
    }

    public function updatePassword(int $id, string $passwordHash, PDO $pdo): void
    {
        $statement = $pdo->prepare(
            'UPDATE usuarios
             SET password_hash = :password_hash, password_cambiado_at = NOW(),
                 session_version = session_version + 1
             WHERE id = :id'
        );
        $statement->execute(['id' => $id, 'password_hash' => $passwordHash]);
    }

    public function rehashPassword(int $id, string $passwordHash): void
    {
        $statement = $this->pdo()->prepare(
            'UPDATE usuarios SET password_hash = :password_hash WHERE id = :id'
        );
        $statement->execute(['id' => $id, 'password_hash' => $passwordHash]);
    }

    public function updateLastAccess(int $id): void
    {
        $statement = $this->pdo()->prepare(
            'UPDATE usuarios SET ultimo_acceso_at = NOW() WHERE id = :id'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
    }

    /** @param list<int> $roleIds */
    public function syncRoles(int $userId, array $roleIds, PDO $pdo): void
    {
        $delete = $pdo->prepare('DELETE FROM usuario_rol WHERE usuario_id = :usuario_id');
        $delete->bindValue(':usuario_id', $userId, PDO::PARAM_INT);
        $delete->execute();

        if ($roleIds === []) {
            return;
        }

        $insert = $pdo->prepare(
            'INSERT INTO usuario_rol (usuario_id, rol_id) VALUES (:usuario_id, :rol_id)'
        );

        foreach (array_values(array_unique($roleIds)) as $roleId) {
            $insert->bindValue(':usuario_id', $userId, PDO::PARAM_INT);
            $insert->bindValue(':rol_id', $roleId, PDO::PARAM_INT);
            $insert->execute();
        }
    }

    /** @return list<int> */
    public function activeAdministratorIdsForUpdate(PDO $pdo, string $administratorRole): array
    {
        $statement = $pdo->prepare(
            'SELECT DISTINCT u.id
             FROM usuarios u
             INNER JOIN usuario_rol ur ON ur.usuario_id = u.id
             INNER JOIN roles r ON r.id = ur.rol_id
             WHERE u.activo = 1 AND r.activo = 1 AND r.nombre = :role_name
             ORDER BY u.id
             FOR UPDATE'
        );
        $statement->execute(['role_name' => $administratorRole]);

        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    public function hasRole(int $userId, string $roleName, ?PDO $pdo = null): bool
    {
        $pdo ??= $this->pdo();
        $statement = $pdo->prepare(
            'SELECT 1
             FROM usuario_rol ur
             INNER JOIN roles r ON r.id = ur.rol_id
             WHERE ur.usuario_id = :usuario_id AND r.nombre = :role_name
             LIMIT 1'
        );
        $statement->execute(['usuario_id' => $userId, 'role_name' => $roleName]);

        return $statement->fetchColumn() !== false;
    }

    /** @return list<string> */
    private function roleNames(int $userId, bool $onlyActive = true): array
    {
        $sql = 'SELECT r.nombre
                FROM roles r
                INNER JOIN usuario_rol ur ON ur.rol_id = r.id
                WHERE ur.usuario_id = :usuario_id';

        if ($onlyActive) {
            $sql .= ' AND r.activo = 1';
        }

        $sql .= ' ORDER BY r.nombre';
        $statement = $this->pdo()->prepare($sql);
        $statement->bindValue(':usuario_id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return array_values(array_map('strval', $statement->fetchAll(PDO::FETCH_COLUMN)));
    }

    /** @return list<int> */
    private function roleIds(int $userId, bool $onlyActive = true): array
    {
        $sql = 'SELECT r.id
                FROM roles r
                INNER JOIN usuario_rol ur ON ur.rol_id = r.id
                WHERE ur.usuario_id = :usuario_id';

        if ($onlyActive) {
            $sql .= ' AND r.activo = 1';
        }

        $sql .= ' ORDER BY r.id';
        $statement = $this->pdo()->prepare($sql);
        $statement->bindValue(':usuario_id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return array_values(array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN)));
    }

    /** @return list<string> */
    private function permissionKeys(int $userId): array
    {
        $statement = $this->pdo()->prepare(
            'SELECT DISTINCT p.clave
             FROM permisos p
             INNER JOIN rol_permiso rp ON rp.permiso_id = p.id
             INNER JOIN roles r ON r.id = rp.rol_id AND r.activo = 1
             INNER JOIN usuario_rol ur ON ur.rol_id = r.id
             WHERE ur.usuario_id = :usuario_id AND p.activo = 1
             ORDER BY p.clave'
        );
        $statement->bindValue(':usuario_id', $userId, PDO::PARAM_INT);
        $statement->execute();

        return array_values(array_map('strval', $statement->fetchAll(PDO::FETCH_COLUMN)));
    }

    /**
     * @param array{q?: string, status?: string, role_id?: int|null} $filters
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildFilters(array $filters): array
    {
        $conditions = ['1 = 1'];
        $parameters = [];
        $q = trim((string) ($filters['q'] ?? ''));
        $status = (string) ($filters['status'] ?? 'all');
        $roleId = $filters['role_id'] ?? null;

        if ($q !== '') {
            $conditions[] = '(u.nombre LIKE :q_name OR u.email LIKE :q_email)';
            $parameters['q_name'] = '%' . $q . '%';
            $parameters['q_email'] = '%' . $q . '%';
        }

        if ($status === 'active') {
            $conditions[] = 'u.activo = 1';
        } elseif ($status === 'inactive') {
            $conditions[] = 'u.activo = 0';
        }

        if (is_int($roleId) && $roleId > 0) {
            $conditions[] = 'r.id = :role_id';
            $parameters['role_id'] = $roleId;
        }

        return ['WHERE ' . implode(' AND ', $conditions), $parameters];
    }

    /** @param array<string, mixed> $parameters */
    private function bindFilterParameters(\PDOStatement $statement, array $parameters): void
    {
        foreach ($parameters as $name => $value) {
            $statement->bindValue(':' . $name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
    }
}
