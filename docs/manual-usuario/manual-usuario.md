# Manual de usuario de SIGIMO 1.0.0

## 1. Acceso

Abre la dirección proporcionada por el administrador, por ejemplo:

```text
https://inventario.example.com/login
```

Introduce correo y contraseña. Si el acceso falla, SIGIMO muestra un mensaje genérico; verifica los datos y evita repetir intentos de forma continua para no activar el límite de seguridad.

## 2. Roles

### Administrador

Administra todos los módulos, usuarios, roles, permisos, archivos, informes y bitácora.

### Encargado de almacén

Administra catálogos, inventario, movimientos, evidencias e informes según permisos asignados.

### Operador

Consulta productos y existencias, registra movimientos autorizados y carga evidencias.

### Usuario de consulta

Accede en modo lectura a los módulos habilitados.

Las opciones visibles dependen de los permisos efectivos de la cuenta.

## 3. Navegación

La interfaz incluye:

- menú lateral;
- barra superior;
- migas de pan;
- perfil;
- mensajes de operación;
- tablas responsivas;
- filtros y paginación.

No uses el botón Atrás durante el envío de una operación. Espera a que desaparezca el indicador de carga.

## 4. Dashboard

El Dashboard muestra:

- productos activos;
- categorías;
- almacenes;
- usuarios y evidencias activas;
- valor referencial del inventario;
- productos agotados y con stock bajo;
- últimos movimientos;
- gráficas por fecha y almacén.

Selecciona fecha inicial y final para actualizar la serie de movimientos. Las existencias y su valor representan el estado actual.

## 5. Categorías

Ruta:

```text
Catálogos → Categorías
```

Operaciones:

1. buscar o filtrar;
2. crear desde el botón correspondiente;
3. editar desde la tabla;
4. desactivar cuando no tiene productos activos;
5. reactivar cuando sea necesario.

La desactivación no elimina el historial.

## 6. Productos

Ruta:

```text
Catálogos → Productos
```

Campos principales:

- SKU único;
- nombre y descripción;
- categoría;
- unidad;
- precio unitario;
- stock mínimo.

El catálogo no permite modificar la cantidad disponible. Las existencias cambian únicamente mediante movimientos.

## 7. Almacenes

Ruta:

```text
Catálogos → Almacenes
```

Registra código, nombre, ubicación y responsable. No puede desactivarse un almacén con existencias positivas.

## 8. Existencias

Ruta:

```text
Inventario → Existencias
```

Permite consultar:

- producto y SKU;
- categoría;
- almacén;
- cantidad;
- stock mínimo;
- estado;
- valor referencial.

Estados:

```text
Disponible     cantidad superior al stock mínimo
Stock bajo     cantidad positiva igual o inferior al mínimo
Agotado        cantidad igual a cero
```

## 9. Registrar entrada

Ruta:

```text
Movimientos → Nueva entrada
```

1. Selecciona almacén destino.
2. Agrega uno o varios productos.
3. Escribe cantidades positivas.
4. Indica motivo.
5. Agrega observaciones cuando correspondan.
6. Revisa la información.
7. Presiona Guardar una sola vez.

SIGIMO genera un folio `ENT-*` y aumenta las existencias dentro de una transacción.

## 10. Registrar salida

Ruta:

```text
Movimientos → Nueva salida
```

1. Selecciona almacén origen.
2. Revisa la disponibilidad mostrada.
3. Agrega productos y cantidades.
4. Escribe motivo y observaciones.
5. Confirma.

La operación se rechaza si una cantidad supera el stock. Ningún producto se descuenta parcialmente.

## 11. Registrar transferencia

Ruta:

```text
Movimientos → Nueva transferencia
```

1. Selecciona origen.
2. Selecciona un destino diferente.
3. Agrega productos y cantidades.
4. Confirma el motivo.
5. Guarda.

SIGIMO descuenta y aumenta ambos almacenes en una sola transacción.

## 12. Historial y anulación

Ruta:

```text
Movimientos → Historial
```

Puedes filtrar por folio, tipo, estado, almacén, producto, usuario y fecha.

Los movimientos confirmados no se editan ni se eliminan. Cuando existe un error, un usuario autorizado genera una anulación. SIGIMO crea un movimiento compensatorio y conserva ambos registros.

Antes de anular, verifica que exista stock suficiente para revertir la operación.

## 13. Kardex

Ruta:

```text
Inventario → Kardex
```

Selecciona producto y almacén. El Kardex muestra:

- fecha y folio;
- tipo;
- entrada o salida;
- cantidad;
- stock anterior;
- stock resultante;
- usuario;
- compensaciones.

## 14. Evidencias

Ruta:

```text
Evidencias
```

Archivos admitidos:

```text
PDF, JPEG, PNG y WebP
```

Procedimiento:

1. selecciona el movimiento;
2. elige el archivo;
3. agrega una descripción;
4. carga;
5. espera la confirmación.

SIGIMO valida extensión, contenido, tamaño y checksum. No cambies la extensión de un archivo para intentar cargar un formato no permitido.

La descarga se realiza mediante SIGIMO y no mediante una URL FTP pública.

## 15. Administrador de archivos

Ruta:

```text
Archivos
```

Disponible únicamente con permiso administrativo. Permite navegar la raíz autorizada, crear carpetas, descargar archivos y eliminar carpetas vacías o archivos huérfanos.

Los archivos asociados a evidencias activas deben retirarse desde el módulo Evidencias.

## 16. Informes

Ruta:

```text
Informes
```

Informes disponibles:

- catálogo de productos;
- inventario general y por almacén;
- existencias por categoría;
- stock bajo y agotados;
- entradas, salidas y transferencias;
- Kardex;
- valor del inventario;
- bitácora, cuando existe permiso.

Aplica filtros antes de exportar. Los formatos son:

```text
CSV
Excel
PDF
```

La exportación incluye todos los registros filtrados, no solo la página visible.

## 17. Usuarios, roles y permisos

### Usuarios

El Administrador puede crear, editar, activar y desactivar cuentas y asignar roles.

### Roles

Agrupan permisos. El rol Administrador está protegido y no puede desactivarse.

### Permisos

Controlan acciones específicas como:

```text
productos.editar
movimientos.crear
movimientos.anular
reportes.exportar
archivos.administrar
```

SIGIMO impide desactivar al último administrador activo.

## 18. Perfil y contraseña

Ruta:

```text
Perfil
```

Permite actualizar el nombre y solicitar un cambio de contraseña. Para cambiarla:

1. escribe la contraseña actual;
2. escribe y confirma la nueva;
3. abre el enlace enviado por correo;
4. confirma el cambio;
5. inicia sesión nuevamente.

## 19. Recuperar contraseña

En la pantalla de acceso selecciona **Olvidé mi contraseña**.

1. Introduce el correo.
2. SIGIMO siempre muestra una respuesta genérica.
3. Revisa la bandeja y correo no deseado.
4. Abre el enlace antes de que expire.
5. define una contraseña nueva.

Un enlace solo puede usarse una vez.

## 20. Preferencias

Permite elegir:

- tema claro, oscuro o automático;
- densidad de tablas;
- cantidad de filas por página;
- último almacén seleccionado.

Las preferencias se guardan en una cookie firmada. No contienen contraseña, roles ni permisos.

## 21. Bitácora

La bitácora registra eventos relevantes como:

- accesos y bloqueos;
- cambios de contraseña;
- cambios de usuarios, roles y permisos;
- operaciones de catálogo;
- movimientos;
- evidencias;
- exportaciones;
- accesos denegados.

Su consulta requiere permiso.

## 22. Mantenimiento

Durante una actualización puede aparecer:

```text
503 — Mantenimiento programado
```

No vuelvas a enviar formularios. Espera el periodo indicado y recarga la página. Si el mensaje persiste, contacta al responsable técnico.

## 23. Buenas prácticas

- No compartas tu cuenta.
- No reutilices contraseñas.
- Cierra sesión en equipos compartidos.
- Comprueba almacén, producto y cantidad antes de guardar.
- No modifiques inventario mediante SQL.
- Adjunta evidencias legibles.
- Reporta folio, fecha y Request ID cuando haya un error.

## 24. Mensajes frecuentes

| Mensaje | Acción |
|---|---|
| Sesión vencida | Inicia sesión nuevamente |
| Permiso insuficiente | Solicita revisión del rol |
| Token CSRF inválido | Recarga la página y repite |
| Stock insuficiente | Reduce cantidad o revisa almacén |
| Registro duplicado | Usa otro SKU, código o nombre |
| Archivo no permitido | Usa formato y tamaño admitidos |
| Límite de exportación | Aplica filtros más específicos |
| Servicio no disponible | Contacta al responsable técnico |
