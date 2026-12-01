# Matriz de pruebas — Etapa 07

## Convenciones

- **Aprobada:** ejecutada y resultado igual al esperado.
- **Pendiente XAMPP:** requiere MySQL/pdo_mysql o navegador gráfico.
- **Pendiente FTPS:** requiere un servidor remoto real.
- **No ejecutada:** no debe considerarse aprobada.

## A. Rutas y seguridad local

| ID | Caso | Entrada | Esperado | Obtenido | Estado |
|---|---|---|---|---|---|
| FTP-001 | Ruta relativa válida | `movimientos/2026/FOLIO` | Se conserva normalizada | Coincide | Aprobada |
| FTP-002 | Traversal | `../secreto` | Rechazo | `InvalidArgumentException` | Aprobada |
| FTP-003 | Ruta Unix absoluta | `/etc/passwd` | Rechazo | Rechazada | Aprobada |
| FTP-004 | Unidad Windows | `C:\Windows\x` | Rechazo | Rechazada | Aprobada |
| FTP-005 | Segmento de folio | texto con acentos y `/` | Segmento seguro | Generado | Aprobada |
| FTP-006 | Área interna desde UI | `.sigimo-temp` | `409` | Lógica implementada | Aprobada por inspección/suite |
| FTP-007 | Ruta fuera de FTP_ROOT | `../../` | No se envía al FTP | Bloqueada | Aprobada |

## B. Adaptador local

| ID | Caso | Entrada | Esperado | Obtenido | Estado |
|---|---|---|---|---|---|
| FTP-010 | Conexión local | raíz temporal | Disponible | Disponible | Aprobada |
| FTP-011 | Crear directorios | ruta anidada | Directorios creados | Creados | Aprobada |
| FTP-012 | Subir | archivo de texto de prueba | Existe remoto | Existe | Aprobada |
| FTP-013 | Tamaño | archivo cargado | Tamaño exacto | Coincide | Aprobada |
| FTP-014 | Listar | directorio con archivo | Metadato de archivo | Devuelto | Aprobada |
| FTP-015 | Renombrar | origen y destino | Solo destino existe | Coincide | Aprobada |
| FTP-016 | Descargar | archivo remoto | Bytes idénticos | Coinciden | Aprobada |
| FTP-017 | Eliminar archivo | ruta existente | Deja de existir | Eliminado | Aprobada |
| FTP-018 | Eliminar directorio vacío | directorio vacío | Eliminado | Eliminado | Aprobada |
| FTP-019 | Enlace simbólico | ruta con symlink | Rechazo | Control implementado | Aprobada por inspección |

## C. Validación de evidencias

| ID | Caso | Entrada | Esperado | Obtenido | Estado |
|---|---|---|---|---|---|
| FTP-020 | PNG válido | píxel PNG | MIME image/png | Detectado | Aprobada |
| FTP-021 | SHA-256 | PNG válido | 64 hex | 64 | Aprobada |
| FTP-022 | Tamaño | PNG válido | Tamaño real | Coincide | Aprobada |
| FTP-023 | Doble extensión | `shell.php.png` | Rechazo | Rechazado | Aprobada |
| FTP-024 | Extensión ejecutable | `.exe` | Rechazo | Rechazado | Aprobada |
| FTP-025 | Descripción larga | 501 caracteres | 422 | Rechazada | Aprobada |
| FTP-026 | Descripción normal | espacios externos | Texto recortado | Coincide | Aprobada |
| FTP-027 | PDF con MIME falso | archivo no PDF renombrado | Rechazo | Pendiente caso binario adicional | No ejecutada |
| FTP-028 | Archivo vacío | 0 bytes | Rechazo | Lógica implementada | Aprobada por inspección |
| FTP-029 | Sobre tamaño | > máximo | Rechazo | Lógica implementada | Pendiente XAMPP |

## D. HTTP, vistas y Router

| ID | Caso | Entrada | Esperado | Obtenido | Estado |
|---|---|---|---|---|---|
| FTP-030 | Archivo en Request | UploadedFile de prueba | Accesible | Accesible | Aprobada |
| FTP-031 | Response binaria | `abc` | longitud 3 | 3 | Aprobada |
| FTP-032 | Vista evidencias | usuario autorizado | HTML español | Renderizada | Aprobada |
| FTP-033 | Formulario multipart | vista evidencias | enctype correcto | Presente | Aprobada |
| FTP-034 | Vista archivos | administrador | HTML | Renderizada | Aprobada |
| FTP-035 | Ruta carga | API | Registrada | Registrada | Aprobada |
| FTP-036 | Ruta descarga | API | Registrada | Registrada | Aprobada |
| FTP-037 | Ruta directorios | API | Registrada | Registrada | Aprobada |
| FTP-038 | `/evidencias` anónimo | GET | 302 login | 302 | Aprobada |
| FTP-039 | `/archivos` anónimo | GET | 302 login | 302 | Aprobada |
| FTP-040 | `/api/evidencias` anónimo | GET | 401 JSON | 401 | Aprobada |
| FTP-041 | `/api/archivos` anónimo | GET | 401 JSON | 401 | Aprobada |

## E. Persistencia y consistencia

| ID | Caso | Entrada | Esperado | Obtenido | Estado |
|---|---|---|---|---|---|
| FTP-050 | Aplicar migración 007 | MySQL etapa 06 | Columnas/índices | Sin MySQL | Pendiente XAMPP |
| FTP-051 | Carga persistente | PDF válido | archivo + fila + bitácora | Sin MySQL | Pendiente XAMPP |
| FTP-052 | Movimiento inexistente | ID inválido | 404 y sin archivo | Sin MySQL | Pendiente XAMPP |
| FTP-053 | Duplicado checksum | mismo movimiento | 409 | Sin MySQL | Pendiente XAMPP |
| FTP-054 | Máximo por movimiento | límite alcanzado | 409 | Sin MySQL | Pendiente XAMPP |
| FTP-055 | Falla INSERT | archivo promovido | rollback + delete remoto | Sin MySQL | Pendiente XAMPP |
| FTP-056 | Descarga válida | evidencia activa | bytes + auditoría | Sin MySQL | Pendiente XAMPP |
| FTP-057 | Checksum alterado | archivo modificado | 503 controlado | Sin MySQL | Pendiente XAMPP |
| FTP-058 | Baja válida | evidencia activa | ELIMINADA + archivo retirado | Sin MySQL | Pendiente XAMPP |
| FTP-059 | Falla en baja DB | archivo movido | restauración | Sin MySQL | Pendiente XAMPP |
| FTP-060 | Dos bajas simultáneas | mismo ID | una sola efectiva | Sin MySQL | Pendiente XAMPP |
| FTP-061 | Archivo activo desde admin | ruta activa | 409 | Sin MySQL | Pendiente XAMPP |
| FTP-062 | Huérfano desde admin | ruta no registrada | eliminación + bitácora | Sin MySQL | Pendiente XAMPP |

## F. Servidor FTP/FTPS real

| ID | Caso | Entrada | Esperado | Obtenido | Estado |
|---|---|---|---|---|---|
| FTP-070 | FTPS connect | TLS + credenciales | Conexión | Sin servidor | Pendiente FTPS |
| FTP-071 | Login inválido | contraseña incorrecta | 503 sin secreto | Sin servidor | Pendiente FTPS |
| FTP-072 | Modo pasivo | red/NAT | transferencia | Sin servidor | Pendiente FTPS |
| FTP-073 | Crear ruta recursiva | folio nuevo | directorios | Sin servidor | Pendiente FTPS |
| FTP-074 | Binario PDF | PDF | hash igual | Sin servidor | Pendiente FTPS |
| FTP-075 | Timeout | servidor no responde | 503 | Sin servidor | Pendiente FTPS |
| FTP-076 | FTP plano bloqueado | TLS false, allow false | rechazo | Implementado sin conexión | Aprobada por inspección |
| FTP-077 | FTP laboratorio | TLS false, allow true | conexión controlada | Sin servidor | Pendiente FTPS |
| FTP-078 | Permiso insuficiente | usuario lectura | error controlado | Sin servidor | Pendiente FTPS |
| FTP-079 | Raíz `/` | configuración insegura | rechazo | Implementado | Aprobada por inspección |

## G. Suites acumuladas ejecutadas

| Suite | Resultado |
|---|---|
| `auth-security-test.php` | 28/28 |
| `catalogs-test.php` | 32/32 |
| `inventory-test.php` | 37/37 |
| `mail-cookies-test.php` | 39/39 |
| `files-test.php` | 40/40 |
| `smoke-test.php` | 79/79 |
| Total | 255/255 |

El ciclo de `storage-test.php` fue ejecutado con el adaptador local y terminó correctamente.

## H. Evidencia que debe obtenerse en XAMPP

Para cerrar los pendientes, conservar:

- salida de `composer validate --strict`;
- salida de `php bin/check-files.php --db --remote`;
- salida de `composer test`;
- captura de la carga en navegador;
- fila MySQL de `evidencias` sin datos sensibles;
- listado remoto del folio;
- descarga y comparación SHA-256;
- evento de bitácora;
- prueba de baja;
- prueba de traversal rechazada;
- prueba de permiso insuficiente;
- configuración del servidor ocultando host, usuario y contraseña.
