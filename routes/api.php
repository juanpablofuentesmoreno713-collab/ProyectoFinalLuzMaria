<?php

declare(strict_types=1);

use App\Controllers\Api\HealthController;
use App\Core\Router;
use App\Middleware\RequestIdMiddleware;

return static function (Router $router): void {
    $router->group('/api', static function (Router $router): void {
        $router->get('/health', [HealthController::class, 'index']);
    }, [RequestIdMiddleware::class]);
};
