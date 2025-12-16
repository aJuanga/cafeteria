<?php
session_start();
require_once 'conexion.php';
require_once 'funciones.php';
require_once 'app/controllers/AuthController.php';

$auth = new AuthController($conexion);
$auth->checkRole(['administrador', 'cajero', 'mesero']);

// Fetch categories and products
$categorias = $conexion->query("SELECT * FROM categorias WHERE estado = 'activo'");
$productos = $conexion->query("SELECT * FROM productos WHERE estado = 'activo'");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Punto de Venta - Espressarte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="public/css/pos.css" rel="stylesheet">
</head>
<body class="has-sidebar">
    <!-- Sidebar -->
    <?php include 'views/components/sidebar.php'; ?>

    <!-- Mobile Menu Toggle -->
    <button class="menu-toggle" id="menuToggle">
        <i class="bi bi-list"></i>
    </button>

    <div class="pos-container">
        <!-- Product Grid -->
        <div class="product-grid-container d-flex flex-column flex-grow-1">
            <div class="category-tabs">
                <button class="btn btn-primary btn-category" onclick="filterCategory('all')">Todos</button>
                <?php while($cat = $categorias->fetch_assoc()): ?>
                    <button class="btn btn-outline-secondary btn-category" onclick="filterCategory('<?php echo $cat['id_categoria']; ?>')">
                        <?php echo $cat['nombre']; ?>
                    </button>
                <?php endwhile; ?>
            </div>
            
            <div class="product-grid">
                <?php while($prod = $productos->fetch_assoc()): ?>
                <div class="product-card" data-category="<?php echo $prod['id_categoria']; ?>" 
                     onclick='addToCart(<?php echo json_encode(["id" => $prod["id_producto"], "name" => $prod["nombre"], "price" => (float)$prod["precio"]]); ?>)'>
                    <div class="fw-bold"><?php echo $prod['nombre']; ?></div>
                    <div class="product-price">Bs. <?php echo $prod['precio']; ?></div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Cart Panel -->
        <div class="cart-panel">
            <div class="p-3 bg-dark text-white d-flex justify-content-between align-items-center">
                <h5 class="m-0">Pedido Actual</h5>
                <a href="dashboard.php" class="btn btn-sm btn-outline-light" title="Volver al panel principal">
                    <i class="bi bi-arrow-left"></i> Volver
                </a>
            </div>
            
            <div class="cart-items" id="cartItems">
                <!-- Items will be added here by JS -->
                <div class="text-center mt-5" style="color: #6c757d;">
                    <i class="bi bi-cart-x" style="font-size: 3rem; opacity: 0.5;"></i>
                    <p class="fw-bold">Carrito vacío</p>
                    <p class="small">Selecciona productos para comenzar</p>
                </div>
            </div>

            <div class="cart-total">
                <div class="d-flex justify-content-between mb-2">
                    <span>Total:</span>
                    <span class="total-amount">Bs. <span id="totalAmount">0.00</span></span>
                </div>
                <button class="btn btn-success w-100 py-3 fw-bold" style="font-size: 1.2rem;" onclick="openPaymentModal()">
                    <i class="bi bi-cash-coin"></i> COBRAR
                </button>
            </div>
        </div>
    </div>

    <!-- Empty Cart Modal -->
    <div class="modal fade" id="emptyCartModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title">
                        <i class="bi bi-cart-x"></i> Carrito Vacío
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center py-4">
                    <div class="mb-3">
                        <i class="bi bi-cart-x text-warning" style="font-size: 5rem;"></i>
                    </div>
                    <h4 class="mb-3">No hay productos en el carrito</h4>
                    <p class="text-muted">Agrega productos para poder realizar una venta</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-warning w-100" data-bs-dismiss="modal">Entendido</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Error Modal -->
    <div class="modal fade" id="errorModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-exclamation-triangle-fill"></i> Error
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <div class="mb-3">
                        <i class="bi bi-x-circle text-danger" style="font-size: 4rem;"></i>
                    </div>
                    <h5 id="errorMessage">Error</h5>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger w-100" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div class="modal fade" id="successModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-check-circle-fill"></i> Venta Exitosa
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <div class="mb-3">
                        <i class="bi bi-check-circle text-success" style="font-size: 4rem;"></i>
                    </div>
                    <h4>¡Venta Procesada!</h4>
                    <div class="mt-4">
                        <table class="table table-borderless">
                            <tr>
                                <td class="text-end fw-bold">Total:</td>
                                <td class="text-start">Bs. <span id="successTotal">0.00</span></td>
                            </tr>
                            <tr>
                                <td class="text-end fw-bold">Recibido:</td>
                                <td class="text-start">Bs. <span id="successRecibido">0.00</span></td>
                            </tr>
                            <tr class="border-top">
                                <td class="text-end fw-bold">Cambio:</td>
                                <td class="text-start text-success fs-4 fw-bold">Bs. <span id="successCambio">0.00</span></td>
                            </tr>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-success w-100" data-bs-dismiss="modal">Aceptar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Modal -->
    <div class="modal fade" id="paymentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Procesar Pago</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Total a Pagar</label>
                        <h2 class="text-center">Bs. <span id="modalTotal">0.00</span></h2>
                    </div>
                    <div class="mb-3">
                        <label>Monto Recibido (Efectivo)</label>
                        <input type="number" id="paymentInput" class="form-control form-control-lg text-center" step="0.01" min="0">
                    </div>
                    <div class="mb-3 text-center">
                        <label>Cambio</label>
                        <h3 id="changeDisplay">0.00</h3>
                    </div>
                    
                    <div class="numpad">
                        <button class="btn btn-light btn-numpad" onclick="appendCalc('1')">1</button>
                        <button class="btn btn-light btn-numpad" onclick="appendCalc('2')">2</button>
                        <button class="btn btn-light btn-numpad" onclick="appendCalc('3')">3</button>
                        <button class="btn btn-light btn-numpad" onclick="appendCalc('4')">4</button>
                        <button class="btn btn-light btn-numpad" onclick="appendCalc('5')">5</button>
                        <button class="btn btn-light btn-numpad" onclick="appendCalc('6')">6</button>
                        <button class="btn btn-light btn-numpad" onclick="appendCalc('7')">7</button>
                        <button class="btn btn-light btn-numpad" onclick="appendCalc('8')">8</button>
                        <button class="btn btn-light btn-numpad" onclick="appendCalc('9')">9</button>
                        <button class="btn btn-danger btn-numpad" onclick="clearCalc()">C</button>
                        <button class="btn btn-light btn-numpad" onclick="appendCalc('0')">0</button>
                        <button class="btn btn-light btn-numpad" onclick="appendCalc('.')">.</button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="processPayment()">Confirmar Pago</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="public/js/pos.js"></script>
</body>
</html>
