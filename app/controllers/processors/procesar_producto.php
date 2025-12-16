<?php
session_start();
require_once __DIR__ . '/../../../funciones.php';
require_once __DIR__ . '/../../../conexion.php';

// Verificar si el usuario está logueado y es administrador
requerirAdministrador();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $accion = $_POST['accion'];
    $nombre = trim($_POST['nombre']);
    $precio = floatval($_POST['precio']);
    $stock = intval($_POST['stock']);
    $id_categoria = intval($_POST['id_categoria']);
    $descripcion = isset($_POST['descripcion']) ? trim($_POST['descripcion']) : '';
    $imagen = isset($_POST['imagen']) ? trim($_POST['imagen']) : '';
    
    if ($accion == 'crear') {
        // Crear nuevo producto
        $stmt = $conexion->prepare("INSERT INTO productos (nombre, descripcion, precio, stock, id_categoria, imagen, estado) VALUES (?, ?, ?, ?, ?, ?, 'activo')");
        $stmt->bind_param("ssdiss", $nombre, $descripcion, $precio, $stock, $id_categoria, $imagen);
        
        if ($stmt->execute()) {
            $stmt->close();
            $conexion->close();
            header("Location: ../../../productos.php?mensaje=Producto creado exitosamente&tipo=success");
            exit();
        } else {
            $stmt->close();
            $conexion->close();
            header("Location: ../../../productos.php?mensaje=Error al crear el producto: " . $conexion->error . "&tipo=danger");
            exit();
        }
    } elseif ($accion == 'editar') {
        // Editar producto existente
        $id = intval($_POST['id']);
        if ($id <= 0) {
            header("Location: ../../../productos.php?mensaje=ID de producto inválido&tipo=danger");
            exit();
        }
        $stmt = $conexion->prepare("UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, stock = ?, id_categoria = ?, imagen = ? WHERE id_producto = ? AND estado = 'activo'");
        $stmt->bind_param("ssdissi", $nombre, $descripcion, $precio, $stock, $id_categoria, $imagen, $id);
        
        if ($stmt->execute()) {
            $stmt->close();
            $conexion->close();
            header("Location: ../../../productos.php?mensaje=Producto actualizado exitosamente&tipo=success");
            exit();
        } else {
            $stmt->close();
            $conexion->close();
            header("Location: ../../../productos.php?mensaje=Error al actualizar el producto: " . $conexion->error . "&tipo=danger");
            exit();
        }
    }
} else {
    header("Location: ../../../productos.php");
    exit();
}
?>

