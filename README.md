# ☕ Sistema de Gestión de Cafetería Espressarte

Sistema completo de gestión para cafetería con punto de venta, gestión de mesas, cocina, clientes y reportes.

![PHP](https://img.shields.io/badge/PHP-7.4+-blue.svg)
![MySQL](https://img.shields.io/badge/MySQL-5.7+-orange.svg)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-purple.svg)
![License](https://img.shields.io/badge/License-MIT-green.svg)

## 🚀 Características Principales

### 👥 Sistema de Roles
- **Administrador**: Control total del sistema
- **Cajero**: Ventas y gestión de clientes
- **Mesero**: Gestión de mesas y pedidos
- **Cocinero**: Panel de cocina con pedidos en tiempo real

### 💼 Módulos Implementados

#### 🏪 Punto de Venta (POS)
- Interfaz intuitiva tipo calculadora
- Filtros por categoría
- Carrito de compras dinámico
- Cálculo automático de cambio
- Validación de stock en tiempo real
- Soporte para clientes registrados y anónimos

#### 🍽️ Gestión de Mesas
- Estados: Libre, Ocupada, Reservada, En Limpieza
- Asignación de meseros
- Temporizador de ocupación
- Transferencia de mesas
- Visualización tipo grid

#### 🔥 Panel de Cocina
- Actualización automática cada 30 segundos
- Temporizador visual con colores (verde/amarillo/rojo)
- Estados: Pendiente → En Preparación → Listo
- Animación para pedidos urgentes (>20 min)
- Diseño responsive para tablets

#### 👤 Gestión de Clientes
- Sistema de puntos de fidelidad
- Historial de compras
- Portal web para clientes
- Validación de datos (CI, email, teléfono)

#### 📦 Inventario
- Productos con stock
- Categorías
- Materia prima (insumos)
- Control de precios

#### 📅 Sistema de Reservas
- Formulario público en landing page
- Validación de disponibilidad
- Asignación de mesas
- Estados: Pendiente, Confirmada, Cancelada, Completada

#### 📊 Reportes
- Ventas diarias por rango de fechas
- Top 10 productos más vendidos
- Control de inventario
- Estadísticas del dashboard

#### 🌐 Sitio Web Público
- Landing page moderna
- Menú digital con filtros
- Sistema de reseñas con calificaciones
- Formulario de reservas
- Galería de imágenes

## 🛠️ Requisitos del Sistema

- **PHP**: 7.4 o superior
- **MySQL**: 5.7 o superior / MariaDB 10.3+
- **Servidor Web**: Apache 2.4+ (XAMPP recomendado)
- **Navegador**: Chrome, Firefox, Edge (últimas versiones)

## 📦 Instalación

### 1. Clonar el Repositorio

```bash
git clone https://github.com/TU_USUARIO/cafeteria.git
cd cafeteria
```

### 2. Configurar Base de Datos

#### Crear la base de datos:
```bash
mysql -u root -p
```

```sql
CREATE DATABASE cafeteria_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cafeteria_db;
```

#### Importar estructura y datos:
```bash
# Estructura base
mysql -u root cafeteria_db < database/schema.sql

# Datos de ejemplo (opcional)
mysql -u root cafeteria_db < database/datos_ejemplo.sql

# Tablas adicionales
mysql -u root cafeteria_db < crear_tabla_resenas.sql
mysql -u root cafeteria_db < crear_tabla_reservas.sql

# Normalización y optimización
mysql -u root cafeteria_db < normalizacion_bd.sql
```

### 3. Configurar Conexión

Editar `app/config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'cafeteria_db');
```

### 4. Iniciar Servidor

```bash
# Si usas XAMPP
# Iniciar Apache y MySQL desde el panel de control

# O con PHP built-in server
php -S localhost:8000
```

### 5. Acceder al Sistema

- **Sistema Admin**: `http://localhost/cafeteria/login.php`
- **Portal Cliente**: `http://localhost/cafeteria/cliente_login.php`
- **Sitio Público**: `http://localhost/cafeteria/index.php`

## 👤 Usuarios de Prueba

### Personal
```
Administrador:
Email: admin@espressarte.com
Password: admin123

Cajero:
Email: cajero@espressarte.com
Password: cajero123

Mesero:
Email: mesero@espressarte.com
Password: mesero123

Cocinero:
Email: cocinero@espressarte.com
Password: cocinero123
```

### Cliente
```
Email: cliente@example.com
Password: cliente123
```

## 🏗️ Estructura del Proyecto

```
cafeteria/
├── app/
│   ├── config/              # Configuraciones
│   │   ├── database.php
│   │   └── security.php
│   ├── controllers/         # Controladores
│   │   ├── processors/      # Procesadores de formularios
│   │   ├── AuthController.php
│   │   ├── ReservaController.php
│   │   └── ...
│   ├── models/              # Modelos de datos
│   │   ├── Mesa.php
│   │   ├── Pedido.php
│   │   ├── Reserva.php
│   │   └── ...
│   └── helpers/             # Funciones auxiliares
│       ├── functions.php
│       ├── Validator.php
│       └── Sanitizer.php
├── assets/                  # CSS y JS del sistema
│   ├── css/
│   └── js/
├── public/                  # CSS y JS públicos
│   ├── css/
│   └── js/
├── views/                   # Vistas y componentes
│   ├── components/
│   │   ├── sidebar.php
│   │   └── navbar_web.php
│   ├── cocina/
│   └── ...
├── storage/                 # Archivos temporales
│   ├── sessions/
│   ├── cache/
│   └── logs/
├── database/                # Scripts SQL
│   ├── schema.sql
│   └── datos_ejemplo.sql
├── dashboard.php            # Dashboard principal
├── productos.php            # Gestión de productos
├── mesas.php                # Gestión de mesas
├── punto_venta.php          # Punto de venta
├── cocina.php               # Panel de cocina
├── clientes.php             # Gestión de clientes
├── ventas.php               # Historial de ventas
├── reportes.php             # Reportes
├── index.php                # Landing page
├── menu.php                 # Menú público
└── README.md                # Este archivo
```

## 🔒 Seguridad

### Implementaciones de Seguridad

✅ **Prepared Statements**: Todas las consultas SQL usan prepared statements
✅ **Password Hashing**: Contraseñas con `password_hash()` y `password_verify()`
✅ **Rate Limiting**: 5 intentos de login, bloqueo de 5 minutos
✅ **Session Management**: Timeout de 15 minutos, sesiones seguras
✅ **XSS Protection**: `htmlspecialchars()` en todos los outputs
✅ **CSRF Protection**: Tokens en formularios críticos
✅ **Input Validation**: Validación y sanitización de todos los inputs
✅ **Security Headers**: X-Frame-Options, X-XSS-Protection, etc.
✅ **Role-Based Access**: Control de acceso por roles

## 📊 Base de Datos

### Tablas Principales

- **usuarios**: Personal del sistema
- **clientes**: Clientes registrados
- **productos**: Catálogo de productos
- **categorias**: Categorías de productos
- **mesas**: Gestión de mesas
- **pedidos**: Pedidos realizados
- **detalle_pedido**: Productos por pedido
- **ventas**: Registro de ventas
- **materia_prima**: Insumos
- **proveedores**: Proveedores
- **orden_compra**: Órdenes de compra
- **transaccion_puntos**: Movimientos de puntos
- **reservas**: Reservas de mesas
- **resenas**: Reseñas de productos

### Normalización

Base de datos normalizada hasta **3FN** (Tercera Forma Normal):
- Triggers para mantener totales sincronizados
- Vistas para consultas optimizadas
- Índices en claves foráneas
- Procedimientos almacenados

## 🎨 Tecnologías Utilizadas

### Backend
- PHP 7.4+
- MySQL/MariaDB
- Session Management

### Frontend
- HTML5
- CSS3 (Custom + Bootstrap 5.3)
- JavaScript (Vanilla + Fetch API)
- Bootstrap Icons

### Librerías
- Bootstrap 5.3.0
- Bootstrap Icons 1.11.0
- Google Fonts (Playfair Display)

## 🚀 Características Técnicas

### Arquitectura
- **Patrón MVC**: Separación clara de responsabilidades
- **AJAX**: Comunicación asíncrona en POS
- **Responsive Design**: Funciona en desktop, tablet y móvil
- **Auto-refresh**: Panel de cocina se actualiza automáticamente
- **Real-time Updates**: Stock y disponibilidad en tiempo real

### Optimizaciones
- Índices en base de datos
- Triggers para cálculos automáticos
- Caché de sesiones
- Consultas optimizadas con JOINs
- Prepared statements reutilizables

## 📝 Uso del Sistema

### Flujo de Trabajo Típico

#### 1. Mesero - Atender Mesa
1. Login como mesero
2. Ir a "Mesas"
3. Abrir mesa → Cambiar estado a "Ocupada"
4. Ir a "Punto de Venta"
5. Agregar productos al carrito
6. Procesar venta (genera pedido)

#### 2. Cocinero - Preparar Pedido
1. Login como cocinero
2. Ir a "Cocina"
3. Ver pedido pendiente
4. Click "INICIAR PREPARACIÓN"
5. Cuando esté listo: "MARCAR LISTO"

#### 3. Mesero - Entregar y Cerrar
1. Ver pedido "Listo" en cocina
2. Entregar al cliente
3. Cerrar mesa en "Gestión de Mesas"

#### 4. Cliente Web - Hacer Reserva
1. Ir a página principal
2. Llenar formulario "Reserva tu Mesa"
3. Recibir confirmación
4. Admin confirma y asigna mesa

## 🐛 Solución de Problemas

### Error: "Can't connect to MySQL"
```bash
# Verificar que MySQL esté corriendo
net start MySQL

# O desde XAMPP Panel
```

### Error: "Table doesn't exist"
```bash
# Verificar tablas
mysql -u root cafeteria_db -e "SHOW TABLES"

# Reimportar si es necesario
mysql -u root cafeteria_db < database/schema.sql
```

### Error: "Session expired"
```php
// Aumentar timeout en app/config/security.php
ini_set('session.gc_maxlifetime', 3600); // 1 hora
```

### Stock negativo
```bash
# Ejecutar procedimiento de recalcular
mysql -u root cafeteria_db -e "CALL recalcular_todos_los_totales()"
```

## 🤝 Contribuir

1. Fork el proyecto
2. Crear rama de feature (`git checkout -b feature/AmazingFeature`)
3. Commit cambios (`git commit -m 'Add some AmazingFeature'`)
4. Push a la rama (`git push origin feature/AmazingFeature`)
5. Abrir Pull Request

## 📄 Licencia

Este proyecto está bajo la Licencia MIT. Ver archivo `LICENSE` para más detalles.

## 👨‍💻 Autor

**Sistema de Gestión Espressarte**
- Desarrollado con ❤️ para cafeterías

## 📧 Contacto

Para preguntas o soporte:
- Email: soporte@espressarte.com
- Issues: [GitHub Issues](https://github.com/TU_USUARIO/cafeteria/issues)

## 🙏 Agradecimientos

- Bootstrap por el framework CSS
- Bootstrap Icons por los iconos
- Comunidad PHP por las mejores prácticas
- XAMPP por el entorno de desarrollo

---

⭐ Si te gusta el proyecto, dale una estrella en GitHub!
