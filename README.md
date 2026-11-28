# SIGIMO

**Sistema Integral de Gestión de Inventario y Movimientos Operativos**

Este repositorio contiene el avance funcional acumulado de las etapas:

1. **Análisis y diseño**.
2. **Configuración y arquitectura base**.
3. **Autenticación y seguridad**.

La aplicación utiliza PHP 8.2+ nativo orientado a objetos, MVC/N-Capas, Composer con PSR-4, Apache, MySQL/MariaDB, PDO, DAO, servicios, Helpers, Middleware y un Router personalizado.

## Estado actual

La etapa 03 incorpora sobre la arquitectura base:

- Inicio y cierre de sesión mediante correo y contraseña.
- Contraseñas protegidas con `password_hash()` y `password_verify()`.
- Política configurable de contraseñas robustas.
- Regeneración del identificador al autenticar, cambiar contraseña y cerrar sesión.
- Expiración por inactividad y límite absoluto de sesión.
- Cookies de sesión `HttpOnly`, `SameSite` y `Secure` configurable.
- Protección de rutas privadas con `AuthMiddleware`.
- Autorización RBAC con permisos granulares y `PermissionMiddleware`.
- Validación de permisos tanto en servidor como en las vistas.
- Tokens CSRF para formularios y solicitudes JSON que modifican información.
- Limitación de intentos de inicio de sesión por correo e IP.
- CRUD con búsqueda, filtros, paginación y bajas lógicas para usuarios, roles y permisos.
- Protección para impedir desactivar al último administrador activo.
- Perfil del usuario y cambio de contraseña.
- Bitácora de accesos, rechazos, cambios administrativos y eventos relevantes.
- Encabezados HTTP defensivos, CSP y control `no-store` en páginas sensibles.
- Endpoints JSON de autenticación.
- Comandos CLI de verificación y pruebas sin dependencia de PHPUnit.

La recuperación de contraseña por correo se implementará en la etapa 06, porque requiere PHPMailer y SMTP.

## Requisitos

- Windows 10/11.
- XAMPP con PHP 8.2 o superior, Apache y MySQL/MariaDB.
- Composer 2.
- Extensiones PHP `pdo`, `pdo_mysql`, `session`, `json`, `openssl` y `filter`.
- Git.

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

Copia la línea `APP_KEY=...` generada dentro de `.env` y ajusta los datos de MySQL.

Para XAMPP local mediante HTTP:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://sigimo.test
SESSION_SECURE_COOKIE=false
HSTS_ENABLED=false
```

Para producción con HTTPS:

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

`schema.sql` recrea la base, por lo que se utiliza en instalaciones nuevas. `seeds.sql` registra roles, permisos y datos iniciales, pero no incluye contraseñas.

### 5. Crear el administrador

```powershell
composer db:admin
```

El asistente solicita nombre, correo y contraseña; aplica la política central, genera el hash y asocia el rol `Administrador` dentro de una transacción.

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

Ejecuta el Bloc de notas como administrador y agrega en `C:\Windows\System32\drivers\etc\hosts`:

```text
127.0.0.1 sigimo.test
```

Reinicia Apache y abre:

```text
http://sigimo.test/login
```

## Actualización desde la etapa 02

Conserva tu `.env` y tu base de datos. Después de reemplazar el código por la etapa 03, ejecuta:

```powershell
composer install
composer dump-autoload -o
```

Aplica únicamente la migración y vuelve a ejecutar las semillas idempotentes:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\003_auth_security.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

Si todavía no existe un administrador:

```powershell
composer db:admin
```

No vuelvas a importar `schema.sql` sobre una base con datos, porque recrea las tablas.

## Verificación

```powershell
composer check
composer check:auth
php bin/check.php --db
php bin/check-auth.php --db
composer test
```

Resultados esperados sin contar la conexión real a MySQL:

- Pruebas de seguridad: **28/28**.
- Pruebas rápidas HTTP/Router: **48/48**.
- Total de comprobaciones ejecutables por `composer test`: **76**.

La prueba `--db` debe ejecutarse en XAMPP, con `pdo_mysql`, MySQL y el esquema importado.

## Comandos disponibles

| Comando | Propósito |
|---|---|
| `composer install` | Valida la plataforma y genera el autoload PSR-4. |
| `composer serve` | Inicia el servidor integrado de PHP para desarrollo. |
| `composer check` | Comprueba requisitos generales de la arquitectura. |
| `composer check:auth` | Comprueba archivos, esquema, semillas y protecciones de la etapa 03. |
| `php bin/check.php --db` | Comprueba además la conexión real a MySQL/MariaDB. |
| `php bin/check-auth.php --db` | Comprueba tablas, permisos críticos y administradores activos. |
| `composer test:security` | Ejecuta 28 pruebas aisladas de sesión, CSRF, contraseña y redirecciones. |
| `composer test:smoke` | Ejecuta 48 pruebas de rutas, respuestas, API, no-cache y encabezados. |
| `composer test` | Ejecuta las dos suites anteriores. |
| `composer app:key` | Genera una clave aleatoria para `APP_KEY`. |
| `composer db:admin` | Crea un administrador con contraseña protegida. |
| `composer security:cleanup` | Elimina intentos de acceso más antiguos que la retención configurada. |
| `composer dump-autoload -o` | Regenera el autoload optimizado. |

## Rutas principales

### Web

| Método | Ruta | Protección | Propósito |
|---|---|---|---|
| GET | `/login` | Invitado | Formulario de acceso. |
| POST | `/login` | Invitado + CSRF | Validar credenciales. |
| GET | `/dashboard` | Autenticación + `dashboard.ver` | Inicio privado. |
| POST | `/logout` | Autenticación + CSRF | Cerrar sesión. |
| GET | `/perfil` | Autenticación | Consultar perfil. |
| PUT | `/perfil` | Autenticación + CSRF | Actualizar nombre. |
| PUT | `/perfil/password` | Autenticación + CSRF | Cambiar contraseña. |
| GET | `/admin/usuarios` | `usuarios.administrar` | Administrar usuarios. |
| GET | `/admin/roles` | `roles.administrar` | Administrar roles. |
| GET | `/admin/permisos` | `permisos.administrar` | Administrar permisos. |
| GET | `/admin/bitacora` | `bitacora.ver` | Consultar auditoría. |

Los formularios HTML envían `POST` con `_method=PUT` o `_method=DELETE` cuando corresponde.

### API

| Método | Ruta | Protección | Resultado |
|---|---|---|---|
| GET | `/api/health` | Pública | Estado de aplicación y base. |
| GET | `/api/csrf` | Pública | Token CSRF de la sesión. |
| POST | `/api/auth/login` | Invitado + CSRF | Inicio de sesión JSON. |
| GET | `/api/auth/me` | Autenticación | Perfil autenticado. |
| POST | `/api/auth/logout` | Autenticación + CSRF | Cierre de sesión JSON. |

## Flujo de seguridad

```text
Navegador
  -> RequestIdMiddleware
  -> SessionMiddleware
  -> NoCacheMiddleware (rutas sensibles)
  -> GuestMiddleware o AuthMiddleware
  -> PermissionMiddleware (cuando se requiere RBAC)
  -> CsrfMiddleware (métodos que modifican datos)
  -> Controller
  -> Service
  -> DAO con SQL preparado
  -> MySQL/MariaDB
  -> Bitácora
  -> Response con encabezados defensivos
```

## Estructura principal

```text
sigimo/
├── app/
│   ├── Controllers/
│   │   ├── Api/
│   │   └── Web/Admin/
│   ├── Core/
│   │   └── Session/
│   ├── DAO/
│   ├── DTO/
│   ├── Exceptions/
│   ├── Helpers/
│   ├── Middleware/
│   ├── Security/
│   ├── Services/
│   └── Validation/
├── bin/
├── bootstrap/app.php
├── config/
├── database/
│   └── migrations/
├── docs/
├── public/
├── resources/views/
├── routes/
├── storage/
├── tests/
├── .env.example
├── composer.json
└── composer.lock
```

## Seguridad de configuración

- Nunca confirmes `.env`, credenciales ni archivos de sesión en Git.
- El `DocumentRoot` debe apuntar exclusivamente a `public/`.
- En producción utiliza HTTPS, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` y `HSTS_ENABLED=true`.
- Mantén `SESSION_SAME_SITE=Lax` salvo que exista una razón documentada para cambiarlo.
- No desactives los permisos críticos del administrador.
- Ejecuta periódicamente `composer security:cleanup` mediante el programador de tareas o cron.
- No consideres el ocultamiento de botones como autorización; el servidor siempre vuelve a comprobar el permiso.

## Documentación

- `docs/01-analisis-diseno.md`
- `docs/02-configuracion-arquitectura-base.md`
- `docs/03-autenticacion-seguridad.md`
- `docs/seguridad/03-autenticacion-rbac.md`
- `docs/api/autenticacion.md`
- `docs/api/contrato-json.md`
- `docs/pruebas/03-resultados-verificacion.txt`
- `docs/pruebas/03-matriz-pruebas.md`

## Próxima etapa

La etapa 04 implementará los CRUD de productos, categorías y almacenes mediante Fetch API/AJAX, reutilizando las sesiones, permisos, CSRF, respuestas JSON y bitácora incorporados aquí.
