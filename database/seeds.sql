-- SIGIMO - Datos iniciales idempotentes
-- El usuario administrador se crea con: php bin/create-admin.php
-- Etapa 03: garantiza roles, permisos granulares y asociaciones RBAC iniciales.

USE sigimo;
START TRANSACTION;

INSERT INTO roles (nombre, descripcion, activo) VALUES
    ('Administrador', 'Acceso total al sistema y a su configuración.', 1),
    ('Encargado de almacén', 'Administra catálogos, inventario, movimientos y reportes.', 1),
    ('Operador', 'Consulta inventario y registra movimientos autorizados.', 1),
    ('Usuario de consulta', 'Acceso de solo lectura a módulos autorizados.', 1)
ON DUPLICATE KEY UPDATE
    descripcion = VALUES(descripcion),
    activo = VALUES(activo);

INSERT INTO permisos (clave, nombre, modulo, descripcion, activo) VALUES
    ('dashboard.ver', 'Consultar dashboard', 'dashboard', 'Permite visualizar indicadores del sistema.', 1),
    ('categorias.ver', 'Consultar categorías', 'categorias', 'Permite listar y consultar categorías.', 1),
    ('categorias.crear', 'Crear categorías', 'categorias', 'Permite registrar categorías.', 1),
    ('categorias.editar', 'Editar categorías', 'categorias', 'Permite actualizar categorías.', 1),
    ('categorias.eliminar', 'Gestionar estado de categorías', 'categorias', 'Permite desactivar y reactivar categorías mediante bajas lógicas.', 1),
    ('productos.ver', 'Consultar productos', 'productos', 'Permite listar y consultar productos.', 1),
    ('productos.crear', 'Crear productos', 'productos', 'Permite registrar productos.', 1),
    ('productos.editar', 'Editar productos', 'productos', 'Permite actualizar productos.', 1),
    ('productos.eliminar', 'Gestionar estado de productos', 'productos', 'Permite desactivar y reactivar productos mediante bajas lógicas.', 1),
    ('almacenes.ver', 'Consultar almacenes', 'almacenes', 'Permite listar y consultar almacenes.', 1),
    ('almacenes.crear', 'Crear almacenes', 'almacenes', 'Permite registrar almacenes.', 1),
    ('almacenes.editar', 'Editar almacenes', 'almacenes', 'Permite actualizar almacenes.', 1),
    ('almacenes.eliminar', 'Gestionar estado de almacenes', 'almacenes', 'Permite desactivar y reactivar almacenes mediante bajas lógicas.', 1),
    ('existencias.ver', 'Consultar existencias', 'existencias', 'Permite consultar inventario por almacén y producto.', 1),
    ('kardex.ver', 'Consultar Kardex', 'inventario', 'Permite consultar el historial de movimientos.', 1),
    ('movimientos.ver', 'Consultar movimientos', 'movimientos', 'Permite consultar entradas, salidas y transferencias.', 1),
    ('movimientos.crear', 'Crear movimientos', 'movimientos', 'Permite registrar movimientos de inventario.', 1),
    ('movimientos.anular', 'Anular movimientos', 'movimientos', 'Permite generar movimientos compensatorios.', 1),
    ('evidencias.ver', 'Consultar evidencias', 'evidencias', 'Permite consultar archivos asociados a movimientos.', 1),
    ('evidencias.crear', 'Cargar evidencias', 'evidencias', 'Permite adjuntar archivos autorizados.', 1),
    ('evidencias.eliminar', 'Eliminar evidencias', 'evidencias', 'Permite retirar evidencias conforme a política.', 1),
    ('reportes.ver', 'Consultar reportes', 'reportes', 'Permite visualizar informes.', 1),
    ('reportes.exportar', 'Exportar reportes', 'reportes', 'Permite exportar Excel, PDF y CSV.', 1),
    ('usuarios.administrar', 'Administrar usuarios', 'administracion', 'Permite gestionar usuarios.', 1),
    ('roles.administrar', 'Administrar roles', 'administracion', 'Permite gestionar roles.', 1),
    ('permisos.administrar', 'Administrar permisos', 'administracion', 'Permite gestionar permisos.', 1),
    ('bitacora.ver', 'Consultar bitácora', 'administracion', 'Permite consultar eventos auditables.', 1),
    ('archivos.administrar', 'Administrar archivos remotos', 'archivos', 'Permite gestionar directorios y archivos FTP/FTPS.', 1)
ON DUPLICATE KEY UPDATE
    nombre = VALUES(nombre),
    modulo = VALUES(modulo),
    descripcion = VALUES(descripcion),
    activo = VALUES(activo);

-- El rol Administrador recibe todos los permisos activos.
INSERT IGNORE INTO rol_permiso (rol_id, permiso_id)
SELECT r.id, p.id
FROM roles r
CROSS JOIN permisos p
WHERE r.nombre = 'Administrador' AND p.activo = 1;

-- Permisos del Encargado de almacén.
INSERT IGNORE INTO rol_permiso (rol_id, permiso_id)
SELECT r.id, p.id
FROM roles r
JOIN permisos p ON p.clave IN (
    'dashboard.ver',
    'categorias.ver', 'categorias.crear', 'categorias.editar', 'categorias.eliminar',
    'productos.ver', 'productos.crear', 'productos.editar', 'productos.eliminar',
    'almacenes.ver', 'almacenes.crear', 'almacenes.editar', 'almacenes.eliminar',
    'existencias.ver', 'kardex.ver',
    'movimientos.ver', 'movimientos.crear', 'movimientos.anular',
    'evidencias.ver', 'evidencias.crear', 'evidencias.eliminar',
    'reportes.ver', 'reportes.exportar'
)
WHERE r.nombre = 'Encargado de almacén';

-- Permisos del Operador.
INSERT IGNORE INTO rol_permiso (rol_id, permiso_id)
SELECT r.id, p.id
FROM roles r
JOIN permisos p ON p.clave IN (
    'dashboard.ver', 'categorias.ver', 'productos.ver', 'almacenes.ver',
    'existencias.ver', 'kardex.ver', 'movimientos.ver', 'movimientos.crear',
    'evidencias.ver', 'evidencias.crear', 'reportes.ver'
)
WHERE r.nombre = 'Operador';

-- Permisos de lectura.
INSERT IGNORE INTO rol_permiso (rol_id, permiso_id)
SELECT r.id, p.id
FROM roles r
JOIN permisos p ON p.clave IN (
    'dashboard.ver', 'categorias.ver', 'productos.ver', 'almacenes.ver',
    'existencias.ver', 'kardex.ver', 'movimientos.ver',
    'evidencias.ver', 'reportes.ver'
)
WHERE r.nombre = 'Usuario de consulta';

INSERT INTO categorias (nombre, descripcion, activo)
VALUES ('General', 'Categoría inicial para productos aún no clasificados.', 1)
ON DUPLICATE KEY UPDATE
    descripcion = VALUES(descripcion),
    activo = VALUES(activo);

INSERT INTO almacenes (codigo, nombre, ubicacion, responsable_usuario_id, activo)
VALUES ('ALM-PRINCIPAL', 'Almacén principal', 'Ubicación pendiente de configurar', NULL, 1)
ON DUPLICATE KEY UPDATE
    nombre = VALUES(nombre),
    ubicacion = VALUES(ubicacion),
    activo = VALUES(activo);

INSERT INTO productos (
    sku,
    nombre,
    descripcion,
    categoria_id,
    unidad_medida,
    precio_unitario,
    stock_minimo,
    activo
)
SELECT
    'SKU-DEMO-001',
    'Producto de demostración',
    'Registro inicial para verificar el catálogo. Puede desactivarse después.',
    c.id,
    'pieza',
    0.00,
    0.000,
    1
FROM categorias c
WHERE c.nombre = 'General'
ON DUPLICATE KEY UPDATE
    nombre = VALUES(nombre),
    descripcion = VALUES(descripcion),
    categoria_id = VALUES(categoria_id),
    unidad_medida = VALUES(unidad_medida),
    activo = VALUES(activo);

INSERT IGNORE INTO existencias (producto_id, almacen_id, cantidad)
SELECT p.id, a.id, 0.000
FROM productos p
CROSS JOIN almacenes a
WHERE p.sku = 'SKU-DEMO-001'
  AND a.codigo = 'ALM-PRINCIPAL';

COMMIT;
