# Despliegue — SMTP, Mailpit y transporte local

## 1. Objetivo

Configurar y verificar el servicio de correo de SIGIMO sin publicar credenciales.

## 2. Dependencia

Desde la raíz:

```powershell
composer install
```

Comprueba:

```powershell
composer show phpmailer/phpmailer
composer check:mail
```

El proyecto fija la versión mediante `composer.lock`.

## 3. Transporte local `log`

Configuración:

```dotenv
MAIL_TRANSPORT=log
MAIL_LOG_PATH=storage/mail
MAIL_FROM_ADDRESS=noreply@example.test
MAIL_FROM_NAME="SIGIMO"
```

Prueba:

```powershell
composer mail:test -- --to=persona@example.com
```

Resultado esperado:

```text
Mensaje entregado al transporte configurado.
```

Después aparecerá un archivo `.eml` en `storage/mail`.

Ventajas:

- no requiere red;
- no envía datos fuera del equipo;
- permite inspeccionar el enlace;
- útil para pruebas iniciales.

Riesgo: el archivo contiene enlaces temporales. Mantén `storage/` fuera del DocumentRoot y limpia los mensajes.

## 4. Mailpit

Mailpit expone normalmente:

```text
SMTP: 127.0.0.1:1025
Interfaz web: http://127.0.0.1:8025
```

Configuración:

```dotenv
MAIL_TRANSPORT=smtp
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_AUTH=false
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=none
MAIL_VERIFY_PEER=true
MAIL_DEBUG=0
MAIL_FROM_ADDRESS=noreply@sigimo.test
MAIL_FROM_NAME="SIGIMO"
```

Prueba:

```powershell
composer check:mail
composer mail:test -- --to=persona@example.com
```

Abre la interfaz de Mailpit y comprueba:

- asunto;
- destinatario;
- HTML;
- texto plano;
- enlace;
- headers `X-SIGIMO-Notification`.

## 5. SMTP real

Ejemplo genérico:

```dotenv
MAIL_TRANSPORT=smtp
MAIL_HOST=smtp.proveedor.example
MAIL_PORT=587
MAIL_AUTH=true
MAIL_USERNAME=usuario_smtp
MAIL_PASSWORD=contraseña_o_token_de_aplicacion
MAIL_ENCRYPTION=tls
MAIL_TIMEOUT=15
MAIL_VERIFY_PEER=true
MAIL_DEBUG=0
MAIL_FROM_ADDRESS=notificaciones@inventario.example.com
MAIL_FROM_NAME="SIGIMO"
MAIL_REPLY_TO_ADDRESS=soporte@inventario.example.com
MAIL_REPLY_TO_NAME="Soporte SIGIMO"
```

Consulta al proveedor para conocer host, puerto, cifrado y mecanismo de autenticación. No adivines valores de producción.

## 6. HTTPS y enlaces

Producción:

```dotenv
APP_URL=https://inventario.example.com
APP_TIMEZONE=America/Mexico_City
DB_TIMEZONE=
SESSION_SECURE_COOKIE=true
HSTS_ENABLED=true
```

`APP_URL` se utiliza al construir:

```text
/restablecer-password?token=...
/confirmar-cambio-password?token=...
```

Una URL incorrecta produce enlaces que apuntan al equipo equivocado. Cuando `DB_TIMEZONE` queda vacío, SIGIMO sincroniza la sesión MySQL con el desfase vigente de `APP_TIMEZONE`; puede fijarse un desfase explícito cuando la infraestructura lo requiera.

## 7. Firewall y DNS

Verifica manualmente:

- salida TCP al puerto SMTP;
- resolución DNS del host;
- certificado del servidor;
- dirección remitente autorizada;
- políticas SPF, DKIM y DMARC del dominio cuando el proveedor las exija.

SIGIMO no puede configurar DNS automáticamente.

## 8. Diagnóstico

```powershell
composer check:mail
```

Con base de datos:

```powershell
php bin/check-mail.php --db
```

Mensaje de prueba:

```powershell
composer mail:test -- --to=persona@example.com
```

Logs:

```text
storage/logs/app.log
```

`MAIL_DEBUG` debe mantenerse en `0` en producción. Cuando se habilita temporalmente, PHPMailer envía su traza al Logger, no al navegador; SIGIMO redacta usuario, contraseña y cargas de autenticación conocidas antes de escribir cada línea.

## 9. Errores típicos

### Connection refused

- servidor SMTP detenido;
- host o puerto incorrecto;
- firewall;
- Mailpit no iniciado.

### Authentication failed

- usuario o contraseña incorrectos;
- autenticación activada cuando Mailpit no la necesita;
- proveedor exige token de aplicación;
- remitente no autorizado.

### Certificate verify failed

- certificado inválido o cadena incompleta;
- nombre del host no coincide;
- almacén de certificados de PHP desactualizado.

No resuelvas el problema desactivando la validación en producción.

### Mensaje guardado pero no recibido

`MAIL_TRANSPORT=log` no envía. Cambia a `smtp` cuando quieras usar Mailpit o un proveedor.

## 10. Checklist de publicación

- [ ] `composer install --no-dev --optimize-autoloader` completado.
- [ ] `.env` creado fuera de Git.
- [ ] `APP_KEY` configurada, estable y con al menos 32 caracteres.
- [ ] `APP_URL` HTTPS correcta.
- [ ] Migración 006 aplicada.
- [ ] `MAIL_TRANSPORT=smtp`.
- [ ] TLS verificado.
- [ ] `MAIL_DEBUG=0`.
- [ ] Remitente validado.
- [ ] Mensaje de prueba recibido.
- [ ] Recuperación completa probada.
- [ ] Confirmación desde perfil probada.
- [ ] Limpieza de tokens programada.
