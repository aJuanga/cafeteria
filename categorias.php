<?php
session_start();
require_once 'funciones.php';
require_once 'conexion.php';

// Verificar si el usuario está logueado y es administrador
requerirAdministrador();

$esAdmin = esAdministrador();
$rol = obtenerRolUsuario();

// Obtener todas las categorías activas
$query = "SELECT id_categoria, nombre, descripcion, estado FROM categorias WHERE estado = 'activo' ORDER BY nombre";
$resultado = $conexion->query($query);

$categorias = array();
if ($resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        $categorias[] = $row;
    }
}
$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categorías - Espressarte</title>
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
            <h2 class="text-white"><i class="bi bi-tags"></i> Gestión de Categorías</h2>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCategoria">
                Agregar Categoría
            </button>
        </div>

        <?php if (isset($_GET['mensaje'])): ?>
            <div class="alert alert-<?php echo $_GET['tipo'] ?? 'success'; ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($_GET['mensaje']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Tabla de Categorías -->
        <div class="card">
            <div class="card-body">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Descripción</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($categorias) > 0): ?>
                            <?php foreach ($categorias as $categoria): ?>
                                <tr>
                                    <td><?php echo $categoria['id_categoria']; ?></td>
                                    <td><?php echo htmlspecialchars($categoria['nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($categoria['descripcion'] ?? ''); ?></td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-warning" 
                                                onclick='editarCategoria(<?php echo json_encode($categoria, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                                            Editar
                                        </button>
                                        <a href="eliminar_categoria.php?id=<?php echo $categoria['id_categoria']; ?>" 
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('¿Está seguro de eliminar esta categoría?');">
                                            Eliminar
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center">No hay categorías registradas</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal para Agregar/Editar Categoría -->
    <div class="modal fade" id="modalCategoria" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitulo">Agregar Categoría</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="app/controllers/processors/procesar_categoria.php" method="POST" id="formCategoria">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="categoria_id" value="">
                        <input type="hidden" name="accion" id="accion" value="crear">
                        
                        <div class="mb-3">
                            <label for="nombre_categoria" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="nombre_categoria" name="nombre" required>
                        </div>
                        <div class="mb-3">
                            <label for="descripcion_categoria" class="form-label">Descripción</label>
                            <textarea class="form-control" id="descripcion_categoria" name="descripcion" rows="3"></textarea>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editarCategoria(categoria) {
            document.getElementById('modalTitulo').textContent = 'Editar Categoría';
            document.getElementById('categoria_id').value = categoria.id_categoria;
            document.getElementById('accion').value = 'editar';
            document.getElementById('nombre_categoria').value = categoria.nombre;
            document.getElementById('descripcion_categoria').value = categoria.descripcion || '';
            
            var modal = new bootstrap.Modal(document.getElementById('modalCategoria'));
            modal.show();
        }

        document.getElementById('modalCategoria').addEventListener('hidden.bs.modal', function () {
            document.getElementById('formCategoria').reset();
            document.getElementById('modalTitulo').textContent = 'Agregar Categoría';
            document.getElementById('accion').value = 'crear';
            document.getElementById('categoria_id').value = '';
        });
    </script>
</body>
</html>


