<?php
session_start();
require_once 'funciones.php';
require_once 'conexion.php';

// Verificar si el cliente está logueado
requerirClienteLogin();

$cliente_id = $_SESSION['cliente_id'];
$cliente_nombre = obtenerNombreCliente();
$cliente_puntos = obtenerPuntosCliente();

// Obtener historial de transacciones de puntos
$query = "SELECT tipo, puntos, descripcion, fecha_transaccion 
          FROM transaccion_puntos 
          WHERE id_cliente = ? 
          ORDER BY fecha_transaccion DESC 
          LIMIT 20";
$stmt = $conexion->prepare($query);
$stmt->bind_param("i", $cliente_id);
$stmt->execute();
$resultado = $stmt->get_result();

$transacciones = array();
while ($row = $resultado->fetch_assoc()) {
    $transacciones[] = $row;
}

$stmt->close();
$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Puntos - Sistema de Gestión de Cafetería</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="cliente_dashboard.php">Gestión de Cafetería</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="cliente_carta.php">Ver Carta</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="cliente_puntos.php">Mis Puntos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cliente_historial.php">Historial</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cliente_perfil.php">Mi Perfil</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <span class="navbar-text me-3">
                            <strong><?php echo htmlspecialchars($cliente_nombre); ?></strong>
                            <span class="badge badge-cliente ms-2">Cliente</span>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cerrar_sesion.php">Cerrar Sesión</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Contenido Principal -->
    <div class="container mt-5">
        <div class="row">
            <div class="col-12">
                <div class="card text-center mb-4">
                    <div class="card-body p-5">
                        <h1 class="display-1 text-primary mb-3"><?php echo $cliente_puntos; ?></h1>
                        <h2 class="card-title">Puntos Disponibles</h2>
                        <p class="card-text">Acumula puntos con cada compra y disfruta de beneficios exclusivos</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Historial de transacciones -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Historial de Puntos</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($transacciones) > 0): ?>
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Tipo</th>
                                        <th>Puntos</th>
                                        <th>Descripción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($transacciones as $trans): ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y H:i', strtotime($trans['fecha_transaccion'])); ?></td>
                                            <td>
                                                <?php if ($trans['tipo'] == 'ganado'): ?>
                                                    <span class="badge bg-success">Ganado</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Gastado</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($trans['tipo'] == 'ganado'): ?>
                                                    <span class="text-success">+<?php echo $trans['puntos']; ?></span>
                                                <?php else: ?>
                                                    <span class="text-danger">-<?php echo $trans['puntos']; ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($trans['descripcion'] ?? 'N/A'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p class="text-muted">No hay transacciones de puntos registradas.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


