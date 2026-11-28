<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Database;

$basePath = dirname(__DIR__);
$verifyDatabase = in_array('--db', $argv, true);
$results = [];

/** @param 'OK'|'WARN'|'ERROR' $status */
function authCheckResult(array &$results, string $status, string $name, string $detail): void
{
    $results[] = compact('status', 'name', 'detail');
}

$requiredFiles = [
    'app/Services/AuthService.php',
    'app/Core/SessionManager.php',
    'app/Security/CsrfTokenManager.php',
    'app/Security/PasswordPolicy.php',
    'app/Middleware/AuthMiddleware.php',
    'app/Middleware/PermissionMiddleware.php',
    'app/Middleware/CsrfMiddleware.php',
    'app/DAO/UserDAO.php',
    'app/DAO/LoginAttemptDAO.php',
    'app/DAO/AuditDAO.php',
    'resources/views/auth/login.php',
    'resources/views/profile/show.php',
    'routes/web.php',
    'routes/api.php',
    'database/migrations/003_auth_security.sql',
];

foreach ($requiredFiles as $file) {
    $exists = is_file($basePath . '/' . $file);
    authCheckResult($results, $exists ? 'OK' : 'ERROR', $file, $exists ? 'Disponible' : 'Falta');
}

foreach (['session', 'openssl', 'filter', 'json', 'pdo'] as $extension) {
    authCheckResult(
        $results,
        extension_loaded($extension) ? 'OK' : 'ERROR',
        "Extensión {$extension}",
        extension_loaded($extension) ? 'Disponible' : 'No está habilitada'
    );
}

$schema = (string) @file_get_contents($basePath . '/database/schema.sql');
$seeds = (string) @file_get_contents($basePath . '/database/seeds.sql');
$webRoutes = (string) @file_get_contents($basePath . '/routes/web.php');

$staticChecks = [
    'Tabla intentos_login' => str_contains($schema, 'CREATE TABLE intentos_login'),
    'Tabla bitacora' => str_contains($schema, 'CREATE TABLE bitacora'),
    'Hash de contraseña' => str_contains($schema, 'password_hash'),
    'Índice de intentos por correo' => str_contains($schema, 'idx_intentos_email_exitoso_fecha'),
    'Permiso usuarios.administrar' => str_contains($seeds, 'usuarios.administrar'),
    'Permiso roles.administrar' => str_contains($seeds, 'roles.administrar'),
    'Permiso permisos.administrar' => str_contains($seeds, 'permisos.administrar'),
    'Permiso bitacora.ver' => str_contains($seeds, 'bitacora.ver'),
    'Protección AuthMiddleware' => str_contains($webRoutes, 'AuthMiddleware::class'),
    'Protección PermissionMiddleware' => str_contains($webRoutes, 'PermissionMiddleware::class'),
    'Protección CsrfMiddleware' => str_contains($webRoutes, 'CsrfMiddleware::class'),
];

foreach ($staticChecks as $name => $passed) {
    authCheckResult($results, $passed ? 'OK' : 'ERROR', $name, $passed ? 'Detectado' : 'No detectado');
}

$envFile = $basePath . '/.env';
$envContents = is_file($envFile) ? (string) file_get_contents($envFile) : '';
$appKeyConfigured = preg_match('/^APP_KEY=(?!\s*$).+/m', $envContents) === 1;
authCheckResult(
    $results,
    $appKeyConfigured ? 'OK' : 'WARN',
    'APP_KEY local',
    $appKeyConfigured ? 'Configurada en .env' : 'Genera una clave con composer app:key y colócala en .env'
);

if ($verifyDatabase) {
    if (!is_file($basePath . '/vendor/autoload.php')) {
        authCheckResult($results, 'ERROR', 'Verificación de base de datos', 'Ejecuta composer install primero');
    } else {
        try {
            /** @var Application $application */
            $application = require $basePath . '/bootstrap/app.php';
            /** @var Database $database */
            $database = $application->container()->get(Database::class);
            $pdo = $database->connection();

            $requiredTables = ['usuarios', 'roles', 'permisos', 'usuario_rol', 'rol_permiso', 'intentos_login', 'bitacora'];
            $placeholders = implode(',', array_fill(0, count($requiredTables), '?'));
            $statement = $pdo->prepare(
                "SELECT table_name FROM information_schema.tables "
                . "WHERE table_schema = DATABASE() AND table_name IN ({$placeholders})"
            );
            $statement->execute($requiredTables);
            $foundTables = array_map('strval', $statement->fetchAll(PDO::FETCH_COLUMN));
            $missingTables = array_values(array_diff($requiredTables, $foundTables));
            authCheckResult(
                $results,
                $missingTables === [] ? 'OK' : 'ERROR',
                'Tablas de autenticación',
                $missingTables === [] ? 'Todas disponibles' : 'Faltan: ' . implode(', ', $missingTables)
            );

            $criticalPermissions = [
                'dashboard.ver', 'usuarios.administrar', 'roles.administrar',
                'permisos.administrar', 'bitacora.ver',
            ];
            $permissionPlaceholders = implode(',', array_fill(0, count($criticalPermissions), '?'));
            $permissionStatement = $pdo->prepare(
                "SELECT COUNT(*) FROM permisos WHERE activo = 1 AND clave IN ({$permissionPlaceholders})"
            );
            $permissionStatement->execute($criticalPermissions);
            $permissionCount = (int) $permissionStatement->fetchColumn();
            authCheckResult(
                $results,
                $permissionCount === count($criticalPermissions) ? 'OK' : 'ERROR',
                'Permisos críticos activos',
                "Detectados: {$permissionCount}/" . count($criticalPermissions)
            );

            $adminStatement = $pdo->query(
                "SELECT COUNT(DISTINCT u.id)\n"
                . "FROM usuarios u\n"
                . "INNER JOIN usuario_rol ur ON ur.usuario_id = u.id\n"
                . "INNER JOIN roles r ON r.id = ur.rol_id\n"
                . "WHERE u.activo = 1 AND r.activo = 1 AND r.nombre = 'Administrador'"
            );
            $activeAdmins = (int) $adminStatement->fetchColumn();
            authCheckResult(
                $results,
                $activeAdmins >= 1 ? 'OK' : 'WARN',
                'Administrador activo',
                $activeAdmins >= 1
                    ? "Administradores activos: {$activeAdmins}"
                    : 'Crea al menos uno con composer db:admin'
            );
        } catch (Throwable $exception) {
            authCheckResult($results, 'ERROR', 'Verificación de base de datos', $exception->getMessage());
        }
    }
}

$labels = [
    'OK' => "\033[32m[OK]\033[0m",
    'WARN' => "\033[33m[WARN]\033[0m",
    'ERROR' => "\033[31m[ERROR]\033[0m",
];

fwrite(STDOUT, "SIGIMO - Verificación de autenticación y seguridad\n");
fwrite(STDOUT, str_repeat('=', 88) . "\n");

foreach ($results as $result) {
    printf("%-16s %-36s %s\n", $labels[$result['status']], $result['name'], $result['detail']);
}

$errors = count(array_filter($results, static fn (array $item): bool => $item['status'] === 'ERROR'));
$warnings = count(array_filter($results, static fn (array $item): bool => $item['status'] === 'WARN'));

fwrite(STDOUT, str_repeat('-', 88) . "\n");
printf("Resultado: %d error(es), %d advertencia(s).\n", $errors, $warnings);

exit($errors === 0 ? 0 : 1);
