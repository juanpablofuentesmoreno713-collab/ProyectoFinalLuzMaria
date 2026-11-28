<?php

declare(strict_types=1);

namespace App\Core\Session;

/**
 * Almacén de sesión en memoria para pruebas unitarias y tareas CLI.
 */
final class ArraySessionStore implements SessionStoreInterface
{
    /** @var array<string, mixed> */
    private array $data = [];
    private bool $started = false;
    private string $sessionId = '';

    public function start(): void
    {
        if (!$this->started) {
            $this->started = true;
            $this->sessionId = bin2hex(random_bytes(16));
        }
    }

    public function isStarted(): bool
    {
        return $this->started;
    }

    public function id(): string
    {
        $this->start();

        return $this->sessionId;
    }

    public function regenerate(bool $deleteOldSession = true): void
    {
        $this->start();
        $this->sessionId = bin2hex(random_bytes(16));
    }

    public function destroy(): void
    {
        $this->data = [];
        $this->started = false;
        $this->sessionId = '';
    }

    public function has(string $key): bool
    {
        $this->start();

        return array_key_exists($key, $this->data);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->start();

        return $this->data[$key] ?? $default;
    }

    public function put(string $key, mixed $value): void
    {
        $this->start();
        $this->data[$key] = $value;
    }

    public function remove(string $key): void
    {
        $this->start();
        unset($this->data[$key]);
    }

    public function all(): array
    {
        $this->start();

        return $this->data;
    }

    public function replace(array $data): void
    {
        $this->start();
        $this->data = $data;
    }

    public function clear(): void
    {
        $this->start();
        $this->data = [];
    }
}
