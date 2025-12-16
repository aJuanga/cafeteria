<?php
session_start();

// Todos redirigen al login unificado
$redirect_to = 'login_unificado.php?logout=success';

// Destruir todas las variables de sesión
$_SESSION = array();

// Si se desea destruir la sesión completamente, también borrar la cookie de sesión.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finalmente, destruir la sesión
session_destroy();

// Redirigir al login correspondiente
header("Location: $redirect_to");
exit();
?>

