<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\SessionManager;
use App\Core\View;
use App\Helpers\Url;
use App\Services\AuthService;

final class HomeController extends AbstractWebController
{
    public function __construct(
        View $view,
        SessionManager $session,
        Url $url,
        private readonly AuthService $authService,
        private readonly Config $config,
        private readonly Router $router
    ) {
        parent::__construct($view, $session, $url);
    }

    public function index(Request $request): Response
    {
        return $this->authService->currentUser() !== null
            ? $this->redirect('/dashboard')
            : $this->redirect('/login');
    }

    public function diagnostic(Request $request): Response
    {
        return $this->render('home/index', [
            'pageTitle' => 'Diagnóstico de arquitectura',
            'phpVersion' => PHP_VERSION,
            'appVersion' => (string) $this->config->get('app.version', '0.4.0'),
            'routes' => $this->router->routes(),
            'requestId' => (string) $request->attribute('request_id', ''),
        ]);
    }
}
