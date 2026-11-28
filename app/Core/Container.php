<?php

declare(strict_types=1);

namespace App\Core;

use Closure;
use ReflectionClass;
use ReflectionNamedType;
use RuntimeException;

/**
 * Contenedor de dependencias pequeño con autowiring por constructor.
 */
final class Container
{
    /** @var array<string, Closure(self): mixed> */
    private array $bindings = [];

    /** @var array<string, Closure(self): mixed> */
    private array $singletons = [];

    /** @var array<string, mixed> */
    private array $instances = [];

    /** @var list<string> */
    private array $resolving = [];

    public function bind(string $id, callable $factory): void
    {
        $this->bindings[$id] = Closure::fromCallable($factory);
    }

    public function singleton(string $id, callable $factory): void
    {
        $this->singletons[$id] = Closure::fromCallable($factory);
    }

    public function instance(string $id, mixed $instance): void
    {
        $this->instances[$id] = $instance;
    }

    public function has(string $id): bool
    {
        return array_key_exists($id, $this->instances)
            || isset($this->bindings[$id])
            || isset($this->singletons[$id])
            || class_exists($id);
    }

    public function get(string $id): mixed
    {
        if (array_key_exists($id, $this->instances)) {
            return $this->instances[$id];
        }

        if (isset($this->singletons[$id])) {
            $this->instances[$id] = ($this->singletons[$id])($this);

            return $this->instances[$id];
        }

        if (isset($this->bindings[$id])) {
            return ($this->bindings[$id])($this);
        }

        return $this->autowire($id);
    }

    /**
     * Crea una instancia permitiendo valores explícitos para parámetros
     * escalares del constructor. Se utiliza para Middleware parametrizado.
     *
     * @param array<string, mixed> $parameters
     */
    public function make(string $id, array $parameters = []): mixed
    {
        if ($parameters === []) {
            return $this->get($id);
        }

        if (!class_exists($id)) {
            throw new RuntimeException("No existe una clase instanciable para {$id}.");
        }

        return $this->autowire($id, $parameters);
    }

    /** @param array<string, mixed> $parameters */
    private function autowire(string $id, array $parameters = []): object
    {
        if (!class_exists($id)) {
            throw new RuntimeException("No existe una definición para {$id}.");
        }

        if (in_array($id, $this->resolving, true)) {
            $chain = implode(' -> ', [...$this->resolving, $id]);
            throw new RuntimeException("Dependencia circular detectada: {$chain}");
        }

        $this->resolving[] = $id;

        try {
            $reflection = new ReflectionClass($id);

            if (!$reflection->isInstantiable()) {
                throw new RuntimeException("La clase {$id} no es instanciable.");
            }

            $constructor = $reflection->getConstructor();

            if ($constructor === null) {
                return $reflection->newInstance();
            }

            $arguments = [];

            foreach ($constructor->getParameters() as $parameter) {
                $name = $parameter->getName();

                if (array_key_exists($name, $parameters)) {
                    $arguments[] = $parameters[$name];
                    continue;
                }

                $type = $parameter->getType();

                if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                    $arguments[] = $this->get($type->getName());
                    continue;
                }

                if ($parameter->isDefaultValueAvailable()) {
                    $arguments[] = $parameter->getDefaultValue();
                    continue;
                }

                throw new RuntimeException(
                    sprintf(
                        'No se puede resolver el parámetro $%s de %s::__construct().',
                        $name,
                        $id
                    )
                );
            }

            return $reflection->newInstanceArgs($arguments);
        } finally {
            array_pop($this->resolving);
        }
    }
}
