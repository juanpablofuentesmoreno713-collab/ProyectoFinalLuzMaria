# Contrato JSON de SIGIMO

Todos los endpoints JSON deben utilizar esta estructura:

```json
{
  "success": true,
  "message": "Descripción legible del resultado.",
  "data": {},
  "errors": {}
}
```

## Reglas

- `success`: booleano.
- `message`: mensaje en español apto para interfaz.
- `data`: resultado o `null` cuando no corresponda.
- `errors`: objeto o lista vacía; puede contener errores por campo o un código estable.
- El status HTTP forma parte del contrato y no debe inferirse únicamente desde `success`.
- Las respuestas de autenticación nunca incluyen `password_hash`.
- Las rutas que mutan datos requieren CSRF.

## Status previstos

| Status | Uso |
|---:|---|
| 200 | Consulta, autenticación o actualización correcta. |
| 201 | Recurso creado. |
| 400 | Solicitud mal formada, por ejemplo JSON inválido. |
| 401 | Usuario no autenticado o credenciales inválidas. |
| 403 | Permiso insuficiente o CSRF inválido. |
| 404 | Ruta o recurso inexistente. |
| 405 | Método HTTP no permitido. |
| 409 | Conflicto de unicidad, estado o regla de negocio. |
| 422 | Validación de datos fallida. |
| 429 | Límite temporal de intentos alcanzado. |
| 500 | Error interno no controlado. |
| 503 | Dependencia obligatoria no disponible. |

## Salud de la aplicación

```http
GET /api/health
Accept: application/json
```

Ejemplo con MySQL disponible:

```json
{
  "success": true,
  "message": "La aplicación y sus dependencias obligatorias están disponibles.",
  "data": {
    "application": {
      "name": "SIGIMO",
      "environment": "local",
      "version": "0.5.0",
      "php": "8.x",
      "status": "operational"
    },
    "database": {
      "status": "connected",
      "required": true,
      "name": "sigimo"
    }
  },
  "errors": {}
}
```

Consulta `docs/api/autenticacion.md`, `docs/api/catalogos.md` y `docs/api/inventario-movimientos.md` para los endpoints específicos.
