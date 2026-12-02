<?php

declare(strict_types=1);

$basePath = dirname(__DIR__);
define('SIGIMO_BASE_PATH', $basePath);

$autoload = $basePath . '/vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "Falta vendor/autoload.php. Ejecuta composer install antes de PHPUnit.\n");
    exit(1);
}

require $autoload;

Tests\Support\TestEnvironment::configure($basePath);

foreach (['storage/temp', 'storage/temp/test-mail', 'storage/temp/test-remote', 'build/logs'] as $directory) {
    $path = $basePath . '/' . $directory;
    if (!is_dir($path)) {
        mkdir($path, 0775, true);
    }
}
