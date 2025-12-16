<?php
/**
 * DEPRECATED: Este archivo se mantiene por compatibilidad
 * Usar en su lugar: app/controllers/processors/procesar_estado_pedido.php
 */

require_once '../../conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_pedido = isset($_POST['id_pedido']) ? intval($_POST['id_pedido']) : 0;
    $estado = isset($_POST['estado']) ? $_POST['estado'] : '';

    // Validar estado
    $estados_validos = ['pendiente', 'en_preparacion', 'listo', 'entregado'];
    if (!in_array($estado, $estados_validos)) {
        header("Location: index.php?error=estado_invalido");
        exit;
    }

    // Usar prepared statement para evitar SQL injection
    $stmt = $conexion->prepare("UPDATE pedidos SET estado = ? WHERE id_pedido = ?");
    $stmt->bind_param("si", $estado, $id_pedido);
    $stmt->execute();
    $stmt->close();

    header("Location: index.php");
    exit;
}
?>
