<?php
session_start();

// Si ya está logueado, redirigir
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Espressarte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-title">
                <h2><i class="bi bi-cup-hot-fill text-primary"></i> Espressarte</h2>
                <p>Sistema de Gestión Premium</p>
            </div>
            
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger fade show" role="alert">
                    <i class="bi bi-exclamation-circle me-2"></i> Credenciales incorrectas.
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['timeout'])): ?>
                <div class="alert alert-warning fade show" role="alert">
                    <i class="bi bi-clock-history me-2"></i> Su sesión ha expirado.
                </div>
            <?php endif; ?>

            <form action="app/controllers/processors/procesar_login.php" method="POST">
                <div class="mb-4">
                    <label class="form-label">Correo Electrónico</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-envelope text-muted"></i></span>
                        <input type="email" name="email" class="form-control border-start-0 ps-0" placeholder="nombre@ejemplo.com" required autofocus>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label">Contraseña</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
                        <input type="password" name="password" class="form-control border-start-0 ps-0" placeholder="••••••••" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
                    Iniciar Sesión <i class="bi bi-arrow-right ms-2"></i>
                </button>
            </form>

            <div class="text-center mt-4">
                <p class="mb-2"><a href="cliente_login.php" class="text-muted text-decoration-none small"><i class="bi bi-person-circle"></i> Acceso Clientes</a></p>
                <p class="mb-0"><a href="index.php" class="text-muted text-decoration-none small"><i class="bi bi-house-door"></i> Volver al Inicio</a></p>
            </div>
        </div>
    </div>
</body>
</html>
