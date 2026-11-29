<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Database;

$basePath = dirname(__DIR__);
$verifyDatabase = in_array('--db', $argv, true);
$results = [];

/** @param 'OK'|'WARN'|'ERROR' $status */
function catalogCheckResult(array &$results, string $status, string $name, string $detail): void
{
    $results[] = compact('status', 'name', 'detail');
}

$requiredFiles = [
    'config/catalogs.php',
    'database/migrations/004_catalogs_ajax.sql',
    'app/Validation/CatalogValidator.php',
    'app/DAO/CategoryDAO.php',
    'app/DAO/ProductDAO.php',
    'app/DAO/WarehouseDAO.php',
    'app/Services/CategoryService.php',
    'app/Services/ProductService.php',
    'app/Services/WarehouseService.php',
    'app/Controllers/Api/CategoryController.php',
    'app/Controllers/Api/ProductController.php',
    'app/Controllers/Api/WarehouseController.php',
    'app/Controllers/Web/Catalogs/CatalogController.php',
    'resources/views/catalogs/categories/index.php',
    'resources/views/catalogs/products/index.php',
    'resources/views/catalogs/warehouses/index.php',
    'public/assets/js/catalog-crud.js',
];

foreach ($requiredFiles as $file) {
    catalogCheckResult(
        $results,
        is_file($basePath . '/' . $file) ? 'OK' : 'ERROR',
        "Archivo {$file}",
        is_file($basePath . '/' . $file) ? 'Existe' : 'Falta'
    );
}

$schema = (string) @file_get_contents($basePath . '/database/schema.sql');
$seeds = (string) @file_get_contents($basePath . '/database/seeds.sql');
$apiRoutes = (string) @file_get_contents($basePath . '/routes/api.php');
$webRoutes = (string) @file_get_contents($basePath . '/routes/web.php');
$javascript = (string) @file_get_contents($basePath . '/public/assets/js/catalog-crud.js');

$staticChecks = [
    'Tabla categorias' => str_contains($schema, 'CREATE TABLE categorias'),
    'Tabla productos' => str_contains($schema, 'CREATE TABLE productos'),
    'Tabla almacenes' => str_contains($schema, 'CREATE TABLE almacenes'),
    'SKU único' => str_contains($schema, 'uq_productos_sku'),
    'Código de almacén único' => str_contains($schema, 'uq_almacenes_codigo'),
    'Nombre de categoría único' => str_contains($schema, 'uq_categorias_nombre'),
    'Índice productos por estado' => str_contains($schema, 'idx_productos_activo_nombre'),
    'Índice almacenes por código' => str_contains($schema, 'idx_almacenes_activo_codigo'),
    'Permisos de categorías' => str_contains($seeds, 'categorias.crear') && str_contains($seeds, 'categorias.eliminar'),
    'Permisos de productos' => str_contains($seeds, 'productos.crear') && str_contains($seeds, 'productos.eliminar'),
    'Permisos de almacenes' => str_contains($seeds, 'almacenes.crear') && str_contains($seeds, 'almacenes.eliminar'),
    'Páginas web de catálogos' => str_contains($webRoutes, "'/categorias'") && str_contains($webRoutes, "'/productos'") && str_contains($webRoutes, "'/almacenes'"),
    'Endpoints JSON de catálogos' => str_contains($apiRoutes, "'/categorias'") && str_contains($apiRoutes, "'/productos'") && str_contains($apiRoutes, "'/almacenes'"),
    'RBAC en API' => substr_count($apiRoutes, 'PermissionMiddleware::class') >= 12,
    'CSRF en mutaciones' => substr_count($apiRoutes, 'CsrfMiddleware::class') >= 10,
    'Fetch API' => str_contains($javascript, 'fetch('),
    'Credenciales same-origin' => str_contains($javascript, 'credentials: "same-origin"'),
    'Token CSRF en Fetch' => str_contains($javascript, 'X-CSRF-Token'),
    'Validación cliente' => str_contains($javascript, 'checkValidity()'),
    'Manejo HTTP 422' => str_contains($javascript, 'error.status === 422'),
    'Bajas lógicas' => str_contains($apiRoutes, "->delete('/categorias/{id}'") && str_contains($apiRoutes, "->delete('/productos/{id}'") && str_contains($apiRoutes, "->delete('/almacenes/{id}'"),
];

foreach ($staticChecks as $name => $passed) {
    catalogCheckResult($results, $passed ? 'OK' : 'ERROR', $name, $passed ? 'Detectado' : 'No detectado');
}

if ($verifyDatabase) {
    if (!is_file($basePath . '/vendor/autoload.php')) {
        catalogCheckResult($results, 'ERROR', 'Verificación de base de datos', 'Ejecuta composer install primero');
    } else {
        try {
            /** @var Application $application */
            $application = require $basePath . '/bootstrap/app.php';
            /** @var Database $database */
            $database = $application->container()->get(Database::class);
            $pdo = $database->connection();

            $requiredTables = ['categorias', 'productos', 'almacenes'];
            $placeholders = implode(',', array_fill(0, count($requiredTables), '?'));
            $statement = $pdo->prepare(
                "SELECT table_name FROM information_schema.tables "
                . "WHERE table_schema = DATABASE() AND table_name IN ({$placeholders})"
            );
            $statement->execute($requiredTables);
            $found = array_map('strval', $statement->fetchAll(PDO::FETCH_COLUMN));
            $missing = array_values(array_diff($requiredTables, $found));
            catalogCheckResult(
                $results,
                $missing === [] ? 'OK' : 'ERROR',
                'Tablas de catálogos',
                $missing === [] ? 'Todas disponibles' : 'Faltan: ' . implode(', ', $missing)
            );

            $permissions = [
                'categorias.ver', 'categorias.crear', 'categorias.editar', 'categorias.eliminar',
                'productos.ver', 'productos.crear', 'productos.editar', 'productos.eliminar',
                'almacenes.ver', 'almacenes.crear', 'almacenes.editar', 'almacenes.eliminar',
            ];
            $permissionPlaceholders = implode(',', array_fill(0, count($permissions), '?'));
            $permissionStatement = $pdo->prepare(
                "SELECT COUNT(*) FROM permisos WHERE activo = 1 AND clave IN ({$permissionPlaceholders})"
            );
            $permissionStatement->execute($permissions);
            $count = (int) $permissionStatement->fetchColumn();
            catalogCheckResult(
                $results,
                $count === count($permissions) ? 'OK' : 'ERROR',
                'Permisos de catálogos activos',
                "Detectados: {$count}/" . count($permissions)
            );

            $sample = $pdo->query(
                'SELECT
                    (SELECT COUNT(*) FROM categorias) AS categorias,
                    (SELECT COUNT(*) FROM productos) AS productos,
                    (SELECT COUNT(*) FROM almacenes) AS almacenes'
            )->fetch();
            catalogCheckResult(
                $results,
                is_array($sample) ? 'OK' : 'ERROR',
                'Consulta de catálogos',
                is_array($sample)
                    ? sprintf('Categorías: %d | Productos: %d | Almacenes: %d', $sample['categorias'], $sample['productos'], $sample['almacenes'])
                    : 'No fue posible consultar los catálogos'
            );
        } catch (Throwable $exception) {
            catalogCheckResult($results, 'ERROR', 'Verificación de base de datos', $exception->getMessage());
        }
    }
}

$labels = [
    'OK' => "\033[32m[OK]\033[0m",
    'WARN' => "\033[33m[WARN]\033[0m",
    'ERROR' => "\033[31m[ERROR]\033[0m",
];

fwrite(STDOUT, "SIGIMO - Verificación de catálogos y AJAX\n");
fwrite(STDOUT, str_repeat('=', 92) . "\n");

foreach ($results as $result) {
    printf("%-16s %-42s %s\n", $labels[$result['status']], $result['name'], $result['detail']);
}

$errors = count(array_filter($results, static fn (array $item): bool => $item['status'] === 'ERROR'));
$warnings = count(array_filter($results, static fn (array $item): bool => $item['status'] === 'WARN'));

fwrite(STDOUT, str_repeat('-', 92) . "\n");
printf("Resultado: %d error(es), %d advertencia(s).\n", $errors, $warnings);

exit($errors === 0 ? 0 : 1);
