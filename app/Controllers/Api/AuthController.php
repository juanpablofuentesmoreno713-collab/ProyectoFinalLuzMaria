<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Request;
use App\Core\Response;
use App\Exceptions\UnauthorizedException;
use App\Security\CsrfTokenManager;
use App\Services\AuthService;

final class AuthController
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly CsrfTokenManager $csrf
    ) {
    }

    public function csrf(Request $request): Response
    {
        return Response::json([
            'success' => true,
            'message' => 'Token CSRF disponible.',
            'data' => ['csrf_token' => $this->csrf->token()],
            'errors' => [],
        ]);
    }

    public function login(Request $request): Response
    {
        $result = $this->authService->attempt(
            (string) $request->input('email', ''),
            (string) $request->input('password', ''),
            $request
        );

        if (!$result->success) {
            $status = $result->retryAfterSeconds > 0 ? 429 : 401;
            $headers = $result->retryAfterSeconds > 0
                ? ['Retry-After' => (string) $result->retryAfterSeconds]
                : [];

            return Response::json([
                'success' => false,
                'message' => $result->message,
                'data' => null,
                'errors' => ['code' => $status === 429 ? 'login_throttled' : 'invalid_credentials'],
            ], $status, $headers);
        }

        return Response::json([
            'success' => true,
            'message' => $result->message,
            'data' => ['user' => $result->user, 'csrf_token' => $this->csrf->token()],
            'errors' => [],
        ]);
    }

    public function me(Request $request): Response
    {
        $user = $this->authService->currentUser();

        if ($user === null) {
            throw new UnauthorizedException();
        }

        return Response::json([
            'success' => true,
            'message' => 'Sesión autenticada.',
            'data' => ['user' => $user],
            'errors' => [],
        ]);
    }

    public function logout(Request $request): Response
    {
        $this->authService->logout($request);

        return Response::json([
            'success' => true,
            'message' => 'Sesión cerrada correctamente.',
            'data' => ['csrf_token' => $this->csrf->token()],
            'errors' => [],
        ]);
    }
}
