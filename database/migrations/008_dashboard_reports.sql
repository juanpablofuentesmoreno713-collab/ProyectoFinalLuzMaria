-- SIGIMO - Etapa 08: índices para Dashboard e informes
USE sigimo;

SET @schema_name = DATABASE();

SET @exists = (
    SELECT COUNT(*) FROM information_schema.statistics
    WHERE table_schema = @schema_name
      AND table_name = 'movimientos'
      AND index_name = 'idx_movimientos_estado_fecha'
);
SET @sql = IF(
    @exists = 0,
    'ALTER TABLE movimientos ADD INDEX idx_movimientos_estado_fecha (estado, fecha_movimiento)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @exists = (
    SELECT COUNT(*) FROM information_schema.statistics
    WHERE table_schema = @schema_name
      AND table_name = 'evidencias'
      AND index_name = 'idx_evidencias_estado_fecha'
);
SET @sql = IF(
    @exists = 0,
    'ALTER TABLE evidencias ADD INDEX idx_evidencias_estado_fecha (estado, created_at)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @exists = (
    SELECT COUNT(*) FROM information_schema.statistics
    WHERE table_schema = @schema_name
      AND table_name = 'detalle_movimientos'
      AND index_name = 'idx_detalle_movimiento_cantidad'
);
SET @sql = IF(
    @exists = 0,
    'ALTER TABLE detalle_movimientos ADD INDEX idx_detalle_movimiento_cantidad (movimiento_id, cantidad)',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
