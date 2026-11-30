<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\ValidationException;
use App\Helpers\CookieHelper;
use JsonException;

final class PreferenceService
{
    private const DEFAULTS = [
        'theme' => 'auto',
        'per_page' => 15,
        'density' => 'comfortable',
        'last_warehouse_id' => null,
    ];

    public function __construct(
        private readonly CookieHelper $cookies,
        private readonly Config $config
    ) {
    }

    /** @return array{theme: string, per_page: int, density: string, last_warehouse_id: int|null} */
    public function current(Request $request): array
    {
        return $this->decode($this->cookies->read($this->cookieName(), $request->cookies()));
    }

    /** @return array{theme: string, per_page: int, density: string, last_warehouse_id: int|null} */
    public function currentFromGlobals(): array
    {
        return $this->decode($this->cookies->readGlobal($this->cookieName()));
    }

    /**
     * @param array<string, mixed> $input
     * @return array{theme: string, per_page: int, density: string, last_warehouse_id: int|null}
     */
    public function validate(array $input, ?array $base = null): array
    {
        $preferences = array_replace(self::DEFAULTS, is_array($base) ? $base : []);
        $errors = [];

        if (array_key_exists('theme', $input)) {
            $theme = strtolower(trim((string) $input['theme']));

            if (!in_array($theme, ['auto', 'light', 'dark'], true)) {
                $errors['theme'][] = 'El tema debe ser automático, claro u oscuro.';
            } else {
                $preferences['theme'] = $theme;
            }
        }

        if (array_key_exists('per_page', $input)) {
            $perPage = filter_var($input['per_page'], FILTER_VALIDATE_INT);

            if (!is_int($perPage) || !in_array($perPage, [10, 15, 25, 50, 100], true)) {
                $errors['per_page'][] = 'La cantidad por página no está permitida.';
            } else {
                $preferences['per_page'] = $perPage;
            }
        }

        if (array_key_exists('density', $input)) {
            $density = strtolower(trim((string) $input['density']));

            if (!in_array($density, ['comfortable', 'compact'], true)) {
                $errors['density'][] = 'La densidad debe ser cómoda o compacta.';
            } else {
                $preferences['density'] = $density;
            }
        }

        if (array_key_exists('last_warehouse_id', $input)) {
            $raw = $input['last_warehouse_id'];

            if ($raw === null || $raw === '') {
                $preferences['last_warehouse_id'] = null;
            } else {
                $warehouseId = filter_var($raw, FILTER_VALIDATE_INT);

                if (!is_int($warehouseId) || $warehouseId < 1) {
                    $errors['last_warehouse_id'][] = 'El último almacén seleccionado no es válido.';
                } else {
                    $preferences['last_warehouse_id'] = $warehouseId;
                }
            }
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        /** @var array{theme: string, per_page: int, density: string, last_warehouse_id: int|null} $preferences */
        return $preferences;
    }

    /** @param array<string, mixed> $preferences */
    public function attach(Response $response, array $preferences): Response
    {
        try {
            $json = json_encode($preferences, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (JsonException $exception) {
            throw new ValidationException(['preferences' => ['No fue posible serializar las preferencias.']]);
        }

        $days = max(1, (int) $this->config->get('cookies.preference_days', 365));
        $header = $this->cookies->update(
            $this->cookieName(),
            $json,
            time() + ($days * 86400),
            [
                'http_only' => true,
                'same_site' => (string) $this->config->get('cookies.same_site', 'Lax'),
                'secure' => (bool) $this->config->get('security.secure_cookies', false),
            ]
        );

        return $response->withHeader('Set-Cookie', $header);
    }

    public function clear(Response $response): Response
    {
        return $response->withHeader('Set-Cookie', $this->cookies->delete($this->cookieName(), [
            'http_only' => true,
            'same_site' => (string) $this->config->get('cookies.same_site', 'Lax'),
            'secure' => (bool) $this->config->get('security.secure_cookies', false),
        ]));
    }

    /** @return array{theme: string, per_page: int, density: string, last_warehouse_id: int|null} */
    public function defaults(): array
    {
        return self::DEFAULTS;
    }

    private function cookieName(): string
    {
        return (string) $this->config->get('cookies.preference_name', 'sigimo_preferences');
    }

    /** @return array{theme: string, per_page: int, density: string, last_warehouse_id: int|null} */
    private function decode(?string $json): array
    {
        if ($json === null || $json === '') {
            return self::DEFAULTS;
        }

        try {
            $decoded = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return self::DEFAULTS;
        }

        if (!is_array($decoded)) {
            return self::DEFAULTS;
        }

        try {
            return $this->validate($decoded);
        } catch (ValidationException) {
            return self::DEFAULTS;
        }
    }
}
