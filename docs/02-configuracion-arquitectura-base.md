# SIGIMO — Etapa 02: Configuración y arquitectura base

## 1. Identificación de la etapa

| Elemento | Definición |
|---|---|
| Proyecto | SIGIMO — Sistema Integral de Gestión de Inventario y Movimientos Operativos |
| Etapa | 02 — Configuración y arquitectura base |
| Entregable | Estructura funcional del sistema |
| Arquitectura | Cliente-servidor, MVC y N-Capas |
| Backend | PHP 8.2+ nativo y orientado a objetos |
| Servidor local | Apache mediante XAMPP |
| Persistencia | MySQL/MariaDB, InnoDB y PDO |
| Dependencias | Composer y PSR-4 |
| Interfaz inicial | HTML5, Bootstrap 5 y JavaScript |
| Idioma | Español |

---

## 2. Objetivo

Construir la base ejecutable sobre la que se desarrollarán los módulos de SIGIMO, separando enrutamiento, presentación, controladores, servicios, acceso a datos y persistencia.

La etapa deja preparados:

1. Repositorio y estructura de directorios.
2. Configuración mediante variables de entorno.
3. Autoload PSR-4 mediante Composer.
4. Front Controller.
5. Router personalizado.
6. Objeto `Request`.
7. Objeto `Response`.
8. Middleware reutilizable.
9. Contenedor de dependencias.
10. Renderizador de vistas.
11. Conexión PDO.
12. Patrón DAO.
13. Servicio de diagnóstico.
14. Manejo centralizado de errores.
15. Registro de errores sin datos sensibles.
16. Esquema relacional y semillas.
17. Comandos CLI de configuración y verificación.
18. Configuración para XAMPP, Apache y Virtual Host.

---

## 3. Alcance

### 3.1 Incluido

- Estructura física completa del proyecto.
- Convenciones de namespaces y nombres.
- Entrada única por `public/index.php`.
- Reescritura de URLs con Apache.
- Enrutamiento GET, POST, PUT y DELETE.
- Parámetros dinámicos del tipo `{id}`.
- Separación entre rutas web y rutas API.
- Carga de formularios, query strings y JSON.
- Respuestas HTML, JSON y redirecciones.
- Middleware de identificador de solicitud.
- Configuración centralizada.
- Variables de entorno sin versionar secretos.
- Conexión PDO perezosa.
- Coordinación de transacciones.
- DAO de diagnóstico.
- Servicio de diagnóstico.
- Página inicial funcional.
- Endpoint `/api/health`.
- Páginas 400, 403, 404, 405 y 500.
- Logs JSON Lines con redacción de secretos.
- Base de datos normalizada inicial.
- Datos iniciales idempotentes.
- Creación segura del administrador.
- Scripts de comprobación y pruebas rápidas.
- Guía de colaboración.

### 3.2 No incluido todavía

Los siguientes elementos pertenecen a etapas posteriores:

- Login y logout.
- Sesiones de usuario.
- RBAC operativo.
- Middleware de autenticación y permisos.
- Protección CSRF.
- CRUD de usuarios, roles y permisos.
- CRUD AJAX de catálogos.
- Movimientos de inventario.
- Recuperación de contraseña.
- CookieHelper.
- PHPMailer.
- FTP/FTPS.
- Dashboard e informes.
- PHPUnit y GitHub Actions.
- Despliegue real.

La estructura necesaria para integrar estos componentes ya existe, pero no se simula su funcionamiento.

---

## 4. Decisiones de arquitectura

### 4.1 Front Controller

El único archivo PHP directamente accesible por el navegador es:

```text
public/index.php
```

Apache envía todas las rutas virtuales a este archivo mediante:

```text
public/.htaccess
```

Esta decisión permite centralizar:

- carga de configuración;
- manejo de errores;
- creación de dependencias;
- resolución de rutas;
- middleware;
- status HTTP;
- headers de seguridad futuros.

### 4.2 MVC y N-Capas

```mermaid
flowchart LR
    Browser[Navegador] --> Apache[Apache / XAMPP]
    Apache --> FC[public/index.php]
    FC --> Bootstrap[bootstrap/app.php]
    Bootstrap --> Router[Router]
    Router --> MW[Middleware]
    MW --> Controller[Controller]
    Controller --> View[Vista]
    Controller --> Service[Service]
    Service --> DAO[DAO]
    DAO --> PDO[PDO]
    PDO --> DB[(MySQL / MariaDB)]
    Controller --> Response[Response HTML / JSON]
    View --> Response
```

| Capa | Responsabilidad |
|---|---|
| Presentación | Vistas, layout, Bootstrap y JavaScript. |
| Enrutamiento | Método HTTP, URI, parámetros y middleware. |
| Controladores | Traducir HTTP a casos de aplicación. |
| Negocio | Reglas, coordinación y transacciones. |
| Acceso a datos | SQL preparado y mapeo. |
| Persistencia | MySQL/MariaDB con InnoDB. |
| Transversal | Configuración, logs, errores y Helpers. |

### 4.3 Controladores delgados

Los controladores no deben contener SQL ni reglas transaccionales. Por ejemplo:

```text
HealthController
    -> SystemService
        -> SystemDAO
            -> Database / PDO
```

### 4.4 Inyección de dependencias

`App\Core\Container` resuelve dependencias por constructor. Los objetos compartidos se registran como instancias:

```text
Config
Logger
View
Router
Database
```

Los controladores, servicios y DAO se crean cuando el Router los necesita.

### 4.5 Configuración fuera del código

Los valores variables se encuentran en `.env` y se consumen desde `config/*.php`.

El código de aplicación no debe leer `$_ENV` directamente. La secuencia es:

```text
.env
  -> Environment
  -> Env
  -> config/*.php
  -> Config
  -> clases de aplicación
```

---

## 5. Estructura creada

```text
sigimo/
├── app/
│   ├── Controllers/
│   │   ├── Api/
│   │   │   └── HealthController.php
│   │   └── Web/
│   │       └── HomeController.php
│   ├── Core/
│   │   ├── Application.php
│   │   ├── Config.php
│   │   ├── Container.php
│   │   ├── Database.php
│   │   ├── Environment.php
│   │   ├── Request.php
│   │   ├── Response.php
│   │   ├── Router.php
│   │   └── View.php
│   ├── DAO/
│   │   ├── AbstractDAO.php
│   │   └── SystemDAO.php
│   ├── DTO/
│   ├── Exceptions/
│   │   ├── HttpException.php
│   │   ├── MethodNotAllowedException.php
│   │   └── NotFoundException.php
│   ├── Helpers/
│   │   ├── Env.php
│   │   └── Logger.php
│   ├── Middleware/
│   │   ├── MiddlewareInterface.php
│   │   └── RequestIdMiddleware.php
│   ├── Models/
│   ├── Services/
│   │   ├── Contracts/
│   │   ├── Export/
│   │   ├── Storage/
│   │   └── SystemService.php
│   └── Validation/
├── bin/
│   ├── check.php
│   ├── create-admin.php
│   ├── generate-key.php
│   └── smoke-test.php
├── bootstrap/
│   └── app.php
├── config/
│   ├── app.php
│   ├── database.php
│   ├── logging.php
│   ├── mail.php
│   ├── security.php
│   └── storage.php
├── database/
│   ├── README.md
│   ├── schema.sql
│   └── seeds.sql
├── docs/
│   ├── 01-analisis-diseno.md
│   ├── 02-configuracion-arquitectura-base.md
│   ├── api/
│   ├── arquitectura/
│   └── despliegue/
├── public/
│   ├── assets/
│   │   ├── css/app.css
│   │   └── js/app.js
│   ├── .htaccess
│   ├── index.php
│   └── router.php
├── resources/
│   └── views/
│       ├── errors/
│       ├── home/
│       └── layouts/
├── routes/
│   ├── api.php
│   └── web.php
├── storage/
│   ├── cache/
│   ├── exports/
│   ├── logs/
│   └── temp/
├── tests/
├── .editorconfig
├── .env.example
├── .gitignore
├── composer.json
├── composer.lock
├── CONTRIBUTING.md
└── README.md
```

---

## 6. Matriz de archivos

| Archivo | Función |
|---|---|
| `composer.json` | Define PHP, extensiones, PSR-4 y comandos. |
| `composer.lock` | Fija los requisitos de plataforma de esta etapa. |
| `.env.example` | Plantilla sin credenciales reales. |
| `.gitignore` | Excluye secretos, vendor y archivos generados. |
| `bootstrap/app.php` | Construye la aplicación y registra rutas/dependencias. |
| `public/index.php` | Front Controller. |
| `public/.htaccess` | Reescritura hacia el Front Controller. |
| `public/router.php` | Soporte para `php -S`. |
| `app/Core/Application.php` | Ciclo solicitud-respuesta y errores. |
| `app/Core/Router.php` | Registro y resolución de rutas. |
| `app/Core/Request.php` | Método, URI, headers, query, body y JSON. |
| `app/Core/Response.php` | Status, headers, HTML, JSON y redirects. |
| `app/Core/Database.php` | PDO y transacciones. |
| `app/Core/Container.php` | Inyección de dependencias. |
| `app/Core/View.php` | Renderizado seguro de vistas. |
| `app/Core/Environment.php` | Lectura controlada de `.env`. |
| `app/Core/Config.php` | Configuración por claves con notación punto. |
| `app/DAO/AbstractDAO.php` | Base para DAO concretos. |
| `app/DAO/SystemDAO.php` | Consulta preparada de diagnóstico. |
| `app/Services/SystemService.php` | Diagnóstico sin exponer errores internos. |
| `app/Helpers/Env.php` | Conversión tipada de valores de entorno. |
| `app/Helpers/Logger.php` | Logs JSON con redacción de secretos. |
| `database/schema.sql` | Crea tablas, claves, índices y restricciones. |
| `database/seeds.sql` | Datos iniciales idempotentes. |
| `bin/create-admin.php` | Crea administrador con hash de contraseña. |
| `bin/check.php` | Verifica entorno y opcionalmente la BD. |
| `bin/smoke-test.php` | Ejecuta pruebas funcionales rápidas. |

---

## 7. Composer y PSR-4

### 7.1 Namespace

El namespace raíz es:

```text
App\\
```

Y corresponde al directorio:

```text
app/
```

Ejemplos:

```text
App\Core\Router
    -> app/Core/Router.php

App\Controllers\Web\HomeController
    -> app/Controllers/Web/HomeController.php
```

### 7.2 Instalación

```powershell
composer install
```

Composer:

1. valida PHP 8.2+;
2. valida `ext-pdo`;
3. valida `ext-pdo_mysql`;
4. genera `vendor/autoload.php`;
5. genera el mapa PSR-4 optimizado.

### 7.3 Comandos

```powershell
composer serve
composer check
composer test:smoke
composer app:key
composer db:admin
composer dump-autoload -o
```

---

## 8. Variables de entorno

### 8.1 Creación

```powershell
Copy-Item .env.example .env
```

`.env` está excluido mediante `.gitignore`.

### 8.2 Variables principales

| Variable | Ejemplo | Propósito |
|---|---|---|
| `APP_NAME` | `SIGIMO` | Nombre visible. |
| `APP_ENV` | `local` | Entorno. |
| `APP_DEBUG` | `true` | Detalles solo en desarrollo. |
| `APP_URL` | `http://sigimo.test` | URL principal. |
| `APP_BASE_PATH` | vacío | Subdirectorio URL opcional. |
| `APP_TIMEZONE` | `America/Mexico_City` | Zona horaria. |
| `APP_KEY` | `base64:...` | Clave futura de seguridad. |
| `DB_HOST` | `127.0.0.1` | Servidor de base de datos. |
| `DB_PORT` | `3306` | Puerto. |
| `DB_DATABASE` | `sigimo` | Base. |
| `DB_USERNAME` | `root` | Usuario local. |
| `DB_PASSWORD` | vacío | Contraseña local. |
| `DB_HEALTH_REQUIRED` | `true` | La salud depende de MySQL. |

### 8.3 Generación de APP_KEY

```powershell
composer app:key
```

Salida de ejemplo:

```text
APP_KEY=base64:VALOR_ALEATORIO
```

No se debe copiar una clave real en documentación, commits o capturas públicas.

---

## 9. Bootstrap de la aplicación

`bootstrap/app.php` realiza estas operaciones:

1. Comprueba `vendor/autoload.php`.
2. Carga PSR-4.
3. Carga `.env`.
4. Construye `Config`.
5. Configura zona horaria.
6. Configura visualización de errores según `APP_DEBUG`.
7. Crea `Logger`.
8. Crea `Container`.
9. Crea `View`.
10. Crea `Router`.
11. Crea `Database`.
12. Registra instancias compartidas.
13. Carga `routes/web.php`.
14. Carga `routes/api.php`.
15. Devuelve `Application`.

Si falta Composer, se produce un error explícito:

```text
No existe vendor/autoload.php. Ejecuta "composer install" desde la raíz del proyecto.
```

---

## 10. Router personalizado

### 10.1 Métodos soportados

```php
$router->get('/ruta', $handler);
$router->post('/ruta', $handler);
$router->put('/ruta/{id}', $handler);
$router->delete('/ruta/{id}', $handler);
```

### 10.2 Grupos

```php
$router->group('/api', static function (Router $router): void {
    $router->get('/health', [HealthController::class, 'index']);
});
```

### 10.3 Parámetros

Una ruta:

```text
/recurso/{id}
```

Con solicitud:

```text
/recurso/42
```

Permite obtener:

```php
$id = $request->route('id'); // "42"
```

### 10.4 Status automáticos

- Ruta inexistente: `404`.
- Ruta existente con método incorrecto: `405`.
- La respuesta `405` incluye el header `Allow`.

---

## 11. Request

`App\Core\Request` encapsula:

- método HTTP;
- ruta;
- query string;
- formulario;
- JSON;
- headers;
- body sin procesar;
- parámetros de ruta;
- dirección IP;
- User-Agent;
- atributos de middleware.

Un JSON incorrecto genera `400`, no un error interno.

La clase también reconoce:

```text
X-HTTP-Method-Override
```

Y el campo:

```text
_method
```

Para solicitudes POST que representen PUT, PATCH o DELETE.

---

## 12. Response y contrato JSON

### 12.1 HTML

```php
return Response::html($html, 200);
```

### 12.2 JSON

```php
return Response::json([
    'success' => true,
    'message' => 'Operación correcta.',
    'data' => [],
    'errors' => [],
], 200);
```

### 12.3 Redirección

```php
return Response::redirect('/dashboard');
```

### 12.4 Encabezados

```php
$response = $response->withHeader('X-Request-Id', $requestId);
```

---

## 13. Middleware

La interfaz base es:

```php
interface MiddlewareInterface
{
    public function process(Request $request, callable $next): Response;
}
```

`RequestIdMiddleware`:

1. acepta un `X-Request-Id` válido o genera uno criptográficamente aleatorio;
2. lo agrega como atributo de la solicitud;
3. lo devuelve en el header de respuesta;
4. permite correlacionar navegador, error y log.

En la etapa 03 se incorporarán:

- `AuthMiddleware`;
- `PermissionMiddleware`;
- `CsrfMiddleware`;
- timeout de sesión.

---

## 14. PDO, DAO y transacciones

### 14.1 Conexión

`Database` crea PDO únicamente cuando se solicita la conexión.

Opciones aplicadas:

```php
PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
PDO::ATTR_EMULATE_PREPARES => false
PDO::ATTR_STRINGIFY_FETCHES => false
```

### 14.2 Transacciones

```php
$result = $database->transaction(function (PDO $pdo) {
    // Operaciones relacionadas.
    return $resultado;
});
```

Si el callback lanza una excepción:

```text
ROLLBACK
```

Si termina correctamente:

```text
COMMIT
```

La etapa 05 utilizará este método para entradas, salidas y transferencias.

### 14.3 DAO

`AbstractDAO` expone PDO únicamente a las clases de persistencia.

`SystemDAO` ejecuta una consulta preparada de diagnóstico:

```sql
SELECT DATABASE() AS database_name,
       VERSION() AS server_version,
       NOW() AS current_time
```

Los controladores no conocen esta consulta.

---

## 15. Base de datos inicial

### 15.1 Tablas

`schema.sql` crea 15 tablas:

1. `usuarios`
2. `roles`
3. `permisos`
4. `usuario_rol`
5. `rol_permiso`
6. `categorias`
7. `productos`
8. `almacenes`
9. `existencias`
10. `movimientos`
11. `detalle_movimientos`
12. `evidencias`
13. `recuperaciones_password`
14. `intentos_login`
15. `bitacora`

> `intentos_login` se agregó para soportar la limitación de accesos definida en la etapa 01.

### 15.2 Restricciones esenciales

```text
UNIQUE usuarios.email
UNIQUE roles.nombre
UNIQUE permisos.clave
UNIQUE productos.sku
UNIQUE almacenes.codigo
UNIQUE existencias(producto_id, almacen_id)
UNIQUE movimientos.folio
UNIQUE detalle_movimientos(movimiento_id, producto_id)
CHECK existencias.cantidad >= 0
CHECK detalle_movimientos.cantidad > 0
```

### 15.3 Motor

Todas las tablas utilizan:

```text
ENGINE=InnoDB
```

### 15.4 Semillas

`seeds.sql` registra:

- cuatro roles;
- permisos granulares;
- relaciones rol-permiso;
- categoría `General`;
- almacén `ALM-PRINCIPAL`;
- producto `SKU-DEMO-001`;
- existencia inicial en cero.

El archivo puede ejecutarse más de una vez sin duplicar los registros principales.

### 15.5 Administrador

No existe una contraseña predefinida en SQL.

```powershell
php bin/create-admin.php
```

El comando:

1. valida el nombre;
2. valida el correo;
3. solicita la contraseña de forma oculta cuando el sistema lo permite;
4. exige al menos 12 caracteres, mayúscula, minúscula, número y símbolo;
5. aplica `password_hash()`;
6. inserta el usuario dentro de una transacción;
7. asigna el rol `Administrador`.

---

## 16. Manejo de errores

### 16.1 Errores controlados

`HttpException` contiene:

- status HTTP;
- mensaje;
- errores estructurados;
- headers adicionales.

### 16.2 Errores no controlados

`Application`:

1. registra el error;
2. devuelve JSON si es una ruta API;
3. devuelve vista 500 si es una ruta web;
4. evita mostrar detalles cuando `APP_DEBUG=false`;
5. incluye un identificador correlacionable.

### 16.3 Vistas

```text
resources/views/errors/400.php
resources/views/errors/403.php
resources/views/errors/404.php
resources/views/errors/405.php
resources/views/errors/500.php
resources/views/errors/generic.php
```

---

## 17. Registro de errores

Archivo predeterminado:

```text
storage/logs/app.log
```

Formato:

```json
{"timestamp":"...","level":"ERROR","message":"...","context":{}}
```

El Logger sustituye automáticamente valores sensibles por:

```text
[REDACTED]
```

Claves protegidas:

- password;
- password_hash;
- token;
- secret;
- authorization;
- cookie;
- contraseñas de base de datos, correo y FTP.

---

## 18. Interfaz inicial

La portada confirma visualmente:

- Front Controller;
- Router;
- PDO/DAO;
- variables de entorno;
- versión PHP;
- versión de la aplicación;
- rutas registradas;
- ID de solicitud.

El botón de diagnóstico utiliza Fetch:

```text
GET /api/health
```

Esto no sustituye los CRUD AJAX de la etapa 04; únicamente verifica que la comunicación asíncrona y el contrato JSON funcionan.

---

## 19. Instalación con XAMPP

### 19.1 Copiar el proyecto

Ruta recomendada:

```text
C:\xampp\htdocs\sigimo
```

### 19.2 Comprobar PHP

```powershell
php -v
where.exe php
```

La ruta esperada es similar a:

```text
C:\xampp\php\php.exe
```

Si Windows usa otra versión de PHP, corrige `PATH` o configura Composer para usar el ejecutable de XAMPP.

### 19.3 Instalar Composer

```powershell
composer --version
composer install
```

### 19.4 Configurar `.env`

```powershell
Copy-Item .env.example .env
composer app:key
```

Ajusta:

```dotenv
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sigimo
DB_USERNAME=root
DB_PASSWORD=
```

### 19.5 Iniciar servicios

Desde XAMPP Control Panel:

```text
Apache -> Start
MySQL  -> Start
```

### 19.6 Importar base

CMD:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

### 19.7 Crear administrador

```powershell
php bin/create-admin.php
```

### 19.8 Virtual Host

Archivo:

```text
C:\xampp\apache\conf\extra\httpd-vhosts.conf
```

Configuración:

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

### 19.9 Módulos Apache

En `httpd.conf`:

```apache
LoadModule rewrite_module modules/mod_rewrite.so
Include conf/extra/httpd-vhosts.conf
```

### 19.10 Hosts

Archivo:

```text
C:\Windows\System32\drivers\etc\hosts
```

Línea:

```text
127.0.0.1 sigimo.test
```

### 19.11 Reiniciar

Detén e inicia Apache desde XAMPP.

### 19.12 Acceder

```text
http://sigimo.test
http://sigimo.test/api/health
```

---

## 20. Ejecución sin Virtual Host

```powershell
composer serve
```

Acceso:

```text
http://127.0.0.1:8000
```

El archivo `public/router.php` entrega archivos físicos y envía las rutas virtuales a `public/index.php`.

---

## 21. Procedimiento de verificación

### 21.1 Requisitos

```powershell
php bin/check.php
```

Con base de datos:

```powershell
php bin/check.php --db
```

### 21.2 Pruebas rápidas

```powershell
composer test:smoke
```

Pruebas incluidas:

1. `GET /` devuelve 200.
2. La vista principal se renderiza.
3. Middleware agrega `X-Request-Id`.
4. Ruta inexistente devuelve 404.
5. Método incorrecto devuelve 405.
6. 405 incluye `Allow`.
7. `/api/health` devuelve 200 o 503 según MySQL.
8. JSON contiene `success`.
9. JSON contiene `message`.
10. JSON contiene `data`.
11. JSON contiene `errors`.
12. Router extrae `{id}`.
13. Router admite POST.
14. Router admite PUT.
15. Router admite DELETE.

### 21.3 Resultado ejecutado durante esta entrega

```text
Pruebas: 15
Fallos: 0
```

También se verificó por HTTP:

```text
GET /             -> 200
GET /api/health   -> 503 en el entorno de construcción sin MySQL/PDO MySQL
GET /no-existe    -> 404
```

El `503` es el resultado esperado cuando `DB_HEALTH_REQUIRED=true` y no existe conexión. La aplicación PHP sí respondió y entregó un JSON controlado.

### 21.4 Verificación pendiente en XAMPP

Este entorno de construcción no incluyó un servidor MySQL/MariaDB ni la extensión `pdo_mysql`; por eso no se afirma que el esquema SQL haya sido importado aquí.

En XAMPP debe confirmarse:

```text
/api/health -> 200
```

Y ejecutar:

```sql
USE sigimo;
SHOW TABLES;
```

---

## 22. Errores frecuentes y soluciones

### 22.1 Falta `vendor/autoload.php`

**Mensaje:**

```text
No existe vendor/autoload.php
```

**Solución:**

```powershell
composer install
```

### 22.2 Composer usa otro PHP

**Síntoma:** una extensión existe en XAMPP, pero Composer afirma que falta.

```powershell
where.exe php
php --ini
```

Configura `PATH` para priorizar:

```text
C:\xampp\php
```

### 22.3 Falta `pdo_mysql`

En `C:\xampp\php\php.ini`, verifica:

```ini
extension=pdo_mysql
```

Reinicia Apache y la terminal.

### 22.4 Apache devuelve 404 en rutas virtuales

Verifica:

```apache
LoadModule rewrite_module modules/mod_rewrite.so
AllowOverride All
```

Confirma que el Virtual Host apunte a:

```text
sigimo/public
```

No a la raíz `sigimo/`.

### 22.5 Apache no inicia

Ejecuta:

```bat
C:\xampp\apache\bin\httpd.exe -t
```

Revisa:

```text
C:\xampp\apache\logs\error.log
```

Los errores comunes son comillas incorrectas, rutas inexistentes o puerto 80 ocupado.

### 22.6 MySQL rechaza la conexión

Revisa `.env`:

```dotenv
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sigimo
DB_USERNAME=root
DB_PASSWORD=
```

Comprueba el puerto desde XAMPP y valida que la base haya sido creada.

### 22.7 `/api/health` devuelve 503

Significa que PHP respondió, pero MySQL no pudo consultarse.

Ejecuta:

```powershell
php bin/check.php --db
```

Consulta también:

```text
storage/logs/app.log
```

### 22.8 Permiso de escritura

Verifica que Apache/PHP pueda escribir en:

```text
storage/logs
storage/cache
storage/temp
storage/exports
```

### 22.9 `.env` no cambia el comportamiento

- Comprueba el nombre exacto `.env`.
- No lo guardes como `.env.txt`.
- Reinicia Apache.
- Las variables configuradas en Apache o el sistema operativo tienen prioridad.

### 22.10 JSON inválido

El endpoint devuelve `400` con un mensaje controlado. Revisa:

- comillas dobles;
- comas;
- `Content-Type: application/json`;
- codificación UTF-8.

---

## 23. Seguridad aplicada desde la base

- DocumentRoot limitado a `public/`.
- Listado de directorios deshabilitado.
- `.env` ignorado por Git.
- `vendor/` ignorado por Git.
- PDO con consultas preparadas reales.
- Emulación de prepares desactivada.
- Errores internos ocultos fuera de debug.
- Registro de errores separado de la respuesta.
- Redacción de claves sensibles.
- Contraseña del administrador con `password_hash()`.
- No hay credenciales en SQL.
- Restricciones de integridad en la base.
- Cantidades de inventario no negativas.
- `APP_KEY` generada aleatoriamente.
- ID de solicitud para auditoría técnica.

La seguridad de sesión, CSRF, permisos y fuerza bruta se completará en la etapa 03.

---

## 24. Criterios de aceptación

| ID | Criterio | Estado |
|---|---|---|
| CA-02-01 | Existe estructura MVC/N-Capas. | Cumplido |
| CA-02-02 | Composer define autoload PSR-4. | Cumplido |
| CA-02-03 | `.env.example` no contiene credenciales reales. | Cumplido |
| CA-02-04 | `.env` y `vendor/` están ignorados. | Cumplido |
| CA-02-05 | Existe Front Controller. | Cumplido |
| CA-02-06 | Apache reescribe rutas virtuales. | Cumplido |
| CA-02-07 | Router soporta GET/POST/PUT/DELETE. | Cumplido |
| CA-02-08 | Router extrae parámetros. | Cumplido |
| CA-02-09 | Rutas web y API están separadas. | Cumplido |
| CA-02-10 | Request procesa JSON y formularios. | Cumplido |
| CA-02-11 | Respuesta JSON sigue contrato uniforme. | Cumplido |
| CA-02-12 | Existe middleware reutilizable. | Cumplido |
| CA-02-13 | PDO usa excepciones y prepares reales. | Cumplido |
| CA-02-14 | Existe patrón DAO. | Cumplido |
| CA-02-15 | Existe servicio separado del controlador. | Cumplido |
| CA-02-16 | Existen páginas de error. | Cumplido |
| CA-02-17 | Existe esquema SQL con InnoDB. | Cumplido |
| CA-02-18 | Existe restricción producto-almacén. | Cumplido |
| CA-02-19 | Las semillas son repetibles. | Cumplido por diseño; verificar en XAMPP |
| CA-02-20 | Administrador se crea sin contraseña en SQL. | Cumplido |
| CA-02-21 | Las pruebas rápidas terminan sin fallos. | 15/15 cumplido |
| CA-02-22 | La portada responde por HTTP. | Cumplido |
| CA-02-23 | MySQL responde desde XAMPP. | Pendiente de ejecutar en el equipo local |

---

## 25. Issues sugeridos para GitHub

### Issue 1

```text
Título: chore: configurar Composer y PSR-4
Etiquetas: setup, backend
Criterios:
- composer.json válido
- namespace App\\
- vendor ignorado
- composer.lock versionado
```

### Issue 2

```text
Título: feat: implementar Front Controller y bootstrap
Etiquetas: backend, architecture
Criterios:
- public/index.php
- bootstrap/app.php
- configuración centralizada
```

### Issue 3

```text
Título: feat: implementar Router y objetos HTTP
Etiquetas: backend, routing
Criterios:
- GET/POST/PUT/DELETE
- parámetros {id}
- 404 y 405
- Request y Response
```

### Issue 4

```text
Título: feat: configurar PDO, DAO y servicio de diagnóstico
Etiquetas: database, backend
Criterios:
- conexión perezosa
- prepares reales
- /api/health
```

### Issue 5

```text
Título: feat: crear esquema y semillas de SIGIMO
Etiquetas: database
Criterios:
- InnoDB
- claves e índices
- roles/permisos
- producto-almacén único
```

### Issue 6

```text
Título: docs: documentar instalación local con XAMPP
Etiquetas: documentation
Criterios:
- Virtual Host
- hosts
- importación SQL
- verificación
- errores frecuentes
```

---

## 26. Commits sugeridos

```text
chore: configurar Composer, PSR-4 y variables de entorno
feat: implementar Front Controller y contenedor de dependencias
feat: agregar Router personalizado y objetos HTTP
feat: integrar PDO, DAO y servicio de diagnóstico
feat: crear esquema relacional y semillas iniciales
feat: agregar comandos de instalación y pruebas rápidas
fix: corregir resolución de parámetros dinámicos del Router
fix: soportar comentarios estándar en el archivo env
docs: documentar arquitectura base e instalación con XAMPP
```

---

## 27. Comandos Git sugeridos

```bash
git switch develop
git pull origin develop
git switch -c feature/arquitectura-base

git add composer.json composer.lock .env.example .gitignore app bootstrap config public routes

git commit -m "feat: implementar arquitectura base MVC"

git add database bin

git commit -m "feat: agregar esquema, semillas y comandos de configuración"

git add README.md CONTRIBUTING.md docs .github

git commit -m "docs: documentar instalación local y arquitectura base"

git push -u origin feature/arquitectura-base
```

No se afirma que estos commits o el Pull Request ya se hayan creado.

---

## 28. Resultado de la etapa

La etapa 02 entrega una aplicación PHP mínima pero real:

- inicia;
- carga configuración;
- resuelve rutas;
- ejecuta middleware;
- crea controladores mediante inyección;
- renderiza vistas;
- responde JSON;
- detecta errores;
- registra logs;
- intenta consultar MySQL mediante DAO;
- devuelve un estado HTTP coherente;
- contiene el modelo relacional inicial;
- incluye pasos reproducibles para XAMPP.

La arquitectura ya permite comenzar la etapa 03 sin cambiar el punto de entrada, el Router, PDO ni las convenciones del proyecto.

---

## 29. Próxima etapa

**Etapa 03 — Autenticación y seguridad**

Se implementará:

1. sesiones seguras;
2. login y logout;
3. `password_verify()`;
4. regeneración de sesión;
5. timeout por inactividad;
6. limitación de intentos;
7. usuarios, roles y permisos;
8. RBAC;
9. `AuthMiddleware`;
10. `PermissionMiddleware`;
11. CSRF;
12. bitácora inicial;
13. perfil y cambio de contraseña.
