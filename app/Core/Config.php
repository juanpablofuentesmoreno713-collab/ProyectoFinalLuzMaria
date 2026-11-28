<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Repositorio de configuración cargado desde /config.
 */
final class Config
{
    /** @var array<string, mixed> */
    private array $items = [];

    public function __construct(string $configPath)
    {
        if (!is_dir($configPath)) {
            throw new RuntimeException("No existe el directorio de configuración: {$configPath}");
        }

        $files = glob(rtrim($configPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '*.php') ?: [];
        sort($files);

        foreach ($files as $file) {
            $name = pathinfo($file, PATHINFO_FILENAME);
            $configuration = require $file;

            if (!is_array($configuration)) {
                throw new RuntimeException("El archivo {$file} debe devolver un arreglo.");
            }

            $this->items[$name] = $configuration;
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if ($key === '') {
            return $this->items;
        }

        $segments = explode('.', $key);
        $value = $this->items;

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }

    public function has(string $key): bool
    {
        $sentinel = new \stdClass();

        return $this->get($key, $sentinel) !== $sentinel;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->items;
    }
}
