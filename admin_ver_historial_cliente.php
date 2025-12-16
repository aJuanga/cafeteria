<?php
session_start();
require_once 'funciones.php';
require_once 'conexion.php';

// Verificar si el usuario está logueado y es administrador o cajero
requerirLogin();

if (!esAdministrador() && !esCajero()) {
    header('Location: dashboard.php?error=sin_permisos');
    exit();
}

// Obtener ID del cliente
$cliente_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($cliente_id <= 0) {
    header('Location: clientes.php?error=id_invalido');
    exit();
}

// Obtener información del cliente
$query_cliente = "SELECT * FROM clientes WHERE id_cliente = ?";
$stmt = $conexion->prepare($query_cliente);
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$cliente = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$cliente) {
    header('Location: clientes.php?error=cliente_no_encontrado');
    exit();
}

// Obtener historial de compras con detalles
$query = "SELECT
          v.id_venta,
          v.fecha_venta,
          v.total,
          v.metodo_pago,
          u.nombre as usuario_nombre,
          GROUP_CONCAT(
              CONCAT(p.nombre, ' (x', dp.cantidad, ')')
              ORDER BY p.nombre
              SEPARATOR ', '
          ) as productos,
          COALESCE(tp.puntos, 0) as puntos_ganados
          FROM ventas v
          LEFT JOIN usuarios u ON v.id_usuario = u.id_usuario
          LEFT JOIN pedidos ped ON v.id_pedido = ped.id_pedido
          LEFT JOIN detalle_pedido dp ON ped.id_pedido = dp.id_pedido
          LEFT JOIN productos p ON dp.id_producto = p.id_producto
          LEFT JOIN transaccion_puntos tp ON v.id_venta = tp.id_venta AND tp.tipo = 'ganado'
          WHERE v.id_cliente = ?
          GROUP BY v.id_venta
          ORDER BY v.fecha_venta DESC
          LIMIT 100";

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
    <title>Historial de <?php echo htmlspecialchars($cliente['nombre']); ?> - Espressarte</title>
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

    <!-- Contenido Principal -->
    <div class="container-fluid mt-4">
        <!-- Encabezado -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="text-white mb-1">
                    <i class="bi bi-clock-history"></i> Historial de Compras
                </h2>
                <p class="text-white-50 mb-0">Cliente: <strong><?php echo htmlspecialchars($cliente['nombre']); ?></strong></p>
            </div>
            <a href="clientes.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Volver a Clientes
            </a>
        </div>

        <!-- Información del Cliente -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <h6 class="text-muted mb-1">Email</h6>
                        <p class="mb-0"><?php echo htmlspecialchars($cliente['email']); ?></p>
                    </div>
                    <div class="col-md-2">
                        <h6 class="text-muted mb-1">Teléfono</h6>
                        <p class="mb-0"><?php echo htmlspecialchars($cliente['telefono'] ?? 'N/A'); ?></p>
                    </div>
                    <div class="col-md-2">
                        <h6 class="text-muted mb-1">Puntos Actuales</h6>
                        <p class="mb-0"><span class="badge bg-warning"><?php echo $cliente['puntos'] ?? 0; ?> pts</span></p>
                    </div>
                    <div class="col-md-3">
                        <h6 class="text-muted mb-1">Fecha Registro</h6>
                        <p class="mb-0"><?php echo date('d/m/Y', strtotime($cliente['fecha_registro'])); ?></p>
                    </div>
                    <div class="col-md-2">
                        <h6 class="text-muted mb-1">Estado</h6>
                        <p class="mb-0"><span class="badge bg-success">Activo</span></p>
                    </div>
                </div>
            </div>
        </div>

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
                        <p class="text-muted mb-0">Puntos Históricos Ganados</p>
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
                                    <th>ID</th>
                                    <th>Fecha</th>
                                    <th>Productos Comprados</th>
                                    <th>Total</th>
                                    <th>Método Pago</th>
                                    <th>Puntos Ganados</th>
                                    <th>Atendió</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($compras as $compra): ?>
                                    <tr>
                                        <td>#<?php echo $compra['id_venta']; ?></td>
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
                                                    <i class="bi bi-star-fill"></i> +<?php echo $compra['puntos_ganados']; ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">0</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small><?php echo htmlspecialchars($compra['usuario_nombre'] ?? 'Sistema'); ?></small>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if (count($compras) >= 100): ?>
                        <div class="alert alert-info mt-3">
                            <i class="bi bi-info-circle"></i> Mostrando las últimas 100 compras.
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-cart-x fs-1 text-muted"></i>
                        <p class="mt-3 text-muted">Este cliente aún no ha realizado ninguna compra.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
