<?php
require_once 'conexion.php';

// Obtener productos destacados (por ejemplo, los 3 más vendidos o aleatorios)
$query_destacados = "SELECT * FROM productos WHERE estado = 'activo' ORDER BY RAND() LIMIT 3";
$destacados = $conexion->query($query_destacados);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espressarte - Café de Especialidad</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <link href="public/css/web.css" rel="stylesheet">
</head>
<body>
    <?php include 'views/components/navbar_web.php'; ?>

    <!-- Hero Section -->
    <section id="inicio" class="hero-section">
        <div class="hero-content container">
            <h1>El Arte del Buen Café</h1>
            <p>Descubre una experiencia única en cada taza. Granos seleccionados, tostado perfecto.</p>
            <a href="menu.php" class="btn btn-hero">Ver Menú</a>
        </div>
    </section>

    <!-- Features Section -->
    <section id="nosotros" class="features-section">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col-lg-8 mx-auto">
                    <h2 class="mb-3">Nuestra Pasión</h2>
                    <p class="text-muted lead">En Espressarte, no solo servimos café, creamos momentos. Nos dedicamos a seleccionar los mejores granos de Bolivia para ofrecerte una experiencia inigualable.</p>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4">
                    <div class="feature-card">
                        <i class="bi bi-cup-hot feature-icon"></i>
                        <h4>Café de Especialidad</h4>
                        <p class="text-muted">Granos seleccionados de altura, tostados artesanalmente para resaltar sus notas únicas.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <i class="bi bi-heart feature-icon"></i>
                        <h4>Hecho con Amor</h4>
                        <p class="text-muted">Nuestros baristas son artistas apasionados por crear la bebida perfecta para ti.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-card">
                        <i class="bi bi-shop feature-icon"></i>
                        <h4>Ambiente Acogedor</h4>
                        <p class="text-muted">Un espacio diseñado para que te relajes, trabajes o compartas con amigos.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Products -->
    <section class="py-5 bg-white">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="mb-2">Nuestros Favoritos</h2>
                <div class="d-flex justify-content-center">
                    <div style="width: 60px; height: 3px; background-color: var(--coffee-gold);"></div>
                </div>
            </div>
            <div class="row">
                <?php while($prod = $destacados->fetch_assoc()): ?>
                <div class="col-md-4 mb-4">
                    <div class="card product-card">
                        <div class="product-img-wrapper">
                            <?php if($prod['imagen']): ?>
                                <img src="public/img/productos/<?php echo $prod['imagen']; ?>" class="product-img" alt="<?php echo $prod['nombre']; ?>">
                            <?php else: ?>
                                <div class="d-flex align-items-center justify-content-center h-100 bg-light text-muted">
                                    <i class="bi bi-cup-hot" style="font-size: 3rem;"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-body text-center p-4">
                            <h5 class="card-title fw-bold"><?php echo $prod['nombre']; ?></h5>
                            <p class="product-price mb-3">Bs. <?php echo number_format($prod['precio'], 2); ?></p>
                            <a href="menu.php" class="btn btn-outline-dark rounded-pill px-4">Ver Detalles</a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <div class="text-center mt-4">
                <a href="menu.php" class="btn btn-link text-decoration-none text-gold fs-5">Ver todo el menú <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </section>

    <!-- Contact & Reservation Section -->
    <section id="contacto" class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-md-6 mb-4 mb-md-0">
                    <h2 class="mb-4">Visítanos</h2>
                    <div class="d-flex mb-3">
                        <div class="me-3"><i class="bi bi-geo-alt-fill fs-4 text-gold"></i></div>
                        <div>
                            <h5 class="mb-1">Dirección</h5>
                            <p class="text-muted mb-0">Av. 16 de Julio #1458, Zona San Pedro<br>La Paz, Bolivia</p>
                        </div>
                    </div>
                    <div class="d-flex mb-3">
                        <div class="me-3"><i class="bi bi-clock-fill fs-4 text-gold"></i></div>
                        <div>
                            <h5 class="mb-1">Horario</h5>
                            <p class="text-muted mb-0">Lunes a Viernes: 08:00 - 20:00<br>Sábados: 09:00 - 21:00<br>Domingos: 10:00 - 18:00</p>
                        </div>
                    </div>
                    <div class="d-flex">
                        <div class="me-3"><i class="bi bi-telephone-fill fs-4 text-gold"></i></div>
                        <div>
                            <h5 class="mb-1">Reservas Telefónicas</h5>
                            <p class="text-muted mb-0">+591 72345678</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <h4 class="mb-3">Reserva tu Mesa</h4>
                            <form action="app/controllers/processors/procesar_reserva_publica.php" method="POST">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <input type="text" name="nombre" class="form-control" placeholder="Tu Nombre" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <input type="tel" name="telefono" class="form-control" placeholder="Teléfono" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <input type="email" name="email" class="form-control" placeholder="Tu Email">
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <input type="datetime-local" name="fecha" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <input type="number" name="personas" class="form-control" placeholder="Personas" min="1" max="10" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <textarea name="notas" class="form-control" rows="2" placeholder="Notas especiales (cumpleaños, alergias...)"></textarea>
                                </div>
                                <button type="submit" class="btn btn-dark w-100">Solicitar Reserva</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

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
                    <a href="#inicio" class="footer-link">Inicio</a>
                    <a href="menu.php" class="footer-link">Menú</a>
                    <a href="#nosotros" class="footer-link">Nosotros</a>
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
    </script>
</body>
</html>
