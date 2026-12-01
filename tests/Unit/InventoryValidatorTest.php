<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Validation\InventoryValidator;
use PHPUnit\Framework\TestCase;

final class InventoryValidatorTest extends TestCase
{
    public function testPositiveQuantityIsNormalized(): void
    {
        $errors = [];
        self::assertSame('12.500', InventoryValidator::positiveQuantity('12.5', 'cantidad', 'La cantidad', $errors));
        self::assertSame([], $errors);
    }

    public function testZeroQuantityIsRejected(): void
    {
        $errors = [];
        InventoryValidator::positiveQuantity('0', 'cantidad', 'La cantidad', $errors);

        self::assertArrayHasKey('cantidad', $errors);
    }

    public function testTransferTypeAndDatesAreValidated(): void
    {
        $errors = [];
        self::assertSame('TRANSFERENCIA', InventoryValidator::movementType('transferencia', $errors));
        self::assertSame('2026-11-27', InventoryValidator::date('2026-11-27', 'fecha', 'La fecha', $errors));
        self::assertSame([], $errors);
    }

    public function testShortIdempotencyKeyIsRejected(): void
    {
        $errors = [];
        self::assertNull(InventoryValidator::idempotencyKey('corta', $errors));
        self::assertArrayHasKey('idempotency_key', $errors);
    }
}
