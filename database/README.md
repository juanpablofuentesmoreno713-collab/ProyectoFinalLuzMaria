# Base de datos de SIGIMO

## 1. Instalación nueva

1. `schema.sql`: crea la base `sigimo` y sus 16 tablas.
2. `seeds.sql`: registra roles, permisos, asociaciones, categoría, almacén y producto inicial.
3. `php bin/create-admin.php`: crea el administrador con contraseña protegida.

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

Las 16 tablas son:

```text
usuarios
roles
permisos
usuario_rol
rol_permiso
categorias
productos
almacenes
existencias
folio_secuencias
movimientos
detalle_movimientos
evidencias
recuperaciones_password
intentos_login
bitacora
```

## 2. Actualización incremental

No ejecutes `schema.sql` sobre una base con datos. Aplica únicamente las migraciones posteriores a la versión instalada y, al final, las semillas idempotentes.

### Desde la Etapa 02

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\003_auth_security.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\004_catalogs_ajax.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\005_inventory_movements.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

### Desde la Etapa 03

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\004_catalogs_ajax.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\005_inventory_movements.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

### Desde la Etapa 04

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\005_inventory_movements.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

## 3. Propósito de las migraciones

### `003_auth_security.sql`

Estructura y ajustes de autenticación, sesiones, roles, permisos y bitácora.

### `004_catalogs_ajax.sql`

Índices para búsquedas y filtros de categorías, productos y almacenes. No elimina registros.

### `005_inventory_movements.sql`

- Crea `folio_secuencias`.
- Agrega `idempotency_key` a movimientos.
- Agrega snapshots de stock a los detalles.
- Crea índices de inventario e historial.
- Garantiza una compensación por movimiento original.
- Agrega restricciones de snapshots no negativos.
- No modifica cantidades existentes ni elimina historial.
- Puede volver a ejecutarse sin duplicar columnas, índices o restricciones que ya existan.

Los movimientos anteriores a esta migración conservarán snapshots nulos porque no es posible reconstruir de manera confiable el saldo exacto de cada instante a partir del estado actual.

## 4. Integridad operativa

### Existencias

```sql
UNIQUE (producto_id, almacen_id)
CHECK (cantidad >= 0)
```

### Movimientos

```sql
UNIQUE (folio)
UNIQUE (usuario_id, idempotency_key)
UNIQUE (movimiento_compensado_id)
```

El `CHECK` de almacenes exige:

- Entrada: destino y sin origen.
- Salida: origen y sin destino.
- Transferencia: origen y destino diferentes.

### Detalles

```sql
UNIQUE (movimiento_id, producto_id)
CHECK (cantidad > 0)
```

Los cuatro snapshots son nulos cuando no aplican y nunca pueden ser negativos.

### Folios

`folio_secuencias` usa clave primaria `(fecha, tipo)`. Se actualiza dentro de la misma transacción que el movimiento.

## 5. InnoDB y transacciones

Las tablas operativas usan InnoDB. SIGIMO utiliza:

```text
BEGIN
SELECT ... FOR UPDATE
UPDATE condicionado
INSERT de cabecera y detalles
INSERT de bitácora
COMMIT o ROLLBACK
```

No cambies el motor a MyISAM porque perderías transacciones y bloqueos de filas.

## 6. Comprobación

```sql
USE sigimo;
SHOW TABLES;

SHOW CREATE TABLE existencias;
SHOW CREATE TABLE movimientos;
SHOW CREATE TABLE detalle_movimientos;
SHOW CREATE TABLE folio_secuencias;

SELECT clave
FROM permisos
WHERE clave IN (
  'existencias.ver',
  'kardex.ver',
  'movimientos.ver',
  'movimientos.crear',
  'movimientos.anular'
)
ORDER BY clave;

SELECT COUNT(*) AS existencias_negativas
FROM existencias
WHERE cantidad < 0;
```

Verificación automatizada:

```powershell
php bin/check-inventory.php --db
```

## 7. Respaldo antes de migrar

Realiza un respaldo:

```bat
C:\xampp\mysql\bin\mysqldump.exe -u root -p --single-transaction sigimo > sigimo_antes_etapa05.sql
```

Restaura en una base de prueba antes de aplicar la migración en un entorno con información importante.

## 8. Seguridad

Los SQL no contienen contraseñas ni credenciales reales. El administrador se crea mediante PHP y `password_hash()`.

Restringe el acceso directo a la base. No actualices manualmente `existencias`, porque perderías trazabilidad y podrías romper la relación entre saldo, movimientos y Kardex.
