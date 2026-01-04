<?php
include("conexion.php");

// Configurar cabeceras para descarga de CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=lista_precios_' . date('Y-m-d') . '.csv');

// Crear puntero de archivo para la salida
$output = fopen('php://output', 'w');

// Añadir BOM para que Excel reconozca UTF-8 correctamente
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Cabeceras del CSV
fputcsv($output, ['Codigo', 'Descripcion', 'Precio'], ';');

// Obtener productos
$query = "SELECT codigo, descripcion, precio FROM productos ORDER BY codigo ASC";
$result = $conexion->query($query);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['codigo'],
            $row['descripcion'],
            number_format($row['precio'], 2, '.', '')
        ], ';');
    }
}

fclose($output);
exit;
?>
