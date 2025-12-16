<?php
/**
 * Autoloader para el sistema de cafetería
 * Carga automáticamente las clases necesarias
 */

// Definir rutas base
define('APP_PATH', dirname(__DIR__));
define('ROOT_PATH', dirname(APP_PATH));

// Incluir archivo de conexión a base de datos
require_once APP_PATH . '/config/database.php';

// Función de autoload para controladores y modelos
spl_autoload_register(function ($class_name) {
    $paths = [
        APP_PATH . '/controllers/' . $class_name . '.php',
        APP_PATH . '/models/' . $class_name . '.php',
        APP_PATH . '/helpers/' . $class_name . '.php',
    ];
    
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// Cargar funciones auxiliares si existen
if (file_exists(APP_PATH . '/helpers/functions.php')) {
    require_once APP_PATH . '/helpers/functions.php';
}
?>
