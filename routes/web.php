<?php

declare(strict_types=1);

use App\Controllers\Web\Admin\AuditController;
use App\Controllers\Web\Admin\PermissionController;
use App\Controllers\Web\Admin\RoleController;
use App\Controllers\Web\Admin\UserController;
use App\Controllers\Web\AuthController;
use App\Controllers\Web\Catalogs\CatalogController;
use App\Controllers\Web\DashboardController;
use App\Controllers\Web\Files\FileController;
use App\Controllers\Web\HomeController;
use App\Controllers\Web\Inventory\InventoryController;
use App\Controllers\Web\PasswordController;
use App\Controllers\Web\PreferenceController;
use App\Controllers\Web\ProfileController;
use App\Controllers\Web\Reports\ReportController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\NoCacheMiddleware;
use App\Middleware\PermissionMiddleware;
use App\Middleware\RequestIdMiddleware;
use App\Middleware\SessionMiddleware;

return static function (Router $router): void {
    $router->group('', static function (Router $router): void {
        $router->get('/', [HomeController::class, 'index'], [NoCacheMiddleware::class]);
        $router->get('/login', [AuthController::class, 'showLogin'], [NoCacheMiddleware::class, GuestMiddleware::class]);
        $router->post('/login', [AuthController::class, 'login'], [
            NoCacheMiddleware::class,
            GuestMiddleware::class,
            CsrfMiddleware::class,
        ]);
        $router->get('/olvide-password', [PasswordController::class, 'showForgot'], [NoCacheMiddleware::class, GuestMiddleware::class]);
        $router->post('/olvide-password', [PasswordController::class, 'requestReset'], [NoCacheMiddleware::class, GuestMiddleware::class, CsrfMiddleware::class]);
        $router->get('/restablecer-password', [PasswordController::class, 'showReset'], [NoCacheMiddleware::class]);
        $router->post('/restablecer-password', [PasswordController::class, 'reset'], [NoCacheMiddleware::class, CsrfMiddleware::class]);
        $router->get('/confirmar-cambio-password', [PasswordController::class, 'showChangeConfirmation'], [NoCacheMiddleware::class]);
        $router->post('/confirmar-cambio-password', [PasswordController::class, 'confirmChange'], [NoCacheMiddleware::class, CsrfMiddleware::class]);

        $router->group('', static function (Router $router): void {
            $router->get('/dashboard', [DashboardController::class, 'index'], [
                [PermissionMiddleware::class, ['permission' => 'dashboard.ver']],
            ]);
            $router->get('/reportes', [ReportController::class, 'index'], [
                [PermissionMiddleware::class, ['permission' => 'reportes.ver']],
            ]);
            $router->post('/logout', [AuthController::class, 'logout'], [CsrfMiddleware::class]);
            $router->get('/perfil', [ProfileController::class, 'show']);
            $router->get('/preferencias', [PreferenceController::class, 'index']);
            $router->put('/perfil', [ProfileController::class, 'update'], [CsrfMiddleware::class]);
            $router->put('/perfil/password', [ProfileController::class, 'changePassword'], [CsrfMiddleware::class]);
            $router->get('/diagnostico', [HomeController::class, 'diagnostic'], [
                [PermissionMiddleware::class, ['permission' => 'usuarios.administrar']],
            ]);

            // Las páginas de catálogo solo entregan el contenedor visual. Los
            // datos y mutaciones se atienden mediante los endpoints JSON.
            $router->get('/categorias', [CatalogController::class, 'categories'], [
                [PermissionMiddleware::class, ['permission' => 'categorias.ver']],
            ]);
            $router->get('/productos', [CatalogController::class, 'products'], [
                [PermissionMiddleware::class, ['permission' => 'productos.ver']],
            ]);
            $router->get('/almacenes', [CatalogController::class, 'warehouses'], [
                [PermissionMiddleware::class, ['permission' => 'almacenes.ver']],
            ]);


            $router->get('/existencias', [InventoryController::class, 'inventory'], [
                [PermissionMiddleware::class, ['permission' => 'existencias.ver']],
            ]);
            $router->get('/movimientos', [InventoryController::class, 'movements'], [
                [PermissionMiddleware::class, ['permission' => 'movimientos.ver']],
            ]);
            $router->get('/movimientos/nuevo', [InventoryController::class, 'createMovement'], [
                [PermissionMiddleware::class, ['permission' => 'movimientos.crear']],
            ]);
            $router->get('/kardex', [InventoryController::class, 'kardex'], [
                [PermissionMiddleware::class, ['permission' => 'kardex.ver']],
            ]);

            $router->get('/evidencias', [FileController::class, 'evidences'], [
                [PermissionMiddleware::class, ['permission' => 'evidencias.ver']],
            ]);
            $router->get('/archivos', [FileController::class, 'remoteFiles'], [
                [PermissionMiddleware::class, ['permission' => 'archivos.administrar']],
            ]);

            $router->group('/admin', static function (Router $router): void {
                $userPermission = [[PermissionMiddleware::class, ['permission' => 'usuarios.administrar']]];
                $rolePermission = [[PermissionMiddleware::class, ['permission' => 'roles.administrar']]];
                $permissionPermission = [[PermissionMiddleware::class, ['permission' => 'permisos.administrar']]];
                $auditPermission = [[PermissionMiddleware::class, ['permission' => 'bitacora.ver']]];

                $router->get('/usuarios', [UserController::class, 'index'], $userPermission);
                $router->get('/usuarios/crear', [UserController::class, 'create'], $userPermission);
                $router->post('/usuarios', [UserController::class, 'store'], [...$userPermission, CsrfMiddleware::class]);
                $router->get('/usuarios/{id}/editar', [UserController::class, 'edit'], $userPermission);
                $router->put('/usuarios/{id}', [UserController::class, 'update'], [...$userPermission, CsrfMiddleware::class]);
                $router->delete('/usuarios/{id}', [UserController::class, 'destroy'], [...$userPermission, CsrfMiddleware::class]);
                $router->post('/usuarios/{id}/activar', [UserController::class, 'activate'], [...$userPermission, CsrfMiddleware::class]);

                $router->get('/roles', [RoleController::class, 'index'], $rolePermission);
                $router->get('/roles/crear', [RoleController::class, 'create'], $rolePermission);
                $router->post('/roles', [RoleController::class, 'store'], [...$rolePermission, CsrfMiddleware::class]);
                $router->get('/roles/{id}/editar', [RoleController::class, 'edit'], $rolePermission);
                $router->put('/roles/{id}', [RoleController::class, 'update'], [...$rolePermission, CsrfMiddleware::class]);
                $router->delete('/roles/{id}', [RoleController::class, 'destroy'], [...$rolePermission, CsrfMiddleware::class]);
                $router->post('/roles/{id}/activar', [RoleController::class, 'activate'], [...$rolePermission, CsrfMiddleware::class]);

                $router->get('/permisos', [PermissionController::class, 'index'], $permissionPermission);
                $router->get('/permisos/crear', [PermissionController::class, 'create'], $permissionPermission);
                $router->post('/permisos', [PermissionController::class, 'store'], [...$permissionPermission, CsrfMiddleware::class]);
                $router->get('/permisos/{id}/editar', [PermissionController::class, 'edit'], $permissionPermission);
                $router->put('/permisos/{id}', [PermissionController::class, 'update'], [...$permissionPermission, CsrfMiddleware::class]);
                $router->delete('/permisos/{id}', [PermissionController::class, 'destroy'], [...$permissionPermission, CsrfMiddleware::class]);
                $router->post('/permisos/{id}/activar', [PermissionController::class, 'activate'], [...$permissionPermission, CsrfMiddleware::class]);

                $router->get('/bitacora', [AuditController::class, 'index'], $auditPermission);
            });
        }, [NoCacheMiddleware::class, AuthMiddleware::class]);
    }, [RequestIdMiddleware::class, SessionMiddleware::class]);
};
