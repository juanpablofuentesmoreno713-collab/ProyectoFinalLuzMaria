<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Session\ArraySessionStore;
use App\Core\SessionManager;
use App\Core\View;
use App\Exceptions\ServiceUnavailableException;
use App\Exceptions\ValidationException;
use App\Helpers\CookieHelper;
use App\Helpers\Logger;
use App\Helpers\SpreadsheetSanitizer;
use App\Security\CsrfTokenManager;
use App\Services\DashboardService;
use App\Services\Export\CsvReportExporter;
use App\Services\Export\ExcelReportExporter;
use App\Services\Export\PdfReportExporter;
use App\Services\Export\ReportValueFormatter;
use App\Services\PreferenceService;
use App\Services\ReportService;
use App\Validation\ReportValidator;

$basePath = dirname(__DIR__);
$autoload = $basePath . '/vendor/autoload.php';

if (!is_file($autoload)) {
    fwrite(STDERR, "Falta vendor/autoload.php. Ejecuta composer install.\n");
    exit(1);
}

putenv('APP_KEY=testing-key-' . str_repeat('8', 64));
putenv('APP_URL=http://sigimo.test');
putenv('APP_DEBUG=false');
putenv('REPORT_DEFAULT_PER_PAGE=25');
putenv('REPORT_MAX_PER_PAGE=100');
putenv('REPORT_MAX_EXPORT_ROWS=50000');
putenv('REPORT_MAX_DATE_RANGE_DAYS=366');
putenv('DASHBOARD_DEFAULT_DAYS=30');
putenv('DASHBOARD_MAX_DAYS=366');
putenv('REPORT_EXPORT_PATH=storage/temp/report-test-exports');
putenv('COOKIE_PREFERENCES_NAME=sigimo_reports_test');
require $autoload;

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
$expectException = static function (callable $callback, string $class, string $description) use ($expect): void {
    try {
        $callback();
        $expect(false, $description);
    } catch (Throwable $exception) {
        $expect($exception instanceof $class, $description);
    }
};

$config = new Config($basePath . '/config');
$validator = new ReportValidator();
$formatter = new ReportValueFormatter();

// Neutralización de fórmulas y nombres de archivo.
$expect(SpreadsheetSanitizer::text('=HYPERLINK("https://malicioso")') === "'=HYPERLINK(\"https://malicioso\")", 'Neutraliza fórmulas que comienzan con =');
$expect(SpreadsheetSanitizer::text('+SUM(A1:A2)') === "'+SUM(A1:A2)", 'Neutraliza fórmulas que comienzan con +');
$expect(SpreadsheetSanitizer::text('-10+20') === "'-10+20", 'Neutraliza texto que comienza con -');
$expect(SpreadsheetSanitizer::text('@cmd') === "'@cmd", 'Neutraliza texto que comienza con @');
$expect(SpreadsheetSanitizer::text('Producto normal') === 'Producto normal', 'Conserva texto ordinario');
$expect(SpreadsheetSanitizer::normalize("A\0B\x01C\r\nD") === "ABC\nD", 'Elimina caracteres de control no imprimibles');
$expect(SpreadsheetSanitizer::filename('Valor del inventário 2026') === 'valor-del-inventario-2026', 'Normaliza nombres seguros de exportación');

// Formateo común de pantalla y archivos.
$expect($formatter->display('1234.5', 'currency') === '$1,234.50', 'Formatea importes monetarios');
$expect($formatter->display('-2.500', 'signed_decimal') === '-2.500', 'Formatea variaciones con signo');
$expect($formatter->display('2026-11-27 14:30:00', 'datetime') === '27/11/2026 14:30', 'Formatea fecha y hora en español');
$expect($formatter->display('STOCK_BAJO', 'stock_status') === 'Stock bajo', 'Traduce estados de inventario');
$expect($formatter->isNumeric('currency') && !$formatter->isNumeric('text'), 'Distingue columnas numéricas de texto');

// Catálogo de informes.
$reportReflection = new ReflectionClass(ReportService::class);
/** @var ReportService $definitionService */
$definitionService = $reportReflection->newInstanceWithoutConstructor();
$reportIds = $definitionService->reportIds();
$expectedReports = [
    'catalogo-productos', 'inventario-general', 'inventario-almacen',
    'existencias-categoria', 'stock-bajo', 'agotados', 'entradas',
    'salidas', 'transferencias', 'kardex', 'valor-inventario', 'bitacora',
];
$expect(count($reportIds) === 12, 'Registra los doce informes obligatorios');
$expect($reportIds === $expectedReports, 'Conserva identificadores estables para los informes');
$expect(($definitionService->definition('inventario-general')['title'] ?? '') === 'Inventario general', 'Expone la definición del inventario general');
$expect(in_array('date_from', $definitionService->definition('entradas')['filters'] ?? [], true), 'El historial de entradas admite filtro de fecha');
$expect(in_array('warehouse_id', $definitionService->definition('inventario-almacen')['filters'] ?? [], true), 'El inventario por almacén admite su filtro principal');
$expectException(
    static fn () => $definitionService->definition('no-existe'),
    App\Exceptions\NotFoundException::class,
    'Rechaza definiciones de informe inexistentes'
);

// Validación y normalización de filtros.
$normalized = $validator->normalize('entradas', [
    'q' => '  OC-2026  ',
    'date_from' => '2026-11-01',
    'date_to' => '2026-11-27',
    'product_id' => '4',
    'warehouse_id' => '2',
    'movement_status' => 'confirmado',
], $reportIds, $config);
$expect($normalized['q'] === 'OC-2026', 'Normaliza el texto de búsqueda');
$expect($normalized['product_id'] === 4 && $normalized['warehouse_id'] === 2, 'Normaliza identificadores positivos');
$expect($normalized['movement_status'] === 'CONFIRMADO', 'Normaliza estados de movimiento');
$expectException(
    static fn () => $validator->normalize('no-existe', [], $reportIds, $config),
    ValidationException::class,
    'Rechaza un informe fuera de la lista permitida'
);
$expectException(
    static fn () => $validator->normalize('entradas', ['date_from' => '2026-12-01', 'date_to' => '2026-11-01'], $reportIds, $config),
    ValidationException::class,
    'Rechaza un rango de fechas invertido'
);
$expectException(
    static fn () => $validator->normalize('entradas', ['date_from' => '2025-01-01', 'date_to' => '2026-11-27'], $reportIds, $config),
    ValidationException::class,
    'Rechaza un rango superior al máximo configurado'
);
$expectException(
    static fn () => $validator->normalize('kardex', [], $reportIds, $config),
    ValidationException::class,
    'El Kardex exige un producto'
);
$kardex = $validator->normalize('kardex', ['product_id' => 7], $reportIds, $config);
$expect($kardex['product_id'] === 7, 'Acepta un Kardex con producto válido');
$expectException(
    static fn () => $validator->normalize('salidas', ['movement_type' => 'AJUSTE'], $reportIds, $config),
    ValidationException::class,
    'Rechaza tipos de movimiento no soportados'
);

// Rango del Dashboard mediante reflexión; no requiere conexión a datos.
$dashboardReflection = new ReflectionClass(DashboardService::class);
/** @var DashboardService $dashboard */
$dashboard = $dashboardReflection->newInstanceWithoutConstructor();
$configProperty = $dashboardReflection->getProperty('config');
$configProperty->setValue($dashboard, $config);
$rangeMethod = $dashboardReflection->getMethod('range');
$range = $rangeMethod->invoke($dashboard, ['date_from' => '2026-11-01', 'date_to' => '2026-11-27']);
$expect($range[0]->format('Y-m-d') === '2026-11-01' && $range[1]->format('Y-m-d') === '2026-11-27', 'El Dashboard acepta un rango válido');
$expectException(
    static fn () => $rangeMethod->invoke($dashboard, ['date_from' => '2026-11-30', 'date_to' => '2026-11-01']),
    ValidationException::class,
    'El Dashboard rechaza un periodo invertido'
);

// CSV real con encabezados, filtros, resumen y protección de fórmulas.
$dataset = [
    'id' => 'catalogo-productos',
    'title' => 'Catálogo de productos',
    'description' => 'Prueba',
    'generated_at' => '2026-11-27 12:00:00',
    'total' => 2,
    'filters_applied' => ['Categoría ID: 4'],
    'columns' => [
        ['key' => 'sku', 'label' => 'SKU', 'type' => 'text'],
        ['key' => 'nombre', 'label' => 'Producto', 'type' => 'text'],
        ['key' => 'cantidad', 'label' => 'Cantidad', 'type' => 'decimal'],
        ['key' => 'valor', 'label' => 'Valor', 'type' => 'currency'],
    ],
    'rows' => [
        ['sku' => 'SKU-001', 'nombre' => '=2+3', 'cantidad' => '4.500', 'valor' => '90.25'],
        ['sku' => 'SKU-002', 'nombre' => 'Producto seguro', 'cantidad' => '1.000', 'valor' => '15.00'],
    ],
    'summary_definitions' => [
        ['key' => 'filas', 'label' => 'Registros', 'type' => 'integer'],
        ['key' => 'valor_total', 'label' => 'Valor total', 'type' => 'currency'],
    ],
    'summary' => ['filas' => 2, 'valor_total' => '105.25'],
];
$csv = (new CsvReportExporter($config, $formatter))->export($dataset);
$expect(str_starts_with($csv->content, "\xEF\xBB\xBF"), 'El CSV incluye BOM UTF-8');
$expect(str_contains($csv->content, "'=2+3"), 'El CSV neutraliza una fórmula de una celda de texto');
$expect(str_contains($csv->content, 'Catálogo de productos'), 'El CSV incluye el título');
$expect(str_contains($csv->content, 'Categoría ID: 4'), 'El CSV conserva los filtros aplicados');
$expect(str_contains($csv->content, '105.25'), 'El CSV incluye el resumen global');
$expect(str_ends_with($csv->filename, '.csv') && $csv->contentType === 'text/csv; charset=UTF-8', 'El CSV usa nombre y MIME correctos');

// Dependencias ausentes deben producir un 503 controlado, no un error fatal.
$logger = new Logger($basePath . '/storage/temp/report-tests.log');
if (!class_exists(PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
    $expectException(
        static fn () => (new ExcelReportExporter($config, $logger, $formatter))->export($dataset),
        ServiceUnavailableException::class,
        'Excel informa de forma controlada cuando PhpSpreadsheet no está instalado'
    );
} else {
    $expect(true, 'PhpSpreadsheet está disponible para la prueba de Excel');
}
if (!class_exists(Dompdf\Dompdf::class)) {
    $expectException(
        static fn () => (new PdfReportExporter($logger, $formatter))->export($dataset),
        ServiceUnavailableException::class,
        'PDF informa de forma controlada cuando Dompdf no está instalado'
    );
} else {
    $expect(true, 'Dompdf está disponible para la prueba de PDF');
}

// Renderizado de vistas y control visual por permisos.
$session = new SessionManager(new ArraySessionStore(), $config);
$session->authenticate([
    'id' => 1,
    'nombre' => 'Administrador',
    'email' => 'admin@example.test',
    'activo' => true,
    'roles' => ['Administrador'],
    'permissions' => ['dashboard.ver', 'reportes.ver', 'reportes.exportar', 'bitacora.ver', 'movimientos.ver'],
    'session_version' => 1,
]);
$csrf = new CsrfTokenManager($session);
$preferences = new PreferenceService(new CookieHelper($config), $config);
$view = new View($config, $basePath . '/resources/views', $session, $csrf, $preferences);
$dashboardHtml = $view->render('dashboard/index', [
    'pageTitle' => 'Dashboard',
    'pageScripts' => ['js/inventory-common.js', 'js/dashboard.js'],
    'pageExternalScripts' => [(string) $config->get('reports.chart_js_url')],
]);
$reportsHtml = $view->render('reports/index', [
    'pageTitle' => 'Informes dinámicos',
    'pageScripts' => ['js/inventory-common.js', 'js/reports.js'],
]);
$expect(str_contains($dashboardHtml, 'data-api-url="/api/dashboard"'), 'La vista del Dashboard publica su endpoint real');
$expect(str_contains($dashboardHtml, 'movement-chart') && str_contains($dashboardHtml, 'warehouse-chart'), 'El Dashboard contiene las dos gráficas requeridas');
$expect(str_contains($dashboardHtml, 'chart.js@4.6.2'), 'El Dashboard fija la versión de Chart.js configurada');
$expect(str_contains($reportsHtml, 'data-options-url="/api/reportes/opciones"'), 'La vista de informes publica su catálogo dinámico');
$expect(str_contains($reportsHtml, 'data-can-export="1"'), 'La vista habilita exportaciones para usuarios autorizados');
$expect(str_contains($reportsHtml, 'Excel') && str_contains($reportsHtml, 'PDF') && str_contains($reportsHtml, 'CSV'), 'La vista ofrece los tres formatos de exportación');

// Revisión estática de rutas, migración, dependencias y protecciones.
$apiRoutes = file_get_contents($basePath . '/routes/api.php') ?: '';
$webRoutes = file_get_contents($basePath . '/routes/web.php') ?: '';
$migration = file_get_contents($basePath . '/database/migrations/008_dashboard_reports.sql') ?: '';
$schema = file_get_contents($basePath . '/database/schema.sql') ?: '';
$composer = file_get_contents($basePath . '/composer.json') ?: '';
$controllerSource = file_get_contents($basePath . '/app/Controllers/Api/ReportController.php') ?: '';
$dashboardDaoSource = file_get_contents($basePath . '/app/DAO/DashboardDAO.php') ?: '';
$reportDaoSource = file_get_contents($basePath . '/app/DAO/ReportDAO.php') ?: '';
$expect(str_contains($webRoutes, "'/reportes'"), 'Registra la página web de informes');
$expect(str_contains($apiRoutes, "'/dashboard'"), 'Registra la API del Dashboard');
$expect(str_contains($apiRoutes, "/reportes/{report}/exportar"), 'Registra la exportación parametrizada');
$expect(str_contains($apiRoutes, "'reportes.exportar'"), 'Protege las exportaciones con RBAC');
$expect(str_contains($controllerSource, "bitacora.ver"), 'Protege adicionalmente el informe de bitácora');
$expect(str_contains($migration, 'idx_movimientos_estado_fecha'), 'La migración agrega el índice temporal de movimientos');
$expect(str_contains($migration, 'information_schema.statistics'), 'La migración es repetible y comprueba índices existentes');
$expect(str_contains($schema, 'idx_evidencias_estado_fecha'), 'El esquema nuevo incluye índices analíticos');
$expect(str_contains($composer, 'phpoffice/phpspreadsheet') && str_contains($composer, 'dompdf/dompdf'), 'Composer declara PhpSpreadsheet y Dompdf');
$expect(str_contains($composer, '"php": "^8.2"'), 'Composer declara PHP 8.2 o posterior');
$expect(str_contains($reportDaoSource, 'prepare(') && str_contains($reportDaoSource, 'bindValue('), 'Los informes utilizan consultas preparadas');
$expect(!str_contains($dashboardDaoSource, 'LEFT JOIN detalle_movimientos d') || str_contains($dashboardDaoSource, 'SELECT movimiento_id, COUNT(*) AS productos, SUM(cantidad)'), 'Los últimos movimientos evitan multiplicar cantidades por evidencias');
$reportsJs = file_get_contents($basePath . '/public/assets/js/reports.js') ?: '';
$expect(str_contains($reportsJs, 'searchParams.set("format"') && str_contains($reportsJs, 'URL.createObjectURL'), 'Fetch descarga exportaciones sin recargar la página');

@unlink($basePath . '/storage/temp/report-tests.log');
$temporaryExport = $basePath . '/storage/temp/report-test-exports';
if (is_dir($temporaryExport)) {
    foreach (glob($temporaryExport . '/*') ?: [] as $file) {
        @unlink($file);
    }
    @rmdir($temporaryExport);
}

fwrite(STDOUT, str_repeat('-', 72) . PHP_EOL);
printf("Pruebas de Dashboard e informes: %d | Fallos: %d\n", $tests, $failures);
exit($failures === 0 ? 0 : 1);
