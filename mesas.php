<?php
session_start();
require_once 'funciones.php';
require_once 'conexion.php';

// Verificar si el usuario está logueado y tiene permisos
requerirLogin();

$esAdmin = esAdministrador();
$esMesero = esMesero();
$esCajero = esCajero();
$esPersonal = esPersonal();

// Solo personal puede acceder a esta página
if (!$esPersonal) {
    header('Location: dashboard.php?error=sin_permisos');
    exit();
}

// Obtener todas las mesas
$query = "SELECT m.*, u.nombre as mesero_nombre 
          FROM mesas m 
          LEFT JOIN usuarios u ON m.id_mesero = u.id_usuario 
          ORDER BY m.numero_mesa ASC";
$resultado = $conexion->query($query);

$mesas = array();
if ($resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        $mesas[] = $row;
    }
}

// Obtener lista de meseros para asignación
$query_meseros = "SELECT id_usuario, nombre as nombre_completo 
                  FROM usuarios 
                  WHERE rol = 'mesero' AND estado = 'activo' 
                  ORDER BY nombre";
$resultado_meseros = $conexion->query($query_meseros);

$meseros = array();
if ($resultado_meseros->num_rows > 0) {
    while ($row = $resultado_meseros->fetch_assoc()) {
        $meseros[] = $row;
    }
}

$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Mesas - Espressarte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .mesa-card {
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            height: 100%;
        }
        
        .mesa-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 16px rgba(0,0,0,0.15);
        }
        
        .mesa-card.libre {
            background: linear-gradient(135deg, #E8F5E9 0%, #C8E6C9 100%);
            border-color: #4CAF50;
        }
        
        .mesa-card.ocupada {
            background: linear-gradient(135deg, #FFEBEE 0%, #FFCDD2 100%);
            border-color: #F44336;
        }
        
        .mesa-card.reservada {
            background: linear-gradient(135deg, #FFF3E0 0%, #FFE0B2 100%);
            border-color: #FF9800;
        }
        
        .mesa-numero {
            font-size: 2.5rem;
            font-weight: 700;
            font-family: 'Playfair Display', serif;
            margin-bottom: 0.5rem;
        }
        
        .mesa-estado {
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 0.5rem;
        }
        
        .mesa-capacidad {
            font-size: 0.85rem;
            color: #666;
        }
        
        .mesa-mesero {
            font-size: 0.8rem;
            margin-top: 0.5rem;
            padding: 0.25rem 0.5rem;
            background: rgba(0,0,0,0.05);
            border-radius: 6px;
        }
        
        .filter-btn {
            margin: 0.25rem;
        }
    </style>
</head>
<body class="has-sidebar">
    <!-- Sidebar -->
    <?php include 'views/components/sidebar.php'; ?>

    <!-- Mobile Menu Toggle -->
    <button class="menu-toggle" id="menuToggle">
        <i class="bi bi-list"></i>
    </button>

    <!-- Main Content -->
    <div class="container-fluid mt-4">
        <div class="row mb-4">
            <div class="col-12">
                <h2 class="text-white mb-3">
                    <i class="bi bi-table"></i> Gestión de Mesas
                </h2>
                
                <!-- Filtros -->
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-center justify-content-between">
                            <div>
                                <button class="btn btn-sm btn-outline-success filter-btn" onclick="filtrarMesas('todas')">
                                    Todas (<?php echo count($mesas); ?>)
                                </button>
                                <button class="btn btn-sm btn-outline-success filter-btn" onclick="filtrarMesas('libre')">
                                    Libres (<?php echo count(array_filter($mesas, fn($m) => $m['estado'] == 'libre')); ?>)
                                </button>
                                <button class="btn btn-sm btn-outline-danger filter-btn" onclick="filtrarMesas('ocupada')">
                                    Ocupadas (<?php echo count(array_filter($mesas, fn($m) => $m['estado'] == 'ocupada')); ?>)
                                </button>
                                <button class="btn btn-sm btn-outline-warning filter-btn" onclick="filtrarMesas('reservada')">
                                    Reservadas (<?php echo count(array_filter($mesas, fn($m) => $m['estado'] == 'reservada')); ?>)
                                </button>
                            </div>
                            <?php if ($esAdmin): ?>
                            <div>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevaMesa">
                                    <i class="bi bi-plus-circle"></i> Nueva Mesa
                                </button>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Grid de Mesas -->
                <div class="row g-3" id="mesasGrid">
                    <?php foreach ($mesas as $mesa): ?>
                    <div class="col-md-3 col-sm-6 mesa-item" data-estado="<?php echo $mesa['estado']; ?>">
                        <div class="mesa-card <?php echo $mesa['estado']; ?>" 
                             onclick="abrirModalMesa(<?php echo htmlspecialchars(json_encode($mesa), ENT_QUOTES, 'UTF-8'); ?>)">
                            <div class="mesa-numero">
                                <i class="bi bi-table"></i> <?php echo $mesa['numero_mesa']; ?>
                            </div>
                            <div class="mesa-estado">
                                <?php echo ucfirst($mesa['estado']); ?>
                            </div>
                            <div class="mesa-capacidad">
                                <i class="bi bi-people"></i> Capacidad: <?php echo $mesa['capacidad']; ?> personas
                            </div>
                            <?php if ($mesa['mesero_nombre']): ?>
                            <div class="mesa-mesero">
                                <i class="bi bi-person-badge"></i> <?php echo htmlspecialchars($mesa['mesero_nombre']); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Gestionar Mesa -->
    <div class="modal fade" id="modalGestionarMesa" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Gestionar Mesa <span id="mesaNumeroModal"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="app/controllers/processors/procesar_mesa.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="id_mesa" id="mesaId">
                        <input type="hidden" name="accion" value="actualizar">
                        
                        <div class="mb-3">
                            <label class="form-label">Estado</label>
                            <select class="form-select" name="estado" id="mesaEstado" required>
                                <option value="libre">Libre</option>
                                <option value="ocupada">Ocupada</option>
                                <option value="reservada">Reservada</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Asignar Mesero</label>
                            <select class="form-select" name="id_mesero" id="mesaMesero">
                                <option value="">Sin asignar</option>
                                <?php foreach ($meseros as $mesero): ?>
                                <option value="<?php echo $mesero['id_usuario']; ?>">
                                    <?php echo htmlspecialchars($mesero['nombre_completo']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal para Nueva Mesa (Solo Admin) -->
    <?php if ($esAdmin): ?>
    <div class="modal fade" id="modalNuevaMesa" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nueva Mesa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="app/controllers/processors/procesar_mesa.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="accion" value="crear">
                        
                        <div class="mb-3">
                            <label class="form-label">Número de Mesa</label>
                            <input type="number" class="form-control" name="numero_mesa" min="1" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Capacidad</label>
                            <input type="number" class="form-control" name="capacidad" min="1" max="20" value="4" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Crear Mesa</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function filtrarMesas(estado) {
            const items = document.querySelectorAll('.mesa-item');
            items.forEach(item => {
                if (estado === 'todas' || item.dataset.estado === estado) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }

        function abrirModalMesa(mesa) {
            document.getElementById('mesaId').value = mesa.id_mesa;
            document.getElementById('mesaNumeroModal').textContent = '#' + mesa.numero_mesa;
            document.getElementById('mesaEstado').value = mesa.estado;
            document.getElementById('mesaMesero').value = mesa.id_mesero || '';
            
            const modal = new bootstrap.Modal(document.getElementById('modalGestionarMesa'));
            modal.show();
        }
    </script>
</body>
</html>
