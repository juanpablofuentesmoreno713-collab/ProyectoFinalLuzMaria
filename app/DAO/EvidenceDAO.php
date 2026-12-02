<?php

declare(strict_types=1);

namespace App\DAO;

use PDO;
use PDOStatement;

final class EvidenceDAO extends AbstractDAO
{
    /**
     * @param array<string, mixed> $filters
     * @return array{items:list<array<string,mixed>>,total:int}
     */
    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $parameters] = $this->buildFilters($filters);
        $count = $this->pdo()->prepare(
            'SELECT COUNT(*)
             FROM evidencias e
             INNER JOIN movimientos m ON m.id = e.movimiento_id
             INNER JOIN usuarios u ON u.id = e.usuario_id
             ' . $where
        );
        $this->bind($count, $parameters);
        $count->execute();
        $total = (int) $count->fetchColumn();
        $offset = max(0, ($page - 1) * $perPage);
        $statement = $this->pdo()->prepare(
            'SELECT e.id, e.movimiento_id, e.usuario_id, e.nombre_original,
                    e.nombre_remoto, e.ruta_remota, e.mime_type, e.tamano_bytes,
                    e.checksum_sha256, e.descripcion, e.storage_driver, e.estado,
                    e.eliminado_por, e.eliminado_at, e.ruta_papelera,
                    e.created_at, e.updated_at,
                    m.folio, m.tipo AS movimiento_tipo, m.estado AS movimiento_estado,
                    m.fecha_movimiento,
                    u.nombre AS usuario_nombre,
                    ud.nombre AS eliminado_por_nombre
             FROM evidencias e
             INNER JOIN movimientos m ON m.id = e.movimiento_id
             INNER JOIN usuarios u ON u.id = e.usuario_id
             LEFT JOIN usuarios ud ON ud.id = e.eliminado_por
             ' . $where . '
             ORDER BY e.created_at DESC, e.id DESC
             LIMIT :limit OFFSET :offset'
        );
        $this->bind($statement, $parameters);
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => array_map([$this, 'mapRow'], $statement->fetchAll()),
            'total' => $total,
        ];
    }

    /** @return array<string,mixed>|null */
    public function findById(int $id, bool $includeDeleted = false, ?PDO $pdo = null): ?array
    {
        $pdo ??= $this->pdo();
        $sql =
            'SELECT e.id, e.movimiento_id, e.usuario_id, e.nombre_original,
                    e.nombre_remoto, e.ruta_remota, e.mime_type, e.tamano_bytes,
                    e.checksum_sha256, e.descripcion, e.storage_driver, e.estado,
                    e.eliminado_por, e.eliminado_at, e.ruta_papelera,
                    e.created_at, e.updated_at,
                    m.folio, m.tipo AS movimiento_tipo, m.estado AS movimiento_estado,
                    m.fecha_movimiento,
                    u.nombre AS usuario_nombre,
                    ud.nombre AS eliminado_por_nombre
             FROM evidencias e
             INNER JOIN movimientos m ON m.id = e.movimiento_id
             INNER JOIN usuarios u ON u.id = e.usuario_id
             LEFT JOIN usuarios ud ON ud.id = e.eliminado_por
             WHERE e.id = :id';

        if (!$includeDeleted) {
            $sql .= " AND e.estado = 'ACTIVA'";
        }

        $sql .= ' LIMIT 1';
        $statement = $pdo->prepare($sql);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();

        return is_array($row) ? $this->mapRow($row) : null;
    }

    /** @return array<string,mixed>|null */
    public function findByIdForUpdate(int $id, PDO $pdo): ?array
    {
        $statement = $pdo->prepare(
            'SELECT id, movimiento_id, usuario_id, nombre_original, nombre_remoto,
                    ruta_remota, mime_type, tamano_bytes, checksum_sha256,
                    descripcion, storage_driver, estado, eliminado_por,
                    eliminado_at, ruta_papelera, created_at, updated_at
             FROM evidencias
             WHERE id = :id
             FOR UPDATE'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch();

        return is_array($row) ? $this->mapLocked($row) : null;
    }

    public function activeCountForMovement(int $movementId, ?PDO $pdo = null): int
    {
        $pdo ??= $this->pdo();
        $statement = $pdo->prepare(
            "SELECT COUNT(*) FROM evidencias WHERE movimiento_id = :movement_id AND estado = 'ACTIVA'"
        );
        $statement->bindValue(':movement_id', $movementId, PDO::PARAM_INT);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function activeChecksumExists(
        int $movementId,
        string $checksum,
        ?PDO $pdo = null
    ): bool {
        $pdo ??= $this->pdo();
        $statement = $pdo->prepare(
            "SELECT 1
             FROM evidencias
             WHERE movimiento_id = :movement_id
               AND checksum_sha256 = :checksum
               AND estado = 'ACTIVA'
             LIMIT 1"
        );
        $statement->bindValue(':movement_id', $movementId, PDO::PARAM_INT);
        $statement->bindValue(':checksum', $checksum);
        $statement->execute();

        return $statement->fetchColumn() !== false;
    }

    /** @param array<string,mixed> $data */
    public function create(array $data, PDO $pdo): int
    {
        $statement = $pdo->prepare(
            "INSERT INTO evidencias (
                movimiento_id, usuario_id, nombre_original, nombre_remoto,
                ruta_remota, mime_type, tamano_bytes, checksum_sha256,
                descripcion, storage_driver, estado
             ) VALUES (
                :movimiento_id, :usuario_id, :nombre_original, :nombre_remoto,
                :ruta_remota, :mime_type, :tamano_bytes, :checksum_sha256,
                :descripcion, :storage_driver, 'ACTIVA'
             )"
        );
        $statement->bindValue(':movimiento_id', (int) $data['movimiento_id'], PDO::PARAM_INT);
        $statement->bindValue(':usuario_id', (int) $data['usuario_id'], PDO::PARAM_INT);
        $statement->bindValue(':nombre_original', (string) $data['nombre_original']);
        $statement->bindValue(':nombre_remoto', (string) $data['nombre_remoto']);
        $statement->bindValue(':ruta_remota', (string) $data['ruta_remota']);
        $statement->bindValue(':mime_type', (string) $data['mime_type']);
        $statement->bindValue(':tamano_bytes', (int) $data['tamano_bytes'], PDO::PARAM_INT);
        $statement->bindValue(':checksum_sha256', (string) $data['checksum_sha256']);
        $this->bindNullableString($statement, ':descripcion', $data['descripcion'] ?? null);
        $statement->bindValue(':storage_driver', (string) $data['storage_driver']);
        $statement->execute();

        return (int) $pdo->lastInsertId();
    }

    public function markDeleted(int $id, int $actorId, string $trashPath, PDO $pdo): void
    {
        $statement = $pdo->prepare(
            "UPDATE evidencias
             SET estado = 'ELIMINADA',
                 eliminado_por = :actor_id,
                 eliminado_at = NOW(),
                 ruta_papelera = :trash_path
             WHERE id = :id AND estado = 'ACTIVA'"
        );
        $statement->bindValue(':actor_id', $actorId, PDO::PARAM_INT);
        $statement->bindValue(':trash_path', $trashPath);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        if ($statement->rowCount() !== 1) {
            throw new \RuntimeException('La evidencia no pudo marcarse como eliminada.');
        }
    }

    /** @return array<string,mixed>|null */
    public function findActiveByRemotePath(string $path, ?PDO $pdo = null): ?array
    {
        $pdo ??= $this->pdo();
        $statement = $pdo->prepare(
            "SELECT id, movimiento_id, nombre_original, ruta_remota
             FROM evidencias
             WHERE ruta_remota = :path AND estado = 'ACTIVA'
             LIMIT 1"
        );
        $statement->bindValue(':path', $path);
        $statement->execute();
        $row = $statement->fetch();

        if (!is_array($row)) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'movimiento_id' => (int) $row['movimiento_id'],
            'nombre_original' => (string) $row['nombre_original'],
            'ruta_remota' => (string) $row['ruta_remota'],
        ];
    }

    /** @return list<array<string,mixed>> */
    public function movementOptions(string $query = '', int $limit = 100): array
    {
        $query = trim($query);
        $sql =
            "SELECT m.id, m.folio, m.tipo, m.estado, m.fecha_movimiento,
                    COUNT(CASE WHEN e.estado = 'ACTIVA' THEN 1 END) AS evidencias_count
             FROM movimientos m
             LEFT JOIN evidencias e ON e.movimiento_id = m.id";
        $parameters = [];

        if ($query !== '') {
            $sql .= ' WHERE m.folio LIKE :query OR m.motivo LIKE :query';
            $parameters['query'] = '%' . $query . '%';
        }

        $sql .= ' GROUP BY m.id, m.folio, m.tipo, m.estado, m.fecha_movimiento
                  ORDER BY m.fecha_movimiento DESC, m.id DESC
                  LIMIT :limit';
        $statement = $this->pdo()->prepare($sql);
        $this->bind($statement, $parameters);
        $statement->bindValue(':limit', max(1, min(250, $limit)), PDO::PARAM_INT);
        $statement->execute();

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'folio' => (string) $row['folio'],
            'tipo' => (string) $row['tipo'],
            'estado' => (string) $row['estado'],
            'fecha_movimiento' => (string) $row['fecha_movimiento'],
            'evidencias_count' => (int) $row['evidencias_count'],
        ], $statement->fetchAll());
    }

    /** @param array<string,mixed> $filters @return array{0:string,1:array<string,string|int>} */
    private function buildFilters(array $filters): array
    {
        $conditions = ['1 = 1'];
        $parameters = [];
        $status = strtoupper(trim((string) ($filters['status'] ?? 'ACTIVA')));

        if (in_array($status, ['ACTIVA', 'ELIMINADA'], true)) {
            $conditions[] = 'e.estado = :status';
            $parameters['status'] = $status;
        }

        $movementId = (int) ($filters['movement_id'] ?? 0);

        if ($movementId > 0) {
            $conditions[] = 'e.movimiento_id = :movement_id';
            $parameters['movement_id'] = $movementId;
        }

        $query = trim((string) ($filters['q'] ?? ''));

        if ($query !== '') {
            $conditions[] = '(e.nombre_original LIKE :query
                OR e.descripcion LIKE :query
                OR e.checksum_sha256 LIKE :query
                OR m.folio LIKE :query
                OR u.nombre LIKE :query)';
            $parameters['query'] = '%' . $query . '%';
        }

        $dateFrom = trim((string) ($filters['date_from'] ?? ''));

        if ($dateFrom !== '') {
            $conditions[] = 'e.created_at >= :date_from';
            $parameters['date_from'] = $dateFrom . ' 00:00:00';
        }

        $dateTo = trim((string) ($filters['date_to'] ?? ''));

        if ($dateTo !== '') {
            $conditions[] = 'e.created_at < DATE_ADD(:date_to, INTERVAL 1 DAY)';
            $parameters['date_to'] = $dateTo;
        }

        return ['WHERE ' . implode(' AND ', $conditions), $parameters];
    }

    /** @param array<string,mixed> $row @return array<string,mixed> */
    private function mapRow(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'movimiento_id' => (int) $row['movimiento_id'],
            'nombre_original' => (string) $row['nombre_original'],
            'nombre_remoto' => (string) $row['nombre_remoto'],
            'ruta_remota' => (string) $row['ruta_remota'],
            'mime_type' => (string) $row['mime_type'],
            'tamano_bytes' => (int) $row['tamano_bytes'],
            'checksum_sha256' => $row['checksum_sha256'] !== null ? (string) $row['checksum_sha256'] : null,
            'descripcion' => $row['descripcion'] !== null ? (string) $row['descripcion'] : null,
            'storage_driver' => (string) $row['storage_driver'],
            'estado' => (string) $row['estado'],
            'created_at' => (string) $row['created_at'],
            'updated_at' => (string) $row['updated_at'],
            'eliminado_at' => $row['eliminado_at'] !== null ? (string) $row['eliminado_at'] : null,
            'ruta_papelera' => $row['ruta_papelera'] !== null ? (string) $row['ruta_papelera'] : null,
            'movimiento' => [
                'id' => (int) $row['movimiento_id'],
                'folio' => (string) $row['folio'],
                'tipo' => (string) $row['movimiento_tipo'],
                'estado' => (string) $row['movimiento_estado'],
                'fecha_movimiento' => (string) $row['fecha_movimiento'],
            ],
            'usuario' => [
                'id' => (int) $row['usuario_id'],
                'nombre' => (string) $row['usuario_nombre'],
            ],
            'eliminado_por' => $row['eliminado_por'] !== null ? [
                'id' => (int) $row['eliminado_por'],
                'nombre' => (string) ($row['eliminado_por_nombre'] ?? ''),
            ] : null,
        ];
    }

    /** @param array<string,mixed> $row @return array<string,mixed> */
    private function mapLocked(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'movimiento_id' => (int) $row['movimiento_id'],
            'usuario_id' => (int) $row['usuario_id'],
            'nombre_original' => (string) $row['nombre_original'],
            'nombre_remoto' => (string) $row['nombre_remoto'],
            'ruta_remota' => (string) $row['ruta_remota'],
            'mime_type' => (string) $row['mime_type'],
            'tamano_bytes' => (int) $row['tamano_bytes'],
            'checksum_sha256' => $row['checksum_sha256'] !== null ? (string) $row['checksum_sha256'] : null,
            'descripcion' => $row['descripcion'] !== null ? (string) $row['descripcion'] : null,
            'storage_driver' => (string) $row['storage_driver'],
            'estado' => (string) $row['estado'],
            'eliminado_por' => $row['eliminado_por'] !== null ? (int) $row['eliminado_por'] : null,
            'eliminado_at' => $row['eliminado_at'] !== null ? (string) $row['eliminado_at'] : null,
            'ruta_papelera' => $row['ruta_papelera'] !== null ? (string) $row['ruta_papelera'] : null,
            'created_at' => (string) $row['created_at'],
            'updated_at' => (string) $row['updated_at'],
        ];
    }

    /** @param array<string,string|int> $parameters */
    private function bind(PDOStatement $statement, array $parameters): void
    {
        foreach ($parameters as $name => $value) {
            $statement->bindValue(':' . $name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
    }

    private function bindNullableString(PDOStatement $statement, string $name, mixed $value): void
    {
        $statement->bindValue($name, $value, $value === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
    }
}
