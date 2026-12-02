<?php

declare(strict_types=1);

namespace Tests\Functional;

use App\Core\Request;
use PHPUnit\Framework\TestCase;
use Tests\Support\ApplicationFactory;
use Tests\Support\TestApplicationContext;

final class DeploymentRuntimeTest extends TestCase
{
    private TestApplicationContext $context;
    private string $maintenanceFile;

    protected function setUp(): void
    {
        $this->maintenanceFile = SIGIMO_BASE_PATH . '/storage/maintenance.flag';
        @unlink($this->maintenanceFile);
        $this->context = ApplicationFactory::create();
    }

    protected function tearDown(): void
    {
        @unlink($this->maintenanceFile);
    }

    public function testHealthEndpointHidesTechnicalDetailsByDefault(): void
    {
        $response = $this->context->application->handle(Request::create(
            'GET',
            '/api/health',
            headers: ['Accept' => 'application/json']
        ));
        $payload = json_decode($response->body(), true, flags: JSON_THROW_ON_ERROR);
        $application = $payload['data']['application'] ?? [];

        self::assertContains($response->status(), [200, 503]);
        self::assertSame('operational', $application['status'] ?? null);
        self::assertArrayNotHasKey('php', $application);
        self::assertArrayNotHasKey('environment', $application);
        self::assertArrayNotHasKey('version', $application);
    }

    public function testMaintenanceModeReturnsHtml503(): void
    {
        file_put_contents($this->maintenanceFile, json_encode([
            'message' => 'Mantenimiento de prueba',
            'started_at' => '2026-11-27T12:00:00-06:00',
        ], JSON_THROW_ON_ERROR));

        $response = $this->context->application->handle(Request::create('GET', '/login'));

        self::assertSame(503, $response->status());
        self::assertSame('300', $response->headers()['Retry-After'] ?? null);
        self::assertStringContainsString('Mantenimiento de prueba', $response->body());
        self::assertStringContainsString('noindex', $response->headers()['X-Robots-Tag'] ?? '');
    }

    public function testMaintenanceModeReturnsUniformJson503(): void
    {
        file_put_contents($this->maintenanceFile, json_encode([
            'message' => 'Mantenimiento de API',
            'started_at' => null,
        ], JSON_THROW_ON_ERROR));

        $response = $this->context->application->handle(Request::create(
            'GET',
            '/api/health',
            headers: ['Accept' => 'application/json']
        ));
        $payload = json_decode($response->body(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame(503, $response->status());
        self::assertFalse($payload['success']);
        self::assertTrue($payload['data']['maintenance'] ?? false);
        self::assertSame('maintenance_mode', $payload['errors']['code'] ?? null);
    }
}
