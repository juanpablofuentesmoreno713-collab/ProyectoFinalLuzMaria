# Manual de usuario — Inventario y movimientos

## 1. Requisitos de acceso

Necesitas una sesión activa y permisos según la operación:

- Consultar existencias: `existencias.ver`.
- Consultar movimientos: `movimientos.ver`.
- Registrar operaciones: `movimientos.crear`.
- Consultar Kardex: `kardex.ver`.
- Anular: `movimientos.anular`.

Las opciones que no correspondan a tus permisos no aparecen en el menú. El servidor también comprueba cada solicitud.

## 2. Consultar existencias

1. Abre **Inventario → Existencias**.
2. Utiliza uno o varios filtros:
   - búsqueda por SKU, producto o almacén;
   - almacén;
   - categoría;
   - producto;
   - estado del stock;
   - filas por página.
3. La tabla se actualiza sin recargar la página.

Indicadores superiores:

- Productos visibles.
- Almacenes visibles.
- Unidades totales.
- Combinaciones con stock bajo.
- Combinaciones agotadas.
- Valor referencial.

Estados:

| Estado | Significado |
|---|---|
| Disponible | Cantidad superior al stock mínimo. |
| Stock bajo | Cantidad positiva menor o igual al mínimo. |
| Agotado | Cantidad igual a cero. |

El valor referencial se calcula con el precio unitario actual. No representa necesariamente valor contable o costo histórico.

## 3. Registrar una entrada

1. Abre **Inventario → Nueva entrada**.
2. Selecciona el almacén destino.
3. Escribe un motivo.
4. Agrega observaciones, cuando correspondan.
5. Selecciona un producto.
6. Indica una cantidad mayor que cero.
7. Usa **Agregar producto** para incluir más filas.
8. Evita repetir un producto.
9. Pulsa **Confirmar entrada**.

Cuando termina correctamente, SIGIMO muestra el folio. La existencia aumenta en el almacén seleccionado.

No cierres la página durante el envío. Si la red falla después de confirmar, vuelve a pulsar el botón sin modificar el formulario; la clave de idempotencia evita duplicar el movimiento.

## 4. Registrar una salida

1. Abre **Inventario → Nueva salida**.
2. Selecciona el almacén origen.
3. SIGIMO carga la cantidad disponible de cada producto.
4. Escribe motivo y observaciones.
5. Selecciona productos y cantidades.
6. Confirma la salida.

La interfaz no permite elegir una cantidad superior al saldo mostrado, pero el servidor vuelve a verificarlo al confirmar.

Si otro usuario consumió el stock mientras llenabas el formulario, SIGIMO puede responder que la existencia es insuficiente. Ningún producto de la salida se descuenta parcialmente.

## 5. Registrar una transferencia

1. Abre **Inventario → Nueva transferencia**.
2. Selecciona el almacén origen.
3. Selecciona un destino diferente.
4. Agrega productos y cantidades.
5. Confirma la operación.

SIGIMO descuenta el origen y aumenta el destino como una sola operación. Si cualquier producto falla, todo se revierte.

## 6. Consultar el historial

1. Abre **Inventario → Historial de movimientos**.
2. Filtra por:
   - texto o folio;
   - tipo;
   - estado;
   - almacén;
   - producto;
   - usuario;
   - fechas.
3. Pulsa **Ver** para abrir el detalle.

El detalle muestra:

- Folio.
- Fecha.
- Tipo y estado.
- Almacenes.
- Responsable.
- Motivo y observaciones.
- Productos y cantidades.
- Precio de referencia.
- Stock anterior y resultante.
- Relación con una anulación, cuando exista.

## 7. Anular un movimiento

La anulación no borra información.

1. Localiza un movimiento confirmado.
2. Pulsa **Anular**.
3. Lee la advertencia.
4. Captura un motivo de anulación.
5. Agrega observaciones opcionales.
6. Pulsa **Generar compensación**.

SIGIMO crea otro movimiento que revierte el original y marca este último como anulado.

Una anulación puede ser rechazada cuando:

- el movimiento ya fue anulado;
- es un movimiento compensatorio;
- ya tiene compensación;
- el inventario necesario para revertirlo ya no está disponible.

Ejemplo: una entrada de 10 piezas fue seguida por una salida de 8. Solo quedan 2. Anular la entrada requeriría retirar 10, por lo que SIGIMO la rechaza hasta que exista stock suficiente o se corrijan primero las operaciones posteriores.

## 8. Consultar Kardex

1. Abre **Inventario → Kardex**.
2. Selecciona un producto.
3. Selecciona un almacén.
4. Opcionalmente filtra por tipo o fechas.
5. Envía el formulario.

Columnas principales:

- Fecha.
- Folio y ruta.
- Tipo.
- Motivo.
- Delta.
- Stock anterior.
- Stock resultante.
- Usuario.

Interpretación del delta:

```text
+ cantidad = entrada al almacén seleccionado
- cantidad = salida del almacén seleccionado
```

Una transferencia aparece como salida en el origen y como entrada en el destino.

Los movimientos anulados y compensatorios se conservan. El historial completo permite observar el efecto inicial y la reversión.

## 9. Mensajes frecuentes

### Sesión terminada

Vuelve a iniciar sesión. Los datos no confirmados del formulario pueden perderse.

### No tienes permiso

Solicita al administrador el permiso apropiado. Ocultar o modificar elementos del navegador no cambia la autorización del servidor.

### Token CSRF expiró

Recarga la página y vuelve a intentar.

### Existencia insuficiente

Reduce la cantidad o registra una entrada autorizada.

### Producto o almacén inactivo

Selecciona una entidad activa. Los registros inactivos solo pueden aparecer en consultas históricas.

### Clave de idempotencia utilizada para otra solicitud

Recarga el formulario. Esto ocurre cuando se intenta reutilizar la misma operación después de cambiar sus datos.

### La operación tarda

SIGIMO puede esperar bloqueos breves cuando otro usuario modifica el mismo inventario. No abras varias pestañas para repetir la misma solicitud.

## 10. Buenas prácticas operativas

- Registra motivos específicos.
- Incluye referencias documentales en observaciones.
- Verifica almacenes antes de confirmar.
- No uses una entrada para corregir una salida errónea si corresponde anularla.
- Consulta el detalle y Kardex después de una operación crítica.
- No compartas tu sesión.
- Cierra sesión al terminar.
- Reporta folios y Request IDs cuando solicites soporte.
