# Matriz de pruebas — Etapa 09

## Convenciones

- **EJECUTADA - OK:** se ejecutó en el entorno de construcción y terminó sin fallos.
- **EJECUTADA - OK (arnés local):** el método de prueba se ejecutó mediante un arnés de compatibilidad externo al proyecto porque PHPUnit no estaba disponible; valida la lógica, pero no sustituye la ejecución oficial de PHPUnit.
- **PENDIENTE:** la prueba existe, pero el entorno no disponía de la infraestructura requerida.
- **CONFIGURADO - NO EJECUTADO:** el workflow está incluido, pero aún no se ha ejecutado en un repositorio GitHub real.

## A. Pruebas unitarias

| ID | Descripción | Entrada/procedimiento | Resultado esperado | Resultado obtenido / estado |
|---|---|---|---|---|
| UNI-DEC-01 | Suma decimal exacta | 10.001 + 2.345 | 12.346 | EJECUTADA - OK (arnés local) |
| UNI-DEC-02 | Resta decimal exacta | 10.001 - 2.345 | 7.656 | EJECUTADA - OK (arnés local) |
| UNI-DEC-03 | Comparación sin punto flotante | Valores cercanos y de gran magnitud | Orden correcto sin pérdida | EJECUTADA - OK (arnés local) |
| UNI-DEC-04 | Rechazo de resultado negativo | 1.000 - 1.001 | InvalidArgumentException | EJECUTADA - OK (arnés local) |
| UNI-DEC-05 | Rechazo de formato exponencial | 1e3 | InvalidArgumentException | EJECUTADA - OK (arnés local) |
| UNI-PAS-01 | Contraseña robusta | C0ntrasena#Segura!2026 | Sin errores | EJECUTADA - OK (arnés local) |
| UNI-PAS-02 | Contraseña débil | corta | Errores de política | EJECUTADA - OK (arnés local) |
| UNI-PAS-03 | Contraseña contiene correo o nombre | Juanpablo#2026A | Rechazo por datos personales | EJECUTADA - OK (arnés local) |
| UNI-PAS-04 | Hash y verificación | Contraseña válida e inválida | Solo la válida verifica | EJECUTADA - OK (arnés local) |
| UNI-CKI-01 | Crear y leer cookie firmada | Preferencia theme=dark | Contenido íntegro, HttpOnly y Lax | EJECUTADA - OK (arnés local) |
| UNI-CKI-02 | Detectar cookie manipulada | Firma alterada | Valor predeterminado | EJECUTADA - OK (arnés local) |
| UNI-CKI-03 | Eliminar cookie | Solicitud delete | Expires y Max-Age=0 | EJECUTADA - OK (arnés local) |
| UNI-CKI-04 | SameSite=None sin Secure | secure=false | InvalidArgumentException | EJECUTADA - OK (arnés local) |
| UNI-PTH-01 | Normalizar ruta relativa | movimientos/./2026/ENT-001 | Ruta relativa normalizada | EJECUTADA - OK (arnés local) |
| UNI-PTH-02 | Bloquear traversal | ../../etc/passwd | InvalidArgumentException | EJECUTADA - OK (arnés local) |
| UNI-PTH-03 | Bloquear ruta absoluta/protocolo | /etc, C:\, ftp:// | Todas rechazadas | EJECUTADA - OK (arnés local) |
| UNI-PTH-04 | Sanear segmento | Nombre con espacios y ../ | Segmento portátil | EJECUTADA - OK (arnés local) |
| UNI-XLS-01 | Neutralizar fórmulas | =,+,-,@, tab, CR y LF | Apóstrofo inicial | EJECUTADA - OK (arnés local) |
| UNI-XLS-02 | Conservar texto normal | Producto 001 | Texto sin cambios | EJECUTADA - OK (arnés local) |
| UNI-XLS-03 | Nombre de archivo portátil | Inventario general 2026 | inventario-general-2026 | EJECUTADA - OK (arnés local) |
| UNI-INV-01 | Normalizar cantidad positiva | 12.5 | 12.500 | EJECUTADA - OK (arnés local) |
| UNI-INV-02 | Rechazar cantidad cero | 0 | Error en cantidad | EJECUTADA - OK (arnés local) |
| UNI-INV-03 | Validar tipo y fecha | transferencia, 2026-11-27 | Valores normalizados | EJECUTADA - OK (arnés local) |
| UNI-INV-04 | Rechazar idempotencia corta | corta | Error de validación | EJECUTADA - OK (arnés local) |
| UNI-SQL-01 | Separar SQL con ; dentro de cadenas | Tres sentencias y comentarios | Tres sentencias correctas | EJECUTADA - OK (arnés local) |
| UNI-SQL-02 | Conservar identificador con acentos graves | `campo;especial` | Una sentencia | EJECUTADA - OK (arnés local) |
| UNI-DBS-01 | Aceptar base exclusiva | sigimo_ci_test | Nombre aceptado | EJECUTADA - OK (arnés local) |
| UNI-DBS-02 | Rechazar nombre de producción | sigimo | RuntimeException | EJECUTADA - OK (arnés local) |

## B. Pruebas funcionales

| ID | Descripción | Entrada/procedimiento | Resultado esperado | Resultado obtenido / estado |
|---|---|---|---|---|
| FUN-HTTP-01 | Login y encabezados defensivos | GET /login | 200, CSP, nosniff, DENY y no-store | EJECUTADA - OK (arnés local) |
| FUN-HTTP-02 | Página privada anónima | GET /dashboard | 302 a /login y ruta intended | EJECUTADA - OK (arnés local) |
| FUN-HTTP-03 | API privada anónima | GET /api/auth/me | 401 JSON uniforme | EJECUTADA - OK (arnés local) |
| FUN-HTTP-04 | Emisión CSRF | Dos GET /api/csrf | Token hexadecimal de 64 y reutilización en sesión | EJECUTADA - OK (arnés local) |
| FUN-HTTP-05 | Mutación sin CSRF | POST /api/auth/login | 403 csrf_invalid | EJECUTADA - OK (arnés local) |
| FUN-HTTP-06 | Ruta API inexistente | GET /api/no-existe | 404 JSON | EJECUTADA - OK (arnés local) |
| FUN-HTTP-07 | Método no permitido | DELETE /api/csrf | 405 y Allow: GET | EJECUTADA - OK (arnés local) |
| FUN-HTTP-08 | Identificador de solicitud | GET /login | X-Request-Id hexadecimal de 32 | EJECUTADA - OK (arnés local) |

## C. Pruebas de integración

| ID | Descripción | Entrada/procedimiento | Resultado esperado | Resultado obtenido / estado |
|---|---|---|---|---|
| INT-DB-01 | Tablas operativas | Reconstruir schema.sql | Tablas requeridas presentes | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-DB-02 | Motor y unicidad de existencias | SHOW TABLE STATUS/INDEX | InnoDB y UNIQUE producto-almacén | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-DB-03 | Semillas RBAC | Ejecutar seeds.sql | 4 roles y permisos completos del Administrador | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-CAT-01 | Alta de catálogos | Categoría, producto y almacén | Persistencia, normalización y 3 eventos | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-CAT-02 | SKU duplicado | Dos productos con mismo SKU | ValidationException | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-CAT-03 | Baja de categoría en uso | Categoría con producto activo | ConflictException | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-CAT-04 | Baja de producto con 0.001 | Producto con existencia positiva mínima | ConflictException sin conversión float | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-AUTH-01 | Login válido | Usuario Administrador y contraseña correcta | Sesión, permiso y último acceso | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-AUTH-02 | Login inválido | Contraseña incorrecta | Mensaje genérico e intento registrado | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-AUTH-03 | RBAC de consulta | Usuario de consulta | Puede productos.ver, no usuarios.administrar | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-AUTH-04 | Logout | Sesión autenticada | Sesión destruida | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-AUTH-05 | Acceso autenticado sin permiso | Usuario de consulta solicita /admin/usuarios | ForbiddenException y evento acceso_denegado | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-MOV-01 | Entrada, salida y transferencia | 10.000; -2.500; transferencia 3.000 | Origen 4.500 y destino 3.000 | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-MOV-02 | Salida insuficiente y rollback | Stock 2.000, salida 3.000 | Conflicto; sin cabecera/detalle parcial | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-MOV-03 | Transferencia al mismo almacén | Origen=destino | ValidationException antes de persistir | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-MOV-04 | Idempotencia | Repetir entrada con misma clave | Un movimiento y stock 5.000 | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-MOV-05 | Anulación compensatoria | Entrada 4.000 y anulación | Stock 0, original ANULADO y folio ANU | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-CON-01 | Dos salidas simultáneas | Dos conexiones retiran 7 de 10 | Una OK, una conflicto, stock 3.000 | PENDIENTE - requiere MySQL/pdo_mysql/pcntl |
| INT-PWD-01 | Token válido de un solo uso | Solicitud y restablecimiento | Solo HMAC persistido, nueva contraseña y token usado | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-PWD-02 | Token expirado | expira_at anterior a NOW() | Rechazo y ValidationException | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-PWD-03 | Correo inexistente | no-existe@example.test | Sin token/correo; solicitud contabilizada | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-EVI-01 | Ciclo de evidencia | PNG válido asociado a movimiento | Carga, SHA-256, descarga y baja lógica | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-EVI-02 | Evidencia duplicada | Mismo checksum y movimiento | ConflictException | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-REP-01 | Informe filtrado | Producto/almacén con 8.500 | Una fila con cantidad 8.500 | PENDIENTE - requiere MySQL/pdo_mysql |
| INT-REP-02 | CSV filtrado | Exportar inventario-almacén | BOM, título, filtro y 8.500 | PENDIENTE - requiere MySQL/pdo_mysql |

## D. Regresión, calidad y CI

| ID | Descripción | Entrada/procedimiento | Resultado esperado | Resultado obtenido / estado |
|---|---|---|---|---|
| REG-LEG-01 | Seguridad acumulada | bin/auth-security-test.php | 28/28 | EJECUTADA - OK |
| REG-LEG-02 | Catálogos acumulados | bin/catalogs-test.php | 32/32 | EJECUTADA - OK |
| REG-LEG-03 | Inventario acumulado | bin/inventory-test.php | 37/37 | EJECUTADA - OK |
| REG-LEG-04 | Correo y cookies acumulados | bin/mail-cookies-test.php | 39/39 | EJECUTADA - OK |
| REG-LEG-05 | Archivos acumulados | bin/files-test.php | 40/40 | EJECUTADA - OK |
| REG-LEG-06 | Informes acumulados | bin/reports-test.php | 56/56 | EJECUTADA - OK |
| REG-LEG-07 | Smoke acumulado | bin/smoke-test.php | 86/86 | EJECUTADA - OK |
| QA-01 | Sintaxis PHP | php bin/lint-php.php | 0 errores | EJECUTADA - OK |
| QA-02 | Sintaxis JavaScript | php bin/lint-js.php --required | 0 errores | EJECUTADA - OK |
| QA-03 | Auditoría estática | php bin/security-audit.php | 0 errores | EJECUTADA - OK |
| QA-04 | Composer audit | composer audit --locked | Sin avisos aplicables | PENDIENTE - Composer/red no disponibles |
| CI-01 | Workflow de calidad | Push o PR real | Jobs 8.2 y 8.4 verdes | CONFIGURADO - NO EJECUTADO |
| CI-02 | Workflow de integración | PR/push con MySQL service | 25 pruebas y verificadores verdes | CONFIGURADO - NO EJECUTADO |
| CI-03 | Dependency Review | PR que cambia dependencias | Política aplicada | CONFIGURADO - NO EJECUTADO |

## Resumen

| Grupo | Definidas | Ejecutadas aquí | OK aquí | Pendientes |
|---|---:|---:|---:|---:|
| Unitarias | 28 | 28 con arnés local | 28 | 0 con arnés; ejecución oficial PHPUnit pendiente |
| Funcionales | 8 | 8 con arnés local | 8 | 0 con arnés; ejecución oficial PHPUnit pendiente |
| Integración MySQL | 25 | 0 | 0 | 25 |
| Regresión CLI | 7 suites / 318 comprobaciones | 318 | 318 | 0 |
| Lint y auditoría estática | 3 tareas | 3 | 3 | 0 |
| Composer audit | 1 | 0 | 0 | 1 |
| GitHub Actions | 3 checks lógicos | 0 | 0 | 3 |

La existencia de un caso en esta matriz no implica aprobación. Los estados distinguen de forma explícita lo ejecutado de lo pendiente.
