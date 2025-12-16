<?php
require_once __DIR__ . '/../../../conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_cliente = intval($_POST['id_cliente']);

    $url_redirect = '../../../clientes.php';

    // Validar que se recibió un ID válido
    if (empty($id_cliente)) {
        header("Location: $url_redirect?error=id_invalido");
        exit();
    }

    // Verificar que el cliente existe
    $stmt = $conexion->prepare("SELECT id_cliente, nombre FROM clientes WHERE id_cliente = ?");
    $stmt->bind_param("i", $id_cliente);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows === 0) {
        $stmt->close();
        header("Location: $url_redirect?error=cliente_no_encontrado");
        exit();
    }

    $cliente = $resultado->fetch_assoc();
    $stmt->close();

    // Marcar el cliente como inactivo en lugar de eliminarlo permanentemente
    $stmt = $conexion->prepare("UPDATE clientes SET estado = 'inactivo' WHERE id_cliente = ?");
    $stmt->bind_param("i", $id_cliente);

    if ($stmt->execute()) {
        $stmt->close();
        $conexion->close();
        header("Location: $url_redirect?mensaje=" . urlencode("Cliente '" . $cliente['nombre'] . "' eliminado exitosamente") . "&tipo=success");
        exit();
    } else {
        $stmt->close();
        $conexion->close();
        header("Location: $url_redirect?error=error_eliminacion");
        exit();
    }
} else {
    header("Location: ../../../clientes.php");
    exit();
}
?>
