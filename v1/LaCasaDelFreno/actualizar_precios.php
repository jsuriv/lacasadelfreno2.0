<?php 
session_start();
include("conexion.php");

$mensaje = '';
$tipo_mensaje = '';
$preview_data = [];

// Procesar vista previa
if(isset($_POST['preview'])) {
    $porcentaje = floatval($_POST['porcentaje']);
    $operacion = $_POST['operacion']; // 'aumentar' o 'disminuir'
    
    if($porcentaje < 0 || $porcentaje > 100) {
        $mensaje = 'El porcentaje debe estar entre 0 y 100';
        $tipo_mensaje = 'error';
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
        
        // Guardar en sesión para confirmar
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
            $mensaje = "✅ Precios actualizados exitosamente. Se modificaron $affected productos.";
            $tipo_mensaje = 'success';
            unset($_SESSION['precio_preview']);
        } else {
            $mensaje = "❌ Error al actualizar precios: " . $conexion->error;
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
            background: var(--bg-surface);
            padding: 40px;
            border-radius: 12px;
            border: var(--border-strong);
            margin-bottom: 30px;
            box-shadow: var(--shadow-soft);
        }
        
        .slider-container {
            margin: 30px 0;
        }
        
        .slider-label {
            font-size: 28px;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 15px;
            display: block;
        }
        
        .porcentaje-display {
            font-size: 72px;
            font-weight: 700;
            color: var(--primary-dark);
            text-align: center;
            padding: 20px;
            background: #ffffff;
            border: var(--border-strong);
            border-radius: 15px;
            margin: 20px 0;
        }
        
        .slider-input {
            width: 100%;
            height: 20px;
            -webkit-appearance: none;
            background: linear-gradient(to right, var(--primary-light) 0%, var(--primary-color) 100%);
            border-radius: 10px;
            cursor: pointer;
        }
        
        .slider-input::-webkit-slider-thumb {
            -webkit-appearance: none;
            width: 40px;
            height: 40px;
            background: var(--primary-color);
            border: 4px solid white;
            border-radius: 50%;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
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
            font-weight: 700;
            border: 3px solid var(--primary-color);
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            background: white;
            color: var(--primary-color);
        }
        
        .operacion-btn:hover {
            transform: scale(1.05);
            background: var(--primary-light);
        }
        
        .operacion-btn.selected {
            background: var(--primary-color);
            color: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .operacion-btn.disminuir.selected {
            background: var(--accent-color);
            border-color: #b71c1c;
            color: white;
        }
        
        .btn-accion-grande {
            padding: 20px 40px;
            font-size: 24px;
            font-weight: 700;
            border: 3px solid var(--primary-color);
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            margin: 10px;
        }
        
        .btn-preview {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-dark);
        }
        
        .btn-confirmar {
            background: #2e7d32;
            color: white;
            border-color: #1b5e20;
        }
        
        .btn-cancelar {
            background: var(--accent-color);
            color: white;
            border-color: #b71c1c;
        }
        
        .btn-volver {
            background: white;
            color: var(--primary-color);
        }
        
        .btn-accion-grande:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
        }
        
        .tabla-preview {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 18px;
        }
        
        .tabla-preview th {
            background: var(--primary-color);
            color: white;
            padding: 15px;
            text-align: left;
            font-size: 20px;
        }
        
        .tabla-preview td {
            padding: 12px 15px;
            border-bottom: 1px solid var(--primary-light);
            color: var(--text-main);
        }
        
        .tabla-preview tr:nth-child(even) {
            background: var(--bg-surface);
        }
        
        .tabla-preview tr:hover {
            background: var(--primary-light);
        }
        
        .precio-nuevo {
            font-weight: 700;
            font-size: 20px;
        }
        
        .precio-aumenta {
            color: #2e7d32;
        }
        
        .precio-disminuye {
            color: var(--accent-color);
        }
        
        .mensaje {
            padding: 20px;
            border-radius: 10px;
            font-size: 22px;
            font-weight: 700;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .mensaje.success {
            background: #e8f5e9;
            border: 2px solid #2e7d32;
            color: #2e7d32;
        }
        
        .mensaje.error {
            background: #ffebee;
            border: 2px solid #d32f2f;
            color: #d32f2f;
        }
        
        .advertencia {
            background: #fff8e1;
            border: 3px solid #ffb300;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            text-align: center;
        }
        
        .advertencia-texto {
            color: #f57f17;
            font-size: 24px;
            font-weight: 700;
        }
        
        .input-porcentaje {
            width: 150px;
            padding: 15px;
            font-size: 28px;
            text-align: center;
            background: white;
            border: 3px solid var(--primary-color);
            color: var(--primary-dark);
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
                        📈 AUMENTAR
                    </label>
                    <label class="operacion-btn disminuir" id="btnDisminuir">
                        <input type="radio" name="operacion" value="disminuir" style="display: none;">
                        📉 DISMINUIR
                    </label>
                </div>
                
                <div class="botones-accion-container">
                    <button type="submit" name="preview" class="btn-accion-grande btn-preview">
                        👁️ VER VISTA PREVIA
                    </button>
                    <a href="index.php" class="btn-accion-grande btn-volver" style="text-decoration: none;">
                        ← VOLVER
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
                    echo ($op == 'aumentar' ? '📈 Aumentando' : '📉 Disminuyendo') . " precios en <strong style='color: #ffd700;'>$pct%</strong>";
                    ?>
                </p>
                
                <div class="advertencia">
                    <p class="advertencia-texto">⚠️ ATENCIÓN: Esta acción modificará TODOS los precios de los productos</p>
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
                        ✅ CONFIRMAR CAMBIOS
                    </button>
                    <button type="submit" name="cancelar" class="btn-accion-grande btn-cancelar">
                        ❌ CANCELAR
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
