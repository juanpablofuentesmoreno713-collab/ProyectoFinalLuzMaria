<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\SessionManager;
use App\Exceptions\UnauthorizedException;
use App\Helpers\Url;
use App\Services\AuthService;

final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly SessionManager $session,
        private readonly Url $url
    ) {
    }

    public function process(Request $request, callable $next): Response
    {
        $user = $this->authService->currentUser(true);

        if ($user !== null) {
            $request->setAttribute('auth_user', $user);

            return $next($request);
        }

        if ($request->expectsJson()) {
            throw new UnauthorizedException();
        }

        if ($request->method() === 'GET') {
            $intended = $request->path();
            $query = http_build_query($request->query());

            if ($query !== '') {
                $intended .= '?' . $query;
            }

            if ($this->url->isSafeInternal($intended)) {
                $this->session->put('auth.intended', $intended);
            }
        }

        if (!$this->session->has('error')) {
            $this->session->flash('error', 'Debes iniciar sesión para acceder a esa página.');
        }

        return Response::redirect($this->url->to('/login'));
    }
}
