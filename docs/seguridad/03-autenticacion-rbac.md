# Seguridad de autenticación y RBAC — SIGIMO 0.3.0

## Controles implementados

| Riesgo | Control principal |
|---|---|
| Robo o exposición de contraseña | Hash `PASSWORD_DEFAULT`, nunca texto plano |
| Enumeración de cuentas | Mensaje de credenciales genérico |
| Fijación de sesión | Regeneración del identificador al autenticar |
| Secuestro de sesión | Cookie `HttpOnly`, `SameSite`, `Secure` configurable |
| Sesión olvidada | Timeout por inactividad y absoluto |
| CSRF | Token por sesión y `hash_equals()` |
| Fuerza bruta | Límite por correo e IP, ventana y `Retry-After` |
| SQL Injection | PDO preparado en DAO |
| XSS reflejado/almacenado | Escape HTML mediante `$e()` en vistas |
| Acceso sin autenticación | `AuthMiddleware` |
| Acceso sin permiso | `PermissionMiddleware` y comprobación server-side |
| Pérdida del administrador | Regla transaccional de último administrador |
| Exposición por caché | `Cache-Control: no-store` en rutas sensibles |
| Clickjacking | `X-Frame-Options: DENY` y CSP `frame-ancestors 'none'` |
| MIME sniffing | `X-Content-Type-Options: nosniff` |
| Fuga en bitácora | Saneamiento de claves sensibles |
| Redirección abierta | Solo rutas internas relativas validadas |

## Orden recomendado de Middleware

```text
RequestIdMiddleware
SessionMiddleware
NoCacheMiddleware
GuestMiddleware o AuthMiddleware
PermissionMiddleware
CsrfMiddleware
```

La autorización se ejecuta antes del controlador. CSRF se aplica a toda mutación, incluso al login y logout.

## Permisos críticos protegidos

```text
dashboard.ver
usuarios.administrar
roles.administrar
permisos.administrar
bitacora.ver
```

No pueden renombrarse ni desactivarse desde la interfaz. El rol `Administrador` mantiene todos los permisos activos.

## Producción

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://inventario.example.com
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=Lax
HSTS_ENABLED=true
```

Además:

1. termina TLS en Apache o un proxy confiable;
2. no expongas la raíz del repositorio;
3. limita permisos de `storage/`;
4. protege `.env`;
5. rota credenciales y `APP_KEY` si existe exposición;
6. revisa bitácora y logs;
7. programa `composer security:cleanup`;
8. conserva respaldos y prueba restauraciones.

## Lo que no debe hacerse

- No guardar contraseñas, roles o permisos en cookies del cliente.
- No autorizar una acción solo porque el botón está oculto.
- No permitir cambios por GET.
- No aceptar IDs sin comprobar permisos y existencia.
- No mostrar trazas en producción.
- No registrar contraseñas, tokens o encabezados de autorización.
- No habilitar `SameSite=None` sin HTTPS y `Secure`.
