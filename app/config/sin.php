<?php
/**
 * Configuración para Facturación Electrónica - SIN Bolivia
 */

// Datos de la Empresa
define('EMPRESA_NIT', '1234567890'); // Cambiar por NIT real
define('EMPRESA_RAZON_SOCIAL', 'ESPRESSARTE S.R.L.');
define('EMPRESA_DIRECCION', 'Av. Principal #123, Zona Central');
define('EMPRESA_TELEFONO', '70000000');
define('EMPRESA_CIUDAD', 'La Paz');

// Configuración de Modalidad
define('MODALIDAD_FACTURACION', 'OFFLINE'); // OFFLINE u ONLINE

// API del SIN (Ambiente de Pruebas)
define('SIN_API_URL_TEST', 'https://pilotosiatservicios.impuestos.gob.bo/');
define('SIN_API_URL_PROD', 'https://siatservicios.impuestos.gob.bo/');

// Credenciales API (cuando se tenga)
define('SIN_API_TOKEN', ''); // Token de autenticación
define('SIN_CODIGO_SISTEMA', ''); // Código del sistema registrado en SIN

// Configuración de Facturación
define('ACTIVIDAD_ECONOMICA', '561030'); // Código CAEB - Restaurantes
define('LEYENDA_FACTURA', 'Esta factura contribuye al desarrollo del país. El uso ilícito será sancionado penalmente de acuerdo a Ley.');

// Directorio para PDFs
define('FACTURAS_PDF_DIR', __DIR__ . '/../facturas_pdf/');
if (!file_exists(FACTURAS_PDF_DIR)) {
    mkdir(FACTURAS_PDF_DIR, 0777, true);
}
?>
