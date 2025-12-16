<?php
session_start();
require_once '../../conexion.php';
require_once '../../controllers/AuthController.php';
require_once '../../controllers/ClienteController.php';

$auth = new AuthController($conexion);
$auth->checkRole(['administrador', 'cajero']);

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$clienteController = new ClienteController($conexion);
$cliente = $clienteController->getById($_GET['id']);

// Calcular descuento actual
$descuento = $clienteController->getDiscountByLevel($cliente['id_cliente']) * 100;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Perfil Cliente - Espressarte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Perfil de Cliente</h2>
            <a href="index.php" class="btn btn-secondary">Volver</a>
        </div>

        <div class="row">
            <div class="col-md-4">
                <div class="card shadow mb-4">
                    <div class="card-body text-center">
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 100px; height: 100px; font-size: 2rem;">
                            <?php echo strtoupper(substr($cliente['nombre'], 0, 1)); ?>
                        </div>
                        <h4><?php echo $cliente['nombre']; ?></h4>
                        <p class="text-muted"><?php echo $cliente['email']; ?></p>
                        
                        <hr>
                        
                        <div class="d-flex justify-content-between mb-2">
                            <span>Nivel:</span>
                            <span class="badge bg-warning text-dark"><?php echo strtoupper($cliente['nivel']); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Puntos:</span>
                            <span class="fw-bold"><?php echo $cliente['puntos']; ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Descuento Nivel:</span>
                            <span class="text-success"><?php echo $descuento; ?>%</span>
                        </div>
                        
                        <?php if($cliente['fecha_nacimiento']): ?>
                        <div class="alert alert-info mt-3">
                            <small>Cumpleaños: <?php echo date('d/m', strtotime($cliente['fecha_nacimiento'])); ?></small>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header">Historial de Transacciones</div>
                    <div class="card-body">
                        <p class="text-muted text-center">Aquí se mostrará el historial de compras y puntos ganados.</p>
                        <!-- TODO: Implementar tabla de historial real uniendo con tabla ventas -->
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Tipo</th>
                                    <th>Detalle</th>
                                    <th>Puntos</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $historial = $clienteController->getHistory($cliente['id_cliente']);
                                if ($historial->num_rows > 0):
                                    while($row = $historial->fetch_assoc()): 
                                ?>
                                <tr>
                                    <td><?php echo date('d/m/Y H:i', strtotime($row['fecha_transaccion'])); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $row['tipo'] == 'ganado' ? 'success' : 'danger'; ?>">
                                            <?php echo strtoupper($row['tipo']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $row['descripcion']; ?></td>
                                    <td class="fw-bold <?php echo $row['tipo'] == 'ganado' ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo $row['tipo'] == 'ganado' ? '+' : '-'; ?><?php echo $row['puntos']; ?>
                                    </td>
                                </tr>
                                <?php 
                                    endwhile; 
                                else:
                                ?>
                                <tr>
                                    <td colspan="4" class="text-center">No hay movimientos registrados.</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
