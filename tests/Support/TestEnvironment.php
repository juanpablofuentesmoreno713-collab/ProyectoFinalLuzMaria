<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Environment;

final class TestEnvironment
{
    /** @var array<string, string> */
    private const DEFAULTS = [
        'APP_NAME' => 'SIGIMO Tests',
        'APP_ENV' => 'testing',
        'APP_DEBUG' => 'false',
        'APP_URL' => 'http://127.0.0.1',
        'APP_BASE_PATH' => '',
        'APP_TIMEZONE' => 'America/Mexico_City',
        'APP_LOCALE' => 'es_MX',
        'APP_KEY' => 'testing-key-change-me-0123456789abcdef',
        'TEST_DB_HOST' => '127.0.0.1',
        'TEST_DB_PORT' => '3306',
        'TEST_DB_DATABASE' => 'sigimo_test',
        'TEST_DB_USERNAME' => 'sigimo_test',
        'TEST_DB_PASSWORD' => 'sigimo_test',
        'TEST_DB_SOCKET' => '',
        'TEST_DB_CHARSET' => 'utf8mb4',
        'DB_TIMEZONE' => '',
        'DB_PERSISTENT' => 'false',
        'DB_HEALTH_REQUIRED' => 'true',
        'MAIL_TRANSPORT' => 'log',
        'MAIL_LOG_PATH' => 'storage/temp/test-mail',
        'EVIDENCE_STORAGE_DRIVER' => 'local',
        'EVIDENCE_LOCAL_ROOT' => 'storage/temp/test-remote',
        'LOG_LEVEL' => 'debug',
        'LOG_FILE' => 'storage/temp/phpunit.log',
        'SESSION_SECURE_COOKIE' => 'false',
        'HSTS_ENABLED' => 'false',
        'CHART_JS_URL' => 'https://cdn.jsdelivr.net/npm/chart.js@4.6.2/dist/chart.umd.min.js',
    ];

    public static function configure(string $basePath): void
    {
        Environment::load($basePath . '/.env.testing');

        foreach (self::DEFAULTS as $key => $value) {
            if (getenv($key) === false && !array_key_exists($key, $_ENV) && !array_key_exists($key, $_SERVER)) {
                self::set($key, $value);
            }
        }

        $mapping = [
            'TEST_DB_HOST' => 'DB_HOST',
            'TEST_DB_PORT' => 'DB_PORT',
            'TEST_DB_DATABASE' => 'DB_DATABASE',
            'TEST_DB_USERNAME' => 'DB_USERNAME',
            'TEST_DB_PASSWORD' => 'DB_PASSWORD',
            'TEST_DB_SOCKET' => 'DB_SOCKET',
            'TEST_DB_CHARSET' => 'DB_CHARSET',
        ];

        foreach ($mapping as $source => $target) {
            $value = self::value($source, self::DEFAULTS[$source] ?? '');
            self::set($target, $value);
        }

        date_default_timezone_set(self::value('APP_TIMEZONE', 'America/Mexico_City'));
    }

    public static function value(string $key, string $default = ''): string
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        return is_string($value) ? $value : $default;
    }

    public static function set(string $key, string $value): void
    {
        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}
