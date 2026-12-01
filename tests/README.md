# Pruebas automatizadas de SIGIMO

## Suites

```text
tests/Unit/         lógica aislada sin MySQL
tests/Functional/   ciclo HTTP, Router y Middleware sin persistencia
tests/Integration/  esquema real, DAO, servicios, MySQL y almacenamiento local
tests/Support/      entorno, fixtures y utilidades compartidas
```

## Ejecución

```powershell
composer test:unit
composer test:functional
composer test:integration
composer test
```

`composer test` ejecuta primero las verificaciones acumuladas y después todas las suites PHPUnit.

## Base de datos

Copia la plantilla y configura una base exclusiva:

```powershell
Copy-Item .env.testing.example .env.testing
php bin/test-db-reset.php
```

El nombre debe terminar en `_test`. `TestDatabase` reconstruye esa base desde `database/schema.sql` y `database/seeds.sql`. Nunca apuntes las pruebas a una base operativa.

## Concurrencia

`ConcurrencyIntegrationTest` crea dos procesos con conexiones PDO independientes. Ambos intentan retirar 7 unidades de una existencia de 10. La prueba exige:

```text
1 salida confirmada
1 salida rechazada por stock insuficiente
existencia final = 3.000
ninguna existencia negativa
```

Requiere Linux o un entorno con `pcntl`. GitHub Actions la ejecuta en Ubuntu.

## Convenciones

- Un archivo por clase probada o flujo principal.
- Nombres de prueba descriptivos en inglés técnico simple.
- Fixtures únicos para evitar colisiones.
- No depender del orden de ejecución.
- No usar credenciales ni servicios reales.
- Marcar una prueba como omitida solo cuando falta una dependencia explícita.
- No convertir un fallo real en `skip`.

## Política de omisiones

`phpunit.xml` utiliza `failOnSkipped` y `failOnIncomplete`. Una prueba omitida produce un código de salida fallido; la infraestructura obligatoria no puede desaparecer sin romper CI.
