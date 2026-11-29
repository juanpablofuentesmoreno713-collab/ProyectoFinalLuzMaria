# SIGIMO — Etapa 04: Catálogos y AJAX

## 1. Identificación de la fase

| Elemento | Valor |
|---|---|
| Proyecto | SIGIMO — Sistema Integral de Gestión de Inventario y Movimientos Operativos |
| Fase | 04 — Catálogos y AJAX |
| Versión acumulada | 0.4.0 |
| Entregable | Administración asíncrona de categorías, productos y almacenes |
| Backend | PHP 8.2+ nativo, POO, MVC/N-Capas, PDO y DAO |
| Frontend | HTML5, Bootstrap 5, JavaScript y Fetch API |
| Seguridad reutilizada | Sesiones, RBAC, Middleware, CSRF y bitácora de la etapa 03 |
| Base de datos | MySQL/MariaDB con InnoDB |

## 2. Objetivo de la fase

Implementar los catálogos maestros de categorías, productos y almacenes sin romper la arquitectura construida en las etapas anteriores. Cada catálogo debe permitir consultar, buscar, filtrar, paginar, registrar, editar, desactivar y reactivar registros desde interfaces Bootstrap que consumen endpoints JSON mediante Fetch API, sin recargar completamente la página.

El acceso se protege en dos niveles:

1. La página web requiere sesión y permiso de consulta.
2. Cada endpoint JSON vuelve a validar sesión, permiso específico y, para mutaciones, token CSRF.

La fase no modifica existencias. El stock únicamente se consulta como dato informativo para aplicar reglas de baja lógica; su actualización se reserva para movimientos transaccionales de la etapa 05.

## 3. Alcance implementado

### 3.1 Categorías

- Listado paginado.
- Búsqueda por nombre o descripción.
- Filtro por estado.
- Creación.
- Consulta individual.
- Edición.
- Baja lógica.
- Reactivación.
- Nombre único.
- Bloqueo de desactivación cuando existen productos activos asociados.
- Registro de mutaciones en bitácora.

### 3.2 Productos

- Listado paginado.
- Búsqueda por SKU, nombre o descripción.
- Filtro por categoría y estado.
- Creación.
- Consulta individual.
- Edición.
- Baja lógica.
- Reactivación.
- SKU único y normalizado a mayúsculas.
- Categoría obligatoria y activa.
- Unidad de medida tomada de configuración.
- Precio unitario no negativo, con dos decimales.
- Stock mínimo no negativo, con tres decimales.
- Consulta informativa del stock total.
- Bloqueo de desactivación si existe stock.
- Bloqueo de reactivación si la categoría permanece inactiva.
- Prohibición de modificar existencias desde el CRUD.
- Registro de mutaciones en bitácora.

### 3.3 Almacenes

- Listado paginado.
- Búsqueda por código, nombre, ubicación o responsable.
- Filtro por responsable y estado.
- Creación.
- Consulta individual.
- Edición.
- Baja lógica.
- Reactivación.
- Código único y normalizado a mayúsculas.
- Responsable opcional, pero debe ser un usuario activo cuando se asigne.
- Consulta informativa del stock total y productos con stock.
- Bloqueo de desactivación si contiene existencias.
- Bloqueo de reactivación si su responsable está inactivo.
- Registro de mutaciones en bitácora.

## 4. Conceptos aplicados

### 4.1 Separación MVC y N-Capas

```text
Vista Bootstrap
    ↓
JavaScript catalog-crud.js
    ↓ Fetch JSON
Router
    ↓
Middleware de sesión, autenticación, permiso y CSRF
    ↓
Controller API
    ↓
Service
    ↓
DAO
    ↓
PDO / MySQL
```

Responsabilidades:

- **Vista:** presenta formularios, filtros, tablas, modales y permisos visuales.
- **JavaScript:** coordina Fetch, indicadores de carga, renderizado, errores y paginación.
- **Controller API:** interpreta la solicitud HTTP y forma respuestas JSON.
- **Service:** aplica reglas de negocio, transacciones y auditoría.
- **DAO:** ejecuta consultas SQL preparadas y transforma filas.
- **Middleware:** aplica controles transversales antes del controlador.

### 4.2 API REST pragmática

Los recursos usan métodos HTTP según su intención:

- `GET`: consultar.
- `POST`: crear.
- `PUT`: actualizar o reactivar.
- `DELETE`: realizar baja lógica.

`DELETE` no elimina filas físicamente. Cambia `activo` a `0` para preservar la integridad histórica.

### 4.3 Fetch API

Todas las operaciones de catálogo se realizan con `fetch()` y JSON. El navegador conserva la cookie de sesión con:

```javascript
credentials: 'same-origin'
```

Las mutaciones agregan:

```http
X-CSRF-Token: <token de la sesión>
Content-Type: application/json
Accept: application/json
```

### 4.4 RBAC granular

Permisos utilizados:

```text
categorias.ver
categorias.crear
categorias.editar
categorias.eliminar

productos.ver
productos.crear
productos.editar
productos.eliminar

almacenes.ver
almacenes.crear
almacenes.editar
almacenes.eliminar
```

El permiso `*.eliminar` administra el ciclo de estado: desactivación y reactivación. No autoriza borrado físico.

### 4.5 Validación doble

La validación HTML5 mejora la experiencia, pero no se considera control de seguridad. PHP vuelve a validar:

- Tipo de dato.
- Longitud.
- Formato.
- Identificadores positivos.
- Escala decimal.
- Opciones permitidas.
- Unicidad.
- Estado de entidades relacionadas.
- Reglas de integridad operativa.

### 4.6 Transacciones y bitácora

Las mutaciones se ejecutan dentro de `Database::transaction()`. El cambio y la entrada de auditoría forman parte de la misma transacción, por lo que un fallo provoca `ROLLBACK`.

## 5. Archivos creados

### 5.1 Backend

| Ruta | Propósito |
|---|---|
| `app/Validation/CatalogValidator.php` | Validaciones reutilizables para texto, código, decimal, ID y opciones. |
| `app/DAO/CategoryDAO.php` | Consultas preparadas de categorías. |
| `app/DAO/ProductDAO.php` | Consultas preparadas de productos y stock informativo. |
| `app/DAO/WarehouseDAO.php` | Consultas preparadas de almacenes, responsables y stock informativo. |
| `app/Services/CategoryService.php` | Reglas, transacciones y auditoría de categorías. |
| `app/Services/ProductService.php` | Reglas, transacciones y auditoría de productos. |
| `app/Services/WarehouseService.php` | Reglas, transacciones y auditoría de almacenes. |
| `app/Controllers/Api/AbstractApiController.php` | Respuestas, paginación, estado e identificación del actor. |
| `app/Controllers/Api/CategoryController.php` | Endpoints JSON de categorías. |
| `app/Controllers/Api/ProductController.php` | Endpoints JSON de productos. |
| `app/Controllers/Api/WarehouseController.php` | Endpoints JSON de almacenes. |
| `app/Controllers/Web/Catalogs/CatalogController.php` | Entrega las páginas protegidas de catálogos. |

### 5.2 Frontend

| Ruta | Propósito |
|---|---|
| `resources/views/catalogs/categories/index.php` | Tabla, filtros y modales de categorías. |
| `resources/views/catalogs/products/index.php` | Tabla, filtros y modales de productos. |
| `resources/views/catalogs/warehouses/index.php` | Tabla, filtros y modales de almacenes. |
| `public/assets/js/catalog-crud.js` | Controlador reutilizable de Fetch/AJAX para los tres módulos. |

### 5.3 Configuración, SQL y verificación

| Ruta | Propósito |
|---|---|
| `config/catalogs.php` | Paginación y unidades de medida permitidas. |
| `database/migrations/004_catalogs_ajax.sql` | Índices adicionales para búsquedas y filtros. |
| `bin/catalogs-test.php` | Pruebas independientes de validación, rutas y vistas. |
| `bin/check-catalogs.php` | Verificación estática y comprobación opcional contra MySQL. |

## 6. Archivos modificados y motivo

| Ruta | Motivo |
|---|---|
| `.env.example` | Agregar límites de paginación de catálogos. |
| `config/app.php` | Actualizar la versión a `0.4.0`. |
| `app/Core/View.php` | Actualizar versión de respaldo. |
| `app/Services/SystemService.php` | Reportar versión `0.4.0` en diagnóstico. |
| `routes/web.php` | Registrar páginas protegidas de catálogos. |
| `routes/api.php` | Registrar endpoints JSON y Middleware por permiso. |
| `resources/views/layouts/main.php` | Agregar meta CSRF, navegación y script de catálogos. |
| `resources/views/dashboard/index.php` | Mostrar accesos de la etapa 04. |
| `public/assets/css/app.css` | Estilos de tablas, estados, carga y acciones. |
| `public/assets/js/app.js` | Actualizar descripción del frontend común. |
| `database/schema.sql` | Integrar índices de la etapa 04 en instalaciones nuevas. |
| `database/seeds.sql` | Aclarar que `*.eliminar` gestiona baja/reactivación. |
| `database/README.md` | Documentar orden de instalación y migraciones. |
| `bin/check.php` | Incorporar archivos obligatorios de esta fase. |
| `bin/smoke-test.php` | Verificar protección de páginas y API de catálogos. |
| `composer.json` | Agregar scripts de verificación y pruebas. |
| `README.md` | Documentar instalación, actualización, API y reglas. |

## 7. Modelo de datos utilizado

La fase reutiliza las tablas creadas previamente:

```text
categorias
productos
almacenes
usuarios
existencias
bitacora
permisos
rol_permiso
usuario_rol
```

Relaciones relevantes:

```text
categorias 1 ─── N productos
usuarios   1 ─── N almacenes (responsable opcional)
productos  1 ─── N existencias
almacenes  1 ─── N existencias
```

Restricciones ya presentes:

```text
UNIQUE categorias.nombre
UNIQUE productos.sku
UNIQUE almacenes.codigo
CHECK productos.precio_unitario >= 0
CHECK productos.stock_minimo >= 0
```

Índices agregados por la migración:

```text
idx_productos_activo_nombre
idx_productos_categoria_activo_nombre
idx_almacenes_activo_codigo
```

La migración comprueba `information_schema.statistics` antes de crear cada índice para poder ejecutarse más de una vez.

## 8. Rutas web

| Método | Ruta | Middleware principal | Permiso |
|---|---|---|---|
| GET | `/categorias` | sesión, autenticación, no-cache | `categorias.ver` |
| GET | `/productos` | sesión, autenticación, no-cache | `productos.ver` |
| GET | `/almacenes` | sesión, autenticación, no-cache | `almacenes.ver` |

La página no contiene registros estáticos. Solo entrega el contenedor y las capacidades del usuario mediante atributos `data-*`.

## 9. Endpoints JSON

### 9.1 Categorías

| Método | Ruta | Permiso | CSRF | Código correcto |
|---|---|---|---|---|
| GET | `/api/categorias` | `categorias.ver` | No | 200 |
| GET | `/api/categorias/{id}` | `categorias.ver` | No | 200 |
| POST | `/api/categorias` | `categorias.crear` | Sí | 201 |
| PUT | `/api/categorias/{id}` | `categorias.editar` | Sí | 200 |
| DELETE | `/api/categorias/{id}` | `categorias.eliminar` | Sí | 200 |
| PUT | `/api/categorias/{id}/reactivar` | `categorias.eliminar` | Sí | 200 |

### 9.2 Productos

| Método | Ruta | Permiso | CSRF | Código correcto |
|---|---|---|---|---|
| GET | `/api/productos` | `productos.ver` | No | 200 |
| GET | `/api/productos/opciones` | `productos.ver` | No | 200 |
| GET | `/api/productos/{id}` | `productos.ver` | No | 200 |
| POST | `/api/productos` | `productos.crear` | Sí | 201 |
| PUT | `/api/productos/{id}` | `productos.editar` | Sí | 200 |
| DELETE | `/api/productos/{id}` | `productos.eliminar` | Sí | 200 |
| PUT | `/api/productos/{id}/reactivar` | `productos.eliminar` | Sí | 200 |

### 9.3 Almacenes

| Método | Ruta | Permiso | CSRF | Código correcto |
|---|---|---|---|---|
| GET | `/api/almacenes` | `almacenes.ver` | No | 200 |
| GET | `/api/almacenes/opciones` | `almacenes.ver` | No | 200 |
| GET | `/api/almacenes/{id}` | `almacenes.ver` | No | 200 |
| POST | `/api/almacenes` | `almacenes.crear` | Sí | 201 |
| PUT | `/api/almacenes/{id}` | `almacenes.editar` | Sí | 200 |
| DELETE | `/api/almacenes/{id}` | `almacenes.eliminar` | Sí | 200 |
| PUT | `/api/almacenes/{id}/reactivar` | `almacenes.eliminar` | Sí | 200 |

Las rutas estáticas `/opciones` se registran antes de `/{id}` para impedir que el Router interprete la palabra `opciones` como identificador.

## 10. Parámetros de consulta

Todos los listados aceptan:

| Parámetro | Valores | Descripción |
|---|---|---|
| `q` | texto | Búsqueda parcial. |
| `status` | `all`, `active`, `inactive` | Filtro lógico. |
| `page` | entero positivo | Página solicitada. |
| `per_page` | entero dentro del máximo | Filas por página. |

Productos agrega:

```text
category_id=<entero positivo>
```

Almacenes agrega:

```text
responsible_id=<entero positivo>
```

Ejemplo:

```http
GET /api/productos?q=cable&status=active&category_id=2&page=1&per_page=25
Accept: application/json
```

## 11. Contrato JSON

### 11.1 Respuesta correcta de listado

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
    },
    "filters": {
      "q": "",
      "status": "all",
      "category_id": null
    }
  },
  "errors": []
}
```

### 11.2 Error de validación

```json
{
  "success": false,
  "message": "Los datos proporcionados no son válidos.",
  "data": null,
  "errors": {
    "sku": [
      "Ya existe un producto con ese SKU."
    ]
  }
}
```

### 11.3 Conflicto operativo

```json
{
  "success": false,
  "message": "No se puede desactivar un producto que todavía tiene existencias.",
  "data": null,
  "errors": {
    "stock_total": "12.000"
  }
}
```

Códigos empleados:

- `200`: consulta, edición, baja o reactivación correcta.
- `201`: creación correcta.
- `400`: solicitud o JSON incorrecto.
- `401`: sesión ausente o vencida.
- `403`: permiso insuficiente o CSRF inválido.
- `404`: ruta o registro inexistente.
- `405`: método no permitido.
- `409`: conflicto de integridad o estado.
- `422`: validación de campos.
- `429`: límite de acceso, cuando corresponda.
- `500`: error interno controlado.
- `503`: base de datos no disponible.

## 12. Reglas de negocio implementadas

| ID | Regla |
|---|---|
| RN-CAT-01 | El nombre de una categoría debe ser único. |
| RN-CAT-02 | Una categoría con productos activos no puede desactivarse. |
| RN-CAT-03 | La eliminación de una categoría es lógica. |
| RN-PRO-01 | El SKU se normaliza a mayúsculas y debe ser único. |
| RN-PRO-02 | Un producto debe pertenecer a una categoría activa. |
| RN-PRO-03 | La unidad de medida debe pertenecer a la lista configurada. |
| RN-PRO-04 | Precio unitario y stock mínimo deben ser mayores o iguales a cero. |
| RN-PRO-05 | Un producto con existencias no puede desactivarse. |
| RN-PRO-06 | Un producto no puede reactivarse si su categoría está inactiva. |
| RN-PRO-07 | El CRUD de productos nunca altera `existencias.cantidad`. |
| RN-ALM-01 | El código de almacén se normaliza a mayúsculas y debe ser único. |
| RN-ALM-02 | El responsable es opcional; si se asigna, debe ser un usuario activo. |
| RN-ALM-03 | Un almacén con existencias no puede desactivarse. |
| RN-ALM-04 | Un almacén con responsable inactivo no puede reactivarse. |
| RN-COM-01 | Ningún catálogo se elimina físicamente. |
| RN-COM-02 | Toda mutación requiere permiso y token CSRF. |
| RN-COM-03 | Toda mutación se registra en bitácora dentro de su transacción. |

## 13. Flujo de cada operación

### 13.1 Consulta

```text
Usuario abre /productos
→ AuthMiddleware valida sesión
→ PermissionMiddleware exige productos.ver
→ vista publica endpoint y capacidades
→ catalog-crud.js ejecuta GET /api/productos
→ API vuelve a validar sesión y permiso
→ ProductDAO consulta con filtros y LIMIT/OFFSET
→ JSON devuelve items + meta
→ JavaScript escapa valores y actualiza la tabla
```

### 13.2 Creación o edición

```text
Usuario abre modal
→ HTML5 valida datos básicos
→ JavaScript serializa el formulario
→ POST o PUT JSON con X-CSRF-Token
→ AuthMiddleware
→ PermissionMiddleware
→ CsrfMiddleware
→ Controller API
→ Service valida nuevamente
→ BEGIN
→ comprobación de unicidad y relaciones
→ DAO inserta/actualiza
→ bitácora
→ COMMIT
→ JSON
→ cierre de modal y recarga dinámica
```

### 13.3 Baja lógica

```text
Usuario pulsa Desactivar
→ modal de confirmación
→ DELETE con X-CSRF-Token
→ permisos y CSRF
→ bloqueo del registro objetivo
→ comprobación de dependencias/stock
→ activo = 0
→ bitácora
→ COMMIT
→ tabla actualizada sin recarga completa
```

## 14. Frontend asíncrono

`public/assets/js/catalog-crud.js` implementa un controlador común que se configura mediante:

```html
<section
  data-catalog="products"
  data-api-url="/api/productos"
  data-options-url="/api/productos/opciones"
  data-can-create="1"
  data-can-edit="1"
  data-can-state="1">
</section>
```

Funciones cubiertas:

- Carga inicial.
- Debounce de búsqueda.
- Aplicación de filtros.
- Persistencia de filtros en la URL mediante `history.replaceState()`.
- Paginación anterior, siguiente y por número.
- Selección de filas por página.
- Apertura de modal de alta.
- Consulta de detalle y apertura de modal de edición.
- Envío JSON.
- Confirmación de baja/reactivación.
- Indicador de carga.
- Deshabilitación temporal de botones.
- Mensajes dinámicos.
- Mapeo de errores `422` a campos.
- Manejo de `401`, `403`, `404`, `409` y errores de red.
- Renovación y reintento del token CSRF cuando el servidor lo rechaza por obsolescencia.
- Escape de valores antes de insertarlos mediante `innerHTML`.

## 15. Seguridad aplicada

### 15.1 Autenticación y autorización

- Las páginas y APIs requieren sesión activa.
- Los permisos se validan por operación.
- Ocultar un botón no sustituye la verificación del servidor.
- Un usuario con `productos.ver` no obtiene automáticamente `productos.editar`.

### 15.2 CSRF

- `POST`, `PUT` y `DELETE` requieren token.
- El token se toma de `<meta name="csrf-token">`.
- Se envía en `X-CSRF-Token`.
- Se valida con comparación segura en Middleware.

### 15.3 SQL Injection

- Los filtros y mutaciones utilizan sentencias preparadas.
- Los únicos fragmentos dinámicos de SQL proceden de decisiones internas controladas.
- Los límites y desplazamientos se enlazan como enteros.

### 15.4 XSS

- Las vistas escapan datos con el helper `$e`.
- JavaScript escapa texto antes de construir filas HTML.
- No se ejecuta HTML almacenado por el usuario.
- Se conserva la Content Security Policy de la etapa 03.

### 15.5 Integridad

- Las bajas son lógicas.
- Las mutaciones son transaccionales.
- Se bloquean filas relacionadas cuando se valida un estado sensible.
- La base mantiene restricciones únicas como defensa adicional ante concurrencia.
- Los conflictos SQL `23000` se convierten en respuestas controladas.

## 16. Instalación nueva en XAMPP

```powershell
cd C:\xampp\htdocs
# Extraer o clonar como C:\xampp\htdocs\sigimo
cd sigimo
composer install
Copy-Item .env.example .env
composer app:key
```

Configurar `.env`:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://sigimo.test
APP_TIMEZONE=America/Mexico_City
APP_KEY=VALOR_GENERADO

DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sigimo
DB_USERNAME=root
DB_PASSWORD=

SESSION_SECURE_COOKIE=false
HSTS_ENABLED=false
CATALOG_DEFAULT_PER_PAGE=10
CATALOG_MAX_PER_PAGE=100
```

Crear base y datos iniciales:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

Crear administrador:

```powershell
composer db:admin
```

Configurar el Virtual Host para apuntar a `public/` y abrir:

```text
http://sigimo.test/login
```

## 17. Actualización desde la etapa 03

No ejecutar nuevamente `schema.sql` sobre una base con información.

```powershell
cd C:\xampp\htdocs\sigimo
composer install
composer dump-autoload -o
```

Agregar a `.env`:

```dotenv
CATALOG_DEFAULT_PER_PAGE=10
CATALOG_MAX_PER_PAGE=100
```

Aplicar la migración y actualizar semillas:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\004_catalogs_ajax.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

## 18. Comandos de verificación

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

Verificación manual sugerida:

1. Iniciar sesión como Administrador.
2. Abrir `/categorias`.
3. Crear una categoría y confirmar que aparece sin recargar la página.
4. Editarla.
5. Crear un producto con esa categoría.
6. Intentar desactivar la categoría y comprobar el conflicto.
7. Intentar crear otro producto con el mismo SKU y comprobar `422` o `409` controlado.
8. Abrir `/almacenes` y asignar un usuario activo como responsable.
9. Desactivar y reactivar un registro sin dependencias.
10. Retirar un permiso a un usuario, renovar la solicitud y comprobar `403`.
11. Enviar una mutación sin `X-CSRF-Token` y comprobar `403`.
12. Revisar `/admin/bitacora` y confirmar las operaciones.

## 19. Errores frecuentes y soluciones

### 19.1 `Falta vendor/autoload.php`

Causa: no se ejecutó Composer.

```powershell
composer install
```

### 19.2 `could not find driver`

Causa: `pdo_mysql` no está habilitado.

Solución en XAMPP:

1. Abrir `C:\xampp\php\php.ini`.
2. Verificar que `extension=pdo_mysql` no tenga `;` al inicio.
3. Reiniciar Apache.
4. Ejecutar `php -m | findstr pdo_mysql`.

### 19.3 La API devuelve `401`

Causa: sesión ausente o vencida.

Solución: iniciar sesión nuevamente. El frontend redirige a `/login`.

### 19.4 La API devuelve `403`

Posibles causas:

- El usuario carece del permiso.
- El token CSRF no está presente o ya no coincide con la sesión.

Solución: comprobar roles/permisos, recargar la página y revisar el header `X-CSRF-Token`.

### 19.5 La API devuelve `409`

Es un conflicto esperado, por ejemplo:

- Desactivar una categoría con productos activos.
- Desactivar un producto con stock.
- Desactivar un almacén con stock.
- Reactivar un producto cuya categoría está inactiva.

No debe forzarse la operación; primero se resuelve la dependencia mediante los módulos autorizados.

### 19.6 La tabla no carga

Revisar:

- Consola del navegador.
- Pestaña Network.
- Código HTTP y cuerpo JSON.
- Que `catalog-crud.js` se cargue con `200`.
- Que la ruta web tenga el atributo `data-api-url` correcto.
- Que Apache apunte a `public/`.

### 19.7 Una ruta `/opciones` devuelve `404`

Comprobar que la ruta estática esté registrada antes de `/{id}` en `routes/api.php`.

### 19.8 Error de índice duplicado al migrar

La migración incluida comprueba la existencia del índice. Si se modificó manualmente, comparar los nombres en `information_schema.statistics` antes de crear otro.

## 20. Criterios de aceptación

| ID | Criterio | Estado de implementación |
|---|---|---|
| CA-04-01 | Las tres páginas requieren autenticación. | Implementado |
| CA-04-02 | Cada operación valida un permiso granular en servidor. | Implementado |
| CA-04-03 | Las tablas se cargan mediante Fetch sin recarga completa. | Implementado |
| CA-04-04 | Crear y editar se realiza en modales Bootstrap. | Implementado |
| CA-04-05 | Existen búsqueda, filtros y paginación. | Implementado |
| CA-04-06 | Las respuestas respetan el contrato JSON. | Implementado |
| CA-04-07 | Las mutaciones requieren CSRF. | Implementado |
| CA-04-08 | SKU, categoría y código de almacén validan unicidad. | Implementado |
| CA-04-09 | No hay eliminaciones físicas. | Implementado |
| CA-04-10 | No se desactiva un producto o almacén con stock. | Implementado |
| CA-04-11 | El CRUD de productos no modifica existencias. | Implementado |
| CA-04-12 | Las mutaciones quedan en bitácora. | Implementado |
| CA-04-13 | Los DAO emplean consultas preparadas. | Implementado |
| CA-04-14 | La interfaz maneja carga y errores. | Implementado |
| CA-04-15 | La persistencia real se valida en MySQL/XAMPP. | Pendiente de ejecutar en el entorno local del usuario |

## 21. Pruebas incluidas

### 21.1 Suite de seguridad heredada

```text
28 comprobaciones
```

Cubre política de contraseñas, sesión, CSRF, redirecciones y encabezados.

### 21.2 Suite de catálogos

```text
32 comprobaciones
```

Cubre:

- Texto obligatorio y opcional.
- Códigos normalizados.
- Decimales y escalas.
- Identificadores.
- Opciones permitidas.
- Paginación.
- Request y Response JSON.
- Prioridad de rutas estáticas.
- Parámetros de Router.
- Configuración de unidades.
- Renderizado de vistas y permisos.
- Presencia de CSRF y JavaScript.

### 21.3 Suite rápida

```text
52 comprobaciones
```

Cubre acceso anónimo, rutas privadas, API `401`, CSRF, 404, 405, contrato JSON, encabezados y métodos HTTP.

### 21.4 Limitación de esta entrega

En el entorno de construcción no se encontró un servidor MySQL/MariaDB ni el controlador `pdo_mysql`. Por ello no se declara aprobada la integración real de persistencia. Debe ejecutarse en XAMPP:

```powershell
php bin/check-catalogs.php --db
```

También deben completarse los casos manuales de concurrencia y dependencias reales indicados en la matriz de pruebas.

## 22. Issues sugeridos para GitHub

1. `feat(catalogos): crear API CRUD de categorías`
2. `feat(catalogos): crear API CRUD de productos`
3. `feat(catalogos): crear API CRUD de almacenes`
4. `feat(frontend): implementar controlador Fetch reutilizable`
5. `feat(rbac): proteger operaciones de catálogos por permiso`
6. `feat(security): integrar CSRF en mutaciones AJAX`
7. `test(catalogos): agregar validaciones y pruebas de rutas`
8. `docs(catalogos): documentar API, seguridad e instalación`

## 23. Commits sugeridos

```text
feat(catalogos): agregar DAO y servicios de categorias productos y almacenes
feat(api): exponer endpoints JSON protegidos para catalogos
feat(frontend): implementar CRUD asíncrono con Fetch y Bootstrap
feat(security): aplicar RBAC CSRF y auditoría a catalogos
perf(database): agregar indices para filtros de productos y almacenes
test(catalogos): agregar verificacion automatizada de la etapa 04
docs(catalogos): documentar instalación API y reglas de negocio
```

Estos mensajes son propuestas; no representan commits ejecutados.

## 24. Resultado de la fase

La versión 0.4.0 deja disponible la administración completa y protegida de los catálogos maestros. El código está preparado para que la etapa 05 utilice productos y almacenes activos al registrar entradas, salidas y transferencias, manteniendo la regla de que el stock nunca se modifica directamente desde el catálogo de productos.
