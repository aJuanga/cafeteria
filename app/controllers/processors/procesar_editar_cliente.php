<?php
require_once __DIR__ . '/../../../conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_cliente = intval($_POST['id_cliente']);
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $telefono = trim($_POST['telefono']);
    $ci = isset($_POST['ci']) ? trim($_POST['ci']) : null;
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    $confirm_password = isset($_POST['password_confirm']) ? trim($_POST['password_confirm']) : '';

    $url_redirect = '../../../clientes.php';

    // Validar campos obligatorios
    if (empty($id_cliente) || empty($nombre) || empty($email) || empty($telefono)) {
        header("Location: $url_redirect?error=campos_vacios");
        exit();
    }

    // Validar nombre: solo letras
    if (!preg_match("/^[A-Za-zÁÉÍÓÚáéíóúñÑ\s]+$/", $nombre)) {
        header("Location: $url_redirect?error=nombre_invalido");
        exit();
    }

    // Validar teléfono: solo números y exactamente 8 dígitos
    if (!preg_match("/^[0-9]{8}$/", $telefono)) {
        header("Location: $url_redirect?error=telefono_invalido");
        exit();
    }

    // Validar CI solo si se proporcionó (opcional)
    if (!empty($ci) && !preg_match("/^[0-9A-Za-z\-]+$/", $ci)) {
        header("Location: $url_redirect?error=ci_invalido");
        exit();
    }

    // Validar contraseñas si se están cambiando
    if (!empty($password) || !empty($confirm_password)) {
        if ($password !== $confirm_password) {
            header("Location: $url_redirect?error=password_no_coincide");
            exit();
        }

        if (strlen($password) < 6) {
            header("Location: $url_redirect?error=password_corta");
            exit();
        }
    }

    // Verificar que el email sea único (excepto para este cliente)
    $stmt = $conexion->prepare("SELECT id_cliente FROM clientes WHERE email = ? AND id_cliente != ?");
    $stmt->bind_param("si", $email, $id_cliente);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows > 0) {
        $stmt->close();
        header("Location: $url_redirect?error=email_existe");
        exit();
    }
    $stmt->close();

    // Verificar que el CI sea único (solo si se proporcionó)
    if (!empty($ci)) {
        $stmt = $conexion->prepare("SELECT id_cliente FROM clientes WHERE ci = ? AND id_cliente != ?");
        $stmt->bind_param("si", $ci, $id_cliente);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($resultado->num_rows > 0) {
            $stmt->close();
            header("Location: $url_redirect?error=ci_existe");
            exit();
        }
        $stmt->close();
    }

    // Construir la consulta de actualización
    if (!empty($password)) {
        // Actualizar con contraseña
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        if (!empty($ci)) {
            $stmt = $conexion->prepare("UPDATE clientes SET nombre = ?, email = ?, telefono = ?, ci = ?, password = ? WHERE id_cliente = ?");
            $stmt->bind_param("sssssi", $nombre, $email, $telefono, $ci, $password_hash, $id_cliente);
        } else {
            $stmt = $conexion->prepare("UPDATE clientes SET nombre = ?, email = ?, telefono = ?, ci = NULL, password = ? WHERE id_cliente = ?");
            $stmt->bind_param("ssssi", $nombre, $email, $telefono, $password_hash, $id_cliente);
        }
    } else {
        // Actualizar sin contraseña
        if (!empty($ci)) {
            $stmt = $conexion->prepare("UPDATE clientes SET nombre = ?, email = ?, telefono = ?, ci = ? WHERE id_cliente = ?");
            $stmt->bind_param("ssssi", $nombre, $email, $telefono, $ci, $id_cliente);
        } else {
            $stmt = $conexion->prepare("UPDATE clientes SET nombre = ?, email = ?, telefono = ?, ci = NULL WHERE id_cliente = ?");
            $stmt->bind_param("sssi", $nombre, $email, $telefono, $id_cliente);
        }
    }

    if ($stmt->execute()) {
        $stmt->close();
        $conexion->close();
        header("Location: $url_redirect?mensaje=" . urlencode("Cliente actualizado exitosamente") . "&tipo=success");
        exit();
    } else {
        $stmt->close();
        $conexion->close();
        header("Location: $url_redirect?error=error_actualizacion");
        exit();
    }
} else {
    header("Location: ../../../clientes.php");
    exit();
}
?>
