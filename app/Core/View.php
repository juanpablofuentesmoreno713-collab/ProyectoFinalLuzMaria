<?php

declare(strict_types=1);

namespace App\Core;

use App\Security\CsrfTokenManager;
use App\Services\PreferenceService;
use RuntimeException;

/**
 * Renderizador de vistas PHP con layout opcional y datos compartidos seguros.
 */
final class View
{
    public function __construct(
        private readonly Config $config,
        private readonly string $viewsPath,
        private readonly SessionManager $session,
        private readonly CsrfTokenManager $csrf,
        private readonly ?PreferenceService $preferenceService = null
    ) {
    }

    /** @param array<string, mixed> $data */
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
        $queryUrl = static function (string $path, array $query = []) use ($url): string {
            $filtered = array_filter(
                $query,
                static fn (mixed $value): bool => $value !== null && $value !== '' && $value !== 'all'
            );
            $encoded = http_build_query($filtered);

            return $url($path) . ($encoded !== '' ? '?' . $encoded : '');
        };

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
        $this->session->start();
        $currentUser = $this->session->user();
        $permissions = is_array($currentUser['permissions'] ?? null)
            ? $currentUser['permissions']
            : [];
        $validationErrors = $this->session->pull('_validation_errors', []);
        $oldInput = $this->session->pull('_old_input', []);

        if (!is_array($validationErrors)) {
            $validationErrors = [];
        }

        if (!is_array($oldInput)) {
            $oldInput = [];
        }

        $preferences = $this->preferenceService?->currentFromGlobals() ?? [
            'theme' => 'auto',
            'per_page' => 15,
            'density' => 'comfortable',
            'last_warehouse_id' => null,
        ];

        return [
            'appName' => (string) $this->config->get('app.name', 'SIGIMO'),
            'appVersion' => (string) $this->config->get('app.version', '0.7.0'),
            'appEnvironment' => (string) $this->config->get('app.environment', 'local'),
            'currentYear' => (int) date('Y'),
            'currentUser' => $currentUser,
            'isAuthenticated' => $currentUser !== null,
            'can' => static fn (string $permission): bool => in_array($permission, $permissions, true),
            'csrfToken' => $this->csrf->token(),
            'preferences' => $preferences,
            'flashMessages' => $this->session->consumeMessages(),
            'validationErrors' => $validationErrors,
            'oldInput' => $oldInput,
            'old' => static fn (string $key, mixed $default = null): mixed => $oldInput[$key] ?? $default,
            'firstError' => static function (string $key) use ($validationErrors): ?string {
                $value = $validationErrors[$key] ?? null;

                if (is_string($value)) {
                    return $value;
                }

                return is_array($value) && isset($value[0]) ? (string) $value[0] : null;
            },
        ];
    }
}
