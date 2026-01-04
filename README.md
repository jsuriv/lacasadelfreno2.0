# Extractor de Productos desde PDF

Aplicación web para extraer imágenes de productos desde archivos PDF y gestionar su información con precios.

## 🚀 Características

- **Extracción de Imágenes**: Carga archivos PDF y extrae automáticamente todas las imágenes
- **Gestión de Productos**: Agrega nombre, descripción y precio a cada imagen extraída
- **Interfaz Moderna**: Diseño oscuro con efectos glassmorphism y animaciones suaves
- **Drag & Drop**: Arrastra archivos PDF directamente a la aplicación
- **Base de Datos**: Almacenamiento persistente de productos en MySQL
- **Responsive**: Funciona en dispositivos móviles y de escritorio

## 📋 Requisitos

- XAMPP (Apache + MySQL + PHP 7.4+)
- Navegador web moderno (Chrome, Firefox, Edge)

## 🔧 Instalación

### 1. Configurar XAMPP

Asegúrate de que XAMPP esté instalado y funcionando:
- Inicia **Apache**
- Inicia **MySQL**

### 2. Crear la Base de Datos

1. Abre phpMyAdmin en tu navegador: `http://localhost/phpmyadmin`
2. Haz clic en "Nuevo" para crear una nueva base de datos
3. Ve al directorio del proyecto: `c:\xampp\htdocs\lacasadelfreno2.0\database\`
4. Abre el archivo `schema.sql` en un editor de texto
5. Copia todo el contenido
6. En phpMyAdmin, pega el contenido en la pestaña "SQL" y haz clic en "Continuar"

**Alternativa rápida:**
También puedes importar directamente desde phpMyAdmin:
- Haz clic en "Importar"
- Selecciona el archivo `database/schema.sql`
- Haz clic en "Continuar"

### 3. Verificar Configuración

Verifica que el archivo `config/database.php` tenga las credenciales correctas:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Por defecto en XAMPP es vacío
define('DB_NAME', 'pdf_products_db');
```

## 🎯 Uso

### 1. Acceder a la Aplicación

Abre tu navegador y ve a: `http://localhost/lacasadelfreno2.0`

### 2. Cargar un PDF

- **Opción 1**: Arrastra un archivo PDF al área de carga
- **Opción 2**: Haz clic en "Seleccionar PDF" y elige un archivo

### 3. Extraer Imágenes

La aplicación procesará automáticamente el PDF y extraerá todas las imágenes. Verás:
- Una barra de progreso durante la extracción
- Las imágenes extraídas en una cuadrícula
- El número de imágenes encontradas

### 4. Agregar Producto

1. Haz clic en el botón "Agregar" en cualquier imagen extraída
2. Se abrirá un modal con la imagen
3. Completa los campos:
   - **Nombre del Producto** (requerido)
   - **Descripción** (opcional)
   - **Precio** (requerido)
4. Haz clic en "Guardar Producto"

### 5. Gestionar Productos

Los productos guardados aparecerán en la sección "Productos Guardados":
- Ver todos los productos con sus imágenes y precios
- Eliminar productos que ya no necesites

## 📁 Estructura del Proyecto

```
lacasadelfreno2.0/
├── api/
│   ├── save_product.php      # Guardar nuevos productos
│   ├── get_products.php       # Obtener lista de productos
│   └── delete_product.php     # Eliminar productos
├── config/
│   └── database.php           # Configuración de base de datos
├── css/
│   └── styles.css             # Estilos de la aplicación
├── database/
│   └── schema.sql             # Estructura de la base de datos
├── js/
│   └── app.js                 # Lógica de la aplicación
├── uploads/
│   └── products/              # Imágenes de productos (se crea automáticamente)
├── index.html                 # Página principal
└── README.md                  # Este archivo
```

## 🎨 Características Técnicas

### Frontend
- **HTML5** semántico
- **CSS3** con variables CSS, gradientes y glassmorphism
- **JavaScript** vanilla (sin frameworks)
- **PDF.js** para procesamiento de PDFs

### Backend
- **PHP 7.4+** con MySQLi
- **API REST** con respuestas JSON
- **Validación** de datos del lado del servidor
- **Manejo de errores** robusto

### Base de Datos
- **MySQL** con tablas optimizadas
- **Índices** para búsquedas rápidas
- **UTF-8** para soporte de caracteres especiales

## 🔍 Solución de Problemas

### Error: "No se puede conectar a la base de datos"
- Verifica que MySQL esté corriendo en XAMPP
- Confirma que la base de datos `pdf_products_db` exista
- Revisa las credenciales en `config/database.php`

### Las imágenes no se guardan
- Verifica que el directorio `uploads/products/` tenga permisos de escritura
- En Windows, normalmente XAMPP tiene los permisos correctos por defecto

### El PDF no se procesa
- Asegúrate de estar usando un navegador moderno
- Verifica que el PDF no esté corrupto
- Algunos PDFs muy grandes pueden tardar más en procesarse

## 📝 Notas

- La aplicación usa PDF.js desde CDN, requiere conexión a internet
- Las imágenes se almacenan en formato PNG
- El tamaño máximo de archivo depende de la configuración PHP (`upload_max_filesize`)

## 🎉 Listo para Usar

¡Ya está todo configurado! Ahora puedes cargar PDFs con imágenes de productos y comenzar a crear tu catálogo.
