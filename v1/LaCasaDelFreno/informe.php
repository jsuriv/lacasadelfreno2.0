<?php
include("conexion.php");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Informe de Ventas - La Casa del Freno</title>
    <link rel="stylesheet" href="estilos.css">
    <meta charset="UTF-8">
</head>
<body>

<div class="formulario-control">
    <!-- Logo en esquina superior derecha -->
    <div class="logo-container">
        <img src="logo.jpg" alt="LA CASA DEL FRENO" class="logo">
        <div class="tagline">46 años a tú servicio</div>
    </div>

    <div class="header">
        <h1 class="titulo-principal">INFORME DE VENTAS</h1>
        <div class="marca">
            <h2 class="nombre-empresa">LA CASA DEL FRENO</h2>
        </div>
    </div>

    <div class="contenido-principal">
        <div class="panel-izquierdo">
            <?php
            $hoy = $conexion->query("SELECT SUM(total) AS total FROM ventas WHERE DATE(fecha)=CURDATE()");
            $mes = $conexion->query("SELECT SUM(total) AS total FROM ventas WHERE MONTH(fecha)=MONTH(CURDATE()) AND YEAR(fecha)=YEAR(CURDATE())");
            $anio = $conexion->query("SELECT SUM(total) AS total FROM ventas WHERE YEAR(fecha)=YEAR(CURDATE())");

            $r1 = $hoy->fetch_assoc()['total'] ?: 0;
            $r2 = $mes->fetch_assoc()['total'] ?: 0;
            $r3 = $anio->fetch_assoc()['total'] ?: 0;
            ?>

            <div class="campo-formulario">
                <h2 class="label-amarillo" style="font-size: 24px; margin-bottom: 20px;">Resumen de Ventas</h2>
                
                <div style="background: #222; padding: 20px; margin-bottom: 15px; border: 2px solid yellow;">
                    <h3 class="label-amarillo" style="font-size: 20px;">Total del día</h3>
                    <p style="font-size: 32px; font-weight: bold; color: yellow; margin: 10px 0;">Bs. <?= number_format($r1, 2) ?></p>
                    <p style="color: #999; font-size: 14px;"><?= date("d/m/Y") ?></p>
                </div>

                <div style="background: #222; padding: 20px; margin-bottom: 15px; border: 2px solid yellow;">
                    <h3 class="label-amarillo" style="font-size: 20px;">Total del mes</h3>
                    <p style="font-size: 32px; font-weight: bold; color: yellow; margin: 10px 0;">Bs. <?= number_format($r2, 2) ?></p>
                    <p style="color: #999; font-size: 14px;"><?= date("F Y") ?></p>
                </div>

                <div style="background: #222; padding: 20px; margin-bottom: 15px; border: 2px solid yellow;">
                    <h3 class="label-amarillo" style="font-size: 20px;">Total del año</h3>
                    <p style="font-size: 32px; font-weight: bold; color: yellow; margin: 10px 0;">Bs. <?= number_format($r3, 2) ?></p>
                    <p style="color: #999; font-size: 14px;"><?= date("Y") ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="boton-venta">
        <a href="index.php" class="btn-venta">VOLVER AL INVENTARIO</a>
    </div>
</div>

</body>
</html>
