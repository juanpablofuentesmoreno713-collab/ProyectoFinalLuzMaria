# Manual técnico de SIGIMO 1.0.0

## 1. Identificación

**Nombre:** Sistema Integral de Gestión de Inventario y Movimientos Operativos  
**Sigla:** SIGIMO  
**Versión:** 1.0.0  
**Arquitectura:** cliente-servidor, MVC y N-Capas  
**Backend:** PHP 8.2+ nativo, POO, Composer y PSR-4  
**Base de datos:** MySQL/MariaDB, InnoDB, PDO y consultas preparadas  
**Frontend:** HTML5, Bootstrap 5, JavaScript y Fetch API  
**Servidor:** Apache 2.4  
**Idioma:** español

## 2. Propósito

SIGIMO administra:

- productos, categorías y almacenes;
- existencias por producto y almacén;
- entradas, salidas y transferencias;
- anulaciones compensatorias y Kardex;
- usuarios, roles y permisos;
- sesiones y recuperación de contraseña;
- evidencias digitales locales o FTP/FTPS;
- Dashboard, informes y exportaciones;
- bitácora de seguridad y operación.

## 3. Componentes

```text
Navegador
  ↓ HTTPS
Apache
  ↓ public/index.php
Application + Router
  ↓ Middleware
Controladores
  ↓ Servicios
DAO
  ↓ PDO
MySQL/MariaDB
```

Servicios externos:

```text
PHPMailer → SMTP
FTPService → FTP/FTPS
PhpSpreadsheet → XLSX
Dompdf → PDF
fputcsv → CSV
Chart.js → gráficas
```

## 4. Estructura

```text
sigimo/
├── app/                    Código de aplicación
│   ├── Controllers/        Controladores web y API
│   ├── Core/               Application, Router, Request, Response, DB y vistas
│   ├── DAO/                Persistencia mediante PDO
│   ├── DTO/                Objetos de transferencia
│   ├── Exceptions/         Excepciones HTTP y de dominio
│   ├── Helpers/            Utilidades reutilizables
│   ├── Middleware/         Sesión, autenticación, permisos y CSRF
│   ├── Security/           Contraseñas, CSRF y tokens
│   ├── Services/           Reglas y coordinación de negocio
│   └── Validation/         Validadores
├── bin/                    Comandos CLI y verificadores
├── bootstrap/              Construcción de la aplicación
├── config/                 Configuración derivada de variables de entorno
├── database/               Esquema, semillas y migraciones
├── docs/                   Documentación acumulada
├── ops/                    Apache, PHP, deploy, backup y operación
├── public/                 Único directorio público
├── resources/views/        Vistas PHP
├── routes/                 Rutas web y API
├── storage/                Datos de ejecución no versionados
├── tests/                  PHPUnit
├── .github/                CI, Dependabot y paquete de release
├── composer.json
├── composer.lock
├── phpunit.xml
└── VERSION
```

## 5. Flujo de solicitud

1. Apache dirige una ruta virtual a `public/index.php`.
2. `bootstrap/app.php` carga Composer, `.env`, configuración y dependencias.
3. `Application` captura la solicitud.
4. Si existe `storage/maintenance.flag`, devuelve `503`.
5. `Router` encuentra método y patrón.
6. Los Middleware validan sesión, RBAC y CSRF.
7. El controlador normaliza HTTP.
8. El servicio aplica reglas de negocio.
9. El DAO ejecuta SQL preparado.
10. `Response` genera HTML, JSON o descarga.
11. `Application` agrega encabezados defensivos.

## 6. Configuración

Los archivos de `config/` nunca deben contener credenciales. Leen variables mediante `Env`.

Plantillas:

```text
.env.example                 Desarrollo local
.env.testing.example         Pruebas
.env.production.example      Producción
```

Variables críticas:

| Variable | Finalidad |
|---|---|
| `APP_ENV` | Entorno |
| `APP_DEBUG` | Mostrar detalle de desarrollo |
| `APP_URL` | Origen público y enlaces de correo |
| `APP_KEY` | HMAC de tokens y cookies |
| `DB_*` | MySQL/MariaDB |
| `SESSION_*` | Sesión y cookie |
| `MAIL_*` | SMTP |
| `FTP_*` | FTP/FTPS |
| `EVIDENCE_*` | Validación y almacenamiento |
| `REPORT_*` | Informes y exportación |
| `HEALTH_EXPOSE_DETAILS` | Exposición de diagnóstico |
| `APP_MAINTENANCE_FILE` | Archivo de mantenimiento |

## 7. Base de datos

Tablas principales:

```text
usuarios, roles, permisos, usuario_rol, rol_permiso
categorias, productos, almacenes, existencias
movimientos, detalle_movimientos, folio_secuencias
evidencias, recuperaciones_password, solicitudes_password
intentos_login, bitacora
```

Reglas técnicas:

- InnoDB en todas las tablas operativas.
- `UNIQUE(producto_id, almacen_id)` en existencias.
- `DECIMAL(15,3)` para cantidades.
- contraseñas mediante `password_hash()`;
- tokens persistidos mediante HMAC;
- bajas lógicas cuando hay historial;
- transacciones para movimientos y compensaciones;
- bloqueos `FOR UPDATE` y orden determinista;
- idempotencia por usuario y clave.

Instalación nueva:

```bash
mysql -u root -p < database/schema.sql
mysql -u sigimo_admin -p sigimo < database/seeds.sql
php bin/create-admin.php
```

Actualización incremental:

```text
database/migrations/003_auth_security.sql
database/migrations/004_catalogs_ajax.sql
database/migrations/005_inventory_movements.sql
database/migrations/006_mail_cookies.sql
database/migrations/007_ftp_evidence_files.sql
database/migrations/008_dashboard_reports.sql
```

No existe migración 009 o 010 porque esas etapas no modifican el esquema operativo.

## 8. Seguridad

### Autenticación

- mensajes genéricos;
- límite por correo e IP;
- regeneración de sesión;
- expiración por inactividad y absoluta;
- `session_version` para invalidar sesiones;
- contraseñas robustas;
- recuperación con token de un solo uso.

### Autorización

- RBAC granular;
- validación en servidor;
- protección del último administrador;
- permisos independientes por módulo.

### Solicitudes

- CSRF en POST, PUT, PATCH y DELETE;
- validación y normalización;
- consultas preparadas;
- escape de salidas;
- encabezados CSP, nosniff, DENY y HSTS.

### Archivos

- extensión y MIME real;
- tamaño máximo;
- SHA-256;
- nombre remoto aleatorio;
- archivos fuera de `public/`;
- confinamiento de rutas;
- FTPS preferente;
- baja lógica y compensación.

### Exportaciones

- listas permitidas;
- límite de filas;
- neutralización de fórmulas;
- PDF sin recursos remotos;
- auditoría de exportaciones.

## 9. Rutas

La documentación detallada se encuentra en `docs/api/`.

Grupos principales:

```text
/auth y /api/auth
/admin/usuarios, /admin/roles, /admin/permisos
/categorias, /productos, /almacenes
/existencias, /movimientos, /kardex
/evidencias, /archivos
/dashboard, /reportes
/perfil, /preferencias
/api/health
```

Las APIs utilizan:

```json
{
  "success": true,
  "message": "Operación realizada.",
  "data": {},
  "errors": []
}
```

## 10. Registros

Aplicación:

```text
storage/logs/app.log
```

Formato JSON Lines:

```json
{"timestamp":"...","level":"ERROR","message":"...","context":{"request_id":"..."}}
```

Datos sensibles se reemplazan por `[REDACTED]`.

Apache:

```text
/var/log/apache2/sigimo-http-access.log
/var/log/apache2/sigimo-http-error.log
/var/log/apache2/sigimo-https-access.log
/var/log/apache2/sigimo-https-error.log
```

## 11. Comandos administrativos

| Comando | Función |
|---|---|
| `php bin/create-admin.php` | Crear administrador |
| `php bin/generate-key.php` | Generar APP_KEY |
| `php bin/maintenance.php` | Mantenimiento |
| `php bin/check.php --db` | Requisitos básicos |
| `php bin/check-production.php` | Preparación de producción |
| `php bin/post-deploy-check.php` | Verificación HTTP |
| `php bin/send-test-email.php` | Probar correo |
| `php bin/storage-test.php` | Probar almacenamiento |
| `php bin/cleanup-login-attempts.php` | Limpiar intentos |
| `php bin/cleanup-password-tokens.php` | Limpiar tokens |
| `php bin/security-audit.php` | Auditoría estática |
| `php bin/test-db-reset.php` | Reiniciar base `_test` |

## 12. Pruebas y CI

Suites PHPUnit:

```text
unit
functional
integration
```

Regresión CLI:

```bash
composer test:legacy
```

Pruebas completas:

```bash
composer test
```

Workflows:

```text
.github/workflows/ci.yml
.github/workflows/dependency-review.yml
.github/workflows/release-package.yml
```

## 13. Despliegue

Recomendado:

```text
/var/www/sigimo/releases
/var/www/sigimo/shared
/var/www/sigimo/current
```

El código de cada release es inmutable. `.env` y `storage/` son compartidos mediante enlaces simbólicos.

Comando de referencia:

```bash
REPOSITORY=git@github.com:organizacion/sigimo.git \
REVISION=v1.0.0 \
DEPLOY_ROOT=/var/www/sigimo \
ops/deploy/deploy.sh
```

Rollback:

```bash
DEPLOY_ROOT=/var/www/sigimo ops/deploy/rollback.sh ID_RELEASE
```

El despliegue y el rollback validan la release después de cambiar el enlace. Si la comprobación falla, intentan recuperar automáticamente el destino anterior. Las migraciones se revisan y ejecutan por separado.

## 14. Respaldo y recuperación

Respaldar:

```bash
ops/backup/backup.sh /etc/sigimo/backup.env
```

Restaurar:

```bash
ops/backup/restore.sh DIRECTORIO /etc/sigimo/backup.env --confirm=RESTORE_SIGIMO
```

Un respaldo solo es confiable después de verificar su checksum y realizar una restauración de prueba. Cuando una restauración real falla, el modo mantenimiento permanece activo para evitar publicar un estado parcial.

## 15. Mantenimiento preventivo

Diario:

- revisar disponibilidad;
- revisar errores nuevos;
- ejecutar limpieza programada;
- confirmar respaldo.

Semanal:

- revisar espacio en disco;
- revisar cola SMTP y disponibilidad FTPS;
- revisar cuentas y permisos recientes;
- revisar dependencias propuestas por Dependabot.

Mensual:

- restaurar un respaldo en entorno aislado;
- ejecutar suite completa;
- revisar caducidad TLS;
- revisar usuarios inactivos;
- rotar credenciales según política organizacional.

## 16. Solución de problemas

### 503 en health

```bash
php bin/check-production.php --db
sudo tail -n 100 storage/logs/app.log
```

### 403 en mutaciones

Comprobar sesión, permiso granular y token CSRF.

### Correo no llega

```bash
php bin/check-mail.php
php bin/send-test-email.php --to=destinatario@example.com
```

### Evidencia no carga

Revisar límites de Apache, PHP y `EVIDENCE_MAX_BYTES`, además del MIME y extensión.

### Inventario inconsistente

No corregir con SQL directo. Revisar movimientos y generar una compensación autorizada.

## 17. Control de cambios

La versión se declara en:

```text
VERSION
config/app.php
README.md
CHANGELOG.md
```

Usar etiquetas:

```bash
git tag -s v1.0.0 -m "SIGIMO 1.0.0"
git push origin v1.0.0
```

El workflow de release genera el paquete, pero la publicación al servidor requiere una acción autorizada y verificable.
