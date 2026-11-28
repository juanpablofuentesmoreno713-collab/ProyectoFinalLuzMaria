<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Request;
use App\DAO\PermissionDAO;
use App\DAO\RoleDAO;
use App\DTO\PaginatedResult;
use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Validation\Validator;
use PDO;
use PDOException;

final class PermissionService
{
    public function __construct(
        private readonly PermissionDAO $permissionDAO,
        private readonly RoleDAO $roleDAO,
        private readonly AuditService $auditService,
        private readonly Database $database,
        private readonly Config $config
    ) {
    }

    /** @param array<string, mixed> $filters */
    public function paginate(array $filters, int $page, int $perPage): PaginatedResult
    {
        $result = $this->permissionDAO->paginate($filters, $page, $perPage);

        return new PaginatedResult($result['items'], $result['total'], $page, $perPage);
    }

    /** @return array<string, mixed> */
    public function find(int $id): array
    {
        $permission = $this->permissionDAO->findById($id);

        if ($permission === null) {
            throw new NotFoundException('El permiso solicitado no existe.');
        }

        return $permission;
    }

    /** @return list<string> */
    public function modules(): array
    {
        return $this->permissionDAO->modules();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, int $actorId, Request $request): int
    {
        $normalized = $this->validate($data);

        try {
            return $this->database->transaction(function (PDO $pdo) use ($normalized, $actorId, $request): int {
                if ($this->permissionDAO->keyExists($normalized['key'], null, $pdo)) {
                    throw new ValidationException(['clave' => ['Ya existe un permiso con esa clave.']]);
                }

                $permissionId = $this->permissionDAO->create(
                    $normalized['key'],
                    $normalized['name'],
                    $normalized['module'],
                    $normalized['description'],
                    $normalized['active'],
                    $pdo
                );
                $administratorRoleId = $this->roleDAO->administratorRoleId(
                    (string) $this->config->get('security.administrator_role', 'Administrador'),
                    $pdo
                );

                if ($administratorRoleId !== null) {
                    $this->permissionDAO->assignToRole($permissionId, $administratorRoleId, $pdo);
                }

                $this->auditService->record(
                    $actorId,
                    'permisos',
                    'permiso_creado',
                    'permisos',
                    $permissionId,
                    'Se registró un permiso.',
                    ['key' => $normalized['key'], 'module' => $normalized['module'], 'active' => $normalized['active']],
                    $request,
                    $pdo,
                    true
                );

                return $permissionId;
            });
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                throw new ConflictException('No se pudo registrar el permiso porque existe un valor duplicado.');
            }

            throw $exception;
        }
    }

    /** @param array<string, mixed> $data */
    public function update(int $permissionId, array $data, int $actorId, Request $request): void
    {
        $normalized = $this->validate($data);
        $current = $this->permissionDAO->findById($permissionId);

        if ($current === null) {
            throw new NotFoundException('El permiso solicitado no existe.');
        }

        $protected = $this->protectedPermissions();
        $currentKey = (string) $current['clave'];

        if (in_array($currentKey, $protected, true)
            && ($normalized['key'] !== $currentKey || !$normalized['active'])) {
            throw new ConflictException('Este permiso es crítico y no puede renombrarse ni desactivarse.');
        }

        try {
            $this->database->transaction(function (PDO $pdo) use ($permissionId, $normalized, $actorId, $request): void {
                if ($this->permissionDAO->keyExists($normalized['key'], $permissionId, $pdo)) {
                    throw new ValidationException(['clave' => ['Ya existe otro permiso con esa clave.']]);
                }

                $this->permissionDAO->update(
                    $permissionId,
                    $normalized['key'],
                    $normalized['name'],
                    $normalized['module'],
                    $normalized['description'],
                    $normalized['active'],
                    $pdo
                );
                $administratorRoleId = $this->roleDAO->administratorRoleId(
                    (string) $this->config->get('security.administrator_role', 'Administrador'),
                    $pdo
                );

                if ($administratorRoleId !== null) {
                    $this->permissionDAO->assignToRole($permissionId, $administratorRoleId, $pdo);
                }

                $this->auditService->record(
                    $actorId,
                    'permisos',
                    'permiso_actualizado',
                    'permisos',
                    $permissionId,
                    'Se actualizó un permiso.',
                    ['key' => $normalized['key'], 'module' => $normalized['module'], 'active' => $normalized['active']],
                    $request,
                    $pdo,
                    true
                );
            });
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                throw new ConflictException('No se pudo actualizar el permiso porque existe un valor duplicado.');
            }

            throw $exception;
        }
    }

    public function setActive(int $permissionId, bool $active, int $actorId, Request $request): void
    {
        $permission = $this->find($permissionId);

        if (!$active && in_array((string) $permission['clave'], $this->protectedPermissions(), true)) {
            throw new ConflictException('Este permiso es crítico y no puede desactivarse.');
        }

        $this->update($permissionId, [
            'clave' => $permission['clave'],
            'nombre' => $permission['nombre'],
            'modulo' => $permission['modulo'],
            'descripcion' => $permission['descripcion'],
            'activo' => $active,
        ], $actorId, $request);
    }

    /**
     * @param array<string, mixed> $data
     * @return array{key: string, name: string, module: string, description: string|null, active: bool}
     */
    private function validate(array $data): array
    {
        $key = strtolower(trim((string) ($data['clave'] ?? '')));
        $name = trim((string) ($data['nombre'] ?? ''));
        $module = strtolower(trim((string) ($data['modulo'] ?? '')));
        $description = trim((string) ($data['descripcion'] ?? ''));
        $active = filter_var($data['activo'] ?? false, FILTER_VALIDATE_BOOL);
        $errors = [];

        if (strlen($key) > 120 || preg_match('/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)+$/', $key) !== 1) {
            $errors['clave'][] = 'Usa el formato modulo.accion con letras minúsculas, números o guion bajo.';
        }

        if (!Validator::validName($name, 3, 120)) {
            $errors['nombre'][] = 'El nombre debe contener entre 3 y 120 caracteres.';
        }

        if (strlen($module) > 80 || preg_match('/^[a-z][a-z0-9_]*$/', $module) !== 1) {
            $errors['modulo'][] = 'El módulo solo puede contener letras minúsculas, números y guion bajo.';
        }

        if (Validator::length($description) > 255) {
            $errors['descripcion'][] = 'La descripción no puede exceder 255 caracteres.';
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return [
            'key' => $key,
            'name' => $name,
            'module' => $module,
            'description' => $description !== '' ? $description : null,
            'active' => $active,
        ];
    }

    /** @return list<string> */
    private function protectedPermissions(): array
    {
        $permissions = $this->config->get('security.protected_permissions', []);

        return is_array($permissions) ? array_values(array_filter($permissions, 'is_string')) : [];
    }
}
