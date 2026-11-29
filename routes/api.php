<?php

declare(strict_types=1);

use App\Controllers\Api\AuthController;
use App\Controllers\Api\CategoryController;
use App\Controllers\Api\HealthController;
use App\Controllers\Api\ProductController;
use App\Controllers\Api\WarehouseController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\NoCacheMiddleware;
use App\Middleware\PermissionMiddleware;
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

        $router->group('', static function (Router $router): void {
            $categoryView = [[PermissionMiddleware::class, ['permission' => 'categorias.ver']]];
            $categoryCreate = [[PermissionMiddleware::class, ['permission' => 'categorias.crear']]];
            $categoryEdit = [[PermissionMiddleware::class, ['permission' => 'categorias.editar']]];
            $categoryState = [[PermissionMiddleware::class, ['permission' => 'categorias.eliminar']]];

            $router->get('/categorias', [CategoryController::class, 'index'], $categoryView);
            $router->get('/categorias/{id}', [CategoryController::class, 'show'], $categoryView);
            $router->post('/categorias', [CategoryController::class, 'store'], [...$categoryCreate, CsrfMiddleware::class]);
            $router->put('/categorias/{id}/reactivar', [CategoryController::class, 'reactivate'], [...$categoryState, CsrfMiddleware::class]);
            $router->put('/categorias/{id}', [CategoryController::class, 'update'], [...$categoryEdit, CsrfMiddleware::class]);
            $router->delete('/categorias/{id}', [CategoryController::class, 'destroy'], [...$categoryState, CsrfMiddleware::class]);

            $productView = [[PermissionMiddleware::class, ['permission' => 'productos.ver']]];
            $productCreate = [[PermissionMiddleware::class, ['permission' => 'productos.crear']]];
            $productEdit = [[PermissionMiddleware::class, ['permission' => 'productos.editar']]];
            $productState = [[PermissionMiddleware::class, ['permission' => 'productos.eliminar']]];

            // La ruta estática debe registrarse antes de /productos/{id}.
            $router->get('/productos/opciones', [ProductController::class, 'options'], $productView);
            $router->get('/productos', [ProductController::class, 'index'], $productView);
            $router->get('/productos/{id}', [ProductController::class, 'show'], $productView);
            $router->post('/productos', [ProductController::class, 'store'], [...$productCreate, CsrfMiddleware::class]);
            $router->put('/productos/{id}/reactivar', [ProductController::class, 'reactivate'], [...$productState, CsrfMiddleware::class]);
            $router->put('/productos/{id}', [ProductController::class, 'update'], [...$productEdit, CsrfMiddleware::class]);
            $router->delete('/productos/{id}', [ProductController::class, 'destroy'], [...$productState, CsrfMiddleware::class]);

            $warehouseView = [[PermissionMiddleware::class, ['permission' => 'almacenes.ver']]];
            $warehouseCreate = [[PermissionMiddleware::class, ['permission' => 'almacenes.crear']]];
            $warehouseEdit = [[PermissionMiddleware::class, ['permission' => 'almacenes.editar']]];
            $warehouseState = [[PermissionMiddleware::class, ['permission' => 'almacenes.eliminar']]];

            $router->get('/almacenes/opciones', [WarehouseController::class, 'options'], $warehouseView);
            $router->get('/almacenes', [WarehouseController::class, 'index'], $warehouseView);
            $router->get('/almacenes/{id}', [WarehouseController::class, 'show'], $warehouseView);
            $router->post('/almacenes', [WarehouseController::class, 'store'], [...$warehouseCreate, CsrfMiddleware::class]);
            $router->put('/almacenes/{id}/reactivar', [WarehouseController::class, 'reactivate'], [...$warehouseState, CsrfMiddleware::class]);
            $router->put('/almacenes/{id}', [WarehouseController::class, 'update'], [...$warehouseEdit, CsrfMiddleware::class]);
            $router->delete('/almacenes/{id}', [WarehouseController::class, 'destroy'], [...$warehouseState, CsrfMiddleware::class]);
        }, [NoCacheMiddleware::class, AuthMiddleware::class]);
    }, [RequestIdMiddleware::class, SessionMiddleware::class]);
};
