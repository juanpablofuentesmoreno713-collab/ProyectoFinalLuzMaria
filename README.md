# SIGIMO 1.0.0

**Sistema Integral de Gestión de Inventario y Movimientos Operativos**

Proyecto académico de Desarrollo de Plataformas Web construido por diez etapas, desde análisis y diseño hasta preparación de publicación.

## Funcionalidad

- Autenticación, sesiones seguras, recuperación de contraseña y RBAC.
- Usuarios, roles y permisos granulares.
- CRUD AJAX de categorías, productos y almacenes.
- Existencias por producto y almacén.
- Entradas, salidas, transferencias y Kardex.
- Transacciones, bloqueos, idempotencia y compensaciones.
- Evidencias locales o FTP/FTPS organizadas por folio.
- Dashboard, doce informes y exportaciones CSV/XLSX/PDF.
- Cookies firmadas de preferencias.
- Bitácora.
- PHPUnit, MySQL en CI, Composer Audit y Dependency Review.
- Modo mantenimiento, HTTPS, backup, restauración, deploy y rollback.

El CRUD de productos no modifica cantidades. Toda existencia cambia mediante un movimiento confirmado o su compensación.

## Tecnologías

```text
PHP 8.2+ nativo y POO
MVC + N-Capas
Composer y PSR-4
Apache 2.4
MySQL/MariaDB e InnoDB
PDO y DAO
Bootstrap 5
JavaScript y Fetch API
PHPMailer
FTP/FTPS
Chart.js
PhpSpreadsheet
Dompdf
PHPUnit 11.5
GitHub Actions
```

## Etapas

1. Análisis y diseño.
2. Configuración y arquitectura base.
3. Autenticación y seguridad.
4. Catálogos y AJAX.
5. Inventario y movimientos.
6. Correo electrónico y cookies.
7. Gestión de archivos FTP/FTPS.
8. Dashboard e informes.
9. Pruebas e integración continua.
10. Despliegue y documentación.

Consulta el índice en:

```text
docs/indice-documentacion.md
```

## Requisitos

- PHP 8.2 o superior.
- Apache 2.4.
- MySQL o MariaDB compatible.
- Composer 2.
- Git.
- Node.js para lint JavaScript.
- Extensiones PHP: `dom`, `fileinfo`, `ftp`, `gd`, `iconv`, `libxml`, `mbstring`, `openssl`, `pdo`, `pdo_mysql`, `session`, `simplexml`, `xml`, `xmlreader`, `xmlwriter`, `zip` y `zlib`.
- SMTP para correo real.
- FTP/FTPS o almacenamiento local privado para evidencias.

## Instalación local resumida

```powershell
cd C:\xampp\htdocs
git clone URL_DEL_REPOSITORIO sigimo
cd sigimo
composer install
Copy-Item .env.example .env
composer app:key
```

Copia la clave generada a `.env`.

Crea la base:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

Crea el administrador:

```powershell
php bin/create-admin.php
```

Configura el Virtual Host con:

```text
ops/apache/sigimo-xampp-vhost.conf.example
```

Verifica:

```powershell
php bin/check.php --db
composer test:legacy
```

Manual completo:

```text
docs/manual-instalacion/manual-instalacion.md
```

## Producción

Usa:

```text
.env.production.example
ops/apache/sigimo-http.conf.example
ops/apache/sigimo-https.conf.example
ops/apache/sigimo-security.conf.example
ops/php/sigimo-production.ini.example
```

Valores mínimos:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://inventario.example.com
HEALTH_EXPOSE_DETAILS=false
SESSION_SECURE_COOKIE=true
HSTS_ENABLED=true
MAIL_TRANSPORT=smtp
FTP_TLS=true
FTP_ALLOW_PLAIN=false
```

Apache debe publicar exclusivamente:

```text
/var/www/sigimo/current/public
```

Instala dependencias de producción:

```bash
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
```

Comprueba:

```bash
php bin/check-production.php --env=/var/www/sigimo/shared/.env --db --storage
php bin/post-deploy-check.php --url=https://inventario.example.com
```

Guía completa:

```text
docs/despliegue/10-guia-produccion.md
```

## Modo mantenimiento

```bash
php bin/maintenance.php on --message="Actualización programada"
php bin/maintenance.php status
php bin/maintenance.php off
```

Durante el mantenimiento las páginas y APIs devuelven `503` de forma controlada.

## Despliegue por releases

Estructura:

```text
/var/www/sigimo/
├── current -> releases/RELEASE_ACTIVA
├── releases/
└── shared/
    ├── .env
    └── storage/
```

Ejemplo:

```bash
REPOSITORY=git@github.com:organizacion/sigimo.git \
REVISION=v1.0.0 \
DEPLOY_ROOT=/var/www/sigimo \
ops/deploy/deploy.sh
```

Rollback:

```bash
DEPLOY_ROOT=/var/www/sigimo ops/deploy/rollback.sh ID_RELEASE
```

El script de despliegue no ejecuta migraciones automáticamente. Valida base y almacenamiento, realiza el cambio atómico y recupera la release anterior si el post-deploy falla.

## Respaldos

Configura:

```text
ops/backup/backup.env.example
ops/backup/mysql-client.cnf.example
```

Ejecuta:

```bash
ops/backup/backup.sh /etc/sigimo/backup.env
```

Restaura solo con autorización. Ante un fallo, el mantenimiento permanece activo:

```bash
ops/backup/restore.sh DIRECTORIO /etc/sigimo/backup.env --confirm=RESTORE_SIGIMO
```

Consulta:

```text
docs/despliegue/10-respaldos-restauracion.md
```

## Comandos

```bash
composer lint:php
composer lint:js
composer security:scan
composer security:dependencies
composer test:legacy
composer test:unit
composer test:functional
composer test:integration
composer test:deployment
composer test

php bin/check.php --db
php bin/check-auth.php --db
php bin/check-catalogs.php --db
php bin/check-inventory.php --db
php bin/check-mail.php --db
php bin/check-files.php --db
php bin/check-reports.php --db
php bin/check-production.php --db --storage
php bin/post-deploy-check.php
```

## CI y release

```text
.github/workflows/ci.yml
.github/workflows/dependency-review.yml
.github/workflows/release-package.yml
.github/dependabot.yml
```

Una etiqueta `v*` activa la construcción de un paquete de producción y su SHA-256. El workflow no publica automáticamente en un servidor.

## Seguridad

Controles principales:

- PDO con preparaciones nativas.
- validación y escape.
- CSRF.
- RBAC en servidor.
- sesiones estrictas y regeneración.
- cookies Secure, HttpOnly y SameSite.
- HSTS y CSP.
- límite de intentos.
- tokens de un solo uso.
- evidencias privadas con MIME y SHA-256.
- neutralización de fórmulas.
- secretos en `.env`.
- health check con detalles ocultos.
- auditoría y bitácora.

Consulta:

```text
docs/seguridad/10-endurecimiento-produccion.md
```

## Documentación final

```text
docs/manual-tecnico/manual-tecnico.md
docs/manual-instalacion/manual-instalacion.md
docs/manual-usuario/manual-usuario.md
docs/operacion/runbook-operativo.md
docs/despliegue/10-checklist-publicacion.md
docs/conclusiones/conclusiones-generales.md
```

## Estado de publicación

El repositorio queda preparado para desplegarse. No se afirma que exista una publicación real hasta configurar un servidor autorizado, dominio, HTTPS, MySQL, SMTP y FTP/FTPS, y completar el checklist posterior al despliegue.
