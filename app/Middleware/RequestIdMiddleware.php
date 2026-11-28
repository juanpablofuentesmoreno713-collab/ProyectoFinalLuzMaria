<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;

/**
 * Asigna un identificador correlacionable a cada solicitud.
 */
final class RequestIdMiddleware implements MiddlewareInterface
{
    public function process(Request $request, callable $next): Response
    {
        $requestId = trim((string) $request->header('x-request-id', ''));

        if ($requestId === '' || !preg_match('/^[A-Za-z0-9._-]{8,80}$/', $requestId)) {
            $requestId = bin2hex(random_bytes(16));
        }

        $request->setAttribute('request_id', $requestId);
        $response = $next($request);

        return $response->withHeader('X-Request-Id', $requestId);
    }
}
