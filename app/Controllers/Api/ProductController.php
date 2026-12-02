<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\SessionManager;
use App\Services\ProductService;
use App\Validation\Validator;

final class ProductController extends AbstractApiController
{
    public function __construct(
        SessionManager $session,
        Config $config,
        private readonly ProductService $productService
    ) {
        parent::__construct($session, $config);
    }

    public function index(Request $request): Response
    {
        [$page, $perPage] = $this->pagination($request);
        $filters = [
            'q' => trim((string) $request->input('q', '')),
            'status' => $this->statusFilter($request),
            'category_id' => Validator::positiveId($request->input('category_id')),
        ];
        $result = $this->productService->paginate($filters, $page, $perPage);

        return $this->success('Productos obtenidos correctamente.', [
            'items' => $result->items,
            'meta' => $result->meta(),
            'filters' => $filters,
        ]);
    }

    public function options(Request $request): Response
    {
        return $this->success('Opciones de productos obtenidas correctamente.', $this->productService->options());
    }

    public function show(Request $request): Response
    {
        return $this->success('Producto obtenido correctamente.', [
            'item' => $this->productService->find($this->routeId($request, 'producto')),
        ]);
    }

    public function store(Request $request): Response
    {
        $item = $this->productService->create($request->body(), $this->actorId(), $request);

        return $this->success('El producto se registró correctamente.', ['item' => $item], 201);
    }

    public function update(Request $request): Response
    {
        $item = $this->productService->update(
            $this->routeId($request, 'producto'),
            $request->body(),
            $this->actorId(),
            $request
        );

        return $this->success('El producto se actualizó correctamente.', ['item' => $item]);
    }

    public function destroy(Request $request): Response
    {
        $item = $this->productService->deactivate(
            $this->routeId($request, 'producto'),
            $this->actorId(),
            $request
        );

        return $this->success('El producto fue desactivado.', ['item' => $item]);
    }

    public function reactivate(Request $request): Response
    {
        $item = $this->productService->reactivate(
            $this->routeId($request, 'producto'),
            $this->actorId(),
            $request
        );

        return $this->success('El producto fue reactivado.', ['item' => $item]);
    }
}
