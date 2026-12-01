<?php

declare(strict_types=1);

use App\Core\Application;
use App\Services\Storage\RemoteStorageInterface;

$basePath = dirname(__DIR__);

if (!is_file($basePath . '/vendor/autoload.php')) {
    fwrite(STDERR, "Falta vendor/autoload.php. Ejecuta composer install.\n");
    exit(1);
}

/** @var Application $application */
$application = require $basePath . '/bootstrap/app.php';
/** @var RemoteStorageInterface $storage */
$storage = $application->container()->get(RemoteStorageInterface::class);
$token = date('YmdHis') . '-' . bin2hex(random_bytes(5));
$directory = 'diagnosticos/storage-' . $token;
$remoteA = $directory . '/origen.bin';
$remoteB = $directory . '/renombrado.bin';
$local = $basePath . '/storage/temp/storage-test-' . $token . '.bin';
$download = $basePath . '/storage/temp/storage-test-download-' . $token . '.bin';
$content = random_bytes(2048);
file_put_contents($local, $content);
$exitCode = 0;

try {
    $storage->connect();
    printf("Transporte: %s\n", strtoupper($storage->driver()));
    $storage->createDirectory($directory);
    $storage->upload($local, $remoteA);

    if ($storage->size($remoteA) !== strlen($content)) {
        throw new RuntimeException('El tamaño remoto no coincide.');
    }

    $storage->rename($remoteA, $remoteB);
    $storage->download($remoteB, $download);

    if (!hash_equals(hash('sha256', $content), hash_file('sha256', $download) ?: '')) {
        throw new RuntimeException('El contenido descargado no coincide.');
    }

    $storage->delete($remoteB);
    $storage->deleteDirectory($directory);
    fwrite(STDOUT, "[OK] Ciclo conectar, crear, subir, listar, renombrar, descargar y eliminar.\n");
} catch (Throwable $exception) {
    fwrite(STDERR, '[FAIL] ' . $exception->getMessage() . PHP_EOL);

    try {
        if ($storage->exists($remoteA) && !$storage->isDirectory($remoteA)) {
            $storage->delete($remoteA);
        }
        if ($storage->exists($remoteB) && !$storage->isDirectory($remoteB)) {
            $storage->delete($remoteB);
        }
        if ($storage->isDirectory($directory) && $storage->list($directory) === []) {
            $storage->deleteDirectory($directory);
        }
    } catch (Throwable) {
    }

    $exitCode = 1;
} finally {
    $storage->close();
    @unlink($local);
    @unlink($download);
}

exit($exitCode);
