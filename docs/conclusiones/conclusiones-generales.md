# Conclusiones generales de SIGIMO

SIGIMO se desarrolló de manera incremental desde el análisis hasta la preparación de publicación. La versión 1.0.0 integra una arquitectura MVC/N-Capas en PHP nativo, persistencia relacional mediante PDO, autorización RBAC, operaciones de inventario transaccionales, servicios de correo, gestión de evidencias, informes, pruebas y herramientas operativas.

El núcleo de inventario conserva la integridad mediante movimientos confirmados, bloqueos, operaciones atómicas, aritmética decimal e idempotencia. Las anulaciones no borran el historial: generan compensaciones auditables.

La seguridad no depende de ocultar controles visuales. Cada operación valida sesión, permiso, CSRF, datos y reglas en el servidor. Las credenciales se externalizan, las contraseñas se protegen mediante hash, los tokens se almacenan mediante HMAC y los archivos se confinan fuera del directorio público.

La automatización de pruebas y CI establece una base para detectar regresiones. Aun así, la verificación definitiva requiere ejecutar PHPUnit e integración contra la infraestructura real, además de pruebas de aceptación con usuarios.

La Etapa 10 transforma el código acumulado en un entregable operable: añade configuración de producción, mantenimiento, HTTPS, permisos, respaldo, restauración, release, rollback y manuales. Esto no equivale a afirmar que existe una publicación real. La condición de “sistema publicado” solo se cumple cuando un servidor autorizado, un dominio y los servicios externos han sido configurados y el checklist posterior termina correctamente.

Como trabajo futuro se recomienda:

- incorporar análisis antimalware para evidencias;
- evaluar SFTP u otro adaptador cuando el entorno lo requiera;
- centralizar logs y métricas;
- agregar alertas y monitoreo sintético;
- ejecutar pruebas de carga;
- revisar accesibilidad;
- formalizar recuperación ante desastre;
- mantener dependencias y plataforma actualizadas.

El proyecto demuestra la integración coherente de los conceptos de Desarrollo de Plataformas Web y ofrece una base extensible para un entorno académico o para una adaptación institucional sujeta a revisión de seguridad, infraestructura y procesos.
