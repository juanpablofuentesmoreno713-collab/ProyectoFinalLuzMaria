<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\HttpException;
use App\Helpers\Logger;
use Throwable;

/**
 * Orquesta el ciclo solicitud-respuesta, los errores y encabezados defensivos.
 */
final class Application
{
    public function __construct(
        private readonly string $basePath,
        private readonly Config $config,
        private readonly Container $container,
        private readonly Router $router,
        private readonly View $view,
        private readonly Logger $logger
    ) {
    }

    public function run(): void
    {
        try {
            $request = Request::capture((string) $this->config->get('app.base_path', ''));
            $response = $this->handle($request);
        } catch (HttpException $exception) {
            $request = Request::create(
                (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
                (string) ($_SERVER['REQUEST_URI'] ?? '/'),
                headers: ['Accept' => (string) ($_SERVER['HTTP_ACCEPT'] ?? '')],
                basePath: (string) $this->config->get('app.base_path', '')
            );
            $response = $this->withSecurityHeaders($this->renderHttpException($request, $exception));
        } catch (Throwable $exception) {
            $request = Request::create(
                (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
                (string) ($_SERVER['REQUEST_URI'] ?? '/'),
                basePath: (string) $this->config->get('app.base_path', '')
            );
            $response = $this->withSecurityHeaders(
                $this->renderServerError($request, $exception, 'capture-failure')
            );
        }

        if (function_exists('header_remove')) {
            header_remove('X-Powered-By');
        }

        $response->send();
    }

    public function handle(Request $request): Response
    {
        $maintenance = $this->maintenanceState();

        if ($maintenance !== null) {
            return $this->withSecurityHeaders($this->renderMaintenance($request, $maintenance));
        }

        try {
            $response = $this->router->dispatch($request);
        } catch (HttpException $exception) {
            $response = $this->renderHttpException($request, $exception);
        } catch (Throwable $exception) {
            $requestId = (string) $request->attribute('request_id', 'unassigned');

            $this->logger->error('Excepción no controlada durante la solicitud.', [
                'request_id' => $requestId,
                'method' => $request->method(),
                'path' => $request->path(),
                'ip' => $request->ip(),
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
            ]);

            $response = $this->renderServerError($request, $exception, $requestId);
        }

        return $this->withSecurityHeaders($response);
    }

    public function container(): Container
    {
        return $this->container;
    }

    public function router(): Router
    {
        return $this->router;
    }

    public function basePath(string $path = ''): string
    {
        return $this->basePath . ($path === '' ? '' : DIRECTORY_SEPARATOR . ltrim($path, '/\\'));
    }

    /** @return array{message: string, started_at: string|null}|null */
    private function maintenanceState(): ?array
    {
        $configured = trim((string) $this->config->get('app.maintenance_file', 'storage/maintenance.flag'));

        if ($configured === '') {
            return null;
        }

        $file = $configured;
        if (!str_starts_with($file, '/') && !preg_match('/^[A-Za-z]:[\\\\\/]/', $file)) {
            $file = $this->basePath($file);
        }

        if (!is_file($file)) {
            return null;
        }

        $message = 'SIGIMO se encuentra temporalmente en mantenimiento. Intenta nuevamente más tarde.';
        $startedAt = null;
        $raw = @file_get_contents($file);

        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $candidate = trim((string) ($decoded['message'] ?? ''));
                if ($candidate !== '') {
                    $message = function_exists('mb_substr')
                        ? mb_substr($candidate, 0, 240)
                        : substr($candidate, 0, 240);
                }
                $startedAtValue = trim((string) ($decoded['started_at'] ?? ''));
                $startedAt = $startedAtValue !== '' ? $startedAtValue : null;
            }
        }

        return ['message' => $message, 'started_at' => $startedAt];
    }

    /** @param array{message: string, started_at: string|null} $maintenance */
    private function renderMaintenance(Request $request, array $maintenance): Response
    {
        $retryAfter = max(60, (int) $this->config->get('app.maintenance_retry_after', 300));
        $headers = [
            'Retry-After' => (string) $retryAfter,
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'Pragma' => 'no-cache',
            'X-Robots-Tag' => 'noindex, nofollow',
        ];

        if ($request->expectsJson()) {
            return Response::json([
                'success' => false,
                'message' => $maintenance['message'],
                'data' => [
                    'maintenance' => true,
                    'retry_after' => $retryAfter,
                    'started_at' => $maintenance['started_at'],
                ],
                'errors' => ['code' => 'maintenance_mode'],
            ], 503, $headers);
        }

        return Response::html($this->view->render('errors/503', [
            'pageTitle' => 'Mantenimiento',
            'status' => 503,
            'message' => $maintenance['message'],
            'retryAfter' => $retryAfter,
            'startedAt' => $maintenance['started_at'],
        ]), 503, $headers);
    }

    private function renderHttpException(Request $request, HttpException $exception): Response
    {
        $status = $exception->status();

        if ($request->expectsJson()) {
            return Response::json([
                'success' => false,
                'message' => $exception->getMessage(),
                'data' => null,
                'errors' => $exception->errors(),
            ], $status, $exception->headers());
        }

        $viewName = is_file($this->basePath("resources/views/errors/{$status}.php"))
            ? "errors/{$status}"
            : 'errors/generic';

        return Response::html($this->view->render($viewName, [
            'pageTitle' => "Error {$status}",
            'status' => $status,
            'message' => $exception->getMessage(),
            'errors' => $exception->errors(),
        ]), $status, $exception->headers());
    }

    private function renderServerError(Request $request, Throwable $exception, string $requestId): Response
    {
        $debug = (bool) $this->config->get('app.debug', false);
        $message = $debug
            ? $exception->getMessage()
            : 'Ocurrió un error interno. Consulta el registro del servidor con el identificador indicado.';

        if ($request->expectsJson()) {
            return Response::json([
                'success' => false,
                'message' => $message,
                'data' => ['request_id' => $requestId],
                'errors' => $debug ? [
                    'exception' => $exception::class,
                    'file' => $exception->getFile(),
                    'line' => $exception->getLine(),
                ] : [],
            ], 500);
        }

        return Response::html($this->view->render('errors/500', [
            'pageTitle' => 'Error 500',
            'status' => 500,
            'message' => $message,
            'requestId' => $requestId,
            'debug' => $debug,
            'exception' => $exception,
        ]), 500);
    }

    private function withSecurityHeaders(Response $response): Response
    {
        $response = $response
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('X-Frame-Options', 'DENY')
            ->withHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->withHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->withHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->withHeader('X-Permitted-Cross-Domain-Policies', 'none');

        // Las respuestas de error de autenticación, autorización, validación y
        // servidor pueden contener contexto sensible y no deben almacenarse.
        if ($response->status() >= 400) {
            $response = $response
                ->withHeader('Cache-Control', 'no-store, no-cache, must-revalidate, private')
                ->withHeader('Pragma', 'no-cache')
                ->withHeader('Expires', '0');
        }

        $csp = trim((string) $this->config->get('security.content_security_policy', ''));

        if ($csp !== '') {
            $response = $response->withHeader('Content-Security-Policy', $csp);
        }

        $appUrl = strtolower((string) $this->config->get('app.url', ''));

        if ((bool) $this->config->get('security.hsts_enabled', false)
            && str_starts_with($appUrl, 'https://')) {
            $response = $response->withHeader(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains'
            );
        }

        return $response;
    }
}
