<?php

declare(strict_types=1);

$basePath = dirname(__DIR__);
$required = in_array('--required', $argv, true);
$node = getenv('NODE_BINARY');
$node = is_string($node) && trim($node) !== '' ? trim($node) : 'node';
$probePipes = [];
$probe = @proc_open([$node, '--version'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $probePipes, $basePath);

if (!is_resource($probe)) {
    $message = 'Node.js no está disponible; no se ejecutó node --check.';
    fwrite($required ? STDERR : STDOUT, ($required ? '[ERROR] ' : '[WARN] ') . $message . PHP_EOL);
    exit($required ? 1 : 0);
}

$version = trim(stream_get_contents($probePipes[1]) ?: '');
$error = trim(stream_get_contents($probePipes[2]) ?: '');
fclose($probePipes[1]);
fclose($probePipes[2]);
$probeCode = proc_close($probe);

if ($probeCode !== 0) {
    fwrite($required ? STDERR : STDOUT, ($required ? '[ERROR] ' : '[WARN] ') . ($error !== '' ? $error : 'Node.js no respondió correctamente.') . PHP_EOL);
    exit($required ? 1 : 0);
}

$files = glob($basePath . '/public/assets/js/*.js') ?: [];
sort($files);
$failures = [];

foreach ($files as $file) {
    $pipes = [];
    $process = proc_open([$node, '--check', $file], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $basePath);

    if (!is_resource($process)) {
        $failures[] = basename($file) . ': no fue posible iniciar node --check.';
        continue;
    }

    $stdout = stream_get_contents($pipes[1]) ?: '';
    $stderr = stream_get_contents($pipes[2]) ?: '';
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($process);

    if ($code !== 0) {
        $failures[] = basename($file) . ': ' . trim($stdout . "\n" . $stderr);
    }
}

printf("Sintaxis JavaScript: %d archivo(s) con Node.js %s.\n", count($files), $version);

if ($failures !== []) {
    foreach ($failures as $failure) {
        fwrite(STDERR, "[ERROR] {$failure}\n");
    }
    printf("Fallos: %d\n", count($failures));
    exit(1);
}

fwrite(STDOUT, "Fallos: 0\n");
