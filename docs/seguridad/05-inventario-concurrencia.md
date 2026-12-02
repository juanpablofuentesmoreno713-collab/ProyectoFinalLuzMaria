# Seguridad, integridad y concurrencia — Etapa 05

## 1. Objetivo

Proteger el inventario contra modificaciones no autorizadas, duplicación accidental, existencias negativas, pérdidas parciales, carreras de concurrencia y alteración del historial.

## 2. Controles por capa

| Capa | Controles |
|---|---|
| Interfaz | Botones según permiso, validación HTML5, límites visuales, confirmaciones e indicadores de carga. |
| JavaScript | CSRF, `Idempotency-Key`, escape HTML, control de respuestas y cancelación de consultas anteriores. |
| Router/Middleware | Sesión, usuario activo, RBAC, CSRF y no caché. |
| Servicio | Validación de negocio, estado de entidades, transacción, orden de bloqueos e idempotencia semántica. |
| DAO | Consultas preparadas, `FOR UPDATE`, actualización condicionada e índices. |
| Base de datos | InnoDB, claves foráneas, `UNIQUE`, `CHECK` y transacciones. |
| Auditoría | Actor, request ID, operación, folio y cambios de stock dentro de la transacción. |

La validación del navegador no se considera una barrera de seguridad. El servicio y la base son autoritativos.

## 3. Autorización

Permisos:

```text
existencias.ver
kardex.ver
movimientos.ver
movimientos.crear
movimientos.anular
```

Cada endpoint se protege en el servidor. El ocultamiento de un botón no concede ni revoca permisos.

`/api/movimientos/opciones` acepta `movimientos.ver|movimientos.crear`, porque tanto el historial como el formulario necesitan opciones; el Middleware autoriza cuando el usuario posee al menos uno.

## 4. CSRF

Toda mutación usa `CsrfMiddleware`:

```text
POST /api/movimientos/entradas
POST /api/movimientos/salidas
POST /api/movimientos/transferencias
POST /api/movimientos/{id}/anulacion
```

El token se lee desde:

```http
X-CSRF-Token: <token>
```

Un token ausente o incorrecto produce `403` y no se inicia una transacción operativa.

## 5. Inyección SQL

Los valores se envían mediante parámetros PDO. Los únicos fragmentos dinámicos son selecciones cerradas construidas por el servidor, por ejemplo filtros de estado o cláusulas definidas internamente.

Nunca se concatenan directamente SKU, nombres, motivos, identificadores o cantidades proporcionados por el usuario.

## 6. XSS

- Las vistas PHP usan el helper de escape.
- El JavaScript usa `escapeHtml()` antes de insertar valores en `innerHTML`.
- La Content Security Policy de la etapa 03 continúa activa.
- Motivos, observaciones, nombres, folios y productos no se interpretan como HTML.

## 7. Integridad transaccional

Una operación de varios productos es indivisible. Ante un error en cualquier producto se ejecuta `ROLLBACK` para la totalidad del movimiento.

No se permite confirmar primero la cabecera y actualizar existencias después en solicitudes separadas.

La bitácora se registra en modo estricto con el mismo objeto PDO de la transacción. Un fallo de auditoría impide confirmar el movimiento.

## 8. Bloqueo de filas

Orden utilizado:

1. Almacenes ordenados por ID.
2. Productos ordenados por ID.
3. Pares `(almacén, producto)` ordenados de forma determinista.
4. Existencias bloqueadas con `FOR UPDATE`.

Durante una anulación se bloquea además el movimiento original y sus detalles.

El orden común disminuye deadlocks. No los elimina por completo, por lo que existe una política de reintentos limitada.

## 9. Reintentos

Solo se reintentan errores transitorios identificados como:

```text
SQLSTATE 40001
MySQL 1205
MySQL 1213
```

No se reintenta:

- Stock insuficiente.
- Producto o almacén inactivo.
- Misma ubicación en transferencia.
- CSRF inválido.
- Falta de permiso.
- Clave idempotente reutilizada con otro contenido.
- Errores de validación.

Esto evita convertir un error permanente en una operación repetitiva.

## 10. Prevención de stock negativo

Defensas acumulativas:

1. Lectura bloqueada de la cantidad.
2. Comparación decimal exacta en PHP.
3. `UPDATE ... AND cantidad >= :quantity`.
4. Verificación de `rowCount() === 1`.
5. `CHECK (cantidad >= 0)` en MySQL/MariaDB.
6. `ROLLBACK` ante conflicto.

Incluso si dos usuarios intentan retirar el mismo stock, la serialización de la fila y la condición de actualización impiden que ambos confirmen una cantidad no disponible.

## 11. Idempotencia segura

La restricción `(usuario_id, idempotency_key)` impide duplicados para un mismo actor.

Una repetición no se acepta únicamente porque la clave coincida. El servicio compara:

- Tipo.
- Origen.
- Destino.
- Motivo.
- Observaciones.
- Productos.
- Cantidades.

Para anulaciones compara:

- Movimiento original.
- Motivo.
- Observaciones.

Una diferencia produce `409`.

## 12. Historial inmutable

No existen endpoints para editar o borrar movimientos confirmados.

La anulación:

- conserva el original;
- agrega un compensatorio;
- enlaza ambos registros;
- marca el original `ANULADO`;
- registra actor, razón y cambios;
- evita una segunda compensación mediante `UNIQUE`.

Este patrón conserva evidencia auditable y evita sobrescribir la historia.

## 13. Datos inactivos

Las nuevas operaciones solo usan productos, categorías y almacenes activos.

Las consultas históricas pueden incluir entidades inactivas. Las compensaciones también pueden usar entidades inactivas existentes, porque bloquear la corrección histórica por una baja lógica podría dejar el inventario incorrecto.

No se permite usar una entidad inexistente ni evadir claves foráneas.

## 14. Snapshots

Los snapshots permiten explicar el cambio aplicado en el momento de la operación y evitan reconstruir el saldo anterior a partir de datos actuales potencialmente distintos.

No se toman como sustituto de `existencias`: la tabla de existencias conserva el saldo actual; los snapshots son evidencia histórica.

## 15. Folios

No se usa `SELECT MAX(folio) + 1`. La tabla `folio_secuencias` y su clave primaria serializan cada contador diario dentro de la transacción.

Los prefijos no se reciben desde el cliente.

## 16. Bitácora

Eventos principales:

```text
movimiento_confirmado
movimiento_anulado
```

Metadatos:

- Folio.
- Tipo.
- Almacenes.
- Motivo.
- Productos y cantidades.
- Stock anterior y resultante.
- Folio original y compensatorio.
- Request ID.

Las credenciales, cookies y tokens continúan sujetos al saneamiento de la etapa 03.

## 17. Riesgos residuales y medidas operativas

### 17.1 Transacciones externas largas

Un administrador que ejecute manualmente actualizaciones prolongadas puede causar timeouts. Restringe el acceso directo a MySQL y evita editar `existencias` fuera de SIGIMO.

### 17.2 Aritmética fuera del rango

El servicio limita cantidades a la capacidad de `DECIMAL(15,3)` y usa enteros de 64 bits. Mantén PHP de 64 bits, como el incluido en XAMPP moderno.

### 17.3 Cantidad de combinaciones

La consulta general representa producto × almacén, incluso en cero. En instalaciones grandes deberán considerarse filtros obligatorios, tablas de resumen o paginación especializada. Esto es una cuestión de rendimiento, no de integridad.

### 17.4 Monitoreo

Revisa:

- `storage/logs/app.log`.
- Bitácora del sistema.
- Log de errores de MySQL.
- Métricas de deadlock y lock timeout.

## 18. Pruebas de seguridad requeridas en XAMPP

- Usuario sin `movimientos.crear` recibe `403`.
- Mutación sin CSRF recibe `403`.
- Salida concurrente sobre el mismo stock confirma como máximo la cantidad disponible.
- Transferencias inversas concurrentes no dejan saldos parciales.
- Fallo forzado después de un detalle revierte todos los cambios.
- Doble solicitud con la misma clave crea una sola cabecera.
- Misma clave y cuerpo diferente produce `409`.
- Segunda anulación produce `409`.
- Anulación sin stock suficiente no cambia estado ni cantidad.
- Motivos con HTML se muestran escapados.
- IDs inexistentes no alteran otras filas.
