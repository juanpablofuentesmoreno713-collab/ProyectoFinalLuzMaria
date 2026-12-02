<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Config;
use App\Core\Container;
use App\Core\Database;
use App\Core\Environment;
use App\Core\Router;
use App\Core\Session\NativeSessionStore;
use App\Core\Session\SessionStoreInterface;
use App\Core\SessionManager;
use App\Core\View;
use App\Helpers\CookieHelper;
use App\Helpers\Logger;
use App\Helpers\Url;
use App\Security\CsrfTokenManager;
use App\Services\AuthService;
use App\Services\Mail\LogMailer;
use App\Services\Mail\MailerInterface;
use App\Services\Mail\PHPMailerMailer;
use App\Services\PreferenceService;
use App\Services\Storage\FTPService;
use App\Services\Storage\LocalStorageService;
use App\Services\Storage\PathGuard;
use App\Services\Storage\RemoteStorageInterface;

$basePath = dirname(__DIR__);
$autoload = $basePath . '/vendor/autoload.php';

if (!is_file($autoload)) {
    throw new RuntimeException(
        'No existe vendor/autoload.php. Ejecuta "composer install" desde la raíz del proyecto.'
    );
}

require $autoload;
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
$database = new Database($config, $logger);
$sessionStore = new NativeSessionStore($config);
$session = new SessionManager($sessionStore, $config);
$csrf = new CsrfTokenManager($session);
$url = new Url($config);
$cookieHelper = new CookieHelper($config);
$preferenceService = new PreferenceService($cookieHelper, $config);
$pathGuard = new PathGuard();
$storageDriver = strtolower((string) $config->get('storage.driver', 'local'));
$remoteStorage = match ($storageDriver) {
    'local' => new LocalStorageService($config, $logger, $pathGuard),
    'ftp' => new FTPService($config, $logger, $pathGuard),
    default => throw new RuntimeException('EVIDENCE_STORAGE_DRIVER debe ser local o ftp.'),
};
$mailTransport = strtolower((string) $config->get('mail.transport', 'log'));
$mailer = match ($mailTransport) {
    'log' => new LogMailer($config, $logger),
    'smtp' => new PHPMailerMailer($config, $logger),
    default => throw new RuntimeException('MAIL_TRANSPORT debe ser log o smtp.'),
};
$view = new View($config, $basePath . '/resources/views', $session, $csrf, $preferenceService);
$router = new Router($container);

$container->instance(Config::class, $config);
$container->instance(Container::class, $container);
$container->instance(Logger::class, $logger);
$container->instance(Database::class, $database);
$container->instance(SessionStoreInterface::class, $sessionStore);
$container->instance(NativeSessionStore::class, $sessionStore);
$container->instance(SessionManager::class, $session);
$container->instance(CsrfTokenManager::class, $csrf);
$container->instance(Url::class, $url);
$container->instance(CookieHelper::class, $cookieHelper);
$container->instance(PreferenceService::class, $preferenceService);
$container->instance(PathGuard::class, $pathGuard);
$container->instance(RemoteStorageInterface::class, $remoteStorage);
$container->instance($remoteStorage::class, $remoteStorage);
$container->instance(MailerInterface::class, $mailer);
$container->instance(View::class, $view);
$container->instance(Router::class, $router);

// AuthService mantiene una caché únicamente durante la solicitud actual.
$authService = $container->get(AuthService::class);
$container->instance(AuthService::class, $authService);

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
