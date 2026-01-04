<?php 
session_start();
include("conexion.php");

// Inicializar array de productos acumulados en sesión
if(!isset($_SESSION['productos_acumulados'])){
    $_SESSION['productos_acumulados'] = [];
}

// Limpiar historial si se solicita
if(isset($_GET['limpiar_historial'])){
    $_SESSION['productos_acumulados'] = [];
    header("Location: vender.php");
    exit();
}

// Buscar productos
$buscar = "";
$productos_encontrados = [];

if(isset($_GET['buscar']) && !empty($_GET['buscar']) && isset($_GET['buscar_por'])){
    $buscar = trim($_GET['buscar']);
    
    // Validar que tenga al menos 3 caracteres
    if(strlen($buscar) >= 3){
        $buscar_por = $_GET['buscar_por'];
        $buscar_like = "%$buscar%";
        
        // Limpiar productos acumulados antes de nueva búsqueda
        $_SESSION['productos_acumulados'] = [];
        
        if($buscar_por == 'codigo'){
            // Buscar por código (coincidencia parcial con al menos 3 caracteres)
            $stmt = $conexion->prepare("SELECT * FROM productos WHERE cantidad > 0 AND codigo LIKE ? ORDER BY codigo, descripcion");
        } else {
            // Buscar por nombre (coincidencia parcial con al menos 3 caracteres)
            $stmt = $conexion->prepare("SELECT * FROM productos WHERE cantidad > 0 AND descripcion LIKE ? ORDER BY descripcion");
        }
        $stmt->bind_param("s", $buscar_like);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while($row = $result->fetch_assoc()){
            $productos_encontrados[] = $row;
            // Agregar a productos acumulados usando código como clave para evitar duplicados
            $_SESSION['productos_acumulados'][$row['codigo']] = $row;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Vender Producto - La Casa del Freno</title>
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
        <h1 class="titulo-principal">VENDER PRODUCTO</h1>
        <div class="marca">
            <h2 class="nombre-empresa">LA CASA DEL FRENO</h2>
        </div>
    </div>

    <div class="contenido-principal">
        <div class="contenido-grid">
            <!-- Panel izquierdo -->
            <div class="panel-izquierdo">
                <!-- Búsqueda -->
                <div class="seccion-busqueda">
                    <form method="GET" class="form-busqueda">
                        <input type="text" name="buscar" placeholder="Buscar por código o nombre (mínimo 3 letras)" value="<?= htmlspecialchars($buscar) ?>" class="input-busqueda" minlength="3">
                        <div style="display: flex; gap: 15px; margin-top: 15px;">
                            <button type="submit" name="buscar_por" value="codigo" class="btn-buscar">Buscar Por Codigo</button>
                            <button type="submit" name="buscar_por" value="nombre" class="btn-buscar">Buscar Por Nombre</button>
                        </div>
                        <?php if(!empty($buscar) && strlen($buscar) < 3): ?>
                            <p style="color: #ff6b6b; margin-top: 15px; font-size: 20px; font-weight: bold;">
                                ⚠️ Debe ingresar al menos 3 caracteres para buscar.
                            </p>
                        <?php elseif(!empty($productos_encontrados) && count($productos_encontrados) > 0): ?>
                            <p style="color: yellow; margin-top: 15px; font-size: 20px; font-weight: bold;">
                                Se encontraron <?= count($productos_encontrados) ?> productos. Seleccione uno del menú a la derecha.
                            </p>
                        <?php elseif(!empty($buscar) && strlen($buscar) >= 3 && empty($productos_encontrados)): ?>
                            <p style="color: #ff6b6b; margin-top: 15px; font-size: 20px; font-weight: bold;">
                                No se encontraron productos con "<?= htmlspecialchars($buscar) ?>"
                            </p>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- Formulario de venta -->
                <form method="POST" action="factura.php" class="form-crud" id="form-venta">
                    <input type="hidden" name="codigo" id="input-codigo-producto" value="<?= htmlspecialchars($codigo_seleccionado ?? '') ?>">
                    <div class="campo-formulario">
                        <label class="label-amarillo">Cantidad a vender</label>
                        <input type="number" name="cantidad" min="1" required class="input-gris" id="input-cantidad">
                    </div>

                    <div class="botones-accion">
                        <button type="submit" class="btn-accion" style="background: yellow; color: black; font-size: 22px;">Generar Factura</button>
                    </div>
                </form>
            </div>

            <!-- Panel derecho para seleccionar producto -->
            <div class="panel-derecho-seleccionar">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 class="label-amarillo" style="margin: 0; font-size: 26px;">SELECCIONAR PRODUCTO</h3>
                    <?php if(!empty($_SESSION['productos_acumulados'])): ?>
                        <a href="?limpiar_historial=1" class="btn-buscar" style="padding: 8px 15px; font-size: 14px; text-decoration: none; display: inline-block;">🗑️ Limpiar Historial</a>
                    <?php endif; ?>
                </div>
                <?php if(!empty($_SESSION['productos_acumulados'])): ?>
                    <p style="color: #4CAF50; margin-bottom: 15px; font-size: 16px;">
                        📋 Productos acumulados: <?= count($_SESSION['productos_acumulados']) ?>
                    </p>
                <?php endif; ?>
                <form method="GET" class="form-seleccionar">
                    <?php
                    // Preservar parámetros de búsqueda si existen
                    $buscar_param = isset($_GET['buscar']) ? htmlspecialchars($_GET['buscar']) : '';
                    $buscar_por_param = isset($_GET['buscar_por']) ? htmlspecialchars($_GET['buscar_por']) : '';
                    if($buscar_param && $buscar_por_param){
                        echo '<input type="hidden" name="buscar" value="'.$buscar_param.'">';
                        echo '<input type="hidden" name="buscar_por" value="'.$buscar_por_param.'">';
                    }
                    ?>
                    <select name="codigo" class="select-producto-grande" size="15" id="select-producto" required>
                        <option value="">Seleccione producto...</option>
                        <?php
                        $codigo_seleccionado = $_GET['codigo'] ?? '';
                        
                        // Si hay productos acumulados en la sesión, mostrarlos
                        if(!empty($_SESSION['productos_acumulados'])){
                            // Ordenar productos acumulados por descripción
                            $productos_ordenados = $_SESSION['productos_acumulados'];
                            usort($productos_ordenados, function($a, $b) {
                                return strcmp($a['descripcion'], $b['descripcion']);
                            });
                            
                            foreach($productos_ordenados as $p):
                        ?>
                            <option value="<?= htmlspecialchars($p['codigo']) ?>" <?= ($codigo_seleccionado == $p['codigo']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['codigo']." - ".$p['descripcion']." (Stock: ".$p['cantidad'].")") ?>
                            </option>
                        <?php 
                            endforeach;
                        } else {
                            // Si no hay productos acumulados, mostrar todos los productos con stock
                            $sql_productos = $conexion->query("SELECT * FROM productos WHERE cantidad > 0 ORDER BY descripcion");
                            while($p = $sql_productos->fetch_assoc()):
                        ?>
                            <option value="<?= htmlspecialchars($p['codigo']) ?>" <?= ($codigo_seleccionado == $p['codigo']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['codigo']." - ".$p['descripcion']." (Stock: ".$p['cantidad'].")") ?>
                            </option>
                        <?php 
                            endwhile;
                        }
                        ?>
                    </select>
                    <button type="submit" class="btn-seleccionar" style="margin-top: 15px; width: 100%;">SELECCIONAR PRODUCTO</button>
                </form>
            </div>
        </div>
    </div>

    <div class="boton-venta">
        <a href="index.php" class="btn-venta">VOLVER AL INVENTARIO</a>
    </div>
</div>

<script>
// Cuando se selecciona un producto, actualizar el formulario de venta
document.getElementById('select-producto').addEventListener('change', function() {
    var codigo = this.value;
    var inputCodigo = document.getElementById('input-codigo-producto');
    if(inputCodigo) {
        inputCodigo.value = codigo;
    }
});

// Si hay un código seleccionado al cargar la página, establecerlo
<?php if($codigo_seleccionado): ?>
    var selectProducto = document.getElementById('select-producto');
    if(selectProducto) {
        selectProducto.value = '<?= htmlspecialchars($codigo_seleccionado) ?>';
        var event = new Event('change');
        selectProducto.dispatchEvent(event);
    }
<?php endif; ?>
</script>

</body>
</html>
