<?php
/**
 * API para obtener todos los productos
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once '../config/database.php';
require_once '../v1/LaCasaDelFreno/utils.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

try {
    $conn = getConnection();
    
    // INTEGRACIÓN: Leer tabla 'productos' de 'lacasa'
    $query = "SELECT id, codigo, descripcion, precio, foto FROM productos ORDER BY id DESC LIMIT 50";
    
    $result = $conn->query($query);
    
    if (!$result) {
        throw new Exception('Error al obtener los productos');
    }
    
    

    $products = [];
    $basePath = "../v1/LaCasaDelFreno/img_items/";
    
    while ($row = $result->fetch_assoc()) {
        $codigo = $row['codigo'];
        $fotoName = $row['foto'] ? $row['foto'] : $codigo;
        
        // Intentar resolver la imagen quitando cualquier extensión previa y buscando la mejor opción
        $pathInfo = pathinfo($fotoName);
        $cleanBaseName = $pathInfo['filename'];
        $fotoName = resolveImagePath($cleanBaseName, $basePath);
        
        // URL relativa desde la raíz (donde está index.html)
        $imageUrl = "v1/LaCasaDelFreno/img_items/" . $fotoName;

        $products[] = [
            'id' => intval($row['id']),
            'codigo' => $codigo,
            'aplicacion' => $row['descripcion'], // Usamos descripción completa
            'medida' => '', // Ya está en descripción
            'precio' => floatval($row['precio']),
            'imagen_url' => $imageUrl,
            'fecha_creacion' => '' // No existe en tabla legacy
        ];
    }
    
    closeConnection($conn);
    
    echo json_encode([
        'success' => true,
        'products' => $products,
        'total' => count($products)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}