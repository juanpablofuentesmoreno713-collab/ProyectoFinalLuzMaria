<?php

declare(strict_types=1);

namespace Tests\Integration;

use Tests\Support\DatabaseTestCase;

final class DatabaseSchemaTest extends DatabaseTestCase
{
    protected bool $transactional = false;

    public function testSchemaCreatesRequiredOperationalTables(): void
    {
        $expected = [
            'usuarios', 'roles', 'permisos', 'usuario_rol', 'rol_permiso',
            'categorias', 'productos', 'almacenes', 'existencias', 'movimientos',
            'detalle_movimientos', 'evidencias', 'recuperaciones_password', 'bitacora',
        ];
        $statement = $this->pdo->query('SHOW TABLES');
        $tables = array_map('strval', $statement->fetchAll(\PDO::FETCH_COLUMN));

        foreach ($expected as $table) {
            self::assertContains($table, $tables, "Falta la tabla {$table}.");
        }
    }

    public function testExistencePairHasUniqueConstraintAndInnoDbEngine(): void
    {
        $status = $this->pdo->query("SHOW TABLE STATUS LIKE 'existencias'")->fetch();
        $indexes = $this->pdo->query('SHOW INDEX FROM existencias')->fetchAll();
        $uniqueColumns = [];

        foreach ($indexes as $index) {
            if ((int) $index['Non_unique'] === 0 && $index['Key_name'] !== 'PRIMARY') {
                $uniqueColumns[$index['Key_name']][] = $index['Column_name'];
            }
        }

        self::assertSame('InnoDB', $status['Engine'] ?? null);
        self::assertContains(['producto_id', 'almacen_id'], array_values($uniqueColumns));
    }

    public function testSeedCreatesRolesAndGranularPermissions(): void
    {
        $roles = (int) $this->pdo->query('SELECT COUNT(*) FROM roles')->fetchColumn();
        $permissions = (int) $this->pdo->query('SELECT COUNT(*) FROM permisos')->fetchColumn();
        $adminPermissions = (int) $this->pdo->query(
            "SELECT COUNT(*) FROM rol_permiso rp INNER JOIN roles r ON r.id = rp.rol_id WHERE r.nombre = 'Administrador'"
        )->fetchColumn();

        self::assertGreaterThanOrEqual(4, $roles);
        self::assertGreaterThanOrEqual(20, $permissions);
        self::assertSame($permissions, $adminPermissions);
    }
}
