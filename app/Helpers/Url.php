<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Core\Config;

final class Url
{
    public function __construct(private readonly Config $config)
    {
    }

    public function to(string $path = '/'): string
    {
        $basePath = rtrim((string) $this->config->get('app.base_path', ''), '/');
        $path = '/' . ltrim($path, '/');

        return ($basePath === '' ? '' : $basePath) . ($path === '/' ? '/' : $path);
    }

    public function isSafeInternal(string $url): bool
    {
        if ($url === '' || !str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return false;
        }

        $parts = parse_url($url);

        return is_array($parts)
            && !isset($parts['scheme'])
            && !isset($parts['host'])
            && !str_contains($url, "\r")
            && !str_contains($url, "\n");
    }
}
