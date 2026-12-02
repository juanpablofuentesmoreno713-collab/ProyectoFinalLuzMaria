# SIGIMO — Etapa 08: Dashboard e informes

**Versión acumulada:** 0.8.0  
**Entregable:** módulo de análisis con indicadores, gráficas, filtros y exportaciones  
**Tecnologías principales:** PHP 8.2+, PDO, MySQL/MariaDB, Bootstrap 5, Fetch API, Chart.js, PhpSpreadsheet, Dompdf y `fputcsv()`.

---

## 1. Objetivo de la etapa

Incorporar a SIGIMO una capa de consulta analítica que utilice exclusivamente datos persistidos en el sistema para:

1. Presentar indicadores operativos del inventario.
2. Graficar entradas, salidas y transferencias por fecha.
3. Mostrar la distribución actual del valor del inventario por almacén.
4. Exponer los últimos movimientos y las alertas de abastecimiento.
5. Generar los doce informes definidos para el proyecto.
6. Aplicar filtros dinámicos y paginación sin recargar la página.
7. Exportar los resultados filtrados a CSV, Excel y PDF.
8. Mantener RBAC, validación, consultas preparadas, auditoría y protección de datos.
9. Limitar rangos y cantidades para reducir consultas o exportaciones abusivas.
10. Neutralizar contenidos que pudieran interpretarse como fórmulas en CSV o Excel.

El Dashboard y los informes no usan arreglos de demostración ni métricas simuladas. Las respuestas se construyen a partir de `productos`, `categorias`, `almacenes`, `existencias`, `movimientos`, `detalle_movimientos`, `usuarios`, `evidencias` y `bitacora`.

---

## 2. Alcance funcional

### 2.1 Dashboard

La ruta `/dashboard` presenta:

- productos activos;
- categorías activas;
- almacenes activos;
- usuarios activos;
- evidencias activas;
- valor referencial actual del inventario;
- productos con stock global bajo;
- productos agotados globalmente;
- serie diaria de entradas, salidas y transferencias;
- distribución del valor actual por almacén;
- últimos movimientos confirmados o anulados;
- responsable y cantidad total de cada movimiento;
- número de evidencias activas asociadas;
- alertas de productos agotados o debajo del mínimo.

El periodo de las gráficas de movimientos se puede filtrar mediante fecha inicial y final. Las métricas actuales de productos, existencias, almacenes, usuarios y evidencias no se alteran por el periodo, porque representan el estado vigente del sistema.

### 2.2 Informes

El módulo `/reportes` incorpora los siguientes informes:

| ID | Informe | Finalidad |
|---|---|---|
| `catalogo-productos` | Catálogo de productos | Productos, categoría, unidad, precio, mínimo, estado y existencia acumulada. |
| `inventario-general` | Inventario general | Existencia consolidada de cada producto en todos los almacenes activos. |
| `inventario-almacen` | Inventario por almacén | Combinaciones de producto y almacén con cantidad, estado y valor. |
| `existencias-categoria` | Existencias por categoría | Cantidad, productos, almacenes con stock y valor agrupados por categoría. |
| `stock-bajo` | Productos con stock bajo | Combinaciones con cantidad positiva igual o inferior al mínimo. |
| `agotados` | Productos agotados | Combinaciones activas de producto y almacén con cantidad cero. |
| `entradas` | Historial de entradas | Entradas con folio, fecha, destino, productos, cantidades, usuario y evidencias. |
| `salidas` | Historial de salidas | Salidas con folio, fecha, origen, productos, cantidades, usuario y evidencias. |
| `transferencias` | Historial de transferencias | Transferencias con origen, destino, productos, cantidades, usuario y evidencias. |
| `kardex` | Kardex por producto | Deltas y saldos por producto, almacén y movimiento. |
| `valor-inventario` | Valor referencial del inventario | Cantidades y valor actual agrupados por almacén y producto. |
| `bitacora` | Bitácora de operaciones | Eventos de seguridad y operación con filtros administrativos. |

### 2.3 Exportaciones

Cada informe autorizado puede exportarse a:

- **CSV:** generado con `fputcsv()` y marca UTF-8 BOM.
- **Excel:** generado con PhpSpreadsheet en formato `.xlsx`.
- **PDF:** generado con Dompdf en A4 horizontal.

Los tres formatos incluyen:

- título y descripción;
- fecha y hora de generación;
- filtros aplicados;
- columnas del informe;
- conjunto completo permitido por el límite de exportación;
- resumen y totales cuando correspondan.

### 2.4 Fuera del alcance

- Cubos OLAP o almacén de datos separado.
- Informes programados por correo.
- Exportaciones en segundo plano.
- Edición de consultas SQL desde la interfaz.
- Diseñador libre de informes.
- Gráficas almacenadas como imágenes dentro de los archivos exportados.
- Comparación multimoneda.
- Firma digital de los archivos exportados.

---

## 3. Arquitectura

```mermaid
flowchart LR
    B[Navegador] -->|Sesión + Fetch| R[Router]
    R --> M[AuthMiddleware + PermissionMiddleware]
    M --> DC[DashboardController]
    M --> RC[ReportController]
    DC --> DS[DashboardService]
    RC --> RS[ReportService]
    RC --> RES[ReportExportService]
    DS --> DD[DashboardDAO]
    RS --> RD[ReportDAO]
    RES --> RS
    RES --> CSV[CsvReportExporter]
    RES --> XLSX[ExcelReportExporter]
    RES --> PDF[PdfReportExporter]
    RES --> AU[AuditService]
    DD --> DB[(MySQL/MariaDB)]
    RD --> DB
    AU --> DB
    B --> CH[Chart.js]
```

### 3.1 Responsabilidades

| Componente | Responsabilidad |
|---|---|
| `DashboardDAO` | Ejecutar agregaciones reales para métricas, series, distribución y alertas. |
| `DashboardService` | Validar el periodo, completar días sin movimientos y componer la respuesta. |
| `ReportDAO` | Crear planes SQL permitidos, aplicar filtros, contar, resumir y paginar. |
| `ReportValidator` | Normalizar filtros y bloquear fechas, tipos o identificadores incorrectos. |
| `ReportService` | Definir informes, columnas, filtros, resúmenes y datasets. |
| `ReportExportService` | Elegir exportador, generar el archivo y auditar la descarga. |
| `SpreadsheetSanitizer` | Neutralizar fórmulas y sanear nombres de archivo. |
| `CsvReportExporter` | Crear CSV UTF-8 con `fputcsv()`. |
| `ExcelReportExporter` | Crear XLSX con tipos de celda explícitos. |
| `PdfReportExporter` | Crear PDF sin recursos remotos ni ejecución PHP. |
| `dashboard.js` | Consultar la API y construir métricas, tablas y gráficas. |
| `reports.js` | Gestionar filtros, paginación, tablas y descargas asíncronas. |

---

## 4. Dashboard

### 4.1 Ruta web y API

```text
GET /dashboard
GET /api/dashboard
```

Permiso:

```text
dashboard.ver
```

Parámetros opcionales de la API:

```text
date_from=AAAA-MM-DD
date_to=AAAA-MM-DD
```

Configuración:

```dotenv
DASHBOARD_DEFAULT_DAYS=30
DASHBOARD_MAX_DAYS=366
DASHBOARD_LATEST_MOVEMENTS=10
DASHBOARD_WAREHOUSE_LIMIT=12
DASHBOARD_LOW_STOCK_LIMIT=8
```

### 4.2 Criterios de cálculo

#### Productos, categorías, almacenes y usuarios

Se cuentan únicamente registros con:

```text
activo = 1
```

#### Evidencias

Se cuentan únicamente registros con:

```text
estado = ACTIVA
```

#### Valor referencial

```text
SUM(existencias.cantidad × productos.precio_unitario)
```

El valor es referencial porque utiliza el precio unitario vigente del catálogo, no un costo histórico por movimiento.

#### Stock global bajo

Un producto se considera con stock global bajo cuando:

```text
0 < suma de existencias en almacenes activos <= stock_minimo
```

#### Producto agotado globalmente

```text
suma de existencias en almacenes activos = 0
```

#### Serie diaria de movimientos

La gráfica suma `detalle_movimientos.cantidad` por fecha y tipo para movimientos `CONFIRMADO`. Los días sin operaciones se incluyen con cero para mantener una línea temporal continua.

#### Transferencias

La serie de transferencias muestra el volumen trasladado. No se suma dos veces por origen y destino, porque cada detalle representa una cantidad transferida dentro de un único movimiento.

#### Distribución por almacén

Agrupa el valor actual por almacén activo y limita el número de almacenes mostrados con `DASHBOARD_WAREHOUSE_LIMIT`.

#### Últimos movimientos

Se utilizan subconsultas agregadas para detalles y evidencias. Esto evita que una unión entre varios detalles y varias evidencias multiplique accidentalmente la cantidad total.

### 4.3 Contrato JSON resumido

```json
{
  "success": true,
  "message": "Dashboard obtenido correctamente.",
  "data": {
    "filters": {
      "date_from": "2026-10-29",
      "date_to": "2026-11-27"
    },
    "metrics": {
      "productos_activos": 120,
      "categorias_activas": 15,
      "almacenes_activos": 4,
      "usuarios_activos": 12,
      "evidencias_activas": 84,
      "valor_inventario": "245900.50",
      "stock_bajo": 8,
      "agotados": 3
    },
    "movement_series": [],
    "warehouse_distribution": [],
    "latest_movements": [],
    "low_stock_products": [],
    "generated_at": "2026-11-27T08:00:00-06:00"
  },
  "errors": []
}
```

---

## 5. Informes dinámicos

### 5.1 Rutas

```text
GET /reportes
GET /api/reportes/opciones
GET /api/reportes/{report}
GET /api/reportes/{report}/exportar?format=csv|xlsx|pdf
```

Permisos:

```text
reportes.ver
reportes.exportar
```

El informe `bitacora` exige además:

```text
bitacora.ver
```

### 5.2 Filtros disponibles

| Filtro | Descripción |
|---|---|
| `q` | Búsqueda textual limitada a 160 caracteres. |
| `date_from` | Fecha inicial en formato `AAAA-MM-DD`. |
| `date_to` | Fecha final en formato `AAAA-MM-DD`. |
| `product_id` | Identificador positivo de producto. |
| `category_id` | Identificador positivo de categoría. |
| `warehouse_id` | Identificador positivo de almacén. |
| `user_id` | Identificador positivo de usuario. |
| `status` | `all`, `active` o `inactive`. |
| `movement_type` | `all`, `ENTRADA`, `SALIDA` o `TRANSFERENCIA`. |
| `movement_status` | `all`, `BORRADOR`, `CONFIRMADO` o `ANULADO`. |
| `module` | Módulo de bitácora. |
| `action` | Acción de bitácora. |
| `page` | Página mayor o igual a uno. |
| `per_page` | Registros por página dentro del límite configurado. |

El Kardex exige `product_id`.

El rango de fechas no puede exceder:

```dotenv
REPORT_MAX_DATE_RANGE_DAYS=366
```

### 5.3 Paginación y resúmenes

La consulta de pantalla se ejecuta en tres pasos controlados:

1. `COUNT(*)` sobre la consulta derivada para conocer el total.
2. Agregaciones sobre el conjunto completo para construir el resumen.
3. `LIMIT` y `OFFSET` para recuperar solo la página solicitada.

Por ello, los totales no representan únicamente las filas visibles.

### 5.4 Opciones de filtros

`GET /api/reportes/opciones` entrega:

- catálogo de informes permitido para el usuario;
- productos;
- categorías;
- almacenes;
- usuarios activos con ID y nombre;
- módulos y acciones de bitácora cuando existe `bitacora.ver`;
- límites de paginación y exportación.

No se incluyen contraseñas, hashes, tokens, permisos, correos ni credenciales externas.

---

## 6. Exportaciones

### 6.1 Límite

```dotenv
REPORT_MAX_EXPORT_ROWS=50000
```

Cuando el conjunto filtrado supera este valor, la exportación se rechaza con un conflicto controlado. El usuario debe acotar los filtros.

### 6.2 CSV

Características:

- generado en memoria mediante `php://temp`;
- marca UTF-8 BOM;
- delimitador configurable;
- encabezados y metadatos;
- filtros y resumen;
- filas generadas mediante `fputcsv()`;
- valores peligrosos neutralizados.

Configuración:

```dotenv
REPORT_CSV_DELIMITER=,
```

Valores admitidos:

```text
,
;
tabulador
|
```

### 6.3 Excel

PhpSpreadsheet genera:

- título y descripción;
- fecha de generación;
- filtros;
- encabezado congelado;
- autofiltro;
- anchos automáticos;
- formatos numéricos para enteros, decimales y moneda;
- tipos de celda explícitos;
- resumen al final;
- orientación horizontal.

Los identificadores, folios, SKU y textos se escriben como texto, aunque comiencen por un carácter que Excel pudiera interpretar como fórmula.

### 6.4 PDF

Dompdf genera un documento:

- A4 horizontal;
- fuente DejaVu Sans;
- encabezados y filtros;
- resumen;
- tabla completa hasta el límite;
- HTML escapado;
- recursos remotos deshabilitados;
- ejecución PHP deshabilitada.

### 6.5 Nombres y descarga

Formato general:

```text
{informe}-AAAAMMDD-HHMMSS.csv
{informe}-AAAAMMDD-HHMMSS.xlsx
{informe}-AAAAMMDD-HHMMSS.pdf
```

La respuesta utiliza:

```http
Content-Disposition: attachment
Cache-Control: no-store, private
Pragma: no-cache
```

---

## 7. Prevención de inyección de fórmulas

Aplicaciones de hoja de cálculo pueden interpretar como fórmula un valor que empieza por:

```text
=
+
-
@
tabulador
retorno de carro
```

`SpreadsheetSanitizer` antepone un apóstrofo a los textos con esos prefijos. En XLSX, además, los textos se escriben con `DataType::TYPE_STRING`.

Ejemplo:

```text
=HYPERLINK("https://sitio-malicioso.example")
```

se exporta como texto visible, no como fórmula ejecutable.

Los valores numéricos definidos por el esquema del informe se conservan como números para permitir cálculos legítimos.

---

## 8. Seguridad y privacidad

### 8.1 RBAC

| Acción | Permiso |
|---|---|
| Consultar Dashboard | `dashboard.ver` |
| Consultar informes | `reportes.ver` |
| Exportar | `reportes.exportar` |
| Consultar/exportar bitácora | `bitacora.ver` adicional |

Las restricciones se aplican en las rutas del servidor. Ocultar el menú o un botón no sustituye la autorización.

### 8.2 Consultas SQL

- El usuario selecciona un ID de informe permitido; no proporciona SQL.
- Columnas, orden y agrupaciones se definen en código.
- Los valores se enlazan con PDO preparado.
- `LIMIT` y `OFFSET` se convierten a enteros validados.
- No se permite introducir nombres de tabla o columna desde la URL.

### 8.3 XSS

- Las vistas PHP escapan contenido.
- JavaScript crea o escapa contenido antes de insertarlo.
- El PDF escapa todos los valores y metadatos.
- La Content Security Policy existente continúa activa.

### 8.4 Datos personales

- La lista de usuarios usada como filtro devuelve ID y nombre, no correo.
- La bitácora solo se expone a quienes tienen `bitacora.ver`.
- Los filtros auditados no incluyen contraseñas ni tokens.
- Los archivos exportados deben tratarse como documentos privados.

### 8.5 Auditoría

Cada exportación registra:

```text
usuario
informe
formato
cantidad de filas
filtros normalizados
nombre del archivo
fecha
IP y Request ID mediante AuditService
```

### 8.6 Disponibilidad

Se aplican:

- rango máximo de fechas;
- máximo de filas por página;
- máximo de filas por exportación;
- número máximo de almacenes y alertas en el Dashboard;
- respuestas controladas cuando faltan dependencias.

---

## 9. Archivos creados

```text
app/
├── Controllers/
│   ├── Api/
│   │   ├── DashboardController.php
│   │   └── ReportController.php
│   └── Web/
│       ├── DashboardController.php
│       └── Reports/ReportController.php
├── DAO/
│   ├── DashboardDAO.php
│   └── ReportDAO.php
├── DTO/
│   └── ReportExport.php
├── Helpers/
│   └── SpreadsheetSanitizer.php
├── Services/
│   ├── DashboardService.php
│   ├── ReportService.php
│   ├── ReportExportService.php
│   └── Export/
│       ├── CsvReportExporter.php
│       ├── ExcelReportExporter.php
│       ├── PdfReportExporter.php
│       ├── ReportExporterInterface.php
│       └── ReportValueFormatter.php
└── Validation/
    └── ReportValidator.php

bin/
├── check-reports.php
└── reports-test.php

config/
└── reports.php

database/migrations/
└── 008_dashboard_reports.sql

public/assets/js/
├── dashboard.js
└── reports.js

resources/views/
├── dashboard/index.php
└── reports/index.php

storage/exports/
└── .gitkeep
```

---

## 10. Archivos modificados

| Archivo | Motivo |
|---|---|
| `.env.example` | Agregar límites, directorio de exportación y URL de Chart.js. |
| `.gitignore` | Excluir archivos temporales o exportados. |
| `composer.json` | Declarar PhpSpreadsheet, Dompdf y extensiones requeridas. |
| `composer.lock` | Fijar dependencias del módulo para validación posterior con Composer. |
| `config/app.php` | Actualizar versión a 0.8.0. |
| `bootstrap/app.php` | Registrar DAO, servicios y exportadores. |
| `routes/web.php` | Registrar `/dashboard` y `/reportes`. |
| `routes/api.php` | Registrar APIs de Dashboard, informes y exportación. |
| `resources/views/layouts/main.php` | Agregar navegación, scripts y etiqueta de etapa. |
| `public/assets/css/app.css` | Estilos para métricas, gráficas, filtros y tablas. |
| `database/schema.sql` | Incorporar índices analíticos en instalaciones nuevas. |
| `database/README.md` | Documentar la migración 008. |
| `README.md` | Actualizar instalación, dependencias, rutas y verificación. |
| `bin/smoke-test.php` | Verificar protección de rutas y endpoints nuevos. |

---

## 11. Dependencias

```json
{
  "require": {
    "php": "^8.2",
    "phpoffice/phpspreadsheet": "^5.12.0",
    "dompdf/dompdf": "^3.1.6"
  }
}
```

Extensiones principales de exportación:

```text
dom
gd
iconv
libxml
mbstring
simplexml
xml
xmlreader
xmlwriter
zip
zlib
```

Chart.js se carga desde la URL configurada:

```dotenv
CHART_JS_URL=https://cdn.jsdelivr.net/npm/chart.js@4.6.2/dist/chart.umd.min.js
```

En producción puede alojarse el archivo dentro de `public/assets/vendor/` y cambiar la variable para no depender de un CDN.

---

## 12. Configuración

```dotenv
REPORT_DEFAULT_PER_PAGE=25
REPORT_MAX_PER_PAGE=100
REPORT_MAX_EXPORT_ROWS=50000
REPORT_MAX_DATE_RANGE_DAYS=366
REPORT_EXPORT_PATH=storage/exports
REPORT_CSV_DELIMITER=,

DASHBOARD_DEFAULT_DAYS=30
DASHBOARD_MAX_DAYS=366
DASHBOARD_LATEST_MOVEMENTS=10
DASHBOARD_WAREHOUSE_LIMIT=12
DASHBOARD_LOW_STOCK_LIMIT=8

CHART_JS_URL=https://cdn.jsdelivr.net/npm/chart.js@4.6.2/dist/chart.umd.min.js
```

`REPORT_EXPORT_PATH` debe permanecer fuera de `public/` y ser escribible por PHP. Los exportadores usan archivos temporales y los eliminan después de leer su contenido.

---

## 13. Migración

Archivo:

```text
database/migrations/008_dashboard_reports.sql
```

Índices agregados:

```sql
idx_movimientos_estado_fecha (estado, fecha_movimiento)
idx_evidencias_estado_fecha (estado, created_at)
idx_detalle_movimiento_cantidad (movimiento_id, cantidad)
```

La migración consulta `information_schema.statistics` antes de crear cada índice, por lo que puede ejecutarse nuevamente sin duplicarlos.

No crea tablas analíticas ni duplica información operativa. Los informes consultan las tablas normalizadas existentes.

---

## 14. Actualización desde la Etapa 07

### 14.1 Respaldo

```bat
C:\xampp\mysql\bin\mysqldump.exe -u root -p --single-transaction sigimo > sigimo_antes_etapa08.sql
```

### 14.2 Reemplazar código e instalar dependencias

```powershell
cd C:\xampp\htdocs\sigimo
composer validate --strict
composer install
composer dump-autoload -o
```

### 14.3 Habilitar extensiones en XAMPP

Edita el `php.ini` utilizado por Apache y por la CLI. Verifica que no estén comentadas las extensiones requeridas, por ejemplo:

```ini
extension=gd
extension=mbstring
extension=pdo_mysql
extension=zip
```

Las extensiones XML/DOM suelen venir integradas en la distribución de PHP, pero deben aparecer en `php -m`.

Reinicia Apache después de modificar `php.ini`.

### 14.4 Aplicar migración

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\008_dashboard_reports.sql
```

No ejecutes `schema.sql` sobre una base existente.

### 14.5 Agregar variables

Copia las variables de la sección 12 desde `.env.example` al `.env` existente.

### 14.6 Verificar

```powershell
php bin/check-reports.php
php bin/check-reports.php --db
composer test:reports
composer test
```

---

## 15. Procedimiento de verificación manual

1. Inicia MySQL y Apache.
2. Ejecuta `composer install`.
3. Aplica la migración 008.
4. Inicia sesión con un usuario que tenga `dashboard.ver` y `reportes.ver`.
5. Abre `/dashboard`.
6. Confirma que las cifras coincidan con consultas directas de la base.
7. Cambia el periodo y verifica que la serie se actualice.
8. Abre `/reportes`.
9. Recorre los doce informes.
10. Aplica producto, categoría, almacén, usuario y fechas según corresponda.
11. Comprueba que el resumen conserve el total del conjunto completo al cambiar de página.
12. Exporta CSV y ábrelo con un editor de texto y una hoja de cálculo.
13. Exporta XLSX y verifica celdas, filtros, encabezados y resumen.
14. Exporta PDF y verifica título, filtros y tabla.
15. Crea un nombre o motivo que empiece por `=`, `+`, `-` o `@`; confirma que CSV/XLSX lo traten como texto.
16. Prueba una cuenta con `reportes.ver` pero sin `reportes.exportar`.
17. Prueba una cuenta sin `bitacora.ver` y confirma que no puede consultar ni exportar la bitácora.
18. Revisa `/admin/bitacora` para confirmar el evento de exportación.

---

## 16. Errores frecuentes y soluciones

### `Dompdf no está instalado`

```powershell
composer install
composer show dompdf/dompdf
```

Comprueba `ext-dom` y `ext-mbstring`.

### `PhpSpreadsheet no está instalado`

```powershell
composer install
composer show phpoffice/phpspreadsheet
```

Comprueba `gd`, `mbstring`, `xml*` y `zip`.

### `Class ZipArchive not found`

Habilita:

```ini
extension=zip
```

Reinicia Apache y valida:

```powershell
php -m | findstr /I zip
```

### El gráfico no aparece

- abre la consola del navegador;
- comprueba `CHART_JS_URL`;
- verifica que la CSP permita el origen;
- revisa conexión a Internet si se usa CDN;
- para producción aislada, sirve Chart.js localmente.

Las métricas y tablas continúan disponibles aunque falle la librería de gráficas.

### `El conjunto excede el límite de exportación`

Aplica fechas, producto, almacén u otros filtros. No aumentes el límite sin revisar memoria, tiempo de ejecución y tamaño de los archivos.

### `El directorio temporal no tiene permisos`

Asegura que exista y sea escribible:

```text
storage/exports
```

No lo ubiques dentro de `public/`.

### El informe de bitácora no aparece

La cuenta necesita simultáneamente:

```text
reportes.ver
bitacora.ver
```

Para descargarlo también necesita:

```text
reportes.exportar
```

### Fechas inválidas o periodo demasiado amplio

Usa `AAAA-MM-DD` y un intervalo no superior a `REPORT_MAX_DATE_RANGE_DAYS`.

---

## 17. Verificación ejecutada en el entorno de construcción

Se ejecutaron:

```text
PHP lint
node --check
Pruebas de seguridad
Pruebas de catálogos
Pruebas de inventario
Pruebas de correo y cookies
Pruebas de archivos
Pruebas de Dashboard e informes
Pruebas rápidas del Router y HTTP
Generación CSV real
Comprobación interna de composer.lock
```

Resultado acumulado previo al empaquetado:

```text
318 comprobaciones
0 fallos
```

La generación CSV se ejecutó realmente. El entorno de construcción no dispone de MySQL, Composer ni las extensiones necesarias para producir XLSX y PDF; esas pruebas permanecen documentadas como pendientes en XAMPP.

---

## 18. Criterios de aceptación

- [x] Dashboard protegido mediante `dashboard.ver`.
- [x] Indicadores obtenidos mediante consultas reales.
- [x] Serie de entradas, salidas y transferencias.
- [x] Distribución por almacén.
- [x] Últimos movimientos y evidencias.
- [x] Alertas de stock.
- [x] Doce informes implementados.
- [x] Filtros dinámicos.
- [x] Paginación.
- [x] Totales sobre el conjunto filtrado completo.
- [x] Exportador CSV funcional.
- [x] Exportador XLSX implementado con PhpSpreadsheet.
- [x] Exportador PDF implementado con Dompdf.
- [x] Neutralización de fórmulas.
- [x] Auditoría de exportaciones.
- [x] RBAC de consulta y descarga.
- [x] Protección adicional de bitácora.
- [x] Migración incremental.
- [x] Verificador y pruebas automatizadas.
- [ ] Exportación XLSX ejecutada en XAMPP con extensiones reales.
- [ ] Exportación PDF ejecutada en XAMPP con extensiones reales.
- [ ] Consultas comparadas con una base MySQL real.
- [ ] Validación visual completa en navegador gráfico.

---

## 19. Issues sugeridos

```text
feat(dashboard): agregar indicadores y series operativas reales
feat(reports): implementar catálogo de informes y filtros dinámicos
feat(exports): agregar exportación CSV con neutralización de fórmulas
feat(exports): integrar PhpSpreadsheet para archivos XLSX
feat(exports): integrar Dompdf para informes PDF
security(reports): restringir bitácora y auditar exportaciones
perf(database): agregar índices para consultas analíticas
ui(reports): crear interfaz Fetch para filtros y paginación
test(reports): cubrir validación, RBAC, sanitización y rutas
docs(reports): documentar instalación y uso de la etapa 08
```

## 20. Commits sugeridos

```text
feat: agregar dashboard con métricas y gráficas reales
feat: implementar doce informes dinámicos
feat: agregar exportadores CSV Excel y PDF
security: neutralizar fórmulas y proteger informe de bitácora
perf: agregar índices para dashboard e informes
test: agregar pruebas de dashboard y exportaciones
docs: documentar etapa 08 y actualización desde etapa 07
```

## 21. Siguiente etapa

La Etapa 09 incorporará PHPUnit, pruebas de integración con MySQL, validaciones de seguridad, GitHub Actions, auditoría de dependencias y correcciones derivadas de la ejecución completa en el entorno de pruebas.
