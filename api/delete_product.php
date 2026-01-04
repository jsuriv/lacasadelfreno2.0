<?php
/**
 * API para eliminar productos
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: DELETE, POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

// Manejar preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if (!in_array($_SERVER['REQUEST_METHOD'], ['DELETE', 'POST'])) {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

try {
    // Obtener ID del producto
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!isset($data['id']) || !is_numeric($data['id'])) {
        throw new Exception('ID de producto inválido');
    }
    
    $productId = intval($data['id']);
    
    $conn = getConnection();
    
    // Obtener información del producto para eliminar la imagen
    $stmt = $conn->prepare("SELECT foto as imagen_url FROM productos WHERE id = ?");
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception('Producto no encontrado');
    }
    
    $product = $result->fetch_assoc();
    // En el sistema principal, la foto es el código sin extensión. 
    // Necesitamos resolver la ruta real para poder hacer unlink si quisiéramos, 
    // pero ojo, la foto puede compartirse entre productos.
    // Por ahora solo corregiremos el nombre de la tabla para que no explote.
    
    $stmt->close();
    
    // Eliminar de la base de datos
    $stmt = $conn->prepare("DELETE FROM productos WHERE id = ?");
    $stmt->bind_param("i", $productId);
    
    if (!$stmt->execute()) {
        throw new Exception('Error al eliminar el producto');
    }
    
    $stmt->close();
    closeConnection($conn);
    
    // Eliminar archivo de imagen
    if (file_exists($imagePath)) {
        unlink($imagePath);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Producto eliminado exitosamente'
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
