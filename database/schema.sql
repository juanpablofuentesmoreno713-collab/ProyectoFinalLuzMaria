-- SIGIMO - Esquema inicial de base de datos
-- Compatible con MySQL 8.x y MariaDB 10.4+.
-- No contiene contraseñas ni credenciales reales.

CREATE DATABASE IF NOT EXISTS sigimo
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE sigimo;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS bitacora;
DROP TABLE IF EXISTS intentos_login;
DROP TABLE IF EXISTS solicitudes_password;
DROP TABLE IF EXISTS recuperaciones_password;
DROP TABLE IF EXISTS evidencias;
DROP TABLE IF EXISTS detalle_movimientos;
DROP TABLE IF EXISTS movimientos;
DROP TABLE IF EXISTS folio_secuencias;
DROP TABLE IF EXISTS existencias;
DROP TABLE IF EXISTS almacenes;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS rol_permiso;
DROP TABLE IF EXISTS usuario_rol;
DROP TABLE IF EXISTS permisos;
DROP TABLE IF EXISTS roles;
DROP TABLE IF EXISTS usuarios;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE usuarios (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    ultimo_acceso_at DATETIME NULL,
    password_cambiado_at DATETIME NULL,
    session_version INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_usuarios_email UNIQUE (email),
    CONSTRAINT chk_usuarios_activo CHECK (activo IN (0, 1)),
    CONSTRAINT chk_usuarios_session_version CHECK (session_version > 0),
    INDEX idx_usuarios_activo_nombre (activo, nombre)
) ENGINE=InnoDB;

CREATE TABLE roles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL,
    descripcion VARCHAR(255) NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_roles_nombre UNIQUE (nombre),
    CONSTRAINT chk_roles_activo CHECK (activo IN (0, 1)),
    INDEX idx_roles_activo_nombre (activo, nombre)
) ENGINE=InnoDB;

CREATE TABLE permisos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    clave VARCHAR(120) NOT NULL,
    nombre VARCHAR(120) NOT NULL,
    modulo VARCHAR(80) NOT NULL,
    descripcion VARCHAR(255) NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_permisos_clave UNIQUE (clave),
    CONSTRAINT chk_permisos_activo CHECK (activo IN (0, 1)),
    INDEX idx_permisos_modulo_activo (modulo, activo)
) ENGINE=InnoDB;

CREATE TABLE usuario_rol (
    usuario_id BIGINT UNSIGNED NOT NULL,
    rol_id BIGINT UNSIGNED NOT NULL,
    asignado_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (usuario_id, rol_id),
    CONSTRAINT fk_usuario_rol_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_usuario_rol_rol
        FOREIGN KEY (rol_id) REFERENCES roles (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_usuario_rol_rol (rol_id)
) ENGINE=InnoDB;

CREATE TABLE rol_permiso (
    rol_id BIGINT UNSIGNED NOT NULL,
    permiso_id BIGINT UNSIGNED NOT NULL,
    asignado_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (rol_id, permiso_id),
    CONSTRAINT fk_rol_permiso_rol
        FOREIGN KEY (rol_id) REFERENCES roles (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_rol_permiso_permiso
        FOREIGN KEY (permiso_id) REFERENCES permisos (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_rol_permiso_permiso (permiso_id)
) ENGINE=InnoDB;

CREATE TABLE categorias (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    descripcion VARCHAR(500) NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_categorias_nombre UNIQUE (nombre),
    CONSTRAINT chk_categorias_activo CHECK (activo IN (0, 1)),
    INDEX idx_categorias_activo_nombre (activo, nombre)
) ENGINE=InnoDB;

CREATE TABLE productos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(80) NOT NULL,
    nombre VARCHAR(160) NOT NULL,
    descripcion TEXT NULL,
    categoria_id BIGINT UNSIGNED NOT NULL,
    unidad_medida VARCHAR(40) NOT NULL,
    precio_unitario DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    stock_minimo DECIMAL(15, 3) NOT NULL DEFAULT 0.000,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_productos_sku UNIQUE (sku),
    CONSTRAINT fk_productos_categoria
        FOREIGN KEY (categoria_id) REFERENCES categorias (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_productos_precio CHECK (precio_unitario >= 0),
    CONSTRAINT chk_productos_stock_minimo CHECK (stock_minimo >= 0),
    CONSTRAINT chk_productos_activo CHECK (activo IN (0, 1)),
    INDEX idx_productos_categoria_activo (categoria_id, activo),
    INDEX idx_productos_categoria_activo_nombre (categoria_id, activo, nombre),
    INDEX idx_productos_activo_nombre (activo, nombre),
    INDEX idx_productos_nombre (nombre)
) ENGINE=InnoDB;

CREATE TABLE almacenes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(50) NOT NULL,
    nombre VARCHAR(120) NOT NULL,
    ubicacion VARCHAR(255) NULL,
    responsable_usuario_id BIGINT UNSIGNED NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_almacenes_codigo UNIQUE (codigo),
    CONSTRAINT fk_almacenes_responsable
        FOREIGN KEY (responsable_usuario_id) REFERENCES usuarios (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_almacenes_activo CHECK (activo IN (0, 1)),
    INDEX idx_almacenes_activo_nombre (activo, nombre),
    INDEX idx_almacenes_activo_codigo (activo, codigo),
    INDEX idx_almacenes_responsable (responsable_usuario_id)
) ENGINE=InnoDB;

CREATE TABLE existencias (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    producto_id BIGINT UNSIGNED NOT NULL,
    almacen_id BIGINT UNSIGNED NOT NULL,
    cantidad DECIMAL(15, 3) NOT NULL DEFAULT 0.000,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_existencias_producto_almacen UNIQUE (producto_id, almacen_id),
    CONSTRAINT fk_existencias_producto
        FOREIGN KEY (producto_id) REFERENCES productos (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_existencias_almacen
        FOREIGN KEY (almacen_id) REFERENCES almacenes (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_existencias_cantidad CHECK (cantidad >= 0),
    INDEX idx_existencias_almacen_producto (almacen_id, producto_id),
    INDEX idx_existencias_cantidad (cantidad),
    INDEX idx_existencias_producto_cantidad (producto_id, cantidad),
    INDEX idx_existencias_almacen_cantidad (almacen_id, cantidad)
) ENGINE=InnoDB;

CREATE TABLE folio_secuencias (
    fecha DATE NOT NULL,
    tipo ENUM('ENTRADA', 'SALIDA', 'TRANSFERENCIA', 'ANULACION') NOT NULL,
    ultimo_numero INT UNSIGNED NOT NULL DEFAULT 1,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (fecha, tipo),
    CONSTRAINT chk_folio_secuencias_numero CHECK (ultimo_numero > 0)
) ENGINE=InnoDB;

CREATE TABLE movimientos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    folio VARCHAR(50) NOT NULL,
    tipo ENUM('ENTRADA', 'SALIDA', 'TRANSFERENCIA') NOT NULL,
    estado ENUM('BORRADOR', 'CONFIRMADO', 'ANULADO') NOT NULL DEFAULT 'CONFIRMADO',
    almacen_origen_id BIGINT UNSIGNED NULL,
    almacen_destino_id BIGINT UNSIGNED NULL,
    usuario_id BIGINT UNSIGNED NOT NULL,
    movimiento_compensado_id BIGINT UNSIGNED NULL,
    es_compensatorio TINYINT(1) NOT NULL DEFAULT 0,
    motivo VARCHAR(255) NOT NULL,
    observaciones TEXT NULL,
    fecha_movimiento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    idempotency_key VARCHAR(64) NULL,
    CONSTRAINT uq_movimientos_folio UNIQUE (folio),
    CONSTRAINT uq_movimientos_usuario_idempotencia UNIQUE (usuario_id, idempotency_key),
    CONSTRAINT uq_movimientos_compensado UNIQUE (movimiento_compensado_id),
    CONSTRAINT fk_movimientos_origen
        FOREIGN KEY (almacen_origen_id) REFERENCES almacenes (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_movimientos_destino
        FOREIGN KEY (almacen_destino_id) REFERENCES almacenes (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_movimientos_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_movimientos_compensado
        FOREIGN KEY (movimiento_compensado_id) REFERENCES movimientos (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_movimientos_compensatorio CHECK (es_compensatorio IN (0, 1)),
    CONSTRAINT chk_movimientos_almacenes CHECK (
        (tipo = 'ENTRADA' AND almacen_origen_id IS NULL AND almacen_destino_id IS NOT NULL)
        OR (tipo = 'SALIDA' AND almacen_origen_id IS NOT NULL AND almacen_destino_id IS NULL)
        OR (
            tipo = 'TRANSFERENCIA'
            AND almacen_origen_id IS NOT NULL
            AND almacen_destino_id IS NOT NULL
            AND almacen_origen_id <> almacen_destino_id
        )
    ),
    INDEX idx_movimientos_fecha_tipo (fecha_movimiento, tipo),
    INDEX idx_movimientos_usuario_fecha (usuario_id, fecha_movimiento),
    INDEX idx_movimientos_origen_fecha (almacen_origen_id, fecha_movimiento),
    INDEX idx_movimientos_destino_fecha (almacen_destino_id, fecha_movimiento),
    INDEX idx_movimientos_estado (estado),
    INDEX idx_movimientos_tipo_estado_fecha (tipo, estado, fecha_movimiento),
    INDEX idx_movimientos_estado_fecha (estado, fecha_movimiento)
) ENGINE=InnoDB;

CREATE TABLE detalle_movimientos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    movimiento_id BIGINT UNSIGNED NOT NULL,
    producto_id BIGINT UNSIGNED NOT NULL,
    cantidad DECIMAL(15, 3) NOT NULL,
    precio_unitario_referencia DECIMAL(15, 2) NULL,
    stock_origen_anterior DECIMAL(15, 3) NULL,
    stock_origen_resultante DECIMAL(15, 3) NULL,
    stock_destino_anterior DECIMAL(15, 3) NULL,
    stock_destino_resultante DECIMAL(15, 3) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_detalle_movimiento_producto UNIQUE (movimiento_id, producto_id),
    CONSTRAINT fk_detalle_movimientos_movimiento
        FOREIGN KEY (movimiento_id) REFERENCES movimientos (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_detalle_movimientos_producto
        FOREIGN KEY (producto_id) REFERENCES productos (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_detalle_movimientos_cantidad CHECK (cantidad > 0),
    CONSTRAINT chk_detalle_movimientos_precio CHECK (
        precio_unitario_referencia IS NULL OR precio_unitario_referencia >= 0
    ),
    CONSTRAINT chk_detalle_stock_origen_anterior CHECK (
        stock_origen_anterior IS NULL OR stock_origen_anterior >= 0
    ),
    CONSTRAINT chk_detalle_stock_origen_resultante CHECK (
        stock_origen_resultante IS NULL OR stock_origen_resultante >= 0
    ),
    CONSTRAINT chk_detalle_stock_destino_anterior CHECK (
        stock_destino_anterior IS NULL OR stock_destino_anterior >= 0
    ),
    CONSTRAINT chk_detalle_stock_destino_resultante CHECK (
        stock_destino_resultante IS NULL OR stock_destino_resultante >= 0
    ),
    INDEX idx_detalle_producto_movimiento (producto_id, movimiento_id),
    INDEX idx_detalle_movimiento_cantidad (movimiento_id, cantidad)
) ENGINE=InnoDB;

CREATE TABLE evidencias (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    movimiento_id BIGINT UNSIGNED NOT NULL,
    usuario_id BIGINT UNSIGNED NOT NULL,
    nombre_original VARCHAR(255) NOT NULL,
    nombre_remoto VARCHAR(255) NOT NULL,
    ruta_remota VARCHAR(700) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    tamano_bytes BIGINT UNSIGNED NOT NULL,
    checksum_sha256 CHAR(64) NULL,
    descripcion VARCHAR(500) NULL,
    storage_driver VARCHAR(20) NOT NULL DEFAULT 'ftp',
    estado ENUM('ACTIVA', 'ELIMINADA') NOT NULL DEFAULT 'ACTIVA',
    eliminado_por BIGINT UNSIGNED NULL,
    eliminado_at DATETIME NULL,
    ruta_papelera VARCHAR(700) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_evidencias_ruta_remota UNIQUE (ruta_remota),
    CONSTRAINT fk_evidencias_movimiento
        FOREIGN KEY (movimiento_id) REFERENCES movimientos (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_evidencias_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_evidencias_eliminado_por
        FOREIGN KEY (eliminado_por) REFERENCES usuarios (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_evidencias_tamano CHECK (tamano_bytes > 0),
    CONSTRAINT chk_evidencias_eliminacion CHECK (
        (
            estado = 'ACTIVA'
            AND eliminado_at IS NULL
            AND eliminado_por IS NULL
            AND ruta_papelera IS NULL
        )
        OR (
            estado = 'ELIMINADA'
            AND eliminado_at IS NOT NULL
            AND ruta_papelera IS NOT NULL
        )
    ),
    INDEX idx_evidencias_movimiento_fecha (movimiento_id, created_at),
    INDEX idx_evidencias_usuario_fecha (usuario_id, created_at),
    INDEX idx_evidencias_estado_movimiento_fecha (estado, movimiento_id, created_at),
    INDEX idx_evidencias_checksum (movimiento_id, checksum_sha256, estado),
    INDEX idx_evidencias_eliminado_fecha (eliminado_por, eliminado_at),
    INDEX idx_evidencias_estado_fecha (estado, created_at)
) ENGINE=InnoDB;

CREATE TABLE recuperaciones_password (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id BIGINT UNSIGNED NOT NULL,
    tipo ENUM('RECUPERACION', 'CAMBIO_CONFIRMACION') NOT NULL DEFAULT 'RECUPERACION',
    token_hash CHAR(64) NOT NULL,
    password_hash_pendiente VARCHAR(255) NULL,
    solicitado_ip VARCHAR(45) NULL,
    user_agent VARCHAR(500) NULL,
    expira_at DATETIME NOT NULL,
    usado_at DATETIME NULL,
    revocado_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_recuperaciones_token_hash UNIQUE (token_hash),
    CONSTRAINT fk_recuperaciones_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_recuperaciones_pendiente CHECK (
        (tipo = 'RECUPERACION' AND password_hash_pendiente IS NULL)
        OR (tipo = 'CAMBIO_CONFIRMACION' AND password_hash_pendiente IS NOT NULL)
    ),
    INDEX idx_recuperaciones_usuario_tipo_estado (usuario_id, tipo, expira_at, usado_at, revocado_at),
    INDEX idx_recuperaciones_expira (expira_at)
) ENGINE=InnoDB;

CREATE TABLE solicitudes_password (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id BIGINT UNSIGNED NULL,
    email_hash CHAR(64) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    tipo ENUM('RECUPERACION', 'CAMBIO_CONFIRMACION') NOT NULL,
    user_agent VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_solicitudes_password_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_solicitudes_password_email (email_hash, tipo, created_at),
    INDEX idx_solicitudes_password_ip (ip, tipo, created_at),
    INDEX idx_solicitudes_password_fecha (created_at)
) ENGINE=InnoDB;

CREATE TABLE intentos_login (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    exitoso TINYINT(1) NOT NULL DEFAULT 0,
    user_agent VARCHAR(500) NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_intentos_login_exitoso CHECK (exitoso IN (0, 1)),
    INDEX idx_intentos_email_exitoso_fecha (email, exitoso, attempted_at),
    INDEX idx_intentos_ip_exitoso_fecha (ip, exitoso, attempted_at),
    INDEX idx_intentos_fecha (attempted_at)
) ENGINE=InnoDB;

CREATE TABLE bitacora (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id BIGINT UNSIGNED NULL,
    modulo VARCHAR(80) NOT NULL,
    accion VARCHAR(120) NOT NULL,
    entidad VARCHAR(120) NULL,
    entidad_id VARCHAR(120) NULL,
    descripcion VARCHAR(500) NOT NULL,
    metadata_json JSON NULL,
    ip VARCHAR(45) NULL,
    user_agent VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bitacora_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_bitacora_usuario_fecha (usuario_id, created_at),
    INDEX idx_bitacora_modulo_accion_fecha (modulo, accion, created_at),
    INDEX idx_bitacora_entidad (entidad, entidad_id),
    INDEX idx_bitacora_fecha (created_at)
) ENGINE=InnoDB;
