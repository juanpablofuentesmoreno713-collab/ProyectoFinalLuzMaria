# Matriz de pruebas — Etapa 03

Fecha de ejecución del entregable: 27 de noviembre de 2026.

## A. Pruebas automatizadas sin base de datos

| ID | Descripción | Entrada | Resultado esperado | Resultado obtenido | Estado |
|---|---|---|---|---|---|
| SEG-001 | Rechazar contraseña débil | `abc` | Múltiples errores de política | Se detectaron al menos cuatro reglas incumplidas | Aprobada |
| SEG-002 | Aceptar contraseña robusta | `Faro!Azul-2026-Qx` | Sin errores | Sin errores | Aprobada |
| SEG-003 | Hash de contraseña | Contraseña robusta | Hash verificable y sin texto plano | `password_verify()` correcto | Aprobada |
| SES-001 | Regenerar ID al autenticar | Sesión anónima + usuario | ID nuevo | ID modificado | Aprobada |
| SES-002 | Descartar estado anónimo | Dato temporal | Dato eliminado | Eliminado | Aprobada |
| SES-003 | Conservar ruta prevista | `/admin/usuarios?page=2` | Ruta disponible tras login | Conservada | Aprobada |
| SES-004 | Excluir datos sensibles del flash | email, password y token | Solo email | Contraseña y token ausentes | Aprobada |
| SES-005 | Cerrar sesión | Usuario autenticado | Identidad eliminada e ID nuevo | Cumplido | Aprobada |
| SES-006 | Expirar por inactividad | Tiempo superior al límite | Sesión expirada | Cumplido | Aprobada |
| CSRF-001 | Generar token | Sesión nueva | 64 caracteres hexadecimales | Cumplido | Aprobada |
| CSRF-002 | Token de formulario | `_token` válido | Aceptado | Aceptado | Aprobada |
| CSRF-003 | Token de encabezado | `X-CSRF-Token` válido | Aceptado | Aceptado | Aprobada |
| CSRF-004 | Token inválido | Cadena arbitraria | Rechazado | Rechazado | Aprobada |
| CSRF-005 | Rotación | Token anterior | Token anterior inválido | Cumplido | Aprobada |
| URL-001 | Redirección interna | `/dashboard?tab=1` | Aceptada | Aceptada | Aprobada |
| URL-002 | Redirección protocol-relative | `//example.test` | Rechazada | Rechazada | Aprobada |
| URL-003 | Redirección externa | `https://example.test` | Rechazada | Rechazada | Aprobada |
| CFG-001 | CSP predeterminada | Configuración sin override | Política activa | Activa | Aprobada |
| CFG-002 | Longitud mínima | Configuración | Al menos 12 | 12 | Aprobada |
| CFG-003 | Límite de intentos | Configuración | Valor positivo | Detectado | Aprobada |

El script ejecuta 28 aserciones en total porque varios casos verifican más de una condición.

## B. Pruebas rápidas de aplicación

| ID | Descripción | Entrada | Resultado esperado | Resultado obtenido | Estado |
|---|---|---|---|---|---|
| HTTP-001 | Raíz sin sesión | GET `/` | 302 a `/login` | 302 | Aprobada |
| HTTP-002 | Pantalla de login | GET `/login` | 200 + formulario | 200 + formulario | Aprobada |
| HTTP-003 | CSRF en login | HTML login | Campo `_token` | Presente | Aprobada |
| HTTP-004 | Ruta privada sin sesión | GET `/dashboard` | 302 a `/login` | 302 | Aprobada |
| API-001 | Obtener CSRF | GET `/api/csrf` | 200 + token | Cumplido | Aprobada |
| API-002 | Consultar sesión anónima | GET `/api/auth/me` | 401 JSON | 401 JSON | Aprobada |
| API-003 | Login sin CSRF | POST `/api/auth/login` | 403 | 403 | Aprobada |
| SEC-004 | Caché de 401 | GET `/api/auth/me` sin sesión | `no-store` | Presente | Aprobada |
| SEC-005 | Caché de 403 CSRF | POST sin token | `no-store` | Presente | Aprobada |
| HTTP-005 | Ruta inexistente | GET `/ruta-inexistente` | 404 | 404 | Aprobada |
| HTTP-006 | Método incorrecto | POST `/api/csrf` | 405 + `Allow` | Cumplido | Aprobada |
| API-004 | Salud | GET `/api/health` | 200 o 503 controlado | 503 controlado sin MySQL | Aprobada |
| SEC-001 | `nosniff` | Respuestas variadas | Header presente | Presente | Aprobada |
| SEC-002 | Anti-clickjacking | Respuestas variadas | DENY/CSP | Presente | Aprobada |
| SEC-003 | No cache | Login y privadas | `no-store` | Presente | Aprobada |
| ROUTER-001 | Parámetro dinámico | `/recurso/42` | ID `42` | Cumplido | Aprobada |
| ROUTER-002 | Métodos | POST, PUT y DELETE | Status 200 en ruta aislada | Cumplido | Aprobada |

El script ejecuta 48 aserciones en total.

## C. Pruebas HTTP reales con servidor integrado

| ID | Descripción | Resultado obtenido | Estado |
|---|---|---|---|
| E2E-001 | GET `/login` con sesión nativa | 200, cookie `HttpOnly; SameSite=Lax` | Aprobada |
| E2E-002 | Encabezados defensivos | CSP, DENY, nosniff y no-store presentes; `X-Powered-By` ausente | Aprobada |
| E2E-003 | GET `/api/csrf` con sesión nativa | 200, cookie `HttpOnly; SameSite=Lax` y token de 64 caracteres | Aprobada |
| E2E-004 | GET `/dashboard` sin autenticar | 302 a `/login` | Aprobada |

## D. Pruebas que requieren MySQL/XAMPP

| ID | Descripción | Resultado esperado | Estado |
|---|---|---|---|
| DB-001 | Importar `schema.sql` | 15 tablas InnoDB | Pendiente de ejecutar en XAMPP |
| DB-002 | Importar `seeds.sql` | Roles y permisos activos | Pendiente de ejecutar en XAMPP |
| DB-003 | Crear administrador | Usuario con hash y rol Administrador | Pendiente de ejecutar en XAMPP |
| AUT-DB-001 | Login válido | Sesión y bitácora | Pendiente de ejecutar en XAMPP |
| AUT-DB-002 | Login inválido | Mensaje genérico e intento registrado | Pendiente de ejecutar en XAMPP |
| RBAC-DB-001 | Acceso con permiso | 200 | Pendiente de ejecutar en XAMPP |
| RBAC-DB-002 | Acceso sin permiso | 403 y bitácora | Pendiente de ejecutar en XAMPP |
| ADMIN-DB-001 | Último administrador | Rechazo transaccional | Pendiente de ejecutar en XAMPP |
| CRUD-DB-001 | Usuarios | Crear, editar, filtrar y desactivar | Pendiente de ejecutar en XAMPP |
| CRUD-DB-002 | Roles | Crear, editar, asignar permisos | Pendiente de ejecutar en XAMPP |
| CRUD-DB-003 | Permisos | Crear, editar y proteger críticos | Pendiente de ejecutar en XAMPP |
| AUD-DB-001 | Bitácora | Eventos con metadata saneada | Pendiente de ejecutar en XAMPP |

Estas pruebas no se marcan como aprobadas porque el entorno de construcción no incluye `pdo_mysql` ni un servidor MySQL/MariaDB.
