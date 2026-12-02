<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Config;
use App\Core\Database;
use App\Helpers\Logger;
use PDO;
use PDOException;
use RuntimeException;

final class TestDatabase
{
    private static bool $prepared = false;
    private static ?Config $config = null;
    private static ?Database $database = null;

    public static function isAvailable(): bool
    {
        if (!extension_loaded('pdo_mysql')) {
            return false;
        }

        try {
            self::pdo()->query('SELECT 1')->fetchColumn();
            return true;
        } catch (PDOException) {
            return false;
        }
    }

    public static function requireSafeDatabaseName(): string
    {
        $name = TestEnvironment::value('TEST_DB_DATABASE', 'sigimo_test');
        if (preg_match('/^[A-Za-z0-9_]+_test$/', $name) !== 1) {
            throw new RuntimeException('TEST_DB_DATABASE debe terminar en _test para impedir pérdida de datos reales.');
        }

        return $name;
    }

    public static function prepare(bool $force = false): void
    {
        if (self::$prepared && !$force) {
            return;
        }

        self::requireSafeDatabaseName();
        $pdo = self::pdo();
        SqlScriptRunner::executeFile($pdo, SIGIMO_BASE_PATH . '/database/schema.sql');
        SqlScriptRunner::executeFile($pdo, SIGIMO_BASE_PATH . '/database/seeds.sql');
        self::$prepared = true;
    }

    public static function database(): Database
    {
        if (self::$database instanceof Database) {
            return self::$database;
        }

        self::$config = new Config(SIGIMO_BASE_PATH . '/config');
        $logger = new Logger(SIGIMO_BASE_PATH . '/storage/temp/phpunit-database.log');
        self::$database = new Database(self::$config, $logger);

        return self::$database;
    }

    public static function config(): Config
    {
        if (!self::$config instanceof Config) {
            self::database();
        }

        return self::$config;
    }

    public static function pdo(): PDO
    {
        return self::database()->connection();
    }

    public static function resetConnection(): void
    {
        self::$database = null;
        self::$config = null;
    }
}
