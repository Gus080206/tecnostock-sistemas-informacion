CREATE DATABASE IF NOT EXISTS tecnostock
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE tecnostock;

-- 1. Usuarios (encargado de inventario)
CREATE TABLE IF NOT EXISTS usuarios (
  id_usuario INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  correo VARCHAR(120) NOT NULL UNIQUE,
  clave VARCHAR(255) NOT NULL,
  estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
  fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 2. Categorías de accesorios tecnológicos
CREATE TABLE IF NOT EXISTS categorias (
  id_categoria INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL UNIQUE,
  descripcion VARCHAR(255) NULL,
  estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo'
);

-- 3. Productos
CREATE TABLE IF NOT EXISTS productos (
  id_producto INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(30) NOT NULL UNIQUE,
  nombre VARCHAR(120) NOT NULL,
  descripcion VARCHAR(255) NULL,
  precio DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  stock_actual INT NOT NULL DEFAULT 0,
  stock_minimo INT NOT NULL DEFAULT 0,
  estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
  id_categoria INT NOT NULL,
  fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_producto_precio CHECK (precio >= 0),
  CONSTRAINT chk_producto_stock_actual CHECK (stock_actual >= 0),
  CONSTRAINT chk_producto_stock_minimo CHECK (stock_minimo >= 0),
  CONSTRAINT fk_producto_categoria
    FOREIGN KEY (id_categoria) REFERENCES categorias(id_categoria)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
);

-- 4. Movimientos de inventario (entradas y salidas)
CREATE TABLE IF NOT EXISTS movimientos (
  id_movimiento INT AUTO_INCREMENT PRIMARY KEY,
  fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tipo ENUM('entrada', 'salida') NOT NULL,
  cantidad INT NOT NULL,
  observacion VARCHAR(255) NULL,
  id_producto INT NOT NULL,
  id_usuario INT NOT NULL,
  CONSTRAINT chk_movimiento_cantidad CHECK (cantidad > 0),
  CONSTRAINT fk_movimiento_producto
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT fk_movimiento_usuario
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
);

-- Datos iniciales de prueba
-- Contraseña de prueba en texto plano para el usuario: Admin1234!
-- (Reemplaza el hash si generas uno propio con password_hash('Admin1234!', PASSWORD_DEFAULT) en PHP)
INSERT IGNORE INTO usuarios (nombre, correo, clave, estado) VALUES
('Encargado TecnoStock', 'inventario@tecnostock.cl', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'activo');

INSERT IGNORE INTO categorias (nombre, descripcion, estado) VALUES
('Accesorios', 'Cables, adaptadores, hubs y soportes', 'activo'),
('Almacenamiento', 'Pendrives, SSD externos y tarjetas de memoria', 'activo'),
('Periféricos', 'Mouse, teclados, audífonos y webcams', 'activo');

INSERT IGNORE INTO productos (codigo, nombre, descripcion, precio, stock_actual, stock_minimo, estado, id_categoria) VALUES
('TEC-001', 'Mouse inalámbrico óptico', 'Mouse USB 2.4 GHz ergonómico', 12990.00, 15, 5, 'activo', 3),
('TEC-002', 'Cable USB-C a USB-C 2m', 'Cable de carga rápida y transferencia de datos', 6990.00, 2, 6, 'activo', 1),
('TEC-003', 'SSD externo 1TB USB 3.2', 'Unidad portátil de estado sólido', 74990.00, 8, 3, 'activo', 2);