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

function smokeExpect(bool $condition, string $description): void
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

$root = $application->handle(Request::create('GET', '/'));
smokeExpect($root->status() === 302, 'GET / redirige al flujo de autenticación');
smokeExpect(($root->headers()['Location'] ?? '') === '/login', 'La raíz redirige a /login sin sesión');
smokeExpect(isset($root->headers()['X-Request-Id']), 'El middleware agrega X-Request-Id');
smokeExpect(str_contains((string) ($root->headers()['Cache-Control'] ?? ''), 'no-store'), 'La redirección de autenticación no se almacena en caché');

$login = $application->handle(Request::create('GET', '/login'));
smokeExpect($login->status() === 200, 'GET /login devuelve 200');
smokeExpect(str_contains($login->body(), 'Iniciar sesión'), 'La pantalla de acceso se renderiza');
smokeExpect(str_contains($login->body(), 'name="_token"'), 'El formulario contiene token CSRF');
smokeExpect(str_contains((string) ($login->headers()['Cache-Control'] ?? ''), 'no-store'), 'La pantalla de acceso no se almacena en caché');
smokeExpect(str_contains($login->body(), '/olvide-password'), 'El login enlaza el flujo de recuperación de contraseña');
smokeExpect(str_contains($login->body(), 'data-theme-preference="auto"'), 'El layout público incluye la preferencia de tema');

$forgot = $application->handle(Request::create('GET', '/olvide-password'));
smokeExpect($forgot->status() === 200, 'GET /olvide-password devuelve 200');
smokeExpect(str_contains($forgot->body(), 'la respuesta será la misma'), 'La recuperación explica su respuesta no enumerativa');

$resetInvalid = $application->handle(Request::create('GET', '/restablecer-password?token=invalido'));
smokeExpect($resetInvalid->status() === 200, 'Un enlace de recuperación inválido se presenta de forma controlada');
smokeExpect(str_contains($resetInvalid->body(), 'Solicitar otro enlace'), 'La vista inválida permite solicitar un nuevo enlace');

$changeInvalid = $application->handle(Request::create('GET', '/confirmar-cambio-password?token=invalido'));
smokeExpect($changeInvalid->status() === 200, 'Un enlace de confirmación inválido se presenta de forma controlada');

$forgotWithoutCsrf = $application->handle(Request::create(
    'POST',
    '/api/auth/password/forgot',
    body: ['email' => 'persona@example.test'],
    headers: ['Accept' => 'application/json']
));
smokeExpect($forgotWithoutCsrf->status() === 403, 'La solicitud de recuperación por API exige CSRF');

$preferencePage = $application->handle(Request::create('GET', '/preferencias'));
smokeExpect($preferencePage->status() === 302, 'La página de preferencias redirige sin autenticación');

$preferenceApi = $application->handle(Request::create(
    'GET',
    '/api/preferencias',
    headers: ['Accept' => 'application/json']
));
smokeExpect($preferenceApi->status() === 401, 'La API de preferencias devuelve 401 sin sesión');

$catalogPage = $application->handle(Request::create('GET', '/productos'));
smokeExpect($catalogPage->status() === 302, 'Una página de catálogo redirige sin autenticación');
smokeExpect(($catalogPage->headers()['Location'] ?? '') === '/login', 'La página de catálogo redirige a /login');

$catalogApi = $application->handle(Request::create(
    'GET',
    '/api/productos',
    headers: ['Accept' => 'application/json']
));
$catalogApiPayload = json_decode($catalogApi->body(), true);
smokeExpect($catalogApi->status() === 401, 'La API de catálogos devuelve 401 sin sesión');
smokeExpect(($catalogApiPayload['success'] ?? null) === false, 'El 401 de catálogos conserva el contrato JSON');

$inventoryPage = $application->handle(Request::create('GET', '/existencias'));
smokeExpect($inventoryPage->status() === 302, 'La página de existencias redirige sin autenticación');
smokeExpect(($inventoryPage->headers()['Location'] ?? '') === '/login', 'Existencias redirige a /login');

$movementPage = $application->handle(Request::create('GET', '/movimientos'));
smokeExpect($movementPage->status() === 302, 'La página de movimientos redirige sin autenticación');
smokeExpect(($movementPage->headers()['Location'] ?? '') === '/login', 'Movimientos redirige a /login');

$inventoryApi = $application->handle(Request::create(
    'GET',
    '/api/existencias',
    headers: ['Accept' => 'application/json']
));
$inventoryApiPayload = json_decode($inventoryApi->body(), true);
smokeExpect($inventoryApi->status() === 401, 'La API de existencias devuelve 401 sin sesión');
smokeExpect(($inventoryApiPayload['success'] ?? null) === false, 'El 401 de existencias conserva el contrato JSON');

$movementApi = $application->handle(Request::create(
    'GET',
    '/api/movimientos',
    headers: ['Accept' => 'application/json']
));
$movementApiPayload = json_decode($movementApi->body(), true);
smokeExpect($movementApi->status() === 401, 'La API de movimientos devuelve 401 sin sesión');
smokeExpect(($movementApiPayload['success'] ?? null) === false, 'El 401 de movimientos conserva el contrato JSON');

$kardexApi = $application->handle(Request::create(
    'GET',
    '/api/kardex',
    headers: ['Accept' => 'application/json']
));
smokeExpect($kardexApi->status() === 401, 'La API de Kardex devuelve 401 sin sesión');

$evidencePage = $application->handle(Request::create('GET', '/evidencias'));
smokeExpect($evidencePage->status() === 302, 'La página de evidencias redirige sin autenticación');
smokeExpect(($evidencePage->headers()['Location'] ?? '') === '/login', 'Evidencias redirige a /login');

$remoteFilesPage = $application->handle(Request::create('GET', '/archivos'));
smokeExpect($remoteFilesPage->status() === 302, 'El administrador remoto redirige sin autenticación');

$evidenceApi = $application->handle(Request::create(
    'GET',
    '/api/evidencias',
    headers: ['Accept' => 'application/json']
));
$evidenceApiPayload = json_decode($evidenceApi->body(), true);
smokeExpect($evidenceApi->status() === 401, 'La API de evidencias devuelve 401 sin sesión');
smokeExpect(($evidenceApiPayload['success'] ?? null) === false, 'El 401 de evidencias conserva el contrato JSON');

$evidenceUpload = $application->handle(Request::create(
    'POST',
    '/api/movimientos/1/evidencias',
    headers: ['Accept' => 'application/json']
));
smokeExpect($evidenceUpload->status() === 401, 'La carga de evidencias exige autenticación antes de procesar archivos');

$remoteFilesApi = $application->handle(Request::create(
    'GET',
    '/api/archivos',
    headers: ['Accept' => 'application/json']
));
smokeExpect($remoteFilesApi->status() === 401, 'La API de archivos remotos devuelve 401 sin sesión');

$reportsPage = $application->handle(Request::create('GET', '/reportes'));
smokeExpect($reportsPage->status() === 302, 'La página de informes redirige sin autenticación');
smokeExpect(($reportsPage->headers()['Location'] ?? '') === '/login', 'Informes redirige a /login');

$dashboardApi = $application->handle(Request::create(
    'GET',
    '/api/dashboard',
    headers: ['Accept' => 'application/json']
));
smokeExpect($dashboardApi->status() === 401, 'La API del Dashboard devuelve 401 sin sesión');

$reportOptionsApi = $application->handle(Request::create(
    'GET',
    '/api/reportes/opciones',
    headers: ['Accept' => 'application/json']
));
smokeExpect($reportOptionsApi->status() === 401, 'Las opciones de informes exigen autenticación');

$reportApi = $application->handle(Request::create(
    'GET',
    '/api/reportes/inventario-general',
    headers: ['Accept' => 'application/json']
));
$reportApiPayload = json_decode($reportApi->body(), true);
smokeExpect($reportApi->status() === 401, 'La consulta de informes devuelve 401 sin sesión');
smokeExpect(($reportApiPayload['success'] ?? null) === false, 'El 401 de informes conserva el contrato JSON');

$reportExportApi = $application->handle(Request::create(
    'GET',
    '/api/reportes/inventario-general/exportar?format=csv',
    headers: ['Accept' => 'application/json']
));
smokeExpect($reportExportApi->status() === 401, 'La exportación exige autenticación y permiso');

$movementMutation = $application->handle(Request::create(
    'POST',
    '/api/movimientos/entradas',
    body: ['almacen_destino_id' => 1, 'detalles' => []],
    headers: ['Accept' => 'application/json']
));
smokeExpect($movementMutation->status() === 401, 'Una mutación de inventario sin sesión devuelve 401 antes de procesar datos');

$private = $application->handle(Request::create('GET', '/dashboard'));
smokeExpect($private->status() === 302, 'Una ruta privada redirige sin autenticación');
smokeExpect(($private->headers()['Location'] ?? '') === '/login', 'La ruta privada redirige a /login');
smokeExpect(str_contains((string) ($private->headers()['Cache-Control'] ?? ''), 'no-store'), 'La respuesta privada usa no-store');

$csrfResponse = $application->handle(Request::create('GET', '/api/csrf', headers: ['Accept' => 'application/json']));
$csrfPayload = json_decode($csrfResponse->body(), true);
smokeExpect($csrfResponse->status() === 200, 'GET /api/csrf devuelve 200');
smokeExpect(
    is_array($csrfPayload)
        && is_string($csrfPayload['data']['csrf_token'] ?? null)
        && strlen($csrfPayload['data']['csrf_token']) === 64,
    'La API entrega un token CSRF criptográfico'
);

$unauthorized = $application->handle(Request::create('GET', '/api/auth/me', headers: ['Accept' => 'application/json']));
$unauthorizedPayload = json_decode($unauthorized->body(), true);
smokeExpect($unauthorized->status() === 401, 'La API privada devuelve 401 sin sesión');
smokeExpect(($unauthorizedPayload['success'] ?? null) === false, 'El error 401 conserva el contrato JSON');
smokeExpect(
    str_contains((string) ($unauthorized->headers()['Cache-Control'] ?? ''), 'no-store'),
    'El error 401 no se almacena en caché'
);

$csrfRejected = $application->handle(Request::create(
    'POST',
    '/api/auth/login',
    body: ['email' => 'persona@example.test', 'password' => 'incorrecta'],
    headers: ['Accept' => 'application/json']
));
smokeExpect($csrfRejected->status() === 403, 'La API rechaza una mutación sin CSRF');
smokeExpect(
    str_contains((string) ($csrfRejected->headers()['Cache-Control'] ?? ''), 'no-store'),
    'El error CSRF 403 no se almacena en caché'
);

$missing = $application->handle(Request::create('GET', '/ruta-inexistente'));
smokeExpect($missing->status() === 404, 'Una ruta inexistente devuelve 404');

$invalidMethod = $application->handle(Request::create('POST', '/api/csrf'));
smokeExpect($invalidMethod->status() === 405, 'Un método no permitido devuelve 405');
smokeExpect(($invalidMethod->headers()['Allow'] ?? '') === 'GET', 'La respuesta 405 incluye Allow');

$health = $application->handle(Request::create('GET', '/api/health', headers: ['Accept' => 'application/json']));
smokeExpect(in_array($health->status(), [200, 503], true), 'GET /api/health responde 200 o 503 según MySQL');
$healthPayload = json_decode($health->body(), true);
smokeExpect(is_array($healthPayload) && array_key_exists('success', $healthPayload), 'El contrato JSON contiene success');
smokeExpect(is_array($healthPayload) && array_key_exists('message', $healthPayload), 'El contrato JSON contiene message');
smokeExpect(is_array($healthPayload) && array_key_exists('data', $healthPayload), 'El contrato JSON contiene data');
smokeExpect(is_array($healthPayload) && array_key_exists('errors', $healthPayload), 'El contrato JSON contiene errors');

foreach ([$root, $login, $private, $csrfResponse, $unauthorized, $missing] as $response) {
    smokeExpect(
        ($response->headers()['X-Content-Type-Options'] ?? '') === 'nosniff',
        'La respuesta incluye X-Content-Type-Options: nosniff'
    );
    smokeExpect(
        ($response->headers()['X-Frame-Options'] ?? '') === 'DENY',
        'La respuesta incluye X-Frame-Options: DENY'
    );
    smokeExpect(
        str_contains((string) ($response->headers()['Content-Security-Policy'] ?? ''), "frame-ancestors 'none'"),
        'La respuesta incluye una Content-Security-Policy defensiva'
    );
}

// Prueba aislada de parámetros, métodos y Middleware parametrizado del Router.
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
smokeExpect(str_contains($parameterResponse->body(), '"id":"42"'), 'El Router extrae parámetros dinámicos');

foreach (['POST', 'PUT', 'DELETE'] as $method) {
    $response = $router->dispatch(Request::create($method, '/metodos'));
    smokeExpect($response->status() === 200, "El Router admite {$method}");
}

fwrite(STDOUT, str_repeat('-', 72) . PHP_EOL);
printf("Pruebas rápidas: %d | Fallos: %d\n", $tests, $failures);

exit($failures === 0 ? 0 : 1);
