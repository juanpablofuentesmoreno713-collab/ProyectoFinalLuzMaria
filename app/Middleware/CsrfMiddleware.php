<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\SessionManager;
use App\Exceptions\HttpException;
use App\Security\CsrfTokenManager;
use App\Services\AuditService;

final class CsrfMiddleware implements MiddlewareInterface
{
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    public function __construct(
        private readonly CsrfTokenManager $csrf,
        private readonly SessionManager $session,
        private readonly AuditService $auditService
    ) {
    }

    public function process(Request $request, callable $next): Response
    {
        if (in_array($request->method(), self::SAFE_METHODS, true)) {
            return $next($request);
        }

        if (!$this->csrf->validateRequest($request)) {
            $this->auditService->record(
                $this->session->userId(),
                'seguridad',
                'csrf_invalido',
                'ruta',
                $request->path(),
                'Se rechazó una solicitud con token CSRF ausente o inválido.',
                ['method' => $request->method()],
                $request
            );

            throw new HttpException(
                403,
                'La solicitud no pudo validarse. Actualiza la página e inténtalo nuevamente.',
                ['code' => 'csrf_invalid']
            );
        }

        return $next($request);
    }
}
