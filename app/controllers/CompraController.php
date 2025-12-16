<?php
require_once __DIR__ . '/../models/Compra.php';

class CompraController {
    private $model;

    public function __construct($conexion) {
        $this->model = new Compra($conexion);
    }

    public function crearOrden($proveedor_id, $usuario_id, $detalles) {
        return $this->model->createOrder($proveedor_id, $usuario_id, $detalles);
    }

    public function recibirOrden($orden_id) {
        return $this->model->receiveOrder($orden_id);
    }

    public function obtenerAlertas() {
        return $this->model->getLowStockAlerts();
    }
}
?>
