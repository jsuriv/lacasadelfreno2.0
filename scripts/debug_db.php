<?php
header('Content-Type: text/plain');
require_once __DIR__ . '/../config/database.php';

echo "=== DIAGNÓSTICO PROFUNDO DE DB ===\n";
echo "DB Configurada: " . DB_NAME . "\n";

try {
    $conn = getConnection();
    
    // 1. Mostrar tablas
    $tables = $conn->query("SHOW TABLES");
    echo "\nTablas en " . DB_NAME . ":\n";
    while($row = $tables->fetch_array()) {
        echo "- " . $row[0] . "\n";
    }

    // 2. Mostrar columnas de products
    echo "\nColumnas en tabla 'products':\n";
    $columns = $conn->query("DESCRIBE products");
    if ($columns) {
        while($col = $columns->fetch_assoc()) {
            echo $col['Field'] . " (" . $col['Type'] . ")\n";
        }
    } else {
        echo "ERROR: No se pudo describir la tabla products. " . $conn->error . "\n";
    }

} catch (Exception $e) {
    echo "EXCEPCIÓN CRÍTICA: " . $e->getMessage() . "\n";
}
?>
