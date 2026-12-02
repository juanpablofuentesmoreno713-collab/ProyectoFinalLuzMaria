# Endurecimiento de producción

## 1. Servidor

- Mantener sistema operativo, Apache, PHP y MySQL actualizados.
- Deshabilitar servicios no utilizados.
- Restringir SSH por llave y red autorizada.
- Usar firewall.
- Sincronizar la hora.
- Separar cuentas de despliegue, ejecución, base y backup.

## 2. Apache

- `DocumentRoot` exclusivo en `public/`.
- `Options -Indexes`.
- `AllowOverride None` en producción.
- `ServerTokens Prod`.
- `ServerSignature Off`.
- `TraceEnable Off`.
- límites de tiempo y cuerpo.
- logs separados.
- HTTP redirigido a HTTPS.

## 3. TLS

- Certificado válido para el dominio.
- TLS 1.2 y 1.3.
- renovación automática comprobada.
- HSTS después de validar HTTPS.
- clave privada legible solo por root/Apache según el proveedor.

## 4. PHP

```ini
display_errors=Off
display_startup_errors=Off
log_errors=On
expose_php=Off
session.use_strict_mode=1
session.cookie_secure=1
session.cookie_httponly=1
allow_url_include=Off
opcache.enable=1
```

No editar el código para mostrar errores en producción.

## 5. Secretos

- `.env` fuera de Git.
- permisos `0640` o más restrictivos.
- no copiar secretos a tickets o capturas.
- usar un gestor de secretos cuando el hosting lo permita.
- rotar credenciales ante exposición.
- mantener `APP_KEY` estable y respaldada de forma segura.

## 6. Base de datos

- cuenta exclusiva para SIGIMO;
- no usar root;
- escuchar solo en interfaces necesarias;
- cifrar conexiones cuando la base sea remota;
- respaldos con cuenta separada;
- no conceder privilegios globales;
- revisar consultas lentas y capacidad.

## 7. Sesiones y cookies

```dotenv
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=Lax
HSTS_ENABLED=true
```

Las cookies de preferencias permanecen firmadas y no almacenan autorización.

## 8. SMTP

- TLS habilitado;
- validación del certificado;
- credencial exclusiva;
- `MAIL_DEBUG=0`;
- remitente autorizado;
- SPF, DKIM y DMARC según el dominio.

## 9. FTP/FTPS

- preferir FTPS;
- bloquear FTP plano;
- usuario confinado a `FTP_ROOT`;
- permisos mínimos;
- modo pasivo con puertos restringidos;
- respaldar almacenamiento remoto;
- no exponer credenciales al navegador.

La extensión FTP de PHP no sustituye una solución SFTP ni ofrece todas las capacidades modernas de validación TLS. Evalúa migrar el adaptador si el entorno requiere controles adicionales.

## 10. Evidencias

- directorio fuera de `public/`;
- MIME real y extensión permitida;
- límite de tamaño;
- checksum;
- nombres aleatorios;
- antivirus externo recomendado;
- descargas como `attachment`;
- sin ejecución de archivos.

## 11. Health check

```dotenv
HEALTH_EXPOSE_DETAILS=false
```

El endpoint puede permanecer público para monitoreo, pero solo debe exponer estado general. En entornos sensibles, restringirlo por red o proxy.

## 12. Logs

- no guardar contraseñas, tokens o cookies;
- usar rotación;
- restringir lectura;
- centralizar cuando sea posible;
- alertar por errores repetidos, accesos denegados y fuerza bruta;
- proteger integridad y retención.

## 13. GitHub

- protección de `main` y `develop`;
- revisión obligatoria;
- checks CI obligatorios;
- secret scanning y push protection;
- Dependabot;
- Dependency Review;
- firmas de tags/releases cuando sea posible;
- no desplegar desde una rama no protegida.

## 14. Backups

- cifrado;
- copia fuera del host;
- checksum;
- retención;
- acceso limitado;
- restauración comprobada;
- separación de la cuenta de backup.

## 15. Checklist rápido

```bash
php bin/security-audit.php
php bin/check-production.php --strict --db --storage
php bin/post-deploy-check.php
composer audit --locked --no-interaction
```

Ningún control aislado sustituye una revisión de infraestructura y una prueba real en el entorno de destino.
