-- =====================================================
-- SCRIPT PARA AGREGAR CAMPO DESCUENTO
-- Solución rápida para el error del punto de venta
-- =====================================================

USE cafeteria_db;

-- Verificar si el campo descuento ya existe
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                   WHERE TABLE_SCHEMA = 'cafeteria_db'
                   AND TABLE_NAME = 'pedidos'
                   AND COLUMN_NAME = 'descuento');

-- Agregar campo solo si no existe
SET @query = IF(@col_exists = 0,
                'ALTER TABLE pedidos ADD COLUMN descuento DECIMAL(10,2) DEFAULT 0.00 AFTER total',
                'SELECT "El campo descuento ya existe en la tabla pedidos" as mensaje');
PREPARE stmt FROM @query;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Actualizar todos los pedidos existentes con descuento = 0
UPDATE pedidos SET descuento = 0.00 WHERE descuento IS NULL;

SELECT 'Proceso completado: El campo descuento está listo' as mensaje;
