# SIGIMO — Etapa 01: Análisis y diseño

**Proyecto:** Sistema Integral de Gestión de Inventario y Movimientos Operativos  
**Acrónimo:** SIGIMO  
**Versión del documento:** 1.0  
**Estado:** Línea base de análisis y diseño  
**Tipo de proyecto:** Aplicación web académica cliente-servidor  
**Idioma de la aplicación y documentación:** Español

---

## 1. Objetivo de la etapa

Definir una línea base verificable para construir SIGIMO de manera incremental, manteniendo consistencia entre necesidades, actores, reglas de negocio, casos de uso, datos, arquitectura, interfaces y fases de implementación.

Esta etapa no implementa todavía módulos PHP funcionales. Su resultado es la documentación que guiará las etapas 02 a 10.

### 1.1 Entregable

- Planteamiento del problema y justificación.
- Objetivos, alcance, limitaciones y supuestos.
- Requerimientos funcionales y no funcionales.
- Actores y matriz general de acceso.
- Historias de usuario con criterios de aceptación.
- Reglas de negocio.
- Catálogo y diagrama de casos de uso.
- Diagrama de clases de dominio.
- Modelo entidad-relación y diccionario preliminar de datos.
- Arquitectura cliente-servidor, MVC y N-Capas.
- Diagramas de secuencia de autenticación, entrada, salida y transferencia.
- Propuesta de interfaces, navegación y rutas.
- Matriz de trazabilidad.
- Estructura propuesta del repositorio.
- Orden de implementación y criterios de aceptación de la etapa.

---

## 2. Contexto del proyecto

SIGIMO será una aplicación web para administrar productos, categorías, almacenes, existencias, movimientos de inventario, usuarios, roles, permisos, evidencias digitales, bitácora e informes.

La solución se desarrollará con PHP 8.x nativo y Programación Orientada a Objetos; MySQL o MariaDB; PDO con consultas preparadas; una arquitectura MVC complementada con capas de negocio y acceso a datos; Bootstrap 5; JavaScript y Fetch API; Composer y PSR-4; PHPMailer; PhpSpreadsheet; Dompdf; FTP o FTPS; PHPUnit; Git, GitHub y GitHub Actions.

---

## 3. Planteamiento del problema

Las organizaciones que administran inventario en uno o varios almacenes suelen registrar productos, entradas, salidas y transferencias mediante hojas de cálculo, documentos aislados o sistemas sin controles suficientes. Esto provoca duplicidad de información, dificultad para conocer existencias reales, movimientos sin trazabilidad, errores de captura, salidas superiores al stock disponible y poca capacidad de auditoría.

También existe el riesgo de que distintos usuarios modifiquen información sin una autorización clara, que se eliminen registros históricos, que las contraseñas o credenciales se administren de forma insegura y que los comprobantes de cada operación queden dispersos.

SIGIMO debe resolver estas necesidades con una única aplicación web que controle los datos maestros, aplique permisos por rol, ejecute los movimientos de forma transaccional, impida existencias negativas, conserve el historial, permita anexar evidencias y genere información útil para la operación y la toma de decisiones.

---

## 4. Justificación

El sistema se justifica por las siguientes razones:

1. **Integridad operativa:** centraliza la modificación de existencias a través de movimientos autorizados.
2. **Trazabilidad:** registra folio, fecha, usuario, almacenes, productos, cantidades, evidencias y eventos de auditoría.
3. **Seguridad:** aplica autenticación, sesiones, permisos granulares, protección CSRF, consultas preparadas y tratamiento seguro de credenciales.
4. **Consistencia:** utiliza transacciones y bloqueos para evitar actualizaciones parciales o concurrencia incorrecta.
5. **Disponibilidad de información:** ofrece consultas, Kardex, indicadores e informes exportables.
6. **Mantenibilidad:** separa presentación, controladores, servicios, DAO y persistencia.
7. **Valor académico:** demuestra POO, MVC, N-Capas, DAO, enrutamiento, AJAX, sesiones, cookies, correo, FTP, pruebas, integración continua y despliegue.

---

## 5. Objetivos

### 5.1 Objetivo general

Desarrollar e implementar un sistema web seguro, responsivo y transaccional que permita administrar catálogos, existencias y movimientos de inventario en múltiples almacenes, con control de acceso por roles y permisos, trazabilidad, evidencias digitales, informes y publicación funcional en un servidor web.

### 5.2 Objetivos específicos

1. Centralizar los catálogos de productos, categorías y almacenes.
2. Administrar usuarios, roles y permisos mediante un esquema RBAC.
3. Autenticar usuarios y proteger las rutas privadas mediante sesiones y Middleware.
4. Consultar existencias por producto y almacén sin permitir modificaciones directas.
5. Registrar entradas, salidas y transferencias con transacciones de base de datos.
6. Impedir cantidades inválidas, transferencias al mismo almacén y existencias negativas.
7. Conservar un historial inmutable y aplicar anulaciones mediante movimientos compensatorios.
8. Gestionar evidencias digitales asociadas a los folios de movimiento.
9. Generar Dashboard, informes filtrables y exportaciones a Excel, PDF y CSV.
10. Implementar recuperación de contraseña por correo y preferencias no sensibles mediante cookies.
11. Verificar los componentes mediante pruebas automatizadas e integración continua.
12. Documentar la instalación, uso, seguridad, colaboración y despliegue del sistema.

---

## 6. Alcance

### 6.1 Incluido

- Aplicación web en español.
- Inicio y cierre de sesión.
- Gestión de perfil y cambio de contraseña.
- Recuperación de contraseña mediante correo electrónico.
- CRUD de usuarios, roles y permisos.
- Asignación de roles a usuarios y permisos a roles.
- CRUD de categorías, productos y almacenes.
- Búsqueda, filtros y paginación.
- Operaciones asíncronas con Fetch API y JSON.
- Existencias por producto y almacén.
- Entradas, salidas y transferencias.
- Validación de stock y transacciones atómicas.
- Anulación por movimiento compensatorio.
- Kardex e historial.
- Carga, listado, descarga y eliminación controlada de evidencias por FTP/FTPS.
- Cookies de preferencias no sensibles.
- Bitácora de operaciones relevantes.
- Dashboard con datos reales.
- Informes y exportaciones.
- Pruebas unitarias, de integración y funcionales documentadas.
- GitHub Actions, guía de colaboración y despliegue.

### 6.2 Fuera del alcance inicial

- Compras, proveedores, ventas, clientes, facturación electrónica o contabilidad.
- Aplicación móvil nativa.
- Lectores de código de barras o hardware especializado.
- Pronóstico automático de demanda.
- Integración con ERP externos.
- Gestión de lotes, series o fechas de caducidad.
- Operación sin conexión.
- Multimoneda o multidioma.
- Contabilidad de costos avanzada como PEPS, UEPS o promedio ponderado.

Estos elementos podrán considerarse como ampliaciones futuras sin modificar el núcleo definido en esta etapa.

### 6.3 Supuestos de diseño

1. Una organización administra uno o varios almacenes dentro de una misma instalación lógica de SIGIMO.
2. Un producto puede existir en varios almacenes.
3. Las cantidades pueden ser enteras o decimales según la unidad de medida; se propone `DECIMAL(14,3)`.
4. Los precios son referenciales y se propone `DECIMAL(14,2)`; la moneda será configurable en etapas posteriores.
5. Los usuarios pueden tener uno o varios roles.
6. Los permisos efectivos de un usuario son la unión de los permisos de sus roles activos.
7. Las credenciales SMTP y FTP/FTPS se suministrarán mediante variables de entorno.
8. Las decisiones aún no proporcionadas —logotipo, nombre de la organización, moneda, límites de archivos y proveedor de hosting— serán configurables y no quedarán incrustadas en el código.

---

## 7. Actores

| Actor | Tipo | Responsabilidad principal |
|---|---|---|
| Administrador | Humano | Administra todos los módulos, usuarios, roles, permisos, reportes y configuración. |
| Encargado de almacén | Humano | Gestiona catálogos, existencias, movimientos, evidencias e informes operativos. |
| Operador | Humano | Consulta productos y existencias, registra movimientos autorizados y adjunta evidencias. |
| Usuario de consulta | Humano | Consulta información autorizada sin modificar datos. |
| Servicio SMTP | Sistema externo | Envía enlaces de recuperación y notificaciones de seguridad. |
| Servidor FTP/FTPS | Sistema externo | Almacena y entrega evidencias digitales dentro de un directorio restringido. |
| GitHub Actions | Sistema externo técnico | Ejecuta verificaciones automáticas de sintaxis, dependencias y pruebas. |

### 7.1 Matriz general de acceso propuesta

La autorización definitiva se realizará por permisos granulares, no solo por nombre de rol.

| Módulo | Administrador | Encargado | Operador | Consulta |
|---|:---:|:---:|:---:|:---:|
| Dashboard | Total | Operativo | Restringido | Lectura |
| Productos, categorías y almacenes | CRUD | CRUD | Lectura | Lectura |
| Existencias | Lectura | Lectura | Lectura | Lectura |
| Entradas, salidas y transferencias | Total | Crear/anular | Crear según permiso | Sin modificación |
| Evidencias | Total | Administrar | Cargar/consultar | Consultar según permiso |
| Usuarios, roles y permisos | Total | No | No | No |
| Informes y exportaciones | Total | Total | Según permiso | Lectura/exportación según permiso |
| Bitácora | Total | Lectura restringida | No | No |
| Configuración | Total | No | No | No |

---

## 8. Requerimientos funcionales

### 8.1 Autenticación, sesión y perfil

| ID | Requerimiento funcional |
|---|---|
| RF-001 | El sistema deberá permitir iniciar sesión mediante correo electrónico y contraseña. |
| RF-002 | El sistema deberá validar contraseñas mediante `password_verify()` y almacenar únicamente hashes seguros. |
| RF-003 | El sistema deberá regenerar el identificador de sesión después de una autenticación correcta. |
| RF-004 | El sistema deberá cerrar la sesión por solicitud del usuario o por inactividad. |
| RF-005 | El sistema deberá proteger las rutas privadas mediante Middleware de autenticación. |
| RF-006 | El sistema deberá autorizar operaciones según permisos efectivos del usuario. |
| RF-007 | El usuario autenticado deberá consultar y actualizar los datos permitidos de su perfil. |
| RF-008 | El usuario autenticado deberá cambiar su contraseña validando la contraseña actual. |
| RF-009 | El sistema deberá limitar los intentos de inicio de sesión y registrar intentos relevantes. |
| RF-010 | El sistema deberá permitir solicitar recuperación de contraseña sin revelar si el correo existe. |
| RF-011 | El sistema deberá generar un token seguro, almacenar solo su hash, validar expiración y uso único. |
| RF-012 | El sistema deberá enviar el enlace de recuperación y la confirmación de cambio mediante SMTP. |

### 8.2 Usuarios, roles y permisos

| ID | Requerimiento funcional |
|---|---|
| RF-013 | El administrador deberá crear, consultar, editar, buscar, filtrar y desactivar usuarios. |
| RF-014 | El administrador deberá crear, consultar, editar, buscar, filtrar y desactivar roles. |
| RF-015 | El administrador deberá crear, consultar, editar, buscar, filtrar y desactivar permisos. |
| RF-016 | El administrador deberá asignar y retirar roles a usuarios. |
| RF-017 | El administrador deberá asignar y retirar permisos a roles. |
| RF-018 | El sistema deberá impedir eliminar o desactivar al último administrador activo. |
| RF-019 | El servidor deberá volver a validar los permisos en cada operación protegida. |

### 8.3 Catálogos

| ID | Requerimiento funcional |
|---|---|
| RF-020 | El sistema deberá administrar categorías mediante CRUD, búsqueda, filtro, paginación y baja lógica. |
| RF-021 | El sistema deberá administrar productos mediante CRUD, búsqueda, filtro, paginación y baja lógica. |
| RF-022 | El sistema deberá administrar almacenes mediante CRUD, búsqueda, filtro, paginación y baja lógica. |
| RF-023 | El sistema deberá impedir SKU duplicados y códigos de almacén duplicados. |
| RF-024 | Las operaciones de catálogos deberán ejecutarse mediante Fetch API sin recarga completa. |
| RF-025 | Los formularios deberán validarse tanto en el navegador como en el servidor. |
| RF-026 | Los registros vinculados al historial deberán desactivarse en lugar de eliminarse físicamente. |

### 8.4 Existencias

| ID | Requerimiento funcional |
|---|---|
| RF-027 | El sistema deberá consultar existencias por producto, almacén, categoría y estado. |
| RF-028 | El sistema deberá identificar productos agotados y productos bajo el stock mínimo. |
| RF-029 | El sistema deberá mostrar el valor referencial del inventario. |
| RF-030 | El sistema deberá mostrar Kardex e historial por producto y almacén. |
| RF-031 | El sistema deberá impedir la edición directa de existencias desde los catálogos. |

### 8.5 Movimientos operativos

| ID | Requerimiento funcional |
|---|---|
| RF-032 | El sistema deberá registrar entradas con almacén destino, uno o varios productos, cantidades positivas, motivo, usuario, fecha y folio. |
| RF-033 | El sistema deberá registrar salidas con almacén origen y validar stock suficiente antes de descontar. |
| RF-034 | El sistema deberá registrar transferencias entre almacenes diferentes. |
| RF-035 | Cada movimiento deberá procesarse dentro de una transacción de base de datos. |
| RF-036 | Si cualquier paso falla, el sistema deberá revertir por completo la operación. |
| RF-037 | El sistema deberá bloquear o actualizar atómicamente las existencias involucradas. |
| RF-038 | El sistema nunca deberá confirmar una operación que produzca existencias negativas. |
| RF-039 | Los movimientos confirmados no deberán editarse ni eliminarse físicamente. |
| RF-040 | La anulación deberá ejecutarse mediante un movimiento compensatorio enlazado al original. |
| RF-041 | El sistema deberá conservar folio, tipo, estado, usuario, fecha, almacenes, detalles y relación de compensación. |

### 8.6 Evidencias, FTP/FTPS y archivos

| ID | Requerimiento funcional |
|---|---|
| RF-042 | El usuario autorizado deberá adjuntar imágenes o PDF a un movimiento. |
| RF-043 | El sistema deberá listar, descargar y eliminar evidencias según permisos y reglas de integridad. |
| RF-044 | Las evidencias deberán organizarse en directorios asociados con el folio del movimiento. |
| RF-045 | El sistema deberá registrar metadatos de cada evidencia en la base de datos. |
| RF-046 | El servicio deberá restringir la navegación al directorio remoto autorizado. |
| RF-047 | El sistema deberá validar nombre, extensión, MIME y tamaño, y rechazar archivos ejecutables. |
| RF-048 | El sistema deberá manejar fallos de transferencia evitando registros huérfanos o archivos sin referencia. |

### 8.7 Cookies y preferencias

| ID | Requerimiento funcional |
|---|---|
| RF-049 | El sistema deberá crear, leer, actualizar, caducar, eliminar y verificar cookies mediante `CookieHelper`. |
| RF-050 | Las cookies deberán utilizarse únicamente para preferencias no sensibles. |
| RF-051 | El usuario podrá conservar tema, tamaño de página, preferencias de vista y último almacén seleccionado. |

### 8.8 Dashboard, informes y exportaciones

| ID | Requerimiento funcional |
|---|---|
| RF-052 | El Dashboard deberá obtener de la base de datos sus indicadores, últimos movimientos y gráficas. |
| RF-053 | El sistema deberá mostrar informes de catálogos, inventario, stock bajo, agotados, movimientos, Kardex, valoración y bitácora. |
| RF-054 | Los informes deberán filtrarse por fecha, producto, categoría, almacén, tipo y usuario cuando aplique. |
| RF-055 | El sistema deberá exportar los resultados filtrados a Excel, PDF y CSV. |
| RF-056 | Las exportaciones deberán incluir encabezados, fecha de generación y totales cuando correspondan. |
| RF-057 | El sistema deberá neutralizar valores que puedan provocar inyección de fórmulas en Excel o CSV. |

### 8.9 API, navegación, errores y auditoría

| ID | Requerimiento funcional |
|---|---|
| RF-058 | El Router deberá soportar GET, POST, PUT y DELETE para páginas y endpoints JSON. |
| RF-059 | Las respuestas JSON deberán utilizar la estructura `success`, `message`, `data` y `errors`. |
| RF-060 | El sistema deberá utilizar códigos HTTP adecuados a cada resultado. |
| RF-061 | Las solicitudes que modifiquen información deberán validar un token CSRF. |
| RF-062 | La interfaz deberá mostrar indicadores de carga, confirmaciones y mensajes de error comprensibles. |
| RF-063 | El sistema deberá proporcionar páginas 403, 404 y 500. |
| RF-064 | El sistema deberá registrar en bitácora los eventos de seguridad y las operaciones críticas. |

---

## 9. Requerimientos no funcionales

| ID | Categoría | Requerimiento no funcional |
|---|---|---|
| RNF-001 | Tecnología | El backend deberá utilizar PHP 8.x nativo y POO, sin Laravel ni Symfony. |
| RNF-002 | Arquitectura | La aplicación deberá seguir MVC y N-Capas con responsabilidades separadas. |
| RNF-003 | Datos | El acceso a MySQL/MariaDB deberá realizarse con PDO y consultas preparadas. |
| RNF-004 | Datos | Las tablas transaccionales deberán utilizar InnoDB y relaciones referenciales. |
| RNF-005 | Código | Las clases deberán cargarse con Composer y PSR-4. |
| RNF-006 | Seguridad | Las contraseñas, tokens y credenciales no deberán almacenarse en texto plano. |
| RNF-007 | Seguridad | Los datos enviados a HTML deberán escaparse según su contexto para reducir XSS. |
| RNF-008 | Seguridad | Las rutas y operaciones deberán validar autenticación, permiso, CSRF y parámetros en el servidor. |
| RNF-009 | Seguridad | En producción se utilizará HTTPS, cookies seguras y errores públicos genéricos. |
| RNF-010 | Interfaz | La interfaz deberá ser responsiva y utilizable en escritorio, tableta y móvil mediante Bootstrap 5. |
| RNF-011 | Usabilidad | Los formularios deberán mostrar errores por campo y conservar datos válidos después de una validación fallida. |
| RNF-012 | Rendimiento | Las listas deberán estar paginadas; no se cargarán catálogos o historiales completos sin límite. |
| RNF-013 | Rendimiento | Las columnas usadas en búsquedas, relaciones y filtros frecuentes deberán contar con índices adecuados. |
| RNF-014 | Concurrencia | Los movimientos deberán mantener consistencia ante solicitudes simultáneas mediante transacciones y bloqueos. |
| RNF-015 | Auditoría | Los eventos críticos deberán registrar usuario, fecha, acción, entidad, resultado y contexto técnico pertinente. |
| RNF-016 | Mantenibilidad | Los controladores no deberán contener SQL ni reglas operativas complejas. |
| RNF-017 | Pruebas | Los servicios y reglas críticas deberán ser verificables mediante PHPUnit. |
| RNF-018 | Configuración | Las credenciales y valores por entorno deberán gestionarse mediante `.env` y `.env.example`. |
| RNF-019 | Calidad | GitHub Actions deberá impedir la integración cuando falle una verificación obligatoria. |
| RNF-020 | Portabilidad | El proyecto deberá ejecutarse en XAMPP local y en un servidor Apache/PHP/MySQL compatible. |
| RNF-021 | Compatibilidad | La aplicación deberá funcionar en versiones actuales de Chrome, Edge y Firefox. |
| RNF-022 | Accesibilidad | Formularios, botones y tablas deberán usar etiquetas, foco visible y textos comprensibles. |
| RNF-023 | Idioma | La interfaz, mensajes y documentación deberán estar en español. |
| RNF-024 | Recuperación | La instalación deberá documentar respaldos de base de datos y evidencias antes de producción. |

---

## 10. Historias de usuario y criterios de aceptación

### HU-001 — Inicio de sesión

**Como** usuario registrado, **quiero** iniciar sesión con mi correo y contraseña **para** acceder a las funciones autorizadas.

**Criterios de aceptación**

- Dado un usuario activo y credenciales válidas, cuando envía el formulario, entonces se regenera la sesión y se muestra el Dashboard autorizado.
- Dadas credenciales inválidas, el sistema muestra un mensaje genérico y no revela qué campo es incorrecto.
- Dado un usuario inactivo, el sistema no permite el acceso.
- Cada intento relevante se registra para fines de seguridad.

**Relacionado con:** RF-001 a RF-009.

### HU-002 — Administración de usuarios

**Como** administrador, **quiero** gestionar usuarios **para** controlar quién puede utilizar el sistema.

**Criterios de aceptación**

- El correo debe ser único.
- La contraseña inicial se almacena con hash.
- Se pueden asignar uno o varios roles.
- Un usuario relacionado con historial se desactiva y no se elimina físicamente.
- No se puede desactivar al último administrador activo.

**Relacionado con:** RF-013, RF-016 y RF-018.

### HU-003 — Administración de roles y permisos

**Como** administrador, **quiero** asociar permisos a roles **para** aplicar acceso granular.

**Criterios de aceptación**

- Cada clave de permiso es única.
- Los cambios de asignación se reflejan en nuevas solicitudes autenticadas.
- El servidor rechaza una acción aunque el usuario intente invocar directamente el endpoint.

**Relacionado con:** RF-014 a RF-019.

### HU-004 — Gestión de categorías

**Como** encargado de almacén, **quiero** administrar categorías **para** clasificar los productos.

**Criterios de aceptación**

- El listado admite búsqueda, filtro, paginación y estado.
- Las operaciones se realizan mediante Fetch API.
- Una categoría usada por productos no se elimina físicamente.

**Relacionado con:** RF-020, RF-024 a RF-026.

### HU-005 — Gestión de productos

**Como** encargado de almacén, **quiero** administrar productos **para** mantener el catálogo operativo.

**Criterios de aceptación**

- El SKU es obligatorio y único.
- Precio y stock mínimo no aceptan valores negativos.
- La existencia no se edita en el formulario del producto.
- Los productos con historial se desactivan en lugar de eliminarse.

**Relacionado con:** RF-021, RF-023 a RF-026 y RF-031.

### HU-006 — Gestión de almacenes

**Como** encargado de almacén, **quiero** administrar almacenes **para** identificar dónde se localiza el inventario.

**Criterios de aceptación**

- El código de almacén es único.
- Se puede asignar un responsable activo.
- Un almacén con movimientos o existencias no se elimina físicamente.

**Relacionado con:** RF-022 a RF-026.

### HU-007 — Consulta de existencias

**Como** usuario autorizado, **quiero** consultar existencias **para** conocer la disponibilidad por producto y almacén.

**Criterios de aceptación**

- La lista puede filtrarse por producto, almacén, categoría, agotado y stock bajo.
- Se muestra la cantidad actual y el stock mínimo del producto.
- La vista no ofrece edición directa de cantidad.

**Relacionado con:** RF-027 a RF-031.

### HU-008 — Registro de entrada

**Como** operador autorizado, **quiero** registrar una entrada **para** incrementar existencias de forma controlada.

**Criterios de aceptación**

- Se selecciona un almacén destino y al menos un producto.
- Todas las cantidades son mayores que cero.
- La cabecera, detalles y existencias se confirman en una misma transacción.
- Se genera un folio único y se registra el usuario responsable.
- Ante un fallo, no queda ninguna actualización parcial.

**Relacionado con:** RF-032, RF-035 a RF-038 y RF-041.

### HU-009 — Registro de salida

**Como** operador autorizado, **quiero** registrar una salida **para** descontar inventario disponible.

**Criterios de aceptación**

- Se selecciona un almacén origen y al menos un producto.
- Cada cantidad es positiva y no supera el stock bloqueado disponible.
- Nunca se confirma una existencia negativa.
- Ante concurrencia, una segunda solicitud utiliza la cantidad actualizada antes de confirmar.

**Relacionado con:** RF-033 y RF-035 a RF-041.

### HU-010 — Transferencia entre almacenes

**Como** encargado de almacén, **quiero** transferir productos **para** redistribuir inventario.

**Criterios de aceptación**

- Origen y destino son obligatorios y diferentes.
- El stock del origen se valida bajo bloqueo.
- El descuento del origen y el incremento del destino forman una sola transacción.
- El movimiento conserva ambos almacenes y un único folio.

**Relacionado con:** RF-034 a RF-041.

### HU-011 — Anulación de movimiento

**Como** usuario con permiso de anulación, **quiero** revertir un movimiento incorrecto **para** corregir el inventario sin destruir el historial.

**Criterios de aceptación**

- El original no se edita ni se elimina.
- Se valida que el movimiento no haya sido anulado previamente.
- Se crea un movimiento compensatorio y se enlaza con el original.
- La compensación vuelve a validar las existencias necesarias.
- La acción queda registrada en bitácora.

**Relacionado con:** RF-039, RF-040, RF-041 y RF-064.

### HU-012 — Evidencias de movimiento

**Como** operador autorizado, **quiero** adjuntar comprobantes **para** respaldar una operación.

**Criterios de aceptación**

- Solo se aceptan extensiones, MIME y tamaños autorizados.
- El nombre remoto se genera de forma segura y no utiliza directamente el nombre enviado por el usuario.
- El archivo queda dentro del directorio del folio.
- La base de datos registra sus metadatos.
- Si falla la transferencia o el registro, se aplica la compensación técnica definida para no dejar inconsistencias.

**Relacionado con:** RF-042 a RF-048.

### HU-013 — Recuperación de contraseña

**Como** usuario que olvidó su contraseña, **quiero** recibir un enlace temporal **para** establecer una nueva contraseña.

**Criterios de aceptación**

- La respuesta inicial es igual exista o no el correo.
- El token enviado es aleatorio; solo su hash se almacena.
- El token expira, es de un solo uso y queda invalidado al cambiar la contraseña.
- Se envía una notificación después del cambio.

**Relacionado con:** RF-010 a RF-012.

### HU-014 — Preferencias mediante cookies

**Como** usuario, **quiero** conservar preferencias de visualización **para** mantener una experiencia consistente.

**Criterios de aceptación**

- Se pueden crear, leer, actualizar y eliminar preferencias.
- No se almacenan contraseñas, permisos, tokens de sesión ni credenciales.
- Los atributos `Secure`, `HttpOnly` y `SameSite` se configuran según cada cookie y entorno.

**Relacionado con:** RF-049 a RF-051.

### HU-015 — Dashboard

**Como** usuario autorizado, **quiero** consultar indicadores **para** identificar rápidamente la situación del inventario.

**Criterios de aceptación**

- Los indicadores proceden de consultas reales.
- Los datos respetan el alcance de permisos del usuario.
- Se muestran productos activos, almacenes, categorías, valor, stock bajo, agotados y últimos movimientos.

**Relacionado con:** RF-052.

### HU-016 — Informes y exportaciones

**Como** encargado o administrador, **quiero** filtrar y exportar informes **para** analizar y compartir resultados.

**Criterios de aceptación**

- La exportación usa los mismos filtros visibles en pantalla.
- Excel, PDF y CSV contienen encabezado y fecha de generación.
- Los datos potencialmente interpretables como fórmulas se neutralizan.
- El servidor valida el permiso `reportes.exportar`.

**Relacionado con:** RF-053 a RF-057.

### HU-017 — Consulta de bitácora

**Como** administrador, **quiero** revisar eventos críticos **para** auditar el uso del sistema.

**Criterios de aceptación**

- Se puede filtrar por fecha, usuario, módulo, acción y resultado.
- La bitácora no expone contraseñas, tokens completos ni credenciales.
- Los registros no pueden ser modificados desde la interfaz ordinaria.

**Relacionado con:** RF-064.

### HU-018 — Navegación y respuestas de la aplicación

**Como** usuario, **quiero** recibir respuestas claras **para** saber si cada operación fue exitosa o requiere corrección.

**Criterios de aceptación**

- Los endpoints JSON mantienen una estructura común.
- Los formularios muestran errores por campo cuando corresponde.
- Las respuestas usan códigos HTTP coherentes.
- Existen pantallas controladas para 403, 404 y 500.

**Relacionado con:** RF-058 a RF-063.

---

## 11. Reglas de negocio

| ID | Regla de negocio |
|---|---|
| RN-001 | El correo de cada usuario debe ser único, normalizado y válido. |
| RN-002 | Un usuario inactivo no puede iniciar sesión ni ejecutar operaciones. |
| RN-003 | Un usuario puede tener varios roles y un rol puede pertenecer a varios usuarios. |
| RN-004 | Los permisos efectivos son la unión de permisos activos asignados a roles activos del usuario. |
| RN-005 | Ningún control visual sustituye la validación de permisos en el servidor. |
| RN-006 | Siempre debe existir al menos un usuario administrador activo. |
| RN-007 | El SKU del producto es obligatorio y único. |
| RN-008 | El código del almacén es obligatorio y único. |
| RN-009 | Precio unitario y stock mínimo no pueden ser negativos. |
| RN-010 | Una combinación producto-almacén puede tener una sola fila de existencia. |
| RN-011 | La cantidad de una existencia nunca puede ser negativa. |
| RN-012 | Las existencias solo cambian mediante movimientos confirmados o sus compensaciones. |
| RN-013 | Todo movimiento debe contener al menos un detalle de producto. |
| RN-014 | Cada cantidad de detalle debe ser mayor que cero. |
| RN-015 | Un producto no debe repetirse dentro del mismo movimiento; si se captura más de una vez se consolida antes de confirmar. |
| RN-016 | Una entrada requiere almacén destino y no requiere almacén origen. |
| RN-017 | Una salida requiere almacén origen y no requiere almacén destino. |
| RN-018 | Una transferencia requiere almacén origen y destino diferentes. |
| RN-019 | Una salida no puede superar la existencia disponible bloqueada del almacén origen. |
| RN-020 | Una transferencia no puede superar la existencia disponible bloqueada del origen. |
| RN-021 | La cabecera, detalles y actualizaciones de existencia constituyen una operación atómica. |
| RN-022 | Los registros de existencia involucrados se bloquean o actualizan atómicamente antes de validar y confirmar. |
| RN-023 | Para reducir interbloqueos, los bloqueos de productos se adquirirán en un orden determinista. |
| RN-024 | El folio de movimiento debe ser único y generarse en el servidor. |
| RN-025 | Un movimiento confirmado es inmutable desde la interfaz de negocio. |
| RN-026 | Un movimiento confirmado no se elimina físicamente. |
| RN-027 | Una anulación genera un movimiento compensatorio; nunca reescribe los detalles del original. |
| RN-028 | Un movimiento no puede anularse más de una vez. |
| RN-029 | La compensación debe cumplir las mismas reglas de stock, autorización y transacción que un movimiento ordinario. |
| RN-030 | Los registros maestros utilizados por movimientos se desactivan en lugar de eliminarse. |
| RN-031 | Las contraseñas se almacenan con `password_hash()` y nunca se registran en bitácora. |
| RN-032 | El token de recuperación se almacena en forma de hash, expira y es de un solo uso. |
| RN-033 | La recuperación de contraseña responde de forma genérica para evitar enumeración de usuarios. |
| RN-034 | Después de múltiples intentos fallidos se aplica limitación temporal por cuenta y contexto técnico. |
| RN-035 | Las cookies de preferencias no contienen datos sensibles ni conceden permisos. |
| RN-036 | Las evidencias solo aceptan tipos autorizados y un límite configurable; se propone inicialmente 10 MB por archivo. |
| RN-037 | Los nombres remotos se generan en el servidor y se evita cualquier secuencia de navegación como `../`. |
| RN-038 | Ninguna operación FTP puede salir del directorio raíz permitido. |
| RN-039 | Una evidencia se asocia con un movimiento existente y con el usuario que la cargó. |
| RN-040 | La eliminación de una evidencia requiere permiso y conserva un evento de auditoría. |
| RN-041 | Las exportaciones deben respetar exactamente los filtros autorizados de la consulta. |
| RN-042 | Los valores que comiencen con `=`, `+`, `-` o `@` deben neutralizarse en CSV/Excel cuando procedan de texto no confiable. |
| RN-043 | La bitácora conserva información necesaria para auditoría, pero excluye secretos y datos de autenticación. |
| RN-044 | Toda solicitud que modifica estado debe usar un método HTTP apropiado y validar CSRF. |
| RN-045 | Las respuestas públicas de error no muestran SQL, trazas, rutas internas ni credenciales. |

---

## 12. Catálogo de casos de uso

| ID | Caso de uso | Actor principal | Resultado esperado |
|---|---|---|---|
| CU-001 | Iniciar sesión | Todos los usuarios humanos | Sesión autenticada y permisos cargados. |
| CU-002 | Cerrar sesión | Usuario autenticado | Sesión invalidada. |
| CU-003 | Gestionar perfil y contraseña | Usuario autenticado | Perfil o contraseña actualizados de forma segura. |
| CU-004 | Recuperar contraseña | Usuario no autenticado / SMTP | Contraseña restablecida con token válido. |
| CU-005 | Gestionar usuarios | Administrador | Usuarios creados, actualizados o desactivados. |
| CU-006 | Gestionar roles | Administrador | Roles administrados. |
| CU-007 | Gestionar permisos | Administrador | Permisos y asociaciones administrados. |
| CU-008 | Gestionar categorías | Administrador / Encargado | Categorías disponibles para productos. |
| CU-009 | Gestionar productos | Administrador / Encargado | Productos administrados sin editar stock. |
| CU-010 | Gestionar almacenes | Administrador / Encargado | Almacenes administrados. |
| CU-011 | Consultar existencias | Usuarios autorizados | Existencias filtradas y paginadas. |
| CU-012 | Registrar entrada | Administrador / Encargado / Operador autorizado | Existencia incrementada en una transacción. |
| CU-013 | Registrar salida | Administrador / Encargado / Operador autorizado | Existencia descontada sin quedar negativa. |
| CU-014 | Registrar transferencia | Administrador / Encargado / Operador autorizado | Existencia transferida atómicamente. |
| CU-015 | Anular movimiento | Usuario con permiso | Movimiento compensatorio confirmado. |
| CU-016 | Consultar Kardex | Usuario autorizado | Historial por producto y almacén. |
| CU-017 | Gestionar evidencias | Usuario autorizado / FTP | Evidencia validada y asociada al movimiento. |
| CU-018 | Gestionar preferencias | Usuario | Cookies no sensibles actualizadas. |
| CU-019 | Consultar Dashboard | Usuario autorizado | Indicadores reales visibles según permiso. |
| CU-020 | Generar y exportar informes | Usuario autorizado | Informe filtrado en pantalla o archivo. |
| CU-021 | Consultar bitácora | Administrador | Eventos filtrados para auditoría. |

### 12.1 Diagrama de casos de uso — PlantUML

```plantuml
@startuml
left to right direction
skinparam packageStyle rectangle

actor Administrador as Admin
actor "Encargado de almacén" as Encargado
actor Operador
actor "Usuario de consulta" as Consulta
actor "Servicio SMTP" as SMTP
actor "Servidor FTP/FTPS" as FTP

rectangle SIGIMO {
  usecase "CU-001\nIniciar sesión" as UC01
  usecase "CU-002\nCerrar sesión" as UC02
  usecase "CU-003\nGestionar perfil y contraseña" as UC03
  usecase "CU-004\nRecuperar contraseña" as UC04

  usecase "CU-005\nGestionar usuarios" as UC05
  usecase "CU-006\nGestionar roles" as UC06
  usecase "CU-007\nGestionar permisos" as UC07

  usecase "CU-008\nGestionar categorías" as UC08
  usecase "CU-009\nGestionar productos" as UC09
  usecase "CU-010\nGestionar almacenes" as UC10
  usecase "CU-011\nConsultar existencias" as UC11

  usecase "CU-012\nRegistrar entrada" as UC12
  usecase "CU-013\nRegistrar salida" as UC13
  usecase "CU-014\nRegistrar transferencia" as UC14
  usecase "CU-015\nAnular movimiento" as UC15
  usecase "CU-016\nConsultar Kardex" as UC16

  usecase "CU-017\nGestionar evidencias" as UC17
  usecase "CU-018\nGestionar preferencias" as UC18
  usecase "CU-019\nConsultar Dashboard" as UC19
  usecase "CU-020\nGenerar y exportar informes" as UC20
  usecase "CU-021\nConsultar bitácora" as UC21
}

Admin --> UC01
Encargado --> UC01
Operador --> UC01
Consulta --> UC01

Admin --> UC02
Encargado --> UC02
Operador --> UC02
Consulta --> UC02

Admin --> UC03
Encargado --> UC03
Operador --> UC03
Consulta --> UC03

Admin --> UC04
Encargado --> UC04
Operador --> UC04
Consulta --> UC04
SMTP --> UC04

Admin --> UC05
Admin --> UC06
Admin --> UC07
Admin --> UC08
Admin --> UC09
Admin --> UC10
Admin --> UC11
Admin --> UC12
Admin --> UC13
Admin --> UC14
Admin --> UC15
Admin --> UC16
Admin --> UC17
Admin --> UC18
Admin --> UC19
Admin --> UC20
Admin --> UC21

Encargado --> UC08
Encargado --> UC09
Encargado --> UC10
Encargado --> UC11
Encargado --> UC12
Encargado --> UC13
Encargado --> UC14
Encargado --> UC15
Encargado --> UC16
Encargado --> UC17
Encargado --> UC18
Encargado --> UC19
Encargado --> UC20

Operador --> UC11
Operador --> UC12
Operador --> UC13
Operador --> UC14
Operador --> UC16
Operador --> UC17
Operador --> UC18
Operador --> UC19

Consulta --> UC11
Consulta --> UC16
Consulta --> UC18
Consulta --> UC19
Consulta --> UC20

FTP --> UC17

UC12 .> UC01 : <<include>>
UC13 .> UC01 : <<include>>
UC14 .> UC01 : <<include>>
UC15 .> UC01 : <<include>>
UC17 .> UC01 : <<include>>
UC20 .> UC01 : <<include>>
@enduml
```

### 12.2 Interpretación

- Los cuatro roles humanos deben autenticarse.
- El rol no concede acceso por sí mismo; cada caso protegido verifica un permiso específico.
- SMTP y FTP/FTPS son actores secundarios porque participan en procesos iniciados por usuarios.
- Los casos de movimientos incluyen autenticación, autorización, validación, transacción y bitácora aunque estas funciones no se muestran como casos separados para evitar saturar el diagrama.

---

## 13. Diagrama de clases de dominio

```mermaid
classDiagram
  class Usuario {
    +int id
    +string nombre
    +string email
    -string passwordHash
    +bool activo
    +datetime ultimoAcceso
  }

  class Rol {
    +int id
    +string nombre
    +string descripcion
    +bool activo
  }

  class Permiso {
    +int id
    +string clave
    +string descripcion
    +bool activo
  }

  class Categoria {
    +int id
    +string nombre
    +string descripcion
    +bool activo
  }

  class Producto {
    +int id
    +string sku
    +string nombre
    +string descripcion
    +string unidadMedida
    +decimal precioUnitario
    +decimal stockMinimo
    +bool activo
  }

  class Almacen {
    +int id
    +string codigo
    +string nombre
    +string ubicacion
    +bool activo
  }

  class Existencia {
    +int id
    +decimal cantidad
    +datetime actualizadoEn
  }

  class Movimiento {
    +int id
    +string folio
    +TipoMovimiento tipo
    +EstadoMovimiento estado
    +string motivo
    +string observaciones
    +datetime fechaMovimiento
    +confirmar()
    +anular()
  }

  class DetalleMovimiento {
    +int id
    +decimal cantidad
  }

  class Evidencia {
    +int id
    +string nombreOriginal
    +string nombreRemoto
    +string rutaRemota
    +string mime
    +int tamanoBytes
    +datetime creadoEn
  }

  class RecuperacionPassword {
    +int id
    -string tokenHash
    +datetime expiraEn
    +datetime usadoEn
    +estaVigente()
  }

  class Bitacora {
    +int id
    +string modulo
    +string accion
    +string entidad
    +int entidadId
    +string resultado
    +datetime creadoEn
  }

  Usuario "0..*" -- "0..*" Rol : usuario_rol
  Rol "0..*" -- "0..*" Permiso : rol_permiso
  Categoria "1" --> "0..*" Producto : clasifica
  Usuario "0..1" <-- "0..*" Almacen : responsable
  Producto "1" --> "0..*" Existencia
  Almacen "1" --> "0..*" Existencia
  Usuario "1" --> "0..*" Movimiento : registra
  Almacen "0..1" <-- "0..*" Movimiento : origen
  Almacen "0..1" <-- "0..*" Movimiento : destino
  Movimiento "1" *-- "1..*" DetalleMovimiento
  Producto "1" --> "0..*" DetalleMovimiento
  Movimiento "0..1" --> "0..1" Movimiento : compensa
  Movimiento "1" --> "0..*" Evidencia
  Usuario "1" --> "0..*" Evidencia : carga
  Usuario "1" --> "0..*" RecuperacionPassword
  Usuario "0..1" --> "0..*" Bitacora
```

### 13.1 Responsabilidades del dominio

- **Usuario, Rol y Permiso:** representan el modelo RBAC.
- **Producto, Categoría y Almacén:** forman los catálogos principales.
- **Existencia:** representa la cantidad actual de un producto dentro de un almacén; su identidad lógica es la combinación producto-almacén.
- **Movimiento y DetalleMovimiento:** conforman la unidad transaccional de entrada, salida o transferencia.
- **Evidencia:** conserva la referencia y metadatos del archivo remoto.
- **RecuperacionPassword:** controla token, vigencia y uso.
- **Bitacora:** registra eventos de auditoría sin almacenar secretos.

---

## 14. Modelo entidad-relación

```mermaid
erDiagram
  USUARIOS {
    bigint id PK
    varchar nombre
    varchar email UK
    varchar password_hash
    boolean activo
    datetime ultimo_acceso
    datetime creado_en
    datetime actualizado_en
  }

  ROLES {
    bigint id PK
    varchar nombre UK
    varchar descripcion
    boolean activo
    datetime creado_en
    datetime actualizado_en
  }

  PERMISOS {
    bigint id PK
    varchar clave UK
    varchar descripcion
    boolean activo
    datetime creado_en
    datetime actualizado_en
  }

  USUARIO_ROL {
    bigint usuario_id PK, FK
    bigint rol_id PK, FK
    datetime asignado_en
  }

  ROL_PERMISO {
    bigint rol_id PK, FK
    bigint permiso_id PK, FK
    datetime asignado_en
  }

  CATEGORIAS {
    bigint id PK
    varchar nombre UK
    varchar descripcion
    boolean activo
    datetime creado_en
    datetime actualizado_en
  }

  PRODUCTOS {
    bigint id PK
    varchar sku UK
    varchar nombre
    text descripcion
    bigint categoria_id FK
    varchar unidad_medida
    decimal precio_unitario
    decimal stock_minimo
    boolean activo
    datetime creado_en
    datetime actualizado_en
  }

  ALMACENES {
    bigint id PK
    varchar codigo UK
    varchar nombre
    varchar ubicacion
    bigint responsable_usuario_id FK
    boolean activo
    datetime creado_en
    datetime actualizado_en
  }

  EXISTENCIAS {
    bigint id PK
    bigint producto_id FK
    bigint almacen_id FK
    decimal cantidad
    datetime actualizado_en
  }

  MOVIMIENTOS {
    bigint id PK
    varchar folio UK
    varchar tipo
    varchar estado
    bigint almacen_origen_id FK
    bigint almacen_destino_id FK
    bigint usuario_id FK
    bigint movimiento_referencia_id FK
    varchar motivo
    text observaciones
    datetime fecha_movimiento
    datetime creado_en
  }

  DETALLE_MOVIMIENTOS {
    bigint id PK
    bigint movimiento_id FK
    bigint producto_id FK
    decimal cantidad
  }

  EVIDENCIAS {
    bigint id PK
    bigint movimiento_id FK
    bigint usuario_id FK
    varchar nombre_original
    varchar nombre_remoto
    varchar ruta_remota
    varchar tipo_mime
    bigint tamano_bytes
    datetime creado_en
  }

  RECUPERACIONES_PASSWORD {
    bigint id PK
    bigint usuario_id FK
    varchar token_hash UK
    datetime expira_en
    datetime usado_en
    datetime creado_en
  }

  INTENTOS_LOGIN {
    bigint id PK
    varchar email_normalizado
    varchar ip_hash
    boolean exitoso
    datetime intentado_en
  }

  BITACORA {
    bigint id PK
    bigint usuario_id FK
    varchar modulo
    varchar accion
    varchar entidad
    bigint entidad_id
    varchar resultado
    varchar ip
    varchar user_agent
    json detalles
    datetime creado_en
  }

  USUARIOS ||--o{ USUARIO_ROL : posee
  ROLES ||--o{ USUARIO_ROL : asignado
  ROLES ||--o{ ROL_PERMISO : contiene
  PERMISOS ||--o{ ROL_PERMISO : concede

  CATEGORIAS ||--o{ PRODUCTOS : clasifica
  USUARIOS o|--o{ ALMACENES : responsable
  PRODUCTOS ||--o{ EXISTENCIAS : mantiene
  ALMACENES ||--o{ EXISTENCIAS : contiene

  USUARIOS ||--o{ MOVIMIENTOS : registra
  ALMACENES o|--o{ MOVIMIENTOS : origen
  ALMACENES o|--o{ MOVIMIENTOS : destino
  MOVIMIENTOS o|--o| MOVIMIENTOS : referencia
  MOVIMIENTOS ||--|{ DETALLE_MOVIMIENTOS : incluye
  PRODUCTOS ||--o{ DETALLE_MOVIMIENTOS : participa

  MOVIMIENTOS ||--o{ EVIDENCIAS : respalda
  USUARIOS ||--o{ EVIDENCIAS : carga
  USUARIOS ||--o{ RECUPERACIONES_PASSWORD : solicita
  USUARIOS o|--o{ BITACORA : ejecuta
```

### 14.1 Restricciones principales propuestas

- `UNIQUE (usuarios.email)`.
- `UNIQUE (roles.nombre)`.
- `UNIQUE (permisos.clave)`.
- PK compuesta en `usuario_rol (usuario_id, rol_id)`.
- PK compuesta en `rol_permiso (rol_id, permiso_id)`.
- `UNIQUE (categorias.nombre)`.
- `UNIQUE (productos.sku)`.
- `UNIQUE (almacenes.codigo)`.
- `UNIQUE (existencias.producto_id, existencias.almacen_id)`.
- `UNIQUE (movimientos.folio)`.
- `UNIQUE (detalle_movimientos.movimiento_id, detalle_movimientos.producto_id)`.
- `UNIQUE (recuperaciones_password.token_hash)`.
- `CHECK (productos.precio_unitario >= 0)`.
- `CHECK (productos.stock_minimo >= 0)`.
- `CHECK (existencias.cantidad >= 0)`.
- `CHECK (detalle_movimientos.cantidad > 0)`.
- Validación de coherencia entre tipo de movimiento y almacenes en el servicio de negocio; podrá reforzarse con restricciones SQL compatibles con la versión de MySQL/MariaDB seleccionada.

### 14.2 Índices preliminares

- `usuarios(email, activo)`.
- `productos(nombre, categoria_id, activo)`.
- `almacenes(nombre, activo)`.
- `existencias(almacen_id, cantidad)` y `existencias(producto_id, cantidad)`.
- `movimientos(fecha_movimiento)`, `movimientos(tipo, fecha_movimiento)`, `movimientos(usuario_id, fecha_movimiento)`.
- `detalle_movimientos(producto_id, movimiento_id)`.
- `evidencias(movimiento_id, creado_en)`.
- `recuperaciones_password(usuario_id, expira_en, usado_en)`.
- `intentos_login(email_normalizado, intentado_en)`.
- `bitacora(creado_en)`, `bitacora(usuario_id, creado_en)`, `bitacora(modulo, accion, creado_en)`.

---

## 15. Diccionario preliminar de tablas

| Tabla | Propósito | Relaciones clave |
|---|---|---|
| `usuarios` | Identidad, autenticación y estado de los usuarios. | M:N con roles; 1:N con movimientos, evidencias, recuperaciones y bitácora. |
| `roles` | Agrupa permisos de negocio. | M:N con usuarios y permisos. |
| `permisos` | Define capacidades granulares como `productos.editar`. | M:N con roles. |
| `usuario_rol` | Relaciona usuarios y roles. | FK a usuarios y roles. |
| `rol_permiso` | Relaciona roles y permisos. | FK a roles y permisos. |
| `categorias` | Clasifica productos. | 1:N con productos. |
| `productos` | Define el catálogo de artículos. | N:1 con categorías; 1:N con existencias y detalles. |
| `almacenes` | Define ubicaciones lógicas de inventario. | 1:N con existencias y movimientos; responsable opcional. |
| `existencias` | Mantiene la cantidad actual por producto-almacén. | N:1 con producto y almacén. |
| `movimientos` | Cabecera transaccional con folio, tipo, estado y almacenes. | 1:N con detalles/evidencias; N:1 con usuario; autorrelación de compensación. |
| `detalle_movimientos` | Productos y cantidades de cada movimiento. | N:1 con movimiento y producto. |
| `evidencias` | Metadatos de archivos remotos asociados a movimientos. | N:1 con movimiento y usuario. |
| `recuperaciones_password` | Tokens hash de recuperación, expiración y uso. | N:1 con usuario. |
| `intentos_login` | Soporta limitación y análisis de intentos de acceso. | No requiere FK para evitar enumeración y conservar intentos sobre correos inexistentes. |
| `bitacora` | Registro de eventos críticos y auditoría. | Usuario opcional; referencia lógica a entidad afectada. |

---

## 16. Arquitectura propuesta

### 16.1 Diagrama cliente-servidor y N-Capas

```mermaid
flowchart LR
  subgraph Cliente[Cliente web]
    UI[HTML5 + Bootstrap 5]
    JS[JavaScript + Fetch API]
  end

  subgraph Servidor[Apache / PHP 8]
    FC[public/index.php\nFront Controller]
    RT[Router]
    MW[Middleware\nAuth + Permisos + CSRF]
    CT[Controladores]
    VS[Vistas]
    SV[Servicios de negocio]
    VA[Validadores / DTO]
    DAO[DAO]
    HP[Helpers\nSession + Cookie + Response]
    EX[Exportadores\nExcel + PDF + CSV]
    MAIL[MailService / PHPMailer]
    FTPS[FTPService]
  end

  subgraph Persistencia[Persistencia]
    PDO[PDO]
    DB[(MySQL / MariaDB\nInnoDB)]
  end

  SMTP[(Servidor SMTP)]
  FTP[(Servidor FTP/FTPS)]
  ENV[Variables de entorno]

  UI --> JS
  UI --> FC
  JS -->|HTTP + JSON| FC
  FC --> RT
  RT --> MW
  MW --> CT
  CT --> SV
  CT --> VS
  CT --> HP
  SV --> VA
  SV --> DAO
  SV --> MAIL
  SV --> FTPS
  SV --> EX
  DAO --> PDO
  PDO --> DB
  MAIL --> SMTP
  FTPS --> FTP
  ENV --> FC
  ENV --> PDO
  ENV --> MAIL
  ENV --> FTPS
  VS --> UI
```

### 16.2 Responsabilidades por capa

1. **Presentación:** vistas, formularios, tablas, modales y JavaScript. No contiene SQL ni decisiones transaccionales.
2. **Enrutamiento:** identifica método y URI, extrae parámetros y ejecuta la cadena de Middleware.
3. **Controladores:** recibe la solicitud, delega en servicios y construye una vista o respuesta JSON.
4. **Negocio:** aplica reglas, permisos operativos, transacciones y coordinación de múltiples DAO.
5. **Validación/DTO:** normaliza entradas y transporta datos validados entre capas.
6. **Acceso a datos:** encapsula consultas preparadas y mapeo entre filas y entidades.
7. **Persistencia:** MySQL/MariaDB con InnoDB, restricciones, índices y transacciones.
8. **Servicios externos:** SMTP y FTP/FTPS detrás de interfaces para facilitar pruebas.
9. **Helpers:** funciones transversales pequeñas sin reglas de dominio, por ejemplo sesiones, cookies, CSRF y respuestas.

### 16.3 Principios de diseño

- Controlador delgado y servicio de negocio explícito.
- Dependencias inyectables para facilitar pruebas.
- DAO por agregado o entidad relevante.
- Interfaces para correo, almacenamiento remoto y exportadores.
- Validación de entrada antes de iniciar una transacción.
- Transacciones dentro del servicio de movimiento, no en el controlador.
- Respuesta uniforme para endpoints JSON.
- Configuración por entorno y ausencia de credenciales en el repositorio.

---

## 17. Diagramas de secuencia

### 17.1 Autenticación

```mermaid
sequenceDiagram
  autonumber
  actor U as Usuario
  participant B as Navegador
  participant R as Router
  participant C as AuthController
  participant S as AuthService
  participant D as UsuarioDAO
  participant DB as MySQL
  participant SS as SessionHelper
  participant A as BitacoraService

  U->>B: Envía correo y contraseña
  B->>R: POST /login + CSRF
  R->>C: login(request)
  C->>S: autenticar(email, password, contexto)
  S->>D: buscarActivoPorEmail(email)
  D->>DB: SELECT preparado
  DB-->>D: Usuario o vacío
  D-->>S: Resultado
  S->>S: password_verify() + límite de intentos

  alt Credenciales válidas
    S->>SS: regenerarId()
    S->>D: obtenerRolesYPermisos(usuarioId)
    D->>DB: SELECT preparado
    DB-->>D: Roles y permisos
    D-->>S: Permisos efectivos
    S->>SS: establecerUsuarioYPermisos()
    S->>A: registrar inicio exitoso
    S-->>C: Usuario autenticado
    C-->>B: 200 / redirección Dashboard
  else Credenciales inválidas o bloqueo temporal
    S->>A: registrar intento fallido
    S-->>C: Error genérico
    C-->>B: 401 o 429 + mensaje genérico
  end
```

### 17.2 Entrada de inventario

```mermaid
sequenceDiagram
  autonumber
  actor U as Operador
  participant B as Navegador
  participant M as Middleware
  participant C as MovimientoController
  participant S as MovimientoService
  participant MD as MovimientoDAO
  participant ED as ExistenciaDAO
  participant DB as MySQL
  participant A as BitacoraService

  U->>B: Captura almacén, productos y cantidades
  B->>M: POST /api/movimientos/entradas + JSON + CSRF
  M->>M: Validar sesión y movimientos.crear
  M->>C: crearEntrada(request)
  C->>S: registrarEntrada(dto, usuarioId)
  S->>S: Validar almacén, productos y cantidades
  S->>DB: BEGIN
  S->>MD: insertarCabecera(tipo=ENTRADA)
  MD->>DB: INSERT cabecera

  loop Por producto ordenado
    S->>ED: bloquearExistencia(producto, destino)
    ED->>DB: SELECT ... FOR UPDATE
    S->>MD: insertarDetalle()
    MD->>DB: INSERT detalle
    S->>ED: incrementarCantidad()
    ED->>DB: INSERT ... ON DUPLICATE KEY UPDATE / UPDATE
  end

  alt Todo correcto
    S->>DB: COMMIT
    S->>A: Registrar entrada confirmada
    S-->>C: Movimiento + folio
    C-->>B: 201 JSON
  else Falla de validación o persistencia
    S->>DB: ROLLBACK
    S-->>C: Error controlado
    C-->>B: 409, 422 o 500 JSON
  end
```

### 17.3 Salida de inventario

```mermaid
sequenceDiagram
  autonumber
  actor U as Operador
  participant B as Navegador
  participant M as Middleware
  participant C as MovimientoController
  participant S as MovimientoService
  participant ED as ExistenciaDAO
  participant MD as MovimientoDAO
  participant DB as MySQL
  participant A as BitacoraService

  U->>B: Captura almacén y productos
  B->>M: POST /api/movimientos/salidas + JSON + CSRF
  M->>M: Validar sesión y movimientos.crear
  M->>C: crearSalida(request)
  C->>S: registrarSalida(dto, usuarioId)
  S->>S: Validar datos básicos
  S->>DB: BEGIN

  loop Por producto ordenado
    S->>ED: obtenerYBloquear(producto, origen)
    ED->>DB: SELECT ... FOR UPDATE
    DB-->>ED: Cantidad actual
    ED-->>S: Existencia
    S->>S: Verificar disponible >= solicitado
  end

  alt Stock suficiente para todos
    S->>MD: insertarCabeceraYDetalles()
    MD->>DB: INSERT cabecera y detalles
    loop Por producto
      S->>ED: descontarConCondición()
      ED->>DB: UPDATE ... SET cantidad=cantidad-? WHERE cantidad>=?
    end
    S->>DB: COMMIT
    S->>A: Registrar salida confirmada
    S-->>C: Movimiento + folio
    C-->>B: 201 JSON
  else Stock insuficiente o conflicto
    S->>DB: ROLLBACK
    S-->>C: Conflicto de existencias
    C-->>B: 409 JSON con productos afectados
  end
```

### 17.4 Transferencia entre almacenes

```mermaid
sequenceDiagram
  autonumber
  actor U as Encargado
  participant B as Navegador
  participant M as Middleware
  participant C as MovimientoController
  participant S as MovimientoService
  participant ED as ExistenciaDAO
  participant MD as MovimientoDAO
  participant DB as MySQL
  participant A as BitacoraService

  U->>B: Selecciona origen, destino y productos
  B->>M: POST /api/movimientos/transferencias + JSON + CSRF
  M->>M: Validar sesión y movimientos.crear
  M->>C: crearTransferencia(request)
  C->>S: registrarTransferencia(dto, usuarioId)
  S->>S: Validar origen != destino y cantidades > 0
  S->>DB: BEGIN

  loop Productos en orden determinista
    S->>ED: bloquearOrigenYDestino(producto)
    ED->>DB: SELECT existencias ... FOR UPDATE
    DB-->>ED: Existencias bloqueadas
    ED-->>S: Cantidades actuales
    S->>S: Validar stock del origen
  end

  alt Todos los productos disponibles
    S->>MD: insertarCabeceraYDetalles()
    MD->>DB: INSERT cabecera y detalles
    loop Por producto
      S->>ED: descontarOrigen()
      ED->>DB: UPDATE origen
      S->>ED: incrementarDestino()
      ED->>DB: INSERT/UPDATE destino
    end
    S->>DB: COMMIT
    S->>A: Registrar transferencia confirmada
    S-->>C: Movimiento + folio
    C-->>B: 201 JSON
  else Validación, stock o persistencia fallida
    S->>DB: ROLLBACK
    S-->>C: Error controlado
    C-->>B: 409, 422 o 500 JSON
  end
```

---

## 18. Propuesta de interfaz y navegación

### 18.1 Estructura visual

- **Pantalla de acceso:** logotipo, correo, contraseña, recordar únicamente el correo si se decide habilitarlo y enlace de recuperación.
- **Barra lateral:** módulos visibles según permisos.
- **Barra superior:** nombre del usuario, almacén preferido, tema, perfil y cierre de sesión.
- **Contenido principal:** título, migas de pan, acciones, filtros, tabla o formulario.
- **Componentes comunes:** alertas, confirmaciones, modales, paginación, indicadores de carga y estado vacío.

### 18.2 Menú propuesto

1. Dashboard.
2. Catálogos.
   - Categorías.
   - Productos.
   - Almacenes.
3. Inventario.
   - Existencias.
   - Stock bajo.
   - Productos agotados.
   - Kardex.
4. Movimientos.
   - Nueva entrada.
   - Nueva salida.
   - Nueva transferencia.
   - Historial.
5. Evidencias.
6. Informes.
7. Administración.
   - Usuarios.
   - Roles.
   - Permisos.
   - Bitácora.
8. Perfil.

### 18.3 Mapa preliminar de rutas web y API

| Método | Ruta | Propósito | Permiso propuesto |
|---|---|---|---|
| GET | `/login` | Mostrar acceso | Público |
| POST | `/login` | Autenticar | Público + CSRF |
| POST | `/logout` | Cerrar sesión | Autenticado + CSRF |
| GET | `/dashboard` | Mostrar indicadores | `dashboard.ver` |
| GET | `/productos` | Vista de productos | `productos.ver` |
| GET | `/api/productos` | Listar productos | `productos.ver` |
| POST | `/api/productos` | Crear producto | `productos.crear` |
| PUT | `/api/productos/{id}` | Editar producto | `productos.editar` |
| DELETE | `/api/productos/{id}` | Desactivar producto | `productos.eliminar` |
| GET | `/api/categorias` | Listar categorías | `categorias.ver` |
| POST | `/api/categorias` | Crear categoría | `categorias.crear` |
| GET | `/api/almacenes` | Listar almacenes | `almacenes.ver` |
| POST | `/api/almacenes` | Crear almacén | `almacenes.crear` |
| GET | `/api/existencias` | Consultar existencias | `existencias.ver` |
| GET | `/api/kardex` | Consultar Kardex | `kardex.ver` |
| POST | `/api/movimientos/entradas` | Crear entrada | `movimientos.crear` |
| POST | `/api/movimientos/salidas` | Crear salida | `movimientos.crear` |
| POST | `/api/movimientos/transferencias` | Crear transferencia | `movimientos.crear` |
| POST | `/api/movimientos/{id}/anulacion` | Crear compensación | `movimientos.anular` |
| POST | `/api/movimientos/{id}/evidencias` | Cargar evidencia | `evidencias.crear` |
| GET | `/api/reportes/{tipo}` | Consultar informe | `reportes.ver` |
| GET | `/api/reportes/{tipo}/exportar` | Exportar informe | `reportes.exportar` |
| GET | `/api/bitacora` | Consultar auditoría | `bitacora.ver` |

### 18.4 Contrato JSON base

```json
{
  "success": true,
  "message": "Operación realizada correctamente.",
  "data": {},
  "errors": {}
}
```

Los endpoints de listas incluirán metadatos de paginación dentro de `data`, por ejemplo: `items`, `page`, `perPage`, `total` y `totalPages`.

---

## 19. Matriz de trazabilidad

| Requerimientos | Historias | Casos de uso | Módulo / etapa responsable | Entidades principales |
|---|---|---|---|---|
| RF-001 a RF-012 | HU-001, HU-003, HU-013 | CU-001 a CU-004 | 03 y 06 | usuarios, roles, permisos, recuperaciones_password, intentos_login, bitacora |
| RF-013 a RF-019 | HU-002, HU-003 | CU-005 a CU-007 | 03 | usuarios, roles, permisos, usuario_rol, rol_permiso, bitacora |
| RF-020 a RF-026 | HU-004 a HU-006 | CU-008 a CU-010 | 04 | categorias, productos, almacenes, bitacora |
| RF-027 a RF-031 | HU-007 | CU-011, CU-016 | 05 | productos, almacenes, existencias, movimientos, detalle_movimientos |
| RF-032 a RF-041 | HU-008 a HU-011 | CU-012 a CU-016 | 05 | movimientos, detalle_movimientos, existencias, bitacora |
| RF-042 a RF-048 | HU-012 | CU-017 | 07 | evidencias, movimientos, usuarios, bitacora |
| RF-049 a RF-051 | HU-014 | CU-018 | 06 | Cookies del navegador; no se requiere tabla para preferencias básicas |
| RF-052 | HU-015 | CU-019 | 08 | productos, categorias, almacenes, existencias, movimientos |
| RF-053 a RF-057 | HU-016 | CU-020 | 08 | Catálogos, existencias, movimientos, bitacora |
| RF-058 a RF-063 | HU-018 | Todos los casos web/API | 02, 03 y 04 | No aplica como entidad única |
| RF-064 | HU-011, HU-017 | CU-015, CU-021 | 03, 05, 07 y 08 | bitacora |
| RNF-001 a RNF-024 | Todas | Todos | 02, 03, 09 y 10 | Arquitectura, configuración, pruebas y despliegue |

### 19.1 Trazabilidad hacia pruebas futuras

- RF-001 a RF-012 → pruebas de autenticación, sesión, límite de intentos y recuperación.
- RF-020 a RF-026 → pruebas CRUD, duplicados, baja lógica y AJAX.
- RF-032 a RF-041 → pruebas transaccionales, stock insuficiente, mismo almacén, rollback y concurrencia.
- RF-042 a RF-048 → pruebas de MIME, tamaño, rutas autorizadas y consistencia FTP/BD.
- RF-053 a RF-057 → pruebas de filtros, formatos y neutralización de fórmulas.
- RNF-006 a RNF-009 → revisión de seguridad y pruebas negativas.

---

## 20. Estructura propuesta del proyecto

```text
sigimo/
├── app/
│   ├── Controllers/
│   │   ├── Web/
│   │   └── Api/
│   ├── Core/
│   │   ├── Application.php
│   │   ├── Router.php
│   │   ├── Request.php
│   │   ├── Response.php
│   │   └── View.php
│   ├── DAO/
│   ├── DTO/
│   ├── Exceptions/
│   ├── Helpers/
│   ├── Middleware/
│   ├── Models/
│   ├── Services/
│   │   ├── Contracts/
│   │   ├── Export/
│   │   └── Storage/
│   └── Validation/
├── bootstrap/
│   └── app.php
├── config/
│   ├── app.php
│   ├── database.php
│   ├── mail.php
│   ├── storage.php
│   └── security.php
├── database/
│   ├── schema.sql
│   ├── seeds.sql
│   └── test-schema.sql
├── docs/
│   ├── 01-analisis-diseno.md
│   ├── arquitectura/
│   ├── api/
│   ├── manual-tecnico/
│   ├── manual-usuario/
│   ├── pruebas/
│   └── despliegue/
├── public/
│   ├── index.php
│   ├── .htaccess
│   └── assets/
│       ├── css/
│       ├── js/
│       └── img/
├── resources/
│   └── views/
│       ├── auth/
│       ├── layouts/
│       ├── dashboard/
│       ├── catalogos/
│       ├── inventario/
│       ├── movimientos/
│       ├── reportes/
│       ├── administracion/
│       └── errors/
├── routes/
│   ├── web.php
│   └── api.php
├── storage/
│   ├── cache/
│   ├── exports/
│   ├── logs/
│   └── temp/
├── tests/
│   ├── Unit/
│   ├── Integration/
│   ├── Functional/
│   └── Fixtures/
├── .github/
│   ├── ISSUE_TEMPLATE/
│   ├── pull_request_template.md
│   └── workflows/
│       └── ci.yml
├── .env.example
├── .gitignore
├── composer.json
├── CONTRIBUTING.md
├── phpunit.xml
└── README.md
```

### 20.1 Convenciones preliminares

- Namespace raíz: `App\\`.
- Nombres de clases: `PascalCase`.
- Métodos y variables: `camelCase`.
- Tablas y columnas: `snake_case` en español.
- Rutas: sustantivos en minúscula y plural para colecciones.
- Permisos: `modulo.accion`, por ejemplo `productos.editar`.
- Fechas internas: `DATETIME` en una zona horaria de aplicación configurable; la interfaz presenta la zona local establecida.
- Respuestas API: JSON UTF-8.

---

## 21. Orden de implementación

### Etapa 02 — Configuración y arquitectura base

1. Crear repositorio y estructura de directorios.
2. Configurar Composer, PSR-4 y dependencias base.
3. Configurar `.env`, conexión PDO y manejo de errores.
4. Implementar Front Controller, Router, Request, Response y vistas.
5. Crear la base de datos inicial y semillas mínimas.
6. Establecer Helpers, convenciones JSON y páginas de error.

**Dependencia:** documentación de la etapa 01.

### Etapa 03 — Autenticación y seguridad

1. Implementar usuarios, roles, permisos y relaciones.
2. Implementar login, logout, sesión, timeout y limitación de intentos.
3. Implementar Middleware de autenticación, permisos y CSRF.
4. Implementar perfil, cambio de contraseña y bitácora inicial.

**Dependencia:** Router, PDO, DAO y esquema base.

### Etapa 04 — Catálogos y AJAX

1. Categorías.
2. Productos.
3. Almacenes.
4. Componentes de tabla, filtros, paginación, modales y Fetch API.
5. Bajas lógicas y validaciones.

**Dependencia:** autenticación y permisos.

### Etapa 05 — Inventario y movimientos

1. Existencias y consultas.
2. Servicio transaccional de movimientos.
3. Entradas.
4. Salidas.
5. Transferencias.
6. Anulaciones compensatorias.
7. Kardex y pruebas de concurrencia.

**Dependencia:** catálogos estables y base transaccional.

### Etapa 06 — Correo electrónico y cookies

1. MailService con PHPMailer.
2. Recuperación y confirmación de contraseña.
3. CookieHelper y preferencias.
4. Servicios simulados para desarrollo y pruebas.

### Etapa 07 — Gestión de archivos FTP

1. Contrato de almacenamiento remoto.
2. FTPService/FTPS.
3. Validación de archivos y rutas.
4. Asociación de evidencias a movimientos.
5. Estrategia de compensación ante fallos FTP/BD.

### Etapa 08 — Dashboard e informes

1. Consultas agregadas del Dashboard.
2. Gráficas con Chart.js.
3. Informes filtrables.
4. Exportaciones Excel, PDF y CSV.
5. Protección contra inyección de fórmulas.

### Etapa 09 — Pruebas e integración continua

1. Pruebas unitarias de servicios y Helpers.
2. Pruebas de integración con base de datos de pruebas.
3. Pruebas funcionales y de seguridad.
4. GitHub Actions.
5. Corrección de defectos y documentación de resultados reales.

### Etapa 10 — Despliegue y documentación

1. Preparar servidor, variables y directorio público.
2. Configurar dominio, HTTPS, base de datos, SMTP y FTP/FTPS.
3. Configurar permisos, logs y respaldos.
4. Ejecutar verificaciones posteriores al despliegue.
5. Finalizar manual técnico, manual de usuario y guía de instalación.

---

## 22. Riesgos y mitigaciones

| Riesgo | Impacto | Mitigación propuesta |
|---|---|---|
| Condiciones de carrera en salidas o transferencias | Existencias incorrectas | Transacciones, `SELECT ... FOR UPDATE`, actualización condicional y pruebas concurrentes. |
| Eliminación de historial | Pérdida de trazabilidad | Bajas lógicas y movimientos compensatorios. |
| Exposición de credenciales | Compromiso del sistema | `.env`, `.gitignore`, secretos del hosting y rotación de credenciales. |
| Permisos validados solo en interfaz | Acceso no autorizado | Middleware y autorización en servicio/controlador. |
| Archivos maliciosos o traversal | Ejecución o acceso indebido | Lista blanca, MIME, límite, nombre aleatorio, raíz confinada y bloqueo de ejecutables. |
| Inconsistencia entre FTP y base de datos | Evidencias huérfanas | Flujo por estados, eliminación compensatoria y bitácora de fallos. |
| Reportes lentos | Mala experiencia | Paginación, índices, consultas agregadas y límites de exportación configurables. |
| Tokens de recuperación filtrados | Toma de cuenta | Token aleatorio, hash almacenado, expiración, un solo uso y HTTPS. |
| Diferencias XAMPP/producción | Fallos al publicar | Variables por entorno, versiones documentadas y CI. |
| Documentación desactualizada | Errores de instalación y uso | Actualizar documentación en el mismo PR que cambia el comportamiento. |

---

## 23. Criterios de aceptación de la Etapa 01

La etapa se considera terminada cuando:

1. Todos los requerimientos poseen un identificador único.
2. Los nombres de módulos, entidades y operaciones son consistentes.
3. Los actores y sus responsabilidades están definidos.
4. Las historias tienen criterios verificables.
5. Las reglas cubren stock, concurrencia, anulaciones, seguridad y archivos.
6. Los diagramas de casos de uso, clases, ER, arquitectura y secuencia pueden renderizarse.
7. El modelo ER incluye las tablas mínimas y las relaciones necesarias.
8. La matriz de trazabilidad conecta requerimientos, historias, casos, etapas y datos.
9. La estructura propuesta del proyecto respeta PHP nativo, MVC y N-Capas.
10. El orden de implementación evita construir módulos dependientes antes de su base.
11. Las decisiones configurables quedan documentadas y no incrustadas como secretos.
12. No se afirma que existan código, pruebas o despliegue que aún no se han ejecutado.

---

## 24. Issues sugeridos para GitHub

| Issue | Título | Resultado esperado |
|---|---|---|
| DOC-001 | Documentar planteamiento, objetivos y alcance | Secciones 3 a 6 aprobadas. |
| DOC-002 | Definir actores, permisos y casos de uso | Secciones 7 y 12 aprobadas. |
| DOC-003 | Especificar RF, RNF e historias de usuario | Secciones 8 a 10 aprobadas. |
| DOC-004 | Definir reglas de negocio | Sección 11 aprobada. |
| DOC-005 | Diseñar modelo de dominio y ER | Secciones 13 a 15 aprobadas. |
| DOC-006 | Diseñar arquitectura y secuencias | Secciones 16 y 17 aprobadas. |
| DOC-007 | Diseñar navegación y contrato API | Sección 18 aprobada. |
| DOC-008 | Completar trazabilidad, estructura y roadmap | Secciones 19 a 23 aprobadas. |

### 24.1 Commits sugeridos

```text
docs: agregar contexto objetivos y alcance de SIGIMO
docs: definir requerimientos actores e historias de usuario
docs: documentar reglas de negocio y casos de uso
docs: agregar diagramas de dominio entidad relacion y arquitectura
docs: documentar secuencias navegación y trazabilidad
docs: definir estructura del proyecto y orden de implementación
```

No deben registrarse estos commits como realizados hasta que se ejecuten realmente en el repositorio.

---

## 25. Decisiones que se concretarán en etapas posteriores

| Decisión | Etapa | Tratamiento provisional |
|---|---|---|
| Nombre comercial, logotipo y datos de organización | 04/10 | Configuración y recursos reemplazables. |
| Moneda y formato monetario | 02/08 | Variable de configuración. |
| Tiempo de inactividad | 03 | Valor configurable; propuesta inicial: 30 minutos. |
| Límite de intentos de login | 03 | Configurable; propuesta inicial: 5 intentos en 15 minutos. |
| Vigencia de recuperación | 06 | Configurable; propuesta inicial: 30 minutos. |
| Tamaño máximo de evidencia | 07 | Configurable; propuesta inicial: 10 MB. |
| Proveedor SMTP | 06/10 | Variables de entorno y adaptador. |
| Servidor FTP o FTPS | 07/10 | Variables de entorno; FTPS preferido. |
| Hosting, dominio y certificado | 10 | Se documentará con el servidor real disponible. |

---

## 26. Conclusión de la etapa

La línea base define a SIGIMO como un sistema modular, seguro y transaccional. El diseño separa claramente autenticación, catálogos, inventario, movimientos, evidencias, informes y administración. La regla central es que la existencia nunca se modifica directamente: cambia únicamente mediante movimientos confirmados dentro de transacciones, con control de concurrencia e historial inmutable.

La siguiente etapa deberá crear la estructura funcional mínima del proyecto —XAMPP, Composer, Front Controller, Router, PDO, DAO, Helpers, configuración y variables de entorno— sin anticipar todavía la implementación completa de los módulos de negocio.
