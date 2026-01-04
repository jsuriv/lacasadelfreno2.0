<?php
include("conexion.php");

$mensaje = "";
$errores = [];
$exitosos = 0;

if(isset($_POST['importar'])){
    if(isset($_FILES['archivo_excel']) && $_FILES['archivo_excel']['error'] == 0){
        $archivo = $_FILES['archivo_excel']['tmp_name'];
        $nombre_archivo = $_FILES['archivo_excel']['name'];
        $extension = strtolower(pathinfo($nombre_archivo, PATHINFO_EXTENSION));
        
        if($extension == 'xlsx' || $extension == 'xls'){
            // Método simple: convertir Excel a CSV primero o usar lectura directa
            // Para archivos .xlsx, necesitamos descomprimir el ZIP
            if($extension == 'xlsx'){
                // Los archivos .xlsx son archivos ZIP
                $zip = new ZipArchive();
                if($zip->open($archivo) === TRUE){
                    // Leer el archivo sharedStrings.xml y sheet1.xml
                    $sharedStrings = $zip->getFromName('xl/sharedStrings.xml');
                    $sheetData = $zip->getFromName('xl/worksheets/sheet1.xml');
                    $zip->close();
                    
                    // Parsear XML
                    $sharedStringsXml = simplexml_load_string($sharedStrings);
                    $sheetXml = simplexml_load_string($sheetData);
                    
                    // Extraer strings compartidos
                    $strings = [];
                    if($sharedStringsXml){
                        foreach($sharedStringsXml->si as $si){
                            $strings[] = (string)$si->t;
                        }
                    }
                    
                    // Leer celdas desde fila 6 (B6 en adelante)
                    $fila_actual = 6;
                    $stmt = $conexion->prepare("INSERT INTO productos (codigo, descripcion, precio, cantidad, foto) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE descripcion=?, precio=?, cantidad=?, foto=?");
                    
                    $ns = $sheetXml->getNamespaces(true);
                    $sheetXml->registerXPathNamespace('x', $ns['']);
                    
                    // Obtener todas las celdas
                    $cells = $sheetXml->xpath('//x:c');
                    
                    $datos_filas = [];
                    foreach($cells as $cell){
                        $r = (string)$cell['r']; // Referencia de celda (ej: B6)
                        preg_match('/([A-Z]+)(\d+)/', $r, $matches);
                        if(count($matches) == 3){
                            $col = $matches[1];
                            $row = (int)$matches[2];
                            
                            if($row >= 6 && in_array($col, ['B','C','D','E','F'])){
                                $valor = '';
                                if(isset($cell->v)){
                                    $v = (string)$cell->v;
                                    // Si tiene atributo t="s", es un string compartido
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
                    
                    // Insertar datos
                    foreach($datos_filas as $fila => $datos){
                        $codigo = trim($datos['B']);
                        if(empty($codigo)) continue;
                        
                        $descripcion = trim($datos['C']);
                        $precio = is_numeric($datos['D']) ? floatval($datos['D']) : 0;
                        $cantidad = is_numeric($datos['E']) ? intval($datos['E']) : 0;
                        $foto = trim($datos['F']);
                        
                        if(empty($descripcion)) continue;
                        
                        if(empty($foto)){
                            $foto = $codigo . ".jpg";
                        }
                        
                        $stmt->bind_param("ssdissdis", $codigo, $descripcion, $precio, $cantidad, $foto, $descripcion, $precio, $cantidad, $foto);
                        
                        if($stmt->execute()){
                            $exitosos++;
                        } else {
                            $errores[] = "Fila $fila: " . $stmt->error;
                        }
                    }
                    
                    $stmt->close();
                    $mensaje = "Importación completada. $exitosos productos importados correctamente.";
                } else {
                    $mensaje = "Error: No se pudo abrir el archivo Excel";
                }
            } else {
                // Para archivos .xls (formato antiguo), sería más complejo
                $mensaje = "Error: Los archivos .xls requieren PhpSpreadsheet. Por favor, convierta el archivo a .xlsx o instale PhpSpreadsheet.";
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
    <div class="logo-container">
        <img src="logo.jpg" alt="LA CASA DEL FRENO" class="logo">
        <div class="tagline">46 años a tú servicio</div>
    </div>

    <div class="header">
        <h1 class="titulo-principal">IMPORTAR DESDE EXCEL</h1>
        <div class="marca">
            <h2 class="nombre-empresa">LA CASA DEL FRENO</h2>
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
                    <label class="label-amarillo">Seleccionar archivo Excel (.xlsx)</label>
                    <input type="file" name="archivo_excel" accept=".xlsx" required class="input-gris">
                    <p style="color: #999; font-size: 12px; margin-top: 5px;">Nota: Solo archivos .xlsx (formato Excel 2007+)</p>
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

