<?php
require_once __DIR__ . '/../../../conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $telefono = trim($_POST['telefono']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validar campos vacíos
    if (empty($nombre) || empty($email) || empty($telefono) || empty($password) || empty($confirm_password)) {
        header("Location: ../../../registro.php?error=campos_vacios");
        exit();
    }
    
    // Validar que las contraseñas coincidan
    if ($password !== $confirm_password) {
        header("Location: ../../../registro.php?error=password_no_coincide");
        exit();
    }
    
    // Validar nombre: solo letras (regex)
    if (!preg_match("/^[A-Za-zÁÉÍÓÚáéíóúñÑ\s]+$/", $nombre)) {
        header("Location: ../../../registro.php?error=nombre_invalido");
        exit();
    }
    
    // Validar teléfono: solo números y exactamente 8 dígitos
    if (!preg_match("/^[0-9]{8}$/", $telefono)) {
        header("Location: ../../../registro.php?error=telefono_invalido");
        exit();
    }
    
    // Verificar que el email sea único (usar id_usuario)
    $stmt = $conexion->prepare("SELECT id_usuario FROM usuarios WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows > 0) {
        $stmt->close();
        header("Location: ../../../registro.php?error=email_existe");
        exit();
    }
    $stmt->close();
    
    // Hash de la contraseña
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Obtener el rol del formulario (por defecto 'mesero')
    $rol = isset($_POST['rol']) ? $_POST['rol'] : 'mesero';
    
    // Validar que el rol sea válido (solo personal: administrador, mesero, cajero)
    if ($rol !== 'administrador' && $rol !== 'mesero' && $rol !== 'cajero') {
        $rol = 'mesero';
    }
    
    // Insertar usuario (por defecto estado 'activo' y rol 'cliente')
    // La tabla usa id_usuario (AUTO_INCREMENT) en lugar de id
    $stmt = $conexion->prepare("INSERT INTO usuarios (nombre, email, telefono, password, estado, rol) VALUES (?, ?, ?, ?, 'activo', ?)");
    $stmt->bind_param("sssss", $nombre, $email, $telefono, $password_hash, $rol);
    
    if ($stmt->execute()) {
        $stmt->close();
        $conexion->close();
        header("Location: ../../../index.php?registro=exitoso");
        exit();
    } else {
        $stmt->close();
        $conexion->close();
        header("Location: ../../../registro.php?error=error_general");
        exit();
    }
} else {
    header("Location: ../../../registro.php");
    exit();
}
?>

