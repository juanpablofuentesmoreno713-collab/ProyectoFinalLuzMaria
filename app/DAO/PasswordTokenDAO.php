<?php

declare(strict_types=1);

namespace App\DAO;

use DateTimeImmutable;
use PDO;

final class PasswordTokenDAO extends AbstractDAO
{
    /**
     * @return array{email_count: int, ip_count: int, latest_at: string|null}
     */
    public function requestSummary(
        string $emailHash,
        string $ip,
        string $type,
        DateTimeImmutable $cutoff
    ): array {
        $statement = $this->pdo()->prepare(
            'SELECT
                SUM(CASE WHEN email_hash = :email_hash THEN 1 ELSE 0 END) AS email_count,
                SUM(CASE WHEN ip = :ip THEN 1 ELSE 0 END) AS ip_count,
                MAX(created_at) AS latest_at
             FROM solicitudes_password
             WHERE tipo = :tipo
               AND created_at >= :cutoff
               AND (email_hash = :email_hash_again OR ip = :ip_again)'
        );
        $statement->execute([
            'email_hash' => $emailHash,
            'email_hash_again' => $emailHash,
            'ip' => $ip,
            'ip_again' => $ip,
            'tipo' => $type,
            'cutoff' => $cutoff->format('Y-m-d H:i:s'),
        ]);
        $row = $statement->fetch();

        return [
            'email_count' => (int) ($row['email_count'] ?? 0),
            'ip_count' => (int) ($row['ip_count'] ?? 0),
            'latest_at' => isset($row['latest_at']) && is_string($row['latest_at']) ? $row['latest_at'] : null,
        ];
    }

    public function recordRequest(
        string $emailHash,
        string $ip,
        string $type,
        ?int $userId,
        string $userAgent
    ): void {
        $statement = $this->pdo()->prepare(
            'INSERT INTO solicitudes_password (
                usuario_id, email_hash, ip, tipo, user_agent, created_at
             ) VALUES (
                :usuario_id, :email_hash, :ip, :tipo, :user_agent, NOW()
             )'
        );
        $statement->bindValue(':usuario_id', $userId, $userId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue(':email_hash', $emailHash);
        $statement->bindValue(':ip', $ip);
        $statement->bindValue(':tipo', $type);
        $statement->bindValue(':user_agent', substr($userAgent, 0, 500));
        $statement->execute();
    }

    public function revokeActiveForUser(int $userId, string $type, PDO $pdo): void
    {
        $statement = $pdo->prepare(
            'UPDATE recuperaciones_password
             SET revocado_at = NOW(), updated_at = NOW()
             WHERE usuario_id = :usuario_id
               AND tipo = :tipo
               AND usado_at IS NULL
               AND revocado_at IS NULL'
        );
        $statement->execute(['usuario_id' => $userId, 'tipo' => $type]);
    }

    /**
     * Invalida cualquier enlace pendiente cuando cambia un dato de seguridad
     * de la cuenta, por ejemplo contraseña, correo o estado.
     */
    public function revokeAllActiveForUser(int $userId, PDO $pdo): void
    {
        $statement = $pdo->prepare(
            'UPDATE recuperaciones_password
             SET revocado_at = NOW(), updated_at = NOW()
             WHERE usuario_id = :usuario_id
               AND usado_at IS NULL
               AND revocado_at IS NULL'
        );
        $statement->bindValue(':usuario_id', $userId, PDO::PARAM_INT);
        $statement->execute();
    }

    public function create(
        int $userId,
        string $type,
        string $tokenHash,
        ?string $pendingPasswordHash,
        DateTimeImmutable $expiresAt,
        string $ip,
        string $userAgent,
        PDO $pdo
    ): int {
        $statement = $pdo->prepare(
            'INSERT INTO recuperaciones_password (
                usuario_id, tipo, token_hash, password_hash_pendiente,
                solicitado_ip, user_agent, expira_at, created_at, updated_at
             ) VALUES (
                :usuario_id, :tipo, :token_hash, :password_hash_pendiente,
                :solicitado_ip, :user_agent, :expira_at, NOW(), NOW()
             )'
        );
        $statement->bindValue(':usuario_id', $userId, PDO::PARAM_INT);
        $statement->bindValue(':tipo', $type);
        $statement->bindValue(':token_hash', $tokenHash);
        $statement->bindValue(
            ':password_hash_pendiente',
            $pendingPasswordHash,
            $pendingPasswordHash === null ? PDO::PARAM_NULL : PDO::PARAM_STR
        );
        $statement->bindValue(':solicitado_ip', $ip);
        $statement->bindValue(':user_agent', substr($userAgent, 0, 500));
        $statement->bindValue(':expira_at', $expiresAt->format('Y-m-d H:i:s'));
        $statement->execute();

        return (int) $pdo->lastInsertId();
    }

    /** @return array<string, mixed>|null */
    public function findActiveByHash(string $tokenHash, string $type): ?array
    {
        $statement = $this->pdo()->prepare(
            'SELECT rp.id, rp.usuario_id, rp.tipo, rp.token_hash,
                    rp.password_hash_pendiente, rp.expira_at, rp.usado_at,
                    rp.revocado_at, rp.created_at,
                    u.nombre, u.email, u.password_hash, u.activo, u.session_version
             FROM recuperaciones_password rp
             INNER JOIN usuarios u ON u.id = rp.usuario_id
             WHERE rp.token_hash = :token_hash
               AND rp.tipo = :tipo
               AND rp.usado_at IS NULL
               AND rp.revocado_at IS NULL
               AND rp.expira_at > NOW()
             LIMIT 1'
        );
        $statement->execute(['token_hash' => $tokenHash, 'tipo' => $type]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string, mixed>|null */
    public function findForUpdate(string $tokenHash, string $type, PDO $pdo): ?array
    {
        $statement = $pdo->prepare(
            'SELECT id, usuario_id, tipo, token_hash, password_hash_pendiente,
                    expira_at, usado_at, revocado_at, created_at
             FROM recuperaciones_password
             WHERE token_hash = :token_hash AND tipo = :tipo
             LIMIT 1
             FOR UPDATE'
        );
        $statement->execute(['token_hash' => $tokenHash, 'tipo' => $type]);
        $row = $statement->fetch();

        return is_array($row) ? $row : null;
    }

    public function markUsed(int $id, PDO $pdo): void
    {
        $statement = $pdo->prepare(
            'UPDATE recuperaciones_password
             SET usado_at = NOW(), updated_at = NOW()
             WHERE id = :id AND usado_at IS NULL AND revocado_at IS NULL'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
    }

    public function revokeByHash(string $tokenHash): void
    {
        $statement = $this->pdo()->prepare(
            'UPDATE recuperaciones_password
             SET revocado_at = NOW(), updated_at = NOW()
             WHERE token_hash = :token_hash AND usado_at IS NULL AND revocado_at IS NULL'
        );
        $statement->execute(['token_hash' => $tokenHash]);
    }

    public function revokeOtherTokens(int $userId, int $exceptId, PDO $pdo): void
    {
        $statement = $pdo->prepare(
            'UPDATE recuperaciones_password
             SET revocado_at = NOW(), updated_at = NOW()
             WHERE usuario_id = :usuario_id
               AND id <> :except_id
               AND usado_at IS NULL
               AND revocado_at IS NULL'
        );
        $statement->bindValue(':usuario_id', $userId, PDO::PARAM_INT);
        $statement->bindValue(':except_id', $exceptId, PDO::PARAM_INT);
        $statement->execute();
    }

    public function cleanup(DateTimeImmutable $cutoff): int
    {
        $pdo = $this->pdo();
        $deleted = 0;
        $tokenDelete = $pdo->prepare(
            'DELETE FROM recuperaciones_password
             WHERE created_at < :cutoff
               AND (usado_at IS NOT NULL OR revocado_at IS NOT NULL OR expira_at < :cutoff)'
        );
        $tokenDelete->execute(['cutoff' => $cutoff->format('Y-m-d H:i:s')]);
        $deleted += $tokenDelete->rowCount();

        $requestDelete = $pdo->prepare('DELETE FROM solicitudes_password WHERE created_at < :cutoff');
        $requestDelete->execute(['cutoff' => $cutoff->format('Y-m-d H:i:s')]);
        $deleted += $requestDelete->rowCount();

        return $deleted;
    }
}
