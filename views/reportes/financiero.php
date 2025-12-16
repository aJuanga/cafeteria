<?php
session_start();
require_once '../../conexion.php';
require_once '../../controllers/AuthController.php';
require_once '../../controllers/ReporteController.php';

$auth = new AuthController($conexion);
$auth->checkRole(['administrador', 'dueño']);

$reporte = new ReporteController($conexion);

$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');

$finanzas = $reporte->getFinanzas($fecha_inicio, $fecha_fin);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte Financiero - Espressarte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Reporte Financiero</h2>
            <a href="dashboard.php" class="btn btn-secondary">Volver al Dashboard</a>
        </div>

        <div class="card mb-4">
            <div class="card-body">
                <form class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Fecha Inicio</label>
                        <input type="date" name="fecha_inicio" class="form-control" value="<?php echo $fecha_inicio; ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Fecha Fin</label>
                        <input type="date" name="fecha_fin" class="form-control" value="<?php echo $fecha_fin; ?>">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary">Actualizar</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="row">
            <div class="col-md-4">
                <div class="card bg-success text-white mb-3">
                    <div class="card-body">
                        <h5 class="card-title">Ingresos Totales</h5>
                        <h2>Bs. <?php echo number_format($finanzas['ingresos'] ?? 0, 2); ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-primary text-white mb-3">
                    <div class="card-body">
                        <h5 class="card-title">Ticket Promedio</h5>
                        <h2>Bs. <?php echo number_format($finanzas['ticket_promedio'] ?? 0, 2); ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-secondary text-white mb-3">
                    <div class="card-body">
                        <h5 class="card-title">Total Transacciones</h5>
                        <h2><?php echo $finanzas['num_ventas'] ?? 0; ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow mt-4">
            <div class="card-header">Métodos de Pago</div>
            <div class="card-body">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Método</th>
                            <th>Cantidad Transacciones</th>
                            <th>Total Recaudado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $metodos = $reporte->getMetodosPago($fecha_inicio, $fecha_fin);
                        while($m = $metodos->fetch_assoc()):
                        ?>
                        <tr>
                            <td><?php echo ucfirst($m['metodo_pago']); ?></td>
                            <td><?php echo $m['cantidad']; ?></td>
                            <td>Bs. <?php echo number_format($m['total'], 2); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
