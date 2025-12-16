<?php
/**
 * Modelo Pedido
 * Gestiona todas las operaciones relacionadas con pedidos
 */

class Pedido {
    private $conexion;

    public $id_pedido;
    public $id_mesa;
    public $id_cliente;
    public $id_usuario;
    public $estado;
    public $total;
    public $descuento;
    public $metodo_division;
    public $notas_generales;
    public $fecha_pedido;

    /**
     * Constructor
     */
    public function __construct($db) {
        $this->conexion = $db;
    }

    /**
     * Crear nuevo pedido
     */
    public function crear($id_mesa, $id_usuario, $id_cliente = null) {
        $query = "INSERT INTO pedidos (id_mesa, id_usuario, id_cliente, estado, total, descuento, metodo_division, fecha_pedido)
                  VALUES (?, ?, ?, 'pendiente', 0, 0, 'completo', NOW())";

        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("iii", $id_mesa, $id_usuario, $id_cliente);

        if ($stmt->execute()) {
            $this->id_pedido = $this->conexion->insert_id;
            return $this->id_pedido;
        }

        return false;
    }

    /**
     * Obtener pedido por ID
     */
    public function obtenerPorId($id_pedido) {
        $query = "SELECT p.*, m.numero_mesa, u.nombre as nombre_usuario, c.nombre as nombre_cliente
                  FROM pedidos p
                  LEFT JOIN mesas m ON p.id_mesa = m.id_mesa
                  LEFT JOIN usuarios u ON p.id_usuario = u.id_usuario
                  LEFT JOIN clientes c ON p.id_cliente = c.id_cliente
                  WHERE p.id_pedido = ?";

        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("i", $id_pedido);
        $stmt->execute();
        $resultado = $stmt->get_result();

        return $resultado->fetch_assoc();
    }

    /**
     * Obtener pedidos por mesa
     */
    public function obtenerPorMesa($id_mesa, $estado = null) {
        if ($estado) {
            $query = "SELECT p.*, u.nombre as nombre_usuario
                      FROM pedidos p
                      LEFT JOIN usuarios u ON p.id_usuario = u.id_usuario
                      WHERE p.id_mesa = ? AND p.estado = ?
                      ORDER BY p.fecha_pedido DESC";
            $stmt = $this->conexion->prepare($query);
            $stmt->bind_param("is", $id_mesa, $estado);
        } else {
            $query = "SELECT p.*, u.nombre as nombre_usuario
                      FROM pedidos p
                      LEFT JOIN usuarios u ON p.id_usuario = u.id_usuario
                      WHERE p.id_mesa = ?
                      ORDER BY p.fecha_pedido DESC";
            $stmt = $this->conexion->prepare($query);
            $stmt->bind_param("i", $id_mesa);
        }

        $stmt->execute();
        $resultado = $stmt->get_result();

        $pedidos = [];
        while ($row = $resultado->fetch_assoc()) {
            $pedidos[] = $row;
        }

        return $pedidos;
    }

    /**
     * Obtener pedido activo de una mesa
     */
    public function obtenerActivoPorMesa($id_mesa) {
        $query = "SELECT p.*, u.nombre as nombre_usuario
                  FROM pedidos p
                  LEFT JOIN usuarios u ON p.id_usuario = u.id_usuario
                  WHERE p.id_mesa = ? AND p.estado IN ('pendiente', 'en_preparacion')
                  ORDER BY p.fecha_pedido DESC
                  LIMIT 1";

        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("i", $id_mesa);
        $stmt->execute();
        $resultado = $stmt->get_result();

        return $resultado->fetch_assoc();
    }

    /**
     * Agregar producto al pedido
     */
    public function agregarProducto($id_pedido, $id_producto, $cantidad, $precio_unitario, $notas = null) {
        // Calcular subtotal
        $subtotal = $cantidad * $precio_unitario;

        $query = "INSERT INTO detalle_pedido (id_pedido, id_producto, cantidad, precio_unitario, subtotal, notas)
                  VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("iiidds", $id_pedido, $id_producto, $cantidad, $precio_unitario, $subtotal, $notas);

        if ($stmt->execute()) {
            // Actualizar total del pedido
            $this->actualizarTotal($id_pedido);
            return true;
        }

        return false;
    }

    /**
     * Modificar cantidad de un producto en el pedido
     */
    public function modificarCantidad($id_detalle, $nueva_cantidad) {
        // Obtener el detalle actual
        $query = "SELECT precio_unitario, id_pedido FROM detalle_pedido WHERE id_detalle = ?";
        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("i", $id_detalle);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $detalle = $resultado->fetch_assoc();

        if ($detalle) {
            $nuevo_subtotal = $nueva_cantidad * $detalle['precio_unitario'];

            $update = "UPDATE detalle_pedido
                      SET cantidad = ?, subtotal = ?
                      WHERE id_detalle = ?";

            $stmt = $this->conexion->prepare($update);
            $stmt->bind_param("idi", $nueva_cantidad, $nuevo_subtotal, $id_detalle);

            if ($stmt->execute()) {
                // Actualizar total del pedido
                $this->actualizarTotal($detalle['id_pedido']);
                return true;
            }
        }

        return false;
    }

    /**
     * Eliminar producto del pedido
     */
    public function eliminarProducto($id_detalle) {
        // Obtener id_pedido antes de eliminar
        $query = "SELECT id_pedido FROM detalle_pedido WHERE id_detalle = ?";
        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("i", $id_detalle);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $detalle = $resultado->fetch_assoc();

        if ($detalle) {
            $delete = "DELETE FROM detalle_pedido WHERE id_detalle = ?";
            $stmt = $this->conexion->prepare($delete);
            $stmt->bind_param("i", $id_detalle);

            if ($stmt->execute()) {
                // Actualizar total del pedido
                $this->actualizarTotal($detalle['id_pedido']);
                return true;
            }
        }

        return false;
    }

    /**
     * Actualizar notas de un producto
     */
    public function actualizarNotasProducto($id_detalle, $notas) {
        $query = "UPDATE detalle_pedido SET notas = ? WHERE id_detalle = ?";
        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("si", $notas, $id_detalle);

        return $stmt->execute();
    }

    /**
     * Obtener detalles del pedido
     */
    public function obtenerDetalles($id_pedido) {
        $query = "SELECT dp.*, p.nombre as nombre_producto, p.imagen
                  FROM detalle_pedido dp
                  INNER JOIN productos p ON dp.id_producto = p.id_producto
                  WHERE dp.id_pedido = ?
                  ORDER BY dp.id_detalle ASC";

        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("i", $id_pedido);
        $stmt->execute();
        $resultado = $stmt->get_result();

        $detalles = [];
        while ($row = $resultado->fetch_assoc()) {
            $detalles[] = $row;
        }

        return $detalles;
    }

    /**
     * Actualizar total del pedido
     */
    public function actualizarTotal($id_pedido) {
        $query = "UPDATE pedidos p
                  SET total = (
                      SELECT COALESCE(SUM(subtotal), 0)
                      FROM detalle_pedido
                      WHERE id_pedido = ?
                  ) - p.descuento
                  WHERE id_pedido = ?";

        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("ii", $id_pedido, $id_pedido);

        return $stmt->execute();
    }

    /**
     * Aplicar descuento
     */
    public function aplicarDescuento($id_pedido, $descuento) {
        $query = "UPDATE pedidos SET descuento = ? WHERE id_pedido = ?";
        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("di", $descuento, $id_pedido);

        if ($stmt->execute()) {
            // Actualizar total
            $this->actualizarTotal($id_pedido);
            return true;
        }

        return false;
    }

    /**
     * Cambiar estado del pedido
     */
    public function cambiarEstado($id_pedido, $nuevo_estado) {
        $estados_validos = ['pendiente', 'en_preparacion', 'listo', 'entregado', 'cancelado'];

        if (!in_array($nuevo_estado, $estados_validos)) {
            return false;
        }

        $query = "UPDATE pedidos SET estado = ? WHERE id_pedido = ?";
        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("si", $nuevo_estado, $id_pedido);

        return $stmt->execute();
    }

    /**
     * Establecer método de división
     */
    public function establecerDivision($id_pedido, $metodo_division) {
        $query = "UPDATE pedidos SET metodo_division = ? WHERE id_pedido = ?";
        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("si", $metodo_division, $id_pedido);

        return $stmt->execute();
    }

    /**
     * Dividir cuenta entre comensales
     */
    public function dividirCuenta($id_pedido, $num_porciones) {
        // Marcar productos con número de porción
        $detalles = $this->obtenerDetalles($id_pedido);
        $porcion_actual = 1;

        foreach ($detalles as $detalle) {
            $query = "UPDATE detalle_pedido SET porcion = ? WHERE id_detalle = ?";
            $stmt = $this->conexion->prepare($query);
            $stmt->bind_param("ii", $porcion_actual, $detalle['id_detalle']);
            $stmt->execute();

            // Rotar porción
            $porcion_actual = ($porcion_actual % $num_porciones) + 1;
        }

        // Establecer división
        $this->establecerDivision($id_pedido, 'dividido');

        return true;
    }

    /**
     * Obtener total por porción
     */
    public function obtenerTotalPorPorcion($id_pedido, $num_porcion) {
        $query = "SELECT COALESCE(SUM(subtotal), 0) as total
                  FROM detalle_pedido
                  WHERE id_pedido = ? AND porcion = ?";

        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("ii", $id_pedido, $num_porcion);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $row = $resultado->fetch_assoc();

        return $row['total'];
    }

    /**
     * Generar comanda para cocina
     */
    public function generarComanda($id_pedido) {
        // Obtener número de comanda (autoincremental por día)
        $query = "SELECT COALESCE(MAX(numero_comanda), 0) + 1 as siguiente
                  FROM comandas
                  WHERE DATE(fecha_creacion) = CURDATE()";

        $resultado = $this->conexion->query($query);
        $row = $resultado->fetch_assoc();
        $numero_comanda = $row['siguiente'];

        // Insertar comanda
        $insert = "INSERT INTO comandas (id_pedido, numero_comanda, estado)
                   VALUES (?, ?, 'pendiente')";

        $stmt = $this->conexion->prepare($insert);
        $stmt->bind_param("ii", $id_pedido, $numero_comanda);

        if ($stmt->execute()) {
            return $numero_comanda;
        }

        return false;
    }

    /**
     * Obtener todos los pedidos
     */
    public function obtenerTodos($filtro = []) {
        $query = "SELECT p.*, m.numero_mesa, u.nombre as nombre_usuario, c.nombre as nombre_cliente
                  FROM pedidos p
                  LEFT JOIN mesas m ON p.id_mesa = m.id_mesa
                  LEFT JOIN usuarios u ON p.id_usuario = u.id_usuario
                  LEFT JOIN clientes c ON p.id_cliente = c.id_cliente
                  WHERE 1=1";

        $params = [];
        $types = "";

        if (isset($filtro['estado'])) {
            $query .= " AND p.estado = ?";
            $params[] = $filtro['estado'];
            $types .= "s";
        }

        if (isset($filtro['fecha'])) {
            $query .= " AND DATE(p.fecha_pedido) = ?";
            $params[] = $filtro['fecha'];
            $types .= "s";
        }

        if (isset($filtro['id_usuario'])) {
            $query .= " AND p.id_usuario = ?";
            $params[] = $filtro['id_usuario'];
            $types .= "i";
        }

        $query .= " ORDER BY p.fecha_pedido DESC";

        $stmt = $this->conexion->prepare($query);

        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        $resultado = $stmt->get_result();

        $pedidos = [];
        while ($row = $resultado->fetch_assoc()) {
            $pedidos[] = $row;
        }

        return $pedidos;
    }

    /**
     * Obtener estadísticas de pedidos
     */
    public function obtenerEstadisticas($fecha = null) {
        if (!$fecha) {
            $fecha = date('Y-m-d');
        }

        $query = "SELECT
                    COUNT(*) as total_pedidos,
                    SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
                    SUM(CASE WHEN estado = 'en_preparacion' THEN 1 ELSE 0 END) as en_preparacion,
                    SUM(CASE WHEN estado = 'listo' THEN 1 ELSE 0 END) as listos,
                    SUM(CASE WHEN estado = 'entregado' THEN 1 ELSE 0 END) as entregados,
                    SUM(CASE WHEN estado = 'cancelado' THEN 1 ELSE 0 END) as cancelados,
                    COALESCE(SUM(total), 0) as total_ventas
                  FROM pedidos
                  WHERE DATE(fecha_pedido) = ?";

        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("s", $fecha);
        $stmt->execute();
        $resultado = $stmt->get_result();

        return $resultado->fetch_assoc();
    }

    /**
     * Cancelar pedido
     */
    public function cancelar($id_pedido, $motivo = null) {
        $query = "UPDATE pedidos
                  SET estado = 'cancelado',
                      notas_generales = CONCAT(COALESCE(notas_generales, ''), '\n[CANCELADO] ', COALESCE(?, 'Sin motivo'))
                  WHERE id_pedido = ?";

        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("si", $motivo, $id_pedido);

        return $stmt->execute();
    }
}
?>
