# API de evidencias y archivos remotos

**SIGIMO 0.7.0**

## 1. Convenciones

- Todas las rutas privadas exigen sesión válida.
- Las mutaciones exigen `X-CSRF-Token` o `_token`.
- Las respuestas JSON usan `success`, `message`, `data` y `errors`.
- Las descargas responden con contenido binario y `Content-Disposition: attachment`.
- Los identificadores deben ser enteros positivos.
- Las rutas remotas son relativas a `FTP_ROOT`; nunca se acepta una ruta absoluta.

## 2. Permisos

```text
evidencias.ver
evidencias.crear
evidencias.eliminar
archivos.administrar
```

## 3. Listar evidencias

```http
GET /api/evidencias?q=factura&status=ACTIVA&movement_id=12&date_from=2026-11-01&date_to=2026-11-30&page=1&per_page=15
Accept: application/json
```

Respuesta `200`:

```json
{
  "success": true,
  "message": "Evidencias obtenidas correctamente.",
  "data": {
    "items": [
      {
        "id": 8,
        "movimiento_id": 12,
        "nombre_original": "factura.pdf",
        "nombre_remoto": "ev-20261127140000-...-factura.pdf",
        "ruta_remota": "movimientos/2026/11/ENT-20261127-000001/evidencias/...",
        "mime_type": "application/pdf",
        "tamano_bytes": 84210,
        "checksum_sha256": "...",
        "descripcion": "Factura del proveedor",
        "storage_driver": "ftps",
        "estado": "ACTIVA",
        "created_at": "2026-11-27 14:00:00",
        "movimiento": {
          "id": 12,
          "folio": "ENT-20261127-000001",
          "tipo": "ENTRADA",
          "estado": "CONFIRMADO",
          "fecha_movimiento": "2026-11-27 13:55:00"
        },
        "usuario": {
          "id": 1,
          "nombre": "Administrador"
        }
      }
    ],
    "meta": {
      "total": 1,
      "page": 1,
      "per_page": 15,
      "last_page": 1,
      "has_previous": false,
      "has_next": false
    }
  },
  "errors": []
}
```

## 4. Opciones de carga

```http
GET /api/evidencias/opciones?q=ENT-2026
```

Devuelve movimientos recientes, número de evidencias activas, extensiones y tamaño máximo.

## 5. Estado del almacenamiento

```http
GET /api/evidencias/estado-almacenamiento
```

Disponible:

```json
{
  "success": true,
  "message": "El almacenamiento está disponible.",
  "data": {
    "storage": {
      "driver": "ftps",
      "status": "available",
      "host": "ftp.example.com",
      "port": 21,
      "root": "/sigimo",
      "passive": true,
      "encrypted": true
    }
  },
  "errors": []
}
```

No disponible: `503` y `Retry-After: 30`.

## 6. Cargar evidencia

```http
POST /api/movimientos/12/evidencias
Content-Type: multipart/form-data; boundary=...
X-CSRF-Token: ...
Accept: application/json
```

Campos:

| Campo | Tipo | Obligatorio | Regla |
|---|---|---:|---|
| `archivo` | archivo | Sí | PDF/JPEG/PNG/WebP y tamaño permitido. |
| `descripcion` | texto | No | Máximo 500 caracteres. |

JavaScript:

```javascript
const data = new FormData();
data.append("archivo", input.files[0]);
data.append("descripcion", "Comprobante de recepción");

const response = await fetch("/api/movimientos/12/evidencias", {
    method: "POST",
    credentials: "same-origin",
    headers: {
        "Accept": "application/json",
        "X-CSRF-Token": csrfToken,
    },
    body: data,
});
```

No establezcas manualmente `Content-Type`; el navegador debe agregar el `boundary`.

Respuestas:

- `201`: creada.
- `404`: movimiento inexistente.
- `409`: duplicado o máximo alcanzado.
- `422`: archivo inválido.
- `503`: almacenamiento no disponible.

## 7. Consultar evidencia

```http
GET /api/evidencias/8
```

Solo devuelve evidencias activas. Una evidencia eliminada responde `404` por esta ruta.

## 8. Descargar evidencia

```http
GET /api/evidencias/8/descargar
```

Encabezados:

```http
Content-Type: application/pdf
Content-Length: 84210
Content-Disposition: attachment; filename="factura.pdf"; filename*=UTF-8''factura.pdf
Cache-Control: no-store, private
Pragma: no-cache
X-Content-Type-Options: nosniff
```

Antes de responder, SIGIMO verifica tamaño y, si está habilitado, SHA-256.

## 9. Eliminar evidencia

```http
DELETE /api/evidencias/8
Content-Type: application/json
X-CSRF-Token: ...
```

Respuesta `200`:

```json
{
  "success": true,
  "message": "La evidencia se eliminó del almacenamiento y se conservó su historial.",
  "data": {
    "item": {
      "id": 8,
      "estado": "ELIMINADA",
      "eliminado_at": "2026-11-27 15:00:00"
    }
  },
  "errors": []
}
```

La fila no se elimina de MySQL.

## 10. Listar directorio remoto

```http
GET /api/archivos?path=movimientos/2026/11
```

Respuesta:

```json
{
  "success": true,
  "message": "Directorio remoto obtenido correctamente.",
  "data": {
    "current_path": "movimientos/2026/11",
    "parent_path": "movimientos/2026",
    "driver": "ftps",
    "items": [
      {
        "name": "ENT-20261127-000001",
        "path": "movimientos/2026/11/ENT-20261127-000001",
        "type": "directory",
        "size": null,
        "modified_at": "2026-11-27T20:00:00+00:00"
      }
    ]
  },
  "errors": []
}
```

## 11. Crear directorio

```http
POST /api/archivos/directorios
Content-Type: application/json
X-CSRF-Token: ...

{
  "parent": "diagnosticos",
  "nombre": "prueba-2026"
}
```

`nombre` debe ser un segmento simple, sin `/` ni `\`.

## 12. Eliminar directorio vacío

```http
DELETE /api/archivos/directorios
Content-Type: application/json
X-CSRF-Token: ...

{
  "path": "diagnosticos/prueba-2026"
}
```

La raíz, las rutas internas y los directorios no vacíos se rechazan.

## 13. Descargar archivo remoto

```http
GET /api/archivos/descargar?path=diagnosticos/reporte.pdf
```

Requiere `archivos.administrar`. El tamaño no puede superar `EVIDENCE_MAX_BYTES`.

## 14. Eliminar archivo huérfano

```http
DELETE /api/archivos/archivo
Content-Type: application/json
X-CSRF-Token: ...

{
  "path": "diagnosticos/temporal.pdf"
}
```

Si `ruta_remota` pertenece a una evidencia activa, responde `409` con el identificador de la evidencia.

## 15. Errores comunes

### `403`

Sesión válida, pero permiso insuficiente o CSRF inválido.

### `409`

- evidencia duplicada;
- máximo por movimiento;
- directorio no vacío;
- archivo administrado como evidencia;
- metadato activo cuyo archivo remoto falta.

### `422`

Incluye un objeto `errors` por campo.

### `503`

El transporte no está disponible. No contiene credenciales ni trazas.
