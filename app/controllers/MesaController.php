<?php
/**
 * Controlador de Mesas
 * Maneja todas las peticiones relacionadas con la gestión de mesas
 */

session_start();
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../models/Mesa.php';
require_once __DIR__ . '/../funciones.php';

// Verificar que sea personal autorizado
requerirPersonal();

// Crear instancia del modelo
$mesaModel = new Mesa($conexion);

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

    case 'obtener_todas':
        $mesas = $mesaModel->obtenerTodas();

        if ($mesas !== false) {
            $respuesta['success'] = true;
            $respuesta['message'] = 'Mesas obtenidas exitosamente';
            $respuesta['data'] = $mesas;
        } else {
            $respuesta['message'] = 'Error al obtener las mesas';
        }
        break;

    case 'obtener_estadisticas':
        $estadisticas = $mesaModel->obtenerEstadisticas();

        if ($estadisticas) {
            $respuesta['success'] = true;
            $respuesta['message'] = 'Estadísticas obtenidas exitosamente';
            $respuesta['data'] = $estadisticas;
        } else {
            $respuesta['message'] = 'Error al obtener estadísticas';
        }
        break;

    case 'obtener_por_id':
        $id_mesa = $_GET['id'] ?? 0;

        if ($id_mesa > 0) {
            $mesa = $mesaModel->obtenerPorId($id_mesa);

            if ($mesa) {
                // Agregar tiempo de ocupación si está ocupada
                if ($mesa['estado'] == 'ocupada' && $mesa['hora_apertura']) {
                    $mesa['tiempo_ocupacion'] = $mesaModel->obtenerTiempoOcupacionFormateado($id_mesa);
                    $mesa['tiempo_ocupacion_segundos'] = $mesaModel->obtenerTiempoOcupacion($id_mesa);
                }

                $respuesta['success'] = true;
                $respuesta['message'] = 'Mesa obtenida exitosamente';
                $respuesta['data'] = $mesa;
            } else {
                $respuesta['message'] = 'Mesa no encontrada';
            }
        } else {
            $respuesta['message'] = 'ID de mesa inválido';
        }
        break;

    case 'crear':
        if (!esAdministrador()) {
            $respuesta['message'] = 'No tienes permisos para crear mesas';
            break;
        }

        $numero_mesa = $_POST['numero_mesa'] ?? 0;
        $capacidad = $_POST['capacidad'] ?? 4;

        if ($numero_mesa > 0) {
            if ($mesaModel->crear($numero_mesa, $capacidad)) {
                $respuesta['success'] = true;
                $respuesta['message'] = 'Mesa creada exitosamente';
                $respuesta['data'] = ['id_mesa' => $mesaModel->id_mesa];
            } else {
                $respuesta['message'] = 'Error al crear la mesa. El número de mesa podría ya existir.';
            }
        } else {
            $respuesta['message'] = 'Número de mesa inválido';
        }
        break;

    case 'actualizar':
        if (!esAdministrador()) {
            $respuesta['message'] = 'No tienes permisos para actualizar mesas';
            break;
        }

        $id_mesa = $_POST['id_mesa'] ?? 0;
        $numero_mesa = $_POST['numero_mesa'] ?? 0;
        $capacidad = $_POST['capacidad'] ?? 4;

        if ($id_mesa > 0 && $numero_mesa > 0) {
            if ($mesaModel->actualizar($id_mesa, $numero_mesa, $capacidad)) {
                $respuesta['success'] = true;
                $respuesta['message'] = 'Mesa actualizada exitosamente';
            } else {
                $respuesta['message'] = 'Error al actualizar la mesa';
            }
        } else {
            $respuesta['message'] = 'Datos inválidos';
        }
        break;

    case 'abrir_mesa':
        $id_mesa = $_POST['id_mesa'] ?? 0;
        $id_mesero = $_POST['id_mesero'] ?? $_SESSION['usuario_id'];

        if ($id_mesa > 0) {
            if ($mesaModel->abrirMesa($id_mesa, $id_mesero)) {
                $respuesta['success'] = true;
                $respuesta['message'] = 'Mesa abierta exitosamente';
                $respuesta['data'] = $mesaModel->obtenerPorId($id_mesa);
            } else {
                $respuesta['message'] = 'No se pudo abrir la mesa. Verifica que esté libre.';
            }
        } else {
            $respuesta['message'] = 'ID de mesa inválido';
        }
        break;

    case 'cerrar_mesa':
        $id_mesa = $_POST['id_mesa'] ?? 0;

        if ($id_mesa > 0) {
            if ($mesaModel->cerrarMesa($id_mesa)) {
                $respuesta['success'] = true;
                $respuesta['message'] = 'Mesa cerrada exitosamente';
                $respuesta['data'] = $mesaModel->obtenerPorId($id_mesa);
            } else {
                $respuesta['message'] = 'Error al cerrar la mesa';
            }
        } else {
            $respuesta['message'] = 'ID de mesa inválido';
        }
        break;

    case 'cambiar_estado':
        $id_mesa = $_POST['id_mesa'] ?? 0;
        $nuevo_estado = $_POST['estado'] ?? '';

        if ($id_mesa > 0 && !empty($nuevo_estado)) {
            if ($mesaModel->cambiarEstado($id_mesa, $nuevo_estado)) {
                $respuesta['success'] = true;
                $respuesta['message'] = 'Estado de mesa actualizado exitosamente';
                $respuesta['data'] = $mesaModel->obtenerPorId($id_mesa);
            } else {
                $respuesta['message'] = 'Error al cambiar el estado de la mesa';
            }
        } else {
            $respuesta['message'] = 'Datos inválidos';
        }
        break;

    case 'asignar_mesero':
        $id_mesa = $_POST['id_mesa'] ?? 0;
        $id_mesero = $_POST['id_mesero'] ?? 0;

        if ($id_mesa > 0 && $id_mesero > 0) {
            if ($mesaModel->asignarMesero($id_mesa, $id_mesero)) {
                $respuesta['success'] = true;
                $respuesta['message'] = 'Mesero asignado exitosamente';
                $respuesta['data'] = $mesaModel->obtenerPorId($id_mesa);
            } else {
                $respuesta['message'] = 'Error al asignar el mesero';
            }
        } else {
            $respuesta['message'] = 'Datos inválidos';
        }
        break;

    case 'transferir_mesa':
        $id_mesa = $_POST['id_mesa'] ?? 0;
        $id_mesero_nuevo = $_POST['id_mesero_nuevo'] ?? 0;

        if ($id_mesa > 0 && $id_mesero_nuevo > 0) {
            if ($mesaModel->transferirMesa($id_mesa, $id_mesero_nuevo)) {
                $respuesta['success'] = true;
                $respuesta['message'] = 'Mesa transferida exitosamente';
                $respuesta['data'] = $mesaModel->obtenerPorId($id_mesa);
            } else {
                $respuesta['message'] = 'Error al transferir la mesa';
            }
        } else {
            $respuesta['message'] = 'Datos inválidos';
        }
        break;

    case 'marcar_limpieza':
        $id_mesa = $_POST['id_mesa'] ?? 0;

        if ($id_mesa > 0) {
            if ($mesaModel->marcarEnLimpieza($id_mesa)) {
                $respuesta['success'] = true;
                $respuesta['message'] = 'Mesa marcada en limpieza';
                $respuesta['data'] = $mesaModel->obtenerPorId($id_mesa);
            } else {
                $respuesta['message'] = 'Error al marcar la mesa en limpieza';
            }
        } else {
            $respuesta['message'] = 'ID de mesa inválido';
        }
        break;

    case 'reservar_mesa':
        $id_mesa = $_POST['id_mesa'] ?? 0;
        $id_mesero = $_POST['id_mesero'] ?? $_SESSION['usuario_id'];

        if ($id_mesa > 0) {
            if ($mesaModel->reservarMesa($id_mesa, $id_mesero)) {
                $respuesta['success'] = true;
                $respuesta['message'] = 'Mesa reservada exitosamente';
                $respuesta['data'] = $mesaModel->obtenerPorId($id_mesa);
            } else {
                $respuesta['message'] = 'No se pudo reservar la mesa. Verifica que esté libre.';
            }
        } else {
            $respuesta['message'] = 'ID de mesa inválido';
        }
        break;

    case 'eliminar':
        if (!esAdministrador()) {
            $respuesta['message'] = 'No tienes permisos para eliminar mesas';
            break;
        }

        $id_mesa = $_POST['id_mesa'] ?? 0;

        if ($id_mesa > 0) {
            if ($mesaModel->eliminar($id_mesa)) {
                $respuesta['success'] = true;
                $respuesta['message'] = 'Mesa eliminada exitosamente';
            } else {
                $respuesta['message'] = 'No se pudo eliminar la mesa. Verifica que no esté ocupada.';
            }
        } else {
            $respuesta['message'] = 'ID de mesa inválido';
        }
        break;

    case 'obtener_meseros':
        // Obtener lista de meseros para asignación
        $query = "SELECT id_usuario, nombre FROM usuarios
                  WHERE rol IN ('mesero', 'administrador') AND estado = 'activo'
                  ORDER BY nombre ASC";

        $resultado = $conexion->query($query);

        if ($resultado) {
            $meseros = array();
            while ($row = $resultado->fetch_assoc()) {
                $meseros[] = $row;
            }

            $respuesta['success'] = true;
            $respuesta['message'] = 'Meseros obtenidos exitosamente';
            $respuesta['data'] = $meseros;
        } else {
            $respuesta['message'] = 'Error al obtener los meseros';
        }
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

    // Redirigir a la vista de mesas
    header('Location: ../views/mesas/index.php');
    exit;
}

$conexion->close();
?>
