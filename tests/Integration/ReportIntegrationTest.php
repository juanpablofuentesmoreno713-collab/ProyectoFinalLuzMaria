<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Services\MovementService;
use App\Services\ReportExportService;
use App\Services\ReportService;
use Tests\Support\DatabaseTestCase;
use Tests\Support\FixtureFactory;

final class ReportIntegrationTest extends DatabaseTestCase
{
    public function testInventoryReportUsesPersistedStockAndFilters(): void
    {
        [$actorId, $productId, $warehouseId] = $this->inventoryScenario();
        /** @var ReportService $reports */
        $reports = $this->service(ReportService::class);

        $result = $reports->paginate('inventario-almacen', [
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
        ], 1, 25);

        self::assertSame(1, $result['meta']['total']);
        self::assertSame('8.500', (string) $result['items'][0]['cantidad']);
        self::assertSame($productId, (int) $result['items'][0]['producto_id']);
    }

    public function testCsvExportContainsFilteredRowsAndUtf8Bom(): void
    {
        [$actorId, $productId, $warehouseId] = $this->inventoryScenario();
        /** @var ReportExportService $exports */
        $exports = $this->service(ReportExportService::class);
        $export = $exports->export('inventario-almacen', 'csv', [
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
        ], $actorId, FixtureFactory::request('GET', '/api/reportes/inventario-almacen/exportar'));

        self::assertSame('text/csv; charset=UTF-8', $export->contentType);
        self::assertStringEndsWith('.csv', $export->filename);
        self::assertStringStartsWith("\xEF\xBB\xBF", $export->content);
        self::assertStringContainsString('8.500', $export->content);
        self::assertStringContainsString('Inventario por almacén', $export->content);
    }

    /** @return array{int,int,int} */
    private function inventoryScenario(): array
    {
        $actor = $this->fixtures->user();
        $categoryId = $this->fixtures->category();
        $productId = $this->fixtures->product($categoryId, null, '=Producto protegido');
        $warehouseId = $this->fixtures->warehouse();
        /** @var MovementService $movements */
        $movements = $this->service(MovementService::class);
        $movements->createEntry([
            'almacen_destino_id' => $warehouseId,
            'motivo' => 'Datos para informe',
            'detalles' => [['producto_id' => $productId, 'cantidad' => '8.500']],
        ], $actor['id'], FixtureFactory::request());

        return [$actor['id'], $productId, $warehouseId];
    }
}
