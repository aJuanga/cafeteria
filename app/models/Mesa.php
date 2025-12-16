<?php
/**
 * Modelo Mesa
 * Gestiona todas las operaciones relacionadas con las mesas del restaurante
 */

class Mesa {
    private $conexion;

    // Propiedades de la mesa
    public $id_mesa;
    public $numero_mesa;
    public $capacidad;
    public $estado;
    public $id_mesero;
    public $hora_apertura;

    public function __construct($db) {
        $this->conexion = $db;
    }

    public function obtenerTodas() {
        // Usamos LEFT JOIN para obtener el nombre del mesero si existe
        $query = "SELECT m.*, u.nombre as nombre_mesero
                  FROM mesas m
                  LEFT JOIN usuarios u ON m.id_mesero = u.id_usuario
                  ORDER BY m.numero_mesa ASC";

        $resultado = $this->conexion->query($query);

        if (!$resultado) {
            return false;
        }

        $mesas = array();
        while ($row = $resultado->fetch_assoc()) {
            $mesas[] = $row;
        }

        return $mesas;
    }

    public function obtenerPorId($id) {
        $query = "SELECT m.*, u.nombre as nombre_mesero
                  FROM mesas m
                  LEFT JOIN usuarios u ON m.id_mesero = u.id_usuario
                  WHERE m.id_mesa = ?";

        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function obtenerEstadisticas() {
        $query = "SELECT
                    COUNT(*) as total,
                    SUM(CASE WHEN estado = 'libre' THEN 1 ELSE 0 END) as libres,
                    SUM(CASE WHEN estado = 'ocupada' THEN 1 ELSE 0 END) as ocupadas,
                    SUM(CASE WHEN estado = 'reservada' THEN 1 ELSE 0 END) as reservadas,
                    SUM(CASE WHEN estado = 'en_limpieza' THEN 1 ELSE 0 END) as en_limpieza
                  FROM mesas";

        $resultado = $this->conexion->query($query);
        return $resultado->fetch_assoc();
    }

    public function crear($numero_mesa, $capacidad) {
        $query = "INSERT INTO mesas (numero_mesa, capacidad, estado) VALUES (?, ?, 'libre')";
        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("ii", $numero_mesa, $capacidad);
        if ($stmt->execute()) {
            $this->id_mesa = $this->conexion->insert_id;
            return true;
        }
        return false;
    }

    public function actualizar($id_mesa, $numero_mesa, $capacidad) {
        $query = "UPDATE mesas SET numero_mesa = ?, capacidad = ? WHERE id_mesa = ?";
        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("iii", $numero_mesa, $capacidad, $id_mesa);
        return $stmt->execute();
    }

    public function abrirMesa($id_mesa, $id_mesero = null) {
        $hora_actual = date('Y-m-d H:i:s');
        $query = "UPDATE mesas SET estado = 'ocupada', id_mesero = ?, hora_apertura = ? WHERE id_mesa = ? AND estado = 'libre'";
        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("isi", $id_mesero, $hora_actual, $id_mesa);
        return $stmt->execute() && $stmt->affected_rows > 0;
    }

    public function cerrarMesa($id_mesa) {
        $query = "UPDATE mesas SET estado = 'libre', id_mesero = NULL, hora_apertura = NULL WHERE id_mesa = ?";
        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("i", $id_mesa);
        return $stmt->execute();
    }

    public function cambiarEstado($id_mesa, $nuevo_estado) {
        if ($nuevo_estado == 'libre') {
            return $this->cerrarMesa($id_mesa);
        }
        $query = "UPDATE mesas SET estado = ? WHERE id_mesa = ?";
        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("si", $nuevo_estado, $id_mesa);
        return $stmt->execute();
    }

    public function asignarMesero($id_mesa, $id_mesero) {
        $query = "UPDATE mesas SET id_mesero = ? WHERE id_mesa = ?";
        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("ii", $id_mesero, $id_mesa);
        return $stmt->execute();
    }

    public function transferirMesa($id_mesa, $id_mesero_nuevo) {
        return $this->asignarMesero($id_mesa, $id_mesero_nuevo);
    }

    public function marcarEnLimpieza($id_mesa) {
        return $this->cambiarEstado($id_mesa, 'en_limpieza');
    }

    public function reservarMesa($id_mesa, $id_mesero = null) {
        $query = "UPDATE mesas SET estado = 'reservada', id_mesero = ? WHERE id_mesa = ? AND estado = 'libre'";
        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("ii", $id_mesero, $id_mesa);
        return $stmt->execute() && $stmt->affected_rows > 0;
    }

    public function eliminar($id_mesa) {
        $mesa = $this->obtenerPorId($id_mesa);
        if ($mesa && $mesa['estado'] == 'ocupada') {
            return false;
        }
        $query = "DELETE FROM mesas WHERE id_mesa = ?";
        $stmt = $this->conexion->prepare($query);
        $stmt->bind_param("i", $id_mesa);
        return $stmt->execute();
    }

    public function obtenerTiempoOcupacion($id_mesa) {
        $mesa = $this->obtenerPorId($id_mesa);
        if (!$mesa || !$mesa['hora_apertura']) return 0;
        return time() - strtotime($mesa['hora_apertura']);
    }

    public function obtenerTiempoOcupacionFormateado($id_mesa) {
        $segundos = $this->obtenerTiempoOcupacion($id_mesa);
        $horas = floor($segundos / 3600);
        $minutos = floor(($segundos % 3600) / 60);
        $segs = $segundos % 60;
        return sprintf("%02d:%02d:%02d", $horas, $minutos, $segs);
    }
}
?>
