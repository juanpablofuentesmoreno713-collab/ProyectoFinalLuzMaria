<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Exceptions\ConflictException;
use App\Exceptions\ValidationException;
use App\Services\CategoryService;
use App\Services\ProductService;
use App\Services\WarehouseService;
use Tests\Support\DatabaseTestCase;
use Tests\Support\FixtureFactory;

final class CatalogIntegrationTest extends DatabaseTestCase
{
    public function testCategoryProductAndWarehouseCanBeCreatedThroughServices(): void
    {
        $actor = $this->fixtures->user();
        $request = FixtureFactory::request();
        /** @var CategoryService $categories */
        $categories = $this->service(CategoryService::class);
        /** @var ProductService $products */
        $products = $this->service(ProductService::class);
        /** @var WarehouseService $warehouses */
        $warehouses = $this->service(WarehouseService::class);

        $category = $categories->create([
            'nombre' => 'Consumibles CI',
            'descripcion' => 'Categoría creada por integración',
        ], $actor['id'], $request);
        $product = $products->create([
            'sku' => 'ci-prod-001',
            'nombre' => 'Producto de integración',
            'descripcion' => 'Producto PHPUnit',
            'categoria_id' => $category['id'],
            'unidad_medida' => 'pieza',
            'precio_unitario' => '125.50',
            'stock_minimo' => '2.000',
        ], $actor['id'], $request);
        $warehouse = $warehouses->create([
            'codigo' => 'ci-alm-001',
            'nombre' => 'Almacén CI',
            'ubicacion' => 'Laboratorio',
            'responsable_usuario_id' => $actor['id'],
        ], $actor['id'], $request);

        self::assertSame('Consumibles CI', $category['nombre']);
        self::assertSame('CI-PROD-001', $product['sku']);
        self::assertSame('CI-ALM-001', $warehouse['codigo']);
        self::assertSame(3, (int) $this->pdo->query(
            "SELECT COUNT(*) FROM bitacora WHERE usuario_id = {$actor['id']} AND accion IN ('categoria_creada','producto_creado','almacen_creado')"
        )->fetchColumn());
    }

    public function testDuplicateSkuIsRejected(): void
    {
        $actor = $this->fixtures->user();
        $categoryId = $this->fixtures->category();
        /** @var ProductService $service */
        $service = $this->service(ProductService::class);
        $data = [
            'sku' => 'DUPLICADO-CI',
            'nombre' => 'Producto original',
            'descripcion' => '',
            'categoria_id' => $categoryId,
            'unidad_medida' => 'pieza',
            'precio_unitario' => '10.00',
            'stock_minimo' => '1.000',
        ];
        $service->create($data, $actor['id'], FixtureFactory::request());

        $this->expectException(ValidationException::class);
        $service->create([...$data, 'nombre' => 'Producto repetido'], $actor['id'], FixtureFactory::request());
    }

    public function testCategoryWithActiveProductsCannotBeDeactivated(): void
    {
        $actor = $this->fixtures->user();
        $categoryId = $this->fixtures->category();
        $this->fixtures->product($categoryId);
        /** @var CategoryService $service */
        $service = $this->service(CategoryService::class);

        $this->expectException(ConflictException::class);
        $service->deactivate($categoryId, $actor['id'], FixtureFactory::request());
    }

    public function testProductWithStockCannotBeDeactivated(): void
    {
        $actor = $this->fixtures->user();
        $categoryId = $this->fixtures->category();
        $warehouseId = $this->fixtures->warehouse();
        $productId = $this->fixtures->product($categoryId);
        $this->fixtures->stock($productId, $warehouseId, '0.001');
        /** @var ProductService $service */
        $service = $this->service(ProductService::class);

        $this->expectException(ConflictException::class);
        $service->deactivate($productId, $actor['id'], FixtureFactory::request());
    }
}
