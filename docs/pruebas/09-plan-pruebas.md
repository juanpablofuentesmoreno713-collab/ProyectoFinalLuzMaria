# Plan de pruebas — Etapa 09

## 1. Identificación

| Campo | Valor |
|---|---|
| Proyecto | SIGIMO — Sistema Integral de Gestión de Inventario y Movimientos Operativos |
| Versión sometida a prueba | 0.9.0 |
| Fecha de preparación | 27 de noviembre de 2026 |
| Alcance acumulado | Etapas 01 a 09 |
| Ejecutor automatizado | PHPUnit 11.5 |
| Base de integración | MySQL 8.4 en GitHub Actions; MySQL/MariaDB compatible en XAMPP |
| Entorno funcional sin BD | Aplicación PHP con sesiones en memoria |

## 2. Objetivo

Comprobar que los componentes críticos de SIGIMO conservan su comportamiento después de integrar los módulos de autenticación, catálogos, inventario, correo, cookies, evidencias, informes y Dashboard; verificar transacciones y concurrencia contra una base aislada; y bloquear la integración de cambios cuando fallen las verificaciones obligatorias.

## 3. Alcance de prueba

Se incluyen:

- helpers de precisión decimal, cookies, rutas, contraseñas y exportaciones;
- validadores de inventario;
- Router, Middleware, CSRF, errores HTTP y encabezados defensivos;
- esquema, semillas, restricciones e índices esenciales;
- autenticación, sesiones y RBAC;
- CRUD y reglas de catálogos;
- entradas, salidas, transferencias, idempotencia y anulaciones;
- rollback y concurrencia sobre existencias;
- tokens de recuperación y transporte local de correo;
- carga, descarga, integridad y baja de evidencias;
- consultas y exportación CSV de informes;
- regresión mediante los 318 chequeos CLI acumulados;
- sintaxis PHP y JavaScript;
- auditoría estática y auditoría de dependencias.

No se incluyen como pruebas locales ejecutadas en el entorno de construcción:

- SMTP real;
- FTPS real;
- apertura visual de XLSX y PDF;
- navegador gráfico;
- despliegue en producción;
- ejecución remota de GitHub Actions antes de publicar el repositorio.

## 4. Enfoque

### 4.1 Pruebas unitarias

Aíslan lógica determinista y no requieren MySQL, red ni servicios externos. Deben ejecutar en PHP 8.2 y 8.4.

### 4.2 Pruebas funcionales

Construyen la aplicación con Router, Middleware, sesión en memoria y respuestas HTTP. No acceden a MySQL.

### 4.3 Pruebas de integración

Usan el esquema y las semillas reales sobre una base cuyo nombre termina obligatoriamente en `_test`. Verifican servicios, DAO, PDO, transacciones, bloqueos y almacenamiento local privado.

### 4.4 Regresión acumulada

Conserva los chequeos CLI de las etapas anteriores. No sustituyen PHPUnit; sirven como una segunda red de detección.

### 4.5 Integración continua

GitHub Actions ejecuta:

1. calidad en PHP 8.2;
2. calidad en PHP 8.4;
3. integración en PHP 8.2 con MySQL 8.4;
4. revisión de dependencias en Pull Requests.

## 5. Criterios de entrada

Antes de ejecutar:

- código disponible en una rama de trabajo;
- `composer.json` y `composer.lock` consistentes;
- dependencias instaladas;
- extensiones PHP requeridas;
- Node.js disponible para `node --check`;
- base exclusiva de pruebas creada;
- variables `TEST_DB_*` configuradas;
- directorios temporales escribibles;
- ningún secreto real dentro del repositorio.

## 6. Criterios de salida

Una entrega puede proponerse para integración cuando:

- lint PHP y JavaScript terminan sin fallos;
- auditoría estática termina sin errores;
- `composer audit --locked` no informa vulnerabilidades aplicables;
- las 318 comprobaciones heredadas pasan;
- las suites PHPUnit unitarias y funcionales pasan en PHP 8.2 y 8.4;
- las 25 pruebas de integración pasan con MySQL;
- la prueba concurrente confirma una sola salida y stock final no negativo;
- los artefactos JUnit quedan disponibles;
- no se publican secretos ni archivos temporales;
- las conversaciones de revisión están resueltas.

## 7. Datos y aislamiento

La base se reconstruye desde:

```text
database/schema.sql
database/seeds.sql
```

El nombre debe cumplir:

```text
^[A-Za-z0-9_]+_test$
```

Los casos transaccionales ordinarios ejecutan un `ROLLBACK` al finalizar. Las pruebas que necesitan comprobar `COMMIT`, rollback interno o varias conexiones reconstruyen el esquema antes de ejecutarse.

Los servicios externos se sustituyen por:

```text
Correo     → LogMailer en storage/temp/test-mail
Evidencias → LocalStorageService en storage/temp/test-remote
```

## 8. Prioridades

| Prioridad | Riesgo | Casos principales |
|---|---|---|
| Crítica | Stock negativo o movimiento parcial | INT-MOV-01 a INT-MOV-05, INT-CON-01 |
| Crítica | Acceso no autorizado | FUN-02 a FUN-05, INT-AUTH-01 a INT-AUTH-04 |
| Alta | Contraseña o token comprometido | UNI-PAS-01 a UNI-PAS-04, INT-PWD-01 a INT-PWD-03 |
| Alta | Integridad de evidencias | UNI-PTH-01 a UNI-PTH-04, INT-EVI-01 a INT-EVI-02 |
| Alta | Datos duplicados o bajas inválidas | INT-CAT-01 a INT-CAT-04 |
| Media | Exportación insegura | UNI-XLS-01 a UNI-XLS-03, INT-REP-02 |
| Media | Regresión HTTP | FUN-01 a FUN-08 |

## 9. Comandos

### Calidad

```powershell
composer validate --strict --no-check-publish
composer install
composer lint:php
composer lint:js
composer security:scan
composer security:dependencies
composer test:legacy
composer test:unit
composer test:functional
```

### Integración

```powershell
Copy-Item .env.testing.example .env.testing
php bin/test-db-reset.php
composer test:integration
```

### Ejecución completa

```powershell
composer test
```

## 10. Evidencias

Se consideran evidencias válidas:

- salida de consola con código de retorno;
- reportes JUnit XML;
- JSON de `composer audit`;
- logs saneados;
- artefactos publicados por GitHub Actions;
- matriz de pruebas actualizada;
- checksum del entregable.

Una prueba no debe marcarse como aprobada solo porque exista su código. Debe existir una ejecución verificable en el entorno que corresponda.

## 11. Riesgos y mitigaciones

| Riesgo | Mitigación |
|---|---|
| Ejecutar el reset sobre producción | Sufijo `_test` obligatorio |
| Compartir una conexión PDO después de `fork` | Liberar conexión padre y abrir una por trabajador |
| Falso éxito por prueba omitida | Reset previo y verificadores posteriores en el job MySQL |
| Dependencia vulnerable | `composer audit`, Dependency Review y Dependabot |
| Secreto en artefactos | Logger con redacción y lista limitada de archivos publicados |
| Prueba inestable por fechas | Zona horaria de pruebas y entradas controladas |
| Doble carga o doble movimiento | Claves de idempotencia y restricciones únicas |

## 12. Responsabilidades

- **Autor del cambio:** agrega pruebas y reproduce el fallo corregido.
- **Revisor:** valida alcance, seguridad y evidencia.
- **GitHub Actions:** ejecuta checks obligatorios.
- **Administrador del repositorio:** configura Rulesets y checks requeridos.
- **Responsable de despliegue:** ejecuta pruebas posteriores a publicación en la Etapa 10.
