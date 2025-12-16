<?php
session_start();
require_once 'funciones.php';
require_once 'conexion.php';

// Verificar si el cliente está logueado
requerirClienteLogin();

$cliente_nombre = obtenerNombreCliente();
$cliente_puntos = obtenerPuntosCliente();

// Obtener todas las categorías activas
$query_categorias = "SELECT id_categoria, nombre FROM categorias WHERE estado = 'activo' ORDER BY nombre";
$resultado_categorias = $conexion->query($query_categorias);

$categorias = array();
while ($cat = $resultado_categorias->fetch_assoc()) {
    $categorias[] = $cat;
}

// Obtener filtro de categoría
$filtro_categoria = isset($_GET['categoria']) ? intval($_GET['categoria']) : 0;

// Obtener productos activos (filtrados por categoría si se especifica)
if ($filtro_categoria > 0) {
    $query = "SELECT p.id_producto, p.nombre, p.descripcion, p.precio, p.stock, p.imagen, 
              c.nombre as categoria 
              FROM productos p 
              INNER JOIN categorias c ON p.id_categoria = c.id_categoria 
              WHERE p.estado = 'activo' AND p.id_categoria = ? 
              ORDER BY c.nombre, p.nombre";
    $stmt = $conexion->prepare($query);
    $stmt->bind_param("i", $filtro_categoria);
    $stmt->execute();
    $resultado = $stmt->get_result();
} else {
    $query = "SELECT p.id_producto, p.nombre, p.descripcion, p.precio, p.stock, p.imagen, 
              c.nombre as categoria 
              FROM productos p 
              INNER JOIN categorias c ON p.id_categoria = c.id_categoria 
              WHERE p.estado = 'activo' 
              ORDER BY c.nombre, p.nombre";
    $resultado = $conexion->query($query);
}

$productos = array();
if ($resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        $productos[] = $row;
    }
}

if (isset($stmt)) {
    $stmt->close();
}
$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carta - Sistema de Gestión de Cafetería</title>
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
                        <a class="nav-link active" href="cliente_carta.php">Ver Carta</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cliente_puntos.php">Mis Puntos</a>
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="text-gradient">Menú Digital</h2>
            <div class="d-flex align-items-center">
                <span class="badge badge-cliente me-2"><?php echo $cliente_puntos; ?> Puntos</span>
            </div>
        </div>

        <!-- Filtro de categorías -->
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title">Filtrar por Categoría</h5>
                <div class="btn-group" role="group">
                    <a href="cliente_carta.php" class="btn btn-<?php echo $filtro_categoria == 0 ? 'primary' : 'outline-primary'; ?>">
                        Todas
                    </a>
                    <?php foreach ($categorias as $cat): ?>
                        <a href="cliente_carta.php?categoria=<?php echo $cat['id_categoria']; ?>" 
                           class="btn btn-<?php echo $filtro_categoria == $cat['id_categoria'] ? 'primary' : 'outline-primary'; ?>">
                            <?php echo htmlspecialchars($cat['nombre']); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Productos -->
        <div class="row">
            <?php if (count($productos) > 0): ?>
                <?php foreach ($productos as $producto): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <?php if (!empty($producto['imagen'])): ?>
                                <img src="<?php echo htmlspecialchars($producto['imagen']); ?>" 
                                     class="card-img-top" 
                                     alt="<?php echo htmlspecialchars($producto['nombre']); ?>"
                                     style="height: 200px; object-fit: cover;">
                            <?php else: ?>
                                <div class="card-img-top bg-light d-flex align-items-center justify-content-center" 
                                     style="height: 200px;">
                                    <span class="text-muted">Sin imagen</span>
                                </div>
                            <?php endif; ?>
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($producto['nombre']); ?></h5>
                                <p class="card-text">
                                    <small class="text-muted"><?php echo htmlspecialchars($producto['categoria']); ?></small>
                                </p>
                                <?php if (!empty($producto['descripcion'])): ?>
                                    <p class="card-text"><?php echo htmlspecialchars($producto['descripcion']); ?></p>
                                <?php endif; ?>
                                <p class="card-text">
                                    <strong class="text-primary">$<?php echo number_format($producto['precio'], 2); ?></strong>
                                </p>
                                <?php if ($producto['stock'] > 0): ?>
                                    <span class="badge bg-success">Disponible</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Agotado</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info">
                        No hay productos disponibles en esta categoría.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


