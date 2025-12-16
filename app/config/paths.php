<?php
/**
 * Definición de rutas del sistema
 * Para facilitar la migración y mantener compatibilidad
 */

// Rutas de la aplicación
define('APP_ROOT', dirname(dirname(__DIR__)));
define('APP_DIR', dirname(__DIR__));
define('CONTROLLERS_DIR', APP_DIR . '/controllers');
define('MODELS_DIR', APP_DIR . '/models');
define('HELPERS_DIR', APP_DIR . '/helpers');
define('CONFIG_DIR', APP_DIR . '/config');
define('VIEWS_DIR', APP_ROOT . '/views');
define('PUBLIC_DIR', APP_ROOT . '/public');
define('DATABASE_DIR', APP_ROOT . '/database');
define('STORAGE_DIR', APP_ROOT . '/storage');

// Función helper para incluir archivos de configuración
function require_config($file) {
    $path = CONFIG_DIR . '/' . $file . '.php';
    if (file_exists($path)) {
        require_once $path;
    }
}

// Función helper para incluir controladores
function require_controller($file) {
    $path = CONTROLLERS_DIR . '/' . $file . '.php';
    if (file_exists($path)) {
        require_once $path;
    }
}

// Función helper para incluir modelos
function require_model($file) {
    $path = MODELS_DIR . '/' . $file . '.php';
    if (file_exists($path)) {
        require_once $path;
    }
}
?>
