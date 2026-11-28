<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\MethodNotAllowedException;
use App\Exceptions\NotFoundException;
use App\Middleware\MiddlewareInterface;
use RuntimeException;

/**
 * Router personalizado para rutas web y API.
 */
final class Router
{
    /**
     * @var list<array{
     *     methods: list<string>,
     *     uri: string,
     *     pattern: string,
     *     handler: callable|array{class-string, string}|string,
     *     middleware: list<class-string<MiddlewareInterface>|MiddlewareInterface|array{0: class-string<MiddlewareInterface>, 1: array<string, mixed>}>
     * }>
     */
    private array $routes = [];

    private string $groupPrefix = '';

    /** @var list<class-string<MiddlewareInterface>|MiddlewareInterface|array{0: class-string<MiddlewareInterface>, 1: array<string, mixed>}> */
    private array $groupMiddleware = [];

    public function __construct(private readonly Container $container)
    {
    }

    /** @param callable|array{class-string, string}|string $handler */
    public function get(string $uri, callable|array|string $handler, array $middleware = []): void
    {
        $this->add(['GET'], $uri, $handler, $middleware);
    }

    /** @param callable|array{class-string, string}|string $handler */
    public function post(string $uri, callable|array|string $handler, array $middleware = []): void
    {
        $this->add(['POST'], $uri, $handler, $middleware);
    }

    /** @param callable|array{class-string, string}|string $handler */
    public function put(string $uri, callable|array|string $handler, array $middleware = []): void
    {
        $this->add(['PUT'], $uri, $handler, $middleware);
    }

    /** @param callable|array{class-string, string}|string $handler */
    public function delete(string $uri, callable|array|string $handler, array $middleware = []): void
    {
        $this->add(['DELETE'], $uri, $handler, $middleware);
    }

    /**
     * @param list<string> $methods
     * @param callable|array{class-string, string}|string $handler
     * @param list<class-string<MiddlewareInterface>|MiddlewareInterface|array{0: class-string<MiddlewareInterface>, 1: array<string, mixed>}> $middleware
     */
    public function add(array $methods, string $uri, callable|array|string $handler, array $middleware = []): void
    {
        $uri = $this->normalizeUri($this->groupPrefix . '/' . ltrim($uri, '/'));
        $methods = array_values(array_unique(array_map('strtoupper', $methods)));

        $this->routes[] = [
            'methods' => $methods,
            'uri' => $uri,
            'pattern' => $this->compilePattern($uri),
            'handler' => $handler,
            'middleware' => [...$this->groupMiddleware, ...$middleware],
        ];
    }

    /**
     * Agrupa rutas bajo un prefijo y Middleware compartido.
     *
     * @param callable(self): void $callback
     * @param list<class-string<MiddlewareInterface>|MiddlewareInterface|array{0: class-string<MiddlewareInterface>, 1: array<string, mixed>}> $middleware
     */
    public function group(string $prefix, callable $callback, array $middleware = []): void
    {
        $previousPrefix = $this->groupPrefix;
        $previousMiddleware = $this->groupMiddleware;

        $this->groupPrefix = $this->normalizeUri($previousPrefix . '/' . trim($prefix, '/'));
        $this->groupMiddleware = [...$previousMiddleware, ...$middleware];

        try {
            $callback($this);
        } finally {
            $this->groupPrefix = $previousPrefix;
            $this->groupMiddleware = $previousMiddleware;
        }
    }

    public function dispatch(Request $request): Response
    {
        $allowedMethods = [];

        foreach ($this->routes as $route) {
            $matches = [];

            if (preg_match($route['pattern'], $request->path(), $matches) !== 1) {
                continue;
            }

            $method = $request->method() === 'HEAD' ? 'GET' : $request->method();

            if (!in_array($method, $route['methods'], true)) {
                $allowedMethods = [...$allowedMethods, ...$route['methods']];
                continue;
            }

            $parameters = [];

            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $parameters[$key] = rawurldecode((string) $value);
                }
            }

            $request->setRouteParameters($parameters);

            return $this->runMiddleware($route['middleware'], $request, function (Request $request) use ($route): Response {
                return $this->invoke($route['handler'], $request);
            });
        }

        if ($allowedMethods !== []) {
            throw new MethodNotAllowedException($allowedMethods);
        }

        throw new NotFoundException();
    }

    /** @return list<array{methods: list<string>, uri: string}> */
    public function routes(): array
    {
        return array_map(
            static fn (array $route): array => [
                'methods' => $route['methods'],
                'uri' => $route['uri'],
            ],
            $this->routes
        );
    }

    /**
     * @param list<class-string<MiddlewareInterface>|MiddlewareInterface|array{0: class-string<MiddlewareInterface>, 1: array<string, mixed>}> $middleware
     * @param callable(Request): Response $destination
     */
    private function runMiddleware(array $middleware, Request $request, callable $destination): Response
    {
        $pipeline = array_reduce(
            array_reverse($middleware),
            function (callable $next, string|array|MiddlewareInterface $entry): callable {
                return function (Request $request) use ($entry, $next): Response {
                    $resolved = $this->resolveMiddleware($entry);

                    return $resolved->process($request, $next);
                };
            },
            $destination
        );

        return $pipeline($request);
    }

    /**
     * @param class-string<MiddlewareInterface>|MiddlewareInterface|array{0: class-string<MiddlewareInterface>, 1: array<string, mixed>} $entry
     */
    private function resolveMiddleware(string|array|MiddlewareInterface $entry): MiddlewareInterface
    {
        if ($entry instanceof MiddlewareInterface) {
            return $entry;
        }

        if (is_string($entry)) {
            $resolved = $this->container->get($entry);
        } else {
            $class = $entry[0] ?? null;
            $parameters = $entry[1] ?? [];

            if (!is_string($class) || !is_array($parameters)) {
                throw new RuntimeException('La definición de Middleware parametrizado no es válida.');
            }

            $resolved = $this->container->make($class, $parameters);
        }

        if (!$resolved instanceof MiddlewareInterface) {
            throw new RuntimeException('El middleware debe implementar MiddlewareInterface.');
        }

        return $resolved;
    }

    /** @param callable|array{class-string, string}|string $handler */
    private function invoke(callable|array|string $handler, Request $request): Response
    {
        if (is_string($handler) && str_contains($handler, '@')) {
            [$class, $method] = explode('@', $handler, 2);
            $handler = [$class, $method];
        }

        if (is_array($handler) && is_string($handler[0])) {
            $handler = [$this->container->get($handler[0]), $handler[1]];
        }

        if (!is_callable($handler)) {
            throw new RuntimeException('El manejador configurado para la ruta no es invocable.');
        }

        $response = $handler($request);

        if (!$response instanceof Response) {
            throw new RuntimeException('Todo manejador de ruta debe devolver App\\Core\\Response.');
        }

        return $response;
    }

    private function compilePattern(string $uri): string
    {
        $pattern = '';
        $offset = 0;
        $matched = preg_match_all(
            '/\{([A-Za-z_][A-Za-z0-9_]*)\}/',
            $uri,
            $placeholders,
            PREG_OFFSET_CAPTURE
        );

        if ($matched === false) {
            throw new RuntimeException("No se pudo analizar la ruta {$uri}.");
        }

        for ($index = 0; $index < $matched; $index++) {
            [$token, $position] = $placeholders[0][$index];
            $name = $placeholders[1][$index][0];
            $literal = substr($uri, $offset, $position - $offset);

            $pattern .= preg_quote($literal, '#');
            $pattern .= '(?P<' . $name . '>[^/]+)';
            $offset = $position + strlen($token);
        }

        $pattern .= preg_quote(substr($uri, $offset), '#');

        return '#^' . $pattern . '$#u';
    }

    private function normalizeUri(string $uri): string
    {
        $normalized = preg_replace('#/+#', '/', '/' . ltrim($uri, '/')) ?: '/';

        return $normalized !== '/' ? rtrim($normalized, '/') : '/';
    }
}
