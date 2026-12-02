# Correcciones derivadas de la Etapa 09

## FIX-09-001 — Precisión decimal en desactivaciones

### Archivos

```text
app/Services/ProductService.php
app/Services/WarehouseService.php
```

### Problema

El stock total proveniente de MySQL `DECIMAL(15,3)` se convertía a `float` para compararlo con cero.

### Riesgo

Un decimal de gran magnitud o con precisión relevante podía redondearse y producir una decisión incorrecta.

### Solución

```php
Decimal::compare((string) $totalStock, '0.000') > 0
```

## FIX-09-002 — Precisión decimal en Dashboard

### Archivo

```text
app/DAO/DashboardDAO.php
```

### Problema

La clasificación de stock bajo convertía las existencias globales a `float`.

### Solución

La comparación usa `Decimal::compare()`.

## FIX-09-003 — Fórmula precedida por salto de línea

### Archivo

```text
app/Helpers/SpreadsheetSanitizer.php
```

### Problema

`normalize()` convertía retorno de carro a salto de línea, pero el patrón de neutralización no incluía `\n`.

### Caso de regresión

```text
\r=1
```

Después de normalizar:

```text
\n=1
```

Ahora el valor recibe un apóstrofo inicial antes de exportarse.

## FIX-09-004 — Conexión PDO heredada por procesos concurrentes

### Archivo

```text
tests/Integration/ConcurrencyIntegrationTest.php
```

### Problema

Abrir una conexión PDO antes de `pcntl_fork()` permite que el descriptor del socket MySQL sea heredado por los procesos hijo. El cierre o uso de ese descriptor puede afectar la conexión del proceso padre y volver inestable la prueba.

### Solución

La prueba libera las referencias a PDO antes del `fork`; cada trabajador crea un objeto `Database` nuevo y el padre vuelve a conectarse después de esperar a ambos procesos. De este modo, las dos salidas se ejecutan con conexiones realmente independientes.

## FIX-09-005 — Ejecución de PHPUnit en Windows

### Archivo

```text
bin/run-phpunit.php
```

### Problema

Los proxies `vendor/bin/phpunit` y `phpunit.bat` requieren formas distintas de ejecución en Windows. Invocar todos los candidatos como un binario directo podía fallar en XAMPP aunque PHPUnit estuviera instalado.

### Solución

El lanzador detecta scripts PHP, archivos PHAR, archivos BAT/CMD y ejecutables; utiliza `PHP_BINARY` para proxies PHP y `cmd.exe /C` para archivos por lotes. También localiza una instalación global mediante `where.exe`.

## Verificación

- Pruebas heredadas: 318/318.
- Nueva lógica unitaria y funcional: 36/36 mediante arnés local.
- Sintaxis PHP: 226 archivos, 0 fallos.
- Sintaxis JavaScript: 13 archivos, 0 fallos.
- Auditoría estática: 0 errores.
