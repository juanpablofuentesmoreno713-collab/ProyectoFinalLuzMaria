<?php

declare(strict_types=1);

namespace Tests\Support;

use PDO;
use RuntimeException;

final class SqlScriptRunner
{
    /** @return list<string> */
    public static function statements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $quote = null;
        $lineComment = false;
        $blockComment = false;
        $length = strlen($sql);

        for ($index = 0; $index < $length; $index++) {
            $char = $sql[$index];
            $next = $index + 1 < $length ? $sql[$index + 1] : '';

            if ($lineComment) {
                if ($char === "\n") {
                    $lineComment = false;
                    $buffer .= $char;
                }
                continue;
            }

            if ($blockComment) {
                if ($char === '*' && $next === '/') {
                    $blockComment = false;
                    $index++;
                }
                continue;
            }

            if ($quote !== null) {
                $buffer .= $char;

                if ($char === '\\' && $index + 1 < $length) {
                    $buffer .= $sql[++$index];
                    continue;
                }

                if ($char === $quote) {
                    if ($next === $quote) {
                        $buffer .= $next;
                        $index++;
                    } else {
                        $quote = null;
                    }
                }
                continue;
            }

            if (($char === '-' && $next === '-' && ($index + 2 >= $length || ctype_space($sql[$index + 2]))) || $char === '#') {
                $lineComment = true;
                if ($char === '-') {
                    $index++;
                }
                continue;
            }

            if ($char === '/' && $next === '*') {
                $blockComment = true;
                $index++;
                continue;
            }

            if ($char === "'" || $char === '"' || $char === '`') {
                $quote = $char;
                $buffer .= $char;
                continue;
            }

            if ($char === ';') {
                $statement = trim($buffer);
                if ($statement !== '') {
                    $statements[] = $statement;
                }
                $buffer = '';
                continue;
            }

            $buffer .= $char;
        }

        $statement = trim($buffer);
        if ($statement !== '') {
            $statements[] = $statement;
        }

        return $statements;
    }

    public static function executeFile(PDO $pdo, string $file, bool $skipDatabaseDirectives = true): int
    {
        $contents = file_get_contents($file);
        if (!is_string($contents)) {
            throw new RuntimeException("No fue posible leer {$file}.");
        }

        $count = 0;
        foreach (self::statements($contents) as $statement) {
            $normalized = ltrim($statement);
            if ($skipDatabaseDirectives && preg_match('/^(?:CREATE\s+DATABASE|USE\s+)/i', $normalized) === 1) {
                continue;
            }
            $pdo->exec($statement);
            $count++;
        }

        return $count;
    }
}
