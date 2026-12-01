<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\SessionManager;
use App\Core\View;
use App\Helpers\Url;
use App\Services\AuthService;

final class DashboardController extends AbstractWebController
{
    public function __construct(
        View $view,
        SessionManager $session,
        Url $url,
        private readonly AuthService $authService,
        private readonly Config $config
    ) {
        parent::__construct($view, $session, $url);
    }

    public function index(Request $request): Response
    {
        return $this->render('dashboard/index', [
            'pageTitle' => 'Dashboard',
            'user' => $this->authService->currentUser() ?? [],
            'pageExternalScripts' => [
                (string) $this->config->get(
                    'reports.chart_js_url',
                    'https://cdn.jsdelivr.net/npm/chart.js@4.6.2/dist/chart.umd.min.js'
                ),
            ],
            'pageScripts' => ['js/inventory-common.js', 'js/dashboard.js'],
        ]);
    }
}
