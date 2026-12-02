<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\SessionManager;
use App\Services\MovementService;
use App\Validation\Validator;

final class MovementController extends AbstractApiController
{
    public function __construct(
        SessionManager $session,
        Config $config,
        private readonly MovementService $movementService
    ) {
        parent::__construct($session, $config);
    }

    public function index(Request $request): Response
    {
        [$page, $perPage] = $this->inventoryPagination($request);
        $filters = [
            'q' => trim((string) $request->input('q', '')),
            'type' => $request->input('type', 'all'),
            'state' => $request->input('state', 'all'),
            'warehouse_id' => $request->input('warehouse_id'),
            'product_id' => $request->input('product_id'),
            'user_id' => $request->input('user_id'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
        ];
        $result = $this->movementService->paginate($filters, $page, $perPage);

        return $this->success('Movimientos obtenidos correctamente.', [
            'items' => $result->items,
            'meta' => $result->meta(),
            'filters' => $filters,
        ]);
    }

    public function options(Request $request): Response
    {
        return $this->success(
            'Opciones de movimientos obtenidas correctamente.',
            $this->movementService->options($this->includeInactive($request))
        );
    }

    public function show(Request $request): Response
    {
        return $this->success('Movimiento obtenido correctamente.', [
            'item' => $this->movementService->find($this->routeId($request, 'movimiento')),
        ]);
    }

    public function storeEntry(Request $request): Response
    {
        return $this->creationResponse(
            $this->movementService->createEntry($request->body(), $this->actorId(), $request),
            'La entrada se registró y confirmó correctamente.'
        );
    }

    public function storeExit(Request $request): Response
    {
        return $this->creationResponse(
            $this->movementService->createExit($request->body(), $this->actorId(), $request),
            'La salida se registró y confirmó correctamente.'
        );
    }

    public function storeTransfer(Request $request): Response
    {
        return $this->creationResponse(
            $this->movementService->createTransfer($request->body(), $this->actorId(), $request),
            'La transferencia se registró y confirmó correctamente.'
        );
    }

    public function cancel(Request $request): Response
    {
        $result = $this->movementService->cancel(
            $this->routeId($request, 'movimiento'),
            $request->body(),
            $this->actorId(),
            $request
        );
        $status = $result['replayed'] ? 200 : 201;
        $headers = $result['replayed'] ? ['Idempotent-Replay' => 'true'] : [];

        return $this->success(
            $result['replayed']
                ? 'La anulación ya había sido procesada; se devuelve el mismo resultado.'
                : 'El movimiento se anuló mediante una operación compensatoria.',
            $result,
            $status,
            $headers
        );
    }

    private function includeInactive(Request $request): bool
    {
        return in_array(
            strtolower(trim((string) $request->input('include_inactive', '0'))),
            ['1', 'true', 'yes', 'si', 'sí'],
            true
        );
    }

    /** @param array{movement: array<string, mixed>, replayed: bool} $result */
    private function creationResponse(array $result, string $message): Response
    {
        $status = $result['replayed'] ? 200 : 201;
        $headers = $result['replayed'] ? ['Idempotent-Replay' => 'true'] : [];

        return $this->success(
            $result['replayed']
                ? 'La solicitud ya había sido procesada; se devuelve el movimiento existente.'
                : $message,
            $result,
            $status,
            $headers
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
}
