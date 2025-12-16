<?php
class Compra {
    private $db;

    public function __construct($conexion) {
        $this->db = $conexion;
    }

    public function createOrder($proveedor_id, $usuario_id, $detalles) {
        $this->db->begin_transaction();
        try {
            $total = 0;
            foreach ($detalles as $d) {
                $total += $d['cantidad'] * $d['precio'];
            }

            $sql = "INSERT INTO ordenes_compra (id_proveedor, id_usuario, total, estado) VALUES (?, ?, ?, 'pendiente')";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param("iid", $proveedor_id, $usuario_id, $total);
            $stmt->execute();
            $orden_id = $this->db->insert_id;

            $stmt_det = $this->db->prepare("INSERT INTO detalle_orden_compra (id_orden, id_materia, id_producto, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
            
            foreach ($detalles as $d) {
                $subtotal = $d['cantidad'] * $d['precio'];
                $materia_id = isset($d['id_materia']) ? $d['id_materia'] : null;
                $producto_id = isset($d['id_producto']) ? $d['id_producto'] : null;
                
                $stmt_det->bind_param("iiiddd", $orden_id, $materia_id, $producto_id, $d['cantidad'], $d['precio'], $subtotal);
                $stmt_det->execute();
            }

            $this->db->commit();
            return $orden_id;
        } catch (Exception $e) {
            $this->db->rollback();
            return false;
        }
    }

    public function receiveOrder($orden_id) {
        $this->db->begin_transaction();
        try {
            // Actualizar estado de la orden
            $this->db->query("UPDATE ordenes_compra SET estado='recibida', fecha_recepcion=NOW() WHERE id_orden=$orden_id");

            // Actualizar stock
            $detalles = $this->db->query("SELECT * FROM detalle_orden_compra WHERE id_orden=$orden_id");
            while ($d = $detalles->fetch_assoc()) {
                if ($d['id_materia']) {
                    $this->db->query("UPDATE materia_prima SET cantidad = cantidad + {$d['cantidad']} WHERE id_materia={$d['id_materia']}");
                } elseif ($d['id_producto']) {
                    $this->db->query("UPDATE productos SET stock = stock + {$d['cantidad']} WHERE id_producto={$d['id_producto']}");
                }
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            return false;
        }
    }

    public function getLowStockAlerts() {
        $alerts = [];
        // Productos
        $prod = $this->db->query("SELECT * FROM productos WHERE stock <= 5 AND estado='activo'"); // Asumiendo 5 como stock mínimo default si no existe columna
        while ($p = $prod->fetch_assoc()) {
            $alerts[] = ['tipo' => 'Producto', 'nombre' => $p['nombre'], 'stock' => $p['stock']];
        }
        // Materia Prima
        $mat = $this->db->query("SELECT * FROM materia_prima WHERE cantidad <= 5 AND estado='activo'");
        while ($m = $mat->fetch_assoc()) {
            $alerts[] = ['tipo' => 'Insumo', 'nombre' => $m['nombre'], 'stock' => $m['cantidad']];
        }
        return $alerts;
    }
}
?>
