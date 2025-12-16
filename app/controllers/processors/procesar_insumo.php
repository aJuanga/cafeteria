<?php
session_start();
require_once __DIR__ . '/../../../funciones.php';
require_once __DIR__ . '/../../../conexion.php';

// Verificar si el usuario está logueado y es administrador
requerirAdministrador();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $accion = $_POST['accion'];
    $nombre = trim($_POST['nombre']);
    $unidad_medida = trim($_POST['unidad_medida']);
    $cantidad = floatval($_POST['cantidad']);
    $precio_unitario = floatval($_POST['precio_unitario']);
    
    if ($accion == 'crear') {
        // Crear nuevo insumo
        $stmt = $conexion->prepare("INSERT INTO materia_prima (nombre, unidad_medida, cantidad, precio_unitario, estado) VALUES (?, ?, ?, ?, 'activo')");
        $stmt->bind_param("ssdd", $nombre, $unidad_medida, $cantidad, $precio_unitario);
        
        if ($stmt->execute()) {
            $stmt->close();
            $conexion->close();
            header("Location: ../../../insumos.php?mensaje=Insumo creado exitosamente&tipo=success");
            exit();
        } else {
            $error = $conexion->error;
            $stmt->close();
            $conexion->close();
            header("Location: ../../../insumos.php?mensaje=Error al crear el insumo: $error&tipo=danger");
            exit();
        }
    } elseif ($accion == 'editar') {
        // Editar insumo existente
        $id = intval($_POST['id']);
        $stmt = $conexion->prepare("UPDATE materia_prima SET nombre = ?, unidad_medida = ?, cantidad = ?, precio_unitario = ? WHERE id_materia = ? AND estado = 'activo'");
        $stmt->bind_param("ssddi", $nombre, $unidad_medida, $cantidad, $precio_unitario, $id);
        
        if ($stmt->execute()) {
            $stmt->close();
            $conexion->close();
            header("Location: ../../../insumos.php?mensaje=Insumo actualizado exitosamente&tipo=success");
            exit();
        } else {
            $error = $conexion->error;
            $stmt->close();
            $conexion->close();
            header("Location: ../../../insumos.php?mensaje=Error al actualizar el insumo: $error&tipo=danger");
            exit();
        }
    }
} else {
    header("Location: ../../../insumos.php");
    exit();
}
?>


