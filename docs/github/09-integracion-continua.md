# GitHub Actions y colaboración — Etapa 09

## Workflows

### CI

Archivo:

```text
.github/workflows/ci.yml
```

Eventos:

```text
push a main, develop, feature/**, fix/** y release/**
pull_request hacia main o develop
workflow_dispatch manual
```

Permisos:

```yaml
permissions:
  contents: read
```

No se usa `pull_request_target`, no se persisten credenciales del checkout y ningún secreto real se inyecta en pruebas.

### Revisión de dependencias

Archivo:

```text
.github/workflows/dependency-review.yml
```

Analiza los cambios del manifiesto y lock en Pull Requests. Falla desde severidad moderada y aplica la política de licencias definida en `.github/dependency-review-config.yml`.

## Jobs obligatorios

```text
Calidad · PHP 8.2
Calidad · PHP 8.4
Integración · MySQL 8.4 · PHP 8.2
Cambios en dependencias
```

El último check depende de la disponibilidad de Dependency Review en el repositorio.

## Artefactos

La acción publica durante 14 días:

```text
build/logs/*.xml
build/security/*.json
storage/logs/*.log
storage/temp/*.log
```

No deben aparecer contraseñas, tokens ni archivos de evidencia en esos artefactos.

## Protección manual de ramas

En `Settings → Branches` o Rulesets:

1. Crear regla para `main`.
2. Crear regla para `develop`.
3. Exigir Pull Request.
4. Exigir una aprobación.
5. Exigir resolución de conversaciones.
6. Exigir rama actualizada.
7. Seleccionar los checks obligatorios.
8. Bloquear force push.
9. Bloquear eliminación.
10. Limitar bypass.

## Dependabot

`.github/dependabot.yml` programa revisiones semanales para:

```text
Composer
GitHub Actions
```

Los PR usan prefijos Conventional Commits:

```text
chore(deps):
chore(ci):
```

## Flujo de Pull Request

```text
Issue
  ↓
feature/* o fix/*
  ↓
pruebas locales
  ↓
Pull Request a develop
  ↓
CI + Dependency Review
  ↓
revisión humana
  ↓
merge
  ↓
release/*
  ↓
Pull Request a main
```

## Estado honesto

Estos archivos configuran el proceso, pero no crean un repositorio, no activan Rulesets y no ejecutan Actions por sí solos. Esos pasos requieren subir el proyecto a GitHub y acceso administrativo al repositorio.
