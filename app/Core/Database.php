<?php

declare(strict_types=1);

namespace App\Core;

use App\Helpers\Logger;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * Fábrica perezosa de conexiones PDO y coordinador de transacciones.
 */
final class Database
{
    private ?PDO $connection = null;

    public function __construct(
        private readonly Config $config,
        private readonly Logger $logger
    ) {
    }

    public function connection(): PDO
    {
        if ($this->connection instanceof PDO) {
            return $this->connection;
        }

        $driver = (string) $this->config->get('database.driver', 'mysql');

        if ($driver !== 'mysql') {
            throw new RuntimeException('SIGIMO utiliza exclusivamente el controlador PDO MySQL/MariaDB.');
        }

        $host = (string) $this->config->get('database.host', '127.0.0.1');
        $port = (int) $this->config->get('database.port', 3306);
        $database = (string) $this->config->get('database.database', 'sigimo');
        $charset = (string) $this->config->get('database.charset', 'utf8mb4');
        $socket = trim((string) $this->config->get('database.socket', ''));

        $dsn = $socket !== ''
            ? "mysql:unix_socket={$socket};dbname={$database};charset={$charset}"
            : "mysql:host={$host};port={$port};dbname={$database};charset={$charset}";

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::ATTR_PERSISTENT => (bool) $this->config->get('database.persistent', false),
        ];

        try {
            $this->connection = new PDO(
                $dsn,
                (string) $this->config->get('database.username', 'root'),
                (string) $this->config->get('database.password', ''),
                $options
            );
        } catch (PDOException $exception) {
            $this->logger->error('No fue posible establecer la conexión con la base de datos.', [
                'driver' => $driver,
                'host' => $host,
                'port' => $port,
                'database' => $database,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        return $this->connection;
    }

    /**
     * Ejecuta un callback dentro de una transacción y garantiza rollback ante
     * cualquier excepción.
     */
    public function transaction(callable $callback): mixed
    {
        $pdo = $this->connection();
        $ownsTransaction = !$pdo->inTransaction();

        if ($ownsTransaction) {
            $pdo->beginTransaction();
        }

        try {
            $result = $callback($pdo);

            if ($ownsTransaction && $pdo->inTransaction()) {
                $pdo->commit();
            }

            return $result;
        } catch (Throwable $exception) {
            if ($ownsTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $exception;
        }
    }
}
