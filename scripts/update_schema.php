<?php
// Configuración
$host = 'localhost';
$user = 'root';
$pass = '';
$db_name = 'pdf_products_new';

echo "=== ACTUALIZANDO ESQUEMA DE BASE DE DATOS ($db_name) ===\n";

try {
    $conn = new mysqli($host, $user, $pass, $db_name);
    if ($conn->connect_error) {
        die("Error de conexión: " . $conn->connect_error);
    }
    
    // Eliminar tabla anterior para recrearla limpia con los nuevos campos
    $conn->query("DROP TABLE IF EXISTS products");
    echo "1. Tabla antigua eliminada.\n";

    // Crear Tabla con nuevos nombres de columna
    // nombre -> aplicacion
    // descripcion -> medida
    $sqlTable = "CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        codigo VARCHAR(50) NOT NULL,
        aplicacion VARCHAR(255) NOT NULL,
        medida TEXT,
        precio DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
        imagen_url TEXT NOT NULL,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_codigo (codigo),
        INDEX idx_aplicacion (aplicacion)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    if ($conn->query($sqlTable) === TRUE) {
        echo "2. Tabla 'products' recreada con campos 'aplicacion' y 'medida'.\n";
    } else {
        die("Error creando tabla: " . $conn->error);
    }

    echo "=== PROCESO COMPLETADO ===\n";
    $conn->close();

} catch (Exception $e) {
    echo "Excepción: " . $e->getMessage();
}
?>
