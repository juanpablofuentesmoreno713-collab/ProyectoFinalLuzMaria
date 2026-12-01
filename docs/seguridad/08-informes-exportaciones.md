# Seguridad — Dashboard, informes y exportaciones

## 1. Modelo de amenazas

El módulo considera los siguientes riesgos:

- acceso a métricas sin autorización;
- exposición de bitácora o datos personales;
- inyección SQL mediante filtros;
- XSS mediante valores mostrados en tablas o PDF;
- inyección de fórmulas en CSV/XLSX;
- exportaciones masivas para agotar memoria o CPU;
- enumeración de datos mediante opciones de filtros;
- modificación del ID de informe o parámetros;
- descarga en cachés compartidas;
- carga remota de recursos durante la generación PDF;
- dependencia de un CDN para las gráficas;
- archivos temporales expuestos públicamente.

## 2. Autenticación y RBAC

Todas las rutas están dentro del grupo protegido por:

```text
SessionMiddleware
AuthMiddleware
NoCacheMiddleware
```

Permisos:

```text
dashboard.ver
reportes.ver
reportes.exportar
bitacora.ver
```

`bitacora.ver` se comprueba explícitamente dentro del controlador, además del permiso general de informes. Esto impide acceder mediante una URL construida manualmente.

## 3. SQL seguro

`ReportDAO` no acepta una sentencia, tabla, columna ni expresión suministrada por el cliente.

El flujo es:

```text
ID de informe validado
→ definición interna permitida
→ plan SQL fijo
→ condiciones permitidas
→ parámetros PDO preparados
→ paginación entera validada
```

Los valores se enlazan con tipos PDO. Los términos de ordenación y columnas proceden exclusivamente del código.

## 4. Protección XSS

- PHP escapa valores con `htmlspecialchars()`.
- JavaScript escapa o asigna texto antes de construir filas.
- El PDF escapa título, filtros, resúmenes y celdas.
- La CSP del sistema continúa activa.
- Dompdf no permite recursos remotos ni ejecución PHP.

## 5. Inyección de fórmulas

Un atacante podría guardar un texto como:

```text
=HYPERLINK("https://example.invalid","Abrir")
```

Al abrir un CSV o XLSX, una hoja de cálculo podría interpretarlo como fórmula.

Controles:

1. Se detectan prefijos `=`, `+`, `-`, `@`, tabulador y retorno de carro.
2. Se antepone un apóstrofo.
3. En XLSX se usa `TYPE_STRING` para columnas textuales.
4. Los valores numéricos se escriben como números solo cuando la definición del informe los clasifica como tales.
5. Los encabezados y metadatos también se sanean.

La neutralización se prueba mediante `bin/reports-test.php`.

## 6. Privacidad

- La API de opciones no devuelve correos de usuarios.
- La bitácora no se ofrece sin `bitacora.ver`.
- Las contraseñas, hashes, tokens, cookies y secretos no forman parte de ningún informe.
- Los filtros guardados en auditoría son los valores normalizados permitidos.
- Los archivos se descargan con `Cache-Control: no-store, private`.
- Las exportaciones deben conservarse únicamente en ubicaciones autorizadas por la organización.

## 7. Límites y disponibilidad

```dotenv
REPORT_MAX_PER_PAGE=100
REPORT_MAX_EXPORT_ROWS=50000
REPORT_MAX_DATE_RANGE_DAYS=366
DASHBOARD_MAX_DAYS=366
DASHBOARD_LATEST_MOVEMENTS=10
DASHBOARD_WAREHOUSE_LIMIT=12
DASHBOARD_LOW_STOCK_LIMIT=8
```

Estos límites reducen:

- consultas con intervalos ilimitados;
- respuestas JSON excesivas;
- archivos de exportación desproporcionados;
- consumo de memoria por PhpSpreadsheet o Dompdf;
- tablas y gráficas ilegibles.

Dompdf y PhpSpreadsheet construyen estructuras en memoria. El límite debe ajustarse después de medir el servidor real, no solo según el tamaño máximo deseado del archivo.

## 8. Archivos temporales

El directorio configurado:

```text
storage/exports
```

- permanece fuera de `public/`;
- está ignorado por Git;
- contiene un `.gitkeep` vacío;
- se utiliza para archivos temporales de XLSX;
- elimina el temporal en un bloque `finally`.

No se devuelven rutas locales al cliente.

## 9. PDF seguro

Configuración aplicada:

```php
$options->set('isRemoteEnabled', false);
$options->set('isPhpEnabled', false);
$options->set('defaultFont', 'DejaVu Sans');
```

Con ello, el HTML del informe no puede solicitar imágenes o estilos externos ni ejecutar código PHP durante el renderizado.

## 10. Chart.js

Chart.js solo procesa series numéricas y etiquetas entregadas por la API. No modifica datos.

Cuando se utiliza CDN:

- la CSP debe limitar `script-src` al origen autorizado;
- debe fijarse una versión exacta;
- producción puede alojar el archivo localmente para evitar dependencia de red;
- la aplicación debe seguir siendo útil sin la gráfica.

Las métricas, tablas y filtros funcionan aunque la librería no esté disponible.

## 11. Auditoría

Las exportaciones exitosas registran:

```text
usuario
IP
Request ID
informe
formato
número de filas
filtros
nombre del archivo
fecha y hora
```

No se registra el contenido completo del archivo.

## 12. Riesgos residuales

- Un usuario autorizado puede exportar datos y copiarlos fuera del sistema.
- Las cifras reflejan el estado y precios actuales; no sustituyen una valoración contable.
- Un archivo muy grande dentro del límite puede requerir más memoria de la disponible.
- La seguridad del CDN depende de la configuración de despliegue.
- La bitácora puede contener datos operativos sensibles y requiere políticas de retención.
- Los filtros de texto pueden revelar coincidencias a usuarios que ya tienen acceso al informe correspondiente.

## 13. Recomendaciones de producción

1. Usar HTTPS y HSTS.
2. Mantener `APP_DEBUG=false`.
3. Alojamiento local de Chart.js en redes restringidas.
4. Ajustar límites tras pruebas de carga.
5. Supervisar memoria y duración de exportaciones.
6. Restringir `reportes.exportar` a roles necesarios.
7. Revisar periódicamente eventos de exportación.
8. Actualizar dependencias mediante pull request y CI.
9. Ejecutar `composer audit` en la Etapa 09.
10. Aplicar políticas de retención y eliminación segura de archivos descargados.
