# Seguridad — Correo, tokens y cookies

## 1. Objetivo

Documentar el modelo de amenazas y las defensas de la Etapa 06 de SIGIMO.

## 2. Activos protegidos

- contraseña vigente;
- hash pendiente de contraseña;
- tokens de recuperación y confirmación;
- sesiones activas;
- credenciales SMTP;
- preferencias de interfaz;
- direcciones de correo;
- bitácora y logs;
- enlaces temporales.

## 3. Amenazas y controles

| Amenaza | Control |
|---|---|
| Enumeración de usuarios | Respuesta pública genérica. |
| Robo de base de datos | Solo HMAC del token, nunca token original. |
| Token predecible | `random_bytes(32)`. |
| Reutilización de token | `usado_at`, `revocado_at`, transacción y bloqueo. |
| Tokens eternos | `expira_at` y limpieza. |
| Desfase entre PHP y MySQL | `SET time_zone` por conexión según `DB_TIMEZONE` o `APP_TIMEZONE`. |
| Múltiples enlaces activos | Revocación del anterior del mismo tipo. |
| Fuerza bruta de solicitudes | Límite por hash de correo e IP. |
| Cambio sin contraseña actual | `password_verify()` en perfil. |
| Contraseña en almacenamiento temporal | Solo `password_hash_pendiente`. |
| Sesiones antiguas aún válidas | `session_version`. |
| CSRF | Token en todos los POST, PUT y DELETE. |
| Manipulación de cookie | HMAC-SHA256 y `hash_equals()`. |
| Robo de cookie por JavaScript | `HttpOnly`. |
| Envío cross-site | `SameSite=Lax`. |
| Intercepción de cookie | `Secure` sobre HTTPS. |
| Intercepción SMTP | TLS y verificación de certificado. |
| Filtración de credenciales | Variables de entorno y `.gitignore`. |
| Filtración por logs | Redacción de campos sensibles. |
| Inyección en plantilla | `htmlspecialchars()` y saneado de headers. |

## 4. Propiedades del token

Formato:

```text
^[a-f0-9]{64}$
```

Entropía:

```text
32 bytes = 256 bits
```

Persistencia:

```text
HMAC-SHA256(token, APP_KEY)
```

`APP_KEY` debe ser aleatoria, estable y tener al menos 32 caracteres. SIGIMO rechaza la emisión o firma cuando la clave no alcanza ese mínimo; cambiarla invalida los tokens y cookies firmadas ya emitidos.

Un hash simple sin clave permitiría probar tokens fuera de línea si el espacio de búsqueda fuera débil. El HMAC también vincula la representación almacenada a la clave de la aplicación.

## 5. Ciclo de vida

```text
EMITIDO
  ├── usado correctamente → USADO
  ├── sustituido → REVOCADO
  ├── fallo de envío → REVOCADO
  └── supera expira_at → EXPIRADO
```

El estado se deriva de:

```text
usado_at
revocado_at
expira_at
```

## 6. Procesamiento transaccional

El token y el usuario se bloquean antes de cambiar la contraseña:

```sql
SELECT ... FROM recuperaciones_password
WHERE token_hash = :token_hash AND tipo = :tipo
FOR UPDATE;

SELECT ... FROM usuarios
WHERE id = :id
FOR UPDATE;
```

Dentro de la misma transacción:

- se actualiza el hash;
- se incrementa `session_version`;
- se marca el token usado;
- se revocan otros tokens;
- se registra la bitácora.

Si algo falla, se ejecuta `ROLLBACK`.

La conexión PDO configura la zona horaria de la sesión MySQL antes de cualquier consulta. Cuando `DB_TIMEZONE` está vacío, usa el desfase vigente de `APP_TIMEZONE`; de esta forma, `NOW()` y las fechas escritas por PHP evalúan la expiración con la misma referencia.

Los cambios administrativos de contraseña o correo y la desactivación de una
cuenta también revocan todos sus enlaces pendientes dentro de la misma
transacción.

## 7. Protección contra enumeración

No deben variar:

- el texto de respuesta;
- el código HTTP por existencia de cuenta;
- la página de confirmación pública;
- los campos devueltos por la API.

Los registros internos sí distinguen el resultado para diagnóstico autorizado.

El tiempo de ejecución puede variar por acceso a base o envío. Para una aplicación de mayor riesgo podría añadirse una cola asíncrona y una demora homogénea; no se simula esa infraestructura en esta etapa.

## 8. Política de sesiones

Al cambiar la contraseña:

```text
session_version = session_version + 1
```

Cada solicitud privada actualiza el perfil de acceso y compara la versión. Una sesión antigua se cierra en su siguiente petición.

Limitación: una sesión abierta que no realice ninguna solicitud no puede ser eliminada físicamente de su navegador; deja de ser válida cuando intenta usar el servidor.

## 9. Cookie de preferencias

Contenido permitido:

```text
theme
per_page
density
last_warehouse_id
```

Contenido prohibido:

```text
contraseña
hash de contraseña
token de recuperación
ID de sesión
roles
permisos
credenciales SMTP/FTP
datos personales sensibles
```

La cookie firmada no está cifrada. Un usuario puede leerla fuera del navegador si obtiene sus bytes, aunque `HttpOnly` impide el acceso normal desde JavaScript. Solo la integridad está protegida.

## 10. SMTP

Producción:

```dotenv
MAIL_TRANSPORT=smtp
MAIL_ENCRYPTION=tls
MAIL_VERIFY_PEER=true
MAIL_DEBUG=0
```

No uses `MAIL_VERIFY_PEER=false` en producción. Esa opción solo existe para laboratorios con certificados autofirmados controlados.

La salida de depuración de PHPMailer se redirige al Logger y no se imprime en la respuesta HTTP. Antes de escribirla se redactan el usuario SMTP, la contraseña, sus representaciones Base64 y cargas comunes de comandos `AUTH`; aun así, `MAIL_DEBUG` debe habilitarse solo de forma temporal y controlada.

## 11. Transporte local

`MAIL_TRANSPORT=log` guarda enlaces utilizables dentro de `.eml`. Por ello:

- `storage/mail` está excluido de Git;
- el servidor web no debe exponer `storage/`;
- los archivos deben eliminarse periódicamente;
- no deben adjuntarse como evidencia pública.

## 12. Logs y bitácora

Campos redactados:

```text
password
password_hash
password_hash_pendiente
token
raw_token
secret
authorization
cookie
db_password
mail_password
ftp_password
```

Los eventos utilizan hash de destinatario o ID de usuario cuando es posible.

## 13. Checklist de producción

- [ ] `APP_DEBUG=false`.
- [ ] `APP_URL` usa HTTPS.
- [ ] `APP_KEY` es aleatoria, estable y tiene al menos 32 caracteres.
- [ ] `SESSION_SECURE_COOKIE=true`.
- [ ] `HSTS_ENABLED=true` después de validar HTTPS.
- [ ] `MAIL_TRANSPORT=smtp`.
- [ ] `MAIL_VERIFY_PEER=true`.
- [ ] `MAIL_DEBUG=0`.
- [ ] `.env` fuera del repositorio.
- [ ] `storage/` fuera del DocumentRoot.
- [ ] Migración 006 aplicada.
- [ ] `APP_TIMEZONE` y la zona de la sesión MySQL fueron verificadas.
- [ ] Limpieza de tokens programada.
- [ ] Prueba de recuperación completada.
- [ ] Prueba con dos sesiones completada.
- [ ] Credenciales SMTP con privilegio mínimo.
