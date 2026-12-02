<?php

declare(strict_types=1);

use App\Helpers\Env;

$defaultContentSecurityPolicy = "default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; "
    . "object-src 'none'; img-src 'self' data:; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
    . "script-src 'self' https://cdn.jsdelivr.net; connect-src 'self'";

$contentSecurityPolicy = trim((string) Env::get('CONTENT_SECURITY_POLICY', ''));

return [
    'app_key' => (string) Env::get('APP_KEY', ''),
    'session_name' => (string) Env::get('SESSION_NAME', 'sigimo_session'),
    'session_lifetime_minutes' => Env::int('SESSION_LIFETIME', 30),
    'session_absolute_lifetime_minutes' => Env::int('SESSION_ABSOLUTE_LIFETIME', 480),
    'session_cookie_lifetime_seconds' => Env::int('SESSION_COOKIE_LIFETIME', 0),
    'session_cookie_path' => (string) Env::get('SESSION_COOKIE_PATH', '/'),
    'session_cookie_domain' => (string) Env::get('SESSION_COOKIE_DOMAIN', ''),
    'same_site' => (string) Env::get('SESSION_SAME_SITE', 'Lax'),
    'secure_cookies' => Env::bool('SESSION_SECURE_COOKIE', false),
    'login_max_attempts_email' => Env::int('LOGIN_MAX_ATTEMPTS_EMAIL', 5),
    'login_max_attempts_ip' => Env::int('LOGIN_MAX_ATTEMPTS_IP', 20),
    'login_window_minutes' => Env::int('LOGIN_WINDOW_MINUTES', 15),
    'login_attempt_retention_days' => Env::int('LOGIN_ATTEMPT_RETENTION_DAYS', 30),
    'password_min_length' => Env::int('PASSWORD_MIN_LENGTH', 12),
    'password_max_length' => Env::int('PASSWORD_MAX_LENGTH', 128),
    'password_request_window_minutes' => Env::int('PASSWORD_REQUEST_WINDOW_MINUTES', 15),
    'password_request_max_email' => Env::int('PASSWORD_REQUEST_MAX_EMAIL', 3),
    'password_request_max_ip' => Env::int('PASSWORD_REQUEST_MAX_IP', 10),
    'administrator_role' => 'Administrador',
    'protected_permissions' => [
        'dashboard.ver',
        'usuarios.administrar',
        'roles.administrar',
        'permisos.administrar',
        'bitacora.ver',
    ],
    'content_security_policy' => $contentSecurityPolicy !== ''
        ? $contentSecurityPolicy
        : $defaultContentSecurityPolicy,
    'hsts_enabled' => Env::bool('HSTS_ENABLED', false),
];
