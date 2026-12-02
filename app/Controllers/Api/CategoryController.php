<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\SessionManager;
use App\Services\CategoryService;

final class CategoryController extends AbstractApiController
{
    public function __construct(
        SessionManager $session,
        Config $config,
        private readonly CategoryService $categoryService
    ) {
        parent::__construct($session, $config);
    }

    public function index(Request $request): Response
    {
        [$page, $perPage] = $this->pagination($request);
        $filters = [
            'q' => trim((string) $request->input('q', '')),
            'status' => $this->statusFilter($request),
        ];
        $result = $this->categoryService->paginate($filters, $page, $perPage);

        return $this->success('Categorías obtenidas correctamente.', [
            'items' => $result->items,
            'meta' => $result->meta(),
            'filters' => $filters,
        ]);
    }

    public function show(Request $request): Response
    {
        return $this->success('Categoría obtenida correctamente.', [
            'item' => $this->categoryService->find($this->routeId($request, 'categoría')),
        ]);
    }

    public function store(Request $request): Response
    {
        $item = $this->categoryService->create($request->body(), $this->actorId(), $request);

        return $this->success('La categoría se registró correctamente.', ['item' => $item], 201);
    }

    public function update(Request $request): Response
    {
        $item = $this->categoryService->update(
            $this->routeId($request, 'categoría'),
            $request->body(),
            $this->actorId(),
            $request
        );

        return $this->success('La categoría se actualizó correctamente.', ['item' => $item]);
    }

    public function destroy(Request $request): Response
    {
        $item = $this->categoryService->deactivate(
            $this->routeId($request, 'categoría'),
            $this->actorId(),
            $request
        );

        return $this->success('La categoría fue desactivada.', ['item' => $item]);
    }

    public function reactivate(Request $request): Response
    {
        $item = $this->categoryService->reactivate(
            $this->routeId($request, 'categoría'),
            $this->actorId(),
            $request
        );

        return $this->success('La categoría fue reactivada.', ['item' => $item]);
    }
}
