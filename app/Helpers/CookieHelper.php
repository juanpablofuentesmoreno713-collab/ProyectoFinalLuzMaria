<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Core\Config;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Construye y valida cookies firmadas sin escribir directamente en headers.
 * El controlador agrega el valor devuelto al encabezado Set-Cookie.
 */
final class CookieHelper
{
    public function __construct(private readonly Config $config)
    {
    }

    /** @param array<string, mixed> $options */
    public function create(
        string $name,
        string $value,
        int|DateTimeInterface|null $expiresAt = null,
        array $options = []
    ): string {
        return $this->buildHeader($name, $value, $expiresAt, $options);
    }

    /** @param array<string, mixed> $options */
    public function update(
        string $name,
        string $value,
        int|DateTimeInterface|null $expiresAt = null,
        array $options = []
    ): string {
        return $this->buildHeader($name, $value, $expiresAt, $options);
    }

    /**
     * @param array<string, string> $cookies
     */
    public function read(string $name, array $cookies, ?string $default = null, bool $signed = true): ?string
    {
        if (!array_key_exists($name, $cookies)) {
            return $default;
        }

        $raw = (string) $cookies[$name];

        if (!$signed) {
            return $raw;
        }

        $decoded = $this->verifyAndDecode($raw);

        return $decoded ?? $default;
    }

    public function readGlobal(string $name, ?string $default = null, bool $signed = true): ?string
    {
        /** @var array<string, string> $cookies */
        $cookies = is_array($_COOKIE) ? $_COOKIE : [];

        return $this->read($name, $cookies, $default, $signed);
    }

    /** @param array<string, string> $cookies */
    public function exists(string $name, array $cookies): bool
    {
        return array_key_exists($name, $cookies);
    }

    public function existsGlobal(string $name): bool
    {
        return array_key_exists($name, $_COOKIE);
    }

    /** @param array<string, mixed> $options */
    public function expire(string $name, array $options = []): string
    {
        return $this->buildHeader($name, '', time() - 3600, [...$options, 'max_age' => 0, 'signed' => false]);
    }

    /** @param array<string, mixed> $options */
    public function delete(string $name, array $options = []): string
    {
        return $this->expire($name, $options);
    }

    /** @param array<string, mixed> $options */
    private function buildHeader(
        string $name,
        string $value,
        int|DateTimeInterface|null $expiresAt,
        array $options
    ): string {
        $this->assertName($name);
        $signed = (bool) ($options['signed'] ?? true);
        $encodedValue = $signed ? $this->signAndEncode($value) : $value;

        if (strlen($encodedValue) > 3072) {
            throw new InvalidArgumentException('El valor de la cookie excede el límite permitido por SIGIMO.');
        }

        $path = (string) ($options['path'] ?? $this->config->get('security.session_cookie_path', '/'));
        $domain = trim((string) ($options['domain'] ?? $this->config->get('security.session_cookie_domain', '')));
        $secure = (bool) ($options['secure'] ?? $this->config->get('security.secure_cookies', false));
        $httpOnly = (bool) ($options['http_only'] ?? true);
        $sameSite = ucfirst(strtolower((string) ($options['same_site'] ?? $this->config->get('security.same_site', 'Lax'))));

        if (!in_array($sameSite, ['Lax', 'Strict', 'None'], true)) {
            throw new InvalidArgumentException('SameSite debe ser Lax, Strict o None.');
        }

        if ($sameSite === 'None' && !$secure) {
            throw new InvalidArgumentException('SameSite=None requiere Secure=true.');
        }

        $parts = [rawurlencode($name) . '=' . rawurlencode($encodedValue)];
        $timestamp = $expiresAt instanceof DateTimeInterface ? $expiresAt->getTimestamp() : $expiresAt;

        if (is_int($timestamp)) {
            $parts[] = 'Expires=' . gmdate('D, d M Y H:i:s T', $timestamp);
        }

        if (array_key_exists('max_age', $options)) {
            $parts[] = 'Max-Age=' . max(0, (int) $options['max_age']);
        } elseif (is_int($timestamp)) {
            $parts[] = 'Max-Age=' . max(0, $timestamp - time());
        }

        $parts[] = 'Path=' . ($path !== '' ? $path : '/');

        if ($domain !== '') {
            $parts[] = 'Domain=' . $domain;
        }

        if ($secure) {
            $parts[] = 'Secure';
        }

        if ($httpOnly) {
            $parts[] = 'HttpOnly';
        }

        $parts[] = 'SameSite=' . $sameSite;

        return implode('; ', $parts);
    }

    private function signAndEncode(string $value): string
    {
        $key = $this->appKey();
        $payload = rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
        $signature = hash_hmac('sha256', $payload, $key);

        return $payload . '.' . $signature;
    }

    private function verifyAndDecode(string $value): ?string
    {
        $parts = explode('.', $value, 2);

        if (count($parts) !== 2 || !preg_match('/^[A-Za-z0-9_-]*$/', $parts[0])) {
            return null;
        }

        [$payload, $signature] = $parts;
        $key = $this->appKey(false);

        if ($key === '') {
            return null;
        }

        $expected = hash_hmac('sha256', $payload, $key);

        if (!hash_equals($expected, strtolower($signature))) {
            return null;
        }

        $padding = (4 - strlen($payload) % 4) % 4;
        $decoded = base64_decode(strtr($payload . str_repeat('=', $padding), '-_', '+/'), true);

        return is_string($decoded) ? $decoded : null;
    }

    private function appKey(bool $throw = true): string
    {
        $key = trim((string) $this->config->get('security.app_key', ''));

        if (strlen($key) < 32) {
            if ($throw) {
                throw new InvalidArgumentException('APP_KEY debe contener al menos 32 caracteres para firmar cookies.');
            }

            return '';
        }

        return $key;
    }

    private function assertName(string $name): void
    {
        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', $name)) {
            throw new InvalidArgumentException('Nombre de cookie no válido.');
        }
    }
}
