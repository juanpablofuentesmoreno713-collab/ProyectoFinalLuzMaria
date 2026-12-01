<?php

declare(strict_types=1);

use App\Helpers\Env;

return [
    'name' => (string) Env::get('APP_NAME', 'SIGIMO'),
    'version' => '0.9.0',
    'environment' => (string) Env::get('APP_ENV', 'local'),
    'debug' => Env::bool('APP_DEBUG', false),
    'url' => rtrim((string) Env::get('APP_URL', 'http://sigimo.test'), '/'),
    'base_path' => rtrim((string) Env::get('APP_BASE_PATH', ''), '/'),
    'timezone' => (string) Env::get('APP_TIMEZONE', 'America/Mexico_City'),
    'locale' => (string) Env::get('APP_LOCALE', 'es_MX'),
];
