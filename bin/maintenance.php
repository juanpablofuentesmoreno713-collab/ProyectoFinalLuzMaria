<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Environment;

$basePath = dirname(__DIR__);
require_once $basePath . '/app/Helpers/Env.php';
require_once $basePath . '/app/Core/Environment.php';
require_once $basePath . '/app/Core/Config.php';

Environment::load($basePath . '/.env');
$config = new Config($basePath . '/config');
$command = strtolower((string) ($argv[1] ?? 'status'));
$message = 'SIGIMO se encuentra temporalmente en mantenimiento. Intenta nuevamente más tarde.';

foreach (array_slice($argv, 2) as $argument) {
    if (str_starts_with($argument, '--message=')) {
        $candidate = trim(substr($argument, strlen('--message=')));
        if ($candidate !== '') {
            $message = function_exists('mb_substr')
                ? mb_substr($candidate, 0, 240)
                : substr($candidate, 0, 240);
        }
    }
}

$configured = trim((string) $config->get('app.maintenance_file', 'storage/maintenance.flag'));
if ($configured === '') {
    fwrite(STDERR, "APP_MAINTENANCE_FILE no puede estar vacío.\n");
    exit(1);
}

$file = $configured;
if (!str_starts_with($file, '/') && !preg_match('/^[A-Za-z]:[\\\\\/]/', $file)) {
    $file = $basePath . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $file);
}

switch ($command) {
    case 'on':
        $directory = dirname($file);
        if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
            fwrite(STDERR, "No fue posible crear {$directory}.\n");
            exit(1);
        }

        $payload = json_encode([
            'message' => $message,
            'started_at' => (new DateTimeImmutable())->format(DATE_ATOM),
            'host' => gethostname() ?: 'desconocido',
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $temporary = $file . '.' . bin2hex(random_bytes(6)) . '.tmp';

        if (file_put_contents($temporary, $payload . PHP_EOL, LOCK_EX) === false) {
            fwrite(STDERR, "No fue posible escribir el archivo temporal.\n");
            exit(1);
        }
        @chmod($temporary, 0660);

        if (!rename($temporary, $file)) {
            @unlink($temporary);
            fwrite(STDERR, "No fue posible activar el modo mantenimiento.\n");
            exit(1);
        }

        fwrite(STDOUT, "Modo mantenimiento activado: {$file}\n");
        exit(0);

    case 'off':
        if (is_file($file) && !unlink($file)) {
            fwrite(STDERR, "No fue posible desactivar el modo mantenimiento.\n");
            exit(1);
        }

        fwrite(STDOUT, "Modo mantenimiento desactivado.\n");
        exit(0);

    case 'status':
        if (!is_file($file)) {
            fwrite(STDOUT, "Modo mantenimiento: INACTIVO\n");
            exit(0);
        }

        $raw = file_get_contents($file);
        fwrite(STDOUT, "Modo mantenimiento: ACTIVO\n");
        if (is_string($raw) && trim($raw) !== '') {
            fwrite(STDOUT, trim($raw) . PHP_EOL);
        }
        exit(0);

    default:
        fwrite(STDERR, "Uso: php bin/maintenance.php on|off|status [--message=texto]\n");
        exit(2);
}
