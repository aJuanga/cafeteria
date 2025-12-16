-- =====================================================
-- SCRIPT PARA CREAR TABLA RESENAS
-- Sistema de Gestión de Cafetería Espressarte
-- Fecha: Diciembre 2025
-- =====================================================

USE cafeteria_db;

-- Crear tabla resenas si no existe
CREATE TABLE IF NOT EXISTS resenas (
    id_resena INT AUTO_INCREMENT PRIMARY KEY,
    id_producto INT NOT NULL,
    id_cliente INT DEFAULT NULL,
    nombre_cliente VARCHAR(100) DEFAULT 'Anónimo',
    calificacion TINYINT NOT NULL CHECK (calificacion BETWEEN 1 AND 5),
    comentario TEXT,
    estado ENUM('pendiente', 'aprobada', 'rechazada') DEFAULT 'pendiente',
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Crear índices para mejorar rendimiento
CREATE INDEX IF NOT EXISTS idx_resenas_producto ON resenas(id_producto);
CREATE INDEX IF NOT EXISTS idx_resenas_estado ON resenas(estado);
CREATE INDEX IF NOT EXISTS idx_resenas_cliente ON resenas(id_cliente);

-- Insertar algunos datos de ejemplo (opcional)
INSERT IGNORE INTO resenas (id_resena, id_producto, nombre_cliente, calificacion, comentario, estado) VALUES
(1, 1, 'María González', 5, 'Excelente café, el mejor de la ciudad', 'aprobada'),
(2, 1, 'Juan Pérez', 4, 'Muy bueno, aunque un poco fuerte para mi gusto', 'aprobada'),
(3, 2, 'Ana López', 5, 'Los croissants están deliciosos', 'aprobada');

SELECT 'Tabla resenas creada exitosamente' as mensaje;
