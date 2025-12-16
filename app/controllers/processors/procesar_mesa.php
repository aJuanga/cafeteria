<?php
session_start();
require_once '../../../funciones.php';
require_once '../../../conexion.php';

// Verificar que el usuario esté logueado y sea personal
requerirLogin();

if (!esPersonal()) {
    header('Location: ../../../dashboard.php?error=sin_permisos');
    exit();
}

$accion = $_POST['accion'] ?? '';

try {
    if ($accion === 'crear' && esAdministrador()) {
        // Solo admin puede crear mesas
        $numero_mesa = intval($_POST['numero_mesa']);
        $capacidad = intval($_POST['capacidad']);
        
        // Verificar que el número de mesa no exista
        $stmt = $conexion->prepare("SELECT id_mesa FROM mesas WHERE numero_mesa = ?");
        $stmt->bind_param("i", $numero_mesa);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $stmt->close();
            $conexion->close();
            header('Location: ../../../mesas.php?mensaje=El número de mesa ya existe&tipo=danger');
            exit();
        }
        $stmt->close();
        
        // Crear nueva mesa
        $stmt = $conexion->prepare("INSERT INTO mesas (numero_mesa, capacidad, estado) VALUES (?, ?, 'libre')");
        $stmt->bind_param("ii", $numero_mesa, $capacidad);
        
        if ($stmt->execute()) {
            $stmt->close();
            $conexion->close();
            header('Location: ../../../mesas.php?mensaje=Mesa creada exitosamente&tipo=success');
            exit();
        } else {
            throw new Exception("Error al crear la mesa");
        }
        
    } elseif ($accion === 'actualizar') {
        // Actualizar estado y mesero de la mesa
        $id_mesa = intval($_POST['id_mesa']);
        $estado = $_POST['estado'];
        $id_mesero = !empty($_POST['id_mesero']) ? intval($_POST['id_mesero']) : null;
        
        // Validar estado
        $estados_validos = ['libre', 'ocupada', 'reservada'];
        if (!in_array($estado, $estados_validos)) {
            throw new Exception("Estado inválido");
        }
        
        if ($id_mesero) {
            $stmt = $conexion->prepare("UPDATE mesas SET estado = ?, id_mesero = ? WHERE id_mesa = ?");
            $stmt->bind_param("sii", $estado, $id_mesero, $id_mesa);
        } else {
            $stmt = $conexion->prepare("UPDATE mesas SET estado = ?, id_mesero = NULL WHERE id_mesa = ?");
            $stmt->bind_param("si", $estado, $id_mesa);
        }
        
        if ($stmt->execute()) {
            $stmt->close();
            $conexion->close();
            header('Location: ../../../mesas.php?mensaje=Mesa actualizada exitosamente&tipo=success');
            exit();
        } else {
            throw new Exception("Error al actualizar la mesa");
        }
        
    } else {
        throw new Exception("Acción no válida");
    }
    
} catch (Exception $e) {
    if (isset($conexion)) {
        $conexion->close();
    }
    header('Location: ../../../mesas.php?mensaje=' . urlencode($e->getMessage()) . '&tipo=danger');
    exit();
}
?>
