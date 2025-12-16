<?php
session_start();
require_once __DIR__ . '/../../funciones.php';
require_once __DIR__ . '/../../conexion.php';
require_once __DIR__ . '/../../models/Pedido.php';
require_once __DIR__ . '/../../models/Mesa.php';

// Verificar si el usuario está logueado y es personal
requerirPersonal();

$esAdmin = esAdministrador();
$esMesero = esMesero();
$rol = obtenerRolUsuario();

// Obtener ID de mesa
$id_mesa = $_GET['mesa'] ?? 0;

if ($id_mesa == 0) {
    header('Location: ../../gestion_mesas.php');
    exit;
}

// Obtener información de la mesa
$mesaModel = new Mesa($conexion);
$mesa = $mesaModel->obtenerPorId($id_mesa);

if (!$mesa) {
    header('Location: ../../gestion_mesas.php');
    exit;
}

// Obtener pedido activo si existe
$pedidoModel = new Pedido($conexion);
$pedidoActivo = $pedidoModel->obtenerActivoPorMesa($id_mesa);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tomar Pedido - Mesa <?php echo $mesa['numero_mesa']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        .producto-card {
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        .producto-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            border-color: #007bff;
        }
        .producto-imagen {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 10px;
        }
        .carrito-item {
            border-bottom: 1px solid #eee;
            padding: 10px 0;
        }
        .carrito-total {
            font-size: 1.5rem;
            font-weight: bold;
            color: #28a745;
        }
        .cantidad-control {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .categoria-tabs .nav-link {
            border-radius: 20px;
            margin: 0 5px;
        }
        .categoria-tabs .nav-link.active {
            background: #007bff;
            color: white;
        }
        .btn-cantidad {
            width: 35px;
            height: 35px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        #cart-container {
            position: sticky;
            top: 20px;
        }
        .producto-precio {
            font-size: 1.2rem;
            font-weight: bold;
            color: #28a745;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="../../dashboard.php">
                <i class="bi bi-cup-hot"></i> Cafetería
            </a>
            <div class="navbar-text text-white">
                <i class="bi bi-table"></i> Mesa <?php echo $mesa['numero_mesa']; ?>
                <span class="badge bg-info ms-2"><?php echo $mesa['capacidad']; ?> personas</span>
            </div>
            <div class="d-flex">
                <span class="navbar-text text-white me-3">
                    <i class="bi bi-person"></i> <?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?>
                </span>
                <a href="../../gestion_mesas.php" class="btn btn-outline-light btn-sm">
                    <i class="bi bi-arrow-left"></i> Volver a Mesas
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="row">
            <!-- Columna del Menú -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-book"></i> Menú Digital
                        </h5>
                    </div>
                    <div class="card-body">
                        <!-- Tabs de Categorías -->
                        <ul class="nav nav-pills mb-4 categoria-tabs" id="categoriaTabs" role="tablist">
                            <!-- Se cargarán dinámicamente -->
                        </ul>

                        <!-- Contenido de Productos -->
                        <div class="tab-content" id="productosContent">
                            <div class="row" id="productos-grid">
                                <!-- Los productos se cargarán aquí -->
                                <div class="col-12 text-center py-5">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Cargando...</span>
                                    </div>
                                    <p class="mt-2">Cargando menú...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Columna del Carrito -->
            <div class="col-md-4">
                <div id="cart-container">
                    <div class="card">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0">
                                <i class="bi bi-cart3"></i> Pedido Actual
                            </h5>
                        </div>
                        <div class="card-body">
                            <div id="cart-items" style="max-height: 400px; overflow-y: auto;">
                                <p class="text-muted text-center">
                                    <i class="bi bi-cart-x" style="font-size: 3rem;"></i><br>
                                    Carrito vacío
                                </p>
                            </div>

                            <hr>

                            <!-- Subtotal y Descuento -->
                            <div class="mb-2">
                                <div class="d-flex justify-content-between">
                                    <span>Subtotal:</span>
                                    <span id="cart-subtotal">Bs. 0.00</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span>Descuento:</span>
                                    <div class="input-group input-group-sm" style="width: 120px;">
                                        <span class="input-group-text">Bs.</span>
                                        <input type="number" class="form-control" id="input-descuento"
                                               min="0" step="0.01" value="0" placeholder="0.00">
                                    </div>
                                </div>
                            </div>

                            <hr>

                            <!-- Total -->
                            <div class="text-center mb-3">
                                <p class="mb-1">TOTAL</p>
                                <p class="carrito-total mb-0" id="cart-total">Bs. 0.00</p>
                            </div>

                            <!-- Botones de Acción -->
                            <div class="d-grid gap-2">
                                <button class="btn btn-primary" id="btn-enviar-cocina" disabled>
                                    <i class="bi bi-send"></i> Enviar a Cocina
                                </button>
                                <button class="btn btn-success" id="btn-cobrar" disabled>
                                    <i class="bi bi-cash"></i> Cobrar
                                </button>
                                <button class="btn btn-warning" id="btn-dividir" disabled>
                                    <i class="bi bi-scissors"></i> Dividir Cuenta
                                </button>
                                <button class="btn btn-danger" id="btn-cancelar" disabled>
                                    <i class="bi bi-x-circle"></i> Cancelar Pedido
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Promociones Disponibles -->
                    <div class="card mt-3">
                        <div class="card-header bg-warning">
                            <h6 class="mb-0">
                                <i class="bi bi-tag"></i> Promociones Disponibles
                            </h6>
                        </div>
                        <div class="card-body" id="promociones-list">
                            <small class="text-muted">Cargando promociones...</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Notas Especiales -->
    <div class="modal fade" id="modalNotas" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-pencil"></i> Notas Especiales
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p><strong id="producto-nombre-modal"></strong></p>
                    <div class="mb-3">
                        <label class="form-label">Cantidad:</label>
                        <div class="cantidad-control">
                            <button class="btn btn-secondary btn-cantidad" id="btn-restar-modal">
                                <i class="bi bi-dash"></i>
                            </button>
                            <input type="number" class="form-control text-center" id="cantidad-modal"
                                   min="1" value="1" style="width: 80px;">
                            <button class="btn btn-secondary btn-cantidad" id="btn-sumar-modal">
                                <i class="bi bi-plus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notas especiales:</label>
                        <textarea class="form-control" id="notas-producto" rows="3"
                                  placeholder="Ej: Sin azúcar, extra caliente, etc."></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Opciones rápidas:</label><br>
                        <button class="btn btn-outline-secondary btn-sm mb-1" onclick="agregarNotaRapida('Sin azúcar')">Sin azúcar</button>
                        <button class="btn btn-outline-secondary btn-sm mb-1" onclick="agregarNotaRapida('Extra caliente')">Extra caliente</button>
                        <button class="btn btn-outline-secondary btn-sm mb-1" onclick="agregarNotaRapida('Sin hielo')">Sin hielo</button>
                        <button class="btn btn-outline-secondary btn-sm mb-1" onclick="agregarNotaRapida('Para llevar')">Para llevar</button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="btn-agregar-producto-modal">
                        <i class="bi bi-plus-circle"></i> Agregar al Pedido
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Dividir Cuenta -->
    <div class="modal fade" id="modalDividir" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-scissors"></i> Dividir Cuenta
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>¿En cuántas partes deseas dividir la cuenta?</p>
                    <div class="mb-3">
                        <label class="form-label">Número de comensales:</label>
                        <input type="number" class="form-control" id="num-porciones" min="2" max="10" value="2">
                    </div>
                    <div id="division-preview"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-warning" id="btn-confirmar-division">
                        <i class="bi bi-check"></i> Dividir Cuenta
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Variables globales
        let pedidoActual = <?php echo $pedidoActivo ? json_encode($pedidoActivo) : 'null'; ?>;
        let carritoProductos = [];
        let menuProductos = {};
        let productoSeleccionado = null;

        const ID_MESA = <?php echo $id_mesa; ?>;
        const ID_USUARIO = <?php echo $_SESSION['usuario_id']; ?>;

        $(document).ready(function() {
            cargarMenu();
            cargarPromociones();

            if (pedidoActual) {
                cargarPedidoActivo();
            }

            configurarEventos();
        });

        function cargarMenu() {
            $.ajax({
                url: '../../controllers/PedidoController.php',
                type: 'GET',
                data: { accion: 'obtener_menu' },
                dataType: 'json',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function(response) {
                    if (response.success) {
                        mostrarMenu(response.data);
                    }
                }
            });
        }

        function mostrarMenu(menu) {
            let categoriasHTML = '';
            let productosHTML = '';
            let primeraCategoria = true;

            for (let categoria in menu) {
                const categoriaId = categoria.replace(/\s+/g, '-').toLowerCase();

                categoriasHTML += `
                    <li class="nav-item" role="presentation">
                        <button class="nav-link ${primeraCategoria ? 'active' : ''}"
                                id="${categoriaId}-tab"
                                data-bs-toggle="pill"
                                data-bs-target="#${categoriaId}"
                                type="button"
                                role="tab">
                            ${categoria}
                        </button>
                    </li>
                `;

                productosHTML += `<div class="tab-pane fade ${primeraCategoria ? 'show active' : ''}"
                                       id="${categoriaId}"
                                       role="tabpanel">
                                    <div class="row">`;

                menu[categoria].forEach(producto => {
                    menuProductos[producto.id_producto] = producto;

                    const imagenSrc = producto.imagen || '../../assets/img/producto-default.jpg';

                    productosHTML += `
                        <div class="col-md-4 mb-3">
                            <div class="card producto-card h-100" onclick="seleccionarProducto(${producto.id_producto})">
                                <img src="${imagenSrc}" class="card-img-top producto-imagen"
                                     alt="${producto.nombre}"
                                     onerror="this.src='../../assets/img/producto-default.jpg'">
                                <div class="card-body">
                                    <h6 class="card-title">${producto.nombre}</h6>
                                    <p class="card-text small text-muted">${producto.descripcion || ''}</p>
                                    <p class="producto-precio mb-0">Bs. ${parseFloat(producto.precio).toFixed(2)}</p>
                                </div>
                            </div>
                        </div>
                    `;
                });

                productosHTML += `</div></div>`;
                primeraCategoria = false;
            }

            $('#categoriaTabs').html(categoriasHTML);
            $('#productos-grid').html(productosHTML);
        }

        function seleccionarProducto(idProducto) {
            productoSeleccionado = menuProductos[idProducto];
            $('#producto-nombre-modal').text(productoSeleccionado.nombre);
            $('#cantidad-modal').val(1);
            $('#notas-producto').val('');
            $('#modalNotas').modal('show');
        }

        function agregarNotaRapida(nota) {
            const notasActuales = $('#notas-producto').val();
            const nuevasNotas = notasActuales ? notasActuales + ', ' + nota : nota;
            $('#notas-producto').val(nuevasNotas);
        }

        $('#btn-sumar-modal').click(function() {
            const cantidad = parseInt($('#cantidad-modal').val()) + 1;
            $('#cantidad-modal').val(cantidad);
        });

        $('#btn-restar-modal').click(function() {
            const cantidad = Math.max(1, parseInt($('#cantidad-modal').val()) - 1);
            $('#cantidad-modal').val(cantidad);
        });

        $('#btn-agregar-producto-modal').click(function() {
            const cantidad = parseInt($('#cantidad-modal').val());
            const notas = $('#notas-producto').val();

            agregarAlCarrito(productoSeleccionado, cantidad, notas);
            $('#modalNotas').modal('hide');
        });

        function agregarAlCarrito(producto, cantidad, notas) {
            // Buscar si el producto ya está en el carrito
            const indiceExistente = carritoProductos.findIndex(item =>
                item.id_producto === producto.id_producto && item.notas === notas
            );

            if (indiceExistente !== -1) {
                // Actualizar cantidad
                carritoProductos[indiceExistente].cantidad += cantidad;
            } else {
                // Agregar nuevo
                carritoProductos.push({
                    id_producto: producto.id_producto,
                    nombre: producto.nombre,
                    precio: parseFloat(producto.precio),
                    cantidad: cantidad,
                    notas: notas
                });
            }

            actualizarCarrito();
        }

        function actualizarCarrito() {
            let html = '';
            let subtotal = 0;

            if (carritoProductos.length === 0) {
                html = `<p class="text-muted text-center">
                           <i class="bi bi-cart-x" style="font-size: 3rem;"></i><br>
                           Carrito vacío
                       </p>`;
            } else {
                carritoProductos.forEach((item, index) => {
                    const itemSubtotal = item.precio * item.cantidad;
                    subtotal += itemSubtotal;

                    html += `
                        <div class="carrito-item">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="flex-grow-1">
                                    <strong>${item.nombre}</strong><br>
                                    <small class="text-muted">Bs. ${item.precio.toFixed(2)} x ${item.cantidad}</small>
                                    ${item.notas ? `<br><small class="text-info"><i class="bi bi-pencil"></i> ${item.notas}</small>` : ''}
                                </div>
                                <div class="text-end">
                                    <strong>Bs. ${itemSubtotal.toFixed(2)}</strong><br>
                                    <button class="btn btn-sm btn-outline-danger" onclick="eliminarDelCarrito(${index})">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                });
            }

            $('#cart-items').html(html);
            $('#cart-subtotal').text('Bs. ' + subtotal.toFixed(2));

            const descuento = parseFloat($('#input-descuento').val()) || 0;
            const total = Math.max(0, subtotal - descuento);
            $('#cart-total').text('Bs. ' + total.toFixed(2));

            // Habilitar/deshabilitar botones
            const tieneProductos = carritoProductos.length > 0;
            $('#btn-enviar-cocina').prop('disabled', !tieneProductos);
            $('#btn-cobrar').prop('disabled', !tieneProductos);
            $('#btn-dividir').prop('disabled', !tieneProductos);
            $('#btn-cancelar').prop('disabled', !pedidoActual);
        }

        function eliminarDelCarrito(index) {
            carritoProductos.splice(index, 1);
            actualizarCarrito();
        }

        $('#input-descuento').on('input', function() {
            actualizarCarrito();
        });

        function configurarEventos() {
            $('#btn-enviar-cocina').click(enviarACocina);
            $('#btn-cobrar').click(procesarCobro);
            $('#btn-dividir').click(mostrarDividirCuenta);
            $('#btn-cancelar').click(cancelarPedido);
        }

        async function enviarACocina() {
            if (carritoProductos.length === 0) return;

            try {
                // Crear o actualizar pedido
                let idPedido = pedidoActual ? pedidoActual.id_pedido : null;

                if (!idPedido) {
                    const responsePedido = await $.ajax({
                        url: '../../controllers/PedidoController.php',
                        type: 'POST',
                        data: {
                            accion: 'crear',
                            id_mesa: ID_MESA,
                            id_usuario: ID_USUARIO
                        },
                        dataType: 'json',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });

                    if (!responsePedido.success) {
                        throw new Error(responsePedido.message);
                    }

                    idPedido = responsePedido.data.id_pedido;
                    pedidoActual = { id_pedido: idPedido };
                }

                // Agregar productos
                for (const item of carritoProductos) {
                    await $.ajax({
                        url: '../../controllers/PedidoController.php',
                        type: 'POST',
                        data: {
                            accion: 'agregar_producto',
                            id_pedido: idPedido,
                            id_producto: item.id_producto,
                            cantidad: item.cantidad,
                            precio_unitario: item.precio,
                            notas: item.notas
                        },
                        dataType: 'json',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                }

                // Aplicar descuento si hay
                const descuento = parseFloat($('#input-descuento').val()) || 0;
                if (descuento > 0) {
                    await $.ajax({
                        url: '../../controllers/PedidoController.php',
                        type: 'POST',
                        data: {
                            accion: 'aplicar_descuento',
                            id_pedido: idPedido,
                            descuento: descuento
                        },
                        dataType: 'json',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                }

                // Generar comanda
                await $.ajax({
                    url: '../../controllers/PedidoController.php',
                    type: 'POST',
                    data: {
                        accion: 'generar_comanda',
                        id_pedido: idPedido
                    },
                    dataType: 'json',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });

                alert('✅ Pedido enviado a cocina exitosamente');
                carritoProductos = [];
                actualizarCarrito();
                cargarPedidoActivo();

            } catch (error) {
                alert('❌ Error: ' + error.message);
            }
        }

        function procesarCobro() {
            if (!pedidoActual) {
                alert('No hay pedido activo');
                return;
            }

            // Redirigir al punto de venta
            window.location.href = '../../punto_venta.php?mesa=' + ID_MESA + '&pedido=' + pedidoActual.id_pedido;
        }

        function mostrarDividirCuenta() {
            $('#modalDividir').modal('show');
        }

        $('#btn-confirmar-division').click(async function() {
            const numPorciones = parseInt($('#num-porciones').val());

            if (!pedidoActual || numPorciones < 2) return;

            try {
                const response = await $.ajax({
                    url: '../../controllers/PedidoController.php',
                    type: 'POST',
                    data: {
                        accion: 'dividir_cuenta',
                        id_pedido: pedidoActual.id_pedido,
                        num_porciones: numPorciones
                    },
                    dataType: 'json',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });

                if (response.success) {
                    alert('✅ Cuenta dividida en ' + numPorciones + ' partes');
                    $('#modalDividir').modal('hide');
                } else {
                    alert('❌ ' + response.message);
                }
            } catch (error) {
                alert('❌ Error al dividir la cuenta');
            }
        });

        async function cancelarPedido() {
            if (!confirm('¿Estás seguro de cancelar este pedido?')) return;

            const motivo = prompt('Motivo de cancelación:') || 'Sin motivo';

            try {
                const response = await $.ajax({
                    url: '../../controllers/PedidoController.php',
                    type: 'POST',
                    data: {
                        accion: 'cancelar',
                        id_pedido: pedidoActual.id_pedido,
                        motivo: motivo
                    },
                    dataType: 'json',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });

                if (response.success) {
                    alert('✅ Pedido cancelado');
                    window.location.href = '../../gestion_mesas.php';
                } else {
                    alert('❌ ' + response.message);
                }
            } catch (error) {
                alert('❌ Error al cancelar el pedido');
            }
        }

        function cargarPedidoActivo() {
            // Lógica para cargar un pedido existente
            // Se implementaría similar a enviarACocina
        }

        function cargarPromociones() {
            $.ajax({
                url: '../../controllers/PedidoController.php',
                type: 'GET',
                data: { accion: 'obtener_promociones' },
                dataType: 'json',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                success: function(response) {
                    if (response.success && response.data.length > 0) {
                        let html = '';
                        response.data.forEach(promo => {
                            html += `
                                <div class="mb-2">
                                    <strong>${promo.nombre}</strong><br>
                                    <small>${promo.descripcion}</small>
                                </div>
                            `;
                        });
                        $('#promociones-list').html(html);
                    } else {
                        $('#promociones-list').html('<small class="text-muted">No hay promociones activas</small>');
                    }
                }
            });
        }
    </script>
</body>
</html>
<?php $conexion->close(); ?>
