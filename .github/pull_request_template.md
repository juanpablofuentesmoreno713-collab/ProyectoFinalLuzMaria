## Resumen

Describe qué cambia y por qué.

## Issue relacionado

Closes #

## Tipo de cambio

- [ ] Funcionalidad
- [ ] Corrección
- [ ] Refactorización
- [ ] Documentación
- [ ] Pruebas
- [ ] Dependencias o CI

## Riesgos y compatibilidad

Indica migraciones, cambios de `.env`, efectos en datos existentes y procedimiento de reversión.

## Verificación local

- [ ] `composer validate --strict --no-check-publish`
- [ ] `composer install`
- [ ] `composer lint:php`
- [ ] `composer lint:js`
- [ ] `composer security:scan`
- [ ] `composer security:dependencies`
- [ ] `composer test:legacy`
- [ ] `composer test:unit`
- [ ] `composer test:functional`
- [ ] `composer test:integration`, cuando aplica
- [ ] No se incluyeron `.env`, credenciales, secretos, `vendor/` ni artefactos temporales
- [ ] Se actualizaron pruebas y documentación

## Pruebas agregadas o modificadas

| ID o clase | Escenario | Resultado local |
|---|---|---|
| | | |

## Evidencia

Adjunta salidas, capturas o artefactos relevantes. No incluyas datos sensibles.

## Lista final

- [ ] Los checks obligatorios de GitHub Actions están en verde.
- [ ] Las conversaciones de revisión están resueltas.
- [ ] El cambio puede revertirse de forma documentada.
