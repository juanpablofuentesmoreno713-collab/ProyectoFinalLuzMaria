# Guía de colaboración de SIGIMO

## Ramas

- `main`: versión estable.
- `develop`: integración de funcionalidades terminadas.
- `feature/*`: nuevas funcionalidades.
- `fix/*`: correcciones.
- `release/*`: preparación de una entrega.

Ejemplo:

```bash
git switch develop
git pull origin develop
git switch -c feature/arquitectura-base
```

## Conventional Commits

```text
feat: agregar Router personalizado
fix: corregir resolución de parámetros de ruta
docs: documentar Virtual Host de XAMPP
refactor: separar acceso PDO en Database
test: agregar pruebas rápidas del Router
chore: configurar Composer y PSR-4
```

## Reglas mínimas antes de un Pull Request

```bash
composer install
php bin/check.php
composer test:smoke
```

Además:

1. No subir `.env`, credenciales ni `vendor/`.
2. Mantener consistencia con los nombres definidos en la documentación.
3. Agregar o actualizar documentación cuando cambie una ruta o configuración.
4. No declarar pruebas como aprobadas sin ejecutarlas.
5. Usar consultas preparadas en todos los DAO.
6. Conservar controladores delgados y reglas de negocio en servicios.

## Flujo sugerido

```bash
git add .
git commit -m "feat: implementar arquitectura base MVC"
git push -u origin feature/arquitectura-base
```

Después crea un Pull Request contra `develop`, relaciona el issue correspondiente y solicita revisión.
