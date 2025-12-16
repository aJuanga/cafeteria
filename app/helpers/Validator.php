<?php
class Validator {
    
    public static function validateProduct($data) {
        $errors = [];
        
        if (empty($data['nombre'])) {
            $errors[] = "El nombre del producto es obligatorio.";
        }
        
        if (!is_numeric($data['precio']) || $data['precio'] <= 0) {
            $errors[] = "El precio debe ser un número mayor a 0.";
        }
        
        if (!is_numeric($data['stock']) || $data['stock'] < 0) {
            $errors[] = "El stock no puede ser negativo.";
        }
        
        return $errors;
    }

    public static function validateUser($data) {
        $errors = [];
        
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = "El formato del email no es válido.";
        }
        
        if (strlen($data['password']) < 8) {
            $errors[] = "La contraseña debe tener al menos 8 caracteres.";
        }
        
        return $errors;
    }

    public static function validateImage($file) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (!in_array($file['type'], $allowed_types)) {
            return "Solo se permiten imágenes JPG y PNG.";
        }
        
        if ($file['size'] > $max_size) {
            return "La imagen no debe superar los 2MB.";
        }
        
        return null; // No error
    }
}
?>
