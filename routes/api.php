<?php

declare(strict_types=1);

use App\Controllers\Api\AuthController;
use App\Controllers\Api\CategoryController;
use App\Controllers\Api\DashboardController;
use App\Controllers\Api\EvidenceController;
use App\Controllers\Api\HealthController;
use App\Controllers\Api\InventoryController;
use App\Controllers\Api\MovementController;
use App\Controllers\Api\PasswordController;
use App\Controllers\Api\PreferenceController;
use App\Controllers\Api\RemoteFileController;
use App\Controllers\Api\ReportController;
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
        $router->post('/auth/password/forgot', [PasswordController::class, 'forgot'], [NoCacheMiddleware::class, CsrfMiddleware::class]);
        $router->post('/auth/password/reset', [PasswordController::class, 'reset'], [NoCacheMiddleware::class, CsrfMiddleware::class]);
        $router->post('/auth/password/change-confirm', [PasswordController::class, 'confirmChange'], [NoCacheMiddleware::class, CsrfMiddleware::class]);

        $router->group('/auth', static function (Router $router): void {
            $router->get('/me', [AuthController::class, 'me']);
            $router->post('/logout', [AuthController::class, 'logout'], [CsrfMiddleware::class]);
            $router->post('/password/change-request', [PasswordController::class, 'requestChange'], [CsrfMiddleware::class]);
        }, [NoCacheMiddleware::class, AuthMiddleware::class]);

        $router->group('', static function (Router $router): void {
            $dashboardView = [[PermissionMiddleware::class, ['permission' => 'dashboard.ver']]];
            $reportView = [[PermissionMiddleware::class, ['permission' => 'reportes.ver']]];
            $reportExport = [[PermissionMiddleware::class, ['permission' => 'reportes.exportar']]];

            $router->get('/dashboard', [DashboardController::class, 'index'], $dashboardView);
            $router->get('/reportes/opciones', [ReportController::class, 'options'], $reportView);
            $router->get('/reportes/{report}/exportar', [ReportController::class, 'export'], $reportExport);
            $router->get('/reportes/{report}', [ReportController::class, 'show'], $reportView);

            $router->get('/preferencias', [PreferenceController::class, 'show']);
            $router->put('/preferencias', [PreferenceController::class, 'update'], [CsrfMiddleware::class]);
            $router->delete('/preferencias', [PreferenceController::class, 'destroy'], [CsrfMiddleware::class]);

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


            $inventoryView = [[PermissionMiddleware::class, ['permission' => 'existencias.ver']]];
            $kardexView = [[PermissionMiddleware::class, ['permission' => 'kardex.ver']]];
            $movementView = [[PermissionMiddleware::class, ['permission' => 'movimientos.ver']]];
            $movementOptions = [[PermissionMiddleware::class, ['permission' => 'movimientos.ver|movimientos.crear']]];
            $movementCreate = [[PermissionMiddleware::class, ['permission' => 'movimientos.crear']]];
            $movementCancel = [[PermissionMiddleware::class, ['permission' => 'movimientos.anular']]];
            $evidenceView = [[PermissionMiddleware::class, ['permission' => 'evidencias.ver']]];
            $evidenceCreate = [[PermissionMiddleware::class, ['permission' => 'evidencias.crear']]];
            $evidenceDelete = [[PermissionMiddleware::class, ['permission' => 'evidencias.eliminar']]];
            $remoteFiles = [[PermissionMiddleware::class, ['permission' => 'archivos.administrar']]];

            // Rutas estáticas antes de los parámetros dinámicos.
            $router->get('/existencias/opciones', [InventoryController::class, 'options'], $inventoryView);
            $router->get('/existencias/resumen', [InventoryController::class, 'summary'], $inventoryView);
            $router->get('/existencias/disponibilidad', [InventoryController::class, 'availability'], $movementCreate);
            $router->get('/existencias', [InventoryController::class, 'index'], $inventoryView);
            $router->get('/kardex', [InventoryController::class, 'kardex'], $kardexView);

            $router->get('/movimientos/opciones', [MovementController::class, 'options'], $movementOptions);
            $router->get('/movimientos', [MovementController::class, 'index'], $movementView);
            $router->post('/movimientos/entradas', [MovementController::class, 'storeEntry'], [...$movementCreate, CsrfMiddleware::class]);
            $router->post('/movimientos/salidas', [MovementController::class, 'storeExit'], [...$movementCreate, CsrfMiddleware::class]);
            $router->post('/movimientos/transferencias', [MovementController::class, 'storeTransfer'], [...$movementCreate, CsrfMiddleware::class]);
            $router->post('/movimientos/{id}/anulacion', [MovementController::class, 'cancel'], [...$movementCancel, CsrfMiddleware::class]);

            // Evidencias: las rutas estáticas y de descarga deben registrarse
            // antes de /evidencias/{id}. La carga usa multipart/form-data.
            $router->get('/evidencias/opciones', [EvidenceController::class, 'options'], $evidenceView);
            $router->get('/evidencias/estado-almacenamiento', [EvidenceController::class, 'storageStatus'], $evidenceView);
            $router->get('/evidencias', [EvidenceController::class, 'index'], $evidenceView);
            $router->post('/movimientos/{id}/evidencias', [EvidenceController::class, 'store'], [...$evidenceCreate, CsrfMiddleware::class]);
            $router->get('/evidencias/{id}/descargar', [EvidenceController::class, 'download'], $evidenceView);
            $router->get('/evidencias/{id}', [EvidenceController::class, 'show'], $evidenceView);
            $router->delete('/evidencias/{id}', [EvidenceController::class, 'destroy'], [...$evidenceDelete, CsrfMiddleware::class]);

            // Administrador remoto. Los archivos que pertenecen a evidencias
            // activas no pueden eliminarse por esta vía.
            $router->get('/archivos/estado', [RemoteFileController::class, 'status'], $remoteFiles);
            $router->get('/archivos/descargar', [RemoteFileController::class, 'download'], $remoteFiles);
            $router->get('/archivos', [RemoteFileController::class, 'index'], $remoteFiles);
            $router->post('/archivos/directorios', [RemoteFileController::class, 'createDirectory'], [...$remoteFiles, CsrfMiddleware::class]);
            $router->delete('/archivos/directorios', [RemoteFileController::class, 'deleteDirectory'], [...$remoteFiles, CsrfMiddleware::class]);
            $router->delete('/archivos/archivo', [RemoteFileController::class, 'deleteFile'], [...$remoteFiles, CsrfMiddleware::class]);

            $router->get('/movimientos/{id}', [MovementController::class, 'show'], $movementView);
        }, [NoCacheMiddleware::class, AuthMiddleware::class]);
    }, [RequestIdMiddleware::class, SessionMiddleware::class]);
};
