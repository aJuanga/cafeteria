<?php
session_start();
require_once 'funciones.php';
require_once 'conexion.php';

// Verificar si el cliente está logueado
requerirClienteLogin();

$cliente_id = $_SESSION['cliente_id'];
$cliente_nombre = obtenerNombreCliente();
$cliente_puntos = obtenerPuntosCliente();

// Obtener historial de compras con detalles
$query = "SELECT
          v.id_venta,
          v.fecha_venta,
          v.total,
          v.metodo_pago,
          GROUP_CONCAT(
              CONCAT(p.nombre, ' (x', dp.cantidad, ')')
              ORDER BY p.nombre
              SEPARATOR ', '
          ) as productos,
          COALESCE(tp.puntos, 0) as puntos_ganados
          FROM ventas v
          LEFT JOIN pedidos ped ON v.id_pedido = ped.id_pedido
          LEFT JOIN detalle_pedido dp ON ped.id_pedido = dp.id_pedido
          LEFT JOIN productos p ON dp.id_producto = p.id_producto
          LEFT JOIN transaccion_puntos tp ON v.id_venta = tp.id_venta AND tp.tipo = 'ganado'
          WHERE v.id_cliente = ?
          GROUP BY v.id_venta
          ORDER BY v.fecha_venta DESC
          LIMIT 50";

$stmt = $conexion->prepare($query);
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$resultado = $stmt->get_result();

$compras = array();
while ($row = $resultado->fetch_assoc()) {
    $compras[] = $row;
}

// Calcular estadísticas
$total_gastado = 0;
$total_compras = count($compras);
$total_puntos_ganados = 0;
foreach ($compras as $compra) {
    $total_gastado += $compra['total'];
    $total_puntos_ganados += $compra['puntos_ganados'];
}

$stmt->close();
$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Historial de Compras - Espressarte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="cliente_dashboard.php">
                <i class="bi bi-cup-hot-fill"></i> Espressarte
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="cliente_carta.php">Ver Carta</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cliente_puntos.php">Mis Puntos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="cliente_historial.php">Historial</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cliente_perfil.php">Mi Perfil</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <span class="navbar-text me-3">
                            <strong><?php echo htmlspecialchars($cliente_nombre); ?></strong>
                            <span class="badge bg-warning text-dark ms-2">
                                <i class="bi bi-star-fill"></i> <?php echo $cliente_puntos; ?> pts
                            </span>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cerrar_sesion.php">
                            <i class="bi bi-box-arrow-right"></i> Cerrar Sesión
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Contenido Principal -->
    <div class="container mt-5">
        <h2 class="text-gradient mb-4">
            <i class="bi bi-clock-history"></i> Mi Historial de Compras
        </h2>

        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="bi bi-cart-check fs-1 text-primary"></i>
                        <h3 class="mt-2"><?php echo $total_compras; ?></h3>
                        <p class="text-muted mb-0">Total de Compras</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="bi bi-cash-stack fs-1 text-success"></i>
                        <h3 class="mt-2">Bs. <?php echo number_format($total_gastado, 2); ?></h3>
                        <p class="text-muted mb-0">Total Gastado</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="bi bi-star-fill fs-1 text-warning"></i>
                        <h3 class="mt-2"><?php echo $total_puntos_ganados; ?></h3>
                        <p class="text-muted mb-0">Puntos Ganados</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Historial de Compras -->
        <div class="card">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0"><i class="bi bi-receipt"></i> Detalle de Compras</h5>
            </div>
            <div class="card-body">
                <?php if (count($compras) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Productos Comprados</th>
                                    <th>Total Pagado</th>
                                    <th>Método de Pago</th>
                                    <th>Puntos Ganados</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($compras as $compra): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo date('d/m/Y', strtotime($compra['fecha_venta'])); ?></strong><br>
                                            <small class="text-muted"><?php echo date('H:i', strtotime($compra['fecha_venta'])); ?></small>
                                        </td>
                                        <td>
                                            <?php if (!empty($compra['productos'])): ?>
                                                <small><?php echo htmlspecialchars($compra['productos']); ?></small>
                                            <?php else: ?>
                                                <small class="text-muted">Sin detalles</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <strong class="text-success">Bs. <?php echo number_format($compra['total'], 2); ?></strong>
                                        </td>
                                        <td>
                                            <?php
                                            $metodo = $compra['metodo_pago'] ?? 'efectivo';
                                            $icon = $metodo == 'tarjeta' ? 'credit-card' : 'cash';
                                            $color = $metodo == 'tarjeta' ? 'primary' : 'success';
                                            ?>
                                            <span class="badge bg-<?php echo $color; ?>">
                                                <i class="bi bi-<?php echo $icon; ?>"></i> <?php echo ucfirst($metodo); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($compra['puntos_ganados'] > 0): ?>
                                                <span class="badge bg-warning text-dark">
                                                    <i class="bi bi-star-fill"></i> +<?php echo $compra['puntos_ganados']; ?> pts
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">0 pts</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if (count($compras) >= 50): ?>
                        <div class="alert alert-info mt-3">
                            <i class="bi bi-info-circle"></i> Mostrando las últimas 50 compras.
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-cart-x fs-1 text-muted"></i>
                        <p class="mt-3 text-muted">Aún no has realizado ninguna compra.</p>
                        <a href="menu.php" class="btn btn-primary mt-2">
                            <i class="bi bi-cup-hot"></i> Ver Menú
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Información adicional -->
        <div class="card mt-4">
            <div class="card-body">
                <h6 class="card-title"><i class="bi bi-info-circle text-info"></i> ¿Cómo funcionan los puntos?</h6>
                <p class="mb-2"><strong>Gana puntos:</strong> Por cada compra que realices, acumulas puntos de fidelidad.</p>
                <p class="mb-0"><strong>Usa tus puntos:</strong> Canjea tus puntos por descuentos en futuras compras.</p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
