<?php
/**
 * Controlador de Pedidos
 * Maneja todas las peticiones relacionadas con pedidos
 */

session_start();
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../models/Pedido.php';
require_once __DIR__ . '/../funciones.php';

// Verificar que sea personal autorizado
requerirPersonal();

// Crear instancia del modelo
$pedidoModel = new Pedido($conexion);

// Verificar que sea una petición AJAX
$esAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
          strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

// Obtener acción
$accion = $_GET['accion'] ?? $_POST['accion'] ?? '';

// Respuesta por defecto
$respuesta = [
    'success' => false,
    'message' => 'Acción no válida',
    'data' => null
];

/**
 * Procesar las diferentes acciones
 */
switch ($accion) {

    case 'crear':
        $id_mesa = $_POST['id_mesa'] ?? 0;
        $id_usuario = $_SESSION['usuario_id'];
        $id_cliente = $_POST['id_cliente'] ?? null;

        if ($id_mesa > 0) {
            $id_pedido = $pedidoModel->crear($id_mesa, $id_usuario, $id_cliente);

            if ($id_pedido) {
                $respuesta['success'] = true;
                $respuesta['message'] = 'Pedido creado exitosamente';
                $respuesta['data'] = ['id_pedido' => $id_pedido];
            } else {
                $respuesta['message'] = 'Error al crear el pedido';
            }
        } else {
            $respuesta['message'] = 'Datos inválidos';
        }
        break;

    case 'obtener_por_id':
        $id_pedido = $_GET['id'] ?? 0;

        if ($id_pedido > 0) {
            $pedido = $pedidoModel->obtenerPorId($id_pedido);

            if ($pedido) {
                // Obtener detalles
                $detalles = $pedidoModel->obtenerDetalles($id_pedido);
                $pedido['detalles'] = $detalles;

                $respuesta['success'] = true;
                $respuesta['message'] = 'Pedido obtenido exitosamente';
                $respuesta['data'] = $pedido;
            } else {
                $respuesta['message'] = 'Pedido no encontrado';
            }
        } else {
            $respuesta['message'] = 'ID de pedido inválido';
        }
        break;

    case 'obtener_activo_mesa':
        $id_mesa = $_GET['id_mesa'] ?? 0;

        if ($id_mesa > 0) {
            $pedido = $pedidoModel->obtenerActivoPorMesa($id_mesa);

            if ($pedido) {
                // Obtener detalles
                $detalles = $pedidoModel->obtenerDetalles($pedido['id_pedido']);
                $pedido['detalles'] = $detalles;

                $respuesta['success'] = true;
                $respuesta['message'] = 'Pedido activo obtenido';
                $respuesta['data'] = $pedido;
            } else {
                $respuesta['success'] = true;
                $respuesta['message'] = 'No hay pedido activo en esta mesa';
                $respuesta['data'] = null;
            }
        } else {
            $respuesta['message'] = 'ID de mesa inválido';
        }
        break;

    case 'agregar_producto':
        $id_pedido = $_POST['id_pedido'] ?? 0;
        $id_producto = $_POST['id_producto'] ?? 0;
        $cantidad = $_POST['cantidad'] ?? 1;
        $precio_unitario = $_POST['precio_unitario'] ?? 0;
        $notas = $_POST['notas'] ?? null;

        if ($id_pedido > 0 && $id_producto > 0 && $cantidad > 0) {
            if ($pedidoModel->agregarProducto($id_pedido, $id_producto, $cantidad, $precio_unitario, $notas)) {
                // Obtener pedido actualizado
                $pedido = $pedidoModel->obtenerPorId($id_pedido);

                $respuesta['success'] = true;
                $respuesta['message'] = 'Producto agregado exitosamente';
                $respuesta['data'] = $pedido;
            } else {
                $respuesta['message'] = 'Error al agregar el producto';
            }
        } else {
            $respuesta['message'] = 'Datos inválidos';
        }
        break;

    case 'modificar_cantidad':
        $id_detalle = $_POST['id_detalle'] ?? 0;
        $nueva_cantidad = $_POST['cantidad'] ?? 0;

        if ($id_detalle > 0 && $nueva_cantidad > 0) {
            if ($pedidoModel->modificarCantidad($id_detalle, $nueva_cantidad)) {
                $respuesta['success'] = true;
                $respuesta['message'] = 'Cantidad actualizada';
            } else {
                $respuesta['message'] = 'Error al modificar la cantidad';
            }
        } else {
            $respuesta['message'] = 'Datos inválidos';
        }
        break;

    case 'eliminar_producto':
        $id_detalle = $_POST['id_detalle'] ?? 0;

        if ($id_detalle > 0) {
            if ($pedidoModel->eliminarProducto($id_detalle)) {
                $respuesta['success'] = true;
                $respuesta['message'] = 'Producto eliminado del pedido';
            } else {
                $respuesta['message'] = 'Error al eliminar el producto';
            }
        } else {
            $respuesta['message'] = 'ID inválido';
        }
        break;

    case 'actualizar_notas':
        $id_detalle = $_POST['id_detalle'] ?? 0;
        $notas = $_POST['notas'] ?? '';

        if ($id_detalle > 0) {
            if ($pedidoModel->actualizarNotasProducto($id_detalle, $notas)) {
                $respuesta['success'] = true;
                $respuesta['message'] = 'Notas actualizadas';
            } else {
                $respuesta['message'] = 'Error al actualizar notas';
            }
        } else {
            $respuesta['message'] = 'ID inválido';
        }
        break;

    case 'aplicar_descuento':
        $id_pedido = $_POST['id_pedido'] ?? 0;
        $descuento = $_POST['descuento'] ?? 0;

        if ($id_pedido > 0 && $descuento >= 0) {
            if ($pedidoModel->aplicarDescuento($id_pedido, $descuento)) {
                // Obtener pedido actualizado
                $pedido = $pedidoModel->obtenerPorId($id_pedido);

                $respuesta['success'] = true;
                $respuesta['message'] = 'Descuento aplicado';
                $respuesta['data'] = $pedido;
            } else {
                $respuesta['message'] = 'Error al aplicar descuento';
            }
        } else {
            $respuesta['message'] = 'Datos inválidos';
        }
        break;

    case 'cambiar_estado':
        $id_pedido = $_POST['id_pedido'] ?? 0;
        $nuevo_estado = $_POST['estado'] ?? '';

        if ($id_pedido > 0 && !empty($nuevo_estado)) {
            if ($pedidoModel->cambiarEstado($id_pedido, $nuevo_estado)) {
                $respuesta['success'] = true;
                $respuesta['message'] = 'Estado actualizado a: ' . $nuevo_estado;
                $respuesta['data'] = $pedidoModel->obtenerPorId($id_pedido);
            } else {
                $respuesta['message'] = 'Error al cambiar el estado';
            }
        } else {
            $respuesta['message'] = 'Datos inválidos';
        }
        break;

    case 'dividir_cuenta':
        $id_pedido = $_POST['id_pedido'] ?? 0;
        $num_porciones = $_POST['num_porciones'] ?? 2;

        if ($id_pedido > 0 && $num_porciones >= 2) {
            if ($pedidoModel->dividirCuenta($id_pedido, $num_porciones)) {
                $respuesta['success'] = true;
                $respuesta['message'] = 'Cuenta dividida en ' . $num_porciones . ' partes';
            } else {
                $respuesta['message'] = 'Error al dividir la cuenta';
            }
        } else {
            $respuesta['message'] = 'Datos inválidos';
        }
        break;

    case 'obtener_total_porcion':
        $id_pedido = $_GET['id_pedido'] ?? 0;
        $num_porcion = $_GET['num_porcion'] ?? 1;

        if ($id_pedido > 0) {
            $total = $pedidoModel->obtenerTotalPorPorcion($id_pedido, $num_porcion);

            $respuesta['success'] = true;
            $respuesta['message'] = 'Total obtenido';
            $respuesta['data'] = ['total' => $total];
        } else {
            $respuesta['message'] = 'ID de pedido inválido';
        }
        break;

    case 'generar_comanda':
        $id_pedido = $_POST['id_pedido'] ?? 0;

        if ($id_pedido > 0) {
            $numero_comanda = $pedidoModel->generarComanda($id_pedido);

            if ($numero_comanda) {
                // Cambiar estado a en_preparacion
                $pedidoModel->cambiarEstado($id_pedido, 'en_preparacion');

                $respuesta['success'] = true;
                $respuesta['message'] = 'Comanda generada';
                $respuesta['data'] = ['numero_comanda' => $numero_comanda];
            } else {
                $respuesta['message'] = 'Error al generar comanda';
            }
        } else {
            $respuesta['message'] = 'ID de pedido inválido';
        }
        break;

    case 'obtener_todos':
        $filtro = [];

        if (isset($_GET['estado'])) {
            $filtro['estado'] = $_GET['estado'];
        }

        if (isset($_GET['fecha'])) {
            $filtro['fecha'] = $_GET['fecha'];
        }

        if (isset($_GET['id_usuario'])) {
            $filtro['id_usuario'] = $_GET['id_usuario'];
        }

        $pedidos = $pedidoModel->obtenerTodos($filtro);

        $respuesta['success'] = true;
        $respuesta['message'] = 'Pedidos obtenidos';
        $respuesta['data'] = $pedidos;
        break;

    case 'obtener_estadisticas':
        $fecha = $_GET['fecha'] ?? date('Y-m-d');

        $estadisticas = $pedidoModel->obtenerEstadisticas($fecha);

        $respuesta['success'] = true;
        $respuesta['message'] = 'Estadísticas obtenidas';
        $respuesta['data'] = $estadisticas;
        break;

    case 'cancelar':
        $id_pedido = $_POST['id_pedido'] ?? 0;
        $motivo = $_POST['motivo'] ?? 'Sin motivo especificado';

        if ($id_pedido > 0) {
            if ($pedidoModel->cancelar($id_pedido, $motivo)) {
                $respuesta['success'] = true;
                $respuesta['message'] = 'Pedido cancelado';
            } else {
                $respuesta['message'] = 'Error al cancelar el pedido';
            }
        } else {
            $respuesta['message'] = 'ID de pedido inválido';
        }
        break;

    case 'obtener_menu':
        // Obtener productos activos agrupados por categoría
        $query = "SELECT p.*, c.nombre as categoria_nombre
                  FROM productos p
                  INNER JOIN categorias c ON p.id_categoria = c.id_categoria
                  WHERE p.estado = 'activo' AND c.estado = 'activo'
                  ORDER BY c.nombre, p.nombre";

        $resultado = $conexion->query($query);

        $menu = [];
        while ($row = $resultado->fetch_assoc()) {
            $categoria = $row['categoria_nombre'];

            if (!isset($menu[$categoria])) {
                $menu[$categoria] = [];
            }

            $menu[$categoria][] = $row;
        }

        $respuesta['success'] = true;
        $respuesta['message'] = 'Menú obtenido';
        $respuesta['data'] = $menu;
        break;

    case 'obtener_promociones':
        $query = "SELECT * FROM promociones
                  WHERE estado = 'activo'
                  AND fecha_inicio <= CURDATE()
                  AND fecha_fin >= CURDATE()
                  ORDER BY valor DESC";

        $resultado = $conexion->query($query);

        $promociones = [];
        while ($row = $resultado->fetch_assoc()) {
            $promociones[] = $row;
        }

        $respuesta['success'] = true;
        $respuesta['message'] = 'Promociones obtenidas';
        $respuesta['data'] = $promociones;
        break;

    default:
        $respuesta['message'] = 'Acción no reconocida';
        break;
}

// Enviar respuesta JSON
if ($esAjax) {
    header('Content-Type: application/json');
    echo json_encode($respuesta);
} else {
    // Si no es AJAX, redirigir o mostrar mensaje
    if ($respuesta['success']) {
        $_SESSION['mensaje_exito'] = $respuesta['message'];
    } else {
        $_SESSION['mensaje_error'] = $respuesta['message'];
    }

    // Redirigir según el caso
    $redirect = $_GET['redirect'] ?? 'gestion_mesas.php';
    header('Location: ../' . $redirect);
    exit;
}

$conexion->close();
?>
