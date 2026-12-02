<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Application;
use App\Core\Config;
use App\Core\Container;
use App\Core\Database;
use App\Core\Router;
use App\Core\Session\ArraySessionStore;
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
use App\Services\PreferenceService;
use App\Services\Storage\LocalStorageService;
use App\Services\Storage\PathGuard;
use App\Services\Storage\RemoteStorageInterface;

final class ApplicationFactory
{
    public static function create(): TestApplicationContext
    {
        $config = new Config(SIGIMO_BASE_PATH . '/config');
        $logger = new Logger(SIGIMO_BASE_PATH . '/storage/temp/phpunit-application.log');
        $container = new Container();
        $database = new Database($config, $logger);
        $store = new ArraySessionStore();
        $session = new SessionManager($store, $config);
        $csrf = new CsrfTokenManager($session);
        $url = new Url($config);
        $cookies = new CookieHelper($config);
        $preferences = new PreferenceService($cookies, $config);
        $pathGuard = new PathGuard();
        $storage = new LocalStorageService($config, $logger, $pathGuard);
        $mailer = new LogMailer($config, $logger);
        $view = new View($config, SIGIMO_BASE_PATH . '/resources/views', $session, $csrf, $preferences);
        $router = new Router($container);

        $container->instance(Config::class, $config);
        $container->instance(Container::class, $container);
        $container->instance(Logger::class, $logger);
        $container->instance(Database::class, $database);
        $container->instance(SessionStoreInterface::class, $store);
        $container->instance(ArraySessionStore::class, $store);
        $container->instance(SessionManager::class, $session);
        $container->instance(CsrfTokenManager::class, $csrf);
        $container->instance(Url::class, $url);
        $container->instance(CookieHelper::class, $cookies);
        $container->instance(PreferenceService::class, $preferences);
        $container->instance(PathGuard::class, $pathGuard);
        $container->instance(RemoteStorageInterface::class, $storage);
        $container->instance(LocalStorageService::class, $storage);
        $container->instance(MailerInterface::class, $mailer);
        $container->instance(LogMailer::class, $mailer);
        $container->instance(View::class, $view);
        $container->instance(Router::class, $router);
        $container->instance(AuthService::class, $container->get(AuthService::class));

        $webRoutes = require SIGIMO_BASE_PATH . '/routes/web.php';
        $apiRoutes = require SIGIMO_BASE_PATH . '/routes/api.php';
        $webRoutes($router);
        $apiRoutes($router);

        $application = new Application(
            SIGIMO_BASE_PATH,
            $config,
            $container,
            $router,
            $view,
            $logger
        );

        return new TestApplicationContext($application, $container, $config, $session, $csrf);
    }
}
