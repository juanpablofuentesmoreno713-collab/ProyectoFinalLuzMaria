# Matriz de pruebas — Etapa 05: Inventario y movimientos

## 1. Convenciones

| Estado | Significado |
|---|---|
| Aprobada | La prueba fue ejecutada y obtuvo el resultado esperado. |
| Pendiente XAMPP | Requiere MySQL/MariaDB, `pdo_mysql`, datos persistentes o navegador real. |
| No ejecutada | No debe considerarse aprobada. |

## 2. Pruebas automatizadas de inventario independientes de MySQL

Suite:

```powershell
php bin/inventory-test.php
```

| ID | Tipo | Descripción | Entrada/acción | Resultado esperado | Resultado obtenido | Estado |
|---|---|---|---|---|---|---|
| INV-UT-001 | Unitaria | Sumar cantidades exactas | `10.125 + 0.875` | `11.000` | Coincide | Aprobada |
| INV-UT-002 | Unitaria | Restar milésimas | `10.000 - 0.001` | `9.999` | Coincide | Aprobada |
| INV-UT-003 | Unitaria | Comparar cantidades | `1.100 > 1.099` | Verdadero | Coincide | Aprobada |
| INV-UT-004 | Unitaria | Reconstruir escala | `123456` milésimas | `123.456` | Coincide | Aprobada |
| INV-VAL-001 | Unitaria | Normalizar cantidad con coma | `12,5` | `12.500` | Coincide | Aprobada |
| INV-VAL-002 | Unitaria | Rechazar cantidad cero | `0` | Error por campo | Coincide | Aprobada |
| INV-VAL-003 | Unitaria | Aceptar fecha ISO | `2026-11-27` | Fecha válida | Coincide | Aprobada |
| INV-VAL-004 | Unitaria | Rechazar fecha local | `27/11/2026` | Error de formato | Coincide | Aprobada |
| INV-VAL-005 | Unitaria | Validar idempotencia | UUID | Clave aceptada | Coincide | Aprobada |
| INV-MOV-001 | Unitaria | Normalizar transferencia | IDs en cadena | Enteros 1 y 2 | Coincide | Aprobada |
| INV-MOV-002 | Unitaria | Ordenar productos | IDs 9 y 3 | Primero ID 3 | Coincide | Aprobada |
| INV-MOV-003 | Unitaria | Canonizar cantidad | `2.5` | `2.500` | Coincide | Aprobada |
| INV-MOV-004 | Unitaria | Conservar idempotencia | Encabezado UUID | Misma clave | Coincide | Aprobada |
| INV-IDEM-001 | Unitaria | Repetir mismo contenido | Misma clave, cuerpo equivalente | Aceptar replay | Coincide | Aprobada |
| INV-IDEM-002 | Unitaria | Cambiar cantidad | Misma clave, cantidad distinta | `ConflictException` | Coincide | Aprobada |
| INV-IDEM-003 | Unitaria | Repetir anulación | Mismo original y motivo | Aceptar replay | Coincide | Aprobada |
| INV-IDEM-004 | Unitaria | Cambiar motivo de anulación | Misma clave, motivo distinto | `ConflictException` | Coincide | Aprobada |
| INV-CAP-001 | Unitaria | Aceptar capacidad máxima exacta | `999999999998.999 + 1.000` | `999999999999.999` aceptado | Coincide | Aprobada |
| INV-CAP-002 | Unitaria | Rechazar desbordamiento decimal | `999999999999.999 + 0.001` | `ConflictException` antes de persistir | Coincide | Aprobada |
| INV-MOV-005 | Unitaria | Transferencia inválida | Origen=destino y producto duplicado | `ValidationException` | Coincide | Aprobada |
| INV-MOV-006 | Unitaria | Detectar mismo almacén | IDs iguales | Error de destino | Coincide | Aprobada |
| INV-MOV-007 | Unitaria | Detectar producto repetido | Dos detalles del mismo producto | Error de detalle | Coincide | Aprobada |
| INV-VIEW-001 | Componente | API de existencias en vista | Renderizar `/existencias` | `data-list-url` presente | Coincide | Aprobada |
| INV-VIEW-002 | Componente | Acciones autorizadas | Usuario con crear movimientos | Botón Nueva entrada | Coincide | Aprobada |
| INV-VIEW-003 | Componente | Controlador Fetch | Renderizar inventario | `inventory.js` presente | Coincide | Aprobada |
| INV-VIEW-004 | Componente | Tipo de transferencia | Renderizar formulario | `TRANSFERENCIA` presente | Coincide | Aprobada |
| INV-VIEW-005 | Componente | Endpoint de transferencia | Renderizar formulario | URL correcta | Coincide | Aprobada |
| INV-VIEW-006 | Componente | Modal de anulación | Usuario con permiso | Modal presente | Coincide | Aprobada |
| INV-VIEW-007 | Componente | Script de historial | Renderizar movimientos | `movements.js` presente | Coincide | Aprobada |
| INV-SQL-001 | Estática | Secuencia de folios | Revisar `schema.sql` | Tabla presente | Coincide | Aprobada |
| INV-SQL-002 | Estática | Clave idempotente | Revisar `schema.sql` | Columna presente | Coincide | Aprobada |
| INV-SQL-003 | Estática | Snapshots | Revisar `schema.sql` | Campos presentes | Coincide | Aprobada |
| INV-SQL-004 | Estática | Migración incremental | Revisar 005 | Helper de columnas | Coincide | Aprobada |
| INV-SQL-005 | Estática | Restricciones incrementales | Revisar 005 | Helper de constraints | Coincide | Aprobada |
| INV-JS-001 | Estática | Conservar ID 1 en URL | Revisar `setQuery()` | Solo página 1 se omite | Coincide | Aprobada |
| INV-JS-002 | Estática | Entrada sin máximo de stock | Revisar formulario JS | Se elimina `max` | Coincide | Aprobada |
| INV-RBAC-001 | Estática | Permiso alternativo | Revisar ruta de opciones | Ver o crear | Coincide | Aprobada |

Resultado:

```text
37 pruebas, 0 fallos
```

## 3. Pruebas rápidas de aplicación

Suite:

```powershell
php bin/smoke-test.php
```

Casos agregados en la etapa 05:

| ID | Descripción | Resultado esperado | Resultado obtenido | Estado |
|---|---|---|---|---|
| INV-SMK-001 | Abrir `/existencias` sin sesión | `302` a `/login` | Coincide | Aprobada |
| INV-SMK-002 | Abrir `/movimientos` sin sesión | `302` a `/login` | Coincide | Aprobada |
| INV-SMK-003 | Consultar `/api/existencias` sin sesión | `401` JSON | Coincide | Aprobada |
| INV-SMK-004 | Consultar `/api/movimientos` sin sesión | `401` JSON | Coincide | Aprobada |
| INV-SMK-005 | Consultar `/api/kardex` sin sesión | `401` JSON | Coincide | Aprobada |
| INV-SMK-006 | Crear entrada sin sesión | `401` antes de procesar | Coincide | Aprobada |

La suite también comprueba autenticación, CSRF, 404, 405, métodos HTTP, contrato JSON y encabezados defensivos.

Resultado:

```text
62 pruebas, 0 fallos
```

## 4. Pruebas heredadas ejecutadas

| Suite | Alcance | Resultado | Estado |
|---|---|---|---|
| `bin/auth-security-test.php` | Contraseñas, sesiones, CSRF, redirecciones y configuración | 28/28 | Aprobada |
| `bin/catalogs-test.php` | Validadores, Router, vistas y AJAX de catálogos | 32/32 | Aprobada |

## 5. Verificación estática

Comando:

```powershell
php bin/check-inventory.php
```

Comprueba:

- Archivos obligatorios.
- Tabla de secuencias.
- Restricción producto–almacén.
- Idempotencia.
- Snapshots y restricciones.
- Rutas web y API.
- Bloqueos y reintentos.
- Compensaciones.
- Permisos alternativos.
- Correcciones del cliente JavaScript.

Resultado del entorno de construcción:

```text
0 errores, 1 advertencia
```

La advertencia corresponde a la ausencia de `pdo_mysql`; no representa aprobación de persistencia.

## 6. Pruebas pendientes en XAMPP/MySQL

| ID | Tipo | Descripción | Datos/acción | Resultado esperado | Estado |
|---|---|---|---|---|---|
| INV-DB-001 | Integración | Aplicar migración 005 | Base en etapa 04 | Estructura creada sin pérdida de datos | Pendiente XAMPP |
| INV-DB-002 | Integración | Reejecutar migración 005 | Ejecutarla dos veces | Sin duplicar columnas, índices o constraints | Pendiente XAMPP |
| INV-DB-003 | Integración | Verificar esquema | `check-inventory.php --db` | Tablas, columnas, permisos e InnoDB correctos | Pendiente XAMPP |
| INV-DB-004 | Integración | Entrada de un producto | Stock inicial 0, entrada 10 | Stock final 10 y snapshots | Pendiente XAMPP |
| INV-DB-005 | Integración | Entrada multiproducto | Dos productos válidos | Todos aumentan y una cabecera | Pendiente XAMPP |
| INV-DB-006 | Integración | Salida suficiente | Stock 10, salida 4 | Stock final 6 | Pendiente XAMPP |
| INV-DB-007 | Integración | Salida insuficiente | Stock 3, salida 4 | `409`, stock 3 y sin cabecera | Pendiente XAMPP |
| INV-DB-008 | Integración | Salida multiproducto parcial | Uno suficiente y otro insuficiente | Rollback total | Pendiente XAMPP |
| INV-DB-009 | Integración | Transferencia válida | A=10, B=2, transferir 3 | A=7, B=5 | Pendiente XAMPP |
| INV-DB-010 | Validación | Transferencia mismo almacén | A → A | `422`, sin cambios | Pendiente XAMPP |
| INV-DB-011 | Integración | Producto duplicado | Mismo ID dos veces | `422`, sin cambios | Pendiente XAMPP |
| INV-DB-012 | Integración | Producto inactivo | Crear movimiento | `409` | Pendiente XAMPP |
| INV-DB-013 | Integración | Almacén inactivo | Crear movimiento | `409` | Pendiente XAMPP |
| INV-DB-014 | Integración | Precio de referencia | Cambiar precio después | Detalle conserva precio de confirmación | Pendiente XAMPP |
| INV-DB-015 | Integración | Folios diarios | Varias entradas | Consecutivos únicos | Pendiente XAMPP |
| INV-DB-016 | Concurrencia | Folios simultáneos | Dos solicitudes paralelas | Folios distintos | Pendiente XAMPP |
| INV-DB-017 | Idempotencia | Doble solicitud idéntica | Misma clave y cuerpo | Una cabecera; segunda HTTP 200 | Pendiente XAMPP |
| INV-DB-018 | Idempotencia | Misma clave, cuerpo distinto | Cambiar cantidad | `409`, sin segunda cabecera | Pendiente XAMPP |
| INV-DB-019 | Concurrencia | Dos salidas simultáneas | Stock 10, dos salidas de 7 | Solo una confirma | Pendiente XAMPP |
| INV-DB-020 | Concurrencia | Transferencias inversas | A→B y B→A simultáneas | Sin deadlock persistente ni saldo parcial | Pendiente XAMPP |
| INV-DB-021 | Concurrencia | Lock timeout recuperable | Forzar error transitorio | Reintento limitado | Pendiente XAMPP |
| INV-DB-022 | Integración | Falla después del primer detalle | Inyectar excepción controlada | Rollback de cabecera, detalles y stock | Pendiente XAMPP |
| INV-DB-023 | Integración | Anular entrada | Stock suficiente para retirar | Compensación salida y original anulado | Pendiente XAMPP |
| INV-DB-024 | Integración | Anular salida | Salida confirmada | Compensación entrada | Pendiente XAMPP |
| INV-DB-025 | Integración | Anular transferencia | Stock en destino suficiente | Transferencia inversa | Pendiente XAMPP |
| INV-DB-026 | Integración | Anular entrada sin stock | Stock consumido | `409`, original confirmado | Pendiente XAMPP |
| INV-DB-027 | Integración | Segunda anulación | Original ya anulado | `409` | Pendiente XAMPP |
| INV-DB-028 | Integración | Anular compensatorio | ID compensatorio | `409` | Pendiente XAMPP |
| INV-DB-029 | Integración | Única compensación concurrente | Dos anulaciones simultáneas | Una compensación | Pendiente XAMPP |
| INV-DB-030 | Integración | Entidad inactiva en compensación | Desactivar tras original | Compensación histórica permitida | Pendiente XAMPP |
| INV-DB-031 | Integración | Kardex de entrada | Consultar destino | Delta positivo y snapshots destino | Pendiente XAMPP |
| INV-DB-032 | Integración | Kardex de salida | Consultar origen | Delta negativo y snapshots origen | Pendiente XAMPP |
| INV-DB-033 | Integración | Kardex de transferencia | Consultar ambos almacenes | Delta negativo/positivo correcto | Pendiente XAMPP |
| INV-DB-034 | Integración | Kardex tras anulación | Original y compensación | Historial completo y saldo neto | Pendiente XAMPP |
| INV-DB-035 | Integración | Valor referencial | Cantidad × precio | Total correcto | Pendiente XAMPP |
| INV-DB-036 | Integración | Productos agotados | Cantidad 0 | Filtro `out` los incluye | Pendiente XAMPP |
| INV-DB-037 | Integración | Stock bajo | 0 < cantidad ≤ mínimo | Filtro `low` los incluye | Pendiente XAMPP |
| INV-SEC-001 | Seguridad | Crear sin permiso | Sesión sin `movimientos.crear` | `403` | Pendiente XAMPP |
| INV-SEC-002 | Seguridad | Anular sin permiso | Sesión sin `movimientos.anular` | `403` | Pendiente XAMPP |
| INV-SEC-003 | Seguridad | Mutación sin CSRF | POST sin token | `403`, sin cambios | Pendiente XAMPP |
| INV-SEC-004 | Seguridad | Manipular ID | Movimiento inexistente | `404` | Pendiente XAMPP |
| INV-SEC-005 | Seguridad | XSS en motivo | Etiqueta HTML | Se muestra escapada | Pendiente XAMPP |
| INV-AUD-001 | Auditoría | Confirmar movimiento | Operación válida | Evento con actor, Request ID y cambios | Pendiente XAMPP |
| INV-AUD-002 | Auditoría | Anular movimiento | Compensación válida | Evento original/compensatorio | Pendiente XAMPP |
| INV-UI-001 | Funcional | Consulta AJAX | Cambiar filtro | Tabla y resumen sin recarga | Pendiente XAMPP |
| INV-UI-002 | Funcional | Disponibilidad dinámica | Seleccionar origen | Cantidades visibles | Pendiente XAMPP |
| INV-UI-003 | Funcional | Errores por detalle | Cantidad inválida | Mensaje en fila correcta | Pendiente XAMPP |
| INV-UI-004 | Funcional | Doble clic | Confirmar repetidamente | Una operación | Pendiente XAMPP |
| INV-UI-005 | Funcional | Sesión vencida | Expirar durante formulario | Mensaje de autenticación | Pendiente XAMPP |
| INV-UI-006 | Funcional | Responsive | Pantalla móvil | Tablas desplazables y formulario utilizable | Pendiente XAMPP |

## 7. Ejecución requerida en el entorno local

```powershell
cd C:\xampp\htdocs\sigimo
composer install
composer test
php bin/check-inventory.php --db
```

Después, ejecuta los casos persistentes con una base de pruebas aislada. Completa **Resultado obtenido** y cambia el estado únicamente con evidencia real. Nunca uses la base de producción para pruebas destructivas o de concurrencia.
