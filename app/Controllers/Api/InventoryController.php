<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\SessionManager;
use App\Services\InventoryService;
use App\Validation\Validator;

final class InventoryController extends AbstractApiController
{
    public function __construct(
        SessionManager $session,
        Config $config,
        private readonly InventoryService $inventoryService
    ) {
        parent::__construct($session, $config);
    }

    public function index(Request $request): Response
    {
        [$page, $perPage] = $this->inventoryPagination($request);
        $filters = $this->inventoryFilters($request);
        $result = $this->inventoryService->paginate($filters, $page, $perPage);

        return $this->success('Existencias obtenidas correctamente.', [
            'items' => $result->items,
            'meta' => $result->meta(),
            'summary' => $this->inventoryService->summary($filters),
            'filters' => $filters,
        ]);
    }

    public function summary(Request $request): Response
    {
        $filters = $this->inventoryFilters($request);

        return $this->success('Resumen de inventario obtenido correctamente.', [
            'summary' => $this->inventoryService->summary($filters),
            'filters' => $filters,
        ]);
    }

    public function options(Request $request): Response
    {
        return $this->success(
            'Opciones de inventario obtenidas correctamente.',
            $this->inventoryService->options($this->includeInactive($request))
        );
    }

    public function availability(Request $request): Response
    {
        $warehouseId = Validator::positiveId($request->input('warehouse_id')) ?? 0;

        return $this->success('Disponibilidad obtenida correctamente.', [
            'warehouse_id' => $warehouseId,
            'items' => $this->inventoryService->availability(
                $warehouseId,
                trim((string) $request->input('q', ''))
            ),
        ]);
    }

    public function kardex(Request $request): Response
    {
        [$page, $perPage] = $this->inventoryPagination($request);
        $filters = [
            'product_id' => $request->input('product_id'),
            'warehouse_id' => $request->input('warehouse_id'),
            'type' => $request->input('type', 'all'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
        ];
        $result = $this->inventoryService->kardex($filters, $page, $perPage);

        return $this->success('Kardex obtenido correctamente.', [
            'items' => $result->items,
            'meta' => $result->meta(),
            'filters' => $filters,
        ]);
    }

    private function includeInactive(Request $request): bool
    {
        return in_array(
            strtolower(trim((string) $request->input('include_inactive', '0'))),
            ['1', 'true', 'yes', 'si', 'sí'],
            true
        );
    }

    /** @return array{0: int, 1: int} */
    private function inventoryPagination(Request $request): array
    {
        $default = max(1, (int) $this->config->get('inventory.default_per_page', 15));
        $maximum = max($default, (int) $this->config->get('inventory.max_per_page', 100));

        return [
            Validator::page($request->input('page', 1)),
            Validator::perPage($request->input('per_page', $default), $default, $maximum),
        ];
    }

    /** @return array<string, mixed> */
    private function inventoryFilters(Request $request): array
    {
        return [
            'q' => trim((string) $request->input('q', '')),
            'product_id' => $request->input('product_id'),
            'warehouse_id' => $request->input('warehouse_id'),
            'category_id' => $request->input('category_id'),
            'stock_status' => $request->input('stock_status', 'all'),
        ];
    }
}
