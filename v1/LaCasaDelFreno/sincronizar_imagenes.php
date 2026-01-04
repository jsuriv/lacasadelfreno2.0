<?php
include("conexion.php");
require_once("utils.php");

$ruta_origen = "C:\\Users\\LA CASA DEL FRENO\\Desktop\\ImagenesItems";
$ruta_destino = __DIR__ . "\\img_items";

$mensaje = "";
$imagenes_copiadas = 0;
$imagenes_no_encontradas = 0;
$errores = [];

// Función para buscar imagen por código en cualquier formato (muy flexible)
function buscarImagenPorCodigo($codigo, $ruta_origen, $ruta_destino) {
    // Intentar resolver en origen
    $encontrada_origen = resolveImagePath($codigo, $ruta_origen);
    $path_src = $ruta_origen . DIRECTORY_SEPARATOR . $encontrada_origen;
    
    if (file_exists($path_src)) {
        $path_dst = $ruta_destino . DIRECTORY_SEPARATOR . $encontrada_origen;
        if (!file_exists($path_dst)) {
            if (!is_dir($ruta_destino)) mkdir($ruta_destino, 0777, true);
            @copy($path_src, $path_dst);
        }
        return $encontrada_origen;
    }
    
    return null;
}

// Solo ejecutar si se presionó el botón
if(isset($_POST['sincronizar'])){
    // Crear carpeta destino si no existe
    if(!is_dir($ruta_destino)){
        mkdir($ruta_destino, 0777, true);
    }

    // Verificar que la carpeta origen existe
    if(!is_dir($ruta_origen)){
        $mensaje = "Error: La carpeta de origen no existe: $ruta_origen";
    } else {
        // Obtener todos los productos de la base de datos (buscar por código o campo foto)
        $sql = $conexion->query("SELECT codigo, foto FROM productos WHERE codigo IS NOT NULL AND codigo != ''");
        
        while($producto = $sql->fetch_assoc()){
            // Usar el campo foto si existe, sino usar el código
            $codigo_buscar = !empty($producto['foto']) ? $producto['foto'] : $producto['codigo'];
            
            // Buscar imagen por código en cualquier formato
            $imagen_encontrada = buscarImagenPorCodigo($codigo_buscar, $ruta_origen, $ruta_destino);
            
            if($imagen_encontrada){
                $imagenes_copiadas++;
            } else {
                $imagenes_no_encontradas++;
                $errores[] = "No encontrada imagen para código: $codigo_buscar";
            }
        }
        
        // También copiar todas las imágenes de la carpeta origen (por si hay más)
        if(is_dir($ruta_origen)){
            $archivos = scandir($ruta_origen);
            $formatos_imagen = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'svg'];
            
            foreach($archivos as $archivo){
                if($archivo != '.' && $archivo != '..'){
                    $extension = strtolower(pathinfo($archivo, PATHINFO_EXTENSION));
                    if(in_array($extension, $formatos_imagen)){
                        $ruta_origen_archivo = $ruta_origen . "\\" . $archivo;
                        $ruta_destino_archivo = $ruta_destino . "\\" . $archivo;
                        
                        // Solo copiar si no existe en destino
                        if(!file_exists($ruta_destino_archivo)){
                            if(copy($ruta_origen_archivo, $ruta_destino_archivo)){
                                $imagenes_copiadas++;
                            }
                        }
                    }
                }
            }
        }
        
        $mensaje = "Sincronización completada. $imagenes_copiadas imágenes copiadas.";
        if($imagenes_no_encontradas > 0){
            $mensaje .= " $imagenes_no_encontradas productos sin imagen encontrada.";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Sincronizar Imágenes - La Casa del Freno</title>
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
        <h1 class="titulo-principal">SINCRONIZAR IMÁGENES</h1>
        <div class="marca">
            <h2 class="nombre-empresa">LA CASA DEL FRENO</h2>
        </div>
    </div>

    <div class="contenido-principal">
        <div class="panel-izquierdo">
            <div class="campo-formulario">
                <h3 class="label-amarillo" style="margin-bottom: 20px;">Sincronización de Imágenes</h3>
                
                <p style="color: #ccc; margin-bottom: 15px;">
                    <strong>Carpeta Origen:</strong><br>
                    <?= htmlspecialchars($ruta_origen) ?>
                </p>
                
                <p style="color: #ccc; margin-bottom: 15px;">
                    <strong>Carpeta Destino:</strong><br>
                    <?= htmlspecialchars($ruta_destino) ?>
                </p>
                
                <?php if($mensaje): ?>
                    <div style="background: <?= $imagenes_copiadas > 0 ? '#0a5' : '#a50' ?>; padding: 15px; margin-bottom: 20px; border: 2px solid yellow;">
                        <strong style="color: white;"><?= $mensaje ?></strong>
                    </div>
                <?php endif; ?>
                
                <?php if(!empty($errores) && count($errores) <= 20): ?>
                    <div style="background: #a50; padding: 15px; margin-bottom: 20px; border: 2px solid yellow; max-height: 300px; overflow-y: auto;">
                        <strong style="color: white;">Advertencias/Errores:</strong>
                        <ul style="color: white; margin-top: 10px;">
                            <?php foreach(array_slice($errores, 0, 20) as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                            <?php if(count($errores) > 20): ?>
                                <li>... y <?= count($errores) - 20 ?> más</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <form method="POST" class="form-crud">
                    <div class="botones-accion">
                        <button type="submit" name="sincronizar" class="btn-accion" style="background: yellow; color: black; font-size: 18px;">SINCRONIZAR IMÁGENES</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="boton-venta">
        <a href="index.php" class="btn-venta">VOLVER AL INVENTARIO</a>
    </div>
</div>

</body>
</html>

