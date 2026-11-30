<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Request;
use App\DAO\AuditDAO;
use App\DTO\PaginatedResult;
use App\Helpers\Logger;
use PDO;
use Throwable;

final class AuditService
{
    private const SENSITIVE_KEYS = [
        'password', 'password_hash', 'current_password', 'new_password',
        'password_confirmation', 'password_hash_pendiente', 'token', 'raw_token', '_token', 'authorization', 'cookie',
    ];

    public function __construct(
        private readonly AuditDAO $auditDAO,
        private readonly Logger $logger
    ) {
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function record(
        ?int $userId,
        string $module,
        string $action,
        ?string $entity,
        int|string|null $entityId,
        string $description,
        array $metadata = [],
        ?Request $request = null,
        ?PDO $pdo = null,
        bool $strict = false
    ): void {
        if ($request !== null) {
            $metadata['request_id'] = (string) $request->attribute('request_id', '');
        }

        try {
            $this->auditDAO->record(
                $userId,
                $module,
                $action,
                $entity,
                $entityId,
                $description,
                $this->sanitize($metadata),
                $request?->ip(),
                $request?->userAgent(),
                $pdo
            );
        } catch (Throwable $exception) {
            $this->logger->error('No fue posible registrar un evento en la bitácora.', [
                'user_id' => $userId,
                'module' => $module,
                'action' => $action,
                'entity' => $entity,
                'entity_id' => $entityId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            if ($strict) {
                throw $exception;
            }
        }
    }

    /** @param array<string, mixed> $filters */
    public function paginate(array $filters, int $page, int $perPage): PaginatedResult
    {
        $result = $this->auditDAO->paginate($filters, $page, $perPage);

        return new PaginatedResult($result['items'], $result['total'], $page, $perPage);
    }

    /** @return list<string> */
    public function modules(): array
    {
        return $this->auditDAO->modules();
    }

    /** @return list<string> */
    public function actions(): array
    {
        return $this->auditDAO->actions();
    }

    private function sanitize(mixed $value, ?string $key = null): mixed
    {
        if ($key !== null && in_array(strtolower($key), self::SENSITIVE_KEYS, true)) {
            return '[REDACTED]';
        }

        if (!is_array($value)) {
            return $value;
        }

        $sanitized = [];

        foreach ($value as $itemKey => $itemValue) {
            $sanitized[$itemKey] = $this->sanitize($itemValue, (string) $itemKey);
        }

        return $sanitized;
    }
}
