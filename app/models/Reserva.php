<?php
/**
 * Modelo para gestión de reservas
 */

class Reserva {
    private $conexion;

    public function __construct($conexion) {
        $this->conexion = $conexion;
    }

    /**
     * Crear una nueva reserva
     */
    public function crear($datos) {
        $query = "INSERT INTO reservas (nombre, telefono, email, fecha_reserva, hora_reserva, numero_personas, notas, id_mesa, estado)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pendiente')";

        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param(
            "sssssisi",
            $datos['nombre'],
            $datos['telefono'],
            $datos['email'],
            $datos['fecha_reserva'],
            $datos['hora_reserva'],
            $datos['numero_personas'],
            $datos['notas'],
            $datos['id_mesa']
        );

        if ($stmt->execute()) {
            return [
                'success' => true,
                'id_reserva' => $this->conexion->insert_id,
                'message' => 'Reserva creada exitosamente'
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Error al crear la reserva: ' . $stmt->error
            ];
        }
    }

    /**
     * Obtener todas las reservas
     */
    public function obtenerTodas($filtros = []) {
        $query = "SELECT r.*, m.numero as mesa_numero
                  FROM reservas r
                  LEFT JOIN mesas m ON r.id_mesa = m.id_mesa";

        $condiciones = [];
        $params = [];
        $types = '';

        if (!empty($filtros['estado'])) {
            $condiciones[] = "r.estado = ?";
            $params[] = $filtros['estado'];
            $types .= 's';
        }

        if (!empty($filtros['fecha'])) {
            $condiciones[] = "r.fecha_reserva = ?";
            $params[] = $filtros['fecha'];
            $types .= 's';
        }

        if (count($condiciones) > 0) {
            $query .= " WHERE " . implode(" AND ", $condiciones);
        }

        $query .= " ORDER BY r.fecha_reserva DESC, r.hora_reserva DESC";

        $stmt = $this->conexion->prepare($query);

        if (count($params) > 0) {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Obtener reserva por ID
     */
    public function obtenerPorId($id_reserva) {
        $query = "SELECT r.*, m.numero as mesa_numero
                  FROM reservas r
                  LEFT JOIN mesas m ON r.id_mesa = m.id_mesa
                  WHERE r.id_reserva = ?";

        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("i", $id_reserva);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * Actualizar estado de reserva
     */
    public function cambiarEstado($id_reserva, $nuevo_estado) {
        $query = "UPDATE reservas SET estado = ? WHERE id_reserva = ?";
        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("si", $nuevo_estado, $id_reserva);
        return $stmt->execute();
    }

    /**
     * Asignar mesa a una reserva
     */
    public function asignarMesa($id_reserva, $id_mesa) {
        $query = "UPDATE reservas SET id_mesa = ? WHERE id_reserva = ?";
        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("ii", $id_mesa, $id_reserva);
        return $stmt->execute();
    }

    /**
     * Confirmar reserva
     */
    public function confirmar($id_reserva, $id_mesa = null) {
        $this->conexion->begin_transaction();

        try {
            // Actualizar estado de reserva
            $this->cambiarEstado($id_reserva, 'confirmada');

            // Asignar mesa si se proporciona
            if ($id_mesa !== null) {
                $this->asignarMesa($id_reserva, $id_mesa);

                // Cambiar estado de la mesa a reservada
                $query = "UPDATE mesas SET estado = 'reservada' WHERE id_mesa = ?";
                $stmt = $this->conexion->prepare($query);
                $stmt->bind_param("i", $id_mesa);
                $stmt->execute();
            }

            $this->conexion->commit();
            return true;
        } catch (Exception $e) {
            $this->conexion->rollback();
            return false;
        }
    }

    /**
     * Cancelar reserva
     */
    public function cancelar($id_reserva) {
        $this->conexion->begin_transaction();

        try {
            // Obtener datos de la reserva
            $reserva = $this->obtenerPorId($id_reserva);

            // Cambiar estado de reserva
            $this->cambiarEstado($id_reserva, 'cancelada');

            // Si tenía mesa asignada, liberarla
            if ($reserva['id_mesa']) {
                $query = "UPDATE mesas SET estado = 'libre' WHERE id_mesa = ? AND estado = 'reservada'";
                $stmt = $this->conexion->prepare($query);
                $stmt->bind_param("i", $reserva['id_mesa']);
                $stmt->execute();
            }

            $this->conexion->commit();
            return true;
        } catch (Exception $e) {
            $this->conexion->rollback();
            return false;
        }
    }

    /**
     * Completar reserva (cuando el cliente llega)
     */
    public function completar($id_reserva) {
        return $this->cambiarEstado($id_reserva, 'completada');
    }

    /**
     * Eliminar reserva
     */
    public function eliminar($id_reserva) {
        $query = "DELETE FROM reservas WHERE id_reserva = ?";
        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("i", $id_reserva);
        return $stmt->execute();
    }

    /**
     * Verificar disponibilidad de fecha/hora
     */
    public function verificarDisponibilidad($fecha, $hora, $numero_personas) {
        $query = "SELECT COUNT(*) as total
                  FROM reservas
                  WHERE fecha_reserva = ?
                  AND hora_reserva = ?
                  AND estado IN ('pendiente', 'confirmada')";

        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("ss", $fecha, $hora);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();

        // Podrías agregar lógica más compleja aquí
        // Por ejemplo, verificar capacidad total del restaurante
        return $result['total'] < 5; // Máximo 5 reservas por horario
    }
}
?>
