<?php
/**
 * Procesador para actualizar estado de pedidos
 * Usado por cocina para cambiar estado: pendiente -> en_preparacion -> listo
 */

session_start();
require_once __DIR__ . '/../../../conexion.php';
require_once __DIR__ . '/../../../funciones.php';

// Verificar que esté logueado
requerirLogin();

// Verificar que sea cocinero o admin
$roles_permitidos = ['administrador', 'cocinero'];
if (!in_array($_SESSION['usuario_rol'], $roles_permitidos)) {
    header('Location: ../../../dashboard.php?error=sin_permisos');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_pedido = isset($_POST['id_pedido']) ? intval($_POST['id_pedido']) : 0;
    $estado = isset($_POST['estado']) ? $_POST['estado'] : '';

    // Validar estado
    $estados_validos = ['pendiente', 'en_preparacion', 'listo', 'entregado'];
    if (!in_array($estado, $estados_validos)) {
        header('Location: ../../../cocina.php?error=estado_invalido');
        exit;
    }

    // Validar que el pedido exista
    if ($id_pedido <= 0) {
        header('Location: ../../../cocina.php?error=pedido_invalido');
        exit;
    }

    // Actualizar estado con prepared statement
    $stmt = $conexion->prepare("UPDATE pedidos SET estado = ? WHERE id_pedido = ?");
    $stmt->bind_param("si", $estado, $id_pedido);

    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            header('Location: ../../../cocina.php?success=estado_actualizado');
        } else {
            header('Location: ../../../cocina.php?error=pedido_no_encontrado');
        }
    } else {
        header('Location: ../../../cocina.php?error=error_actualizacion');
    }

    $stmt->close();
    $conexion->close();
} else {
    header('Location: ../../../cocina.php');
}
exit;
?>
