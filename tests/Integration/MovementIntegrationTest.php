<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Request;
use App\Exceptions\ConflictException;
use App\Exceptions\ValidationException;
use App\Services\MovementService;
use Tests\Support\DatabaseTestCase;
use Tests\Support\FixtureFactory;
use Tests\Support\TestDatabase;

final class MovementIntegrationTest extends DatabaseTestCase
{
    protected bool $transactional = false;

    protected function setUp(): void
    {
        parent::setUp();
        TestDatabase::prepare(true);
    }

    public function testEntryExitAndTransferUpdateStocksAtomically(): void
    {
        [$service, $actorId, $productId, $originId, $destinationId] = $this->scenario();

        $entry = $service->createEntry([
            'almacen_destino_id' => $originId,
            'motivo' => 'Entrada de prueba',
            'detalles' => [['producto_id' => $productId, 'cantidad' => '10.000']],
        ], $actorId, FixtureFactory::request());
        self::assertSame('10.000', $this->fixtures->quantity($productId, $originId));
        self::assertStringStartsWith('ENT-', $entry['movement']['folio']);

        $service->createExit([
            'almacen_origen_id' => $originId,
            'motivo' => 'Salida de prueba',
            'detalles' => [['producto_id' => $productId, 'cantidad' => '2.500']],
        ], $actorId, FixtureFactory::request());
        self::assertSame('7.500', $this->fixtures->quantity($productId, $originId));

        $service->createTransfer([
            'almacen_origen_id' => $originId,
            'almacen_destino_id' => $destinationId,
            'motivo' => 'Transferencia de prueba',
            'detalles' => [['producto_id' => $productId, 'cantidad' => '3.000']],
        ], $actorId, FixtureFactory::request());

        self::assertSame('4.500', $this->fixtures->quantity($productId, $originId));
        self::assertSame('3.000', $this->fixtures->quantity($productId, $destinationId));
    }

    public function testInsufficientExitRollsBackHeaderDetailsAndStock(): void
    {
        [$service, $actorId, $productId, $originId] = $this->scenario();
        $this->fixtures->stock($productId, $originId, '2.000');
        $before = (int) $this->pdo->query('SELECT COUNT(*) FROM movimientos')->fetchColumn();

        try {
            $service->createExit([
                'almacen_origen_id' => $originId,
                'motivo' => 'Salida imposible',
                'detalles' => [['producto_id' => $productId, 'cantidad' => '3.000']],
            ], $actorId, FixtureFactory::request());
            self::fail('La salida con stock insuficiente debió fallar.');
        } catch (ConflictException) {
            self::assertSame('2.000', $this->fixtures->quantity($productId, $originId));
            self::assertSame($before, (int) $this->pdo->query('SELECT COUNT(*) FROM movimientos')->fetchColumn());
            self::assertSame(0, (int) $this->pdo->query('SELECT COUNT(*) FROM detalle_movimientos')->fetchColumn());
        }
    }

    public function testSameWarehouseTransferIsRejectedBeforePersistence(): void
    {
        [$service, $actorId, $productId, $warehouseId] = $this->scenario();

        $this->expectException(ValidationException::class);
        $service->createTransfer([
            'almacen_origen_id' => $warehouseId,
            'almacen_destino_id' => $warehouseId,
            'motivo' => 'Transferencia inválida',
            'detalles' => [['producto_id' => $productId, 'cantidad' => '1.000']],
        ], $actorId, FixtureFactory::request());
    }

    public function testIdempotencyReturnsOriginalMovementWithoutDuplicatingStock(): void
    {
        [$service, $actorId, $productId, $warehouseId] = $this->scenario();
        $key = 'phpunit-idempotencia-entrada-0001';
        $request = Request::create('POST', '/tests', headers: ['Idempotency-Key' => $key]);
        $data = [
            'almacen_destino_id' => $warehouseId,
            'motivo' => 'Entrada idempotente',
            'detalles' => [['producto_id' => $productId, 'cantidad' => '5.000']],
        ];

        $first = $service->createEntry($data, $actorId, $request);
        $second = $service->createEntry($data, $actorId, $request);

        self::assertFalse($first['replayed']);
        self::assertTrue($second['replayed']);
        self::assertSame($first['movement']['id'], $second['movement']['id']);
        self::assertSame('5.000', $this->fixtures->quantity($productId, $warehouseId));
        self::assertSame(1, (int) $this->pdo->query('SELECT COUNT(*) FROM movimientos')->fetchColumn());
    }

    public function testCancellationCreatesCompensationAndRestoresStock(): void
    {
        [$service, $actorId, $productId, $warehouseId] = $this->scenario();
        $created = $service->createEntry([
            'almacen_destino_id' => $warehouseId,
            'motivo' => 'Entrada por anular',
            'detalles' => [['producto_id' => $productId, 'cantidad' => '4.000']],
        ], $actorId, FixtureFactory::request());

        $cancelled = $service->cancel((int) $created['movement']['id'], [
            'motivo' => 'Corrección de integración',
        ], $actorId, FixtureFactory::request());

        self::assertSame('0.000', $this->fixtures->quantity($productId, $warehouseId));
        self::assertSame('ANULADO', $cancelled['original']['estado']);
        self::assertTrue((bool) $cancelled['compensation']['es_compensatorio']);
        self::assertStringStartsWith('ANU-', $cancelled['compensation']['folio']);
    }

    /** @return array{MovementService,int,int,int,int} */
    private function scenario(): array
    {
        $actor = $this->fixtures->user();
        $categoryId = $this->fixtures->category();
        $productId = $this->fixtures->product($categoryId);
        $originId = $this->fixtures->warehouse();
        $destinationId = $this->fixtures->warehouse();
        /** @var MovementService $service */
        $service = $this->service(MovementService::class);

        return [$service, $actor['id'], $productId, $originId, $destinationId];
    }
}
