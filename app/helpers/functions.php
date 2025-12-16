<?php
/**
 * Funciones de utilidad para el sistema
 */

// Verificar si el usuario está logueado
function estaLogueado() {
    return isset($_SESSION['usuario_id']);
}

// Verificar si el cliente está logueado
function clienteLogueado() {
    return isset($_SESSION['cliente_id']);
}

// Verificar si el usuario es administrador
function esAdministrador() {
    return isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'administrador';
}

// Verificar si el usuario es mesero
function esMesero() {
    return isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'mesero';
}

// Verificar si el usuario es cajero
function esCajero() {
    return isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'cajero';
}

// Verificar si el usuario es cocinero
function esCocinero() {
    return isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'cocinero';
}

// Verificar si es personal (administrador, mesero, cajero o cocinero)
function esPersonal() {
    return esAdministrador() || esMesero() || esCajero() || esCocinero();
}

// Verificar si el usuario es cliente
function esCliente() {
    return isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'cliente';
}

// Redirigir si no está logueado
function requerirLogin() {
    if (!estaLogueado()) {
        header("Location: login_unificado.php?error=sesion_requerida");
        exit();
    }
}

// Redirigir si el cliente no está logueado
function requerirClienteLogin() {
    if (!clienteLogueado()) {
        header("Location: login_unificado.php?error=sesion_requerida");
        exit();
    }
}

// Redirigir si no es administrador
function requerirAdministrador() {
    requerirLogin();
    if (!esAdministrador()) {
        header("Location: dashboard.php?error=sin_permisos");
        exit();
    }
}

// Redirigir si no es personal (admin, mesero o cajero)
function requerirPersonal() {
    requerirLogin();
    if (!esPersonal()) {
        header("Location: dashboard.php?error=sin_permisos");
        exit();
    }
}

// Obtener el nombre del usuario logueado
function obtenerNombreUsuario() {
    return $_SESSION['usuario_nombre'] ?? 'Usuario';
}

// Obtener el rol del usuario logueado
function obtenerRolUsuario() {
    return $_SESSION['usuario_rol'] ?? 'mesero';
}

// Obtener el nombre del cliente logueado
function obtenerNombreCliente() {
    return $_SESSION['cliente_nombre'] ?? 'Cliente';
}

// Obtener puntos del cliente
function obtenerPuntosCliente() {
    return $_SESSION['cliente_puntos'] ?? 0;
}
