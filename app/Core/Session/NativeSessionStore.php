<?php

declare(strict_types=1);

namespace App\Core\Session;

use App\Core\Config;
use RuntimeException;

/**
 * Adaptador de sesiones nativas de PHP. Centraliza la configuración segura de
 * la cookie y evita que controladores accedan directamente a $_SESSION.
 */
final class NativeSessionStore implements SessionStoreInterface
{
    public function __construct(private readonly Config $config)
    {
    }

    public function start(): void
    {
        if ($this->isStarted()) {
            return;
        }

        if (headers_sent($file, $line)) {
            throw new RuntimeException("No se puede iniciar la sesión: los encabezados ya fueron enviados en {$file}:{$line}.");
        }

        $sameSite = ucfirst(strtolower((string) $this->config->get('security.same_site', 'Lax')));

        if (!in_array($sameSite, ['Lax', 'Strict', 'None'], true)) {
            $sameSite = 'Lax';
        }

        $secure = (bool) $this->config->get('security.secure_cookies', false);

        if ($sameSite === 'None' && !$secure) {
            // Los navegadores modernos rechazan SameSite=None sin Secure.
            $sameSite = 'Lax';
        }

        session_name((string) $this->config->get('security.session_name', 'sigimo_session'));
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_secure', $secure ? '1' : '0');
        ini_set('session.cookie_samesite', $sameSite);
        ini_set(
            'session.gc_maxlifetime',
            (string) max(60, (int) $this->config->get('security.session_absolute_lifetime_minutes', 480) * 60)
        );

        session_set_cookie_params([
            'lifetime' => max(0, (int) $this->config->get('security.session_cookie_lifetime_seconds', 0)),
            'path' => (string) $this->config->get('security.session_cookie_path', '/'),
            'domain' => (string) $this->config->get('security.session_cookie_domain', ''),
            'secure' => $secure,
            'httponly' => true,
            'samesite' => $sameSite,
        ]);

        if (!session_start()) {
            throw new RuntimeException('PHP no pudo iniciar la sesión.');
        }
    }

    public function isStarted(): bool
    {
        return session_status() === PHP_SESSION_ACTIVE;
    }

    public function id(): string
    {
        return session_id();
    }

    public function regenerate(bool $deleteOldSession = true): void
    {
        $this->start();

        if (!session_regenerate_id($deleteOldSession)) {
            throw new RuntimeException('No fue posible regenerar el identificador de sesión.');
        }
    }

    public function destroy(): void
    {
        if (!$this->isStarted()) {
            return;
        }

        $_SESSION = [];
        $parameters = session_get_cookie_params();

        if (ini_get('session.use_cookies')) {
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $parameters['path'] ?? '/',
                'domain' => $parameters['domain'] ?? '',
                'secure' => (bool) ($parameters['secure'] ?? false),
                'httponly' => (bool) ($parameters['httponly'] ?? true),
                'samesite' => (string) ($parameters['samesite'] ?? 'Lax'),
            ]);
        }

        session_destroy();
        session_id('');
    }

    public function has(string $key): bool
    {
        $this->start();

        return array_key_exists($key, $_SESSION);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->start();

        return $_SESSION[$key] ?? $default;
    }

    public function put(string $key, mixed $value): void
    {
        $this->start();
        $_SESSION[$key] = $value;
    }

    public function remove(string $key): void
    {
        $this->start();
        unset($_SESSION[$key]);
    }

    public function all(): array
    {
        $this->start();

        return $_SESSION;
    }

    public function replace(array $data): void
    {
        $this->start();
        $_SESSION = $data;
    }

    public function clear(): void
    {
        $this->start();
        $_SESSION = [];
    }
}
