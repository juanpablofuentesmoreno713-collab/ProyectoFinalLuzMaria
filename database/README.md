# Base de datos de SIGIMO

## Orden de ejecución

1. `schema.sql`: crea la base `sigimo` y sus 15 tablas.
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

## Actualización desde la Etapa 02

Si ya importaste el esquema anterior y conservas datos, no vuelvas a ejecutar `schema.sql`, porque ese archivo recrea las tablas. Ejecuta únicamente:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\003_auth_security.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

El primer script agrega de forma idempotente los índices de la etapa 03 y sustituye los índices antiguos de intentos por versiones optimizadas para `(email, exitoso, attempted_at)` e `(ip, exitoso, attempted_at)`. `seeds.sql` también es idempotente y garantiza los roles, permisos y asociaciones RBAC iniciales.
