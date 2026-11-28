<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Exceptions\ForbiddenException;
use App\Services\AuditService;
use App\Services\AuthService;

final class PermissionMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly AuditService $auditService,
        private readonly string $permission
    ) {
    }

    public function process(Request $request, callable $next): Response
    {
        $user = $this->authService->currentUser();

        if ($user !== null && $this->authService->check($this->permission)) {
            return $next($request);
        }

        $this->auditService->record(
            isset($user['id']) ? (int) $user['id'] : null,
            'autorizacion',
            'acceso_denegado',
            'ruta',
            $request->path(),
            'Se denegó el acceso por falta de permiso.',
            ['required_permission' => $this->permission, 'method' => $request->method()],
            $request
        );

        throw new ForbiddenException();
    }
}
