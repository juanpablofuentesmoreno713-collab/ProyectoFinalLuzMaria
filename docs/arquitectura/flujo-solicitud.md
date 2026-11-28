# Flujo solicitud-respuesta de SIGIMO

```mermaid
sequenceDiagram
    autonumber
    actor U as Usuario
    participant A as Apache
    participant F as public/index.php
    participant B as bootstrap/app.php
    participant RQ as Request
    participant RT as Router
    participant MW as Middleware
    participant C as Controller
    participant S as Service
    participant D as DAO
    participant DB as MySQL/MariaDB
    participant V as View/Response

    U->>A: Solicitud HTTP
    A->>F: Rewrite hacia Front Controller
    F->>B: Cargar aplicación y PSR-4
    B->>RQ: Capturar método, URI, headers y body
    RQ->>RT: Solicitud normalizada
    RT->>MW: Ejecutar cadena de middleware
    MW->>C: Solicitud autorizada/procesada
    C->>S: Delegar caso de uso
    S->>D: Consultar o persistir
    D->>DB: SQL preparado mediante PDO
    DB-->>D: Resultado
    D-->>S: Datos
    S-->>C: Resultado de negocio
    C->>V: Construir HTML o JSON
    V-->>U: Respuesta HTTP
```

## Responsabilidades

- Apache sirve archivos públicos y redirige rutas virtuales.
- El Front Controller es el único punto de entrada PHP accesible desde web.
- `bootstrap/app.php` carga entorno, configuración, contenedor, dependencias y rutas.
- `Request` evita usar directamente `$_GET`, `$_POST` y `$_SERVER` en controladores.
- `Router` compara método y URI, extrae parámetros y ejecuta middleware.
- El Controller traduce HTTP a una llamada de aplicación.
- El Service contiene reglas y coordinación transaccional.
- El DAO contiene SQL y mapeo de persistencia.
- `Response` controla status, headers y cuerpo.
