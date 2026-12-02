# Guía de despliegue de SIGIMO 1.0.0 en producción

## 1. Principios

- Publicar únicamente `public/`.
- Usar una release identificable y reproducible.
- Mantener `.env` y `storage/` fuera de la release.
- Ejecutar pruebas antes del cambio.
- Respaldar antes de migrar.
- Habilitar HTTPS antes de cookies Secure y HSTS.
- Conservar una ruta de rollback.
- Verificar después de cada cambio.

## 2. Precondiciones manuales

- Dominio resuelto a la IP correcta.
- Puertos 80 y 443 permitidos.
- Usuario del sistema para despliegue.
- Apache y PHP-FPM disponibles.
- Base creada y cuenta de aplicación limitada.
- SMTP probado.
- FTPS o almacenamiento privado probado.
- respaldo y restauración definidos.
- CI de la revisión verde.

## 3. Preparar el servidor

```bash
sudo mkdir -p /var/www/sigimo/{releases,shared/storage}
sudo mkdir -p /var/www/sigimo/shared/storage/{logs,cache,temp,exports,mail,remote}
sudo chown -R root:www-data /var/www/sigimo
sudo chown -R www-data:www-data /var/www/sigimo/shared/storage
```

Copia la plantilla:

```bash
sudo cp .env.production.example /var/www/sigimo/shared/.env
sudo chmod 0640 /var/www/sigimo/shared/.env
sudo chown root:www-data /var/www/sigimo/shared/.env
```

Completa todos los valores `CAMBIAR_*`.

## 4. Preparar Apache

Adapta:

```text
ops/apache/sigimo-http.conf.example
ops/apache/sigimo-https.conf.example
ops/apache/sigimo-security.conf.example
```

Valida:

```bash
sudo apachectl configtest
sudo apachectl -S
```

`DocumentRoot` debe terminar exactamente en:

```text
/current/public
```

## 5. Certificado

```bash
sudo certbot --apache -d inventario.example.com
sudo certbot renew --dry-run
```

Comprueba el temporizador:

```bash
systemctl list-timers | grep -i certbot
```

## 6. Publicación manual

```bash
release=/var/www/sigimo/releases/20261127T180000Z-v1.0.0
sudo git clone --branch v1.0.0 --depth 1 URL_REPOSITORIO "$release"
cd "$release"
sudo -u deploy composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
sudo ln -s /var/www/sigimo/shared/.env .env
sudo rm -rf storage
sudo ln -s /var/www/sigimo/shared/storage storage
```

Verifica:

```bash
php bin/lint-php.php
php bin/lint-js.php --required
php bin/security-audit.php
php bin/deployment-test.php
php bin/check-production.php --env=/var/www/sigimo/shared/.env --db --storage
```

### Migraciones

Revisa qué migraciones ya se aplicaron. No ejecutes `schema.sql` sobre producción existente.

Para actualizar desde la Etapa 09 a 10 no se requiere una migración de base.

### Activar release

```bash
sudo ln -sfn "$release" /var/www/sigimo/current.next
sudo mv -Tf /var/www/sigimo/current.next /var/www/sigimo/current
sudo systemctl reload apache2
```

### Post-deploy

```bash
php /var/www/sigimo/current/bin/post-deploy-check.php
```

## 7. Publicación automatizada

```bash
export REPOSITORY=git@github.com:organizacion/sigimo.git
export REVISION=v1.0.0
export DEPLOY_ROOT=/var/www/sigimo
sudo -E /var/www/sigimo/current/ops/deploy/deploy.sh
```

El script no aplica migraciones. Deben revisarse y ejecutarse por separado antes de invocarlo. Sí ejecuta `check-production --db --storage`, cambia `current` de forma atómica, retira un mantenimiento previamente activo justo antes de la comprobación pública y restaura automáticamente la release anterior si el post-deploy falla.

## 8. Rollback

Lista releases:

```bash
ls -1 /var/www/sigimo/releases
```

Aplica:

```bash
DEPLOY_ROOT=/var/www/sigimo ops/deploy/rollback.sh 20261126T180000Z-v0.9.0
```

El comando comprueba la release seleccionada y, si su post-deploy falla, regresa al destino que estaba activo antes de iniciar el rollback. Si la nueva versión aplicó una migración no reversible, el rollback del código no basta: sigue el plan de recuperación de base aprobado para esa release.

## 9. Comprobaciones manuales

1. Login válido e inválido.
2. Redirección anónima.
3. Usuario de solo lectura.
4. Alta y edición de catálogo.
5. Entrada controlada.
6. Salida con stock suficiente e insuficiente.
7. Transferencia.
8. Kardex.
9. Recuperación de contraseña.
10. Correo de cambio.
11. Carga y descarga de evidencia.
12. Dashboard.
13. CSV, XLSX y PDF.
14. Bitácora.
15. Logout.

## 10. Cierre

- Registrar versión, commit y hora.
- Registrar responsable.
- Guardar resultados de los checks.
- Confirmar respaldo.
- Mantener observación de logs.
- Comunicar disponibilidad.

No marques la publicación como completada hasta que el post-deploy y las pruebas manuales críticas terminen correctamente.
