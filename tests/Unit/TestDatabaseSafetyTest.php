<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\TestDatabase;
use Tests\Support\TestEnvironment;

final class TestDatabaseSafetyTest extends TestCase
{
    private string $previous;

    protected function setUp(): void
    {
        $this->previous = TestEnvironment::value('TEST_DB_DATABASE', 'sigimo_test');
    }

    protected function tearDown(): void
    {
        TestEnvironment::set('TEST_DB_DATABASE', $this->previous);
    }

    public function testDatabaseNameEndingInTestIsAccepted(): void
    {
        TestEnvironment::set('TEST_DB_DATABASE', 'sigimo_ci_test');

        self::assertSame('sigimo_ci_test', TestDatabase::requireSafeDatabaseName());
    }

    public function testProductionLikeDatabaseNameIsRejected(): void
    {
        TestEnvironment::set('TEST_DB_DATABASE', 'sigimo');

        $this->expectException(RuntimeException::class);
        TestDatabase::requireSafeDatabaseName();
    }
}
