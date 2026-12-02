# Manual de usuario — Catálogos

## 1. Requisitos de acceso

Inicia sesión con una cuenta que tenga los permisos del catálogo requerido. El menú muestra únicamente los módulos autorizados.

## 2. Consultar registros

1. Abre **Categorías**, **Productos** o **Almacenes** en el menú lateral.
2. La tabla se carga automáticamente.
3. Usa el cuadro **Buscar** para filtrar texto.
4. Selecciona el estado y los filtros particulares.
5. Cambia **Filas** para ajustar la cantidad de resultados.
6. Navega con los controles de paginación.

La página no se recarga completamente; se actualiza únicamente la tabla.

## 3. Registrar una categoría

1. Abre **Categorías**.
2. Pulsa **Nueva categoría**.
3. Captura nombre y descripción.
4. Pulsa **Guardar categoría**.
5. Corrige los campos marcados si aparece una validación.

## 4. Registrar un producto

1. Abre **Productos**.
2. Pulsa **Nuevo producto**.
3. Captura SKU, nombre, categoría, unidad, precio y stock mínimo.
4. Agrega una descripción cuando sea necesaria.
5. Pulsa **Guardar producto**.

El SKU se guarda en mayúsculas. El stock mínimo es solo un umbral; no crea existencias.

## 5. Registrar un almacén

1. Abre **Almacenes**.
2. Pulsa **Nuevo almacén**.
3. Captura código, nombre y ubicación.
4. Selecciona un responsable activo o deja el campo vacío.
5. Pulsa **Guardar almacén**.

## 6. Editar

1. Localiza el registro.
2. Pulsa **Editar**.
3. Modifica los datos.
4. Guarda.

El botón solo aparece si tu cuenta tiene permiso, y el servidor valida nuevamente la autorización.

## 7. Desactivar

1. Pulsa **Desactivar**.
2. Lee la confirmación.
3. Confirma la operación.

No se borra la fila; cambia a estado inactivo. El sistema puede impedir la operación cuando existen dependencias o stock.

## 8. Reactivar

1. Filtra por **Inactivos**.
2. Pulsa **Reactivar**.
3. Confirma.

Un producto requiere que su categoría esté activa. Un almacén con responsable asignado requiere que dicho usuario esté activo.

## 9. Mensajes comunes

- **Sesión vencida:** inicia sesión nuevamente.
- **No tienes permiso:** solicita al administrador el permiso correspondiente.
- **Datos no válidos:** revisa los campos marcados.
- **Conflicto:** resuelve la dependencia indicada antes de desactivar o reactivar.
- **Error de conexión:** comprueba red/servidor y vuelve a intentar; no repitas una mutación a ciegas si no conoces su resultado.
