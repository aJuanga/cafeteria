<?php
session_start();
require_once 'funciones.php';

// Verificar si el cliente está logueado
requerirClienteLogin();

$cliente_nombre = obtenerNombreCliente();
$cliente_puntos = obtenerPuntosCliente();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Cliente - Espressarte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg sticky-top">
        <div class="container">
            <a class="navbar-brand" href="cliente_dashboard.php">
                <i class="bi bi-cup-hot-fill me-2"></i>Espressarte
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="menu.php">Menú</a>
                    </li>
                </ul>
                <ul class="navbar-nav align-items-center">
                    <li class="nav-item me-3">
                        <span class="navbar-text">
                            Hola, <strong><?php echo htmlspecialchars($cliente_nombre); ?></strong>
                        </span>
                        <span class="badge bg-warning text-dark ms-2">
                            <i class="bi bi-star-fill"></i> <?php echo $cliente_puntos; ?> pts
                        </span>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow">
                            <li><a class="dropdown-item" href="cliente_perfil.php"><i class="bi bi-person me-2"></i> Mi Perfil</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="cerrar_sesion.php"><i class="bi bi-box-arrow-right me-2"></i> Salir</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Contenido Principal -->
    <div class="container mt-5">
        <!-- Banner de Bienvenida -->
        <div class="welcome-banner mb-5">
            <div class="row align-items-center">
                <div class="col-12">
                    <h1>¡Hola, <?php echo htmlspecialchars($cliente_nombre); ?>!</h1>
                    <p class="mb-0">Bienvenido a Espressarte</p>
                </div>
            </div>
        </div>

        <!-- Accesos Rápidos -->
        <div class="row g-4">
            <div class="col-md-6">
                <div class="card h-100 border-0 shadow-sm hover-card">
                    <div class="card-body p-4 text-center">
                        <div class="mb-3">
                            <i class="bi bi-book text-primary display-4"></i>
                        </div>
                        <h3 class="h4 mb-3">Ver Menú</h3>
                        <p class="text-muted mb-4">Explora nuestra selección de cafés, postres y especialidades.</p>
                        <a href="menu.php" class="btn btn-outline-primary w-100">Ver Carta</a>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card h-100 border-0 shadow-sm hover-card">
                    <div class="card-body p-4 text-center">
                        <div class="mb-3">
                            <i class="bi bi-person-gear text-info display-4"></i>
                        </div>
                        <h3 class="h4 mb-3">Mi Perfil</h3>
                        <p class="text-muted mb-4">Actualiza tus datos personales y preferencias.</p>
                        <a href="cliente_perfil.php" class="btn btn-outline-info w-100">Gestionar Perfil</a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Info de Puntos (Discreto) -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="alert alert-light border d-flex align-items-center" role="alert">
                    <i class="bi bi-star-fill text-warning me-2"></i>
                    <small class="text-muted mb-0">Por cada compra acumulas puntos. Tienes <strong><?php echo $cliente_puntos; ?> puntos</strong> acumulados.</small>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
