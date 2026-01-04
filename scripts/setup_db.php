<?php
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Diagnóstico y Reparación de Base de Datos</title>
    <style>
        body { font-family: sans-serif; background: #0a0a0b; color: #fff; padding: 20px; line-height: 1.6; }
        .card { background: #121214; padding: 20px; border-radius: 10px; max-width: 800px; margin: 0 auto; border: 1px solid rgba(255, 215, 0, 0.2); box-shadow: 0 0 20px rgba(0,0,0,0.5); }
        .success { color: #ffd700; font-weight: bold; }
        .error { color: #f87171; font-weight: bold; }
        .step { margin-bottom: 15px; border-bottom: 1px solid #222; padding-bottom: 15px; }
        h1 { color: #ffd700; margin-top: 0; }
    </style>
</head>
<body>
    <div class="card">
        <h1>🔧 Diagnóstico y Reparación Automática</h1>
        
        <?php
        $host = 'localhost';
        $user = 'root';
        $pass = '';
        $dbname = 'pdf_products_db';
        
        // PASO 1: Conexión a MySQL
        echo "<div class='step'>1. Conectando a MySQL (usuario: '$user')... ";
        $conn = new mysqli($host, $user, $pass);
        
        if ($conn->connect_error) {
            echo "<span class='error'>FALLÓ</span><br>";
            echo "Error: " . $conn->connect_error . "<br>";
            echo "👉 <strong>Solución:</strong> Verifica que XAMPP (MySQL) esté encendido y que la contraseña de root sea vacía.";
            exit;
        } else {
            echo "<span class='success'>OK</span></div>";
        }
        
        // PASO 2: Crear Base de Datos
        echo "<div class='step'>2. Verificando base de datos '$dbname'... ";
        $sql = "CREATE DATABASE IF NOT EXISTS $dbname CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
        if ($conn->query($sql) === TRUE) {
            echo "<span class='success'>OK (Creada o ya existía)</span></div>";
        } else {
            echo "<span class='error'>FALLÓ</span><br>Error: " . $conn->error;
            exit;
        }
        
        // Seleccionar DB
        $conn->select_db($dbname);
        
        // PASO 3: Crear Tabla
        echo "<div class='step'>3. Verificando tabla 'products'... ";
        $sql = "CREATE TABLE IF NOT EXISTS products (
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
        
        if ($conn->query($sql) === TRUE) {
            echo "<span class='success'>OK (Tablas listas)</span></div>";
        } else {
            echo "<span class='error'>FALLÓ</span><br>Error: " . $conn->error;
            exit;
        }
        
        echo "<div class='step' style='text-align: center; margin-top: 20px;'>
            <h2 class='success'>¡TODO LISTO! 🎉</h2>
            <p>La base de datos se ha configurado correctamente.</p>
            <a href='../index.html' style='background: #ffd700; color: #000; padding: 10px 20px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Volver a la Aplicación</a>
        </div>";
        
        $conn->close();
        ?>
    </div>
</body>
</html>
