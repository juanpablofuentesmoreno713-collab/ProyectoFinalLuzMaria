# Base de datos de SIGIMO

## 1. Instalación nueva

1. `schema.sql`: crea la base `sigimo` y sus 17 tablas.
2. `seeds.sql`: registra roles, permisos, asociaciones, categoría, almacén y producto inicial.
3. `php bin/create-admin.php`: crea el administrador con contraseña protegida.

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

Las 17 tablas son:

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
solicitudes_password
intentos_login
bitacora
```

## 2. Actualización incremental

No ejecutes `schema.sql` sobre una base con datos. Aplica únicamente las migraciones posteriores a la versión instalada y, al final, las semillas idempotentes cuando la etapa agregue roles o permisos.

### Desde la Etapa 02

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\003_auth_security.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\004_catalogs_ajax.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\005_inventory_movements.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\006_mail_cookies.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\007_ftp_evidence_files.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\008_dashboard_reports.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

### Desde la Etapa 03

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\004_catalogs_ajax.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\005_inventory_movements.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\006_mail_cookies.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\007_ftp_evidence_files.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\008_dashboard_reports.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

### Desde la Etapa 04

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\005_inventory_movements.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\006_mail_cookies.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\007_ftp_evidence_files.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\008_dashboard_reports.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

### Desde la Etapa 05

```bat
C:\xampp\mysql\bin\mysqldump.exe -u root -p --single-transaction sigimo > sigimo_antes_etapa08.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\006_mail_cookies.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\007_ftp_evidence_files.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\008_dashboard_reports.sql
```

### Desde la Etapa 06

```bat
C:\xampp\mysql\bin\mysqldump.exe -u root -p --single-transaction sigimo > sigimo_antes_etapa08.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\007_ftp_evidence_files.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\008_dashboard_reports.sql
```

### Desde la Etapa 07

```bat
C:\xampp\mysql\bin\mysqldump.exe -u root -p --single-transaction sigimo > sigimo_antes_etapa08.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\008_dashboard_reports.sql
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

### `006_mail_cookies.sql`

- Agrega `usuarios.session_version` para invalidar sesiones anteriores después de cambiar la contraseña.
- Amplía `recuperaciones_password` con el tipo de token, hash pendiente, IP, agente de usuario, revocación y fecha de actualización.
- Crea `solicitudes_password` para limitar solicitudes por hash de correo, IP, tipo y ventana temporal.
- Agrega índices para consultar tokens activos y realizar limpieza periódica.
- Agrega restricciones para distinguir recuperación y confirmación desde el perfil.
- No guarda tokens originales ni contraseñas en texto plano.
- Puede volver a ejecutarse sin duplicar columnas, índices o restricciones.

### `007_ftp_evidence_files.sql`

- Amplía `evidencias` con descripción, transporte, estado de baja, usuario y fecha de eliminación, ruta temporal de papelera y fecha de actualización.
- Agrega índices para el listado por movimiento, estado, fecha, checksum y usuario que realiza la baja.
- Relaciona `eliminado_por` con `usuarios` sin perder el historial cuando una cuenta deja de existir.
- Conserva las filas anteriores como evidencias activas.
- No mueve archivos por sí sola: la conciliación de metadatos y almacenamiento debe verificarse antes de migrar datos heredados.
- Puede volver a ejecutarse sin duplicar columnas, índices o restricciones.

### `008_dashboard_reports.sql`

- Agrega `idx_movimientos_estado_fecha` para series y filtros por estado/fecha.
- Agrega `idx_evidencias_estado_fecha` para conteos y filtros de evidencias activas.
- Agrega `idx_detalle_movimiento_cantidad` para agregaciones por movimiento.
- No crea tablas duplicadas ni modifica registros operativos.
- Consulta `information_schema.statistics` antes de crear cada índice.
- Puede ejecutarse nuevamente sin duplicar índices.

## 4. Integridad de tokens y sesiones

### Tokens de contraseña

```sql
UNIQUE (token_hash)
CHECK (
  (tipo = 'RECUPERACION' AND password_hash_pendiente IS NULL)
  OR
  (tipo = 'CAMBIO_CONFIRMACION' AND password_hash_pendiente IS NOT NULL)
)
```

La base almacena únicamente el HMAC del token. El valor original se entrega una vez dentro del enlace de correo.

### Sesiones

```sql
CHECK (session_version > 0)
```

Cada cambio de contraseña incrementa `session_version`; las sesiones que conservan una versión anterior se cierran en su siguiente solicitud.

## 5. Integridad operativa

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

### Evidencias

```sql
UNIQUE (ruta_remota)
CHECK (tamano_bytes > 0)
```

La fila conserva el nombre original, nombre remoto aleatorio, ruta confinada, MIME detectado, tamaño, SHA-256, movimiento y usuario responsable. La baja cambia `estado` a `ELIMINADA`; no elimina físicamente el metadato histórico.

### Folios

`folio_secuencias` usa clave primaria `(fecha, tipo)`. Se actualiza dentro de la misma transacción que el movimiento.

## 6. InnoDB y transacciones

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

## 7. Comprobación

```sql
USE sigimo;
SHOW TABLES;

SHOW CREATE TABLE existencias;
SHOW CREATE TABLE movimientos;
SHOW CREATE TABLE detalle_movimientos;
SHOW CREATE TABLE folio_secuencias;
SHOW CREATE TABLE recuperaciones_password;
SHOW CREATE TABLE solicitudes_password;
SHOW CREATE TABLE evidencias;

SHOW INDEX FROM movimientos WHERE Key_name = 'idx_movimientos_estado_fecha';
SHOW INDEX FROM evidencias WHERE Key_name = 'idx_evidencias_estado_fecha';
SHOW INDEX FROM detalle_movimientos WHERE Key_name = 'idx_detalle_movimiento_cantidad';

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
php bin/check-mail.php --db
php bin/check-files.php --db
php bin/check-reports.php --db
```

## 8. Respaldo antes de migrar

Realiza un respaldo:

```bat
C:\xampp\mysql\bin\mysqldump.exe -u root -p --single-transaction sigimo > sigimo_antes_etapa08.sql
```

Restaura en una base de prueba antes de aplicar la migración en un entorno con información importante.

## 9. Seguridad

Los SQL no contienen contraseñas ni credenciales reales. El administrador se crea mediante PHP y `password_hash()`.

Restringe el acceso directo a la base. No actualices manualmente `existencias`, porque perderías trazabilidad y podrías romper la relación entre saldo, movimientos y Kardex.
