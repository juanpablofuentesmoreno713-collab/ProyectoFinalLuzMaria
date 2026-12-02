<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Request;
use App\DAO\CategoryDAO;
use App\DAO\ProductDAO;
use App\DTO\PaginatedResult;
use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Helpers\Decimal;
use App\Validation\CatalogValidator;
use PDO;
use PDOException;

final class ProductService
{
    public function __construct(
        private readonly ProductDAO $productDAO,
        private readonly CategoryDAO $categoryDAO,
        private readonly AuditService $auditService,
        private readonly Database $database,
        private readonly Config $config
    ) {
    }

    /** @param array<string, mixed> $filters */
    public function paginate(array $filters, int $page, int $perPage): PaginatedResult
    {
        $result = $this->productDAO->paginate($filters, $page, $perPage);

        return new PaginatedResult($result['items'], $result['total'], $page, $perPage);
    }

    /** @return array<string, mixed> */
    public function find(int $id): array
    {
        $product = $this->productDAO->findById($id);

        if ($product === null) {
            throw new NotFoundException('El producto solicitado no existe.');
        }

        return $product;
    }

    /** @return array{categories: list<array{id: int, nombre: string, activo: bool}>, units: list<array{value: string, label: string}>} */
    public function options(): array
    {
        $units = $this->units();
        $unitOptions = [];

        foreach ($units as $value => $label) {
            $unitOptions[] = ['value' => $value, 'label' => $label];
        }

        return [
            'categories' => $this->categoryDAO->options(true),
            'units' => $unitOptions,
        ];
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function create(array $data, int $actorId, Request $request): array
    {
        $normalized = $this->validate($data);

        try {
            $productId = $this->database->transaction(function (PDO $pdo) use ($normalized, $actorId, $request): int {
                if ($this->productDAO->skuExists($normalized['sku'], null, $pdo)) {
                    throw new ValidationException([
                        'sku' => ['Ya existe un producto con ese SKU.'],
                    ]);
                }

                if (!$this->categoryDAO->isActive($normalized['categoria_id'], $pdo, true)) {
                    throw new ValidationException([
                        'categoria_id' => ['La categoría seleccionada no existe o está inactiva.'],
                    ]);
                }

                $productId = $this->productDAO->create($normalized, $pdo);
                $this->auditService->record(
                    $actorId,
                    'productos',
                    'producto_creado',
                    'productos',
                    $productId,
                    'Se registró un producto.',
                    ['after' => $normalized],
                    $request,
                    $pdo,
                    true
                );

                return $productId;
            });
        } catch (PDOException $exception) {
            $this->translateDuplicate($exception, 'No se pudo registrar el producto porque el SKU ya está en uso.');
            throw $exception;
        }

        return $this->find($productId);
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public function update(int $productId, array $data, int $actorId, Request $request): array
    {
        $normalized = $this->validate($data);

        try {
            $this->database->transaction(function (PDO $pdo) use ($productId, $normalized, $actorId, $request): void {
                $current = $this->productDAO->findByIdForUpdate($productId, $pdo);

                if ($current === null) {
                    throw new NotFoundException('El producto solicitado no existe.');
                }

                if ($this->productDAO->skuExists($normalized['sku'], $productId, $pdo)) {
                    throw new ValidationException([
                        'sku' => ['Ya existe otro producto con ese SKU.'],
                    ]);
                }

                if (!$this->categoryDAO->isActive($normalized['categoria_id'], $pdo, true)) {
                    throw new ValidationException([
                        'categoria_id' => ['La categoría seleccionada no existe o está inactiva.'],
                    ]);
                }

                $this->productDAO->update($productId, $normalized, $pdo);
                $this->auditService->record(
                    $actorId,
                    'productos',
                    'producto_actualizado',
                    'productos',
                    $productId,
                    'Se actualizaron los datos de un producto.',
                    ['before' => $current, 'after' => $normalized],
                    $request,
                    $pdo,
                    true
                );
            });
        } catch (PDOException $exception) {
            $this->translateDuplicate($exception, 'No se pudo actualizar el producto porque el SKU ya está en uso.');
            throw $exception;
        }

        return $this->find($productId);
    }

    /** @return array<string, mixed> */
    public function deactivate(int $productId, int $actorId, Request $request): array
    {
        $this->database->transaction(function (PDO $pdo) use ($productId, $actorId, $request): void {
            $current = $this->productDAO->findByIdForUpdate($productId, $pdo);

            if ($current === null) {
                throw new NotFoundException('El producto solicitado no existe.');
            }

            if (!(bool) $current['activo']) {
                return;
            }

            $totalStock = $this->productDAO->totalStock($productId, $pdo);

            if (Decimal::compare((string) $totalStock, '0.000') > 0) {
                throw new ConflictException(
                    'No se puede desactivar un producto que todavía tiene existencias.',
                    ['stock_total' => $totalStock]
                );
            }

            $this->productDAO->setActive($productId, false, $pdo);
            $this->auditService->record(
                $actorId,
                'productos',
                'producto_desactivado',
                'productos',
                $productId,
                'Se realizó la baja lógica de un producto.',
                ['before' => $current, 'stock_total' => $totalStock],
                $request,
                $pdo,
                true
            );
        });

        return $this->find($productId);
    }

    /** @return array<string, mixed> */
    public function reactivate(int $productId, int $actorId, Request $request): array
    {
        $this->database->transaction(function (PDO $pdo) use ($productId, $actorId, $request): void {
            $current = $this->productDAO->findByIdForUpdate($productId, $pdo);

            if ($current === null) {
                throw new NotFoundException('El producto solicitado no existe.');
            }

            if ((bool) $current['activo']) {
                return;
            }

            if (!$this->categoryDAO->isActive((int) $current['categoria_id'], $pdo, true)) {
                throw new ConflictException(
                    'No se puede reactivar el producto porque su categoría está inactiva.'
                );
            }

            $this->productDAO->setActive($productId, true, $pdo);
            $this->auditService->record(
                $actorId,
                'productos',
                'producto_reactivado',
                'productos',
                $productId,
                'Se reactivó un producto.',
                ['before' => $current],
                $request,
                $pdo,
                true
            );
        });

        return $this->find($productId);
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function validate(array $data): array
    {
        $errors = [];
        $units = $this->units();
        $sku = CatalogValidator::code($data['sku'] ?? null, 'sku', 'El SKU', 2, 80, $errors);
        $name = CatalogValidator::text(
            $data['nombre'] ?? null,
            'nombre',
            'El nombre',
            3,
            160,
            $errors
        );
        $description = CatalogValidator::text(
            $data['descripcion'] ?? null,
            'descripcion',
            'La descripción',
            0,
            2000,
            $errors,
            false
        );
        $categoryId = CatalogValidator::positiveId(
            $data['categoria_id'] ?? null,
            'categoria_id',
            'La categoría',
            $errors
        );
        $unit = CatalogValidator::choice(
            $data['unidad_medida'] ?? null,
            'unidad_medida',
            'La unidad de medida',
            array_keys($units),
            $errors
        );
        $price = CatalogValidator::decimal(
            $data['precio_unitario'] ?? null,
            'precio_unitario',
            'El precio unitario',
            13,
            2,
            $errors
        );
        $minimumStock = CatalogValidator::decimal(
            $data['stock_minimo'] ?? null,
            'stock_minimo',
            'El stock mínimo',
            12,
            3,
            $errors
        );

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return [
            'sku' => $sku,
            'nombre' => $name,
            'descripcion' => $description !== '' ? $description : null,
            'categoria_id' => $categoryId,
            'unidad_medida' => $unit,
            'precio_unitario' => $price,
            'stock_minimo' => $minimumStock,
        ];
    }

    /** @return array<string, string> */
    private function units(): array
    {
        $units = $this->config->get('catalogs.units', []);

        if (!is_array($units) || $units === []) {
            return ['pieza' => 'Pieza'];
        }

        $normalized = [];

        foreach ($units as $value => $label) {
            if (is_string($value) && is_string($label) && $value !== '') {
                $normalized[strtolower($value)] = $label;
            }
        }

        return $normalized !== [] ? $normalized : ['pieza' => 'Pieza'];
    }

    private function translateDuplicate(PDOException $exception, string $message): void
    {
        if ((string) $exception->getCode() === '23000') {
            throw new ConflictException($message);
        }
    }
}
