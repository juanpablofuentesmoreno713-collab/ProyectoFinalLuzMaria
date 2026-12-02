# Etapa 09 — Pruebas e integración continua

## 1. Objetivo

Verificar la versión acumulada de SIGIMO mediante pruebas unitarias, funcionales y de integración; automatizar la validación en GitHub Actions; auditar dependencias y configuración de seguridad; y corregir defectos encontrados durante la ejecución.

La versión resultante es:

```text
SIGIMO 0.9.0
```

## 2. Alcance

La etapa incorpora:

- PHPUnit 11.5 como ejecutor de pruebas.
- Configuración central en `phpunit.xml`.
- Suites `unit`, `functional` e `integration`.
- Entorno aislado mediante `.env.testing.example`.
- Reconstrucción segura de una base cuyo nombre termina en `_test`.
- Pruebas reales contra MySQL 8.4 dentro de CI.
- Prueba multiproceso de concurrencia.
- Verificaciones heredadas de las etapas 03 a 08.
- Lint PHP y JavaScript.
- Auditoría estática de secretos y configuración defensiva.
- `composer audit --locked` para vulnerabilidades conocidas.
- Dependency Review en Pull Requests.
- Dependabot para Composer y GitHub Actions.
- Reportes JUnit y artefactos de diagnóstico.
- Correcciones derivadas de la revisión.

No se simulan commits, Pull Requests ni ejecuciones remotas. Los workflows quedan listos para ejecutarse en un repositorio real.

## 3. Estrategia de pruebas

### 3.1 Pirámide aplicada

```text
                 Integración
          MySQL, archivos, concurrencia
                25 casos

             Funcionales HTTP
       Router, Middleware, CSRF, errores
                 8 casos

                Unitarias
      Helpers, validadores y seguridad
                28 casos
```

Las verificaciones CLI acumuladas permanecen como red de regresión adicional:

```text
Seguridad                 28
Catálogos                 32
Inventario                37
Correo y cookies          39
Archivos y evidencias     40
Dashboard e informes      56
Smoke HTTP                86
Total                    318
```

### 3.2 Suites PHPUnit

| Suite | Directorio | Infraestructura | Propósito |
|---|---|---|---|
| `unit` | `tests/Unit` | Ninguna | Lógica determinista y validadores |
| `functional` | `tests/Functional` | Aplicación en memoria | Solicitud, Router, Middleware y respuesta |
| `integration` | `tests/Integration` | MySQL y almacenamiento local | Persistencia, transacciones y servicios completos |

## 4. Configuración de PHPUnit

Archivo:

```text
phpunit.xml
```

Decisiones:

- Bootstrap único en `tests/bootstrap.php`.
- Caché bajo `build/phpunit-cache`.
- Fallo ante suites vacías, pruebas incompletas u omitidas, riesgos, advertencias y deprecaciones.
- Salida inesperada considerada error.
- Código fuente limitado a `app/`.
- Reporte JUnit bajo `build/logs/`.
- Entorno predeterminado `testing`.
- Transporte de correo `log`.
- Almacenamiento de evidencias local y privado.

Se eligió PHPUnit 11.5 para conservar compatibilidad con PHP 8.2. El proyecto no modifica `composer.lock` de forma manual para agregar dependencias de desarrollo: GitHub Actions instala la herramienta con `setup-php`, y `bin/run-phpunit.php` también detecta una instalación global o `tools/phpunit.phar`.

## 5. Entorno de pruebas

Plantilla:

```text
.env.testing.example
```

Variables principales:

```dotenv
APP_ENV=testing
APP_DEBUG=false
APP_URL=http://127.0.0.1
APP_KEY=testing-key-change-me-0123456789abcdef

TEST_DB_HOST=127.0.0.1
TEST_DB_PORT=3306
TEST_DB_DATABASE=sigimo_test
TEST_DB_USERNAME=sigimo_test
TEST_DB_PASSWORD=sigimo_test

MAIL_TRANSPORT=log
MAIL_LOG_PATH=storage/temp/test-mail
EVIDENCE_STORAGE_DRIVER=local
EVIDENCE_LOCAL_ROOT=storage/temp/test-remote
```

### Protección contra pérdida de datos

`TestDatabase::requireSafeDatabaseName()` exige:

```text
^[A-Za-z0-9_]+_test$
```

Por ejemplo:

```text
sigimo_test       permitido
sigimo_ci_test    permitido
sigimo            rechazado
produccion        rechazado
```

El comando:

```powershell
php bin/test-db-reset.php
```

realiza:

1. Validación del nombre.
2. Conexión PDO.
3. Ejecución de `database/schema.sql` sin las directivas `CREATE DATABASE` y `USE`.
4. Ejecución de `database/seeds.sql`.
5. Confirmación del número de tablas.

## 6. Soporte de pruebas

### `TestEnvironment`

Carga `.env.testing`, aplica valores seguros y mapea `TEST_DB_*` a `DB_*` para reutilizar la configuración de producción.

### `SqlScriptRunner`

Divide scripts SQL respetando:

- comillas simples;
- comillas dobles;
- identificadores entre acentos graves;
- comentarios de línea;
- comentarios de bloque;
- puntos y coma dentro de cadenas.

### `TestDatabase`

Centraliza la conexión y reconstrucción del esquema. No permite una base que no termine en `_test`.

### `DatabaseTestCase`

Prepara:

- PDO;
- `Database`;
- `Container`;
- sesiones en memoria;
- CSRF;
- Logger;
- Mailer local;
- almacenamiento local;
- fixtures.

Las pruebas ordinarias se encapsulan en una transacción externa y realizan `ROLLBACK` al terminar. Los casos que necesitan comprobar commits, rollbacks internos o conexiones concurrentes desactivan esa transacción y reconstruyen el esquema.

### `FixtureFactory`

Genera usuarios, categorías, productos, almacenes y existencias con identificadores únicos.

## 7. Pruebas unitarias

### Aritmética decimal

Comprueba:

- suma exacta;
- resta exacta;
- comparación sin `float`;
- escala fija;
- rechazo de negativos;
- rechazo de formatos exponenciales.

### Política de contraseñas

Comprueba:

- longitud;
- mayúsculas, minúsculas, números y símbolos;
- exclusión del correo y nombre;
- generación y verificación del hash.

### Cookies

Comprueba:

- creación firmada;
- lectura;
- detección de manipulación;
- caducidad;
- `HttpOnly`;
- `SameSite`;
- requisito `Secure` para `SameSite=None`.

### Rutas de archivos

Comprueba:

- rutas relativas;
- bloqueo de `..`;
- bloqueo de rutas absolutas;
- bloqueo de unidades de Windows y protocolos;
- normalización de segmentos.

### Exportaciones

Comprueba la neutralización de:

```text
=
+
-
@
tabulador
retorno de carro
salto de línea
```

### Validación de inventario

Comprueba cantidades, tipos, fechas y claves de idempotencia.

### Ejecución de SQL

Comprueba que el parser no divida cadenas que contienen `;`.

### Protección de la base de pruebas

Comprueba que un nombre terminado en `_test` sea aceptado y que un nombre semejante a producción sea rechazado antes de ejecutar `schema.sql`.

## 8. Pruebas funcionales

`ApplicationSecurityTest` crea la aplicación con sesiones en memoria y sin MySQL.

Escenarios:

- página de acceso disponible;
- encabezados defensivos;
- redirección de páginas privadas;
- respuesta JSON `401` para APIs privadas;
- emisión y reutilización del token CSRF de sesión;
- rechazo de mutación sin CSRF;
- error `404` uniforme;
- error `405` con `Allow`;
- `X-Request-Id` por solicitud.

## 9. Pruebas de integración con MySQL

### Esquema

- Tablas mínimas.
- Motor InnoDB.
- Unicidad producto-almacén.
- Roles y permisos iniciales.
- Asignación completa del Administrador.

### Catálogos

- Alta real de categoría, producto y almacén.
- Normalización de SKU y código.
- Bitácora.
- SKU duplicado.
- Categoría con productos activos.
- Producto con existencias.

### Autenticación y RBAC

- Login válido.
- Login inválido con mensaje genérico.
- Registro de intentos.
- Sesión autenticada.
- Permisos del rol.
- Logout.
- Rechazo por Middleware de un usuario autenticado sin el permiso requerido.

### Movimientos

- Entrada.
- Salida con stock suficiente.
- Salida con stock insuficiente.
- Rollback de cabecera, detalle y stock.
- Transferencia.
- Transferencia al mismo almacén.
- Idempotencia.
- Anulación compensatoria.
- Snapshots y folios.

### Concurrencia

Dos procesos y dos conexiones PDO independientes intentan retirar 7 unidades de una existencia de 10.

Resultado requerido:

```text
trabajador A o B: confirmado
trabajador restante: conflicto por stock
stock final: 3.000
movimientos SALIDA: 1
stock negativo: imposible
```

### Conexiones después de `fork`

La prueba libera la conexión PDO abierta por el proceso padre antes de `pcntl_fork()`. Cada trabajador abre un socket MySQL propio y el padre vuelve a conectarse al terminar. Esto evita compartir una conexión heredada entre procesos y hace que el escenario represente dos solicitudes independientes.


### Contraseñas

- Token emitido por correo local.
- Solo HMAC persistido.
- Token válido.
- Consumo de un solo uso.
- Contraseña actualizada.
- Token expirado.
- Correo inexistente sin token ni revelación.

### Evidencias

- Movimiento real.
- Carga de PNG válido.
- MIME y SHA-256.
- Archivo en almacenamiento privado.
- Descarga íntegra.
- Baja lógica.
- Rechazo de duplicado.

### Informes

- Inventario filtrado con datos reales.
- Resumen y paginación.
- CSV con BOM.
- Respeto de filtros.
- Registro de exportación.
- Neutralización de datos de texto.

## 10. Integración continua

Workflow principal:

```text
.github/workflows/ci.yml
```

### Trabajo `quality`

Matriz:

```text
PHP 8.2
PHP 8.4
```

Pasos:

1. Checkout sin persistir credenciales.
2. Instalación de PHP y extensiones.
3. Instalación de Composer 2 y PHPUnit 11.5.
4. Node.js 22 mediante `actions/setup-node@v7`, sin caché automática de paquetes.
5. `composer validate --strict`.
6. `composer install` desde el lock.
7. Lint PHP.
8. Lint JavaScript.
9. Auditoría estática.
10. `composer audit --locked`.
11. 318 pruebas heredadas.
12. PHPUnit unitario.
13. PHPUnit funcional.
14. Publicación de JUnit y auditoría.

### Trabajo `integration-mysql`

Se ejecuta únicamente después de que ambos trabajos de calidad terminan correctamente.

Infraestructura:

```text
Ubuntu
PHP 8.2
MySQL 8.4
pdo_mysql
pcntl
```

Pasos:

1. Servicio MySQL con health check.
2. Instalación de dependencias.
3. Reinicio seguro del esquema.
4. PHPUnit de integración.
5. Verificadores acumulados con `--db`.
6. Publicación de reportes JUnit y logs.

Una falla obligatoria detiene el workflow.

## 11. Revisión de dependencias

Archivos:

```text
.github/workflows/dependency-review.yml
.github/dependency-review-config.yml
.github/dependabot.yml
```

Controles:

- Fallo desde severidad moderada.
- Lista explícita de licencias permitidas para las dependencias actuales.
- Resumen visible en el log del check sin solicitar permisos de escritura sobre el Pull Request.
- Actualizaciones semanales de Composer.
- Actualizaciones semanales de acciones.
- `composer audit --locked` en cada push y PR.

Dependency Review depende de que el repositorio tenga el grafo de dependencias disponible. En repositorios privados puede requerir GitHub Advanced Security según el plan de la organización.

## 12. Auditoría estática

Comando:

```powershell
composer security:scan
```

Revisa:

- archivos obligatorios;
- reglas de `.gitignore`;
- ausencia de `.env`;
- archivos sensibles bajo `public/`;
- funciones PHP de alto riesgo;
- patrones de secretos de alta confianza;
- preparaciones nativas PDO;
- modo de errores PDO;
- CSP;
- cookies Secure;
- CSRF;
- RBAC;
- validez de Composer;
- correspondencia de `composer.lock`;
- plantillas sin contraseñas.

## 13. Correcciones realizadas

### Precisión decimal

Se eliminaron conversiones a `float` en:

```text
app/Services/ProductService.php
app/Services/WarehouseService.php
app/DAO/DashboardDAO.php
```

Ahora se usa:

```php
Decimal::compare($valor, '0.000')
```

Esto conserva la precisión de `DECIMAL(15,3)`.

### Fórmulas con salto de línea

`SpreadsheetSanitizer` convertía `\r` a `\n` antes de comprobar el primer carácter, pero el patrón no incluía `\n`. La prueba nueva detectó el caso y se amplió la neutralización.

### Concurrencia y PDO

La prueba multiproceso ahora elimina la conexión PDO del proceso padre antes del `fork` y la recrea al finalizar. La corrección evita sockets MySQL compartidos entre procesos.


### Compatibilidad del lanzador en Windows

`bin/run-phpunit.php` distingue entre el proxy PHP de Composer, `phpunit.phar`, `phpunit.bat` y una instalación global. De este modo puede ejecutarse desde XAMPP/PowerShell sin depender de la asociación de archivos del sistema.


## 14. Comandos locales

### Calidad sin MySQL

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

### Todo

```powershell
composer test
```

## 15. Errores frecuentes

### No se encontró PHPUnit

Instala PHPUnit 11.5 globalmente, usa `tools/phpunit.phar` o define:

```powershell
$env:PHPUNIT_BINARY='C:\ruta\phpunit.bat'
```

### La base no termina en `_test`

Corrige:

```dotenv
TEST_DB_DATABASE=sigimo_test
```

### `pdo_mysql` ausente

Habilita en `php.ini`:

```ini
extension=pdo_mysql
```

Reinicia Apache o abre una nueva terminal.

### Concurrencia omitida en Windows

Es normal cuando `pcntl` no está disponible. No elimines la prueba: GitHub Actions la ejecuta en Linux.

### Dependency Review no inicia

Activa el grafo de dependencias. Para un repositorio privado verifica la disponibilidad de GitHub Advanced Security.

### `composer audit` no puede consultar avisos

Comprueba conectividad saliente. No conviertas el fallo en éxito silencioso; registra y resuelve la indisponibilidad del servicio.

## 16. Criterios de aceptación

- `phpunit.xml` disponible.
- Tres suites separadas.
- Entorno de prueba documentado.
- Base exclusiva protegida por sufijo.
- Casos mínimos del proyecto cubiertos.
- Integración real con MySQL definida.
- Concurrencia con conexiones independientes.
- GitHub Actions falla ante pruebas obligatorias.
- Composer audit obligatorio.
- Dependency Review y Dependabot configurados.
- JUnit publicado como artefacto.
- Secretos excluidos.
- Correcciones documentadas.
- Resultados ejecutados y pendientes diferenciados.

## 17. Issues sugeridos

```text
# CI-01 Configurar PHPUnit y bootstrap de pruebas
# CI-02 Crear fixtures y base MySQL aislada
# CI-03 Probar transacciones y concurrencia
# CI-04 Agregar pruebas de autenticación y RBAC
# CI-05 Probar tokens y correo local
# CI-06 Probar evidencias e informes
# CI-07 Configurar GitHub Actions
# CI-08 Agregar auditoría de dependencias
# CI-09 Corregir precisión decimal
# CI-10 Corregir neutralización de fórmulas
```

## 18. Commits sugeridos

```text
test: configurar PHPUnit y suites automatizadas
test: agregar integración real con MySQL
test: validar concurrencia de movimientos
ci: agregar workflow de calidad e integración
security: agregar auditoría de dependencias
fix: conservar precisión decimal en existencias
fix: neutralizar fórmulas precedidas por salto de línea
docs: documentar estrategia de pruebas y CI
```

## 19. Resultados obtenidos en el entorno de construcción

Fecha de verificación:

```text
27 de noviembre de 2026
```

Entorno disponible:

```text
PHP 8.4.24 CLI NTS
Node.js 22.16.0
Debian GNU/Linux 13
Composer no disponible
PDO sin controladores instalados
pdo_mysql no disponible
MySQL/MariaDB no disponible
```

### 19.1 Verificaciones ejecutadas

| Verificación | Resultado real |
|---|---:|
| Regresión heredada de seguridad | 28/28 |
| Regresión heredada de catálogos | 32/32 |
| Regresión heredada de inventario | 37/37 |
| Regresión heredada de correo y cookies | 39/39 |
| Regresión heredada de archivos y evidencias | 40/40 |
| Regresión heredada de Dashboard e informes | 56/56 |
| Pruebas rápidas HTTP | 86/86 |
| **Total de regresión CLI** | **318/318** |
| Métodos unitarios ejecutados mediante arnés local de compatibilidad | 28/28 |
| Métodos funcionales ejecutados mediante arnés local de compatibilidad | 8/8 |
| Sintaxis PHP | 226 archivos, 0 errores |
| Sintaxis JavaScript | 13 archivos, 0 errores |
| Auditoría estática propia | 0 errores |
| Archivos YAML analizados | 4, sin errores de parseo |
| `composer.json` y `composer.lock` | JSON válido y `content-hash` coincidente |
| `phpunit.xml` | XML válido |

El arnés temporal utilizado para las 36 pruebas unitarias y funcionales se mantuvo fuera del proyecto y no sustituye una ejecución oficial de PHPUnit. Sirvió para cargar las clases, invocar los métodos de prueba y comprobar sus aserciones básicas en un entorno donde no estaban disponibles Composer ni PHPUnit.

### 19.2 Verificaciones pendientes

No se ejecutaron en este entorno:

- `composer validate --strict --no-check-publish`;
- `composer install`;
- `composer audit --locked --no-interaction`;
- las 36 pruebas unitarias y funcionales mediante el binario oficial de PHPUnit 11.5;
- las 25 pruebas de integración mediante PHPUnit y MySQL;
- la prueba multiproceso con dos conexiones PDO reales;
- los workflows de GitHub Actions;
- Dependency Review dentro de un Pull Request real.

Estas verificaciones quedan configuradas como checks obligatorios. No se presentan como aprobadas hasta que se ejecuten en XAMPP o GitHub Actions.

### 19.3 Resultado de la etapa

```text
Código y configuración de pruebas: IMPLEMENTADOS
GitHub Actions: CONFIGURADO, NO EJECUTADO
Regresión CLI local: 318/318 APROBADA
Lógica unitaria/funcional con arnés local: 36/36 EJECUTADA
Integración MySQL: 25 CASOS DEFINIDOS, PENDIENTES
Auditoría estática: 0 ERRORES
Auditoría de dependencias Composer: PENDIENTE
```

El detalle reproducible se conserva en:

```text
docs/pruebas/09-resultados-verificacion.txt
docs/pruebas/09-matriz-pruebas.md
```
