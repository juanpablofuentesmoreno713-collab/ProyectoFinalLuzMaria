# Changelog

## 1.0.0 — 2026-11-27

### Añadido

- Modo mantenimiento web y JSON.
- Verificador de configuración de producción.
- Verificador HTTP posterior al despliegue.
- Plantilla `.env.production.example`.
- Virtual Hosts Apache HTTP/HTTPS y configuración PHP.
- Despliegue por releases, rollback y paquete reproducible.
- Respaldo, restauración, systemd, cron y logrotate.
- Manual técnico, instalación, usuario, operación y seguridad.

### Seguridad

- El health check oculta PHP, entorno y versión por defecto.
- Configuración explícita de HTTPS, HSTS y cookies Secure.
- Verificación de archivos sensibles fuera de `public/`.

### Versiones anteriores

- 0.9.0: PHPUnit, MySQL en CI y auditoría de dependencias.
- 0.8.0: Dashboard, informes y exportaciones.
- 0.7.0: evidencias y FTP/FTPS.
- 0.6.0: correo y cookies.
- 0.5.0: inventario y movimientos.
- 0.4.0: catálogos AJAX.
- 0.3.0: autenticación y RBAC.
- 0.2.0: arquitectura base.
- 0.1.0: análisis y diseño.
