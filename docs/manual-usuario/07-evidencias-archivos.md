# Manual de usuario — Evidencias y archivos remotos

## 1. Acceso

Inicia sesión y abre **Evidencias** en el menú lateral. La opción aparece únicamente cuando tu cuenta tiene `evidencias.ver`.

Los botones dependen de permisos:

- **Cargar evidencia:** `evidencias.crear`.
- **Descargar:** `evidencias.ver`.
- **Eliminar:** `evidencias.eliminar`.
- **Archivos remotos:** `archivos.administrar`.

## 2. Consultar evidencias

En `/evidencias` puedes filtrar por:

- texto;
- estado activo o eliminado;
- movimiento;
- fecha inicial;
- fecha final;
- cantidad de filas.

La búsqueda considera nombre original, descripción, checksum, folio y usuario responsable.

También puedes abrir el historial de movimientos y pulsar **Evidencias** en el folio correspondiente.

## 3. Cargar una evidencia

1. Pulsa **Nueva evidencia**.
2. Selecciona el movimiento.
3. Selecciona un PDF, JPG, JPEG, PNG o WebP.
4. Escribe una descripción opcional.
5. Revisa el tamaño máximo mostrado.
6. Pulsa **Cargar evidencia**.
7. Espera el mensaje de confirmación.

No cierres la pestaña durante la transferencia.

### Errores posibles

- **Formato no permitido:** selecciona uno de los formatos indicados.
- **Contenido no coincide:** el archivo no es realmente del tipo de su extensión.
- **Archivo duplicado:** el mismo contenido ya está activo en ese movimiento.
- **Máximo alcanzado:** el movimiento ya tiene el límite de evidencias.
- **Almacenamiento no disponible:** informa al administrador y vuelve a intentar después.

## 4. Descargar

Pulsa **Descargar** en la fila. El navegador guardará el archivo usando su nombre original. La descarga requiere una sesión vigente.

SIGIMO puede rechazar la descarga cuando:

- el archivo ya fue retirado;
- falta en el servidor remoto;
- el tamaño no coincide;
- el checksum no coincide;
- el transporte no está disponible.

No ignores una advertencia de integridad; notifícala al administrador.

## 5. Eliminar una evidencia

1. Localiza la fila activa.
2. Pulsa **Eliminar**.
3. Lee la confirmación.
4. Confirma la operación.

La evidencia deja de estar disponible para descarga, pero su metadato permanece en el historial. La acción queda registrada con usuario y fecha.

No uses el administrador remoto para borrar un archivo asociado: el sistema lo bloquea.

## 6. Estado del almacenamiento

La tarjeta superior indica si el transporte está disponible. En modo local muestra `local`; con servidor cifrado puede mostrar `ftps`.

Estados:

- **Disponible:** se pueden transferir archivos.
- **No disponible:** no intentes varias cargas repetidas; informa al administrador.

## 7. Administrador de archivos remotos

Solo para usuarios con `archivos.administrar`.

Ruta:

```text
/archivos
```

### Navegar

- Pulsa un directorio para abrirlo.
- Usa **Subir** o la ruta padre para regresar.
- La ruta mostrada siempre es relativa a la raíz autorizada.

### Crear directorio

1. Abre el directorio padre.
2. Pulsa **Nuevo directorio**.
3. Escribe un nombre simple.
4. Confirma.

No uses `/`, `\`, nombres ocultos o rutas completas.

### Descargar archivo remoto

Pulsa **Descargar**. Esta opción está pensada para diagnóstico administrativo. El archivo debe respetar el límite de tamaño.

### Eliminar archivo huérfano

Solo elimina archivos que no estén relacionados con una evidencia activa. Si SIGIMO muestra un conflicto, abre el módulo de evidencias y usa el flujo normal.

### Eliminar directorio

Solo se eliminan directorios vacíos. La raíz y las áreas internas están protegidas.

## 8. Buenas prácticas

- Usa nombres descriptivos antes de cargar.
- No cargues información ajena al movimiento.
- Evita duplicados.
- No compartas enlaces internos de la aplicación.
- Cierra sesión en equipos compartidos.
- Reporta cualquier archivo que no reconozcas.
- No intentes cambiar la extensión de un ejecutable.
- Verifica el folio antes de confirmar.

## 9. Preguntas frecuentes

### ¿Puedo cargar Word o Excel?

No en la configuración inicial. Solo PDF e imágenes. El administrador puede cambiar la lista, pero debe evaluar seguridad y MIME.

### ¿Puedo reemplazar un archivo?

No. Retira la evidencia incorrecta y carga una nueva. Así se conserva el historial.

### ¿Un movimiento anulado puede tener evidencia?

Sí, mientras el movimiento exista. La evidencia puede documentar la anulación o el proceso original.

### ¿La eliminación borra el historial?

No. La fila queda como `ELIMINADA`.

### ¿Por qué veo `503`?

El almacenamiento local o remoto no está disponible. Es un problema técnico, no de validación.

### ¿Por qué no aparece un archivo oculto?

Las áreas internas y archivos que comienzan con punto no se muestran para evitar modificaciones accidentales.
