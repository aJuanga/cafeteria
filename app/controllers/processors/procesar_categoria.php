<?php
session_start();
require_once __DIR__ . '/../../../funciones.php';
require_once __DIR__ . '/../../../conexion.php';

// Verificar si el usuario está logueado y es administrador
requerirAdministrador();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $accion = $_POST['accion'];
    $nombre = trim($_POST['nombre']);
    $descripcion = isset($_POST['descripcion']) ? trim($_POST['descripcion']) : '';
    
    if ($accion == 'crear') {
        // Crear nueva categoría
        $stmt = $conexion->prepare("INSERT INTO categorias (nombre, descripcion, estado) VALUES (?, ?, 'activo')");
        $stmt->bind_param("ss", $nombre, $descripcion);
        
        if ($stmt->execute()) {
            $stmt->close();
            $conexion->close();
            header("Location: ../../../categorias.php?mensaje=Categoría creada exitosamente&tipo=success");
            exit();
        } else {
            $error = $conexion->error;
            $stmt->close();
            $conexion->close();
            header("Location: ../../../categorias.php?mensaje=Error al crear la categoría: $error&tipo=danger");
            exit();
        }
    } elseif ($accion == 'editar') {
        // Editar categoría existente
        $id = intval($_POST['id']);
        $stmt = $conexion->prepare("UPDATE categorias SET nombre = ?, descripcion = ? WHERE id_categoria = ? AND estado = 'activo'");
        $stmt->bind_param("ssi", $nombre, $descripcion, $id);
        
        if ($stmt->execute()) {
            $stmt->close();
            $conexion->close();
            header("Location: ../../../categorias.php?mensaje=Categoría actualizada exitosamente&tipo=success");
            exit();
        } else {
            $error = $conexion->error;
            $stmt->close();
            $conexion->close();
            header("Location: ../../../categorias.php?mensaje=Error al actualizar la categoría: $error&tipo=danger");
            exit();
        }
    }
} else {
    header("Location: ../../../categorias.php");
    exit();
}
?>


