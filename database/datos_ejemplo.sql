-- =====================================================
-- DATOS DE EJEMPLO - CAFETERIA_DB
-- Sistema de Gestión de Cafetería Espressarte
-- Fecha: Diciembre 2025
-- =====================================================

USE cafeteria_db;

-- =====================================================
-- USUARIOS DEL SISTEMA
-- Password: admin123, cajero123, mesero123, cocinero123
-- Hash generado con password_hash() en PHP
-- =====================================================

INSERT INTO usuarios (nombre, email, password, rol, estado) VALUES
('Administrador Principal', 'admin@espressarte.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'administrador', 'activo'),
('María Flores', 'cajero@espressarte.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'cajero', 'activo'),
('Juan Pérez', 'mesero@espressarte.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mesero', 'activo'),
('Carlos Mamani', 'cocinero@espressarte.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'cocinero', 'activo'),
('Ana García', 'almacen@espressarte.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'almacen', 'activo');

-- =====================================================
-- CLIENTES
-- =====================================================

INSERT INTO clientes (nombre, ci, telefono, email, password, puntos, estado) VALUES
('Roberto Gonzales', '1234567', '77123456', 'cliente@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 150, 'activo'),
('Laura Martínez', '2345678', '77234567', 'laura@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 85, 'activo'),
('Pedro Sánchez', '3456789', '77345678', 'pedro@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 200, 'activo'),
('Sofia Torres', '4567890', '77456789', NULL, NULL, 50, 'activo'),
('Diego Rojas', '5678901', '77567890', NULL, NULL, 0, 'activo');

-- =====================================================
-- CATEGORÍAS
-- =====================================================

INSERT INTO categorias (nombre, descripcion, estado) VALUES
('Cafés', 'Variedad de cafés calientes y fríos', 'activo'),
('Bebidas Frías', 'Jugos, smoothies y bebidas heladas', 'activo'),
('Postres', 'Pasteles, tortas y dulces', 'activo'),
('Sándwiches', 'Sándwiches y bocadillos', 'activo'),
('Desayunos', 'Opciones para el desayuno', 'activo'),
('Snacks', 'Bocadillos y aperitivos', 'activo');

-- =====================================================
-- PRODUCTOS
-- =====================================================

INSERT INTO productos (nombre, descripcion, precio, id_categoria, stock, estado) VALUES
-- Cafés
('Café Americano', 'Café negro preparado con agua caliente', 12.00, 1, 100, 'activo'),
('Café Latte', 'Espresso con leche vaporizada', 15.00, 1, 80, 'activo'),
('Cappuccino', 'Espresso con leche y espuma', 16.00, 1, 75, 'activo'),
('Café Moka', 'Espresso con chocolate y leche', 18.00, 1, 60, 'activo'),
('Espresso Simple', 'Shot de espresso puro', 10.00, 1, 120, 'activo'),
('Café Cortado', 'Espresso con un toque de leche', 13.00, 1, 90, 'activo'),

-- Bebidas Frías
('Frappé de Café', 'Café helado batido', 20.00, 2, 50, 'activo'),
('Jugo de Naranja', 'Jugo natural de naranja', 15.00, 2, 40, 'activo'),
('Smoothie de Fresa', 'Batido de fresa con yogurt', 22.00, 2, 35, 'activo'),
('Limonada', 'Limonada natural', 12.00, 2, 60, 'activo'),

-- Postres
('Croissant', 'Croissant de mantequilla', 14.00, 3, 30, 'activo'),
('Tarta de Chocolate', 'Porción de tarta de chocolate', 25.00, 3, 20, 'activo'),
('Cheesecake', 'Porción de cheesecake', 28.00, 3, 15, 'activo'),
('Muffin de Arándanos', 'Muffin casero de arándanos', 16.00, 3, 25, 'activo'),
('Brownie', 'Brownie de chocolate', 18.00, 3, 30, 'activo'),

-- Sándwiches
('Sándwich de Pollo', 'Pollo, lechuga, tomate y mayonesa', 28.00, 4, 25, 'activo'),
('Sándwich Vegetariano', 'Verduras asadas y queso', 25.00, 4, 20, 'activo'),
('Club Sandwich', 'Triple con jamón, queso y huevo', 32.00, 4, 18, 'activo'),

-- Desayunos
('Desayuno Completo', 'Huevos, pan, jugo y café', 35.00, 5, 30, 'activo'),
('Tostadas Francesas', 'Tostadas con miel y fruta', 22.00, 5, 25, 'activo'),
('Omelette', 'Omelette de jamón y queso', 28.00, 5, 20, 'activo'),

-- Snacks
('Galletas Caseras', 'Pack de 5 galletas', 15.00, 6, 40, 'activo'),
('Chips', 'Papas fritas', 10.00, 6, 50, 'activo');

-- =====================================================
-- MESAS
-- =====================================================

INSERT INTO mesas (numero, capacidad, estado, ubicacion) VALUES
('1', 2, 'libre', 'Ventana'),
('2', 2, 'libre', 'Ventana'),
('3', 4, 'libre', 'Centro'),
('4', 4, 'libre', 'Centro'),
('5', 4, 'libre', 'Centro'),
('6', 6, 'libre', 'Terraza'),
('7', 6, 'libre', 'Terraza'),
('8', 2, 'libre', 'Barra'),
('9', 4, 'libre', 'Interior'),
('10', 8, 'libre', 'Privado');

-- =====================================================
-- MATERIA PRIMA
-- =====================================================

INSERT INTO materia_prima (nombre, unidad_medida, cantidad, precio_unitario, estado) VALUES
('Café en grano', 'kg', 50.00, 80.00, 'activo'),
('Leche entera', 'litro', 30.00, 8.00, 'activo'),
('Azúcar blanca', 'kg', 25.00, 6.00, 'activo'),
('Harina de trigo', 'kg', 40.00, 5.00, 'activo'),
('Huevos', 'unidad', 100.00, 1.50, 'activo'),
('Mantequilla', 'kg', 15.00, 35.00, 'activo'),
('Chocolate', 'kg', 10.00, 45.00, 'activo'),
('Fresas', 'kg', 8.00, 25.00, 'activo'),
('Naranjas', 'kg', 20.00, 12.00, 'activo'),
('Limones', 'kg', 15.00, 10.00, 'activo');

-- =====================================================
-- PROVEEDORES
-- =====================================================

INSERT INTO proveedores (nombre, contacto, telefono, email, direccion, estado) VALUES
('Café Premium Bolivia', 'Juan Torrez', '77112233', 'contacto@cafepremium.com', 'Av. Camacho 1234, La Paz', 'activo'),
('Lácteos del Valle', 'María Condori', '77223344', 'ventas@lacteosvalley.com', 'Zona Sur, La Paz', 'activo'),
('Distribuidora El Sol', 'Pedro Mamani', '77334455', 'elsol@distribuidora.com', 'Villa Fátima, La Paz', 'activo'),
('Panadería La Estrella', 'Ana Quispe', '77445566', 'laestrella@panaderia.com', 'Sopocachi, La Paz', 'activo');

-- =====================================================
-- RESEÑAS DE EJEMPLO
-- =====================================================

INSERT INTO resenas (id_producto, id_cliente, nombre_cliente, calificacion, comentario, estado) VALUES
(1, 1, 'Roberto Gonzales', 5, 'Excelente café, el mejor de la ciudad', 'aprobada'),
(1, 2, 'Laura Martínez', 4, 'Muy bueno, aunque un poco fuerte para mi gusto', 'aprobada'),
(2, 3, 'Pedro Sánchez', 5, 'El latte perfecto, muy cremoso', 'aprobada'),
(11, 1, 'Roberto Gonzales', 5, 'Los croissants están deliciosos y frescos', 'aprobada'),
(12, 2, 'Laura Martínez', 5, 'La mejor tarta de chocolate que he probado', 'aprobada'),
(3, NULL, 'Anónimo', 4, 'Buen cappuccino', 'aprobada');

-- =====================================================
-- TRANSACCIONES DE PUNTOS DE EJEMPLO
-- =====================================================

INSERT INTO transaccion_puntos (id_cliente, tipo, puntos, descripcion) VALUES
(1, 'ganado', 50, 'Compra en punto de venta'),
(1, 'ganado', 100, 'Compra en punto de venta'),
(2, 'ganado', 85, 'Compra en punto de venta'),
(3, 'ganado', 200, 'Compra en punto de venta'),
(4, 'ganado', 50, 'Compra en punto de venta');

-- =====================================================
-- MENSAJE DE CONFIRMACIÓN
-- =====================================================
SELECT 'Datos de ejemplo insertados exitosamente' as mensaje;
SELECT
    (SELECT COUNT(*) FROM usuarios) as usuarios,
    (SELECT COUNT(*) FROM clientes) as clientes,
    (SELECT COUNT(*) FROM categorias) as categorias,
    (SELECT COUNT(*) FROM productos) as productos,
    (SELECT COUNT(*) FROM mesas) as mesas,
    (SELECT COUNT(*) FROM proveedores) as proveedores;
