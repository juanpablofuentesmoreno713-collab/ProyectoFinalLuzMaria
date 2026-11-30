# SIGIMO

**Sistema Integral de Gestión de Inventario y Movimientos Operativos**

Proyecto académico acumulado desarrollado por etapas:

1. Análisis y diseño.
2. Configuración y arquitectura base.
3. Autenticación y seguridad.
4. Catálogos y AJAX.
5. Inventario y movimientos.
6. Correo electrónico y cookies.

La aplicación usa PHP 8.2+ nativo orientado a objetos, MVC/N-Capas, Composer y PSR-4, Apache, MySQL/MariaDB, PDO, DAO, servicios, Helpers, Middleware, Bootstrap 5, JavaScript, Fetch API, PHPMailer y un Router personalizado.

## Estado actual

La versión **0.6.0** incorpora:

- Autenticación, sesiones seguras y RBAC.
- CRUD AJAX de categorías, productos y almacenes.
- Existencias por producto y almacén.
- Entradas, salidas, transferencias, compensaciones y Kardex.
- Transacciones, bloqueo de filas, idempotencia y control de concurrencia.
- Recuperación de contraseña mediante token de un solo uso.
- Confirmación por correo para cambios iniciados desde el perfil.
- Notificación posterior cuando la contraseña cambia.
- PHPMailer como transporte SMTP configurable.
- Transporte `log` para desarrollo sin enviar mensajes reales.
- Limitación de solicitudes de contraseña por correo e IP.
- Invalidación de sesiones anteriores mediante `session_version`.
- `CookieHelper` reutilizable para crear, leer, actualizar, caducar y eliminar cookies.
- Cookie firmada de preferencias no sensibles.
- Tema claro, oscuro o automático.
- Densidad cómoda o compacta.
- Cantidad preferida de registros por página.
- Último almacén seleccionado.
- Pruebas acumuladas de seguridad, catálogos, inventario, correo, cookies y Router.

El CRUD de productos no modifica cantidades. Toda existencia cambia únicamente mediante un movimiento confirmado o su compensación.

## Requisitos

- Windows 10/11 o un servidor compatible con PHP.
- XAMPP con PHP 8.2 o superior, Apache y MySQL/MariaDB.
- Composer 2.
- Extensiones PHP `pdo`, `pdo_mysql`, `session`, `json`, `openssl`, `filter`, `ctype` y `hash`.
- Git.
- Navegador moderno con Fetch API y JavaScript.
- Servidor SMTP para producción o pruebas reales.
- Mailpit opcional para capturar correos localmente.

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

Composer instalará PHPMailer y generará `vendor/autoload.php` para los namespaces `App\` y `PHPMailer\PHPMailer\`.

### 3. Configurar el entorno

```powershell
Copy-Item .env.example .env
composer app:key
```

Copia la línea generada `APP_KEY=...` a `.env`. La clave se usa para:

- firmar la cookie de preferencias;
- proteger mediante HMAC los tokens de contraseña;
- detectar alteraciones en cookies firmadas.

`APP_KEY` debe conservarse estable y contener al menos 32 caracteres. El comando anterior genera una clave aleatoria suficientemente larga; cambiarla invalida todos los enlaces temporales y cookies firmadas existentes.

Valores locales sugeridos:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://sigimo.test
APP_TIMEZONE=America/Mexico_City
DB_TIMEZONE=
APP_KEY=COLOCA_AQUI_UNA_CLAVE_GENERADA
SESSION_SECURE_COOKIE=false
HSTS_ENABLED=false

CATALOG_DEFAULT_PER_PAGE=10
CATALOG_MAX_PER_PAGE=100

INVENTORY_DEFAULT_PER_PAGE=15
INVENTORY_MAX_PER_PAGE=100
MOVEMENT_MAX_ITEMS=100
MOVEMENT_DEADLOCK_RETRIES=3

MAIL_TRANSPORT=log
MAIL_FROM_ADDRESS=noreply@example.test
MAIL_FROM_NAME="SIGIMO"
PASSWORD_RESET_TTL_MINUTES=30
PASSWORD_CHANGE_TTL_MINUTES=20
PASSWORD_TOKEN_RETENTION_DAYS=30
PASSWORD_REQUEST_WINDOW_MINUTES=15
PASSWORD_REQUEST_MAX_EMAIL=3
PASSWORD_REQUEST_MAX_IP=10

COOKIE_PREFERENCES_NAME=sigimo_preferences
COOKIE_PREFERENCES_DAYS=365
COOKIE_PREFERENCES_SAME_SITE=Lax
```

En producción:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://inventario.example.com
APP_TIMEZONE=America/Mexico_City
DB_TIMEZONE=
SESSION_SECURE_COOKIE=true
HSTS_ENABLED=true
MAIL_TRANSPORT=smtp
```

`APP_URL` debe coincidir con el origen público real porque se utiliza para construir los enlaces enviados por correo. `DB_TIMEZONE` es opcional: cuando queda vacío, cada conexión PDO calcula el desfase numérico vigente de `APP_TIMEZONE` y ejecuta `SET time_zone`, de modo que `NOW()` en MySQL y las fechas generadas por PHP evalúen la expiración con el mismo reloj. También puede fijarse explícitamente, por ejemplo `DB_TIMEZONE=-06:00`.

### 4. Crear la base

Desde CMD en la raíz del proyecto:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

`schema.sql` recrea la base y se usa únicamente para instalaciones nuevas. `seeds.sql` es idempotente y no contiene contraseñas.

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

## Actualización desde la Etapa 05

Conserva tu `.env` y la base existente. Después de reemplazar el código:

```powershell
cd C:\xampp\htdocs\sigimo
composer install
composer dump-autoload -o
```

Agrega a `.env` las variables de la Etapa 06 mostradas en `.env.example`.

Realiza un respaldo:

```bat
C:\xampp\mysql\bin\mysqldump.exe -u root -p --single-transaction sigimo > sigimo_antes_etapa06.sql
```

Aplica la migración:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\006_mail_cookies.sql
```

No vuelvas a ejecutar `schema.sql` sobre una base con información.

La migración:

- agrega `usuarios.session_version`;
- amplía `recuperaciones_password` para distinguir recuperación y confirmación;
- agrega hash pendiente de contraseña para la confirmación desde perfil;
- registra IP, agente de usuario, revocación y actualización;
- crea `solicitudes_password` para limitar solicitudes;
- crea índices y restricciones sin eliminar información existente.

## Configuración de correo

### Opción A: transporte local `log`

No se conecta a un servidor SMTP. Cada mensaje se guarda como archivo `.eml` en `storage/mail`.

```dotenv
MAIL_TRANSPORT=log
MAIL_LOG_PATH=storage/mail
MAIL_FROM_ADDRESS=noreply@example.test
MAIL_FROM_NAME="SIGIMO"
```

Úsalo para comprobar plantillas y enlaces sin enviar correos reales. No publiques el contenido de `storage/mail`; puede contener enlaces temporales.

### Opción B: Mailpit

Inicia Mailpit y configura SIGIMO para enviar al puerto SMTP local:

```dotenv
MAIL_TRANSPORT=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_AUTH=false
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=none
MAIL_VERIFY_PEER=true
MAIL_FROM_ADDRESS=noreply@sigimo.test
MAIL_FROM_NAME="SIGIMO"
```

Interfaz web habitual:

```text
http://127.0.0.1:8025
```

Mailpit captura el mensaje en el equipo local y evita enviarlo a Internet.

### Opción C: SMTP real

```dotenv
MAIL_TRANSPORT=smtp
MAIL_HOST=smtp.proveedor.example
MAIL_PORT=587
MAIL_AUTH=true
MAIL_USERNAME=usuario_smtp
MAIL_PASSWORD=secreto_smtp
MAIL_ENCRYPTION=tls
MAIL_VERIFY_PEER=true
MAIL_FROM_ADDRESS=notificaciones@inventario.example.com
MAIL_FROM_NAME="SIGIMO"
MAIL_REPLY_TO_ADDRESS=soporte@inventario.example.com
MAIL_REPLY_TO_NAME="Soporte SIGIMO"
MAIL_DEBUG=0
```

No confirmes credenciales en Git. Mantén `MAIL_VERIFY_PEER=true` en producción. `MAIL_DEBUG` debe permanecer en `0` salvo diagnóstico controlado; la traza se escribe en el log y no en la respuesta HTTP. El adaptador redacta el usuario, la contraseña y sus representaciones Base64 antes de registrar una línea, pero la depuración debe considerarse temporal.

### Comprobar el transporte

```powershell
composer check:mail
composer mail:test -- --to=persona@example.com
```

Con `MAIL_TRANSPORT=log`, revisa `storage/mail`. Con SMTP o Mailpit, revisa la bandeja correspondiente.

## Flujo de recuperación de contraseña

```text
Usuario solicita recuperación
  → respuesta pública genérica
  → límite por correo/IP
  → token aleatorio de 256 bits
  → HMAC-SHA256 almacenado en la base
  → token original solo dentro del enlace
  → envío por el transporte configurado
  → formulario de nueva contraseña
  → bloqueo y validación transaccional del token
  → actualización segura de password_hash
  → token marcado como usado
  → otros tokens revocados
  → session_version incrementada
  → notificación de cambio
```

Rutas web:

```text
GET  /olvide-password
POST /olvide-password
GET  /restablecer-password?token=...
POST /restablecer-password
```

La respuesta a la solicitud no revela si el correo existe, está inactivo, excedió el límite o falló el transporte.

## Confirmación de cambio desde el perfil

1. El usuario autenticado abre `/perfil`.
2. Introduce la contraseña actual.
3. Introduce y confirma la nueva contraseña.
4. SIGIMO verifica la contraseña actual y la política de seguridad.
5. La nueva contraseña se convierte inmediatamente en hash pendiente.
6. SIGIMO envía un enlace de confirmación de un solo uso.
7. La contraseña actual sigue vigente hasta abrir y confirmar el enlace.
8. Al confirmar, el hash pendiente sustituye al vigente dentro de una transacción.
9. Las sesiones anteriores se invalidan mediante `session_version`.
10. Se envía una notificación posterior.

Rutas:

```text
PUT  /perfil/password
GET  /confirmar-cambio-password?token=...
POST /confirmar-cambio-password
```

## Cookies y preferencias

La cookie `sigimo_preferences` contiene únicamente preferencias no sensibles:

```json
{
  "theme": "auto",
  "per_page": 15,
  "density": "comfortable",
  "last_warehouse_id": null
}
```

Características:

- HMAC-SHA256 con `APP_KEY`.
- `HttpOnly`.
- `SameSite=Lax` por defecto.
- `Secure` cuando `SESSION_SECURE_COOKIE=true`.
- Vigencia configurable.
- No contiene contraseñas, roles, permisos, tokens o credenciales.

Preferencias disponibles:

- tema `auto`, `light` o `dark`;
- 10, 15, 25, 50 o 100 registros por página;
- densidad `comfortable` o `compact`;
- último almacén seleccionado.

Ruta web:

```text
GET /preferencias
```

API:

```text
GET    /api/preferencias
PUT    /api/preferencias
DELETE /api/preferencias
```

Las operaciones de actualización y eliminación requieren sesión y CSRF.

## Endpoints de correo y contraseña

| Método | Ruta | Sesión | CSRF | Propósito |
|---|---|---:|---:|---|
| POST | `/api/auth/password/forgot` | No | Sí | Solicitar recuperación con respuesta genérica. |
| POST | `/api/auth/password/reset` | No | Sí | Consumir un token de recuperación. |
| POST | `/api/auth/password/change-request` | Sí | Sí | Solicitar confirmación del cambio desde perfil. |
| POST | `/api/auth/password/change-confirm` | No | Sí | Consumir el token de confirmación. |

Contrato JSON:

```json
{
  "success": true,
  "message": "Operación realizada correctamente.",
  "data": {},
  "errors": []
}
```

## Navegación principal

| Ruta | Acceso | Propósito |
|---|---|---|
| `/olvide-password` | Público | Solicitar recuperación. |
| `/perfil` | Autenticado | Perfil y cambio confirmado por correo. |
| `/preferencias` | Autenticado | Preferencias de interfaz. |
| `/categorias` | `categorias.ver` | Administrar categorías. |
| `/productos` | `productos.ver` | Administrar productos. |
| `/almacenes` | `almacenes.ver` | Administrar almacenes. |
| `/existencias` | `existencias.ver` | Consultar inventario. |
| `/movimientos` | `movimientos.ver` | Consultar historial. |
| `/movimientos/nuevo?tipo=ENTRADA` | `movimientos.crear` | Registrar entrada. |
| `/movimientos/nuevo?tipo=SALIDA` | `movimientos.crear` | Registrar salida. |
| `/movimientos/nuevo?tipo=TRANSFERENCIA` | `movimientos.crear` | Registrar transferencia. |
| `/kardex` | `kardex.ver` | Consultar Kardex. |

## Verificación

Sin MySQL:

```powershell
composer check
composer check:auth
composer check:catalogs
composer check:inventory
composer check:mail
composer test
```

Con MySQL activo:

```powershell
php bin/check.php --db
php bin/check-auth.php --db
php bin/check-catalogs.php --db
php bin/check-inventory.php --db
php bin/check-mail.php --db
```

Prueba del transporte:

```powershell
composer mail:test -- --to=persona@example.com
```

Resultados de las suites independientes de MySQL incluidas en esta entrega:

- Seguridad: **28/28**.
- Catálogos: **32/32**.
- Inventario: **37/37**.
- Correo y cookies: **39/39**.
- Pruebas rápidas: **72/72**.
- Total: **208 comprobaciones, 0 fallos**.

Las operaciones persistentes, las transacciones de tokens, la migración MySQL y la entrega SMTP real deben ejecutarse en XAMPP antes de marcarse como aprobadas.

## Comandos

| Comando | Propósito |
|---|---|
| `composer install` | Instala PHPMailer y genera autoload PSR-4. |
| `composer serve` | Inicia el servidor integrado de PHP. |
| `composer check` | Verifica requisitos generales. |
| `composer check:auth` | Verifica autenticación, RBAC y bitácora. |
| `composer check:catalogs` | Verifica catálogos y AJAX. |
| `composer check:inventory` | Verifica inventario y movimientos. |
| `composer check:mail` | Verifica correo, cookies, APP_KEY y archivos de la etapa. |
| `composer test:security` | Ejecuta 28 pruebas de seguridad. |
| `composer test:catalogs` | Ejecuta 32 pruebas de catálogos. |
| `composer test:inventory` | Ejecuta 37 pruebas de inventario. |
| `composer test:mail-cookies` | Ejecuta 39 pruebas de correo y cookies. |
| `composer test:smoke` | Ejecuta 72 pruebas rápidas. |
| `composer test` | Ejecuta las cinco suites. |
| `composer mail:test -- --to=correo` | Envía un mensaje al transporte configurado. |
| `composer app:key` | Genera `APP_KEY`. |
| `composer db:admin` | Crea un administrador seguro. |
| `composer security:cleanup` | Elimina intentos de login antiguos. |
| `composer security:cleanup-password` | Elimina tokens y solicitudes de contraseña antiguas. |

## Ejemplos de `CookieHelper`

```php
use App\Helpers\CookieHelper;

// Crear o actualizar una cookie firmada.
$header = $cookieHelper->create(
    'preferencia_demo',
    'valor',
    time() + 3600,
    [
        'http_only' => true,
        'secure' => true,
        'same_site' => 'Lax',
    ]
);
$response = $response->withHeader('Set-Cookie', $header);

// Leer y verificar una cookie firmada.
$value = $cookieHelper->read('preferencia_demo', $request->cookies());

// Verificar existencia.
$exists = $cookieHelper->exists('preferencia_demo', $request->cookies());

// Actualizar.
$header = $cookieHelper->update('preferencia_demo', 'nuevo valor', time() + 7200);

// Caducar o eliminar.
$header = $cookieHelper->expire('preferencia_demo');
$header = $cookieHelper->delete('preferencia_demo');
```

No uses `signed=false` para información cuya integridad sea relevante. Ninguna cookie debe utilizarse como fuente de permisos o autenticación.

## Seguridad aplicada en la Etapa 06

- Tokens generados mediante `random_bytes(32)`.
- El token original no se guarda en la base.
- HMAC-SHA256 con `APP_KEY` para búsqueda y protección del token.
- Tokens de un solo uso, con expiración y revocación.
- Token anterior revocado al emitir uno nuevo del mismo tipo.
- Enlaces pendientes revocados cuando un administrador cambia el correo o la
  contraseña de la cuenta, o la desactiva.
- Límite por hash de correo e IP.
- Respuesta pública no enumerativa.
- Contraseñas con `password_hash()` y `password_verify()`.
- Hash pendiente en lugar de contraseña en texto plano.
- Actualización y consumo del token en una sola transacción.
- Incremento de `session_version` para invalidar sesiones previas.
- CSRF en todos los POST, PUT y DELETE.
- Auditoría sin tokens, contraseñas ni cookies.
- Logs con valores sensibles redactados.
- Cookies firmadas, `HttpOnly`, `SameSite` y `Secure` según el entorno.
- TLS verificado en SMTP de producción.
- Zona horaria de la sesión MySQL sincronizada con `APP_TIMEZONE` para validar vencimientos.
- Mensajes de error sin credenciales ni trazas públicas.

## Estructura añadida en la Etapa 06

```text
app/
├── Controllers/
│   ├── Api/
│   │   ├── PasswordController.php
│   │   └── PreferenceController.php
│   └── Web/
│       ├── PasswordController.php
│       └── PreferenceController.php
├── DAO/PasswordTokenDAO.php
├── Exceptions/MailDeliveryException.php
├── Helpers/CookieHelper.php
├── Mail/MailMessage.php
├── Security/TokenHasher.php
└── Services/
    ├── Mail/
    │   ├── LogMailer.php
    │   ├── MailerInterface.php
    │   └── PHPMailerMailer.php
    ├── NotificationService.php
    ├── PasswordService.php
    └── PreferenceService.php

bin/
├── check-mail.php
├── cleanup-password-tokens.php
├── mail-cookies-test.php
└── send-test-email.php

config/
├── cookies.php
└── mail.php

database/migrations/006_mail_cookies.sql

public/assets/js/
├── preferences.js
└── theme.js

resources/views/
├── auth/
│   ├── confirm-password-change.php
│   ├── forgot-password.php
│   └── reset-password.php
└── preferences/index.php

storage/mail/.gitkeep
```

## Documentación

- `docs/06-correo-electronico-cookies.md`
- `docs/api/correo-preferencias.md`
- `docs/despliegue/06-smtp-mailpit.md`
- `docs/seguridad/06-correo-tokens-cookies.md`
- `docs/manual-usuario/06-correo-preferencias.md`
- `docs/pruebas/06-matriz-pruebas.md`
- `docs/pruebas/06-resultados-verificacion.txt`

## Próxima etapa

La Etapa 07 incorporará gestión remota de evidencias mediante FTP/FTPS, validación de archivos, directorios confinados por folio y sincronización segura de metadatos.
