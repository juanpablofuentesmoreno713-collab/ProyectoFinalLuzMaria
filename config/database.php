<?php

declare(strict_types=1);

use App\Helpers\Env;

return [
    'driver' => 'mysql',
    'host' => (string) Env::get('DB_HOST', '127.0.0.1'),
    'port' => Env::int('DB_PORT', 3306),
    'database' => (string) Env::get('DB_DATABASE', 'sigimo'),
    'username' => (string) Env::get('DB_USERNAME', 'root'),
    'password' => (string) Env::get('DB_PASSWORD', ''),
    'socket' => (string) Env::get('DB_SOCKET', ''),
    'charset' => (string) Env::get('DB_CHARSET', 'utf8mb4'),
    'collation' => (string) Env::get('DB_COLLATION', 'utf8mb4_unicode_ci'),
    // Déjalo vacío para derivar el desfase actual de APP_TIMEZONE.
    'timezone' => (string) Env::get('DB_TIMEZONE', ''),
    'persistent' => Env::bool('DB_PERSISTENT', false),
    'health_required' => Env::bool('DB_HEALTH_REQUIRED', true),
];
