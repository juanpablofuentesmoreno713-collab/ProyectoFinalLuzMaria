<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use DateTimeZone;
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
            $connection = new PDO(
                $dsn,
                (string) $this->config->get('database.username', 'root'),
                (string) $this->config->get('database.password', ''),
                $options
            );
            $this->configureTimezone($connection);
            $this->connection = $connection;
        } catch (Throwable $exception) {
            $this->logger->error('No fue posible establecer o configurar la conexión con la base de datos.', [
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
     * Sincroniza NOW() de MySQL con la zona utilizada por PHP. Se usa un
     * desfase numérico para no depender de que el servidor tenga cargadas las
     * tablas de zonas horarias de IANA.
     */
    private function configureTimezone(PDO $pdo): void
    {
        $configured = trim((string) $this->config->get('database.timezone', ''));

        if ($configured === '') {
            $timezoneName = (string) $this->config->get('app.timezone', 'America/Mexico_City');

            try {
                $timezone = new DateTimeZone($timezoneName);
            } catch (Throwable $exception) {
                throw new RuntimeException('APP_TIMEZONE no es una zona horaria válida.', 0, $exception);
            }

            $configured = (new DateTimeImmutable('now', $timezone))->format('P');
        }

        if (preg_match('/^(?:[+-](?:0\d|1[0-3]):[0-5]\d|\+14:00)$/', $configured) !== 1) {
            throw new RuntimeException('DB_TIMEZONE debe usar un desfase como -06:00 o +00:00.');
        }

        $quoted = $pdo->quote($configured);

        if (!is_string($quoted) || $pdo->exec('SET time_zone = ' . $quoted) === false) {
            throw new RuntimeException('No fue posible configurar la zona horaria de la sesión MySQL.');
        }
    }

    /**
     * Ejecuta un callback dentro de una transacción y garantiza rollback ante
     * cualquier excepción. Cuando la transacción es propietaria, puede
     * reintentarse ante deadlocks o timeouts de bloqueo de MySQL.
     */
    public function transaction(callable $callback, int $maxAttempts = 1): mixed
    {
        $pdo = $this->connection();

        // Una transacción anidada pertenece al llamador externo: no debe hacer
        // commit, rollback ni reintentar de forma independiente.
        if ($pdo->inTransaction()) {
            return $callback($pdo);
        }

        $maxAttempts = max(1, $maxAttempts);

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $pdo->beginTransaction();

            try {
                $result = $callback($pdo);

                if ($pdo->inTransaction()) {
                    $pdo->commit();
                }

                return $result;
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                if (!$this->isRetryableTransactionFailure($exception) || $attempt >= $maxAttempts) {
                    throw $exception;
                }

                $this->logger->warning('Se reintentará una transacción por contención de concurrencia.', [
                    'attempt' => $attempt,
                    'max_attempts' => $maxAttempts,
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ]);

                usleep(25000 * $attempt);
            }
        }

        throw new RuntimeException('La transacción terminó sin resultado.');
    }

    private function isRetryableTransactionFailure(Throwable $exception): bool
    {
        if (!$exception instanceof PDOException) {
            return false;
        }

        $sqlState = (string) $exception->getCode();
        $driverCode = isset($exception->errorInfo[1]) ? (int) $exception->errorInfo[1] : 0;

        return $sqlState === '40001' || in_array($driverCode, [1205, 1213], true);
    }

}
