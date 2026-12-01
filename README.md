# SIGIMO

**Sistema Integral de Gestión de Inventario y Movimientos Operativos**

Proyecto académico acumulado desarrollado por etapas:

1. Análisis y diseño.
2. Configuración y arquitectura base.
3. Autenticación y seguridad.
4. Catálogos y AJAX.
5. Inventario y movimientos.
6. Correo electrónico y cookies.
7. Gestión de archivos FTP/FTPS y evidencias digitales.
8. Dashboard e informes.
9. Pruebas e integración continua.

La aplicación usa PHP 8.2+ nativo orientado a objetos, MVC/N-Capas, Composer y PSR-4, Apache, MySQL/MariaDB, PDO, DAO, servicios, Helpers, Middleware, Bootstrap 5, JavaScript, Fetch API, PHPMailer, FTP/FTPS, Chart.js, PhpSpreadsheet, Dompdf, CSV nativo, PHPUnit 11.5, GitHub Actions y un Router personalizado.

## Estado actual

La versión **0.9.0** incorpora:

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
- Evidencias PDF e imágenes asociadas a movimientos y organizadas por folio.
- Adaptador privado local para desarrollo y servicio FTP/FTPS para producción o laboratorio.
- Listado, carga, descarga, baja lógica y auditoría de evidencias.
- Administrador remoto para navegar, crear y retirar directorios vacíos y archivos huérfanos.
- Validación por extensión, MIME real, tamaño y SHA-256.
- Confinamiento de rutas, nombres remotos aleatorios y compensación ante fallos entre MySQL y el almacenamiento.
- Dashboard con indicadores calculados desde la base de datos.
- Gráficas de entradas, salidas, transferencias y distribución por almacén.
- Últimos movimientos, evidencias y alertas de abastecimiento.
- Doce informes operativos con filtros, paginación y resúmenes globales.
- Exportaciones CSV, Excel y PDF que respetan los filtros aplicados.
- Neutralización de fórmulas en CSV/XLSX y auditoría de exportaciones.
- Protección adicional del informe de bitácora mediante `bitacora.ver`.
- PHPUnit organizado en suites unitarias, funcionales y de integración.
- Base de datos `*_test` reconstruida desde `schema.sql` y `seeds.sql`.
- Integración real con MySQL 8.4 dentro de GitHub Actions.
- Prueba multiproceso de salidas concurrentes para impedir stock negativo.
- Workflow de calidad sobre PHP 8.2 y PHP 8.4.
- Auditoría estática de seguridad, `composer audit --locked` y Dependency Review.
- Dependabot para Composer y GitHub Actions.
- Reportes JUnit y artefactos de diagnóstico retenidos por CI.
- Correcciones de precisión decimal y neutralización de fórmulas detectadas por las nuevas pruebas.

El CRUD de productos no modifica cantidades. Toda existencia cambia únicamente mediante un movimiento confirmado o su compensación.

## Requisitos

- Windows 10/11 o un servidor compatible con PHP.
- XAMPP con PHP 8.2 o superior, Apache y MySQL/MariaDB.
- Composer 2.
- Extensiones PHP `pdo`, `pdo_mysql`, `session`, `json`, `openssl`, `filter`, `ctype`, `hash`, `fileinfo`, `ftp`, `dom`, `gd`, `iconv`, `libxml`, `mbstring`, `simplexml`, `xml`, `xmlreader`, `xmlwriter`, `zip` y `zlib`.
- Git.
- Navegador moderno con Fetch API y JavaScript.
- Servidor SMTP para producción o pruebas reales.
- Mailpit opcional para capturar correos localmente.
- Servidor FTP con TLS explícito (FTPS) para el transporte remoto; el modo local sirve para desarrollo.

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

Composer instalará PHPMailer, PhpSpreadsheet y Dompdf, además de generar `vendor/autoload.php` para `App\` y las dependencias externas.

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

EVIDENCE_STORAGE_DRIVER=local
EVIDENCE_LOCAL_ROOT=storage/remote
EVIDENCE_MAX_BYTES=10485760
EVIDENCE_MAX_PER_MOVEMENT=20
EVIDENCE_ALLOWED_EXTENSIONS=pdf,jpg,jpeg,png,webp
EVIDENCE_VERIFY_DOWNLOAD_CHECKSUM=true
FTP_TLS=true
FTP_ALLOW_PLAIN=false

REPORT_DEFAULT_PER_PAGE=25
REPORT_MAX_PER_PAGE=100
REPORT_MAX_EXPORT_ROWS=50000
REPORT_MAX_DATE_RANGE_DAYS=366
REPORT_EXPORT_PATH=storage/exports
REPORT_CSV_DELIMITER=,
DASHBOARD_DEFAULT_DAYS=30
DASHBOARD_MAX_DAYS=366
DASHBOARD_LATEST_MOVEMENTS=10
DASHBOARD_WAREHOUSE_LIMIT=12
DASHBOARD_LOW_STOCK_LIMIT=8
CHART_JS_URL=https://cdn.jsdelivr.net/npm/chart.js@4.6.2/dist/chart.umd.min.js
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
EVIDENCE_STORAGE_DRIVER=ftp
FTP_TLS=true
FTP_ALLOW_PLAIN=false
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
| `/dashboard` | `dashboard.ver` | Consultar indicadores y gráficas. |
| `/reportes` | `reportes.ver` | Consultar informes; exportar requiere `reportes.exportar`. |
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
| `/evidencias` | `evidencias.ver` | Consultar, cargar, descargar y retirar evidencias según permisos. |
| `/archivos` | `archivos.administrar` | Navegar y administrar el directorio remoto autorizado. |

## Verificación

Sin MySQL y con el almacenamiento local de desarrollo:

```powershell
composer check
composer check:auth
composer check:catalogs
composer check:inventory
composer check:mail
composer check:files
composer check:reports
composer storage:test
composer test
```

Con MySQL activo y después de aplicar la migración 007:

```powershell
php bin/check.php --db
php bin/check-auth.php --db
php bin/check-catalogs.php --db
php bin/check-inventory.php --db
php bin/check-mail.php --db
php bin/check-files.php --db
php bin/check-reports.php --db
```

Para probar el servidor FTP/FTPS configurado, sin utilizar datos de producción:

```powershell
php bin/check-files.php --remote
composer storage:test
```

`storage:test` crea un directorio de diagnóstico, transfiere 2 KiB aleatorios, verifica SHA-256, renombra, descarga y elimina todos los elementos creados. Ejecútalo únicamente con un usuario confinado a `FTP_ROOT`.

Resultados de las suites independientes de MySQL incluidas en esta entrega:

- Seguridad: **28/28**.
- Catálogos: **32/32**.
- Inventario: **37/37**.
- Correo y cookies: **39/39**.
- Archivos y evidencias: **40/40**.
- Dashboard e informes: **56/56**.
- Pruebas rápidas: **86/86**.
- Total: **318 comprobaciones, 0 fallos**.
- Exportación CSV: **ejecutada correctamente**.
- Ciclo completo del adaptador local: **aprobado**.

Las operaciones persistentes, la migración MySQL, la concurrencia real, el envío SMTP y la conexión a un servidor FTP/FTPS real deben ejecutarse en XAMPP o en un entorno de integración antes de marcarse como aprobadas.

## Comandos

| Comando | Propósito |
|---|---|
| `composer install` | Instala PHPMailer, PhpSpreadsheet, Dompdf y genera autoload PSR-4. |
| `composer serve` | Inicia el servidor integrado de PHP. |
| `composer check` | Verifica requisitos generales. |
| `composer check:auth` | Verifica autenticación, RBAC y bitácora. |
| `composer check:catalogs` | Verifica catálogos y AJAX. |
| `composer check:inventory` | Verifica inventario y movimientos. |
| `composer check:mail` | Verifica correo, cookies, APP_KEY y archivos de la Etapa 06. |
| `composer check:files` | Verifica configuración, extensiones y estructura de evidencias. |
| `composer check:reports` | Verifica dependencias, extensiones, configuración e índices de informes. |
| `composer test:security` | Ejecuta 28 pruebas de seguridad. |
| `composer test:catalogs` | Ejecuta 32 pruebas de catálogos. |
| `composer test:inventory` | Ejecuta 37 pruebas de inventario. |
| `composer test:mail-cookies` | Ejecuta 39 pruebas de correo y cookies. |
| `composer test:files` | Ejecuta 40 pruebas de rutas, almacenamiento, validación y vistas. |
| `composer test:reports` | Ejecuta 56 pruebas de Dashboard, filtros, exportación y RBAC. |
| `composer test:smoke` | Ejecuta 86 pruebas rápidas. |
| `composer test` | Ejecuta las siete suites acumuladas. |
| `composer mail:test -- --to=correo` | Envía un mensaje al transporte configurado. |
| `composer storage:test` | Ejecuta un ciclo no destructivo sobre el transporte de archivos configurado. |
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

## Actualización desde la Etapa 06

Conserva `.env` y la base existente. Realiza un respaldo antes de reemplazar archivos:

```bat
C:\xampp\mysql\bin\mysqldump.exe -u root -p --single-transaction sigimo > sigimo_antes_etapa07.sql
```

Después:

```powershell
cd C:\xampp\htdocs\sigimo
composer validate --strict
composer install
composer dump-autoload -o
```

Agrega las variables de la Etapa 07 desde `.env.example` y aplica únicamente la nueva migración:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\007_ftp_evidence_files.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

No ejecutes `schema.sql` sobre una base con información.

## Almacenamiento de evidencias

### Modo local de desarrollo

```dotenv
EVIDENCE_STORAGE_DRIVER=local
EVIDENCE_LOCAL_ROOT=storage/remote
```

Los archivos se guardan fuera de `public/`, dentro de un directorio ignorado por Git. Este modo permite probar el módulo sin servidor FTP.
El adaptador rechaza rutas con `..`, raíces dentro de `public/` y raíces basadas en enlaces simbólicos.

### FTPS recomendado

```dotenv
EVIDENCE_STORAGE_DRIVER=ftp
FTP_HOST=ftp.example.com
FTP_PORT=21
FTP_USERNAME=sigimo_evidencias
FTP_PASSWORD=SECRETO_SOLO_EN_ENV
FTP_ROOT=/sigimo
FTP_PASSIVE=true
FTP_TLS=true
FTP_ALLOW_PLAIN=false
FTP_TIMEOUT=30
```

`FTP_TLS=true` utiliza FTPS explícito mediante `ftp_ssl_connect()`. La extensión FTP de PHP no ofrece una opción para validar el certificado del servidor; por ello, usa una red y un proveedor de confianza, credenciales limitadas y un usuario confinado a `FTP_ROOT`. No confundas FTPS con SFTP: SFTP utiliza SSH y no está implementado en esta etapa.

FTP sin cifrado solo debe habilitarse en un laboratorio aislado:

```dotenv
FTP_TLS=false
FTP_ALLOW_PLAIN=true
```

### Organización remota

```text
FTP_ROOT/
├── movimientos/
│   └── AAAA/
│       └── MM/
│           └── FOLIO/
│               └── evidencias/
│                   └── ev-AAAAMMDDHHMMSS-token-nombre.ext
├── .sigimo-temp/
└── .sigimo-trash/
```

Las áreas `.sigimo-*` son internas, no aparecen en el navegador remoto y no pueden administrarse desde la interfaz.

## Endpoints de evidencias y archivos

| Método | Ruta | Permiso | CSRF | Propósito |
|---|---|---|---:|---|
| GET | `/api/evidencias` | `evidencias.ver` | No | Listar y filtrar metadatos. |
| GET | `/api/evidencias/opciones` | `evidencias.ver` | No | Obtener movimientos y límites. |
| GET | `/api/evidencias/{id}` | `evidencias.ver` | No | Consultar un metadato activo. |
| GET | `/api/evidencias/{id}/descargar` | `evidencias.ver` | No | Descargar y verificar integridad. |
| POST | `/api/movimientos/{id}/evidencias` | `evidencias.crear` | Sí | Cargar `multipart/form-data`. |
| DELETE | `/api/evidencias/{id}` | `evidencias.eliminar` | Sí | Retirar archivo y conservar historial. |
| GET | `/api/archivos` | `archivos.administrar` | No | Listar el directorio autorizado. |
| GET | `/api/archivos/descargar` | `archivos.administrar` | No | Descargar un archivo remoto acotado. |
| POST | `/api/archivos/directorios` | `archivos.administrar` | Sí | Crear un directorio. |
| DELETE | `/api/archivos/directorios` | `archivos.administrar` | Sí | Eliminar un directorio vacío. |
| DELETE | `/api/archivos/archivo` | `archivos.administrar` | Sí | Eliminar un archivo huérfano. |

Un archivo relacionado con una evidencia activa no puede eliminarse desde `/archivos`; debe retirarse desde `/evidencias` para conservar la consistencia de MySQL y la bitácora.

## Seguridad aplicada en la Etapa 07

- Rutas relativas normalizadas; se rechazan `..`, rutas absolutas, unidades de Windows, esquemas y caracteres de control.
- Directorio raíz remoto fijo y usuario FTP restringido.
- FTPS habilitado de forma predeterminada y FTP plano bloqueado salvo aceptación explícita.
- Extensiones admitidas configurables, con PDF, JPEG, PNG y WebP como valores iniciales.
- MIME detectado mediante `fileinfo`; no se confía en el tipo declarado por el navegador.
- Rechazo de extensiones ejecutables intermedias como `archivo.php.png`.
- Límite de tamaño, máximo de evidencias por movimiento y SHA-256.
- Nombres remotos aleatorios; el nombre original solo se conserva como metadato.
- Archivos almacenados fuera de `public/` y servidos como descarga autenticada.
- Promoción desde un nombre temporal antes de insertar metadatos.
- Compensación remota si la transacción MySQL falla.
- Papelera temporal para restaurar el archivo cuando falla la baja lógica.
- CSRF y permisos RBAC en todas las mutaciones.
- Auditoría de carga, descarga, retiro y administración remota.
- Descargas con `Content-Disposition: attachment`, `nosniff` y caché deshabilitada.
- Credenciales exclusivamente en `.env`; no se registran ni se devuelven a la interfaz.

La validación de MIME reduce cargas accidentales o triviales, pero no reemplaza un antivirus. En producción, agrega análisis antimalware en el perímetro o antes de promover el archivo.

## Estructura añadida en la Etapa 07

```text
app/
├── Controllers/
│   ├── Api/
│   │   ├── EvidenceController.php
│   │   └── RemoteFileController.php
│   └── Web/Files/FileController.php
├── DAO/EvidenceDAO.php
├── DTO/UploadedFile.php
├── Exceptions/
│   ├── ServiceUnavailableException.php
│   └── StorageException.php
├── Services/
│   ├── EvidenceService.php
│   ├── RemoteFileService.php
│   └── Storage/
│       ├── FTPService.php
│       ├── LocalStorageService.php
│       ├── PathGuard.php
│       └── RemoteStorageInterface.php
└── Validation/EvidenceValidator.php

bin/
├── check-files.php
├── files-test.php
└── storage-test.php

database/migrations/007_ftp_evidence_files.sql

public/assets/js/
├── evidences.js
└── remote-files.js

resources/views/
├── evidence/index.php
└── files/index.php

storage/remote/.gitkeep
```

## Documentación de la Etapa 07

- `docs/07-gestion-archivos-ftp-ftps.md`
- `docs/api/evidencias-archivos.md`
- `docs/despliegue/07-ftp-ftps.md`
- `docs/manual-usuario/07-evidencias-archivos.md`
- `docs/seguridad/07-ftp-evidencias.md`
- `docs/pruebas/07-matriz-pruebas.md`
- `docs/pruebas/07-resultados-verificacion.txt`

## Actualización desde la Etapa 07

Realiza un respaldo:

```bat
C:\xampp\mysql\bin\mysqldump.exe -u root -p --single-transaction sigimo > sigimo_antes_etapa08.sql
```

Después de sustituir el código:

```powershell
cd C:\xampp\htdocs\sigimo
composer validate --strict
composer install
composer dump-autoload -o
```

Agrega al `.env` las variables `REPORT_*`, `DASHBOARD_*` y `CHART_JS_URL` incluidas en `.env.example`.

Aplica únicamente la migración nueva:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\008_dashboard_reports.sql
```

No ejecutes `schema.sql` sobre una base que ya contiene información.

## Dashboard e informes

Rutas principales:

```text
GET /dashboard
GET /reportes
GET /api/dashboard
GET /api/reportes/opciones
GET /api/reportes/{report}
GET /api/reportes/{report}/exportar?format=csv|xlsx|pdf
```

Permisos:

```text
dashboard.ver
reportes.ver
reportes.exportar
bitacora.ver
```

Informes:

```text
Catálogo de productos
Inventario general
Inventario por almacén
Existencias por categoría
Productos con stock bajo
Productos agotados
Historial de entradas
Historial de salidas
Historial de transferencias
Kardex por producto
Valor referencial del inventario
Bitácora de operaciones
```

El informe de bitácora requiere `bitacora.ver` además del permiso general. CSV utiliza `fputcsv()`, XLSX utiliza PhpSpreadsheet y PDF utiliza Dompdf. Los textos que comienzan por caracteres de fórmula se neutralizan antes de exportarse.

## Estructura añadida en la Etapa 08

```text
app/
├── Controllers/Api/DashboardController.php
├── Controllers/Api/ReportController.php
├── Controllers/Web/DashboardController.php
├── Controllers/Web/Reports/ReportController.php
├── DAO/DashboardDAO.php
├── DAO/ReportDAO.php
├── DTO/ReportExport.php
├── Helpers/SpreadsheetSanitizer.php
├── Services/DashboardService.php
├── Services/ReportService.php
├── Services/ReportExportService.php
├── Services/Export/
│   ├── CsvReportExporter.php
│   ├── ExcelReportExporter.php
│   ├── PdfReportExporter.php
│   ├── ReportExporterInterface.php
│   └── ReportValueFormatter.php
└── Validation/ReportValidator.php

bin/
├── check-reports.php
└── reports-test.php

config/reports.php
database/migrations/008_dashboard_reports.sql
public/assets/js/dashboard.js
public/assets/js/reports.js
resources/views/dashboard/index.php
resources/views/reports/index.php
storage/exports/.gitkeep
```

## Documentación de la Etapa 08

- `docs/08-dashboard-informes.md`
- `docs/api/dashboard-informes.md`
- `docs/despliegue/08-dependencias-exportacion.md`
- `docs/manual-usuario/08-dashboard-informes.md`
- `docs/seguridad/08-informes-exportaciones.md`
- `docs/pruebas/08-matriz-pruebas.md`
- `docs/pruebas/08-resultados-verificacion.txt`

## Etapa 09: pruebas e integración continua

Configuración principal:

```text
phpunit.xml
tests/Unit/
tests/Functional/
tests/Integration/
tests/Support/
.github/workflows/ci.yml
.github/workflows/dependency-review.yml
.github/dependabot.yml
```

Comandos locales:

```powershell
composer lint:php
composer lint:js
composer security:scan
composer security:dependencies
composer test:legacy
composer test:unit
composer test:functional
composer test:integration
```

Para preparar la base de integración:

```powershell
Copy-Item .env.testing.example .env.testing
php bin/test-db-reset.php
```

`TEST_DB_DATABASE` debe terminar en `_test`. El script se niega a reconstruir una base con otro nombre. Las pruebas de integración crean el esquema real, ejecutan semillas y validan catálogos, autenticación, tokens, movimientos, rollback, concurrencia, evidencias e informes.

GitHub Actions ejecuta dos trabajos de calidad en PHP 8.2 y 8.4, y un trabajo obligatorio con MySQL 8.4 y PHP 8.2. Los resultados JUnit y los reportes de auditoría se publican como artefactos.

### Estado de verificación de la Etapa 09

Ejecutado en el entorno de construcción:

```text
Regresión CLI acumulada:                     318/318
Pruebas unitarias con arnés local:             28/28
Pruebas funcionales con arnés local:             8/8
Sintaxis PHP:                      226 archivos, 0 errores
Sintaxis JavaScript:                13 archivos, 0 errores
Auditoría estática propia:                      0 errores
```

Pendiente en un entorno con Composer y MySQL:

```text
Ejecución oficial con PHPUnit 11.5
25 pruebas de integración con MySQL
composer audit --locked
GitHub Actions y Dependency Review
```

No se declara aprobada ninguna comprobación pendiente.

## Documentación de la Etapa 09

- `docs/09-pruebas-integracion-continua.md`
- `docs/github/09-integracion-continua.md`
- `docs/seguridad/09-auditoria-seguridad.md`
- `docs/pruebas/09-plan-pruebas.md`
- `docs/pruebas/09-matriz-pruebas.md`
- `docs/pruebas/09-resultados-verificacion.txt`
- `docs/correcciones/09-correcciones.md`

## Próxima etapa

La Etapa 10 cubrirá despliegue, HTTPS, publicación, respaldos, manual técnico final y manual de usuario consolidado.
