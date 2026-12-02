<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Environment;

$basePath = dirname(__DIR__);
require_once $basePath . '/app/Helpers/Env.php';
require_once $basePath . '/app/Core/Environment.php';
require_once $basePath . '/app/Core/Config.php';

Environment::load($basePath . '/.env');
$config = new Config($basePath . '/config');

$options = [
    'url' => (string) $config->get('app.url', ''),
    'timeout' => 15,
    'json' => in_array('--json', $argv, true),
    'skip_http_redirect' => in_array('--skip-http-redirect', $argv, true),
];
foreach ($argv as $argument) {
    if (str_starts_with($argument, '--url=')) {
        $options['url'] = rtrim(substr($argument, 6), '/');
    } elseif (str_starts_with($argument, '--timeout=')) {
        $options['timeout'] = max(1, (int) substr($argument, 10));
    }
}

if (in_array('--help', $argv, true)) {
    fwrite(STDOUT, "Uso: php bin/post-deploy-check.php [--url=https://dominio] [--timeout=15] [--skip-http-redirect] [--json]\n");
    exit(0);
}

$baseUrl = rtrim((string) $options['url'], '/');
$parts = parse_url($baseUrl);
if (!is_array($parts) || !in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host'])) {
    fwrite(STDERR, "APP_URL o --url no contiene una URL HTTP/HTTPS válida.\n");
    exit(2);
}

$results = [];
/** @param 'OK'|'WARN'|'ERROR' $status */
function postResult(array &$results, string $status, string $name, string $detail): void
{
    $results[] = compact('status', 'name', 'detail');
}

/** @return array{status:int,headers:array<string,list<string>>,body:string,error:string|null} */
function postRequest(string $url, int $timeout): array
{
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => $timeout,
            'ignore_errors' => true,
            'follow_location' => 0,
            'max_redirects' => 0,
            'header' => "Accept: text/html\r\nUser-Agent: SIGIMO-PostDeploy/1.0\r\nConnection: close\r\n",
        ],
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
        ],
    ]);

    $body = @file_get_contents($url, false, $context);
    $rawHeaders = $http_response_header ?? [];
    $status = 0;
    $headers = [];

    foreach ($rawHeaders as $index => $line) {
        if ($index === 0 && preg_match('/^HTTP\/\S+\s+(\d{3})/', $line, $match)) {
            $status = (int) $match[1];
            continue;
        }
        if (!str_contains($line, ':')) {
            continue;
        }
        [$name, $value] = explode(':', $line, 2);
        $key = strtolower(trim($name));
        $headers[$key] ??= [];
        $headers[$key][] = trim($value);
    }

    $error = null;
    if ($body === false && $status === 0) {
        $last = error_get_last();
        $error = is_array($last) ? (string) ($last['message'] ?? 'Error de red') : 'Error de red';
        $body = '';
    }

    return ['status' => $status, 'headers' => $headers, 'body' => (string) $body, 'error' => $error];
}

/** @param array<string,list<string>> $headers */
function postHeader(array $headers, string $name): string
{
    return implode(', ', $headers[strtolower($name)] ?? []);
}

$login = postRequest($baseUrl . '/login', (int) $options['timeout']);
postResult($results, $login['status'] === 200 ? 'OK' : 'ERROR', 'Página de acceso', "HTTP {$login['status']}" . ($login['error'] ? " | {$login['error']}" : ''));

$requiredHeaders = [
    'content-security-policy' => 'CSP',
    'x-content-type-options' => 'X-Content-Type-Options',
    'x-frame-options' => 'X-Frame-Options',
    'referrer-policy' => 'Referrer-Policy',
];
foreach ($requiredHeaders as $header => $label) {
    $value = postHeader($login['headers'], $header);
    postResult($results, $value !== '' ? 'OK' : 'ERROR', $label, $value !== '' ? $value : 'Ausente');
}
postResult(
    $results,
    postHeader($login['headers'], 'x-powered-by') === '' ? 'OK' : 'ERROR',
    'Ocultar X-Powered-By',
    postHeader($login['headers'], 'x-powered-by') === '' ? 'No expuesto' : postHeader($login['headers'], 'x-powered-by')
);

if (($parts['scheme'] ?? '') === 'https') {
    $hsts = postHeader($login['headers'], 'strict-transport-security');
    postResult($results, $hsts !== '' ? 'OK' : 'ERROR', 'HSTS', $hsts !== '' ? $hsts : 'Ausente');
}

$cookies = $login['headers']['set-cookie'] ?? [];
if ($cookies === []) {
    postResult($results, 'WARN', 'Cookie de sesión', 'La respuesta no emitió Set-Cookie');
} else {
    $joinedCookies = implode("\n", $cookies);
    foreach (['Secure', 'HttpOnly', 'SameSite='] as $attribute) {
        postResult(
            $results,
            stripos($joinedCookies, $attribute) !== false ? 'OK' : 'ERROR',
            "Cookie {$attribute}",
            stripos($joinedCookies, $attribute) !== false ? 'Presente' : 'Ausente'
        );
    }
}

$private = postRequest($baseUrl . '/dashboard', (int) $options['timeout']);
$location = postHeader($private['headers'], 'location');
postResult(
    $results,
    in_array($private['status'], [301, 302, 303, 307, 308], true) && str_contains($location, '/login') ? 'OK' : 'ERROR',
    'Protección de ruta privada',
    "HTTP {$private['status']} | Location: {$location}"
);

$health = postRequest($baseUrl . '/api/health', (int) $options['timeout']);
$healthPayload = null;
try {
    $healthPayload = json_decode($health['body'], true, flags: JSON_THROW_ON_ERROR);
} catch (Throwable) {
    $healthPayload = null;
}
postResult($results, $health['status'] === 200 ? 'OK' : 'ERROR', 'Health check', "HTTP {$health['status']}");
postResult(
    $results,
    is_array($healthPayload) && ($healthPayload['success'] ?? false) === true ? 'OK' : 'ERROR',
    'Contrato health JSON',
    is_array($healthPayload) ? 'JSON recibido' : 'Respuesta no válida'
);
$appData = is_array($healthPayload) ? ($healthPayload['data']['application'] ?? []) : [];
$leaked = is_array($appData) && array_intersect(['php', 'environment', 'version'], array_keys($appData)) !== [];
postResult($results, !$leaked ? 'OK' : 'ERROR', 'Privacidad de health', $leaked ? 'Expone versión, entorno o PHP' : 'Detalles técnicos ocultos');

foreach (['/.env', '/composer.json', '/storage/logs/app.log', '/database/schema.sql'] as $path) {
    $response = postRequest($baseUrl . $path, (int) $options['timeout']);
    postResult(
        $results,
        $response['status'] !== 200 ? 'OK' : 'ERROR',
        "Bloqueo {$path}",
        "HTTP {$response['status']}"
    );
}

if (!$options['skip_http_redirect'] && ($parts['scheme'] ?? '') === 'https') {
    $httpUrl = 'http://' . $parts['host'];
    if (isset($parts['port']) && (int) $parts['port'] !== 443) {
        $httpUrl .= ':' . $parts['port'];
    }
    $httpUrl .= rtrim((string) ($parts['path'] ?? ''), '/');
    $redirect = postRequest($httpUrl . '/login', (int) $options['timeout']);
    $redirectLocation = postHeader($redirect['headers'], 'location');
    postResult(
        $results,
        in_array($redirect['status'], [301, 302, 307, 308], true) && str_starts_with(strtolower($redirectLocation), 'https://') ? 'OK' : 'ERROR',
        'Redirección HTTP a HTTPS',
        "HTTP {$redirect['status']} | Location: {$redirectLocation}"
    );
}

$errors = count(array_filter($results, static fn (array $item): bool => $item['status'] === 'ERROR'));
$warnings = count(array_filter($results, static fn (array $item): bool => $item['status'] === 'WARN'));

if ($options['json']) {
    fwrite(STDOUT, json_encode([
        'success' => $errors === 0,
        'url' => $baseUrl,
        'errors' => $errors,
        'warnings' => $warnings,
        'checks' => $results,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL);
} else {
    fwrite(STDOUT, "SIGIMO - Verificación posterior al despliegue\n" . str_repeat('=', 90) . "\n");
    foreach ($results as $result) {
        printf("%-8s %-36s %s\n", '[' . $result['status'] . ']', $result['name'], $result['detail']);
    }
    fwrite(STDOUT, str_repeat('-', 90) . PHP_EOL);
    printf("Resultado: %d error(es), %d advertencia(s).\n", $errors, $warnings);
}

exit($errors === 0 ? 0 : 1);
