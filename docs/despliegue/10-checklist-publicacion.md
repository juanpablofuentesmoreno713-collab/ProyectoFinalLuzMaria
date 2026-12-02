# Checklist de publicación

## A. Preparación

- [ ] Issue y release aprobados.
- [ ] CI de PHP 8.2 y 8.4 verde.
- [ ] Integración MySQL verde.
- [ ] Composer Audit sin vulnerabilidades aplicables.
- [ ] Dependency Review aprobado.
- [ ] Versión, commit y etiqueta identificados.
- [ ] Ventana y responsables confirmados.
- [ ] Plan de rollback revisado.

## B. Infraestructura

- [ ] DNS correcto.
- [ ] Apache `configtest` correcto.
- [ ] DocumentRoot apunta a `current/public`.
- [ ] PHP-FPM activo.
- [ ] Extensiones requeridas disponibles.
- [ ] MySQL accesible con cuenta restringida.
- [ ] SMTP probado.
- [ ] FTPS o almacenamiento privado probado.
- [ ] Espacio en disco suficiente.

## C. Seguridad

- [ ] `.env` fuera de Git y de `public/`.
- [ ] `APP_ENV=production`.
- [ ] `APP_DEBUG=false`.
- [ ] `APP_URL=https://...`.
- [ ] `APP_KEY` aleatoria y resguardada.
- [ ] `SESSION_SECURE_COOKIE=true`.
- [ ] `HSTS_ENABLED=true` tras validar HTTPS.
- [ ] `HEALTH_EXPOSE_DETAILS=false`.
- [ ] Usuario MySQL no es root.
- [ ] `MAIL_DEBUG=0`.
- [ ] `MAIL_VERIFY_PEER=true`.
- [ ] `FTP_TLS=true`.
- [ ] `FTP_ALLOW_PLAIN=false`.
- [ ] Permisos sin `777`.

## D. Respaldo

- [ ] Respaldo nuevo generado.
- [ ] `SHA256SUMS` válido.
- [ ] Dump Gzip válido.
- [ ] Evidencias respaldadas según driver.
- [ ] Copia fuera del servidor disponible.
- [ ] Punto de restauración registrado.

## E. Despliegue

- [ ] Release creada en directorio nuevo.
- [ ] `composer install --no-dev --optimize-autoloader` correcto.
- [ ] Enlaces a `.env` y `storage/` correctos.
- [ ] Lint PHP correcto.
- [ ] Lint JavaScript correcto.
- [ ] Auditoría estática correcta.
- [ ] Pruebas de despliegue correctas.
- [ ] `check-production` sin errores.
- [ ] Migraciones pendientes revisadas y aplicadas.
- [ ] Enlace `current` cambiado atómicamente.
- [ ] Apache recargado sin error.

## F. HTTPS

- [ ] Certificado válido para el dominio.
- [ ] Cadena completa válida.
- [ ] HTTP redirige a HTTPS.
- [ ] `certbot renew --dry-run` correcto.
- [ ] Renovación automática confirmada.
- [ ] HSTS presente.

## G. Post-deploy automatizado

- [ ] `/login` devuelve 200.
- [ ] `/dashboard` anónimo redirige.
- [ ] `/api/health` devuelve 200.
- [ ] Health no expone PHP, entorno ni versión.
- [ ] CSP presente.
- [ ] `nosniff` presente.
- [ ] `X-Frame-Options: DENY` presente.
- [ ] Cookies Secure, HttpOnly y SameSite.
- [ ] `.env` no accesible.
- [ ] `composer.json` no accesible.
- [ ] logs no accesibles.
- [ ] SQL no accesible.

## H. Pruebas funcionales

- [ ] Login válido.
- [ ] Login inválido.
- [ ] RBAC de consulta.
- [ ] CRUD de categoría de prueba.
- [ ] Entrada de prueba.
- [ ] Salida controlada.
- [ ] Transferencia controlada.
- [ ] Anulación autorizada.
- [ ] Kardex correcto.
- [ ] Recuperación por correo.
- [ ] Carga y descarga de evidencia.
- [ ] Dashboard coherente.
- [ ] CSV válido.
- [ ] XLSX válido.
- [ ] PDF válido.
- [ ] Bitácora registra operaciones.

## I. Operación

- [ ] Respaldo programado activo.
- [ ] Limpieza de intentos y tokens activa.
- [ ] Logrotate instalado.
- [ ] Monitoreo de disponibilidad activo.
- [ ] Alertas de disco, 5xx y backup configuradas.
- [ ] Equipo de soporte informado.

## J. Cierre

- [ ] Modo mantenimiento desactivado.
- [ ] Usuarios informados.
- [ ] Resultados guardados.
- [ ] Hora de finalización registrada.
- [ ] Observación inicial completada.
- [ ] Release marcada como estable.

**No declarar la publicación terminada mientras exista un punto crítico sin comprobar.**
