<?php
session_start();
require_once '../../conexion.php';
require_once '../../controllers/AuthController.php';
require_once '../../controllers/ReporteController.php';

$auth = new AuthController($conexion);
$auth->checkRole(['administrador', 'almacen', 'cajero']);

$reporte = new ReporteController($conexion);
$inventarioCritico = $reporte->getInventarioCritico();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Inventario - Espressarte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Reporte de Inventario</h2>
            <a href="dashboard.php" class="btn btn-secondary">Volver al Dashboard</a>
        </div>

        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h5 class="card-title">Valor Total Inventario</h5>
                        <?php $valor = $reporte->getValorInventario(); ?>
                        <h3>Bs. <?php echo number_format($valor['total'], 2); ?></h3>
                        <small>Prod: <?php echo number_format($valor['productos'], 2); ?> | Ins: <?php echo number_format($valor['insumos'], 2); ?></small>
                    </div>
                </div>
            </div>
        </div>

        <div class="alert alert-warning">
            <strong>Atención:</strong> Los siguientes productos tienen stock bajo (menos de 10 unidades).
        </div>

        <div class="card shadow mb-4">
            <div class="card-header">Productos Críticos</div>
            <div class="card-body">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Stock Actual</th>
                            <th>Precio Unitario</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $inventarioCritico->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['nombre']; ?></td>
                            <td class="text-danger fw-bold"><?php echo $row['stock']; ?></td>
                            <td>Bs. <?php echo number_format($row['precio'], 2); ?></td>
                            <td><span class="badge bg-danger">Crítico</span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card shadow">
            <div class="card-header">Historial de Movimientos Recientes</div>
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Insumo</th>
                            <th>Tipo</th>
                            <th>Cantidad</th>
                            <th>Motivo</th>
                            <th>Fecha</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $movimientos = $reporte->getMovimientosStock();
                        while($mov = $movimientos->fetch_assoc()): 
                        ?>
                        <tr>
                            <td><?php echo $mov['nombre']; ?></td>
                            <td>
                                <span class="badge bg-<?php echo $mov['tipo'] == 'entrada' ? 'success' : 'warning'; ?>">
                                    <?php echo strtoupper($mov['tipo']); ?>
                                </span>
                            </td>
                            <td><?php echo $mov['cantidad']; ?></td>
                            <td><?php echo $mov['motivo']; ?></td>
                            <td><?php echo $mov['fecha_movimiento']; ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
