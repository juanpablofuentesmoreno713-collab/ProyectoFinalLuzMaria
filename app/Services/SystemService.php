<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\DAO\SystemDAO;
use App\Helpers\Logger;
use Throwable;

/**
 * Servicio de negocio para diagnóstico de la instalación.
 */
final class SystemService
{
    public function __construct(
        private readonly SystemDAO $systemDAO,
        private readonly Config $config,
        private readonly Logger $logger
    ) {
    }

    /** @return array<string, mixed> */
    public function health(): array
    {
        $result = [
            'application' => [
                'name' => (string) $this->config->get('app.name', 'SIGIMO'),
                'environment' => (string) $this->config->get('app.environment', 'local'),
                'version' => (string) $this->config->get('app.version', '0.4.0'),
                'php' => PHP_VERSION,
                'status' => 'operational',
            ],
            'database' => [
                'status' => 'unavailable',
                'required' => (bool) $this->config->get('database.health_required', true),
            ],
            'timestamp' => (new \DateTimeImmutable())->format(DATE_ATOM),
        ];

        try {
            $diagnostic = $this->systemDAO->diagnostic();
            $result['database'] = [
                'status' => 'connected',
                'required' => (bool) $this->config->get('database.health_required', true),
            ];

            if ((bool) $this->config->get('app.debug', false)) {
                $result['database'] += [
                    'name' => $diagnostic['database'],
                    'server_version' => $diagnostic['server_version'],
                    'server_time' => $diagnostic['current_time'],
                ];
            }
        } catch (Throwable $exception) {
            $this->logger->warning('La aplicación respondió, pero la base de datos no está disponible.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
        }

        return $result;
    }

    /** @param array<string, mixed> $health */
    public function isHealthy(array $health): bool
    {
        $database = $health['database'] ?? [];
        $required = (bool) ($database['required'] ?? true);

        return !$required || ($database['status'] ?? '') === 'connected';
    }
}
