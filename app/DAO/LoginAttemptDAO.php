<?php

declare(strict_types=1);

namespace App\DAO;

use DateTimeImmutable;
use PDO;

final class LoginAttemptDAO extends AbstractDAO
{
    /** @return array{email_count: int, ip_count: int, latest_at: string|null} */
    public function recentFailureSummary(string $email, string $ip, DateTimeImmutable $cutoff): array
    {
        $email = substr($email, 0, 190);
        $ip = substr($ip, 0, 45);
        $statement = $this->pdo()->prepare(
            'SELECT
                SUM(CASE WHEN email = :email THEN 1 ELSE 0 END) AS email_count,
                SUM(CASE WHEN ip = :ip THEN 1 ELSE 0 END) AS ip_count,
                MAX(attempted_at) AS latest_at
             FROM intentos_login
             WHERE exitoso = 0
               AND attempted_at >= :cutoff
               AND (email = :email_match OR ip = :ip_match)'
        );
        $statement->execute([
            'email' => $email,
            'ip' => $ip,
            'cutoff' => $cutoff->format('Y-m-d H:i:s'),
            'email_match' => $email,
            'ip_match' => $ip,
        ]);
        $row = $statement->fetch();

        return [
            'email_count' => (int) ($row['email_count'] ?? 0),
            'ip_count' => (int) ($row['ip_count'] ?? 0),
            'latest_at' => isset($row['latest_at']) && $row['latest_at'] !== null
                ? (string) $row['latest_at']
                : null,
        ];
    }

    public function record(string $email, string $ip, string $userAgent, bool $success): void
    {
        $email = substr($email, 0, 190);
        $ip = substr($ip, 0, 45);
        $statement = $this->pdo()->prepare(
            'INSERT INTO intentos_login (email, ip, exitoso, user_agent)
             VALUES (:email, :ip, :exitoso, :user_agent)'
        );
        $statement->execute([
            'email' => $email,
            'ip' => $ip,
            'exitoso' => $success ? 1 : 0,
            'user_agent' => substr($userAgent, 0, 500),
        ]);
    }

    public function clearFailuresForEmail(string $email): void
    {
        $email = substr($email, 0, 190);
        $statement = $this->pdo()->prepare(
            'DELETE FROM intentos_login
             WHERE exitoso = 0 AND email = :email'
        );
        $statement->execute(['email' => $email]);
    }

    public function deleteOlderThan(DateTimeImmutable $cutoff): int
    {
        $statement = $this->pdo()->prepare(
            'DELETE FROM intentos_login WHERE attempted_at < :cutoff'
        );
        $statement->execute(['cutoff' => $cutoff->format('Y-m-d H:i:s')]);

        return $statement->rowCount();
    }
}
