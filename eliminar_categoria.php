<?php
session_start();
require_once 'funciones.php';
require_once 'conexion.php';

// Verificar si el usuario está logueado y es administrador
requerirAdministrador();

// Obtener el ID de la categoría a eliminar
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // BAJA LÓGICA: Actualizar el estado a 'inactivo' en lugar de eliminar
    $stmt = $conexion->prepare("UPDATE categorias SET estado = 'inactivo' WHERE id_categoria = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $stmt->close();
        $conexion->close();
        header("Location: categorias.php?mensaje=Categoría eliminada exitosamente&tipo=success");
        exit();
    } else {
        $stmt->close();
        $conexion->close();
        header("Location: categorias.php?mensaje=Error al eliminar la categoría&tipo=danger");
        exit();
    }
} else {
    $conexion->close();
    header("Location: categorias.php?mensaje=ID de categoría inválido&tipo=danger");
    exit();
}
?>


