<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session\ArraySessionStore;
use App\Core\SessionManager;
use App\Core\View;
use App\DTO\UploadedFile;
use App\Exceptions\ValidationException;
use App\Helpers\CookieHelper;
use App\Helpers\Logger;
use App\Security\CsrfTokenManager;
use App\Services\PreferenceService;
use App\Services\Storage\LocalStorageService;
use App\Services\Storage\PathGuard;
use App\Validation\EvidenceValidator;

$basePath = dirname(__DIR__);

if (!is_file($basePath . '/vendor/autoload.php')) {
    fwrite(STDERR, "Falta vendor/autoload.php. Ejecuta composer install.\n");
    exit(1);
}

$root = $basePath . '/storage/temp/files-test-' . getmypid();
putenv('APP_KEY=testing-key-' . str_repeat('f', 64));
putenv('EVIDENCE_STORAGE_DRIVER=local');
putenv('EVIDENCE_LOCAL_ROOT=' . $root . '/remote');
putenv('EVIDENCE_MAX_BYTES=1048576');
putenv('EVIDENCE_ALLOWED_EXTENSIONS=pdf,jpg,jpeg,png,webp');
putenv('COOKIE_PREFERENCES_NAME=sigimo_files_test');
require $basePath . '/vendor/autoload.php';

$tests = 0;
$failures = 0;
$expect = static function (bool $condition, string $description) use (&$tests, &$failures): void {
    $tests++;

    if ($condition) {
        fwrite(STDOUT, "[OK] {$description}\n");
        return;
    }

    $failures++;
    fwrite(STDERR, "[FAIL] {$description}\n");
};
$deleteTree = static function (string $directory) use (&$deleteTree): void {
    if (!is_dir($directory)) {
        return;
    }

    foreach (scandir($directory) ?: [] as $entry) {
        if (in_array($entry, ['.', '..'], true)) {
            continue;
        }

        $path = $directory . DIRECTORY_SEPARATOR . $entry;

        if (is_dir($path) && !is_link($path)) {
            $deleteTree($path);
        } else {
            @unlink($path);
        }
    }

    @rmdir($directory);
};

@mkdir($root, 0770, true);
$config = new Config($basePath . '/config');
$logger = new Logger($root . '/test.log');
$guard = new PathGuard();
$storage = new LocalStorageService($config, $logger, $guard);

$expect($guard->normalize('movimientos/2026/FOLIO-1') === 'movimientos/2026/FOLIO-1', 'PathGuard conserva una ruta relativa válida');
try {
    $guard->normalize('../secreto');
    $expect(false, 'PathGuard debe impedir ..');
} catch (InvalidArgumentException) {
    $expect(true, 'PathGuard impide navegar mediante ..');
}
try {
    $guard->normalize('/etc/passwd');
    $expect(false, 'PathGuard debe impedir rutas absolutas');
} catch (InvalidArgumentException) {
    $expect(true, 'PathGuard impide rutas absolutas');
}
try {
    $guard->normalize('C:\\Windows\\system.ini');
    $expect(false, 'PathGuard debe impedir unidades de Windows');
} catch (InvalidArgumentException) {
    $expect(true, 'PathGuard impide rutas con unidad de Windows');
}
//$expect($guard->safeSegment('ENT-2026 / áé') === 'ENT-2026-ae', 'PathGuard genera segmentos de folio seguros');
$expect(
    $guard->safeSegment("ENT-2026 / \u{00E1}\u{00E9}") === 'ENT-2026-ae',
    'PathGuard genera segmentos de folio seguros'
);


$storage->connect();
$expect(($storage->health()['status'] ?? '') === 'available', 'El adaptador local informa disponibilidad');
$storage->createDirectory('movimientos/2026/11/FOLIO-TEST/evidencias');
$expect($storage->isDirectory('movimientos/2026/11/FOLIO-TEST/evidencias'), 'El adaptador crea directorios recursivos');

$source = $root . '/source.txt';
file_put_contents($source, 'contenido remoto de prueba');
$remote = 'movimientos/2026/11/FOLIO-TEST/evidencias/prueba.txt';
$storage->upload($source, $remote);
$expect($storage->exists($remote), 'El adaptador carga un archivo');
$expect($storage->size($remote) === strlen('contenido remoto de prueba'), 'El adaptador obtiene el tamaño remoto');
$list = $storage->list('movimientos/2026/11/FOLIO-TEST/evidencias');
$expect(count($list) === 1 && $list[0]['type'] === 'file', 'El adaptador lista archivos con metadatos');
$renamed = 'movimientos/2026/11/FOLIO-TEST/evidencias/renombrado.txt';
$storage->rename($remote, $renamed);
$expect(!$storage->exists($remote) && $storage->exists($renamed), 'El adaptador renombra archivos');
$download = $root . '/download.txt';
$storage->download($renamed, $download);
$expect(file_get_contents($download) === 'contenido remoto de prueba', 'El adaptador descarga en modo binario sin alterar el contenido');
$storage->delete($renamed);
$expect(!$storage->exists($renamed), 'El adaptador elimina archivos');
$storage->deleteDirectory('movimientos/2026/11/FOLIO-TEST/evidencias');
$expect(!$storage->exists('movimientos/2026/11/FOLIO-TEST/evidencias'), 'El adaptador elimina directorios vacíos');

$png = $root . '/pixel.png';
file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true));
$uploaded = UploadedFile::forTest('comprobante.png', $png, 'image/png');
$validated = EvidenceValidator::validate($uploaded, $config);
$expect($validated['mime_type'] === 'image/png', 'La validación usa el MIME detectado por fileinfo');
$expect($validated['extension'] === 'png', 'La validación conserva una extensión autorizada');
$expect(strlen($validated['checksum_sha256']) === 64, 'La validación calcula SHA-256');
$expect($validated['size'] === filesize($png), 'La validación registra el tamaño real');

try {
    EvidenceValidator::validate(UploadedFile::forTest('shell.php.png', $png), $config);
    $expect(false, 'La validación debe rechazar una extensión ejecutable intermedia');
} catch (ValidationException $exception) {
    $expect(isset($exception->errors()['archivo']), 'La validación rechaza nombres con extensiones ejecutables');
}
try {
    EvidenceValidator::validate(UploadedFile::forTest('comprobante.exe', $png), $config);
    $expect(false, 'La validación debe rechazar extensiones no autorizadas');
} catch (ValidationException) {
    $expect(true, 'La validación rechaza extensiones no autorizadas');
}
try {
    EvidenceValidator::description(str_repeat('a', 501));
    $expect(false, 'La descripción debe respetar su longitud máxima');
} catch (ValidationException) {
    $expect(true, 'La descripción mayor de 500 caracteres se rechaza');
}
$expect(EvidenceValidator::description('  Factura 100  ') === 'Factura 100', 'La descripción opcional se normaliza');

$request = Request::create('POST', '/api/movimientos/1/evidencias', files: ['archivo' => $uploaded]);
$expect($request->file('archivo') === $uploaded, 'Request expone archivos multipart mediante UploadedFile');
$expect(count($request->files()) === 1, 'Request enumera los archivos recibidos');
$response = Response::binary('abc', 'application/octet-stream', headers: ['Content-Disposition' => 'attachment']);
$expect($response->body() === 'abc' && $response->status() === 200, 'Response construye descargas binarias');
$expect(($response->headers()['Content-Length'] ?? '') === '3', 'Response calcula Content-Length para una descarga');

$session = new SessionManager(new ArraySessionStore(), $config);
$session->authenticate([
    'id' => 1,
    'nombre' => 'Administrador',
    'email' => 'admin@example.test',
    'activo' => true,
    'roles' => ['Administrador'],
    'permissions' => ['dashboard.ver', 'evidencias.ver', 'evidencias.crear', 'evidencias.eliminar', 'archivos.administrar'],
    'session_version' => 1,
]);
$csrf = new CsrfTokenManager($session);
$preferences = new PreferenceService(new CookieHelper($config), $config);
$view = new View($config, $basePath . '/resources/views', $session, $csrf, $preferences);
$evidenceHtml = $view->render('evidence/index', [
    'pageTitle' => 'Evidencias',
    'pageScripts' => ['js/inventory-common.js', 'js/evidences.js'],
]);
$filesHtml = $view->render('files/index', [
    'pageTitle' => 'Archivos remotos',
    'pageScripts' => ['js/inventory-common.js', 'js/remote-files.js'],
]);
$expect(str_contains($evidenceHtml, 'data-upload-base-url'), 'La vista de evidencias publica sus endpoints sin valores simulados');
$expect(str_contains($evidenceHtml, 'enctype="multipart/form-data"'), 'El formulario de evidencias utiliza multipart/form-data');
$expect(str_contains($evidenceHtml, 'Evidencias digitales'), 'La vista de evidencias se renderiza en español');
$expect(str_contains($filesHtml, 'Administrador de archivos remotos'), 'La vista administrativa remota se renderiza');
$expect(str_contains($filesHtml, 'data-directory-url'), 'La vista remota publica las rutas de directorios');

$apiRoutes = file_get_contents($basePath . '/routes/api.php') ?: '';
$webRoutes = file_get_contents($basePath . '/routes/web.php') ?: '';
$migration = file_get_contents($basePath . '/database/migrations/007_ftp_evidence_files.sql') ?: '';
$schema = file_get_contents($basePath . '/database/schema.sql') ?: '';
$expect(str_contains($apiRoutes, "/movimientos/{id}/evidencias"), 'La API registra la carga por movimiento');
$expect(str_contains($apiRoutes, "/evidencias/{id}/descargar"), 'La API registra la descarga protegida');
$expect(str_contains($apiRoutes, "/archivos/directorios"), 'La API registra la administración de directorios');
$expect(str_contains($webRoutes, "'/evidencias'"), 'Las rutas web incluyen el módulo de evidencias');
$expect(str_contains($migration, 'ruta_papelera') && str_contains($migration, 'storage_driver'), 'La migración agrega control de eliminación y transporte');
$expect(str_contains($schema, "estado ENUM('ACTIVA', 'ELIMINADA')"), 'El esquema nuevo conserva bajas lógicas de evidencias');
$expect(str_contains($schema, 'fk_evidencias_eliminado_por'), 'El esquema relaciona al usuario que elimina la evidencia');
$expect(str_contains(file_get_contents($basePath . '/composer.json') ?: '', 'ext-ftp'), 'Composer declara la extensión FTP');
$expect(str_contains(file_get_contents($basePath . '/composer.json') ?: '', 'ext-fileinfo'), 'Composer declara la extensión fileinfo');

$deleteTree($root);
fwrite(STDOUT, str_repeat('-', 72) . PHP_EOL);
printf("Pruebas de archivos: %d | Fallos: %d\n", $tests, $failures);
exit($failures === 0 ? 0 : 1);
