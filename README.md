# SIGIMO

**Sistema Integral de Gestión de Inventario y Movimientos Operativos**

Este repositorio contiene el avance funcional acumulado de las etapas:

1. Análisis y diseño.
2. Configuración y arquitectura base.
3. Autenticación y seguridad.
4. Catálogos y AJAX.

La aplicación utiliza PHP 8.2+ nativo orientado a objetos, MVC/N-Capas, Composer con PSR-4, Apache, MySQL/MariaDB, PDO, DAO, servicios, Helpers, Middleware, Bootstrap 5, JavaScript y un Router personalizado.

## Estado actual

La versión **0.4.0** incorpora:

- Inicio y cierre de sesión con contraseñas protegidas.
- Sesiones seguras, tiempo de inactividad y regeneración del identificador.
- RBAC con roles y permisos granulares.
- Protección CSRF, encabezados defensivos y limitación de intentos de acceso.
- CRUD de usuarios, roles y permisos.
- Bitácora de eventos relevantes.
- CRUD asíncrono de categorías, productos y almacenes.
- Consultas, creación, edición, baja lógica y reactivación mediante Fetch API.
- Búsqueda, filtros y paginación sin recargar completamente la página.
- Validaciones HTML5 y validaciones obligatorias en el servidor.
- Respuestas JSON uniformes y códigos HTTP apropiados.
- Confirmaciones Bootstrap, indicadores de carga y mensajes dinámicos.
- Auditoría de todas las mutaciones de catálogos.
- Reglas que impiden desactivar categorías con productos activos y productos o almacenes con existencias.

Las existencias todavía no pueden modificarse desde la interfaz. Esa funcionalidad corresponde a la etapa 05 y se realizará exclusivamente mediante movimientos transaccionales.

## Requisitos

- Windows 10/11.
- XAMPP con PHP 8.2 o superior, Apache y MySQL/MariaDB.
- Composer 2.
- Extensiones PHP `pdo`, `pdo_mysql`, `session`, `json`, `openssl` y `filter`.
- Git.
- Navegador moderno con Fetch API y JavaScript habilitado.

## Instalación nueva

### 1. Copiar o clonar el proyecto

```powershell
cd C:\xampp\htdocs
git clone URL_DEL_REPOSITORIO sigimo
cd sigimo
```

También puedes extraer el ZIP dentro de `C:\xampp\htdocs\sigimo`.

### 2. Instalar dependencias y generar PSR-4

```powershell
composer install
```

En esta etapa todavía no hay paquetes externos de ejecución. Composer valida PHP y extensiones, y genera `vendor/autoload.php` para el namespace `App\`.

### 3. Crear la configuración local

```powershell
Copy-Item .env.example .env
composer app:key
```

Copia la línea `APP_KEY=...` generada dentro de `.env` y ajusta MySQL.

Configuración local sugerida:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://sigimo.test
SESSION_SECURE_COOKIE=false
HSTS_ENABLED=false
CATALOG_DEFAULT_PER_PAGE=10
CATALOG_MAX_PER_PAGE=100
```

Configuración de producción:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://inventario.example.com
SESSION_SECURE_COOKIE=true
HSTS_ENABLED=true
```

### 4. Crear la base de datos

Desde CMD, en la raíz del proyecto:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

`schema.sql` recrea la base y solo debe usarse en instalaciones nuevas. `seeds.sql` registra roles, permisos, asociaciones RBAC y datos iniciales; no contiene contraseñas.

### 5. Crear el administrador

```powershell
composer db:admin
```

El asistente solicita nombre, correo y contraseña, genera el hash y asigna el rol `Administrador` dentro de una transacción.

### 6. Configurar el Virtual Host

Agrega al final de `C:\xampp\apache\conf\extra\httpd-vhosts.conf`:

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

Comprueba que `httpd.conf` incluya, sin `#` inicial:

```apache
LoadModule rewrite_module modules/mod_rewrite.so
Include conf/extra/httpd-vhosts.conf
```

Agrega en `C:\Windows\System32\drivers\etc\hosts`:

```text
127.0.0.1 sigimo.test
```

Reinicia Apache y abre:

```text
http://sigimo.test/login
```

## Actualización desde la etapa 03

Conserva tu `.env` y la base existente. Después de reemplazar el código:

```powershell
composer install
composer dump-autoload -o
```

Agrega a `.env`, si todavía no existen:

```dotenv
CATALOG_DEFAULT_PER_PAGE=10
CATALOG_MAX_PER_PAGE=100
```

Aplica la migración de índices y vuelve a ejecutar las semillas idempotentes:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\004_catalogs_ajax.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

No vuelvas a ejecutar `schema.sql` sobre una base con información, porque recrea las tablas.

## Verificación

```powershell
composer check
composer check:auth
composer check:catalogs
composer test
```

Con MySQL activo:

```powershell
php bin/check.php --db
php bin/check-auth.php --db
php bin/check-catalogs.php --db
```

Resultados de las suites independientes de MySQL incluidas en esta entrega:

- Seguridad: **28/28**.
- Catálogos: **32/32**.
- Pruebas rápidas de aplicación: **52/52**.
- Total: **112 comprobaciones, 0 fallos**.

Las comprobaciones de persistencia real deben ejecutarse en XAMPP con `pdo_mysql`, MySQL/MariaDB y las migraciones aplicadas.

## Comandos disponibles

| Comando | Propósito |
|---|---|
| `composer install` | Valida la plataforma y genera el autoload PSR-4. |
| `composer serve` | Inicia el servidor integrado de PHP para desarrollo. |
| `composer check` | Comprueba los requisitos generales. |
| `composer check:auth` | Comprueba autenticación, RBAC y bitácora. |
| `composer check:catalogs` | Comprueba archivos, rutas, permisos, Fetch y SQL de catálogos. |
| `composer test:security` | Ejecuta 28 pruebas de sesión, CSRF y contraseña. |
| `composer test:catalogs` | Ejecuta 32 pruebas de validación, rutas y vistas. |
| `composer test:smoke` | Ejecuta 52 pruebas rápidas de HTTP y Router. |
| `composer test` | Ejecuta las tres suites anteriores. |
| `composer app:key` | Genera una clave aleatoria para `APP_KEY`. |
| `composer db:admin` | Crea un administrador seguro. |
| `composer security:cleanup` | Elimina intentos de acceso antiguos. |

## Rutas web de catálogos

| Método | Ruta | Permiso | Propósito |
|---|---|---|---|
| GET | `/categorias` | `categorias.ver` | Interfaz asíncrona de categorías. |
| GET | `/productos` | `productos.ver` | Interfaz asíncrona de productos. |
| GET | `/almacenes` | `almacenes.ver` | Interfaz asíncrona de almacenes. |

Estas páginas entregan el contenedor HTML. Los registros se obtienen y modifican mediante JSON.

## Endpoints JSON de categorías

| Método | Ruta | Permiso | Resultado |
|---|---|---|---|
| GET | `/api/categorias` | `categorias.ver` | Lista paginada. |
| GET | `/api/categorias/{id}` | `categorias.ver` | Detalle. |
| POST | `/api/categorias` | `categorias.crear` + CSRF | Crear. |
| PUT | `/api/categorias/{id}` | `categorias.editar` + CSRF | Editar. |
| DELETE | `/api/categorias/{id}` | `categorias.eliminar` + CSRF | Desactivar. |
| PUT | `/api/categorias/{id}/reactivar` | `categorias.eliminar` + CSRF | Reactivar. |

## Endpoints JSON de productos

| Método | Ruta | Permiso | Resultado |
|---|---|---|---|
| GET | `/api/productos` | `productos.ver` | Lista paginada. |
| GET | `/api/productos/opciones` | `productos.ver` | Categorías y unidades. |
| GET | `/api/productos/{id}` | `productos.ver` | Detalle. |
| POST | `/api/productos` | `productos.crear` + CSRF | Crear. |
| PUT | `/api/productos/{id}` | `productos.editar` + CSRF | Editar. |
| DELETE | `/api/productos/{id}` | `productos.eliminar` + CSRF | Desactivar. |
| PUT | `/api/productos/{id}/reactivar` | `productos.eliminar` + CSRF | Reactivar. |

## Endpoints JSON de almacenes

| Método | Ruta | Permiso | Resultado |
|---|---|---|---|
| GET | `/api/almacenes` | `almacenes.ver` | Lista paginada. |
| GET | `/api/almacenes/opciones` | `almacenes.ver` | Responsables disponibles. |
| GET | `/api/almacenes/{id}` | `almacenes.ver` | Detalle. |
| POST | `/api/almacenes` | `almacenes.crear` + CSRF | Crear. |
| PUT | `/api/almacenes/{id}` | `almacenes.editar` + CSRF | Editar. |
| DELETE | `/api/almacenes/{id}` | `almacenes.eliminar` + CSRF | Desactivar. |
| PUT | `/api/almacenes/{id}/reactivar` | `almacenes.eliminar` + CSRF | Reactivar. |

## Parámetros de consulta

Todos los listados aceptan:

```text
q
status=all|active|inactive
page
per_page
```

Productos agrega:

```text
category_id
```

Almacenes agrega:

```text
responsible_id
```

Ejemplo:

```text
GET /api/productos?q=cable&status=active&category_id=2&page=1&per_page=25
```

## Contrato JSON

Respuesta correcta:

```json
{
  "success": true,
  "message": "Productos obtenidos correctamente.",
  "data": {
    "items": [],
    "meta": {
      "total": 0,
      "page": 1,
      "per_page": 10,
      "last_page": 1,
      "has_previous": false,
      "has_next": false
    }
  },
  "errors": []
}
```

Error de validación:

```json
{
  "success": false,
  "message": "Los datos proporcionados no son válidos.",
  "data": null,
  "errors": {
    "sku": ["Ya existe un producto con ese SKU."]
  }
}
```

Códigos principales:

- `200`: consulta, actualización, baja o reactivación correcta.
- `201`: creación correcta.
- `401`: sesión ausente o vencida.
- `403`: permiso insuficiente o CSRF inválido.
- `404`: registro inexistente.
- `409`: conflicto con integridad o estado operativo.
- `422`: validación de campos.
- `500`: error interno controlado.

## Reglas de negocio implementadas

- El nombre de categoría es único.
- El SKU se normaliza a mayúsculas y es único.
- El código de almacén se normaliza a mayúsculas y es único.
- Los precios y existencias mínimas no pueden ser negativos.
- Un producto solo puede utilizar una categoría activa.
- Un responsable de almacén debe ser un usuario activo.
- No se realizan eliminaciones físicas.
- Una categoría con productos activos no puede desactivarse.
- Un producto con existencias no puede desactivarse.
- Un almacén con existencias no puede desactivarse.
- Un producto no puede reactivarse si su categoría permanece inactiva.
- Un almacén no puede reactivarse con un responsable inactivo.
- El CRUD de productos no modifica existencias.
- Las mutaciones se ejecutan dentro de transacciones y se registran en bitácora.

## Flujo AJAX seguro

```text
Página protegida por AuthMiddleware y PermissionMiddleware
  -> catalog-crud.js
  -> fetch() con Accept: application/json
  -> credentials: same-origin
  -> X-CSRF-Token en POST, PUT y DELETE
  -> Router /api
  -> AuthMiddleware
  -> PermissionMiddleware
  -> CsrfMiddleware
  -> Controller API
  -> Service con reglas y transacción
  -> DAO con consultas preparadas
  -> MySQL/MariaDB
  -> Bitácora
  -> JSON
  -> actualización dinámica de tabla, mensajes y paginación
```

## Estructura añadida en la etapa 04

```text
app/
├── Controllers/
│   ├── Api/
│   │   ├── AbstractApiController.php
│   │   ├── CategoryController.php
│   │   ├── ProductController.php
│   │   └── WarehouseController.php
│   └── Web/Catalogs/CatalogController.php
├── DAO/
│   ├── CategoryDAO.php
│   ├── ProductDAO.php
│   └── WarehouseDAO.php
├── Services/
│   ├── CategoryService.php
│   ├── ProductService.php
│   └── WarehouseService.php
└── Validation/CatalogValidator.php

config/catalogs.php
database/migrations/004_catalogs_ajax.sql
public/assets/js/catalog-crud.js
resources/views/catalogs/
├── categories/index.php
├── products/index.php
└── warehouses/index.php
```

## Seguridad

- El ocultamiento de botones solo mejora la interfaz; cada endpoint vuelve a comprobar el permiso.
- Las mutaciones requieren sesión, permiso y token CSRF.
- Los valores del cliente se validan nuevamente en PHP.
- Los DAO utilizan PDO y consultas preparadas.
- Los datos insertados dinámicamente en HTML se escapan antes de utilizar `innerHTML`.
- Las bajas son lógicas y mantienen relaciones históricas.
- Los errores internos y las credenciales no se devuelven al navegador.
- En producción utiliza HTTPS, `APP_DEBUG=false`, cookies seguras y HSTS.

## Documentación

- `docs/01-analisis-diseno.md`
- `docs/02-configuracion-arquitectura-base.md`
- `docs/03-autenticacion-seguridad.md`
- `docs/04-catalogos-ajax.md`
- `docs/api/catalogos.md`
- `docs/seguridad/04-catalogos-ajax.md`
- `docs/pruebas/04-matriz-pruebas.md`
- `docs/pruebas/04-resultados-verificacion.txt`

## Próxima etapa

La etapa 05 implementará existencias, entradas, salidas, transferencias, bloqueo de registros, transacciones operativas y Kardex. El CRUD de productos continuará sin modificar cantidades directamente.
