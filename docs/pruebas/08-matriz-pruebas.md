# Matriz de pruebas — Etapa 08

**Versión:** 0.8.0  
**Regla:** un caso que requiere MySQL, Composer, XLSX, PDF o navegador gráfico no se marca como aprobado si no fue ejecutado en ese entorno.

| ID | Tipo | Caso | Entrada principal | Resultado esperado | Resultado obtenido | Estado |
|---|---|---|---|---|---|---|
| REP-001 | Unitario | ID de informe permitido | `inventario-general` | Se acepta | Aceptado por `ReportValidator` | Aprobado |
| REP-002 | Unitario | Informe inexistente | `no-existe` | Error de validación | Error controlado | Aprobado |
| REP-003 | Unitario | Fecha válida | `2026-11-27` | Se normaliza | Normalizada | Aprobado |
| REP-004 | Unitario | Fecha inválida | `27/11/2026` | Error 422 lógico | Error generado | Aprobado |
| REP-005 | Unitario | Fecha final anterior | inicio posterior al fin | Rechazo | Rechazado | Aprobado |
| REP-006 | Unitario | Rango excesivo | más de 366 días | Rechazo | Rechazado | Aprobado |
| REP-007 | Unitario | Kardex sin producto | sin `product_id` | Rechazo | Rechazado | Aprobado |
| REP-008 | Unitario | Estado desconocido de producto | `status=x` | Normalizar a `all` | Normalizado | Aprobado |
| REP-009 | Unitario | Tipo de movimiento inválido | `AJUSTE` | Error | Error generado | Aprobado |
| REP-010 | Unitario | Búsqueda demasiado larga | más de 160 caracteres | Error | Error generado | Aprobado |
| REP-011 | Seguridad | Fórmula con `=` | `=1+1` | Exportar como texto | Se antepone apóstrofo | Aprobado |
| REP-012 | Seguridad | Fórmula con `+` | `+cmd` | Exportar como texto | Neutralizada | Aprobado |
| REP-013 | Seguridad | Fórmula con `@` | `@SUM(A1)` | Exportar como texto | Neutralizada | Aprobado |
| REP-014 | Seguridad | Control characters | texto con NUL | Eliminar control no válido | Saneado | Aprobado |
| REP-015 | Seguridad | Nombre de archivo hostil | `../../x` | Nombre seguro | Normalizado | Aprobado |
| REP-016 | CSV | Archivo real | dataset pequeño | CSV UTF-8 válido | Generado y leído | Aprobado |
| REP-017 | CSV | Encabezados | columnas del dataset | Encabezados presentes | Presentes | Aprobado |
| REP-018 | CSV | Resumen | totales | Resumen presente | Presente | Aprobado |
| REP-019 | CSV | Delimitador inválido | configuración no admitida | Usar coma | Coma aplicada | Aprobado |
| REP-020 | XLSX | Dependencia ausente | sin PhpSpreadsheet | Error 503 controlado | Error controlado | Aprobado |
| REP-021 | PDF | Dependencia ausente | sin Dompdf | Error 503 controlado | Error controlado | Aprobado |
| REP-022 | Configuración | 12 informes | definiciones internas | Doce IDs únicos | Doce detectados | Aprobado |
| REP-023 | Configuración | Filtros por informe | matriz interna | Solo filtros declarados | Verificado estáticamente | Aprobado |
| REP-024 | Router | Página Dashboard anónima | `GET /dashboard` | 302 a login | 302 | Aprobado |
| REP-025 | Router | Página informes anónima | `GET /reportes` | 302 a login | 302 | Aprobado |
| REP-026 | Router | API Dashboard anónima | `GET /api/dashboard` | 401 JSON | 401 JSON | Aprobado |
| REP-027 | Router | API opciones anónima | `GET /api/reportes/opciones` | 401 JSON | 401 JSON | Aprobado |
| REP-028 | Router | Exportación anónima | ruta de exportación | 401 JSON | 401 JSON | Aprobado |
| REP-029 | RBAC | Dashboard protegido | ruta registrada | `dashboard.ver` | Middleware registrado | Aprobado |
| REP-030 | RBAC | Informe protegido | ruta registrada | `reportes.ver` | Middleware registrado | Aprobado |
| REP-031 | RBAC | Exportación protegida | ruta registrada | `reportes.exportar` | Middleware registrado | Aprobado |
| REP-032 | RBAC | Bitácora adicional | usuario sin `bitacora.ver` | Bloquear | Guardia implementada | Aprobado |
| REP-033 | Privacidad | Opciones de usuario | API de opciones | No incluir correo | DAO devuelve ID/nombre/estado | Aprobado |
| REP-034 | SQL | Consultas preparadas | filtros | Parámetros PDO | Verificado en código | Aprobado |
| REP-035 | SQL | Orden inyectado | parámetro hostil | No usarlo como SQL | Orden fijo en código | Aprobado |
| REP-036 | Agregación | Últimos movimientos | múltiples detalles/evidencias | No multiplicar cantidades | Subconsultas separadas | Aprobado |
| REP-037 | Dashboard | Días sin movimiento | serie incompleta | Completar con cero | Servicio completa fechas | Aprobado |
| REP-038 | Dashboard | Límite de fechas | más del máximo | 422 | Validación implementada | Aprobado |
| REP-039 | Frontend | Descarga Fetch | botón exportar | Descargar Blob sin recarga | Flujo implementado | Aprobado |
| REP-040 | Frontend | Librería gráfica ausente | `Chart` no definido | Mensaje controlado | Manejo implementado | Aprobado |
| REP-041 | SQL | Migración repetible | ejecutar dos veces | No duplicar índices | Consulta `information_schema` | Aprobado estático |
| REP-042 | Composer | Dependencias declaradas | composer.json | PhpSpreadsheet y Dompdf | Declaradas | Aprobado |
| REP-043 | Composer | Hash del lock | composer.json/lock | Coincidencia interna | Coincide | Aprobado interno |
| REP-044 | HTTP | CSP | respuesta pública | Encabezado presente | Presente | Aprobado |
| REP-045 | HTTP | Ocultar versión PHP | respuesta pública | Sin `X-Powered-By` | Ausente | Aprobado |
| REP-046 | MySQL | Métricas reales | base de prueba | Coincidir con SQL manual | No ejecutado: MySQL ausente | Pendiente XAMPP |
| REP-047 | MySQL | Paginación | 30 registros | Total y páginas correctas | No ejecutado: MySQL ausente | Pendiente XAMPP |
| REP-048 | MySQL | Resumen global | varias páginas | Totales de todo el conjunto | No ejecutado: MySQL ausente | Pendiente XAMPP |
| REP-049 | MySQL | Filtros combinados | fecha/producto/almacén | Filas correctas | No ejecutado: MySQL ausente | Pendiente XAMPP |
| REP-050 | MySQL | Auditoría exportación | exportar CSV | Evento persistente | No ejecutado: MySQL ausente | Pendiente XAMPP |
| REP-051 | XLSX | Generación real | dataset persistente | Archivo válido | No ejecutado: extensiones ausentes | Pendiente XAMPP |
| REP-052 | XLSX | Fórmula neutralizada | texto `=1+1` | Celda textual | No ejecutado en Excel | Pendiente XAMPP |
| REP-053 | PDF | Generación real | dataset persistente | PDF válido | No ejecutado: extensiones ausentes | Pendiente XAMPP |
| REP-054 | Navegador | Gráficas | datos reales | Render responsivo | No ejecutado gráficamente | Pendiente navegador |
| REP-055 | Rendimiento | 50 000 filas | exportación límite | Completar dentro del umbral | No ejecutado | Pendiente entorno de carga |
| REP-056 | Seguridad | Usuario sin exportar | sesión RBAC real | 403 | No ejecutado con MySQL/sesión real | Pendiente XAMPP |

## Resumen automatizado ejecutado

```text
Seguridad:                 28 / 28
Catálogos:                 32 / 32
Inventario:                37 / 37
Correo y cookies:          39 / 39
Archivos y evidencias:     40 / 40
Dashboard e informes:      56 / 56
Pruebas rápidas:           86 / 86
---------------------------------
Total:                    318 / 318
Fallos:                         0
```

Las 56 comprobaciones de la suite de informes no equivalen exactamente a las 56 filas de esta matriz: la suite contiene aserciones técnicas agrupadas, mientras la matriz documenta casos funcionales, de integración y pendientes.
