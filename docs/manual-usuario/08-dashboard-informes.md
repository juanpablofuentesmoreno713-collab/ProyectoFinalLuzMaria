# Manual de usuario — Dashboard e informes

## 1. Acceso

Después de iniciar sesión, el menú muestra:

```text
Dashboard
Informes
```

La visibilidad depende de los permisos asignados. No todos los usuarios pueden exportar ni consultar la bitácora.

## 2. Dashboard

### 2.1 Indicadores

La parte superior muestra:

- productos activos;
- valor referencial del inventario;
- productos con stock bajo;
- productos agotados;
- almacenes activos;
- categorías activas;
- usuarios activos;
- evidencias activas.

Las cifras se actualizan al cargar la página y proceden de la base de datos.

### 2.2 Cambiar el periodo

1. Selecciona **Fecha inicial**.
2. Selecciona **Fecha final**.
3. Pulsa **Actualizar periodo**.

El periodo modifica la gráfica de movimientos. No cambia el valor actual del inventario ni los conteos vigentes.

### 2.3 Gráficas

- **Entradas, salidas y transferencias:** cantidades diarias del periodo.
- **Distribución por almacén:** valor referencial actual por almacén.

Coloca el puntero sobre una serie para consultar su valor.

### 2.4 Últimos movimientos

La tabla muestra:

```text
fecha
folio
tipo
origen/destino
cantidad
responsable
evidencias
```

Con permiso de movimientos, **Ver historial** abre el módulo completo.

### 2.5 Alertas

La tarjeta de alertas muestra productos agotados o con cantidad global por debajo del mínimo. El botón **Informe** abre el informe de stock bajo cuando existe permiso.

## 3. Informes

### 3.1 Seleccionar informe

1. Abre **Informes**.
2. Selecciona el tipo de informe.
3. Completa solamente los filtros necesarios.
4. Pulsa **Aplicar filtros**.

La pantalla muestra:

- descripción;
- fecha de generación;
- tarjetas de resumen;
- número total de registros;
- tabla paginada.

### 3.2 Limpiar filtros

Pulsa **Limpiar** para volver a los valores iniciales del informe.

### 3.3 Paginación

Usa los controles de la parte inferior. El selector **Por página** cambia la cantidad visible, sin modificar el total del informe.

### 3.4 Kardex

Para generar el Kardex:

1. Selecciona **Kardex por producto**.
2. Selecciona obligatoriamente un producto.
3. Opcionalmente selecciona almacén, fechas, tipo, estado o usuario.
4. Pulsa **Aplicar filtros**.

### 3.5 Bitácora

El informe solo aparece para usuarios con permiso de bitácora. Permite filtrar por:

```text
usuario
módulo
acción
fechas
búsqueda textual
```

## 4. Exportar

Cuando la cuenta tiene `reportes.exportar`, aparecen:

```text
Excel
PDF
CSV
```

1. Aplica los filtros.
2. Revisa el total.
3. Pulsa el formato.
4. El navegador descarga el archivo.

La exportación usa los filtros actuales y no se limita a la página visible.

### 4.1 Excel

Adecuado para ordenar, filtrar y realizar cálculos posteriores. Los textos potencialmente peligrosos se exportan como texto, no como fórmulas.

### 4.2 PDF

Adecuado para impresión o entrega de una versión fija. En informes con muchas columnas o filas, el tamaño puede aumentar considerablemente.

### 4.3 CSV

Adecuado para importar datos en otras herramientas. Se genera en UTF-8.

## 5. Mensajes frecuentes

### No tienes permiso

Solicita al administrador el permiso correspondiente. Ocultar o mostrar botones depende de RBAC.

### Selecciona un producto para generar el Kardex

El producto es obligatorio porque el Kardex reconstruye los movimientos de un artículo específico.

### El rango no puede exceder el límite

Reduce la fecha inicial o final.

### El conjunto excede el límite de exportación

Aplica más filtros, por ejemplo:

- rango de fechas;
- almacén;
- producto;
- categoría;
- usuario.

### Excel o PDF no está disponible

El servidor no tiene instaladas las dependencias o extensiones requeridas. Comunícalo al administrador; CSV puede seguir disponible.

### No aparecen las gráficas

Actualiza la página y comprueba la conexión. Los indicadores y tablas siguen siendo utilizables sin las gráficas.

## 6. Buenas prácticas

- Aplica el menor rango necesario.
- No compartas exportaciones con personas no autorizadas.
- Elimina copias locales cuando dejen de ser necesarias.
- Verifica el encabezado y filtros incluidos antes de usar un archivo.
- Recuerda que el valor del inventario es referencial y utiliza el precio actual del producto.
