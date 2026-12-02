<?php

declare(strict_types=1);

namespace Tests\Functional;

use App\Core\Request;
use PHPUnit\Framework\TestCase;
use Tests\Support\ApplicationFactory;
use Tests\Support\TestApplicationContext;

final class ApplicationSecurityTest extends TestCase
{
    private TestApplicationContext $context;

    protected function setUp(): void
    {
        $this->context = ApplicationFactory::create();
    }

    public function testLoginPageIsAvailableWithDefensiveHeaders(): void
    {
        $response = $this->context->application->handle(Request::create('GET', '/login'));

        self::assertSame(200, $response->status());
        self::assertStringContainsString('Iniciar sesión', $response->body());
        self::assertSame('nosniff', $response->headers()['X-Content-Type-Options'] ?? null);
        self::assertSame('DENY', $response->headers()['X-Frame-Options'] ?? null);
        self::assertArrayHasKey('Content-Security-Policy', $response->headers());
        self::assertStringContainsString('no-store', $response->headers()['Cache-Control'] ?? '');
    }

    public function testPrivateWebRouteRedirectsAnonymousUserToLogin(): void
    {
        $response = $this->context->application->handle(Request::create('GET', '/dashboard'));

        self::assertSame(302, $response->status());
        self::assertSame('/login', $response->headers()['Location'] ?? null);
        self::assertSame('/dashboard', $this->context->session->get('auth.intended'));
    }

    public function testPrivateApiRouteReturnsUniformUnauthorizedJson(): void
    {
        $response = $this->context->application->handle(Request::create(
            'GET',
            '/api/auth/me',
            headers: ['Accept' => 'application/json']
        ));
        $payload = json_decode($response->body(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame(401, $response->status());
        self::assertFalse($payload['success']);
        self::assertArrayHasKey('message', $payload);
        self::assertArrayHasKey('data', $payload);
        self::assertArrayHasKey('errors', $payload);
        self::assertStringContainsString('no-store', $response->headers()['Cache-Control'] ?? '');
    }

    public function testCsrfEndpointReturnsAReusableSessionToken(): void
    {
        $first = $this->context->application->handle(Request::create('GET', '/api/csrf'));
        $second = $this->context->application->handle(Request::create('GET', '/api/csrf'));
        $firstPayload = json_decode($first->body(), true, flags: JSON_THROW_ON_ERROR);
        $secondPayload = json_decode($second->body(), true, flags: JSON_THROW_ON_ERROR);
        $token = (string) ($firstPayload['data']['csrf_token'] ?? '');

        self::assertSame(200, $first->status());
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $token);
        self::assertSame($token, $secondPayload['data']['csrf_token'] ?? null);
    }

    public function testMutablePublicRouteRejectsMissingCsrfToken(): void
    {
        $response = $this->context->application->handle(Request::create(
            'POST',
            '/api/auth/login',
            body: ['email' => 'persona@example.test', 'password' => 'C0ntrasena#Segura'],
            headers: ['Accept' => 'application/json']
        ));
        $payload = json_decode($response->body(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame(403, $response->status());
        self::assertFalse($payload['success']);
        self::assertSame('csrf_invalid', $payload['errors']['code'] ?? null);
    }

    public function testUnknownApiRouteReturnsJson404(): void
    {
        $response = $this->context->application->handle(Request::create(
            'GET',
            '/api/no-existe',
            headers: ['Accept' => 'application/json']
        ));
        $payload = json_decode($response->body(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame(404, $response->status());
        self::assertFalse($payload['success']);
    }

    public function testUnsupportedMethodReturns405AndAllowHeader(): void
    {
        $response = $this->context->application->handle(Request::create(
            'DELETE',
            '/api/csrf',
            headers: ['Accept' => 'application/json']
        ));

        self::assertSame(405, $response->status());
        self::assertSame('GET', $response->headers()['Allow'] ?? null);
    }

    public function testRequestIdMiddlewareAddsHeader(): void
    {
        $response = $this->context->application->handle(Request::create('GET', '/login'));
        $requestId = $response->headers()['X-Request-Id'] ?? '';

        self::assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $requestId);
    }
}
