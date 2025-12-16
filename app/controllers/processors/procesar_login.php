<?php
session_start();
require_once __DIR__ . '/../../../conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        header("Location: ../../../login.php?error=credenciales");
        exit();
    }
    
    // Buscar usuario por email (incluyendo el rol)
    // La tabla usa id_usuario en lugar de id
    $stmt = $conexion->prepare("SELECT id_usuario, nombre, email, password, estado, COALESCE(rol, 'cliente') as rol FROM usuarios WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows == 1) {
        $usuario = $resultado->fetch_assoc();
        
        // Verificar contraseña
        if (password_verify($password, $usuario['password'])) {
            // Verificar que el usuario esté activo
            if ($usuario['estado'] == 'activo') {
                // Asegurar que el rol tenga un valor válido (solo personal)
                $rol = !empty($usuario['rol']) ? $usuario['rol'] : 'mesero';
                if ($rol !== 'administrador' && $rol !== 'mesero' && $rol !== 'cajero' && $rol !== 'cocinero' && $rol !== 'almacen') {
                    $rol = 'mesero';
                }
                
                // Iniciar sesión con rol (usar id_usuario)
                $_SESSION['usuario_id'] = $usuario['id_usuario'];
                $_SESSION['usuario_nombre'] = $usuario['nombre'];
                $_SESSION['usuario_email'] = $usuario['email'];
                $_SESSION['usuario_rol'] = $rol;
                
                header("Location: ../../../dashboard.php");
                exit();
            } else {
                // Usuario inactivo
                header("Location: ../../../login.php?error=inactivo");
                exit();
            }
        } else {
            // Contraseña incorrecta
            header("Location: ../../../login.php?error=credenciales");
            exit();
        }
    } else {
        // Usuario no encontrado
        header("Location: ../../../login.php?error=credenciales");
        exit();
    }
    
    $stmt->close();
} else {
    header("Location: ../../../login.php");
    exit();
}

$conexion->close();
?>
