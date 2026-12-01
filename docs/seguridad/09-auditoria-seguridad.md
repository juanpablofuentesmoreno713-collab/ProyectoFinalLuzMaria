# Auditoría de seguridad — Etapa 09

## Capas de revisión

```text
1. Lint PHP y JavaScript
2. Auditoría estática de SIGIMO
3. Pruebas unitarias de helpers de seguridad
4. Pruebas funcionales HTTP
5. Pruebas de integración MySQL
6. composer audit --locked
7. Dependency Review en PR
8. Revisión humana obligatoria
```

## Controles automatizados

`bin/security-audit.php` revisa:

- secretos de alta confianza;
- archivos sensibles bajo `public/`;
- `.env` accidental;
- funciones PHP peligrosas;
- PDO con preparaciones nativas;
- CSP;
- cookies Secure;
- CSRF;
- RBAC;
- integridad del lock;
- plantillas sin contraseñas.

## Dependencias

Versiones directas bloqueadas:

```text
PHPMailer 7.2.0
PhpSpreadsheet 5.12.0
Dompdf 3.1.6
```

La revisión definitiva se realiza con:

```powershell
composer audit --locked --no-interaction
```

El workflow falla cuando Composer informa avisos aplicables. La revisión manual de versiones no sustituye la base de avisos de Composer.

## Secretos

No se incluyen:

```text
.env
.env.testing
credenciales MySQL
credenciales SMTP
credenciales FTP
APP_KEY real
tokens
llaves privadas
certificados
```

Los valores usados en CI son exclusivos del contenedor efímero y no sirven fuera de la ejecución.

## Correcciones de la etapa

### DECIMAL sin float

Las existencias ya no se convierten a `float` en validaciones de estado. Esto elimina pérdida de precisión y mantiene coherencia con MySQL `DECIMAL(15,3)`.

### Fórmulas después de CR/LF

La neutralización de CSV/XLSX ahora considera salto de línea inicial, además de `=`, `+`, `-`, `@`, tabulador y retorno de carro.

## Riesgos residuales

- La extensión FTP de PHP no ofrece validación completa del certificado FTPS.
- MIME no sustituye un antivirus.
- El análisis estático propio no sustituye SAST especializado.
- Dependency Review puede requerir funciones del plan de GitHub.
- Un servicio de avisos externo puede estar temporalmente indisponible.
- La seguridad de producción depende de HTTPS, permisos del servidor y secretos externos.

## Recomendaciones para la Etapa 10

- Activar HTTPS y HSTS.
- Usar un gestor de secretos del hosting.
- Habilitar secret scanning y push protection en GitHub.
- Evaluar CodeQL o un SAST PHP adicional.
- Agregar antivirus para evidencias.
- Centralizar logs y alertas.
- Definir política de respaldos y restauración.
