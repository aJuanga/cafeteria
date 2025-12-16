<?php
class Proveedor {
    private $db;

    public function __construct($conexion) {
        $this->db = $conexion;
    }

    public function getAll() {
        return $this->db->query("SELECT * FROM proveedores WHERE estado = 'activo'");
    }

    public function create($data) {
        $nombre = $this->db->real_escape_string($data['nombre']);
        $contacto = $this->db->real_escape_string($data['contacto']);
        $telefono = $this->db->real_escape_string($data['telefono']);
        $email = $this->db->real_escape_string($data['email']);
        $direccion = $this->db->real_escape_string($data['direccion']);

        $sql = "INSERT INTO proveedores (nombre_empresa, contacto_nombre, telefono, email, direccion) 
                VALUES ('$nombre', '$contacto', '$telefono', '$email', '$direccion')";
        return $this->db->query($sql);
    }

    public function update($id, $data) {
        $id = (int)$id;
        $nombre = $this->db->real_escape_string($data['nombre']);
        $contacto = $this->db->real_escape_string($data['contacto']);
        $telefono = $this->db->real_escape_string($data['telefono']);
        $email = $this->db->real_escape_string($data['email']);
        $direccion = $this->db->real_escape_string($data['direccion']);

        $sql = "UPDATE proveedores SET nombre_empresa='$nombre', contacto_nombre='$contacto', 
                telefono='$telefono', email='$email', direccion='$direccion' 
                WHERE id_proveedor=$id";
        return $this->db->query($sql);
    }

    public function delete($id) {
        $id = (int)$id;
        return $this->db->query("UPDATE proveedores SET estado='inactivo' WHERE id_proveedor=$id");
    }
}
?>
