<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\View;

final class HomeController
{
    public function __construct(
        private readonly View $view,
        private readonly Config $config,
        private readonly Router $router
    ) {
    }

    public function index(Request $request): Response
    {
        return Response::html($this->view->render('home/index', [
            'pageTitle' => 'Arquitectura base',
            'phpVersion' => PHP_VERSION,
            'appVersion' => (string) $this->config->get('app.version', '0.2.0'),
            'routes' => $this->router->routes(),
            'requestId' => (string) $request->attribute('request_id', ''),
        ]));
    }
}
