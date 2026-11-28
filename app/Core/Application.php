<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\HttpException;
use App\Helpers\Logger;
use Throwable;

/**
 * Orquesta el ciclo solicitud-respuesta y centraliza el manejo de errores.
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
            $response = $this->renderHttpException($request, $exception);
        } catch (Throwable $exception) {
            $request = Request::create(
                (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
                (string) ($_SERVER['REQUEST_URI'] ?? '/'),
                basePath: (string) $this->config->get('app.base_path', '')
            );
            $response = $this->renderServerError($request, $exception, 'capture-failure');
        }

        $response->send();
    }

    public function handle(Request $request): Response
    {
        try {
            return $this->router->dispatch($request);
        } catch (HttpException $exception) {
            return $this->renderHttpException($request, $exception);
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

            return $this->renderServerError($request, $exception, $requestId);
        }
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
}
