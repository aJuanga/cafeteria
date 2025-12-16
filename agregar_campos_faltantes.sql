-- =====================================================
-- SCRIPT PARA AGREGAR CAMPOS FALTANTES
-- Solución completa para errores del sistema
-- =====================================================

USE cafeteria_db;

-- =====================================================
-- 1. AGREGAR CAMPO DESCUENTO A PEDIDOS (SI NO EXISTE)
-- =====================================================

SET @col_exists_descuento = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                             WHERE TABLE_SCHEMA = 'cafeteria_db'
                             AND TABLE_NAME = 'pedidos'
                             AND COLUMN_NAME = 'descuento');

SET @query_descuento = IF(@col_exists_descuento = 0,
                          'ALTER TABLE pedidos ADD COLUMN descuento DECIMAL(10,2) DEFAULT 0.00 AFTER total',
                          'SELECT "El campo descuento ya existe en pedidos" as mensaje');
PREPARE stmt_descuento FROM @query_descuento;
EXECUTE stmt_descuento;
DEALLOCATE PREPARE stmt_descuento;

-- Actualizar descuentos NULL
UPDATE pedidos SET descuento = 0.00 WHERE descuento IS NULL;

-- =====================================================
-- 2. AGREGAR CAMPO FECHA_PEDIDO A PEDIDOS (SI NO EXISTE)
-- =====================================================

SET @col_exists_fecha = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                         WHERE TABLE_SCHEMA = 'cafeteria_db'
                         AND TABLE_NAME = 'pedidos'
                         AND COLUMN_NAME = 'fecha_pedido');

SET @query_fecha = IF(@col_exists_fecha = 0,
                      'ALTER TABLE pedidos ADD COLUMN fecha_pedido DATETIME DEFAULT CURRENT_TIMESTAMP AFTER estado',
                      'SELECT "El campo fecha_pedido ya existe en pedidos" as mensaje');
PREPARE stmt_fecha FROM @query_fecha;
EXECUTE stmt_fecha;
DEALLOCATE PREPARE stmt_fecha;

-- Actualizar fechas NULL con la fecha actual
UPDATE pedidos SET fecha_pedido = CURRENT_TIMESTAMP WHERE fecha_pedido IS NULL;

-- =====================================================
-- 3. VERIFICAR Y CREAR ÍNDICE PARA FECHA_PEDIDO
-- =====================================================

SET @index_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
                     WHERE TABLE_SCHEMA = 'cafeteria_db'
                     AND TABLE_NAME = 'pedidos'
                     AND INDEX_NAME = 'idx_pedidos_fecha_pedido');

SET @query_index = IF(@index_exists = 0,
                      'CREATE INDEX idx_pedidos_fecha_pedido ON pedidos(fecha_pedido)',
                      'SELECT "El índice idx_pedidos_fecha_pedido ya existe" as mensaje');
PREPARE stmt_index FROM @query_index;
EXECUTE stmt_index;
DEALLOCATE PREPARE stmt_index;

-- =====================================================
-- 4. RESUMEN DE CAMBIOS
-- =====================================================

SELECT
    'Campos agregados exitosamente' as resultado,
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = 'cafeteria_db'
     AND TABLE_NAME = 'pedidos'
     AND COLUMN_NAME = 'descuento') as campo_descuento_existe,
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = 'cafeteria_db'
     AND TABLE_NAME = 'pedidos'
     AND COLUMN_NAME = 'fecha_pedido') as campo_fecha_pedido_existe;

SELECT 'Sistema listo para funcionar al 100%' as mensaje;
