<?php
/**
 * API para guardar productos extraídos del PDF
 */


// Desactivar salida de errores visibles que rompen el JSON
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Aumentar límites para imágenes grandes
ini_set('memory_limit', '256M');
ini_set('post_max_size', '50M');
ini_set('upload_max_filesize', '50M');

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Iniciar buffer de salida para capturar cualquier echo/warning accidental
ob_start();

require_once '../config/database.php';

// Manejar preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    ob_end_clean();
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean();
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

try {
    // Obtener datos JSON
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data) {
        throw new Exception('Datos inválidos');
    }
    
    // Validar campos requeridos
    if (empty($data['codigo'])) {
        throw new Exception('El código del producto es requerido');
    }
    
    if (empty($data['aplicacion'])) {
        throw new Exception('La aplicación del producto es requerida');
    }
    
    if (!isset($data['precio'])) {
        throw new Exception('El precio es requerido');
    }
    
    if (empty($data['imagen'])) {
        throw new Exception('La imagen es requerida');
    }
    
    $codigo = trim($data['codigo']);
    $aplicacion = trim($data['aplicacion']);
    $medida = isset($data['medida']) ? trim($data['medida']) : '';
    $precio = floatval($data['precio']);
    $imagenBase64 = $data['imagen'];
    
    // Decodificar Base64
    if (preg_match('/^data:image\/(\w+);base64,/', $imagenBase64, $type)) {
        $imagenBase64 = substr($imagenBase64, strpos($imagenBase64, ',') + 1);
        $type = strtolower($type[1]); // png, jpg, etc

        if (!in_array($type, ['jpg', 'jpeg', 'gif', 'png'])) {
            throw new Exception('Tipo de imagen no soportado: ' . $type);
        }

        $imagenData = base64_decode($imagenBase64);

        if ($imagenData === false) {
            throw new Exception('Fallo en la decodificación Base64');
        }
    } else {
        throw new Exception('Formato de imagen inválido (se esperaba Data URI)');
    }
    
    // --- INTEGRACIÓN: Guardar imagen en la carpeta del sistema principal ---
    $targetDirMain = "C:/xampp/htdocs/lacasadelfreno2.0/v1/LaCasaDelFreno/img_items/";
    // Crear directorio si no existe (aunque debería existir)
    if (!file_exists($targetDirMain)) {
        mkdir($targetDirMain, 0777, true);
    }

    // Nombre del archivo: CÓDIGO.png (para que el sistema principal lo encuentre)
    // El sistema principal busca por código exacto en buscarImagenPorCodigo
    $safeCode = preg_replace('/[^a-zA-Z0-9_-]/', '', $codigo); // Solo alfanuméricos para nombre archivo
    $filename = $safeCode . '.png';
    $filepathMock = $targetDirMain . $filename;
    
    // Guardar imagen BINARIA
    if (!file_put_contents($filepathMock, $imagenData)) {
        throw new Exception('Error al guardar la imagen en el sistema principal');
    }
    
    // --- INTEGRACIÓN: Base de Datos 'lacasa' ---
    $conn = getConnection();
    
    // Concatenar descripción: [Aplicacion] [Medida]
    $descripcion_completa = trim($aplicacion . " " . $medida);
    $foto_valor = $safeCode; // El sistema usa el código como referencia a la foto

    // Insertar o Actualizar en tabla 'productos'
    // Campos laCasa: id, codigo, descripcion, precio, cantidad, foto
    $stmt = $conn->prepare("INSERT INTO productos (codigo, descripcion, precio, cantidad, foto) VALUES (?, ?, ?, 0, ?) ON DUPLICATE KEY UPDATE descripcion=?, precio=?, foto=?");
    
    // Bind: sds sss (codigo, desc, precio, foto | desc, precio, foto)
    $stmt->bind_param("sssdsss", $codigo, $descripcion_completa, $precio, $foto_valor, $descripcion_completa, $precio, $foto_valor);
    
    if (!$stmt->execute()) {
        throw new Exception('Error al guardar en BD principal: ' . $stmt->error);
    }
    
    $productId = $stmt->insert_id;
    // Si es update y no insert, insert_id puede ser 0, buscamos el id
    if ($productId == 0) {
        $res = $conn->query("SELECT id FROM productos WHERE codigo = '$codigo'");
        if ($res && $r = $res->fetch_assoc()) $productId = $r['id'];
    }
    
    $stmt->close();
    closeConnection($conn);
    
    // Respuesta exitosa
    ob_end_clean(); 
    echo json_encode([
        'success' => true,
        'message' => 'Producto integrado a LaCasaDelFreno',
        'product' => [
            'id' => $productId,
            'codigo' => $codigo,
            'aplicacion' => $aplicacion,
            'medida' => $medida,
            'precio' => $precio,
            'imagen_url' => "v1/LaCasaDelFreno/img_items/$filename" // URL relativa correcta desde el root
        ]
    ]);
    
} catch (Exception $e) {
    ob_end_clean(); // Limpiar cualquier salida previa
    http_response_code(400); // Bad Request
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
