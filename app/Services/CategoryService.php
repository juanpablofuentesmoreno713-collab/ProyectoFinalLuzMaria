<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Request;
use App\DAO\CategoryDAO;
use App\DTO\PaginatedResult;
use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Validation\CatalogValidator;
use PDO;
use PDOException;

final class CategoryService
{
    public function __construct(
        private readonly CategoryDAO $categoryDAO,
        private readonly AuditService $auditService,
        private readonly Database $database
    ) {
    }

    /** @param array<string, mixed> $filters */
    public function paginate(array $filters, int $page, int $perPage): PaginatedResult
    {
        $result = $this->categoryDAO->paginate($filters, $page, $perPage);

        return new PaginatedResult($result['items'], $result['total'], $page, $perPage);
    }

    /** @return array<string, mixed> */
    public function find(int $id): array
    {
        $category = $this->categoryDAO->findById($id);

        if ($category === null) {
            throw new NotFoundException('La categoría solicitada no existe.');
        }

        return $category;
    }

    /** @return list<array{id: int, nombre: string, activo: bool}> */
    public function options(bool $includeInactive = true): array
    {
        return $this->categoryDAO->options($includeInactive);
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function create(array $data, int $actorId, Request $request): array
    {
        $normalized = $this->validate($data);

        try {
            $categoryId = $this->database->transaction(function (PDO $pdo) use ($normalized, $actorId, $request): int {
                if ($this->categoryDAO->nameExists($normalized['nombre'], null, $pdo)) {
                    throw new ValidationException([
                        'nombre' => ['Ya existe una categoría con ese nombre.'],
                    ]);
                }

                $categoryId = $this->categoryDAO->create(
                    $normalized['nombre'],
                    $normalized['descripcion'],
                    $pdo
                );
                $this->auditService->record(
                    $actorId,
                    'categorias',
                    'categoria_creada',
                    'categorias',
                    $categoryId,
                    'Se registró una categoría.',
                    ['after' => $normalized],
                    $request,
                    $pdo,
                    true
                );

                return $categoryId;
            });
        } catch (PDOException $exception) {
            $this->translateDuplicate($exception, 'No se pudo registrar la categoría porque el nombre ya está en uso.');
            throw $exception;
        }

        return $this->find($categoryId);
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function update(int $categoryId, array $data, int $actorId, Request $request): array
    {
        $normalized = $this->validate($data);

        try {
            $this->database->transaction(function (PDO $pdo) use ($categoryId, $normalized, $actorId, $request): void {
                $current = $this->categoryDAO->findByIdForUpdate($categoryId, $pdo);

                if ($current === null) {
                    throw new NotFoundException('La categoría solicitada no existe.');
                }

                if ($this->categoryDAO->nameExists($normalized['nombre'], $categoryId, $pdo)) {
                    throw new ValidationException([
                        'nombre' => ['Ya existe otra categoría con ese nombre.'],
                    ]);
                }

                $this->categoryDAO->update(
                    $categoryId,
                    $normalized['nombre'],
                    $normalized['descripcion'],
                    $pdo
                );
                $this->auditService->record(
                    $actorId,
                    'categorias',
                    'categoria_actualizada',
                    'categorias',
                    $categoryId,
                    'Se actualizaron los datos de una categoría.',
                    ['before' => $current, 'after' => $normalized],
                    $request,
                    $pdo,
                    true
                );
            });
        } catch (PDOException $exception) {
            $this->translateDuplicate($exception, 'No se pudo actualizar la categoría porque el nombre ya está en uso.');
            throw $exception;
        }

        return $this->find($categoryId);
    }

    /** @return array<string, mixed> */
    public function deactivate(int $categoryId, int $actorId, Request $request): array
    {
        $this->database->transaction(function (PDO $pdo) use ($categoryId, $actorId, $request): void {
            $current = $this->categoryDAO->findByIdForUpdate($categoryId, $pdo);

            if ($current === null) {
                throw new NotFoundException('La categoría solicitada no existe.');
            }

            if (!(bool) $current['activo']) {
                return;
            }

            $activeProducts = $this->categoryDAO->activeProductCount($categoryId, $pdo);

            if ($activeProducts > 0) {
                throw new ConflictException(
                    'No se puede desactivar la categoría mientras tenga productos activos asociados.',
                    ['active_products' => $activeProducts]
                );
            }

            $this->categoryDAO->setActive($categoryId, false, $pdo);
            $this->auditService->record(
                $actorId,
                'categorias',
                'categoria_desactivada',
                'categorias',
                $categoryId,
                'Se realizó la baja lógica de una categoría.',
                ['before' => $current],
                $request,
                $pdo,
                true
            );
        });

        return $this->find($categoryId);
    }

    /** @return array<string, mixed> */
    public function reactivate(int $categoryId, int $actorId, Request $request): array
    {
        $this->database->transaction(function (PDO $pdo) use ($categoryId, $actorId, $request): void {
            $current = $this->categoryDAO->findByIdForUpdate($categoryId, $pdo);

            if ($current === null) {
                throw new NotFoundException('La categoría solicitada no existe.');
            }

            if ((bool) $current['activo']) {
                return;
            }

            $this->categoryDAO->setActive($categoryId, true, $pdo);
            $this->auditService->record(
                $actorId,
                'categorias',
                'categoria_reactivada',
                'categorias',
                $categoryId,
                'Se reactivó una categoría.',
                ['before' => $current],
                $request,
                $pdo,
                true
            );
        });

        return $this->find($categoryId);
    }

    /** @param array<string, mixed> $data @return array{nombre: string, descripcion: string|null} */
    private function validate(array $data): array
    {
        $errors = [];
        $name = CatalogValidator::text(
            $data['nombre'] ?? null,
            'nombre',
            'El nombre',
            3,
            120,
            $errors
        );
        $description = CatalogValidator::text(
            $data['descripcion'] ?? null,
            'descripcion',
            'La descripción',
            0,
            500,
            $errors,
            false
        );

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return [
            'nombre' => $name,
            'descripcion' => $description !== '' ? $description : null,
        ];
    }

    private function translateDuplicate(PDOException $exception, string $message): void
    {
        if ((string) $exception->getCode() === '23000') {
            throw new ConflictException($message);
        }
    }
}
