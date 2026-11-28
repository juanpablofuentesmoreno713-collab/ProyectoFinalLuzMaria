# API de autenticación — SIGIMO 0.3.0

Todas las solicitudes deben conservar la cookie de sesión.

## 1. Obtener token CSRF

```http
GET /api/csrf
Accept: application/json
```

Respuesta `200`:

```json
{
  "success": true,
  "message": "Token CSRF disponible.",
  "data": {
    "csrf_token": "64-caracteres-hexadecimales"
  },
  "errors": []
}
```

## 2. Iniciar sesión

```http
POST /api/auth/login
Content-Type: application/json
Accept: application/json
X-CSRF-Token: TOKEN_OBTENIDO
```

```json
{
  "email": "usuario@example.test",
  "password": "contraseña"
}
```

Respuesta correcta `200`:

```json
{
  "success": true,
  "message": "Inicio de sesión correcto.",
  "data": {
    "user": {
      "id": 1,
      "nombre": "Administrador",
      "email": "admin@example.test",
      "activo": true,
      "roles": ["Administrador"],
      "role_ids": [1],
      "permissions": ["dashboard.ver", "usuarios.administrar"]
    },
    "csrf_token": "TOKEN_ROTADO"
  },
  "errors": []
}
```

Credenciales inválidas `401`:

```json
{
  "success": false,
  "message": "El correo o la contraseña no son válidos.",
  "data": null,
  "errors": {
    "code": "invalid_credentials"
  }
}
```

Bloqueo temporal `429`:

```http
Retry-After: 900
```

```json
{
  "success": false,
  "message": "Se alcanzó el límite de intentos. Intenta nuevamente más tarde.",
  "data": null,
  "errors": {
    "code": "login_throttled"
  }
}
```

### Sesión ya autenticada

Si se intenta iniciar sesión nuevamente conservando una sesión válida, la API devuelve `409` con el código `already_authenticated`.

## 3. Consultar sesión

```http
GET /api/auth/me
Accept: application/json
Cookie: sigimo_session=...
```

Devuelve `200` con el usuario o `401` si no hay sesión válida.

## 4. Cerrar sesión

```http
POST /api/auth/logout
Accept: application/json
X-CSRF-Token: TOKEN_VIGENTE
Cookie: sigimo_session=...
```

Respuesta `200`:

```json
{
  "success": true,
  "message": "Sesión cerrada correctamente.",
  "data": {
    "csrf_token": "TOKEN_NUEVO_DE_SESION_ANONIMA"
  },
  "errors": []
}
```

## 5. Rechazo CSRF

Una mutación sin token, con token anterior o con token de otra sesión devuelve `403`:

```json
{
  "success": false,
  "message": "La solicitud no pudo validarse. Actualiza la página e inténtalo nuevamente.",
  "data": null,
  "errors": {
    "code": "csrf_invalid"
  }
}
```

## Ejemplo Fetch

```javascript
const csrfResponse = await fetch('/api/csrf', {
  credentials: 'same-origin',
  headers: { Accept: 'application/json' }
});
const csrfPayload = await csrfResponse.json();

const loginResponse = await fetch('/api/auth/login', {
  method: 'POST',
  credentials: 'same-origin',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    'X-CSRF-Token': csrfPayload.data.csrf_token
  },
  body: JSON.stringify({
    email: 'admin@example.test',
    password: 'contraseña'
  })
});

const loginPayload = await loginResponse.json();
```
