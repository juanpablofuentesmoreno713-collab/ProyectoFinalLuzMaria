# SIGIMO — Etapa 07: gestión de archivos FTP/FTPS

**Versión acumulada:** 0.7.0  
**Entregable:** administrador de evidencias digitales y archivos remotos  
**Tecnologías principales:** PHP 8.2+, PDO, MySQL/MariaDB, Fetch API, Bootstrap 5, FTP/FTPS, `fileinfo` y SHA-256.

---

## 1. Objetivo de la etapa

Incorporar a SIGIMO una capa segura y reutilizable de almacenamiento de archivos para:

1. Asociar imágenes y documentos PDF a movimientos de inventario existentes.
2. Organizar las evidencias por año, mes y folio.
3. Registrar en MySQL sus metadatos y responsable.
4. Listar, filtrar y consultar las evidencias mediante Fetch API.
5. Descargar archivos únicamente después de autenticar y autorizar al usuario.
6. Retirar archivos sin destruir el historial del movimiento.
7. Administrar el directorio remoto autorizado sin permitir escapes de ruta.
8. Utilizar FTPS cuando esté disponible y bloquear FTP plano por defecto.
9. Mantener una opción local privada para desarrollo y pruebas reproducibles.
10. Compensar fallos entre el almacenamiento remoto y la transacción de base de datos.

La etapa no expone el servidor FTP al navegador. El navegador se comunica con SIGIMO por HTTP; el backend es el único componente que conoce las credenciales y realiza las transferencias.

---

## 2. Alcance funcional

### 2.1 Evidencias por movimiento

El módulo permite:

- seleccionar un movimiento por su folio;
- cargar una evidencia mediante `multipart/form-data`;
- aceptar PDF, JPEG, PNG y WebP;
- incluir una descripción opcional;
- validar extensión, MIME real, tamaño y nombre;
- calcular SHA-256;
- impedir el mismo contenido dos veces en un movimiento;
- guardar el archivo bajo un nombre remoto aleatorio;
- conservar el nombre original solo como metadato;
- listar y filtrar evidencias;
- descargar y verificar el archivo;
- retirar una evidencia mediante baja lógica;
- conservar usuario, fecha y ruta histórica de eliminación;
- registrar carga, descarga y eliminación en la bitácora.

### 2.2 Administrador remoto

El módulo administrativo permite:

- comprobar el estado del transporte;
- navegar desde la raíz autorizada;
- listar archivos y directorios;
- crear directorios;
- eliminar directorios vacíos;
- descargar archivos de tamaño acotado;
- eliminar archivos huérfanos;
- impedir la eliminación directa de archivos asociados a evidencias activas;
- impedir el acceso a áreas internas como `.sigimo-temp` y `.sigimo-trash`.

### 2.3 Fuera del alcance de esta etapa

- SFTP/SSH.
- Almacenamiento S3 o compatible.
- Antivirus integrado.
- Vista previa pública de documentos.
- Edición del contenido de una evidencia.
- Eliminación física del metadato histórico.
- Restauración desde la interfaz de una evidencia eliminada.
- Versionado de un mismo archivo.

---

## 3. Conceptos aplicados

### 3.1 Abstracción del almacenamiento

Los servicios de negocio dependen de una interfaz y no de una implementación concreta:

```php
interface RemoteStorageInterface
{
    public function driver(): string;
    public function connect(): void;
    public function close(): void;
    public function health(): array;
    public function list(string $directory = ''): array;
    public function ensureDirectory(string $directory): void;
    public function createDirectory(string $directory): void;
    public function deleteDirectory(string $directory): void;
    public function upload(string $localPath, string $remotePath): void;
    public function download(string $remotePath, string $localPath): void;
    public function delete(string $remotePath): void;
    public function rename(string $from, string $to): void;
    public function exists(string $path): bool;
    public function isDirectory(string $path): bool;
    public function size(string $path): ?int;
}
```

Implementaciones:

```text
RemoteStorageInterface
├── LocalStorageService
└── FTPService
```

El cambio de transporte se realiza mediante `.env`:

```dotenv
EVIDENCE_STORAGE_DRIVER=local
```

o:

```dotenv
EVIDENCE_STORAGE_DRIVER=ftp
```

Los controladores, DAO y vistas no cambian al alternar el transporte.

### 3.2 FTPS frente a FTP

- **FTPS:** FTP protegido mediante TLS. Es la opción recomendada.
- **FTP:** transmite credenciales y contenido sin cifrado. Solo se permite cuando `FTP_ALLOW_PLAIN=true`.
- **SFTP:** protocolo distinto basado en SSH. No está incluido.

SIGIMO utiliza `ftp_ssl_connect()` cuando `FTP_TLS=true` y `ftp_connect()` únicamente cuando el administrador acepta explícitamente FTP plano.

### 3.3 Confinamiento de rutas

`PathGuard` acepta solamente rutas relativas al directorio autorizado. Rechaza:

```text
../secreto
/etc/passwd
C:\Windows\system.ini
ftp://otro-servidor/ruta
segmentos con caracteres de control
```

El servicio FTP transforma internamente una ruta segura como:

```text
movimientos/2026/11/ENT-20261127-000001/evidencias/archivo.pdf
```

en:

```text
FTP_ROOT/movimientos/2026/11/ENT-20261127-000001/evidencias/archivo.pdf
```

El cliente nunca puede sustituir `FTP_ROOT`.

### 3.4 Carga en dos fases

Una evidencia no se escribe directamente con su nombre final:

```text
Archivo HTTP
    ↓
Validación local
    ↓
.sigimo-temp/token.part
    ↓ verificación de tamaño
Nombre definitivo por folio
    ↓
Transacción MySQL
    ├── metadato
    └── bitácora
```

Si la transacción falla, SIGIMO intenta eliminar el archivo ya promovido. Esto reduce la posibilidad de archivos remotos sin metadato.

### 3.5 Baja con papelera compensatoria

La eliminación utiliza una operación inversa temporal:

```text
Archivo activo
    ↓ rename
.sigimo-trash/AAAA/MM/DD/id-token.deleted
    ↓
BEGIN
    bloquear evidencia
    marcar ELIMINADA
    registrar bitácora
COMMIT
    ↓
eliminar archivo de papelera
```

Si la transacción falla y el proceso sigue activo, el archivo se renombra de regreso a su ruta original. Si ocurre una interrupción abrupta del proceso, puede ser necesaria una conciliación administrativa; por ello la papelera queda confinada y no es accesible desde la interfaz.

### 3.6 Baja lógica

La fila de `evidencias` no se elimina. Cambia de:

```text
estado = ACTIVA
```

a:

```text
estado = ELIMINADA
eliminado_por = usuario
eliminado_at = fecha y hora
ruta_papelera = ruta de compensación
```

El historial del movimiento permanece auditable.

### 3.7 Integridad SHA-256

Durante la carga se calcula:

```php
hash_file('sha256', $temporaryPath);
```

Durante la descarga se vuelve a calcular y se compara con `hash_equals()` cuando:

```dotenv
EVIDENCE_VERIFY_DOWNLOAD_CHECKSUM=true
```

La huella no sustituye una firma digital; permite detectar cambios accidentales o manipulaciones del archivo almacenado.

---

## 4. Arquitectura

```mermaid
flowchart LR
    B[Navegador] -->|HTTPS + sesión + CSRF| R[Router]
    R --> M[Middleware Auth/RBAC/CSRF]
    M --> C[EvidenceController / RemoteFileController]
    C --> S[EvidenceService / RemoteFileService]
    S --> D[EvidenceDAO]
    D --> DB[(MySQL/MariaDB)]
    S --> I[RemoteStorageInterface]
    I --> L[LocalStorageService]
    I --> F[FTPService]
    F -->|FTPS recomendado| FS[(Servidor FTP)]
    S --> A[AuditService]
    A --> DB
```

### 4.1 Responsabilidades

| Componente | Responsabilidad |
|---|---|
| `UploadedFile` | Encapsular una carga HTTP sin exponer `$_FILES`. |
| `EvidenceValidator` | Validar archivo y descripción. |
| `PathGuard` | Normalizar rutas y bloquear escapes. |
| `RemoteStorageInterface` | Definir las operaciones del transporte. |
| `LocalStorageService` | Emular un almacenamiento remoto fuera de `public/`. |
| `FTPService` | Conectar y transferir mediante FTP/FTPS. |
| `EvidenceDAO` | Consultar y persistir metadatos preparados. |
| `EvidenceService` | Coordinar archivo, transacción, reglas y compensación. |
| `RemoteFileService` | Administrar la raíz autorizada. |
| Controladores API | Traducir HTTP a operaciones de servicio. |
| JavaScript | Ejecutar Fetch, formularios, filtros y modales. |

---

## 5. Organización de las evidencias

Directorio lógico:

```text
movimientos/{AAAA}/{MM}/{FOLIO}/evidencias/{NOMBRE_REMOTO}
```

Ejemplo:

```text
movimientos/2026/11/TRA-20261127-000004/evidencias/
└── ev-20261127142136-7db36587bb314fd6b784-factura-184.pdf
```

El nombre remoto contiene:

```text
ev-
fecha y hora-
20 caracteres hexadecimales aleatorios-
base saneada del nombre original.
extensión validada
```

La aleatoriedad impide que un usuario pueda predecir o sobrescribir fácilmente otro archivo.

Áreas internas:

```text
.sigimo-temp/
.sigimo-trash/
```

No se muestran en listados y cualquier intento de navegar hacia ellas desde `/archivos` se rechaza.

---

## 6. Reglas de negocio

### RN-EV-01

Toda evidencia debe relacionarse con un movimiento existente.

### RN-EV-02

Solo se aceptan archivos con extensión configurada y MIME real compatible.

### RN-EV-03

La cantidad de bytes debe ser mayor que cero y no superar `EVIDENCE_MAX_BYTES`.

### RN-EV-04

No se permiten extensiones activas o ejecutables en ningún segmento del nombre.

Ejemplos rechazados:

```text
shell.php.png
script.js.pdf
archivo.phtml.jpg
```

### RN-EV-05

Un movimiento no puede superar `EVIDENCE_MAX_PER_MOVEMENT` evidencias activas.

### RN-EV-06

El mismo SHA-256 no puede adjuntarse dos veces al mismo movimiento mientras ambas evidencias estén activas.

### RN-EV-07

El nombre original nunca se utiliza como ruta remota directa.

### RN-EV-08

La descarga requiere `evidencias.ver` y una sesión válida.

### RN-EV-09

La carga requiere `evidencias.crear` y CSRF.

### RN-EV-10

La baja requiere `evidencias.eliminar` y CSRF.

### RN-EV-11

Los metadatos eliminados se conservan para auditoría.

### RN-EV-12

Un archivo asociado a una evidencia activa no puede eliminarse desde el administrador remoto.

### RN-EV-13

Solo pueden eliminarse directorios vacíos.

### RN-EV-14

La raíz autorizada no puede eliminarse.

### RN-EV-15

Las rutas ocultas o internas no pueden administrarse desde la interfaz.

### RN-EV-16

Las credenciales FTP se leen exclusivamente desde variables de entorno.

### RN-EV-17

FTP sin cifrado permanece bloqueado salvo aceptación explícita para laboratorio.

### RN-EV-18

Las descargas administrativas se limitan al mismo máximo de bytes configurado para evidencias.

---

## 7. Validación de archivos

### 7.1 Matriz inicial

| Extensión | MIME requerido |
|---|---|
| `pdf` | `application/pdf` |
| `jpg` | `image/jpeg` |
| `jpeg` | `image/jpeg` |
| `png` | `image/png` |
| `webp` | `image/webp` |

La cabecera `Content-Type` enviada por el navegador no se considera confiable. El MIME se obtiene mediante:

```php
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file->temporaryPath());
```

### 7.2 Límites

Valores iniciales:

```dotenv
EVIDENCE_MAX_BYTES=10485760
EVIDENCE_MAX_PER_MOVEMENT=20
```

Esto equivale a 10 MiB por archivo y 20 evidencias activas por movimiento.

También deben alinearse los límites de PHP y Apache:

```ini
upload_max_filesize = 10M
post_max_size = 12M
max_file_uploads = 20
```

Después de modificar `php.ini`, reinicia Apache.

### 7.3 Antivirus

`fileinfo`, la extensión y SHA-256 no detectan malware sofisticado. Para producción se recomienda:

- análisis antimalware antes de promover el archivo;
- cuarentena fuera de la raíz de evidencias;
- política de retención;
- bloqueo por reputación o tipo documental;
- revisión del proveedor de almacenamiento.

---

## 8. Modelo de datos

### 8.1 Tabla `evidencias`

Campos acumulados:

| Campo | Tipo | Uso |
|---|---|---|
| `id` | `BIGINT UNSIGNED` | Identificador. |
| `movimiento_id` | `BIGINT UNSIGNED` | Movimiento asociado. |
| `usuario_id` | `BIGINT UNSIGNED` | Usuario que cargó. |
| `nombre_original` | `VARCHAR(255)` | Nombre mostrado al usuario. |
| `nombre_remoto` | `VARCHAR(255)` | Nombre generado por SIGIMO. |
| `ruta_remota` | `VARCHAR(700)` | Ruta relativa a `FTP_ROOT`. |
| `mime_type` | `VARCHAR(120)` | MIME detectado. |
| `tamano_bytes` | `BIGINT UNSIGNED` | Tamaño validado. |
| `checksum_sha256` | `CHAR(64)` | Integridad. |
| `descripcion` | `VARCHAR(500)` | Descripción opcional. |
| `storage_driver` | `VARCHAR(20)` | `local`, `ftp` o `ftps`. |
| `estado` | `ENUM` | `ACTIVA` o `ELIMINADA`. |
| `eliminado_por` | `BIGINT UNSIGNED` | Usuario que retiró. |
| `eliminado_at` | `DATETIME` | Momento de la baja. |
| `ruta_papelera` | `VARCHAR(700)` | Ruta compensatoria histórica. |
| `created_at` | `DATETIME` | Fecha de carga. |
| `updated_at` | `DATETIME` | Última modificación. |

Restricciones principales:

```sql
UNIQUE (ruta_remota)
CHECK (tamano_bytes > 0)
FOREIGN KEY (movimiento_id) REFERENCES movimientos(id)
FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
FOREIGN KEY (eliminado_por) REFERENCES usuarios(id)
```

Índices:

```sql
(estado, movimiento_id, created_at)
(movimiento_id, checksum_sha256, estado)
(eliminado_por, eliminado_at)
```

### 8.2 Migración

Archivo:

```text
database/migrations/007_ftp_evidence_files.sql
```

La migración es incremental e inspecciona `information_schema` antes de crear columnas, índices o restricciones. No elimina evidencias ni movimientos.

No mueve archivos heredados. Si existieran filas anteriores, revisa que `ruta_remota` corresponda al transporte configurado antes de habilitar descargas.

---

## 9. Rutas web

| Método | Ruta | Permiso | Vista |
|---|---|---|---|
| GET | `/evidencias` | `evidencias.ver` | Administración de evidencias. |
| GET | `/archivos` | `archivos.administrar` | Navegador remoto. |

El historial de `/movimientos` incluye un acceso directo a:

```text
/evidencias?movement_id={id}
```

cuando el usuario posee `evidencias.ver`.

---

## 10. Endpoints JSON y binarios

### 10.1 Evidencias

| Método | Ruta | Permiso | CSRF | Resultado |
|---|---|---|---:|---|
| GET | `/api/evidencias` | `evidencias.ver` | No | Listado paginado. |
| GET | `/api/evidencias/opciones` | `evidencias.ver` | No | Movimientos, extensiones y límites. |
| GET | `/api/evidencias/estado-almacenamiento` | `evidencias.ver` | No | Diagnóstico del transporte. |
| GET | `/api/evidencias/{id}` | `evidencias.ver` | No | Metadato activo. |
| GET | `/api/evidencias/{id}/descargar` | `evidencias.ver` | No | Descarga autenticada. |
| POST | `/api/movimientos/{id}/evidencias` | `evidencias.crear` | Sí | Carga multipart. |
| DELETE | `/api/evidencias/{id}` | `evidencias.eliminar` | Sí | Baja lógica y física compensada. |

Filtros:

```text
q
status=ACTIVA|ELIMINADA|ALL
movement_id
date_from
date_to
page
per_page
```

### 10.2 Administrador remoto

| Método | Ruta | Permiso | CSRF | Resultado |
|---|---|---|---:|---|
| GET | `/api/archivos/estado` | `archivos.administrar` | No | Estado del transporte. |
| GET | `/api/archivos?path=...` | `archivos.administrar` | No | Lista un directorio. |
| GET | `/api/archivos/descargar?path=...` | `archivos.administrar` | No | Descarga un archivo. |
| POST | `/api/archivos/directorios` | `archivos.administrar` | Sí | Crea un directorio. |
| DELETE | `/api/archivos/directorios` | `archivos.administrar` | Sí | Elimina uno vacío. |
| DELETE | `/api/archivos/archivo` | `archivos.administrar` | Sí | Elimina un huérfano. |

### 10.3 Códigos HTTP

| Código | Uso |
|---:|---|
| `200` | Consulta, descarga o baja correcta. |
| `201` | Evidencia o directorio creado. |
| `400` | Solicitud mal formada. |
| `401` | Sesión ausente o vencida. |
| `403` | Permiso o CSRF inválido. |
| `404` | Movimiento, evidencia, archivo o directorio inexistente. |
| `409` | Duplicado, límite, directorio no vacío o inconsistencia. |
| `413` | Puede producirlo Apache/PHP antes de llegar a SIGIMO. |
| `422` | Validación de archivo o campos. |
| `500` | Error interno controlado. |
| `503` | Transporte remoto no disponible. |

### 10.4 Respuesta de carga

```json
{
  "success": true,
  "message": "La evidencia se cargó correctamente.",
  "data": {
    "item": {
      "id": 18,
      "movimiento_id": 7,
      "nombre_original": "factura.pdf",
      "mime_type": "application/pdf",
      "tamano_bytes": 184220,
      "checksum_sha256": "...",
      "storage_driver": "ftps",
      "estado": "ACTIVA"
    }
  },
  "errors": []
}
```

### 10.5 Error de validación

```json
{
  "success": false,
  "message": "Los datos proporcionados no son válidos.",
  "data": null,
  "errors": {
    "archivo": [
      "El contenido real del archivo no coincide con su extensión autorizada."
    ]
  }
}
```

---

## 11. Flujo de carga

```mermaid
sequenceDiagram
    actor U as Usuario
    participant JS as Fetch API
    participant C as EvidenceController
    participant S as EvidenceService
    participant F as RemoteStorage
    participant DB as MySQL

    U->>JS: Selecciona movimiento y archivo
    JS->>C: POST multipart + CSRF
    C->>S: upload(...)
    S->>S: Valida extensión, MIME, tamaño y SHA-256
    S->>DB: Comprueba movimiento, límite y duplicado
    S->>F: upload(.sigimo-temp/token.part)
    S->>F: verifica tamaño
    S->>F: rename(ruta definitiva por folio)
    S->>DB: BEGIN
    S->>DB: bloquea movimiento
    S->>DB: revalida límite y duplicado
    S->>DB: INSERT evidencias
    S->>DB: INSERT bitácora
    S->>DB: COMMIT
    S-->>C: metadato
    C-->>JS: 201 JSON
```

Si MySQL falla después de promover el archivo:

```text
ROLLBACK
→ intento de DELETE remoto
→ log de compensación si la limpieza falla
```

---

## 12. Flujo de descarga

```mermaid
sequenceDiagram
    actor U as Usuario
    participant C as EvidenceController
    participant S as EvidenceService
    participant F as RemoteStorage
    participant A as AuditService

    U->>C: GET /api/evidencias/{id}/descargar
    C->>S: download(id)
    S->>S: obtiene metadato ACTIVO
    S->>F: descarga a storage/temp
    S->>S: verifica tamaño y SHA-256
    S->>A: registra descarga
    S-->>C: contenido + MIME + nombre
    C-->>U: attachment, no-store
```

El archivo nunca se sirve mediante una URL FTP pública.

---

## 13. Flujo de eliminación

```mermaid
sequenceDiagram
    actor U as Usuario
    participant C as EvidenceController
    participant S as EvidenceService
    participant F as RemoteStorage
    participant DB as MySQL

    U->>C: DELETE /api/evidencias/{id} + CSRF
    C->>S: delete(id)
    S->>DB: BEGIN
    S->>DB: SELECT evidencia FOR UPDATE
    S->>F: rename(activa, .sigimo-trash/...)
    S->>DB: UPDATE estado=ELIMINADA
    S->>DB: INSERT bitácora
    S->>DB: COMMIT
    S->>F: DELETE archivo de papelera
    S-->>C: metadato histórico
    C-->>U: 200 JSON
```

Si el `UPDATE` o la bitácora estricta falla:

```text
ROLLBACK
→ rename(.sigimo-trash, ruta original)
```

---

## 14. Archivos creados o modificados

### 14.1 Infraestructura HTTP

```text
app/DTO/UploadedFile.php
app/Core/Request.php
app/Core/Response.php
```

Cambios:

- `Request` normaliza archivos multipart.
- `UploadedFile` encapsula nombre, temporal, tamaño y error.
- `Response::binary()` prepara descargas con `Content-Length`.

### 14.2 Almacenamiento

```text
app/Services/Storage/RemoteStorageInterface.php
app/Services/Storage/PathGuard.php
app/Services/Storage/LocalStorageService.php
app/Services/Storage/FTPService.php
app/Exceptions/StorageException.php
app/Exceptions/ServiceUnavailableException.php
```

### 14.3 Dominio y persistencia

```text
app/Validation/EvidenceValidator.php
app/DAO/EvidenceDAO.php
app/Services/EvidenceService.php
app/Services/RemoteFileService.php
```

### 14.4 Controladores y rutas

```text
app/Controllers/Api/EvidenceController.php
app/Controllers/Api/RemoteFileController.php
app/Controllers/Web/Files/FileController.php
routes/api.php
routes/web.php
```

### 14.5 Interfaz

```text
resources/views/evidence/index.php
resources/views/files/index.php
resources/views/layouts/main.php
resources/views/movements/index.php
public/assets/js/evidences.js
public/assets/js/remote-files.js
public/assets/js/movements.js
```

### 14.6 Configuración y base

```text
config/storage.php
bootstrap/app.php
.env.example
composer.json
composer.lock
.gitignore
database/schema.sql
database/migrations/007_ftp_evidence_files.sql
database/README.md
```

### 14.7 Diagnóstico y pruebas

```text
bin/check-files.php
bin/files-test.php
bin/storage-test.php
bin/smoke-test.php
```

---

## 15. Variables de entorno

```dotenv
# Selección de transporte
EVIDENCE_STORAGE_DRIVER=local

# Adaptador local
EVIDENCE_LOCAL_ROOT=storage/remote

# Reglas de evidencia
EVIDENCE_MAX_BYTES=10485760
EVIDENCE_MAX_PER_MOVEMENT=20
EVIDENCE_ALLOWED_EXTENSIONS=pdf,jpg,jpeg,png,webp
EVIDENCE_MOVEMENT_DIRECTORY=movimientos
EVIDENCE_TRASH_DIRECTORY=.sigimo-trash
EVIDENCE_TEMP_DIRECTORY=.sigimo-temp
EVIDENCE_VERIFY_DOWNLOAD_CHECKSUM=true
EVIDENCE_DEFAULT_PER_PAGE=15
EVIDENCE_MAX_PER_PAGE=100

# FTP/FTPS
FTP_HOST=
FTP_PORT=21
FTP_USERNAME=
FTP_PASSWORD=
FTP_ROOT=/sigimo
FTP_PASSIVE=true
FTP_TLS=true
FTP_ALLOW_PLAIN=false
FTP_TIMEOUT=30

# Temporal local
TEMP_PATH=storage/temp
```

### 15.1 Reglas de configuración

- `EVIDENCE_STORAGE_DRIVER` solo acepta `local` o `ftp`.
- `FTP_ROOT` no puede ser `/`.
- `FTP_ROOT` debe identificar un subdirectorio dedicado.
- `FTP_USERNAME` no debe ser una cuenta administrativa general.
- `FTP_TLS=true` es el valor recomendado.
- `FTP_ALLOW_PLAIN=false` debe mantenerse en producción.
- `TEMP_PATH` y `EVIDENCE_LOCAL_ROOT` deben permanecer fuera de `public/`.
- El adaptador local rechaza una raíz dentro de `public/`, una raíz simbólica y cualquier recorrido mediante `..`.
- `.env` nunca debe agregarse a Git.

---

## 16. Instalación nueva en XAMPP

### 16.1 Extensiones

Abre el `php.ini` usado por Apache y confirma:

```ini
extension=fileinfo
extension=ftp
extension=openssl
extension=pdo_mysql
```

En algunas distribuciones ya vienen habilitadas y no aparecen como líneas separadas.

Comprueba desde la terminal de XAMPP:

```bat
C:\xampp\php\php.exe -m | findstr /I "fileinfo ftp openssl pdo_mysql"
```

### 16.2 Composer

```powershell
cd C:\xampp\htdocs\sigimo
composer validate --strict
composer install
```

### 16.3 Entorno

```powershell
Copy-Item .env.example .env
composer app:key
```

Para iniciar sin servidor FTP:

```dotenv
EVIDENCE_STORAGE_DRIVER=local
EVIDENCE_LOCAL_ROOT=storage/remote
```

### 16.4 Base de datos

Instalación nueva:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

### 16.5 Verificación

```powershell
composer check:files
composer storage:test
composer test:files
```

---

## 17. Actualización desde la Etapa 06

### 17.1 Respaldo

```bat
C:\xampp\mysql\bin\mysqldump.exe -u root -p --single-transaction sigimo > sigimo_antes_etapa07.sql
```

### 17.2 Código y dependencias

```powershell
cd C:\xampp\htdocs\sigimo
composer validate --strict
composer install
composer dump-autoload -o
```

### 17.3 Migración

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\007_ftp_evidence_files.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

`seeds.sql` es idempotente y conserva las asignaciones de:

```text
evidencias.ver
evidencias.crear
evidencias.eliminar
archivos.administrar
```

### 17.4 Verificación

```powershell
php bin/check-files.php --db
composer test
```

No ejecutes `schema.sql` sobre una base existente.

---

## 18. Configuración FTPS

Ejemplo:

```dotenv
EVIDENCE_STORAGE_DRIVER=ftp
FTP_HOST=ftp.example.com
FTP_PORT=21
FTP_USERNAME=sigimo_evidencias
FTP_PASSWORD=CONTRASENA_ALEATORIA
FTP_ROOT=/sigimo
FTP_PASSIVE=true
FTP_TLS=true
FTP_ALLOW_PLAIN=false
FTP_TIMEOUT=30
```

### 18.1 Usuario remoto recomendado

El usuario debe poder operar únicamente dentro de una carpeta dedicada:

```text
/sigimo
```

Permisos mínimos:

```text
listar
leer
crear directorios
subir
renombrar
eliminar archivos
eliminar directorios vacíos
```

No concedas:

```text
acceso al sistema operativo
acceso a otros sitios
acceso a respaldos
acceso a configuraciones
permisos administrativos del servidor FTP
```

### 18.2 Modo pasivo

`FTP_PASSIVE=true` suele ser necesario detrás de NAT o firewall. El servidor debe exponer y permitir su rango de puertos pasivos.

### 18.3 Limitación de certificado

La extensión FTP nativa de PHP permite solicitar TLS, pero no ofrece una API para configurar CA, nombre esperado o verificación del certificado. FTPS cifra el canal; la autenticidad del endpoint debe reforzarse con infraestructura confiable, segmentación, DNS controlado y credenciales de mínimo privilegio.

Cuando el requisito sea validación estricta del host, debe considerarse en una etapa posterior un transporte con una biblioteca que exponga esa validación o SFTP con verificación de host key.

### 18.4 FTP sin cifrado

Solo en un laboratorio aislado:

```dotenv
EVIDENCE_STORAGE_DRIVER=ftp
FTP_TLS=false
FTP_ALLOW_PLAIN=true
```

Nunca lo uses sobre Internet o una red no confiable.

---

## 19. Interfaz de evidencias

Ruta:

```text
/evidencias
```

Componentes:

- diagnóstico del almacenamiento;
- búsqueda por nombre, descripción, checksum, folio o usuario;
- filtro por estado;
- filtro por movimiento;
- rango de fechas;
- paginación;
- modal de carga;
- selector de movimiento;
- archivo y descripción;
- descarga;
- baja con confirmación;
- indicadores de carga;
- mensajes de validación y conflictos.

La tabla se actualiza sin recarga completa mediante `public/assets/js/evidences.js`.

---

## 20. Interfaz del administrador remoto

Ruta:

```text
/archivos
```

Requiere:

```text
archivos.administrar
```

Componentes:

- estado del transporte;
- ruta actual;
- botón para volver al directorio padre;
- lista de directorios y archivos;
- navegación por doble acción controlada;
- creación de directorios;
- eliminación de directorios vacíos;
- descarga de archivos;
- eliminación de archivos huérfanos;
- confirmaciones y errores.

El módulo no permite cargar archivos arbitrarios. La carga se realiza desde evidencias, donde puede asociarse obligatoriamente a un movimiento y validarse su contenido.

---

## 21. RBAC

| Permiso | Operaciones |
|---|---|
| `evidencias.ver` | Listar, consultar y descargar evidencias. |
| `evidencias.crear` | Cargar evidencias. |
| `evidencias.eliminar` | Retirar una evidencia activa. |
| `archivos.administrar` | Navegar y administrar archivos remotos huérfanos y directorios. |

Asignación inicial:

| Rol | Ver | Crear | Eliminar | Administrar archivos |
|---|---:|---:|---:|---:|
| Administrador | Sí | Sí | Sí | Sí |
| Encargado de almacén | Sí | Sí | Sí | Según semillas actuales, sí. |
| Operador | Sí | Sí | No | No |
| Consulta | Sí | No | No | No |

Los permisos se validan en el servidor. Ocultar un botón no autoriza ni sustituye el Middleware.

---

## 22. Manejo de errores

### 22.1 Conexión rechazada

Respuesta pública:

```http
503 Service Unavailable
Retry-After: 30
```

```json
{
  "success": false,
  "message": "No fue posible almacenar la evidencia en el servidor remoto.",
  "errors": {
    "code": "remote_storage_unavailable",
    "operation": "connect"
  }
}
```

La contraseña, host interno detallado y traza no se exponen.

### 22.2 Transferencia interrumpida

- el archivo temporal se intenta eliminar;
- no se inserta el metadato;
- se registra el error técnico;
- el usuario recibe `503`.

### 22.3 MySQL falla después de la transferencia

- se revierte la transacción;
- se intenta eliminar el archivo promovido;
- si la compensación falla, se registra el huérfano potencial en el log.

### 22.4 Archivo remoto ausente

Si el metadato está activo pero el archivo no existe:

```text
409 Conflict
```

No se marca automáticamente como eliminado. Se requiere conciliación administrativa para no ocultar una pérdida de datos.

### 22.5 Directorio no vacío

El servicio verifica el contenido antes de ejecutar `rmdir`. El servidor también puede rechazar la operación. El resultado es `409` o un error remoto controlado.

---

## 23. Diagnóstico

### 23.1 Verificador de configuración

```powershell
php bin/check-files.php
```

Comprueba:

- driver;
- extensiones `fileinfo` y `ftp`;
- tamaño y extensiones;
- archivos de implementación;
- salud local;
- migración opcional.

Con MySQL:

```powershell
php bin/check-files.php --db
```

Con FTP/FTPS:

```powershell
php bin/check-files.php --remote
```

### 23.2 Ciclo de transporte

```powershell
php bin/storage-test.php
```

Realiza:

```text
connect
createDirectory
upload
size
rename
download
SHA-256
delete
deleteDirectory
close
```

Usa un directorio aleatorio bajo `diagnosticos/` y limpia sus elementos al terminar.

### 23.3 Pruebas unitarias ligeras

```powershell
php bin/files-test.php
```

Incluye:

- rutas válidas e inválidas;
- operaciones del adaptador local;
- MIME y SHA-256;
- extensiones dobles;
- `UploadedFile`;
- respuesta binaria;
- renderizado de vistas;
- rutas y migración.

---

## 24. Resultados ejecutados en el entorno de construcción

Entorno:

```text
PHP 8.4.24 CLI
Node.js 22.16.0
fileinfo: disponible
ftp: disponible
openssl: disponible
PDO: disponible
pdo_mysql: no disponible
Composer: no disponible
MySQL/MariaDB: no disponible
Servidor FTP/FTPS: no disponible
```

Resultados de sintaxis:

```text
PHP: 176 archivos revisados, 0 errores
JavaScript: 11 archivos revisados con node --check, 0 errores
```

Resultados:

| Suite | Pruebas | Fallos | Estado |
|---|---:|---:|---|
| Seguridad | 28 | 0 | Aprobada |
| Catálogos | 32 | 0 | Aprobada |
| Inventario | 37 | 0 | Aprobada |
| Correo y cookies | 39 | 0 | Aprobada |
| Archivos | 40 | 0 | Aprobada |
| Smoke | 79 | 0 | Aprobada |
| **Total** | **255** | **0** | **Aprobado sin MySQL** |

Ciclo real del adaptador local:

```text
Transporte: LOCAL
[OK] Ciclo conectar, crear, subir, listar, renombrar, descargar y eliminar.
```

El verificador produjo:

```text
0 errores
1 advertencia esperada: migración MySQL no comprobada
```

Integración HTTP ejecutada con el servidor incorporado de PHP:

```text
GET /login                                    -> 200
GET /evidencias sin sesión                    -> 302 a /login
GET /archivos sin sesión                      -> 302 a /login
GET /api/evidencias sin sesión                -> 401 JSON
GET /api/archivos sin sesión                  -> 401 JSON
GET /api/csrf                                 -> 200; token de 64 caracteres
GET /assets/js/evidences.js                   -> 200
GET /assets/js/remote-files.js                -> 200
Content-Security-Policy                       -> presente
X-Powered-By                                  -> ausente
```

---

## 25. Pruebas pendientes en XAMPP o integración

No se consideran aprobadas todavía:

1. Ejecución real de `007_ftp_evidence_files.sql`.
2. Inserción persistente de una evidencia.
3. Descarga con metadatos reales.
4. Baja lógica y bitácora en MySQL.
5. Bloqueo `FOR UPDATE` de la evidencia.
6. Doble carga concurrente del mismo checksum.
7. Límite concurrente por movimiento.
8. Compensación ante una transacción MySQL fallida.
9. Conexión a un servidor FTPS real.
10. Negociación de modo pasivo con firewall.
11. Transferencia interrumpida real.
12. Permisos insuficientes del usuario FTP.
13. Navegación completa en un navegador gráfico.
14. Pruebas con archivos grandes próximos al límite.
15. Análisis antimalware externo.

Las instrucciones se encuentran en `docs/pruebas/07-matriz-pruebas.md`.

---

## 26. Errores frecuentes y soluciones

### Error: `Call to undefined function ftp_connect()`

Habilita la extensión FTP en el PHP usado por Apache y CLI. Reinicia Apache.

### Error: `Class "finfo" not found`

Habilita `fileinfo`.

### Error: `FTP sin cifrado está deshabilitado`

Usa:

```dotenv
FTP_TLS=true
```

Solo en laboratorio aislado:

```dotenv
FTP_TLS=false
FTP_ALLOW_PLAIN=true
```

### Error: autenticación rechazada

Revisa:

```text
FTP_HOST
FTP_PORT
FTP_USERNAME
FTP_PASSWORD
```

No registres la contraseña en capturas ni issues.

### Error: no puede listar o transferir

Comprueba:

- modo pasivo;
- puertos del firewall;
- permisos de `FTP_ROOT`;
- cuota;
- ruta raíz;
- TLS habilitado en el servidor.

### Error: `POST Content-Length exceeds the limit`

Alinea:

```ini
upload_max_filesize
post_max_size
```

con `EVIDENCE_MAX_BYTES`.

### Error: MIME no coincide

No basta con cambiar la extensión. El contenido debe ser un PDF o imagen válido según `fileinfo`.

### Error: archivo duplicado

El SHA-256 ya está activo en el mismo movimiento. Descarga o consulta la evidencia existente.

### Error: no se puede eliminar desde `/archivos`

El archivo pertenece a una evidencia activa. Utiliza `/evidencias` y el permiso `evidencias.eliminar`.

### Error: directorio no vacío

Elimina primero los archivos huérfanos o las evidencias mediante sus flujos autorizados. Los directorios con contenido no se borran recursivamente.

### Error: almacenamiento local dentro de `public/`

Mueve `EVIDENCE_LOCAL_ROOT` fuera de `public/`. El valor recomendado es:

```dotenv
EVIDENCE_LOCAL_ROOT=storage/remote
```

---

## 27. Criterios de aceptación

La etapa se considera aceptada cuando:

- [x] Existe una interfaz de almacenamiento independiente del transporte.
- [x] Existe una implementación local privada.
- [x] Existe una implementación FTP/FTPS.
- [x] FTPS es el valor recomendado.
- [x] FTP plano exige aceptación explícita.
- [x] Las rutas quedan confinadas.
- [x] Las evidencias se organizan por folio.
- [x] Se validan extensión, MIME, tamaño y nombre.
- [x] Se calcula SHA-256.
- [x] Se guardan metadatos completos.
- [x] La carga usa Fetch y multipart.
- [x] La descarga requiere sesión y permiso.
- [x] La baja conserva historial.
- [x] Se registran eventos en bitácora.
- [x] El administrador remoto no elimina evidencias activas.
- [x] Los directorios solo se eliminan vacíos.
- [x] Las credenciales se mantienen en `.env`.
- [x] Las pruebas locales se ejecutan sin fallos.
- [ ] La migración se ejecuta en MySQL real.
- [ ] La conexión se comprueba contra FTPS real.
- [ ] El flujo completo se valida en XAMPP con navegador.

Los tres últimos puntos dependen de servicios no disponibles en el entorno de construcción y no se declaran aprobados.

---

## 28. Issues sugeridos para GitHub

### Issue 1

```text
feat(storage): crear interfaz y adaptadores local y FTP/FTPS
```

Criterios:

- operaciones completas;
- rutas confinadas;
- FTPS predeterminado;
- pruebas locales.

### Issue 2

```text
feat(evidencias): implementar carga y persistencia por movimiento
```

Criterios:

- validación MIME;
- SHA-256;
- ruta por folio;
- transacción y compensación;
- bitácora.

### Issue 3

```text
feat(evidencias): agregar listado, descarga y baja lógica
```

### Issue 4

```text
feat(archivos): agregar administrador remoto protegido por RBAC
```

### Issue 5

```text
db: agregar migración 007 para metadatos y bajas de evidencias
```

### Issue 6

```text
test(storage): validar rutas, archivos y ciclo de transporte
```

### Issue 7

```text
docs(storage): documentar FTPS, seguridad y operación
```

### Issue 8

```text
ops(storage): validar integración contra servidor FTPS de pruebas
```

Este último issue debe permanecer abierto hasta contar con un servidor real y evidencias de ejecución.

---

## 29. Commits sugeridos

```text
feat(storage): add local and FTP storage adapters
feat(evidence): add secure evidence upload and metadata
feat(evidence): add protected download and logical deletion
feat(files): add remote file administration
fix(security): confine remote paths and reject active content
feat(db): add stage 07 evidence migration
test(storage): add file and transport verification
docs(storage): document FTP and FTPS workflow
```

No se afirma que estos commits o pull requests se hayan realizado. Son comandos y convenciones sugeridas para el repositorio real.

---

## 30. Comandos Git sugeridos

```bash
git switch develop
git pull --ff-only
git switch -c feature/ftp-evidencias

git add app config bootstrap routes resources public database bin docs README.md composer.json composer.lock .env.example .gitignore
git commit -m "feat(storage): add FTP evidence management"
git push -u origin feature/ftp-evidencias
```

Antes del commit:

```powershell
composer validate --strict
composer test
php bin/check-files.php --db --remote
```

No agregues:

```text
.env
vendor/
storage/remote/*
storage/temp/*
credenciales
logs
archivos de evidencia reales
```

---

## 31. Trazabilidad

| Requerimiento | Implementación | Verificación |
|---|---|---|
| Conectar y cerrar | `RemoteStorageInterface`, `FTPService` | `storage-test.php` |
| Listar archivos/directorios | `list()` y `/api/archivos` | Files test + pendiente FTPS |
| Subir archivos | `EvidenceService::upload()` | Files test + pendiente MySQL/FTPS |
| Descargar archivos | `download()` protegido | Smoke + pendiente persistente |
| Eliminar archivos | Baja de evidencia y huérfanos | Lógica implementada + pendiente MySQL |
| Crear directorios | `createDirectory()` | Adaptador local aprobado |
| Eliminar vacíos | `deleteDirectory()` | Adaptador local aprobado |
| Navegación confinada | `PathGuard` | Pruebas de traversal aprobadas |
| Asociar al folio | `movementDirectory()` | Inspección y pruebas estáticas |
| Guardar metadatos | `EvidenceDAO` y migración 007 | Pendiente MySQL |
| Validar formatos/tamaño | `EvidenceValidator` | Pruebas aprobadas |
| Evitar ejecutables | lista de extensiones peligrosas | Prueba `shell.php.png` aprobada |
| Variables de entorno | `config/storage.php` | Verificador aprobado |
| FTPS | `ftp_ssl_connect()` | Implementado; pendiente servidor real |
| Consistencia | temporales, transacciones y papelera | Lógica implementada; pendiente integración |

---

## 32. Conclusión de la etapa

SIGIMO 0.7.0 incorpora una capa completa de evidencias digitales sin acoplar el dominio a un servidor específico. Las cargas se validan por contenido, se confinan a una jerarquía por folio, se registran con metadatos auditables y se descargan exclusivamente a través de rutas autenticadas. El administrador remoto permite las operaciones requeridas sin conceder acceso fuera de la raíz autorizada ni permitir que se borren archivos activos al margen de su metadato.

La opción local hace posible desarrollar y ejecutar pruebas sin un servicio externo. El transporte FTP/FTPS está implementado y preparado para XAMPP, pero su validación definitiva debe realizarse contra un servidor de pruebas real. La siguiente etapa puede utilizar los metadatos de evidencias en informes o indicadores sin modificar esta arquitectura.
