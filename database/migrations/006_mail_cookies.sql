-- SIGIMO Etapa 06 - Correo electrónico, tokens de contraseña y cookies.
-- Ejecutar sobre una base actualizada hasta la Etapa 05.
-- El script es incremental y no elimina usuarios ni movimientos.

USE sigimo;

CREATE TABLE IF NOT EXISTS solicitudes_password (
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

DELIMITER $$

DROP PROCEDURE IF EXISTS sigimo_06_add_column_if_missing$$
CREATE PROCEDURE sigimo_06_add_column_if_missing(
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

DROP PROCEDURE IF EXISTS sigimo_06_add_index_if_missing$$
CREATE PROCEDURE sigimo_06_add_index_if_missing(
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

DROP PROCEDURE IF EXISTS sigimo_06_add_constraint_if_missing$$
CREATE PROCEDURE sigimo_06_add_constraint_if_missing(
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

CALL sigimo_06_add_column_if_missing(
    'usuarios',
    'session_version',
    'ALTER TABLE usuarios ADD COLUMN session_version INT UNSIGNED NOT NULL DEFAULT 1 AFTER password_cambiado_at'
);

CALL sigimo_06_add_column_if_missing(
    'recuperaciones_password',
    'tipo',
    'ALTER TABLE recuperaciones_password ADD COLUMN tipo ENUM(''RECUPERACION'',''CAMBIO_CONFIRMACION'') NOT NULL DEFAULT ''RECUPERACION'' AFTER usuario_id'
);
CALL sigimo_06_add_column_if_missing(
    'recuperaciones_password',
    'password_hash_pendiente',
    'ALTER TABLE recuperaciones_password ADD COLUMN password_hash_pendiente VARCHAR(255) NULL AFTER token_hash'
);
CALL sigimo_06_add_column_if_missing(
    'recuperaciones_password',
    'solicitado_ip',
    'ALTER TABLE recuperaciones_password ADD COLUMN solicitado_ip VARCHAR(45) NULL AFTER password_hash_pendiente'
);
CALL sigimo_06_add_column_if_missing(
    'recuperaciones_password',
    'user_agent',
    'ALTER TABLE recuperaciones_password ADD COLUMN user_agent VARCHAR(500) NULL AFTER solicitado_ip'
);
CALL sigimo_06_add_column_if_missing(
    'recuperaciones_password',
    'revocado_at',
    'ALTER TABLE recuperaciones_password ADD COLUMN revocado_at DATETIME NULL AFTER usado_at'
);
CALL sigimo_06_add_column_if_missing(
    'recuperaciones_password',
    'updated_at',
    'ALTER TABLE recuperaciones_password ADD COLUMN updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at'
);

CALL sigimo_06_add_index_if_missing(
    'recuperaciones_password',
    'idx_recuperaciones_usuario_tipo_estado',
    'ALTER TABLE recuperaciones_password ADD INDEX idx_recuperaciones_usuario_tipo_estado (usuario_id, tipo, expira_at, usado_at, revocado_at)'
);
CALL sigimo_06_add_index_if_missing(
    'recuperaciones_password',
    'idx_recuperaciones_expira',
    'ALTER TABLE recuperaciones_password ADD INDEX idx_recuperaciones_expira (expira_at)'
);

CALL sigimo_06_add_constraint_if_missing(
    'usuarios',
    'chk_usuarios_session_version',
    'ALTER TABLE usuarios ADD CONSTRAINT chk_usuarios_session_version CHECK (session_version > 0)'
);
CALL sigimo_06_add_constraint_if_missing(
    'recuperaciones_password',
    'chk_recuperaciones_pendiente',
    'ALTER TABLE recuperaciones_password ADD CONSTRAINT chk_recuperaciones_pendiente CHECK ((tipo = ''RECUPERACION'' AND password_hash_pendiente IS NULL) OR (tipo = ''CAMBIO_CONFIRMACION'' AND password_hash_pendiente IS NOT NULL))'
);

DROP PROCEDURE IF EXISTS sigimo_06_add_column_if_missing;
DROP PROCEDURE IF EXISTS sigimo_06_add_index_if_missing;
DROP PROCEDURE IF EXISTS sigimo_06_add_constraint_if_missing;
