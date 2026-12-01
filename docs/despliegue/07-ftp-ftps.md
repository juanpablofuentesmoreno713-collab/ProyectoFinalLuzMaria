# Despliegue de FTP/FTPS para SIGIMO 0.7.0

## 1. Modo local de desarrollo

```dotenv
EVIDENCE_STORAGE_DRIVER=local
EVIDENCE_LOCAL_ROOT=storage/remote
```

Crear y proteger:

```powershell
New-Item -ItemType Directory -Force storage\remote
New-Item -ItemType Directory -Force storage\temp
```

No publiques `storage/remote` como alias de Apache.

## 2. Requisitos de PHP

```text
fileinfo
ftp
openssl
pdo_mysql
```

Comprobación en XAMPP:

```bat
C:\xampp\php\php.exe -m | findstr /I "fileinfo ftp openssl pdo_mysql"
```

## 3. Servidor FTPS

Configura un usuario dedicado y una raíz como:

```text
/sigimo
```

Permisos mínimos: listar, crear directorios, leer, escribir, renombrar, eliminar archivos y eliminar directorios vacíos.

Ejemplo `.env`:

```dotenv
EVIDENCE_STORAGE_DRIVER=ftp
FTP_HOST=127.0.0.1
FTP_PORT=21
FTP_USERNAME=sigimo
FTP_PASSWORD=CAMBIAR
FTP_ROOT=/sigimo
FTP_PASSIVE=true
FTP_TLS=true
FTP_ALLOW_PLAIN=false
FTP_TIMEOUT=30
```

## 4. Firewall y modo pasivo

Abre:

- puerto de control, normalmente 21;
- rango pasivo configurado en el servidor;
- salida desde el servidor web hacia esos puertos.

Cuando el listado funciona pero una transferencia se queda esperando, revisa primero el rango pasivo y NAT.

## 5. Migración

```bat
C:\xampp\mysql\bin\mysqldump.exe -u root -p --single-transaction sigimo > sigimo_antes_etapa07.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\migrations\007_ftp_evidence_files.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

## 6. Dependencias

```powershell
composer validate --strict
composer install --no-dev --optimize-autoloader
```

## 7. Verificación

```powershell
php bin/check-files.php --db --remote
php bin/storage-test.php
```

Después prueba manualmente:

1. iniciar sesión;
2. crear un movimiento o usar uno existente;
3. cargar PDF y PNG;
4. descargar ambos;
5. comprobar SHA-256 en MySQL;
6. eliminar uno;
7. revisar bitácora;
8. navegar `/archivos`;
9. intentar `../` y comprobar rechazo;
10. verificar que el archivo activo no se elimine como huérfano.

## 8. Producción

- HTTPS obligatorio.
- `APP_DEBUG=false`.
- `FTP_TLS=true`.
- `FTP_ALLOW_PLAIN=false`.
- usuario remoto dedicado;
- rotación de credenciales;
- alertas de fallos;
- respaldo coordinado de MySQL y archivos;
- antivirus o política de riesgo documentada;
- directorios internos excluidos de herramientas manuales.

## 9. Reversión

Antes de revertir código:

1. deshabilita temporalmente cargas;
2. respalda MySQL;
3. respalda FTP_ROOT;
4. conserva las columnas de la migración 007;
5. no elimines metadatos ni archivos;
6. restaura código anterior solo después de evaluar incompatibilidades.

La migración no incluye un `DOWN` destructivo para evitar pérdida de historial.
