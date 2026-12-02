<?php

declare(strict_types=1);

namespace App\Services\Storage;

interface RemoteStorageInterface
{
    public function driver(): string;

    public function connect(): void;

    public function close(): void;

    /** @return array<string, mixed> */
    public function health(): array;

    /**
     * @return list<array{name:string,path:string,type:string,size:int|null,modified_at:string|null}>
     */
    public function list(string $directory = ''): array;

    public function ensureDirectory(string $directory): void;

    public function createDirectory(string $directory): void;

    public function deleteDirectory(string $directory): void;

    public function upload(string $localPath, string $remotePath): void;

    public function download(string $remotePath, string $localPath): void;

    public function delete(string $remotePath): void;

    public function rename(string $from, string $to): void;

    public function exists(string $path): bool;

    public function isDirectory(string $path): bool;

    public function size(string $path): ?int;
}
