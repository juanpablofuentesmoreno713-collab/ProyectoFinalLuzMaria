<?php

declare(strict_types=1);

namespace App\DAO;

use JsonException;
use PDO;

final class AuditDAO extends AbstractDAO
{
    /** @param array<string, mixed> $metadata */
    public function record(
        ?int $userId,
        string $module,
        string $action,
        ?string $entity,
        int|string|null $entityId,
        string $description,
        array $metadata,
        ?string $ip,
        ?string $userAgent,
        ?PDO $pdo = null
    ): void {
        $pdo ??= $this->pdo();

        try {
            $metadataJson = $metadata === []
                ? null
                : json_encode($metadata, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (JsonException) {
            $metadataJson = json_encode(['serialization_error' => true]);
        }

        $statement = $pdo->prepare(
            'INSERT INTO bitacora (
                usuario_id, modulo, accion, entidad, entidad_id, descripcion,
                metadata_json, ip, user_agent
             ) VALUES (
                :usuario_id, :modulo, :accion, :entidad, :entidad_id, :descripcion,
                :metadata_json, :ip, :user_agent
             )'
        );
        $statement->bindValue(':usuario_id', $userId, $userId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':modulo', substr($module, 0, 80));
        $statement->bindValue(':accion', substr($action, 0, 120));
        $statement->bindValue(':entidad', $entity !== null ? substr($entity, 0, 120) : null, $entity === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':entidad_id', $entityId !== null ? substr((string) $entityId, 0, 120) : null, $entityId === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':descripcion', substr($description, 0, 500));
        $statement->bindValue(':metadata_json', $metadataJson, $metadataJson === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':ip', $ip !== null ? substr($ip, 0, 45) : null, $ip === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':user_agent', $userAgent !== null ? substr($userAgent, 0, 500) : null, $userAgent === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->execute();
    }

    /**
     * @param array{q?: string, module?: string, action?: string, user_id?: int|null, date_from?: string, date_to?: string} $filters
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $parameters] = $this->buildFilters($filters);
        $count = $this->pdo()->prepare(
            'SELECT COUNT(*)
             FROM bitacora b
             LEFT JOIN usuarios u ON u.id = b.usuario_id
             ' . $where
        );
        $this->bind($count, $parameters);
        $count->execute();
        $total = (int) $count->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);

        $statement = $this->pdo()->prepare(
            'SELECT b.id, b.usuario_id, u.nombre AS usuario_nombre, u.email AS usuario_email,
                    b.modulo, b.accion, b.entidad, b.entidad_id, b.descripcion,
                    b.metadata_json, b.ip, b.user_agent, b.created_at
             FROM bitacora b
             LEFT JOIN usuarios u ON u.id = b.usuario_id
             ' . $where . '
             ORDER BY b.created_at DESC, b.id DESC
             LIMIT :limit OFFSET :offset'
        );
        $this->bind($statement, $parameters);
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        $items = $statement->fetchAll();

        foreach ($items as &$item) {
            $item['id'] = (int) $item['id'];
            $item['usuario_id'] = $item['usuario_id'] !== null ? (int) $item['usuario_id'] : null;
            $decoded = is_string($item['metadata_json'])
                ? json_decode($item['metadata_json'], true)
                : null;
            $item['metadata'] = is_array($decoded) ? $decoded : [];
            unset($item['metadata_json']);
        }
        unset($item);

        return ['items' => $items, 'total' => $total];
    }

    /** @return list<string> */
    public function modules(): array
    {
        $statement = $this->pdo()->query('SELECT DISTINCT modulo FROM bitacora ORDER BY modulo');

        return array_values(array_map('strval', $statement->fetchAll(PDO::FETCH_COLUMN)));
    }

    /** @return list<string> */
    public function actions(): array
    {
        $statement = $this->pdo()->query('SELECT DISTINCT accion FROM bitacora ORDER BY accion');

        return array_values(array_map('strval', $statement->fetchAll(PDO::FETCH_COLUMN)));
    }

    /**
     * @param array{q?: string, module?: string, action?: string, user_id?: int|null, date_from?: string, date_to?: string} $filters
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildFilters(array $filters): array
    {
        $conditions = ['1 = 1'];
        $parameters = [];
        $q = trim((string) ($filters['q'] ?? ''));
        $module = trim((string) ($filters['module'] ?? ''));
        $action = trim((string) ($filters['action'] ?? ''));
        $userId = $filters['user_id'] ?? null;
        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        $dateTo = trim((string) ($filters['date_to'] ?? ''));

        if ($q !== '') {
            $conditions[] = '(b.descripcion LIKE :q_description OR b.entidad LIKE :q_entity OR b.entidad_id LIKE :q_entity_id OR u.nombre LIKE :q_user_name OR u.email LIKE :q_user_email)';
            $parameters['q_description'] = '%' . $q . '%';
            $parameters['q_entity'] = '%' . $q . '%';
            $parameters['q_entity_id'] = '%' . $q . '%';
            $parameters['q_user_name'] = '%' . $q . '%';
            $parameters['q_user_email'] = '%' . $q . '%';
        }

        if ($module !== '') {
            $conditions[] = 'b.modulo = :module';
            $parameters['module'] = $module;
        }

        if ($action !== '') {
            $conditions[] = 'b.accion = :action';
            $parameters['action'] = $action;
        }

        if (is_int($userId) && $userId > 0) {
            $conditions[] = 'b.usuario_id = :user_id';
            $parameters['user_id'] = $userId;
        }

        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1) {
            $conditions[] = 'b.created_at >= :date_from';
            $parameters['date_from'] = $dateFrom . ' 00:00:00';
        }

        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1) {
            $conditions[] = 'b.created_at <= :date_to';
            $parameters['date_to'] = $dateTo . ' 23:59:59';
        }

        return ['WHERE ' . implode(' AND ', $conditions), $parameters];
    }

    /** @param array<string, mixed> $parameters */
    private function bind(\PDOStatement $statement, array $parameters): void
    {
        foreach ($parameters as $name => $value) {
            $statement->bindValue(':' . $name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
    }
}
