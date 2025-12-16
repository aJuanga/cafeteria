<?php
session_start();
require_once 'funciones.php';
require_once 'conexion.php';

// Verificar si el cliente está logueado
requerirClienteLogin();

$cliente_id = $_SESSION['cliente_id'];
$cliente_nombre = obtenerNombreCliente();

// Obtener datos del cliente
$query = "SELECT nombre, email, telefono, ci, puntos FROM clientes WHERE id_cliente = ?";
$stmt = $conexion->prepare($query);
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows == 1) {
    $cliente = $resultado->fetch_assoc();
} else {
    header("Location: cliente_dashboard.php");
    exit();
}

$stmt->close();
$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - Sistema de Gestión de Cafetería</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="cliente_dashboard.php">Gestión de Cafetería</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="cliente_carta.php">Ver Carta</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cliente_puntos.php">Mis Puntos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cliente_historial.php">Historial</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="cliente_perfil.php">Mi Perfil</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <span class="navbar-text me-3">
                            <strong><?php echo htmlspecialchars($cliente_nombre); ?></strong>
                            <span class="badge badge-cliente ms-2">Cliente</span>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cerrar_sesion.php">Cerrar Sesión</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Contenido Principal -->
    <div class="container mt-5">
        <h2 class="text-gradient mb-4">Mi Perfil</h2>

        <?php if (isset($_GET['mensaje'])): ?>
            <div class="alert alert-<?php echo $_GET['tipo'] ?? 'success'; ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($_GET['mensaje']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Datos Personales</h5>
                    </div>
                    <div class="card-body">
                        <form action="app/controllers/processors/procesar_cliente_perfil.php" method="POST" id="formPerfil">
                            <div class="mb-3">
                                <label for="nombre" class="form-label">Nombre</label>
                                <input type="text" class="form-control" id="nombre" name="nombre" 
                                       value="<?php echo htmlspecialchars($cliente['nombre']); ?>"
                                       pattern="[A-Za-zÁÉÍÓÚáéíóúñÑ\s]+" 
                                       title="Solo se permiten letras" required>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($cliente['email']); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="telefono" class="form-label">Teléfono</label>
                                <input type="tel" class="form-control" id="telefono" name="telefono" 
                                       value="<?php echo htmlspecialchars($cliente['telefono']); ?>"
                                       pattern="[0-9]{8}" 
                                       title="Solo números (exactamente 8 dígitos)" 
                                       maxlength="8" 
                                       required>
                            </div>
                            <div class="mb-3">
                                <label for="ci" class="form-label">CI (Cédula de Identidad)</label>
                                <input type="text" class="form-control" id="ci" name="ci" 
                                       value="<?php echo htmlspecialchars($cliente['ci']); ?>"
                                       readonly>
                                <small class="form-text text-muted">El CI no se puede modificar</small>
                            </div>
                            <button type="submit" class="btn btn-primary">Actualizar Perfil</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Información de Cuenta</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Puntos Disponibles:</strong> <span class="badge bg-primary"><?php echo $cliente['puntos']; ?></span></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($cliente['email']); ?></p>
                        <p><strong>Teléfono:</strong> <?php echo htmlspecialchars($cliente['telefono']); ?></p>
                        <p><strong>CI:</strong> <?php echo htmlspecialchars($cliente['ci']); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('formPerfil').addEventListener('submit', function(e) {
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


