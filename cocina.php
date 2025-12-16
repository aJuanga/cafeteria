<?php
/**
 * Página principal de cocina
 * Muestra pedidos pendientes y en preparación
 */

session_start();
require_once 'conexion.php';
require_once 'funciones.php';

// Verificar que esté logueado y sea cocinero o admin
requerirLogin();

$roles_permitidos = ['administrador', 'cocinero'];
if (!in_array($_SESSION['usuario_rol'], $roles_permitidos)) {
    header('Location: dashboard.php?error=sin_permisos');
    exit;
}

// Obtener pedidos pendientes y en preparación
$query = "SELECT p.id_pedido, p.fecha_pedido, p.estado,
          COALESCE(m.numero, 'Mostrador') as numero_mesa,
          u.nombre as mesero
          FROM pedidos p
          LEFT JOIN mesas m ON p.id_mesa = m.id_mesa
          JOIN usuarios u ON p.id_usuario = u.id_usuario
          WHERE p.estado IN ('pendiente', 'en_preparacion')
          ORDER BY p.fecha_pedido ASC";

$pedidos_result = $conexion->query($query);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cocina - Espressarte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="assets/css/admin.css" rel="stylesheet">
    <style>
        body {
            background-color: #1a1a1a;
            color: #fff;
        }

        .kitchen-header {
            background: linear-gradient(135deg, #2c1810 0%, #3d2414 100%);
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.3);
        }

        .order-card {
            background: #2d2d2d;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border: 3px solid #444;
            transition: all 0.3s ease;
        }

        .order-card.priority-high {
            border-color: #dc3545;
            background: linear-gradient(135deg, #2d1f1f 0%, #2d2d2d 100%);
            animation: pulse 2s infinite;
        }

        .order-card.priority-medium {
            border-color: #ffc107;
            background: linear-gradient(135deg, #2d2a1f 0%, #2d2d2d 100%);
        }

        .order-card.en-preparacion {
            border-color: #0d6efd;
            background: linear-gradient(135deg, #1f232d 0%, #2d2d2d 100%);
        }

        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 10px rgba(220, 53, 69, 0.5); }
            50% { box-shadow: 0 0 20px rgba(220, 53, 69, 0.8); }
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid #444;
        }

        .order-header h4 {
            margin: 0;
            font-weight: bold;
            color: #d4a574;
        }

        .timer-badge {
            background: #dc3545;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 1.1rem;
            font-weight: bold;
        }

        .timer-badge.normal {
            background: #28a745;
        }

        .timer-badge.warning {
            background: #ffc107;
            color: #000;
        }

        .order-item {
            display: flex;
            justify-content: space-between;
            padding: 0.75rem;
            margin: 0.5rem 0;
            background: #1a1a1a;
            border-radius: 8px;
            font-size: 1.1rem;
        }

        .order-item .quantity {
            background: #d4a574;
            color: #1a1a1a;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-weight: bold;
        }

        .order-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .btn-action {
            flex: 1;
            padding: 0.75rem;
            font-size: 1rem;
            font-weight: bold;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-start {
            background: #0d6efd;
            color: white;
        }

        .btn-start:hover {
            background: #0b5ed7;
            transform: translateY(-2px);
        }

        .btn-ready {
            background: #28a745;
            color: white;
        }

        .btn-ready:hover {
            background: #218838;
            transform: translateY(-2px);
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: #2d2d2d;
            border-radius: 15px;
            margin-top: 2rem;
        }

        .empty-state i {
            font-size: 4rem;
            color: #d4a574;
            margin-bottom: 1rem;
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.9rem;
            font-weight: bold;
        }

        .status-pendiente {
            background: #6c757d;
        }

        .status-en-preparacion {
            background: #0d6efd;
        }
    </style>
    <meta http-equiv="refresh" content="30"> <!-- Auto refresh cada 30 segundos -->
</head>
<body>
    <?php include 'views/components/sidebar.php'; ?>

    <div class="content">
        <div class="kitchen-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="mb-1"><i class="bi bi-fire"></i> Panel de Cocina</h1>
                    <p class="mb-0 text-muted">Pedidos pendientes y en preparación</p>
                </div>
                <div class="text-end">
                    <div class="fs-5">
                        <i class="bi bi-clock-history"></i>
                        Actualización automática cada 30s
                    </div>
                    <div class="text-muted">
                        <?php echo date('H:i:s'); ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <?php if ($pedidos_result && $pedidos_result->num_rows > 0): ?>
                <?php while ($pedido = $pedidos_result->fetch_assoc()): ?>
                    <?php
                    // Calcular tiempo transcurrido
                    $fecha_pedido = new DateTime($pedido['fecha_pedido']);
                    $ahora = new DateTime();
                    $intervalo = $fecha_pedido->diff($ahora);
                    $minutos = ($intervalo->days * 24 * 60) + ($intervalo->h * 60) + $intervalo->i;

                    $priorityClass = $minutos > 20 ? 'priority-high' : ($minutos > 10 ? 'priority-medium' : '');
                    if ($pedido['estado'] == 'en_preparacion') {
                        $priorityClass .= ' en-preparacion';
                    }

                    $timerClass = $minutos > 20 ? '' : ($minutos > 10 ? 'warning' : 'normal');
                    ?>

                    <div class="col-md-6 col-lg-4">
                        <div class="order-card <?php echo $priorityClass; ?>">
                            <div class="order-header">
                                <h4>
                                    <i class="bi bi-shop"></i>
                                    <?php echo htmlspecialchars($pedido['numero_mesa']); ?>
                                </h4>
                                <div class="timer-badge <?php echo $timerClass; ?>">
                                    <?php echo $minutos; ?> min
                                </div>
                            </div>

                            <div class="mb-2">
                                <span class="status-badge status-<?php echo $pedido['estado']; ?>">
                                    <?php echo strtoupper(str_replace('_', ' ', $pedido['estado'])); ?>
                                </span>
                                <small class="text-muted ms-2">
                                    <i class="bi bi-person"></i>
                                    <?php echo htmlspecialchars($pedido['mesero']); ?>
                                </small>
                            </div>

                            <div class="order-items">
                                <?php
                                // Obtener detalles del pedido con prepared statement
                                $stmt_detalle = $conexion->prepare(
                                    "SELECT dp.cantidad, pr.nombre
                                     FROM detalle_pedido dp
                                     JOIN productos pr ON dp.id_producto = pr.id_producto
                                     WHERE dp.id_pedido = ?"
                                );
                                $stmt_detalle->bind_param("i", $pedido['id_pedido']);
                                $stmt_detalle->execute();
                                $detalles = $stmt_detalle->get_result();

                                while ($detalle = $detalles->fetch_assoc()):
                                ?>
                                    <div class="order-item">
                                        <span><?php echo htmlspecialchars($detalle['nombre']); ?></span>
                                        <span class="quantity">x<?php echo $detalle['cantidad']; ?></span>
                                    </div>
                                <?php
                                endwhile;
                                $stmt_detalle->close();
                                ?>
                            </div>

                            <div class="order-actions">
                                <?php if ($pedido['estado'] == 'pendiente'): ?>
                                    <form method="POST" action="app/controllers/processors/procesar_estado_pedido.php" class="w-100">
                                        <input type="hidden" name="id_pedido" value="<?php echo $pedido['id_pedido']; ?>">
                                        <input type="hidden" name="estado" value="en_preparacion">
                                        <button type="submit" class="btn-action btn-start w-100">
                                            <i class="bi bi-play-circle"></i> INICIAR PREPARACIÓN
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" action="app/controllers/processors/procesar_estado_pedido.php" class="w-100">
                                        <input type="hidden" name="id_pedido" value="<?php echo $pedido['id_pedido']; ?>">
                                        <input type="hidden" name="estado" value="listo">
                                        <button type="submit" class="btn-action btn-ready w-100">
                                            <i class="bi bi-check-circle"></i> MARCAR LISTO
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="empty-state">
                        <i class="bi bi-check-circle"></i>
                        <h2>¡Todo listo!</h2>
                        <p class="text-muted fs-5">No hay pedidos pendientes en este momento</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Reproducir sonido cuando llega un nuevo pedido (opcional)
        // Puedes descomentar esto y agregar un archivo de sonido
        /*
        let lastCount = <?php echo $pedidos_result ? $pedidos_result->num_rows : 0; ?>;

        setInterval(() => {
            fetch('api/check_new_orders.php')
                .then(r => r.json())
                .then(data => {
                    if (data.count > lastCount) {
                        new Audio('assets/sounds/notification.mp3').play();
                    }
                    lastCount = data.count;
                });
        }, 5000);
        */
    </script>
</body>
</html>
<?php $conexion->close(); ?>
