# API de inventario y movimientos — SIGIMO 0.5.0

## 1. Convenciones generales

Todas las rutas se sirven bajo el mismo origen de SIGIMO y requieren una sesión autenticada, salvo los endpoints públicos documentados en fases anteriores.

Cabeceras recomendadas:

```http
Accept: application/json
```

Las mutaciones requieren además:

```http
Content-Type: application/json
X-CSRF-Token: <token de la sesión>
Idempotency-Key: <clave única de 16 a 64 caracteres>
```

La cookie de sesión se envía mediante:

```javascript
credentials: "same-origin"
```

Contrato de respuesta:

```json
{
  "success": true,
  "message": "Descripción del resultado.",
  "data": {},
  "errors": []
}
```

Contrato de error:

```json
{
  "success": false,
  "message": "Descripción segura del problema.",
  "data": null,
  "errors": {}
}
```

## 2. Códigos HTTP

| Código | Uso |
|---:|---|
| `200` | Consulta correcta, anulación ya procesada o repetición idempotente. |
| `201` | Movimiento o compensación creado. |
| `400` | JSON o solicitud mal formada. |
| `401` | Sesión ausente o vencida. |
| `403` | Permiso insuficiente o CSRF inválido. |
| `404` | Movimiento, producto, almacén o ruta inexistente. |
| `405` | Método no permitido. |
| `409` | Stock insuficiente, estado incompatible o clave idempotente reutilizada. |
| `422` | Campos inválidos. |
| `500` | Error interno controlado. |
| `503` | Base de datos no disponible. |

## 3. Existencias

### 3.1 `GET /api/existencias`

Permiso: `existencias.ver`.

Parámetros:

| Parámetro | Tipo | Descripción |
|---|---|---|
| `q` | string | SKU, producto o almacén. |
| `product_id` | entero | Producto específico. |
| `warehouse_id` | entero | Almacén específico. |
| `category_id` | entero | Categoría específica. |
| `stock_status` | string | `all`, `available`, `low` o `out`. |
| `page` | entero | Página, mínimo 1. |
| `per_page` | entero | Filas, sujeto al máximo configurado. |

Respuesta:

```json
{
  "success": true,
  "message": "Existencias obtenidas correctamente.",
  "data": {
    "items": [
      {
        "producto_id": 1,
        "sku": "SKU-DEMO-001",
        "producto_nombre": "Producto de demostración",
        "unidad_medida": "pieza",
        "precio_unitario": "10.00",
        "stock_minimo": "5.000",
        "categoria_id": 1,
        "categoria_nombre": "General",
        "almacen_id": 1,
        "almacen_codigo": "ALM-PRINCIPAL",
        "almacen_nombre": "Almacén principal",
        "almacen_ubicacion": null,
        "cantidad": "8.000",
        "valor_referencial": "80.00000",
        "estado_stock": "disponible",
        "updated_at": "2026-11-27 12:00:00"
      }
    ],
    "meta": {
      "total": 1,
      "page": 1,
      "per_page": 15,
      "last_page": 1,
      "has_previous": false,
      "has_next": false
    },
    "summary": {
      "combinaciones": 1,
      "productos": 1,
      "almacenes": 1,
      "unidades_totales": "8.000",
      "valor_referencial": "80.00",
      "agotados": 0,
      "stock_bajo": 0
    },
    "filters": {}
  },
  "errors": []
}
```

### 3.2 `GET /api/existencias/resumen`

Permiso: `existencias.ver`.

Acepta los mismos filtros de inventario y devuelve únicamente `summary` y `filters`.

### 3.3 `GET /api/existencias/opciones`

Permiso: `existencias.ver`.

Parámetro opcional:

```text
include_inactive=1
```

Respuesta:

```json
{
  "products": [],
  "warehouses": [],
  "categories": []
}
```

La interfaz de inventario usa únicamente activos. El Kardex puede solicitar inactivos para conservar filtros históricos.

### 3.4 `GET /api/existencias/disponibilidad`

Permiso: `movimientos.crear`.

Parámetros:

```text
warehouse_id=1
q=texto opcional
```

El almacén debe existir y estar activo. Se devuelven productos activos con su cantidad, aunque sea cero.

## 4. Kardex

### `GET /api/kardex`

Permiso: `kardex.ver`.

Parámetros obligatorios:

```text
product_id
warehouse_id
```

Opcionales:

```text
type=all|ENTRADA|SALIDA|TRANSFERENCIA
date_from=AAAA-MM-DD
date_to=AAAA-MM-DD
page
per_page
```

Ejemplo de elemento:

```json
{
  "movimiento_id": 31,
  "folio": "TRA-20261127-000001",
  "tipo": "TRANSFERENCIA",
  "estado": "CONFIRMADO",
  "es_compensatorio": false,
  "movimiento_compensado_id": null,
  "motivo": "Reabastecimiento",
  "observaciones": null,
  "fecha_movimiento": "2026-11-27 12:00:00",
  "usuario_id": 1,
  "usuario_nombre": "Administrador",
  "producto_id": 1,
  "sku": "SKU-DEMO-001",
  "producto_nombre": "Producto de demostración",
  "unidad_medida": "pieza",
  "cantidad": "2.000",
  "delta": "-2.000",
  "direccion": "salida",
  "stock_anterior": "8.000",
  "stock_resultante": "6.000",
  "precio_unitario_referencia": "10.00",
  "origen": {"id": 1, "codigo": "ALM-PRINCIPAL", "nombre": "Almacén principal"},
  "destino": {"id": 2, "codigo": "ALM-SEC", "nombre": "Almacén secundario"}
}
```

En el almacén destino, la misma transferencia se representa con delta positivo y snapshots de destino.

## 5. Historial de movimientos

### 5.1 `GET /api/movimientos`

Permiso: `movimientos.ver`.

Parámetros:

```text
q
type=all|ENTRADA|SALIDA|TRANSFERENCIA
state=all|CONFIRMADO|ANULADO
warehouse_id
product_id
user_id
date_from
date_to
page
per_page
```

### 5.2 `GET /api/movimientos/opciones`

Permiso alternativo:

```text
movimientos.ver OR movimientos.crear
```

Parámetro opcional:

```text
include_inactive=1
```

Devuelve:

```json
{
  "products": [],
  "warehouses": [],
  "users": []
}
```

### 5.3 `GET /api/movimientos/{id}`

Permiso: `movimientos.ver`.

Devuelve cabecera, origen, destino, responsable, compensación asociada y lista de detalles con snapshots.

## 6. Crear movimientos

### 6.1 `POST /api/movimientos/entradas`

Permiso: `movimientos.crear`.

```json
{
  "almacen_destino_id": 1,
  "motivo": "Compra a proveedor",
  "observaciones": "Factura 1024",
  "detalles": [
    {"producto_id": 1, "cantidad": "10.000"}
  ]
}
```

`almacen_origen_id` se ignora para una entrada.

### 6.2 `POST /api/movimientos/salidas`

Permiso: `movimientos.crear`.

```json
{
  "almacen_origen_id": 1,
  "motivo": "Consumo interno",
  "observaciones": null,
  "detalles": [
    {"producto_id": 1, "cantidad": "2.000"}
  ]
}
```

`almacen_destino_id` se ignora para una salida.

### 6.3 `POST /api/movimientos/transferencias`

Permiso: `movimientos.crear`.

```json
{
  "almacen_origen_id": 1,
  "almacen_destino_id": 2,
  "motivo": "Reubicación operativa",
  "observaciones": "Solicitud 77",
  "detalles": [
    {"producto_id": 1, "cantidad": "1.000"},
    {"producto_id": 2, "cantidad": "4.500"}
  ]
}
```

Los almacenes deben ser diferentes.

### 6.4 Reglas comunes

- `motivo`: 3 a 255 caracteres.
- `observaciones`: opcional, máximo 4000.
- `detalles`: al menos uno y hasta `MOVEMENT_MAX_ITEMS`.
- `producto_id`: entero positivo, no repetido.
- `cantidad`: mayor que cero, hasta 12 enteros y 3 decimales.
- Productos, categorías y almacenes deben estar activos para nuevas operaciones.
- El precio unitario se toma como snapshot del catálogo durante la confirmación.

## 7. Idempotencia

La clave puede enviarse en el encabezado recomendado o en el cuerpo como `idempotency_key`; el encabezado tiene prioridad.

Formato:

- Longitud de 16 a 64 caracteres.
- Letras, números, punto, guion, guion bajo y dos puntos.

Ejemplos válidos:

```text
550e8400-e29b-41d4-a716-446655440000
sigimo:mov:20261127:abc12345
```

Respuesta repetida:

```http
HTTP/1.1 200 OK
Idempotent-Replay: true
```

La clave queda asociada al usuario autenticado; dos usuarios pueden usar el mismo valor sin conflicto entre sí.

## 8. Anulación

### `POST /api/movimientos/{id}/anulacion`

Permiso: `movimientos.anular`.

```json
{
  "motivo": "Captura duplicada",
  "observaciones": "Autorizada por supervisión"
}
```

El endpoint devuelve:

```json
{
  "original": {},
  "compensation": {},
  "replayed": false
}
```

Posibles conflictos:

- Original inexistente: `404`.
- Original ya anulado: `409`.
- Original compensatorio: `409`.
- Ya existe compensación: `409`.
- Stock insuficiente para revertir: `409`.
- Clave idempotente usada para otra anulación: `409`.

## 9. Errores por campo

Los detalles se identifican por índice:

```json
{
  "errors": {
    "almacen_origen_id": ["Selecciona el almacén de origen."],
    "detalles.0.producto_id": ["Selecciona un producto válido."],
    "detalles.0.cantidad": ["La cantidad debe ser mayor que cero."],
    "detalles.1.producto_id": ["El producto está repetido en el movimiento."]
  }
}
```

La interfaz asocia estas claves con la fila correspondiente del formulario.

## 10. Ejemplo Fetch

```javascript
const response = await fetch('/api/movimientos/transferencias', {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content,
        'Idempotency-Key': crypto.randomUUID(),
    },
    body: JSON.stringify({
        almacen_origen_id: 1,
        almacen_destino_id: 2,
        motivo: 'Reubicación operativa',
        detalles: [{producto_id: 1, cantidad: '1.000'}],
    }),
});

const payload = await response.json();
```

No se debe asumir éxito únicamente por recibir JSON; verifica `response.ok` y `payload.success`.
