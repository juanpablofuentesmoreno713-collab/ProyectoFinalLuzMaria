<?php

declare(strict_types=1);

namespace App\Core\Session;

interface SessionStoreInterface
{
    public function start(): void;

    public function isStarted(): bool;

    public function id(): string;

    public function regenerate(bool $deleteOldSession = true): void;

    public function destroy(): void;

    public function has(string $key): bool;

    public function get(string $key, mixed $default = null): mixed;

    public function put(string $key, mixed $value): void;

    public function remove(string $key): void;

    /** @return array<string, mixed> */
    public function all(): array;

    /** @param array<string, mixed> $data */
    public function replace(array $data): void;

    public function clear(): void;
}
