<?php

declare(strict_types=1);

namespace App\Services\Storage;

use App\Core\Config;
use App\Exceptions\StorageException;
use App\Helpers\Logger;
use DateTimeImmutable;
use DirectoryIterator;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;

/**
 * Implementación de desarrollo que emula el servidor remoto en un directorio
 * privado fuera de public/. Permite ejecutar pruebas sin un servidor FTP.
 */
final class LocalStorageService implements RemoteStorageInterface
{
    private readonly string $root;

    private readonly string $publicRoot;

    public function __construct(
        Config $config,
        private readonly Logger $logger,
        private readonly PathGuard $pathGuard
    ) {
        $configured = trim((string) $config->get('storage.local_root', 'storage/remote'));
        $basePath = dirname(__DIR__, 3);

        if ($configured === ''
            || str_contains($configured, "\0")
            || preg_match('#(^|[\\/])\.\.([\\/]|$)#', $configured) === 1) {
            throw new StorageException(
                'EVIDENCE_LOCAL_ROOT debe ser una ruta privada válida y no puede contener ..',
                'configuration'
            );
        }

        $absolute = str_starts_with($configured, '/')
            || str_starts_with($configured, '\\\\')
            || preg_match('/^[A-Za-z]:[\\\\\/]/', $configured) === 1;
        $root = $absolute
            ? $configured
            : $basePath . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $configured);
        $this->root = rtrim($root, DIRECTORY_SEPARATOR);
        $this->publicRoot = $basePath . DIRECTORY_SEPARATOR . 'public';

        if ($this->isWithin($this->root, $this->publicRoot)) {
            throw new StorageException(
                'EVIDENCE_LOCAL_ROOT debe permanecer fuera del directorio public/.',
                'configuration'
            );
        }
    }

    public function driver(): string
    {
        return 'local';
    }

    public function connect(): void
    {
        if (is_link($this->root)) {
            throw new StorageException(
                'La raíz de almacenamiento local no puede ser un enlace simbólico.',
                'connect'
            );
        }

        if (!is_dir($this->root) && !mkdir($this->root, 0770, true) && !is_dir($this->root)) {
            throw new StorageException('No fue posible crear el directorio de almacenamiento local.', 'connect');
        }

        $realRoot = realpath($this->root);
        $realPublic = realpath($this->publicRoot);

        if (is_string($realRoot) && is_string($realPublic) && $this->isWithin($realRoot, $realPublic)) {
            throw new StorageException(
                'La raíz de almacenamiento local resolvió dentro de public/ y fue rechazada.',
                'connect'
            );
        }

        if (!is_readable($this->root) || !is_writable($this->root)) {
            throw new StorageException('El directorio de almacenamiento local no tiene permisos suficientes.', 'connect');
        }
    }

    public function close(): void
    {
        // No existe una conexión persistente en el adaptador local.
    }

    public function health(): array
    {
        try {
            $this->connect();

            return [
                'driver' => $this->driver(),
                'status' => 'available',
                'root' => 'directorio privado local',
                'writable' => is_writable($this->root),
                'encrypted' => null,
            ];
        } catch (Throwable $exception) {
            return [
                'driver' => $this->driver(),
                'status' => 'unavailable',
                'message' => $exception->getMessage(),
                'encrypted' => null,
            ];
        }
    }

    public function list(string $directory = ''): array
    {
        $this->connect();
        $relative = $this->pathGuard->normalize($directory);
        $path = $this->fullPath($relative);

        if (!is_dir($path)) {
            throw new StorageException('El directorio solicitado no existe.', 'list');
        }

        $items = [];

        foreach (new DirectoryIterator($path) as $item) {
            if ($item->isDot() || $item->isLink() || str_starts_with($item->getFilename(), '.')) {
                continue;
            }

            $itemRelative = $this->pathGuard->join($relative, $item->getFilename());
            $items[] = [
                'name' => $item->getFilename(),
                'path' => $itemRelative,
                'type' => $item->isDir() ? 'directory' : 'file',
                'size' => $item->isFile() ? $item->getSize() : null,
                'modified_at' => (new DateTimeImmutable('@' . $item->getMTime()))->format(DATE_ATOM),
            ];
        }

        usort($items, static function (array $left, array $right): int {
            if ($left['type'] !== $right['type']) {
                return $left['type'] === 'directory' ? -1 : 1;
            }

            return strnatcasecmp((string) $left['name'], (string) $right['name']);
        });

        return $items;
    }

    public function ensureDirectory(string $directory): void
    {
        $this->connect();
        $relative = $this->pathGuard->normalize($directory);
        $path = $this->fullPath($relative);

        if (is_dir($path)) {
            return;
        }

        if (!mkdir($path, 0770, true) && !is_dir($path)) {
            throw new StorageException('No fue posible crear el directorio remoto emulado.', 'mkdir');
        }
    }

    public function createDirectory(string $directory): void
    {
        $relative = $this->pathGuard->normalize($directory, false);

        if ($this->exists($relative)) {
            throw new StorageException('Ya existe un archivo o directorio con esa ruta.', 'mkdir');
        }

        $this->ensureDirectory($relative);
    }

    public function deleteDirectory(string $directory): void
    {
        $relative = $this->pathGuard->normalize($directory, false);
        $path = $this->fullPath($relative);

        if (!is_dir($path) || is_link($path)) {
            throw new StorageException('El directorio solicitado no existe.', 'rmdir');
        }

        $iterator = new FilesystemIterator($path);

        if ($iterator->valid()) {
            throw new StorageException('El directorio no está vacío.', 'rmdir');
        }

        if (!rmdir($path)) {
            throw new StorageException('No fue posible eliminar el directorio vacío.', 'rmdir');
        }
    }

    public function upload(string $localPath, string $remotePath): void
    {
        $this->connect();

        if (!is_file($localPath) || !is_readable($localPath)) {
            throw new StorageException('El archivo local que se intenta cargar no está disponible.', 'upload');
        }

        $relative = $this->pathGuard->normalize($remotePath, false);
        $destination = $this->fullPath($relative);
        $this->ensureDirectory(dirname(str_replace('\\', '/', $relative)) === '.' ? '' : dirname(str_replace('\\', '/', $relative)));

        if (!copy($localPath, $destination)) {
            throw new StorageException('No fue posible copiar el archivo al almacenamiento local.', 'upload', true);
        }
    }

    public function download(string $remotePath, string $localPath): void
    {
        $source = $this->fullPath($this->pathGuard->normalize($remotePath, false));

        if (!is_file($source) || is_link($source)) {
            throw new StorageException('El archivo remoto solicitado no existe.', 'download');
        }

        $parent = dirname($localPath);

        if (!is_dir($parent) && !mkdir($parent, 0770, true) && !is_dir($parent)) {
            throw new StorageException('No fue posible preparar el directorio temporal de descarga.', 'download');
        }

        if (!copy($source, $localPath)) {
            throw new StorageException('No fue posible descargar el archivo remoto.', 'download', true);
        }
    }

    public function delete(string $remotePath): void
    {
        $path = $this->fullPath($this->pathGuard->normalize($remotePath, false));

        if (!is_file($path) || is_link($path)) {
            throw new StorageException('El archivo remoto solicitado no existe.', 'delete');
        }

        if (!unlink($path)) {
            throw new StorageException('No fue posible eliminar el archivo remoto.', 'delete', true);
        }
    }

    public function rename(string $from, string $to): void
    {
        $sourceRelative = $this->pathGuard->normalize($from, false);
        $destinationRelative = $this->pathGuard->normalize($to, false);
        $source = $this->fullPath($sourceRelative);
        $destination = $this->fullPath($destinationRelative);

        if (!file_exists($source) || is_link($source)) {
            throw new StorageException('La ruta de origen no existe.', 'rename');
        }

        $parent = dirname(str_replace('\\', '/', $destinationRelative));
        $this->ensureDirectory($parent === '.' ? '' : $parent);

        if (file_exists($destination)) {
            throw new StorageException('La ruta de destino ya existe.', 'rename');
        }

        if (!rename($source, $destination)) {
            throw new StorageException('No fue posible renombrar el elemento remoto.', 'rename', true);
        }
    }

    public function exists(string $path): bool
    {
        $this->connect();
        $fullPath = $this->fullPath($this->pathGuard->normalize($path));

        return file_exists($fullPath) && !is_link($fullPath);
    }

    public function isDirectory(string $path): bool
    {
        $this->connect();
        $fullPath = $this->fullPath($this->pathGuard->normalize($path));

        return is_dir($fullPath) && !is_link($fullPath);
    }

    public function size(string $path): ?int
    {
        $this->connect();
        $fullPath = $this->fullPath($this->pathGuard->normalize($path, false));

        return is_file($fullPath) && !is_link($fullPath) ? (int) filesize($fullPath) : null;
    }


    private function isWithin(string $candidate, string $parent): bool
    {
        $normalize = static function (string $path): string {
            $path = str_replace('\\', '/', $path);
            $path = preg_replace('#/+#', '/', $path) ?? $path;
            $path = rtrim($path, '/');

            return DIRECTORY_SEPARATOR === '\\' ? strtolower($path) : $path;
        };
        $candidate = $normalize($candidate);
        $parent = $normalize($parent);

        return $candidate === $parent || str_starts_with($candidate, $parent . '/');
    }

    private function fullPath(string $relative): string
    {
        $path = $this->root;

        if ($relative !== '') {
            $path .= DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        }

        $this->assertNoSymlinkTraversal($path);

        return $path;
    }

    private function assertNoSymlinkTraversal(string $path): void
    {
        $root = rtrim($this->root, DIRECTORY_SEPARATOR);
        $relative = ltrim(substr($path, strlen($root)), DIRECTORY_SEPARATOR);
        $current = $root;

        foreach (array_filter(explode(DIRECTORY_SEPARATOR, $relative), 'strlen') as $segment) {
            $current .= DIRECTORY_SEPARATOR . $segment;

            if (is_link($current)) {
                $this->logger->warning('Se rechazó una ruta local que atraviesa un enlace simbólico.', [
                    'path' => $relative,
                ]);
                throw new StorageException('La ruta contiene un enlace simbólico no permitido.', 'path');
            }
        }
    }
}
