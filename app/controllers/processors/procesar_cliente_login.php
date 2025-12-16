<?php
session_start();
require_once __DIR__ . '/../../../conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        header("Location: ../../../cliente_login.php?error=credenciales");
        exit();
    }
    
    // Buscar cliente por email
    $stmt = $conexion->prepare("SELECT id_cliente, nombre, email, password, puntos, estado FROM clientes WHERE email = ?");
    
    // Verificar si prepare() fue exitoso
    if ($stmt === false) {
        // Log del error para debugging
        error_log("Error en prepare() - procesar_cliente_login.php: " . $conexion->error);
        // Mostrar error más amigable al usuario
        header("Location: ../../../cliente_login.php?error=error_sistema&detalle=" . urlencode($conexion->error));
        exit();
    }
    
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows == 1) {
        $cliente = $resultado->fetch_assoc();
        
        // Verificar contraseña
        if (password_verify($password, $cliente['password'])) {
            // Verificar que el cliente esté activo
            if ($cliente['estado'] == 'activo') {
                // Iniciar sesión de cliente
                $_SESSION['cliente_id'] = $cliente['id_cliente'];
                $_SESSION['cliente_nombre'] = $cliente['nombre'];
                $_SESSION['cliente_email'] = $cliente['email'];
                $_SESSION['cliente_puntos'] = $cliente['puntos'] ?? 0;
                $_SESSION['tipo_usuario'] = 'cliente';
                
                header("Location: ../../../cliente_dashboard.php");
                exit();
            } else {
                // Cliente inactivo
                header("Location: ../../../cliente_login.php?error=inactivo");
                exit();
            }
        } else {
            // Contraseña incorrecta
            header("Location: ../../../cliente_login.php?error=credenciales");
            exit();
        }
    } else {
        // Cliente no encontrado
        header("Location: ../../../cliente_login.php?error=credenciales");
        exit();
    }
    
    $stmt->close();
} else {
    header("Location: ../../../cliente_login.php");
    exit();
}

$conexion->close();
?>

