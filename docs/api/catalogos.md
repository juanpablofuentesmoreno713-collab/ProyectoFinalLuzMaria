# API de catálogos — SIGIMO 0.4.0

## 1. Convenciones

Base relativa:

```text
/api
```

Todas las respuestas usan JSON UTF-8:

```http
Accept: application/json
Content-Type: application/json
```

Las rutas privadas requieren la cookie de sesión. Las mutaciones también requieren:

```http
X-CSRF-Token: <token>
```

El token puede obtenerse desde la página autenticada o desde:

```http
GET /api/csrf
```

## 2. Contrato uniforme

Éxito:

```json
{
  "success": true,
  "message": "Operación realizada correctamente.",
  "data": {},
  "errors": []
}
```

Error:

```json
{
  "success": false,
  "message": "Descripción segura del error.",
  "data": null,
  "errors": {}
}
```

## 3. Paginación

Los listados devuelven:

```json
{
  "meta": {
    "total": 42,
    "page": 2,
    "per_page": 10,
    "last_page": 5,
    "has_previous": true,
    "has_next": true
  }
}
```

Parámetros comunes:

```text
q=<texto>
status=all|active|inactive
page=<entero positivo>
per_page=<entero permitido>
```

## 4. Categorías

### GET `/api/categorias`

Permiso: `categorias.ver`.

Ejemplo:

```http
GET /api/categorias?q=equipo&status=active&page=1&per_page=10
```

### GET `/api/categorias/{id}`

Permiso: `categorias.ver`.

### POST `/api/categorias`

Permiso: `categorias.crear`.

```json
{
  "nombre": "Equipo de oficina",
  "descripcion": "Artículos de uso administrativo"
}
```

Respuesta correcta: `201 Created`.

### PUT `/api/categorias/{id}`

Permiso: `categorias.editar`.

```json
{
  "nombre": "Equipo y mobiliario",
  "descripcion": "Descripción actualizada"
}
```

### DELETE `/api/categorias/{id}`

Permiso: `categorias.eliminar`.

Realiza baja lógica. Devuelve `409` si la categoría mantiene productos activos.

### PUT `/api/categorias/{id}/reactivar`

Permiso: `categorias.eliminar`.

No requiere cuerpo.

## 5. Productos

### GET `/api/productos`

Permiso: `productos.ver`.

Parámetro adicional:

```text
category_id=<id>
```

Ejemplo:

```http
GET /api/productos?q=cable&status=active&category_id=2&page=1&per_page=25
```

### GET `/api/productos/opciones`

Permiso: `productos.ver`.

Devuelve categorías y unidades de medida:

```json
{
  "success": true,
  "message": "Opciones de productos obtenidas correctamente.",
  "data": {
    "categories": [
      {"id": 1, "nombre": "General", "activo": true}
    ],
    "units": [
      {"value": "pieza", "label": "Pieza"}
    ]
  },
  "errors": []
}
```

### GET `/api/productos/{id}`

Permiso: `productos.ver`.

### POST `/api/productos`

Permiso: `productos.crear`.

```json
{
  "sku": "CAB-USB-C-001",
  "nombre": "Cable USB-C",
  "descripcion": "Cable de datos de un metro",
  "categoria_id": 2,
  "unidad_medida": "pieza",
  "precio_unitario": "149.90",
  "stock_minimo": "5.000"
}
```

Respuesta correcta: `201 Created`.

### PUT `/api/productos/{id}`

Permiso: `productos.editar`.

Utiliza el mismo cuerpo completo que la creación.

### DELETE `/api/productos/{id}`

Permiso: `productos.eliminar`.

Realiza baja lógica. Devuelve `409` si el producto posee stock.

### PUT `/api/productos/{id}/reactivar`

Permiso: `productos.eliminar`.

Devuelve `409` si la categoría asociada está inactiva.

## 6. Almacenes

### GET `/api/almacenes`

Permiso: `almacenes.ver`.

Parámetro adicional:

```text
responsible_id=<id de usuario>
```

### GET `/api/almacenes/opciones`

Permiso: `almacenes.ver`.

Devuelve usuarios para el selector de responsable:

```json
{
  "success": true,
  "message": "Opciones de almacenes obtenidas correctamente.",
  "data": {
    "users": [
      {"id": 1, "nombre": "Administrador", "activo": true}
    ]
  },
  "errors": []
}
```

### GET `/api/almacenes/{id}`

Permiso: `almacenes.ver`.

### POST `/api/almacenes`

Permiso: `almacenes.crear`.

```json
{
  "codigo": "ALM-NORTE",
  "nombre": "Almacén norte",
  "ubicacion": "Edificio B, planta baja",
  "responsable_usuario_id": 3
}
```

`responsable_usuario_id` puede ser `null`.

### PUT `/api/almacenes/{id}`

Permiso: `almacenes.editar`.

Utiliza el mismo cuerpo completo que la creación.

### DELETE `/api/almacenes/{id}`

Permiso: `almacenes.eliminar`.

Realiza baja lógica. Devuelve `409` si el almacén contiene stock.

### PUT `/api/almacenes/{id}/reactivar`

Permiso: `almacenes.eliminar`.

Devuelve `409` si conserva un responsable inactivo.

## 7. Errores por código HTTP

| Código | Significado | Acción del cliente |
|---|---|---|
| 400 | Solicitud/JSON incorrecto | Corregir el cuerpo. |
| 401 | Sesión ausente o vencida | Redirigir a `/login`. |
| 403 | Permiso o CSRF inválido | No repetir sin corregir autorización/token. |
| 404 | Registro inexistente | Actualizar el listado. |
| 405 | Método incorrecto | Usar el método documentado. |
| 409 | Conflicto de negocio/integridad | Resolver dependencia. |
| 422 | Error de campos | Mostrar mensajes junto al formulario. |
| 500 | Error interno | Mostrar mensaje genérico y registrar Request ID. |
| 503 | Base no disponible | Verificar MySQL y `.env`. |

## 8. Ejemplo Fetch de creación

```javascript
const csrf = document.querySelector('meta[name="csrf-token"]').content;

const response = await fetch('/api/productos', {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrf
    },
    body: JSON.stringify({
        sku: 'CAB-USB-C-001',
        nombre: 'Cable USB-C',
        descripcion: '',
        categoria_id: 2,
        unidad_medida: 'pieza',
        precio_unitario: '149.90',
        stock_minimo: '5.000'
    })
});

const payload = await response.json();

if (!response.ok) {
    console.error(payload.message, payload.errors);
}
```

## 9. Compatibilidad futura

Los endpoints de opciones se reutilizarán en la etapa 05 para seleccionar productos y almacenes activos al registrar movimientos. El stock seguirá sin admitir mutaciones desde esta API de catálogos.
