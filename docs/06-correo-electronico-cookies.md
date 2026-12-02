# SIGIMO — Etapa 06: Correo electrónico y cookies

## 1. Identificación de la fase

| Elemento | Valor |
|---|---|
| Proyecto | SIGIMO — Sistema Integral de Gestión de Inventario y Movimientos Operativos |
| Fase | 06 — Correo electrónico y cookies |
| Versión acumulada | 0.6.0 |
| Entregable | Servicios complementarios de correo, recuperación de contraseña y preferencias |
| Backend | PHP 8.2+ nativo, POO, MVC/N-Capas, PDO, DAO, servicios y Helpers |
| Correo | PHPMailer mediante SMTP configurable o transporte local `log` |
| Frontend | Bootstrap 5, JavaScript y Fetch API |
| Seguridad reutilizada | Sesiones, RBAC, CSRF, bitácora, CSP, `password_hash()` y Middleware |
| Base acumulada | Catálogos, inventario, movimientos y Kardex de las etapas anteriores |

## 2. Objetivo de la fase

Incorporar servicios seguros de correo electrónico y preferencias persistentes sin romper la arquitectura acumulada de SIGIMO.

La fase implementa:

1. PHPMailer como adaptador SMTP.
2. Un transporte local que guarda correos `.eml` sin enviarlos.
3. Recuperación de contraseña mediante enlace de un solo uso.
4. Confirmación por correo para cambios de contraseña iniciados desde el perfil.
5. Notificación posterior cuando la contraseña cambia.
6. Limitación de solicitudes por hash de correo e IP.
7. Revocación, expiración y consumo transaccional de tokens.
8. Invalidación de sesiones anteriores.
9. `CookieHelper` reutilizable.
10. Preferencias reales de tema, densidad, paginación y último almacén.
11. API JSON, vistas web, auditoría y pruebas.

## 3. Alcance funcional implementado

### 3.1 Recuperación de contraseña

- Formulario público para solicitar recuperación.
- Respuesta genérica para evitar enumeración de usuarios.
- Normalización y validación del correo.
- Registro de solicitudes, incluso cuando el usuario no existe.
- Límite por correo e IP dentro de una ventana temporal.
- Token aleatorio de 256 bits.
- Almacenamiento exclusivo de un HMAC del token.
- Expiración configurable.
- Revocación del token anterior del mismo tipo.
- Enlace absoluto basado en `APP_URL`.
- Restablecimiento transaccional.
- Token de un solo uso.
- Revocación de otros tokens activos del usuario.
- Incremento de la versión de sesión.
- Notificación posterior al cambio.
- Bitácora sin almacenar tokens ni contraseñas.

### 3.2 Cambio desde el perfil

- Solicitud autenticada.
- Comprobación de la contraseña actual.
- Aplicación de la política de contraseña.
- Confirmación de la nueva contraseña.
- Rechazo de reutilización de la contraseña vigente.
- Generación anticipada del hash de la nueva contraseña.
- Almacenamiento del hash pendiente, nunca de la contraseña original.
- Correo con enlace de confirmación.
- La contraseña actual continúa vigente hasta confirmar.
- Consumo transaccional del enlace.
- Cierre de la sesión actual.
- Invalidación de las demás sesiones mediante `session_version`.

### 3.3 Notificaciones

Se implementaron tres notificaciones:

| Notificación | Momento | Encabezado interno |
|---|---|---|
| Recuperación solicitada | Al emitir el enlace de recuperación | `password-reset-requested` |
| Confirmación de cambio | Al solicitar el cambio desde el perfil | `password-change-confirmation` |
| Contraseña actualizada | Después de completar cualquiera de los dos flujos | `password-changed` |

Cada mensaje tiene:

- asunto;
- contenido HTML;
- alternativa en texto plano;
- nombre y dirección del destinatario;
- datos escapados;
- fecha de expiración cuando aplica;
- enlace absoluto;
- advertencia de seguridad.

### 3.4 Cookies y preferencias

La cookie de preferencias permite conservar:

```json
{
  "theme": "auto",
  "per_page": 15,
  "density": "comfortable",
  "last_warehouse_id": null
}
```

La funcionalidad se usa realmente en el sistema:

- el tema se aplica al layout público y privado;
- la densidad modifica las tablas;
- `per_page` se usa como valor inicial en catálogos, existencias, movimientos y Kardex;
- el último almacén se recupera al abrir formularios operativos;
- los cambios se realizan con Fetch API;
- la cookie se firma con HMAC-SHA256.

## 4. Arquitectura de la fase

### 4.1 Correo

```text
Controller web o API
    ↓
PasswordService
    ↓
NotificationService
    ↓
MailerInterface
    ├── LogMailer
    │     └── storage/mail/*.eml
    └── PHPMailerMailer
          └── SMTP / Mailpit / proveedor real
```

El dominio de contraseña no depende directamente de PHPMailer. `NotificationService` construye un `MailMessage` y lo entrega a la interfaz `MailerInterface`.

Esto permite cambiar el transporte con:

```dotenv
MAIL_TRANSPORT=log
```

O:

```dotenv
MAIL_TRANSPORT=smtp
```

### 4.2 Recuperación

```text
POST /olvide-password
    ↓
SessionMiddleware
    ↓
GuestMiddleware
    ↓
CsrfMiddleware
    ↓
PasswordController
    ↓
PasswordService::requestRecovery()
    ↓
PasswordTokenDAO
    ├── solicitudes_password
    └── recuperaciones_password
    ↓
NotificationService
    ↓
MailerInterface
```

### 4.3 Preferencias

```text
Vista /preferencias
    ↓
preferences.js
    ↓ PUT /api/preferencias
SessionMiddleware
    ↓
AuthMiddleware
    ↓
CsrfMiddleware
    ↓
PreferenceController
    ↓
PreferenceService
    ↓
CookieHelper
    ↓
Set-Cookie firmado
```

## 5. Conceptos técnicos aplicados

### 5.1 Inversión de dependencias para correo

El servicio de notificaciones recibe `MailerInterface`, no una clase concreta:

```php
interface MailerInterface
{
    public function send(MailMessage $message): void;
}
```

El bootstrap selecciona el transporte:

```php
$mailer = match ($mailTransport) {
    'log' => new LogMailer($config, $logger),
    'smtp' => new PHPMailerMailer($config, $logger),
    default => throw new RuntimeException('MAIL_TRANSPORT debe ser log o smtp.'),
};
```

Ventajas:

- pruebas sin servidor externo;
- configuración por entorno;
- sustitución del transporte sin modificar controladores;
- separación entre plantilla y entrega;
- menor acoplamiento con PHPMailer.

### 5.2 Token aleatorio y hash almacenado

El token original se genera así:

```php
public function generate(): string
{
    return bin2hex(random_bytes(32));
}
```

Resultado:

```text
64 caracteres hexadecimales = 256 bits aleatorios
```

En la base solo se almacena:

```php
hash_hmac('sha256', strtolower(trim($token)), $appKey)
```

El token original aparece únicamente en el enlace entregado al usuario. Si la base se expone, el valor utilizable no está presente.

### 5.3 Tokens de un solo uso

Un token es válido únicamente cuando:

```text
token_hash coincide
AND tipo coincide
AND usado_at IS NULL
AND revocado_at IS NULL
AND expira_at > NOW()
AND usuario.activo = 1
```

Durante el consumo:

```text
BEGIN
  SELECT token FOR UPDATE
  SELECT usuario FOR UPDATE
  validar vigencia y estado
  UPDATE contraseña y session_version
  marcar token usado
  revocar otros tokens
  insertar bitácora
COMMIT
```

Un segundo intento sobre el mismo enlace ya no encuentra un token utilizable. Antes de ejecutar consultas que usan `NOW()`, `Database` configura `time_zone` en la sesión MySQL con `DB_TIMEZONE` o con el desfase vigente de `APP_TIMEZONE`. Así, PHP y MySQL interpretan `expira_at` con la misma referencia temporal sin depender de tablas de zonas IANA instaladas en el servidor.

### 5.4 Hash pendiente para confirmación

El cambio iniciado desde el perfil no guarda la contraseña en texto plano. Antes de enviar el correo se ejecuta:

```php
$pendingHash = $passwordPolicy->hash($newPassword);
```

Ese hash se guarda en:

```text
recuperaciones_password.password_hash_pendiente
```

Al confirmar el enlace, se copia al usuario dentro de una transacción. El sistema no necesita conservar la contraseña original entre solicitudes.

### 5.5 Invalidación de sesiones anteriores

La tabla `usuarios` incorpora:

```sql
session_version INT UNSIGNED NOT NULL DEFAULT 1
```

Cada cambio de contraseña ejecuta:

```sql
UPDATE usuarios
SET password_hash = :password_hash,
    password_cambiado_at = NOW(),
    session_version = session_version + 1
WHERE id = :id;
```

La sesión conserva la versión con la que inició. `AuthService` compara la versión de sesión contra la versión actual de la base. Si son diferentes, la sesión se invalida.

Este mecanismo evita depender de borrar cookies desde otros navegadores o dispositivos.

Además, cuando un administrador cambia la contraseña o el correo de una cuenta,
o la desactiva, SIGIMO revoca en la misma transacción todos sus enlaces
pendientes de recuperación y confirmación. De esta forma, un enlace emitido
antes de un cambio administrativo no puede aplicarse posteriormente.

### 5.6 Respuesta no enumerativa

El mensaje público es el mismo cuando:

- el correo existe;
- el correo no existe;
- la cuenta está inactiva;
- se alcanzó el límite;
- falló el transporte después de registrar el intento.

```text
Si la dirección corresponde a una cuenta disponible, recibirás instrucciones para continuar.
```

Los detalles reales se conservan únicamente en logs y bitácora autorizada.

### 5.7 Limitación de solicitudes

La tabla `solicitudes_password` almacena:

```text
usuario_id opcional
email_hash
ip
tipo
user_agent
created_at
```

Nunca almacena el correo solicitado en texto plano. La configuración predeterminada es:

```dotenv
PASSWORD_REQUEST_WINDOW_MINUTES=15
PASSWORD_REQUEST_MAX_EMAIL=3
PASSWORD_REQUEST_MAX_IP=10
```

La solicitud actual se registra aun cuando ya no vaya a generar un mensaje. Esto impide que un atacante reciba señales diferentes por el resultado.

### 5.8 Cookies firmadas

`CookieHelper` construye el valor:

```text
base64url(payload).hmac_sha256(payload, APP_KEY)
```

Al leer:

1. separa payload y firma;
2. calcula la firma esperada;
3. usa `hash_equals()`;
4. decodifica únicamente cuando la firma coincide;
5. usa el valor predeterminado si la cookie fue alterada.

La firma garantiza integridad, no confidencialidad. Por esa razón solo se almacenan preferencias no sensibles.

### 5.9 Atributos de cookie

La cookie de preferencias usa por defecto:

```text
Path=/
HttpOnly
SameSite=Lax
Secure en producción HTTPS
Expires configurable
Max-Age configurable
```

`CookieHelper` rechaza:

```text
SameSite=None sin Secure
nombres inválidos
valores excesivamente grandes
creación firmada sin APP_KEY
```

## 6. Modelo de datos

### 6.1 Cambio en `usuarios`

| Campo | Tipo | Regla |
|---|---|---|
| `session_version` | `INT UNSIGNED` | Mayor que cero; incrementa en cada cambio de contraseña. |

### 6.2 Ampliación de `recuperaciones_password`

| Campo | Tipo | Propósito |
|---|---|---|
| `tipo` | `ENUM` | `RECUPERACION` o `CAMBIO_CONFIRMACION`. |
| `token_hash` | `CHAR(64)` | HMAC-SHA256 único. |
| `password_hash_pendiente` | `VARCHAR(255)` | Solo para confirmación desde perfil. |
| `solicitado_ip` | `VARCHAR(45)` | IP de emisión. |
| `user_agent` | `VARCHAR(500)` | Navegador de emisión. |
| `expira_at` | `DATETIME` | Límite temporal. |
| `usado_at` | `DATETIME NULL` | Consumo exitoso. |
| `revocado_at` | `DATETIME NULL` | Revocación manual o sustitución. |
| `created_at` | `DATETIME` | Creación. |
| `updated_at` | `DATETIME` | Última modificación. |

Restricción:

```sql
CHECK (
  (tipo = 'RECUPERACION' AND password_hash_pendiente IS NULL)
  OR
  (tipo = 'CAMBIO_CONFIRMACION' AND password_hash_pendiente IS NOT NULL)
)
```

### 6.3 Nueva tabla `solicitudes_password`

| Campo | Tipo | Propósito |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | Identificador. |
| `usuario_id` | `BIGINT UNSIGNED NULL` | Usuario cuando existe. |
| `email_hash` | `CHAR(64)` | SHA-256 del correo normalizado. |
| `ip` | `VARCHAR(45)` | Origen. |
| `tipo` | `ENUM` | Flujo solicitado. |
| `user_agent` | `VARCHAR(500)` | Cliente. |
| `created_at` | `DATETIME` | Momento. |

Índices:

```text
(email_hash, tipo, created_at)
(ip, tipo, created_at)
(created_at)
```

## 7. Archivos creados

### 7.1 Correo

| Ruta | Propósito |
|---|---|
| `app/Mail/MailMessage.php` | Objeto inmutable de mensaje. |
| `app/Services/Mail/MailerInterface.php` | Contrato de transporte. |
| `app/Services/Mail/LogMailer.php` | Transporte local `.eml`. |
| `app/Services/Mail/PHPMailerMailer.php` | Adaptador SMTP. |
| `app/Services/NotificationService.php` | Plantillas de notificación. |
| `app/Exceptions/MailDeliveryException.php` | Error controlado de entrega. |
| `config/mail.php` | Configuración de transporte, SMTP y vigencias. |
| `storage/mail/.gitkeep` | Conserva el directorio sin publicar mensajes. |

### 7.2 Contraseñas

| Ruta | Propósito |
|---|---|
| `app/Security/TokenHasher.php` | Generación, validación y HMAC de tokens. |
| `app/DAO/PasswordTokenDAO.php` | Tokens y limitación de solicitudes. |
| `app/Services/PasswordService.php` | Orquestación de recuperación y confirmación. |
| `app/Controllers/Web/PasswordController.php` | Vistas y formularios web. |
| `app/Controllers/Api/PasswordController.php` | Endpoints JSON. |
| `resources/views/auth/forgot-password.php` | Solicitud de recuperación. |
| `resources/views/auth/reset-password.php` | Nueva contraseña. |
| `resources/views/auth/confirm-password-change.php` | Confirmación de cambio. |

### 7.3 Cookies y preferencias

| Ruta | Propósito |
|---|---|
| `app/Helpers/CookieHelper.php` | Crear, leer, actualizar, caducar y eliminar cookies. |
| `app/Services/PreferenceService.php` | Validar y persistir preferencias. |
| `app/Controllers/Web/PreferenceController.php` | Página de preferencias. |
| `app/Controllers/Api/PreferenceController.php` | API JSON. |
| `config/cookies.php` | Nombre, vigencia y SameSite. |
| `resources/views/preferences/index.php` | Formulario Bootstrap. |
| `public/assets/js/preferences.js` | Fetch de preferencias. |
| `public/assets/js/theme.js` | Aplicación temprana del tema. |

### 7.4 SQL, comandos y pruebas

| Ruta | Propósito |
|---|---|
| `database/migrations/006_mail_cookies.sql` | Migración incremental. |
| `bin/check-mail.php` | Diagnóstico de configuración. |
| `bin/send-test-email.php` | Mensaje de prueba. |
| `bin/cleanup-password-tokens.php` | Limpieza periódica. |
| `bin/mail-cookies-test.php` | 39 pruebas independientes de MySQL. |

## 8. Archivos modificados y motivo

| Ruta | Motivo |
|---|---|
| `composer.json` | Agregar PHPMailer y scripts de la etapa. |
| `composer.lock` | Fijar la dependencia reproducible. |
| `.env.example` | Agregar SMTP, vigencias, límites y cookies. |
| `.gitignore` | Excluir mensajes y logs generados. |
| `bootstrap/app.php` | Registrar mailer, cookies y preferencias. |
| `config/app.php` | Actualizar versión a `0.6.0`. |
| `config/security.php` | Límites de solicitudes y APP_KEY compartida. |
| `app/Core/Request.php` | Exponer cookies de la solicitud. |
| `app/Core/View.php` | Compartir preferencias con layouts. |
| `app/Helpers/Url.php` | Construir URL absoluta para correos. |
| `app/Helpers/Logger.php` | Redactar hash pendiente y tokens. |
| `app/Services/AuditService.php` | Redactar campos nuevos. |
| `app/DAO/UserDAO.php` | Versión de sesión y bloqueo de usuario. |
| `app/Services/AuthService.php` | Invalidar sesiones con versión antigua. |
| `app/Controllers/Web/ProfileController.php` | Reemplazar cambio inmediato por confirmación. |
| `routes/web.php` | Rutas públicas y privadas de la etapa. |
| `routes/api.php` | Endpoints JSON. |
| `database/schema.sql` | Estructura integrada para instalación nueva. |
| `resources/views/layouts/main.php` | Preferencias y navegación. |
| `resources/views/layouts/auth.php` | Tema en páginas públicas. |
| `resources/views/profile/show.php` | Texto y formulario de confirmación. |
| `public/assets/css/app.css` | Tema oscuro y densidad compacta. |
| Vistas y JS de catálogos/inventario | Aplicar `per_page` y último almacén. |
| `bin/smoke-test.php` | Comprobar rutas públicas/privadas nuevas. |
| `README.md` | Instalación y operación acumulada. |

## 9. Rutas web

| Método | Ruta | Middleware principal | Propósito |
|---|---|---|---|
| GET | `/olvide-password` | Sesión, invitado, no-cache | Mostrar solicitud. |
| POST | `/olvide-password` | Invitado, CSRF, no-cache | Registrar solicitud. |
| GET | `/restablecer-password` | Sesión, no-cache | Comprobar token y mostrar formulario. |
| POST | `/restablecer-password` | CSRF, no-cache | Actualizar contraseña. |
| GET | `/confirmar-cambio-password` | Sesión, no-cache | Comprobar token de confirmación. |
| POST | `/confirmar-cambio-password` | CSRF, no-cache | Confirmar cambio. |
| GET | `/preferencias` | Autenticación, no-cache | Mostrar preferencias. |
| PUT | `/perfil/password` | Autenticación, CSRF | Solicitar cambio confirmado. |

## 10. Endpoints JSON

| Método | Ruta | Autenticación | CSRF | Propósito |
|---|---|---:|---:|---|
| POST | `/api/auth/password/forgot` | No | Sí | Solicitar recuperación. |
| POST | `/api/auth/password/reset` | No | Sí | Restablecer mediante token. |
| POST | `/api/auth/password/change-request` | Sí | Sí | Solicitar confirmación. |
| POST | `/api/auth/password/change-confirm` | No | Sí | Confirmar el cambio. |
| GET | `/api/preferencias` | Sí | No | Leer preferencias verificadas. |
| PUT | `/api/preferencias` | Sí | Sí | Actualizar preferencias. |
| DELETE | `/api/preferencias` | Sí | Sí | Eliminar cookie y restablecer. |

### 10.1 Solicitar recuperación

```http
POST /api/auth/password/forgot
Accept: application/json
Content-Type: application/json
X-CSRF-Token: <token>
```

```json
{
  "email": "persona@example.com"
}
```

Respuesta pública:

```json
{
  "success": true,
  "message": "Si la dirección corresponde a una cuenta disponible, se enviaron instrucciones.",
  "data": [],
  "errors": []
}
```

### 10.2 Restablecer

```json
{
  "token": "64_caracteres_hexadecimales",
  "password": "NuevaClaveRobusta#2026",
  "password_confirmation": "NuevaClaveRobusta#2026"
}
```

### 10.3 Solicitar cambio desde perfil

```json
{
  "current_password": "ClaveActual#2026",
  "password": "NuevaClaveRobusta#2027",
  "password_confirmation": "NuevaClaveRobusta#2027"
}
```

### 10.4 Actualizar preferencias

```http
PUT /api/preferencias
Accept: application/json
Content-Type: application/json
X-CSRF-Token: <token>
```

```json
{
  "theme": "dark",
  "per_page": 25,
  "density": "compact",
  "last_warehouse_id": 2
}
```

## 11. Uso del `CookieHelper`

### 11.1 Crear

```php
$header = $cookieHelper->create(
    'preferencia_demo',
    'valor',
    time() + 3600,
    [
        'secure' => true,
        'http_only' => true,
        'same_site' => 'Lax',
    ]
);
$response = $response->withHeader('Set-Cookie', $header);
```

### 11.2 Leer

```php
$value = $cookieHelper->read(
    'preferencia_demo',
    $request->cookies(),
    'valor_predeterminado'
);
```

### 11.3 Verificar existencia

```php
$exists = $cookieHelper->exists('preferencia_demo', $request->cookies());
```

### 11.4 Actualizar

```php
$header = $cookieHelper->update(
    'preferencia_demo',
    'nuevo_valor',
    time() + 7200
);
```

### 11.5 Caducar

```php
$header = $cookieHelper->expire('preferencia_demo');
```

### 11.6 Eliminar

```php
$header = $cookieHelper->delete('preferencia_demo');
```

Crear y actualizar devuelven el encabezado; no llaman directamente a `header()`. Esto conserva la separación de responsabilidades de `Response`.

## 12. Variables de entorno

```dotenv
# Reloj de aplicación y base de datos
APP_TIMEZONE=America/Mexico_City
DB_TIMEZONE=

# Transporte
MAIL_TRANSPORT=log
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_AUTH=false
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=none
MAIL_TIMEOUT=15
MAIL_VERIFY_PEER=true
MAIL_DEBUG=0

# Remitente
MAIL_FROM_ADDRESS=noreply@example.test
MAIL_FROM_NAME="SIGIMO"
MAIL_REPLY_TO_ADDRESS=
MAIL_REPLY_TO_NAME="SIGIMO"
MAIL_LOG_PATH=storage/mail

# Vigencias y limpieza
PASSWORD_RESET_TTL_MINUTES=30
PASSWORD_CHANGE_TTL_MINUTES=20
PASSWORD_TOKEN_RETENTION_DAYS=30

# Limitación
PASSWORD_REQUEST_WINDOW_MINUTES=15
PASSWORD_REQUEST_MAX_EMAIL=3
PASSWORD_REQUEST_MAX_IP=10

# Preferencias
COOKIE_PREFERENCES_NAME=sigimo_preferences
COOKIE_PREFERENCES_DAYS=365
COOKIE_PREFERENCES_SAME_SITE=Lax
```

Valores permitidos:

```text
MAIL_TRANSPORT: log | smtp
MAIL_ENCRYPTION: none | tls | starttls | ssl | smtps
COOKIE_PREFERENCES_SAME_SITE: Lax | Strict | None
```

`SameSite=None` requiere cookies `Secure` y, por tanto, HTTPS.

`DB_TIMEZONE` admite desfases numéricos desde `-13:59` hasta `+14:00`. Si queda vacío, SIGIMO deriva automáticamente el desfase actual de `APP_TIMEZONE` al abrir cada conexión PDO y lo asigna a la sesión MySQL. Esto evita comparar tokens creados por PHP contra un `NOW()` de otra zona.

## 13. Instalación y actualización

### 13.1 Dependencias

```powershell
composer install
composer dump-autoload -o
```

### 13.2 Migración desde Etapa 05

Respaldo:

```bat
C:\xampp\mysql\bin\mysqldump.exe -u root -p --single-transaction sigimo > sigimo_antes_etapa06.sql
```

Migración:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\006_mail_cookies.sql
```

No ejecutes `schema.sql` sobre una base existente.

### 13.3 Comprobación

```powershell
composer check:mail
php bin/check-mail.php --db
composer test:mail-cookies
composer test
```

### 13.4 Mensaje de prueba

```powershell
composer mail:test -- --to=persona@example.com
```

### 13.5 Limpieza programada

```powershell
composer security:cleanup-password
```

El comando elimina tokens y solicitudes antiguos de acuerdo con:

```dotenv
PASSWORD_TOKEN_RETENTION_DAYS=30
```

En producción puede programarse mediante el Programador de tareas de Windows o cron.

## 14. Configuración de desarrollo sin correos reales

### 14.1 Transporte `log`

```dotenv
MAIL_TRANSPORT=log
MAIL_LOG_PATH=storage/mail
```

Después de solicitar recuperación:

```text
storage/mail/AAAAMMDD-HHMMSS-destinatario-identificador.eml
```

Abre el archivo con un editor de texto o cliente compatible con `.eml` y copia el enlace.

### 14.2 Mailpit

Configuración:

```dotenv
MAIL_TRANSPORT=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_AUTH=false
MAIL_ENCRYPTION=none
MAIL_FROM_ADDRESS=noreply@sigimo.test
```

La interfaz de desarrollo se consulta normalmente en:

```text
http://127.0.0.1:8025
```

Mailpit captura los mensajes y permite comprobar HTML, texto y encabezados sin entregarlos a Internet.

## 15. Seguridad implementada

### 15.1 Contraseñas

- `password_hash()` para todos los hashes nuevos.
- `password_verify()` para la contraseña actual.
- política mínima configurable;
- rechazo de reutilización de la vigente;
- no se registran contraseñas en logs o flash;
- el hash pendiente solo existe para confirmación desde perfil.

### 15.2 Tokens

- 256 bits aleatorios;
- HMAC con `APP_KEY` de al menos 32 caracteres;
- formato estricto de 64 caracteres hexadecimales;
- expiración;
- uso único;
- revocación;
- bloqueo `FOR UPDATE`;
- procesamiento transaccional;
- limpieza periódica.

### 15.3 Correo

- credenciales exclusivamente en `.env`;
- TLS configurable;
- verificación de certificado habilitada por defecto;
- remitente configurable;
- depuración redirigida al log;
- destinatarios y encabezados saneados;
- errores públicos genéricos;
- fallo del correo inicial revoca el token correspondiente.

### 15.4 Cookies

- contenido limitado a preferencias;
- firma HMAC;
- `HttpOnly`;
- `SameSite`;
- `Secure` en producción;
- tamaño limitado;
- nombre validado;
- rechazo de firma inválida;
- nunca se usan como fuente de permisos.

### 15.5 Auditoría y registros

Eventos principales:

```text
recuperacion_solicitada
recuperacion_enviada
recuperacion_envio_fallido
cambio_password_solicitud_fallida
cambio_password_confirmacion_solicitada
confirmacion_password_envio_fallido
recuperacion_password_completada
cambio_password_confirmado
notificacion_password_fallida
```

Se almacenan IDs, tipo, expiración, transporte y resultado. No se almacenan tokens, contraseñas, cookies ni credenciales SMTP.

## 16. Verificación ejecutada

### 16.1 Sintaxis

```text
PHP: 157 archivos revisados, 0 errores
JavaScript: 9 archivos revisados, 0 errores
```

### 16.2 Suites

| Suite | Pruebas | Fallos |
|---|---:|---:|
| Seguridad | 28 | 0 |
| Catálogos | 32 | 0 |
| Inventario | 37 | 0 |
| Correo y cookies | 39 | 0 |
| Pruebas rápidas | 72 | 0 |
| **Total** | **208** | **0** |

### 16.3 Verificador de configuración

Se ejecutó `bin/check-mail.php` con transporte `log` y valores de prueba:

```text
Dependencia PHPMailer declarada: OK
Versión bloqueada: OK
Integridad composer.lock: OK
OpenSSL: OK
APP_KEY: OK
APP_URL: OK
Transporte: OK
Remitente: OK
Directorio local: OK
Archivos de la etapa: OK
Resultado: 0 errores, 0 advertencias
```

### 16.4 Transporte local

Se ejecutó:

```powershell
php bin/send-test-email.php --to=persona@example.com
```

Resultado:

```text
Mensaje entregado al transporte configurado.
Archivo .eml creado con destinatario, remitente, asunto, HTML y encabezado de notificación.
```

El archivo de prueba se eliminó después de verificarlo y no forma parte del entregable.

## 17. Pruebas pendientes en XAMPP

El entorno de construcción no dispone de MySQL/MariaDB ni de `pdo_mysql`. Tampoco permite instalar las dependencias mediante Composer desde Internet ni conectarse a un servidor SMTP externo.

Por ello permanecen pendientes:

- ejecutar la migración 006 en MySQL/MariaDB;
- recuperar una contraseña contra una cuenta real;
- consumir el token dentro de una transacción real;
- comprobar `session_version` entre dos navegadores;
- validar límites concurrentes por correo e IP;
- probar confirmación desde perfil con persistencia;
- entregar correo mediante PHPMailer a Mailpit;
- entregar correo mediante SMTP real con TLS;
- comprobar el flujo completo en navegador gráfico.

Estas pruebas no se marcan como aprobadas.

## 18. Errores frecuentes y soluciones

### `Class "PHPMailer\\PHPMailer\\PHPMailer" not found`

Causa: falta `vendor/` o el autoload no está actualizado.

```powershell
composer install
composer dump-autoload -o
```

### `APP_KEY es obligatoria` o demasiado corta

```powershell
composer app:key
```

Copia el valor a `.env`. Debe mantenerse estable y contener al menos 32 caracteres; cambiarlo invalida tokens y cookies firmadas existentes.

### El enlace apunta a `localhost` o a una ruta incorrecta

Configura exactamente:

```dotenv
APP_URL=http://sigimo.test
```

O el dominio HTTPS real en producción.

### El correo no aparece

1. Ejecuta `composer check:mail`.
2. Comprueba `MAIL_TRANSPORT`.
3. Revisa `storage/logs/app.log`.
4. Con `log`, revisa `storage/mail`.
5. Con Mailpit, revisa puertos 1025 y 8025.
6. Con SMTP, verifica host, puerto, cifrado y autenticación.

### Error de certificado SMTP

No desactives la validación en producción. Corrige la cadena de certificados o el nombre del servidor. `MAIL_VERIFY_PEER=false` solo es admisible en un laboratorio local controlado.

### El token aparece inválido inmediatamente

Comprueba:

- que la migración 006 se ejecutó;
- que `APP_TIMEZONE` sea válida y que `DB_TIMEZONE`, si se define, use un desfase como `-06:00`;
- que la sesión MySQL muestre el desfase esperado mediante `SELECT @@session.time_zone, NOW();`;
- que el enlace completo no fue recortado;
- que no se solicitó posteriormente otro token del mismo tipo;
- que no se utilizó antes;
- que `APP_KEY` no cambió después de emitirlo.

### Las preferencias se restablecen

- Verifica que `APP_KEY` sea estable.
- No cambies el nombre de cookie entre solicitudes.
- Revisa el dominio y la ruta de la cookie.
- Con HTTPS, activa `SESSION_SECURE_COOKIE=true`.
- Una cookie alterada se descarta deliberadamente.

### MySQL informa columna o tabla inexistente

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\006_mail_cookies.sql
```

Después:

```powershell
php bin/check-mail.php --db
```

## 19. Criterios de aceptación

| Criterio | Estado |
|---|---|
| PHPMailer declarado por Composer | Cumplido |
| Transporte SMTP configurable | Implementado |
| Transporte local sin envío real | Implementado y probado |
| Recuperación con respuesta genérica | Implementada |
| Token criptográficamente seguro | Implementado |
| Solo hash del token en base | Implementado |
| Expiración, uso y revocación | Implementados |
| Confirmación desde perfil | Implementada |
| Contraseña actual obligatoria | Implementada |
| Hash pendiente, no texto plano | Implementado |
| Notificación posterior | Implementada |
| Invalidación de sesiones anteriores | Implementada |
| Limitación por correo e IP | Implementada |
| CookieHelper completo | Implementado |
| Preferencias reales | Implementadas |
| Secure, HttpOnly y SameSite | Implementados según entorno |
| Prohibición de datos sensibles en cookies | Cumplida |
| CSRF en mutaciones | Implementado |
| Auditoría sin secretos | Implementada |
| Documentación de SMTP y Mailpit | Incluida |
| Suites independientes de MySQL | 208/208 |
| Migración y flujo persistente en MySQL | Pendiente XAMPP |
| SMTP real | Pendiente entorno externo |

## 20. Issues sugeridos para GitHub

1. `feat(mail): integrar PHPMailer mediante MailerInterface`
2. `feat(auth): agregar recuperación de contraseña con token de un solo uso`
3. `feat(auth): confirmar por correo el cambio de contraseña desde perfil`
4. `feat(security): invalidar sesiones anteriores con session_version`
5. `feat(cookies): implementar CookieHelper firmado`
6. `feat(preferences): persistir tema paginación densidad y almacén`
7. `test(mail): cubrir tokens transportes y cookies`
8. `docs(mail): documentar SMTP Mailpit y migración 006`

Etiquetas sugeridas:

```text
feature
security
mail
cookies
database
testing
documentation
```

Milestone:

```text
Etapa 06 — Correo electrónico y cookies
```

## 21. Commits sugeridos

```text
feat(mail): agregar transportes log y smtp con PHPMailer
feat(auth): implementar recuperación segura de contraseña
feat(auth): confirmar cambios de contraseña por correo
feat(cookies): agregar CookieHelper y preferencias firmadas
feat(db): agregar migración de tokens y versionado de sesiones
test(mail): agregar pruebas de correo cookies y rutas
docs(mail): documentar configuración y verificación de la etapa 06
```

Estos mensajes son propuestas. No representan commits ya realizados.

## 22. Cierre de la fase

La Etapa 06 deja disponible un servicio de correo desacoplado, flujos de contraseña resistentes a enumeración y reutilización, invalidación de sesiones anteriores y una gestión real de preferencias mediante cookies firmadas.

La siguiente fase es **Etapa 07: gestión de archivos FTP**, que reutilizará autenticación, RBAC, bitácora, transacciones y variables de entorno para administrar evidencias asociadas a movimientos.
