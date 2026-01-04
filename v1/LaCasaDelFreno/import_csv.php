<?php
include("conexion.php");

$mensaje = "";
$actualizados = 0;
$no_encontrados = 0;
$errores = [];

if (isset($_POST['importar']) && isset($_FILES['archivo_csv'])) {
    $file = $_FILES['archivo_csv']['tmp_name'];
    
    if (($handle = fopen($file, "r")) !== FALSE) {
        // Ignorar BOM si existe
        $bom = fread($handle, 3);
        if ($bom != chr(0xEF) . chr(0xBB) . chr(0xBF)) {
            rewind($handle);
        }

        // Leer cabecera
        $header = fgetcsv($handle, 1000, ";");
        
        // Preparar sentencia
        $stmt = $conexion->prepare("UPDATE productos SET precio = ? WHERE codigo = ?");
        
        while (($data = fgetcsv($handle, 1000, ";")) !== FALSE) {
            if (count($data) < 3) continue;
            
            $codigo = trim($data[0]);
            $precio = floatval(str_replace(',', '.', $data[2])); // Manejar comas decimales
            
            if (!empty($codigo)) {
                $stmt->bind_param("ds", $precio, $codigo);
                $stmt->execute();
                
                if ($stmt->affected_rows > 0) {
                    $actualizados++;
                } else {
                    // Verificar si el código existe (si no cambió, affected_rows es 0)
                    $check = $conexion->prepare("SELECT id FROM productos WHERE codigo = ?");
                    $check->bind_param("s", $codigo);
                    $check->execute();
                    $check->store_result();
                    if ($check->num_rows == 0) {
                        $no_encontrados++;
                        $errores[] = "Código no encontrado: $codigo";
                    }
                    $check->close();
                }
            }
        }
        
        $stmt->close();
        fclose($handle);
        
        $mensaje = "Sincronización completa. Actualizados: $actualizados. No encontrados: $no_encontrados.";
    } else {
        $mensaje = "Error al abrir el archivo.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Importar Precios - La Casa del Freno</title>
    <style>
        body { font-family: sans-serif; padding: 20px; background: #f4f7f6; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); max-width: 600px; margin: 0 auto; }
        .btn { padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-primary { background: #007bff; color: white; }
        .btn-secondary { background: #6c757d; color: white; margin-top: 10px; }
        .alert { padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .alert-info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
    </style>
</head>
<body>
    <div class="formulario-control card" style="max-width: 800px; margin: 20px auto;">
        <!-- Header -->
        <div class="header" style="position: relative; border-bottom: 2px solid rgba(255, 255, 0, 0.3); margin-bottom: 20px; padding-bottom: 15px; display: flex; justify-content: space-between; align-items: center;">
            <h1 class="titulo-principal" style="color: #ffd700; font-size: 28px; margin: 0;">LA CASA DEL FRENO - IMPORTAR PRECIOS</h1>
            
            <!-- Logo integrado -->
            <div class="logo-header" style="text-align: right; background: rgba(0, 0, 0, 0.6); padding: 8px 15px; border-radius: 8px; border: 1px solid #ffd700; display: flex; flex-direction: column; align-items: center;">
                <img src="logo.jpg" alt="LA CASA DEL FRENO" style="max-width: 200px; height: 35px; display: block;">
                <div class="tagline" style="color: #ffd700; font-size: 10px; font-style: italic;">46 años a tú servicio</div>
            </div>
        </div>
        
        <?php if ($mensaje): ?>
            <div class="alert alert-info"><?php echo $mensaje; ?></div>
        <?php endif; ?>

        <form action="" method="post" enctype="multipart/form-data">
            <p>Selecciona el archivo CSV exportado y modificado:</p>
            <input type="file" name="archivo_csv" accept=".csv" required>
            <br><br>
            <button type="submit" name="importar" class="btn btn-primary">Iniciar Actualización</button>
        </form>
        
        <br>
        <a href="index.php" class="btn btn-secondary">Volver al Inventario</a>
    </div>
</body>
</html>
