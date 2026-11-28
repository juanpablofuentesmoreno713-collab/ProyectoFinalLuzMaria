# Flujo solicitud-respuesta de SIGIMO

```mermaid
sequenceDiagram
    autonumber
    actor U as Usuario
    participant A as Apache
    participant F as Front Controller
    participant RQ as Request
    participant RT as Router
    participant S as SessionMiddleware
    participant AU as Auth/Guest Middleware
    participant P as PermissionMiddleware
    participant C as CsrfMiddleware
    participant CT as Controller
    participant SV as Service
    participant D as DAO
    participant DB as MySQL/MariaDB
    participant V as View/Response

    U->>A: Solicitud HTTP
    A->>F: Rewrite hacia public/index.php
    F->>RQ: Capturar y normalizar solicitud
    RQ->>RT: Método, ruta, headers y body
    RT->>S: Iniciar y revisar sesión
    S->>AU: Autenticar o comprobar invitado
    AU->>P: Comprobar permiso cuando aplica
    P->>C: Validar CSRF en mutaciones
    C->>CT: Ejecutar acción autorizada
    CT->>SV: Delegar caso de uso
    SV->>D: Consultar o persistir
    D->>DB: SQL preparado mediante PDO
    DB-->>D: Resultado
    D-->>SV: Datos
    SV-->>CT: Resultado de negocio
    CT->>V: Construir HTML o JSON
    V-->>U: Status, headers y cuerpo
```

## Responsabilidades

- Apache sirve archivos públicos y redirige rutas virtuales.
- `public/index.php` es el único punto de entrada PHP web.
- `bootstrap/app.php` carga entorno, configuración, contenedor, sesiones y rutas.
- `Request` evita el uso directo de superglobales en controladores.
- `Router` resuelve método, URI, parámetros y Middleware.
- `SessionMiddleware` aplica timeout y prepara la sesión.
- `AuthMiddleware` recarga la cuenta y permisos desde la base.
- `PermissionMiddleware` valida RBAC en servidor.
- `CsrfMiddleware` protege operaciones con efectos.
- Controller traduce HTTP a un caso de uso.
- Service contiene reglas y transacciones.
- DAO contiene SQL preparado y mapeo de persistencia.
- `AuditService` registra el evento relevante.
- `Application` agrega encabezados defensivos y maneja errores.
