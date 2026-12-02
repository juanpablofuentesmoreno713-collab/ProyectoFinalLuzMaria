<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Database;
use App\Services\Storage\RemoteStorageInterface;

$basePath = dirname(__DIR__);

if (!is_file($basePath . '/vendor/autoload.php')) {
    fwrite(STDERR, "Falta vendor/autoload.php. Ejecuta composer install.\n");
    exit(1);
}

/** @var Application $application */
$application = require $basePath . '/bootstrap/app.php';
$config = $application->container()->get(App\Core\Config::class);
/** @var RemoteStorageInterface $storage */
$storage = $application->container()->get(RemoteStorageInterface::class);
$errors = 0;
$warnings = 0;
$check = static function (bool $condition, string $ok, string $failure, bool $warning = false) use (&$errors, &$warnings): void {
    if ($condition) {
        fwrite(STDOUT, "[OK] {$ok}\n");
        return;
    }

    if ($warning) {
        $warnings++;
        fwrite(STDOUT, "[WARN] {$failure}\n");
        return;
    }

    $errors++;
    fwrite(STDERR, "[ERROR] {$failure}\n");
};

$driver = strtolower((string) $config->get('storage.driver', 'local'));
$check(in_array($driver, ['local', 'ftp'], true), 'Driver de evidencias válido', 'EVIDENCE_STORAGE_DRIVER debe ser local o ftp.');
$check(extension_loaded('fileinfo'), 'Extensión fileinfo disponible', 'La extensión fileinfo de PHP es obligatoria.');
$check($driver === 'local' || extension_loaded('ftp'), 'Extensión FTP disponible cuando corresponde', 'Habilita extension=ftp en php.ini.');
$check((int) $config->get('storage.evidence.max_bytes', 0) >= 1024, 'Límite de archivos configurado', 'EVIDENCE_MAX_BYTES debe ser mayor o igual a 1024.');
$allowed = $config->get('storage.evidence.allowed_extensions', []);
$check(is_array($allowed) && $allowed !== [], 'Lista de extensiones configurada', 'EVIDENCE_ALLOWED_EXTENSIONS no puede estar vacía.');
$check(!in_array('php', is_array($allowed) ? $allowed : [], true), 'La lista no admite PHP', 'Nunca incluyas php entre las extensiones autorizadas.');

foreach ([
    'app/Services/Storage/FTPService.php',
    'app/Services/Storage/LocalStorageService.php',
    'app/Services/EvidenceService.php',
    'app/DAO/EvidenceDAO.php',
    'app/Validation/EvidenceValidator.php',
    'database/migrations/007_ftp_evidence_files.sql',
    'public/assets/js/evidences.js',
    'public/assets/js/remote-files.js',
] as $relative) {
    $check(is_file($basePath . '/' . $relative), "Existe {$relative}", "Falta {$relative}.");
}

if (in_array('--remote', $argv, true) || $driver === 'local') {
    $health = $storage->health();
    $check(($health['status'] ?? '') === 'available', 'Almacenamiento accesible', 'El almacenamiento no está disponible: ' . ($health['message'] ?? 'sin detalle'));
} else {
    $check(false, 'Conexión remota comprobada', 'Ejecuta php bin/check-files.php --remote para probar FTP/FTPS.', true);
}

if (in_array('--db', $argv, true)) {
    try {
        /** @var Database $database */
        $database = $application->container()->get(Database::class);
        $pdo = $database->connection();
        $columns = $pdo->query('SHOW COLUMNS FROM evidencias')->fetchAll(PDO::FETCH_COLUMN);
        foreach (['descripcion', 'storage_driver', 'estado', 'eliminado_por', 'eliminado_at', 'ruta_papelera', 'updated_at'] as $column) {
            $check(in_array($column, $columns, true), "Columna evidencias.{$column} disponible", "Falta evidencias.{$column}; ejecuta la migración 007.");
        }
    } catch (Throwable $exception) {
        $check(false, 'Base de datos verificada', 'No fue posible verificar MySQL: ' . $exception->getMessage());
    }
} else {
    $check(false, 'Base de datos verificada', 'Ejecuta con --db después de aplicar la migración 007.', true);
}

fwrite(STDOUT, str_repeat('-', 72) . PHP_EOL);
printf("Resultado: %d error(es), %d advertencia(s)\n", $errors, $warnings);
exit($errors === 0 ? 0 : 1);
