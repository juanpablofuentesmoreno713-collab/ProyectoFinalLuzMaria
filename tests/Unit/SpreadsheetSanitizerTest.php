<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\SpreadsheetSanitizer;
use PHPUnit\Framework\TestCase;

final class SpreadsheetSanitizerTest extends TestCase
{
    public function testFormulaPrefixesAreNeutralized(): void
    {
        foreach (['=1+1', '+SUM(A1:A2)', '-2+3', '@cmd', "\t=1", "\r=1", "\n=1"] as $value) {
            self::assertStringStartsWith("'", SpreadsheetSanitizer::text($value));
        }
    }

    public function testNormalTextIsNotModified(): void
    {
        self::assertSame('Producto 001', SpreadsheetSanitizer::text('Producto 001'));
    }

    public function testFilenameIsPortable(): void
    {
        self::assertSame('inventario-general-2026', SpreadsheetSanitizer::filename('Inventario general 2026'));
    }
}
