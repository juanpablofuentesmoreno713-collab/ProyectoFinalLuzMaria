# SIGIMO

**Sistema Integral de Gestión de Inventario y Movimientos Operativos**

Proyecto académico acumulado con las siguientes etapas:

1. Análisis y diseño.
2. Configuración y arquitectura base.
3. Autenticación y seguridad.
4. Catálogos y AJAX.
5. Inventario y movimientos.

La aplicación usa PHP 8.2+ nativo orientado a objetos, MVC/N-Capas, Composer y PSR-4, Apache, MySQL/MariaDB, PDO, DAO, servicios, Helpers, Middleware, Bootstrap 5, JavaScript, Fetch API y un Router personalizado.

## Estado actual

La versión **0.5.0** incorpora:

- Autenticación, sesiones seguras, perfil y cambio de contraseña.
- RBAC con usuarios, roles y permisos granulares.
- CSRF, encabezados defensivos, limitación de intentos y bitácora.
- CRUD AJAX de categorías, productos y almacenes.
- Consulta de existencias por producto y almacén.
- Filtros de productos disponibles, stock bajo y agotados.
- Resumen y valor referencial del inventario.
- Entradas, salidas y transferencias multiproducto.
- Transacciones con `COMMIT` y `ROLLBACK`.
- Bloqueo de filas y actualizaciones condicionadas para impedir stock negativo.
- Reintentos limitados ante deadlocks y lock timeouts.
- Folios secuenciales diarios.
- Idempotencia contra dobles clics y reintentos de red.
- Historial inmutable y anulaciones mediante movimientos compensatorios.
- Kardex por producto y almacén con snapshots de stock.
- Interfaces Bootstrap y Fetch API sin recarga completa.
- Pruebas de seguridad, catálogos, inventario y Router.

El CRUD de productos no modifica cantidades. Toda existencia cambia únicamente mediante un movimiento confirmado o su compensación.

## Requisitos

- Windows 10/11.
- XAMPP con PHP 8.2 o superior, Apache y MySQL/MariaDB.
- Composer 2.
- Extensiones `pdo`, `pdo_mysql`, `session`, `json`, `openssl` y `filter`.
- Git.
- Navegador moderno con Fetch API y JavaScript.

## Instalación nueva

### 1. Obtener el proyecto

```powershell
cd C:\xampp\htdocs
git clone URL_DEL_REPOSITORIO sigimo
cd sigimo
```

También puedes extraer el ZIP como:

```text
C:\xampp\htdocs\sigimo
```

### 2. Instalar dependencias y autoload

```powershell
composer install
```

Composer valida PHP y extensiones y genera `vendor/autoload.php` para el namespace `App\`.

### 3. Configurar el entorno

```powershell
Copy-Item .env.example .env
composer app:key
```

Copia la línea generada `APP_KEY=...` a `.env` y configura MySQL.

Valores locales sugeridos:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://sigimo.test
SESSION_SECURE_COOKIE=false
HSTS_ENABLED=false

CATALOG_DEFAULT_PER_PAGE=10
CATALOG_MAX_PER_PAGE=100

INVENTORY_DEFAULT_PER_PAGE=15
INVENTORY_MAX_PER_PAGE=100
MOVEMENT_MAX_ITEMS=100
MOVEMENT_DEADLOCK_RETRIES=3
```

En producción:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://inventario.example.com
SESSION_SECURE_COOKIE=true
HSTS_ENABLED=true
```

### 4. Crear la base

Desde CMD en la raíz del proyecto:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

`schema.sql` recrea la base y se usa solo para instalaciones nuevas. `seeds.sql` es idempotente y no contiene contraseñas.

### 5. Crear el administrador

```powershell
composer db:admin
```

### 6. Configurar Virtual Host

Agrega a `C:\xampp\apache\conf\extra\httpd-vhosts.conf`:

```apache
<VirtualHost *:80>
    ServerName sigimo.test
    DocumentRoot "C:/xampp/htdocs/sigimo/public"

    <Directory "C:/xampp/htdocs/sigimo/public">
        Options FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog "logs/sigimo-error.log"
    CustomLog "logs/sigimo-access.log" combined
</VirtualHost>
```

Comprueba en `httpd.conf`:

```apache
LoadModule rewrite_module modules/mod_rewrite.so
Include conf/extra/httpd-vhosts.conf
```

Agrega a `C:\Windows\System32\drivers\etc\hosts`:

```text
127.0.0.1 sigimo.test
```

Reinicia Apache y abre:

```text
http://sigimo.test/login
```

## Actualización desde la Etapa 04

Conserva tu `.env` y la base existente. Después de reemplazar el código:

```powershell
cd C:\xampp\htdocs\sigimo
composer install
composer dump-autoload -o
```

Agrega a `.env`:

```dotenv
INVENTORY_DEFAULT_PER_PAGE=15
INVENTORY_MAX_PER_PAGE=100
MOVEMENT_MAX_ITEMS=100
MOVEMENT_DEADLOCK_RETRIES=3
```

Aplica la migración:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\005_inventory_movements.sql
```

Actualiza las semillas:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

No vuelvas a ejecutar `schema.sql` sobre una base con información.

## Verificación

Sin MySQL:

```powershell
composer check
composer check:auth
composer check:catalogs
composer check:inventory
composer test
```

Con MySQL activo:

```powershell
php bin/check.php --db
php bin/check-auth.php --db
php bin/check-catalogs.php --db
php bin/check-inventory.php --db
```

Resultados de las suites independientes de MySQL incluidas en esta entrega:

- Seguridad: **28/28**.
- Catálogos: **32/32**.
- Inventario: **37/37**.
- Pruebas rápidas: **62/62**.
- Total: **159 comprobaciones, 0 fallos**.

Las operaciones persistentes, transacciones y pruebas de concurrencia deben ejecutarse en XAMPP con `pdo_mysql` y MySQL/MariaDB antes de marcarse como aprobadas.

## Comandos

| Comando | Propósito |
|---|---|
| `composer install` | Instala dependencias y genera autoload PSR-4. |
| `composer serve` | Inicia el servidor integrado de PHP. |
| `composer check` | Verifica requisitos generales. |
| `composer check:auth` | Verifica autenticación, RBAC y bitácora. |
| `composer check:catalogs` | Verifica catálogos y AJAX. |
| `composer check:inventory` | Verifica archivos, SQL, rutas y controles de inventario. |
| `composer test:security` | Ejecuta 28 pruebas de seguridad. |
| `composer test:catalogs` | Ejecuta 32 pruebas de catálogos. |
| `composer test:inventory` | Ejecuta 37 pruebas de inventario. |
| `composer test:smoke` | Ejecuta 62 pruebas rápidas. |
| `composer test` | Ejecuta las cuatro suites. |
| `composer app:key` | Genera `APP_KEY`. |
| `composer db:admin` | Crea un administrador seguro. |
| `composer security:cleanup` | Elimina intentos de login antiguos. |

## Navegación web principal

| Ruta | Permiso | Propósito |
|---|---|---|
| `/categorias` | `categorias.ver` | Administrar categorías. |
| `/productos` | `productos.ver` | Administrar productos. |
| `/almacenes` | `almacenes.ver` | Administrar almacenes. |
| `/existencias` | `existencias.ver` | Consultar inventario. |
| `/movimientos` | `movimientos.ver` | Consultar historial. |
| `/movimientos/nuevo?tipo=ENTRADA` | `movimientos.crear` | Registrar entrada. |
| `/movimientos/nuevo?tipo=SALIDA` | `movimientos.crear` | Registrar salida. |
| `/movimientos/nuevo?tipo=TRANSFERENCIA` | `movimientos.crear` | Registrar transferencia. |
| `/kardex` | `kardex.ver` | Consultar Kardex. |

## Endpoints de inventario

| Método | Ruta | Permiso | Propósito |
|---|---|---|---|
| GET | `/api/existencias` | `existencias.ver` | Lista y resumen. |
| GET | `/api/existencias/resumen` | `existencias.ver` | Resumen filtrado. |
| GET | `/api/existencias/opciones` | `existencias.ver` | Opciones de filtro. |
| GET | `/api/existencias/disponibilidad` | `movimientos.crear` | Stock del almacén origen. |
| GET | `/api/kardex` | `kardex.ver` | Kardex paginado. |

## Endpoints de movimientos

| Método | Ruta | Permiso | CSRF | Propósito |
|---|---|---|---|---|
| GET | `/api/movimientos` | `movimientos.ver` | No | Historial. |
| GET | `/api/movimientos/opciones` | `movimientos.ver` o `movimientos.crear` | No | Opciones. |
| GET | `/api/movimientos/{id}` | `movimientos.ver` | No | Detalle. |
| POST | `/api/movimientos/entradas` | `movimientos.crear` | Sí | Confirmar entrada. |
| POST | `/api/movimientos/salidas` | `movimientos.crear` | Sí | Confirmar salida. |
| POST | `/api/movimientos/transferencias` | `movimientos.crear` | Sí | Confirmar transferencia. |
| POST | `/api/movimientos/{id}/anulacion` | `movimientos.anular` | Sí | Crear compensación. |

## Ejemplo de movimiento

```javascript
const response = await fetch('/api/movimientos/transferencias', {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content,
        'Idempotency-Key': crypto.randomUUID(),
    },
    body: JSON.stringify({
        almacen_origen_id: 1,
        almacen_destino_id: 2,
        motivo: 'Reubicación operativa',
        detalles: [
            {producto_id: 1, cantidad: '2.000'}
        ],
    }),
});

const payload = await response.json();
```

## Flujo transaccional

```text
Solicitud autenticada
  → permiso granular
  → CSRF
  → validación
  → BEGIN
  → bloquear almacenes y productos
  → crear/bloquear existencias en orden estable
  → generar folio
  → insertar cabecera
  → actualizar cantidades
  → insertar detalles y snapshots
  → registrar bitácora
  → COMMIT
```

Ante error:

```text
ROLLBACK
```

## Concurrencia e idempotencia

- `SELECT ... FOR UPDATE` serializa las filas afectadas.
- Las salidas usan `cantidad >= :solicitada` en el `UPDATE`.
- `CHECK (cantidad >= 0)` protege la tabla.
- Los IDs se ordenan para reducir deadlocks.
- Los errores MySQL 1205, 1213 y SQLSTATE 40001 se reintentan según configuración.
- Los folios se generan con `folio_secuencias`, no con `MAX()`.
- `UNIQUE (usuario_id, idempotency_key)` evita duplicados.
- La repetición solo es válida si el contenido lógico coincide.

## Anulaciones

Los movimientos confirmados no se editan ni eliminan. Una anulación crea:

- salida para revertir una entrada;
- entrada para revertir una salida;
- transferencia inversa para revertir una transferencia.

El original cambia a `ANULADO` y permanece relacionado con el compensatorio.

## Reglas principales

- Una cantidad debe ser positiva.
- Un producto no puede repetirse en el mismo movimiento.
- Origen y destino deben ser diferentes.
- Nuevas operaciones requieren productos, categorías y almacenes activos.
- Las existencias nunca pueden ser negativas.
- Una operación multiproducto confirma o revierte completa.
- Solo puede existir una compensación por original.
- Un compensatorio no puede anularse directamente.
- El Kardex conserva originales y compensaciones.
- El CRUD de productos nunca modifica `existencias`.

## Estructura añadida en la Etapa 05

```text
app/
├── Controllers/
│   ├── Api/
│   │   ├── InventoryController.php
│   │   └── MovementController.php
│   └── Web/Inventory/InventoryController.php
├── DAO/
│   ├── InventoryDAO.php
│   └── MovementDAO.php
├── Helpers/Decimal.php
├── Services/
│   ├── InventoryService.php
│   └── MovementService.php
└── Validation/InventoryValidator.php

config/inventory.php
database/migrations/005_inventory_movements.sql
public/assets/js/
├── inventory-common.js
├── inventory.js
├── kardex.js
├── movement-form.js
└── movements.js
resources/views/
├── inventory/
│   ├── index.php
│   └── kardex.php
└── movements/
    ├── form.php
    └── index.php
```

## Seguridad

- Cada ruta valida permisos en el servidor.
- Las mutaciones exigen CSRF.
- PDO usa consultas preparadas.
- Los valores se escapan en PHP y JavaScript.
- Los movimientos son inmutables.
- La bitácora forma parte de la transacción.
- Los errores internos no se muestran al usuario.
- En producción usa HTTPS, `APP_DEBUG=false`, cookies seguras y HSTS.

## Documentación

- `docs/05-inventario-movimientos.md`
- `docs/api/inventario-movimientos.md`
- `docs/seguridad/05-inventario-concurrencia.md`
- `docs/manual-usuario/05-inventario-movimientos.md`
- `docs/pruebas/05-matriz-pruebas.md`
- `docs/pruebas/05-resultados-verificacion.txt`

## Próxima etapa

La etapa 06 incorporará PHPMailer, recuperación y confirmación de contraseña por correo, además de un `CookieHelper` para preferencias no sensibles.
