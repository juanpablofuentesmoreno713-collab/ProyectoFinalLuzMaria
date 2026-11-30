# SIGIMO — Etapa 05: Inventario y movimientos

## 1. Identificación de la fase

| Elemento | Valor |
|---|---|
| Proyecto | SIGIMO — Sistema Integral de Gestión de Inventario y Movimientos Operativos |
| Fase | 05 — Inventario y movimientos |
| Versión acumulada | 0.5.0 |
| Entregable | Núcleo operativo transaccional del sistema |
| Backend | PHP 8.2+ nativo, POO, MVC/N-Capas, PDO, DAO y servicios |
| Frontend | HTML5, Bootstrap 5, JavaScript y Fetch API |
| Persistencia | MySQL/MariaDB con InnoDB, bloqueos y restricciones |
| Seguridad reutilizada | Sesiones, RBAC, Middleware, CSRF, bitácora y encabezados defensivos |
| Catálogos reutilizados | Productos, categorías y almacenes de la etapa 04 |

## 2. Objetivo de la fase

Implementar el núcleo operativo de inventario de SIGIMO para consultar existencias por producto y almacén, registrar entradas, salidas y transferencias, impedir stock negativo, mantener un historial inmutable y consultar un Kardex auditable.

Toda alteración de existencias debe proceder de un movimiento autorizado y confirmado. El CRUD de productos continúa sin capacidad para editar cantidades. Las operaciones que afectan más de una tabla se ejecutan dentro de una transacción y revierten completamente sus cambios ante cualquier error.

La fase también agrega controles de concurrencia e idempotencia para reducir inconsistencias provocadas por usuarios simultáneos, reintentos del navegador o dobles clics.

## 3. Alcance implementado

### 3.1 Consulta de existencias

- Inventario individual por producto y almacén.
- Búsqueda por SKU, producto, código o nombre de almacén.
- Filtro por producto, categoría y almacén.
- Filtro por estado: disponible, stock bajo y agotado.
- Paginación configurable.
- Resumen de productos, almacenes, unidades, combinaciones, agotados y stock bajo.
- Cálculo del valor referencial con el precio unitario vigente del catálogo.
- Inclusión de combinaciones producto–almacén sin fila previa, representadas con cantidad `0.000`.
- Actualización dinámica mediante Fetch API.

### 3.2 Entradas

- Selección de un almacén destino activo.
- Uno o varios productos activos y pertenecientes a categorías activas.
- Cantidades positivas con hasta tres decimales.
- Motivo obligatorio y observaciones opcionales.
- Aumento transaccional de existencias.
- Folio secuencial diario con prefijo `ENT`.
- Registro del usuario, fecha, snapshots de stock y bitácora.

### 3.3 Salidas

- Selección de un almacén origen activo.
- Uno o varios productos.
- Consulta dinámica del stock disponible.
- Validación en cliente únicamente como apoyo visual.
- Validación autoritativa dentro de la transacción.
- Actualización condicionada para impedir cantidades negativas.
- Folio secuencial diario con prefijo `SAL`.
- `ROLLBACK` completo cuando un producto no tiene existencia suficiente.

### 3.4 Transferencias

- Selección de almacén origen y destino.
- Bloqueo de transferencias hacia el mismo almacén.
- Descuento del origen e incremento del destino en la misma transacción.
- Validación del stock del origen.
- Folio secuencial diario con prefijo `TRA`.
- Conservación de stock anterior y resultante en ambos almacenes.

### 3.5 Historial de movimientos

- Listado paginado de entradas, salidas, transferencias y compensaciones.
- Búsqueda por folio, motivo, observación, producto, usuario o almacén.
- Filtros por tipo, estado, almacén, producto, usuario y rango de fechas.
- Detalle de cabecera y productos.
- Visualización de cantidades, precio de referencia y snapshots de stock.
- Inclusión de productos y almacenes inactivos para no perder contexto histórico.

### 3.6 Anulación compensatoria

Los movimientos confirmados no se editan ni eliminan. La anulación genera otro movimiento que revierte su efecto:

| Movimiento original | Movimiento compensatorio |
|---|---|
| Entrada | Salida del almacén que recibió la entrada |
| Salida | Entrada al almacén del que salió el producto |
| Transferencia A → B | Transferencia B → A |

Reglas:

- El original permanece en la base y cambia a `ANULADO`.
- El compensatorio permanece `CONFIRMADO` y marca `es_compensatorio = 1`.
- La relación se guarda en `movimiento_compensado_id`.
- Solo puede existir una compensación por movimiento original.
- No puede anularse directamente un movimiento compensatorio.
- Si revertir una entrada o transferencia exige stock no disponible, la anulación se rechaza sin modificar nada.
- Productos o almacenes inactivos pueden intervenir en la compensación histórica, siempre que todavía existan; esto permite corregir el inventario sin reactivar entidades de catálogo.
- La anulación usa un folio de secuencia `ANU`, aunque su campo `tipo` conserva la naturaleza operativa inversa (`ENTRADA`, `SALIDA` o `TRANSFERENCIA`).

### 3.7 Kardex

- Selección obligatoria de producto y almacén.
- Filtros por tipo y rango de fechas.
- Fecha, folio, tipo, estado, motivo y usuario.
- Delta positivo o negativo según la perspectiva del almacén.
- Stock anterior y resultante.
- Señalamiento de movimientos compensatorios y anulados.
- Inclusión conjunta del movimiento original y su compensación para conservar el historial completo.

## 4. Conceptos técnicos aplicados

### 4.1 Flujo MVC/N-Capas

```text
Vista Bootstrap protegida
    ↓
JavaScript específico de inventario
    ↓ Fetch JSON + cookie de sesión + CSRF + Idempotency-Key
Router personalizado
    ↓
SessionMiddleware
    ↓
AuthMiddleware
    ↓
PermissionMiddleware
    ↓
CsrfMiddleware, cuando la solicitud modifica datos
    ↓
Controller API
    ↓
Service de inventario o movimiento
    ↓
DAO
    ↓
PDO / transacción / bloqueos InnoDB
    ↓
MySQL o MariaDB
    ↓
Bitácora dentro de la misma transacción
    ↓
Respuesta JSON
```

### 4.2 Transacciones

`Database::transaction()` coordina:

```text
beginTransaction()
    ejecutar callback
    commit()
```

Ante cualquier excepción:

```text
rollBack()
    propagar excepción
```

Las transacciones de esta fase abarcan como una unidad:

1. Validación del estado real de productos y almacenes.
2. Bloqueo de existencias.
3. Generación del folio.
4. Inserción de cabecera.
5. Modificación de existencias.
6. Inserción de detalles y snapshots.
7. Registro de bitácora.
8. Cambio de estado del original, cuando se anula.

Si falla cualquier paso, ninguno queda confirmado.

### 4.3 Bloqueos y orden determinista

Los productos, almacenes y existencias se ordenan por identificador antes de aplicar `SELECT ... FOR UPDATE`. El orden estable disminuye la probabilidad de interbloqueos cuando dos solicitudes intentan afectar las mismas filas en distinto orden lógico.

Para las combinaciones producto–almacén que todavía no existen se ejecuta:

```sql
INSERT INTO existencias (producto_id, almacen_id, cantidad)
VALUES (:producto_id, :almacen_id, 0.000)
ON DUPLICATE KEY UPDATE id = id;
```

Después se bloquea la fila:

```sql
SELECT cantidad
FROM existencias
WHERE producto_id = :producto_id
  AND almacen_id = :almacen_id
FOR UPDATE;
```

### 4.4 Protección adicional contra stock negativo

Además del bloqueo, una salida usa una actualización condicionada:

```sql
UPDATE existencias
SET cantidad = :cantidad_resultante
WHERE producto_id = :producto_id
  AND almacen_id = :almacen_id
  AND cantidad >= :cantidad_solicitada;
```

Si la fila actualizada no es exactamente una, la operación se considera insuficiente y la transacción se revierte.

La tabla también conserva:

```sql
CHECK (cantidad >= 0)
```

Estas capas son complementarias; ninguna depende exclusivamente de la validación visual del navegador.

### 4.5 Reintentos ante contención

`Database::transaction()` puede reintentar una transacción propietaria cuando MySQL informa:

- SQLSTATE `40001`.
- Error `1205`, tiempo de espera de bloqueo.
- Error `1213`, deadlock.

El máximo se controla mediante:

```dotenv
MOVEMENT_DEADLOCK_RETRIES=3
```

No se reintentan errores de validación, permisos, stock insuficiente ni otras excepciones de negocio.

### 4.6 Decimales exactos

Las existencias utilizan `DECIMAL(15,3)`. Para evitar errores de punto flotante, `App\Helpers\Decimal` convierte las cantidades a enteros escalados en milésimas:

```text
12.345 ↔ 12345
```

La suma, resta y comparación se realizan con enteros y regresan al formato canónico de tres decimales. El servicio acepta como máximo `999999999999.999` por combinación producto–almacén y rechaza cualquier operación que desborde `DECIMAL(15,3)` antes de ejecutar el `UPDATE`.

### 4.7 Folios transaccionales

La tabla `folio_secuencias` mantiene un contador por fecha y familia de operación. El folio se genera dentro de la misma transacción:

```text
ENT-20261127-000001
SAL-20261127-000001
TRA-20261127-000001
ANU-20261127-000001
```

La clave primaria `(fecha, tipo)` serializa el incremento correspondiente sin usar `MAX(folio)`, evitando folios duplicados bajo concurrencia.

### 4.8 Idempotencia

El navegador envía una clave en:

```http
Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000
```

La base aplica:

```sql
UNIQUE (usuario_id, idempotency_key)
```

Comportamiento:

- Primera solicitud válida: crea y confirma el movimiento, HTTP `201`.
- Repetición con el mismo contenido: devuelve el movimiento ya creado, HTTP `200` y `Idempotent-Replay: true`.
- Reutilización de la clave con tipo, almacenes, motivo, observaciones o detalles diferentes: HTTP `409`.
- La comparación de detalles se realiza por producto y cantidad decimal, sin depender del orden enviado.

Esto protege contra dobles clics y reintentos de red sin permitir que una clave antigua represente una operación distinta.

### 4.9 Snapshots de stock

Cada detalle guarda:

```text
stock_origen_anterior
stock_origen_resultante
stock_destino_anterior
stock_destino_resultante
```

No todos los campos aplican a todos los tipos:

- Entrada: snapshots de destino.
- Salida: snapshots de origen.
- Transferencia: snapshots de origen y destino.

Los movimientos anteriores a la migración 005 pueden tener snapshots nulos; el Kardex los muestra como información histórica no disponible.

## 5. Modelo de datos de la fase

### 5.1 Tabla `existencias`

Propósito: conservar una cantidad actual por producto y almacén.

Restricción principal:

```sql
UNIQUE (producto_id, almacen_id)
```

La cantidad no se actualiza desde el CRUD de productos.

### 5.2 Tabla `folio_secuencias`

| Campo | Tipo | Propósito |
|---|---|---|
| `fecha` | `DATE` | Día al que pertenece la secuencia. |
| `tipo` | `ENUM` | Entrada, salida, transferencia o anulación. |
| `ultimo_numero` | `INT UNSIGNED` | Último consecutivo confirmado dentro de la transacción. |
| `updated_at` | `DATETIME` | Fecha de modificación. |

Clave primaria compuesta:

```text
(fecha, tipo)
```

### 5.3 Cambios en `movimientos`

Se agrega:

```text
idempotency_key VARCHAR(64) NULL
```

Índices relevantes:

```text
UNIQUE folio
UNIQUE (usuario_id, idempotency_key)
UNIQUE movimiento_compensado_id
INDEX (tipo, estado, fecha_movimiento)
```

### 5.4 Cambios en `detalle_movimientos`

Se agregan cuatro snapshots de tipo `DECIMAL(15,3)` y restricciones para impedir valores negativos.

## 6. Archivos creados

### 6.1 Backend

| Ruta | Propósito |
|---|---|
| `app/Helpers/Decimal.php` | Aritmética exacta de cantidades con escala fija. |
| `app/Validation/InventoryValidator.php` | Cantidades, fechas, tipos e idempotencia. |
| `app/DAO/InventoryDAO.php` | Consultas de existencias, disponibilidad, resúmenes, bloqueos y Kardex. |
| `app/DAO/MovementDAO.php` | Persistencia, folios, detalles, filtros y bloqueos de movimientos. |
| `app/Services/InventoryService.php` | Normalización de filtros, disponibilidad y Kardex. |
| `app/Services/MovementService.php` | Entradas, salidas, transferencias, transacciones, idempotencia y anulaciones. |
| `app/Controllers/Api/InventoryController.php` | Endpoints JSON de existencias y Kardex. |
| `app/Controllers/Api/MovementController.php` | Endpoints JSON de movimientos y compensaciones. |
| `app/Controllers/Web/Inventory/InventoryController.php` | Páginas protegidas del módulo. |

### 6.2 Frontend

| Ruta | Propósito |
|---|---|
| `resources/views/inventory/index.php` | Existencias, resúmenes, filtros y tabla. |
| `resources/views/inventory/kardex.php` | Consulta de Kardex. |
| `resources/views/movements/index.php` | Historial, detalle y modal de anulación. |
| `resources/views/movements/form.php` | Formulario reutilizado por entrada, salida y transferencia. |
| `public/assets/js/inventory-common.js` | Cliente API, escape, paginación, formato y utilidades. |
| `public/assets/js/inventory.js` | Consulta asíncrona de inventario. |
| `public/assets/js/movement-form.js` | Captura y envío de movimientos. |
| `public/assets/js/movements.js` | Historial, detalle y anulación. |
| `public/assets/js/kardex.js` | Consulta y renderizado del Kardex. |

### 6.3 Configuración, SQL y verificación

| Ruta | Propósito |
|---|---|
| `config/inventory.php` | Paginación, límite de detalles, reintentos y prefijos. |
| `database/migrations/005_inventory_movements.sql` | Migración incremental sin eliminación de datos. |
| `bin/inventory-test.php` | Pruebas independientes de MySQL. |
| `bin/check-inventory.php` | Verificación estática y revisión opcional de MySQL. |

## 7. Archivos modificados y motivo

| Ruta | Motivo |
|---|---|
| `.env.example` | Agregar configuración de inventario y concurrencia. |
| `config/app.php` | Actualizar la versión a `0.5.0`. |
| `app/Core/View.php` | Actualizar la versión de respaldo. |
| `app/Core/Database.php` | Agregar reintentos controlados de transacciones. |
| `app/Middleware/PermissionMiddleware.php` | Admitir permisos alternativos separados por `|`. |
| `app/Services/SystemService.php` | Reportar la versión 0.5.0. |
| `app/Controllers/Web/HomeController.php` | Reportar la versión 0.5.0. |
| `routes/web.php` | Registrar existencias, movimientos, formulario y Kardex. |
| `routes/api.php` | Registrar endpoints protegidos del núcleo operativo. |
| `resources/views/layouts/main.php` | Agregar navegación del inventario y scripts por página. |
| `resources/views/layouts/auth.php` | Actualizar la identificación de la etapa. |
| `resources/views/dashboard/index.php` | Agregar accesos según permisos de inventario. |
| `public/assets/css/app.css` | Estilos responsivos del módulo. |
| `database/schema.sql` | Integrar la estructura final para instalaciones nuevas. |
| `database/seeds.sql` | Reutilizar permisos de inventario y su asignación por rol. |
| `database/README.md` | Documentar la migración 005. |
| `bin/smoke-test.php` | Comprobar protección de nuevas páginas y API. |
| `bin/catalogs-test.php` | Adaptar el renderizado a scripts específicos por página. |
| `composer.json` | Agregar `check:inventory` y `test:inventory`. |
| `README.md` | Actualizar instalación, rutas y verificación acumulada. |

## 8. Rutas web

| Método | Ruta | Permiso | Propósito |
|---|---|---|---|
| GET | `/existencias` | `existencias.ver` | Consultar inventario actual. |
| GET | `/movimientos` | `movimientos.ver` | Consultar historial y detalle. |
| GET | `/movimientos/nuevo?tipo=ENTRADA` | `movimientos.crear` | Capturar una entrada. |
| GET | `/movimientos/nuevo?tipo=SALIDA` | `movimientos.crear` | Capturar una salida. |
| GET | `/movimientos/nuevo?tipo=TRANSFERENCIA` | `movimientos.crear` | Capturar una transferencia. |
| GET | `/kardex` | `kardex.ver` | Consultar Kardex por producto y almacén. |

## 9. Endpoints JSON

### 9.1 Existencias

| Método | Ruta | Permiso | Propósito |
|---|---|---|---|
| GET | `/api/existencias` | `existencias.ver` | Lista, resumen, filtros y paginación. |
| GET | `/api/existencias/resumen` | `existencias.ver` | Resumen para filtros determinados. |
| GET | `/api/existencias/opciones` | `existencias.ver` | Productos, categorías y almacenes. |
| GET | `/api/existencias/disponibilidad?warehouse_id=1` | `movimientos.crear` | Stock de productos en un almacén origen. |
| GET | `/api/kardex` | `kardex.ver` | Historial por producto y almacén. |

### 9.2 Movimientos

| Método | Ruta | Permiso | CSRF | Propósito |
|---|---|---|---|---|
| GET | `/api/movimientos` | `movimientos.ver` | No | Historial paginado. |
| GET | `/api/movimientos/opciones` | `movimientos.ver` o `movimientos.crear` | No | Productos, almacenes y usuarios. |
| GET | `/api/movimientos/{id}` | `movimientos.ver` | No | Detalle de un movimiento. |
| POST | `/api/movimientos/entradas` | `movimientos.crear` | Sí | Crear y confirmar entrada. |
| POST | `/api/movimientos/salidas` | `movimientos.crear` | Sí | Crear y confirmar salida. |
| POST | `/api/movimientos/transferencias` | `movimientos.crear` | Sí | Crear y confirmar transferencia. |
| POST | `/api/movimientos/{id}/anulacion` | `movimientos.anular` | Sí | Generar compensación. |

## 10. Ejemplos de solicitudes

### 10.1 Entrada

```http
POST /api/movimientos/entradas
Accept: application/json
Content-Type: application/json
X-CSRF-Token: <token>
Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000
```

```json
{
  "almacen_destino_id": 1,
  "motivo": "Compra a proveedor",
  "observaciones": "Factura 1024",
  "detalles": [
    {"producto_id": 4, "cantidad": "10.000"},
    {"producto_id": 8, "cantidad": "2.500"}
  ]
}
```

### 10.2 Salida

```json
{
  "almacen_origen_id": 1,
  "motivo": "Consumo interno",
  "detalles": [
    {"producto_id": 4, "cantidad": "3.000"}
  ]
}
```

### 10.3 Transferencia

```json
{
  "almacen_origen_id": 1,
  "almacen_destino_id": 2,
  "motivo": "Reabastecimiento de sucursal",
  "observaciones": "Solicitud interna 77",
  "detalles": [
    {"producto_id": 4, "cantidad": "4.000"},
    {"producto_id": 8, "cantidad": "1.250"}
  ]
}
```

### 10.4 Anulación

```http
POST /api/movimientos/25/anulacion
X-CSRF-Token: <token>
Idempotency-Key: 550e8400-e29b-41d4-a716-446655440099
```

```json
{
  "motivo": "Captura duplicada",
  "observaciones": "Autorizada por supervisión"
}
```

## 11. Ejemplos de respuestas

### 11.1 Movimiento creado

```json
{
  "success": true,
  "message": "La transferencia se registró y confirmó correctamente.",
  "data": {
    "movement": {
      "id": 31,
      "folio": "TRA-20261127-000001",
      "tipo": "TRANSFERENCIA",
      "estado": "CONFIRMADO",
      "detalles": []
    },
    "replayed": false
  },
  "errors": []
}
```

Estado HTTP:

```text
201 Created
```

### 11.2 Repetición idempotente

```http
HTTP/1.1 200 OK
Idempotent-Replay: true
```

```json
{
  "success": true,
  "message": "La solicitud ya había sido procesada; se devuelve el movimiento existente.",
  "data": {
    "movement": {"id": 31, "folio": "TRA-20261127-000001"},
    "replayed": true
  },
  "errors": []
}
```

### 11.3 Stock insuficiente

```json
{
  "success": false,
  "message": "Existencia insuficiente para SKU-001 - Producto de ejemplo.",
  "data": null,
  "errors": {
    "product_id": 4,
    "warehouse_id": 1,
    "requested": "12.000",
    "available": "8.500"
  }
}
```

Estado HTTP:

```text
409 Conflict
```

### 11.4 Validación

```json
{
  "success": false,
  "message": "Los datos proporcionados no son válidos.",
  "data": null,
  "errors": {
    "almacen_destino_id": ["El almacén destino debe ser diferente del almacén origen."],
    "detalles.1.producto_id": ["El producto está repetido en el movimiento."]
  }
}
```

Estado HTTP:

```text
422 Unprocessable Entity
```

## 12. Filtros disponibles

### 12.1 Existencias

```text
q
product_id
warehouse_id
category_id
stock_status=all|available|low|out
page
per_page
```

### 12.2 Movimientos

```text
q
type=all|ENTRADA|SALIDA|TRANSFERENCIA
state=all|CONFIRMADO|ANULADO
warehouse_id
product_id
user_id
date_from=AAAA-MM-DD
date_to=AAAA-MM-DD
page
per_page
```

### 12.3 Kardex

```text
product_id             obligatorio
warehouse_id           obligatorio
type=all|ENTRADA|SALIDA|TRANSFERENCIA
date_from=AAAA-MM-DD
date_to=AAAA-MM-DD
page
per_page
```

## 13. RBAC

| Permiso | Alcance |
|---|---|
| `existencias.ver` | Consultar inventario y opciones. |
| `kardex.ver` | Consultar historial por producto y almacén. |
| `movimientos.ver` | Consultar historial y detalle. |
| `movimientos.crear` | Registrar entradas, salidas y transferencias; consultar disponibilidad. |
| `movimientos.anular` | Generar movimientos compensatorios. |

La vista usa estos permisos para decidir qué enlaces o botones mostrar. El servidor vuelve a validarlos antes de ejecutar cada endpoint.

`PermissionMiddleware` admite alternativas separadas por `|`. La ruta de opciones de movimientos acepta:

```text
movimientos.ver|movimientos.crear
```

Esto permite cargar un formulario a un usuario que puede crear movimientos aunque no tenga acceso al historial completo.

## 14. Seguridad aplicada

- Sesión obligatoria.
- Verificación de usuario activo en cada solicitud privada.
- Permisos granulares en servidor.
- CSRF en toda mutación.
- Consultas PDO preparadas.
- Validación de identificadores, fechas, textos y decimales.
- Escape de HTML en vistas PHP y renderizado JavaScript.
- `Idempotency-Key` para evitar duplicación accidental.
- Restricciones únicas y `CHECK` en la base.
- Bloqueos `FOR UPDATE`.
- Actualización condicionada de salidas.
- Transacciones con `ROLLBACK`.
- Bitácora en la misma transacción.
- Respuestas privadas con `Cache-Control: no-store`.
- Errores internos sin trazas al usuario.
- Registros históricos inmutables.

## 15. Configuración

Variables añadidas:

```dotenv
INVENTORY_DEFAULT_PER_PAGE=15
INVENTORY_MAX_PER_PAGE=100
MOVEMENT_MAX_ITEMS=100
MOVEMENT_DEADLOCK_RETRIES=3
```

Significado:

| Variable | Descripción |
|---|---|
| `INVENTORY_DEFAULT_PER_PAGE` | Filas predeterminadas en inventario e historial. |
| `INVENTORY_MAX_PER_PAGE` | Máximo aceptado desde query string. |
| `MOVEMENT_MAX_ITEMS` | Máximo de productos en una sola operación. |
| `MOVEMENT_DEADLOCK_RETRIES` | Intentos totales ante deadlock o lock timeout. |

## 16. Instalación nueva

```powershell
cd C:\xampp\htdocs\sigimo
composer install
Copy-Item .env.example .env
composer app:key
```

Configura `.env`, después crea la base:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

Crea el administrador:

```powershell
composer db:admin
```

## 17. Actualización desde la Etapa 04

1. Conserva `.env` y la base existente.
2. Reemplaza o actualiza el código.
3. Ejecuta:

```powershell
composer install
composer dump-autoload -o
```

4. Agrega las variables de inventario a `.env`.
5. Aplica únicamente la migración incremental:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\005_inventory_movements.sql
```

6. Actualiza las semillas idempotentes:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

No ejecutes `schema.sql` sobre una base que ya contiene información porque ese archivo recrea las tablas.

## 18. Verificación

### 18.1 Comprobaciones sin base de datos

```powershell
composer check
composer check:auth
composer check:catalogs
composer check:inventory
composer test
```

### 18.2 Comprobaciones con MySQL

```powershell
php bin/check.php --db
php bin/check-auth.php --db
php bin/check-catalogs.php --db
php bin/check-inventory.php --db
```

### 18.3 Verificación funcional manual

1. Inicia sesión con un usuario que posea los permisos requeridos.
2. Abre `/existencias` y confirma que aparecen productos y almacenes activos.
3. Registra una entrada con dos productos.
4. Comprueba el aumento de cantidades.
5. Registra una salida menor o igual al stock.
6. Intenta una salida superior al stock y confirma HTTP `409` sin cambios parciales.
7. Registra una transferencia entre dos almacenes diferentes.
8. Comprueba el descuento y aumento correspondientes.
9. Consulta `/movimientos` y abre el detalle.
10. Consulta `/kardex` para cada almacén afectado.
11. Anula un movimiento que todavía puede revertirse.
12. Confirma que existe un compensatorio, el original está `ANULADO` y el saldo neto se restauró.
13. Reenvía exactamente la misma solicitud con la misma clave de idempotencia y comprueba que no se crea una segunda fila.
14. Reutiliza la clave con una cantidad distinta y comprueba HTTP `409`.
15. Revisa la bitácora administrativa.

## 19. Errores frecuentes y soluciones

### 19.1 `could not find driver`

Causa: `pdo_mysql` no está habilitado.

Solución en XAMPP:

1. Abre `C:\xampp\php\php.ini`.
2. Habilita `extension=pdo_mysql`.
3. Reinicia Apache.
4. Verifica con `php -m | findstr pdo_mysql`.

### 19.2 Tabla o columna inexistente

Causa: no se ejecutó la migración 005.

Solución:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\005_inventory_movements.sql
```

### 19.3 Error `403`

Posibles causas:

- Falta el permiso granular.
- El token CSRF expiró.
- La sesión terminó.

Recarga la página, vuelve a iniciar sesión y revisa la asignación de permisos.

### 19.4 Error `409` por stock insuficiente

No es un error técnico. La existencia actual no cubre la cantidad. Registra primero una entrada o reduce la salida.

### 19.5 La anulación no puede completarse

Una entrada o transferencia pudo haberse consumido posteriormente. Para revertirla, el almacén que debe entregar la compensación necesita stock suficiente.

### 19.6 Deadlock o lock timeout

SIGIMO reintenta automáticamente la cantidad configurada. Si persiste:

- Revisa transacciones externas prolongadas.
- Evita modificar manualmente `existencias`.
- Revisa el log de MySQL.
- Mantén corto el número de productos por movimiento.

### 19.7 Repetición de clave de idempotencia

Si la respuesta indica que la clave fue usada para otra solicitud, genera una nueva clave o recarga el formulario. No reutilices una clave después de cambiar el contenido de una operación ya confirmada.

## 20. Criterios de aceptación

La etapa se considera aceptada cuando:

1. La consulta de existencias muestra producto, almacén, cantidad, stock mínimo y valor referencial.
2. Los filtros y la paginación funcionan mediante Fetch sin recarga completa.
3. Una entrada incrementa todas sus cantidades de forma atómica.
4. Una salida válida descuenta todas sus cantidades.
5. Una salida insuficiente no modifica ninguna fila.
6. Una transferencia actualiza origen y destino en una sola transacción.
7. Origen y destino iguales se rechazan.
8. No existen cantidades negativas.
9. Los folios son únicos bajo concurrencia.
10. Los reintentos con la misma clave no duplican movimientos.
11. Una clave reutilizada con contenido distinto se rechaza.
12. Los movimientos confirmados no pueden editarse ni eliminarse.
13. La anulación produce una operación compensatoria y conserva el original.
14. Solo existe una compensación por original.
15. El Kardex refleja deltas y snapshots del almacén seleccionado.
16. Las rutas requieren sesión y permisos.
17. Las mutaciones exigen CSRF.
18. Cada confirmación o anulación genera bitácora.
19. Las pruebas independientes de MySQL finalizan sin fallos.
20. Las pruebas persistentes se ejecutan y documentan en XAMPP antes de marcarlas como aprobadas.

## 21. Issues sugeridos para GitHub

1. `feat(inventory): consultar existencias y resumen por almacén`
2. `feat(movements): registrar entradas transaccionales`
3. `feat(movements): validar salidas y evitar stock negativo`
4. `feat(movements): implementar transferencias con bloqueos`
5. `feat(movements): agregar folios e idempotencia`
6. `feat(movements): anular mediante operaciones compensatorias`
7. `feat(inventory): incorporar Kardex con snapshots`
8. `feat(ui): crear interfaces Fetch para inventario y movimientos`
9. `test(inventory): cubrir decimales, validaciones e idempotencia`
10. `docs(inventory): documentar transacciones y concurrencia`

## 22. Commits sugeridos

```text
feat(inventory): agregar consulta de existencias y Kardex
feat(movements): implementar entradas salidas y transferencias
feat(movements): proteger operaciones con idempotencia
feat(movements): agregar anulaciones compensatorias
feat(ui): crear flujos AJAX de inventario
fix(inventory): conservar filtros e impedir límites incorrectos en entradas
test(inventory): agregar pruebas de validación y reintentos
docs(inventory): documentar la etapa 05
```

Estos mensajes son propuestas. No representan commits realmente ejecutados.

## 23. Limitaciones verificables de esta entrega

El código, las vistas, las rutas, las pruebas independientes y la verificación estática pueden ejecutarse sin MySQL. Sin embargo, para validar realmente bloqueos, `COMMIT`, `ROLLBACK`, restricciones, concurrencia y persistencia se requiere una instancia MySQL/MariaDB con InnoDB y `pdo_mysql`.

Las pruebas que dependan de dicho entorno deben conservar el estado **Pendiente XAMPP** hasta ejecutarse. No deben presentarse como aprobadas basándose únicamente en inspección estática.
