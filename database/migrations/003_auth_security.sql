-- SIGIMO Etapa 03 - Índices para autenticación, RBAC y bitácora.
-- Ejecutar una sola vez sobre una base creada con la Etapa 02.
-- El script es idempotente: verifica cada índice antes de crearlo o eliminarlo.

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

DROP PROCEDURE IF EXISTS sigimo_drop_index_if_exists$$
CREATE PROCEDURE sigimo_drop_index_if_exists(
    IN p_table_name VARCHAR(64),
    IN p_index_name VARCHAR(64),
    IN p_ddl TEXT
)
BEGIN
    IF EXISTS (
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
    'usuarios',
    'idx_usuarios_activo_nombre',
    'ALTER TABLE usuarios ADD INDEX idx_usuarios_activo_nombre (activo, nombre)'
);

CALL sigimo_add_index_if_missing(
    'roles',
    'idx_roles_activo_nombre',
    'ALTER TABLE roles ADD INDEX idx_roles_activo_nombre (activo, nombre)'
);

CALL sigimo_add_index_if_missing(
    'bitacora',
    'idx_bitacora_fecha',
    'ALTER TABLE bitacora ADD INDEX idx_bitacora_fecha (created_at)'
);

-- La Etapa 02 tenía índices (email, fecha) e (ip, fecha). La limitación de
-- intentos de la Etapa 03 filtra también por exitoso, por lo que se agregan
-- índices compuestos específicos antes de retirar los anteriores.
CALL sigimo_add_index_if_missing(
    'intentos_login',
    'idx_intentos_email_exitoso_fecha',
    'ALTER TABLE intentos_login ADD INDEX idx_intentos_email_exitoso_fecha (email, exitoso, attempted_at)'
);

CALL sigimo_add_index_if_missing(
    'intentos_login',
    'idx_intentos_ip_exitoso_fecha',
    'ALTER TABLE intentos_login ADD INDEX idx_intentos_ip_exitoso_fecha (ip, exitoso, attempted_at)'
);

CALL sigimo_drop_index_if_exists(
    'intentos_login',
    'idx_intentos_email_fecha',
    'ALTER TABLE intentos_login DROP INDEX idx_intentos_email_fecha'
);

CALL sigimo_drop_index_if_exists(
    'intentos_login',
    'idx_intentos_ip_fecha',
    'ALTER TABLE intentos_login DROP INDEX idx_intentos_ip_fecha'
);

DROP PROCEDURE IF EXISTS sigimo_add_index_if_missing;
DROP PROCEDURE IF EXISTS sigimo_drop_index_if_exists;
