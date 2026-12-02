<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session\ArraySessionStore;
use App\Core\SessionManager;
use App\Core\View;
use App\Exceptions\ValidationException;
use App\Helpers\CookieHelper;
use App\Helpers\Logger;
use App\Mail\MailMessage;
use App\Security\CsrfTokenManager;
use App\Security\TokenHasher;
use App\Services\Mail\LogMailer;
use App\Services\Mail\MailerInterface;
use App\Services\Mail\PHPMailerMailer;
use App\Services\NotificationService;
use App\Services\PreferenceService;

$basePath = dirname(__DIR__);

if (!is_file($basePath . '/vendor/autoload.php')) {
    fwrite(STDERR, "Falta vendor/autoload.php. Ejecuta composer install.\n");
    exit(1);
}

putenv('APP_KEY=testing-key-' . str_repeat('a', 64));
putenv('MAIL_TRANSPORT=log');
$temporaryMailPath = $basePath . '/storage/temp/mail-cookies-test-' . getmypid();
putenv('MAIL_LOG_PATH=' . $temporaryMailPath);
putenv('COOKIE_PREFERENCES_NAME=sigimo_test_preferences');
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

$cookieValueFromHeader = static function (string $header): string {
    $pair = explode(';', $header, 2)[0] ?? '';
    $position = strpos($pair, '=');

    return $position === false ? '' : rawurldecode(substr($pair, $position + 1));
};

$config = new Config($basePath . '/config');
$cookieHelper = new CookieHelper($config);
$tokenHasher = new TokenHasher($config);

$token = $tokenHasher->generate();
$expect(strlen($token) === 64 && ctype_xdigit($token), 'TokenHasher genera 256 bits representados en hexadecimal');
$expect($tokenHasher->isWellFormed(strtoupper($token)), 'TokenHasher acepta una representación hexadecimal válida');
$expect(!$tokenHasher->isWellFormed('token-invalido'), 'TokenHasher rechaza tokens con formato incorrecto');
$tokenHash = $tokenHasher->hash($token);
$expect(strlen($tokenHash) === 64 && !hash_equals($token, $tokenHash), 'En persistencia se usaría un HMAC distinto del token original');
$expect(hash_equals($tokenHash, $tokenHasher->hash($token)), 'El HMAC del token es determinista para la misma APP_KEY');


$originalAppKeyEnvExists = array_key_exists('APP_KEY', $_ENV);
$originalAppKeyEnv = $_ENV['APP_KEY'] ?? null;

$originalAppKeyServerExists = array_key_exists('APP_KEY', $_SERVER);
$originalAppKeyServer = $_SERVER['APP_KEY'] ?? null;

$originalAppKeyProcess = getenv('APP_KEY');

// Fuerza la clave corta en todas las fuentes que Env::get() consulta.
$_ENV['APP_KEY'] = 'clave-corta';
$_SERVER['APP_KEY'] = 'clave-corta';
putenv('APP_KEY=clave-corta');

$weakConfig = new Config($basePath . '/config');

try {
    (new TokenHasher($weakConfig))->hash($token);
    $expect(
        false,
        'TokenHasher debe rechazar una APP_KEY menor de 32 caracteres'
    );
} catch (RuntimeException) {
    $expect(
        true,
        'TokenHasher rechaza una APP_KEY menor de 32 caracteres'
    );
}

try {
    (new CookieHelper($weakConfig))->create(
        'sigimo_test',
        'valor'
    );

    $expect(
        false,
        'CookieHelper debe rechazar una APP_KEY menor de 32 caracteres'
    );
} catch (InvalidArgumentException) {
    $expect(
        true,
        'CookieHelper rechaza una APP_KEY menor de 32 caracteres'
    );
}

// Restaura getenv().
if ($originalAppKeyProcess === false) {
    putenv('APP_KEY');
} else {
    putenv('APP_KEY=' . $originalAppKeyProcess);
}

// Restaura $_ENV.
if ($originalAppKeyEnvExists) {
    $_ENV['APP_KEY'] = $originalAppKeyEnv;
} else {
    unset($_ENV['APP_KEY']);
}

// Restaura $_SERVER.
if ($originalAppKeyServerExists) {
    $_SERVER['APP_KEY'] = $originalAppKeyServer;
} else {
    unset($_SERVER['APP_KEY']);
}



$header = $cookieHelper->create('sigimo_test', 'valor sensible a integridad', time() + 3600, [
    'secure' => true,
    'http_only' => true,
    'same_site' => 'Strict',
]);
$cookieValue = $cookieValueFromHeader($header);
$expect(str_contains($header, 'Secure') && str_contains($header, 'HttpOnly'), 'CookieHelper configura Secure y HttpOnly');
$expect(str_contains($header, 'SameSite=Strict') && str_contains($header, 'Max-Age='), 'CookieHelper configura SameSite y expiración');
$expect($cookieHelper->read('sigimo_test', ['sigimo_test' => $cookieValue]) === 'valor sensible a integridad', 'CookieHelper lee y verifica una cookie firmada');
$expect($cookieHelper->exists('sigimo_test', ['sigimo_test' => $cookieValue]), 'CookieHelper detecta la existencia de una cookie');
$tampered = substr($cookieValue, 0, -1) . (str_ends_with($cookieValue, '0') ? '1' : '0');
$expect($cookieHelper->read('sigimo_test', ['sigimo_test' => $tampered], 'seguro') === 'seguro', 'Una cookie alterada no supera la verificación HMAC');
$updatedHeader = $cookieHelper->update('sigimo_test', 'nuevo valor', time() + 7200);
$expect($cookieHelper->read('sigimo_test', ['sigimo_test' => $cookieValueFromHeader($updatedHeader)]) === 'nuevo valor', 'CookieHelper actualiza el contenido firmado');
$expiredHeader = $cookieHelper->expire('sigimo_test');
$expect(str_contains($expiredHeader, 'Max-Age=0') && str_contains($expiredHeader, 'Expires='), 'CookieHelper puede caducar una cookie');
$expect(str_contains($cookieHelper->delete('sigimo_test'), 'Max-Age=0'), 'CookieHelper elimina una cookie mediante expiración');

try {
    $cookieHelper->create('sigimo_test', 'x', null, ['same_site' => 'None', 'secure' => false]);
    $expect(false, 'SameSite=None sin Secure debe rechazarse');
} catch (InvalidArgumentException) {
    $expect(true, 'SameSite=None sin Secure debe rechazarse');
}

$preferenceService = new PreferenceService($cookieHelper, $config);
$preferences = $preferenceService->validate([
    'theme' => 'dark',
    'per_page' => 25,
    'density' => 'compact',
    'last_warehouse_id' => 7,
]);
$expect($preferences === [
    'theme' => 'dark',
    'per_page' => 25,
    'density' => 'compact',
    'last_warehouse_id' => 7,
], 'PreferenceService normaliza las cuatro preferencias permitidas');

try {
    $preferenceService->validate(['theme' => 'script', 'per_page' => 17, 'last_warehouse_id' => -2]);
    $expect(false, 'Las preferencias fuera de catálogo deben rechazarse');
} catch (ValidationException $exception) {
    $errors = $exception->errors();
    $expect(isset($errors['theme'], $errors['per_page'], $errors['last_warehouse_id']), 'La validación identifica cada preferencia inválida');
}

$response = $preferenceService->attach(Response::json(['success' => true]), $preferences);
$setCookie = $response->headers()['Set-Cookie'] ?? '';
$preferenceCookie = $cookieValueFromHeader($setCookie);
$request = Request::create('GET', '/preferencias', cookies: [
    'sigimo_test_preferences' => $preferenceCookie,
]);
$expect($preferenceService->current($request) === $preferences, 'PreferenceService recupera una preferencia firmada desde Request');
$expect(str_contains($setCookie, 'HttpOnly') && str_contains($setCookie, 'SameSite=Lax'), 'La cookie de preferencias es HttpOnly y SameSite=Lax');
$expect(str_contains($preferenceService->clear(Response::json([]))->headers()['Set-Cookie'] ?? '', 'Max-Age=0'), 'PreferenceService restablece preferencias eliminando la cookie');

$logFile = $basePath . '/storage/temp/mail-cookies-test-' . getmypid() . '.log';
$logger = new Logger($logFile);
putenv('MAIL_USERNAME=smtp-user@example.test');
putenv('MAIL_PASSWORD=smtp-secret-value');
$smtpConfig = new Config($basePath . '/config');
$smtpMailer = new PHPMailerMailer($smtpConfig, $logger);
$sanitizeDebug = new ReflectionMethod(PHPMailerMailer::class, 'sanitizeDebugLine');
$sanitizedDebug = (string) $sanitizeDebug->invoke(
    $smtpMailer,
    'CLIENT: AUTH PLAIN ' . base64_encode('smtp-user@example.test') . ' ' . base64_encode('smtp-secret-value')
);
$expect(
    !str_contains($sanitizedDebug, 'smtp-user@example.test')
    && !str_contains($sanitizedDebug, 'smtp-secret-value')
    && !str_contains($sanitizedDebug, base64_encode('smtp-user@example.test'))
    && !str_contains($sanitizedDebug, base64_encode('smtp-secret-value')),
    'La traza SMTP redacta credenciales literales y codificadas en base64'
);
putenv('MAIL_USERNAME=');
putenv('MAIL_PASSWORD=');

$logMailer = new LogMailer($config, $logger);
$logMailer->send(new MailMessage(
    'persona@example.test',
    "Persona\r\nBcc: atacante@example.test",
    "Prueba\r\nX-Falsa: sí",
    '<p>Mensaje de prueba</p>',
    'Mensaje de prueba',
    ['X-SIGIMO-Test' => 'mail-cookies']
));
$mailFiles = glob($temporaryMailPath . '/*.eml') ?: [];
$expect(count($mailFiles) === 1, 'LogMailer guarda un mensaje local sin usar un servidor SMTP');
$mailContent = $mailFiles !== [] ? (string) file_get_contents($mailFiles[0]) : '';
$expect(str_contains($mailContent, 'X-SIGIMO-Transport: log'), 'El mensaje local identifica su transporte');
$expect(!preg_match('/\r\nBcc:/', $mailContent), 'LogMailer elimina saltos de línea de encabezados proporcionados');

$captureMailer = new class implements MailerInterface {
    /** @var list<MailMessage> */
    public array $messages = [];

    public function send(MailMessage $message): void
    {
        $this->messages[] = $message;
    }
};
$notifications = new NotificationService($captureMailer, $config);
$notifications->sendPasswordResetLink(
    ['nombre' => '<Usuario>', 'email' => 'usuario@example.test'],
    'http://sigimo.test/restablecer-password?token=abc',
    new DateTimeImmutable('+30 minutes')
);
$expect(count($captureMailer->messages) === 1, 'NotificationService genera la notificación de recuperación');
$expect(str_contains($captureMailer->messages[0]->htmlBody, '&lt;Usuario&gt;'), 'La plantilla HTML escapa datos del destinatario');
$expect(str_contains($captureMailer->messages[0]->textBody, 'restablecer-password?token=abc'), 'La notificación incluye alternativa en texto plano');

$session = new SessionManager(new ArraySessionStore(), $config);
$session->authenticate([
    'id' => 5,
    'nombre' => 'Operador',
    'email' => 'operador@example.test',
    'activo' => true,
    'roles' => ['Operador'],
    'permissions' => ['dashboard.ver', 'movimientos.crear'],
    'session_version' => 1,
]);
$csrf = new CsrfTokenManager($session);
$previousCookies = $_COOKIE;
$_COOKIE = ['sigimo_test_preferences' => $preferenceCookie];
$view = new View($config, $basePath . '/resources/views', $session, $csrf, $preferenceService);
$preferenceHtml = $view->render('preferences/index', [
    'pageTitle' => 'Preferencias',
    'pageScripts' => ['js/inventory-common.js', 'js/preferences.js'],
]);
$movementHtml = $view->render('movements/form', [
    'pageTitle' => 'Registrar entrada',
    'movementType' => 'ENTRADA',
    'pageScripts' => ['js/inventory-common.js', 'js/movement-form.js'],
]);
$_COOKIE = $previousCookies;
$expect(str_contains($preferenceHtml, 'data-theme-preference="dark"'), 'El layout aplica el tema guardado en la cookie');
$expect(str_contains($preferenceHtml, 'density-compact'), 'El layout aplica la densidad compacta');
$expect(str_contains($movementHtml, 'data-last-warehouse-id="7"'), 'El formulario de movimiento recibe el último almacén preferido');
$expect(str_contains($movementHtml, 'data-preferences-url="/api/preferencias"'), 'El movimiento puede actualizar la preferencia de almacén');

$schema = (string) file_get_contents($basePath . '/database/schema.sql');
$migration = (string) file_get_contents($basePath . '/database/migrations/006_mail_cookies.sql');
$expect(str_contains($schema, 'session_version INT UNSIGNED NOT NULL DEFAULT 1'), 'El esquema incluye versionado de sesiones');
$expect(str_contains($schema, "tipo ENUM('RECUPERACION', 'CAMBIO_CONFIRMACION')"), 'El esquema distingue recuperación y confirmación de cambio');
$expect(str_contains($schema, 'CREATE TABLE solicitudes_password'), 'El esquema registra solicitudes para limitación de frecuencia');
$expect(str_contains($migration, 'idx_recuperaciones_usuario_tipo_estado'), 'La migración agrega índices para tokens activos');
$expect(str_contains((string) file_get_contents($basePath . '/composer.lock'), '"version": "v7.2.0"'), 'composer.lock fija PHPMailer 7.2.0');
$passwordTokenDaoSource = (string) file_get_contents($basePath . '/app/DAO/PasswordTokenDAO.php');
$userServiceSource = (string) file_get_contents($basePath . '/app/Services/UserService.php');
$expect(str_contains($passwordTokenDaoSource, 'revokeAllActiveForUser'), 'PasswordTokenDAO puede revocar todos los enlaces pendientes de una cuenta');
$expect(str_contains($userServiceSource, 'passwordTokenDAO->revokeAllActiveForUser'), 'Los cambios administrativos de seguridad invalidan enlaces de contraseña anteriores');

foreach ($mailFiles as $file) {
    @unlink($file);
}
@rmdir($temporaryMailPath);
@unlink($logFile);

fwrite(STDOUT, str_repeat('-', 72) . PHP_EOL);
printf("Pruebas de correo y cookies: %d | Fallos: %d\n", $tests, $failures);

exit($failures === 0 ? 0 : 1);
