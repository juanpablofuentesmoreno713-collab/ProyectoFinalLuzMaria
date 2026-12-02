<?php

declare(strict_types=1);

$basePath = dirname(__DIR__);
$autoload = $basePath . '/vendor/autoload.php';

if (!is_file($autoload)) {
    fwrite(STDERR, "Falta vendor/autoload.php. Ejecuta composer install.\n");
    exit(1);
}

require $autoload;
define('SIGIMO_BASE_PATH', $basePath);
Tests\Support\TestEnvironment::configure($basePath);

try {
    $database = Tests\Support\TestDatabase::requireSafeDatabaseName();
    Tests\Support\TestDatabase::prepare(true);
    $pdo = Tests\Support\TestDatabase::pdo();
    $tables = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()"
    )->fetchColumn();
    printf("Base de pruebas reiniciada: %s (%d tabla(s)).\n", $database, $tables);
} catch (Throwable $exception) {
    fwrite(STDERR, '[ERROR] ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
