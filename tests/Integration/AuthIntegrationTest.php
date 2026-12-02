<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Response;
use App\Core\SessionManager;
use App\Exceptions\ForbiddenException;
use App\Middleware\PermissionMiddleware;
use App\Services\AuthService;
use Tests\Support\DatabaseTestCase;
use Tests\Support\FixtureFactory;

final class AuthIntegrationTest extends DatabaseTestCase
{
    public function testValidLoginCreatesAuthenticatedSessionAndLoadsPermissions(): void
    {
        $user = $this->fixtures->user('Administrador');
        /** @var AuthService $service */
        $service = $this->service(AuthService::class);
        /** @var SessionManager $session */
        $session = $this->container->get(SessionManager::class);

        $result = $service->attempt($user['email'], $user['password'], FixtureFactory::request('POST', '/login'));

        self::assertTrue($result->success);
        self::assertTrue($session->isAuthenticated());
        self::assertSame($user['id'], $session->userId());
        self::assertContains('dashboard.ver', $result->user['permissions'] ?? []);
        self::assertNotEmpty($this->pdo->query(
            "SELECT ultimo_acceso_at FROM usuarios WHERE id = {$user['id']}"
        )->fetchColumn());
    }

    public function testInvalidLoginUsesGenericMessageAndRecordsFailure(): void
    {
        $user = $this->fixtures->user('Operador');
        /** @var AuthService $service */
        $service = $this->service(AuthService::class);

        $result = $service->attempt($user['email'], 'Incorrecta#2026', FixtureFactory::request('POST', '/login'));

        self::assertFalse($result->success);
        self::assertSame('El correo o la contraseña no son válidos.', $result->message);
        self::assertSame(1, (int) $this->pdo->query('SELECT COUNT(*) FROM intentos_login WHERE exitoso = 0')->fetchColumn());
    }

    public function testReadOnlyRoleDoesNotReceiveAdministrativePermission(): void
    {
        $user = $this->fixtures->user('Usuario de consulta');
        /** @var AuthService $service */
        $service = $this->service(AuthService::class);
        $result = $service->attempt($user['email'], $user['password'], FixtureFactory::request('POST', '/login'));

        self::assertTrue($result->success);
        self::assertFalse($service->check('usuarios.administrar'));
        self::assertTrue($service->check('productos.ver'));
    }

    public function testAuthenticatedUserWithoutPermissionIsRejectedByMiddleware(): void
    {
        $user = $this->fixtures->user('Usuario de consulta');
        /** @var AuthService $service */
        $service = $this->service(AuthService::class);
        $result = $service->attempt($user['email'], $user['password'], FixtureFactory::request('POST', '/login'));
        self::assertTrue($result->success);

        /** @var PermissionMiddleware $middleware */
        $middleware = $this->container->make(PermissionMiddleware::class, [
            'permission' => 'usuarios.administrar',
        ]);
        $request = FixtureFactory::request('GET', '/admin/usuarios');

        try {
            $middleware->process($request, static fn (): Response => Response::html('No debe ejecutarse'));
            self::fail('El Middleware debió impedir el acceso sin permiso.');
        } catch (ForbiddenException) {
            self::assertSame(1, (int) $this->pdo->query(
                "SELECT COUNT(*) FROM bitacora WHERE usuario_id = {$user['id']} AND accion = 'acceso_denegado'"
            )->fetchColumn());
        }
    }

    public function testLogoutDestroysAuthenticatedSession(): void
    {
        $user = $this->fixtures->user();
        /** @var AuthService $service */
        $service = $this->service(AuthService::class);
        /** @var SessionManager $session */
        $session = $this->container->get(SessionManager::class);
        $service->attempt($user['email'], $user['password'], FixtureFactory::request('POST', '/login'));

        $service->logout(FixtureFactory::request('POST', '/logout'));

        self::assertFalse($session->isAuthenticated());
        self::assertNull($session->userId());
    }
}
