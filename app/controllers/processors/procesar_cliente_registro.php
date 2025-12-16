<?php
require_once __DIR__ . '/../../../conexion.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $telefono = trim($_POST['telefono']);
    $ci = isset($_POST['ci']) ? trim($_POST['ci']) : null;
    $password = $_POST['password'];

    // Detectar desde dónde se está registrando
    $desde_admin = isset($_POST['desde_admin']) && $_POST['desde_admin'] == '1';
    $confirm_password = $desde_admin ? $_POST['password_confirm'] : $_POST['confirm_password'];

    // URL de redirección según origen
    $url_error = $desde_admin ? '../../../clientes.php' : '../../../cliente_registro.php';
    $url_exito = $desde_admin ? '../../../clientes.php' : '../../../login_unificado.php';

    // Validar campos obligatorios
    if (empty($nombre) || empty($email) || empty($telefono) || empty($password) || empty($confirm_password)) {
        header("Location: $url_error?error=campos_vacios");
        exit();
    }

    // Validar que las contraseñas coincidan
    if ($password !== $confirm_password) {
        header("Location: $url_error?error=password_no_coincide");
        exit();
    }

    // Validar nombre: solo letras
    if (!preg_match("/^[A-Za-zÁÉÍÓÚáéíóúñÑ\s]+$/", $nombre)) {
        header("Location: $url_error?error=nombre_invalido");
        exit();
    }

    // Validar teléfono: solo números y exactamente 8 dígitos
    if (!preg_match("/^[0-9]{8}$/", $telefono)) {
        header("Location: $url_error?error=telefono_invalido");
        exit();
    }

    // Validar CI solo si se proporcionó (opcional)
    if (!empty($ci) && !preg_match("/^[0-9A-Za-z\-]+$/", $ci)) {
        header("Location: $url_error?error=ci_invalido");
        exit();
    }

    // Verificar que el email sea único
    $stmt = $conexion->prepare("SELECT id_cliente FROM clientes WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows > 0) {
        $stmt->close();
        header("Location: $url_error?error=email_existe");
        exit();
    }
    $stmt->close();

    // Verificar que el CI sea único (solo si se proporcionó)
    if (!empty($ci)) {
        $stmt = $conexion->prepare("SELECT id_cliente FROM clientes WHERE ci = ?");
        $stmt->bind_param("s", $ci);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($resultado->num_rows > 0) {
            $stmt->close();
            header("Location: $url_error?error=ci_existe");
            exit();
        }
        $stmt->close();
    }

    // Hash de la contraseña
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // Insertar cliente
    if (!empty($ci)) {
        $stmt = $conexion->prepare("INSERT INTO clientes (nombre, email, telefono, ci, password, puntos, estado) VALUES (?, ?, ?, ?, ?, 0, 'activo')");
        $stmt->bind_param("sssss", $nombre, $email, $telefono, $ci, $password_hash);
    } else {
        $stmt = $conexion->prepare("INSERT INTO clientes (nombre, email, telefono, password, puntos, estado) VALUES (?, ?, ?, ?, 0, 'activo')");
        $stmt->bind_param("ssss", $nombre, $email, $telefono, $password_hash);
    }

    if ($stmt->execute()) {
        $stmt->close();
        $conexion->close();

        if ($desde_admin) {
            header("Location: $url_exito?mensaje=" . urlencode("Cliente registrado exitosamente") . "&tipo=success");
        } else {
            header("Location: $url_exito?registro=exitoso");
        }
        exit();
    } else {
        $stmt->close();
        $conexion->close();
        header("Location: $url_error?error=error_general");
        exit();
    }
} else {
    header("Location: ../../../cliente_registro.php");
    exit();
}
?>
