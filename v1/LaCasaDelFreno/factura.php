<?php
include("conexion.php");

if(!isset($_POST['codigo']) || !isset($_POST['cantidad'])){
    header("Location: vender.php");
    exit;
}

$codigo = $_POST['codigo'];
$cantVender = intval($_POST['cantidad']);

// Validar cantidad
if($cantVender <= 0){
    header("Location: vender.php?error=cantidad_invalida");
    exit;
}

// Obtener producto con prepared statement
$stmt = $conexion->prepare("SELECT * FROM productos WHERE codigo=?");
$stmt->bind_param("s", $codigo);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0){
    $stmt->close();
    header("Location: vender.php?error=producto_no_encontrado");
    exit;
}

$prod = $result->fetch_assoc();
$stmt->close();

// Validar stock disponible
if($prod['cantidad'] < $cantVender){
    header("Location: vender.php?error=stock_insuficiente");
    exit;
}

$descripcion = $prod['descripcion'];
$precio = $prod['precio'];
$total = $precio * $cantVender;

/* Registrar venta */
$stmt = $conexion->prepare("INSERT INTO ventas(codigo, descripcion, cantidad_vendida, precio_unitario, total) VALUES(?,?,?,?,?)");
$stmt->bind_param("ssidd", $codigo, $descripcion, $cantVender, $precio, $total);
$stmt->execute();
$stmt->close();

/* Descontar stock */
$stmt = $conexion->prepare("UPDATE productos SET cantidad = cantidad - ? WHERE codigo=?");
$stmt->bind_param("is", $cantVender, $codigo);
$stmt->execute();
$stmt->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Factura - La Casa del Freno</title>
    <style>
        body{
            width:250px;
            font-size:14px;
            font-family:Consolas, monospace;
            margin: 20px auto;
            background: white;
            color: black;
            padding: 20px;
        }
        h3 {
            text-align: center;
            color: #FFD700;
            background: black;
            padding: 10px;
            margin: -20px -20px 10px -20px;
        }
        .separador {
            border-top: 1px dashed #000;
            margin: 10px 0;
        }
    </style>
</head>
<body onload="window.print()">

<h3>LA CASA DEL FRENO</h3>
<div class="separador"></div>
<b>Producto:</b> <?= htmlspecialchars($descripcion) ?><br>
<b>Código:</b> <?= htmlspecialchars($codigo) ?><br>
<b>Cantidad:</b> <?= $cantVender ?><br>
<b>Precio Unit.:</b> Bs. <?= number_format($precio, 2) ?><br>
<div class="separador"></div>
<b>TOTAL:</b> Bs. <?= number_format($total, 2) ?><br>
<div class="separador"></div>
<?= date("d/m/Y H:i") ?><br>
<div class="separador"></div>
<center><b>GRACIAS POR SU COMPRA</b></center>
<br>
<center>46 años a tú servicio</center>

</body>
</html>
