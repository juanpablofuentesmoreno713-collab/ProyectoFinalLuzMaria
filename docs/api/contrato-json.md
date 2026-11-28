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
- `errors`: objeto vacío o errores por campo/código.
- El status HTTP es parte del contrato y no debe inferirse únicamente desde `success`.

## Status previstos

| Status | Uso |
|---:|---|
| 200 | Consulta o actualización correcta. |
| 201 | Recurso creado. |
| 400 | Solicitud mal formada, por ejemplo JSON inválido. |
| 401 | Usuario no autenticado. |
| 403 | Usuario autenticado sin permiso. |
| 404 | Ruta o recurso inexistente. |
| 405 | Método HTTP no permitido. |
| 409 | Conflicto de unicidad, estado o existencias. |
| 422 | Validación de datos fallida. |
| 500 | Error interno no controlado. |
| 503 | Dependencia obligatoria no disponible. |

## Endpoint inicial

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
      "version": "0.2.0",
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
