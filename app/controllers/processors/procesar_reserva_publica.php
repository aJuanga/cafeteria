<?php
/**
 * Procesador de reservas públicas
 * Maneja las solicitudes de reserva desde la landing page
 */

require_once __DIR__ . '/../../../conexion.php';
require_once __DIR__ . '/../ReservaController.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller = new ReservaController($conexion);

    // Mesa se asignará manualmente por el administrador
    // Las reservas quedan en estado 'pendiente' hasta ser confirmadas
    $_POST['mesa_id'] = null;

    $resultado = $controller->crearReserva($_POST);

    if ($resultado['success']) {
        echo "<script>
            alert('¡Reserva solicitada con éxito!\\n\\nRecibirá una confirmación por teléfono o email pronto.\\n\\nGracias por preferirnos.');
            window.location.href='/cafeteria/index.php';
        </script>";
    } else {
        echo "<script>
            alert('Error al procesar su reserva:\\n\\n" . addslashes($resultado['message']) . "\\n\\nPor favor, intente nuevamente o contacte por teléfono.');
            window.history.back();
        </script>";
    }
} else {
    header('Location: ../../../index.php');
    exit;
}
?>
