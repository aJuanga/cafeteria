<?php
// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Incluir funciones
require_once __DIR__ . '/../../app/helpers/functions.php';

// Determinar si está logueado y qué tipo de usuario es
$logueado = estaLogueado() || clienteLogueado();
$esClienteActual = clienteLogueado();
$esPersonalActual = estaLogueado() && esPersonal();

// Obtener datos según el tipo de usuario
if ($esClienteActual) {
    $nombreUsuario = obtenerNombreCliente();
    $puntosCliente = obtenerPuntosCliente();
} elseif ($esPersonalActual) {
    $nombreUsuario = obtenerNombreUsuario();
    $rolUsuario = obtenerRolUsuario();
}

// Determinar página actual para marcar como activa
$paginaActual = basename($_SERVER['PHP_SELF']);
?>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-custom fixed-top">
    <div class="container">
        <a class="navbar-brand" href="index.php"><i class="bi bi-cup-hot-fill me-2"></i>Espressarte</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item">
                    <a class="nav-link <?php echo $paginaActual == 'index.php' ? 'active' : ''; ?>" href="index.php#inicio">Inicio</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="index.php#nosotros">Nosotros</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $paginaActual == 'menu.php' ? 'active' : ''; ?>" href="menu.php">Menú</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="index.php#contacto">Contacto</a>
                </li>

                <?php if (!$logueado): ?>
                    <!-- Usuario NO logueado -->
                    <li class="nav-item ms-lg-2">
                        <a href="cliente_registro.php" class="nav-link">
                            <i class="bi bi-person-plus"></i> Registrarse
                        </a>
                    </li>
                    <li class="nav-item ms-lg-1">
                        <a href="login_unificado.php" class="nav-link btn-login">
                            <i class="bi bi-box-arrow-in-right"></i> Iniciar Sesión
                        </a>
                    </li>
                <?php elseif ($esClienteActual): ?>
                    <!-- Cliente logueado -->
                    <li class="nav-item ms-lg-2">
                        <span class="nav-link text-light">
                            <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($nombreUsuario); ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <span class="badge bg-warning text-dark">
                            <i class="bi bi-star-fill"></i> <?php echo $puntosCliente; ?> pts
                        </span>
                    </li>
                    <li class="nav-item dropdown ms-lg-2">
                        <a class="nav-link dropdown-toggle btn-login" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-gear"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="cliente_dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                            <li><a class="dropdown-item" href="cliente_perfil.php"><i class="bi bi-person me-2"></i>Mi Perfil</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="cerrar_sesion.php"><i class="bi bi-box-arrow-right me-2"></i>Cerrar Sesión</a></li>
                        </ul>
                    </li>
                <?php elseif ($esPersonalActual): ?>
                    <!-- Personal (Admin/Cajero/Mesero) logueado -->
                    <li class="nav-item ms-lg-2">
                        <span class="nav-link text-light">
                            <i class="bi bi-person-badge"></i> <?php echo htmlspecialchars($nombreUsuario); ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <span class="badge <?php echo esAdministrador() ? 'bg-danger' : (esCajero() ? 'bg-info' : 'bg-success'); ?>">
                            <?php echo ucfirst($rolUsuario); ?>
                        </span>
                    </li>
                    <li class="nav-item ms-lg-2">
                        <a href="dashboard.php" class="nav-link btn-login">
                            <i class="bi bi-speedometer2"></i> Panel Admin
                        </a>
                    </li>
                    <li class="nav-item ms-lg-1">
                        <a href="cerrar_sesion.php" class="nav-link text-warning">
                            <i class="bi bi-box-arrow-right"></i> Salir
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
