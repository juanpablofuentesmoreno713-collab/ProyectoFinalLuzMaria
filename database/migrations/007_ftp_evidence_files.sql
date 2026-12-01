-- SIGIMO Etapa 07 - Evidencias digitales y administración FTP/FTPS.
-- Ejecutar sobre una base actualizada hasta la Etapa 06.
-- Es incremental: no elimina evidencias ni movimientos existentes.

USE sigimo;

DELIMITER $$

DROP PROCEDURE IF EXISTS sigimo_07_add_column_if_missing$$
CREATE PROCEDURE sigimo_07_add_column_if_missing(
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

DROP PROCEDURE IF EXISTS sigimo_07_add_index_if_missing$$
CREATE PROCEDURE sigimo_07_add_index_if_missing(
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

DROP PROCEDURE IF EXISTS sigimo_07_add_constraint_if_missing$$
CREATE PROCEDURE sigimo_07_add_constraint_if_missing(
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

CALL sigimo_07_add_column_if_missing(
    'evidencias',
    'descripcion',
    'ALTER TABLE evidencias ADD COLUMN descripcion VARCHAR(500) NULL AFTER checksum_sha256'
);
CALL sigimo_07_add_column_if_missing(
    'evidencias',
    'storage_driver',
    'ALTER TABLE evidencias ADD COLUMN storage_driver VARCHAR(20) NOT NULL DEFAULT ''ftp'' AFTER descripcion'
);
CALL sigimo_07_add_column_if_missing(
    'evidencias',
    'estado',
    'ALTER TABLE evidencias ADD COLUMN estado ENUM(''ACTIVA'',''ELIMINADA'') NOT NULL DEFAULT ''ACTIVA'' AFTER storage_driver'
);
CALL sigimo_07_add_column_if_missing(
    'evidencias',
    'eliminado_por',
    'ALTER TABLE evidencias ADD COLUMN eliminado_por BIGINT UNSIGNED NULL AFTER estado'
);
CALL sigimo_07_add_column_if_missing(
    'evidencias',
    'eliminado_at',
    'ALTER TABLE evidencias ADD COLUMN eliminado_at DATETIME NULL AFTER eliminado_por'
);
CALL sigimo_07_add_column_if_missing(
    'evidencias',
    'ruta_papelera',
    'ALTER TABLE evidencias ADD COLUMN ruta_papelera VARCHAR(700) NULL AFTER eliminado_at'
);
CALL sigimo_07_add_column_if_missing(
    'evidencias',
    'updated_at',
    'ALTER TABLE evidencias ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at'
);

CALL sigimo_07_add_index_if_missing(
    'evidencias',
    'idx_evidencias_estado_movimiento_fecha',
    'ALTER TABLE evidencias ADD INDEX idx_evidencias_estado_movimiento_fecha (estado, movimiento_id, created_at)'
);
CALL sigimo_07_add_index_if_missing(
    'evidencias',
    'idx_evidencias_checksum',
    'ALTER TABLE evidencias ADD INDEX idx_evidencias_checksum (movimiento_id, checksum_sha256, estado)'
);
CALL sigimo_07_add_index_if_missing(
    'evidencias',
    'idx_evidencias_eliminado_fecha',
    'ALTER TABLE evidencias ADD INDEX idx_evidencias_eliminado_fecha (eliminado_por, eliminado_at)'
);

CALL sigimo_07_add_constraint_if_missing(
    'evidencias',
    'fk_evidencias_eliminado_por',
    'ALTER TABLE evidencias ADD CONSTRAINT fk_evidencias_eliminado_por FOREIGN KEY (eliminado_por) REFERENCES usuarios (id) ON UPDATE CASCADE ON DELETE SET NULL'
);
CALL sigimo_07_add_constraint_if_missing(
    'evidencias',
    'chk_evidencias_eliminacion',
    'ALTER TABLE evidencias ADD CONSTRAINT chk_evidencias_eliminacion CHECK (((estado = ''ACTIVA'') AND eliminado_at IS NULL AND eliminado_por IS NULL AND ruta_papelera IS NULL) OR ((estado = ''ELIMINADA'') AND eliminado_at IS NOT NULL AND ruta_papelera IS NOT NULL))'
);

DROP PROCEDURE IF EXISTS sigimo_07_add_column_if_missing;
DROP PROCEDURE IF EXISTS sigimo_07_add_index_if_missing;
DROP PROCEDURE IF EXISTS sigimo_07_add_constraint_if_missing;
