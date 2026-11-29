<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\SessionManager;
use App\Services\WarehouseService;
use App\Validation\Validator;

final class WarehouseController extends AbstractApiController
{
    public function __construct(
        SessionManager $session,
        Config $config,
        private readonly WarehouseService $warehouseService
    ) {
        parent::__construct($session, $config);
    }

    public function index(Request $request): Response
    {
        [$page, $perPage] = $this->pagination($request);
        $filters = [
            'q' => trim((string) $request->input('q', '')),
            'status' => $this->statusFilter($request),
            'responsible_id' => Validator::positiveId($request->input('responsible_id')),
        ];
        $result = $this->warehouseService->paginate($filters, $page, $perPage);

        return $this->success('Almacenes obtenidos correctamente.', [
            'items' => $result->items,
            'meta' => $result->meta(),
            'filters' => $filters,
        ]);
    }

    public function options(Request $request): Response
    {
        return $this->success('Opciones de almacenes obtenidas correctamente.', [
            'users' => $this->warehouseService->responsibleOptions(true),
        ]);
    }

    public function show(Request $request): Response
    {
        return $this->success('Almacén obtenido correctamente.', [
            'item' => $this->warehouseService->find($this->routeId($request, 'almacén')),
        ]);
    }

    public function store(Request $request): Response
    {
        $item = $this->warehouseService->create($request->body(), $this->actorId(), $request);

        return $this->success('El almacén se registró correctamente.', ['item' => $item], 201);
    }

    public function update(Request $request): Response
    {
        $item = $this->warehouseService->update(
            $this->routeId($request, 'almacén'),
            $request->body(),
            $this->actorId(),
            $request
        );

        return $this->success('El almacén se actualizó correctamente.', ['item' => $item]);
    }

    public function destroy(Request $request): Response
    {
        $item = $this->warehouseService->deactivate(
            $this->routeId($request, 'almacén'),
            $this->actorId(),
            $request
        );

        return $this->success('El almacén fue desactivado.', ['item' => $item]);
    }

    public function reactivate(Request $request): Response
    {
        $item = $this->warehouseService->reactivate(
            $this->routeId($request, 'almacén'),
            $this->actorId(),
            $request
        );

        return $this->success('El almacén fue reactivado.', ['item' => $item]);
    }
}
