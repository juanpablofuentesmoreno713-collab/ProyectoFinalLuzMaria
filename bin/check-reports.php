<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Database;
use App\Core\Environment;
use App\Helpers\Logger;

$basePath = dirname(__DIR__);
$autoload = $basePath . '/vendor/autoload.php';

if (!is_file($autoload)) {
    fwrite(STDERR, "Falta vendor/autoload.php. Ejecuta composer install.\n");
    exit(1);
}

require $autoload;
Environment::load($basePath . '/.env');
$config = new Config($basePath . '/config');
$withDatabase = in_array('--db', $argv, true);
$results = [];
$add = static function (string $status, string $name, string $detail) use (&$results): void {
    $results[] = compact('status', 'name', 'detail');
};

$add(version_compare(PHP_VERSION, '8.2.0', '>=') ? 'OK' : 'ERROR', 'Versión PHP', PHP_VERSION . ' (mínimo 8.2)');

foreach (['pdo', 'pdo_mysql', 'dom', 'fileinfo', 'gd', 'iconv', 'libxml', 'mbstring', 'simplexml', 'xml', 'xmlreader', 'xmlwriter', 'zip', 'zlib'] as $extension) {
    $add(extension_loaded($extension) ? 'OK' : 'ERROR', "Extensión {$extension}", extension_loaded($extension) ? 'Disponible' : 'No disponible');
}

$composerFile = $basePath . '/composer.json';
$lockFile = $basePath . '/composer.lock';
$composerContents = is_file($composerFile) ? (string) file_get_contents($composerFile) : '';
$lockContents = is_file($lockFile) ? (string) file_get_contents($lockFile) : '';
$composer = json_decode($composerContents, true);
$lock = json_decode($lockContents, true);
$add(is_array($composer) ? 'OK' : 'ERROR', 'composer.json', is_array($composer) ? 'JSON válido' : 'No disponible o inválido');
$add(is_array($lock) ? 'OK' : 'ERROR', 'composer.lock', is_array($lock) ? 'JSON válido' : 'No disponible o inválido');

foreach ([
    'phpoffice/phpspreadsheet' => '^5.12.0',
    'dompdf/dompdf' => '^3.1.6',
    'phpmailer/phpmailer' => '^7.2.0',
] as $package => $constraint) {
    $declared = is_array($composer) ? (string) ($composer['require'][$package] ?? '') : '';
    $add($declared !== '' ? 'OK' : 'ERROR', "Dependencia {$package}", $declared !== '' ? $declared : 'No declarada');
}

$lockedPackages = [];
if (is_array($lock)) {
    foreach (($lock['packages'] ?? []) as $package) {
        if (is_array($package) && isset($package['name'], $package['version'])) {
            $lockedPackages[(string) $package['name']] = (string) $package['version'];
        }
    }
}
foreach (['phpoffice/phpspreadsheet', 'dompdf/dompdf', 'phpmailer/phpmailer'] as $package) {
    $add(isset($lockedPackages[$package]) ? 'OK' : 'ERROR', "Bloqueo {$package}", $lockedPackages[$package] ?? 'No presente en composer.lock');
}

// Replica Composer\Package\Locker::getContentHash().
$relevantKeys = [
    'name', 'version', 'require', 'require-dev', 'conflict', 'replace',
    'provide', 'minimum-stability', 'prefer-stable', 'repositories', 'extra',
];
$relevantContent = [];
if (is_array($composer)) {
    foreach (array_intersect($relevantKeys, array_keys($composer)) as $key) {
        $relevantContent[$key] = $composer[$key];
    }
    if (isset($composer['config']['platform'])) {
        $relevantContent['config']['platform'] = $composer['config']['platform'];
    }
    if (isset($composer['config']['policy'])) {
        $relevantContent['config']['policy'] = $composer['config']['policy'];
    }
}
ksort($relevantContent);
$calculatedHash = md5((string) json_encode($relevantContent));
$lockedHash = is_array($lock) ? (string) ($lock['content-hash'] ?? '') : '';
$add(
    $lockedHash !== '' && hash_equals($calculatedHash, $lockedHash) ? 'OK' : 'ERROR',
    'Integridad composer.lock',
    $lockedHash !== '' ? $lockedHash : 'content-hash no encontrado'
);

$chartUrl = trim((string) $config->get('reports.chart_js_url', ''));
$chartValid = filter_var($chartUrl, FILTER_VALIDATE_URL) !== false && parse_url($chartUrl, PHP_URL_SCHEME) === 'https';
$add($chartValid ? 'OK' : 'ERROR', 'CHART_JS_URL', $chartUrl !== '' ? $chartUrl : 'No configurada');
$add(str_contains($chartUrl, 'chart.js@4.6.2') ? 'OK' : 'WARN', 'Versión Chart.js', str_contains($chartUrl, 'chart.js@4.6.2') ? '4.6.2 fijada' : 'Se recomienda fijar una versión concreta');

$maxRows = (int) $config->get('reports.max_export_rows', 0);
$maxRange = (int) $config->get('reports.max_date_range_days', 0);
$add($maxRows >= 1 && $maxRows <= 250000 ? 'OK' : 'ERROR', 'Límite de exportación', (string) $maxRows);
$add($maxRange >= 1 && $maxRange <= 3660 ? 'OK' : 'ERROR', 'Rango máximo de fechas', (string) $maxRange . ' días');

$exportPath = (string) $config->get('reports.export_directory', 'storage/exports');
if (!str_starts_with($exportPath, '/') && preg_match('~^[A-Za-z]:[\\/]~', $exportPath) !== 1) {
    $exportPath = $basePath . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $exportPath);
}
if (!is_dir($exportPath)) {
    @mkdir($exportPath, 0775, true);
}
$add(is_dir($exportPath) && is_writable($exportPath) ? 'OK' : 'ERROR', 'Directorio de exportaciones', $exportPath);

foreach ([
    'app/DAO/DashboardDAO.php',
    'app/DAO/ReportDAO.php',
    'app/Services/DashboardService.php',
    'app/Services/ReportService.php',
    'app/Services/ReportExportService.php',
    'app/Services/Export/CsvReportExporter.php',
    'app/Services/Export/ExcelReportExporter.php',
    'app/Services/Export/PdfReportExporter.php',
    'resources/views/dashboard/index.php',
    'resources/views/reports/index.php',
    'public/assets/js/dashboard.js',
    'public/assets/js/reports.js',
    'database/migrations/008_dashboard_reports.sql',
] as $relative) {
    $add(is_file($basePath . '/' . $relative) ? 'OK' : 'ERROR', $relative, is_file($basePath . '/' . $relative) ? 'Disponible' : 'Faltante');
}

if ($withDatabase) {
    $logger = new Logger($basePath . '/storage/logs/check-reports.log');
    $database = new Database($config, $logger);
    try {
        $pdo = $database->connection();
        

        $requiredTables = [
    'productos',
    'categorias',
    'almacenes',
    'existencias',
    'movimientos',
    'detalle_movimientos',
    'usuarios',
    'evidencias',
    'bitacora',
];

$missingTables = [];

$statement = $pdo->prepare(
    'SELECT 1
     FROM information_schema.tables
     WHERE table_schema = DATABASE()
       AND table_name = :table_name
     LIMIT 1'
);

foreach ($requiredTables as $table) {
    $statement->execute([
        'table_name' => $table,
    ]);

    if ($statement->fetchColumn() === false) {
        $missingTables[] = $table;
    }
}

$add(
    $missingTables === [] ? 'OK' : 'ERROR',
    'Tablas analíticas',
    $missingTables === []
        ? 'Disponibles'
        : 'Faltan: ' . implode(', ', $missingTables)
);



        $indexes = [];
        $statement = $pdo->query(
            "SELECT CONCAT(table_name, '.', index_name) AS index_key
             FROM information_schema.statistics
             WHERE table_schema = DATABASE()
               AND index_name IN ('idx_movimientos_estado_fecha', 'idx_evidencias_estado_fecha', 'idx_detalle_movimiento_cantidad')"
        );
        foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $index) {
            $indexes[] = (string) $index;
        }
        $add(count($indexes) >= 3 ? 'OK' : 'ERROR', 'Migración 008 en MySQL', count($indexes) >= 3 ? implode(', ', $indexes) : 'Ejecuta database/migrations/008_dashboard_reports.sql');

        $dashboardStatement = $pdo->query('SELECT COUNT(*) FROM productos');
        $add($dashboardStatement !== false ? 'OK' : 'ERROR', 'Consulta real de productos', $dashboardStatement !== false ? (string) $dashboardStatement->fetchColumn() . ' registro(s)' : 'No ejecutada');
    } catch (Throwable $exception) {
        $add('ERROR', 'Conexión y estructura MySQL', $exception->getMessage());
    }
}

$labels = ['OK' => '[OK]', 'WARN' => '[WARN]', 'ERROR' => '[ERROR]'];
fwrite(STDOUT, "SIGIMO - Verificación de Dashboard e informes\n" . str_repeat('=', 92) . "\n");
foreach ($results as $result) {
    printf("%-8s %-44s %s\n", $labels[$result['status']], $result['name'], $result['detail']);
}
$errors = count(array_filter($results, static fn (array $item): bool => $item['status'] === 'ERROR'));
$warnings = count(array_filter($results, static fn (array $item): bool => $item['status'] === 'WARN'));
fwrite(STDOUT, str_repeat('-', 92) . "\n");
printf("Resultado: %d error(es), %d advertencia(s).\n", $errors, $warnings);
exit($errors === 0 ? 0 : 1);
