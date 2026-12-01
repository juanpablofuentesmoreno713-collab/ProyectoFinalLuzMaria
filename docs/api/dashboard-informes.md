# API — Dashboard e informes

## 1. Convenciones

Base de la API:

```text
/api
```

Todas las rutas requieren:

```text
sesión autenticada
usuario activo
permiso correspondiente
Accept: application/json
```

Contrato de éxito:

```json
{
  "success": true,
  "message": "Operación realizada correctamente.",
  "data": {},
  "errors": []
}
```

Contrato de error:

```json
{
  "success": false,
  "message": "No fue posible completar la operación.",
  "data": null,
  "errors": {
    "campo": ["Descripción del error."]
  }
}
```

## 2. Dashboard

### `GET /api/dashboard`

Permiso:

```text
dashboard.ver
```

Parámetros:

| Parámetro | Tipo | Obligatorio | Descripción |
|---|---|---:|---|
| `date_from` | fecha | No | Inicio de la serie, `AAAA-MM-DD`. |
| `date_to` | fecha | No | Fin de la serie, `AAAA-MM-DD`. |

Ejemplo:

```http
GET /api/dashboard?date_from=2026-11-01&date_to=2026-11-27
Accept: application/json
```

Respuesta `200`:

```json
{
  "success": true,
  "message": "Dashboard obtenido correctamente.",
  "data": {
    "filters": {
      "date_from": "2026-11-01",
      "date_to": "2026-11-27"
    },
    "metrics": {},
    "movement_series": [],
    "warehouse_distribution": [],
    "latest_movements": [],
    "low_stock_products": [],
    "generated_at": "2026-11-27T08:00:00-06:00"
  },
  "errors": []
}
```

Errores:

| Código | Situación |
|---:|---|
| `401` | Sesión ausente o vencida. |
| `403` | Falta `dashboard.ver`. |
| `422` | Fecha inválida, orden incorrecto o rango excesivo. |
| `503` | Base de datos no disponible. |

## 3. Opciones de informes

### `GET /api/reportes/opciones`

Permiso:

```text
reportes.ver
```

Devuelve:

```text
reports
products
categories
warehouses
users
modules
actions
limits
```

Cuando la cuenta no tiene `bitacora.ver`:

- el informe `bitacora` no se incluye;
- `modules` y `actions` se devuelven vacíos.

Los usuarios se exponen solo con identificador, nombre y estado necesario para el filtro.

## 4. Consultar un informe

### `GET /api/reportes/{report}`

Permiso:

```text
reportes.ver
```

Para `bitacora`:

```text
reportes.ver + bitacora.ver
```

Parámetros generales:

```text
q
product_id
category_id
warehouse_id
user_id
status
movement_type
movement_status
date_from
date_to
module
action
page
per_page
```

Solo se aplican los filtros declarados para el informe seleccionado.

Ejemplo:

```http
GET /api/reportes/inventario-almacen?warehouse_id=2&category_id=4&page=1&per_page=25
Accept: application/json
```

Respuesta `200`:

```json
{
  "success": true,
  "message": "Informe generado correctamente.",
  "data": {
    "report": {
      "id": "inventario-almacen",
      "title": "Inventario por almacén",
      "description": "Existencias por combinación de producto y almacén activo.",
      "filters": [],
      "columns": [],
      "summary": []
    },
    "items": [],
    "summary": {},
    "meta": {
      "total": 0,
      "page": 1,
      "per_page": 25,
      "last_page": 1,
      "has_previous": false,
      "has_next": false
    },
    "filters": {},
    "generated_at": "2026-11-27T08:00:00-06:00"
  },
  "errors": []
}
```

## 5. Matriz de filtros

| Informe | Filtros |
|---|---|
| `catalogo-productos` | `q`, `category_id`, `product_id`, `status` |
| `inventario-general` | `q`, `category_id`, `product_id` |
| `inventario-almacen` | `q`, `category_id`, `product_id`, `warehouse_id` |
| `existencias-categoria` | `q`, `category_id`, `product_id`, `warehouse_id` |
| `stock-bajo` | `q`, `category_id`, `product_id`, `warehouse_id` |
| `agotados` | `q`, `category_id`, `product_id`, `warehouse_id` |
| `entradas` | `q`, fechas, producto, categoría, almacén, usuario, estado |
| `salidas` | `q`, fechas, producto, categoría, almacén, usuario, estado |
| `transferencias` | `q`, fechas, producto, categoría, almacén, usuario, estado |
| `kardex` | `q`, fechas, `product_id`, almacén, usuario, tipo y estado |
| `valor-inventario` | `q`, categoría, producto, almacén |
| `bitacora` | `q`, fechas, usuario, módulo, acción |

`kardex` requiere `product_id`.

## 6. Exportar

### `GET /api/reportes/{report}/exportar`

Permiso:

```text
reportes.exportar
```

Para `bitacora` también se exige:

```text
bitacora.ver
```

Parámetros:

- todos los filtros del informe;
- `format=csv|xlsx|pdf`.

Ejemplo:

```http
GET /api/reportes/entradas/exportar?format=xlsx&date_from=2026-11-01&date_to=2026-11-27&warehouse_id=1
Accept: application/octet-stream
```

Respuesta correcta:

```http
HTTP/1.1 200 OK
Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet
Content-Disposition: attachment; filename="entradas-20261127-080000.xlsx"
Cache-Control: no-store, private
Pragma: no-cache
```

Tipos MIME:

| Formato | Tipo |
|---|---|
| CSV | `text/csv; charset=UTF-8` |
| XLSX | `application/vnd.openxmlformats-officedocument.spreadsheetml.sheet` |
| PDF | `application/pdf` |

Errores:

| Código | Situación |
|---:|---|
| `401` | No autenticado. |
| `403` | Falta permiso de exportación o acceso a bitácora. |
| `404` | Informe inexistente. |
| `409` | El conjunto excede `REPORT_MAX_EXPORT_ROWS`. |
| `422` | Formato o filtros inválidos. |
| `503` | Dependencia, extensión o base no disponible. |

## 7. Paginación

Parámetros:

```text
page >= 1
1 <= per_page <= REPORT_MAX_PER_PAGE
```

La exportación ignora `page` y `per_page`: exporta el conjunto filtrado completo hasta `REPORT_MAX_EXPORT_ROWS`.

## 8. Auditoría

Una exportación correcta registra:

```text
módulo: reportes
acción: exportar
entidad: informe
identificador: ID del informe
metadatos: formato, filas, filtros y nombre de archivo
```

El contenido binario no se guarda en la bitácora.
