<?php 
session_start();
include("conexion.php");
require_once("utils.php");

// Función para buscar imagen por código en cualquier formato (muy flexible)
function buscarImagenPorCodigo($codigo, $ruta_origen, $ruta_destino) {
    // Intentar resolver en destino
    $encontrada = resolveImagePath($codigo, $ruta_destino);
    
    // Si se encontró pero es el fallback (.png inexistente), intentar en origen
    $path_dst = $ruta_destino . DIRECTORY_SEPARATOR . $encontrada;
    if (!file_exists($path_dst)) {
        $encontrada_origen = resolveImagePath($codigo, $ruta_origen);
        $path_src = $ruta_origen . DIRECTORY_SEPARATOR . $encontrada_origen;
        
        if (file_exists($path_src)) {
            if (!is_dir($ruta_destino)) mkdir($ruta_destino, 0777, true);
            @copy($path_src, $path_dst);
            return $encontrada_origen;
        }
    }
    
    return file_exists($path_dst) ? $encontrada : null;
}

// Procesar operaciones CRUD
if(isset($_POST['guardar'])){
    $codigo = $_POST['codigo'];
    $descripcion = $_POST['descripcion'];
    $precio = $_POST['precio'];
    $cantidad = $_POST['cantidad'];
    
    $foto = "";
    if(isset($_FILES['foto']) && $_FILES['foto']['error'] == 0){
        $nombre_foto = $_FILES['foto']['name'];
        $tipo = $_FILES['foto']['type'];
        if($tipo == "image/jpeg" || $tipo == "image/jpg" || $tipo == "image/png" || $tipo == "image/gif"){
            if(!is_dir("img_items")){
                mkdir("img_items", 0777, true);
            }
            move_uploaded_file($_FILES['foto']['tmp_name'], "img_items/".$nombre_foto);
            // Guardar solo el código sin extensión
            $foto = $codigo;
        }
    } else {
        // Si no se sube foto, usar el código sin extensión
        $foto = $codigo;
    }
    
    try {
        $stmt = $conexion->prepare("INSERT INTO productos (codigo, descripcion, precio, cantidad, foto) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdis", $codigo, $descripcion, $precio, $cantidad, $foto);
        $stmt->execute();
        $stmt->close();
        header("Location: index.php");
        exit;
    } catch (mysqli_sql_exception $e) {
        $error_msg = ($e->getCode() == 1062) ? "Error: El código '$codigo' ya existe." : "Error en base de datos: " . $e->getMessage();
        echo "<script>alert('".addslashes($error_msg)."'); window.history.back();</script>";
        exit;
    }
}

if(isset($_POST['modificar'])){
    $id = $_POST['id'];
    $codigo = $_POST['codigo'];
    $descripcion = $_POST['descripcion'];
    $precio = $_POST['precio'];
    $cantidad = $_POST['cantidad'];
    
    $foto = $_POST['foto_actual'] ?? "";
    // Si no hay foto actual, usar el código
    if(empty($foto)){
        $foto = $codigo;
    }
    
    if(isset($_FILES['foto']) && $_FILES['foto']['error'] == 0){
        $nombre_foto = $_FILES['foto']['name'];
        $tipo = $_FILES['foto']['type'];
        if($tipo == "image/jpeg" || $tipo == "image/jpg" || $tipo == "image/png" || $tipo == "image/gif"){
            if(!is_dir("img_items")){
                mkdir("img_items", 0777, true);
            }
            move_uploaded_file($_FILES['foto']['tmp_name'], "img_items/".$nombre_foto);
            // Guardar solo el código sin extensión
            $foto = $codigo;
        }
    }
    
    try {
        $stmt = $conexion->prepare("UPDATE productos SET codigo=?, descripcion=?, precio=?, cantidad=?, foto=? WHERE id=?");
        $stmt->bind_param("ssdisi", $codigo, $descripcion, $precio, $cantidad, $foto, $id);
        $stmt->execute();
        $stmt->close();
        header("Location: index.php");
        exit;
    } catch (mysqli_sql_exception $e) {
        $error_msg = ($e->getCode() == 1062) ? "Error: El código '$codigo' ya existe en otro producto." : "Error en base de datos: " . $e->getMessage();
        echo "<script>alert('".addslashes($error_msg)."'); window.history.back();</script>";
        exit;
    }
}

if(isset($_POST['eliminar'])){
    $id = $_POST['id'];
    $stmt = $conexion->prepare("DELETE FROM productos WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: index.php");
    exit;
}

// Cargar producto para editar
$producto_editar = null;
if(isset($_GET['editar'])){
    $id_editar = $_GET['editar'];
    $stmt = $conexion->prepare("SELECT * FROM productos WHERE id=?");
    $stmt->bind_param("i", $id_editar);
    $stmt->execute();
    $result = $stmt->get_result();
    $producto_editar = $result->fetch_assoc();
    $stmt->close();
}

// Inicializar array de productos acumulados en sesión
if(!isset($_SESSION['productos_acumulados_index'])){
    $_SESSION['productos_acumulados_index'] = [];
}

// Limpiar historial si se solicita
if(isset($_GET['limpiar_historial'])){
    $_SESSION['productos_acumulados_index'] = [];
    header("Location: index.php");
    exit();
}

// Buscar productos
$buscar = "";
$productos_encontrados = [];
$mostrar_modal = false;
$producto_buscar = null;

if(isset($_GET['buscar']) && !empty($_GET['buscar']) && isset($_GET['buscar_por'])){
    $buscar = trim($_GET['buscar']);
    
    // Validar que tenga al menos 3 caracteres
    if(strlen($buscar) >= 3){
        $buscar_por = $_GET['buscar_por'];
        $buscar_like = "%$buscar%";
        
        // Limpiar productos acumulados antes de nueva búsqueda
        $_SESSION['productos_acumulados_index'] = [];
        
        if($buscar_por == 'codigo'){
            // Buscar por código (coincidencia parcial con al menos 3 caracteres)
            $stmt = $conexion->prepare("SELECT * FROM productos WHERE codigo LIKE ? ORDER BY codigo, descripcion");
        } else {
            // Buscar por nombre (coincidencia parcial con al menos 3 caracteres)
            $stmt = $conexion->prepare("SELECT * FROM productos WHERE descripcion LIKE ? ORDER BY descripcion");
        }
        $stmt->bind_param("s", $buscar_like);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while($row = $result->fetch_assoc()){
            $productos_encontrados[] = $row;
            // Agregar a productos acumulados usando código como clave para evitar duplicados
            $_SESSION['productos_acumulados_index'][$row['codigo']] = $row;
        }
        $stmt->close();
        
        // Si hay un solo resultado, mostrar modal
        if(count($productos_encontrados) == 1){
            $producto_buscar = $productos_encontrados[0];
            $mostrar_modal = true;
        }
        // Si hay múltiples, se llenarán en el dropdown
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Control de Inventario - La Casa del Freno</title>
    <link rel="stylesheet" href="estilos.css">
    <meta charset="UTF-8">
</head>
<body>

<div class="formulario-control">
    <!-- Header -->
    <div class="header" style="position: relative;">
        <h1 class="titulo-principal">LA CASA DEL FRENO CONTROL DE INVENTARIO</h1>
        
        <!-- Logo integrado en el header -->
        <div class="logo-header">
            <img src="logo.jpg" alt="LA CASA DEL FRENO" class="logo">
            <div class="tagline">46 años a tú servicio</div>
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
                                ATENCION: Debe ingresar al menos 3 caracteres para buscar.
                            </p>
                        <?php elseif(!empty($productos_encontrados) && count($productos_encontrados) > 1): ?>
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

            <!-- Formulario CRUD -->
            <form action="index.php" method="POST" enctype="multipart/form-data" class="form-crud">
                <input type="hidden" name="id" value="<?= $producto_editar['id'] ?? '' ?>">
                <input type="hidden" name="foto_actual" value="<?= $producto_editar['foto'] ?? '' ?>">

                <div class="form-grid">
                    <div class="campo-formulario">
                        <label class="label-amarillo">Codigo</label>
                        <input type="text" name="codigo" value="<?= htmlspecialchars($producto_editar['codigo'] ?? '') ?>" required class="input-gris">
                    </div>

                    <div class="campo-formulario">
                        <label class="label-amarillo">Descripcion</label>
                        <input type="text" name="descripcion" value="<?= htmlspecialchars($producto_editar['descripcion'] ?? '') ?>" required class="input-gris">
                    </div>

                    <div class="campo-formulario">
                        <label class="label-amarillo">Precio</label>
                        <input type="number" step="0.01" name="precio" value="<?= $producto_editar['precio'] ?? '' ?>" required class="input-gris">
                    </div>

                    <div class="campo-formulario">
                        <label class="label-amarillo">Cantidad</label>
                        <input type="number" name="cantidad" value="<?= $producto_editar['cantidad'] ?? '' ?>" required class="input-gris">
                    </div>
                </div>

                <div class="campo-formulario">
                    <label class="label-amarillo">Foto (JPG/PNG/GIF)</label>
                    <input type="file" name="foto" accept="image/jpeg,image/jpg,image/png,image/gif" class="input-gris">
                    <p style="color: #999; font-size: 14px; margin-top: 5px;">Nota: Solo se guardará el código del producto (sin extensión)</p>
                </div>

                <div class="botones-accion">
                    <button type="button" onclick="limpiarFormulario()" class="btn-accion">Limpiar</button>
                    <button type="submit" name="modificar" class="btn-accion">Modificar</button>
                    <button type="submit" name="eliminar" class="btn-accion" onclick="return confirm('¿Está seguro de eliminar este producto?')">Eliminar</button>
                    <button type="submit" name="guardar" class="btn-accion">Añadir</button>
                </div>
                
                <div class="botones-secundarios" style="margin-top: 20px; display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">
                    <a href="actualizar_precios.php" class="btn-accion btn-actualizar-precios">ACTUALIZAR PRECIOS</a>
                    <a href="vender.php" class="btn-accion btn-vender-producto">VENDER PRODUCTO</a>
                </div>
            </form>
            </div>
            
            <!-- Panel derecho - Seleccionar producto -->
            <div class="panel-derecho-seleccionar">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <h3 class="label-amarillo" style="margin: 0; font-size: 20px;">SELECCIONAR PRODUCTO</h3>
                    <?php if(!empty($_SESSION['productos_acumulados_index'])): ?>
                        <a href="?limpiar_historial=1" class="btn-buscar" style="padding: 6px 12px; font-size: 12px; text-decoration: none; display: inline-block;">LIMPIAR</a>
                    <?php endif; ?>
                </div>
                <?php if(!empty($_SESSION['productos_acumulados_index'])): ?>
                    <p style="color: #4CAF50; margin-bottom: 10px; font-size: 14px;">
                        Productos acumulados: <?= count($_SESSION['productos_acumulados_index']) ?>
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
                    <select name="seleccionar" class="select-producto-grande" size="15">
                        <option value="">Seleccione producto...</option>
                        <?php
                        // Si hay productos acumulados en la sesión, mostrarlos
                        if(!empty($_SESSION['productos_acumulados_index'])){
                            // Ordenar productos acumulados por descripción
                            $productos_ordenados = $_SESSION['productos_acumulados_index'];
                            usort($productos_ordenados, function($a, $b) {
                                return strcmp($a['descripcion'], $b['descripcion']);
                            });
                            
                            foreach($productos_ordenados as $p):
                        ?>
                            <option value="<?= $p['id'] ?>" <?= (isset($_GET['seleccionar']) && $_GET['seleccionar'] == $p['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['codigo']." - ".$p['descripcion']." - Bs. ".number_format($p['precio'], 2)) ?>
                            </option>
                        <?php 
                            endforeach;
                        } else {
                            // Si no hay productos acumulados, mostrar todos los productos
                            $sql_productos = $conexion->query("SELECT * FROM productos ORDER BY descripcion");
                            while($p = $sql_productos->fetch_assoc()):
                        ?>
                            <option value="<?= $p['id'] ?>" <?= (isset($_GET['seleccionar']) && $_GET['seleccionar'] == $p['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['codigo']." - ".$p['descripcion']." - Bs. ".number_format($p['precio'], 2)) ?>
                            </option>
                        <?php 
                            endwhile;
                        }
                        ?>
                    </select>
                    <button type="submit" class="btn-seleccionar" style="margin-top: 10px; width: 100%;">VER PRODUCTO</button>
    </form>
            </div>
        </div>
    </div>

    
</div>

        <?php
// Si se selecciona un producto del dropdown, mostrar modal
if(isset($_GET['seleccionar'])){
    $id_sel = $_GET['seleccionar'];
    $stmt = $conexion->prepare("SELECT * FROM productos WHERE id=?");
    $stmt->bind_param("i", $id_sel);
    $stmt->execute();
    $result = $stmt->get_result();
    $producto_buscar = $result->fetch_assoc();
    $stmt->close();
    $mostrar_modal = true;
}

if($mostrar_modal && $producto_buscar):
?>
<!-- Modal de producto encontrado -->
<div id="modal-producto" class="modal-producto" style="display: block;">
    <div class="modal-contenido-producto">
        <div class="modal-header-producto">
            <h2 class="titulo-modal">PRODUCTO ENCONTRADO</h2>
        </div>
        <div class="modal-body-producto">
            <div class="producto-info-grid">
                <div class="producto-imagen-container">
                    <?php 
                        $ruta_origen_imagenes = "C:\\Users\\LA CASA DEL FRENO\\Desktop\\ImagenesItems";
                        $ruta_destino_imagenes = __DIR__ . "\\img_items";
                        
                        // Obtener código limpio (sin extensión si tiene)
                        $codigo_imagen = $producto_buscar['codigo'];
                        if(!empty($producto_buscar['foto'])){
                            // Si hay foto en BD, usar ese código (ya debería estar sin extensión)
                            $codigo_imagen = $producto_buscar['foto'];
                        }
                        
                        // Buscar imagen por código en cualquier formato
                        $imagen_encontrada = buscarImagenPorCodigo($codigo_imagen, $ruta_origen_imagenes, $ruta_destino_imagenes);
                        
                        if($imagen_encontrada):
                    ?>
                        <img src="img_items/<?= htmlspecialchars($imagen_encontrada) ?>" alt="Producto" class="producto-imagen-grande" onerror="this.onerror=null; this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'400\' height=\'400\'%3E%3Crect fill=\'%23222\' width=\'400\' height=\'400\'/%3E%3Ctext fill=\'%23999\' font-family=\'Arial\' font-size=\'18\' x=\'50%25\' y=\'50%25\' text-anchor=\'middle\' dy=\'.3em\'%3ESin imagen%3C/text%3E%3C/svg%3E';">
                    <?php else: ?>
                        <div class="producto-sin-imagen">Sin imagen</div>
                    <?php endif; ?>
                </div>
                <div class="producto-datos-container">
                    <div class="producto-dato">
                        <span class="producto-label">Código:</span>
                        <span class="producto-valor"><?= htmlspecialchars($producto_buscar['codigo']) ?></span>
                    </div>
                    <div class="producto-dato">
                        <span class="producto-label">Descripción:</span>
                        <span class="producto-valor"><?= htmlspecialchars($producto_buscar['descripcion']) ?></span>
                    </div>
                    <div class="producto-dato">
                        <span class="producto-label">Precio:</span>
                        <span class="producto-valor">Bs. <?= number_format($producto_buscar['precio'], 2) ?></span>
                    </div>
                    <div class="producto-dato">
                        <span class="producto-label">Cantidad:</span>
                        <span class="producto-valor"><?= $producto_buscar['cantidad'] ?> unidades</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-footer-producto">
            <button onclick="volverBuscar()" class="btn-modal-volver">VOLVER A BUSCAR</button>
            <a href="?editar=<?= $producto_buscar['id'] ?>" class="btn-modal-editar">EDITAR</a>
            <a href="vender.php?codigo=<?= urlencode($producto_buscar['codigo']) ?>" class="btn-modal-venta">VENTA</a>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function limpiarFormulario(){
    document.querySelector('.form-crud').reset();
    document.querySelector('input[name="id"]').value = '';
    document.querySelector('input[name="foto_actual"]').value = '';
    window.location.href = 'index.php';
}

// Cargar producto al seleccionar del dropdown grande
const selectProductoGrande = document.querySelector('.select-producto-grande');
if(selectProductoGrande){
    selectProductoGrande.addEventListener('change', function(){
        if(this.value){
            window.location.href = '?seleccionar=' + this.value;
        }
    });
}

function volverBuscar(){
    const params = new URLSearchParams(window.location.search);
    // Si estamos en un resultado automático (buscar seteado pero seleccionar NO),
    // limpiar todo para evitar el bucle infinito.
    if(params.has('buscar') && !params.has('seleccionar')){
        window.location.href = 'index.php';
    } else {
        // Si venimos de una selección manual, solo quitar el ID seleccionado
        params.delete('seleccionar');
        const query = params.toString();
        if(query){
            window.location.href = 'index.php?' + query;
        } else {
            window.location.href = 'index.php';
        }
    }
}

// Cerrar modal al hacer clic fuera
document.addEventListener('click', function(e){
    const modal = document.getElementById('modal-producto');
    if(modal && e.target === modal){
        volverBuscar();
    }
});
</script>

</body>
</html>
