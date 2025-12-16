<?php
session_start();
require_once '../../conexion.php';
require_once '../../controllers/AuthController.php';
require_once '../../controllers/ClienteController.php';

$auth = new AuthController($conexion);
$auth->checkRole(['administrador', 'cajero']);

$clienteController = new ClienteController($conexion);
$search = $_GET['search'] ?? '';
$clientes = $clienteController->index($search);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'create') {
        $clienteController->create($_POST);
    } elseif (isset($_POST['action']) && $_POST['action'] === 'update') {
        $clienteController->update($_POST['id_cliente'], $_POST);
    }
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Clientes - Espressarte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
</head>
<body>
    <nav class="navbar navbar-dark bg-dark mb-4">
        <div class="container">
            <a class="navbar-brand" href="../../dashboard.php">Espressarte</a>
            <div class="d-flex">
                <span class="navbar-text me-3">Hola, <?php echo $_SESSION['user_name']; ?></span>
                <a href="../../cerrar_sesion.php" class="btn btn-outline-light btn-sm">Salir</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Gestión de Clientes</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#clienteModal" onclick="resetForm()">
                <i class="bi bi-person-plus"></i> Nuevo Cliente
            </button>
        </div>

        <div class="card mb-4">
            <div class="card-body">
                <form class="d-flex">
                    <input class="form-control me-2" type="search" name="search" placeholder="Buscar por nombre, CI o teléfono" value="<?php echo $search; ?>">
                    <button class="btn btn-outline-success" type="submit">Buscar</button>
                </form>
            </div>
        </div>

        <div class="card shadow">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>CI</th>
                                <th>Teléfono</th>
                                <th>Nivel</th>
                                <th>Puntos</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($c = $clientes->fetch_assoc()): ?>
                            <tr class="<?php echo $c['nivel'] === 'oro' ? 'table-warning' : ($c['nivel'] === 'plata' ? 'table-secondary' : ''); ?>">
                                <td><?php echo $c['nombre']; ?></td>
                                <td><?php echo $c['ci']; ?></td>
                                <td><?php echo $c['telefono']; ?></td>
                                <td><span class="badge bg-dark"><?php echo ucfirst($c['nivel']); ?></span></td>
                                <td class="fw-bold"><?php echo $c['puntos']; ?> pts</td>
                                <td>
                                    <a href="perfil.php?id=<?php echo $c['id_cliente']; ?>" class="btn btn-sm btn-info text-white">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <button class="btn btn-sm btn-warning" onclick='editCliente(<?php echo json_encode($c); ?>)'>
                                        <i class="bi bi-pencil"></i>
                                    </button>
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
    <div class="modal fade" id="clienteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="clienteForm">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Nuevo Cliente</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" id="formAction" value="create">
                        <input type="hidden" name="id_cliente" id="clienteId">
                        
                        <div class="mb-3">
                            <label class="form-label">Nombre Completo</label>
                            <input type="text" name="nombre" id="nombre" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" id="email" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Teléfono</label>
                            <input type="text" name="telefono" id="telefono" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">CI / DNI</label>
                            <input type="text" name="ci" id="ci" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Fecha Nacimiento</label>
                            <input type="date" name="fecha_nacimiento" id="fecha_nacimiento" class="form-control">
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
        const clienteModal = new bootstrap.Modal(document.getElementById('clienteModal'));
        
        function resetForm() {
            document.getElementById('clienteForm').reset();
            document.getElementById('formAction').value = 'create';
            document.getElementById('modalTitle').innerText = 'Nuevo Cliente';
        }

        function editCliente(cliente) {
            document.getElementById('formAction').value = 'update';
            document.getElementById('clienteId').value = cliente.id_cliente;
            document.getElementById('nombre').value = cliente.nombre;
            document.getElementById('email').value = cliente.email;
            document.getElementById('telefono').value = cliente.telefono;
            document.getElementById('ci').value = cliente.ci;
            document.getElementById('fecha_nacimiento').value = cliente.fecha_nacimiento;
            document.getElementById('modalTitle').innerText = 'Editar Cliente';
            
            clienteModal.show();
        }
    </script>
</body>
</html>
