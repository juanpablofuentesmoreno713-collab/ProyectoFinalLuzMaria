# API — Correo, contraseña y preferencias

## 1. Convenciones

Base:

```text
/api
```

Todas las respuestas JSON usan:

```json
{
  "success": true,
  "message": "Mensaje legible.",
  "data": {},
  "errors": []
}
```

Headers recomendados:

```http
Accept: application/json
Content-Type: application/json
X-CSRF-Token: <token>
```

El token CSRF se obtiene mediante:

```http
GET /api/csrf
```

Las solicitudes autenticadas deben enviar la cookie de sesión del mismo origen.

## 2. Solicitar recuperación

```http
POST /api/auth/password/forgot
```

Autenticación: no.

CSRF: sí.

Body:

```json
{
  "email": "persona@example.com"
}
```

Respuesta `200`:

```json
{
  "success": true,
  "message": "Si la dirección corresponde a una cuenta disponible, se enviaron instrucciones.",
  "data": [],
  "errors": []
}
```

La respuesta es deliberadamente idéntica cuando el correo no existe, la cuenta está inactiva, se alcanzó el límite o el transporte no pudo completar la entrega.

Errores posibles:

| HTTP | Significado |
|---:|---|
| 403 | CSRF ausente o inválido. |
| 500 | Error interno no relacionado con la existencia del correo. |
| 503 | Base de datos no disponible. |

## 3. Restablecer contraseña

```http
POST /api/auth/password/reset
```

Autenticación: no.

CSRF: sí.

Body:

```json
{
  "token": "0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef",
  "password": "NuevaClaveRobusta#2026",
  "password_confirmation": "NuevaClaveRobusta#2026"
}
```

Respuesta `200`:

```json
{
  "success": true,
  "message": "La contraseña se actualizó correctamente.",
  "data": null,
  "errors": []
}
```

Error `422`:

```json
{
  "success": false,
  "message": "Los datos proporcionados no son válidos.",
  "data": null,
  "errors": {
    "token": ["El enlace no es válido, ya fue utilizado o expiró."],
    "password": ["La contraseña debe contener al menos una mayúscula."],
    "password_confirmation": ["La confirmación no coincide."]
  }
}
```

Efectos de éxito:

- actualiza `password_hash`;
- incrementa `session_version`;
- marca el token usado;
- revoca otros tokens activos;
- registra bitácora;
- intenta enviar una notificación posterior.

## 4. Solicitar cambio autenticado

```http
POST /api/auth/password/change-request
```

Autenticación: sí.

CSRF: sí.

Body:

```json
{
  "current_password": "ClaveActual#2026",
  "password": "NuevaClaveRobusta#2027",
  "password_confirmation": "NuevaClaveRobusta#2027"
}
```

Respuesta `200`:

```json
{
  "success": true,
  "message": "Se envió el enlace de confirmación al correo de la cuenta.",
  "data": null,
  "errors": []
}
```

La contraseña no cambia todavía. SIGIMO almacena únicamente un hash pendiente y envía un enlace temporal.

Errores:

| HTTP | Condición |
|---:|---|
| 401 | Sesión ausente, vencida o invalidada. |
| 403 | CSRF inválido. |
| 409 | Límite temporal o fallo de entrega. |
| 422 | Contraseña actual incorrecta o nueva contraseña inválida. |

## 5. Confirmar cambio autenticado

```http
POST /api/auth/password/change-confirm
```

Autenticación: no; el enlace puede abrirse después de cerrar la sesión.

CSRF: sí.

Body:

```json
{
  "token": "0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef"
}
```

Respuesta `200`:

```json
{
  "success": true,
  "message": "El cambio de contraseña fue confirmado.",
  "data": null,
  "errors": []
}
```

La operación consume el hash pendiente, incrementa `session_version` y cierra la sesión actual cuando exista.

## 6. Leer preferencias

```http
GET /api/preferencias
```

Autenticación: sí.

CSRF: no.

Respuesta `200`:

```json
{
  "success": true,
  "message": "Preferencias disponibles.",
  "data": {
    "preferences": {
      "theme": "auto",
      "per_page": 15,
      "density": "comfortable",
      "last_warehouse_id": null
    }
  },
  "errors": []
}
```

Una cookie inválida o alterada produce los valores predeterminados.

## 7. Actualizar preferencias

```http
PUT /api/preferencias
```

Autenticación: sí.

CSRF: sí.

Puede enviarse uno o varios campos:

```json
{
  "theme": "dark",
  "per_page": 25,
  "density": "compact",
  "last_warehouse_id": 3
}
```

Valores permitidos:

| Campo | Valores |
|---|---|
| `theme` | `auto`, `light`, `dark` |
| `per_page` | `10`, `15`, `25`, `50`, `100` |
| `density` | `comfortable`, `compact` |
| `last_warehouse_id` | entero positivo o `null` |

Respuesta `200` incluye:

```http
Set-Cookie: sigimo_preferences=...; Expires=...; Max-Age=...; Path=/; HttpOnly; SameSite=Lax
```

Con HTTPS y `SESSION_SECURE_COOKIE=true` también incluye:

```text
Secure
```

Error `422`:

```json
{
  "success": false,
  "message": "Los datos proporcionados no son válidos.",
  "data": null,
  "errors": {
    "theme": ["El tema debe ser automático, claro u oscuro."]
  }
}
```

## 8. Restablecer preferencias

```http
DELETE /api/preferencias
```

Autenticación: sí.

CSRF: sí.

Respuesta `200`:

```json
{
  "success": true,
  "message": "Las preferencias se restablecieron.",
  "data": {
    "preferences": {
      "theme": "auto",
      "per_page": 15,
      "density": "comfortable",
      "last_warehouse_id": null
    }
  },
  "errors": []
}
```

La respuesta incluye una cookie vencida con `Max-Age=0`.

## 9. Ejemplo Fetch de recuperación

```javascript
const csrf = document.querySelector('meta[name="csrf-token"]').content;

const response = await fetch('/api/auth/password/forgot', {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrf,
    },
    body: JSON.stringify({email: 'persona@example.com'}),
});

const payload = await response.json();
```

## 10. Ejemplo Fetch de preferencias

```javascript
const response = await fetch('/api/preferencias', {
    method: 'PUT',
    credentials: 'same-origin',
    headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrf,
    },
    body: JSON.stringify({theme: 'dark', per_page: 25}),
});
```

## 11. Códigos HTTP

| Código | Uso |
|---:|---|
| 200 | Solicitud aceptada o actualización correcta. |
| 400 | JSON o solicitud mal formada. |
| 401 | Autenticación requerida. |
| 403 | CSRF inválido. |
| 404 | Ruta inexistente. |
| 405 | Método no permitido. |
| 409 | Conflicto temporal o de entrega. |
| 422 | Validación de contraseña, token o preferencia. |
| 429 | Reservado para limitaciones explícitas de API. |
| 500 | Error interno controlado. |
| 503 | Base de datos no disponible. |
