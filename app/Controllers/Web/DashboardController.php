<?php

declare(strict_types=1);

namespace App\Controllers\Web;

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
        private readonly AuthService $authService
    ) {
        parent::__construct($view, $session, $url);
    }

    public function index(Request $request): Response
    {
        return $this->render('dashboard/index', [
            'pageTitle' => 'Panel de acceso',
            'user' => $this->authService->currentUser() ?? [],
        ]);
    }
}
