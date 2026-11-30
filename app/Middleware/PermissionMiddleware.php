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
        $permissions = array_values(array_filter(array_map(
            static fn (string $permission): string => trim($permission),
            explode('|', $this->permission)
        )));
        $authorized = false;

        if ($user !== null) {
            foreach ($permissions as $permission) {
                if ($this->authService->check($permission)) {
                    $authorized = true;
                    break;
                }
            }
        }

        if ($authorized) {
            return $next($request);
        }

        $this->auditService->record(
            isset($user['id']) ? (int) $user['id'] : null,
            'autorizacion',
            'acceso_denegado',
            'ruta',
            $request->path(),
            'Se denegó el acceso por falta de permiso.',
            ['required_permissions_any' => $permissions, 'method' => $request->method()],
            $request
        );

        throw new ForbiddenException();
    }
}
