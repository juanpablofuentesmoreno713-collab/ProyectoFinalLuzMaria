# SIGIMO

**Sistema Integral de Gestión de Inventario y Movimientos Operativos**

Este repositorio contiene el avance funcional de las etapas 01 y 02 del proyecto académico:

- Etapa 01: análisis y diseño.
- Etapa 02: configuración y arquitectura base.

La aplicación utiliza PHP nativo orientado a objetos, MVC/N-Capas, Composer con PSR-4, Apache, MySQL/MariaDB, PDO, DAO, servicios, Helpers y un Router personalizado.

## Estado actual

La estructura base incluye:

- Front Controller en `public/index.php`.
- Router con GET, POST, PUT y DELETE.
- Parámetros de ruta como `/recurso/{id}`.
- Middleware reutilizable.
- Solicitudes HTML, formularios y JSON.
- Respuestas HTML y JSON consistentes.
- Vistas y layouts PHP.
- Configuración mediante `.env`.
- Conexión PDO perezosa.
- DAO y servicio de diagnóstico.
- Manejo centralizado de errores 400, 403, 404, 405 y 500.
- Esquema relacional y semillas iniciales.
- Comandos CLI de comprobación, clave, pruebas y creación del administrador.

Los módulos de autenticación, catálogos, inventario, correo, FTP, informes y CI se implementarán en las etapas siguientes.

## Requisitos

- Windows 10/11.
- XAMPP con PHP 8.2 o superior, Apache y MySQL/MariaDB.
- Composer 2.
- Extensiones PHP `pdo`, `pdo_mysql`, `json`, `openssl` y `filter`.
- Git.

## Instalación rápida

### 1. Clonar o copiar el proyecto

```powershell
cd C:\xampp\htdocs
git clone URL_DEL_REPOSITORIO sigimo
cd sigimo
```

También puedes extraer el ZIP dentro de `C:\xampp\htdocs\sigimo`.

### 2. Instalar dependencias y generar PSR-4

```powershell
composer install
```

En esta etapa no hay paquetes externos de ejecución; Composer valida la plataforma y genera `vendor/autoload.php` con el namespace `App\\`.

### 3. Crear la configuración local

```powershell
Copy-Item .env.example .env
composer app:key
```

Copia la línea `APP_KEY=...` generada dentro de `.env`. Ajusta los datos de MySQL si tu instalación no utiliza `root` sin contraseña.

### 4. Crear la base de datos

Desde una consola CMD abierta en el proyecto:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root -p sigimo < database\seeds.sql
```

Si `root` no tiene contraseña, presiona Enter cuando se solicite. También es posible importar ambos archivos desde phpMyAdmin, primero `schema.sql` y después `seeds.sql`.

### 5. Crear el usuario administrador

```powershell
php bin/create-admin.php
```

El comando solicita nombre, correo y contraseña. La contraseña se procesa mediante `password_hash()` y no se escribe en los scripts SQL.

### 6. Configurar el Virtual Host

Agrega al final de `C:\xampp\apache\conf\extra\httpd-vhosts.conf`:

```apache
<VirtualHost *:80>
    ServerName sigimo.test
    DocumentRoot "C:/xampp/htdocs/sigimo/public"

    <Directory "C:/xampp/htdocs/sigimo/public">
        Options FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog "logs/sigimo-error.log"
    CustomLog "logs/sigimo-access.log" combined
</VirtualHost>
```

Verifica que `C:\xampp\apache\conf\httpd.conf` incluya estas líneas sin `#` inicial:

```apache
LoadModule rewrite_module modules/mod_rewrite.so
Include conf/extra/httpd-vhosts.conf
```

Ejecuta el Bloc de notas como administrador y agrega a `C:\Windows\System32\drivers\etc\hosts`:

```text
127.0.0.1 sigimo.test
```

Reinicia Apache desde el panel de XAMPP y abre:

```text
http://sigimo.test
```

### 7. Verificar la instalación

```powershell
php bin/check.php --db
composer test:smoke
```

También puedes abrir `http://sigimo.test/api/health`.

## Servidor integrado de PHP

Para una revisión rápida sin Virtual Host:

```powershell
composer serve
```

Abre `http://127.0.0.1:8000`. Este servidor es solo para desarrollo; el entorno objetivo local es Apache mediante XAMPP.

## Comandos disponibles

| Comando | Propósito |
|---|---|
| `composer install` | Valida requisitos y genera el autoload PSR-4. |
| `composer serve` | Inicia el servidor integrado de PHP. |
| `composer check` | Comprueba PHP, extensiones, archivos y permisos. |
| `php bin/check.php --db` | Añade una prueba real de MySQL/MariaDB. |
| `composer test:smoke` | Ejecuta 15 comprobaciones funcionales básicas. |
| `composer app:key` | Genera una clave aleatoria para `APP_KEY`. |
| `composer db:admin` | Ejecuta el asistente de creación del administrador. |
| `composer dump-autoload -o` | Regenera el autoload optimizado. |

## Estructura principal

```text
sigimo/
├── app/
│   ├── Controllers/
│   ├── Core/
│   ├── DAO/
│   ├── Exceptions/
│   ├── Helpers/
│   ├── Middleware/
│   └── Services/
├── bootstrap/app.php
├── config/
├── database/
├── docs/
├── public/
├── resources/views/
├── routes/
├── storage/
├── tests/
├── bin/
├── .env.example
├── .gitignore
├── composer.json
└── composer.lock
```

## Flujo de una solicitud

```text
Navegador
  -> Apache / public/.htaccess
  -> public/index.php
  -> bootstrap/app.php
  -> Request
  -> Router
  -> Middleware
  -> Controller
  -> Service
  -> DAO
  -> PDO / MySQL
  -> Response HTML o JSON
```

## Respuesta JSON base

```json
{
  "success": true,
  "message": "Operación realizada correctamente.",
  "data": {},
  "errors": {}
}
```

## Seguridad de configuración

- Nunca confirmes `.env` en Git.
- No coloques contraseñas reales en `schema.sql` o `seeds.sql`.
- El DocumentRoot debe apuntar exclusivamente a `public/`.
- `storage/logs`, `storage/cache`, `storage/temp` y `storage/exports` deben ser escribibles por PHP.
- En producción, `APP_DEBUG` debe ser `false` y se debe utilizar HTTPS.

## Documentación

- `docs/01-analisis-diseno.md`
- `docs/02-configuracion-arquitectura-base.md`
- `docs/arquitectura/flujo-solicitud.md`
- `docs/api/contrato-json.md`

## Próxima etapa

La etapa 03 implementará autenticación, sesiones, usuarios, roles, permisos, RBAC y Middleware de protección sobre esta base.
