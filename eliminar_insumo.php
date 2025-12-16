<?php
session_start();
require_once 'funciones.php';
require_once 'conexion.php';

// Verificar si el usuario está logueado y es administrador
requerirAdministrador();

// Obtener el ID del insumo a eliminar
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // BAJA LÓGICA: Actualizar el estado a 'inactivo' en lugar de eliminar
    $stmt = $conexion->prepare("UPDATE materia_prima SET estado = 'inactivo' WHERE id_materia = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $stmt->close();
        $conexion->close();
        header("Location: insumos.php?mensaje=Insumo eliminado exitosamente&tipo=success");
        exit();
    } else {
        $stmt->close();
        $conexion->close();
        header("Location: insumos.php?mensaje=Error al eliminar el insumo&tipo=danger");
        exit();
    }
} else {
    $conexion->close();
    header("Location: insumos.php?mensaje=ID de insumo inválido&tipo=danger");
    exit();
}
?>


