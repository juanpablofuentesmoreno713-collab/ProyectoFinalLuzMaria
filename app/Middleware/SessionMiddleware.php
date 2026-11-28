<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\SessionManager;

final class SessionMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly SessionManager $session)
    {
    }

    public function process(Request $request, callable $next): Response
    {
        $this->session->start();
        $request->setAttribute('session_expired', $this->session->expired());

        return $next($request);
    }
}
