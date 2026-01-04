<?php
include("conexion.php");

$mensaje = "";
$actualizados = 0;
$errores = [];

if(isset($_POST['corregir'])){
    // Obtener todos los productos
    $sql = $conexion->query("SELECT id, codigo, foto FROM productos WHERE foto IS NOT NULL AND foto != ''");
    
    while($producto = $sql->fetch_assoc()){
        $foto_actual = $producto['foto'];
        $codigo = $producto['codigo'];
        
        // Si la foto tiene extensión, quitarla
        $foto_sin_ext = pathinfo($foto_actual, PATHINFO_FILENAME);
        
        // Si la foto es diferente al código sin extensión, actualizar
        if($foto_sin_ext != $foto_actual && $foto_sin_ext != $codigo){
            // Si la foto sin extensión es igual al código, usar el código
            if($foto_sin_ext == $codigo){
                $nueva_foto = $codigo;
            } else {
                // Si no, usar el código del producto
                $nueva_foto = $codigo;
            }
            
            $stmt = $conexion->prepare("UPDATE productos SET foto = ? WHERE id = ?");
            $stmt->bind_param("si", $nueva_foto, $producto['id']);
            
            if($stmt->execute()){
                $actualizados++;
            } else {
                $errores[] = "Error al actualizar producto ID {$producto['id']}: " . $stmt->error;
            }
            $stmt->close();
        } elseif(empty($foto_actual) || $foto_actual == ''){
            // Si no hay foto, usar el código
            $stmt = $conexion->prepare("UPDATE productos SET foto = ? WHERE id = ?");
            $stmt->bind_param("si", $codigo, $producto['id']);
            
            if($stmt->execute()){
                $actualizados++;
            }
            $stmt->close();
        }
    }
    
    $mensaje = "Corrección completada. $actualizados productos actualizados.";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Corregir Fotos - La Casa del Freno</title>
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
        <h1 class="titulo-principal">CORREGIR FOTOS</h1>
        <div class="marca">
            <h2 class="nombre-empresa">LA CASA DEL FRENO</h2>
        </div>
    </div>

    <div class="contenido-principal">
        <div class="panel-izquierdo">
            <div class="campo-formulario">
                <h3 class="label-amarillo" style="margin-bottom: 20px;">Corrección de Fotos</h3>
                
                <p style="color: #ccc; margin-bottom: 15px;">
                    Este proceso eliminará las extensiones de archivo del campo "foto" y dejará solo el código del producto.
                </p>
                
                <?php if($mensaje): ?>
                    <div style="background: <?= $actualizados > 0 ? '#0a5' : '#a50' ?>; padding: 15px; margin-bottom: 20px; border: 2px solid yellow;">
                        <strong style="color: white;"><?= $mensaje ?></strong>
                    </div>
                <?php endif; ?>
                
                <?php if(!empty($errores)): ?>
                    <div style="background: #a50; padding: 15px; margin-bottom: 20px; border: 2px solid yellow; max-height: 300px; overflow-y: auto;">
                        <strong style="color: white;">Errores:</strong>
                        <ul style="color: white; margin-top: 10px;">
                            <?php foreach(array_slice($errores, 0, 20) as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <form method="POST" class="form-crud">
                    <div class="botones-accion">
                        <button type="submit" name="corregir" class="btn-accion" style="background: yellow; color: black; font-size: 18px;">CORREGIR FOTOS</button>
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

