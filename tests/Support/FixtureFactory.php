<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Request;
use PDO;

final class FixtureFactory
{
    private static int $sequence = 0;

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array{id: int, nombre: string, email: string, password: string, role: string} */
    public function user(string $role = 'Administrador', ?string $email = null, string $password = 'Segura#2026Pruebas'): array
    {
        $suffix = $this->suffix();
        $email ??= "usuario-{$suffix}@example.test";
        $name = 'Usuario de prueba ' . $suffix;
        $statement = $this->pdo->prepare(
            'INSERT INTO usuarios (nombre, email, password_hash, activo) VALUES (:name, :email, :password_hash, 1)'
        );
        $statement->execute([
            'name' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        $id = (int) $this->pdo->lastInsertId();
        $roleId = $this->roleId($role);
        $assignment = $this->pdo->prepare('INSERT INTO usuario_rol (usuario_id, rol_id) VALUES (:user_id, :role_id)');
        $assignment->execute(['user_id' => $id, 'role_id' => $roleId]);

        return ['id' => $id, 'nombre' => $name, 'email' => $email, 'password' => $password, 'role' => $role];
    }

    public function roleId(string $name): int
    {
        $statement = $this->pdo->prepare('SELECT id FROM roles WHERE nombre = :name LIMIT 1');
        $statement->execute(['name' => $name]);
        $id = $statement->fetchColumn();

        if ($id === false) {
            throw new \RuntimeException("No existe el rol de prueba {$name}.");
        }

        return (int) $id;
    }

    public function category(?string $name = null): int
    {
        $suffix = $this->suffix();
        $statement = $this->pdo->prepare(
            'INSERT INTO categorias (nombre, descripcion, activo) VALUES (:name, :description, 1)'
        );
        $statement->execute([
            'name' => $name ?? 'Categoría ' . $suffix,
            'description' => 'Fixture de integración',
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function warehouse(?string $code = null, ?string $name = null): int
    {
        $suffix = strtoupper($this->suffix());
        $statement = $this->pdo->prepare(
            'INSERT INTO almacenes (codigo, nombre, ubicacion, activo) VALUES (:code, :name, :location, 1)'
        );
        $statement->execute([
            'code' => $code ?? 'ALM-' . $suffix,
            'name' => $name ?? 'Almacén ' . $suffix,
            'location' => 'Laboratorio de integración',
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function product(int $categoryId, ?string $sku = null, ?string $name = null, string $minimum = '2.000'): int
    {
        $suffix = strtoupper($this->suffix());
        $statement = $this->pdo->prepare(
            'INSERT INTO productos (
                sku, nombre, descripcion, categoria_id, unidad_medida,
                precio_unitario, stock_minimo, activo
             ) VALUES (
                :sku, :name, :description, :category_id, :unit,
                :price, :minimum, 1
             )'
        );
        $statement->execute([
            'sku' => $sku ?? 'SKU-' . $suffix,
            'name' => $name ?? 'Producto ' . $suffix,
            'description' => 'Fixture de integración',
            'category_id' => $categoryId,
            'unit' => 'pieza',
            'price' => '25.50',
            'minimum' => $minimum,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function stock(int $productId, int $warehouseId, string $quantity): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO existencias (producto_id, almacen_id, cantidad)
             VALUES (:product_id, :warehouse_id, :quantity)
             ON DUPLICATE KEY UPDATE cantidad = VALUES(cantidad)'
        );
        $statement->execute([
            'product_id' => $productId,
            'warehouse_id' => $warehouseId,
            'quantity' => $quantity,
        ]);
    }

    public function quantity(int $productId, int $warehouseId): string
    {
        $statement = $this->pdo->prepare(
            'SELECT cantidad FROM existencias WHERE producto_id = :product_id AND almacen_id = :warehouse_id'
        );
        $statement->execute(['product_id' => $productId, 'warehouse_id' => $warehouseId]);
        $value = $statement->fetchColumn();

        return $value === false ? '0.000' : (string) $value;
    }

    public static function request(string $method = 'POST', string $uri = '/tests'): Request
    {
        $request = Request::create(
            $method,
            $uri,
            headers: ['Accept' => 'application/json'],
            server: ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'PHPUnit/SIGIMO']
        );
        $request->setAttribute('request_id', 'phpunit-' . bin2hex(random_bytes(6)));

        return $request;
    }

    private function suffix(): string
    {
        self::$sequence++;

        return sprintf('%s-%04d', substr(bin2hex(random_bytes(5)), 0, 8), self::$sequence);
    }
}
