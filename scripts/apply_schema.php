<?php
require_once __DIR__ . '/../config/database.php';

// Leer el archivo schema.sql
$sqlFile = __DIR__ . '/../database/schema.sql';
$sqlContent = file_get_contents($sqlFile);

echo "Aplicando esquema desde: $sqlFile\n";
echo "Base de datos destino: " . DB_NAME . "\n";

try {
    $conn = getConnection();
    
    // El schema.sql tiene múltiples comandos separados por ;
    // MySQLi multi_query es necesario
    
    if ($conn->multi_query($sqlContent)) {
        do {
            /* almacenar primer juego de resultados */
            if ($result = $conn->store_result()) {
                $result->free();
            }
            /* mostrar divisor */
            if ($conn->more_results()) {
                // echo "-----------------\n";
            }
        } while ($conn->next_result());
        
        echo "Exito: Esquema aplicado correctamente.\n";
        
        // Verificación final
        echo "\nVerificando columnas resultantes:\n";
        $res = $conn->query("DESCRIBE products");
        while($row = $res->fetch_assoc()) {
           echo "- " . $row['Field'] . "\n";
        }
        
    } else {
        echo "Falló la ejecución del esquema: (" . $conn->errno . ") " . $conn->error . "\n";
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
