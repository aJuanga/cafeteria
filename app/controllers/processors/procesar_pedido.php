<?php
/**
 * Procesa las acciones del punto de venta: crear pedido, agregar productos, etc.
 */

session_start();
require_once __DIR__ . '/../../../funciones.php';
require_once __DIR__ . '/../../../conexion.php';

// Verificar si el usuario está logueado y es personal
requerirPersonal();

header('Content-Type: application/json');

$accion = isset($_POST['accion']) ? $_POST['accion'] : '';
$mesa_id = isset($_POST['mesa_id']) ? intval($_POST['mesa_id']) : 0;
$usuario_id = $_SESSION['usuario_id'];

$respuesta = array('success' => false, 'message' => '', 'data' => null);

if ($accion == 'crear_pedido') {
    // Crear un nuevo pedido para la mesa
    if ($mesa_id > 0) {
        // Verificar si ya existe un pedido activo
        $stmt = $conexion->prepare("SELECT id_pedido FROM pedidos WHERE id_mesa = ? AND estado IN ('pendiente', 'en_preparacion', 'listo') LIMIT 1");
        $stmt->bind_param("i", $mesa_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows > 0) {
            $pedido_existente = $resultado->fetch_assoc();
            $respuesta['success'] = true;
            $respuesta['message'] = 'Ya existe un pedido activo para esta mesa';
            $respuesta['data'] = array('id_pedido' => $pedido_existente['id_pedido']);
        } else {
            // Crear nuevo pedido
            $descuento = 0; // Sin descuento por defecto
            $id_cliente = null; // NULL hasta que se identifique al cliente
            $stmt = $conexion->prepare("INSERT INTO pedidos (id_mesa, id_usuario, id_cliente, estado, total, descuento, fecha_pedido) VALUES (?, ?, ?, 'pendiente', 0, ?, NOW())");
            $stmt->bind_param("iiid", $mesa_id, $usuario_id, $id_cliente, $descuento);
            
            if ($stmt->execute()) {
                $pedido_id = $conexion->insert_id;
                // Actualizar estado de la mesa a ocupada
                $stmt2 = $conexion->prepare("UPDATE mesas SET estado = 'ocupada' WHERE id_mesa = ?");
                $stmt2->bind_param("i", $mesa_id);
                $stmt2->execute();
                $stmt2->close();
                
                $respuesta['success'] = true;
                $respuesta['message'] = 'Pedido creado exitosamente';
                $respuesta['data'] = array('id_pedido' => $pedido_id);
            } else {
                $respuesta['message'] = 'Error al crear el pedido: ' . $conexion->error;
            }
        }
        $stmt->close();
    } else {
        $respuesta['message'] = 'ID de mesa inválido';
    }
    
} elseif ($accion == 'agregar_producto') {
    $pedido_id = isset($_POST['pedido_id']) ? intval($_POST['pedido_id']) : 0;
    $producto_id = isset($_POST['producto_id']) ? intval($_POST['producto_id']) : 0;
    $cantidad = isset($_POST['cantidad']) ? intval($_POST['cantidad']) : 1;
    
    if ($pedido_id > 0 && $producto_id > 0 && $cantidad > 0) {
        // Obtener precio del producto
        $stmt = $conexion->prepare("SELECT precio FROM productos WHERE id_producto = ?");
        $stmt->bind_param("i", $producto_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows == 1) {
            $producto = $resultado->fetch_assoc();
            $precio_unitario = $producto['precio'];
            $subtotal = $precio_unitario * $cantidad;
            
            // Verificar si el producto ya está en el pedido
            $stmt2 = $conexion->prepare("SELECT id_detalle, cantidad FROM detalle_pedido WHERE id_pedido = ? AND id_producto = ?");
            $stmt2->bind_param("ii", $pedido_id, $producto_id);
            $stmt2->execute();
            $resultado2 = $stmt2->get_result();
            
            if ($resultado2->num_rows > 0) {
                // Actualizar cantidad
                $detalle = $resultado2->fetch_assoc();
                $nueva_cantidad = $detalle['cantidad'] + $cantidad;
                $nuevo_subtotal = $precio_unitario * $nueva_cantidad;
                
                $stmt3 = $conexion->prepare("UPDATE detalle_pedido SET cantidad = ?, subtotal = ? WHERE id_detalle = ?");
                $stmt3->bind_param("idi", $nueva_cantidad, $nuevo_subtotal, $detalle['id_detalle']);
                $stmt3->execute();
                $stmt3->close();
            } else {
                // Agregar nuevo producto
                $stmt3 = $conexion->prepare("INSERT INTO detalle_pedido (id_pedido, id_producto, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
                $stmt3->bind_param("iiidd", $pedido_id, $producto_id, $cantidad, $precio_unitario, $subtotal);
                $stmt3->execute();
                $stmt3->close();
            }
            $stmt2->close();
            
            // Actualizar total del pedido
            $stmt4 = $conexion->prepare("UPDATE pedidos SET total = (SELECT SUM(subtotal) FROM detalle_pedido WHERE id_pedido = ?) WHERE id_pedido = ?");
            $stmt4->bind_param("ii", $pedido_id, $pedido_id);
            $stmt4->execute();
            $stmt4->close();
            
            $respuesta['success'] = true;
            $respuesta['message'] = 'Producto agregado al pedido';
        } else {
            $respuesta['message'] = 'Producto no encontrado';
        }
        $stmt->close();
    } else {
        $respuesta['message'] = 'Datos inválidos';
    }
    
} elseif ($accion == 'obtener_pedido') {
    $pedido_id = isset($_POST['pedido_id']) ? intval($_POST['pedido_id']) : 0;
    
    if ($pedido_id > 0) {
        // Obtener información del pedido
        $stmt = $conexion->prepare("SELECT id_pedido, estado, total FROM pedidos WHERE id_pedido = ?");
        $stmt->bind_param("i", $pedido_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows == 1) {
            $pedido = $resultado->fetch_assoc();
            
            // Obtener detalles del pedido
            $stmt2 = $conexion->prepare("SELECT dp.id_detalle, dp.id_producto, p.nombre, dp.cantidad, dp.precio_unitario, dp.subtotal 
                                        FROM detalle_pedido dp 
                                        INNER JOIN productos p ON dp.id_producto = p.id_producto 
                                        WHERE dp.id_pedido = ?");
            $stmt2->bind_param("i", $pedido_id);
            $stmt2->execute();
            $resultado2 = $stmt2->get_result();
            
            $detalles = array();
            while ($detalle = $resultado2->fetch_assoc()) {
                $detalles[] = $detalle;
            }
            
            $pedido['detalles'] = $detalles;
            
            $respuesta['success'] = true;
            $respuesta['data'] = $pedido;
        } else {
            $respuesta['message'] = 'Pedido no encontrado';
        }
        $stmt->close();
        $stmt2->close();
    } else {
        $respuesta['message'] = 'ID de pedido inválido';
    }
    
} elseif ($accion == 'eliminar_item') {
    $detalle_id = isset($_POST['detalle_id']) ? intval($_POST['detalle_id']) : 0;
    
    if ($detalle_id > 0) {
        // Obtener id_pedido antes de eliminar
        $stmt = $conexion->prepare("SELECT id_pedido FROM detalle_pedido WHERE id_detalle = ?");
        $stmt->bind_param("i", $detalle_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows == 1) {
            $detalle = $resultado->fetch_assoc();
            $pedido_id = $detalle['id_pedido'];
            
            // Eliminar el item
            $stmt2 = $conexion->prepare("DELETE FROM detalle_pedido WHERE id_detalle = ?");
            $stmt2->bind_param("i", $detalle_id);
            $stmt2->execute();
            $stmt2->close();
            
            // Actualizar total del pedido
            $stmt3 = $conexion->prepare("UPDATE pedidos SET total = COALESCE((SELECT SUM(subtotal) FROM detalle_pedido WHERE id_pedido = ?), 0) WHERE id_pedido = ?");
            $stmt3->bind_param("ii", $pedido_id, $pedido_id);
            $stmt3->execute();
            $stmt3->close();
            
            $respuesta['success'] = true;
            $respuesta['message'] = 'Item eliminado del pedido';
        } else {
            $respuesta['message'] = 'Item no encontrado';
        }
        $stmt->close();
    } else {
        $respuesta['message'] = 'ID de item inválido';
    }
}

$conexion->close();
echo json_encode($respuesta);
?>

