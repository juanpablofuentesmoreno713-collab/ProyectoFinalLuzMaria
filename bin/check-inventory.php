<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Database;

$basePath = dirname(__DIR__);
$verifyDatabase = in_array('--db', $argv, true);
$results = [];

/** @param 'OK'|'WARN'|'ERROR' $status */
function inventoryCheckResult(array &$results, string $status, string $name, string $detail): void
{
    $results[] = compact('status', 'name', 'detail');
}

$requiredFiles = [
    'config/inventory.php',
    'database/migrations/005_inventory_movements.sql',
    'app/Helpers/Decimal.php',
    'app/Validation/InventoryValidator.php',
    'app/DAO/InventoryDAO.php',
    'app/DAO/MovementDAO.php',
    'app/Services/InventoryService.php',
    'app/Services/MovementService.php',
    'app/Controllers/Api/InventoryController.php',
    'app/Controllers/Api/MovementController.php',
    'app/Controllers/Web/Inventory/InventoryController.php',
    'resources/views/inventory/index.php',
    'resources/views/inventory/kardex.php',
    'resources/views/movements/index.php',
    'resources/views/movements/form.php',
    'public/assets/js/inventory-common.js',
    'public/assets/js/inventory.js',
    'public/assets/js/movements.js',
    'public/assets/js/movement-form.js',
    'public/assets/js/kardex.js',
];

foreach ($requiredFiles as $file) {
    inventoryCheckResult(
        $results,
        is_file($basePath . '/' . $file) ? 'OK' : 'ERROR',
        $file,
        is_file($basePath . '/' . $file) ? 'Disponible' : 'No existe'
    );
}

$schema = file_get_contents($basePath . '/database/schema.sql') ?: '';
$migration = file_get_contents($basePath . '/database/migrations/005_inventory_movements.sql') ?: '';
$apiRoutes = file_get_contents($basePath . '/routes/api.php') ?: '';
$webRoutes = file_get_contents($basePath . '/routes/web.php') ?: '';
$service = file_get_contents($basePath . '/app/Services/MovementService.php') ?: '';
$databaseCore = file_get_contents($basePath . '/app/Core/Database.php') ?: '';
$commonJs = file_get_contents($basePath . '/public/assets/js/inventory-common.js') ?: '';
$formJs = file_get_contents($basePath . '/public/assets/js/movement-form.js') ?: '';
$movementsJs = file_get_contents($basePath . '/public/assets/js/movements.js') ?: '';

$staticChecks = [
    'Tabla folio_secuencias' => str_contains($schema, 'CREATE TABLE folio_secuencias'),
    'Restricción producto-almacén' => str_contains($schema, 'uq_existencias_producto_almacen'),
    'Clave de idempotencia' => str_contains($schema, 'uq_movimientos_usuario_idempotencia'),
    'Snapshots de stock' => str_contains($schema, 'stock_destino_resultante'),
    'Migración incremental 005' => str_contains($migration, 'sigimo_add_column_if_missing'),
    'Restricciones incrementales 005' => str_contains($migration, 'sigimo_add_constraint_if_missing')
        && str_contains($migration, 'chk_detalle_stock_origen_resultante'),
    'Endpoint de existencias' => str_contains($apiRoutes, "'/existencias'"),
    'Endpoint de entradas' => str_contains($apiRoutes, "'/movimientos/entradas'"),
    'Endpoint de salidas' => str_contains($apiRoutes, "'/movimientos/salidas'"),
    'Endpoint de transferencias' => str_contains($apiRoutes, "'/movimientos/transferencias'"),
    'Endpoint de anulación' => str_contains($apiRoutes, "'/movimientos/{id}/anulacion'"),
    'Endpoint de Kardex' => str_contains($apiRoutes, "'/kardex'"),
    'Páginas web de inventario' => str_contains($webRoutes, "'/existencias'") && str_contains($webRoutes, "'/movimientos/nuevo'"),
    'Bloqueo de existencias' => str_contains($service, 'lockStockRows'),
    'Reintentos de deadlock' => str_contains($service, 'deadlockRetries')
        && str_contains($databaseCore, 'isRetryableTransactionFailure'),
    'Anulación compensatoria' => str_contains($service, 'movimiento_compensado_id'),
    'Idempotencia con contenido equivalente' => str_contains($service, 'assertCreationReplay')
        && str_contains($service, 'sameDetails'),
    'Capacidad máxima de existencias' => str_contains($service, 'MAX_STOCK')
        && str_contains($service, 'assertStockCapacity'),
    'Replay concurrente de anulación' => str_contains($service, 'Dos anulaciones idénticas')
        && str_contains($service, "catch (ConflictException"),
    'Permiso alternativo de opciones' => str_contains($apiRoutes, 'movimientos.ver|movimientos.crear'),
    'Filtros conservan IDs con valor 1' => str_contains($commonJs, 'key === "page"'),
    'Entradas sin máximo de stock disponible' => str_contains($formJs, 'removeAttribute("max")'),
    'Historial incluye entidades inactivas' => str_contains($movementsJs, 'include_inactive'),
];

foreach ($staticChecks as $name => $passed) {
    inventoryCheckResult($results, $passed ? 'OK' : 'ERROR', $name, $passed ? 'Configurado' : 'No detectado');
}

inventoryCheckResult(
    $results,
    extension_loaded('pdo_mysql') ? 'OK' : 'WARN',
    'Extensión pdo_mysql',
    extension_loaded('pdo_mysql') ? 'Disponible' : 'No disponible; la prueba persistente requiere XAMPP/MySQL'
);

if ($verifyDatabase) {
    if (!is_file($basePath . '/vendor/autoload.php')) {
        inventoryCheckResult($results, 'ERROR', 'Autoloader de Composer', 'Ejecuta composer install');
    } elseif (!extension_loaded('pdo_mysql')) {
        inventoryCheckResult($results, 'ERROR', 'Verificación de base de datos', 'pdo_mysql no está disponible');
    } else {
        try {
            /** @var Application $application */
            $application = require $basePath . '/bootstrap/app.php';
            /** @var Database $database */
            $database = $application->container()->get(Database::class);
            $pdo = $database->connection();
            $requiredTables = ['existencias', 'movimientos', 'detalle_movimientos', 'folio_secuencias'];
            $placeholders = implode(',', array_fill(0, count($requiredTables), '?'));
            $statement = $pdo->prepare(
                "SELECT table_name FROM information_schema.tables
                 WHERE table_schema = DATABASE() AND table_name IN ({$placeholders})"
            );
            $statement->execute($requiredTables);
            $found = array_map('strval', $statement->fetchAll(PDO::FETCH_COLUMN));
            $missing = array_values(array_diff($requiredTables, $found));
            inventoryCheckResult(
                $results,
                $missing === [] ? 'OK' : 'ERROR',
                'Tablas de inventario',
                $missing === [] ? 'Todas disponibles' : 'Faltan: ' . implode(', ', $missing)
            );

            $requiredColumns = [
                ['movimientos', 'idempotency_key'],
                ['detalle_movimientos', 'stock_origen_anterior'],
                ['detalle_movimientos', 'stock_origen_resultante'],
                ['detalle_movimientos', 'stock_destino_anterior'],
                ['detalle_movimientos', 'stock_destino_resultante'],
            ];
            $missingColumns = [];
            $columnCheck = $pdo->prepare(
                'SELECT COUNT(*) FROM information_schema.columns
                 WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
            );
            foreach ($requiredColumns as [$table, $column]) {
                $columnCheck->execute([$table, $column]);
                if ((int) $columnCheck->fetchColumn() !== 1) $missingColumns[] = "{$table}.{$column}";
            }
            inventoryCheckResult(
                $results,
                $missingColumns === [] ? 'OK' : 'ERROR',
                'Columnas de la Etapa 05',
                $missingColumns === [] ? 'Todas disponibles' : 'Faltan: ' . implode(', ', $missingColumns)
            );

            $permissions = ['existencias.ver', 'kardex.ver', 'movimientos.ver', 'movimientos.crear', 'movimientos.anular'];
            $permissionStatement = $pdo->prepare(
                'SELECT COUNT(*) FROM permisos WHERE activo = 1 AND clave IN ('
                . implode(',', array_fill(0, count($permissions), '?')) . ')'
            );
            $permissionStatement->execute($permissions);
            $permissionCount = (int) $permissionStatement->fetchColumn();
            inventoryCheckResult(
                $results,
                $permissionCount === count($permissions) ? 'OK' : 'ERROR',
                'Permisos de inventario activos',
                "Detectados: {$permissionCount}/" . count($permissions)
            );

            $negative = (int) $pdo->query('SELECT COUNT(*) FROM existencias WHERE cantidad < 0')->fetchColumn();
            inventoryCheckResult(
                $results,
                $negative === 0 ? 'OK' : 'ERROR',
                'Existencias no negativas',
                $negative === 0 ? 'No se detectaron cantidades negativas' : "Filas inválidas: {$negative}"
            );

            $engineStatement = $pdo->prepare(
                "SELECT COUNT(*) FROM information_schema.tables
                 WHERE table_schema = DATABASE()
                   AND table_name IN ('existencias', 'movimientos', 'detalle_movimientos', 'folio_secuencias')
                   AND engine = 'InnoDB'"
            );
            $engineStatement->execute();
            $innodb = (int) $engineStatement->fetchColumn();
            inventoryCheckResult(
                $results,
                $innodb === 4 ? 'OK' : 'ERROR',
                'Motor transaccional InnoDB',
                "Tablas InnoDB: {$innodb}/4"
            );
        } catch (Throwable $exception) {
            inventoryCheckResult($results, 'ERROR', 'Verificación de base de datos', $exception->getMessage());
        }
    }
}

$labels = [
    'OK' => "\033[32m[OK]\033[0m",
    'WARN' => "\033[33m[WARN]\033[0m",
    'ERROR' => "\033[31m[ERROR]\033[0m",
];

fwrite(STDOUT, "SIGIMO - Verificación de inventario y movimientos\n");
fwrite(STDOUT, str_repeat('=', 100) . "\n");
foreach ($results as $result) {
    printf("%-16s %-48s %s\n", $labels[$result['status']], $result['name'], $result['detail']);
}
$errors = count(array_filter($results, static fn (array $item): bool => $item['status'] === 'ERROR'));
$warnings = count(array_filter($results, static fn (array $item): bool => $item['status'] === 'WARN'));
fwrite(STDOUT, str_repeat('-', 100) . "\n");
printf("Resultado: %d error(es), %d advertencia(s).\n", $errors, $warnings);
exit($errors === 0 ? 0 : 1);
