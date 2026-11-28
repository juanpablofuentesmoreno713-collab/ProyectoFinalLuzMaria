<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Helpers\Url;
use App\Services\AuthService;

final class GuestMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly Url $url
    ) {
    }

    public function process(Request $request, callable $next): Response
    {
        $user = $this->authService->currentUser(true);

        if ($user === null) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return Response::json([
                'success' => false,
                'message' => 'Ya existe una sesión autenticada.',
                'data' => ['user' => $user],
                'errors' => ['code' => 'already_authenticated'],
            ], 409);
        }

        return Response::redirect($this->url->to('/dashboard'));
    }
}
