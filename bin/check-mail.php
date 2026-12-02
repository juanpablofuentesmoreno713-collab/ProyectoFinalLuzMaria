<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Database;
use App\Core\Environment;
use App\Helpers\Logger;

$basePath = dirname(__DIR__);
$autoload = $basePath . '/vendor/autoload.php';

if (!is_file($autoload)) {
    fwrite(STDERR, "Falta vendor/autoload.php. Ejecuta composer install.\n");
    exit(1);
}

require $autoload;
Environment::load($basePath . '/.env');
$config = new Config($basePath . '/config');
$withDatabase = in_array('--db', $argv, true);
$results = [];
$add = static function (string $status, string $name, string $detail) use (&$results): void {
    $results[] = compact('status', 'name', 'detail');
};

$composerContents = (string) file_get_contents($basePath . '/composer.json');
$composer = json_decode($composerContents, true);
$lock = json_decode((string) file_get_contents($basePath . '/composer.lock'), true);
$add(isset($composer['require']['phpmailer/phpmailer']) ? 'OK' : 'ERROR', 'Dependencia PHPMailer declarada', $composer['require']['phpmailer/phpmailer'] ?? 'No declarada');
$lockedVersion = null;
foreach (($lock['packages'] ?? []) as $package) {
    if (is_array($package) && ($package['name'] ?? null) === 'phpmailer/phpmailer') {
        $lockedVersion = $package['version'] ?? null;
        break;
    }
}
$add($lockedVersion === 'v7.2.0' ? 'OK' : 'ERROR', 'Versión bloqueada', is_string($lockedVersion) ? $lockedVersion : 'No encontrada');

// Replica Composer\Package\Locker::getContentHash() para detectar un lock
// desactualizado aun cuando Composer no esté instalado globalmente.
$relevantKeys = [
    'name', 'version', 'require', 'require-dev', 'conflict', 'replace',
    'provide', 'minimum-stability', 'prefer-stable', 'repositories', 'extra',
];
$relevantContent = [];

if (is_array($composer)) {
    foreach (array_intersect($relevantKeys, array_keys($composer)) as $key) {
        $relevantContent[$key] = $composer[$key];
    }

    if (isset($composer['config']['platform'])) {
        $relevantContent['config']['platform'] = $composer['config']['platform'];
    }

    if (isset($composer['config']['policy'])) {
        $relevantContent['config']['policy'] = $composer['config']['policy'];
    }
}

ksort($relevantContent);
$calculatedHash = md5((string) json_encode($relevantContent));
$lockedHash = is_array($lock) ? (string) ($lock['content-hash'] ?? '') : '';
$add(
    $lockedHash !== '' && hash_equals($calculatedHash, $lockedHash) ? 'OK' : 'ERROR',
    'Integridad composer.lock',
    $lockedHash !== '' ? $lockedHash : 'content-hash no encontrado'
);
$add(extension_loaded('openssl') ? 'OK' : 'ERROR', 'Extensión OpenSSL', extension_loaded('openssl') ? 'Disponible' : 'No disponible');

$appKey = trim((string) $config->get('security.app_key', ''));
$add(strlen($appKey) >= 32 ? 'OK' : 'ERROR', 'APP_KEY', strlen($appKey) >= 32 ? 'Configurada' : 'Genera una clave con composer app:key');
$appUrl = (string) $config->get('app.url', '');
$validUrl = filter_var($appUrl, FILTER_VALIDATE_URL) !== false && in_array(parse_url($appUrl, PHP_URL_SCHEME), ['http', 'https'], true);
$add($validUrl ? 'OK' : 'ERROR', 'APP_URL', $validUrl ? $appUrl : 'Debe ser una URL absoluta para construir enlaces de correo');

$transport = strtolower((string) $config->get('mail.transport', 'log'));
$add(in_array($transport, ['log', 'smtp'], true) ? 'OK' : 'ERROR', 'Transporte de correo', $transport);
$from = (string) $config->get('mail.from_address', '');
$add(filter_var($from, FILTER_VALIDATE_EMAIL) !== false ? 'OK' : 'ERROR', 'Remitente', $from !== '' ? $from : 'No configurado');

if ($transport === 'smtp') {
    $host = trim((string) $config->get('mail.host', ''));
    $port = (int) $config->get('mail.port', 0);
    $encryption = strtolower((string) $config->get('mail.encryption', ''));
    $add($host !== '' ? 'OK' : 'ERROR', 'Servidor SMTP', $host !== '' ? $host : 'No configurado');
    $add($port >= 1 && $port <= 65535 ? 'OK' : 'ERROR', 'Puerto SMTP', (string) $port);
    $add(in_array($encryption, ['none', 'tls', 'starttls', 'ssl', 'smtps'], true) ? 'OK' : 'ERROR', 'Cifrado SMTP', $encryption);
    $auth = (bool) $config->get('mail.auth', true);
    $credentialsReady = !$auth || ((string) $config->get('mail.username', '') !== '' && (string) $config->get('mail.password', '') !== '');
    $add($credentialsReady ? 'OK' : 'ERROR', 'Credenciales SMTP', $auth ? ($credentialsReady ? 'Configuradas' : 'Faltantes') : 'Autenticación desactivada');
} else {
    $path = (string) $config->get('mail.log_path', 'storage/mail');
    if (!str_starts_with($path, '/') && !preg_match('/^[A-Za-z]:[\\\\\/]/', $path)) {
        $path = $basePath . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
    }
    $directory = is_dir($path) ? $path : dirname($path);
    $add(is_dir($path) || (is_dir($directory) && is_writable($directory)) ? 'OK' : 'WARN', 'Directorio de correo local', $path);
}

foreach ([
    'database/migrations/006_mail_cookies.sql',
    'resources/views/auth/forgot-password.php',
    'resources/views/auth/reset-password.php',
    'app/Helpers/CookieHelper.php',
] as $relative) {
    $add(is_file($basePath . '/' . $relative) ? 'OK' : 'ERROR', $relative, is_file($basePath . '/' . $relative) ? 'Disponible' : 'Faltante');
}

if ($withDatabase) {
    $logger = new Logger($basePath . '/storage/logs/check-mail.log');
    $database = new Database($config, $logger);
    try {
        $pdo = $database->connection();
        $columns = $pdo->query("SHOW COLUMNS FROM recuperaciones_password")->fetchAll(PDO::FETCH_COLUMN);
        $tables = $pdo->query("SHOW TABLES LIKE 'solicitudes_password'")->fetchAll(PDO::FETCH_COLUMN);
        $users = $pdo->query("SHOW COLUMNS FROM usuarios LIKE 'session_version'")->fetchAll(PDO::FETCH_COLUMN);
        $ok = in_array('tipo', $columns, true)
            && in_array('password_hash_pendiente', $columns, true)
            && $tables !== []
            && $users !== [];
        $add($ok ? 'OK' : 'ERROR', 'Migración 006 en MySQL', $ok ? 'Estructura disponible' : 'Ejecuta database/migrations/006_mail_cookies.sql');
    } catch (Throwable $exception) {
        $add('ERROR', 'Migración 006 en MySQL', $exception->getMessage());
    }
}

$labels = ['OK' => '[OK]', 'WARN' => '[WARN]', 'ERROR' => '[ERROR]'];
fwrite(STDOUT, "SIGIMO - Verificación de correo y cookies\n" . str_repeat('=', 76) . "\n");
foreach ($results as $result) {
    printf("%-8s %-36s %s\n", $labels[$result['status']], $result['name'], $result['detail']);
}
$errors = count(array_filter($results, static fn (array $item): bool => $item['status'] === 'ERROR'));
$warnings = count(array_filter($results, static fn (array $item): bool => $item['status'] === 'WARN'));
fwrite(STDOUT, str_repeat('-', 76) . "\n");
printf("Resultado: %d error(es), %d advertencia(s).\n", $errors, $warnings);
exit($errors === 0 ? 0 : 1);
