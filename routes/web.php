<?php

declare(strict_types=1);

use App\Controllers\Web\HomeController;
use App\Core\Router;
use App\Middleware\RequestIdMiddleware;

return static function (Router $router): void {
    $router->get('/', [HomeController::class, 'index'], [RequestIdMiddleware::class]);
};
