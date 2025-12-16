<?php
session_start();
require_once __DIR__ . '/../../funciones.php';
require_once __DIR__ . '/../../conexion.php';
require_once __DIR__ . '/../../models/Mesa.php';

// Verificar si el usuario está logueado y es personal
requerirPersonal();

$esAdmin = esAdministrador();
$esMesero = esMesero();
$esCajero = esCajero();
$rol = obtenerRolUsuario();

// Crear instancia del modelo
$mesaModel = new Mesa($conexion);

// Obtener todas las mesas
$mesas = $mesaModel->obtenerTodas();
$estadisticas = $mesaModel->obtenerEstadisticas();

// Obtener meseros para asignación
$query_meseros = "SELECT id_usuario, nombre FROM usuarios
                  WHERE rol IN ('mesero', 'administrador') AND estado = 'activo'
                  ORDER BY nombre ASC";
$resultado_meseros = $conexion->query($query_meseros);
$meseros = [];
if ($resultado_meseros) {
    while ($row = $resultado_meseros->fetch_assoc()) {
        $meseros[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Mesas - Sistema de Cafetería</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .mesa-card {
            min-height: 160px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border-radius: 15px;
            position: relative;
            overflow: hidden;
        }

        .mesa-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, transparent 0%, rgba(255,255,255,0.1) 100%);
        }

        .mesa-libre {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        .mesa-ocupada {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
        }

        .mesa-reservada {
            background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%);
            color: #333;
            box-shadow: 0 4px 15px rgba(255, 193, 7, 0.3);
        }

        .mesa-en_limpieza {
            background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);
        }

        .mesa-card:hover {
            transform: translateY(-5px) scale(1.02);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }

        .mesa-numero {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .mesa-info {
            font-size: 0.9rem;
            text-align: center;
        }

        .tiempo-ocupacion {
            font-size: 1.2rem;
            font-weight: bold;
            margin-top: 0.5rem;
            font-family: 'Courier New', monospace;
        }

        .estado-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: bold;
        }

        .estadisticas-card {
            border-radius: 15px;
            transition: all 0.3s ease;
        }

        .estadisticas-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .icono-mesa {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }

        .modal-mesa {
            backdrop-filter: blur(5px);
        }

        .btn-accion-mesa {
            margin: 5px;
        }

        .vista-toggle {
            margin-bottom: 20px;
        }

        /* Vista de plano */
        .plano-local {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 30px;
            min-height: 600px;
            position: relative;
            border: 2px dashed #dee2e6;
        }

        .mesa-plano {
            position: absolute;
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            cursor: move;
            transition: all 0.2s ease;
        }

        .mesa-plano:hover {
            transform: scale(1.1);
            z-index: 10;
        }

        .mesa-plano-rect {
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="../../dashboard.php">
                <i class="bi bi-cup-hot"></i> Gestión de Cafetería
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">
                            <i class="bi bi-table"></i> Mesas
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../../punto_venta.php">
                            <i class="bi bi-cart"></i> Punto de Venta
                        </a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <span class="navbar-text me-3">
                            <strong><?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?></strong>
                            <span class="badge bg-<?php echo $esAdmin ? 'danger' : ($esMesero ? 'success' : 'info'); ?> ms-2">
                                <?php echo ucfirst($rol); ?>
                            </span>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../../cerrar_sesion.php">
                            <i class="bi bi-box-arrow-right"></i> Cerrar Sesión
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Contenido Principal -->
    <div class="container-fluid mt-4">
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="d-flex justify-content-between align-items-center">
                    <h2>
                        <i class="bi bi-table"></i> Gestión de Mesas
                    </h2>
                    <div>
                        <div class="btn-group vista-toggle" role="group">
                            <button type="button" class="btn btn-outline-primary active" id="btn-vista-grid">
                                <i class="bi bi-grid-3x3"></i> Vista Cuadrícula
                            </button>
                            <button type="button" class="btn btn-outline-primary" id="btn-vista-plano">
                                <i class="bi bi-diagram-3"></i> Plano del Local
                            </button>
                        </div>
                        <?php if ($esAdmin): ?>
                        <button class="btn btn-success ms-2" data-bs-toggle="modal" data-bs-target="#modalNuevaMesa">
                            <i class="bi bi-plus-circle"></i> Nueva Mesa
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Estadísticas -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card estadisticas-card text-center border-success">
                    <div class="card-body">
                        <i class="bi bi-check-circle icono-mesa text-success"></i>
                        <h3 class="text-success mb-0"><?php echo $estadisticas['libres'] ?? 0; ?></h3>
                        <p class="mb-0 text-muted">Mesas Libres</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card estadisticas-card text-center border-danger">
                    <div class="card-body">
                        <i class="bi bi-x-circle icono-mesa text-danger"></i>
                        <h3 class="text-danger mb-0"><?php echo $estadisticas['ocupadas'] ?? 0; ?></h3>
                        <p class="mb-0 text-muted">Mesas Ocupadas</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card estadisticas-card text-center border-warning">
                    <div class="card-body">
                        <i class="bi bi-bookmark icono-mesa text-warning"></i>
                        <h3 class="text-warning mb-0"><?php echo $estadisticas['reservadas'] ?? 0; ?></h3>
                        <p class="mb-0 text-muted">Mesas Reservadas</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card estadisticas-card text-center border-secondary">
                    <div class="card-body">
                        <i class="bi bi-droplet icono-mesa text-secondary"></i>
                        <h3 class="text-secondary mb-0"><?php echo $estadisticas['en_limpieza'] ?? 0; ?></h3>
                        <p class="mb-0 text-muted">En Limpieza</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Vista de Cuadrícula de Mesas -->
        <div id="vista-grid" class="vista-mesas">
            <div class="row" id="grid-mesas">
                <?php if ($mesas && count($mesas) > 0): ?>
                    <?php foreach ($mesas as $mesa): ?>
                        <div class="col-lg-3 col-md-4 col-sm-6 mb-4" data-mesa-id="<?php echo $mesa['id_mesa']; ?>">
                            <div class="card mesa-card mesa-<?php echo $mesa['estado']; ?>"
                                 onclick="abrirDetallesMesa(<?php echo $mesa['id_mesa']; ?>)">
                                <div class="mesa-numero">
                                    <i class="bi bi-circle-fill"></i> <?php echo $mesa['numero_mesa']; ?>
                                </div>
                                <div class="mesa-info">
                                    <div><i class="bi bi-people"></i> <?php echo $mesa['capacidad']; ?> personas</div>
                                    <?php if (isset($mesa['nombre_mesero']) && $mesa['nombre_mesero']): ?>
                                        <div class="mt-1"><i class="bi bi-person"></i> <?php echo htmlspecialchars($mesa['nombre_mesero']); ?></div>
                                    <?php endif; ?>
                                    <?php if ($mesa['estado'] == 'ocupada' && isset($mesa['hora_apertura']) && $mesa['hora_apertura']): ?>
                                        <div class="tiempo-ocupacion" id="tiempo-mesa-<?php echo $mesa['id_mesa']; ?>">
                                            00:00:00
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <span class="estado-badge bg-light text-dark">
                                    <?php
                                    $estados_texto = [
                                        'libre' => 'Libre',
                                        'ocupada' => 'Ocupada',
                                        'reservada' => 'Reservada',
                                        'en_limpieza' => 'En Limpieza'
                                    ];
                                    echo $estados_texto[$mesa['estado']] ?? $mesa['estado'];
                                    ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i>
                            No hay mesas registradas. <?php if ($esAdmin): ?>Haz clic en "Nueva Mesa" para crear una.<?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Vista de Plano del Local -->
        <div id="vista-plano" class="vista-mesas" style="display: none;">
            <div class="plano-local" id="plano-local">
                <h5 class="text-center text-muted mb-4">
                    <i class="bi bi-diagram-3"></i> Plano del Local
                    <small class="d-block mt-2">Arrastra las mesas para organizarlas</small>
                </h5>
                <!-- Las mesas se cargarán aquí dinámicamente -->
            </div>
        </div>
    </div>

    <!-- Modal Detalles de Mesa -->
    <div class="modal fade" id="modalDetallesMesa" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-table"></i> Mesa <span id="modal-numero-mesa"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modal-contenido-mesa">
                    <!-- Contenido dinámico -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Nueva Mesa (Solo Admin) -->
    <?php if ($esAdmin): ?>
    <div class="modal fade" id="modalNuevaMesa" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-plus-circle"></i> Nueva Mesa
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="form-nueva-mesa">
                        <div class="mb-3">
                            <label for="numero-mesa" class="form-label">Número de Mesa</label>
                            <input type="number" class="form-control" id="numero-mesa" required min="1">
                        </div>
                        <div class="mb-3">
                            <label for="capacidad-mesa" class="form-label">Capacidad</label>
                            <select class="form-select" id="capacidad-mesa">
                                <option value="2">2 personas</option>
                                <option value="4" selected>4 personas</option>
                                <option value="6">6 personas</option>
                                <option value="8">8 personas</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-success" onclick="crearNuevaMesa()">
                        <i class="bi bi-check-circle"></i> Crear Mesa
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/mesas.js"></script>
</body>
</html>
<?php $conexion->close(); ?>
