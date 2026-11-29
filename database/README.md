# Base de datos de SIGIMO

## Instalación nueva

1. `schema.sql`: crea la base `sigimo` y sus 15 tablas.
2. `seeds.sql`: registra roles, permisos, asociaciones, categoría, almacén y producto inicial.
3. `php bin/create-admin.php`: crea el administrador con contraseña protegida.

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

## Actualización incremental

No ejecutes `schema.sql` sobre una base con datos. Aplica solo las migraciones posteriores a tu versión y finalmente las semillas idempotentes.

Desde la etapa 02:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\003_auth_security.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\004_catalogs_ajax.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

Desde la etapa 03:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\004_catalogs_ajax.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

La migración 004 agrega índices para búsquedas y filtros. No modifica ni elimina registros.

## Comprobación

```sql
USE sigimo;
SHOW TABLES;

SELECT nombre, activo FROM categorias ORDER BY nombre;
SELECT sku, nombre, categoria_id, activo FROM productos ORDER BY nombre;
SELECT codigo, nombre, responsable_usuario_id, activo FROM almacenes ORDER BY nombre;

SELECT clave
FROM permisos
WHERE modulo IN ('categorias', 'productos', 'almacenes')
ORDER BY modulo, clave;
```

También puede ejecutarse:

```powershell
php bin/check-catalogs.php --db
```

Los archivos SQL no contienen contraseñas ni credenciales reales.
