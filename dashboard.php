<?php
session_start();
require_once 'funciones.php';
require_once 'conexion.php';

// Verificar si el usuario está logueado
requerirLogin();

$esAdmin = esAdministrador();
$esMesero = esMesero();
$esCajero = esCajero();
$esPersonal = esPersonal();
$rol = obtenerRolUsuario();

// Obtener estadísticas dinámicas
$estadisticas = array();

// Función helper para obtener conteos de forma segura
function obtenerConteo($conexion, $tabla, $campo_estado = null, $valor_estado = 'activo') {
    try {
        if ($campo_estado) {
            $query = "SELECT COUNT(*) as total FROM $tabla WHERE $campo_estado = ?";
            $stmt = $conexion->prepare($query);
            
            // Verificar si prepare() fue exitoso
            if ($stmt === false) {
                error_log("Error en prepare(): " . $conexion->error);
                return 0;
            }
            
            $stmt->bind_param("s", $valor_estado);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            if ($resultado) {
                $row = $resultado->fetch_assoc();
                $stmt->close();
                return intval($row['total']);
            }
            $stmt->close();
        } else {
            $query = "SELECT COUNT(*) as total FROM $tabla";
            $resultado = $conexion->query($query);
            if ($resultado) {
                $row = $resultado->fetch_assoc();
                return intval($row['total']);
            } else {
                error_log("Error en query(): " . $conexion->error);
            }
        }
    } catch (Exception $e) {
        error_log("Excepción en obtenerConteo(): " . $e->getMessage());
        return 0;
    }
    return 0;
}

// Obtener estadísticas
$estadisticas['productos'] = obtenerConteo($conexion, 'productos', 'estado', 'activo');
$estadisticas['categorias'] = obtenerConteo($conexion, 'categorias', 'estado', 'activo');
$estadisticas['clientes'] = obtenerConteo($conexion, 'clientes', 'estado', 'activo');
$estadisticas['mesas'] = obtenerConteo($conexion, 'mesas');
$estadisticas['mesas_libres'] = obtenerConteo($conexion, 'mesas', 'estado', 'libre');
$estadisticas['mesas_ocupadas'] = obtenerConteo($conexion, 'mesas', 'estado', 'ocupada');
$estadisticas['insumos'] = obtenerConteo($conexion, 'materia_prima', 'estado', 'activo');

// Ventas del día
try {
    $query_ventas_dia = "SELECT COUNT(*) as total, COALESCE(SUM(total), 0) as monto FROM ventas WHERE DATE(fecha_venta) = CURDATE()";
    $resultado = $conexion->query($query_ventas_dia);
    if ($resultado) {
        $row = $resultado->fetch_assoc();
        $estadisticas['ventas_hoy'] = intval($row['total']);
        $estadisticas['monto_hoy'] = floatval($row['monto']);
    } else {
        $estadisticas['ventas_hoy'] = 0;
        $estadisticas['monto_hoy'] = 0;
    }
} catch (Exception $e) {
    $estadisticas['ventas_hoy'] = 0;
    $estadisticas['monto_hoy'] = 0;
}

// Pedidos pendientes
try {
    $estadisticas['pedidos_pendientes'] = obtenerConteo($conexion, 'pedidos', 'estado', 'pendiente');
} catch (Exception $e) {
    $estadisticas['pedidos_pendientes'] = 0;
}

$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema de Gestión de Cafetería</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="has-sidebar">
    <!-- Sidebar -->
    <?php include 'views/components/sidebar.php'; ?>

    <!-- Mobile Menu Toggle -->
    <button class="menu-toggle" id="menuToggle">
        <i class="bi bi-list"></i>
    </button>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg sticky-top">
        <div class="container">
            <div class="ms-auto d-flex align-items-center">
                <span class="navbar-text text-white">
                    Bienvenido de nuevo, <strong><?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?></strong>
                    <span class="badge badge-<?php echo $esAdmin ? 'admin' : ($esMesero ? 'mesero' : 'cajero'); ?> ms-2">
                        <?php echo ucfirst($rol); ?>
                    </span>
                </span>
            </div>
        </div>
    </nav>

    <!-- Contenido Principal -->
    <div class="container mt-5">
        <!-- Banner de Bienvenida -->
        <div class="welcome-banner">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1>Bienvenido de nuevo</h1>
                    <p class="mb-0">Panel de control y gestión general</p>
                </div>
                <div class="col-md-4 text-md-end text-white-50">
                    <div class="fs-5"><i class="bi bi-calendar3"></i> <?php echo date('d/m/Y'); ?></div>
                    <div class="small"><i class="bi bi-clock"></i> <?php echo date('H:i'); ?></div>
                </div>
            </div>
        </div>

        <!-- Estadísticas Principales -->
        <div class="row g-4 mb-5">
            <?php if ($esAdmin): ?>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card primary">
                    <div class="stat-icon"><i class="bi bi-box-seam"></i></div>
                    <div class="stat-number" id="stat-productos"><?php echo $estadisticas['productos']; ?></div>
                    <div class="stat-label">Productos Activos</div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card info">
                    <div class="stat-icon"><i class="bi bi-people"></i></div>
                    <div class="stat-number" id="stat-clientes"><?php echo $estadisticas['clientes']; ?></div>
                    <div class="stat-label">Clientes</div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card success">
                    <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                    <div class="stat-number" id="stat-ventas"><?php echo $estadisticas['ventas_hoy']; ?></div>
                    <div class="stat-label">Ventas Hoy</div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card warning">
                    <div class="stat-icon"><i class="bi bi-table"></i></div>
                    <div class="stat-number" id="stat-mesas"><?php echo $estadisticas['mesas_ocupadas']; ?>/<?php echo $estadisticas['mesas']; ?></div>
                    <div class="stat-label">Mesas Ocupadas</div>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($esPersonal && !$esAdmin): ?>
            <div class="col-md-4 col-sm-6">
                <div class="stat-card warning">
                    <div class="stat-icon"><i class="bi bi-table"></i></div>
                    <div class="stat-number"><?php echo $estadisticas['mesas_ocupadas']; ?>/<?php echo $estadisticas['mesas']; ?></div>
                    <div class="stat-label">Mesas Ocupadas</div>
                </div>
            </div>
            <div class="col-md-4 col-sm-6">
                <div class="stat-card info">
                    <div class="stat-icon"><i class="bi bi-clipboard-check"></i></div>
                    <div class="stat-number"><?php echo $estadisticas['pedidos_pendientes']; ?></div>
                    <div class="stat-label">Pedidos Pendientes</div>
                </div>
            </div>
            <div class="col-md-4 col-sm-6">
                <div class="stat-card success">
                    <div class="stat-icon"><i class="bi bi-cash-stack"></i></div>
                    <div class="stat-number"><?php echo $estadisticas['ventas_hoy']; ?></div>
                    <div class="stat-label">Ventas Hoy</div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Accesos Rápidos -->
        <h4 class="mb-4 text-muted">Accesos Rápidos</h4>
        <div class="row g-4">
            
            <?php if ($esPersonal): ?>
            <div class="col-md-4 col-lg-3">
                <div class="quick-action-card">
                    <div class="quick-action-icon"><i class="bi bi-table"></i></div>
                    <h5>Mesas</h5>
                    <p>Gestionar estado de mesas</p>
                    <a href="mesas.php" class="btn btn-outline-primary">Ir a Mesas</a>
                </div>
            </div>
            <div class="col-md-4 col-lg-3">
                <div class="quick-action-card">
                    <div class="quick-action-icon"><i class="bi bi-cart-check"></i></div>
                    <h5>Punto de Venta</h5>
                    <p>Nueva venta rápida</p>
                    <a href="punto_venta.php" class="btn btn-primary">Ir a POS</a>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($esAdmin): ?>
            <div class="col-md-4 col-lg-3">
                <div class="quick-action-card">
                    <div class="quick-action-icon"><i class="bi bi-box-seam"></i></div>
                    <h5>Productos</h5>
                    <p>Inventario y precios</p>
                    <a href="productos.php" class="btn btn-outline-primary">Gestionar</a>
                </div>
            </div>
            <div class="col-md-4 col-lg-3">
                <div class="quick-action-card">
                    <div class="quick-action-icon"><i class="bi bi-tags"></i></div>
                    <h5>Categorías</h5>
                    <p>Organizar menú</p>
                    <a href="categorias.php" class="btn btn-outline-primary">Gestionar</a>
                </div>
            </div>
            <div class="col-md-4 col-lg-3">
                <div class="quick-action-card">
                    <div class="quick-action-icon"><i class="bi bi-basket"></i></div>
                    <h5>Insumos</h5>
                    <p>Control de stock</p>
                    <a href="insumos.php" class="btn btn-outline-primary">Gestionar</a>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($esAdmin || $esCajero): ?>
            <div class="col-md-4 col-lg-3">
                <div class="quick-action-card">
                    <div class="quick-action-icon"><i class="bi bi-people"></i></div>
                    <h5>Clientes</h5>
                    <p>Gestión de clientes</p>
                    <a href="clientes.php" class="btn btn-outline-primary">Ver Clientes</a>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($esAdmin): ?>
            <div class="col-md-4 col-lg-3">
                <div class="quick-action-card">
                    <div class="quick-action-icon"><i class="bi bi-receipt"></i></div>
                    <h5>Ventas</h5>
                    <p>Historial de transacciones</p>
                    <a href="ventas.php" class="btn btn-outline-primary">Ver Historial</a>
                </div>
            </div>
            <div class="col-md-4 col-lg-3">
                <div class="quick-action-card">
                    <div class="quick-action-icon"><i class="bi bi-graph-up"></i></div>
                    <h5>Reportes</h5>
                    <p>Análisis de rendimiento</p>
                    <a href="reportes.php" class="btn btn-outline-primary">Ver Reportes</a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Animación de números
        function animateValue(id, start, end, duration) {
            let startTimestamp = null;
            const step = (timestamp) => {
                if (!startTimestamp) startTimestamp = timestamp;
                const progress = Math.min((timestamp - startTimestamp) / duration, 1);
                const value = Math.floor(progress * (end - start) + start);
                const el = document.getElementById(id);
                if(el) el.textContent = value;
                if (progress < 1) {
                    window.requestAnimationFrame(step);
                }
            };
            window.requestAnimationFrame(step);
        }

        // Animar estadísticas al cargar
        window.addEventListener('load', function() {
            <?php if ($esAdmin): ?>
            animateValue('stat-productos', 0, <?php echo $estadisticas['productos']; ?>, 1000);
            animateValue('stat-clientes', 0, <?php echo $estadisticas['clientes']; ?>, 1000);
            animateValue('stat-ventas', 0, <?php echo $estadisticas['ventas_hoy']; ?>, 1000);
            <?php endif; ?>
        });
    </script>
</body>
</html>

