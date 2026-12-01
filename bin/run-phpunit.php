<?php

declare(strict_types=1);

$basePath = dirname(__DIR__);
$arguments = array_slice($argv, 1);
$configured = trim((string) getenv('PHPUNIT_BINARY'));

/** @return list<string>|null */
$commandForFile = static function (string $file): ?array {
    if (!is_file($file)) {
        return null;
    }

    $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

    if (PHP_OS_FAMILY === 'Windows' && in_array($extension, ['bat', 'cmd'], true)) {
        $shell = getenv('COMSPEC');
        $shell = is_string($shell) && trim($shell) !== '' ? $shell : 'cmd.exe';

        return [$shell, '/D', '/S', '/C', $file];
    }

    // Los proxies de Composer sin extensión son scripts PHP. Invocarlos con
    // PHP_BINARY funciona de forma consistente en Windows, Linux y macOS.
    if (in_array($extension, ['', 'php', 'phar'], true)) {
        return [PHP_BINARY, $file];
    }

    return [$file];
};

$command = null;
$candidates = array_values(array_filter([
    $configured !== '' ? $configured : null,
    $basePath . '/vendor/bin/phpunit',
    $basePath . '/vendor/bin/phpunit.bat',
    $basePath . '/tools/phpunit.phar',
], static fn (?string $value): bool => is_string($value) && $value !== ''));

foreach ($candidates as $candidate) {
    $command = $commandForFile($candidate);
    if ($command !== null) {
        break;
    }
}

if ($command === null && PHP_OS_FAMILY === 'Windows') {
    $pipes = [];
    $probe = @proc_open(['where.exe', 'phpunit'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $basePath);

    if (is_resource($probe)) {
        $stdout = stream_get_contents($pipes[1]) ?: '';
        stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($probe);

        if ($code === 0) {
            foreach (preg_split('/\R/', trim($stdout)) ?: [] as $candidate) {
                $command = $commandForFile(trim($candidate));
                if ($command !== null) {
                    break;
                }
            }
        }
    }
}

if ($command === null && PHP_OS_FAMILY !== 'Windows') {
    $probePipes = [];
    $probe = @proc_open(['phpunit', '--version'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $probePipes, $basePath);

    if (is_resource($probe)) {
        $stdout = stream_get_contents($probePipes[1]) ?: '';
        $stderr = stream_get_contents($probePipes[2]) ?: '';
        fclose($probePipes[1]);
        fclose($probePipes[2]);
        $code = proc_close($probe);

        if ($code === 0 && str_contains($stdout . $stderr, 'PHPUnit')) {
            $command = ['phpunit'];
        }
    }
}

if ($command === null) {
    fwrite(STDERR, <<<'TEXT'
No se encontró PHPUnit.

Opciones compatibles con SIGIMO:
  1. GitHub Actions lo instala mediante shivammathur/setup-php.
  2. Instala PHPUnit 11.5 globalmente con Composer.
  3. Guarda phpunit.phar como tools/phpunit.phar.
  4. Define PHPUNIT_BINARY con la ruta del ejecutable.

PHPUnit 11.5 se eligió para conservar compatibilidad con PHP 8.2.
TEXT
    );
    fwrite(STDERR, PHP_EOL);
    exit(2);
}

$command[] = '--configuration';
$command[] = $basePath . '/phpunit.xml';
$command = [...$command, ...$arguments];
$pipes = [];
$process = proc_open($command, [0 => STDIN, 1 => STDOUT, 2 => STDERR], $pipes, $basePath);

if (!is_resource($process)) {
    fwrite(STDERR, "No fue posible iniciar PHPUnit.\n");
    exit(1);
}

exit(proc_close($process));
