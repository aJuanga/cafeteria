<?php
session_start();
require_once '../../conexion.php';
require_once '../../controllers/AuthController.php';

$auth = new AuthController($conexion);
$auth->checkRole(['administrador', 'cocinero']);

// Fetch pending orders
$sql = "SELECT p.id_pedido, p.fecha_pedido, m.numero_mesa, u.nombre as mesero 
        FROM pedidos p 
        JOIN mesas m ON p.id_mesa = m.id_mesa 
        JOIN usuarios u ON p.id_usuario = u.id_usuario 
        WHERE p.estado IN ('pendiente', 'en_preparacion') 
        ORDER BY p.fecha_pedido ASC";
$pedidos = $conexion->query($sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cocina - Espressarte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../public/css/cocina.css" rel="stylesheet">
    <meta http-equiv="refresh" content="30"> <!-- Auto refresh every 30s -->
</head>
<body>
    <div class="kitchen-board">
        <?php 
        if ($pedidos->num_rows > 0):
            while($p = $pedidos->fetch_assoc()): 
                // Calculate time elapsed
                $start = new DateTime($p['fecha_pedido']);
                $now = new DateTime();
                $interval = $start->diff($now);
                $minutes = ($interval->days * 24 * 60) + ($interval->h * 60) + $interval->i;
                
                $priorityClass = $minutes > 20 ? 'priority-high' : ($minutes > 10 ? 'priority-medium' : '');
        ?>
        <div class="order-card <?php echo $priorityClass; ?>">
            <div class="order-header">
                <div>Mesa #<?php echo $p['numero_mesa']; ?></div>
                <div class="timer-badge"><?php echo $minutes; ?> min</div>
            </div>
            <div class="order-items">
                <?php
                $id_pedido = $p['id_pedido'];
                $sqlDet = "SELECT dp.cantidad, pr.nombre 
                           FROM detalle_pedido dp 
                           JOIN productos pr ON dp.id_producto = pr.id_producto 
                           WHERE dp.id_pedido = $id_pedido";
                $detalles = $conexion->query($sqlDet);
                while($d = $detalles->fetch_assoc()):
                ?>
                <div class="order-item">
                    <span><?php echo $d['nombre']; ?></span>
                    <span class="fw-bold">x<?php echo $d['cantidad']; ?></span>
                </div>
                <?php endwhile; ?>
            </div>
            <div class="order-actions">
                <form method="POST" action="actualizar_estado.php">
                    <input type="hidden" name="id_pedido" value="<?php echo $p['id_pedido']; ?>">
                    <button type="submit" name="estado" value="listo" class="btn btn-success btn-ready">
                        MARCAR LISTO
                    </button>
                </form>
            </div>
        </div>
        <?php 
            endwhile;
        else:
        ?>
        <div class="text-center text-muted w-100 mt-5">
            <h2>No hay pedidos pendientes</h2>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
