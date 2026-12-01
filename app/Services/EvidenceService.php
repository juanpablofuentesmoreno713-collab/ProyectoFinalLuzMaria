<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Request;
use App\DAO\EvidenceDAO;
use App\DAO\MovementDAO;
use App\DTO\PaginatedResult;
use App\DTO\UploadedFile;
use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ServiceUnavailableException;
use App\Exceptions\StorageException;
use App\Helpers\Logger;
use App\Services\Storage\PathGuard;
use App\Services\Storage\RemoteStorageInterface;
use App\Validation\EvidenceValidator;
use DateTimeImmutable;
use PDO;
use Throwable;

final class EvidenceService
{
    public function __construct(
        private readonly EvidenceDAO $evidenceDAO,
        private readonly MovementDAO $movementDAO,
        private readonly RemoteStorageInterface $storage,
        private readonly PathGuard $pathGuard,
        private readonly AuditService $auditService,
        private readonly Database $database,
        private readonly Config $config,
        private readonly Logger $logger
    ) {
    }

    /** @param array<string,mixed> $filters */
    public function paginate(array $filters, int $page, int $perPage): PaginatedResult
    {
        $normalized = [
            'q' => trim((string) ($filters['q'] ?? '')),
            'status' => in_array(strtoupper((string) ($filters['status'] ?? 'ACTIVA')), ['ACTIVA', 'ELIMINADA', 'ALL'], true)
                ? strtoupper((string) ($filters['status'] ?? 'ACTIVA'))
                : 'ACTIVA',
            'movement_id' => max(0, (int) ($filters['movement_id'] ?? 0)),
            'date_from' => $this->dateOrEmpty($filters['date_from'] ?? null),
            'date_to' => $this->dateOrEmpty($filters['date_to'] ?? null),
        ];
        $result = $this->evidenceDAO->paginate($normalized, $page, $perPage);

        return new PaginatedResult($result['items'], $result['total'], $page, $perPage);
    }

    /** @return array<string,mixed> */
    public function find(int $id, bool $includeDeleted = false): array
    {
        $evidence = $this->evidenceDAO->findById($id, $includeDeleted);

        if ($evidence === null) {
            throw new NotFoundException('La evidencia solicitada no existe o ya no está disponible.');
        }

        return $evidence;
    }

    /** @return list<array<string,mixed>> */
    public function movementOptions(string $query = ''): array
    {
        return $this->evidenceDAO->movementOptions($query, 150);
    }

    /** @return array<string,mixed> */
    public function storageHealth(): array
    {
        return $this->storage->health();
    }

    /** @return array<string,mixed> */
    public function upload(
        int $movementId,
        UploadedFile $file,
        mixed $description,
        int $actorId,
        Request $request
    ): array {
        $validated = EvidenceValidator::validate($file, $this->config);
        $description = EvidenceValidator::description($description);
        $movement = $this->movementDAO->findById($movementId);

        if ($movement === null) {
            throw new NotFoundException('El movimiento al que se adjuntará la evidencia no existe.');
        }

        $this->assertEvidenceCapacity($movementId);

        if ($this->evidenceDAO->activeChecksumExists($movementId, $validated['checksum_sha256'])) {
            throw new ConflictException('El mismo archivo ya está adjunto a este movimiento.');
        }

        $directory = $this->movementDirectory($movement);
        $remoteName = $this->remoteName($validated['original_name'], $validated['extension']);
        $remotePath = $this->pathGuard->join($directory, $remoteName);
        $tempDirectory = $this->pathGuard->normalize(
            (string) $this->config->get('storage.evidence.temporary_directory', '.sigimo-temp'),
            false
        );
        $temporaryPath = $this->pathGuard->join(
            $tempDirectory,
            bin2hex(random_bytes(20)) . '.part'
        );
        $remotePromoted = false;

        try {
            $this->storage->ensureDirectory($directory);
            $this->storage->ensureDirectory($tempDirectory);
            $this->storage->upload($file->temporaryPath(), $temporaryPath);
            $remoteSize = $this->storage->size($temporaryPath);

            if ($remoteSize === null || $remoteSize !== $validated['size']) {
                throw new StorageException(
                    'La verificación de tamaño posterior a la carga no coincidió.',
                    'verify-upload',
                    true
                );
            }

            $this->storage->rename($temporaryPath, $remotePath);
            $remotePromoted = true;
        } catch (StorageException $exception) {
            $this->safeDeleteRemote($temporaryPath, 'archivo temporal incompleto');
            throw $this->unavailable($exception, 'No fue posible almacenar la evidencia en el servidor remoto.');
        }

        try {
            $evidenceId = $this->database->transaction(
                function (PDO $pdo) use (
                    $movementId,
                    $validated,
                    $description,
                    $actorId,
                    $remoteName,
                    $remotePath,
                    $request
                ): int {
                    $lockedMovement = $this->movementDAO->findByIdForUpdate($movementId, $pdo);

                    if ($lockedMovement === null) {
                        throw new NotFoundException('El movimiento dejó de estar disponible durante la carga.');
                    }

                    $this->assertEvidenceCapacity($movementId, $pdo);

                    if ($this->evidenceDAO->activeChecksumExists(
                        $movementId,
                        $validated['checksum_sha256'],
                        $pdo
                    )) {
                        throw new ConflictException('El mismo archivo ya está adjunto a este movimiento.');
                    }

                    $id = $this->evidenceDAO->create([
                        'movimiento_id' => $movementId,
                        'usuario_id' => $actorId,
                        'nombre_original' => $validated['original_name'],
                        'nombre_remoto' => $remoteName,
                        'ruta_remota' => $remotePath,
                        'mime_type' => $validated['mime_type'],
                        'tamano_bytes' => $validated['size'],
                        'checksum_sha256' => $validated['checksum_sha256'],
                        'descripcion' => $description,
                        'storage_driver' => $this->storage->driver(),
                    ], $pdo);
                    $this->auditService->record(
                        $actorId,
                        'evidencias',
                        'evidencia_cargada',
                        'evidencias',
                        $id,
                        'Se cargó una evidencia digital asociada a un movimiento.',
                        [
                            'movement_id' => $movementId,
                            'movement_folio' => $lockedMovement['folio'],
                            'original_name' => $validated['original_name'],
                            'mime_type' => $validated['mime_type'],
                            'size' => $validated['size'],
                            'checksum_sha256' => $validated['checksum_sha256'],
                            'storage_driver' => $this->storage->driver(),
                            'remote_path' => $remotePath,
                        ],
                        $request,
                        $pdo,
                        true
                    );

                    return $id;
                }
            );
        } catch (Throwable $exception) {
            if ($remotePromoted) {
                $this->safeDeleteRemote($remotePath, 'archivo promovido sin metadato confirmado');
            }

            throw $exception;
        }

        return $this->find($evidenceId);
    }

    /** @return array{evidence:array<string,mixed>,content:string} */
    public function download(int $id, int $actorId, Request $request): array
    {
        $evidence = $this->find($id);
        $temp = $this->temporaryFile('evidence-download-');

        try {
            $this->storage->download((string) $evidence['ruta_remota'], $temp);
            $actualSize = is_file($temp) ? (int) filesize($temp) : -1;

            if ($actualSize !== (int) $evidence['tamano_bytes']) {
                throw new StorageException('El tamaño descargado no coincide con el metadato registrado.', 'verify-download');
            }

            if ((bool) $this->config->get('storage.evidence.verify_download_checksum', true)
                && is_string($evidence['checksum_sha256'])
                && $evidence['checksum_sha256'] !== '') {
                $checksum = hash_file('sha256', $temp);

                if (!is_string($checksum) || !hash_equals($evidence['checksum_sha256'], $checksum)) {
                    throw new StorageException('La evidencia no superó la verificación de integridad SHA-256.', 'verify-download');
                }
            }

            $content = file_get_contents($temp);

            if (!is_string($content)) {
                throw new StorageException('No fue posible leer el archivo temporal de descarga.', 'download');
            }
        } catch (StorageException $exception) {
            throw $this->unavailable($exception, 'No fue posible descargar o verificar la evidencia.');
        } finally {
            @unlink($temp);
        }

        $this->auditService->record(
            $actorId,
            'evidencias',
            'evidencia_descargada',
            'evidencias',
            $id,
            'Se descargó una evidencia digital.',
            [
                'movement_id' => $evidence['movimiento_id'],
                'movement_folio' => $evidence['movimiento']['folio'],
                'original_name' => $evidence['nombre_original'],
                'checksum_sha256' => $evidence['checksum_sha256'],
            ],
            $request
        );

        return ['evidence' => $evidence, 'content' => $content];
    }

    /** @return array<string,mixed> */
    public function delete(int $id, int $actorId, Request $request): array
    {
        $trashRoot = $this->pathGuard->normalize(
            (string) $this->config->get('storage.evidence.trash_directory', '.sigimo-trash'),
            false
        );
        $trashPath = $this->pathGuard->join(
            $trashRoot,
            date('Y/m/d'),
            sprintf('%d-%s.deleted', $id, bin2hex(random_bytes(12)))
        );
        $movedToTrash = false;
        $originalPath = null;

        try {
            $this->database->transaction(
                function (PDO $pdo) use (
                    $id,
                    $actorId,
                    $request,
                    $trashPath,
                    &$movedToTrash,
                    &$originalPath
                ): void {
                    $evidence = $this->evidenceDAO->findByIdForUpdate($id, $pdo);

                    if ($evidence === null) {
                        throw new NotFoundException('La evidencia solicitada no existe.');
                    }

                    if ($evidence['estado'] !== 'ACTIVA') {
                        throw new ConflictException('La evidencia ya fue eliminada anteriormente.');
                    }

                    $originalPath = (string) $evidence['ruta_remota'];

                    if (!$this->storage->exists($originalPath)) {
                        throw new ConflictException(
                            'El metadato existe, pero el archivo remoto no está disponible. Requiere conciliación administrativa.'
                        );
                    }

                    $this->storage->ensureDirectory(dirname($trashPath));
                    $this->storage->rename($originalPath, $trashPath);
                    $movedToTrash = true;
                    $this->evidenceDAO->markDeleted($id, $actorId, $trashPath, $pdo);
                    $this->auditService->record(
                        $actorId,
                        'evidencias',
                        'evidencia_eliminada',
                        'evidencias',
                        $id,
                        'Se retiró una evidencia y se conservó su metadato histórico.',
                        [
                            'movement_id' => $evidence['movimiento_id'],
                            'original_name' => $evidence['nombre_original'],
                            'remote_path' => $originalPath,
                            'trash_path' => $trashPath,
                        ],
                        $request,
                        $pdo,
                        true
                    );
                }
            );
        } catch (StorageException $exception) {
            $this->restoreAfterFailedDeletion($movedToTrash, $trashPath, $originalPath);
            throw $this->unavailable($exception, 'No fue posible retirar la evidencia del servidor remoto.');
        } catch (Throwable $exception) {
            $this->restoreAfterFailedDeletion($movedToTrash, $trashPath, $originalPath);
            throw $exception;
        }

        try {
            $this->storage->delete($trashPath);
        } catch (Throwable $exception) {
            // La evidencia ya no es accesible y la transacción quedó confirmada.
            // El residuo queda confinado en la papelera y puede limpiarse después.
            $this->logger->warning('La evidencia quedó pendiente de limpieza física en la papelera remota.', [
                'evidence_id' => $id,
                'trash_path' => $trashPath,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
        }

        return $this->find($id, true);
    }

    private function assertEvidenceCapacity(int $movementId, ?PDO $pdo = null): void
    {
        $maximum = max(1, (int) $this->config->get('storage.evidence.max_per_movement', 20));
        $count = $this->evidenceDAO->activeCountForMovement($movementId, $pdo);

        if ($count >= $maximum) {
            throw new ConflictException(
                "El movimiento ya alcanzó el máximo de {$maximum} evidencias activas.",
                ['max_per_movement' => $maximum, 'current' => $count]
            );
        }
    }

    /** @param array<string,mixed> $movement */
    private function movementDirectory(array $movement): string
    {
        $root = $this->pathGuard->normalize(
            (string) $this->config->get('storage.evidence.movement_directory', 'movimientos'),
            false
        );
        $date = new DateTimeImmutable((string) $movement['fecha_movimiento']);
        $folio = $this->pathGuard->safeSegment((string) $movement['folio'], 'movimiento-' . $movement['id']);

        return $this->pathGuard->join($root, $date->format('Y'), $date->format('m'), $folio, 'evidencias');
    }

    private function remoteName(string $originalName, string $extension): string
    {
        $base = (string) pathinfo($originalName, PATHINFO_FILENAME);
        $base = substr($this->pathGuard->safeSegment($base, 'evidencia'), 0, 60);

        return sprintf(
            'ev-%s-%s-%s.%s',
            date('YmdHis'),
            bin2hex(random_bytes(10)),
            $base,
            $extension
        );
    }

    private function temporaryFile(string $prefix): string
    {
        $configured = trim((string) $this->config->get('storage.temp_path', 'storage/temp'));
        $basePath = dirname(__DIR__, 2);
        $directory = $configured;

        if (!str_starts_with($configured, '/') && preg_match('/^[A-Za-z]:[\\\\\/]/', $configured) !== 1) {
            $directory = $basePath . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $configured);
        }

        if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new ServiceUnavailableException('No fue posible preparar el directorio temporal del servidor.');
        }

        $file = tempnam($directory, $prefix);

        if (!is_string($file)) {
            throw new ServiceUnavailableException('No fue posible crear un archivo temporal seguro.');
        }

        return $file;
    }

    private function safeDeleteRemote(string $path, string $context): void
    {
        try {
            if ($this->storage->exists($path) && !$this->storage->isDirectory($path)) {
                $this->storage->delete($path);
            }
        } catch (Throwable $exception) {
            $this->logger->error('No fue posible limpiar un archivo remoto después de un fallo.', [
                'context' => $context,
                'remote_path' => $path,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function restoreAfterFailedDeletion(bool $moved, string $trashPath, ?string $originalPath): void
    {
        if (!$moved || $originalPath === null) {
            return;
        }

        try {
            if ($this->storage->exists($trashPath)) {
                $this->storage->rename($trashPath, $originalPath);
            }
        } catch (Throwable $restoreException) {
            $this->logger->error('No fue posible restaurar una evidencia después de fallar la transacción.', [
                'trash_path' => $trashPath,
                'original_path' => $originalPath,
                'exception' => $restoreException::class,
                'message' => $restoreException->getMessage(),
            ]);
        }
    }

    private function unavailable(StorageException $exception, string $publicMessage): ServiceUnavailableException
    {
        $this->logger->error('Falló una operación de almacenamiento de evidencias.', [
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

    private function dateOrEmpty(mixed $value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date instanceof DateTimeImmutable && $date->format('Y-m-d') === $value ? $value : '';
    }
}
