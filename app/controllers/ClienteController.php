<?php
require_once __DIR__ . '/../conexion.php';

class ClienteController {
    private $db;

    public function __construct($conexion) {
        $this->db = $conexion;
    }

    public function index($search = '') {
        $sql = "SELECT * FROM clientes WHERE estado = 'activo'";
        if (!empty($search)) {
            $search = $this->db->real_escape_string($search);
            $sql .= " AND (nombre LIKE '%$search%' OR email LIKE '%$search%' OR telefono LIKE '%$search%' OR ci LIKE '%$search%')";
        }
        $sql .= " ORDER BY nombre ASC";
        return $this->db->query($sql);
    }

    public function create($data) {
        $nombre = $this->db->real_escape_string($data['nombre']);
        $email = $this->db->real_escape_string($data['email']);
        $telefono = $this->db->real_escape_string($data['telefono']);
        $ci = $this->db->real_escape_string($data['ci']);
        $fecha_nacimiento = $this->db->real_escape_string($data['fecha_nacimiento']);
        // Password default or generated
        $password = password_hash($data['ci'], PASSWORD_DEFAULT); 

        $sql = "INSERT INTO clientes (nombre, email, telefono, ci, fecha_nacimiento, password) 
                VALUES ('$nombre', '$email', '$telefono', '$ci', '$fecha_nacimiento', '$password')";
        
        return $this->db->query($sql);
    }

    public function update($id, $data) {
        $id = (int)$id;
        $nombre = $this->db->real_escape_string($data['nombre']);
        $email = $this->db->real_escape_string($data['email']);
        $telefono = $this->db->real_escape_string($data['telefono']);
        $ci = $this->db->real_escape_string($data['ci']);
        $fecha_nacimiento = $this->db->real_escape_string($data['fecha_nacimiento']);

        $sql = "UPDATE clientes SET nombre='$nombre', email='$email', telefono='$telefono', ci='$ci', fecha_nacimiento='$fecha_nacimiento' WHERE id_cliente=$id";
        return $this->db->query($sql);
    }

    public function addPoints($id_cliente, $monto_compra, $id_venta = null) {
        // 1 punto por cada 10 Bs
        $puntos_ganados = floor($monto_compra / 10);
        
        if ($puntos_ganados > 0) {
            $this->db->query("UPDATE clientes SET puntos = puntos + $puntos_ganados WHERE id_cliente = $id_cliente");
            
            // Log transaction
            $id_venta_val = $id_venta ? $id_venta : "NULL";
            $sqlLog = "INSERT INTO transaccion_puntos (id_cliente, id_venta, tipo, puntos, descripcion) 
                       VALUES ($id_cliente, $id_venta_val, 'ganado', $puntos_ganados, 'Compra realizada')";
            $this->db->query($sqlLog);

            $this->updateLevel($id_cliente);
            $this->checkNotifications($id_cliente);
        }
        return $puntos_ganados;
    }

    public function redeemPoints($id_cliente, $puntos_a_canjear) {
        // 100 puntos = 20 Bs
        $cliente = $this->getById($id_cliente);
        if ($cliente['puntos'] >= $puntos_a_canjear) {
            $descuento = ($puntos_a_canjear / 100) * 20;
            
            $this->db->query("UPDATE clientes SET puntos = puntos - $puntos_a_canjear WHERE id_cliente = $id_cliente");
            
            // Log transaction
            $sqlLog = "INSERT INTO transaccion_puntos (id_cliente, tipo, puntos, descripcion) 
                       VALUES ($id_cliente, 'gastado', $puntos_a_canjear, 'Canje de descuento')";
            $this->db->query($sqlLog);

            return $descuento;
        }
        return 0;
    }

    public function getHistory($id_cliente) {
        $id_cliente = (int)$id_cliente;
        return $this->db->query("SELECT * FROM transaccion_puntos WHERE id_cliente = $id_cliente ORDER BY fecha_transaccion DESC");
    }

    private function updateLevel($id_cliente) {
        $cliente = $this->getById($id_cliente);
        $puntos = $cliente['puntos'];
        $nivel = 'bronce';

        if ($puntos > 1500) {
            $nivel = 'oro';
        } elseif ($puntos > 500) {
            $nivel = 'plata';
        }

        if ($nivel !== $cliente['nivel']) {
            $this->db->query("UPDATE clientes SET nivel = '$nivel' WHERE id_cliente = $id_cliente");
        }
    }

    private function checkNotifications($id_cliente) {
        $cliente = $this->getById($id_cliente);
        // Stub for notifications
        if ($cliente['puntos'] >= 100 && $cliente['puntos'] % 100 == 0) {
            // Send email/SMS: "You have accumulated 100 points!"
        }
    }

    public function getById($id) {
        $id = (int)$id;
        return $this->db->query("SELECT * FROM clientes WHERE id_cliente=$id")->fetch_assoc();
    }

    public function getDiscountByLevel($id_cliente) {
        $cliente = $this->getById($id_cliente);
        switch ($cliente['nivel']) {
            case 'oro': return 0.15;
            case 'plata': return 0.10;
            case 'bronce': return 0.05;
            default: return 0;
        }
    }
}
?>
