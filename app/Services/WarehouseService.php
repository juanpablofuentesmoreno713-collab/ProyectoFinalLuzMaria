<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Request;
use App\DAO\WarehouseDAO;
use App\DTO\PaginatedResult;
use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Helpers\Decimal;
use App\Validation\CatalogValidator;
use PDO;
use PDOException;

final class WarehouseService
{
    public function __construct(
        private readonly WarehouseDAO $warehouseDAO,
        private readonly AuditService $auditService,
        private readonly Database $database
    ) {
    }

    /** @param array<string, mixed> $filters */
    public function paginate(array $filters, int $page, int $perPage): PaginatedResult
    {
        $result = $this->warehouseDAO->paginate($filters, $page, $perPage);

        return new PaginatedResult($result['items'], $result['total'], $page, $perPage);
    }

    /** @return array<string, mixed> */
    public function find(int $id): array
    {
        $warehouse = $this->warehouseDAO->findById($id);

        if ($warehouse === null) {
            throw new NotFoundException('El almacén solicitado no existe.');
        }

        return $warehouse;
    }

    /** @return list<array{id: int, nombre: string, activo: bool}> */
    public function responsibleOptions(bool $includeInactive = true): array
    {
        return $this->warehouseDAO->responsibleOptions($includeInactive);
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function create(array $data, int $actorId, Request $request): array
    {
        $normalized = $this->validate($data);

        try {
            $warehouseId = $this->database->transaction(function (PDO $pdo) use ($normalized, $actorId, $request): int {
                if ($this->warehouseDAO->codeExists($normalized['codigo'], null, $pdo)) {
                    throw new ValidationException([
                        'codigo' => ['Ya existe un almacén con ese código.'],
                    ]);
                }

                $this->validateResponsible($normalized['responsable_usuario_id'], $pdo);
                $warehouseId = $this->warehouseDAO->create($normalized, $pdo);
                $this->auditService->record(
                    $actorId,
                    'almacenes',
                    'almacen_creado',
                    'almacenes',
                    $warehouseId,
                    'Se registró un almacén.',
                    ['after' => $normalized],
                    $request,
                    $pdo,
                    true
                );

                return $warehouseId;
            });
        } catch (PDOException $exception) {
            $this->translateDuplicate($exception, 'No se pudo registrar el almacén porque el código ya está en uso.');
            throw $exception;
        }

        return $this->find($warehouseId);
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function update(int $warehouseId, array $data, int $actorId, Request $request): array
    {
        $normalized = $this->validate($data);

        try {
            $this->database->transaction(function (PDO $pdo) use ($warehouseId, $normalized, $actorId, $request): void {
                $current = $this->warehouseDAO->findByIdForUpdate($warehouseId, $pdo);

                if ($current === null) {
                    throw new NotFoundException('El almacén solicitado no existe.');
                }

                if ($this->warehouseDAO->codeExists($normalized['codigo'], $warehouseId, $pdo)) {
                    throw new ValidationException([
                        'codigo' => ['Ya existe otro almacén con ese código.'],
                    ]);
                }

                $this->validateResponsible($normalized['responsable_usuario_id'], $pdo);
                $this->warehouseDAO->update($warehouseId, $normalized, $pdo);
                $this->auditService->record(
                    $actorId,
                    'almacenes',
                    'almacen_actualizado',
                    'almacenes',
                    $warehouseId,
                    'Se actualizaron los datos de un almacén.',
                    ['before' => $current, 'after' => $normalized],
                    $request,
                    $pdo,
                    true
                );
            });
        } catch (PDOException $exception) {
            $this->translateDuplicate($exception, 'No se pudo actualizar el almacén porque el código ya está en uso.');
            throw $exception;
        }

        return $this->find($warehouseId);
    }

    /** @return array<string, mixed> */
    public function deactivate(int $warehouseId, int $actorId, Request $request): array
    {
        $this->database->transaction(function (PDO $pdo) use ($warehouseId, $actorId, $request): void {
            $current = $this->warehouseDAO->findByIdForUpdate($warehouseId, $pdo);

            if ($current === null) {
                throw new NotFoundException('El almacén solicitado no existe.');
            }

            if (!(bool) $current['activo']) {
                return;
            }

            $totalStock = $this->warehouseDAO->totalStock($warehouseId, $pdo);

            if (Decimal::compare((string) $totalStock, '0.000') > 0) {
                throw new ConflictException(
                    'No se puede desactivar un almacén que todavía contiene existencias.',
                    ['stock_total' => $totalStock]
                );
            }

            $this->warehouseDAO->setActive($warehouseId, false, $pdo);
            $this->auditService->record(
                $actorId,
                'almacenes',
                'almacen_desactivado',
                'almacenes',
                $warehouseId,
                'Se realizó la baja lógica de un almacén.',
                ['before' => $current, 'stock_total' => $totalStock],
                $request,
                $pdo,
                true
            );
        });

        return $this->find($warehouseId);
    }

    /** @return array<string, mixed> */
    public function reactivate(int $warehouseId, int $actorId, Request $request): array
    {
        $this->database->transaction(function (PDO $pdo) use ($warehouseId, $actorId, $request): void {
            $current = $this->warehouseDAO->findByIdForUpdate($warehouseId, $pdo);

            if ($current === null) {
                throw new NotFoundException('El almacén solicitado no existe.');
            }

            if ((bool) $current['activo']) {
                return;
            }

            if ($current['responsable_usuario_id'] !== null
                && !$this->warehouseDAO->responsibleIsActive((int) $current['responsable_usuario_id'], $pdo, true)) {
                throw new ConflictException(
                    'No se puede reactivar el almacén porque su responsable está inactivo.'
                );
            }

            $this->warehouseDAO->setActive($warehouseId, true, $pdo);
            $this->auditService->record(
                $actorId,
                'almacenes',
                'almacen_reactivado',
                'almacenes',
                $warehouseId,
                'Se reactivó un almacén.',
                ['before' => $current],
                $request,
                $pdo,
                true
            );
        });

        return $this->find($warehouseId);
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function validate(array $data): array
    {
        $errors = [];
        $code = CatalogValidator::code(
            $data['codigo'] ?? null,
            'codigo',
            'El código',
            2,
            50,
            $errors
        );
        $name = CatalogValidator::text(
            $data['nombre'] ?? null,
            'nombre',
            'El nombre',
            3,
            120,
            $errors
        );
        $location = CatalogValidator::text(
            $data['ubicacion'] ?? null,
            'ubicacion',
            'La ubicación',
            0,
            255,
            $errors,
            false
        );
        $responsibleId = CatalogValidator::positiveId(
            $data['responsable_usuario_id'] ?? null,
            'responsable_usuario_id',
            'El responsable',
            $errors,
            false
        );

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return [
            'codigo' => $code,
            'nombre' => $name,
            'ubicacion' => $location !== '' ? $location : null,
            'responsable_usuario_id' => $responsibleId,
        ];
    }

    private function validateResponsible(?int $responsibleId, PDO $pdo): void
    {
        if ($responsibleId !== null && !$this->warehouseDAO->responsibleIsActive($responsibleId, $pdo, true)) {
            throw new ValidationException([
                'responsable_usuario_id' => ['El responsable seleccionado no existe o está inactivo.'],
            ]);
        }
    }

    private function translateDuplicate(PDOException $exception, string $message): void
    {
        if ((string) $exception->getCode() === '23000') {
            throw new ConflictException($message);
        }
    }
}
