<?php

declare(strict_types=1);

$basePath = dirname(__DIR__);
$checks = [];
$add = static function (bool $ok, string $name, string $detail = '') use (&$checks): void {
    $checks[] = ['ok' => $ok, 'name' => $name, 'detail' => $detail];
};

foreach (['.env.example', '.env.testing.example', '.env.production.example', 'VERSION', 'composer.json', 'composer.lock', 'phpunit.xml', '.github/workflows/ci.yml', '.github/workflows/release-package.yml', 'ops/apache/sigimo-https.conf.example', 'ops/php/sigimo-production.ini.example'] as $relative) {
    $add(is_file($basePath . '/' . $relative), "Archivo requerido: {$relative}");
}

$gitignore = is_file($basePath . '/.gitignore') ? (string) file_get_contents($basePath . '/.gitignore') : '';

foreach (['/vendor/', '.env', '.env.*', '/storage/logs/*', '/build/'] as $rule) {
    $add(str_contains($gitignore, $rule), "Regla .gitignore: {$rule}");
}

foreach (['.env', '.env.testing', '.env.production'] as $sensitive) {
    $output = [];
    $exitCode = 0;

    $nullDevice = PHP_OS_FAMILY === 'Windows'
        ? 'NUL'
        : '/dev/null';

    $command = 'git -C '
        . escapeshellarg($basePath)
        . ' ls-files --error-unmatch -- '
        . escapeshellarg($sensitive)
        . ' 2>'
        . $nullDevice;

    exec($command, $output, $exitCode);

    $isTracked = $exitCode === 0;

    $detail = is_file($basePath . '/' . $sensitive)
        ? 'Presente localmente, pero no versionado'
        : 'Ausente del entorno local';

    $add(
        !$isTracked,
        "Archivo sensible no versionado: {$sensitive}",
        $detail
    );
}
$publicForbidden = [];
$public = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($basePath . '/public', FilesystemIterator::SKIP_DOTS));
foreach ($public as $item) {
    if (!$item instanceof SplFileInfo || !$item->isFile()) {
        continue;
    }
    $name = strtolower($item->getFilename());
    if (preg_match('/(^\.env|\.(?:sql|log|pem|key|p12|pfx|bak)$)/', $name) === 1) {
        $publicForbidden[] = str_replace('\\', '/', substr($item->getPathname(), strlen($basePath) + 1));
    }
}
$add($publicForbidden === [], 'El directorio public/ no expone archivos sensibles', implode(', ', $publicForbidden));

$sourceRoots = ['app', 'config', 'routes', 'resources/views', 'public'];
$dangerous = [];
$secretFindings = [];
$secretPatterns = [
    '/-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----/',
    '/\bAKIA[0-9A-Z]{16}\b/',
    '/\bgh[pousr]_[A-Za-z0-9_]{30,}\b/',
    '/\bAIza[0-9A-Za-z_-]{30,}\b/',
];

foreach ($sourceRoots as $root) {
    $path = $basePath . '/' . $root;
    if (!is_dir($path)) {
        continue;
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $item) {
        if (!$item instanceof SplFileInfo || !$item->isFile()) {
            continue;
        }
        $extension = strtolower($item->getExtension());
        if (!in_array($extension, ['php', 'js', 'css', 'json'], true)) {
            continue;
        }
        $contents = (string) file_get_contents($item->getPathname());
        $relative = str_replace('\\', '/', substr($item->getPathname(), strlen($basePath) + 1));
        if ($extension === 'php' && preg_match('/(?<!->)(?<!::)\b(?:eval|shell_exec|system|passthru|popen|unserialize)\s*\(/i', $contents) === 1) {
            $dangerous[] = $relative;
        }
        foreach ($secretPatterns as $pattern) {
            if (preg_match($pattern, $contents) === 1) {
                $secretFindings[] = $relative;
                break;
            }
        }
    }
}
$add($dangerous === [], 'Sin funciones PHP de alto riesgo en el código web', implode(', ', $dangerous));
$add($secretFindings === [], 'Sin patrones de secretos de alta confianza', implode(', ', array_unique($secretFindings)));

$databaseSource = is_file($basePath . '/app/Core/Database.php') ? (string) file_get_contents($basePath . '/app/Core/Database.php') : '';
$add(str_contains($databaseSource, 'PDO::ATTR_EMULATE_PREPARES => false'), 'PDO usa preparaciones nativas');
$add(str_contains($databaseSource, 'PDO::ERRMODE_EXCEPTION'), 'PDO genera excepciones controlables');

$securitySource = is_file($basePath . '/config/security.php') ? (string) file_get_contents($basePath . '/config/security.php') : '';
$add(str_contains($securitySource, 'content_security_policy'), 'Existe política CSP centralizada');
$add(str_contains($securitySource, 'secure_cookies'), 'Existe configuración de cookies Secure');

$routes = (string) @file_get_contents($basePath . '/routes/api.php');
$add(str_contains($routes, 'CsrfMiddleware::class'), 'Las rutas mutables integran CSRF');
$add(str_contains($routes, 'PermissionMiddleware::class'), 'Las rutas privadas integran RBAC');

$composer = json_decode((string) @file_get_contents($basePath . '/composer.json'), true);
$lock = json_decode((string) @file_get_contents($basePath . '/composer.lock'), true);
$add(is_array($composer), 'composer.json es JSON válido');
$add(is_array($lock), 'composer.lock es JSON válido');

if (is_array($composer) && is_array($lock)) {
    $keys = ['name', 'version', 'require', 'require-dev', 'conflict', 'replace', 'provide', 'minimum-stability', 'prefer-stable', 'repositories', 'extra'];
    $content = [];
    foreach (array_intersect($keys, array_keys($composer)) as $key) {
        $content[$key] = $composer[$key];
    }
    if (isset($composer['config']['platform'])) {
        $content['config']['platform'] = $composer['config']['platform'];
    }
    if (isset($composer['config']['policy'])) {
        $content['config']['policy'] = $composer['config']['policy'];
    }
    ksort($content);
    $calculated = md5((string) json_encode($content));
    $locked = (string) ($lock['content-hash'] ?? '');
    $add($locked !== '' && hash_equals($calculated, $locked), 'composer.lock corresponde a composer.json', $locked);
}

$productionEnvExample = (string) @file_get_contents($basePath . '/.env.production.example');
$add($productionEnvExample !== '' && str_contains($productionEnvExample, 'APP_ENV=production'), '.env.production.example fija APP_ENV=production');
$add($productionEnvExample !== '' && str_contains($productionEnvExample, 'APP_DEBUG=false'), '.env.production.example desactiva APP_DEBUG');
$add($productionEnvExample !== '' && str_contains($productionEnvExample, 'SESSION_SECURE_COOKIE=true'), '.env.production.example exige cookies Secure');
$add($productionEnvExample !== '' && str_contains($productionEnvExample, 'HSTS_ENABLED=true'), '.env.production.example habilita HSTS');
$add($productionEnvExample !== '' && str_contains($productionEnvExample, 'HEALTH_EXPOSE_DETAILS=false'), '.env.production.example oculta detalles de salud');

$envExample = (string) @file_get_contents($basePath . '/.env.example');
$add(preg_match('/^APP_KEY=\s*$/m', $envExample) === 1, '.env.example no contiene APP_KEY real');
$add(preg_match('/^DB_PASSWORD=\s*$/m', $envExample) === 1, '.env.example no contiene contraseña MySQL real');
$add(preg_match('/^FTP_PASSWORD=\s*$/m', $envExample) === 1, '.env.example no contiene contraseña FTP real');

$errors = 0;
fwrite(STDOUT, "SIGIMO - Auditoría estática de seguridad\n" . str_repeat('=', 84) . "\n");
foreach ($checks as $check) {
    $label = $check['ok'] ? '[OK]' : '[ERROR]';
    printf("%-8s %-54s %s\n", $label, $check['name'], $check['detail']);
    if (!$check['ok']) {
        $errors++;
    }
}
fwrite(STDOUT, str_repeat('-', 84) . "\n");
printf("Resultado: %d error(es).\n", $errors);
exit($errors === 0 ? 0 : 1);
