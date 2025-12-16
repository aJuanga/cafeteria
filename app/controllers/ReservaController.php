<?php
/**
 * Controlador para gestión de reservas
 */

require_once __DIR__ . '/../models/Reserva.php';

class ReservaController {
    private $conexion;
    private $modelo;

    public function __construct($conexion) {
        $this->conexion = $conexion;
        $this->modelo = new Reserva($conexion);
    }

    /**
     * Crear una nueva reserva desde formulario público
     */
    public function crearReserva($datos) {
        // Validar datos requeridos
        $errores = $this->validarDatos($datos);

        if (!empty($errores)) {
            return [
                'success' => false,
                'message' => 'Errores de validación: ' . implode(', ', $errores)
            ];
        }

        // Sanitizar datos
        $datos_limpios = [
            'nombre' => htmlspecialchars(trim($datos['nombre'])),
            'telefono' => htmlspecialchars(trim($datos['telefono'])),
            'email' => isset($datos['email']) ? filter_var(trim($datos['email']), FILTER_SANITIZE_EMAIL) : null,
            'fecha_reserva' => $datos['fecha'],
            'hora_reserva' => $datos['hora'],
            'numero_personas' => intval($datos['personas']),
            'notas' => isset($datos['notas']) ? htmlspecialchars(trim($datos['notas'])) : '',
            'id_mesa' => isset($datos['mesa_id']) ? intval($datos['mesa_id']) : null
        ];

        // Verificar disponibilidad
        if (!$this->modelo->verificarDisponibilidad(
            $datos_limpios['fecha_reserva'],
            $datos_limpios['hora_reserva'],
            $datos_limpios['numero_personas']
        )) {
            return [
                'success' => false,
                'message' => 'Lo sentimos, no hay disponibilidad para esa fecha y hora.'
            ];
        }

        // Crear reserva
        return $this->modelo->crear($datos_limpios);
    }

    /**
     * Validar datos de reserva
     */
    private function validarDatos($datos) {
        $errores = [];

        // Validar nombre
        if (empty($datos['nombre']) || strlen($datos['nombre']) < 3) {
            $errores[] = 'El nombre debe tener al menos 3 caracteres';
        }

        // Validar teléfono
        if (empty($datos['telefono'])) {
            $errores[] = 'El teléfono es requerido';
        } elseif (!preg_match('/^[0-9]{8,15}$/', $datos['telefono'])) {
            $errores[] = 'El teléfono debe tener entre 8 y 15 dígitos';
        }

        // Validar email si se proporciona
        if (!empty($datos['email']) && !filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'El email no es válido';
        }

        // Validar fecha
        if (empty($datos['fecha'])) {
            $errores[] = 'La fecha es requerida';
        } else {
            $fecha = strtotime($datos['fecha']);
            $hoy = strtotime(date('Y-m-d'));
            if ($fecha < $hoy) {
                $errores[] = 'La fecha no puede ser anterior a hoy';
            }
        }

        // Validar hora
        if (empty($datos['hora'])) {
            $errores[] = 'La hora es requerida';
        }

        // Validar número de personas
        if (empty($datos['personas']) || intval($datos['personas']) < 1) {
            $errores[] = 'El número de personas debe ser al menos 1';
        } elseif (intval($datos['personas']) > 20) {
            $errores[] = 'Para grupos mayores a 20 personas, contacte directamente';
        }

        return $errores;
    }

    /**
     * Obtener todas las reservas con filtros opcionales
     */
    public function obtenerReservas($filtros = []) {
        return $this->modelo->obtenerTodas($filtros);
    }

    /**
     * Obtener reserva por ID
     */
    public function obtenerReserva($id_reserva) {
        return $this->modelo->obtenerPorId($id_reserva);
    }

    /**
     * Confirmar reserva
     */
    public function confirmarReserva($id_reserva, $id_mesa = null) {
        return $this->modelo->confirmar($id_reserva, $id_mesa);
    }

    /**
     * Cancelar reserva
     */
    public function cancelarReserva($id_reserva) {
        return $this->modelo->cancelar($id_reserva);
    }

    /**
     * Completar reserva (cliente llegó)
     */
    public function completarReserva($id_reserva) {
        return $this->modelo->completar($id_reserva);
    }

    /**
     * Asignar mesa a reserva
     */
    public function asignarMesa($id_reserva, $id_mesa) {
        return $this->modelo->asignarMesa($id_reserva, $id_mesa);
    }

    /**
     * Eliminar reserva
     */
    public function eliminarReserva($id_reserva) {
        return $this->modelo->eliminar($id_reserva);
    }
}
?>
