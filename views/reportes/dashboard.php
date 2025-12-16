
<?php
session_start();
require_once '../../conexion.php';
require_once '../../app/controllers/AuthController.php';
require_once '../../app/controllers/ReporteController.php';

$auth = new AuthController($conexion);
$auth->checkRole(['administrador', 'dueño']);

$reporte = new ReporteController($conexion);
$stats = $reporte->getDashboardStats();
$topProductos = $reporte->getTopProductos(5);
$ventasCategoria = $reporte->getVentasPorCategoria();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Ejecutivo - Espressarte</title>
    <link href="../../public/css/admin.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <div class="sidebar col-md-2 d-none d-md-block shadow">
            <div class="text-center mb-4">
                <h4 class="text-primary fw-bold"><i class="bi bi-cup-hot-fill me-2"></i>Espressarte</h4>
            </div>
            <a href="#" class="sidebar-link active"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
            <a href="ventas.php" class="sidebar-link"><i class="bi bi-cash-coin me-2"></i> Ventas</a>
            <a href="inventario.php" class="sidebar-link"><i class="bi bi-box-seam me-2"></i> Inventario</a>
            <a href="financiero.php" class="sidebar-link"><i class="bi bi-graph-up me-2"></i> Financiero</a>
            <a href="../../views/usuarios/index.php" class="sidebar-link"><i class="bi bi-people me-2"></i> Usuarios</a>
            <a href="../../views/clientes/index.php" class="sidebar-link"><i class="bi bi-person-badge me-2"></i> Clientes</a>
            <a href="../../cerrar_sesion.php" class="sidebar-link text-danger mt-5"><i class="bi bi-box-arrow-left me-2"></i> Salir</a>
        </div>

        <!-- Main Content -->
        <div class="col-md-10 p-4">
            <nav class="navbar navbar-dark rounded mb-4 d-md-none">
                <div class="container-fluid">
                    <span class="navbar-brand">Espressarte</span>
                    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mobileNav">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                    <div class="collapse navbar-collapse" id="mobileNav">
                        <ul class="navbar-nav">
                            <li class="nav-item"><a class="nav-link" href="ventas.php">Ventas</a></li>
                            <li class="nav-item"><a class="nav-link" href="inventario.php">Inventario</a></li>
                            <li class="nav-item"><a class="nav-link" href="../../cerrar_sesion.php">Salir</a></li>
                        </ul>
                    </div>
                </div>
            </nav>

            <h2 class="mb-4 text-coffee-dark">Dashboard Ejecutivo</h2>

            <!-- KPI Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <h5 class="card-title">Ventas Hoy</h5>
                            <h3>Bs. <?php echo number_format($stats['ventas_dia'], 2); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h5 class="card-title">Ventas Semana</h5>
                            <h3>Bs. <?php echo number_format($stats['ventas_semana'], 2); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <h5 class="card-title">Ventas Mes</h5>
                            <h3>Bs. <?php echo number_format($stats['ventas_mes'], 2); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-dark">
                        <div class="card-body">
                            <h5 class="card-title">Total Clientes</h5>
                            <h3><?php echo $stats['total_clientes']; ?></h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts -->
            <div class="row">
                <div class="col-md-6 mb-4">
                    <div class="card shadow">
                        <div class="card-header">Top 5 Productos Más Vendidos</div>
                        <div class="card-body">
                            <canvas id="topProductosChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mb-4">
                    <div class="card shadow">
                        <div class="card-header">Ventas por Categoría</div>
                        <div class="card-body">
                            <canvas id="categoriasChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Additional Charts -->
            <div class="row">
                <div class="col-md-6 mb-4">
                    <div class="card shadow">
                        <div class="card-header">Productos Menos Vendidos</div>
                        <div class="card-body">
                            <canvas id="leastSoldChart"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mb-4">
                    <div class="card shadow">
                        <div class="card-header">Horas Pico de Ventas</div>
                        <div class="card-body">
                            <canvas id="peakHoursChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../../public/js/charts.js"></script>
    <script>
        // Prepare data for external JS
        const topProductsData = {
            labels: [<?php while($p = $topProductos->fetch_assoc()) { echo "'" . $p['nombre'] . "',"; $data[] = $p['total_vendido']; } ?>],
            data: [<?php echo implode(',', $data ?? []); ?>]
        };

        const categoryData = {
            labels: [<?php 
                $catLabels = []; $catValues = [];
                while($c = $ventasCategoria->fetch_assoc()) { $catLabels[] = "'" . $c['nombre'] . "'"; $catValues[] = $c['total']; } 
                echo implode(',', $catLabels);
            ?>],
            data: [<?php echo implode(',', $catValues); ?>]
        };

        <?php 
        $leastSold = $reporte->getProductosMenosVendidos();
        $lsLabels = []; $lsData = [];
        while($ls = $leastSold->fetch_assoc()) { $lsLabels[] = "'" . $ls['nombre'] . "'"; $lsData[] = $ls['total_vendido']; }
        ?>
        const leastSoldData = {
            labels: [<?php echo implode(',', $lsLabels); ?>],
            data: [<?php echo implode(',', $lsData); ?>]
        };

        <?php 
        $peakHours = $reporte->getHorasPico();
        $phLabels = []; $phData = [];
        while($ph = $peakHours->fetch_assoc()) { $phLabels[] = "'" . $ph['hora'] . ":00'"; $phData[] = $ph['transacciones']; }
        ?>
        const peakHoursData = {
            labels: [<?php echo implode(',', $phLabels); ?>],
            data: [<?php echo implode(',', $phData); ?>]
        };

        // Initialize charts
        document.addEventListener('DOMContentLoaded', function() {
            initDashboardCharts(topProductsData, categoryData, leastSoldData, peakHoursData);
        });
    </script>
</body>
</html>
