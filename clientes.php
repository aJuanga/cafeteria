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

$esAdmin = esAdministrador();
$rol = obtenerRolUsuario();

// Obtener todos los clientes
$query = "SELECT * FROM clientes WHERE estado = 'activo' ORDER BY nombre ASC";
$resultado = $conexion->query($query);

$clientes = array();
if ($resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        $clientes[] = $row;
    }
}
$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clientes - Espressarte</title>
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
            <h2 class="text-white"><i class="bi bi-people"></i> Gestión de Clientes</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevoCliente">
                <i class="bi bi-person-plus"></i> Nuevo Cliente
            </button>
        </div>

        <?php if (isset($_GET['mensaje'])): ?>
            <div class="alert alert-<?php echo $_GET['tipo'] ?? 'success'; ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($_GET['mensaje']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php
                switch($_GET['error']) {
                    case 'campos_vacios':
                        echo "Por favor, complete todos los campos obligatorios.";
                        break;
                    case 'password_no_coincide':
                        echo "Las contraseñas no coinciden.";
                        break;
                    case 'password_corta':
                        echo "La contraseña debe tener al menos 6 caracteres.";
                        break;
                    case 'nombre_invalido':
                        echo "El nombre solo debe contener letras y espacios.";
                        break;
                    case 'telefono_invalido':
                        echo "El teléfono debe contener exactamente 8 dígitos.";
                        break;
                    case 'ci_invalido':
                        echo "El CI tiene un formato inválido.";
                        break;
                    case 'email_existe':
                        echo "El email ya está registrado. Use otro email.";
                        break;
                    case 'ci_existe':
                        echo "El CI ya está registrado.";
                        break;
                    case 'id_invalido':
                        echo "ID de cliente inválido.";
                        break;
                    case 'cliente_no_encontrado':
                        echo "Cliente no encontrado.";
                        break;
                    case 'error_actualizacion':
                        echo "Error al actualizar el cliente.";
                        break;
                    case 'error_eliminacion':
                        echo "Error al eliminar el cliente.";
                        break;
                    default:
                        echo "Error al procesar la solicitud.";
                }
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Tabla de Clientes -->
        <div class="card">
            <div class="card-body">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Teléfono</th>
                            <th>Puntos</th>
                            <th>Fecha Registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($clientes) > 0): ?>
                            <?php foreach ($clientes as $cliente): ?>
                                <tr>
                                    <td><?php echo $cliente['id_cliente']; ?></td>
                                    <td><?php echo htmlspecialchars($cliente['nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($cliente['email']); ?></td>
                                    <td><?php echo htmlspecialchars($cliente['telefono'] ?? 'N/A'); ?></td>
                                    <td><span class="badge bg-warning"><?php echo $cliente['puntos'] ?? 0; ?> pts</span></td>
                                    <td><?php echo date('d/m/Y', strtotime($cliente['fecha_registro'])); ?></td>
                                    <td>
                                        <a href="admin_ver_historial_cliente.php?id=<?php echo $cliente['id_cliente']; ?>" class="btn btn-sm btn-info" title="Ver Historial">
                                            <i class="bi bi-clock-history"></i>
                                        </a>
                                        <button class="btn btn-sm btn-warning" onclick="editarCliente(<?php echo htmlspecialchars(json_encode($cliente)); ?>)" title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger" onclick="confirmarEliminar(<?php echo $cliente['id_cliente']; ?>, '<?php echo htmlspecialchars($cliente['nombre']); ?>')" title="Eliminar">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center">No hay clientes registrados</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Nuevo Cliente -->
    <div class="modal fade" id="modalNuevoCliente" tabindex="-1" aria-labelledby="modalNuevoClienteLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalNuevoClienteLabel">
                        <i class="bi bi-person-plus"></i> Registrar Nuevo Cliente
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="app/controllers/processors/procesar_cliente_registro.php" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre Completo *</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" required>
                            <small class="text-muted">Solo letras y espacios</small>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email *</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>

                        <div class="mb-3">
                            <label for="telefono" class="form-label">Teléfono *</label>
                            <input type="text" class="form-control" id="telefono" name="telefono" maxlength="8" pattern="[0-9]{8}" required>
                            <small class="text-muted">8 dígitos (ej: 70123456)</small>
                        </div>

                        <div class="mb-3">
                            <label for="ci" class="form-label">CI (Carnet de Identidad)</label>
                            <input type="text" class="form-control" id="ci" name="ci">
                            <small class="text-muted">Opcional</small>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Contraseña *</label>
                            <input type="password" class="form-control" id="password" name="password" required minlength="6">
                            <small class="text-muted">Mínimo 6 caracteres</small>
                        </div>

                        <div class="mb-3">
                            <label for="password_confirm" class="form-label">Confirmar Contraseña *</label>
                            <input type="password" class="form-control" id="password_confirm" name="password_confirm" required minlength="6">
                        </div>

                        <input type="hidden" name="desde_admin" value="1">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save"></i> Registrar Cliente
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Editar Cliente -->
    <div class="modal fade" id="modalEditarCliente" tabindex="-1" aria-labelledby="modalEditarClienteLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEditarClienteLabel">
                        <i class="bi bi-pencil-square"></i> Editar Cliente
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="app/controllers/processors/procesar_editar_cliente.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" id="edit_id_cliente" name="id_cliente">

                        <div class="mb-3">
                            <label for="edit_nombre" class="form-label">Nombre Completo *</label>
                            <input type="text" class="form-control" id="edit_nombre" name="nombre" required>
                            <small class="text-muted">Solo letras y espacios</small>
                        </div>

                        <div class="mb-3">
                            <label for="edit_email" class="form-label">Email *</label>
                            <input type="email" class="form-control" id="edit_email" name="email" required>
                        </div>

                        <div class="mb-3">
                            <label for="edit_telefono" class="form-label">Teléfono *</label>
                            <input type="text" class="form-control" id="edit_telefono" name="telefono" maxlength="8" pattern="[0-9]{8}" required>
                            <small class="text-muted">8 dígitos (ej: 70123456)</small>
                        </div>

                        <div class="mb-3">
                            <label for="edit_ci" class="form-label">CI (Carnet de Identidad)</label>
                            <input type="text" class="form-control" id="edit_ci" name="ci">
                            <small class="text-muted">Opcional</small>
                        </div>

                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> Deja las contraseñas vacías si no deseas cambiarla.
                        </div>

                        <div class="mb-3">
                            <label for="edit_password" class="form-label">Nueva Contraseña</label>
                            <input type="password" class="form-control" id="edit_password" name="password" minlength="6">
                            <small class="text-muted">Mínimo 6 caracteres (opcional)</small>
                        </div>

                        <div class="mb-3">
                            <label for="edit_password_confirm" class="form-label">Confirmar Nueva Contraseña</label>
                            <input type="password" class="form-control" id="edit_password_confirm" name="password_confirm" minlength="6">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-warning">
                            <i class="bi bi-save"></i> Guardar Cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Confirmar Eliminación -->
    <div class="modal fade" id="modalEliminarCliente" tabindex="-1" aria-labelledby="modalEliminarClienteLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="modalEliminarClienteLabel">
                        <i class="bi bi-exclamation-triangle"></i> Confirmar Eliminación
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="app/controllers/processors/procesar_eliminar_cliente.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" id="delete_id_cliente" name="id_cliente">
                        <p class="fs-5">¿Está seguro que desea eliminar al cliente <strong id="delete_nombre_cliente"></strong>?</p>
                        <div class="alert alert-warning">
                            <i class="bi bi-info-circle"></i> Esta acción marcará al cliente como inactivo. No se eliminará permanentemente.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-trash"></i> Sí, Eliminar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validar que las contraseñas coincidan en formulario de nuevo cliente
        document.querySelector('form[action*="procesar_cliente_registro"]').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const passwordConfirm = document.getElementById('password_confirm').value;

            if (password !== passwordConfirm) {
                e.preventDefault();
                alert('Las contraseñas no coinciden');
            }
        });

        // Validar que las contraseñas coincidan en formulario de editar cliente
        document.querySelector('form[action*="procesar_editar_cliente"]').addEventListener('submit', function(e) {
            const password = document.getElementById('edit_password').value;
            const passwordConfirm = document.getElementById('edit_password_confirm').value;

            // Solo validar si se ingresó alguna contraseña
            if (password || passwordConfirm) {
                if (password !== passwordConfirm) {
                    e.preventDefault();
                    alert('Las contraseñas no coinciden');
                }
            }
        });

        // Función para abrir el modal de edición con los datos del cliente
        function editarCliente(cliente) {
            document.getElementById('edit_id_cliente').value = cliente.id_cliente;
            document.getElementById('edit_nombre').value = cliente.nombre;
            document.getElementById('edit_email').value = cliente.email;
            document.getElementById('edit_telefono').value = cliente.telefono || '';
            document.getElementById('edit_ci').value = cliente.ci || '';

            // Limpiar campos de contraseña
            document.getElementById('edit_password').value = '';
            document.getElementById('edit_password_confirm').value = '';

            // Abrir el modal
            new bootstrap.Modal(document.getElementById('modalEditarCliente')).show();
        }

        // Función para confirmar eliminación
        function confirmarEliminar(idCliente, nombreCliente) {
            document.getElementById('delete_id_cliente').value = idCliente;
            document.getElementById('delete_nombre_cliente').textContent = nombreCliente;

            // Abrir el modal
            new bootstrap.Modal(document.getElementById('modalEliminarCliente')).show();
        }
    </script>
</body>
</html>
