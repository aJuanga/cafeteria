<?php
require_once __DIR__ . '/../conexion.php';

class ReporteController {
    private $db;

    public function __construct($conexion) {
        $this->db = $conexion;
    }

    public function getDashboardStats() {
        $stats = [];
        
        // Ventas del día
        $sql = "SELECT SUM(total) as total FROM ventas WHERE DATE(fecha_venta) = CURDATE()";
        $result = $this->db->query($sql);
        $stats['ventas_dia'] = $result->fetch_assoc()['total'] ?? 0;

        // Ventas semana
        $sql = "SELECT SUM(total) as total FROM ventas WHERE YEARWEEK(fecha_venta, 1) = YEARWEEK(CURDATE(), 1)";
        $result = $this->db->query($sql);
        $stats['ventas_semana'] = $result->fetch_assoc()['total'] ?? 0;

        // Ventas mes
        $sql = "SELECT SUM(total) as total FROM ventas WHERE MONTH(fecha_venta) = MONTH(CURDATE()) AND YEAR(fecha_venta) = YEAR(CURDATE())";
        $result = $this->db->query($sql);
        $stats['ventas_mes'] = $result->fetch_assoc()['total'] ?? 0;

        // Total clientes
        $sql = "SELECT COUNT(*) as total FROM clientes";
        $result = $this->db->query($sql);
        $stats['total_clientes'] = $result->fetch_assoc()['total'] ?? 0;

        return $stats;
    }

    public function getTopProductos($limit = 10) {
        $sql = "SELECT p.nombre, SUM(dp.cantidad) as total_vendido 
                FROM detalle_pedido dp 
                JOIN productos p ON dp.id_producto = p.id_producto 
                GROUP BY dp.id_producto 
                ORDER BY total_vendido DESC 
                LIMIT $limit";
        return $this->db->query($sql);
    }

    public function getVentasPorCategoria() {
        $sql = "SELECT c.nombre, SUM(dp.subtotal) as total 
                FROM detalle_pedido dp 
                JOIN productos p ON dp.id_producto = p.id_producto 
                JOIN categorias c ON p.id_categoria = c.id_categoria 
                GROUP BY c.id_categoria";
        return $this->db->query($sql);
    }

    public function getProductosMenosVendidos($limit = 5) {
        $sql = "SELECT p.nombre, IFNULL(SUM(dp.cantidad), 0) as total_vendido 
                FROM productos p 
                LEFT JOIN detalle_pedido dp ON p.id_producto = dp.id_producto 
                GROUP BY p.id_producto 
                ORDER BY total_vendido ASC 
                LIMIT $limit";
        return $this->db->query($sql);
    }

    public function getHorasPico() {
        $sql = "SELECT HOUR(fecha_venta) as hora, COUNT(*) as transacciones, SUM(total) as total_ventas 
                FROM ventas 
                GROUP BY HOUR(fecha_venta) 
                ORDER BY total_ventas DESC 
                LIMIT 5";
        return $this->db->query($sql);
    }

    public function getValorInventario() {
        // Valor de productos terminados + Materia prima
        $sqlProd = "SELECT SUM(stock * precio) as total FROM productos";
        $sqlMat = "SELECT SUM(cantidad * precio_unitario) as total FROM materia_prima";
        
        $valProd = $this->db->query($sqlProd)->fetch_assoc()['total'] ?? 0;
        $valMat = $this->db->query($sqlMat)->fetch_assoc()['total'] ?? 0;
        
        return ['productos' => $valProd, 'insumos' => $valMat, 'total' => $valProd + $valMat];
    }

    public function getMetodosPago($fecha_inicio, $fecha_fin) {
        $sql = "SELECT metodo_pago, COUNT(*) as cantidad, SUM(total) as total 
                FROM ventas 
                WHERE DATE(fecha_venta) BETWEEN '$fecha_inicio' AND '$fecha_fin' 
                GROUP BY metodo_pago";
        return $this->db->query($sql);
    }

    public function getMovimientosStock($limit = 20) {
        $sql = "SELECT m.nombre, ms.tipo, ms.cantidad, ms.motivo, ms.fecha_movimiento 
                FROM movimiento_stock ms 
                JOIN materia_prima m ON ms.id_materia = m.id_materia 
                ORDER BY ms.fecha_movimiento DESC 
                LIMIT $limit";
        return $this->db->query($sql);
    }

    public function getInventarioCritico() {
        // Asumiendo stock mínimo de 10 por defecto si no existe columna
        // Si existe columna stock_minimo usar esa
        $sql = "SELECT * FROM productos WHERE stock < 10 ORDER BY stock ASC";
        return $this->db->query($sql);
    }

    public function getFinanzas($fecha_inicio, $fecha_fin) {
        $sql = "SELECT 
                    SUM(total) as ingresos,
                    COUNT(*) as num_ventas,
                    AVG(total) as ticket_promedio
                FROM ventas 
                WHERE DATE(fecha_venta) BETWEEN '$fecha_inicio' AND '$fecha_fin'";
        return $this->db->query($sql)->fetch_assoc();
    }

    public function getVentasPorEmpleado($fecha_inicio, $fecha_fin) {
        $sql = "SELECT u.nombre, COUNT(v.id_venta) as num_ventas, SUM(v.total) as total_vendido
                FROM ventas v
                JOIN usuarios u ON v.id_usuario = u.id_usuario
                WHERE DATE(v.fecha_venta) BETWEEN '$fecha_inicio' AND '$fecha_fin'
                GROUP BY u.id_usuario";
        return $this->db->query($sql);
    }
}
?>
