<?php

declare(strict_types=1);

$basePath = dirname(__DIR__);
$tests = 0;
$failures = [];

function deploymentAssert(bool $condition, string $message): void
{
    global $tests, $failures;
    $tests++;
    if (!$condition) {
        $failures[] = $message;
    }
}

function deploymentRead(string $basePath, string $file): string
{
    $content = @file_get_contents($basePath . '/' . $file);
    deploymentAssert(is_string($content), "No se pudo leer {$file}");

    return is_string($content) ? $content : '';
}

deploymentAssert(trim(deploymentRead($basePath, 'VERSION')) === '1.0.0', 'VERSION debe ser 1.0.0');
deploymentAssert(str_contains(deploymentRead($basePath, 'config/app.php'), "'version' => '1.0.0'"), 'config/app.php no declara 1.0.0');

$productionEnv = deploymentRead($basePath, '.env.production.example');
foreach ([
    'APP_ENV=production',
    'APP_DEBUG=false',
    'APP_URL=https://',
    'SESSION_SECURE_COOKIE=true',
    'HSTS_ENABLED=true',
    'HEALTH_EXPOSE_DETAILS=false',
    'MAIL_TRANSPORT=smtp',
    'FTP_TLS=true',
    'FTP_ALLOW_PLAIN=false',
] as $needle) {
    deploymentAssert(str_contains($productionEnv, $needle), ".env.production.example debe contener {$needle}");
}

deploymentAssert(!preg_match('/DB_PASSWORD=(root|1234|password)$/mi', $productionEnv), 'La plantilla contiene una contraseña trivial');

$https = deploymentRead($basePath, 'ops/apache/sigimo-https.conf.example');
foreach (['DocumentRoot /var/www/sigimo/current/public', 'SSLEngine on', 'TLSv1.2', 'TLSv1.3', 'AllowOverride None', 'Options -Indexes', 'Strict-Transport-Security', 'LimitRequestBody'] as $needle) {
    deploymentAssert(str_contains($https, $needle), "Falta {$needle} en el VirtualHost HTTPS");
}

$http = deploymentRead($basePath, 'ops/apache/sigimo-http.conf.example');
deploymentAssert(str_contains($http, 'Redirect permanent / https://'), 'El VirtualHost HTTP no redirige a HTTPS');

$phpIni = deploymentRead($basePath, 'ops/php/sigimo-production.ini.example');
foreach (['display_errors = Off', 'log_errors = On', 'expose_php = Off', 'session.cookie_secure = 1', 'opcache.enable = 1'] as $needle) {
    deploymentAssert(str_contains($phpIni, $needle), "Falta {$needle} en el fragmento PHP");
}

$backup = deploymentRead($basePath, 'ops/backup/backup.sh');
foreach (['--single-transaction', 'sha256sum', 'umask 077', 'MYSQL_DEFAULTS_FILE', 'RETENTION_DAYS'] as $needle) {
    deploymentAssert(str_contains($backup, $needle), "El respaldo no contiene {$needle}");
}
deploymentAssert(!str_contains($backup, '--password='), 'backup.sh no debe exponer la contraseña en la línea de comandos');

$deploy = deploymentRead($basePath, 'ops/deploy/deploy.sh');
foreach (['--no-dev', '--optimize-autoloader', 'bin/check-production.php', '--db --storage', 'current.next', 'post-deploy-check.php', 'previous_release', 'rollback_on_error', 'maintenance_was_active'] as $needle) {
    deploymentAssert(str_contains($deploy, $needle), "deploy.sh no contiene {$needle}");
}

$rollback = deploymentRead($basePath, 'ops/deploy/rollback.sh');
deploymentAssert(str_contains($rollback, 'current.next'), 'rollback.sh no usa un enlace temporal');
deploymentAssert(str_contains($rollback, 'post-deploy-check.php'), 'rollback.sh no verifica el resultado');
deploymentAssert(str_contains($rollback, 'restore_previous'), 'rollback.sh no restaura la release original si falla la comprobación');

$restore = deploymentRead($basePath, 'ops/backup/restore.sh');
deploymentAssert(str_contains($restore, 'permanece ACTIVO'), 'restore.sh debe conservar mantenimiento ante una restauración fallida');

$releaseWorkflow = deploymentRead($basePath, '.github/workflows/release-package.yml');
deploymentAssert(str_contains($releaseWorkflow, 'composer audit --locked'), 'El workflow de release no audita dependencias');
deploymentAssert(str_contains($releaseWorkflow, 'gzip -n -9'), 'El paquete de release no normaliza la cabecera Gzip');
deploymentAssert(str_contains($releaseWorkflow, '--sort=name'), 'El paquete de release no ordena las entradas');

$systemService = deploymentRead($basePath, 'app/Services/SystemService.php');
deploymentAssert(str_contains($systemService, 'health_expose_details'), 'SystemService no controla la exposición de detalles');
deploymentAssert(str_contains($systemService, 'if ($exposeDetails)'), 'SystemService no condiciona los detalles');

$application = deploymentRead($basePath, 'app/Core/Application.php');
deploymentAssert(str_contains($application, 'maintenanceState'), 'Application no implementa mantenimiento');
deploymentAssert(str_contains($application, "'maintenance_mode'"), 'La API de mantenimiento no devuelve un código estable');

deploymentAssert(is_file($basePath . '/resources/views/errors/503.php'), 'Falta la vista 503');
deploymentAssert(is_file($basePath . '/bin/maintenance.php'), 'Falta el comando de mantenimiento');
deploymentAssert(is_file($basePath . '/bin/check-production.php'), 'Falta el verificador de producción');
deploymentAssert(is_file($basePath . '/bin/post-deploy-check.php'), 'Falta el verificador posterior');

foreach ([
    'docs/10-despliegue-documentacion.md',
    'docs/manual-tecnico/manual-tecnico.md',
    'docs/manual-usuario/manual-usuario.md',
    'docs/manual-instalacion/manual-instalacion.md',
    'docs/despliegue/10-guia-produccion.md',
    'docs/despliegue/10-respaldos-restauracion.md',
    'docs/despliegue/10-checklist-publicacion.md',
    'docs/operacion/runbook-operativo.md',
    'docs/seguridad/10-endurecimiento-produccion.md',
    'docs/pruebas/10-matriz-pruebas.md',
    'docs/conclusiones/conclusiones-generales.md',
] as $document) {
    deploymentAssert(is_file($basePath . '/' . $document), "Falta {$document}");
}

$gitignore = deploymentRead($basePath, '.gitignore');
deploymentAssert(str_contains($gitignore, '.env.*'), '.gitignore debe excluir variantes de .env');
deploymentAssert(str_contains($gitignore, '/backups/'), '.gitignore debe excluir respaldos locales');

$composer = json_decode(deploymentRead($basePath, 'composer.json'), true);
deploymentAssert(is_array($composer), 'composer.json no es JSON válido');
deploymentAssert(isset($composer['scripts']['check:production']), 'Falta check:production en Composer');
deploymentAssert(isset($composer['scripts']['test:deployment']), 'Falta test:deployment en Composer');

printf("Pruebas de despliegue: %d\n", $tests);
printf("Fallos: %d\n", count($failures));
foreach ($failures as $failure) {
    fwrite(STDERR, "[FALLO] {$failure}\n");
}

exit($failures === [] ? 0 : 1);
