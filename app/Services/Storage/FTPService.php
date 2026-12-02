<?php

declare(strict_types=1);

namespace App\Services\Storage;

use App\Core\Config;
use App\Exceptions\StorageException;
use App\Helpers\Logger;
use DateTimeImmutable;
use FTP\Connection;
use Throwable;

/**
 * Cliente FTP/FTPS confinado a FTP_ROOT. Nunca acepta rutas absolutas ni '..'.
 */
final class FTPService implements RemoteStorageInterface
{
    private ?Connection $connection = null;
    private readonly string $host;
    private readonly int $port;
    private readonly string $username;
    private readonly string $password;
    private readonly string $root;
    private readonly bool $passive;
    private readonly bool $tls;
    private readonly bool $allowPlain;
    private readonly int $timeout;

    public function __construct(
        Config $config,
        private readonly Logger $logger,
        private readonly PathGuard $pathGuard
    ) {
        $this->host = trim((string) $config->get('storage.ftp.host', ''));
        $this->port = max(1, min(65535, (int) $config->get('storage.ftp.port', 21)));
        $this->username = (string) $config->get('storage.ftp.username', '');
        $this->password = (string) $config->get('storage.ftp.password', '');
        $root = trim(str_replace('\\', '/', (string) $config->get('storage.ftp.root', '/sigimo')));
        $root = '/' . trim($root, '/');

        if ($root === '/' || str_contains($root, '..') || str_contains($root, "\0")) {
            throw new StorageException('FTP_ROOT debe identificar un subdirectorio remoto seguro.', 'configuration');
        }

        $this->root = $root;
        $this->passive = (bool) $config->get('storage.ftp.passive', true);
        $this->tls = (bool) $config->get('storage.ftp.tls', true);
        $this->allowPlain = (bool) $config->get('storage.ftp.allow_plain', false);
        $this->timeout = max(5, min(120, (int) $config->get('storage.ftp.timeout', 30)));
    }

    public function __destruct()
    {
        $this->close();
    }

    public function driver(): string
    {
        return $this->tls ? 'ftps' : 'ftp';
    }

    public function connect(): void
    {
        if ($this->connection instanceof Connection) {
            return;
        }

        if (!extension_loaded('ftp')) {
            throw new StorageException('La extensión FTP de PHP no está habilitada.', 'connect');
        }

        if ($this->host === '' || $this->username === '') {
            throw new StorageException('La configuración FTP está incompleta.', 'connect');
        }

        if (!$this->tls && !$this->allowPlain) {
            throw new StorageException(
                'FTP sin cifrado está deshabilitado. Activa FTPS o confirma explícitamente FTP_ALLOW_PLAIN.',
                'connect'
            );
        }

        try {
            $connection = $this->tls
                ? @ftp_ssl_connect($this->host, $this->port, $this->timeout)
                : @ftp_connect($this->host, $this->port, $this->timeout);

            if (!$connection instanceof Connection) {
                throw new StorageException('No fue posible establecer la conexión con el servidor remoto.', 'connect', true);
            }

            if (!@ftp_login($connection, $this->username, $this->password)) {
                @ftp_close($connection);
                throw new StorageException('El servidor remoto rechazó la autenticación.', 'login');
            }

            if (!@ftp_pasv($connection, $this->passive)) {
                @ftp_close($connection);
                throw new StorageException('No fue posible configurar el modo pasivo del servidor FTP.', 'pasv', true);
            }

            @ftp_set_option($connection, FTP_TIMEOUT_SEC, $this->timeout);
            $this->connection = $connection;
            $this->ensureAbsoluteDirectory($this->root);
        } catch (StorageException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new StorageException('Falló la conexión con el almacenamiento remoto.', 'connect', true, $exception);
        }
    }

    public function close(): void
    {
        if ($this->connection instanceof Connection) {
            @ftp_close($this->connection);
            $this->connection = null;
        }
    }

    public function health(): array
    {
        try {
            $this->connect();
            $items = $this->list('');

            return [
                'driver' => $this->driver(),
                'status' => 'available',
                'host' => $this->host,
                'port' => $this->port,
                'root' => $this->root,
                'passive' => $this->passive,
                'encrypted' => $this->tls,
                'items_visible' => count($items),
            ];
        } catch (Throwable $exception) {
            return [
                'driver' => $this->driver(),
                'status' => 'unavailable',
                'host' => $this->host,
                'port' => $this->port,
                'encrypted' => $this->tls,
                'message' => $exception->getMessage(),
            ];
        }
    }

    public function list(string $directory = ''): array
    {
        $connection = $this->connection();
        $relative = $this->pathGuard->normalize($directory);
        $absolute = $this->absolute($relative);
        $rows = function_exists('ftp_mlsd') ? @ftp_mlsd($connection, $absolute) : false;
        $items = [];

        if (is_array($rows)) {
            foreach ($rows as $row) {
                $name = (string) ($row['name'] ?? '');
                $type = strtolower((string) ($row['type'] ?? 'file'));

                if ($name === '' || in_array($name, ['.', '..'], true) || str_starts_with($name, '.')) {
                    continue;
                }

                if (!in_array($type, ['file', 'dir'], true)) {
                    continue;
                }

                $items[] = [
                    'name' => $name,
                    'path' => $this->pathGuard->join($relative, $name),
                    'type' => $type === 'dir' ? 'directory' : 'file',
                    'size' => $type === 'file' && isset($row['size']) ? (int) $row['size'] : null,
                    'modified_at' => $this->parseMlsdTime(isset($row['modify']) ? (string) $row['modify'] : null),
                ];
            }
        } else {
            $names = @ftp_nlist($connection, $absolute);

            if ($names === false) {
                throw new StorageException('No fue posible listar el directorio remoto.', 'list', true);
            }

            foreach ($names as $listed) {
                $name = basename(str_replace('\\', '/', (string) $listed));

                if ($name === '' || in_array($name, ['.', '..'], true) || str_starts_with($name, '.')) {
                    continue;
                }

                $itemRelative = $this->pathGuard->join($relative, $name);
                $directoryItem = $this->isDirectory($itemRelative);
                $modified = @ftp_mdtm($connection, $this->absolute($itemRelative));
                $items[] = [
                    'name' => $name,
                    'path' => $itemRelative,
                    'type' => $directoryItem ? 'directory' : 'file',
                    'size' => $directoryItem ? null : $this->size($itemRelative),
                    'modified_at' => is_int($modified) && $modified > 0
                        ? (new DateTimeImmutable('@' . $modified))->format(DATE_ATOM)
                        : null,
                ];
            }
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
        $relative = $this->pathGuard->normalize($directory);
        $this->ensureAbsoluteDirectory($this->absolute($relative));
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

        if (!@ftp_rmdir($this->connection(), $this->absolute($relative))) {
            throw new StorageException('No fue posible eliminar el directorio; confirma que exista y esté vacío.', 'rmdir');
        }
    }

    public function upload(string $localPath, string $remotePath): void
    {
        if (!is_file($localPath) || !is_readable($localPath)) {
            throw new StorageException('El archivo local que se intenta cargar no está disponible.', 'upload');
        }

        $relative = $this->pathGuard->normalize($remotePath, false);
        $parent = dirname($relative);
        $this->ensureDirectory($parent === '.' ? '' : $parent);

        if (!@ftp_put($this->connection(), $this->absolute($relative), $localPath, FTP_BINARY)) {
            throw new StorageException('La transferencia del archivo al servidor remoto falló.', 'upload', true);
        }
    }

    public function download(string $remotePath, string $localPath): void
    {
        $relative = $this->pathGuard->normalize($remotePath, false);
        $parent = dirname($localPath);

        if (!is_dir($parent) && !mkdir($parent, 0770, true) && !is_dir($parent)) {
            throw new StorageException('No fue posible preparar el directorio temporal de descarga.', 'download');
        }

        if (!@ftp_get($this->connection(), $localPath, $this->absolute($relative), FTP_BINARY)) {
            throw new StorageException('La descarga del archivo remoto falló.', 'download', true);
        }
    }

    public function delete(string $remotePath): void
    {
        $relative = $this->pathGuard->normalize($remotePath, false);

        if (!@ftp_delete($this->connection(), $this->absolute($relative))) {
            throw new StorageException('No fue posible eliminar el archivo remoto.', 'delete', true);
        }
    }

    public function rename(string $from, string $to): void
    {
        $source = $this->pathGuard->normalize($from, false);
        $destination = $this->pathGuard->normalize($to, false);
        $parent = dirname($destination);
        $this->ensureDirectory($parent === '.' ? '' : $parent);

        if (!@ftp_rename($this->connection(), $this->absolute($source), $this->absolute($destination))) {
            throw new StorageException('No fue posible renombrar el elemento remoto.', 'rename', true);
        }
    }

    public function exists(string $path): bool
    {
        $relative = $this->pathGuard->normalize($path);
        $absolute = $this->absolute($relative);

        if (@ftp_size($this->connection(), $absolute) >= 0) {
            return true;
        }

        return $this->isDirectory($relative);
    }

    public function isDirectory(string $path): bool
    {
        $connection = $this->connection();
        $relative = $this->pathGuard->normalize($path);
        $current = @ftp_pwd($connection);

        if (!is_string($current)) {
            return false;
        }

        if (!@ftp_chdir($connection, $this->absolute($relative))) {
            return false;
        }

        @ftp_chdir($connection, $current);

        return true;
    }

    public function size(string $path): ?int
    {
        $relative = $this->pathGuard->normalize($path, false);
        $size = @ftp_size($this->connection(), $this->absolute($relative));

        return $size >= 0 ? $size : null;
    }

    private function connection(): Connection
    {
        $this->connect();

        if (!$this->connection instanceof Connection) {
            throw new StorageException('La conexión FTP no está disponible.', 'connect', true);
        }

        return $this->connection;
    }

    private function absolute(string $relative): string
    {
        return $relative === '' ? $this->root : $this->root . '/' . $relative;
    }

    private function ensureAbsoluteDirectory(string $absolute): void
    {
        $connection = $this->connection ?? null;

        if (!$connection instanceof Connection) {
            $connection = $this->connection();
        }

        $segments = array_values(array_filter(explode('/', trim($absolute, '/')), 'strlen'));
        $current = '';

        foreach ($segments as $segment) {
            $current .= '/' . $segment;

            if ($this->absoluteDirectoryExists($connection, $current)) {
                continue;
            }

            if (@ftp_mkdir($connection, $current) === false && !$this->absoluteDirectoryExists($connection, $current)) {
                throw new StorageException('No fue posible crear un directorio remoto requerido.', 'mkdir', true);
            }
        }
    }

    private function absoluteDirectoryExists(Connection $connection, string $absolute): bool
    {
        $current = @ftp_pwd($connection);

        if (!is_string($current)) {
            return false;
        }

        $exists = @ftp_chdir($connection, $absolute);

        if ($exists) {
            @ftp_chdir($connection, $current);
        }

        return $exists;
    }

    private function parseMlsdTime(?string $value): ?string
    {
        if ($value === null || preg_match('/^\d{14}$/', $value) !== 1) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!YmdHis', $value, new \DateTimeZone('UTC'));

        return $date instanceof DateTimeImmutable ? $date->format(DATE_ATOM) : null;
    }
}
