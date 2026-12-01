<?php

declare(strict_types=1);

$basePath = dirname(__DIR__);
$excluded = ['vendor', 'storage', 'build', '.git', '.phpunit.cache'];
$files = [];
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($basePath, FilesystemIterator::SKIP_DOTS)
);

foreach ($iterator as $item) {
    if (!$item instanceof SplFileInfo || !$item->isFile() || strtolower($item->getExtension()) !== 'php') {
        continue;
    }

    $relative = str_replace('\\', '/', substr($item->getPathname(), strlen($basePath) + 1));
    $top = explode('/', $relative, 2)[0];

    if (in_array($top, $excluded, true)) {
        continue;
    }

    $files[] = $item->getPathname();
}

sort($files);
$failures = [];

foreach ($files as $file) {
    $command = [PHP_BINARY, '-l', $file];
    $pipes = [];
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $basePath);

    if (!is_resource($process)) {
        $failures[] = $file . ': no fue posible iniciar php -l.';
        continue;
    }

    $stdout = stream_get_contents($pipes[1]) ?: '';
    $stderr = stream_get_contents($pipes[2]) ?: '';
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($process);

    if ($code !== 0) {
        $failures[] = str_replace($basePath . DIRECTORY_SEPARATOR, '', $file) . ': ' . trim($stdout . "\n" . $stderr);
    }
}

printf("Sintaxis PHP: %d archivo(s) revisado(s).\n", count($files));

if ($failures !== []) {
    foreach ($failures as $failure) {
        fwrite(STDERR, "[ERROR] {$failure}\n");
    }
    printf("Fallos: %d\n", count($failures));
    exit(1);
}

fwrite(STDOUT, "Fallos: 0\n");
