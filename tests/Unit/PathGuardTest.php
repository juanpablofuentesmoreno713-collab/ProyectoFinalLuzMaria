<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Storage\PathGuard;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PathGuardTest extends TestCase
{
    private PathGuard $guard;

    protected function setUp(): void
    {
        $this->guard = new PathGuard();
    }

    public function testNormalizesAndJoinsRelativePaths(): void
    {
        self::assertSame('movimientos/2026/ENT-001', $this->guard->join('movimientos', './2026', 'ENT-001'));
    }

    public function testRejectsTraversal(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->guard->normalize('movimientos/../../etc/passwd');
    }

    public function testRejectsAbsoluteAndProtocolPaths(): void
    {
        foreach (['/etc/passwd', 'C:\\Windows', 'ftp://host/ruta'] as $path) {
            try {
                $this->guard->normalize($path);
                self::fail("La ruta {$path} debió rechazarse.");
            } catch (InvalidArgumentException) {
                self::assertTrue(true);
            }
        }
    }

    public function testSafeSegmentRemovesUnsafeCharacters(): void
    {
        self::assertSame('Factura-proveedor-2026.pdf', $this->guard->safeSegment('Factura proveedor 2026.pdf'));
        self::assertSame('archivo', $this->guard->safeSegment('../'));
    }
}
