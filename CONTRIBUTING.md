# Guía de colaboración de SIGIMO

## Estrategia de ramas

- `main`: versión estable y publicable.
- `develop`: integración de funcionalidades terminadas.
- `feature/*`: nuevas funcionalidades.
- `fix/*`: correcciones.
- `release/*`: preparación de una entrega.

Ejemplo:

```bash
git switch develop
git pull --ff-only origin develop
git switch -c feature/nombre-descriptivo
```

## Conventional Commits

```text
feat: agregar módulo de productos
fix: conservar precisión decimal al validar existencias
docs: documentar integración continua
test: agregar concurrencia real sobre MySQL
refactor: separar construcción de informes
chore(ci): actualizar workflow de GitHub Actions
```

## Preparación local

```powershell
composer validate --strict --no-check-publish
composer install
Copy-Item .env.testing.example .env.testing
```

La base destinada a integración debe terminar obligatoriamente en `_test`. El script de preparación rechaza otros nombres para reducir el riesgo de borrar datos reales.

```powershell
php bin/test-db-reset.php
```

## Verificaciones obligatorias antes de un Pull Request

```powershell
composer lint:php
composer lint:js
composer security:scan
composer security:dependencies
composer test:legacy
composer test:unit
composer test:functional
composer test:integration
```

La suite de integración requiere MySQL y `pdo_mysql`. La prueba de movimientos simultáneos también requiere `pcntl`, por lo que se ejecuta de forma obligatoria en el job Linux de GitHub Actions y puede omitirse de manera justificada en Windows.

## Reglas de seguridad

1. Nunca subir `.env`, `.env.testing`, credenciales, llaves, certificados, tokens, bases de datos ni `vendor/`.
2. Usar consultas preparadas en todos los DAO.
3. Validar autenticación, permisos y CSRF en el servidor.
4. No debilitar CSP, cookies, validación de archivos ni confinamiento de rutas sin una justificación documentada.
5. No registrar contraseñas, tokens, cookies o credenciales en logs y evidencias.
6. Ejecutar `composer audit --locked` y revisar cualquier cambio de dependencias.
7. No declarar una prueba como aprobada si no existe una ejecución verificable.

## Requisitos del Pull Request

- Relacionar un issue mediante `Closes #N` o `Refs #N`.
- Describir el problema, la solución y los riesgos.
- Incluir pruebas nuevas o justificar por qué no son necesarias.
- Actualizar documentación y `.env.example` cuando cambie configuración.
- Adjuntar evidencia de ejecución cuando el cambio dependa de MySQL, SMTP, FTP/FTPS, XLSX o PDF.
- Esperar que todos los checks obligatorios de CI finalicen correctamente.
- Obtener al menos una revisión antes de integrar en `develop` o `main`.

## Protección recomendada de ramas

Configura en GitHub, de forma manual:

- Pull Request obligatorio para `main` y `develop`.
- Una aprobación mínima.
- Conversaciones resueltas antes de fusionar.
- Rama actualizada antes de fusionar.
- Prohibición de force push y eliminación.
- Checks requeridos:
  - `Calidad · PHP 8.2`
  - `Calidad · PHP 8.4`
  - `Integración · MySQL 8.4 · PHP 8.2`
  - `Cambios en dependencias`, cuando el repositorio tenga Dependency Review disponible.
- Restricción de bypass a administradores, salvo emergencia documentada.

## Flujo sugerido

```bash
git add .
git commit -m "test: agregar integración con MySQL"
git push -u origin feature/pruebas-integracion
```

Después crea un Pull Request contra `develop`, vincula el issue y solicita revisión. No simules commits, revisiones ni resultados de CI: deben realizarse en el repositorio real.
