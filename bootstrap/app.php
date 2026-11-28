<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Config;
use App\Core\Container;
use App\Core\Database;
use App\Core\Environment;
use App\Core\Router;
use App\Core\View;
use App\Helpers\Logger;

$basePath = dirname(__DIR__);
$autoload = $basePath . '/vendor/autoload.php';

if (!is_file($autoload)) {
    throw new RuntimeException(
        'No existe vendor/autoload.php. Ejecuta "composer install" desde la raíz del proyecto.'
    );
}

require $autoload;

// Carga .env sin fallar cuando todavía no se ha creado. Las variables externas
// de Apache o del sistema operativo tienen prioridad sobre el archivo local.
Environment::load($basePath . '/.env');

$config = new Config($basePath . '/config');

date_default_timezone_set((string) $config->get('app.timezone', 'America/Mexico_City'));
error_reporting(E_ALL);
ini_set('display_errors', (bool) $config->get('app.debug', false) ? '1' : '0');
ini_set('log_errors', '1');

$logFile = (string) $config->get('logging.file', 'storage/logs/app.log');

if (!str_starts_with($logFile, '/') && !preg_match('/^[A-Za-z]:[\\\\\/]/', $logFile)) {
    $logFile = $basePath . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $logFile);
}

$logger = new Logger($logFile);
$container = new Container();
$view = new View($config, $basePath . '/resources/views');
$router = new Router($container);
$database = new Database($config, $logger);

$container->instance(Config::class, $config);
$container->instance(Container::class, $container);
$container->instance(Logger::class, $logger);
$container->instance(View::class, $view);
$container->instance(Router::class, $router);
$container->instance(Database::class, $database);

$webRoutes = require $basePath . '/routes/web.php';
$apiRoutes = require $basePath . '/routes/api.php';

$webRoutes($router);
$apiRoutes($router);

return new Application(
    $basePath,
    $config,
    $container,
    $router,
    $view,
    $logger
);
