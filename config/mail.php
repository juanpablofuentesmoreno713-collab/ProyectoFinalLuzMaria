<?php

declare(strict_types=1);

use App\Helpers\Env;

return [
    'transport' => strtolower((string) Env::get('MAIL_TRANSPORT', 'log')),
    'host' => (string) Env::get('MAIL_HOST', ''),
    'port' => Env::int('MAIL_PORT', 587),
    'auth' => Env::bool('MAIL_AUTH', true),
    'username' => (string) Env::get('MAIL_USERNAME', ''),
    'password' => (string) Env::get('MAIL_PASSWORD', ''),
    'encryption' => strtolower((string) Env::get('MAIL_ENCRYPTION', 'tls')),
    'timeout_seconds' => Env::int('MAIL_TIMEOUT', 15),
    'verify_peer' => Env::bool('MAIL_VERIFY_PEER', true),
    'debug_level' => Env::int('MAIL_DEBUG', 0),
    'from_address' => (string) Env::get('MAIL_FROM_ADDRESS', 'noreply@example.test'),
    'from_name' => (string) Env::get('MAIL_FROM_NAME', 'SIGIMO'),
    'reply_to_address' => (string) Env::get('MAIL_REPLY_TO_ADDRESS', ''),
    'reply_to_name' => (string) Env::get('MAIL_REPLY_TO_NAME', 'SIGIMO'),
    'log_path' => (string) Env::get('MAIL_LOG_PATH', 'storage/mail'),
    'password_reset_ttl_minutes' => Env::int('PASSWORD_RESET_TTL_MINUTES', 30),
    'password_change_ttl_minutes' => Env::int('PASSWORD_CHANGE_TTL_MINUTES', 20),
    'token_retention_days' => Env::int('PASSWORD_TOKEN_RETENTION_DAYS', 30),
];
