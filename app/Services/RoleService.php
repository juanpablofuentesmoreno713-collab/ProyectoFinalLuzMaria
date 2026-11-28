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

final class RoleService
{
    public function __construct(
        private readonly RoleDAO $roleDAO,
        private readonly PermissionDAO $permissionDAO,
        private readonly AuditService $auditService,
        private readonly Database $database,
        private readonly Config $config
    ) {
    }

    /** @param array<string, mixed> $filters */
    public function paginate(array $filters, int $page, int $perPage): PaginatedResult
    {
        $result = $this->roleDAO->paginate($filters, $page, $perPage);

        return new PaginatedResult($result['items'], $result['total'], $page, $perPage);
    }

    /** @return array<string, mixed> */
    public function find(int $id): array
    {
        $role = $this->roleDAO->findById($id);

        if ($role === null) {
            throw new NotFoundException('El rol solicitado no existe.');
        }

        return $role;
    }

    /** @return list<array<string, mixed>> */
    public function activePermissions(): array
    {
        return $this->permissionDAO->allActiveGrouped();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, int $actorId, Request $request): int
    {
        $normalized = $this->validate($data);

        try {
            return $this->database->transaction(function (PDO $pdo) use ($normalized, $actorId, $request): int {
                if ($this->roleDAO->nameExists($normalized['name'], null, $pdo)) {
                    throw new ValidationException(['nombre' => ['Ya existe un rol con ese nombre.']]);
                }

                $validPermissionIds = $this->permissionDAO->validActiveIds($normalized['permission_ids'], $pdo);

                if (count($validPermissionIds) !== count($normalized['permission_ids'])) {
                    throw new ValidationException(['permission_ids' => ['Uno o más permisos no existen o están inactivos.']]);
                }

                $roleId = $this->roleDAO->create(
                    $normalized['name'],
                    $normalized['description'],
                    $normalized['active'],
                    $pdo
                );
                $this->roleDAO->syncPermissions($roleId, $validPermissionIds, $pdo);
                $this->auditService->record(
                    $actorId,
                    'roles',
                    'rol_creado',
                    'roles',
                    $roleId,
                    'Se registró un rol.',
                    [
                        'name' => $normalized['name'],
                        'active' => $normalized['active'],
                        'permission_ids' => $validPermissionIds,
                    ],
                    $request,
                    $pdo,
                    true
                );

                return $roleId;
            });
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                throw new ConflictException('No se pudo registrar el rol porque existe un valor duplicado.');
            }

            throw $exception;
        }
    }

    /** @param array<string, mixed> $data */
    public function update(int $roleId, array $data, int $actorId, Request $request): void
    {
        $normalized = $this->validate($data);
        $current = $this->roleDAO->findById($roleId);

        if ($current === null) {
            throw new NotFoundException('El rol solicitado no existe.');
        }

        $administratorRole = (string) $this->config->get('security.administrator_role', 'Administrador');
        $isAdministratorRole = (string) $current['nombre'] === $administratorRole;

        if ($isAdministratorRole) {
            if ($normalized['name'] !== $administratorRole || !$normalized['active']) {
                throw new ConflictException('El rol Administrador no puede renombrarse ni desactivarse.');
            }
            $normalized['permission_ids'] = $this->permissionDAO->activeIds();
        } elseif ($normalized['name'] === $administratorRole) {
            throw new ConflictException('El nombre Administrador está reservado para el rol principal.');
        }

        try {
            $this->database->transaction(function (PDO $pdo) use ($roleId, $normalized, $actorId, $request): void {
                if ($this->roleDAO->nameExists($normalized['name'], $roleId, $pdo)) {
                    throw new ValidationException(['nombre' => ['Ya existe otro rol con ese nombre.']]);
                }

                $validPermissionIds = $this->permissionDAO->validActiveIds($normalized['permission_ids'], $pdo);

                if (count($validPermissionIds) !== count($normalized['permission_ids'])) {
                    throw new ValidationException(['permission_ids' => ['Uno o más permisos no existen o están inactivos.']]);
                }

                $this->roleDAO->update(
                    $roleId,
                    $normalized['name'],
                    $normalized['description'],
                    $normalized['active'],
                    $pdo
                );
                $this->roleDAO->syncPermissions($roleId, $validPermissionIds, $pdo);
                $this->auditService->record(
                    $actorId,
                    'roles',
                    'rol_actualizado',
                    'roles',
                    $roleId,
                    'Se actualizaron los datos y permisos de un rol.',
                    [
                        'name' => $normalized['name'],
                        'active' => $normalized['active'],
                        'permission_ids' => $validPermissionIds,
                    ],
                    $request,
                    $pdo,
                    true
                );
            });
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                throw new ConflictException('No se pudo actualizar el rol porque existe un valor duplicado.');
            }

            throw $exception;
        }
    }

    public function setActive(int $roleId, bool $active, int $actorId, Request $request): void
    {
        $role = $this->roleDAO->findById($roleId);

        if ($role === null) {
            throw new NotFoundException('El rol solicitado no existe.');
        }

        $administratorRole = (string) $this->config->get('security.administrator_role', 'Administrador');

        if ((string) $role['nombre'] === $administratorRole && !$active) {
            throw new ConflictException('El rol Administrador no puede desactivarse.');
        }

        $data = [
            'nombre' => $role['nombre'],
            'descripcion' => $role['descripcion'],
            'activo' => $active,
            'permission_ids' => $role['permission_ids'],
        ];
        $this->update($roleId, $data, $actorId, $request);
    }

    /**
     * @param array<string, mixed> $data
     * @return array{name: string, description: string|null, active: bool, permission_ids: list<int>}
     */
    private function validate(array $data): array
    {
        $name = trim((string) ($data['nombre'] ?? ''));
        $description = trim((string) ($data['descripcion'] ?? ''));
        $active = filter_var($data['activo'] ?? false, FILTER_VALIDATE_BOOL);
        $permissionIds = Validator::positiveIds($data['permission_ids'] ?? []);
        $errors = [];

        if (!Validator::validName($name, 3, 80)) {
            $errors['nombre'][] = 'El nombre debe contener entre 3 y 80 caracteres.';
        }

        if (Validator::length($description) > 255) {
            $errors['descripcion'][] = 'La descripción no puede exceder 255 caracteres.';
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return [
            'name' => $name,
            'description' => $description !== '' ? $description : null,
            'active' => $active,
            'permission_ids' => $permissionIds,
        ];
    }
}
