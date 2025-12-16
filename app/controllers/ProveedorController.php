<?php
require_once __DIR__ . '/../models/Proveedor.php';

class ProveedorController {
    private $model;

    public function __construct($conexion) {
        $this->model = new Proveedor($conexion);
    }

    public function index() {
        return $this->model->getAll();
    }

    public function store($data) {
        return $this->model->create($data);
    }

    public function update($id, $data) {
        return $this->model->update($id, $data);
    }

    public function delete($id) {
        return $this->model->delete($id);
    }
}
?>
