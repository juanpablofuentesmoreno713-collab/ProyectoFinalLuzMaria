<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\DTO\UploadedFile;
use App\Exceptions\ConflictException;
use App\Services\EvidenceService;
use App\Services\MovementService;
use Tests\Support\DatabaseTestCase;
use Tests\Support\FixtureFactory;
use Tests\Support\TestDatabase;

final class EvidenceIntegrationTest extends DatabaseTestCase
{
    protected bool $transactional = false;
    private string $temporaryFile;
    private string $remoteRoot;

    protected function setUp(): void
    {
        parent::setUp();
        TestDatabase::prepare(true);
        $this->remoteRoot = SIGIMO_BASE_PATH . '/storage/temp/test-remote';
        $this->removeTree($this->remoteRoot);
        mkdir($this->remoteRoot, 0775, true);
        $this->temporaryFile = tempnam(SIGIMO_BASE_PATH . '/storage/temp', 'phpunit-png-') ?: '';
        file_put_contents($this->temporaryFile, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl2nS8AAAAASUVORK5CYII='
        ));
    }

    protected function tearDown(): void
    {
        if ($this->temporaryFile !== '' && is_file($this->temporaryFile)) {
            unlink($this->temporaryFile);
        }
        $this->removeTree($this->remoteRoot);
        parent::tearDown();
    }

    public function testEvidenceCanBeUploadedVerifiedDownloadedAndLogicallyDeleted(): void
    {
        [$movementId, $actorId] = $this->movement();
        /** @var EvidenceService $service */
        $service = $this->service(EvidenceService::class);
        $uploaded = $service->upload(
            $movementId,
            UploadedFile::forTest('comprobante.png', $this->temporaryFile, 'image/png'),
            'Evidencia de integración',
            $actorId,
            FixtureFactory::request('POST', '/api/evidencias')
        );

        self::assertSame('ACTIVA', $uploaded['estado']);
        self::assertSame(hash_file('sha256', $this->temporaryFile), $uploaded['checksum_sha256']);
        self::assertFileExists($this->remoteRoot . '/' . $uploaded['ruta_remota']);

        $download = $service->download((int) $uploaded['id'], $actorId, FixtureFactory::request('GET', '/api/evidencias/1/descargar'));
        self::assertSame(file_get_contents($this->temporaryFile), $download['content']);

        $deleted = $service->delete((int) $uploaded['id'], $actorId, FixtureFactory::request('DELETE', '/api/evidencias/1'));
        self::assertSame('ELIMINADA', $deleted['estado']);
        self::assertFileDoesNotExist($this->remoteRoot . '/' . $uploaded['ruta_remota']);
    }

    public function testDuplicateEvidenceForSameMovementIsRejected(): void
    {
        [$movementId, $actorId] = $this->movement();
        /** @var EvidenceService $service */
        $service = $this->service(EvidenceService::class);
        $file = UploadedFile::forTest('comprobante.png', $this->temporaryFile, 'image/png');
        $service->upload($movementId, $file, null, $actorId, FixtureFactory::request());

        $this->expectException(ConflictException::class);
        $service->upload($movementId, $file, null, $actorId, FixtureFactory::request());
    }

    /** @return array{int,int} */
    private function movement(): array
    {
        $actor = $this->fixtures->user();
        $categoryId = $this->fixtures->category();
        $productId = $this->fixtures->product($categoryId);
        $warehouseId = $this->fixtures->warehouse();
        /** @var MovementService $movements */
        $movements = $this->service(MovementService::class);
        $result = $movements->createEntry([
            'almacen_destino_id' => $warehouseId,
            'motivo' => 'Movimiento con evidencia',
            'detalles' => [['producto_id' => $productId, 'cantidad' => '1.000']],
        ], $actor['id'], FixtureFactory::request());

        return [(int) $result['movement']['id'], $actor['id']];
    }

    private function removeTree(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($path);
    }
}
