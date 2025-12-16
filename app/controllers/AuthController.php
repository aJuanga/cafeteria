<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class AuthController {
    private $db;

    public function __construct($conexion) {
        $this->db = $conexion;
    }

    public function login($email, $password) {
        // Rate Limiting
        if (isset($_SESSION['login_attempts']) && $_SESSION['login_attempts'] >= 5) {
            if (time() - $_SESSION['last_attempt_time'] < 300) { // 5 minutes block
                return "Demasiados intentos fallidos. Intente nuevamente en 5 minutos.";
            } else {
                // Reset attempts after timeout
                $_SESSION['login_attempts'] = 0;
            }
        }

        $email = $this->db->real_escape_string($email);
        
        $sql = "SELECT * FROM usuarios WHERE email = '$email' AND estado = 'activo'";
        $result = $this->db->query($sql);

        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                // Reset attempts on success
                $_SESSION['login_attempts'] = 0;
                
                $_SESSION['usuario_id'] = $user['id_usuario'];
                $_SESSION['usuario_nombre'] = $user['nombre'];
                $_SESSION['usuario_rol'] = $user['rol'];
                $_SESSION['usuario_email'] = $user['email'];
                $_SESSION['LAST_ACTIVITY'] = time(); // For timeout
                
                $this->logActivity($user['id_usuario'], 'LOGIN', 'Inicio de sesión exitoso');
                return true;
            }
        }
        
        // Increment failed attempts
        if (!isset($_SESSION['login_attempts'])) {
            $_SESSION['login_attempts'] = 0;
        }
        $_SESSION['login_attempts']++;
        $_SESSION['last_attempt_time'] = time();
        
        return false;
    }

    public function logout() {
        if (isset($_SESSION['usuario_id'])) {
            $this->logActivity($_SESSION['usuario_id'], 'LOGOUT', 'Cierre de sesión');
        }
        session_destroy();
        header("Location: /cafeteria/login.php");
        exit;
    }

    public function checkAuth() {
        if (!isset($_SESSION['usuario_id'])) {
            header("Location: /cafeteria/login.php");
            exit;
        }
    }

    public function checkRole($allowed_roles) {
        $this->checkAuth();
        if (!in_array($_SESSION['usuario_rol'], $allowed_roles)) {
            // Redirigir a una página de error o al dashboard por defecto
            header("Location: /cafeteria/dashboard.php?error=unauthorized");
            exit;
        }
    }

    private function logActivity($user_id, $action, $detail) {
        $ip = $_SERVER['REMOTE_ADDR'];
        $stmt = $this->db->prepare("INSERT INTO logs_actividad (id_usuario, accion, detalle, ip) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $user_id, $action, $detail, $ip);
        $stmt->execute();
    }
}
?>
