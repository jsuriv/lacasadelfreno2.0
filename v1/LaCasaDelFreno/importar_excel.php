<?php
include("conexion.php");

$mensaje = "";
$errores = [];
$exitosos = 0;

// Función para hacer código único si ya existe
function hacerCodigoUnico($conexion, $codigo_base) {
    $codigo = $codigo_base;
    $contador = 1;
    
    while(true){
        $stmt_check = $conexion->prepare("SELECT id FROM productos WHERE codigo = ?");
        $stmt_check->bind_param("s", $codigo);
        $stmt_check->execute();
        $result = $stmt_check->get_result();
        $stmt_check->close();
        
        if($result->num_rows == 0){
            return $codigo; // El código es único
        }
        
        // El código existe, agregar sufijo
        $codigo = $codigo_base . "_" . $contador;
        $contador++;
        
        // Prevenir loops infinitos
        if($contador > 1000) break;
    }
    
    return $codigo;
}

if(isset($_POST['importar'])){
    if(isset($_FILES['archivo_excel']) && $_FILES['archivo_excel']['error'] == 0){
        $archivo = $_FILES['archivo_excel']['tmp_name'];
        $nombre_archivo = $_FILES['archivo_excel']['name'];
        $extension = strtolower(pathinfo($nombre_archivo, PATHINFO_EXTENSION));
        
        // Verificar que sea un archivo Excel
        if($extension == 'xlsx' || $extension == 'xls'){
            // Intentar usar PhpSpreadsheet si está disponible
            if(class_exists('PhpOffice\PhpSpreadsheet\IOFactory')){
                try {
                    require_once 'vendor/autoload.php';
                    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($archivo);
                    $worksheet = $spreadsheet->getActiveSheet();
                    
                    // Comenzar desde fila 6, columna B (índice 2)
                    $fila_inicio = 6;
                    $columna_codigo = 'B';    // Columna B
                    $columna_descripcion = 'C'; // Columna C
                    $columna_precio = 'D';     // Columna D
                    $columna_cantidad = 'E';   // Columna E
                    $columna_foto = 'F';       // Columna F (opcional)
                    
                    // Obtener el número máximo de filas con datos
                    $ultima_fila = $worksheet->getHighestRow();
                    
                    $fila = $fila_inicio;
                    $stmt = $conexion->prepare("INSERT INTO productos (codigo, descripcion, precio, cantidad, foto) VALUES (?, ?, ?, ?, ?)");
                    
                    // Leer hasta el final del archivo, no solo hasta encontrar una celda vacía
                    while($fila <= $ultima_fila){
                        $codigo_base = trim($worksheet->getCell($columna_codigo . $fila)->getValue());
                        
                        // Si no hay código, usar un código generado o saltar
                        if(empty($codigo_base)){
                            $codigo_base = "AUTO_" . $fila;
                        }
                        
                        $descripcion = trim($worksheet->getCell($columna_descripcion . $fila)->getValue());
                        $precio = $worksheet->getCell($columna_precio . $fila)->getValue();
                        $cantidad = $worksheet->getCell($columna_cantidad . $fila)->getValue();
                        $foto = trim($worksheet->getCell($columna_foto . $fila)->getValue());
                        
                        // Rellenar campos vacíos con valores por defecto
                        if(empty($descripcion)){
                            $descripcion = "Sin descripción";
                        }
                        
                        // Convertir precio y cantidad a números, usar 0.0 si está vacío
                        $precio = ($precio !== null && $precio !== '') && is_numeric($precio) ? floatval($precio) : 0.0;
                        $cantidad = ($cantidad !== null && $cantidad !== '') && is_numeric($cantidad) ? intval($cantidad) : 0;
                        
                        // Hacer el código único si es necesario
                        $codigo = hacerCodigoUnico($conexion, $codigo_base);
                        
                        // Si no hay foto, usar solo el código (sin extensión)
                        if(empty($foto)){
                            $foto = $codigo_base;
                        } else {
                            // Si hay foto, extraer solo el código sin extensión
                            $foto = pathinfo($foto, PATHINFO_FILENAME);
                        }
                        
                        // Insertar
                        $stmt->bind_param("ssdis", $codigo, $descripcion, $precio, $cantidad, $foto);
                        
                        if($stmt->execute()){
                            $exitosos++;
                            // Si el código fue modificado, informar
                            if($codigo != $codigo_base){
                                $errores[] = "Fila $fila: Código '$codigo_base' ya existía, se importó como '$codigo'";
                            }
                        } else {
                            $errores[] = "Fila $fila: Error al insertar - " . $stmt->error;
                        }
                        
                        $fila++;
                    }
                    
                    $stmt->close();
                    $mensaje = "Importación completada. $exitosos productos importados correctamente.";
                    
                } catch(Exception $e){
                    $mensaje = "Error al leer el archivo Excel: " . $e->getMessage();
                }
            } else {
                // Método alternativo: leer .xlsx directamente como ZIP
                if($extension == 'xlsx'){
                    $zip = new ZipArchive();
                    if($zip->open($archivo) === TRUE){
                        // Leer sharedStrings.xml y sheet1.xml
                        $sharedStrings = $zip->getFromName('xl/sharedStrings.xml');
                        $sheetData = $zip->getFromName('xl/worksheets/sheet1.xml');
                        $zip->close();
                        
                        if($sharedStrings && $sheetData){
                            // Parsear XML
                            $sharedStringsXml = @simplexml_load_string($sharedStrings);
                            $sheetXml = @simplexml_load_string($sheetData);
                            
                            if($sharedStringsXml && $sheetXml){
                                // Extraer strings compartidos
                                $strings = [];
                                foreach($sharedStringsXml->si as $si){
                                    $strings[] = (string)$si->t;
                                }
                                
                                // Leer celdas desde fila 6
                                $stmt = $conexion->prepare("INSERT INTO productos (codigo, descripcion, precio, cantidad, foto) VALUES (?, ?, ?, ?, ?)");
                                
                                $datos_filas = [];
                                
                                // Obtener todas las celdas
                                $ns = $sheetXml->getNamespaces(true);
                                $default_ns = isset($ns['']) ? $ns[''] : 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
                                $sheetXml->registerXPathNamespace('x', $default_ns);
                                $cells = $sheetXml->xpath('//x:c');
                                
                                // Si no encuentra con namespace, intentar sin namespace
                                if(empty($cells)){
                                    $cells = $sheetXml->xpath('//c');
                                }
                                
                                foreach($cells as $cell){
                                    $r = (string)$cell['r'];
                                    preg_match('/([A-Z]+)(\d+)/', $r, $matches);
                                    if(count($matches) == 3){
                                        $col = $matches[1];
                                        $row = (int)$matches[2];
                                        
                                        if($row >= 6 && in_array($col, ['B','C','D','E','F'])){
                                            $valor = '';
                                            if(isset($cell->v)){
                                                $v = (string)$cell->v;
                                                if(isset($cell['t']) && $cell['t'] == 's' && isset($strings[$v])){
                                                    $valor = $strings[$v];
                                                } else {
                                                    $valor = $v;
                                                }
                                            }
                                            
                                            if(!isset($datos_filas[$row])){
                                                $datos_filas[$row] = ['B'=>'', 'C'=>'', 'D'=>'', 'E'=>'', 'F'=>''];
                                            }
                                            $datos_filas[$row][$col] = $valor;
                                        }
                                    }
                                }
                                
                                // Obtener el número máximo de fila de todas las celdas procesadas
                                $fila_maxima = 6; // Empezar desde fila 6
                                
                                // Buscar la fila máxima en todas las celdas
                                foreach($cells as $cell){
                                    $r = (string)$cell['r'];
                                    preg_match('/([A-Z]+)(\d+)/', $r, $matches);
                                    if(count($matches) == 3){
                                        $row = (int)$matches[2];
                                        if($row > $fila_maxima){
                                            $fila_maxima = $row;
                                        }
                                    }
                                }
                                
                                // También intentar obtener de dimensiones si está disponible
                                $dimension = $sheetXml->dimension;
                                if($dimension){
                                    $ref = (string)$dimension['ref'];
                                    if(preg_match('/\d+$/', $ref, $matches)){
                                        $fila_dimension = (int)$matches[0];
                                        if($fila_dimension > $fila_maxima){
                                            $fila_maxima = $fila_dimension;
                                        }
                                    }
                                }
                                
                                // Procesar todas las filas desde la 6 hasta la máxima
                                for($fila = 6; $fila <= $fila_maxima; $fila++){
                                    // Si la fila no tiene datos, inicializarla
                                    if(!isset($datos_filas[$fila])){
                                        $datos_filas[$fila] = ['B'=>'', 'C'=>'', 'D'=>'', 'E'=>'', 'F'=>''];
                                    }
                                    
                                    $datos = $datos_filas[$fila];
                                    $codigo_base = trim($datos['B']);
                                    
                                    // Si no hay código, generar uno automático
                                    if(empty($codigo_base)){
                                        $codigo_base = "AUTO_" . $fila;
                                    }
                                    
                                    $descripcion = trim($datos['C']);
                                    $precio = $datos['D'];
                                    $cantidad = $datos['E'];
                                    $foto = trim($datos['F']);
                                    
                                    // Rellenar campos vacíos con valores por defecto
                                    if(empty($descripcion)){
                                        $descripcion = "Sin descripción";
                                    }
                                    
                                    // Convertir precio y cantidad a números, usar 0.0 si está vacío
                                    $precio = ($precio !== null && $precio !== '') && is_numeric($precio) ? floatval($precio) : 0.0;
                                    $cantidad = ($cantidad !== null && $cantidad !== '') && is_numeric($cantidad) ? intval($cantidad) : 0;
                                    
                                    // Hacer el código único si es necesario
                                    $codigo = hacerCodigoUnico($conexion, $codigo_base);
                                    
                                    // Si no hay foto, usar solo el código (sin extensión)
                                    if(empty($foto)){
                                        $foto = $codigo_base;
                                    } else {
                                        // Si hay foto, extraer solo el código sin extensión
                                        $foto = pathinfo($foto, PATHINFO_FILENAME);
                                    }
                                    
                                    $stmt->bind_param("ssdis", $codigo, $descripcion, $precio, $cantidad, $foto);
                                    
                                    if($stmt->execute()){
                                        $exitosos++;
                                        // Si el código fue modificado, informar
                                        if($codigo != $codigo_base){
                                            $errores[] = "Fila $fila: Código '$codigo_base' ya existía, se importó como '$codigo'";
                                        }
                                    } else {
                                        $errores[] = "Fila $fila: " . $stmt->error;
                                    }
                                }
                                
                                $stmt->close();
                                $mensaje = "Importación completada. $exitosos productos importados correctamente.";
                            } else {
                                $mensaje = "Error: No se pudo parsear el archivo Excel. Asegúrese de que el archivo no esté corrupto.";
                            }
                        } else {
                            $mensaje = "Error: No se pudo leer el contenido del archivo Excel.";
                        }
                    } else {
                        $mensaje = "Error: No se pudo abrir el archivo Excel como ZIP.";
                    }
                } else {
                    $mensaje = "Error: Los archivos .xls requieren PhpSpreadsheet. Por favor, convierta el archivo a .xlsx.";
                }
            }
        } else {
            $mensaje = "Error: El archivo debe ser Excel (.xlsx o .xls)";
        }
    } else {
        $mensaje = "Error: No se subió ningún archivo o hubo un error en la subida";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Importar Excel - La Casa del Freno</title>
    <link rel="stylesheet" href="estilos.css">
    <meta charset="UTF-8">
</head>
<body>

<div class="formulario-control">
    <!-- Header -->
    <div class="header" style="position: relative;">
        <h1 class="titulo-principal">LA CASA DEL FRENO - IMPORTAR EXCEL</h1>
        
        <!-- Logo integrado en el header -->
        <div class="logo-header">
            <img src="logo.jpg" alt="LA CASA DEL FRENO" class="logo">
            <div class="tagline">46 años a tú servicio</div>
        </div>
    </div>

    <div class="contenido-principal">
        <div class="panel-izquierdo">
            <div class="campo-formulario">
                <h3 class="label-amarillo" style="margin-bottom: 20px;">Instrucciones:</h3>
                <p style="color: #ccc; margin-bottom: 15px;">
                    El archivo Excel debe tener la siguiente estructura comenzando desde la <strong>fila 6, columna B</strong>:
                </p>
                <ul style="color: #ccc; margin-left: 20px; margin-bottom: 20px;">
                    <li><strong>Columna B:</strong> Código del producto</li>
                    <li><strong>Columna C:</strong> Descripción</li>
                    <li><strong>Columna D:</strong> Precio</li>
                    <li><strong>Columna E:</strong> Cantidad</li>
                    <li><strong>Columna F:</strong> Nombre de la foto (opcional)</li>
                </ul>
                
                <?php if($mensaje): ?>
                    <div style="background: <?= $exitosos > 0 ? '#0a5' : '#a50' ?>; padding: 15px; margin-bottom: 20px; border: 2px solid yellow;">
                        <strong style="color: white;"><?= $mensaje ?></strong>
                    </div>
                <?php endif; ?>
                
                <?php if(!empty($errores)): ?>
                    <div style="background: #a50; padding: 15px; margin-bottom: 20px; border: 2px solid yellow; max-height: 200px; overflow-y: auto;">
                        <strong style="color: white;">Errores:</strong>
                        <ul style="color: white; margin-top: 10px;">
                            <?php foreach($errores as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>

            <form method="POST" enctype="multipart/form-data" class="form-crud">
                <div class="campo-formulario">
                    <label class="label-amarillo">Seleccionar archivo Excel (.xlsx o .xls)</label>
                    <input type="file" name="archivo_excel" accept=".xlsx,.xls" required class="input-gris">
                </div>

                <div class="botones-accion">
                    <button type="submit" name="importar" class="btn-accion" style="background: yellow; color: black; font-size: 18px;">IMPORTAR PRODUCTOS</button>
                </div>
            </form>
        </div>
    </div>

    <div class="boton-venta">
        <a href="index.php" class="btn-venta">VOLVER AL INVENTARIO</a>
    </div>
</div>

</body>
</html>

