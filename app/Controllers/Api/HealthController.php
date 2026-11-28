<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Request;
use App\Core\Response;
use App\Services\SystemService;

final class HealthController
{
    public function __construct(private readonly SystemService $systemService)
    {
    }

    public function index(Request $request): Response
    {
        $health = $this->systemService->health();
        $healthy = $this->systemService->isHealthy($health);

        return Response::json([
            'success' => $healthy,
            'message' => $healthy
                ? 'La aplicación y sus dependencias obligatorias están disponibles.'
                : 'La aplicación respondió, pero existe una dependencia no disponible.',
            'data' => $health,
            'errors' => $healthy ? [] : ['database' => 'No fue posible consultar MySQL/MariaDB.'],
        ], $healthy ? 200 : 503);
    }
}
