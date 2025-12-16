<?php
session_start();
require_once 'funciones.php';
require_once 'conexion.php';

// Verificar si el usuario está logueado y es administrador
requerirAdministrador();

$esAdmin = esAdministrador();
$rol = obtenerRolUsuario();

// Obtener todos los insumos activos
$query = "SELECT id_materia, nombre, unidad_medida, cantidad, precio_unitario, estado 
          FROM materia_prima 
          WHERE estado = 'activo' 
          ORDER BY nombre";
$resultado = $conexion->query($query);

$insumos = array();
if ($resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        $insumos[] = $row;
    }
}
$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Insumos - Espressarte</title>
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
            <h2 class="text-white"><i class="bi bi-basket"></i> Gestión de Insumos</h2>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalInsumo">
                Agregar Insumo
            </button>
        </div>

        <?php if (isset($_GET['mensaje'])): ?>
            <div class="alert alert-<?php echo $_GET['tipo'] ?? 'success'; ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($_GET['mensaje']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Tabla de Insumos -->
        <div class="card">
            <div class="card-body">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Unidad de Medida</th>
                            <th>Cantidad</th>
                            <th>Precio Unitario</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($insumos) > 0): ?>
                            <?php foreach ($insumos as $insumo): ?>
                                <tr>
                                    <td><?php echo $insumo['id_materia']; ?></td>
                                    <td><?php echo htmlspecialchars($insumo['nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($insumo['unidad_medida']); ?></td>
                                    <td><?php echo number_format($insumo['cantidad'], 2); ?></td>
                                    <td>$<?php echo number_format($insumo['precio_unitario'], 2); ?></td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-warning" 
                                                onclick='editarInsumo(<?php echo json_encode($insumo, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                                            Editar
                                        </button>
                                        <a href="eliminar_insumo.php?id=<?php echo $insumo['id_materia']; ?>" 
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('¿Está seguro de eliminar este insumo?');">
                                            Eliminar
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center">No hay insumos registrados</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal para Agregar/Editar Insumo -->
    <div class="modal fade" id="modalInsumo" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitulo">Agregar Insumo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="app/controllers/processors/procesar_insumo.php" method="POST" id="formInsumo">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="insumo_id" value="">
                        <input type="hidden" name="accion" id="accion" value="crear">
                        
                        <div class="mb-3">
                            <label for="nombre_insumo" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="nombre_insumo" name="nombre" required>
                        </div>
                        <div class="mb-3">
                            <label for="unidad_medida" class="form-label">Unidad de Medida</label>
                            <input type="text" class="form-control" id="unidad_medida" name="unidad_medida" 
                                   placeholder="Ej: kg, litros, unidades" required>
                        </div>
                        <div class="mb-3">
                            <label for="cantidad_insumo" class="form-label">Cantidad</label>
                            <input type="number" class="form-control" id="cantidad_insumo" name="cantidad" 
                                   step="0.01" min="0" required>
                        </div>
                        <div class="mb-3">
                            <label for="precio_unitario" class="form-label">Precio Unitario</label>
                            <input type="number" class="form-control" id="precio_unitario" name="precio_unitario" 
                                   step="0.01" min="0" required>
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
        function editarInsumo(insumo) {
            document.getElementById('modalTitulo').textContent = 'Editar Insumo';
            document.getElementById('insumo_id').value = insumo.id_materia;
            document.getElementById('accion').value = 'editar';
            document.getElementById('nombre_insumo').value = insumo.nombre;
            document.getElementById('unidad_medida').value = insumo.unidad_medida;
            document.getElementById('cantidad_insumo').value = insumo.cantidad;
            document.getElementById('precio_unitario').value = insumo.precio_unitario;
            
            var modal = new bootstrap.Modal(document.getElementById('modalInsumo'));
            modal.show();
        }

        document.getElementById('modalInsumo').addEventListener('hidden.bs.modal', function () {
            document.getElementById('formInsumo').reset();
            document.getElementById('modalTitulo').textContent = 'Agregar Insumo';
            document.getElementById('accion').value = 'crear';
            document.getElementById('insumo_id').value = '';
        });
    </script>
</body>
</html>


