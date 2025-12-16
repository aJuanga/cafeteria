<?php
// Sidebar Component - Sistema de Gestión de Cafetería
// Requiere que las variables de sesión y funciones estén cargadas

// Obtener página actual para marcar como activa
$paginaActual = basename($_SERVER['PHP_SELF']);

// Obtener roles del usuario
$esAdmin = esAdministrador();
$esMesero = esMesero();
$esCajero = esCajero();
$esCocinero = esCocinero();
$esPersonal = esPersonal();
?>

<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-brand">
            <i class="bi bi-cup-hot-fill"></i>
            <span class="sidebar-brand-text">Espressarte</span>
        </div>
        <button class="sidebar-toggle" id="sidebarToggle">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <div class="sidebar-menu">
        <ul class="nav flex-column">
            <!-- Dashboard - Todos los roles -->
            <li class="nav-item">
                <a class="nav-link <?php echo ($paginaActual == 'dashboard.php') ? 'active' : ''; ?>" href="dashboard.php">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <!-- Página Principal -->
            <li class="nav-item">
                <a class="nav-link <?php echo ($paginaActual == 'index.php') ? 'active' : ''; ?>" href="index.php">
                    <i class="bi bi-house-door"></i>
                    <span>Página Principal</span>
                </a>
            </li>

            <?php if ($esPersonal): ?>
            <!-- Sección de Operaciones -->
            <li class="nav-section">
                <span class="nav-section-title">Operaciones</span>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo ($paginaActual == 'mesas.php') ? 'active' : ''; ?>" href="mesas.php">
                    <i class="bi bi-table"></i>
                    <span>Mesas</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo ($paginaActual == 'punto_venta.php') ? 'active' : ''; ?>" href="punto_venta.php">
                    <i class="bi bi-cart-check"></i>
                    <span>Punto de Venta</span>
                </a>
            </li>
            <?php endif; ?>

            <?php if ($esCocinero || $esAdmin): ?>
            <li class="nav-item">
                <a class="nav-link <?php echo ($paginaActual == 'cocina.php') ? 'active' : ''; ?>" href="cocina.php">
                    <i class="bi bi-fire"></i>
                    <span>Cocina</span>
                </a>
            </li>
            <?php endif; ?>

            <?php if ($esAdmin): ?>
            <!-- Sección de Inventario -->
            <li class="nav-section">
                <span class="nav-section-title">Inventario</span>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo ($paginaActual == 'productos.php') ? 'active' : ''; ?>" href="productos.php">
                    <i class="bi bi-box-seam"></i>
                    <span>Productos</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo ($paginaActual == 'categorias.php') ? 'active' : ''; ?>" href="categorias.php">
                    <i class="bi bi-tags"></i>
                    <span>Categorías</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo ($paginaActual == 'insumos.php') ? 'active' : ''; ?>" href="insumos.php">
                    <i class="bi bi-basket"></i>
                    <span>Insumos</span>
                </a>
            </li>
            <?php endif; ?>

            <?php if ($esAdmin || $esCajero): ?>
            <!-- Sección de Clientes -->
            <li class="nav-section">
                <span class="nav-section-title">Clientes</span>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo ($paginaActual == 'clientes.php') ? 'active' : ''; ?>" href="clientes.php">
                    <i class="bi bi-people"></i>
                    <span>Gestión de Clientes</span>
                </a>
            </li>
            <?php endif; ?>

            <?php if ($esAdmin): ?>
            <!-- Sección de Reportes -->
            <li class="nav-section">
                <span class="nav-section-title">Reportes</span>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo ($paginaActual == 'ventas.php') ? 'active' : ''; ?>" href="ventas.php">
                    <i class="bi bi-receipt"></i>
                    <span>Ventas</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo ($paginaActual == 'reportes.php') ? 'active' : ''; ?>" href="reportes.php">
                    <i class="bi bi-graph-up"></i>
                    <span>Reportes</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </div>

    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar">
                <i class="bi bi-person-circle"></i>
            </div>
            <div class="user-details">
                <div class="user-name"><?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?></div>
                <div class="user-role">
                    <span class="badge badge-<?php echo $esAdmin ? 'admin' : ($esMesero ? 'mesero' : 'cajero'); ?>">
                        <?php echo ucfirst(obtenerRolUsuario()); ?>
                    </span>
                </div>
            </div>
        </div>
        <a href="cerrar_sesion.php" class="btn btn-logout">
            <i class="bi bi-box-arrow-right"></i>
            <span>Cerrar Sesión</span>
        </a>
    </div>
</div>

<!-- Overlay para móvil -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<script>
// Toggle sidebar en móvil
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const menuToggle = document.getElementById('menuToggle');

    function toggleSidebar() {
        sidebar.classList.toggle('active');
        sidebarOverlay.classList.toggle('active');
        document.body.classList.toggle('sidebar-open');
    }

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', toggleSidebar);
    }

    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', toggleSidebar);
    }

    if (menuToggle) {
        menuToggle.addEventListener('click', toggleSidebar);
    }
});
</script>
