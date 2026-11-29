# Matriz de pruebas — Etapa 04: Catálogos y AJAX

## 1. Convenciones

| Estado | Significado |
|---|---|
| Aprobada | La prueba fue ejecutada y obtuvo el resultado esperado. |
| Pendiente XAMPP | Requiere MySQL/MariaDB, `pdo_mysql`, datos y navegador real. |
| No ejecutada | No debe considerarse aprobada. |

## 2. Pruebas automatizadas independientes de MySQL

| ID | Tipo | Descripción | Entrada/acción | Resultado esperado | Resultado obtenido | Estado |
|---|---|---|---|---|---|---|
| CAT-UT-001 | Unitaria | Recortar texto válido | Nombre con espacios laterales | Texto normalizado, sin errores | Coincide | Aprobada |
| CAT-UT-002 | Unitaria | Rechazar texto corto | Nombre de 2 caracteres | Error asociado a `nombre` | Coincide | Aprobada |
| CAT-UT-003 | Unitaria | Aceptar texto opcional vacío | Descripción vacía | Cadena vacía, sin error | Coincide | Aprobada |
| CAT-UT-004 | Unitaria | Normalizar código | `sku-demo_01` | `SKU-DEMO_01` | Coincide | Aprobada |
| CAT-UT-005 | Unitaria | Rechazar código con espacios | `SKU CON ESPACIO` | Error de formato | Coincide | Aprobada |
| CAT-UT-006 | Unitaria | Decimal con coma | `12,5` | `12.50` | Coincide | Aprobada |
| CAT-UT-007 | Unitaria | Escala de stock | `0` | `0.000` | Coincide | Aprobada |
| CAT-UT-008 | Unitaria | Rechazar negativo | `-1` | Error de campo | Coincide | Aprobada |
| CAT-UT-009 | Unitaria | Rechazar demasiados decimales | `1.2345` | Error de escala | Coincide | Aprobada |
| CAT-UT-010 | Unitaria | Convertir ID válido | `42` | Entero 42 | Coincide | Aprobada |
| CAT-UT-011 | Unitaria | ID opcional | Cadena vacía | `null`, sin error | Coincide | Aprobada |
| CAT-UT-012 | Unitaria | Normalizar opción | `PIEZA` | `pieza` | Coincide | Aprobada |
| CAT-UT-013 | Unitaria | Rechazar opción desconocida | `otro` | Error de opción | Coincide | Aprobada |
| CAT-UT-014 | Unitaria | Calcular última página | 26 filas, página 2, 10 por página | Última página 3 | Coincide | Aprobada |
| CAT-UT-015 | Unitaria | Indicadores de navegación | Página intermedia | Anterior y siguiente verdaderos | Coincide | Aprobada |
| CAT-UT-016 | Unitaria | Metadata de total | Total 26 | `total=26` | Coincide | Aprobada |
| CAT-HTTP-001 | Componente | Detectar solicitud JSON | GET `/api/productos` | `expectsJson=true` | Coincide | Aprobada |
| CAT-HTTP-002 | Componente | Combinar query string | `page=2&status=active` | Inputs disponibles | Coincide | Aprobada |
| CAT-HTTP-003 | Componente | Estado de creación | Response JSON 201 | HTTP 201 | Coincide | Aprobada |
| CAT-HTTP-004 | Componente | Contrato JSON | Respuesta correcta | `success`, `data`, `errors` | Coincide | Aprobada |
| CAT-ROUTE-001 | Componente | Prioridad de `/opciones` | GET `/api/productos/opciones` | Handler estático | Coincide | Aprobada |
| CAT-ROUTE-002 | Componente | Parámetro dinámico | GET `/api/productos/9` | ID `9` | Coincide | Aprobada |
| CAT-ROUTE-003 | Componente | Reactivación | PUT `/api/productos/9/reactivar` | Handler de reactivación | Coincide | Aprobada |
| CAT-CFG-001 | Componente | Unidades configuradas | Cargar `config/catalogs.php` | Incluye pieza y kilogramo | Coincide | Aprobada |
| CAT-CFG-002 | Componente | Rechazar `per_page` excesivo | 101 con máximo 100 | Usa valor predeterminado | Coincide | Aprobada |
| CAT-CFG-003 | Componente | Aceptar `per_page` válido | 50 | Conserva 50 | Coincide | Aprobada |
| CAT-VIEW-001 | Componente | Endpoint de productos | Renderizar vista | `data-api-url=/api/productos` | Coincide | Aprobada |
| CAT-VIEW-002 | Componente | Token CSRF | Renderizar layout | Metaetiqueta CSRF presente | Coincide | Aprobada |
| CAT-VIEW-003 | Componente | Capacidad de crear | Usuario con permiso | Botón Nuevo producto presente | Coincide | Aprobada |
| CAT-VIEW-004 | Componente | Modal de categorías | Renderizar vista | Modal Bootstrap presente | Coincide | Aprobada |
| CAT-VIEW-005 | Componente | Responsable de almacén | Renderizar vista | Campo responsable presente | Coincide | Aprobada |
| CAT-VIEW-006 | Componente | JavaScript asíncrono | Renderizar layout | `catalog-crud.js` presente | Coincide | Aprobada |

Resultado de la suite `bin/catalogs-test.php`:

```text
32 pruebas, 0 fallos
```

## 3. Pruebas rápidas de aplicación

La suite `bin/smoke-test.php` contiene 52 comprobaciones. Las dos incorporadas específicamente en esta fase son:

| ID | Descripción | Resultado esperado | Resultado obtenido | Estado |
|---|---|---|---|---|
| CAT-SMK-001 | Abrir `/productos` sin sesión | Redirección `302` a `/login` | Coincide | Aprobada |
| CAT-SMK-002 | Consultar `/api/productos` sin sesión | `401` con contrato JSON | Coincide | Aprobada |

Las restantes verifican login, CSRF, 404, 405, métodos HTTP, JSON y encabezados de seguridad heredados. Resultado:

```text
52 pruebas, 0 fallos
```

## 4. Pruebas de seguridad heredadas

`bin/auth-security-test.php` ejecuta 28 comprobaciones de contraseña, sesión, CSRF, redirecciones y encabezados.

```text
28 pruebas, 0 fallos
```

## 5. Verificación estática de la etapa

`bin/check-catalogs.php` comprueba:

- Existencia de archivos obligatorios.
- Tablas y restricciones del esquema.
- Permisos de categorías, productos y almacenes.
- Rutas web y API.
- Uso de Middleware de autenticación, permisos y CSRF.
- Presencia de Fetch, token CSRF y escape en JavaScript.
- Migración de índices.

Resultado sin base de datos:

```text
0 errores, 0 advertencias
```

## 6. Pruebas pendientes en XAMPP/MySQL

| ID | Tipo | Descripción | Datos/acción | Resultado esperado | Estado |
|---|---|---|---|---|---|
| CAT-DB-001 | Integración | Aplicar migración 004 | Ejecutar SQL sobre etapa 03 | Índices creados sin pérdida de datos | Pendiente XAMPP |
| CAT-DB-002 | Integración | Verificar tablas y permisos | `php bin/check-catalogs.php --db` | 3 tablas y 12 permisos activos | Pendiente XAMPP |
| CAT-DB-003 | Integración | Crear categoría | Nombre único | Fila activa y bitácora | Pendiente XAMPP |
| CAT-DB-004 | Integración | Categoría duplicada | Repetir nombre | `422` o `409` controlado | Pendiente XAMPP |
| CAT-DB-005 | Integración | Editar categoría | Cambiar nombre/descripcion | Datos actualizados y bitácora | Pendiente XAMPP |
| CAT-DB-006 | Integración | Bloquear baja de categoría | Categoría con producto activo | `409`, sin cambio | Pendiente XAMPP |
| CAT-DB-007 | Integración | Desactivar/reactivar categoría | Sin productos activos | Cambio lógico y bitácora | Pendiente XAMPP |
| CAT-DB-008 | Integración | Crear producto | Datos válidos y categoría activa | `201`, SKU mayúsculas | Pendiente XAMPP |
| CAT-DB-009 | Integración | SKU duplicado | Repetir SKU | Error controlado | Pendiente XAMPP |
| CAT-DB-010 | Integración | Categoría inactiva | Crear/editar producto | `422` | Pendiente XAMPP |
| CAT-DB-011 | Integración | Validar decimales | Precio/stock negativos | `422` | Pendiente XAMPP |
| CAT-DB-012 | Integración | Bloquear baja de producto | Producto con stock | `409`, sin cambio | Pendiente XAMPP |
| CAT-DB-013 | Integración | Reactivar producto | Categoría inactiva | `409` | Pendiente XAMPP |
| CAT-DB-014 | Integración | Crear almacén | Código único y responsable activo | `201` y bitácora | Pendiente XAMPP |
| CAT-DB-015 | Integración | Código duplicado | Repetir código | Error controlado | Pendiente XAMPP |
| CAT-DB-016 | Integración | Responsable inactivo | Crear/editar almacén | `422` | Pendiente XAMPP |
| CAT-DB-017 | Integración | Bloquear baja de almacén | Almacén con stock | `409`, sin cambio | Pendiente XAMPP |
| CAT-DB-018 | Integración | Reactivar almacén | Responsable inactivo | `409` | Pendiente XAMPP |
| CAT-DB-019 | Integración | Paginación | Crear más de 10 registros | Metadata y páginas correctas | Pendiente XAMPP |
| CAT-DB-020 | Integración | Filtros | Buscar por campos y estado | Solo filas coincidentes | Pendiente XAMPP |
| CAT-DB-021 | Seguridad | Acceso sin permiso | Sesión sin `productos.editar` | `403` | Pendiente XAMPP |
| CAT-DB-022 | Seguridad | Mutación sin CSRF | POST/PUT/DELETE sin token | `403`, sin cambio | Pendiente XAMPP |
| CAT-DB-023 | Seguridad | ID manipulado | ID inexistente | `404` | Pendiente XAMPP |
| CAT-DB-024 | Seguridad | XSS almacenado | Texto con etiquetas | Se muestra escapado | Pendiente XAMPP |
| CAT-DB-025 | Integración | Auditoría | Ejecutar mutación | Evento con actor y Request ID | Pendiente XAMPP |
| CAT-DB-026 | Concurrencia | SKU simultáneo | Dos altas con mismo SKU | Solo una confirma | Pendiente XAMPP |
| CAT-DB-027 | Concurrencia | Código simultáneo | Dos altas con mismo código | Solo una confirma | Pendiente XAMPP |
| CAT-UI-001 | Funcional | Alta AJAX | Guardar modal | Tabla se actualiza sin recarga total | Pendiente XAMPP |
| CAT-UI-002 | Funcional | Errores por campo | Enviar datos inválidos | Mensajes junto a cada campo | Pendiente XAMPP |
| CAT-UI-003 | Funcional | Indicador de carga | Ejecutar consulta lenta | Estado visible y controles bloqueados | Pendiente XAMPP |
| CAT-UI-004 | Funcional | Paginación AJAX | Cambiar página | Tabla y URL se actualizan | Pendiente XAMPP |
| CAT-UI-005 | Funcional | Confirmación | Desactivar/reactivar | Modal solicita confirmación | Pendiente XAMPP |
| CAT-UI-006 | Funcional | Sesión vencida | Expirar sesión durante uso | Redirección a login | Pendiente XAMPP |

## 7. Ejecución requerida en el entorno local

```powershell
cd C:\xampp\htdocs\sigimo
composer install
composer test
php bin/check-catalogs.php --db
```

Después se deben completar las columnas **Resultado obtenido** y **Estado** de los casos pendientes con evidencia real. No deben marcarse como aprobados antes de ejecutarlos.
