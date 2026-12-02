<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\Decimal;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DecimalTest extends TestCase
{
    public function testAddPreservesThreeDecimalPlaces(): void
    {
        self::assertSame('12.346', Decimal::add('10.001', '2.345'));
    }

    public function testSubtractPreservesThreeDecimalPlaces(): void
    {
        self::assertSame('7.656', Decimal::subtract('10.001', '2.345'));
    }

    public function testCompareDoesNotUseFloatingPoint(): void
    {
        self::assertSame(1, Decimal::compare('900719925474.099', '900719925474.098'));
        self::assertSame(0, Decimal::compare('1.2', '1.200'));
        self::assertSame(-1, Decimal::compare('0.009', '0.010'));
    }

    public function testSubtractRejectsNegativeResult(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Decimal::subtract('1.000', '1.001');
    }

    public function testInvalidDecimalIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Decimal::toScaledInt('1e3');
    }
}
