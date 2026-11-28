<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Database;
use App\Security\PasswordPolicy;

$basePath = dirname(__DIR__);

if (!is_file($basePath . '/vendor/autoload.php')) {
    fwrite(STDERR, "Falta vendor/autoload.php. Ejecuta composer install.\n");
    exit(1);
}

/** @var Application $application */
$application = require $basePath . '/bootstrap/app.php';
/** @var Database $database */
$database = $application->container()->get(Database::class);
/** @var PasswordPolicy $passwordPolicy */
$passwordPolicy = $application->container()->get(PasswordPolicy::class);
$options = getopt('', ['name::', 'email::']);

function prompt(string $label, ?string $default = null): string
{
    $suffix = $default !== null ? " [{$default}]" : '';
    fwrite(STDOUT, "{$label}{$suffix}: ");
    $value = trim((string) fgets(STDIN));

    return $value !== '' ? $value : (string) $default;
}

function promptHidden(string $label): string
{
    if (PHP_OS_FAMILY === 'Windows') {
        $safeLabel = str_replace('"', '`"', $label);
        $script = '$p = Read-Host "' . $safeLabel . '" -AsSecureString; '
            . '$b = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($p); '
            . '[Runtime.InteropServices.Marshal]::PtrToStringBSTR($b)';
        $value = shell_exec('powershell -NoProfile -Command ' . escapeshellarg($script));

        if (is_string($value) && trim($value) !== '') {
            return rtrim($value, "\r\n");
        }
    }

    if (PHP_OS_FAMILY !== 'Windows' && function_exists('shell_exec')) {
        fwrite(STDOUT, "{$label}: ");
        shell_exec('stty -echo');
        $value = rtrim((string) fgets(STDIN), "\r\n");
        shell_exec('stty echo');
        fwrite(STDOUT, PHP_EOL);

        return $value;
    }

    fwrite(STDOUT, "Advertencia: la contraseña será visible en esta consola.\n");

    return prompt($label);
}


$name = trim((string) ($options['name'] ?? prompt('Nombre del administrador', 'Administrador SIGIMO')));
$email = strtolower(trim((string) ($options['email'] ?? prompt('Correo del administrador'))));
$password = promptHidden('Contraseña segura');
$passwordConfirmation = promptHidden('Confirma la contraseña');

$errors = [];

if (strlen($name) < 3 || strlen($name) > 120) {
    $errors[] = 'El nombre debe contener entre 3 y 120 caracteres.';
}

if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190) {
    $errors[] = 'El correo electrónico no es válido.';
}

foreach ($passwordPolicy->validate($password, $email, $name) as $passwordError) {
    $errors[] = 'Contraseña: ' . $passwordError;
}

if (!hash_equals($password, $passwordConfirmation)) {
    $errors[] = 'Las contraseñas no coinciden.';
}

if ($errors !== []) {
    foreach ($errors as $error) {
        fwrite(STDERR, "[ERROR] {$error}\n");
    }
    exit(1);
}

try {
    $passwordHash = $passwordPolicy->hash($password);

    $database->transaction(function (PDO $pdo) use ($name, $email, $passwordHash): void {
        $roleStatement = $pdo->prepare(
            'SELECT id FROM roles WHERE nombre = :nombre AND activo = 1 LIMIT 1'
        );
        $roleStatement->execute(['nombre' => 'Administrador']);
        $roleId = $roleStatement->fetchColumn();

        if ($roleId === false) {
            throw new RuntimeException('No existe el rol Administrador. Importa database/seeds.sql primero.');
        }

        $existing = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email LIMIT 1');
        $existing->execute(['email' => $email]);

        if ($existing->fetchColumn() !== false) {
            throw new RuntimeException('Ya existe un usuario con ese correo electrónico.');
        }

        $insertUser = $pdo->prepare(
            'INSERT INTO usuarios (nombre, email, password_hash, activo, password_cambiado_at)
             VALUES (:nombre, :email, :password_hash, 1, NOW())'
        );
        $insertUser->execute([
            'nombre' => $name,
            'email' => $email,
            'password_hash' => $passwordHash,
        ]);

        $userId = (int) $pdo->lastInsertId();
        $assignRole = $pdo->prepare(
            'INSERT INTO usuario_rol (usuario_id, rol_id) VALUES (:usuario_id, :rol_id)'
        );
        $assignRole->execute([
            'usuario_id' => $userId,
            'rol_id' => (int) $roleId,
        ]);

        $audit = $pdo->prepare(
            'INSERT INTO bitacora (usuario_id, modulo, accion, entidad, entidad_id, descripcion, metadata_json)
             VALUES (:usuario_id, :modulo, :accion, :entidad, :entidad_id, :descripcion, :metadata_json)'
        );
        $audit->execute([
            'usuario_id' => $userId,
            'modulo' => 'usuarios',
            'accion' => 'usuario_creado_cli',
            'entidad' => 'usuarios',
            'entidad_id' => (string) $userId,
            'descripcion' => 'Usuario administrador creado mediante la herramienta CLI.',
            'metadata_json' => json_encode(['source' => 'bin/create-admin.php'], JSON_UNESCAPED_SLASHES),
        ]);
    });

    $password = '';
    $passwordConfirmation = '';
    $passwordHash = '';
    fwrite(STDOUT, "[OK] Usuario administrador creado y asociado al rol Administrador.\n");
} catch (Throwable $exception) {
    $password = '';
    $passwordConfirmation = '';
    $passwordHash = '';
    fwrite(STDERR, "[ERROR] {$exception->getMessage()}\n");
    exit(1);
}
