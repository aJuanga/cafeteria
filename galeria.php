<?php
require_once 'conexion.php';

// Obtener productos con imágenes
$productos = $conexion->query("SELECT p.*, c.nombre as categoria_nombre, 
                               COALESCE(AVG(r.calificacion), 0) as promedio_calificacion,
                               COUNT(r.id_resena) as total_resenas
                               FROM productos p 
                               LEFT JOIN categorias c ON p.id_categoria = c.id_categoria 
                               LEFT JOIN resenas r ON p.id_producto = r.id_producto AND r.estado = 'aprobada'
                               WHERE p.estado = 'activo' AND p.imagen IS NOT NULL
                               GROUP BY p.id_producto
                               ORDER BY p.fecha_creacion DESC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Galería - Espressarte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&display=swap" rel="stylesheet">
    <link href="public/css/web.css" rel="stylesheet">
    <style>
        .gallery-item {
            position: relative;
            overflow: hidden;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        .gallery-item img {
            width: 100%;
            height: 300px;
            object-fit: cover;
            transition: transform 0.3s;
        }
        .gallery-item:hover img {
            transform: scale(1.1);
        }
        .gallery-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);
            color: white;
            padding: 20px;
        }
        .rating-stars {
            color: #ffc107;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-custom fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="bi bi-cup-hot-fill me-2"></i>Espressarte</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item"><a class="nav-link" href="index.php">Inicio</a></li>
                    <li class="nav-item"><a class="nav-link" href="menu.php">Menú</a></li>
                    <li class="nav-item"><a class="nav-link active" href="galeria.php">Galería</a></li>
                    <li class="nav-item ms-lg-3">
                        <a href="login.php" class="nav-link btn-login">Acceso Personal</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Header -->
    <div style="height: 100px;"></div>
    <div class="container my-5">
        <h1 class="text-center mb-5">Nuestra Galería</h1>
        
        <div class="row">
            <?php while($prod = $productos->fetch_assoc()): ?>
            <div class="col-md-4">
                <div class="gallery-item">
                    <img src="public/img/productos/<?php echo $prod['imagen']; ?>" alt="<?php echo $prod['nombre']; ?>">
                    <div class="gallery-overlay">
                        <h5 class="mb-1"><?php echo $prod['nombre']; ?></h5>
                        <div class="rating-stars mb-2">
                            <?php 
                            $rating = round($prod['promedio_calificacion']);
                            for($i = 1; $i <= 5; $i++) {
                                echo $i <= $rating ? '★' : '☆';
                            }
                            ?>
                            <small class="text-white-50">(<?php echo $prod['total_resenas']; ?>)</small>
                        </div>
                        <p class="small mb-0"><?php echo $prod['categoria_nombre']; ?></p>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <!-- Footer -->
    <footer style="background-color: var(--coffee-dark); color: var(--cream); padding: 40px 0;">
        <div class="container text-center">
            <small>&copy; <?php echo date('Y'); ?> Espressarte. Todos los derechos reservados.</small>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
