<?php

declare(strict_types=1);

use App\Helpers\Env;

$extensions = array_values(array_filter(array_map(
    static fn (string $value): string => strtolower(trim($value)),
    explode(',', (string) Env::get('EVIDENCE_ALLOWED_EXTENSIONS', 'pdf,jpg,jpeg,png,webp'))
)));

return [
    // local permite desarrollar y probar sin un servidor externo. ftp utiliza
    // FTPService y respeta FTP_TLS para seleccionar FTPS explícito.
    'driver' => strtolower((string) Env::get('EVIDENCE_STORAGE_DRIVER', 'local')),
    'local_root' => (string) Env::get('EVIDENCE_LOCAL_ROOT', 'storage/remote'),
    'temp_path' => (string) Env::get('TEMP_PATH', 'storage/temp'),
    'exports_path' => (string) Env::get('EXPORTS_PATH', 'storage/exports'),
    'evidence' => [
        'max_bytes' => max(1024, Env::int('EVIDENCE_MAX_BYTES', 10485760)),
        'max_per_movement' => max(1, Env::int('EVIDENCE_MAX_PER_MOVEMENT', 20)),
        'allowed_extensions' => $extensions,
        'movement_directory' => (string) Env::get('EVIDENCE_MOVEMENT_DIRECTORY', 'movimientos'),
        'trash_directory' => (string) Env::get('EVIDENCE_TRASH_DIRECTORY', '.sigimo-trash'),
        'temporary_directory' => (string) Env::get('EVIDENCE_TEMP_DIRECTORY', '.sigimo-temp'),
        'verify_download_checksum' => Env::bool('EVIDENCE_VERIFY_DOWNLOAD_CHECKSUM', true),
        'default_per_page' => max(1, Env::int('EVIDENCE_DEFAULT_PER_PAGE', 15)),
        'max_per_page' => max(1, Env::int('EVIDENCE_MAX_PER_PAGE', 100)),
    ],
    'ftp' => [
        'host' => (string) Env::get('FTP_HOST', ''),
        'port' => Env::int('FTP_PORT', 21),
        'username' => (string) Env::get('FTP_USERNAME', ''),
        'password' => (string) Env::get('FTP_PASSWORD', ''),
        'root' => (string) Env::get('FTP_ROOT', '/sigimo'),
        'passive' => Env::bool('FTP_PASSIVE', true),
        'tls' => Env::bool('FTP_TLS', true),
        'allow_plain' => Env::bool('FTP_ALLOW_PLAIN', false),
        'timeout' => Env::int('FTP_TIMEOUT', 30),
    ],
];
