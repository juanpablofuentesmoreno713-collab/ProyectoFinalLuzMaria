<?php

declare(strict_types=1);

namespace App\Core;

use App\DTO\UploadedFile;
use App\Exceptions\HttpException;
use JsonException;

/**
 * Representa una solicitud HTTP sin depender directamente de variables globales
 * dentro de controladores y servicios.
 */
final class Request
{
    /** @var array<string, mixed> */
    private array $routeParameters = [];

    /** @var array<string, mixed> */
    private array $attributes = [];

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     * @param array<string, string> $headers
     * @param array<string, mixed> $server
     * @param array<string, string> $cookies
     * @param array<string, UploadedFile> $files
     */
    private function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $query,
        private readonly array $body,
        private readonly array $headers,
        private readonly array $server,
        private readonly string $rawBody = '',
        private readonly array $cookies = [],
        private readonly array $files = []
    ) {
    }

    public static function capture(string $basePath = ''): self
    {
        $server = $_SERVER;
        $headers = self::captureHeaders($server);
        $rawBody = file_get_contents('php://input') ?: '';
        $body = self::parseBody(
            strtoupper((string) ($server['REQUEST_METHOD'] ?? 'GET')),
            $headers,
            $rawBody,
            $_POST
        );

        $method = strtoupper((string) ($server['REQUEST_METHOD'] ?? 'GET'));

        if ($method === 'POST') {
            $override = $headers['x-http-method-override'] ?? ($body['_method'] ?? null);

            if (is_string($override) && in_array(strtoupper($override), ['PUT', 'PATCH', 'DELETE'], true)) {
                $method = strtoupper($override);
            }
        }

        $uriPath = parse_url((string) ($server['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
        $path = self::normalizePath($uriPath, $basePath);

        return new self(
            $method,
            $path,
            $_GET,
            $body,
            $headers,
            $server,
            $rawBody,
            is_array($_COOKIE) ? $_COOKIE : [],
            self::normalizeFiles(is_array($_FILES) ? $_FILES : [])
        );
    }

    /**
     * Constructor auxiliar para pruebas y tareas CLI.
     *
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     * @param array<string, string> $headers
     * @param array<string, mixed> $server
     * @param array<string, string> $cookies
     * @param array<string, UploadedFile|array<string, mixed>> $files
     */
    public static function create(
        string $method,
        string $uri,
        array $query = [],
        array $body = [],
        array $headers = [],
        array $server = [],
        string $basePath = '',
        array $cookies = [],
        array $files = []
    ): self {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $uriQuery = parse_url($uri, PHP_URL_QUERY);

        if (is_string($uriQuery)) {
            parse_str($uriQuery, $parsedQuery);
            $query = array_merge($parsedQuery, $query);
        }

        $normalizedHeaders = [];

        foreach ($headers as $name => $value) {
            $normalizedHeaders[strtolower($name)] = (string) $value;
        }

        $server += [
            'REQUEST_METHOD' => strtoupper($method),
            'REQUEST_URI' => $uri,
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_USER_AGENT' => 'SIGIMO-Test-Client',
        ];

        return new self(
            strtoupper($method),
            self::normalizePath($path, $basePath),
            $query,
            $body,
            $normalizedHeaders,
            $server,
            '',
            $cookies,
            self::normalizeFiles($files)
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    /** @return array<string, mixed> */
    public function query(): array
    {
        return $this->query;
    }

    /** @return array<string, mixed> */
    public function body(): array
    {
        return $this->body;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return array_replace($this->query, $this->body);
    }

    public function input(string $key, mixed $default = null): mixed
    {
        $data = $this->all();

        if (array_key_exists($key, $data)) {
            return $data[$key];
        }

        $segments = explode('.', $key);
        $value = $data;

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }

    public function rawBody(): string
    {
        return $this->rawBody;
    }

    public function cookie(string $name, ?string $default = null): ?string
    {
        $value = $this->cookies[$name] ?? $default;

        return is_string($value) ? $value : $default;
    }

    /** @return array<string, string> */
    public function cookies(): array
    {
        $cookies = [];

        foreach ($this->cookies as $name => $value) {
            if (is_string($name) && is_string($value)) {
                $cookies[$name] = $value;
            }
        }

        return $cookies;
    }


    public function file(string $name): ?UploadedFile
    {
        $file = $this->files[$name] ?? null;

        return $file instanceof UploadedFile ? $file : null;
    }

    /** @return array<string, UploadedFile> */
    public function files(): array
    {
        return $this->files;
    }

    public function expectsJson(): bool
    {
        $accept = strtolower((string) $this->header('accept', ''));
        $requestedWith = strtolower((string) $this->header('x-requested-with', ''));

        return str_starts_with($this->path, '/api/')
            || $this->path === '/api'
            || str_contains($accept, 'application/json')
            || $requestedWith === 'xmlhttprequest';
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function userAgent(): string
    {
        return (string) ($this->server['HTTP_USER_AGENT'] ?? 'Desconocido');
    }

    /** @param array<string, mixed> $parameters */
    public function setRouteParameters(array $parameters): void
    {
        $this->routeParameters = $parameters;
    }

    public function route(string $key, mixed $default = null): mixed
    {
        return $this->routeParameters[$key] ?? $default;
    }

    /** @return array<string, mixed> */
    public function routeParameters(): array
    {
        return $this->routeParameters;
    }

    public function setAttribute(string $key, mixed $value): void
    {
        $this->attributes[$key] = $value;
    }

    public function attribute(string $key, mixed $default = null): mixed
    {
        return $this->attributes[$key] ?? $default;
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, mixed> $post
     * @return array<string, mixed>
     */
    private static function parseBody(string $method, array $headers, string $rawBody, array $post): array
    {
        $contentType = strtolower($headers['content-type'] ?? '');

        if (str_contains($contentType, 'application/json')) {
            if (trim($rawBody) === '') {
                return [];
            }

            try {
                $decoded = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw new HttpException(
                    400,
                    'El cuerpo JSON no es válido.',
                    ['json' => $exception->getMessage()]
                );
            }

            if (!is_array($decoded)) {
                throw new HttpException(400, 'El cuerpo JSON debe ser un objeto o arreglo.');
            }

            return $decoded;
        }

        if ($method === 'POST') {
            return $post;
        }

        if (in_array($method, ['PUT', 'PATCH', 'DELETE'], true)
            && str_contains($contentType, 'application/x-www-form-urlencoded')) {
            parse_str($rawBody, $parsed);

            return is_array($parsed) ? $parsed : [];
        }

        return [];
    }


    /**
     * @param array<string, UploadedFile|array<string, mixed>> $files
     * @return array<string, UploadedFile>
     */
    private static function normalizeFiles(array $files): array
    {
        $normalized = [];

        foreach ($files as $name => $file) {
            if (!is_string($name)) {
                continue;
            }

            if ($file instanceof UploadedFile) {
                $normalized[$name] = $file;
                continue;
            }

            if (is_array($file) && !is_array($file['name'] ?? null)) {
                $normalized[$name] = UploadedFile::fromArray($file);
            }
        }

        return $normalized;
    }

    /** @param array<string, mixed> $server */
    private static function captureHeaders(array $server): array
    {
        $headers = [];

        foreach ($server as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$name] = (string) $value;
            }
        }

        if (isset($server['CONTENT_TYPE'])) {
            $headers['content-type'] = (string) $server['CONTENT_TYPE'];
        }

        if (isset($server['CONTENT_LENGTH'])) {
            $headers['content-length'] = (string) $server['CONTENT_LENGTH'];
        }

        return $headers;
    }

    private static function normalizePath(string $path, string $basePath): string
    {
        $path = '/' . ltrim($path, '/');
        $basePath = '/' . trim($basePath, '/');

        if ($basePath !== '/' && ($path === $basePath || str_starts_with($path, $basePath . '/'))) {
            $path = substr($path, strlen($basePath)) ?: '/';
        }

        $normalized = preg_replace('#/+#', '/', $path) ?: '/';

        return $normalized !== '/' ? rtrim($normalized, '/') : '/';
    }
}
