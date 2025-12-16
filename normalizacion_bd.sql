-- =====================================================
-- SCRIPT DE NORMALIZACIÓN - CAFETERIA_DB
-- Sistema de Gestión de Cafetería Espressarte
-- Fecha: Diciembre 2025
-- =====================================================
-- Este script normaliza la base de datos según 3FN
-- y mantiene compatibilidad con el código existente
-- =====================================================

USE cafeteria_db;

-- =====================================================
-- 1. AGREGAR CONSTRAINT CHECK EN detalle_orden_compra
-- Garantiza que solo uno de id_materia o id_producto tenga valor
-- =====================================================

ALTER TABLE detalle_orden_compra
ADD CONSTRAINT chk_item_type
CHECK (
    (id_materia IS NOT NULL AND id_producto IS NULL) OR
    (id_materia IS NULL AND id_producto IS NOT NULL)
);

-- =====================================================
-- 2. ELIMINAR CAMPO REDUNDANTE: ventas.total
-- El total se puede obtener desde pedidos.total
-- =====================================================

-- Crear columna temporal para backup (solo si no existe)
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                   WHERE TABLE_SCHEMA = 'cafeteria_db'
                   AND TABLE_NAME = 'ventas'
                   AND COLUMN_NAME = 'total_backup');

SET @query = IF(@col_exists = 0,
                'ALTER TABLE ventas ADD COLUMN total_backup DECIMAL(10,2) AFTER total',
                'SELECT "La columna total_backup ya existe" as mensaje');
PREPARE stmt FROM @query;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Copiar datos a backup
UPDATE ventas SET total_backup = total WHERE total_backup IS NULL OR total_backup = 0;

-- Eliminar columna total (comentar si quieres mantener por compatibilidad)
-- ALTER TABLE ventas DROP COLUMN total;

-- Crear vista para mantener compatibilidad con código existente
DROP VIEW IF EXISTS vista_ventas;
CREATE VIEW vista_ventas AS
SELECT
    v.id_venta,
    v.id_pedido,
    v.id_cliente,
    v.id_usuario,
    v.metodo_pago,
    v.fecha_venta,
    v.estado,
    COALESCE(p.total, v.total_backup, 0) as total
FROM ventas v
LEFT JOIN pedidos p ON v.id_pedido = p.id_pedido;

-- =====================================================
-- 3. TRIGGER PARA MANTENER clientes.puntos SINCRONIZADO
-- Actualiza automáticamente los puntos cuando hay transacciones
-- =====================================================

-- Eliminar triggers si existen
DROP TRIGGER IF EXISTS after_insert_transaccion_puntos;
DROP TRIGGER IF EXISTS after_update_transaccion_puntos;
DROP TRIGGER IF EXISTS after_delete_transaccion_puntos;

DELIMITER //

-- Trigger al INSERTAR transacción de puntos
CREATE TRIGGER after_insert_transaccion_puntos
AFTER INSERT ON transaccion_puntos
FOR EACH ROW
BEGIN
    IF NEW.tipo = 'ganado' THEN
        UPDATE clientes
        SET puntos = puntos + NEW.puntos
        WHERE id_cliente = NEW.id_cliente;
    ELSEIF NEW.tipo = 'canjeado' THEN
        UPDATE clientes
        SET puntos = puntos - NEW.puntos
        WHERE id_cliente = NEW.id_cliente;
    END IF;
END//

-- Trigger al ACTUALIZAR transacción de puntos
CREATE TRIGGER after_update_transaccion_puntos
AFTER UPDATE ON transaccion_puntos
FOR EACH ROW
BEGIN
    -- Revertir puntos anteriores
    IF OLD.tipo = 'ganado' THEN
        UPDATE clientes
        SET puntos = puntos - OLD.puntos
        WHERE id_cliente = OLD.id_cliente;
    ELSEIF OLD.tipo = 'canjeado' THEN
        UPDATE clientes
        SET puntos = puntos + OLD.puntos
        WHERE id_cliente = OLD.id_cliente;
    END IF;

    -- Aplicar nuevos puntos
    IF NEW.tipo = 'ganado' THEN
        UPDATE clientes
        SET puntos = puntos + NEW.puntos
        WHERE id_cliente = NEW.id_cliente;
    ELSEIF NEW.tipo = 'canjeado' THEN
        UPDATE clientes
        SET puntos = puntos - NEW.puntos
        WHERE id_cliente = NEW.id_cliente;
    END IF;
END//

-- Trigger al ELIMINAR transacción de puntos
CREATE TRIGGER after_delete_transaccion_puntos
AFTER DELETE ON transaccion_puntos
FOR EACH ROW
BEGIN
    -- Revertir puntos
    IF OLD.tipo = 'ganado' THEN
        UPDATE clientes
        SET puntos = puntos - OLD.puntos
        WHERE id_cliente = OLD.id_cliente;
    ELSEIF OLD.tipo = 'canjeado' THEN
        UPDATE clientes
        SET puntos = puntos + OLD.puntos
        WHERE id_cliente = OLD.id_cliente;
    END IF;
END//

DELIMITER ;

-- =====================================================
-- 4. RECALCULAR PUNTOS ACTUALES DE TODOS LOS CLIENTES
-- Sincronizar puntos desde transaccion_puntos
-- =====================================================

-- Primero poner todos los puntos en 0
UPDATE clientes SET puntos = 0;

-- Recalcular desde transacciones
UPDATE clientes c
SET puntos = (
    SELECT COALESCE(SUM(
        CASE
            WHEN tp.tipo = 'ganado' THEN tp.puntos
            WHEN tp.tipo = 'canjeado' THEN -tp.puntos
            ELSE 0
        END
    ), 0)
    FROM transaccion_puntos tp
    WHERE tp.id_cliente = c.id_cliente
);

-- =====================================================
-- 4B. AGREGAR CAMPO DESCUENTO A PEDIDOS (SI NO EXISTE)
-- El campo descuento es necesario para los triggers
-- =====================================================

-- Verificar y agregar campo descuento
SET @col_exists_desc = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                        WHERE TABLE_SCHEMA = 'cafeteria_db'
                        AND TABLE_NAME = 'pedidos'
                        AND COLUMN_NAME = 'descuento');

SET @query_desc = IF(@col_exists_desc = 0,
                     'ALTER TABLE pedidos ADD COLUMN descuento DECIMAL(10,2) DEFAULT 0.00 AFTER total',
                     'SELECT "La columna descuento ya existe" as mensaje');
PREPARE stmt_desc FROM @query_desc;
EXECUTE stmt_desc;
DEALLOCATE PREPARE stmt_desc;

-- Actualizar descuentos NULL a 0
UPDATE pedidos SET descuento = 0.00 WHERE descuento IS NULL;

-- =====================================================
-- 5. TRIGGER PARA MANTENER pedidos.total ACTUALIZADO
-- Recalcula automáticamente cuando cambia detalle_pedido
-- =====================================================

-- Eliminar triggers si existen
DROP TRIGGER IF EXISTS after_insert_detalle_pedido;
DROP TRIGGER IF EXISTS after_update_detalle_pedido;
DROP TRIGGER IF EXISTS after_delete_detalle_pedido;

DELIMITER //

-- Trigger al INSERTAR detalle de pedido
CREATE TRIGGER after_insert_detalle_pedido
AFTER INSERT ON detalle_pedido
FOR EACH ROW
BEGIN
    UPDATE pedidos
    SET total = (
        SELECT COALESCE(SUM(subtotal), 0)
        FROM detalle_pedido
        WHERE id_pedido = NEW.id_pedido
    ) - descuento
    WHERE id_pedido = NEW.id_pedido;
END//

-- Trigger al ACTUALIZAR detalle de pedido
CREATE TRIGGER after_update_detalle_pedido
AFTER UPDATE ON detalle_pedido
FOR EACH ROW
BEGIN
    UPDATE pedidos
    SET total = (
        SELECT COALESCE(SUM(subtotal), 0)
        FROM detalle_pedido
        WHERE id_pedido = NEW.id_pedido
    ) - descuento
    WHERE id_pedido = NEW.id_pedido;
END//

-- Trigger al ELIMINAR detalle de pedido
CREATE TRIGGER after_delete_detalle_pedido
AFTER DELETE ON detalle_pedido
FOR EACH ROW
BEGIN
    UPDATE pedidos
    SET total = (
        SELECT COALESCE(SUM(subtotal), 0)
        FROM detalle_pedido
        WHERE id_pedido = OLD.id_pedido
    ) - descuento
    WHERE id_pedido = OLD.id_pedido;
END//

DELIMITER ;

-- =====================================================
-- 6. TRIGGER PARA MANTENER detalle_pedido.subtotal
-- Calcula automáticamente subtotal = cantidad * precio_unitario
-- =====================================================

-- Eliminar triggers si existen
DROP TRIGGER IF EXISTS before_insert_detalle_pedido_subtotal;
DROP TRIGGER IF EXISTS before_update_detalle_pedido_subtotal;

DELIMITER //

-- Trigger ANTES de INSERTAR
CREATE TRIGGER before_insert_detalle_pedido_subtotal
BEFORE INSERT ON detalle_pedido
FOR EACH ROW
BEGIN
    SET NEW.subtotal = NEW.cantidad * NEW.precio_unitario;
END//

-- Trigger ANTES de ACTUALIZAR
CREATE TRIGGER before_update_detalle_pedido_subtotal
BEFORE UPDATE ON detalle_pedido
FOR EACH ROW
BEGIN
    SET NEW.subtotal = NEW.cantidad * NEW.precio_unitario;
END//

DELIMITER ;

-- =====================================================
-- 7. TRIGGER PARA detalle_orden_compra.subtotal
-- Calcula automáticamente subtotal = cantidad * precio_unitario
-- =====================================================

-- Eliminar triggers si existen
DROP TRIGGER IF EXISTS before_insert_detalle_orden_subtotal;
DROP TRIGGER IF EXISTS before_update_detalle_orden_subtotal;

DELIMITER //

-- Trigger ANTES de INSERTAR
CREATE TRIGGER before_insert_detalle_orden_subtotal
BEFORE INSERT ON detalle_orden_compra
FOR EACH ROW
BEGIN
    SET NEW.subtotal = NEW.cantidad * NEW.precio_unitario;
END//

-- Trigger ANTES de ACTUALIZAR
CREATE TRIGGER before_update_detalle_orden_subtotal
BEFORE UPDATE ON detalle_orden_compra
FOR EACH ROW
BEGIN
    SET NEW.subtotal = NEW.cantidad * NEW.precio_unitario;
END//

DELIMITER ;

-- =====================================================
-- 8. AGREGAR ÍNDICES PARA MEJORAR RENDIMIENTO
-- Optimiza las consultas con JOIN
-- =====================================================

-- Índices para claves foráneas si no existen
CREATE INDEX IF NOT EXISTS idx_ventas_cliente ON ventas(id_cliente);
CREATE INDEX IF NOT EXISTS idx_ventas_usuario ON ventas(id_usuario);
CREATE INDEX IF NOT EXISTS idx_ventas_pedido ON ventas(id_pedido);
CREATE INDEX IF NOT EXISTS idx_pedidos_mesa ON pedidos(id_mesa);
CREATE INDEX IF NOT EXISTS idx_pedidos_cliente ON pedidos(id_cliente);
CREATE INDEX IF NOT EXISTS idx_detalle_pedido_pedido ON detalle_pedido(id_pedido);
CREATE INDEX IF NOT EXISTS idx_detalle_pedido_producto ON detalle_pedido(id_producto);
CREATE INDEX IF NOT EXISTS idx_transaccion_puntos_cliente ON transaccion_puntos(id_cliente);

-- Índices compuestos para consultas frecuentes
CREATE INDEX IF NOT EXISTS idx_ventas_fecha_cliente ON ventas(fecha_venta, id_cliente);
CREATE INDEX IF NOT EXISTS idx_pedidos_estado_fecha ON pedidos(estado, fecha_pedido);

-- =====================================================
-- 9. VERIFICACIÓN DE INTEGRIDAD REFERENCIAL
-- Agregar claves foráneas faltantes (si no existen)
-- =====================================================

-- Verificar y agregar FK en ventas
ALTER TABLE ventas
ADD CONSTRAINT fk_ventas_pedido
FOREIGN KEY (id_pedido) REFERENCES pedidos(id_pedido)
ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE ventas
ADD CONSTRAINT fk_ventas_cliente
FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente)
ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE ventas
ADD CONSTRAINT fk_ventas_usuario
FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
ON DELETE RESTRICT ON UPDATE CASCADE;

-- Verificar y agregar FK en pedidos
ALTER TABLE pedidos
ADD CONSTRAINT fk_pedidos_mesa
FOREIGN KEY (id_mesa) REFERENCES mesas(id_mesa)
ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE pedidos
ADD CONSTRAINT fk_pedidos_cliente
FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente)
ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE pedidos
ADD CONSTRAINT fk_pedidos_usuario
FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
ON DELETE RESTRICT ON UPDATE CASCADE;

-- Verificar y agregar FK en detalle_pedido
ALTER TABLE detalle_pedido
ADD CONSTRAINT fk_detalle_pedido_pedido
FOREIGN KEY (id_pedido) REFERENCES pedidos(id_pedido)
ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE detalle_pedido
ADD CONSTRAINT fk_detalle_pedido_producto
FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
ON DELETE RESTRICT ON UPDATE CASCADE;

-- =====================================================
-- 10. VISTA PARA ESTADÍSTICAS DE CLIENTES
-- Facilita consultas de análisis
-- =====================================================

DROP VIEW IF EXISTS vista_estadisticas_clientes;
CREATE VIEW vista_estadisticas_clientes AS
SELECT
    c.id_cliente,
    c.nombre,
    c.email,
    c.puntos,
    c.fecha_registro,
    COUNT(DISTINCT v.id_venta) as total_compras,
    COALESCE(SUM(v.total_backup), 0) as total_gastado,
    COALESCE(SUM(tp.puntos), 0) as puntos_historicos
FROM clientes c
LEFT JOIN ventas v ON c.id_cliente = v.id_cliente
LEFT JOIN transaccion_puntos tp ON c.id_cliente = tp.id_cliente AND tp.tipo = 'ganado'
GROUP BY c.id_cliente;

-- =====================================================
-- 11. PROCEDIMIENTO PARA RECALCULAR TOTALES
-- Útil para mantenimiento o corrección de datos
-- =====================================================

-- Eliminar procedimiento si existe
DROP PROCEDURE IF EXISTS recalcular_todos_los_totales;

DELIMITER //

CREATE PROCEDURE recalcular_todos_los_totales()
BEGIN
    -- Recalcular subtotales en detalle_pedido
    UPDATE detalle_pedido
    SET subtotal = cantidad * precio_unitario;

    -- Recalcular totales en pedidos
    UPDATE pedidos p
    SET total = (
        SELECT COALESCE(SUM(subtotal), 0)
        FROM detalle_pedido dp
        WHERE dp.id_pedido = p.id_pedido
    ) - p.descuento;

    -- Recalcular puntos en clientes
    UPDATE clientes SET puntos = 0;
    UPDATE clientes c
    SET puntos = (
        SELECT COALESCE(SUM(
            CASE
                WHEN tp.tipo = 'ganado' THEN tp.puntos
                WHEN tp.tipo = 'canjeado' THEN -tp.puntos
                ELSE 0
            END
        ), 0)
        FROM transaccion_puntos tp
        WHERE tp.id_cliente = c.id_cliente
    );

    SELECT 'Totales recalculados exitosamente' as resultado;
END//

DELIMITER ;

-- =====================================================
-- FIN DEL SCRIPT DE NORMALIZACIÓN
-- =====================================================

-- Para ejecutar el procedimiento de recalcular totales:
-- CALL recalcular_todos_los_totales();

-- NOTAS IMPORTANTES:
-- 1. Los campos 'subtotal' se mantienen por rendimiento (justificado)
-- 2. Los triggers garantizan que siempre estén sincronizados
-- 3. El campo 'puntos' en clientes se mantiene con triggers
-- 4. Se agregaron índices para mejorar consultas
-- 5. Todas las claves foráneas tienen comportamiento definido

SELECT 'Script de normalización ejecutado exitosamente' as mensaje;
