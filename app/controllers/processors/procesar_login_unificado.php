<?php
session_start();
require_once __DIR__ . '/../../../conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Validar campos vacíos
    if (empty($email) || empty($password)) {
        header("Location: ../../../login_unificado.php?error=campos_vacios");
        exit();
    }

    // 1. PRIMERO: Intentar login como PERSONAL (usuarios)
    $stmt = $conexion->prepare("SELECT id_usuario, nombre, email, password, rol, estado FROM usuarios WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows == 1) {
        // Es un usuario del personal
        $usuario = $resultado->fetch_assoc();

        // Verificar si está activo
        if ($usuario['estado'] != 'activo') {
            $stmt->close();
            $conexion->close();
            header("Location: ../../../login_unificado.php?error=inactivo");
            exit();
        }

        // Verificar contraseña
        if (password_verify($password, $usuario['password'])) {
            // Login exitoso como PERSONAL
            $_SESSION['usuario_id'] = $usuario['id_usuario'];
            $_SESSION['usuario_nombre'] = $usuario['nombre'];
            $_SESSION['usuario_email'] = $usuario['email'];
            $_SESSION['usuario_rol'] = $usuario['rol'];

            // Registrar login en logs
            $ip = $_SERVER['REMOTE_ADDR'];
            $stmt_log = $conexion->prepare("INSERT INTO logs_actividad (id_usuario, accion, detalle, ip) VALUES (?, 'login', 'Inicio de sesión exitoso', ?)");
            $stmt_log->bind_param("is", $usuario['id_usuario'], $ip);
            $stmt_log->execute();
            $stmt_log->close();

            $stmt->close();
            $conexion->close();

            // Redirigir al dashboard del personal
            header("Location: ../../../dashboard.php");
            exit();
        }
    }
    $stmt->close();

    // 2. SEGUNDO: Intentar login como CLIENTE
    $stmt = $conexion->prepare("SELECT id_cliente, nombre, email, password, puntos, nivel, estado FROM clientes WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows == 1) {
        // Es un cliente
        $cliente = $resultado->fetch_assoc();

        // Verificar si está activo
        if ($cliente['estado'] != 'activo') {
            $stmt->close();
            $conexion->close();
            header("Location: ../../../login_unificado.php?error=inactivo");
            exit();
        }

        // Verificar contraseña
        if (password_verify($password, $cliente['password'])) {
            // Login exitoso como CLIENTE
            $_SESSION['cliente_id'] = $cliente['id_cliente'];
            $_SESSION['cliente_nombre'] = $cliente['nombre'];
            $_SESSION['cliente_email'] = $cliente['email'];
            $_SESSION['cliente_puntos'] = $cliente['puntos'];
            $_SESSION['cliente_nivel'] = $cliente['nivel'];

            $stmt->close();
            $conexion->close();

            // Redirigir al dashboard del cliente
            header("Location: ../../../cliente_dashboard.php");
            exit();
        }
    }
    $stmt->close();

    // 3. Si llegamos aquí, las credenciales son incorrectas
    $conexion->close();
    header("Location: ../../../login_unificado.php?error=credenciales");
    exit();

} else {
    header("Location: ../../../login_unificado.php");
    exit();
}
?>
