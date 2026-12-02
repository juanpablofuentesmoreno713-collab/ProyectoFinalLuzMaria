<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Config;
use App\Core\Container;
use App\Core\Database;
use App\Core\Session\ArraySessionStore;
use App\Core\Session\SessionStoreInterface;
use App\Core\SessionManager;
use App\Helpers\CookieHelper;
use App\Helpers\Logger;
use App\Helpers\Url;
use App\Security\CsrfTokenManager;
use App\Services\Mail\LogMailer;
use App\Services\Mail\MailerInterface;
use App\Services\Storage\LocalStorageService;
use App\Services\Storage\PathGuard;
use App\Services\Storage\RemoteStorageInterface;
use PDO;
use PHPUnit\Framework\TestCase;

abstract class DatabaseTestCase extends TestCase
{
    protected Database $database;
    protected Config $config;
    protected PDO $pdo;
    protected Container $container;
    protected FixtureFactory $fixtures;
    protected bool $transactional = true;

    protected function setUp(): void
    {
        parent::setUp();

        if (!extension_loaded('pdo_mysql')) {
            self::markTestSkipped('La extensión pdo_mysql no está disponible.');
        }

        if (!TestDatabase::isAvailable()) {
            self::markTestSkipped('La base definida por TEST_DB_* no está disponible.');
        }

        TestDatabase::prepare();
        $this->database = TestDatabase::database();
        $this->config = TestDatabase::config();
        $this->pdo = $this->database->connection();

        if ($this->transactional && !$this->pdo->inTransaction()) {
            $this->pdo->beginTransaction();
        }

        $logger = new Logger(SIGIMO_BASE_PATH . '/storage/temp/phpunit.log');
        $sessionStore = new ArraySessionStore();
        $session = new SessionManager($sessionStore, $this->config);
        $csrf = new CsrfTokenManager($session);
        $url = new Url($this->config);
        $cookies = new CookieHelper($this->config);
        $pathGuard = new PathGuard();
        $storage = new LocalStorageService($this->config, $logger, $pathGuard);
        $mailer = new LogMailer($this->config, $logger);

        $this->container = new Container();
        $this->container->instance(Config::class, $this->config);
        $this->container->instance(Database::class, $this->database);
        $this->container->instance(Logger::class, $logger);
        $this->container->instance(SessionStoreInterface::class, $sessionStore);
        $this->container->instance(ArraySessionStore::class, $sessionStore);
        $this->container->instance(SessionManager::class, $session);
        $this->container->instance(CsrfTokenManager::class, $csrf);
        $this->container->instance(Url::class, $url);
        $this->container->instance(CookieHelper::class, $cookies);
        $this->container->instance(PathGuard::class, $pathGuard);
        $this->container->instance(RemoteStorageInterface::class, $storage);
        $this->container->instance(LocalStorageService::class, $storage);
        $this->container->instance(MailerInterface::class, $mailer);
        $this->container->instance(LogMailer::class, $mailer);
        $this->fixtures = new FixtureFactory($this->pdo);
    }

    protected function tearDown(): void
    {
        if (isset($this->pdo) && $this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }

        parent::tearDown();
    }

    protected function service(string $class): object
    {
        return $this->container->get($class);
    }
}
