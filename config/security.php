<?php

declare(strict_types=1);

use App\Helpers\Env;

return [
    'app_key' => (string) Env::get('APP_KEY', ''),
    'session_name' => (string) Env::get('SESSION_NAME', 'sigimo_session'),
    'session_lifetime_minutes' => Env::int('SESSION_LIFETIME', 30),
    'same_site' => (string) Env::get('SESSION_SAME_SITE', 'Lax'),
    'secure_cookies' => Env::bool('SESSION_SECURE_COOKIE', false),
];
