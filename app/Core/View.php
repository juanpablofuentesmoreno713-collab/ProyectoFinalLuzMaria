<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Renderizador de vistas PHP con layout opcional.
 */
final class View
{
    public function __construct(
        private readonly Config $config,
        private readonly string $viewsPath
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $view, array $data = [], ?string $layout = 'layouts/main'): string
    {
        $viewFile = $this->resolve($view);
        $shared = $this->sharedData();
        $data = array_replace($shared, $data);

        $content = $this->evaluate($viewFile, $data);

        if ($layout === null) {
            return $content;
        }

        $layoutFile = $this->resolve($layout);

        return $this->evaluate($layoutFile, [...$data, 'content' => $content]);
    }

    private function resolve(string $view): string
    {
        if (str_contains($view, '..')) {
            throw new RuntimeException('Nombre de vista no permitido.');
        }

        $relative = str_replace(['.', '\\'], '/', trim($view, '/')) . '.php';
        $file = rtrim($this->viewsPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $relative;

        if (!is_file($file)) {
            throw new RuntimeException("No existe la vista {$view}.");
        }

        return $file;
    }

    /** @param array<string, mixed> $data */
    private function evaluate(string $file, array $data): string
    {
        $e = static fn (mixed $value): string => htmlspecialchars(
            (string) $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        $basePath = rtrim((string) $this->config->get('app.base_path', ''), '/');
        $url = static function (string $path = '') use ($basePath): string {
            $path = '/' . ltrim($path, '/');

            return ($basePath === '' ? '' : $basePath) . ($path === '/' ? '/' : $path);
        };
        $asset = static fn (string $path): string => $url('/assets/' . ltrim($path, '/'));

        extract($data, EXTR_SKIP);

        ob_start();

        try {
            require $file;

            return (string) ob_get_clean();
        } catch (\Throwable $exception) {
            ob_end_clean();
            throw $exception;
        }
    }

    /** @return array<string, mixed> */
    private function sharedData(): array
    {
        return [
            'appName' => (string) $this->config->get('app.name', 'SIGIMO'),
            'appEnvironment' => (string) $this->config->get('app.environment', 'local'),
            'currentYear' => (int) date('Y'),
        ];
    }
}
