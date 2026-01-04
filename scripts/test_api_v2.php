<?php
// Script de prueba para simular una petición POST a save_product.php

// Mockear datos
$mockData = json_encode([
    'codigo' => 'TEST_API_CURL',
    'aplicacion' => 'Test App CURL',
    'medida' => 'Test Measure',
    'precio' => 150.00,
    'imagen' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
]);

echo "Iniciando Test CURL...\n";

$ch = curl_init('http://localhost/lacasadelfreno2.0/api/save_product.php');
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
curl_setopt($ch, CURLOPT_POSTFIELDS, $mockData);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    'Content-Type: application/json',
    'Content-Length: ' . strlen($mockData))
);

$result = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if ($result === false) {
    echo "CURL Error: " . curl_error($ch);
} else {
    echo "\n--- HTTP CODE: " . $httpCode . " ---\n";
    echo "--- RESPUESTA ---\n";
    echo $result;
    echo "\n-----------------\n";
}

curl_close($ch);
?>
