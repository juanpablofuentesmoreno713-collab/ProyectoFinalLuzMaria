# Base de datos de SIGIMO

## Orden de ejecución

1. `schema.sql`: crea la base `sigimo` y sus 14 tablas.
2. `seeds.sql`: registra roles, permisos, asignaciones, categoría, almacén y producto inicial.
3. `php bin/create-admin.php`: crea el usuario administrador con contraseña protegida.

## CMD en Windows

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

## Comprobación

```sql
USE sigimo;
SHOW TABLES;
SELECT nombre FROM roles ORDER BY id;
SELECT clave FROM permisos ORDER BY modulo, clave;
SELECT p.sku, a.codigo, e.cantidad
FROM existencias e
JOIN productos p ON p.id = e.producto_id
JOIN almacenes a ON a.id = e.almacen_id;
```

No se almacena ninguna contraseña en los archivos SQL.
