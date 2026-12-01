# Seguridad de FTP/FTPS y evidencias — Etapa 07

## 1. Modelo de amenazas

Activos protegidos:

- credenciales FTP;
- archivos de evidencia;
- metadatos y checksum;
- movimientos y bitácora;
- directorio remoto autorizado;
- servidor web y sesiones.

Amenazas consideradas:

- traversal mediante `..` o rutas absolutas;
- carga de ejecutables con extensión engañosa;
- MIME declarado falso;
- sobrescritura de archivos;
- acceso directo sin autenticación;
- eliminación al margen de MySQL;
- FTP sin cifrado;
- exposición de credenciales;
- directorios simbólicos en modo local;
- inconsistencia por fallos parciales;
- archivos demasiado grandes;
- XSS mediante nombres originales;
- descarga en línea de contenido activo.

## 2. Controles

### Rutas

`PathGuard` normaliza separadores, rechaza rutas absolutas, unidades, esquemas, caracteres de control y cualquier segmento `..`. `FTP_ROOT` permanece fijo en el servidor.

### Adaptador local

- se ubica fuera de `public/`;
- rechaza enlaces simbólicos en cualquier segmento;
- ignora entradas ocultas;
- usa permisos de directorio `0770` como solicitud máxima, sujetos a `umask`.

### Transporte remoto

- `FTP_TLS=true` de forma predeterminada;
- FTP plano requiere `FTP_ALLOW_PLAIN=true`;
- modo pasivo configurable;
- timeout acotado;
- usuario de mínimo privilegio;
- credenciales en `.env`.

La extensión FTP nativa de PHP no ofrece configuración de validación del certificado. FTPS cifra el canal, pero el despliegue debe controlar DNS, red y proveedor. No se debe presentar esto como equivalente a una verificación estricta de host.

### Validación

- lista positiva de extensiones;
- MIME real mediante `fileinfo`;
- rechazo de extensiones ejecutables intermedias;
- tamaño máximo;
- archivo no vacío;
- nombre original normalizado;
- SHA-256;
- máximo por movimiento;
- duplicado por checksum y movimiento.

### Almacenamiento

- nombre remoto aleatorio;
- carga temporal y promoción por `rename`;
- ruta por folio;
- no se guarda dentro de `public/`;
- áreas internas invisibles;
- no se expone URL FTP.

### Descarga

- autenticación;
- RBAC;
- consulta de metadato activo;
- verificación de tamaño y checksum;
- `Content-Disposition: attachment`;
- `Cache-Control: no-store`;
- `X-Content-Type-Options: nosniff` global;
- nombre de cabecera saneado.

### Eliminación

- CSRF;
- permiso granular;
- bloqueo `FOR UPDATE`;
- papelera temporal;
- baja lógica;
- bitácora estricta dentro de transacción;
- restauración remota si falla MySQL;
- bloqueo de eliminación directa desde el administrador remoto.

## 3. Riesgos residuales

1. La detección MIME no sustituye antivirus.
2. Un proceso terminado abruptamente puede dejar un archivo en la papelera o un huérfano remoto.
3. FTP/FTPS no proporciona una transacción distribuida con MySQL.
4. La extensión FTP no verifica certificados mediante una CA configurable.
5. Un administrador remoto autorizado puede descargar archivos huérfanos.
6. El contenido se carga en memoria para responder la descarga, acotado por el máximo configurado.

Mitigaciones recomendadas:

- antivirus o sandbox;
- conciliación programada;
- monitoreo de `.sigimo-temp` y `.sigimo-trash`;
- respaldos de MySQL y almacenamiento;
- pruebas de restauración;
- servidor FTPS dedicado;
- rotación de credenciales;
- alertas por fallos 503;
- HTTPS obligatorio para el sitio.

## 4. Configuración de producción

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://inventario.example.com
SESSION_SECURE_COOKIE=true
HSTS_ENABLED=true

EVIDENCE_STORAGE_DRIVER=ftp
FTP_HOST=ftp.example.com
FTP_PORT=21
FTP_USERNAME=sigimo_evidencias
FTP_PASSWORD=SECRETO
FTP_ROOT=/sigimo
FTP_PASSIVE=true
FTP_TLS=true
FTP_ALLOW_PLAIN=false
FTP_TIMEOUT=30
```

Permisos locales:

```text
.env                  lectura solo por cuenta de servicio
storage/logs          escritura por PHP
storage/temp          escritura por PHP
storage/remote        no usado en modo FTP
public                sin evidencias
```

## 5. Datos que no deben registrarse

- contraseña FTP;
- token CSRF;
- cookie de sesión;
- contenido de la evidencia;
- `.env`;
- trazas con credenciales.

La bitácora sí puede guardar:

- ID de evidencia;
- movimiento y folio;
- nombre original;
- MIME;
- tamaño;
- SHA-256;
- driver;
- ruta relativa;
- usuario, IP, agente y Request ID.

## 6. Lista de revisión

- [ ] FTP_TLS habilitado.
- [ ] FTP plano bloqueado.
- [ ] Usuario confinado a FTP_ROOT.
- [ ] FTP_ROOT no es `/`.
- [ ] Evidencias fuera de public.
- [ ] HTTPS activo.
- [ ] APP_DEBUG desactivado.
- [ ] Límites de PHP alineados.
- [ ] Antivirus o decisión de riesgo documentada.
- [ ] Copias de seguridad y restauración comprobadas.
- [ ] Pruebas de traversal ejecutadas.
- [ ] Credenciales fuera del repositorio.
