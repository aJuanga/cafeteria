<?php
session_start();
require_once 'funciones.php';
require_once 'conexion.php';

// Verificar si el usuario está logueado y es administrador
requerirAdministrador();

$esAdmin = esAdministrador();
$rol = obtenerRolUsuario();

// Obtener todas las ventas con detalles de productos
$query = "SELECT v.*,
          c.nombre as cliente_nombre,
          u.nombre as usuario_nombre,
          GROUP_CONCAT(
              CONCAT(p.nombre, ' (x', dp.cantidad, ')')
              ORDER BY p.nombre
              SEPARATOR ', '
          ) as productos
          FROM ventas v
          LEFT JOIN clientes c ON v.id_cliente = c.id_cliente
          LEFT JOIN usuarios u ON v.id_usuario = u.id_usuario
          LEFT JOIN pedidos ped ON v.id_pedido = ped.id_pedido
          LEFT JOIN detalle_pedido dp ON ped.id_pedido = dp.id_pedido
          LEFT JOIN productos p ON dp.id_producto = p.id_producto
          GROUP BY v.id_venta
          ORDER BY v.fecha_venta DESC
          LIMIT 100";
$resultado = $conexion->query($query);

$ventas = array();
if ($resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        $ventas[] = $row;
    }
}
$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ventas - Espressarte</title>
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="text-white"><i class="bi bi-receipt"></i> Historial de Ventas</h2>
        </div>

        <!-- Tabla de Ventas -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Fecha</th>
                                <th>Cliente</th>
                                <th>Productos</th>
                                <th>Total</th>
                                <th>Método Pago</th>
                                <th>Vendedor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($ventas) > 0): ?>
                                <?php foreach ($ventas as $venta): ?>
                                    <tr>
                                        <td>#<?php echo $venta['id_venta']; ?></td>
                                        <td>
                                            <small><?php echo date('d/m/Y', strtotime($venta['fecha_venta'])); ?></small><br>
                                            <small class="text-muted"><?php echo date('H:i', strtotime($venta['fecha_venta'])); ?></small>
                                        </td>
                                        <td>
                                            <?php if (!empty($venta['cliente_nombre'])): ?>
                                                <i class="bi bi-person-fill text-primary"></i>
                                                <?php echo htmlspecialchars($venta['cliente_nombre']); ?>
                                            <?php else: ?>
                                                <i class="bi bi-person text-muted"></i>
                                                <span class="text-muted">Cliente Casual</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($venta['productos'])): ?>
                                                <small><?php echo htmlspecialchars($venta['productos']); ?></small>
                                            <?php else: ?>
                                                <small class="text-muted">Sin detalles</small>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong class="text-success">Bs. <?php echo number_format($venta['total'], 2); ?></strong></td>
                                        <td>
                                            <?php
                                            $metodo = $venta['metodo_pago'] ?? 'efectivo';
                                            $icon = $metodo == 'tarjeta' ? 'credit-card' : 'cash';
                                            echo "<i class='bi bi-$icon'></i> " . ucfirst($metodo);
                                            ?>
                                        </td>
                                        <td>
                                            <small><?php echo htmlspecialchars($venta['usuario_nombre'] ?? 'Sistema'); ?></small>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">No hay ventas registradas</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if (count($ventas) >= 100): ?>
                <div class="alert alert-info mt-3">
                    <i class="bi bi-info-circle"></i> Mostrando las últimas 100 ventas. Para ver más, usa la sección de Reportes.
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
