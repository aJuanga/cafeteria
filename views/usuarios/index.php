<?php
session_start();
require_once '../../conexion.php';
require_once '../../controllers/AuthController.php';
require_once '../../controllers/UsuarioController.php';

$auth = new AuthController($conexion);
$auth->checkRole(['administrador']);

$usuarioController = new UsuarioController($conexion);
$usuarios = $usuarioController->index();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'create') {
        $usuarioController->create($_POST, $_FILES);
    } elseif (isset($_POST['action']) && $_POST['action'] === 'update') {
        $usuarioController->update($_POST['id_usuario'], $_POST, $_FILES);
    } elseif (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $usuarioController->delete($_POST['id_usuario']);
    }
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Usuarios - Espressarte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
</head>
<body>
    <nav class="navbar navbar-dark bg-dark mb-4">
        <div class="container">
            <a class="navbar-brand" href="../../dashboard.php">Espressarte</a>
            <div class="d-flex">
                <span class="navbar-text me-3">Hola, <?php echo $_SESSION['user_name'] ?? 'Admin'; ?></span>
                <a href="../../cerrar_sesion.php" class="btn btn-outline-light btn-sm">Salir</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Gestión de Usuarios</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal" onclick="resetForm()">
                <i class="bi bi-person-plus"></i> Nuevo Usuario
            </button>
        </div>

        <div class="card shadow">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Foto</th>
                                <th>Nombre</th>
                                <th>Email</th>
                                <th>Rol</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($user = $usuarios->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?php if($user['foto']): ?>
                                        <img src="<?php echo $user['foto']; ?>" class="rounded-circle" width="40" height="40">
                                    <?php else: ?>
                                        <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 40px; height: 40px;">
                                            <?php echo strtoupper(substr($user['nombre'], 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $user['nombre']; ?></td>
                                <td><?php echo $user['email']; ?></td>
                                <td><span class="badge bg-info"><?php echo $user['rol']; ?></span></td>
                                <td>
                                    <span class="badge bg-<?php echo $user['estado'] === 'activo' ? 'success' : 'danger'; ?>">
                                        <?php echo $user['estado']; ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick='editUser(<?php echo json_encode($user); ?>)'>
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('¿Estás seguro?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id_usuario" value="<?php echo $user['id_usuario']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div class="modal fade" id="userModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" enctype="multipart/form-data" id="userForm">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Nuevo Usuario</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" id="formAction" value="create">
                        <input type="hidden" name="id_usuario" id="userId">
                        
                        <div class="mb-3">
                            <label class="form-label">Nombre Completo</label>
                            <input type="text" name="nombre" id="nombre" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" id="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Teléfono</label>
                            <input type="text" name="telefono" id="telefono" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Contraseña</label>
                            <input type="password" name="password" id="password" class="form-control">
                            <small class="text-muted" id="passwordHelp">Dejar en blanco para mantener la actual (solo edición)</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Rol</label>
                            <select name="rol" id="rol" class="form-select" required>
                                <option value="administrador">Administrador</option>
                                <option value="cajero">Cajero</option>
                                <option value="mesero">Mesero</option>
                                <option value="cocinero">Cocinero</option>
                                <option value="almacen">Almacén</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Estado</label>
                            <select name="estado" id="estado" class="form-select">
                                <option value="activo">Activo</option>
                                <option value="inactivo">Inactivo</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Fecha Contratación</label>
                            <input type="date" name="fecha_contratacion" id="fecha_contratacion" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Foto</label>
                            <input type="file" name="foto" class="form-control" accept="image/*">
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
        const userModal = new bootstrap.Modal(document.getElementById('userModal'));
        
        function resetForm() {
            document.getElementById('userForm').reset();
            document.getElementById('formAction').value = 'create';
            document.getElementById('modalTitle').innerText = 'Nuevo Usuario';
            document.getElementById('password').required = true;
            document.getElementById('passwordHelp').style.display = 'none';
        }

        function editUser(user) {
            document.getElementById('formAction').value = 'update';
            document.getElementById('userId').value = user.id_usuario;
            document.getElementById('nombre').value = user.nombre;
            document.getElementById('email').value = user.email;
            document.getElementById('telefono').value = user.telefono;
            document.getElementById('rol').value = user.rol;
            document.getElementById('estado').value = user.estado;
            document.getElementById('fecha_contratacion').value = user.fecha_contratacion; // Ensure format matches YYYY-MM-DD
            
            document.getElementById('password').required = false;
            document.getElementById('passwordHelp').style.display = 'block';
            document.getElementById('modalTitle').innerText = 'Editar Usuario';
            
            userModal.show();
        }
    </script>
</body>
</html>
