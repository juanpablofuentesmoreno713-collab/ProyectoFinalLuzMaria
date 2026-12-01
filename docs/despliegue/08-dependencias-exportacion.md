# Despliegue — Dependencias de Dashboard y exportaciones

## 1. Requisitos

```text
PHP 8.2 o posterior
Composer 2
MySQL/MariaDB
pdo_mysql
dom
gd
iconv
libxml
mbstring
simplexml
xml
xmlreader
xmlwriter
zip
zlib
```

Paquetes Composer:

```text
phpoffice/phpspreadsheet
dompdf/dompdf
```

Frontend:

```text
Chart.js 4.6.2 o una copia local compatible
```

## 2. Verificar PHP utilizado por CLI

```powershell
where.exe php
php --ini
php -v
php -m
```

El ejecutable de Composer debe corresponder al mismo PHP que contiene las extensiones.

## 3. XAMPP

Archivo habitual:

```text
C:\xampp\php\php.ini
```

Revisa al menos:

```ini
extension=gd
extension=mbstring
extension=pdo_mysql
extension=zip
```

No agregues una segunda línea si la extensión ya está activa.

Después:

1. reinicia Apache;
2. cierra y abre la terminal;
3. ejecuta `php -m`;
4. consulta `phpinfo()` únicamente en local y elimínalo al terminar.

## 4. Instalar dependencias

```powershell
cd C:\xampp\htdocs\sigimo
composer validate --strict
composer install
composer dump-autoload -o
```

Comprobar:

```powershell
composer show phpoffice/phpspreadsheet
composer show dompdf/dompdf
```

No subas `vendor/` al repositorio.

## 5. Migración

Respaldo:

```bat
C:\xampp\mysql\bin\mysqldump.exe -u root -p --single-transaction sigimo > sigimo_antes_etapa08.sql
```

Migración:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\008_dashboard_reports.sql
```

Validación SQL:

```sql
SHOW INDEX FROM movimientos WHERE Key_name = 'idx_movimientos_estado_fecha';
SHOW INDEX FROM evidencias WHERE Key_name = 'idx_evidencias_estado_fecha';
SHOW INDEX FROM detalle_movimientos WHERE Key_name = 'idx_detalle_movimiento_cantidad';
```

## 6. Directorio temporal

```text
storage/exports
```

Windows/XAMPP normalmente hereda permisos del proyecto. En Linux:

```bash
mkdir -p storage/exports
chown -R www-data:www-data storage/exports
chmod 750 storage/exports
```

No utilices permisos `777` en producción salvo diagnóstico temporal controlado.

## 7. Chart.js

### CDN

```dotenv
CHART_JS_URL=https://cdn.jsdelivr.net/npm/chart.js@4.6.2/dist/chart.umd.min.js
```

La CSP debe permitir ese origen.

### Archivo local

1. Obtén una copia fija y revisada.
2. Guárdala, por ejemplo, en:

```text
public/assets/vendor/chartjs/chart.umd.min.js
```

3. Configura:

```dotenv
CHART_JS_URL=/assets/vendor/chartjs/chart.umd.min.js
```

4. Elimina el origen CDN de la CSP cuando ya no sea necesario.

No uses una URL que apunte a `latest` en producción.

## 8. Configuración recomendada

```dotenv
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
CHART_JS_URL=/assets/vendor/chartjs/chart.umd.min.js
```

Para servidores con poca memoria, reduce `REPORT_MAX_EXPORT_ROWS`.

## 9. PHP en producción

Valores de referencia que deben adaptarse a la capacidad real:

```ini
memory_limit=256M
max_execution_time=120
```

No aumentes estos límites sin medir. PhpSpreadsheet y Dompdf pueden consumir memoria proporcional al número de celdas o elementos renderizados.

Mantén:

```dotenv
APP_ENV=production
APP_DEBUG=false
SESSION_SECURE_COOKIE=true
HSTS_ENABLED=true
```

## 10. Verificación

```powershell
php bin/check-reports.php
php bin/check-reports.php --db
composer test:reports
composer test
```

Prueba manual:

```text
/dashboard
/reportes
/api/dashboard
/api/reportes/opciones
```

Exporta un informe pequeño a cada formato antes de habilitarlo para todos los roles.

## 11. Diagnóstico

### Composer informa extensiones faltantes

Comprueba:

```powershell
php --ini
php -m
composer check-platform-reqs
```

### Apache y CLI muestran extensiones diferentes

XAMPP puede usar archivos `php.ini` distintos o la terminal puede resolver otro `php.exe`. Compara `php --ini` con `phpinfo()`.

### PDF consume demasiada memoria

- filtra más datos;
- reduce `REPORT_MAX_EXPORT_ROWS`;
- revisa imágenes o fuentes externas;
- conserva A4 horizontal;
- considera segmentar el informe en una etapa posterior.

### XLSX no se puede abrir

- ejecuta `composer install` de nuevo;
- verifica `ext-zip`;
- elimina archivos parciales anteriores;
- revisa el log privado de SIGIMO.
