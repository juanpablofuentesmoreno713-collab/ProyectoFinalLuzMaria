<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session\ArraySessionStore;
use App\Core\SessionManager;
use App\Core\View;
use App\DAO\AuditDAO;
use App\DAO\InventoryDAO;
use App\DAO\MovementDAO;
use App\Exceptions\ConflictException;
use App\Exceptions\ValidationException;
use App\Helpers\Decimal;
use App\Helpers\Logger;
use App\Security\CsrfTokenManager;
use App\Services\AuditService;
use App\Services\MovementService;
use App\Validation\InventoryValidator;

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

$expect(Decimal::add('10.125', '0.875') === '11.000', 'Decimal suma cantidades sin float');
$expect(Decimal::subtract('10.000', '0.001') === '9.999', 'Decimal resta milésimas exactamente');
$expect(Decimal::compare('1.100', '1.099') > 0, 'Decimal compara cantidades exactas');
$expect(Decimal::fromScaledInt(123456, 3) === '123.456', 'Decimal reconstruye la escala fija');

$errors = [];
$quantity = InventoryValidator::positiveQuantity('12,5', 'cantidad', 'La cantidad', $errors);
$expect($quantity === '12.500' && $errors === [], 'La cantidad positiva admite coma y normaliza a tres decimales');
$errors = [];
InventoryValidator::positiveQuantity('0', 'cantidad', 'La cantidad', $errors);
$expect(isset($errors['cantidad']), 'Una cantidad cero se rechaza');
$errors = [];
$date = InventoryValidator::date('2026-11-27', 'date_from', 'La fecha', $errors);
$expect($date === '2026-11-27' && $errors === [], 'La fecha ISO válida se acepta');
$errors = [];
InventoryValidator::date('27/11/2026', 'date_from', 'La fecha', $errors);
$expect(isset($errors['date_from']), 'Una fecha con formato incorrecto se rechaza');
$errors = [];
$key = InventoryValidator::idempotencyKey('550e8400-e29b-41d4-a716-446655440000', $errors);
$expect($key !== null && $errors === [], 'Una clave UUID es válida para idempotencia');

$config = new Config($basePath . '/config');
$logger = new Logger($basePath . '/storage/logs/inventory-test.log');
$database = new Database($config, $logger);
$movementDAO = new MovementDAO($database);
$inventoryDAO = new InventoryDAO($database);
$auditService = new AuditService(new AuditDAO($database), $logger);
$service = new MovementService($movementDAO, $inventoryDAO, $auditService, $database, $config);
$normalize = new ReflectionMethod($service, 'normalizeMovement');
$normalize->setAccessible(true);
$validRequest = Request::create('POST', '/api/movimientos/transferencias', headers: [
    'Idempotency-Key' => '550e8400-e29b-41d4-a716-446655440000',
]);
$normalized = $normalize->invoke($service, 'TRANSFERENCIA', [
    'almacen_origen_id' => '1',
    'almacen_destino_id' => '2',
    'motivo' => 'Reubicación operativa',
    'observaciones' => 'Prueba',
    'detalles' => [
        ['producto_id' => '9', 'cantidad' => '2.5'],
        ['producto_id' => '3', 'cantidad' => '1'],
    ],
], $validRequest);
$expect($normalized['almacen_origen_id'] === 1 && $normalized['almacen_destino_id'] === 2, 'La transferencia normaliza los almacenes');
$expect($normalized['detalles'][0]['producto_id'] === 3, 'Los productos se ordenan para bloquearlos de forma determinista');
$expect($normalized['detalles'][1]['cantidad'] === '2.500', 'Las cantidades se conservan como decimal canónico');
$expect($normalized['idempotency_key'] === '550e8400-e29b-41d4-a716-446655440000', 'La normalización conserva la clave de idempotencia');

$assertCreationReplay = new ReflectionMethod($service, 'assertCreationReplay');
$assertCreationReplay->setAccessible(true);
$existingReplay = [
    'id' => 77,
    'folio' => 'TRA-20261127-000001',
    'tipo' => 'TRANSFERENCIA',
    'es_compensatorio' => false,
    'origen' => ['id' => 1],
    'destino' => ['id' => 2],
    'motivo' => 'Reubicación operativa',
    'observaciones' => 'Prueba',
    'detalles' => [
        ['producto_id' => 9, 'cantidad' => '2.500'],
        ['producto_id' => 3, 'cantidad' => '1.000'],
    ],
];

try {
    $assertCreationReplay->invoke($service, $existingReplay, 'TRANSFERENCIA', $normalized);
    $expect(true, 'La misma clave y el mismo contenido se aceptan como repetición idempotente');
} catch (Throwable) {
    $expect(false, 'La misma clave y el mismo contenido se aceptan como repetición idempotente');
}

$mismatchedReplay = $normalized;
$mismatchedReplay['detalles'][0]['cantidad'] = '1.001';
try {
    $assertCreationReplay->invoke($service, $existingReplay, 'TRANSFERENCIA', $mismatchedReplay);
    $expect(false, 'Una clave reutilizada con distinta cantidad se rechaza');
} catch (ConflictException) {
    $expect(true, 'Una clave reutilizada con distinta cantidad se rechaza');
}

$assertCancellationReplay = new ReflectionMethod($service, 'assertCancellationReplay');
$assertCancellationReplay->setAccessible(true);
$existingCancellation = [
    'id' => 88,
    'folio' => 'ANU-20261127-000001',
    'es_compensatorio' => true,
    'movimiento_compensado_id' => 77,
    'motivo' => 'Corrección autorizada',
    'observaciones' => null,
];
$cancellationPayload = [
    'motivo' => 'Corrección autorizada',
    'observaciones' => null,
    'idempotency_key' => '550e8400-e29b-41d4-a716-446655440099',
];
try {
    $assertCancellationReplay->invoke($service, $existingCancellation, 77, $cancellationPayload);
    $expect(true, 'La anulación idempotente exige el mismo movimiento y motivo');
} catch (Throwable) {
    $expect(false, 'La anulación idempotente exige el mismo movimiento y motivo');
}

$cancellationPayload['motivo'] = 'Motivo diferente';
try {
    $assertCancellationReplay->invoke($service, $existingCancellation, 77, $cancellationPayload);
    $expect(false, 'Una clave de anulación reutilizada con otro motivo se rechaza');
} catch (ConflictException) {
    $expect(true, 'Una clave de anulación reutilizada con otro motivo se rechaza');
}

$assertStockCapacity = new ReflectionMethod($service, 'assertStockCapacity');
$assertStockCapacity->setAccessible(true);
$capacityProduct = ['id' => 3, 'sku' => 'SKU-CAP-003', 'nombre' => 'Producto de capacidad'];
try {
    $assertStockCapacity->invoke($service, $capacityProduct, '999999999998.999', '1.000', 2);
    $expect(true, 'Una existencia exactamente en el máximo DECIMAL permitido se acepta');
} catch (Throwable) {
    $expect(false, 'Una existencia exactamente en el máximo DECIMAL permitido se acepta');
}

try {
    $assertStockCapacity->invoke($service, $capacityProduct, '999999999999.999', '0.001', 2);
    $expect(false, 'Una entrada que rebasa la capacidad DECIMAL se rechaza antes de persistir');
} catch (ReflectionException) {
    $expect(false, 'La reflexión de la validación de capacidad funciona');
} catch (Throwable $exception) {
    $previous = $exception->getPrevious();
    $actual = $exception instanceof ConflictException ? $exception : ($previous instanceof ConflictException ? $previous : null);
    $expect($actual instanceof ConflictException, 'Una entrada que rebasa la capacidad DECIMAL se rechaza antes de persistir');
}

try {
    $normalize->invoke($service, 'TRANSFERENCIA', [
        'almacen_origen_id' => '1',
        'almacen_destino_id' => '1',
        'motivo' => 'Movimiento inválido',
        'detalles' => [
            ['producto_id' => '3', 'cantidad' => '1'],
            ['producto_id' => '3', 'cantidad' => '2'],
        ],
    ], Request::create('POST', '/api/movimientos/transferencias'));
    $expect(false, 'La transferencia al mismo almacén y con producto duplicado debe fallar');
} catch (ReflectionException $exception) {
    $expect(false, 'La reflexión del normalizador funciona');
} catch (Throwable $exception) {
    $previous = $exception instanceof ReflectionException ? $exception : $exception->getPrevious();
    $actual = $exception instanceof ValidationException ? $exception : ($previous instanceof ValidationException ? $previous : null);
    $expect($actual instanceof ValidationException, 'La transferencia inválida genera ValidationException');
    $validationErrors = $actual?->errors() ?? [];
    $expect(isset($validationErrors['almacen_destino_id']), 'Se detecta el mismo almacén en una transferencia');
    $expect(isset($validationErrors['detalles.1.producto_id']), 'Se detecta un producto repetido');
}

$session = new SessionManager(new ArraySessionStore(), $config);
$session->authenticate([
    'id' => 5,
    'nombre' => 'Encargado de inventario',
    'email' => 'inventario@example.test',
    'activo' => true,
    'roles' => ['Encargado de almacén'],
    'permissions' => [
        'dashboard.ver', 'existencias.ver', 'kardex.ver',
        'movimientos.ver', 'movimientos.crear', 'movimientos.anular',
    ],
]);
$view = new View($config, $basePath . '/resources/views', $session, new CsrfTokenManager($session));
$inventoryHtml = $view->render('inventory/index', [
    'pageTitle' => 'Existencias',
    'pageScripts' => ['js/inventory-common.js', 'js/inventory.js'],
]);
$movementHtml = $view->render('movements/form', [
    'pageTitle' => 'Registrar transferencia',
    'movementType' => 'TRANSFERENCIA',
    'pageScripts' => ['js/inventory-common.js', 'js/movement-form.js'],
]);
$historyHtml = $view->render('movements/index', [
    'pageTitle' => 'Movimientos',
    'pageScripts' => ['js/inventory-common.js', 'js/movements.js'],
]);
$expect(str_contains($inventoryHtml, 'data-list-url="/api/existencias"'), 'La vista de existencias expone su API');
$expect(str_contains($inventoryHtml, 'Nueva entrada'), 'El menú muestra operaciones autorizadas');
$expect(str_contains($inventoryHtml, 'inventory.js'), 'La vista carga su controlador Fetch');
$expect(str_contains($movementHtml, 'data-movement-type="TRANSFERENCIA"'), 'El formulario conserva el tipo de movimiento');
$expect(str_contains($movementHtml, '/api/movimientos/transferencias'), 'El formulario usa el endpoint de transferencias');
$expect(str_contains($historyHtml, 'movement-cancel-modal'), 'La vista muestra la anulación con el permiso correspondiente');
$expect(str_contains($historyHtml, 'movements.js'), 'El historial carga su controlador asíncrono');

$schema = file_get_contents($basePath . '/database/schema.sql') ?: '';
$migration = file_get_contents($basePath . '/database/migrations/005_inventory_movements.sql') ?: '';
$expect(str_contains($schema, 'CREATE TABLE folio_secuencias'), 'El esquema incluye secuencias transaccionales de folio');
$expect(str_contains($schema, 'idempotency_key VARCHAR(64)'), 'El esquema incluye idempotencia por usuario');
$expect(str_contains($schema, 'stock_origen_anterior'), 'El detalle conserva snapshots de stock');
$expect(str_contains($migration, 'sigimo_add_column_if_missing'), 'La migración 005 es incremental e idempotente');
$expect(str_contains($migration, 'sigimo_add_constraint_if_missing'), 'La migración agrega restricciones sin duplicarlas');
$commonJs = file_get_contents($basePath . '/public/assets/js/inventory-common.js') ?: '';
$formJs = file_get_contents($basePath . '/public/assets/js/movement-form.js') ?: '';
$apiRoutes = file_get_contents($basePath . '/routes/api.php') ?: '';
$expect(str_contains($commonJs, 'key === "page"'), 'Los filtros conservan identificadores con valor uno en la URL');
$expect(str_contains($formJs, 'removeAttribute("max")'), 'Las entradas no reciben un límite máximo de existencia');
$expect(
    str_contains($apiRoutes, 'movimientos.ver|movimientos.crear'),
    'Las opciones de movimientos aceptan permisos de consulta o creación'
);

@unlink($basePath . '/storage/logs/inventory-test.log');
fwrite(STDOUT, str_repeat('-', 72) . PHP_EOL);
printf("Pruebas de inventario: %d | Fallos: %d\n", $tests, $failures);
exit($failures === 0 ? 0 : 1);
