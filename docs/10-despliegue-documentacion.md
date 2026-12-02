# Etapa 10 — Despliegue y documentación

## 1. Objetivo

Preparar SIGIMO para una publicación controlada mediante Apache y HTTPS, establecer permisos y variables de producción, automatizar verificaciones, respaldos y reversión, y consolidar la documentación técnica, de instalación, operación y uso.

La versión resultante es:

```text
SIGIMO 1.0.0
```

Esta etapa no afirma que el sistema haya sido publicado en un servidor real. El paquete contiene los archivos, comandos y controles para efectuar y comprobar la publicación cuando se disponga de dominio, servidor, credenciales MySQL, SMTP y FTP/FTPS.

## 2. Alcance

Se incorporan:

- Plantilla `.env.production.example`.
- Virtual Hosts Apache para HTTP, HTTPS, PHP-FPM y XAMPP.
- Fragmento de `php.ini` de producción.
- Modo mantenimiento con respuesta web y JSON `503`.
- Comando de diagnóstico previo a producción.
- Comando de comprobación HTTP posterior al despliegue.
- Despliegue por releases y enlace simbólico `current`.
- Rollback a una release anterior.
- Respaldo lógico de MySQL con checksum.
- Respaldo opcional de evidencias locales.
- Restauración protegida por confirmación explícita.
- Unidad y temporizador systemd de respaldo.
- Ejemplos de cron y logrotate.
- Workflow para construir un paquete de producción.
- Manual técnico consolidado.
- Manual de instalación.
- Manual de usuario consolidado.
- Runbook operativo.
- Guía de seguridad y endurecimiento.
- Checklist de publicación.
- Política y procedimiento de respaldo/restauración.
- Matriz de pruebas de despliegue.
- Conclusiones generales.

## 3. Correcciones de preparación para producción

### 3.1 Privacidad del endpoint de salud

Antes de esta etapa `/api/health` podía incluir versión de PHP, entorno y versión de SIGIMO. Ahora solo devuelve por defecto:

```json
{
  "application": {"status": "operational"},
  "database": {"status": "connected", "required": true},
  "timestamp": "2026-11-27T18:00:00-06:00"
}
```

Los detalles únicamente se habilitan cuando:

```dotenv
APP_DEBUG=true
```

o cuando se configura explícitamente:

```dotenv
HEALTH_EXPOSE_DETAILS=true
```

En producción ambos valores deben permanecer desactivados.

### 3.2 Modo mantenimiento

Comandos:

```bash
php bin/maintenance.php on --message="Actualización programada"
php bin/maintenance.php status
php bin/maintenance.php off
```

El estado se almacena en:

```text
storage/maintenance.flag
```

Mientras permanece activo:

- las páginas devuelven `503` con una vista controlada;
- las APIs devuelven JSON uniforme;
- se agrega `Retry-After`;
- se impide el almacenamiento en caché;
- se agrega `X-Robots-Tag: noindex, nofollow`.

### 3.3 Verificación previa

```bash
php bin/check-production.php --env=/var/www/sigimo/shared/.env
php bin/check-production.php --env=/var/www/sigimo/shared/.env --db --storage
```

Comprueba:

- versión y extensiones PHP;
- autoload y archivos obligatorios;
- directorios escribibles;
- permisos del `.env`;
- `APP_ENV=production`;
- `APP_DEBUG=false`;
- HTTPS, cookies Secure y HSTS;
- fortaleza de `APP_KEY`;
- ocultamiento de detalles del health check;
- usuario MySQL no privilegiado;
- transporte SMTP;
- FTPS o almacenamiento privado;
- conexión y tablas MySQL, cuando se usa `--db`;
- conexión/listado del almacenamiento, cuando se usa `--storage`.

### 3.4 Verificación posterior

```bash
php bin/post-deploy-check.php
php bin/post-deploy-check.php --url=https://inventario.example.com
```

Comprueba:

- `/login` disponible;
- encabezados defensivos;
- ausencia de `X-Powered-By`;
- HSTS;
- atributos de cookie;
- redirección de rutas privadas;
- disponibilidad de MySQL a través de `/api/health`;
- privacidad del health check;
- bloqueo de `.env`, `composer.json`, logs y SQL;
- redirección HTTP a HTTPS.

## 4. Arquitectura de publicación

Estructura recomendada:

```text
/var/www/sigimo/
├── current -> releases/20261127T180000Z-v1.0.0
├── releases/
│   ├── 20261127T180000Z-v1.0.0/
│   └── ...
└── shared/
    ├── .env
    └── storage/
        ├── logs/
        ├── cache/
        ├── temp/
        ├── exports/
        ├── mail/
        └── remote/
```

Apache solo publica:

```text
/var/www/sigimo/current/public
```

Nunca debe usar como `DocumentRoot` la raíz del repositorio.

## 5. Flujo de despliegue

```text
CI verde
  ↓
Respaldo verificado
  ↓
Modo mantenimiento cuando hay cambios de esquema
  ↓
Obtener release exacta
  ↓
composer install --no-dev --optimize-autoloader
  ↓
Lint + auditoría + pruebas de despliegue
  ↓
Verificación de configuración
  ↓
Migraciones incrementales pendientes
  ↓
Cambio atómico de current
  ↓
Recarga de Apache
  ↓
Verificación posterior
  ↓
Desactivar mantenimiento
  ↓
Monitoreo y cierre
```

Los cambios de base se ejecutan manualmente y con respaldo previo. El script `ops/deploy/deploy.sh` no ejecuta migraciones automáticamente para evitar aplicar una operación destructiva sin revisión.

## 6. HTTPS

Archivos:

```text
ops/apache/sigimo-http.conf.example
ops/apache/sigimo-https.conf.example
ops/apache/sigimo-security.conf.example
```

La configuración HTTPS:

- utiliza `public/` como raíz;
- desactiva índices;
- evita depender de `.htaccess` en producción;
- dirige PHP a PHP-FPM;
- admite TLS 1.2 y 1.3;
- agrega HSTS;
- elimina `X-Powered-By`;
- limita el cuerpo de solicitudes;
- registra accesos y errores por separado.

Certbot puede obtener e instalar el certificado:

```bash
sudo certbot --apache -d inventario.example.com
sudo certbot renew --dry-run
```

HSTS debe activarse después de verificar que el dominio funciona correctamente por HTTPS y que todos los subdominios incluidos también son compatibles.

## 7. Permisos

Modelo recomendado:

```bash
sudo chown -R root:www-data /var/www/sigimo/releases
sudo find /var/www/sigimo/releases -type d -exec chmod 0750 {} \;
sudo find /var/www/sigimo/releases -type f -exec chmod 0640 {} \;

sudo chown root:www-data /var/www/sigimo/shared/.env
sudo chmod 0640 /var/www/sigimo/shared/.env

sudo chown -R www-data:www-data /var/www/sigimo/shared/storage
sudo find /var/www/sigimo/shared/storage -type d -exec chmod 2770 {} \;
sudo find /var/www/sigimo/shared/storage -type f -exec chmod 0660 {} \;
```

No usar:

```text
chmod -R 777
```

## 8. Respaldos

Archivo principal:

```text
ops/backup/backup.sh
```

Ejecuta:

- `mysqldump --single-transaction`;
- compresión Gzip;
- checksum SHA-256;
- manifiesto de fecha y base;
- respaldo opcional de `storage/remote`;
- retención configurable;
- exclusión del `.env` por defecto.

Ejemplo:

```bash
sudo /var/www/sigimo/current/ops/backup/backup.sh /etc/sigimo/backup.env
```

El respaldo de una raíz FTP/FTPS remota debe realizarse en el propio servidor de archivos o mediante las herramientas del proveedor. El script solo incluye evidencias cuando el driver es local.

## 9. Restauración

La restauración requiere una confirmación literal:

```bash
sudo ops/backup/restore.sh \
  /srv/backups/sigimo/20261127T180000Z \
  /etc/sigimo/backup.env \
  --confirm=RESTORE_SIGIMO
```

El script:

1. valida checksums;
2. activa mantenimiento;
3. restaura MySQL;
4. restaura evidencias locales cuando existen;
5. desactiva mantenimiento únicamente cuando todo termina correctamente.

Si la restauración falla, el modo mantenimiento permanece activo para impedir que los usuarios trabajen sobre un estado parcial. El responsable debe revisar la causa, completar o revertir la recuperación y desactivarlo de forma explícita.

Después se debe ejecutar la verificación posterior y una prueba funcional de login, inventario, movimientos, evidencias e informes.

## 10. Operación programada

### Limpieza

```text
ops/cron/sigimo-maintenance.example
```

Ejecuta diariamente:

```bash
php bin/cleanup-login-attempts.php
php bin/cleanup-password-tokens.php
```

### Respaldo

```text
ops/systemd/sigimo-backup.service
ops/systemd/sigimo-backup.timer
```

### Logs

```text
ops/logrotate/sigimo
```

## 11. Paquete de publicación

Workflow:

```text
.github/workflows/release-package.yml
```

Se activa mediante una etiqueta `v*` o manualmente. El flujo:

1. valida Composer;
2. instala dependencias;
3. ejecuta lint, auditoría de código, auditoría de dependencias y pruebas;
4. reinstala dependencias con `--no-dev`;
5. limpia archivos de ejecución;
6. normaliza orden, propietario y marcas de tiempo del archivo;
7. crea `sigimo-{version}.tar.gz` con cabecera Gzip reproducible;
8. genera SHA-256;
9. publica ambos como artefactos de GitHub Actions.

No se conecta a un servidor ni afirma que se haya desplegado.

## 12. Documentación final

| Documento | Ruta |
|---|---|
| Manual técnico | `docs/manual-tecnico/manual-tecnico.md` |
| Manual de instalación | `docs/manual-instalacion/manual-instalacion.md` |
| Manual de usuario | `docs/manual-usuario/manual-usuario.md` |
| Guía de producción | `docs/despliegue/10-guia-produccion.md` |
| Respaldos y restauración | `docs/despliegue/10-respaldos-restauracion.md` |
| Checklist de publicación | `docs/despliegue/10-checklist-publicacion.md` |
| Runbook operativo | `docs/operacion/runbook-operativo.md` |
| Endurecimiento | `docs/seguridad/10-endurecimiento-produccion.md` |
| Matriz de pruebas | `docs/pruebas/10-matriz-pruebas.md` |
| Conclusiones | `docs/conclusiones/conclusiones-generales.md` |

## 13. Comandos de verificación

```bash
composer validate --strict --no-check-publish
composer install
composer lint:php
composer lint:js
composer security:scan
composer security:dependencies
composer test:legacy
composer test:unit
composer test:functional
composer test:integration
composer test:deployment
php bin/check-production.php --db --storage
php bin/post-deploy-check.php
```


## 14. Resultados ejecutados durante la construcción

```text
Sintaxis PHP:                         232/232
Sintaxis JavaScript:                   13/13
Seguridad:                             28/28
Catálogos:                             32/32
Inventario:                            37/37
Correo y cookies:                      39/39
Archivos y evidencias:                 40/40
Dashboard e informes:                  56/56
Despliegue:                            87/87
Pruebas rápidas HTTP:                  86/86
Total de regresión CLI:               405/405
Auditoría estática:                     0 errores
Pruebas de runtime de Etapa 10:        13/13
Comprobaciones HTTP adicionales:       13/13
Simulación deploy/rollback:              3/3
Simulación backup/restore:               3/3
Sintaxis Bash:                           4/4
YAML:                                    5/5
```

La simulación de respaldo utilizó un cliente `mysqldump` controlado y verificó compresión, evidencias, manifiesto y SHA-256. No sustituye un respaldo contra la base MySQL real. El verificador de producción también se ejecutó contra `.env.production.example` y rechazó correctamente marcadores, permisos débiles y extensiones ausentes.

No se ejecutaron en este entorno: Composer/PHPUnit oficiales, MySQL, Apache con el VirtualHost definitivo, DNS, Certbot, SMTP, FTPS, PowerShell ni GitHub Actions. Esos controles permanecen documentados como pendientes del servidor de destino.

## 15. Errores frecuentes

### Apache muestra la raíz del repositorio

Causa: `DocumentRoot` incorrecto.

Solución:

```text
DocumentRoot /var/www/sigimo/current/public
```

### Error 500 y log no escribible

```bash
sudo chown -R www-data:www-data /var/www/sigimo/shared/storage
sudo chmod -R u+rwX,g+rwX,o-rwx /var/www/sigimo/shared/storage
```

### La sesión no funciona después de activar HTTPS

Verificar:

```dotenv
APP_URL=https://inventario.example.com
SESSION_SECURE_COOKIE=true
SESSION_COOKIE_DOMAIN=inventario.example.com
```

### Certificado no renueva

```bash
sudo certbot certificates
sudo certbot renew --dry-run
systemctl list-timers | grep certbot
```

### El health check devuelve 503

Comprobar:

```bash
php bin/check-production.php --db
journalctl -u apache2
sudo tail -f /var/www/sigimo/shared/storage/logs/app.log
```

### El despliegue falla después de cambiar `current`

`deploy.sh` intenta restaurar automáticamente la release anterior cuando falla la comprobación posterior. Revisa su salida y confirma el destino de `current`:

```bash
readlink -f /var/www/sigimo/current
```

Cuando se requiera una reversión manual:

```bash
DEPLOY_ROOT=/var/www/sigimo ops/deploy/rollback.sh ID_RELEASE_ANTERIOR
```

## 16. Criterios de aceptación

- La versión declarada es `1.0.0`.
- El servidor publica exclusivamente `public/`.
- HTTP redirige a HTTPS.
- PHP no muestra errores internos.
- `.env` no es público y posee permisos restrictivos.
- Sesiones y preferencias usan cookies Secure.
- El endpoint de salud no expone detalles técnicos.
- Existe un modo mantenimiento controlado.
- El despliegue puede revertirse sin copiar archivos manualmente.
- Se generan respaldos verificables con SHA-256.
- Existe un procedimiento de restauración probado en un entorno autorizado.
- Las comprobaciones de producción terminan sin errores.
- Los manuales técnicos y de usuario están disponibles.
- El checklist posterior al despliegue está completado.

## 17. Issues sugeridos

```text
DEP-100 Configurar servidor y PHP-FPM
DEP-101 Publicar VirtualHost y obtener certificado TLS
DEP-102 Configurar secretos y cuenta MySQL restringida
DEP-103 Configurar SMTP y FTPS
DEP-104 Instalar respaldo programado y probar restauración
DEP-105 Ejecutar publicación y checklist posterior
DOC-100 Revisar manual técnico
DOC-101 Validar manual de usuario con usuarios piloto
OPS-100 Configurar monitoreo y alertas
```

## 18. Commits sugeridos

```text
feat(deploy): agregar modo mantenimiento y verificadores de producción
devops(apache): agregar virtual hosts HTTP y HTTPS
devops(backup): agregar respaldo, restauración y temporizador
devops(release): agregar paquete reproducible y rollback
docs: consolidar manual técnico, instalación y operación
docs: agregar manual de usuario y conclusiones
```

## 19. Referencias oficiales consultadas

- Apache HTTP Server 2.4 — Virtual Hosts: `https://httpd.apache.org/docs/2.4/vhosts/`
- Apache HTTP Server 2.4 — SSL/TLS: `https://httpd.apache.org/docs/current/en/ssl/`
- Apache HTTP Server — Security Tips: `https://httpd.apache.org/docs/current/en/misc/security_tips.html`
- Certbot — User Guide: `https://eff-certbot.readthedocs.io/en/stable/using.html`
- PHP — Error configuration: `https://www.php.net/manual/en/errorfunc.configuration.php`
- PHP — Session configuration: `https://www.php.net/manual/en/session.configuration.php`
- PHP — OPcache configuration: `https://www.php.net/manual/en/opcache.configuration.php`
- Composer — Autoloader optimization: `https://getcomposer.org/doc/articles/autoloader-optimization.md`
- MySQL 8.4 — mysqldump: `https://dev.mysql.com/doc/refman/8.4/en/mysqldump.html`
