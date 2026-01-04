# Guía de Configuración - Base de Datos

## Paso 1: Abrir phpMyAdmin

1. Asegúrate de que **XAMPP** está corriendo con **Apache** y **MySQL** activos
2. Abre tu navegador y ve a: `http://localhost/phpmyadmin`

## Paso 2: Crear la Base de Datos

### Opción A: Importar desde archivo (RECOMENDADO)

1. En phpMyAdmin, haz clic en la pestaña **"Importar"** en el menú superior
2. Haz clic en **"Seleccionar archivo"**
3. Navega a: `c:\xampp\htdocs\lacasadelfreno2.0\database\schema.sql`
4. Haz clic en **"Continuar"** al final de la página
5. Verás un mensaje de éxito: "Importación finalizada correctamente"

### Opción B: Crear manualmente

Si prefieres crear la base de datos manualmente:

1. Haz clic en **"Nuevo"** en la barra lateral izquierda
2. Nombre de la base de datos: `pdf_products_db`
3. Cotejamiento: `utf8mb4_unicode_ci`
4. Haz clic en **"Crear"**
5. Ahora ve a la pestaña **"SQL"**
6. Copia y pega el siguiente código:

```sql
-- Tabla de productos
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(50) NOT NULL,
    nombre VARCHAR(255) NOT NULL,
    descripcion TEXT,
    precio DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    imagen_url TEXT NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_codigo (codigo),
    INDEX idx_nombre (nombre),
    INDEX idx_fecha_creacion (fecha_creacion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

7. Haz clic en **"Continuar"**

## Paso 3: Verificar la Estructura

1. En phpMyAdmin, selecciona la base de datos `pdf_products_db` de la barra lateral
2. Haz clic en la tabla `products`
3. Ve a la pestaña **"Estructura"**
4. Deberías ver los siguientes campos:
   - `id` (INT, AUTO_INCREMENT, Primary Key)
   - **`codigo` (VARCHAR 50)** ← NUEVO
   - `nombre` (VARCHAR 255)
   - `descripcion` (TEXT)
   - `precio` (DECIMAL 10,2)
   - `imagen_url` (TEXT)
   - `fecha_creacion` (TIMESTAMP)
   - `fecha_actualizacion` (TIMESTAMP)

## ¡Listo!

La base de datos ya está configurada y lista para usar. Ahora puedes:

1. Ir a: `http://localhost/lacasadelfreno2.0`
2. Cargar tu PDF de productos FRICCIÓN
3. Ver cada producto extraído individualmente
4. Hacer clic en "Agregar" en cualquier producto
5. Completar:
   - **Código** (ej: D394, D396, D558)
   - **Nombre** (ej: "Pastilla de freno BMW")
   - **Descripción** (ej: "BMW 520i / 525i AÑO 89-97 DEL.")
   - **Precio** (ej: 150.00)
6. Guardar y ver tus productos en la lista

## Campos Importantes

### Código del Producto
- **Requerido**: SÍ
- **Ejemplo**: D394, D396, D558, D681
- Se guarda desde la imagen del PDF
- Se muestra destacado en la tarjeta del producto

### Nombre del Producto
- **Requerido**: SÍ  
- **Ejemplo**: "Pastilla de freno delantero BMW"

### Descripción
- **Requerido**: NO
- **Ejemplo**: "BMW 520i / 525i AÑO 89-97 DEL. - 156.4 x 63.6 x 16.3"

### Precio
- **Requerido**: SÍ
- **Formato**: Decimal con 2 decimales
- **Ejemplo**: 150.00
