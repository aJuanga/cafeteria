<?php
session_start();

// Si ya está logueado, redirigir al dashboard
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
    <title>Registro - Sistema de Gestión de Cafetería</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-md-6">
                <div class="card shadow register-card">
                    <div class="card-body">
                        <h2 class="register-title">Registro de Personal</h2>
                        <p class="text-muted text-center">Sistema de Gestión de Cafetería</p>
                        
                        <?php if (isset($_GET['error'])): ?>
                            <div class="alert alert-danger" role="alert">
                                <?php 
                                if ($_GET['error'] == 'email_existe') {
                                    echo "El email ya está registrado. Por favor, use otro email.";
                                } elseif ($_GET['error'] == 'nombre_invalido') {
                                    echo "El nombre solo debe contener letras.";
                                } elseif ($_GET['error'] == 'telefono_invalido') {
                                    echo "El teléfono solo debe contener números (exactamente 8 dígitos).";
                                } elseif ($_GET['error'] == 'campos_vacios') {
                                    echo "Por favor, complete todos los campos.";
                                } else {
                                    echo "Error al registrar usuario.";
                                }
                                ?>
                            </div>
                        <?php endif; ?>

                        <form action="app/controllers/processors/procesar_registro.php" method="POST" id="formRegistro">
                            <div class="mb-3">
                                <label for="nombre" class="form-label">Nombre</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" 
                                       pattern="[A-Za-zÁÉÍÓÚáéíóúñÑ\s]+" 
                                       title="Solo se permiten letras" required>
                                <small class="form-text text-muted">Solo letras</small>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                            <div class="mb-3">
                                <label for="telefono" class="form-label">Teléfono</label>
                                <input type="tel" class="form-control" id="telefono" name="telefono" 
                                       pattern="[0-9]{8}" 
                                       title="Solo números (exactamente 8 dígitos)" 
                                       maxlength="8" 
                                       required>
                                <small class="form-text text-muted">Solo números (exactamente 8 dígitos)</small>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Contraseña</label>
                                <div class="position-relative">
                                    <input type="password" class="form-control" id="password" name="password" required style="padding-right: 45px;">
                                    <button type="button" class="btn btn-link position-absolute end-0 top-50 translate-middle-y pe-3" id="togglePassword" style="border: none; background: none; z-index: 10; cursor: pointer; color: #6c757d; text-decoration: none;">
                                        <i class="bi bi-eye" id="eyeIcon" style="font-size: 1.2rem;"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirmar Contraseña</label>
                                <div class="position-relative">
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required style="padding-right: 45px;">
                                    <button type="button" class="btn btn-link position-absolute end-0 top-50 translate-middle-y pe-3" id="toggleConfirmPassword" style="border: none; background: none; z-index: 10; cursor: pointer; color: #6c757d; text-decoration: none;">
                                        <i class="bi bi-eye" id="eyeIconConfirm" style="font-size: 1.2rem;"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="rol" class="form-label">Rol</label>
                                <select class="form-control" id="rol" name="rol" required>
                                    <option value="mesero" selected>Mesero</option>
                                    <option value="cajero">Cajero</option>
                                    <option value="administrador">Administrador</option>
                                </select>
                                <small class="form-text text-muted">Selecciona el rol del personal</small>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Registrarse</button>
                        </form>
                        
                        <div class="text-center mt-3">
                            <p class="mb-2">¿Ya tienes una cuenta? <a href="index.php">Inicia sesión aquí</a></p>
                            <p class="mb-0">¿Eres cliente? <a href="cliente_registro.php">Regístrate como cliente</a></p>
                        </div>
                    </div>
                </div>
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
        
        document.getElementById('toggleConfirmPassword').addEventListener('click', function(e) {
            e.preventDefault();
            const confirmPasswordInput = document.getElementById('confirm_password');
            const eyeIconConfirm = document.getElementById('eyeIconConfirm');
            
            if (confirmPasswordInput.type === 'password') {
                confirmPasswordInput.type = 'text';
                eyeIconConfirm.classList.remove('bi-eye');
                eyeIconConfirm.classList.add('bi-eye-slash');
            } else {
                confirmPasswordInput.type = 'password';
                eyeIconConfirm.classList.remove('bi-eye-slash');
                eyeIconConfirm.classList.add('bi-eye');
            }
        });
        
        // Validación del formulario
        document.getElementById('formRegistro').addEventListener('submit', function(e) {
            var password = document.getElementById('password').value;
            var confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Las contraseñas no coinciden');
                return false;
            }
            
            // Validar nombre (solo letras)
            var nombre = document.getElementById('nombre').value;
            var nombreRegex = /^[A-Za-zÁÉÍÓÚáéíóúñÑ\s]+$/;
            if (!nombreRegex.test(nombre)) {
                e.preventDefault();
                alert('El nombre solo debe contener letras');
                return false;
            }
            
            // Validar teléfono (solo números, exactamente 8 dígitos)
            var telefono = document.getElementById('telefono').value;
            var telefonoRegex = /^[0-9]{8}$/;
            if (!telefonoRegex.test(telefono)) {
                e.preventDefault();
                alert('El teléfono solo debe contener números (exactamente 8 dígitos)');
                return false;
            }
        });
    </script>
</body>
</html>

