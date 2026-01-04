<?php
require_once 'c:/xampp/htdocs/lacasadelfreno2.0/config/database.php';

require_once 'c:/xampp/htdocs/lacasadelfreno2.0/v1/LaCasaDelFreno/utils.php';

try {
    $conn = getConnection();
    $query = "SELECT codigo, foto FROM productos ORDER BY id DESC";
    $result = $conn->query($query);
    
    $basePath = "c:/xampp/htdocs/lacasadelfreno2.0/v1/LaCasaDelFreno/img_items/";
    $auditFile = "c:/xampp/htdocs/lacasadelfreno2.0/scripts/audit_results.txt";
    $report = "Codigo | Foto | Final Image | Exists?\n";
    $report .= "-------|------|-------------|--------\n";
    
    $missingCount = 0;
    while ($row = $result->fetch_assoc()) {
        $codigo = $row['codigo'];
        $foto = $row['foto'] ? $row['foto'] : $codigo;
        
        $finalImage = resolveImagePath($foto, $basePath);
        $exists = file_exists($basePath . $finalImage) ? "YES" : "NO";
        
        if ($exists === "NO") {
            $report .= "$codigo | $foto | $finalImage | $exists\n";
            $missingCount++;
        }
    }
    
    file_put_contents($auditFile, $report);
    echo "Audit complete. Found $missingCount missing images. Results in $auditFile\n";
    
    closeConnection($conn);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
