<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Container;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;

$basePath = dirname(__DIR__);

if (!is_file($basePath . '/vendor/autoload.php')) {
    fwrite(STDERR, "Falta vendor/autoload.php. Ejecuta composer install.\n");
    exit(1);
}

/** @var Application $application */
$application = require $basePath . '/bootstrap/app.php';
$tests = 0;
$failures = 0;

function expect(bool $condition, string $description): void
{
    global $tests, $failures;
    $tests++;

    if ($condition) {
        fwrite(STDOUT, "[OK] {$description}\n");
        return;
    }

    $failures++;
    fwrite(STDERR, "[FAIL] {$description}\n");
}

$home = $application->handle(Request::create('GET', '/'));
expect($home->status() === 200, 'GET / devuelve 200');
expect(str_contains($home->body(), 'SIGIMO está enrutando solicitudes'), 'La vista base se renderiza');
expect(isset($home->headers()['X-Request-Id']), 'El middleware agrega X-Request-Id');

$missing = $application->handle(Request::create('GET', '/ruta-inexistente'));
expect($missing->status() === 404, 'Una ruta inexistente devuelve 404');

$invalidMethod = $application->handle(Request::create('POST', '/'));
expect($invalidMethod->status() === 405, 'Un método no permitido devuelve 405');
expect(($invalidMethod->headers()['Allow'] ?? '') === 'GET', 'La respuesta 405 incluye Allow');

$health = $application->handle(Request::create('GET', '/api/health', headers: ['Accept' => 'application/json']));
expect(in_array($health->status(), [200, 503], true), 'GET /api/health responde 200 o 503 según MySQL');
$healthPayload = json_decode($health->body(), true);
expect(is_array($healthPayload) && array_key_exists('success', $healthPayload), 'El contrato JSON contiene success');
expect(is_array($healthPayload) && array_key_exists('message', $healthPayload), 'El contrato JSON contiene message');
expect(is_array($healthPayload) && array_key_exists('data', $healthPayload), 'El contrato JSON contiene data');
expect(is_array($healthPayload) && array_key_exists('errors', $healthPayload), 'El contrato JSON contiene errors');

// Prueba aislada de parámetros y métodos del Router.
$router = new Router(new Container());
$router->get('/recurso/{id}', static fn (Request $request): Response => Response::json([
    'id' => $request->route('id'),
]));

foreach (['POST', 'PUT', 'DELETE'] as $method) {
    $router->add([$method], '/metodos', static fn (Request $request): Response => Response::json([
        'method' => $request->method(),
    ]));
}

$parameterResponse = $router->dispatch(Request::create('GET', '/recurso/42'));
expect(str_contains($parameterResponse->body(), '"id":"42"'), 'El Router extrae parámetros dinámicos');

foreach (['POST', 'PUT', 'DELETE'] as $method) {
    $response = $router->dispatch(Request::create($method, '/metodos'));
    expect($response->status() === 200, "El Router admite {$method}");
}

fwrite(STDOUT, str_repeat('-', 60) . PHP_EOL);
printf("Pruebas: %d | Fallos: %d\n", $tests, $failures);

exit($failures === 0 ? 0 : 1);
