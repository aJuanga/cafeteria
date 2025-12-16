<?php
session_start();
require_once __DIR__ . '/../../../conexion.php';
require_once 'controllers/FacturaController.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ventaId = (int)$_POST['venta_id'];
    $nitCliente = $_POST['nit_cliente'];
    $razonSocial = $_POST['razon_social'];

    $controller = new FacturaController($conexion);
    $resultado = $controller->emitirFactura($ventaId, $nitCliente, $razonSocial);

    if ($resultado['success']) {
        // Redirigir al PDF
        header("Location: facturas_pdf/" . $resultado['pdf']);
        exit;
    } else {
        echo "<script>alert('Error: " . $resultado['message'] . "'); window.history.back();</script>";
    }
}
?>
