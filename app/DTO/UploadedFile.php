<?php

declare(strict_types=1);

namespace App\DTO;

use InvalidArgumentException;

/**
 * Representa un archivo recibido mediante multipart/form-data sin exponer
 * directamente la estructura global de $_FILES a controladores y servicios.
 */
final class UploadedFile
{
    public function __construct(
        private readonly string $originalName,
        private readonly string $temporaryPath,
        private readonly int $size,
        private readonly int $error = UPLOAD_ERR_OK,
        private readonly ?string $clientMimeType = null,
        private readonly bool $test = false
    ) {
    }

    /** @param array<string, mixed> $file */
    public static function fromArray(array $file): self
    {
        return new self(
            (string) ($file['name'] ?? ''),
            (string) ($file['tmp_name'] ?? ''),
            max(0, (int) ($file['size'] ?? 0)),
            (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE),
            isset($file['type']) ? (string) $file['type'] : null
        );
    }

    public static function forTest(
        string $originalName,
        string $temporaryPath,
        ?string $clientMimeType = null
    ): self {
        if (!is_file($temporaryPath)) {
            throw new InvalidArgumentException('El archivo temporal de prueba no existe.');
        }

        return new self(
            $originalName,
            $temporaryPath,
            (int) filesize($temporaryPath),
            UPLOAD_ERR_OK,
            $clientMimeType,
            true
        );
    }

    public function originalName(): string
    {
        return $this->originalName;
    }

    public function temporaryPath(): string
    {
        return $this->temporaryPath;
    }

    public function size(): int
    {
        return $this->size;
    }

    public function error(): int
    {
        return $this->error;
    }

    public function clientMimeType(): ?string
    {
        return $this->clientMimeType;
    }

    public function isValidUpload(): bool
    {
        if ($this->error !== UPLOAD_ERR_OK || $this->temporaryPath === '' || !is_file($this->temporaryPath)) {
            return false;
        }

        return $this->test || is_uploaded_file($this->temporaryPath);
    }
}
