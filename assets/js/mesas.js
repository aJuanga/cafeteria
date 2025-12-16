/**
 * Sistema de Gestión de Mesas - JavaScript
 * Funcionalidades en tiempo real
 */

// Variables globales
let mesasData = [];
let intervalActualizacion = null;
let intervalContadores = null;
let mesaSeleccionada = null;

// Configuración
const CONFIG = {
    intervaloActualizacion: 10000, // 10 segundos
    intervaloContadores: 1000,     // 1 segundo
    urlBase: '../../controllers/MesaController.php'
};

/**
 * Inicialización al cargar la página
 */
$(document).ready(function() {
    inicializarSistema();
    configurarEventos();
    iniciarActualizacionAutomatica();
});

/**
 * Inicializar sistema
 */
function inicializarSistema() {
    cargarMesas();
    configurarVistas();
}

/**
 * Configurar eventos
 */
function configurarEventos() {
    // Cambio de vista
    $('#btn-vista-grid').click(function() {
        mostrarVistaGrid();
    });

    $('#btn-vista-plano').click(function() {
        mostrarVistaPlano();
    });

    // Formulario nueva mesa
    $('#form-nueva-mesa').submit(function(e) {
        e.preventDefault();
        crearNuevaMesa();
    });
}

/**
 * Configurar vistas
 */
function configurarVistas() {
    // Vista activa por defecto: grid
    $('#vista-grid').show();
    $('#vista-plano').hide();
}

/**
 * Mostrar vista de cuadrícula
 */
function mostrarVistaGrid() {
    $('#vista-grid').show();
    $('#vista-plano').hide();
    $('#btn-vista-grid').addClass('active');
    $('#btn-vista-plano').removeClass('active');
}

/**
 * Mostrar vista de plano
 */
function mostrarVistaPlano() {
    $('#vista-grid').hide();
    $('#vista-plano').show();
    $('#btn-vista-grid').removeClass('active');
    $('#btn-vista-plano').addClass('active');
    cargarPlanoLocal();
}

/**
 * Cargar todas las mesas
 */
function cargarMesas() {
    $.ajax({
        url: CONFIG.urlBase,
        type: 'GET',
        data: { accion: 'obtener_todas' },
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(response) {
            if (response.success) {
                mesasData = response.data;
                actualizarEstadisticas();
                actualizarContadores();
            }
        },
        error: function(xhr, status, error) {
            // Error al cargar mesas
        }
    });
}

/**
 * Actualizar estadísticas
 */
function actualizarEstadisticas() {
    $.ajax({
        url: CONFIG.urlBase,
        type: 'GET',
        data: { accion: 'obtener_estadisticas' },
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(response) {
            if (response.success) {
                const stats = response.data;
                // Actualizar contadores en la interfaz
                $('.border-success .text-success').first().text(stats.libres || 0);
                $('.border-danger .text-danger').first().text(stats.ocupadas || 0);
                $('.border-warning .text-warning').first().text(stats.reservadas || 0);
                $('.border-secondary .text-secondary').first().text(stats.en_limpieza || 0);
            }
        }
    });
}

/**
 * Actualizar contadores de tiempo de ocupación
 */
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

/**
 * Calcular tiempo transcurrido desde una fecha
 */
function calcularTiempoTranscurrido(fechaInicio) {
    const inicio = new Date(fechaInicio);
    const ahora = new Date();
    const diferencia = Math.floor((ahora - inicio) / 1000); // En segundos

    return diferencia;
}

/**
 * Formatear tiempo en HH:MM:SS
 */
function formatearTiempo(segundos) {
    const horas = Math.floor(segundos / 3600);
    const minutos = Math.floor((segundos % 3600) / 60);
    const segs = segundos % 60;

    return String(horas).padStart(2, '0') + ':' +
           String(minutos).padStart(2, '0') + ':' +
           String(segs).padStart(2, '0');
}

/**
 * Abrir detalles de mesa
 */
function abrirDetallesMesa(idMesa) {
    mesaSeleccionada = idMesa;

    $.ajax({
        url: CONFIG.urlBase,
        type: 'GET',
        data: { accion: 'obtener_por_id', id: idMesa },
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(response) {
            if (response.success) {
                const mesa = response.data;
                mostrarDetallesMesa(mesa);
            } else {
                mostrarAlerta('Error', response.message, 'error');
            }
        },
        error: function() {
            mostrarAlerta('Error', 'No se pudo cargar la información de la mesa', 'error');
        }
    });
}

/**
 * Mostrar detalles de mesa en modal
 */
function mostrarDetallesMesa(mesa) {
    $('#modal-numero-mesa').text(mesa.numero_mesa);

    const estadosIconos = {
        'libre': '<i class="bi bi-check-circle text-success"></i>',
        'ocupada': '<i class="bi bi-x-circle text-danger"></i>',
        'reservada': '<i class="bi bi-bookmark text-warning"></i>',
        'en_limpieza': '<i class="bi bi-droplet text-secondary"></i>'
    };

    const estadosTexto = {
        'libre': 'Libre',
        'ocupada': 'Ocupada',
        'reservada': 'Reservada',
        'en_limpieza': 'En Limpieza'
    };

    let contenido = `
        <div class="mb-3">
            <h5>Información de la Mesa</h5>
            <table class="table table-sm">
                <tr>
                    <th>Estado:</th>
                    <td>${estadosIconos[mesa.estado]} ${estadosTexto[mesa.estado]}</td>
                </tr>
                <tr>
                    <th>Capacidad:</th>
                    <td><i class="bi bi-people"></i> ${mesa.capacidad} personas</td>
                </tr>
                ${mesa.nombre_mesero ? `
                <tr>
                    <th>Mesero:</th>
                    <td><i class="bi bi-person"></i> ${mesa.nombre_mesero}</td>
                </tr>
                ` : ''}
                ${mesa.tiempo_ocupacion ? `
                <tr>
                    <th>Tiempo de ocupación:</th>
                    <td><i class="bi bi-clock"></i> ${mesa.tiempo_ocupacion}</td>
                </tr>
                ` : ''}
            </table>
        </div>

        <div class="mb-3">
            <h6>Acciones</h6>
            <div class="d-grid gap-2">
    `;

    // Botones según el estado
    if (mesa.estado === 'libre') {
        contenido += `
            <button class="btn btn-success" onclick="abrirMesa(${mesa.id_mesa})">
                <i class="bi bi-door-open"></i> Abrir Mesa
            </button>
            <button class="btn btn-warning" onclick="reservarMesa(${mesa.id_mesa})">
                <i class="bi bi-bookmark"></i> Reservar Mesa
            </button>
        `;
    } else if (mesa.estado === 'ocupada') {
        contenido += `
            <button class="btn btn-primary" onclick="irAPuntoVenta(${mesa.id_mesa})">
                <i class="bi bi-cart"></i> Ir a Punto de Venta
            </button>
            <button class="btn btn-info" onclick="mostrarTransferirMesa(${mesa.id_mesa})">
                <i class="bi bi-arrow-left-right"></i> Transferir Mesa
            </button>
            <button class="btn btn-secondary" onclick="marcarLimpieza(${mesa.id_mesa})">
                <i class="bi bi-droplet"></i> Marcar para Limpieza
            </button>
            <button class="btn btn-danger" onclick="cerrarMesa(${mesa.id_mesa})">
                <i class="bi bi-door-closed"></i> Cerrar Mesa
            </button>
        `;
    } else if (mesa.estado === 'reservada') {
        contenido += `
            <button class="btn btn-success" onclick="abrirMesa(${mesa.id_mesa})">
                <i class="bi bi-door-open"></i> Abrir Mesa
            </button>
            <button class="btn btn-secondary" onclick="liberarMesa(${mesa.id_mesa})">
                <i class="bi bi-x-circle"></i> Liberar Mesa
            </button>
        `;
    } else if (mesa.estado === 'en_limpieza') {
        contenido += `
            <button class="btn btn-success" onclick="liberarMesa(${mesa.id_mesa})">
                <i class="bi bi-check-circle"></i> Limpieza Completada
            </button>
        `;
    }

    contenido += `
            </div>
        </div>
    `;

    $('#modal-contenido-mesa').html(contenido);
    $('#modalDetallesMesa').modal('show');
}

/**
 * Crear nueva mesa
 */
function crearNuevaMesa() {
    const numeroMesa = $('#numero-mesa').val();
    const capacidad = $('#capacidad-mesa').val();

    if (!numeroMesa) {
        mostrarAlerta('Error', 'Por favor ingresa el número de mesa', 'error');
        return;
    }

    $.ajax({
        url: CONFIG.urlBase,
        type: 'POST',
        data: {
            accion: 'crear',
            numero_mesa: numeroMesa,
            capacidad: capacidad
        },
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(response) {
            if (response.success) {
                mostrarAlerta('Éxito', response.message, 'success');
                $('#modalNuevaMesa').modal('hide');
                $('#form-nueva-mesa')[0].reset();
                setTimeout(function() {
                    location.reload();
                }, 1500);
            } else {
                mostrarAlerta('Error', response.message, 'error');
            }
        },
        error: function() {
            mostrarAlerta('Error', 'No se pudo crear la mesa', 'error');
        }
    });
}

/**
 * Abrir mesa
 */
function abrirMesa(idMesa) {
    $.ajax({
        url: CONFIG.urlBase,
        type: 'POST',
        data: {
            accion: 'abrir_mesa',
            id_mesa: idMesa
        },
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(response) {
            if (response.success) {
                mostrarAlerta('Éxito', response.message, 'success');
                $('#modalDetallesMesa').modal('hide');
                setTimeout(function() {
                    location.reload();
                }, 1500);
            } else {
                mostrarAlerta('Error', response.message, 'error');
            }
        }
    });
}

/**
 * Cerrar mesa
 */
function cerrarMesa(idMesa) {
    if (!confirm('¿Estás seguro de cerrar esta mesa?')) {
        return;
    }

    $.ajax({
        url: CONFIG.urlBase,
        type: 'POST',
        data: {
            accion: 'cerrar_mesa',
            id_mesa: idMesa
        },
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(response) {
            if (response.success) {
                mostrarAlerta('Éxito', response.message, 'success');
                $('#modalDetallesMesa').modal('hide');
                setTimeout(function() {
                    location.reload();
                }, 1500);
            } else {
                mostrarAlerta('Error', response.message, 'error');
            }
        }
    });
}

/**
 * Reservar mesa
 */
function reservarMesa(idMesa) {
    $.ajax({
        url: CONFIG.urlBase,
        type: 'POST',
        data: {
            accion: 'reservar_mesa',
            id_mesa: idMesa
        },
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(response) {
            if (response.success) {
                mostrarAlerta('Éxito', response.message, 'success');
                $('#modalDetallesMesa').modal('hide');
                setTimeout(function() {
                    location.reload();
                }, 1500);
            } else {
                mostrarAlerta('Error', response.message, 'error');
            }
        }
    });
}

/**
 * Liberar mesa (cambiar a libre)
 */
function liberarMesa(idMesa) {
    $.ajax({
        url: CONFIG.urlBase,
        type: 'POST',
        data: {
            accion: 'cambiar_estado',
            id_mesa: idMesa,
            estado: 'libre'
        },
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(response) {
            if (response.success) {
                mostrarAlerta('Éxito', response.message, 'success');
                $('#modalDetallesMesa').modal('hide');
                setTimeout(function() {
                    location.reload();
                }, 1500);
            } else {
                mostrarAlerta('Error', response.message, 'error');
            }
        }
    });
}

/**
 * Marcar mesa en limpieza
 */
function marcarLimpieza(idMesa) {
    $.ajax({
        url: CONFIG.urlBase,
        type: 'POST',
        data: {
            accion: 'marcar_limpieza',
            id_mesa: idMesa
        },
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(response) {
            if (response.success) {
                mostrarAlerta('Éxito', response.message, 'success');
                $('#modalDetallesMesa').modal('hide');
                setTimeout(function() {
                    location.reload();
                }, 1500);
            } else {
                mostrarAlerta('Error', response.message, 'error');
            }
        }
    });
}

/**
 * Mostrar formulario para transferir mesa
 */
function mostrarTransferirMesa(idMesa) {
    // Obtener lista de meseros
    $.ajax({
        url: CONFIG.urlBase,
        type: 'GET',
        data: { accion: 'obtener_meseros' },
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(response) {
            if (response.success) {
                const meseros = response.data;
                let opciones = '<option value="">Seleccionar mesero...</option>';

                meseros.forEach(function(mesero) {
                    opciones += `<option value="${mesero.id_usuario}">${mesero.nombre}</option>`;
                });

                const contenido = `
                    <div class="mb-3">
                        <label class="form-label">Transferir a:</label>
                        <select class="form-select" id="select-mesero-transferir">
                            ${opciones}
                        </select>
                    </div>
                    <button class="btn btn-primary w-100" onclick="ejecutarTransferencia(${idMesa})">
                        <i class="bi bi-arrow-left-right"></i> Transferir
                    </button>
                `;

                $('#modal-contenido-mesa').html(contenido);
            }
        }
    });
}

/**
 * Ejecutar transferencia de mesa
 */
function ejecutarTransferencia(idMesa) {
    const idMeseroNuevo = $('#select-mesero-transferir').val();

    if (!idMeseroNuevo) {
        mostrarAlerta('Error', 'Por favor selecciona un mesero', 'error');
        return;
    }

    $.ajax({
        url: CONFIG.urlBase,
        type: 'POST',
        data: {
            accion: 'transferir_mesa',
            id_mesa: idMesa,
            id_mesero_nuevo: idMeseroNuevo
        },
        dataType: 'json',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function(response) {
            if (response.success) {
                mostrarAlerta('Éxito', response.message, 'success');
                $('#modalDetallesMesa').modal('hide');
                setTimeout(function() {
                    location.reload();
                }, 1500);
            } else {
                mostrarAlerta('Error', response.message, 'error');
            }
        }
    });
}

/**
 * Ir al punto de venta con la mesa seleccionada
 */
function irAPuntoVenta(idMesa) {
    window.location.href = '../../punto_venta.php?mesa=' + idMesa;
}

/**
 * Cargar plano del local
 */
function cargarPlanoLocal() {
    const plano = $('#plano-local');
    plano.find('.mesa-plano').remove(); // Limpiar mesas anteriores

    mesasData.forEach(function(mesa, index) {
        // Posicionamiento inicial en grid
        const fila = Math.floor(index / 4);
        const columna = index % 4;
        const top = 80 + (fila * 120);
        const left = 50 + (columna * 150);

        const claseEstado = 'mesa-' + mesa.estado;
        const forma = mesa.capacidad <= 2 ? '' : 'mesa-plano-rect';

        const elementoMesa = $(`
            <div class="mesa-plano ${claseEstado} ${forma}"
                 style="top: ${top}px; left: ${left}px;"
                 data-mesa-id="${mesa.id_mesa}"
                 onclick="abrirDetallesMesa(${mesa.id_mesa})">
                <div style="font-size: 1.2rem; font-weight: bold;">
                    ${mesa.numero_mesa}
                </div>
                <div style="font-size: 0.7rem;">
                    ${mesa.capacidad}p
                </div>
            </div>
        `);

        plano.append(elementoMesa);

        // Hacer draggable (arrastrable)
        elementoMesa.draggable({
            containment: '#plano-local',
            cursor: 'move',
            stop: function(event, ui) {
                // Aquí podrías guardar la posición en localStorage
                // o en la base de datos para recordar el layout
            }
        });
    });
}

/**
 * Iniciar actualización automática
 */
function iniciarActualizacionAutomatica() {
    // Actualizar mesas cada X segundos
    intervalActualizacion = setInterval(function() {
        cargarMesas();
        actualizarEstadisticas();
    }, CONFIG.intervaloActualizacion);

    // Actualizar contadores cada segundo
    intervalContadores = setInterval(function() {
        actualizarContadores();
    }, CONFIG.intervaloContadores);
}

/**
 * Detener actualización automática
 */
function detenerActualizacionAutomatica() {
    if (intervalActualizacion) {
        clearInterval(intervalActualizacion);
    }
    if (intervalContadores) {
        clearInterval(intervalContadores);
    }
}

/**
 * Mostrar alerta
 */
function mostrarAlerta(titulo, mensaje, tipo) {
    const iconos = {
        'success': 'bi-check-circle-fill',
        'error': 'bi-x-circle-fill',
        'warning': 'bi-exclamation-triangle-fill',
        'info': 'bi-info-circle-fill'
    };

    const colores = {
        'success': 'success',
        'error': 'danger',
        'warning': 'warning',
        'info': 'info'
    };

    const alerta = `
        <div class="alert alert-${colores[tipo]} alert-dismissible fade show position-fixed top-0 start-50 translate-middle-x mt-3"
             role="alert" style="z-index: 9999; min-width: 300px;">
            <i class="bi ${iconos[tipo]} me-2"></i>
            <strong>${titulo}:</strong> ${mensaje}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;

    $('body').append(alerta);

    setTimeout(function() {
        $('.alert').fadeOut(function() {
            $(this).remove();
        });
    }, 4000);
}

// Limpiar intervalos al cerrar/salir
$(window).on('beforeunload', function() {
    detenerActualizacionAutomatica();
});
