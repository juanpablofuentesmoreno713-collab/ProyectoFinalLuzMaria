# Runbook operativo de SIGIMO

## 1. Datos del servicio

| Dato | Valor a completar |
|---|---|
| Dominio | `https://inventario.example.com` |
| Servidor |  |
| Responsable funcional |  |
| Responsable técnico |  |
| Proveedor SMTP |  |
| Proveedor FTP/FTPS |  |
| Ubicación de backups |  |
| Canal de incidentes |  |

## 2. Comprobación diaria

```bash
curl -fsS https://inventario.example.com/api/health
systemctl is-active apache2
systemctl is-active php8.2-fpm
systemctl is-active mysql
systemctl status sigimo-backup.timer
```

Revisar:

```bash
tail -n 100 /var/www/sigimo/shared/storage/logs/app.log
journalctl -u apache2 --since today
journalctl -u sigimo-backup.service --since yesterday
```

## 3. Activar mantenimiento

```bash
cd /var/www/sigimo/current
sudo -u www-data php bin/maintenance.php on --message="Mantenimiento programado"
php bin/maintenance.php status
```

Desactivar:

```bash
sudo -u www-data php bin/maintenance.php off
```

## 4. Diagnóstico de error 500

1. Solicitar Request ID al usuario.
2. Buscarlo en `storage/logs/app.log`.
3. Revisar Apache y PHP-FPM.
4. Comprobar disco y permisos.
5. Ejecutar `check-production`.
6. No activar `APP_DEBUG=true` públicamente.

```bash
grep 'REQUEST_ID' /var/www/sigimo/shared/storage/logs/app.log
sudo tail -n 100 /var/log/apache2/sigimo-https-error.log
php bin/check-production.php --db --storage
```

## 5. Base no disponible

Síntomas:

```text
/api/health → 503
login o consultas fallan
```

Acciones:

```bash
systemctl status mysql
mysqladmin ping
php bin/check-production.php --db
```

Revisar credenciales sin mostrarlas en tickets ni logs.

## 6. SMTP no disponible

```bash
php bin/check-mail.php
php bin/send-test-email.php --to=cuenta-control@example.com
```

Confirmar DNS, puerto, TLS, autenticación, remitente y límites del proveedor.

Los movimientos de inventario no dependen del SMTP; recuperación y confirmación de contraseña sí.

## 7. FTP/FTPS no disponible

```bash
php bin/check-files.php --remote
php bin/storage-test.php
```

No cambies a FTP plano en producción. Si la indisponibilidad es prolongada, documenta la decisión antes de habilitar temporalmente otro almacenamiento.

## 8. Disco lleno

```bash
df -h
du -sh /var/www/sigimo/shared/storage/*
du -sh /srv/backups/sigimo
```

No elimines evidencias activas. Limpia temporales, exportaciones antiguas y logs rotados según política.

## 9. Respaldo fallido

```bash
systemctl status sigimo-backup.service
journalctl -u sigimo-backup.service
```

Verifica cuenta MySQL, espacio, permisos y archivo `/etc/sigimo/mysql-backup.cnf`.

Genera manualmente un respaldo cuando se corrija la causa.

## 10. Restauración interrumpida

Si `restore.sh` falla, SIGIMO permanece en mantenimiento. Revisa el checksum, espacio, permisos, cliente MySQL y logs antes de decidir si repetir o cambiar el punto de recuperación. Solo después de verificar la consistencia:

```bash
php /var/www/sigimo/current/bin/maintenance.php off
```

## 11. Rollback

```bash
ls -1 /var/www/sigimo/releases
DEPLOY_ROOT=/var/www/sigimo ops/deploy/rollback.sh ID_RELEASE
```

Después verifica health, login y operación crítica. Si hubo cambios de esquema incompatibles, activa mantenimiento y sigue el plan específico de recuperación.

## 12. Incidente de seguridad

1. Preservar evidencias.
2. Revocar sesiones o desactivar cuentas comprometidas.
3. Rotar credenciales afectadas.
4. Revisar bitácora, logs Apache y aplicación.
5. Bloquear acceso cuando corresponda.
6. No borrar registros antes de conservar copia.
7. Notificar según la política institucional.
8. Documentar causa y acciones.

## 13. Cambio de APP_KEY

Solo realizar ante compromiso o rotación planificada. Consecuencias:

- invalida cookies firmadas;
- invalida tokens pendientes;
- obliga a emitir nuevos enlaces.

Actualizar todos los nodos al mismo tiempo.

## 14. Renovación TLS

```bash
certbot certificates
certbot renew --dry-run
systemctl list-timers | grep certbot
```

Después de renovar, comprobar que Apache utiliza el certificado nuevo.

## 15. Revisión semanal

- estado de backups;
- espacio en disco;
- errores 4xx/5xx anómalos;
- Dependabot y Composer Audit;
- expiración de certificado;
- disponibilidad SMTP/FTPS;
- cuentas desactivadas y administradores.

## 16. Revisión mensual

- restauración de prueba;
- suite completa en staging;
- revisión de permisos;
- revisión de logs y bitácora;
- actualización de sistema operativo, Apache, PHP y MySQL;
- revisión del runbook.
