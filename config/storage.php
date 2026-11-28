<?php

declare(strict_types=1);

use App\Helpers\Env;

return [
    'ftp' => [
        'host' => (string) Env::get('FTP_HOST', ''),
        'port' => Env::int('FTP_PORT', 21),
        'username' => (string) Env::get('FTP_USERNAME', ''),
        'password' => (string) Env::get('FTP_PASSWORD', ''),
        'root' => (string) Env::get('FTP_ROOT', '/sigimo'),
        'passive' => Env::bool('FTP_PASSIVE', true),
        'tls' => Env::bool('FTP_TLS', true),
        'timeout' => Env::int('FTP_TIMEOUT', 30),
    ],
    'exports_path' => (string) Env::get('EXPORTS_PATH', 'storage/exports'),
    'temp_path' => (string) Env::get('TEMP_PATH', 'storage/temp'),
];
