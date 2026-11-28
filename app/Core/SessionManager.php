<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Session\SessionStoreInterface;
use Closure;

/**
 * Gestiona autenticación en sesión, expiración por inactividad y datos flash.
 */
final class SessionManager
{
    private const CREATED_AT = '_session.created_at';
    private const LAST_ACTIVITY = '_session.last_activity';
    private const FLASH_NEW = '_flash.new';
    private const FLASH_OLD = '_flash.old';
    private const AUTH_USER = 'auth.user';

    private bool $initialized = false;
    private bool $expired = false;
    private readonly Closure $clock;

    public function __construct(
        private readonly SessionStoreInterface $store,
        private readonly Config $config,
        ?Closure $clock = null
    ) {
        $this->clock = $clock ?? static fn (): int => time();
    }

    public function start(): void
    {
        if ($this->initialized) {
            return;
        }

        $this->store->start();
        $this->initialized = true;
        $this->ageFlashData();
        $now = $this->now();

        if (!$this->store->has(self::CREATED_AT)) {
            $this->store->put(self::CREATED_AT, $now);
        }

        if ($this->isAuthenticated() && $this->isExpired($now)) {
            $this->resetSession();
            $this->expired = true;
            $this->flash('error', 'Tu sesión terminó por inactividad. Inicia sesión nuevamente.');
        }

        $this->store->put(self::LAST_ACTIVITY, $now);
    }

    public function id(): string
    {
        $this->start();

        return $this->store->id();
    }

    public function expired(): bool
    {
        $this->start();

        return $this->expired;
    }

    /** @param array<string, mixed> $user */
    public function authenticate(array $user): void
    {
        $this->start();
        $intended = $this->store->get('auth.intended');
        $this->store->regenerate(true);
        // Elimina datos de la sesión anónima para evitar arrastrar estado no confiable.
        $this->store->clear();
        $now = $this->now();
        $this->store->put(self::CREATED_AT, $now);
        $this->store->put(self::LAST_ACTIVITY, $now);
        $this->store->put(self::FLASH_NEW, []);
        $this->store->put(self::FLASH_OLD, []);
        $this->store->put(self::AUTH_USER, $user);

        if (is_string($intended) && $intended !== '') {
            $this->store->put('auth.intended', $intended);
        }
    }

    public function updateAuthenticatedUser(array $user): void
    {
        $this->start();

        if ($this->isAuthenticated()) {
            $this->store->put(self::AUTH_USER, $user);
        }
    }

    public function logout(): void
    {
        $this->start();
        $this->resetSession();
    }

    public function regenerate(): void
    {
        $this->start();
        $this->store->regenerate(true);
    }

    public function isAuthenticated(): bool
    {
        $user = $this->store->get(self::AUTH_USER);

        return is_array($user) && isset($user['id']);
    }

    /** @return array<string, mixed>|null */
    public function user(): ?array
    {
        $this->start();
        $user = $this->store->get(self::AUTH_USER);

        return is_array($user) ? $user : null;
    }

    public function userId(): ?int
    {
        $user = $this->user();

        return isset($user['id']) ? (int) $user['id'] : null;
    }

    public function has(string $key): bool
    {
        $this->start();

        return $this->store->has($key);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->start();

        return $this->store->get($key, $default);
    }

    public function put(string $key, mixed $value): void
    {
        $this->start();
        $this->store->put($key, $value);
    }

    public function forget(string $key): void
    {
        $this->start();
        $this->store->remove($key);
        $this->removeFlashReference($key);
    }

    public function pull(string $key, mixed $default = null): mixed
    {
        $value = $this->get($key, $default);
        $this->forget($key);

        return $value;
    }

    public function flash(string $key, mixed $value): void
    {
        $this->start();
        $this->store->put($key, $value);
        $new = $this->flashKeys(self::FLASH_NEW);

        if (!in_array($key, $new, true)) {
            $new[] = $key;
            $this->store->put(self::FLASH_NEW, $new);
        }
    }

    /** @param array<string, mixed> $input */
    public function flashInput(array $input): void
    {
        $sensitive = [
            '_token', 'password', 'password_confirmation', 'current_password',
            'new_password', 'new_password_confirmation',
        ];

        $clean = array_filter(
            $input,
            static fn (string $key): bool => !in_array(strtolower($key), $sensitive, true),
            ARRAY_FILTER_USE_KEY
        );

        $this->flash('_old_input', $clean);
    }

    public function old(string $key, mixed $default = null): mixed
    {
        $old = $this->get('_old_input', []);

        return is_array($old) && array_key_exists($key, $old) ? $old[$key] : $default;
    }

    /** @param array<string, list<string>|string> $errors */
    public function flashErrors(array $errors): void
    {
        $this->flash('_validation_errors', $errors);
    }

    /** @return array<string, list<string>|string> */
    public function validationErrors(): array
    {
        $errors = $this->get('_validation_errors', []);

        return is_array($errors) ? $errors : [];
    }

    /** @return array<string, string> */
    public function consumeMessages(): array
    {
        $messages = [];

        foreach (['success', 'error', 'warning', 'info'] as $type) {
            $value = $this->pull($type);

            if (is_string($value) && $value !== '') {
                $messages[$type] = $value;
            }
        }

        return $messages;
    }

    private function isExpired(int $now): bool
    {
        $lastActivity = (int) $this->store->get(self::LAST_ACTIVITY, $now);
        $createdAt = (int) $this->store->get(self::CREATED_AT, $now);
        $idleSeconds = max(60, (int) $this->config->get('security.session_lifetime_minutes', 30) * 60);
        $absoluteSeconds = max(
            $idleSeconds,
            (int) $this->config->get('security.session_absolute_lifetime_minutes', 480) * 60
        );

        return ($now - $lastActivity) > $idleSeconds || ($now - $createdAt) > $absoluteSeconds;
    }

    private function resetSession(): void
    {
        $this->store->clear();
        $this->store->regenerate(true);
        $now = $this->now();
        $this->store->put(self::CREATED_AT, $now);
        $this->store->put(self::LAST_ACTIVITY, $now);
        $this->store->put(self::FLASH_NEW, []);
        $this->store->put(self::FLASH_OLD, []);
    }

    private function ageFlashData(): void
    {
        foreach ($this->flashKeys(self::FLASH_OLD) as $key) {
            $this->store->remove($key);
        }

        $this->store->put(self::FLASH_OLD, $this->flashKeys(self::FLASH_NEW));
        $this->store->put(self::FLASH_NEW, []);
    }

    /** @return list<string> */
    private function flashKeys(string $bucket): array
    {
        $keys = $this->store->get($bucket, []);

        if (!is_array($keys)) {
            return [];
        }

        return array_values(array_filter($keys, 'is_string'));
    }

    private function removeFlashReference(string $key): void
    {
        foreach ([self::FLASH_NEW, self::FLASH_OLD] as $bucket) {
            $keys = array_values(array_filter(
                $this->flashKeys($bucket),
                static fn (string $item): bool => $item !== $key
            ));
            $this->store->put($bucket, $keys);
        }
    }

    private function now(): int
    {
        return (int) ($this->clock)();
    }
}
