<?php

declare(strict_types=1);

use App\Controllers\Api\AuthController;
use App\Controllers\Api\HealthController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\NoCacheMiddleware;
use App\Middleware\RequestIdMiddleware;
use App\Middleware\SessionMiddleware;

return static function (Router $router): void {
    $router->group('/api', static function (Router $router): void {
        $router->get('/health', [HealthController::class, 'index']);
        $router->get('/csrf', [AuthController::class, 'csrf'], [NoCacheMiddleware::class]);
        $router->post('/auth/login', [AuthController::class, 'login'], [
            NoCacheMiddleware::class,
            GuestMiddleware::class,
            CsrfMiddleware::class,
        ]);

        $router->group('/auth', static function (Router $router): void {
            $router->get('/me', [AuthController::class, 'me']);
            $router->post('/logout', [AuthController::class, 'logout'], [CsrfMiddleware::class]);
        }, [NoCacheMiddleware::class, AuthMiddleware::class]);
    }, [RequestIdMiddleware::class, SessionMiddleware::class]);
};
