-- Base de datos para el extractor de productos desde PDF
CREATE DATABASE IF NOT EXISTS pdf_products_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE pdf_products_db;

-- Tabla de productos
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(50) NOT NULL,
    aplicacion VARCHAR(255) NOT NULL,
    medida TEXT,
    precio DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    imagen_url TEXT NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_codigo (codigo),
    INDEX idx_aplicacion (aplicacion),
    INDEX idx_fecha_creacion (fecha_creacion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
