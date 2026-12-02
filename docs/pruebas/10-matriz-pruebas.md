# Matriz de pruebas — Etapa 10

## Estados

- **EJECUTADA - OK:** realizada en el entorno de construcción con resultado satisfactorio.
- **EJECUTADA - DETECCIÓN CORRECTA:** el control debía rechazar una configuración incompleta y lo hizo.
- **IMPLEMENTADA - PENDIENTE SERVIDOR:** requiere infraestructura o servicios reales.
- **CONFIGURADA - NO EJECUTADA:** preparada para CI o producción, pero aún no ejecutada allí.

| ID | Descripción | Entrada o procedimiento | Resultado esperado | Resultado obtenido | Estado |
|---|---|---|---|---|---|
| DEP-UNIT-01 | Versión final | Revisar `VERSION` y `config/app.php` | `1.0.0` | `1.0.0` | EJECUTADA - OK |
| DEP-UNIT-02 | Configuración productiva | `deployment-test.php` | Valores y archivos obligatorios | 87 comprobaciones, 0 fallos | EJECUTADA - OK |
| DEP-UNIT-03 | Apache HTTPS | Inspección automatizada | `public/`, TLS, HSTS y límites | Configuración detectada | EJECUTADA - OK |
| DEP-UNIT-04 | PHP de producción | Inspección automatizada | Errores ocultos, sesiones y OPcache | Configuración detectada | EJECUTADA - OK |
| DEP-UNIT-05 | Respaldo | `bash -n` y simulación | Dump, evidencia, manifiesto y SHA | 3/3 controles operativos | EJECUTADA - OK |
| DEP-UNIT-06 | Deploy | `bash -n` y repositorio temporal | Cambio atómico | `current` cambió a la release nueva | EJECUTADA - OK |
| DEP-UNIT-07 | Auto-rollback | Post-check simulado con código 77 | Volver a la release anterior | Release anterior restaurada | EJECUTADA - OK |
| DEP-UNIT-08 | Rollback protegido | Fallo del post-check del rollback | Recuperar destino original | Destino original restaurado | EJECUTADA - OK |
| DEP-UNIT-09 | Restauración fallida | Cliente MySQL simulado con error | Mantener 503 activo | `maintenance.flag` conservado | EJECUTADA - OK |
| DEP-APP-01 | Health privado | Arnés funcional | No exponer PHP, entorno o versión | 5 comprobaciones correctas | EJECUTADA - OK |
| DEP-APP-02 | Mantenimiento web | Arnés funcional y HTTP | HTML 503, `Retry-After`, noindex | Correcto | EJECUTADA - OK |
| DEP-APP-03 | Mantenimiento API | Arnés funcional y HTTP | JSON 503 y `maintenance_mode` | Correcto | EJECUTADA - OK |
| DEP-HTTP-01 | Ciclo HTTP local | Servidor integrado de PHP | Login, redirección, headers y 503 | 13/13 | EJECUTADA - OK |
| DEP-PHP-01 | Sintaxis PHP | `php bin/lint-php.php` | 0 errores | 232 archivos, 0 errores | EJECUTADA - OK |
| DEP-JS-01 | Sintaxis JavaScript | `php bin/lint-js.php --required` | 0 errores | 13 archivos, 0 errores | EJECUTADA - OK |
| DEP-BASH-01 | Sintaxis Bash | `bash -n` | 0 errores | 4 scripts, 0 errores | EJECUTADA - OK |
| DEP-YAML-01 | YAML | PyYAML | 0 errores | 5 archivos, 0 errores | EJECUTADA - OK |
| DEP-SEC-01 | Auditoría estática | `php bin/security-audit.php` | 0 errores | 0 errores | EJECUTADA - OK |
| DEP-LEG-01 | Regresión acumulada | Suites CLI | Todas correctas | 405/405 | EJECUTADA - OK |
| DEP-CONF-01 | Rechazo de plantilla | `check-production --env=.env.production.example` | Fallar por marcadores y faltantes | 20 errores detectados, exit 1 | EJECUTADA - DETECCIÓN CORRECTA |
| DEP-APACHE-01 | Configuración Apache | `apachectl configtest` adaptado | `Syntax OK` | No ejecutado | IMPLEMENTADA - PENDIENTE SERVIDOR |
| DEP-TLS-01 | Certificado | Navegador/OpenSSL/Certbot | Certificado válido | No ejecutado | IMPLEMENTADA - PENDIENTE DOMINIO |
| DEP-TLS-02 | Renovación | `certbot renew --dry-run` | Éxito | No ejecutado | IMPLEMENTADA - PENDIENTE SERVIDOR |
| DEP-POST-01 | Post-deploy público | `post-deploy-check.php` | 0 errores | No ejecutado contra URL real | IMPLEMENTADA - PENDIENTE SERVIDOR |
| DEP-DB-01 | Configuración con DB | `check-production.php --db` | Conexión y tablas correctas | No ejecutado | IMPLEMENTADA - PENDIENTE MYSQL |
| DEP-FTP-01 | Configuración con FTPS | `check-production.php --storage` | Login y listado correctos | No ejecutado | IMPLEMENTADA - PENDIENTE FTPS |
| DEP-MAIL-01 | SMTP | `send-test-email.php` | Entrega controlada | No ejecutado | IMPLEMENTADA - PENDIENTE SMTP |
| DEP-BKP-01 | Backup real | `backup.sh` contra MySQL | Dump, hash y copia externa | Solo simulación ejecutada | IMPLEMENTADA - PENDIENTE MYSQL |
| DEP-BKP-02 | Restore real | Entorno aislado | Datos y evidencias recuperados | Solo fallo controlado simulado | IMPLEMENTADA - PENDIENTE MYSQL |
| DEP-PWSH-01 | Scripts Windows | Analizador PowerShell | Sintaxis válida | PowerShell no disponible | CONFIGURADA - NO EJECUTADA |
| DEP-CI-01 | Paquete de release | Tag `v1.0.0` | `.tar.gz` reproducible y SHA-256 | Workflow preparado | CONFIGURADA - NO EJECUTADA |
| DEP-PUB-01 | Publicación funcional | Checklist completo | Servicio accesible por HTTPS | No existe acceso al servidor | IMPLEMENTADA - PENDIENTE SERVIDOR |

La presencia de un caso en esta matriz no implica que haya sido aprobado. El estado diferencia las comprobaciones locales de las que dependen del servidor de destino.
