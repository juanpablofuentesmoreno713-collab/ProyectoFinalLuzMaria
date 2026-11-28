<?php

declare(strict_types=1);

/**
 * Verificador de requisitos de SIGIMO.
 *
 * Uso:
 *   php bin/check.php
 *   php bin/check.php --db
 */

$basePath = dirname(__DIR__);
$verifyDatabase = in_array('--db', $argv, true);
$results = [];

/** @param 'OK'|'WARN'|'ERROR' $status */
function addResult(array &$results, string $status, string $name, string $detail): void
{
    $results[] = compact('status', 'name', 'detail');
}

addResult(
    $results,
    version_compare(PHP_VERSION, '8.2.0', '>=') ? 'OK' : 'ERROR',
    'PHP >= 8.2',
    'Detectado: ' . PHP_VERSION
);

foreach (['pdo', 'pdo_mysql', 'session', 'json', 'openssl', 'filter'] as $extension) {
    addResult(
        $results,
        extension_loaded($extension) ? 'OK' : 'ERROR',
        "Extensión {$extension}",
        extension_loaded($extension) ? 'Disponible' : 'No está habilitada en php.ini'
    );
}

$requiredFiles = [
    'composer.json',
    '.env.example',
    'public/index.php',
    'public/.htaccess',
    'database/schema.sql',
    'database/seeds.sql',
    'database/migrations/003_auth_security.sql',
    'app/Services/AuthService.php',
    'app/Middleware/AuthMiddleware.php',
    'app/Middleware/CsrfMiddleware.php',
    'resources/views/auth/login.php',
];

foreach ($requiredFiles as $file) {
    $exists = is_file($basePath . '/' . $file);
    addResult($results, $exists ? 'OK' : 'ERROR', "Archivo {$file}", $exists ? 'Existe' : 'Falta');
}

addResult(
    $results,
    is_file($basePath . '/.env') ? 'OK' : 'WARN',
    'Archivo .env',
    is_file($basePath . '/.env')
        ? 'Configuración local encontrada'
        : 'Copia .env.example como .env y completa los valores'
);

addResult(
    $results,
    is_file($basePath . '/vendor/autoload.php') ? 'OK' : 'ERROR',
    'Autoload de Composer',
    is_file($basePath . '/vendor/autoload.php')
        ? 'vendor/autoload.php disponible'
        : 'Ejecuta composer install'
);

foreach (['storage/logs', 'storage/cache', 'storage/temp', 'storage/exports'] as $directory) {
    $path = $basePath . '/' . $directory;
    $writable = is_dir($path) && is_writable($path);
    addResult(
        $results,
        $writable ? 'OK' : 'ERROR',
        "Directorio {$directory}",
        $writable ? 'Escribible' : 'Debe existir y permitir escritura a PHP/Apache'
    );
}

if ($verifyDatabase) {
    if (!is_file($basePath . '/vendor/autoload.php')) {
        addResult($results, 'ERROR', 'Conexión de base de datos', 'No se puede probar sin composer install');
    } else {
        try {
            /** @var App\Core\Application $application */
            $application = require $basePath . '/bootstrap/app.php';
            /** @var App\Core\Database $database */
            $database = $application->container()->get(App\Core\Database::class);
            $statement = $database->connection()->query('SELECT DATABASE() AS db, VERSION() AS version');
            $row = $statement->fetch();
            addResult(
                $results,
                'OK',
                'Conexión de base de datos',
                sprintf('Base: %s | Servidor: %s', $row['db'] ?? 'desconocida', $row['version'] ?? 'desconocido')
            );
        } catch (Throwable $exception) {
            addResult($results, 'ERROR', 'Conexión de base de datos', $exception->getMessage());
        }
    }
}

$labels = [
    'OK' => "\033[32m[OK]\033[0m",
    'WARN' => "\033[33m[WARN]\033[0m",
    'ERROR' => "\033[31m[ERROR]\033[0m",
];

fwrite(STDOUT, "SIGIMO - Verificación de requisitos\n");
fwrite(STDOUT, str_repeat('=', 72) . "\n");

foreach ($results as $result) {
    printf("%-16s %-30s %s\n", $labels[$result['status']], $result['name'], $result['detail']);
}

$errors = count(array_filter($results, static fn (array $item): bool => $item['status'] === 'ERROR'));
$warnings = count(array_filter($results, static fn (array $item): bool => $item['status'] === 'WARN'));

fwrite(STDOUT, str_repeat('-', 72) . "\n");
printf("Resultado: %d error(es), %d advertencia(s).\n", $errors, $warnings);

exit($errors === 0 ? 0 : 1);
