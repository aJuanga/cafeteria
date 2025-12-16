<?php
session_start();
require_once __DIR__ . '/../../../funciones.php';
require_once __DIR__ . '/../../../conexion.php';

// Verificar si el cliente está logueado
requerirClienteLogin();

$cliente_id = $_SESSION['cliente_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $telefono = trim($_POST['telefono']);
    
    // Validar campos vacíos
    if (empty($nombre) || empty($email) || empty($telefono)) {
        header("Location: ../../../cliente_perfil.php?error=campos_vacios");
        exit();
    }
    
    // Validar nombre: solo letras (regex)
    if (!preg_match("/^[A-Za-zÁÉÍÓÚáéíóúñÑ\s]+$/", $nombre)) {
        header("Location: ../../../cliente_perfil.php?error=nombre_invalido");
        exit();
    }
    
    // Validar teléfono: solo números y exactamente 8 dígitos
    if (!preg_match("/^[0-9]{8}$/", $telefono)) {
        header("Location: ../../../cliente_perfil.php?error=telefono_invalido");
        exit();
    }
    
    // Verificar que el email sea único (excepto el del cliente actual)
    $stmt = $conexion->prepare("SELECT id_cliente FROM clientes WHERE email = ? AND id_cliente != ?");
    $stmt->bind_param("si", $email, $cliente_id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows > 0) {
        $stmt->close();
        header("Location: ../../../cliente_perfil.php?error=email_existe");
        exit();
    }
    $stmt->close();
    
    // Actualizar datos del cliente
    $stmt = $conexion->prepare("UPDATE clientes SET nombre = ?, email = ?, telefono = ? WHERE id_cliente = ?");
    $stmt->bind_param("sssi", $nombre, $email, $telefono, $cliente_id);
    
    if ($stmt->execute()) {
        // Actualizar sesión
        $_SESSION['cliente_nombre'] = $nombre;
        $_SESSION['cliente_email'] = $email;
        
        $stmt->close();
        $conexion->close();
        header("Location: ../../../cliente_perfil.php?mensaje=Perfil actualizado exitosamente&tipo=success");
        exit();
    } else {
        $stmt->close();
        $conexion->close();
        header("Location: ../../../cliente_perfil.php?error=error_general");
        exit();
    }
} else {
    header("Location: ../../../cliente_perfil.php");
    exit();
}
?>


