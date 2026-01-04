<?php
// Script de prueba para simular una petición POST a save_product.php
// require_once removed


// Mockear datos
$_SERVER['REQUEST_METHOD'] = 'POST';
$mockData = json_encode([
    'codigo' => 'TEST001',
    'aplicacion' => 'Test App', // Usando nombre correcto
    'medida' => 'Test Measure',
    'precio' => 100.00,
    'imagen' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
]);

// Como save_product lee php://input, no podemos simplemente incluirlo.
// Tenemos que usar curl o modificar el script para probar.
// Mejor opción: CURL local.

$ch = curl_init('http://localhost/lacasadelfreno2.0/api/save_product.php');
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
curl_setopt($ch, CURLOPT_POSTFIELDS, $mockData);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    'Content-Type: application/json',
    'Content-Length: ' . strlen($mockData))
);

$result = curl_exec($ch);
$info = curl_getinfo($ch);

echo "\n--- HTTP CODE: " . $info['http_code'] . " ---\n";
echo "--- RESPUESTA ---\n";
echo $result;
echo "\n-----------------\n";

curl_close($ch);
?>
