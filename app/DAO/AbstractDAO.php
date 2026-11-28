<?php

declare(strict_types=1);

namespace App\DAO;

use App\Core\Database;
use PDO;

/**
 * Clase base para DAO. Las consultas concretas permanecen en clases hijas.
 */
abstract class AbstractDAO
{
    public function __construct(protected readonly Database $database)
    {
    }

    protected function pdo(): PDO
    {
        return $this->database->connection();
    }
}
