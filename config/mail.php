<?php

declare(strict_types=1);

use App\Helpers\Env;

return [
    'host' => (string) Env::get('MAIL_HOST', ''),
    'port' => Env::int('MAIL_PORT', 587),
    'username' => (string) Env::get('MAIL_USERNAME', ''),
    'password' => (string) Env::get('MAIL_PASSWORD', ''),
    'encryption' => (string) Env::get('MAIL_ENCRYPTION', 'tls'),
    'from_address' => (string) Env::get('MAIL_FROM_ADDRESS', 'noreply@example.test'),
    'from_name' => (string) Env::get('MAIL_FROM_NAME', 'SIGIMO'),
];
