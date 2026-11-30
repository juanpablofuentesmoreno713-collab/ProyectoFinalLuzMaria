-- SIGIMO Etapa 05 - Inventario, movimientos, concurrencia y Kardex.
-- Ejecutar sobre una base actualizada hasta la Etapa 04.
-- Es idempotente: no elimina movimientos ni modifica cantidades existentes.

USE sigimo;

CREATE TABLE IF NOT EXISTS folio_secuencias (
    fecha DATE NOT NULL,
    tipo ENUM('ENTRADA', 'SALIDA', 'TRANSFERENCIA', 'ANULACION') NOT NULL,
    ultimo_numero INT UNSIGNED NOT NULL DEFAULT 1,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (fecha, tipo),
    CONSTRAINT chk_folio_secuencias_numero CHECK (ultimo_numero > 0)
) ENGINE=InnoDB;

DELIMITER $$

DROP PROCEDURE IF EXISTS sigimo_add_column_if_missing$$
CREATE PROCEDURE sigimo_add_column_if_missing(
    IN p_table_name VARCHAR(64),
    IN p_column_name VARCHAR(64),
    IN p_ddl TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = DATABASE()
          AND table_name = p_table_name
          AND column_name = p_column_name
    ) THEN
        SET @sigimo_ddl = p_ddl;
        PREPARE sigimo_stmt FROM @sigimo_ddl;
        EXECUTE sigimo_stmt;
        DEALLOCATE PREPARE sigimo_stmt;
    END IF;
END$$

DROP PROCEDURE IF EXISTS sigimo_add_index_if_missing$$
CREATE PROCEDURE sigimo_add_index_if_missing(
    IN p_table_name VARCHAR(64),
    IN p_index_name VARCHAR(64),
    IN p_ddl TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.statistics
        WHERE table_schema = DATABASE()
          AND table_name = p_table_name
          AND index_name = p_index_name
    ) THEN
        SET @sigimo_ddl = p_ddl;
        PREPARE sigimo_stmt FROM @sigimo_ddl;
        EXECUTE sigimo_stmt;
        DEALLOCATE PREPARE sigimo_stmt;
    END IF;
END$$

DROP PROCEDURE IF EXISTS sigimo_add_constraint_if_missing$$
CREATE PROCEDURE sigimo_add_constraint_if_missing(
    IN p_table_name VARCHAR(64),
    IN p_constraint_name VARCHAR(64),
    IN p_ddl TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.table_constraints
        WHERE constraint_schema = DATABASE()
          AND table_name = p_table_name
          AND constraint_name = p_constraint_name
    ) THEN
        SET @sigimo_ddl = p_ddl;
        PREPARE sigimo_stmt FROM @sigimo_ddl;
        EXECUTE sigimo_stmt;
        DEALLOCATE PREPARE sigimo_stmt;
    END IF;
END$$

DELIMITER ;

CALL sigimo_add_column_if_missing(
    'movimientos',
    'idempotency_key',
    'ALTER TABLE movimientos ADD COLUMN idempotency_key VARCHAR(64) NULL AFTER updated_at'
);

CALL sigimo_add_column_if_missing(
    'detalle_movimientos',
    'stock_origen_anterior',
    'ALTER TABLE detalle_movimientos ADD COLUMN stock_origen_anterior DECIMAL(15,3) NULL AFTER precio_unitario_referencia'
);
CALL sigimo_add_column_if_missing(
    'detalle_movimientos',
    'stock_origen_resultante',
    'ALTER TABLE detalle_movimientos ADD COLUMN stock_origen_resultante DECIMAL(15,3) NULL AFTER stock_origen_anterior'
);
CALL sigimo_add_column_if_missing(
    'detalle_movimientos',
    'stock_destino_anterior',
    'ALTER TABLE detalle_movimientos ADD COLUMN stock_destino_anterior DECIMAL(15,3) NULL AFTER stock_origen_resultante'
);
CALL sigimo_add_column_if_missing(
    'detalle_movimientos',
    'stock_destino_resultante',
    'ALTER TABLE detalle_movimientos ADD COLUMN stock_destino_resultante DECIMAL(15,3) NULL AFTER stock_destino_anterior'
);

CALL sigimo_add_index_if_missing(
    'movimientos',
    'uq_movimientos_usuario_idempotencia',
    'ALTER TABLE movimientos ADD UNIQUE INDEX uq_movimientos_usuario_idempotencia (usuario_id, idempotency_key)'
);
CALL sigimo_add_index_if_missing(
    'movimientos',
    'uq_movimientos_compensado',
    'ALTER TABLE movimientos ADD UNIQUE INDEX uq_movimientos_compensado (movimiento_compensado_id)'
);
CALL sigimo_add_index_if_missing(
    'movimientos',
    'idx_movimientos_tipo_estado_fecha',
    'ALTER TABLE movimientos ADD INDEX idx_movimientos_tipo_estado_fecha (tipo, estado, fecha_movimiento)'
);
CALL sigimo_add_index_if_missing(
    'existencias',
    'idx_existencias_producto_cantidad',
    'ALTER TABLE existencias ADD INDEX idx_existencias_producto_cantidad (producto_id, cantidad)'
);
CALL sigimo_add_index_if_missing(
    'existencias',
    'idx_existencias_almacen_cantidad',
    'ALTER TABLE existencias ADD INDEX idx_existencias_almacen_cantidad (almacen_id, cantidad)'
);


CALL sigimo_add_constraint_if_missing(
    'detalle_movimientos',
    'chk_detalle_stock_origen_anterior',
    'ALTER TABLE detalle_movimientos ADD CONSTRAINT chk_detalle_stock_origen_anterior CHECK (stock_origen_anterior IS NULL OR stock_origen_anterior >= 0)'
);
CALL sigimo_add_constraint_if_missing(
    'detalle_movimientos',
    'chk_detalle_stock_origen_resultante',
    'ALTER TABLE detalle_movimientos ADD CONSTRAINT chk_detalle_stock_origen_resultante CHECK (stock_origen_resultante IS NULL OR stock_origen_resultante >= 0)'
);
CALL sigimo_add_constraint_if_missing(
    'detalle_movimientos',
    'chk_detalle_stock_destino_anterior',
    'ALTER TABLE detalle_movimientos ADD CONSTRAINT chk_detalle_stock_destino_anterior CHECK (stock_destino_anterior IS NULL OR stock_destino_anterior >= 0)'
);
CALL sigimo_add_constraint_if_missing(
    'detalle_movimientos',
    'chk_detalle_stock_destino_resultante',
    'ALTER TABLE detalle_movimientos ADD CONSTRAINT chk_detalle_stock_destino_resultante CHECK (stock_destino_resultante IS NULL OR stock_destino_resultante >= 0)'
);

DROP PROCEDURE IF EXISTS sigimo_add_column_if_missing;
DROP PROCEDURE IF EXISTS sigimo_add_index_if_missing;
DROP PROCEDURE IF EXISTS sigimo_add_constraint_if_missing;
