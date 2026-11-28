# SIGIMO — Etapa 03: Autenticación y seguridad

## 1. Identificación del entregable

| Campo | Valor |
|---|---|
| Proyecto | SIGIMO — Sistema Integral de Gestión de Inventario y Movimientos Operativos |
| Etapa | 03 — Autenticación y seguridad |
| Versión del sistema | 0.3.0 |
| Arquitectura | Cliente-servidor, MVC y N-Capas |
| Backend | PHP 8.2+ nativo con POO |
| Persistencia | MySQL/MariaDB mediante PDO y consultas preparadas |
| Interfaz | HTML5, Bootstrap 5 y JavaScript |
| Entregable | Sistema de acceso funcional, administración RBAC y documentación |
| Idioma | Español |

## 2. Objetivo de la etapa

Construir sobre la arquitectura de la etapa 02 un sistema de acceso reutilizable y verificable que permita:

1. autenticar usuarios mediante correo y contraseña;
2. administrar sesiones seguras;
3. proteger rutas privadas;
4. autorizar acciones mediante roles y permisos granulares;
5. administrar usuarios, roles y permisos;
6. proteger solicitudes de modificación con CSRF;
7. limitar intentos de fuerza bruta;
8. registrar eventos relevantes en una bitácora;
9. impedir la pérdida del último administrador activo;
10. ofrecer perfil y cambio seguro de contraseña.

La recuperación de contraseña por correo no se incluye todavía: corresponde a la etapa 06, donde se integrará PHPMailer y SMTP.

## 3. Alcance implementado

### 3.1 Autenticación

- Formulario de inicio de sesión por correo y contraseña.
- Respuesta genérica para credenciales inválidas, cuentas inexistentes o inactivas.
- Verificación mediante `password_verify()`.
- Rehash automático cuando `password_needs_rehash()` lo solicita.
- Hash mediante `password_hash(PASSWORD_DEFAULT)`.
- Regeneración del identificador de sesión al autenticar.
- Cierre de sesión mediante `POST` protegido con CSRF.
- Registro de inicio correcto, intento fallido, bloqueo y cierre de sesión.

### 3.2 Sesiones

- Adaptador para sesiones nativas de PHP.
- Adaptador en memoria para pruebas.
- Cookie `HttpOnly` obligatoria.
- `SameSite=Lax` predeterminado.
- atributo `Secure` configurable para HTTPS.
- modo estricto y uso exclusivo de cookies.
- expiración por inactividad.
- expiración absoluta.
- regeneración del ID al autenticar, cambiar contraseña y cerrar sesión.
- mensajes flash y datos anteriores de formularios.
- exclusión de contraseñas y tokens del almacenamiento flash.

### 3.3 Autorización RBAC

- Relación muchos a muchos `usuarios ↔ roles`.
- Relación muchos a muchos `roles ↔ permisos`.
- cálculo de permisos activos del usuario autenticado.
- `PermissionMiddleware` parametrizado.
- comprobación del permiso en servidor.
- función `can()` disponible en vistas para controlar la presentación.
- protección de permisos críticos.
- rol `Administrador` protegido contra renombre o desactivación.
- sincronización automática de permisos activos para el Administrador.

### 3.4 Administración

CRUD web con formularios Bootstrap, búsqueda, filtros, paginación y bajas lógicas para:

- usuarios;
- roles;
- permisos.

La eliminación física no se utiliza, de modo que la trazabilidad histórica no se rompe.

### 3.5 Perfil

- consulta del perfil autenticado;
- actualización del nombre;
- consulta de roles y permisos asignados;
- cambio de contraseña solicitando la contraseña actual;
- confirmación de la nueva contraseña;
- rotación de sesión y CSRF después del cambio.

### 3.6 CSRF

- token aleatorio de 32 bytes, representado como 64 caracteres hexadecimales;
- almacenamiento en sesión;
- validación con `hash_equals()`;
- recepción mediante campo `_token` o encabezado `X-CSRF-Token`;
- rotación tras autenticación, cierre y cambio de contraseña;
- aplicación a POST, PUT y DELETE que modifican información;
- bitácora de intentos rechazados.

### 3.7 Fuerza bruta

- conteo de fallos por correo;
- conteo de fallos por IP;
- ventana temporal configurable;
- respuesta HTTP `429 Too Many Requests` en API;
- encabezado `Retry-After`;
- mensaje web sin revelar información de la cuenta;
- persistencia de intentos correctos y fallidos;
- comando de limpieza por retención.

### 3.8 Bitácora

Se registran, entre otros:

- inicio de sesión correcto;
- intento de acceso fallido;
- acceso temporalmente bloqueado;
- cierre de sesión;
- rechazo CSRF;
- acceso denegado por permisos;
- cambio de contraseña;
- actualización de perfil;
- creación, actualización, activación y desactivación de usuarios;
- creación, actualización, activación y desactivación de roles;
- creación, actualización, activación y desactivación de permisos.

Los metadatos se saneen antes de guardarse. Claves como `password`, `token`, `_token`, `authorization` y `cookie` se reemplazan por `[REDACTED]`.

## 4. Requerimientos cubiertos

| Requerimiento | Implementación |
|---|---|
| Inicio de sesión | `AuthController`, `AuthService`, `UserDAO` |
| Cierre de sesión | POST `/logout` y POST `/api/auth/logout` |
| `password_hash()` / `password_verify()` | `PasswordPolicy` y `AuthService` |
| Regeneración de sesión | `SessionManager::authenticate()`, `regenerate()` y `logout()` |
| Inactividad | `SessionManager::isExpired()` |
| Rutas privadas | `AuthMiddleware` |
| Permisos | `PermissionMiddleware` y `AuthService::check()` |
| Perfil | `ProfileController` |
| Cambio de contraseña | `AuthService::changePassword()` |
| Límite de intentos | `LoginAttemptDAO` y `AuthService::attempt()` |
| Bitácora | `AuditDAO` y `AuditService` |
| CRUD usuarios | `UserController`, `UserService`, `UserDAO` |
| CRUD roles | `RoleController`, `RoleService`, `RoleDAO` |
| CRUD permisos | `PermissionController`, `PermissionService`, `PermissionDAO` |
| RBAC | tablas `usuario_rol` y `rol_permiso` |
| Último administrador | bloqueo transaccional en `UserService` |
| CSRF | `CsrfTokenManager` y `CsrfMiddleware` |
| XSS | escape central `$e()` en las vistas |
| SQL Injection | consultas PDO preparadas y listas controladas |
| Fijación de sesión | regeneración obligatoria del identificador |
| Exposición de errores | manejo centralizado y `APP_DEBUG=false` en producción |

## 5. Arquitectura resultante

```text
Navegador
    ↓
Apache / public/.htaccess
    ↓
public/index.php
    ↓
bootstrap/app.php
    ↓
RequestIdMiddleware
    ↓
SessionMiddleware
    ↓
NoCacheMiddleware
    ↓
GuestMiddleware o AuthMiddleware
    ↓
PermissionMiddleware
    ↓
CsrfMiddleware
    ↓
Controller
    ↓
Service
    ↓
DAO
    ↓
PDO / MySQL
    ↓
Bitácora + Response + encabezados defensivos
```

### 5.1 Responsabilidades

| Componente | Responsabilidad |
|---|---|
| `SessionStoreInterface` | Contrato para almacenamiento de sesión. |
| `NativeSessionStore` | Configuración y operación de sesiones PHP. |
| `ArraySessionStore` | Sesión en memoria para pruebas. |
| `SessionManager` | Ciclo de autenticación, expiración, flash y regeneración. |
| `CsrfTokenManager` | Generación, rotación y comparación de tokens. |
| `PasswordPolicy` | Validación y hash de contraseñas. |
| `AuthService` | Caso de uso de login, logout y cambio de contraseña. |
| `UserService` | Reglas de usuarios y último administrador. |
| `RoleService` | Reglas de roles y permisos asociados. |
| `PermissionService` | Reglas de permisos granulares. |
| `AuditService` | Registro saneado de eventos. |
| DAO | SQL preparado, búsqueda, filtros y persistencia. |
| Middleware | Protección transversal sin duplicar lógica. |

## 6. Flujo de inicio de sesión

```mermaid
sequenceDiagram
    autonumber
    actor U as Usuario
    participant B as Navegador
    participant R as Router
    participant S as SessionMiddleware
    participant G as GuestMiddleware
    participant C as CsrfMiddleware
    participant AC as AuthController
    participant AS as AuthService
    participant LA as LoginAttemptDAO
    participant UD as UserDAO
    participant DB as MySQL
    participant AU as AuditService

    U->>B: Correo, contraseña y _token
    B->>R: POST /login
    R->>S: Iniciar sesión PHP
    S->>G: Comprobar que sea invitado
    G->>C: Validar CSRF
    C->>AC: Solicitud válida
    AC->>AS: attempt(email, password)
    AS->>LA: Contar fallos recientes por correo/IP
    LA->>DB: SELECT preparado
    DB-->>LA: Conteos
    AS->>UD: Buscar usuario por correo
    UD->>DB: SELECT preparado
    DB-->>UD: Usuario o null
    AS->>AS: password_verify()

    alt Credenciales correctas y cuenta activa
        AS->>UD: Actualizar último acceso
        AS->>UD: Cargar roles y permisos activos
        AS->>AS: Regenerar sesión y CSRF
        AS->>AU: Registrar login_exitoso
        AS-->>AC: AuthenticationResult success
        AC-->>B: 302 /dashboard
    else Intento inválido
        AS->>LA: Registrar fallo
        AS->>AU: Registrar login_fallido
        AS-->>AC: Mensaje genérico o bloqueo
        AC-->>B: 302 /login
    end
```

## 7. Flujo de autorización RBAC

```mermaid
sequenceDiagram
    autonumber
    actor U as Usuario
    participant R as Router
    participant S as SessionMiddleware
    participant A as AuthMiddleware
    participant P as PermissionMiddleware
    participant AS as AuthService
    participant UD as UserDAO
    participant C as Controller

    U->>R: GET /admin/usuarios
    R->>S: Iniciar/revisar sesión
    S->>A: Verificar autenticación
    A->>AS: currentUser(refresh=true)
    AS->>UD: Recargar cuenta, roles y permisos
    UD-->>AS: Perfil de acceso

    alt Cuenta inexistente o inactiva
        A-->>U: 302 /login o 401 JSON
    else Cuenta activa
        A->>P: Continuar
        P->>AS: check(usuarios.administrar)
        alt Tiene permiso
            P->>C: Ejecutar controlador
            C-->>U: 200
        else No tiene permiso
            P-->>U: 403
        end
    end
```

La actualización de roles y permisos se vuelve efectiva en la siguiente solicitud protegida porque `AuthMiddleware` recarga el perfil desde la base de datos.

## 8. Protección del último administrador

La regla se ejecuta dentro de una transacción:

1. se bloquea el usuario objetivo con `SELECT ... FOR UPDATE`;
2. se bloquea y obtiene la lista de administradores activos;
3. se determina si el objetivo actualmente es administrador;
4. se determina si conservará el rol y permanecerá activo;
5. si es el único administrador y perdería acceso, se lanza un conflicto;
6. solo después se actualiza el usuario y sus roles;
7. el evento se registra dentro de la misma transacción.

También se impide:

- desactivar la propia cuenta durante la sesión;
- retirar el propio rol Administrador durante la sesión;
- renombrar el rol Administrador;
- desactivar el rol Administrador;
- desactivar o renombrar permisos críticos.

## 9. Política de contraseñas

Configuración predeterminada:

```dotenv
PASSWORD_MIN_LENGTH=12
PASSWORD_MAX_LENGTH=128
```

Una contraseña debe contener:

- al menos una letra minúscula;
- al menos una letra mayúscula;
- al menos un número;
- al menos un símbolo;
- una longitud dentro del rango configurado;
- no contener la parte principal del correo;
- no contener un componente significativo del nombre.

La contraseña nunca se devuelve en respuestas, vistas, bitácora ni datos flash.

## 10. Configuración de sesiones

```dotenv
SESSION_NAME=sigimo_session
SESSION_LIFETIME=30
SESSION_ABSOLUTE_LIFETIME=480
SESSION_COOKIE_LIFETIME=0
SESSION_COOKIE_PATH=/
SESSION_COOKIE_DOMAIN=
SESSION_SAME_SITE=Lax
SESSION_SECURE_COOKIE=false
```

| Variable | Propósito |
|---|---|
| `SESSION_LIFETIME` | Minutos máximos de inactividad. |
| `SESSION_ABSOLUTE_LIFETIME` | Duración total máxima aunque exista actividad. |
| `SESSION_COOKIE_LIFETIME` | `0` crea cookie de sesión del navegador. |
| `SESSION_SAME_SITE` | Mitigación adicional frente a CSRF. |
| `SESSION_SECURE_COOKIE` | Obliga a enviar la cookie únicamente por HTTPS. |

En producción debe usarse:

```dotenv
SESSION_SECURE_COOKIE=true
APP_URL=https://dominio.example.com
```

## 11. Limitación de intentos

```dotenv
LOGIN_MAX_ATTEMPTS_EMAIL=5
LOGIN_MAX_ATTEMPTS_IP=20
LOGIN_WINDOW_MINUTES=15
LOGIN_ATTEMPT_RETENTION_DAYS=30
```

La decisión de bloqueo se basa en dos contadores independientes:

```text
bloqueado = fallos_correo >= máximo_correo
         OR fallos_ip >= máximo_ip
```

La respuesta web no revela el motivo específico. La API devuelve:

```http
HTTP/1.1 429 Too Many Requests
Retry-After: 900
Content-Type: application/json
```

```json
{
  "success": false,
  "message": "Se alcanzó el límite de intentos. Intenta nuevamente más tarde.",
  "data": null,
  "errors": {
    "code": "login_throttled"
  }
}
```

Limpieza manual o programada:

```powershell
composer security:cleanup
```

## 12. Encabezados defensivos

Todas las respuestas generadas por la aplicación reciben:

```http
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Permissions-Policy: camera=(), microphone=(), geolocation=()
Cross-Origin-Opener-Policy: same-origin
X-Permitted-Cross-Domain-Policies: none
Content-Security-Policy: ...
```

Las páginas sensibles incorporan además:

```http
Cache-Control: no-store, no-cache, must-revalidate, private
Pragma: no-cache
Expires: 0
```

HSTS solo se agrega cuando ambas condiciones son verdaderas:

```dotenv
APP_URL=https://...
HSTS_ENABLED=true
```

## 13. Variables de entorno nuevas

```dotenv
SESSION_NAME=sigimo_session
SESSION_LIFETIME=30
SESSION_ABSOLUTE_LIFETIME=480
SESSION_COOKIE_LIFETIME=0
SESSION_COOKIE_PATH=/
SESSION_COOKIE_DOMAIN=
SESSION_SAME_SITE=Lax
SESSION_SECURE_COOKIE=false
LOGIN_MAX_ATTEMPTS_EMAIL=5
LOGIN_MAX_ATTEMPTS_IP=20
LOGIN_WINDOW_MINUTES=15
LOGIN_ATTEMPT_RETENTION_DAYS=30
PASSWORD_MIN_LENGTH=12
PASSWORD_MAX_LENGTH=128
HSTS_ENABLED=false
CONTENT_SECURITY_POLICY=
```

`CONTENT_SECURITY_POLICY` puede dejarse vacío para utilizar la política predeterminada de `config/security.php`.

## 14. Archivos creados

### 14.1 Núcleo y seguridad

```text
app/Core/Session/SessionStoreInterface.php
app/Core/Session/NativeSessionStore.php
app/Core/Session/ArraySessionStore.php
app/Core/SessionManager.php
app/Security/CsrfTokenManager.php
app/Security/PasswordPolicy.php
app/Validation/Validator.php
app/Helpers/Url.php
```

### 14.2 DTO y excepciones

```text
app/DTO/AuthenticationResult.php
app/DTO/PaginatedResult.php
app/Exceptions/UnauthorizedException.php
app/Exceptions/ForbiddenException.php
app/Exceptions/ValidationException.php
app/Exceptions/ConflictException.php
```

### 14.3 DAO

```text
app/DAO/UserDAO.php
app/DAO/RoleDAO.php
app/DAO/PermissionDAO.php
app/DAO/LoginAttemptDAO.php
app/DAO/AuditDAO.php
```

### 14.4 Servicios

```text
app/Services/AuthService.php
app/Services/UserService.php
app/Services/RoleService.php
app/Services/PermissionService.php
app/Services/AuditService.php
```

### 14.5 Middleware

```text
app/Middleware/SessionMiddleware.php
app/Middleware/AuthMiddleware.php
app/Middleware/GuestMiddleware.php
app/Middleware/PermissionMiddleware.php
app/Middleware/CsrfMiddleware.php
app/Middleware/NoCacheMiddleware.php
```

### 14.6 Controladores

```text
app/Controllers/Web/AbstractWebController.php
app/Controllers/Web/AuthController.php
app/Controllers/Web/DashboardController.php
app/Controllers/Web/ProfileController.php
app/Controllers/Web/Admin/UserController.php
app/Controllers/Web/Admin/RoleController.php
app/Controllers/Web/Admin/PermissionController.php
app/Controllers/Web/Admin/AuditController.php
app/Controllers/Api/AuthController.php
```

### 14.7 Vistas

```text
resources/views/layouts/auth.php
resources/views/auth/login.php
resources/views/dashboard/index.php
resources/views/profile/show.php
resources/views/admin/users/index.php
resources/views/admin/users/form.php
resources/views/admin/roles/index.php
resources/views/admin/roles/form.php
resources/views/admin/permissions/index.php
resources/views/admin/permissions/form.php
resources/views/admin/audit/index.php
resources/views/partials/alerts.php
resources/views/partials/pagination.php
```

### 14.8 Base de datos, CLI y documentación

```text
database/migrations/003_auth_security.sql
bin/check-auth.php
bin/auth-security-test.php
bin/cleanup-login-attempts.php
docs/03-autenticacion-seguridad.md
docs/seguridad/03-autenticacion-rbac.md
docs/api/autenticacion.md
docs/pruebas/03-resultados-verificacion.txt
```

## 15. Archivos modificados

```text
.env.example
README.md
composer.json
config/app.php
config/security.php
bootstrap/app.php
app/Core/Application.php
app/Core/Container.php
app/Core/Router.php
app/Core/View.php
app/Controllers/Web/HomeController.php
routes/web.php
routes/api.php
resources/views/layouts/main.php
public/assets/css/app.css
public/assets/js/app.js
database/schema.sql
database/seeds.sql
database/README.md
bin/create-admin.php
bin/smoke-test.php
docs/api/contrato-json.md
docs/arquitectura/flujo-solicitud.md
```

## 16. Rutas web

| Método | Ruta | Middleware específico | Controlador |
|---|---|---|---|
| GET | `/` | NoCache | `HomeController@index` |
| GET | `/login` | NoCache, Guest | `AuthController@showLogin` |
| POST | `/login` | NoCache, Guest, CSRF | `AuthController@login` |
| GET | `/dashboard` | Auth, `dashboard.ver` | `DashboardController@index` |
| POST | `/logout` | Auth, CSRF | `AuthController@logout` |
| GET | `/perfil` | Auth | `ProfileController@show` |
| PUT | `/perfil` | Auth, CSRF | `ProfileController@update` |
| PUT | `/perfil/password` | Auth, CSRF | `ProfileController@changePassword` |
| GET | `/diagnostico` | Auth, `usuarios.administrar` | `HomeController@diagnostic` |
| GET | `/admin/usuarios` | Auth, `usuarios.administrar` | `UserController@index` |
| GET | `/admin/usuarios/crear` | Auth, `usuarios.administrar` | `UserController@create` |
| POST | `/admin/usuarios` | permiso, CSRF | `UserController@store` |
| GET | `/admin/usuarios/{id}/editar` | permiso | `UserController@edit` |
| PUT | `/admin/usuarios/{id}` | permiso, CSRF | `UserController@update` |
| DELETE | `/admin/usuarios/{id}` | permiso, CSRF | `UserController@destroy` |
| POST | `/admin/usuarios/{id}/activar` | permiso, CSRF | `UserController@activate` |
| GET | `/admin/roles` | Auth, `roles.administrar` | `RoleController@index` |
| POST/PUT/DELETE | `/admin/roles...` | permiso, CSRF | `RoleController` |
| GET | `/admin/permisos` | Auth, `permisos.administrar` | `PermissionController@index` |
| POST/PUT/DELETE | `/admin/permisos...` | permiso, CSRF | `PermissionController` |
| GET | `/admin/bitacora` | Auth, `bitacora.ver` | `AuditController@index` |

Todas las rutas web reciben primero `RequestIdMiddleware` y `SessionMiddleware`. El grupo privado recibe `NoCacheMiddleware` y `AuthMiddleware`.

## 17. Endpoints JSON

| Método | Ruta | Protección | Status principales |
|---|---|---|---|
| GET | `/api/health` | Pública | 200 o 503 |
| GET | `/api/csrf` | Sesión + NoCache | 200 |
| POST | `/api/auth/login` | Invitado + CSRF | 200, 401, 403, 429 |
| GET | `/api/auth/me` | Auth | 200, 401 |
| POST | `/api/auth/logout` | Auth + CSRF | 200, 401, 403 |

## 18. Instalación nueva en XAMPP

```powershell
cd C:\xampp\htdocs\sigimo
composer install
Copy-Item .env.example .env
composer app:key
```

Copia la clave en `.env`, configura la base e importa:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

Crea el administrador:

```powershell
composer db:admin
```

Verifica:

```powershell
composer check
composer check:auth
php bin/check.php --db
php bin/check-auth.php --db
composer test
```

## 19. Actualización desde la etapa 02

```powershell
cd C:\xampp\htdocs\sigimo
composer install
composer dump-autoload -o
```

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\003_auth_security.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

No ejecutes `schema.sql` sobre una base que necesites conservar.

## 20. Verificación funcional manual

### 20.1 Inicio de sesión correcto

1. abre `/login`;
2. utiliza el administrador creado por CLI;
3. confirma la redirección a `/dashboard`;
4. verifica que la cookie de sesión sea `HttpOnly`;
5. confirma el evento `login_exitoso` en `/admin/bitacora`.

### 20.2 Credenciales inválidas

1. introduce contraseña incorrecta;
2. confirma que el mensaje no indica si la cuenta existe;
3. comprueba `login_fallido` en la bitácora;
4. repite hasta alcanzar el límite;
5. verifica el bloqueo temporal.

### 20.3 Ruta privada sin sesión

1. cierra la sesión;
2. abre `/admin/usuarios`;
3. confirma la redirección a `/login`;
4. inicia sesión y comprueba que regresa a la ruta prevista si tiene permiso.

### 20.4 Usuario sin permiso

1. crea un usuario con un rol que no tenga `usuarios.administrar`;
2. inicia sesión con ese usuario;
3. intenta abrir `/admin/usuarios`;
4. confirma HTTP 403;
5. comprueba `acceso_denegado` en la bitácora.

### 20.5 CSRF

1. copia un formulario y elimina `_token`;
2. envía la solicitud;
3. confirma HTTP 403;
4. comprueba el evento `csrf_invalido`.

### 20.6 Último administrador

1. conserva un solo administrador activo;
2. intenta desactivarlo o retirar su rol;
3. confirma que la operación se rechaza;
4. crea un segundo administrador;
5. verifica que ahora sea posible modificar al primero sin dejar el sistema sin administración.

### 20.7 Cambio de contraseña

1. abre `/perfil`;
2. usa una contraseña actual incorrecta y verifica el rechazo;
3. usa la contraseña correcta y una nueva que cumpla la política;
4. confirma la rotación de sesión;
5. cierra e inicia sesión con la nueva contraseña.

## 21. Pruebas automatizadas incluidas

### 21.1 Seguridad aislada

```powershell
composer test:security
```

Valida 28 comportamientos:

- política débil y robusta;
- hash verificable;
- regeneración de sesión;
- autenticación y logout;
- exclusión de datos sensibles del flash;
- expiración por inactividad;
- token CSRF por formulario y encabezado;
- rotación de token;
- redirecciones internas seguras;
- contenedor con parámetro escalar;
- CSP y parámetros de seguridad.

### 21.2 Pruebas rápidas

```powershell
composer test:smoke
```

Valida 48 comportamientos:

- redirección raíz;
- pantalla de login;
- token CSRF en formulario;
- ruta privada sin sesión;
- API CSRF;
- API privada 401;
- rechazo CSRF 403;
- 404 y 405;
- contrato JSON;
- encabezados de seguridad;
- respuestas 401 y 403 con política `no-store`;
- parámetros dinámicos;
- métodos POST, PUT y DELETE.

### 21.3 Base de datos

```powershell
php bin/check-auth.php --db
```

Comprueba:

- tablas de autenticación;
- permisos críticos activos;
- existencia de administrador activo.

Esta verificación requiere MySQL/MariaDB y `pdo_mysql` reales.

## 22. Resultados ejecutados durante la entrega

| Verificación | Resultado |
|---|---|
| Sintaxis PHP | 99 archivos PHP sin errores en la verificación final |
| Pruebas de seguridad | 28 ejecutadas, 0 fallos |
| Pruebas rápidas | 48 ejecutadas, 0 fallos |
| Comprobación estructural de autenticación | 0 errores, 1 advertencia por `.env` ausente |
| Integración MySQL | No ejecutada en este entorno: no existe `pdo_mysql` ni servidor MySQL |

La advertencia de `APP_KEY` es esperada porque el archivo `.env` real no se incluye en el entregable.

## 23. Errores frecuentes y soluciones

### `Falta vendor/autoload.php`

```powershell
composer install
```

### `could not find driver`

Habilita `extension=pdo_mysql` en el `php.ini` utilizado por Apache y por la CLI. Reinicia Apache y verifica:

```powershell
php -m | Select-String pdo_mysql
```

### El login siempre devuelve error 500

- confirma que MySQL esté iniciado;
- revisa `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD`;
- importa `schema.sql` y `seeds.sql`;
- consulta `storage/logs/app.log`.

### `Base table or view not found`

Instalación nueva:

```bat
mysql -u root -p < database\schema.sql
mysql -u root -p sigimo < database\seeds.sql
```

Actualización desde etapa 02:

```bat
mysql -u root -p sigimo < database\migrations\003_auth_security.sql
mysql -u root -p sigimo < database\seeds.sql
```

### Bucle hacia `/login`

- verifica que la cuenta esté activa;
- comprueba que la cookie de sesión sea aceptada;
- en HTTP local usa `SESSION_SECURE_COOKIE=false`;
- en HTTPS usa `SESSION_SECURE_COOKIE=true`;
- revisa que `APP_BASE_PATH` sea correcto.

### Error CSRF después de dejar una página abierta

Actualiza la página para obtener el token vigente. El token se rota al iniciar/cerrar sesión y al cambiar la contraseña.

### Error 403 aunque el botón aparezca

La vista puede conservarse en una pestaña antigua, pero el servidor recarga permisos en cada solicitud protegida. Actualiza la página y revisa la asignación del rol.

### No se puede desactivar un administrador

La regla evita eliminar el último administrador activo o desactivar la propia cuenta durante la sesión. Crea otro administrador activo antes de modificarlo.

### Bootstrap es bloqueado por CSP

Conserva `https://cdn.jsdelivr.net` en `style-src` y `script-src`, o descarga Bootstrap dentro de `public/assets` y cambia la política a recursos locales.

## 24. Criterios de aceptación

| Criterio | Estado del código |
|---|---|
| Login por correo y contraseña | Implementado |
| Contraseñas con hash | Implementado |
| Regeneración de sesión | Implementado |
| Timeout por inactividad | Implementado |
| Logout seguro | Implementado |
| AuthMiddleware | Implementado |
| PermissionMiddleware | Implementado |
| CSRF en mutaciones | Implementado |
| RBAC granular | Implementado |
| CRUD usuarios | Implementado |
| CRUD roles | Implementado |
| CRUD permisos | Implementado |
| Búsqueda, filtro y paginación | Implementado |
| Perfil | Implementado |
| Cambio de contraseña | Implementado |
| Fuerza bruta | Implementado |
| Último administrador | Implementado |
| Bitácora | Implementado |
| Encabezados defensivos | Implementado |
| Pruebas sin base | 76/76 ejecutadas |
| Prueba real MySQL | Pendiente de ejecución en XAMPP |
| Recuperación por correo | Planificada para etapa 06 |

## 25. Issues sugeridos para GitHub

1. `feat(auth): implementar inicio y cierre de sesión`
2. `feat(session): agregar expiración y regeneración segura`
3. `feat(security): incorporar protección CSRF`
4. `feat(rbac): implementar Middleware de permisos`
5. `feat(users): crear administración de usuarios`
6. `feat(roles): crear administración de roles y permisos`
7. `feat(audit): registrar eventos de autenticación y administración`
8. `feat(profile): agregar perfil y cambio de contraseña`
9. `test(security): agregar pruebas de sesión, CSRF y encabezados`
10. `docs(auth): documentar instalación y matriz de pruebas`

Etiquetas recomendadas:

```text
stage-03
authentication
security
rbac
backend
frontend
database
testing
documentation
```

## 26. Commits sugeridos

```text
feat(auth): implementar sesiones e inicio de sesión seguro
feat(security): agregar csrf y encabezados defensivos
feat(rbac): proteger rutas mediante permisos granulares
feat(users): agregar crud de usuarios con bajas lógicas
feat(roles): agregar crud de roles y permisos
feat(audit): incorporar bitácora de eventos de seguridad
feat(profile): agregar perfil y cambio de contraseña
test(security): verificar sesión csrf rutas y encabezados
docs(auth): documentar etapa 03 e instalación
```

No se afirma que estos commits o pull requests hayan sido ejecutados; son comandos y convenciones propuestas para el repositorio real.

## 27. Riesgos pendientes

- La recuperación de contraseña requiere SMTP y se implementará en etapa 06.
- La etapa 09 incorporará PHPUnit e integración real con una base de pruebas.
- La seguridad de HTTPS, HSTS, cabeceras del servidor y permisos del sistema de archivos deberá verificarse en el despliegue.
- El almacenamiento nativo de sesiones es suficiente para el proyecto académico; una instalación distribuida requeriría un almacén compartido.
- Debe programarse la limpieza de intentos de login en producción.

## 28. Continuidad hacia la etapa 04

La etapa 04 reutilizará:

- `AuthMiddleware` para proteger catálogos;
- `PermissionMiddleware` con permisos como `productos.ver` y `categorias.crear`;
- `CsrfMiddleware` para Fetch/AJAX;
- el contrato JSON;
- `AuditService` para registrar cambios;
- `Validator` para datos de entrada;
- los layouts, alertas y paginación;
- las bajas lógicas y el patrón Controller → Service → DAO.

Con esto, la etapa 03 entrega una base de acceso funcional y extensible sin duplicar la lógica de seguridad en los próximos módulos.
