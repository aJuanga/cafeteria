<?php
require_once __DIR__ . '/../conexion.php';

class UsuarioController {
    private $db;

    public function __construct($conexion) {
        $this->db = $conexion;
    }

    public function index() {
        $sql = "SELECT * FROM usuarios ORDER BY nombre ASC";
        return $this->db->query($sql);
    }

    public function create($data, $files) {
        require_once __DIR__ . '/../helpers/Validator.php';
        require_once __DIR__ . '/../helpers/Sanitizer.php';

        // Sanitize input
        $data = Sanitizer::clean($data);

        // Validate input
        $errors = Validator::validateUser($data);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $nombre = $this->db->real_escape_string($data['nombre']);
        $email = $this->db->real_escape_string($data['email']);
        $telefono = $this->db->real_escape_string($data['telefono']);
        $password = password_hash($data['password'], PASSWORD_DEFAULT);
        $rol = $this->db->real_escape_string($data['rol']);
        $fecha_contratacion = $this->db->real_escape_string($data['fecha_contratacion']);
        
        $foto = null;
        if (isset($files['foto']) && $files['foto']['error'] == 0) {
            // Validate Image
            $imgError = Validator::validateImage($files['foto']);
            if ($imgError) {
                return ['success' => false, 'errors' => [$imgError]];
            }

            $target_dir = "../assets/uploads/usuarios/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $foto = $target_dir . time() . "_" . basename($files['foto']['name']);
            move_uploaded_file($files['foto']['tmp_name'], $foto);
        }

        $sql = "INSERT INTO usuarios (nombre, email, telefono, password, rol, foto, fecha_contratacion) 
                VALUES ('$nombre', '$email', '$telefono', '$password', '$rol', '$foto', '$fecha_contratacion')";
        
        if ($this->db->query($sql)) {
            return ['success' => true];
        } else {
            return ['success' => false, 'errors' => ['Error al guardar en base de datos: ' . $this->db->error]];
        }
    }

    public function update($id, $data, $files) {
        $id = (int)$id;
        $nombre = $this->db->real_escape_string($data['nombre']);
        $email = $this->db->real_escape_string($data['email']);
        $telefono = $this->db->real_escape_string($data['telefono']);
        $rol = $this->db->real_escape_string($data['rol']);
        $estado = $this->db->real_escape_string($data['estado']);
        $fecha_contratacion = $this->db->real_escape_string($data['fecha_contratacion']);

        $sql = "UPDATE usuarios SET nombre='$nombre', email='$email', telefono='$telefono', rol='$rol', estado='$estado', fecha_contratacion='$fecha_contratacion'";

        if (!empty($data['password'])) {
            $password = password_hash($data['password'], PASSWORD_DEFAULT);
            $sql .= ", password='$password'";
        }

        if (isset($files['foto']) && $files['foto']['error'] == 0) {
            $target_dir = "../assets/uploads/usuarios/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $foto = $target_dir . time() . "_" . basename($files['foto']['name']);
            move_uploaded_file($files['foto']['tmp_name'], $foto);
            $sql .= ", foto='$foto'";
        }

        $sql .= " WHERE id_usuario=$id";
        
        return $this->db->query($sql);
    }

    public function delete($id) {
        $id = (int)$id;
        // Soft delete usually better, but user asked for CRUD. Let's do soft delete via status or hard delete?
        // User asked for "Estado (activo/inactivo)", so maybe just set to inactive?
        // But "Eliminar" usually means delete. Let's stick to status update for safety or allow delete.
        // Let's implement delete but maybe UI should just deactivate.
        $sql = "DELETE FROM usuarios WHERE id_usuario=$id";
        return $this->db->query($sql);
    }

    public function getById($id) {
        $id = (int)$id;
        $result = $this->db->query("SELECT * FROM usuarios WHERE id_usuario=$id");
        return $result->fetch_assoc();
    }
}
?>
