<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Request;
use App\DAO\PasswordTokenDAO;
use App\DAO\RoleDAO;
use App\DAO\UserDAO;
use App\DTO\PaginatedResult;
use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Security\PasswordPolicy;
use App\Validation\Validator;
use PDO;
use PDOException;

final class UserService
{
    public function __construct(
        private readonly UserDAO $userDAO,
        private readonly PasswordTokenDAO $passwordTokenDAO,
        private readonly RoleDAO $roleDAO,
        private readonly AuditService $auditService,
        private readonly AuthService $authService,
        private readonly PasswordPolicy $passwordPolicy,
        private readonly Database $database,
        private readonly Config $config
    ) {
    }

    /** @param array<string, mixed> $filters */
    public function paginate(array $filters, int $page, int $perPage): PaginatedResult
    {
        $result = $this->userDAO->paginate($filters, $page, $perPage);

        return new PaginatedResult($result['items'], $result['total'], $page, $perPage);
    }

    /** @return array<string, mixed> */
    public function find(int $id): array
    {
        $user = $this->userDAO->findDetailedById($id);

        if ($user === null) {
            throw new NotFoundException('El usuario solicitado no existe.');
        }

        unset($user['password_hash']);

        return $user;
    }

    /** @return list<array{id: int, nombre: string, descripcion: string|null}> */
    public function activeRoles(): array
    {
        return $this->roleDAO->allActive();
    }

    /** @return list<array{id: int, nombre: string, email: string}> */
    public function usersForFilters(): array
    {
        return $this->userDAO->allForFilters();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data, int $actorId, Request $request): int
    {
        $normalized = $this->validate($data, true);

        try {
            return $this->database->transaction(function (PDO $pdo) use ($normalized, $actorId, $request): int {
                if ($this->userDAO->emailExists($normalized['email'], null, $pdo)) {
                    throw new ValidationException(['email' => ['Ya existe un usuario con ese correo electrónico.']]);
                }

                $validRoleIds = $this->roleDAO->validActiveIds($normalized['role_ids'], $pdo);

                if (count($validRoleIds) !== count($normalized['role_ids'])) {
                    throw new ValidationException(['role_ids' => ['Uno o más roles no existen o están inactivos.']]);
                }

                $userId = $this->userDAO->create(
                    $normalized['name'],
                    $normalized['email'],
                    $this->passwordPolicy->hash($normalized['password']),
                    $normalized['active'],
                    $pdo
                );
                $this->userDAO->syncRoles($userId, $validRoleIds, $pdo);
                $this->auditService->record(
                    $actorId,
                    'usuarios',
                    'usuario_creado',
                    'usuarios',
                    $userId,
                    'Se registró un usuario.',
                    [
                        'email' => $normalized['email'],
                        'active' => $normalized['active'],
                        'role_ids' => $validRoleIds,
                    ],
                    $request,
                    $pdo,
                    true
                );

                return $userId;
            });
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                throw new ConflictException('No se pudo registrar el usuario porque existe un valor duplicado.');
            }

            throw $exception;
        }
    }

    /** @param array<string, mixed> $data */
    public function update(int $userId, array $data, int $actorId, Request $request): void
    {
        $normalized = $this->validate($data, false);

        try {
            $this->database->transaction(function (PDO $pdo) use ($userId, $normalized, $actorId, $request): void {
                $current = $this->userDAO->findByIdForUpdate($userId, $pdo);

                if ($current === null) {
                    throw new NotFoundException('El usuario solicitado no existe.');
                }

                if ($this->userDAO->emailExists($normalized['email'], $userId, $pdo)) {
                    throw new ValidationException(['email' => ['Ya existe otro usuario con ese correo electrónico.']]);
                }

                $validRoleIds = $this->roleDAO->validActiveIds($normalized['role_ids'], $pdo);

                if (count($validRoleIds) !== count($normalized['role_ids'])) {
                    throw new ValidationException(['role_ids' => ['Uno o más roles no existen o están inactivos.']]);
                }

                $administratorRole = (string) $this->config->get('security.administrator_role', 'Administrador');
                $administratorRoleId = $this->roleDAO->administratorRoleId($administratorRole, $pdo);
                $administratorIds = $this->userDAO->activeAdministratorIdsForUpdate($pdo, $administratorRole);
                $targetIsActiveAdministrator = in_array($userId, $administratorIds, true);
                $targetWillBeAdministrator = $administratorRoleId !== null
                    && in_array($administratorRoleId, $validRoleIds, true);

                if ($userId === $actorId && !$normalized['active']) {
                    throw new ConflictException('No puedes desactivar tu propia cuenta mientras la utilizas.');
                }

                if ($userId === $actorId && $targetIsActiveAdministrator && !$targetWillBeAdministrator) {
                    throw new ConflictException('No puedes retirar tu propio rol de Administrador durante la sesión actual.');
                }

                if ($targetIsActiveAdministrator
                    && (!$normalized['active'] || !$targetWillBeAdministrator)
                    && count($administratorIds) <= 1) {
                    throw new ConflictException('No se puede desactivar ni retirar el rol al último administrador activo.');
                }

                $this->userDAO->update(
                    $userId,
                    $normalized['name'],
                    $normalized['email'],
                    $normalized['active'],
                    $pdo
                );
                $this->userDAO->syncRoles($userId, $validRoleIds, $pdo);

                $securityIdentityChanged = !hash_equals(
                    strtolower((string) $current['email']),
                    $normalized['email']
                ) || !$normalized['active'];

                if ($normalized['password'] !== '') {
                    $this->userDAO->updatePassword(
                        $userId,
                        $this->passwordPolicy->hash($normalized['password']),
                        $pdo
                    );
                    $securityIdentityChanged = true;
                }

                if ($securityIdentityChanged) {
                    $this->passwordTokenDAO->revokeAllActiveForUser($userId, $pdo);
                }

                $this->auditService->record(
                    $actorId,
                    'usuarios',
                    'usuario_actualizado',
                    'usuarios',
                    $userId,
                    'Se actualizaron los datos y roles de un usuario.',
                    [
                        'email' => $normalized['email'],
                        'active' => $normalized['active'],
                        'role_ids' => $validRoleIds,
                        'password_changed_by_admin' => $normalized['password'] !== '',
                    ],
                    $request,
                    $pdo,
                    true
                );
            });
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                throw new ConflictException('No se pudo actualizar el usuario porque existe un valor duplicado.');
            }

            throw $exception;
        }

        if ($userId === $actorId) {
            $this->authService->refreshCurrentUser();
        }
    }

    public function setActive(int $userId, bool $active, int $actorId, Request $request): void
    {
        $this->database->transaction(function (PDO $pdo) use ($userId, $active, $actorId, $request): void {
            $current = $this->userDAO->findByIdForUpdate($userId, $pdo);

            if ($current === null) {
                throw new NotFoundException('El usuario solicitado no existe.');
            }

            if ($userId === $actorId && !$active) {
                throw new ConflictException('No puedes desactivar tu propia cuenta mientras la utilizas.');
            }

            if (!$active && (bool) $current['activo']) {
                $administratorRole = (string) $this->config->get('security.administrator_role', 'Administrador');
                $administratorIds = $this->userDAO->activeAdministratorIdsForUpdate($pdo, $administratorRole);

                if (in_array($userId, $administratorIds, true) && count($administratorIds) <= 1) {
                    throw new ConflictException('No se puede desactivar al último administrador activo.');
                }
            }

            $statement = $pdo->prepare('UPDATE usuarios SET activo = :activo WHERE id = :id');
            $statement->execute(['id' => $userId, 'activo' => $active ? 1 : 0]);

            if (!$active) {
                $this->passwordTokenDAO->revokeAllActiveForUser($userId, $pdo);
            }

            $this->auditService->record(
                $actorId,
                'usuarios',
                $active ? 'usuario_activado' : 'usuario_desactivado',
                'usuarios',
                $userId,
                $active ? 'Se activó un usuario.' : 'Se desactivó un usuario.',
                [],
                $request,
                $pdo,
                true
            );
        });
    }

    public function updateOwnProfile(int $userId, string $name, Request $request): void
    {
        $name = trim($name);

        if (!Validator::validName($name)) {
            throw new ValidationException(['nombre' => ['El nombre debe contener entre 3 y 120 caracteres.']]);
        }

        $this->database->transaction(function (PDO $pdo) use ($userId, $name, $request): void {
            $current = $this->userDAO->findByIdForUpdate($userId, $pdo);

            if ($current === null || !(bool) $current['activo']) {
                throw new NotFoundException('La cuenta ya no está disponible.');
            }

            $this->userDAO->updateProfile($userId, $name, $pdo);
            $this->auditService->record(
                $userId,
                'perfil',
                'perfil_actualizado',
                'usuarios',
                $userId,
                'El usuario actualizó su nombre de perfil.',
                [],
                $request,
                $pdo,
                true
            );
        });

        $this->authService->refreshCurrentUser();
    }

    /**
     * @param array<string, mixed> $data
     * @return array{name: string, email: string, password: string, active: bool, role_ids: list<int>}
     */
    private function validate(array $data, bool $creating): array
    {
        $name = trim((string) ($data['nombre'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        $confirmation = (string) ($data['password_confirmation'] ?? '');
        $active = filter_var($data['activo'] ?? false, FILTER_VALIDATE_BOOL);
        $roleIds = Validator::positiveIds($data['role_ids'] ?? []);
        $errors = [];

        if (!Validator::validName($name)) {
            $errors['nombre'][] = 'El nombre debe contener entre 3 y 120 caracteres.';
        }

        if (!Validator::validEmail($email)) {
            $errors['email'][] = 'El correo electrónico no es válido.';
        }

        if ($roleIds === []) {
            $errors['role_ids'][] = 'Selecciona al menos un rol activo.';
        }

        if ($creating || $password !== '') {
            if (!hash_equals($password, $confirmation)) {
                $errors['password_confirmation'][] = 'La confirmación no coincide.';
            }

            foreach ($this->passwordPolicy->validate($password, $email, $name) as $error) {
                $errors['password'][] = $error;
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return [
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'active' => $active,
            'role_ids' => $roleIds,
        ];
    }
}
