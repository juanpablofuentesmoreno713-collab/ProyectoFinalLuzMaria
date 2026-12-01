<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Request;
use App\DAO\EvidenceDAO;
use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ServiceUnavailableException;
use App\Exceptions\StorageException;
use App\Exceptions\ValidationException;
use App\Helpers\Logger;
use App\Services\Storage\PathGuard;
use App\Services\Storage\RemoteStorageInterface;
use finfo;
use Throwable;

final class RemoteFileService
{
    public function __construct(
        private readonly RemoteStorageInterface $storage,
        private readonly PathGuard $pathGuard,
        private readonly EvidenceDAO $evidenceDAO,
        private readonly AuditService $auditService,
        private readonly Config $config,
        private readonly Logger $logger
    ) {
    }

    /** @return array<string,mixed> */
    public function health(): array
    {
        return $this->storage->health();
    }

    /** @return array{current_path:string,parent_path:string|null,items:list<array<string,mixed>>,driver:string} */
    public function list(string $path): array
    {
        $path = $this->visiblePath($path);

        try {
            if (!$this->storage->isDirectory($path)) {
                throw new NotFoundException('El directorio remoto solicitado no existe.');
            }

            return [
                'current_path' => $path,
                'parent_path' => $this->parent($path),
                'items' => $this->storage->list($path),
                'driver' => $this->storage->driver(),
            ];
        } catch (StorageException $exception) {
            throw $this->unavailable($exception, 'No fue posible listar el almacenamiento remoto.');
        }
    }

    /** @return array<string,mixed> */
    public function createDirectory(string $parent, string $name, int $actorId, Request $request): array
    {
        $parent = $this->visiblePath($parent);
        $name = trim($name);

        if ($name === '' || str_contains($name, '/') || str_contains($name, '\\')) {
            throw new ValidationException(['nombre' => ['Escribe un nombre de directorio simple y válido.']]);
        }

        try {
            $name = $this->pathGuard->normalize($name, false);
        } catch (\InvalidArgumentException $exception) {
            throw new ValidationException(['nombre' => [$exception->getMessage()]]);
        }

        $path = $this->pathGuard->join($parent, $name);
        $this->assertNotReserved($path);

        try {
            if ($this->storage->exists($path)) {
                throw new ConflictException('Ya existe un elemento con el mismo nombre.');
            }

            $this->storage->createDirectory($path);
        } catch (StorageException $exception) {
            throw $this->unavailable($exception, 'No fue posible crear el directorio remoto.');
        }

        $this->auditService->record(
            $actorId,
            'archivos',
            'directorio_remoto_creado',
            'archivo_remoto',
            $path,
            'Se creó un directorio dentro del almacenamiento remoto autorizado.',
            ['path' => $path, 'driver' => $this->storage->driver()],
            $request
        );

        return ['path' => $path, 'name' => $name, 'type' => 'directory'];
    }

    public function deleteDirectory(string $path, int $actorId, Request $request): void
    {
        $path = $this->visiblePath($path);

        if ($path === '') {
            throw new ConflictException('El directorio raíz autorizado no puede eliminarse.');
        }

        $this->assertNotReserved($path);

        try {
            if (!$this->storage->isDirectory($path)) {
                throw new NotFoundException('El directorio remoto no existe.');
            }

            if ($this->storage->list($path) !== []) {
                throw new ConflictException('Solo pueden eliminarse directorios vacíos.');
            }

            $this->storage->deleteDirectory($path);
        } catch (StorageException $exception) {
            throw $this->unavailable($exception, 'No fue posible eliminar el directorio remoto.');
        }

        $this->auditService->record(
            $actorId,
            'archivos',
            'directorio_remoto_eliminado',
            'archivo_remoto',
            $path,
            'Se eliminó un directorio remoto vacío.',
            ['path' => $path, 'driver' => $this->storage->driver()],
            $request
        );
    }

    public function deleteFile(string $path, int $actorId, Request $request): void
    {
        $path = $this->visiblePath($path);

        if ($path === '') {
            throw new ValidationException(['path' => ['Selecciona un archivo remoto.']]);
        }

        $this->assertNotReserved($path);
        $evidence = $this->evidenceDAO->findActiveByRemotePath($path);

        if ($evidence !== null) {
            throw new ConflictException(
                'El archivo pertenece a una evidencia activa. Elimínalo desde el módulo de evidencias.',
                ['evidence_id' => $evidence['id'], 'movement_id' => $evidence['movimiento_id']]
            );
        }

        try {
            if (!$this->storage->exists($path) || $this->storage->isDirectory($path)) {
                throw new NotFoundException('El archivo remoto no existe.');
            }

            $this->storage->delete($path);
        } catch (StorageException $exception) {
            throw $this->unavailable($exception, 'No fue posible eliminar el archivo remoto.');
        }

        $this->auditService->record(
            $actorId,
            'archivos',
            'archivo_remoto_huerfano_eliminado',
            'archivo_remoto',
            $path,
            'Se eliminó un archivo remoto que no estaba asociado a una evidencia activa.',
            ['path' => $path, 'driver' => $this->storage->driver()],
            $request
        );
    }

    /** @return array{path:string,name:string,mime_type:string,content:string} */
    public function download(string $path, int $actorId, Request $request): array
    {
        $path = $this->visiblePath($path);

        if ($path === '') {
            throw new ValidationException(['path' => ['Selecciona un archivo remoto.']]);
        }

        try {
            if (!$this->storage->exists($path) || $this->storage->isDirectory($path)) {
                throw new NotFoundException('El archivo remoto no existe.');
            }

            $size = $this->storage->size($path);
            $max = max(1024, (int) $this->config->get('storage.evidence.max_bytes', 10485760));

            if ($size === null || $size > $max) {
                throw new ConflictException('El archivo supera el límite permitido para descarga desde la interfaz.');
            }

            $temp = $this->temporaryFile();
            $this->storage->download($path, $temp);
            $content = file_get_contents($temp);

            if (!is_string($content)) {
                throw new StorageException('No fue posible leer el archivo descargado.', 'download');
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($temp);
            @unlink($temp);
        } catch (StorageException $exception) {
            throw $this->unavailable($exception, 'No fue posible descargar el archivo remoto.');
        } finally {
            if (isset($temp) && is_string($temp)) {
                @unlink($temp);
            }
        }

        $this->auditService->record(
            $actorId,
            'archivos',
            'archivo_remoto_descargado',
            'archivo_remoto',
            $path,
            'Se descargó un archivo desde el administrador remoto.',
            ['path' => $path, 'driver' => $this->storage->driver()],
            $request
        );

        return [
            'path' => $path,
            'name' => basename($path),
            'mime_type' => is_string($mime) && $mime !== '' ? $mime : 'application/octet-stream',
            'content' => $content,
        ];
    }

    private function visiblePath(string $path): string
    {
        try {
            $path = $this->pathGuard->normalize($path);
        } catch (\InvalidArgumentException $exception) {
            throw new ValidationException(['path' => [$exception->getMessage()]]);
        }

        if ($path !== '') {
            $this->assertNotReserved($path);
        }

        return $path;
    }

    private function assertNotReserved(string $path): void
    {
        foreach (explode('/', $path) as $segment) {
            if (str_starts_with($segment, '.')) {
                throw new ConflictException('Las rutas ocultas o internas no pueden administrarse desde la interfaz.');
            }
        }
    }

    private function parent(string $path): ?string
    {
        if ($path === '') {
            return null;
        }

        $position = strrpos($path, '/');

        return $position === false ? '' : substr($path, 0, $position);
    }

    private function temporaryFile(): string
    {
        $configured = trim((string) $this->config->get('storage.temp_path', 'storage/temp'));
        $root = dirname(__DIR__, 2);
        $directory = $configured;

        if (!str_starts_with($configured, '/') && preg_match('/^[A-Za-z]:[\\\\\/]/', $configured) !== 1) {
            $directory = $root . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $configured);
        }

        if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new ServiceUnavailableException('No fue posible preparar el directorio temporal del servidor.');
        }

        $file = tempnam($directory, 'remote-download-');

        if (!is_string($file)) {
            throw new ServiceUnavailableException('No fue posible crear un archivo temporal de descarga.');
        }

        return $file;
    }

    private function unavailable(StorageException $exception, string $publicMessage): ServiceUnavailableException
    {
        $this->logger->error('Falló una operación del administrador de archivos remotos.', [
            'driver' => $this->storage->driver(),
            'operation' => $exception->operation(),
            'retryable' => $exception->retryable(),
            'message' => $exception->getMessage(),
        ]);

        return new ServiceUnavailableException($publicMessage, [
            'code' => 'remote_storage_unavailable',
            'operation' => $exception->operation(),
        ]);
    }
}
