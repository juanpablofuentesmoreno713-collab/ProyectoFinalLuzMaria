<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Environment;

$basePath = dirname(__DIR__);
require_once $basePath . '/app/Helpers/Env.php';
require_once $basePath . '/app/Core/Environment.php';
require_once $basePath . '/app/Core/Config.php';

$options = [
    'db' => in_array('--db', $argv, true),
    'storage' => in_array('--storage', $argv, true),
    'json' => in_array('--json', $argv, true),
    'strict' => in_array('--strict', $argv, true),
    'env' => $basePath . '/.env',
];

foreach ($argv as $argument) {
    if (str_starts_with($argument, '--env=')) {
        $options['env'] = substr($argument, 6);
    }
}

if (in_array('--help', $argv, true)) {
    fwrite(STDOUT, "Uso: php bin/check-production.php [--env=RUTA] [--db] [--storage] [--strict] [--json]\n");
    exit(0);
}

$results = [];
/** @param 'OK'|'WARN'|'ERROR' $status */
function productionResult(array &$results, string $status, string $name, string $detail): void
{
    $results[] = compact('status', 'name', 'detail');
}

function productionBool(mixed $value): bool
{
    if (is_bool($value)) {
        return $value;
    }

    return filter_var($value, FILTER_VALIDATE_BOOLEAN) === true;
}

function productionIsPlaceholder(string $value): bool
{
    $normalized = strtoupper(trim($value));

    return $normalized === ''
        || str_contains($normalized, 'CAMBIAR')
        || str_contains($normalized, 'REEMPLAZAR')
        || str_contains($normalized, 'EXAMPLE.COM')
        || str_contains($normalized, 'EXAMPLE.TEST');
}

function productionPath(string $basePath, string $path): string
{
    if ($path === '') {
        return $basePath;
    }

    if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path)) {
        return $path;
    }

    return $basePath . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
}

$envFile = (string) $options['env'];
if (!is_file($envFile)) {
    productionResult($results, 'ERROR', 'Archivo de entorno', "No existe: {$envFile}");
} else {
    try {
        Environment::load($envFile);
        productionResult($results, 'OK', 'Archivo de entorno', "Cargado: {$envFile}");
    } catch (Throwable $exception) {
        productionResult($results, 'ERROR', 'Archivo de entorno', $exception->getMessage());
    }
}

try {
    $config = new Config($basePath . '/config');
} catch (Throwable $exception) {
    productionResult($results, 'ERROR', 'Configuración', $exception->getMessage());
    $config = null;
}

productionResult(
    $results,
    version_compare(PHP_VERSION, '8.2.0', '>=') ? 'OK' : 'ERROR',
    'PHP >= 8.2',
    PHP_VERSION
);

$extensions = [
    'dom', 'fileinfo', 'ftp', 'gd', 'iconv', 'libxml', 'mbstring', 'openssl',
    'pdo', 'pdo_mysql', 'session', 'simplexml', 'xml', 'xmlreader', 'xmlwriter', 'zip', 'zlib',
];
foreach ($extensions as $extension) {
    productionResult(
        $results,
        extension_loaded($extension) ? 'OK' : 'ERROR',
        "Extensión {$extension}",
        extension_loaded($extension) ? 'Disponible' : 'No disponible'
    );
}

foreach (['vendor/autoload.php', 'composer.lock', 'public/index.php', 'VERSION'] as $file) {
    productionResult(
        $results,
        is_file($basePath . '/' . $file) ? 'OK' : 'ERROR',
        "Archivo {$file}",
        is_file($basePath . '/' . $file) ? 'Existe' : 'Falta'
    );
}

foreach (['storage/logs', 'storage/cache', 'storage/temp', 'storage/exports'] as $directory) {
    $path = $basePath . '/' . $directory;
    productionResult(
        $results,
        is_dir($path) && is_writable($path) ? 'OK' : 'ERROR',
        "Directorio {$directory}",
        is_dir($path) && is_writable($path) ? 'Escribible' : 'Debe existir y ser escribible por PHP'
    );
}

foreach (['.env', 'composer.json', 'composer.lock', 'database', 'storage'] as $sensitive) {
    $publicPath = $basePath . '/public/' . $sensitive;
    productionResult(
        $results,
        !file_exists($publicPath) ? 'OK' : 'ERROR',
        "No publicar {$sensitive}",
        !file_exists($publicPath) ? 'Fuera de public/' : "Detectado dentro de public/: {$publicPath}"
    );
}

if (is_file($envFile) && DIRECTORY_SEPARATOR === '/') {
    $mode = fileperms($envFile);
    if ($mode !== false) {
        $permissions = $mode & 0777;
        $worldAccess = $permissions & 0007;
        productionResult(
            $results,
            $worldAccess === 0 ? 'OK' : 'ERROR',
            'Permisos de .env',
            sprintf('%04o; no debe ser accesible por otros usuarios', $permissions)
        );
    }
}

if ($config instanceof Config) {
    $environment = strtolower((string) $config->get('app.environment', ''));
    $debug = (bool) $config->get('app.debug', true);
    $appUrl = (string) $config->get('app.url', '');
    $key = (string) $config->get('security.app_key', '');
    $logLevel = strtolower((string) $config->get('logging.level', 'debug'));

    productionResult($results, $environment === 'production' ? 'OK' : 'ERROR', 'APP_ENV', $environment ?: 'vacío');
    productionResult($results, !$debug ? 'OK' : 'ERROR', 'APP_DEBUG', $debug ? 'Debe ser false' : 'false');
    $appUrlValid = parse_url($appUrl, PHP_URL_SCHEME) === 'https'
        && is_string(parse_url($appUrl, PHP_URL_HOST))
        && !productionIsPlaceholder($appUrl);
    productionResult(
        $results,
        $appUrlValid ? 'OK' : 'ERROR',
        'APP_URL',
        $appUrlValid ? $appUrl : 'Debe ser una URL HTTPS real, no un dominio de ejemplo'
    );
    $appKeyValid = strlen($key) >= 32 && !productionIsPlaceholder($key);
    productionResult(
        $results,
        $appKeyValid ? 'OK' : 'ERROR',
        'APP_KEY',
        $appKeyValid ? 'Longitud y formato aceptables' : 'Debe contener al menos 32 caracteres aleatorios y no ser un marcador'
    );
    productionResult(
        $results,
        !(bool) $config->get('app.health_expose_details', false) ? 'OK' : 'ERROR',
        'Detalles de health',
        (bool) $config->get('app.health_expose_details', false) ? 'HEALTH_EXPOSE_DETAILS debe ser false' : 'No expuestos'
    );
    productionResult(
        $results,
        (bool) $config->get('security.secure_cookies', false) ? 'OK' : 'ERROR',
        'Cookies Secure',
        (bool) $config->get('security.secure_cookies', false) ? 'Habilitadas' : 'SESSION_SECURE_COOKIE debe ser true'
    );
    productionResult(
        $results,
        (bool) $config->get('security.hsts_enabled', false) ? 'OK' : 'ERROR',
        'HSTS',
        (bool) $config->get('security.hsts_enabled', false) ? 'Habilitado' : 'HSTS_ENABLED debe ser true después de validar HTTPS'
    );
    productionResult(
        $results,
        !in_array($logLevel, ['debug', 'trace'], true) ? 'OK' : 'WARN',
        'Nivel de log',
        $logLevel
    );

    $dbUser = trim((string) $config->get('database.username', ''));
    $dbPassword = (string) $config->get('database.password', '');
    productionResult(
        $results,
        $dbUser !== '' && strtolower($dbUser) !== 'root' ? 'OK' : 'ERROR',
        'Usuario MySQL',
        $dbUser === '' ? 'Vacío' : ($dbUser === 'root' ? 'No uses root en producción' : $dbUser)
    );
    $dbPasswordValid = !productionIsPlaceholder($dbPassword);
    productionResult(
        $results,
        $dbPasswordValid ? 'OK' : 'ERROR',
        'Contraseña MySQL',
        $dbPasswordValid ? 'Configurada sin marcadores' : 'Debe configurarse con un secreto real'
    );

    $mailTransport = strtolower((string) $config->get('mail.transport', 'log'));
    productionResult($results, $mailTransport === 'smtp' ? 'OK' : 'ERROR', 'Transporte de correo', $mailTransport);
    if ($mailTransport === 'smtp') {
        foreach (['host', 'from_address'] as $keyName) {
            $value = trim((string) $config->get("mail.{$keyName}", ''));
            $valid = !productionIsPlaceholder($value);
            productionResult($results, $valid ? 'OK' : 'ERROR', "MAIL {$keyName}", $valid ? 'Configurado' : 'Vacío o marcador de ejemplo');
        }
        if ((bool) $config->get('mail.auth', true)) {
            foreach (['username', 'password'] as $keyName) {
                $value = (string) $config->get("mail.{$keyName}", '');
                $valid = !productionIsPlaceholder($value);
                productionResult($results, $valid ? 'OK' : 'ERROR', "MAIL {$keyName}", $valid ? 'Configurado' : 'Vacío o marcador de ejemplo');
            }
        }
        productionResult(
            $results,
            (bool) $config->get('mail.verify_peer', true) ? 'OK' : 'ERROR',
            'Validación TLS SMTP',
            (bool) $config->get('mail.verify_peer', true) ? 'Activa' : 'MAIL_VERIFY_PEER debe ser true'
        );
        productionResult(
            $results,
            (int) $config->get('mail.debug_level', 0) === 0 ? 'OK' : 'ERROR',
            'Depuración SMTP',
            (string) $config->get('mail.debug_level', 0)
        );
    }

    $driver = strtolower((string) $config->get('storage.driver', 'local'));
    productionResult(
        $results,
        in_array($driver, ['local', 'ftp'], true) ? ($driver === 'ftp' ? 'OK' : 'WARN') : 'ERROR',
        'Almacenamiento de evidencias',
        $driver
    );
    if ($driver === 'ftp') {
        foreach (['host', 'username', 'password'] as $keyName) {
            $value = (string) $config->get("storage.ftp.{$keyName}", '');
            $valid = !productionIsPlaceholder($value);
            productionResult($results, $valid ? 'OK' : 'ERROR', "FTP {$keyName}", $valid ? 'Configurado' : 'Vacío o marcador de ejemplo');
        }
        productionResult(
            $results,
            (bool) $config->get('storage.ftp.tls', true) ? 'OK' : 'ERROR',
            'FTPS',
            (bool) $config->get('storage.ftp.tls', true) ? 'TLS activo' : 'FTP_TLS debe ser true'
        );
        productionResult(
            $results,
            !(bool) $config->get('storage.ftp.allow_plain', false) ? 'OK' : 'ERROR',
            'FTP sin cifrado',
            (bool) $config->get('storage.ftp.allow_plain', false) ? 'Debe permanecer deshabilitado' : 'Bloqueado'
        );
    }

    $chartUrl = (string) $config->get('reports.chart_js_url', '');
    productionResult(
        $results,
        $chartUrl === '' || str_starts_with($chartUrl, 'https://') || str_starts_with($chartUrl, '/') ? 'OK' : 'ERROR',
        'Chart.js',
        $chartUrl === '' ? 'No configurado' : $chartUrl
    );

    if ($options['db']) {
        try {
            $socket = trim((string) $config->get('database.socket', ''));
            $dsn = $socket !== ''
                ? sprintf('mysql:unix_socket=%s;dbname=%s;charset=%s', $socket, $config->get('database.database'), $config->get('database.charset', 'utf8mb4'))
                : sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $config->get('database.host'), (int) $config->get('database.port', 3306), $config->get('database.database'), $config->get('database.charset', 'utf8mb4'));
            $pdo = new PDO($dsn, $dbUser, $dbPassword, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $diagnostic = $pdo->query('SELECT DATABASE() AS db, CURRENT_USER() AS current_user, VERSION() AS version')->fetch();
            $requiredTables = ['usuarios', 'roles', 'permisos', 'productos', 'almacenes', 'existencias', 'movimientos', 'detalle_movimientos', 'evidencias', 'bitacora'];
            $placeholders = implode(',', array_fill(0, count($requiredTables), '?'));
            $statement = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ({$placeholders})");
            $statement->execute($requiredTables);
            $tableCount = (int) $statement->fetchColumn();
            productionResult($results, 'OK', 'Conexión MySQL', sprintf('%s | %s', $diagnostic['db'] ?? '?', $diagnostic['version'] ?? '?'));
            productionResult($results, $tableCount === count($requiredTables) ? 'OK' : 'ERROR', 'Tablas operativas', "{$tableCount}/" . count($requiredTables));
            productionResult(
                $results,
                !str_starts_with(strtolower((string) ($diagnostic['current_user'] ?? '')), 'root@') ? 'OK' : 'WARN',
                'Cuenta efectiva MySQL',
                (string) ($diagnostic['current_user'] ?? 'desconocida')
            );
        } catch (Throwable $exception) {
            productionResult($results, 'ERROR', 'Conexión MySQL', $exception->getMessage());
        }
    }

    if ($options['storage']) {
        if ($driver === 'local') {
            $root = productionPath($basePath, (string) $config->get('storage.local_root', 'storage/remote'));
            $testFile = rtrim($root, '/\\') . DIRECTORY_SEPARATOR . '.production-check-' . bin2hex(random_bytes(4));
            try {
                if (!is_dir($root) && !mkdir($root, 0770, true) && !is_dir($root)) {
                    throw new RuntimeException('No fue posible crear el directorio local.');
                }
                if (file_put_contents($testFile, 'ok', LOCK_EX) === false) {
                    throw new RuntimeException('No fue posible escribir en el almacenamiento local.');
                }
                unlink($testFile);
                productionResult($results, 'OK', 'Almacenamiento local', 'Escritura y eliminación correctas');
            } catch (Throwable $exception) {
                @unlink($testFile);
                productionResult($results, 'ERROR', 'Almacenamiento local', $exception->getMessage());
            }
        } elseif ($driver === 'ftp') {
            try {
                $host = trim((string) $config->get('storage.ftp.host', ''));
                $port = (int) $config->get('storage.ftp.port', 21);
                $timeout = (int) $config->get('storage.ftp.timeout', 30);
                $tls = (bool) $config->get('storage.ftp.tls', true);
                $connection = $tls
                    ? @ftp_ssl_connect($host, $port, $timeout)
                    : @ftp_connect($host, $port, $timeout);
                if ($connection === false) {
                    throw new RuntimeException('No fue posible establecer la conexión.');
                }
                try {
                    if (!@ftp_login($connection, (string) $config->get('storage.ftp.username'), (string) $config->get('storage.ftp.password'))) {
                        throw new RuntimeException('Autenticación rechazada.');
                    }
                    @ftp_pasv($connection, (bool) $config->get('storage.ftp.passive', true));
                    $listing = @ftp_nlist($connection, (string) $config->get('storage.ftp.root', '/'));
                    if ($listing === false) {
                        throw new RuntimeException('No fue posible listar FTP_ROOT.');
                    }
                    productionResult($results, 'OK', 'Almacenamiento FTPS', 'Conexión, autenticación y listado correctos');
                } finally {
                    ftp_close($connection);
                }
            } catch (Throwable $exception) {
                productionResult($results, 'ERROR', 'Almacenamiento FTPS', $exception->getMessage());
            }
        }
    }
}

$errors = count(array_filter($results, static fn (array $item): bool => $item['status'] === 'ERROR'));
$warnings = count(array_filter($results, static fn (array $item): bool => $item['status'] === 'WARN'));

if ($options['json']) {
    fwrite(STDOUT, json_encode([
        'success' => $errors === 0 && (!$options['strict'] || $warnings === 0),
        'errors' => $errors,
        'warnings' => $warnings,
        'checks' => $results,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL);
} else {
    $labels = ['OK' => '[OK]', 'WARN' => '[WARN]', 'ERROR' => '[ERROR]'];
    fwrite(STDOUT, "SIGIMO - Verificación de producción\n" . str_repeat('=', 84) . "\n");
    foreach ($results as $result) {
        printf("%-8s %-34s %s\n", $labels[$result['status']], $result['name'], $result['detail']);
    }
    fwrite(STDOUT, str_repeat('-', 84) . PHP_EOL);
    printf("Resultado: %d error(es), %d advertencia(s).\n", $errors, $warnings);
}

exit($errors === 0 && (!$options['strict'] || $warnings === 0) ? 0 : 1);
