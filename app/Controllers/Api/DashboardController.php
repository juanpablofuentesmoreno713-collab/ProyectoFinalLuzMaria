<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\SessionManager;
use App\Services\DashboardService;

final class DashboardController extends AbstractApiController
{
    public function __construct(
        SessionManager $session,
        Config $config,
        private readonly DashboardService $dashboardService
    ) {
        parent::__construct($session, $config);
    }

    public function index(Request $request): Response
    {
        return $this->success('Dashboard obtenido correctamente.', $this->dashboardService->data([
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
        ]));
    }
}
