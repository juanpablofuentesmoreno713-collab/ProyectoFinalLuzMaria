# Seguridad de catálogos y AJAX — SIGIMO 0.4.0

## 1. Modelo de confianza

El navegador se considera una entrada no confiable. Los atributos `data-can-*`, la validación HTML y los botones visibles solo mejoran la experiencia; ninguna decisión de autorización depende de ellos.

Cada solicitud atraviesa controles en servidor:

```text
RequestIdMiddleware
→ SessionMiddleware
→ NoCacheMiddleware
→ AuthMiddleware
→ PermissionMiddleware
→ CsrfMiddleware (mutaciones)
→ Controller
```

## 2. Matriz RBAC

| Operación | Categorías | Productos | Almacenes |
|---|---|---|---|
| Ver/listar/detalle | `categorias.ver` | `productos.ver` | `almacenes.ver` |
| Crear | `categorias.crear` | `productos.crear` | `almacenes.crear` |
| Editar | `categorias.editar` | `productos.editar` | `almacenes.editar` |
| Desactivar/reactivar | `categorias.eliminar` | `productos.eliminar` | `almacenes.eliminar` |

Un usuario puede tener acceso de solo lectura sin recibir permisos de mutación.

## 3. CSRF

Las operaciones `POST`, `PUT` y `DELETE` requieren `X-CSRF-Token`.

Controles:

- Token criptográfico almacenado en sesión.
- Publicación en metaetiqueta para páginas autenticadas.
- Comparación con `hash_equals()`.
- Rotación en eventos de autenticación sensibles.
- Rechazo con `403` sin ejecutar el controlador.
- El frontend puede renovar el token y repetir una vez cuando detecta uno obsoleto.

## 4. SQL Injection

- Los DAO usan `PDO::prepare()`.
- Los valores se enlazan con tipo adecuado.
- `LIMIT` y `OFFSET` se enlazan como enteros.
- Los identificadores recibidos se convierten a enteros positivos.
- No se concatenan valores del usuario en SQL.
- Los fragmentos de filtro dinámico son ramas internas predefinidas.

## 5. XSS

### Vistas PHP

Los datos impresos en HTML se escapan con el helper de la vista.

### JavaScript

Antes de construir filas con `innerHTML`, `catalog-crud.js` transforma caracteres especiales. Los valores se tratan como texto, no como HTML confiable.

### Encabezados

Se conserva la política defensiva de la etapa 03:

- `Content-Security-Policy`.
- `X-Content-Type-Options: nosniff`.
- `X-Frame-Options: DENY`.
- `Referrer-Policy`.
- `Permissions-Policy`.
- `Cache-Control: no-store` en recursos privados.

## 6. Manipulación de identificadores

No basta con que un registro sea visible. Para cada ID:

1. Se valida que sea positivo.
2. Se consulta nuevamente en servidor.
3. Se devuelve `404` si no existe.
4. La acción se somete al permiso de la ruta.
5. Para cambios de estado, el registro se bloquea dentro de una transacción.

## 7. Integridad y concurrencia

- Las restricciones `UNIQUE` de MySQL son la última defensa de unicidad.
- La validación previa produce mensajes amigables.
- Un conflicto concurrente con código SQL `23000` se traduce a una respuesta controlada.
- Las mutaciones y la bitácora se ejecutan en la misma transacción.
- Las relaciones sensibles se validan con bloqueo cuando procede.
- No se permite baja física.

## 8. Privacidad y minimización

El endpoint de responsables devuelve únicamente:

```text
id
nombre
activo
```

No expone correo, hash de contraseña, roles, tokens ni otros datos de cuenta.

## 9. Reglas de baja lógica

### Categorías

Se rechaza la baja si existen productos activos.

### Productos

Se rechaza la baja si la suma de existencias es mayor a cero.

### Almacenes

Se rechaza la baja si la suma de existencias es mayor a cero.

Estas reglas evitan ocultar recursos que todavía participan en la operación y conservan el historial.

## 10. Auditoría

Eventos registrados:

```text
categoria_creada
categoria_actualizada
categoria_desactivada
categoria_reactivada

producto_creado
producto_actualizado
producto_desactivado
producto_reactivado

almacen_creado
almacen_actualizado
almacen_desactivado
almacen_reactivado
```

La bitácora incluye actor, módulo, acción, entidad, ID, descripción, metadatos saneados, IP, User-Agent, fecha y Request ID.

## 11. Configuración recomendada en producción

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://inventario.example.com
SESSION_SECURE_COOKIE=true
HSTS_ENABLED=true
```

También se debe:

- Publicar solamente `public/` como DocumentRoot.
- Mantener `.env` fuera del repositorio.
- Usar un usuario MySQL con privilegios mínimos.
- Desactivar listados de directorios.
- Mantener PHP, Apache y dependencias actualizados.
- Revisar logs por Request ID sin exponer trazas al usuario.

## 12. Casos negativos que deben verificarse en XAMPP

1. Acceder a `/api/productos` sin sesión: `401`.
2. Acceder con sesión pero sin `productos.ver`: `403`.
3. Enviar `POST` sin CSRF: `403`.
4. Enviar SKU duplicado: `422`/`409` controlado.
5. Enviar un ID de categoría inexistente: `422`.
6. Asignar responsable inactivo: `422`.
7. Desactivar producto con stock: `409`.
8. Desactivar almacén con stock: `409`.
9. Inyectar HTML en nombre/descripción: debe mostrarse como texto.
10. Alterar `data-can-edit` en DevTools: el servidor debe conservar `403`.
