<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Config;
use App\DAO\LoginAttemptDAO;

$basePath = dirname(__DIR__);

if (!is_file($basePath . '/vendor/autoload.php')) {
    fwrite(STDERR, "Falta vendor/autoload.php. Ejecuta composer install.\n");
    exit(1);
}

/** @var Application $application */
$application = require $basePath . '/bootstrap/app.php';
/** @var Config $config */
$config = $application->container()->get(Config::class);
/** @var LoginAttemptDAO $attempts */
$attempts = $application->container()->get(LoginAttemptDAO::class);
$retentionDays = max(1, (int) $config->get('security.login_attempt_retention_days', 30));
$cutoff = (new \DateTimeImmutable())->modify("-{$retentionDays} days");

try {
    $deleted = $attempts->deleteOlderThan($cutoff);
    fwrite(STDOUT, "[OK] Intentos eliminados: {$deleted}. Corte: {$cutoff->format('Y-m-d H:i:s')}\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "[ERROR] {$exception->getMessage()}\n");
    exit(1);
}
