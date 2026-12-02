<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tests\Support\SqlScriptRunner;

final class SqlScriptRunnerTest extends TestCase
{
    public function testSplitsStatementsWithoutBreakingQuotedSemicolons(): void
    {
        $sql = <<<'SQL'
-- comentario
CREATE TABLE prueba (id INT, texto VARCHAR(50));
INSERT INTO prueba VALUES (1, 'valor;interno');
/* bloque; ignorado */
INSERT INTO prueba VALUES (2, "otro;valor");
SQL;

        $statements = SqlScriptRunner::statements($sql);

        self::assertCount(3, $statements);
        self::assertStringContainsString("'valor;interno'", $statements[1]);
        self::assertStringContainsString('"otro;valor"', $statements[2]);
    }

    public function testKeepsBacktickIdentifiers(): void
    {
        $statements = SqlScriptRunner::statements('SELECT `campo;especial` FROM `tabla`;');

        self::assertSame(['SELECT `campo;especial` FROM `tabla`'], $statements);
    }
}
