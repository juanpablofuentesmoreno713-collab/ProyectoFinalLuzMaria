<?php

declare(strict_types=1);

namespace App\DAO;

/**
 * DAO de diagnóstico. Demuestra consultas preparadas y acceso encapsulado.
 */
final class SystemDAO extends AbstractDAO
{
    /** @return array{database: string|null, server_version: string, current_time: string} */
    public function diagnostic(): array
    {
        $statement = $this->pdo()->prepare(
            'SELECT DATABASE() AS database_name, VERSION() AS server_version, NOW() AS current_time'
        );
        $statement->execute();
        $row = $statement->fetch();

        return [
            'database' => $row['database_name'] ?? null,
            'server_version' => (string) ($row['server_version'] ?? 'desconocida'),
            'current_time' => (string) ($row['current_time'] ?? ''),
        ];
    }
}
