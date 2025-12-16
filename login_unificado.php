<?php
session_start();

// Si ya está logueado como cliente, redirigir a su dashboard
if (isset($_SESSION['cliente_id'])) {
    header("Location: cliente_dashboard.php");
    exit();
}

// Si ya está logueado como usuario, redirigir a su dashboard
if (isset($_SESSION['usuario_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Espressarte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-title">
                <h2><i class="bi bi-cup-hot-fill text-primary"></i> Espressarte</h2>
                <p>Iniciar Sesión</p>
            </div>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-danger fade show" role="alert">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    <?php
                    if ($_GET['error'] == 'credenciales') {
                        echo "Email o contraseña incorrectos";
                    } elseif ($_GET['error'] == 'inactivo') {
                        echo "Su cuenta está inactiva. Contacte al administrador";
                    } elseif ($_GET['error'] == 'sesion_requerida') {
                        echo "Debe iniciar sesión para acceder";
                    } else {
                        echo "Error al iniciar sesión";
                    }
                    ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['registro']) && $_GET['registro'] == 'exitoso'): ?>
                <div class="alert alert-success fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i> Registro exitoso. Por favor, inicie sesión.
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['logout']) && $_GET['logout'] == 'success'): ?>
                <div class="alert alert-info fade show" role="alert">
                    <i class="bi bi-info-circle me-2"></i> Sesión cerrada correctamente.
                </div>
            <?php endif; ?>

            <form action="app/controllers/processors/procesar_login_unificado.php" method="POST">
                <div class="mb-4">
                    <label class="form-label">Correo Electrónico</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-envelope text-muted"></i></span>
                        <input type="email" class="form-control border-start-0 ps-0" id="email" name="email" placeholder="tu@email.com" required autofocus>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label">Contraseña</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
                        <input type="password" class="form-control border-start-0 ps-0" id="password" name="password" placeholder="••••••••" required>
                        <button type="button" class="btn btn-light border border-start-0" id="togglePassword">
                            <i class="bi bi-eye text-muted" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
                    Iniciar Sesión <i class="bi bi-arrow-right ms-2"></i>
                </button>
            </form>

            <div class="text-center mt-4">
                <p class="mb-2 text-muted">¿No tienes una cuenta? <a href="cliente_registro.php" class="text-primary fw-bold text-decoration-none">Regístrate aquí</a></p>
                <hr class="my-3">
                <p class="mb-0"><a href="index.php" class="text-muted text-decoration-none small"><i class="bi bi-house-door"></i> Volver al Inicio</a></p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function(e) {
            e.preventDefault();
            const passwordInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eyeIcon');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                eyeIcon.classList.remove('bi-eye');
                eyeIcon.classList.add('bi-eye-slash');
            } else {
                passwordInput.type = 'password';
                eyeIcon.classList.remove('bi-eye-slash');
                eyeIcon.classList.add('bi-eye');
            }
        });
    </script>
</body>
</html>
