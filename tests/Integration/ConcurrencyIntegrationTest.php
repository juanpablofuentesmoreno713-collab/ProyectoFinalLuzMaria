<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Config;
use App\Core\Container;
use App\Core\Database;
use App\Core\Request;
use App\Exceptions\ConflictException;
use App\Helpers\Logger;
use App\Services\MovementService;
use Tests\Support\DatabaseTestCase;
use Tests\Support\TestDatabase;

final class ConcurrencyIntegrationTest extends DatabaseTestCase
{
    protected bool $transactional = false;

    protected function setUp(): void
    {
        parent::setUp();
        TestDatabase::prepare(true);

        if (!function_exists('pcntl_fork') || !function_exists('pcntl_waitpid')) {
            self::markTestSkipped('La extensión pcntl es necesaria para la prueba de concurrencia real.');
        }
    }

    public function testTwoIndependentConnectionsCannotProduceNegativeStock(): void
    {
        $actor = $this->fixtures->user();
        $categoryId = $this->fixtures->category();
        $productId = $this->fixtures->product($categoryId);
        $warehouseId = $this->fixtures->warehouse();
        $this->fixtures->stock($productId, $warehouseId, '10.000');

        // PDO no debe heredarse por fork: una conexión abierta antes de
        // pcntl_fork() puede compartir el mismo socket con los procesos hijo.
        // Se libera en el padre y cada trabajador abre una conexión propia.
        unset($this->fixtures, $this->pdo, $this->database, $this->container);
        TestDatabase::resetConnection();
        gc_collect_cycles();

        $directory = SIGIMO_BASE_PATH . '/storage/temp/concurrency-' . bin2hex(random_bytes(5));
        mkdir($directory, 0775, true);
        $pids = [];

        for ($worker = 1; $worker <= 2; $worker++) {
            $resultFile = $directory . "/worker-{$worker}.json";
            $pid = pcntl_fork();

            if ($pid === -1) {
                self::fail('No fue posible crear el proceso de concurrencia.');
            }

            if ($pid === 0) {
                $result = $this->runWorker($worker, $actor['id'], $productId, $warehouseId);
                file_put_contents($resultFile, json_encode($result, JSON_THROW_ON_ERROR));
                exit(0);
            }

            $pids[] = $pid;
        }

        foreach ($pids as $pid) {
            pcntl_waitpid($pid, $status);
            self::assertTrue(pcntl_wifexited($status));
            self::assertSame(0, pcntl_wexitstatus($status));
        }

        $results = [];
        for ($worker = 1; $worker <= 2; $worker++) {
            $contents = file_get_contents($directory . "/worker-{$worker}.json");
            self::assertIsString($contents);
            $results[] = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
            unlink($directory . "/worker-{$worker}.json");
        }
        rmdir($directory);

        TestDatabase::resetConnection();
        $this->database = TestDatabase::database();
        $this->config = TestDatabase::config();
        $this->pdo = $this->database->connection();
        $this->fixtures = new \Tests\Support\FixtureFactory($this->pdo);

        $statuses = array_column($results, 'status');
        sort($statuses);
        self::assertSame(['conflict', 'ok'], $statuses);
        self::assertSame('3.000', $this->fixtures->quantity($productId, $warehouseId));
        self::assertSame(1, (int) $this->pdo->query("SELECT COUNT(*) FROM movimientos WHERE tipo = 'SALIDA'")->fetchColumn());
    }

    /** @return array{status:string,message?:string} */
    private function runWorker(int $worker, int $actorId, int $productId, int $warehouseId): array
    {
        TestDatabase::resetConnection();
        $config = new Config(SIGIMO_BASE_PATH . '/config');
        $logger = new Logger(SIGIMO_BASE_PATH . "/storage/temp/concurrency-worker-{$worker}.log");
        $database = new Database($config, $logger);
        $container = new Container();
        $container->instance(Config::class, $config);
        $container->instance(Database::class, $database);
        $container->instance(Logger::class, $logger);
        /** @var MovementService $service */
        $service = $container->get(MovementService::class);
        usleep(100000);

        try {
            $service->createExit([
                'almacen_origen_id' => $warehouseId,
                'motivo' => "Salida concurrente {$worker}",
                'detalles' => [['producto_id' => $productId, 'cantidad' => '7.000']],
            ], $actorId, Request::create(
                'POST',
                '/tests/concurrency',
                headers: ['Idempotency-Key' => "phpunit-concurrent-worker-{$worker}-2026"]
            ));

            return ['status' => 'ok'];
        } catch (ConflictException $exception) {
            return ['status' => 'conflict', 'message' => $exception->getMessage()];
        }
    }
}
