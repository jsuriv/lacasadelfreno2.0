<?php
// Configuración
$host = 'localhost';
$user = 'root';
$pass = '';
$new_db = 'pdf_products_new';

echo "=== INICIALIZANDO NUEVA BASE DE DATOS ($new_db) ===\n";

try {
    // 1. Conectar a MySQL sin seleccionar DB
    $conn = new mysqli($host, $user, $pass);
    if ($conn->connect_error) {
        die("Error de conexión: " . $conn->connect_error);
    }
    echo "1. Conectado a MySQL.\n";

    // 2. Crear Base de Datos
    $sql = "CREATE DATABASE IF NOT EXISTS $new_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    if ($conn->query($sql) === TRUE) {
        echo "2. Base de datos '$new_db' creada/verificada.\n";
    } else {
        die("Error creando base de datos: " . $conn->error);
    }

    // 3. Seleccionar la DB
    $conn->select_db($new_db);

    // 4. Crear Tabla Products
    $sqlTable = "CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        codigo VARCHAR(50) NOT NULL,
        nombre VARCHAR(255) NOT NULL,
        descripcion TEXT,
        precio DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        imagen_url TEXT NOT NULL,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_codigo (codigo),
        INDEX idx_nombre (nombre)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    if ($conn->query($sqlTable) === TRUE) {
        echo "3. Tabla 'products' creada exitosamente.\n";
    } else {
        die("Error creando tabla: " . $conn->error);
    }

    echo "=== PROCESO COMPLETADO EXITOSAMENTE ===\n";
    
    $conn->close();

} catch (Exception $e) {
    echo "Excepción: " . $e->getMessage();
}
?>
