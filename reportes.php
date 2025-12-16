<?php
session_start();
require_once 'funciones.php';
require_once 'conexion.php';

// Verificar si el usuario está logueado y es administrador
requerirLogin();

if (!esAdministrador()) {
    header('Location: dashboard.php?error=sin_permisos');
    exit();
}

// Obtener rango de fechas (por defecto últimos 30 días)
$fecha_inicio = isset($_GET['fecha_inicio']) ? $_GET['fecha_inicio'] : date('Y-m-d', strtotime('-30 days'));
$fecha_fin = isset($_GET['fecha_fin']) ? $_GET['fecha_fin'] : date('Y-m-d');

// Estadísticas generales
$stats = array();

// Total de ventas en el período
$query_ventas = "SELECT COUNT(*) as total_ventas, COALESCE(SUM(total), 0) as monto_total 
                 FROM ventas 
                 WHERE DATE(fecha_venta) BETWEEN ? AND ?";
$stmt = $conexion->prepare($query_ventas);
$stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
$stmt->execute();
$result = $stmt->get_result();
$stats['ventas'] = $result->fetch_assoc();
$stmt->close();

// Productos más vendidos
$query_productos = "SELECT p.nombre, SUM(dp.cantidad) as total_vendido,
                    SUM(dp.subtotal) as ingresos
                    FROM detalle_pedido dp
                    INNER JOIN productos p ON dp.id_producto = p.id_producto
                    INNER JOIN pedidos ped ON dp.id_pedido = ped.id_pedido
                    WHERE DATE(ped.fecha_pedido) BETWEEN ? AND ? AND ped.estado = 'entregado'
                    GROUP BY dp.id_producto, p.nombre
                    ORDER BY total_vendido DESC
                    LIMIT 10";
$stmt = $conexion->prepare($query_productos);
$stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
$stmt->execute();
$result = $stmt->get_result();
$productos_top = array();
while ($row = $result->fetch_assoc()) {
    $productos_top[] = $row;
}
$stmt->close();

// Ventas por día
$query_diarias = "SELECT DATE(fecha_venta) as fecha, COUNT(*) as cantidad, SUM(total) as monto
                  FROM ventas
                  WHERE DATE(fecha_venta) BETWEEN ? AND ?
                  GROUP BY DATE(fecha_venta)
                  ORDER BY fecha ASC";
$stmt = $conexion->prepare($query_diarias);
$stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
$stmt->execute();
$result = $stmt->get_result();
$ventas_diarias = array();
while ($row = $result->fetch_assoc()) {
    $ventas_diarias[] = $row;
}
$stmt->close();

// Productos con stock
$query_stock = "SELECT nombre, stock, precio FROM productos WHERE estado = 'activo' ORDER BY stock ASC LIMIT 20";
$result_stock = $conexion->query($query_stock);
$productos_stock = [];
while ($row = $result_stock->fetch_assoc()) {
    $productos_stock[] = $row;
}

$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - Espressarte</title>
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

    <!-- Main Content -->
    <div class="container-fluid mt-4">
        <div class="row mb-4">
            <div class="col-12">
                <h2 class="text-white mb-3">
                    <i class="bi bi-graph-up"></i> Reportes
                </h2>
                
                <!-- Filtro de Fechas -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label">Fecha Inicio</label>
                                <input type="date" class="form-control" name="fecha_inicio" 
                                       value="<?php echo $fecha_inicio; ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Fecha Fin</label>
                                <input type="date" class="form-control" name="fecha_fin" 
                                       value="<?php echo $fecha_fin; ?>" required>
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-search"></i> Generar Reporte
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Estadísticas Rápidas -->
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <h3>Bs. <?php echo number_format($stats['ventas']['monto_total'], 2); ?></h3>
                                <p class="mb-0">Ingresos Totales</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card bg-info text-white">
                            <div class="card-body">
                                <h3><?php echo $stats['ventas']['total_ventas']; ?></h3>
                                <p class="mb-0">Total de Ventas</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Reportes Simples -->
                <div class="row g-4">
                    <!-- Reporte 1: Ventas Diarias -->
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bi bi-calendar-day"></i> Ventas Diarias</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Fecha</th>
                                                <th>Cantidad de Ventas</th>
                                                <th>Monto Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (count($ventas_diarias) > 0): ?>
                                                <?php foreach ($ventas_diarias as $venta): ?>
                                                    <tr>
                                                        <td><?php echo date('d/m/Y', strtotime($venta['fecha'])); ?></td>
                                                        <td><?php echo $venta['cantidad']; ?></td>
                                                        <td><strong>Bs. <?php echo number_format($venta['monto'], 2); ?></strong></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="3" class="text-center">No hay datos en este rango</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Reporte 2: Productos Más Vendidos -->
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="bi bi-trophy"></i> Top 10 Productos Más Vendidos</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Producto</th>
                                                <th>Cantidad Vendida</th>
                                                <th>Ingresos</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (count($productos_top) > 0): ?>
                                                <?php $pos = 1; foreach ($productos_top as $prod): ?>
                                                    <tr>
                                                        <td><?php echo $pos++; ?></td>
                                                        <td><?php echo htmlspecialchars($prod['nombre']); ?></td>
                                                        <td><?php echo $prod['total_vendido']; ?></td>
                                                        <td><strong>Bs. <?php echo number_format($prod['ingresos'], 2); ?></strong></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="4" class="text-center">No hay datos en este rango</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Reporte 3: Inventario Actual -->
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-warning text-dark">
                                <h5 class="mb-0"><i class="bi bi-box-seam"></i> Control de Inventario</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Producto</th>
                                                <th>Stock Actual</th>
                                                <th>Precio</th>
                                                <th>Estado</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($productos_stock as $prod): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($prod['nombre']); ?></td>
                                                    <td><?php echo $prod['stock']; ?></td>
                                                    <td>Bs. <?php echo number_format($prod['precio'], 2); ?></td>
                                                    <td>
                                                        <?php if ($prod['stock'] < 10): ?>
                                                            <span class="badge bg-danger">Stock Bajo</span>
                                                        <?php elseif ($prod['stock'] < 20): ?>
                                                            <span class="badge bg-warning text-dark">Stock Medio</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-success">Stock OK</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
