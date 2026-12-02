# Matriz de pruebas — Etapa 06

## 1. Convenciones

| Estado | Significado |
|---|---|
| Aprobada | La prueba se ejecutó y produjo el resultado esperado. |
| Pendiente XAMPP | Requiere MySQL/MariaDB, `pdo_mysql`, Composer o navegador no disponibles en el entorno de construcción. |
| Pendiente SMTP | Requiere un servidor SMTP o Mailpit accesible. |

## 2. Pruebas unitarias y de componentes ejecutadas

| ID | Descripción | Entrada | Esperado | Resultado obtenido | Estado |
|---|---|---|---|---|---|
| MC-001 | Generación de token | `TokenHasher::generate()` | 64 caracteres hexadecimales | 64 caracteres, 256 bits | Aprobada |
| MC-002 | Validación de token correcto | Hexadecimal de 64 caracteres | `true` | `true` | Aprobada |
| MC-003 | Rechazo de token incorrecto | Texto corto/no hexadecimal | `false` | `false` | Aprobada |
| MC-004 | No persistir token original | Token y HMAC | Valores diferentes | Diferentes | Aprobada |
| MC-005 | HMAC determinista | Mismo token y APP_KEY | Mismo hash | Mismo hash | Aprobada |
| MC-006 | Crear cookie segura | `Secure=true`, `HttpOnly=true` | Atributos presentes | Presentes | Aprobada |
| MC-007 | Expiración y SameSite | Fecha y `Lax` | Headers correctos | Correctos | Aprobada |
| MC-008 | Leer cookie firmada | Cookie válida | Payload original | Recuperado | Aprobada |
| MC-009 | Verificar existencia | Cookie presente | `true` | `true` | Aprobada |
| MC-010 | Detectar alteración | Payload modificado | Valor predeterminado | Alteración rechazada | Aprobada |
| MC-011 | Actualizar cookie | Nuevo valor | Nuevo header firmado | Generado | Aprobada |
| MC-012 | Caducar cookie | `expire()` | Fecha pasada y Max-Age 0 | Generados | Aprobada |
| MC-013 | Eliminar cookie | `delete()` | Cookie vencida | Generada | Aprobada |
| MC-014 | Prohibir SameSite None inseguro | `None`, `Secure=false` | Excepción | Excepción | Aprobada |
| MC-015 | Normalizar preferencias | Valores permitidos | Estructura canónica | Correcta | Aprobada |
| MC-016 | Detectar preferencia inválida | Tema/paginación inválidos | Errores por campo | Obtenidos | Aprobada |
| MC-017 | Leer preferencias de Request | Cookie firmada | Preferencias verificadas | Recuperadas | Aprobada |
| MC-018 | Atributos de cookie de preferencias | Guardar preferencias | HttpOnly y SameSite Lax | Presentes | Aprobada |
| MC-019 | Restablecer preferencias | `clear()` | Cookie eliminada | Eliminada | Aprobada |
| MC-020 | Transporte local | `LogMailer::send()` | Archivo `.eml` | Creado | Aprobada |
| MC-021 | Identificar transporte | Archivo local | `X-SIGIMO-Transport: log` | Presente | Aprobada |
| MC-022 | Saneado de encabezados | Header con salto de línea | Sin CR/LF inyectado | Saneado | Aprobada |
| MC-023 | Crear notificación de recuperación | Usuario, enlace, expiración | Mensaje completo | Generado | Aprobada |
| MC-024 | Escape HTML | Nombre con caracteres HTML | Contenido escapado | Escapado | Aprobada |
| MC-025 | Alternativa de texto | Notificación HTML | `textBody` no vacío | Presente | Aprobada |
| MC-026 | Aplicar tema guardado | `theme=dark` | Layout oscuro | Aplicado | Aprobada |
| MC-027 | Aplicar densidad | `density=compact` | Clase compacta | Aplicada | Aprobada |
| MC-028 | Último almacén en formulario | ID guardado | Selector inicial | Recuperado | Aprobada |
| MC-029 | Guardar almacén desde movimiento | Cambio de almacén | PUT de preferencia | Implementado | Aprobada |
| MC-030 | Esquema con versión de sesión | `schema.sql` | `session_version` | Presente | Aprobada |
| MC-031 | Tipos de token | Esquema | Dos tipos | Presentes | Aprobada |
| MC-032 | Tabla de solicitudes | Esquema | Limitación persistente | Presente | Aprobada |
| MC-033 | Índices de tokens | Migración 006 | Índices activos/expiración | Presentes | Aprobada |
| MC-034 | Dependencia bloqueada | `composer.lock` | PHPMailer v7.2.0 | Presente | Aprobada |
| MC-035 | Revocación total de enlaces | `PasswordTokenDAO` | Método transaccional disponible | Presente | Aprobada |
| MC-036 | Cambio administrativo seguro | Contraseña/correo/estado | Revoca enlaces pendientes | Integrado | Aprobada |
| MC-037 | Clave débil para tokens | `APP_KEY` menor de 32 caracteres | Excepción | Rechazada | Aprobada |
| MC-038 | Clave débil para cookies | `APP_KEY` menor de 32 caracteres | Excepción | Rechazada | Aprobada |
| MC-039 | Redacción de traza SMTP | Usuario y contraseña literales/base64 | Valores no visibles | Redactados | Aprobada |

## 3. Pruebas acumuladas ejecutadas

| ID | Suite | Esperado | Resultado obtenido | Estado |
|---|---|---:|---:|---|
| AC-001 | Seguridad | 28 sin fallos | 28/28 | Aprobada |
| AC-002 | Catálogos | 32 sin fallos | 32/32 | Aprobada |
| AC-003 | Inventario | 37 sin fallos | 37/37 | Aprobada |
| AC-004 | Correo y cookies | 39 sin fallos | 39/39 | Aprobada |
| AC-005 | Smoke/Router | 72 sin fallos | 72/72 | Aprobada |
| AC-006 | Total | 208 sin fallos | 208/208 | Aprobada |

## 4. Sintaxis y configuración ejecutadas

| ID | Descripción | Entrada | Esperado | Resultado obtenido | Estado |
|---|---|---|---|---|---|
| ST-001 | Sintaxis PHP | 157 archivos | 0 errores | 0 errores | Aprobada |
| ST-002 | Sintaxis JavaScript | 9 archivos | 0 errores | 0 errores | Aprobada |
| ST-003 | Verificador de correo | Transporte log y APP_KEY de prueba | 0 errores | 0 errores, 0 advertencias | Aprobada |
| ST-004 | Envío local de prueba | `persona@example.com` | Archivo `.eml` | Archivo creado e inspeccionado | Aprobada |
| ST-005 | Limpieza de artefacto de prueba | Archivo `.eml` temporal | No conservarlo | Eliminado | Aprobada |

## 5. Pruebas HTTP ejecutadas

Servidor integrado temporal en `127.0.0.1`.

| ID | Solicitud | Esperado | Resultado obtenido | Estado |
|---|---|---|---|---|
| HTTP-001 | `GET /login` | 200 | 200 | Aprobada |
| HTTP-002 | `GET /olvide-password` | 200 | 200 | Aprobada |
| HTTP-003 | `GET /restablecer-password?token=invalido` | 200 controlado | 200 y mensaje inválido | Aprobada |
| HTTP-004 | `GET /confirmar-cambio-password?token=invalido` | 200 controlado | 200 y mensaje inválido | Aprobada |
| HTTP-005 | `GET /preferencias` sin sesión | 302 a login | 302, `Location: /login` | Aprobada |
| HTTP-006 | `GET /api/preferencias` sin sesión | 401 JSON | 401 | Aprobada |
| HTTP-007 | `GET /api/csrf` | 200 y token | 200, 64 caracteres | Aprobada |
| HTTP-008 | `GET /assets/js/preferences.js` | 200 | 200 | Aprobada |
| HTTP-009 | `GET /assets/js/theme.js` | 200 | 200 | Aprobada |
| HTTP-010 | Respuestas dinámicas | CSP presente | Presente | Aprobada |
| HTTP-011 | Respuestas dinámicas | Sin `X-Powered-By` | Ausente | Aprobada |

## 6. Pruebas de integración pendientes

| ID | Descripción | Datos | Resultado esperado | Estado |
|---|---|---|---|---|
| DB-001 | Aplicar migración 006 | Base Etapa 05 | Columnas, tabla, índices y restricciones | Pendiente XAMPP |
| DB-002 | Solicitud para usuario existente | Cuenta activa | Token y registro de solicitud | Pendiente XAMPP |
| DB-003 | Solicitud para correo inexistente | Correo no registrado | Misma respuesta pública, sin token | Pendiente XAMPP |
| DB-004 | Token válido | Enlace vigente | Contraseña actualizada | Pendiente XAMPP |
| DB-005 | Token inválido | Token alterado | 422, sin cambios | Pendiente XAMPP |
| DB-006 | Token expirado | `expira_at` pasado | 422, sin cambios | Pendiente XAMPP |
| DB-007 | Token reutilizado | Token ya usado | 422, sin cambios | Pendiente XAMPP |
| DB-008 | Dos solicitudes consecutivas | Mismo usuario | Primer token revocado | Pendiente XAMPP |
| DB-009 | Límite por correo | Más de 3 en 15 min | No emitir nuevos tokens | Pendiente XAMPP |
| DB-010 | Límite por IP | Más de 10 en 15 min | No emitir nuevos tokens | Pendiente XAMPP |
| DB-011 | Cambio desde perfil | Contraseña actual válida | Hash pendiente y correo | Pendiente XAMPP |
| DB-012 | Contraseña actual incorrecta | Perfil autenticado | 422 | Pendiente XAMPP |
| DB-013 | Confirmación válida | Token de cambio | Aplicar hash pendiente | Pendiente XAMPP |
| DB-014 | Rollback | Fallo tras bloquear token | Ningún cambio parcial | Pendiente XAMPP |
| DB-015 | Dos sesiones | Dos navegadores | Sesión antigua invalidada | Pendiente XAMPP |
| DB-016 | Limpieza | Registros antiguos | Eliminación controlada | Pendiente XAMPP |

## 7. Pruebas SMTP pendientes

| ID | Descripción | Entorno | Resultado esperado | Estado |
|---|---|---|---|---|
| SMTP-001 | Instalar dependencia real | Composer con Internet/caché | PHPMailer en `vendor/` | Pendiente XAMPP |
| SMTP-002 | Enviar a Mailpit | 127.0.0.1:1025 | Mensaje visible en 8025 | Pendiente SMTP |
| SMTP-003 | HTML y texto | Mailpit | Ambas representaciones | Pendiente SMTP |
| SMTP-004 | TLS real | Proveedor SMTP | Entrega con certificado válido | Pendiente SMTP |
| SMTP-005 | Credenciales incorrectas | SMTP de prueba | Error controlado y log | Pendiente SMTP |
| SMTP-006 | Fallo inicial | Recuperación | Token revocado, respuesta genérica | Pendiente XAMPP/SMTP |
| SMTP-007 | Fallo de notificación final | Contraseña ya cambiada | No revertir cambio; auditar fallo | Pendiente XAMPP/SMTP |

## 8. Pruebas manuales de navegador pendientes

| ID | Descripción | Resultado esperado | Estado |
|---|---|---|---|
| UI-001 | Recuperación completa | Enlace, formulario, login nuevo | Pendiente XAMPP |
| UI-002 | Confirmación desde perfil | Correo y cierre de sesiones | Pendiente XAMPP |
| UI-003 | Tema oscuro | Todas las vistas consistentes | Pendiente XAMPP |
| UI-004 | Densidad compacta | Tablas compactas | Pendiente XAMPP |
| UI-005 | Paginación preferida | Valor inicial en módulos | Pendiente XAMPP |
| UI-006 | Último almacén | Restaurado en formulario | Pendiente XAMPP |
| UI-007 | Cookie alterada | Restablecimiento seguro | Pendiente XAMPP |
| UI-008 | Cookie Secure en HTTPS | Header `Secure` | Pendiente producción |
