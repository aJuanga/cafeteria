<?php
require_once 'conexion.php';

// Obtener categorías
$categorias = $conexion->query("SELECT * FROM categorias WHERE estado = 'activo' ORDER BY nombre");

// Obtener productos con calificaciones
$productos = $conexion->query("SELECT p.*, c.nombre as categoria_nombre,
                               COALESCE(AVG(r.calificacion), 0) as promedio_calificacion,
                               COUNT(r.id_resena) as total_resenas
                               FROM productos p 
                               JOIN categorias c ON p.id_categoria = c.id_categoria 
                               LEFT JOIN resenas r ON p.id_producto = r.id_producto AND r.estado = 'aprobada'
                               WHERE p.estado = 'activo' 
                               GROUP BY p.id_producto
                               ORDER BY c.nombre, p.nombre");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menú - Espressarte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <link href="public/css/web.css" rel="stylesheet">
</head>
<body>
    <?php include 'views/components/navbar_web.php'; ?>

    <!-- Header -->
    <header class="menu-header">
        <div class="container">
            <h1 class="display-3 mb-3">Nuestro Menú</h1>
            <p class="lead">Explora nuestra selección de cafés, postres y más.</p>
        </div>
    </header>

    <!-- Menu Content -->
    <div class="container mb-5">
        <!-- Filters -->
        <div class="category-filter">
            <button class="btn btn-filter active" onclick="filterMenu('all', this)">Todos</button>
            <?php while($cat = $categorias->fetch_assoc()): ?>
                <button class="btn btn-filter" onclick="filterMenu('<?php echo $cat['id_categoria']; ?>', this)">
                    <?php echo $cat['nombre']; ?>
                </button>
            <?php endwhile; ?>
        </div>

        <!-- Product Grid -->
        <div class="row g-4" id="menuGrid">
            <?php while($prod = $productos->fetch_assoc()): ?>
            <div class="col-md-6 col-lg-4 menu-item" data-category="<?php echo $prod['id_categoria']; ?>">
                <div class="card product-card h-100">
                    <div class="row g-0 h-100">
                        <div class="col-4">
                            <div class="h-100 w-100 position-relative overflow-hidden">
                                <?php if($prod['imagen']): ?>
                                    <img src="public/img/productos/<?php echo $prod['imagen']; ?>" class="w-100 h-100 object-fit-cover position-absolute top-0 start-0" alt="<?php echo $prod['nombre']; ?>">
                                <?php else: ?>
                                    <div class="w-100 h-100 bg-light d-flex align-items-center justify-content-center position-absolute top-0 start-0">
                                        <i class="bi bi-cup-hot fs-1 text-muted"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-8">
                            <div class="card-body d-flex flex-column h-100 justify-content-center">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h5 class="card-title fw-bold mb-0"><?php echo $prod['nombre']; ?></h5>
                                    <span class="text-gold fw-bold">Bs. <?php echo number_format($prod['precio'], 2); ?></span>
                                </div>
                                <p class="card-text menu-item-desc mb-0 small text-muted">
                                    <?php echo $prod['descripcion'] ?? 'Deliciosa opción de nuestra carta.'; ?>
                                </p>
                                <div class="mt-2 d-flex justify-content-between align-items-center">
                                    <span class="badge bg-light text-dark border"><?php echo $prod['categoria_nombre']; ?></span>
                                    <div class="text-warning small">
                                        <?php 
                                        $rating = round($prod['promedio_calificacion']);
                                        for($i = 1; $i <= 5; $i++) {
                                            echo $i <= $rating ? '★' : '☆';
                                        }
                                        ?>
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <?php 
                                    $productUrl = urlencode("http://" . $_SERVER['HTTP_HOST'] . "/cafeteria/menu.php");
                                    $shareText = urlencode("Mira este producto: " . $prod['nombre'] . " en Espressarte");
                                    ?>
                                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $productUrl; ?>" target="_blank" class="btn btn-sm btn-outline-primary me-1" title="Compartir en Facebook">
                                        <i class="bi bi-facebook"></i>
                                    </a>
                                    <a href="https://twitter.com/intent/tweet?text=<?php echo $shareText; ?>&url=<?php echo $productUrl; ?>" target="_blank" class="btn btn-sm btn-outline-info me-1" title="Compartir en Twitter">
                                        <i class="bi bi-twitter"></i>
                                    </a>
                                    <a href="https://wa.me/?text=<?php echo $shareText; ?>%20<?php echo $productUrl; ?>" target="_blank" class="btn btn-sm btn-outline-success" title="Compartir en WhatsApp">
                                        <i class="bi bi-whatsapp"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        
        <div id="noResults" class="text-center py-5 d-none">
            <i class="bi bi-search fs-1 text-muted mb-3"></i>
            <h3>No encontramos productos en esta categoría</h3>
            <p class="text-muted">Intenta seleccionar otra categoría.</p>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h4 class="footer-title">Espressarte</h4>
                    <p class="text-white-50">El mejor café de la ciudad, preparado con pasión y servido con amor.</p>
                </div>
                <div class="col-md-4 mb-4">
                    <h5 class="text-white mb-3">Enlaces Rápidos</h5>
                    <a href="index.php#inicio" class="footer-link">Inicio</a>
                    <a href="menu.php" class="footer-link">Menú</a>
                    <a href="index.php#nosotros" class="footer-link">Nosotros</a>
                    <a href="login.php" class="footer-link">Acceso Personal</a>
                </div>
                <div class="col-md-4 mb-4">
                    <h5 class="text-white mb-3">Síguenos</h5>
                    <div class="d-flex gap-3">
                        <a href="#" class="text-white fs-4"><i class="bi bi-facebook"></i></a>
                        <a href="#" class="text-white fs-4"><i class="bi bi-instagram"></i></a>
                        <a href="#" class="text-white fs-4"><i class="bi bi-twitter"></i></a>
                    </div>
                </div>
            </div>
            <hr class="border-secondary my-4">
            <div class="text-center text-white-50">
                <small>&copy; <?php echo date('Y'); ?> Espressarte. Todos los derechos reservados.</small>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            if (window.scrollY > 50) {
                document.querySelector('.navbar-custom').style.padding = '0.5rem 0';
                document.querySelector('.navbar-custom').style.backgroundColor = 'rgba(44, 24, 16, 0.98)';
            } else {
                document.querySelector('.navbar-custom').style.padding = '1rem 0';
                document.querySelector('.navbar-custom').style.backgroundColor = 'rgba(44, 24, 16, 0.95)';
            }
        });

        // Filter functionality
        function filterMenu(categoryId, btn) {
            // Update active button
            document.querySelectorAll('.btn-filter').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            const items = document.querySelectorAll('.menu-item');
            let visibleCount = 0;

            items.forEach(item => {
                if (categoryId === 'all' || item.dataset.category === categoryId) {
                    item.classList.remove('d-none');
                    // Add animation class if needed
                    item.style.animation = 'fadeInUp 0.5s ease forwards';
                    visibleCount++;
                } else {
                    item.classList.add('d-none');
                }
            });

            // Show/hide no results message
            const noResults = document.getElementById('noResults');
            if (visibleCount === 0) {
                noResults.classList.remove('d-none');
            } else {
                noResults.classList.add('d-none');
            }
        }
    </script>
</body>
</html>
