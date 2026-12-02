<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Config;
use App\DAO\PasswordTokenDAO;

$basePath = dirname(__DIR__);
if (!is_file($basePath . '/vendor/autoload.php')) {
    fwrite(STDERR, "Falta vendor/autoload.php. Ejecuta composer install.\n");
    exit(1);
}

/** @var Application $application */
$application = require $basePath . '/bootstrap/app.php';
/** @var Config $config */
$config = $application->container()->get(Config::class);
/** @var PasswordTokenDAO $dao */
$dao = $application->container()->get(PasswordTokenDAO::class);
$days = max(1, (int) $config->get('mail.token_retention_days', 30));
$cutoff = new DateTimeImmutable("-{$days} days");
$deleted = $dao->cleanup($cutoff);
printf("Se eliminaron %d registro(s) anteriores a %s.\n", $deleted, $cutoff->format('Y-m-d H:i:s'));
