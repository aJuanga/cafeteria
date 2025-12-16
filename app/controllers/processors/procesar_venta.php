<?php
/**
 * Procesa ventas del punto de venta
 */

// Habilitar temporalmente errores para debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();

// Limpiar cualquier output previo
ob_start();

try {
    require_once __DIR__ . '/../../../funciones.php';
    require_once __DIR__ . '/../../../conexion.php';
} catch (Exception $e) {
    ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Error al cargar dependencias: ' . $e->getMessage()]);
    exit;
}

// Limpiar buffer y establecer header
ob_end_clean();
header('Content-Type: application/json');

// Verificar si el usuario está logueado (sin redirigir)
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['usuario_rol'])) {
    echo json_encode(['success' => false, 'message' => 'Sesión no válida']);
    exit;
}

// Verificar que sea personal
$roles_permitidos = ['administrador', 'cajero', 'mesero'];
if (!in_array($_SESSION['usuario_rol'], $roles_permitidos)) {
    echo json_encode(['success' => false, 'message' => 'Sin permisos']);
    exit;
}

$accion = isset($_POST['accion']) ? $_POST['accion'] : '';
$usuario_id = $_SESSION['usuario_id'];

$respuesta = array('success' => false, 'message' => '', 'data' => null);

if ($accion == 'procesar_venta') {
    // Obtener datos del carrito
    $carrito = isset($_POST['carrito']) ? json_decode($_POST['carrito'], true) : [];
    $total = isset($_POST['total']) ? floatval($_POST['total']) : 0;
    $monto_recibido = isset($_POST['monto_recibido']) ? floatval($_POST['monto_recibido']) : 0;
    $id_cliente = isset($_POST['id_cliente']) && !empty($_POST['id_cliente']) ? intval($_POST['id_cliente']) : null;

    if (empty($carrito) || $total <= 0) {
        $respuesta['message'] = 'El carrito está vacío o el total es inválido';
        echo json_encode($respuesta);
        exit;
    }

    if ($monto_recibido < $total) {
        $respuesta['message'] = 'El monto recibido es insuficiente';
        echo json_encode($respuesta);
        exit;
    }

    // Iniciar transacción
    $conexion->begin_transaction();

    try {
        // 1. Crear pedido (sin mesa, es venta directa)
        $descuento = 0; // Sin descuento por defecto
        $id_mesa = null; // NULL para ventas de mostrador
        $stmt = $conexion->prepare("INSERT INTO pedidos (id_mesa, id_usuario, id_cliente, estado, total, descuento, fecha_pedido) VALUES (?, ?, ?, 'entregado', ?, ?, NOW())");
        $stmt->bind_param("iiidd", $id_mesa, $usuario_id, $id_cliente, $total, $descuento);

        if (!$stmt->execute()) {
            throw new Exception('Error al crear el pedido: ' . $stmt->error);
        }

        $pedido_id = $conexion->insert_id;
        $stmt->close();

        // 2. Verificar stock disponible antes de procesar
        $stmt_check_stock = $conexion->prepare("SELECT id_producto, nombre, stock FROM productos WHERE id_producto = ?");

        foreach ($carrito as $item) {
            $producto_id = intval($item['id']);
            $cantidad = intval($item['quantity']);

            $stmt_check_stock->bind_param("i", $producto_id);
            $stmt_check_stock->execute();
            $result = $stmt_check_stock->get_result();

            if ($row = $result->fetch_assoc()) {
                if ($row['stock'] < $cantidad) {
                    throw new Exception("Stock insuficiente para '{$row['nombre']}'. Disponible: {$row['stock']}, Solicitado: {$cantidad}");
                }
            } else {
                throw new Exception("Producto con ID {$producto_id} no encontrado");
            }
        }
        $stmt_check_stock->close();

        // 3. Agregar detalles del pedido y actualizar stock
        $stmt_detalle = $conexion->prepare("INSERT INTO detalle_pedido (id_pedido, id_producto, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
        $stmt_stock = $conexion->prepare("UPDATE productos SET stock = stock - ? WHERE id_producto = ?");

        foreach ($carrito as $item) {
            $producto_id = intval($item['id']);
            $cantidad = intval($item['quantity']);
            $precio = floatval($item['price']);
            $subtotal = $cantidad * $precio;

            // Insertar detalle
            $stmt_detalle->bind_param("iiidd", $pedido_id, $producto_id, $cantidad, $precio, $subtotal);
            if (!$stmt_detalle->execute()) {
                throw new Exception('Error al agregar producto al pedido: ' . $stmt_detalle->error);
            }

            // Actualizar stock
            $stmt_stock->bind_param("ii", $cantidad, $producto_id);
            if (!$stmt_stock->execute()) {
                throw new Exception('Error al actualizar stock: ' . $stmt_stock->error);
            }
        }

        $stmt_stock->close();

        $stmt_detalle->close();

        // 4. Registrar la venta (SOLO EFECTIVO)
        $metodo_pago = 'efectivo';
        $stmt_venta = $conexion->prepare("INSERT INTO ventas (id_pedido, id_usuario, id_cliente, metodo_pago, total, fecha_venta) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt_venta->bind_param("iiisd", $pedido_id, $usuario_id, $id_cliente, $metodo_pago, $total);

        if (!$stmt_venta->execute()) {
            throw new Exception('Error al registrar la venta: ' . $stmt_venta->error);
        }

        $venta_id = $conexion->insert_id;
        $stmt_venta->close();

        // Confirmar transacción
        $conexion->commit();

        $cambio = $monto_recibido - $total;

        $respuesta['success'] = true;
        $respuesta['message'] = 'Venta procesada exitosamente';
        $respuesta['data'] = array(
            'venta_id' => $venta_id,
            'pedido_id' => $pedido_id,
            'total' => $total,
            'monto_recibido' => $monto_recibido,
            'cambio' => $cambio
        );

    } catch (Exception $e) {
        // Revertir transacción en caso de error
        $conexion->rollback();
        $respuesta['message'] = $e->getMessage();
    }

} else {
    $respuesta['message'] = 'Acción no válida';
}

$conexion->close();
echo json_encode($respuesta);
