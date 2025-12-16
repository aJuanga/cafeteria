<?php
session_start();
require_once 'funciones.php';
require_once 'conexion.php';
require_once 'models/Mesa.php';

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
    <title>Gestión de Mesas - Espressarte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="public/css/mesero.css">
</head>
<body>
    <!-- Top Navbar (Desktop) -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark d-none d-md-block">
        <div class="container-fluid">
            <a class="navbar-brand" href="views/reportes/dashboard.php">
                <i class="bi bi-cup-hot"></i> Espressarte
            </a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="gestion_mesas.php">Mesas</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="punto_venta.php">Punto de Venta</a>
                    </li>
                </ul>
                <span class="navbar-text text-white">
                    <?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?> (<?php echo ucfirst($rol); ?>)
                </span>
                <a href="cerrar_sesion.php" class="btn btn-outline-light btn-sm ms-3">Salir</a>
            </div>
        </div>
    </nav>

    <!-- Mobile Header -->
    <div class="d-md-none bg-dark text-white p-3 d-flex justify-content-between align-items-center">
        <h5 class="m-0">Mesas</h5>
        <span><?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?></span>
    </div>

    <!-- Contenido Principal -->
    <div class="container-fluid mt-4 mb-5">
        <!-- Controles y Estadísticas -->
        <div class="row mb-4">
            <div class="col-12 d-flex justify-content-between align-items-center mb-3">
                <div class="btn-group" role="group">
                    <button type="button" class="btn btn-outline-primary active" id="btn-vista-grid">
                        <i class="bi bi-grid-3x3"></i> <span class="d-none d-md-inline">Cuadrícula</span>
                    </button>
                    <button type="button" class="btn btn-outline-primary" id="btn-vista-plano">
                        <i class="bi bi-diagram-3"></i> <span class="d-none d-md-inline">Plano</span>
                    </button>
                </div>
                <?php if ($esAdmin): ?>
                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalNuevaMesa">
                    <i class="bi bi-plus-lg"></i> <span class="d-none d-md-inline">Nueva Mesa</span>
                </button>
                <?php endif; ?>
            </div>

            <!-- Stats Cards (Scrollable on mobile) -->
            <div class="col-12">
                <div class="d-flex flex-nowrap overflow-auto pb-2" style="gap: 10px;">
                    <div class="card estadisticas-card flex-shrink-0" style="min-width: 120px;">
                        <div class="card-body text-center p-2">
                            <h3 class="text-success mb-0"><?php echo $estadisticas['libres'] ?? 0; ?></h3>
                            <small class="text-muted">Libres</small>
                        </div>
                    </div>
                    <div class="card estadisticas-card flex-shrink-0" style="min-width: 120px;">
                        <div class="card-body text-center p-2">
                            <h3 class="text-danger mb-0"><?php echo $estadisticas['ocupadas'] ?? 0; ?></h3>
                            <small class="text-muted">Ocupadas</small>
                        </div>
                    </div>
                    <div class="card estadisticas-card flex-shrink-0" style="min-width: 120px;">
                        <div class="card-body text-center p-2">
                            <h3 class="text-warning mb-0"><?php echo $estadisticas['reservadas'] ?? 0; ?></h3>
                            <small class="text-muted">Reservadas</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Vista de Cuadrícula de Mesas -->
        <div id="vista-grid" class="vista-mesas">
            <div class="row" id="grid-mesas">
                <?php if ($mesas && count($mesas) > 0): ?>
                    <?php foreach ($mesas as $mesa): ?>
                        <div class="col-6 col-md-4 col-lg-3 mb-3" data-mesa-id="<?php echo $mesa['id_mesa']; ?>">
                            <div class="card mesa-card mesa-<?php echo $mesa['estado']; ?>"
                                 onclick="abrirDetallesMesa(<?php echo $mesa['id_mesa']; ?>)">
                                <div class="mesa-number">
                                    <?php echo $mesa['numero_mesa']; ?>
                                </div>
                                <div class="mesa-info">
                                    <div><i class="bi bi-people-fill"></i> <?php echo $mesa['capacidad']; ?></div>
                                    <?php if ($mesa['nombre_mesero']): ?>
                                        <div class="small mt-1 text-truncate" style="max-width: 100px;">
                                            <i class="bi bi-person"></i> <?php echo htmlspecialchars($mesa['nombre_mesero']); ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($mesa['estado'] == 'ocupada' && $mesa['hora_apertura']): ?>
                                        <div class="tiempo-ocupacion" id="tiempo-mesa-<?php echo $mesa['id_mesa']; ?>">
                                            00:00
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <span class="estado-badge">
                                    <?php echo ucfirst($mesa['estado']); ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12 text-center mt-5">
                        <p class="text-muted">No hay mesas registradas.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Vista de Plano del Local -->
        <div id="vista-plano" class="vista-mesas" style="display: none;">
            <div class="plano-local" id="plano-local">
                <h6 class="text-center text-muted mb-4 d-md-none">Vista de plano mejor en escritorio</h6>
                <!-- Las mesas se cargarán aquí dinámicamente -->
            </div>
        </div>
    </div>

    <!-- Bottom Navigation (Mobile) -->
    <div class="bottom-nav d-md-none">
        <a href="gestion_mesas.php" class="nav-item-mobile active">
            <i class="bi bi-grid-fill"></i> Mesas
        </a>
        <a href="punto_venta.php" class="nav-item-mobile">
            <i class="bi bi-cart"></i> Venta
        </a>
        <a href="views/cocina/index.php" class="nav-item-mobile">
            <i class="bi bi-egg-fried"></i> Cocina
        </a>
        <a href="cerrar_sesion.php" class="nav-item-mobile text-danger">
            <i class="bi bi-box-arrow-right"></i> Salir
        </a>
    </div>

    <!-- Modal Detalles de Mesa -->
    <div class="modal fade" id="modalDetallesMesa" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Mesa <span id="modal-numero-mesa"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modal-contenido-mesa">
                    <!-- Contenido dinámico -->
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
                    <h5 class="modal-title">Nueva Mesa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="form-nueva-mesa">
                        <div class="mb-3">
                            <label class="form-label">Número</label>
                            <input type="number" class="form-control" id="numero-mesa" required min="1">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Capacidad</label>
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
                    <button type="button" class="btn btn-primary" onclick="crearNuevaMesa()">Guardar</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Re-using the same logic but ensuring it works with new classes
        const CONFIG = {
            intervaloActualizacion: 10000,
            intervaloContadores: 1000,
            urlBase: 'controllers/MesaController.php'
        };

        let mesasData = [];

        $(document).ready(function() {
            cargarMesas();
            configurarVistas();
            iniciarActualizacionAutomatica();
        });

        function configurarVistas() {
            $('#btn-vista-grid').click(function() {
                $('#vista-grid').show();
                $('#vista-plano').hide();
                $(this).addClass('active');
                $('#btn-vista-plano').removeClass('active');
            });

            $('#btn-vista-plano').click(function() {
                $('#vista-grid').hide();
                $('#vista-plano').show();
                $(this).addClass('active');
                $('#btn-vista-grid').removeClass('active');
                cargarPlanoLocal();
            });
        }

        function cargarMesas() {
            $.ajax({
                url: CONFIG.urlBase,
                type: 'GET',
                data: { accion: 'obtener_todas' },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        mesasData = response.data;
                        actualizarEstadisticas();
                        actualizarContadores();
                        // If we were dynamically rendering grid, we would do it here.
                        // But we are using PHP for initial render. 
                        // For full SPA feel, we should re-render grid here.
                    }
                }
            });
        }

        function actualizarEstadisticas() {
            $.ajax({
                url: CONFIG.urlBase,
                type: 'GET',
                data: { accion: 'obtener_estadisticas' },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        const stats = response.data;
                        $('.text-success').first().text(stats.libres || 0);
                        $('.text-danger').first().text(stats.ocupadas || 0);
                        $('.text-warning').first().text(stats.reservadas || 0);
                    }
                }
            });
        }

        function actualizarContadores() {
            mesasData.forEach(function(mesa) {
                if (mesa.estado === 'ocupada' && mesa.hora_apertura) {
                    const tiempoTranscurrido = calcularTiempoTranscurrido(mesa.hora_apertura);
                    const elementoTiempo = $('#tiempo-mesa-' + mesa.id_mesa);
                    if (elementoTiempo.length) {
                        elementoTiempo.text(formatearTiempo(tiempoTranscurrido));
                    }
                }
            });
        }

        function calcularTiempoTranscurrido(fechaInicio) {
            const inicio = new Date(fechaInicio);
            const ahora = new Date();
            return Math.floor((ahora - inicio) / 1000);
        }

        function formatearTiempo(segundos) {
            const horas = Math.floor(segundos / 3600);
            const minutos = Math.floor((segundos % 3600) / 60);
            const segs = segundos % 60;
            return String(horas).padStart(2, '0') + ':' +
                   String(minutos).padStart(2, '0');
        }

        function abrirDetallesMesa(idMesa) {
            $.ajax({
                url: CONFIG.urlBase,
                type: 'GET',
                data: { accion: 'obtener_por_id', id: idMesa },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        mostrarDetallesMesa(response.data);
                    }
                }
            });
        }

        function mostrarDetallesMesa(mesa) {
            $('#modal-numero-mesa').text(mesa.numero_mesa);
            
            let contenido = `
                <div class="text-center mb-3">
                    <div class="badge bg-secondary mb-2">${mesa.estado.toUpperCase()}</div>
                    <h5><i class="bi bi-people"></i> ${mesa.capacidad} Personas</h5>
                </div>
                <div class="d-grid gap-2">
            `;

            if (mesa.estado === 'libre') {
                contenido += `
                    <button class="btn btn-success" onclick="abrirMesa(${mesa.id_mesa})">Abrir Mesa</button>
                    <button class="btn btn-warning" onclick="reservarMesa(${mesa.id_mesa})">Reservar</button>
                `;
            } else if (mesa.estado === 'ocupada') {
                contenido += `
                    <button class="btn btn-primary" onclick="irAPuntoVenta(${mesa.id_mesa})">Ir a Caja</button>
                    <button class="btn btn-secondary" onclick="marcarLimpieza(${mesa.id_mesa})">Limpieza</button>
                    <button class="btn btn-danger" onclick="cerrarMesa(${mesa.id_mesa})">Cerrar Mesa</button>
                `;
            } else if (mesa.estado === 'reservada') {
                contenido += `
                    <button class="btn btn-success" onclick="abrirMesa(${mesa.id_mesa})">Ocupar</button>
                    <button class="btn btn-secondary" onclick="liberarMesa(${mesa.id_mesa})">Liberar</button>
                `;
            } else if (mesa.estado === 'en_limpieza') {
                contenido += `
                    <button class="btn btn-success" onclick="liberarMesa(${mesa.id_mesa})">Disponible</button>
                `;
            }

            contenido += `</div>`;
            $('#modal-contenido-mesa').html(contenido);
            $('#modalDetallesMesa').modal('show');
        }

        // Action functions (placeholders for brevity, assuming backend exists)
        function abrirMesa(id) { callAction('abrir_mesa', {id_mesa: id}); }
        function cerrarMesa(id) { if(confirm('¿Cerrar mesa?')) callAction('cerrar_mesa', {id_mesa: id}); }
        function reservarMesa(id) { callAction('reservar_mesa', {id_mesa: id}); }
        function liberarMesa(id) { callAction('cambiar_estado', {id_mesa: id, estado: 'libre'}); }
        function marcarLimpieza(id) { callAction('marcar_limpieza', {id_mesa: id}); }
        function irAPuntoVenta(id) { window.location.href = 'punto_venta.php?mesa=' + id; }
        
        function callAction(action, data) {
            data.accion = action;
            $.ajax({
                url: CONFIG.urlBase,
                type: 'POST',
                data: data,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        $('#modalDetallesMesa').modal('hide');
                        location.reload();
                    } else {
                        alert(response.message);
                    }
                }
            });
        }

        function crearNuevaMesa() {
            const numero = $('#numero-mesa').val();
            const cap = $('#capacidad-mesa').val();
            callAction('crear', {numero_mesa: numero, capacidad: cap});
        }

        function cargarPlanoLocal() {
            const plano = $('#plano-local');
            plano.find('.mesa-plano').remove();
            mesasData.forEach(function(mesa, index) {
                // Simple auto-layout for demo if no coords
                const fila = Math.floor(index / 4);
                const columna = index % 4;
                const top = 80 + (fila * 120);
                const left = 50 + (columna * 150);
                
                const el = $(`
                    <div class="mesa-plano mesa-${mesa.estado} ${mesa.capacidad > 4 ? 'mesa-plano-rect' : ''}"
                         style="top: ${top}px; left: ${left}px;"
                         onclick="abrirDetallesMesa(${mesa.id_mesa})">
                        <div>${mesa.numero_mesa}</div>
                        <small>${mesa.capacidad}p</small>
                    </div>
                `);
                plano.append(el);
                el.draggable({ containment: '#plano-local' });
            });
        }

        function iniciarActualizacionAutomatica() {
            setInterval(() => { cargarMesas(); actualizarEstadisticas(); }, CONFIG.intervaloActualizacion);
            setInterval(actualizarContadores, CONFIG.intervaloContadores);
        }
    </script>
</body>
</html>
