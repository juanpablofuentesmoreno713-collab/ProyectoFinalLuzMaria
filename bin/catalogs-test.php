<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Container;
use App\Core\Session\ArraySessionStore;
use App\Core\SessionManager;
use App\Core\View;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\DTO\PaginatedResult;
use App\Security\CsrfTokenManager;
use App\Validation\CatalogValidator;
use App\Validation\Validator;

$basePath = dirname(__DIR__);

if (!is_file($basePath . '/vendor/autoload.php')) {
    fwrite(STDERR, "Falta vendor/autoload.php. Ejecuta composer install.\n");
    exit(1);
}

require $basePath . '/vendor/autoload.php';

$tests = 0;
$failures = 0;

$expect = static function (bool $condition, string $description) use (&$tests, &$failures): void {
    $tests++;

    if ($condition) {
        fwrite(STDOUT, "[OK] {$description}\n");
        return;
    }

    $failures++;
    fwrite(STDERR, "[FAIL] {$description}\n");
};

$errors = [];
$name = CatalogValidator::text('  Equipo de oficina  ', 'nombre', 'El nombre', 3, 120, $errors);
$expect($name === 'Equipo de oficina' && $errors === [], 'El texto se recorta y valida correctamente');

$errors = [];
CatalogValidator::text('ab', 'nombre', 'El nombre', 3, 120, $errors);
$expect(isset($errors['nombre']), 'El texto demasiado corto genera error por campo');

$errors = [];
$optional = CatalogValidator::text('', 'descripcion', 'La descripción', 0, 500, $errors, false);
$expect($optional === '' && $errors === [], 'Un texto opcional puede permanecer vacío');

$errors = [];
$code = CatalogValidator::code(' sku-demo_01 ', 'sku', 'El SKU', 2, 80, $errors);
$expect($code === 'SKU-DEMO_01' && $errors === [], 'Los códigos se normalizan a mayúsculas');

$errors = [];
CatalogValidator::code('SKU CON ESPACIO', 'sku', 'El SKU', 2, 80, $errors);
$expect(isset($errors['sku']), 'Los códigos con espacios se rechazan');

$errors = [];
$price = CatalogValidator::decimal('12,5', 'precio_unitario', 'El precio', 13, 2, $errors);
$expect($price === '12.50' && $errors === [], 'El precio acepta coma manual y conserva dos decimales');

$errors = [];
$stock = CatalogValidator::decimal('0', 'stock_minimo', 'El stock', 12, 3, $errors);
$expect($stock === '0.000' && $errors === [], 'El stock mínimo se normaliza a tres decimales');

$errors = [];
$negative = CatalogValidator::decimal('-1', 'stock_minimo', 'El stock', 12, 3, $errors);
$expect($negative === null && isset($errors['stock_minimo']), 'Los decimales negativos se rechazan');

$errors = [];
$tooPrecise = CatalogValidator::decimal('1.2345', 'stock_minimo', 'El stock', 12, 3, $errors);
$expect($tooPrecise === null && isset($errors['stock_minimo']), 'La escala decimal máxima se aplica');

$errors = [];
$id = CatalogValidator::positiveId('42', 'categoria_id', 'La categoría', $errors);
$expect($id === 42 && $errors === [], 'El identificador positivo se convierte a entero');

$errors = [];
$nullableId = CatalogValidator::positiveId('', 'responsable_usuario_id', 'El responsable', $errors, false);
$expect($nullableId === null && $errors === [], 'El responsable opcional admite null');

$errors = [];
$choice = CatalogValidator::choice('PIEZA', 'unidad_medida', 'La unidad', ['pieza', 'caja'], $errors);
$expect($choice === 'pieza' && $errors === [], 'Las opciones se normalizan antes de compararse');

$errors = [];
CatalogValidator::choice('otro', 'unidad_medida', 'La unidad', ['pieza', 'caja'], $errors);
$expect(isset($errors['unidad_medida']), 'Una unidad no permitida genera error');

$result = new PaginatedResult([['id' => 1]], 26, 2, 10);
$expect($result->lastPage() === 3, 'El paginador calcula la última página');
$expect($result->hasPrevious() && $result->hasNext(), 'El paginador identifica páginas anterior y siguiente');
$expect(($result->meta()['total'] ?? null) === 26, 'La metadata conserva el total');

$request = Request::create(
    'GET',
    '/api/productos?page=2&status=active',
    headers: ['Accept' => 'application/json']
);
$expect($request->expectsJson(), 'Las rutas /api se reconocen como JSON');
$expect($request->input('page') === '2' && $request->input('status') === 'active', 'La solicitud combina query string e inputs');

$response = Response::json([
    'success' => true,
    'message' => 'Correcto',
    'data' => ['id' => 1],
    'errors' => [],
], 201);
$payload = json_decode($response->body(), true);
$expect($response->status() === 201, 'La respuesta de creación usa HTTP 201');
$expect(($payload['success'] ?? null) === true && isset($payload['data'], $payload['errors']), 'La respuesta conserva el contrato JSON');

$router = new Router(new Container());
$router->get('/api/productos/opciones', static fn (Request $request): Response => Response::json(['route' => 'options']));
$router->get('/api/productos/{id}', static fn (Request $request): Response => Response::json(['route' => 'detail', 'id' => $request->route('id')]));
$router->put('/api/productos/{id}/reactivar', static fn (Request $request): Response => Response::json(['route' => 'reactivate', 'id' => $request->route('id')]));
$options = json_decode($router->dispatch(Request::create('GET', '/api/productos/opciones'))->body(), true);
$detail = json_decode($router->dispatch(Request::create('GET', '/api/productos/9'))->body(), true);
$reactivate = json_decode($router->dispatch(Request::create('PUT', '/api/productos/9/reactivar'))->body(), true);
$expect(($options['route'] ?? '') === 'options', 'La ruta estática de opciones no se confunde con {id}');
$expect(($detail['id'] ?? '') === '9', 'El Router entrega el identificador del producto');
$expect(($reactivate['route'] ?? '') === 'reactivate', 'El Router admite la reactivación mediante PUT');

$config = new Config($basePath . '/config');
$units = $config->get('catalogs.units', []);
$expect(is_array($units) && isset($units['pieza'], $units['kilogramo']), 'La configuración ofrece unidades de medida permitidas');
$expect(Validator::perPage(101, 10, 100) === 10, 'La paginación rechaza valores superiores al máximo');
$expect(Validator::perPage(50, 10, 100) === 50, 'La paginación acepta valores dentro del límite');


$session = new SessionManager(new ArraySessionStore(), $config);
$session->authenticate([
    'id' => 21,
    'nombre' => 'Encargado de prueba',
    'email' => 'encargado@example.test',
    'activo' => true,
    'roles' => ['Encargado de almacén'],
    'permissions' => [
        'dashboard.ver',
        'categorias.ver', 'categorias.crear', 'categorias.editar', 'categorias.eliminar',
        'productos.ver', 'productos.crear', 'productos.editar', 'productos.eliminar',
        'almacenes.ver', 'almacenes.crear', 'almacenes.editar', 'almacenes.eliminar',
    ],
]);
$csrf = new CsrfTokenManager($session);
$view = new View($config, $basePath . '/resources/views', $session, $csrf);
$productHtml = $view->render('catalogs/products/index', [
    'pageTitle' => 'Productos',
    'pageScripts' => ['js/catalog-crud.js'],
]);
$categoryHtml = $view->render('catalogs/categories/index', [
    'pageTitle' => 'Categorías',
    'pageScripts' => ['js/catalog-crud.js'],
]);
$warehouseHtml = $view->render('catalogs/warehouses/index', [
    'pageTitle' => 'Almacenes',
    'pageScripts' => ['js/catalog-crud.js'],
]);
$expect(str_contains($productHtml, 'data-api-url="/api/productos"'), 'La vista de productos expone su endpoint JSON');
$expect(str_contains($productHtml, 'name="csrf-token"'), 'El layout publica el token CSRF para Fetch');
$expect(str_contains($productHtml, 'Nuevo producto'), 'El botón de creación se muestra con el permiso correspondiente');
$expect(str_contains($categoryHtml, 'id="catalog-form-modal"'), 'La vista de categorías contiene un modal Bootstrap');
$expect(str_contains($warehouseHtml, 'name="responsable_usuario_id"'), 'La vista de almacenes incluye la asignación de responsable');
$expect(str_contains($warehouseHtml, 'catalog-crud.js'), 'El layout carga el controlador JavaScript asíncrono');

fwrite(STDOUT, str_repeat('-', 72) . PHP_EOL);
printf("Pruebas de catálogos: %d | Fallos: %d\n", $tests, $failures);

exit($failures === 0 ? 0 : 1);
