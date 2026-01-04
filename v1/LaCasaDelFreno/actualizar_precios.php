<?php 
session_start();
include("conexion.php");

$mensaje = '';
$tipo_mensaje = '';
$preview_data = [];

// Procesar vista previa
// Procesar vista previa (desde POST o Sesión existente)
if(isset($_POST['preview']) || (isset($_SESSION['precio_preview']) && !isset($_POST['cancelar']) && !isset($_POST['confirmar']))) {
    
    // Determinar origen de datos
    if(isset($_POST['preview'])) {
        $porcentaje = floatval($_POST['porcentaje']);
        $operacion = $_POST['operacion'];
    } else {
        $porcentaje = $_SESSION['precio_preview']['porcentaje'];
        $operacion = $_SESSION['precio_preview']['operacion'];
    }
    
    if($porcentaje < 0 || $porcentaje > 100) {
        $mensaje = 'El porcentaje debe estar entre 0 y 100';
        $tipo_mensaje = 'error';
        // Si hay error, limpiar sesión para volver al form
        unset($_SESSION['precio_preview']);
    } else {
        $sql = $conexion->query("SELECT id, codigo, descripcion, precio FROM productos ORDER BY descripcion LIMIT 50");
        while($row = $sql->fetch_assoc()) {
            $precio_actual = $row['precio'];
            $cambio = $precio_actual * ($porcentaje / 100);
            $precio_nuevo = ($operacion == 'aumentar') ? $precio_actual + $cambio : $precio_actual - $cambio;
            $precio_nuevo = max(0, $precio_nuevo); // No permitir precios negativos
            
            $preview_data[] = [
                'id' => $row['id'],
                'codigo' => $row['codigo'],
                'descripcion' => $row['descripcion'],
                'precio_actual' => $precio_actual,
                'precio_nuevo' => $precio_nuevo,
                'diferencia' => $precio_nuevo - $precio_actual
            ];
        }
        
        // Guardar/Actualizar sesión
        $_SESSION['precio_preview'] = [
            'porcentaje' => $porcentaje,
            'operacion' => $operacion
        ];
    }
}

// Procesar confirmación
if(isset($_POST['confirmar'])) {
    if(isset($_SESSION['precio_preview'])) {
        $porcentaje = $_SESSION['precio_preview']['porcentaje'];
        $operacion = $_SESSION['precio_preview']['operacion'];
        
        $factor = ($operacion == 'aumentar') ? (1 + $porcentaje/100) : (1 - $porcentaje/100);
        $factor = max(0, $factor); // No permitir factor negativo
        
        $stmt = $conexion->prepare("UPDATE productos SET precio = precio * ?");
        $stmt->bind_param("d", $factor);
        
        if($stmt->execute()) {
            $affected = $stmt->affected_rows;
            $mensaje = "PRECIOS ACTUALIZADOS EXITOSAMENTE. Se modificaron $affected productos.";
            $tipo_mensaje = 'success';
            unset($_SESSION['precio_preview']);
        } else {
            $mensaje = "ERROR AL ACTUALIZAR PRECIOS: " . $conexion->error;
            $tipo_mensaje = 'error';
        }
        $stmt->close();
    }
}

// Cancelar operación
if(isset($_POST['cancelar'])) {
    unset($_SESSION['precio_preview']);
    header("Location: actualizar_precios.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Actualizar Precios - La Casa del Freno</title>
    <link rel="stylesheet" href="estilos.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <meta charset="UTF-8">
    <style>
        .container-precios {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px;
        }
        
        .form-precios {
            background: rgba(18, 20, 24, 0.95); /* Pleasant dark background */
            padding: 40px;
            border-radius: 15px;
            border: 3px solid #ffcc00;
            margin-bottom: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.5);
        }
        
        .slider-container {
            margin: 30px 0;
        }
        
        .slider-label {
            font-size: 32px;
            font-weight: 800;
            color: #ffcc00;
            margin-bottom: 15px;
            display: block;
            text-transform: uppercase;
        }
        
        .porcentaje-display {
            font-size: 80px;
            font-weight: 800;
            color: #ffffff;
            text-align: center;
            padding: 30px;
            background: linear-gradient(135deg, #1e2329 0%, #121418 100%);
            border: 4px solid #ffcc00;
            border-radius: 20px;
            margin: 20px 0;
            text-shadow: 0 2px 10px rgba(0,0,0,0.5);
        }
        
        .slider-input {
            width: 100%;
            height: 20px;
            -webkit-appearance: none;
            background: linear-gradient(to right, #333 0%, #ffd700 100%);
            border-radius: 10px;
            cursor: pointer;
        }
        
        .slider-input::-webkit-slider-thumb {
            -webkit-appearance: none;
            width: 40px;
            height: 40px;
            background: #ffd700;
            border-radius: 50%;
            cursor: pointer;
            box-shadow: 0 0 15px rgba(255, 215, 0, 0.8);
        }
        
        .operacion-container {
            display: flex;
            gap: 20px;
            margin: 30px 0;
            justify-content: center;
        }
        
        .operacion-btn {
            padding: 25px 50px;
            font-size: 24px;
            font-weight: bold;
            border: 3px solid #ffd700;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            background: #1a1a1a;
            color: #ffd700;
        }
        
        .operacion-btn:hover {
            transform: scale(1.05);
        }
        
        .operacion-btn.selected {
            background: #ffd700;
            color: #000;
            box-shadow: 0 0 30px rgba(255, 215, 0, 0.6);
        }
        
        .operacion-btn.aumentar.selected {
            background: #27ae60;
            border-color: #27ae60;
            color: white;
        }
        
        .operacion-btn.disminuir.selected {
            background: #e74c3c;
            border-color: #e74c3c;
            color: white;
        }
        
        .btn-accion-grande {
            padding: 20px 40px;
            font-size: 24px;
            font-weight: bold;
            border: 3px solid #ffd700;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            margin: 10px;
        }
        
        .btn-preview {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            border-color: #3498db;
        }
        
        .btn-confirmar {
            background: linear-gradient(135deg, #27ae60 0%, #1e8449 100%);
            color: white;
            border-color: #27ae60;
        }
        
        .btn-cancelar {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
            border-color: #e74c3c;
        }
        
        .btn-volver {
            background: linear-gradient(135deg, #1a1a1a 0%, #2a2a2a 100%);
            color: #ffd700;
        }
        
        .btn-accion-grande:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.4);
        }
        
        .tabla-preview {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 20px;
            font-weight: 700;
        }
        
        .tabla-preview th {
            background: #ffcc00;
            color: #121418;
            padding: 18px;
            text-align: left;
            font-size: 22px;
            font-weight: 900;
            text-transform: uppercase;
        }
        
        .tabla-preview td {
            padding: 12px 15px;
            border-bottom: 1px solid #333;
            color: #fff;
        }
        
        .tabla-preview tr:nth-child(even) {
            background: rgba(255, 215, 0, 0.05);
        }
        
        .tabla-preview tr:hover {
            background: rgba(255, 215, 0, 0.1);
        }
        
        .precio-nuevo {
            font-weight: bold;
            font-size: 20px;
        }
        
        .precio-aumenta {
            color: #27ae60;
        }
        
        .precio-disminuye {
            color: #e74c3c;
        }
        
        .mensaje {
            padding: 20px;
            border-radius: 10px;
            font-size: 22px;
            font-weight: bold;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .mensaje.success {
            background: rgba(39, 174, 96, 0.2);
            border: 2px solid #27ae60;
            color: #27ae60;
        }
        
        .mensaje.error {
            background: rgba(231, 76, 60, 0.2);
            border: 2px solid #e74c3c;
            color: #e74c3c;
        }
        
        .advertencia {
            background: rgba(241, 196, 15, 0.2);
            border: 3px solid #f1c40f;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            text-align: center;
        }
        
        .advertencia-texto {
            color: #f1c40f;
            font-size: 24px;
            font-weight: bold;
        }
        
        .input-porcentaje {
            width: 150px;
            padding: 15px;
            font-size: 28px;
            text-align: center;
            background: #1a1a1a;
            border: 3px solid #ffd700;
            color: #fff;
            border-radius: 10px;
            margin-left: 20px;
        }
        
        .botones-accion-container {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>
    <div class="formulario-control">
        <div class="header">
            <h1 class="titulo-principal">ACTUALIZAR PRECIOS</h1>
            <div class="logo-header">
                <img src="logo.jpg" alt="LA CASA DEL FRENO" class="logo">
                <div class="tagline">46 años a tú servicio</div>
            </div>
        </div>
        
        <div class="container-precios">
            <?php if($mensaje): ?>
                <div class="mensaje <?= $tipo_mensaje ?>"><?= $mensaje ?></div>
            <?php endif; ?>
            
            <?php if(empty($preview_data) && !isset($_SESSION['precio_preview'])): ?>
            <!-- Formulario inicial -->
            <form method="POST" class="form-precios" id="formPrecios">
                <div class="slider-container">
                    <label class="slider-label">Porcentaje de ajuste:</label>
                    <div class="porcentaje-display" id="porcentajeDisplay">0%</div>
                    <input type="range" name="porcentaje" id="sliderPorcentaje" class="slider-input" 
                           min="0" max="100" value="0" step="0.01">
                    <div style="display: flex; justify-content: center; align-items: center; margin-top: 15px;">
                        <span style="color: #ffd700; font-size: 20px;">O ingrese manualmente:</span>
                        <input type="number" id="inputPorcentaje" class="input-porcentaje" 
                               min="0" max="100" value="0" step="0.01">
                        <span style="color: #fff; font-size: 28px; margin-left: 10px;">%</span>
                    </div>
                </div>
                
                <div class="operacion-container">
                    <label class="operacion-btn aumentar" id="btnAumentar">
                        <input type="radio" name="operacion" value="aumentar" style="display: none;" checked>
                        AUMENTAR
                    </label>
                    <label class="operacion-btn disminuir" id="btnDisminuir">
                        <input type="radio" name="operacion" value="disminuir" style="display: none;">
                        DISMINUIR
                    </label>
                </div>
                
                <div class="botones-accion-container">
                    <button type="submit" name="preview" class="btn-accion-grande btn-preview">
                        VER VISTA PREVIA
                    </button>
                    <a href="index.php" class="btn-accion-grande btn-volver" style="text-decoration: none;">
                        VOLVER
                    </a>
                </div>
            </form>
            
            <?php elseif(!empty($preview_data)): ?>
            <!-- Vista previa de cambios -->
            <div class="form-precios">
                <h2 style="color: #ffd700; font-size: 32px; text-align: center; margin-bottom: 20px;">
                    VISTA PREVIA DE CAMBIOS
                </h2>
                <p style="text-align: center; font-size: 24px; color: #fff; margin-bottom: 20px;">
                    <?php 
                    $op = $_SESSION['precio_preview']['operacion'];
                    $pct = $_SESSION['precio_preview']['porcentaje'];
                    echo ($op == 'aumentar' ? 'AUMENTANDO' : 'DISMINUYENDO') . " PRECIOS EN <strong style='color: #ffd700;'>$pct%</strong>";
                    ?>
                </p>
                
                <div class="advertencia">
                    <p class="advertencia-texto">ATENCION: Esta accion modificara TODOS los precios de los productos</p>
                </div>
                
                <div style="max-height: 400px; overflow-y: auto; border: 2px solid #ffd700; border-radius: 10px;">
                    <table class="tabla-preview">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Descripción</th>
                                <th>Precio Actual</th>
                                <th>Precio Nuevo</th>
                                <th>Diferencia</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($preview_data as $item): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['codigo']) ?></td>
                                <td><?= htmlspecialchars($item['descripcion']) ?></td>
                                <td>Bs. <?= number_format($item['precio_actual'], 2) ?></td>
                                <td class="precio-nuevo <?= $item['diferencia'] >= 0 ? 'precio-aumenta' : 'precio-disminuye' ?>">
                                    Bs. <?= number_format($item['precio_nuevo'], 2) ?>
                                </td>
                                <td class="<?= $item['diferencia'] >= 0 ? 'precio-aumenta' : 'precio-disminuye' ?>">
                                    <?= $item['diferencia'] >= 0 ? '+' : '' ?>Bs. <?= number_format($item['diferencia'], 2) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p style="text-align: center; color: #999; margin-top: 10px;">
                    Mostrando primeros 50 productos (se aplicará a todos)
                </p>
                
                <form method="POST" class="botones-accion-container">
                    <button type="submit" name="confirmar" class="btn-accion-grande btn-confirmar"
                            onclick="return confirm('¿Está SEGURO de aplicar estos cambios? Esta acción NO se puede deshacer.');">
                        CONFIRMAR CAMBIOS
                    </button>
                    <button type="submit" name="cancelar" class="btn-accion-grande btn-cancelar">
                        CANCELAR
                    </button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        const slider = document.getElementById('sliderPorcentaje');
        const inputNum = document.getElementById('inputPorcentaje');
        const display = document.getElementById('porcentajeDisplay');
        const btnAumentar = document.getElementById('btnAumentar');
        const btnDisminuir = document.getElementById('btnDisminuir');
        
        if(slider && inputNum && display) {
            function updateDisplay(value) {
                display.textContent = value + '%';
                display.style.color = value > 0 ? '#ffd700' : '#fff';
            }
            
            slider.addEventListener('input', function() {
                inputNum.value = this.value;
                updateDisplay(this.value);
            });
            
            inputNum.addEventListener('input', function() {
                let val = Math.min(100, Math.max(0, parseFloat(this.value) || 0));
                slider.value = val;
                updateDisplay(val);
            });
            
            // Sincronizar valor del input hidden con el slider
            document.getElementById('formPrecios').addEventListener('submit', function() {
                document.querySelector('input[name="porcentaje"]').value = inputNum.value;
            });
        }
        
        if(btnAumentar && btnDisminuir) {
            btnAumentar.addEventListener('click', function() {
                this.classList.add('selected');
                btnDisminuir.classList.remove('selected');
            });
            
            btnDisminuir.addEventListener('click', function() {
                this.classList.add('selected');
                btnAumentar.classList.remove('selected');
            });
            
            // Estado inicial
            btnAumentar.classList.add('selected');
        }
    </script>
</body>
</html>
