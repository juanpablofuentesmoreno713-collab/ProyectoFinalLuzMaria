<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Container;
use App\Core\Request;
use App\Core\Session\ArraySessionStore;
use App\Core\SessionManager;
use App\Helpers\Url;
use App\Security\CsrfTokenManager;
use App\Security\PasswordPolicy;

$basePath = dirname(__DIR__);

if (!is_file($basePath . '/vendor/autoload.php')) {
    fwrite(STDERR, "Falta vendor/autoload.php. Ejecuta composer install.\n");
    exit(1);
}

require $basePath . '/vendor/autoload.php';

$config = new Config($basePath . '/config');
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

// Política de contraseñas.
$passwordPolicy = new PasswordPolicy($config);
$weakErrors = $passwordPolicy->validate('abc');
$strongPassword = 'Faro!Azul-2026-Qx';
$strongErrors = $passwordPolicy->validate($strongPassword, 'persona@example.test', 'Persona Prueba');
$hash = $passwordPolicy->hash($strongPassword);

$expect(count($weakErrors) >= 4, 'La política rechaza una contraseña débil');
$expect($strongErrors === [], 'La política acepta una contraseña robusta');
$expect(password_verify($strongPassword, $hash), 'La contraseña robusta se almacena como hash verificable');
$expect(!str_contains($hash, $strongPassword), 'El hash no contiene la contraseña en texto plano');

// Sesión, regeneración de ID, datos sensibles y cierre de sesión.
$now = 1_800_000_000;
$clock = static function () use (&$now): int {
    return $now;
};
$store = new ArraySessionStore();
$session = new SessionManager($store, $config, $clock);
$session->start();
$initialId = $session->id();
$session->put('temporary.untrusted', 'remove-me');
$session->put('auth.intended', '/admin/usuarios?page=2');
$session->authenticate([
    'id' => 7,
    'nombre' => 'Persona Prueba',
    'email' => 'persona@example.test',
    'activo' => true,
    'roles' => ['Operador'],
    'permissions' => ['dashboard.ver'],
]);
$authenticatedId = $session->id();

$expect($initialId !== $authenticatedId, 'El ID de sesión se regenera al autenticar');
$expect($session->isAuthenticated(), 'La sesión conserva al usuario autenticado');
$expect($session->userId() === 7, 'La sesión devuelve el identificador del usuario');
$expect(!$session->has('temporary.untrusted'), 'La autenticación descarta datos de la sesión anónima');
$expect($session->get('auth.intended') === '/admin/usuarios?page=2', 'La autenticación conserva únicamente la ruta interna prevista');

$session->flashInput([
    'email' => 'persona@example.test',
    'password' => 'no-debe-guardarse',
    '_token' => 'no-debe-guardarse',
]);
$oldInput = $session->get('_old_input', []);
$expect(is_array($oldInput) && isset($oldInput['email']), 'El flash conserva datos no sensibles del formulario');
$expect(is_array($oldInput) && !isset($oldInput['password'], $oldInput['_token']), 'El flash excluye contraseñas y tokens');

$session->logout();
$expect(!$session->isAuthenticated(), 'El cierre de sesión elimina la identidad autenticada');
$expect($session->id() !== $authenticatedId, 'El cierre de sesión invalida el ID anterior');

// Expiración por inactividad en una solicitud posterior.
$expiryStore = new ArraySessionStore();
$firstRequestSession = new SessionManager($expiryStore, $config, $clock);
$firstRequestSession->authenticate([
    'id' => 9,
    'nombre' => 'Usuario temporal',
    'email' => 'temporal@example.test',
    'activo' => true,
    'roles' => [],
    'permissions' => [],
]);
$now += ((int) $config->get('security.session_lifetime_minutes', 30) * 60) + 61;
$nextRequestSession = new SessionManager($expiryStore, $config, $clock);
$nextRequestSession->start();
$expect($nextRequestSession->expired(), 'La sesión expira después del límite de inactividad');
$expect(!$nextRequestSession->isAuthenticated(), 'La expiración elimina la identidad autenticada');

// CSRF: generación, validación por formulario/cabecera y rotación.
$csrfStore = new ArraySessionStore();
$csrfSession = new SessionManager($csrfStore, $config, $clock);
$csrf = new CsrfTokenManager($csrfSession);
$token = $csrf->token();
$bodyRequest = Request::create('POST', '/accion', body: ['_token' => $token]);
$headerRequest = Request::create('POST', '/accion', headers: ['X-CSRF-Token' => $token]);

$expect(strlen($token) === 64, 'El token CSRF usa 32 bytes aleatorios representados en hexadecimal');
$expect($csrf->validateRequest($bodyRequest), 'CSRF acepta el token enviado por formulario');
$expect($csrf->validateRequest($headerRequest), 'CSRF acepta el token enviado por encabezado');
$expect(!$csrf->validate('token-invalido'), 'CSRF rechaza tokens inválidos');
$newToken = $csrf->rotate();
$expect($newToken !== $token && !$csrf->validate($token), 'La rotación invalida el token CSRF anterior');

// Redirecciones internas y contenedor parametrizado.
$url = new Url($config);
$expect($url->isSafeInternal('/dashboard?tab=1'), 'Se admite una redirección interna relativa');
$expect(!$url->isSafeInternal('//example.test'), 'Se bloquean redirecciones protocol-relative');
$expect(!$url->isSafeInternal('https://example.test'), 'Se bloquean redirecciones a dominios externos');
$expect(str_ends_with($url->to('/login'), '/login'), 'El generador de URL respeta la ruta base');

$container = new Container();
$parameterized = $container->make(SecurityTestParameterized::class, ['permission' => 'usuarios.administrar']);
$expect(
    $parameterized instanceof SecurityTestParameterized
        && $parameterized->permission === 'usuarios.administrar',
    'El contenedor resuelve parámetros escalares para Middleware configurado'
);

// Valores de configuración defensivos.
$csp = (string) $config->get('security.content_security_policy', '');
$expect($csp !== '' && str_contains($csp, "frame-ancestors 'none'"), 'La política CSP predeterminada está activa');
$expect((int) $config->get('security.password_min_length', 0) >= 12, 'La longitud mínima configurada es de al menos 12 caracteres');
$expect((int) $config->get('security.login_max_attempts_email', 0) > 0, 'La limitación de intentos por correo está configurada');

fwrite(STDOUT, str_repeat('-', 72) . PHP_EOL);
printf("Pruebas de seguridad: %d | Fallos: %d\n", $tests, $failures);

exit($failures === 0 ? 0 : 1);

final class SecurityTestParameterized
{
    public function __construct(public readonly string $permission)
    {
    }
}
