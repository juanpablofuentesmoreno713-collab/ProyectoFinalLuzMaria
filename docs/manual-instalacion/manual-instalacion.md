# Manual de instalación de SIGIMO 1.0.0

## 1. Instalación local con XAMPP

### Requisitos

- Windows 10/11.
- XAMPP con PHP 8.2+.
- Composer 2.
- Git.
- Node.js para lint JavaScript.

### Procedimiento

```powershell
cd C:\xampp\htdocs
git clone URL_REPOSITORIO sigimo
cd sigimo
composer install
Copy-Item .env.example .env
composer app:key
```

Copia la clave generada en `.env`.

Configura MySQL:

```dotenv
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sigimo
DB_USERNAME=root
DB_PASSWORD=
```

Instala la base:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

Crea el administrador:

```powershell
php bin/create-admin.php
```

Virtual Host:

```text
ops/apache/sigimo-xampp-vhost.conf.example
```

Agrega al archivo hosts:

```text
127.0.0.1 sigimo.test
```

Verifica:

```powershell
php bin/check.php --db
composer test:legacy
```

Accede a:

```text
http://sigimo.test/login
```

## 2. Instalación de producción en Apache

### Requisitos mínimos

- Linux actualizado.
- Apache 2.4.
- PHP 8.2+ con PHP-FPM.
- MySQL 8 o MariaDB compatible.
- Composer 2.
- OpenSSL.
- dominio DNS.
- SMTP.
- FTP/FTPS o almacenamiento local privado.

### Extensiones PHP

```text
dom, fileinfo, ftp, gd, iconv, libxml, mbstring, openssl,
pdo, pdo_mysql, session, simplexml, xml, xmlreader, xmlwriter,
zip y zlib
```

### Crear estructura

```bash
sudo mkdir -p /var/www/sigimo/{releases,shared/storage}
sudo mkdir -p /var/www/sigimo/shared/storage/{logs,cache,temp,exports,mail,remote}
```

### Obtener release

```bash
sudo git clone --branch v1.0.0 --depth 1 URL_REPOSITORIO /var/www/sigimo/releases/v1.0.0
cd /var/www/sigimo/releases/v1.0.0
sudo composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
```

### Configurar entorno

```bash
sudo cp .env.production.example /var/www/sigimo/shared/.env
sudo editor /var/www/sigimo/shared/.env
sudo chmod 0640 /var/www/sigimo/shared/.env
sudo chown root:www-data /var/www/sigimo/shared/.env
```

Genera `APP_KEY`:

```bash
php bin/generate-key.php
```

Crea enlaces:

```bash
sudo rm -rf storage
sudo ln -s /var/www/sigimo/shared/storage storage
sudo ln -s /var/www/sigimo/shared/.env .env
sudo ln -sfn /var/www/sigimo/releases/v1.0.0 /var/www/sigimo/current
```

### Base de datos

Crea una cuenta limitada:

```sql
CREATE DATABASE sigimo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'sigimo_app'@'127.0.0.1' IDENTIFIED BY 'CONTRASENA_FUERTE';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON sigimo.* TO 'sigimo_app'@'127.0.0.1';
FLUSH PRIVILEGES;
```

Para la instalación inicial, ejecuta el esquema con una cuenta administrativa autorizada:

```bash
mysql -u sigimo_admin -p < database/schema.sql
mysql -u sigimo_admin -p sigimo < database/seeds.sql
```

Luego crea el administrador de la aplicación:

```bash
php bin/create-admin.php
```

### Permisos

```bash
sudo chown -R root:www-data /var/www/sigimo/releases
sudo find /var/www/sigimo/releases -type d -exec chmod 0750 {} \;
sudo find /var/www/sigimo/releases -type f -exec chmod 0640 {} \;
sudo chown -R www-data:www-data /var/www/sigimo/shared/storage
sudo find /var/www/sigimo/shared/storage -type d -exec chmod 2770 {} \;
sudo find /var/www/sigimo/shared/storage -type f -exec chmod 0660 {} \;
```

### PHP

Revisa:

```text
ops/php/sigimo-production.ini.example
```

Reinicia PHP-FPM tras aplicar cambios.

### Apache

Copia y adapta:

```text
ops/apache/sigimo-http.conf.example
ops/apache/sigimo-https.conf.example
ops/apache/sigimo-security.conf.example
```

Habilita módulos y sitio:

```bash
sudo a2enmod ssl rewrite headers proxy proxy_fcgi setenvif http2 reqtimeout
sudo a2ensite sigimo-http.conf
sudo apachectl configtest
sudo systemctl reload apache2
```

### HTTPS

```bash
sudo certbot --apache -d inventario.example.com
sudo certbot renew --dry-run
```

Después habilita el VirtualHost HTTPS definitivo y valida:

```bash
sudo apachectl configtest
sudo systemctl reload apache2
```

### Diagnóstico

```bash
cd /var/www/sigimo/current
php bin/check-production.php --env=/var/www/sigimo/shared/.env --db --storage
php bin/post-deploy-check.php --url=https://inventario.example.com
```

## 3. Actualización

1. Crear respaldo.
2. Revisar release y CI.
3. Activar mantenimiento cuando la actualización afecte la base.
4. Crear una nueva release.
5. Ejecutar `composer install --no-dev`.
6. Aplicar únicamente migraciones pendientes.
7. Cambiar `current`.
8. Recargar Apache.
9. Ejecutar post-deploy.
10. Desactivar mantenimiento.

## 4. Shared hosting

El hosting debe permitir:

- PHP 8.2+;
- Composer o carga de `vendor/` generado;
- DocumentRoot configurable hacia `public/`;
- MySQL/MariaDB;
- cron;
- SMTP;
- FTP/FTPS de salida.

Cuando no sea posible cambiar el DocumentRoot, no copies todo el proyecto a `public_html`. Coloca el código fuera del directorio público y publica únicamente el contenido de `public/`, ajustando con cuidado las rutas. Si el proveedor no permite esta separación, el entorno no cumple el modelo de seguridad recomendado.

## 5. Desinstalación

Antes de retirar el sistema:

1. generar respaldo final;
2. verificar checksum;
3. conservar `.env` cifrado si la política lo exige;
4. revocar credenciales SMTP y FTP;
5. eliminar certificados y DNS cuando corresponda;
6. retirar base y archivos solo con autorización escrita.
