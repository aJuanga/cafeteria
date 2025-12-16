<?php
session_start();
require_once 'funciones.php';
require_once 'conexion.php';

// Verificar si el usuario está logueado
requerirLogin();

$esAdmin = esAdministrador();
$esMesero = esMesero();
$esCajero = esCajero();
$esPersonal = esPersonal();
$rol = obtenerRolUsuario();


// Obtener todos los productos activos con categorías
$query = "SELECT p.id_producto, p.nombre, p.precio, p.stock, p.descripcion, p.imagen, 
          c.nombre as categoria, p.id_categoria, p.estado 
          FROM productos p 
          INNER JOIN categorias c ON p.id_categoria = c.id_categoria 
          WHERE p.estado = 'activo' 
          ORDER BY p.id_producto DESC";
$resultado = $conexion->query($query);

// Guardar los resultados en un array para cerrar la conexión antes del HTML
$productos = array();
if ($resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        $productos[] = $row;
    }
}

// Cargar categorías para el select ANTES de cerrar la conexión
$categorias = array();
$cat_query = "SELECT id_categoria, nombre FROM categorias WHERE estado = 'activo' ORDER BY nombre";
$cat_result = $conexion->query($cat_query);
if ($cat_result && $cat_result->num_rows > 0) {
    while ($cat = $cat_result->fetch_assoc()) {
        $categorias[] = $cat;
    }
}

$conexion->close();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productos - Espressarte</title>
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
            <h2 class="text-white"><i class="bi bi-box-seam"></i> Gestión de Productos</h2>
            <?php if ($esAdmin): ?>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalProducto">
                Agregar Producto
            </button>
            <?php else: ?>
            <div class="alert alert-info mb-0">
                <small>Modo visualización: Solo puedes ver los productos disponibles</small>
            </div>
            <?php endif; ?>
        </div>

        <?php if (isset($_GET['mensaje'])): ?>
            <div class="alert alert-<?php echo $_GET['tipo'] ?? 'success'; ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($_GET['mensaje']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Tabla de Productos -->
        <div class="card">
            <div class="card-body">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Precio</th>
                            <th>Stock</th>
                            <th>Categoría</th>
                            <?php if ($esAdmin): ?>
                            <th>Acciones</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($productos) > 0): ?>
                            <?php foreach ($productos as $producto): ?>
                                <tr>
                                    <td><?php echo $producto['id_producto']; ?></td>
                                    <td><?php echo htmlspecialchars($producto['nombre']); ?></td>
                                    <td>$<?php echo number_format($producto['precio'], 2); ?></td>
                                    <td><?php echo $producto['stock']; ?></td>
                                    <td><?php echo htmlspecialchars($producto['categoria']); ?></td>
                                    <?php if ($esAdmin): ?>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-warning" 
                                                onclick='editarProducto(<?php echo json_encode($producto, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                                            Editar
                                        </button>
                                        <a href="eliminar_producto.php?id=<?php echo $producto['id_producto']; ?>" 
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('¿Está seguro de eliminar este producto?');">
                                            Eliminar
                                        </a>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?php echo $esAdmin ? '6' : '5'; ?>" class="text-center">No hay productos registrados</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal para Agregar/Editar Producto (Solo para administradores) -->
    <?php if ($esAdmin): ?>
    <div class="modal fade" id="modalProducto" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitulo">Agregar Producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="app/controllers/processors/procesar_producto.php" method="POST" id="formProducto">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="producto_id" value="">
                        <input type="hidden" name="accion" id="accion" value="crear">
                        
                        <div class="mb-3">
                            <label for="nombre_producto" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="nombre_producto" name="nombre" required>
                        </div>
                        <div class="mb-3">
                            <label for="descripcion_producto" class="form-label">Descripción</label>
                            <textarea class="form-control" id="descripcion_producto" name="descripcion" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="precio_producto" class="form-label">Precio</label>
                            <input type="number" class="form-control" id="precio_producto" name="precio" step="0.01" min="0" required>
                        </div>
                        <div class="mb-3">
                            <label for="stock_producto" class="form-label">Stock</label>
                            <input type="number" class="form-control" id="stock_producto" name="stock" min="0" required>
                        </div>
                        <div class="mb-3">
                            <label for="categoria_producto" class="form-label">Categoría</label>
                            <select class="form-control" id="categoria_producto" name="id_categoria" required>
                                <option value="">Seleccione una categoría</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?php echo $cat['id_categoria']; ?>">
                                        <?php echo htmlspecialchars($cat['nombre']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="imagen_producto" class="form-label">Imagen (URL)</label>
                            <input type="text" class="form-control" id="imagen_producto" name="imagen" placeholder="https://ejemplo.com/imagen.jpg">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        <?php if ($esAdmin): ?>
        function editarProducto(producto) {
            document.getElementById('modalTitulo').textContent = 'Editar Producto';
            document.getElementById('producto_id').value = producto.id_producto;
            document.getElementById('accion').value = 'editar';
            document.getElementById('nombre_producto').value = producto.nombre;
            document.getElementById('precio_producto').value = producto.precio;
            document.getElementById('stock_producto').value = producto.stock;
            document.getElementById('descripcion_producto').value = producto.descripcion || '';
            document.getElementById('imagen_producto').value = producto.imagen || '';
            
            // Seleccionar la categoría por ID
            document.getElementById('categoria_producto').value = producto.id_categoria || '';
            
            var modal = new bootstrap.Modal(document.getElementById('modalProducto'));
            modal.show();
        }

        // Resetear formulario cuando se cierre el modal
        document.getElementById('modalProducto').addEventListener('hidden.bs.modal', function () {
            document.getElementById('formProducto').reset();
            document.getElementById('modalTitulo').textContent = 'Agregar Producto';
            document.getElementById('accion').value = 'crear';
            document.getElementById('producto_id').value = '';
        });
        <?php endif; ?>
    </script>
</body>
</html>

