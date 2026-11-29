-- SIGIMO Etapa 04 - Índices para búsquedas y filtros de catálogos.
-- Ejecutar una sola vez sobre una base actualizada hasta la Etapa 03.
-- El script es idempotente y no elimina información.

USE sigimo;

DELIMITER $$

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

DELIMITER ;

CALL sigimo_add_index_if_missing(
    'productos',
    'idx_productos_activo_nombre',
    'ALTER TABLE productos ADD INDEX idx_productos_activo_nombre (activo, nombre)'
);

CALL sigimo_add_index_if_missing(
    'productos',
    'idx_productos_categoria_activo_nombre',
    'ALTER TABLE productos ADD INDEX idx_productos_categoria_activo_nombre (categoria_id, activo, nombre)'
);

CALL sigimo_add_index_if_missing(
    'almacenes',
    'idx_almacenes_activo_codigo',
    'ALTER TABLE almacenes ADD INDEX idx_almacenes_activo_codigo (activo, codigo)'
);

DROP PROCEDURE IF EXISTS sigimo_add_index_if_missing;
