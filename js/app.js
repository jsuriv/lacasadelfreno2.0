// ============================================
// ESTADO DE LA APLICACIÓN
// ============================================
let extractedImages = [];
let currentImageData = null;
let products = [];

// ============================================
// INICIALIZACIÓN
// ============================================
document.addEventListener('DOMContentLoaded', () => {
    initializeApp();
});

function initializeApp() {
    // Verificación IMPORTANTE para evitar errores de CORS
    if (window.location.protocol === 'file:') {
        alert('⚠️ ¡ERROR DE EJECUCIÓN!\n\nEstás abriendo el archivo directamente.\nDebes usar XAMPP para que funcione la base de datos.\n\nUsa esta dirección en tu navegador:\nhttp://localhost/lacasadelfreno2.0/');
        showToast('Error: Abre la página desde localhost', 'error');
        return;
    }

    setupEventListeners();
    loadProducts();
    showToast('Aplicación lista', 'info');
}

// ============================================
// EVENT LISTENERS
// ============================================
function setupEventListeners() {
    const uploadArea = document.getElementById('uploadArea');
    const pdfInput = document.getElementById('pdfInput');
    const productForm = document.getElementById('productForm');

    // Drag and drop
    uploadArea.addEventListener('dragover', (e) => {
        e.preventDefault();
        uploadArea.classList.add('dragover');
    });

    uploadArea.addEventListener('dragleave', () => {
        uploadArea.classList.remove('dragover');
    });

    uploadArea.addEventListener('drop', (e) => {
        e.preventDefault();
        uploadArea.classList.remove('dragover');
        const file = e.dataTransfer.files[0];
        if (file && file.type === 'application/pdf') {
            handlePDFFile(file);
        } else {
            showToast('Por favor, selecciona un archivo PDF válido', 'error');
        }
    });

    // File input change
    pdfInput.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (file) {
            handlePDFFile(file);
        }
    });

    // Product form submit
    productForm.addEventListener('submit', (e) => {
        e.preventDefault();
        saveProduct();
    });
}

// ============================================
// MANEJO DE PDF
// ============================================
// Variables globales para el PDF cargado
let currentPDFDocument = null;
const STORAGE_KEY_FORMATS = 'pdf_extractor_formats';

// ============================================
// MANEJO DE PDF
// ============================================
async function handlePDFFile(file) {
    // Mostrar información del archivo
    document.getElementById('fileName').textContent = file.name;
    document.getElementById('fileSize').textContent = formatFileSize(file.size);
    document.getElementById('uploadArea').style.display = 'none';
    document.getElementById('fileInfo').style.display = 'flex'; // Info file visible
    document.getElementById('extractionConfig').style.display = 'none'; // Config hidden initially
    document.getElementById('progressContainer').style.display = 'block'; // Show loader for initial parse

    try {
        updateProgress(10, 'Analizando archivo...');
        const arrayBuffer = await file.arrayBuffer();

        // Cargar documento PDF en memoria pero NO extraer aún
        currentPDFDocument = await pdfjsLib.getDocument({ data: arrayBuffer }).promise;

        // Configurar panel de extracción
        document.getElementById('progressContainer').style.display = 'none'; // Hide loader
        document.getElementById('extractionConfig').style.display = 'block'; // Show config panel

        // Auto-rellenar rangos
        document.getElementById('startPage').value = 1;
        document.getElementById('endPage').value = currentPDFDocument.numPages;
        document.getElementById('endPage').max = currentPDFDocument.numPages;

        // Cargar formatos guardados
        loadExtractionFormats();

        showToast(`PDF cargado. Selecciona páginas y formato.`, 'info');

    } catch (error) {
        console.error('Error al procesar PDF:', error);
        showToast('Error al leer el PDF', 'error');
        removeFile();
    }
}

function loadExtractionFormats() {
    const select = document.getElementById('extractionFormatSelect');
    // Mantener la opción por defecto y limpiar el resto
    select.innerHTML = '<option value="default">Por Defecto (FRICCIÓN)</option>';

    const stored = localStorage.getItem(STORAGE_KEY_FORMATS);
    if (stored) {
        const formats = JSON.parse(stored);
        Object.keys(formats).forEach(name => {
            const option = document.createElement('option');
            option.value = name;
            option.textContent = name;
            select.appendChild(option);
        });
    }
}

async function startExtraction() {
    if (!currentPDFDocument) return;

    const startPage = parseInt(document.getElementById('startPage').value);
    const endPage = parseInt(document.getElementById('endPage').value);
    const formatName = document.getElementById('extractionFormatSelect').value;

    if (isNaN(startPage) || isNaN(endPage) || startPage < 1 || endPage > currentPDFDocument.numPages || startPage > endPage) {
        showToast('Rango de páginas inválido', 'error');
        return;
    }

    // Obtener configuración del formato
    let formatConfig = null;
    if (formatName !== 'default') {
        const stored = localStorage.getItem(STORAGE_KEY_FORMATS);
        if (stored) {
            const formats = JSON.parse(stored);
            formatConfig = formats[formatName];
        }
    }

    // Ocultar config y mostrar progreso
    document.getElementById('extractionConfig').style.display = 'none';
    const progressContainer = document.getElementById('progressContainer');
    progressContainer.style.display = 'block';

    extractedImages = []; // Resetear array

    try {
        const totalToProcess = endPage - startPage + 1;
        let processed = 0;

        for (let pageNum = startPage; pageNum <= endPage; pageNum++) {
            const page = await currentPDFDocument.getPage(pageNum);
            const images = await extractImagesFromPage(page, pageNum, formatConfig);
            extractedImages.push(...images);

            processed++;
            const progress = (processed / totalToProcess) * 100;
            updateProgress(progress, `Procesando página ${pageNum}...`);
        }

        updateProgress(100, '¡Extracción completada!');

        setTimeout(() => {
            progressContainer.style.display = 'none';
            displayExtractedImages();
            showToast(`Se extrajeron ${extractedImages.length} imágenes`, 'success');
        }, 500);

    } catch (error) {
        console.error('Error durante extracción:', error);
        showToast('Error en el proceso de extracción', 'error');
        document.getElementById('extractionConfig').style.display = 'block'; // Volver a mostrar config si falla
    }
}

async function extractImagesFromPage(page, pageNum, formatConfig) {
    const viewport = page.getViewport({ scale: 3.0 }); // Aumentado para mejor calidad
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d');
    canvas.width = viewport.width;
    canvas.height = viewport.height;

    await page.render({
        canvasContext: context,
        viewport: viewport
    }).promise;

    // Detectar productos usando método de cuadrícula con CONFIGURACIÓN DINÁMICA
    const productRegions = detectProductGrid(canvas.width, canvas.height, formatConfig);

    // Extraer cada producto individual SIN redimensionar
    const products = [];
    for (let i = 0; i < productRegions.length; i++) {
        const region = productRegions[i];

        // Crear canvas con el tamaño EXACTO de la región
        const productCanvas = document.createElement('canvas');
        const productContext = productCanvas.getContext('2d');

        productCanvas.width = region.width;
        productCanvas.height = region.height;

        // Fondo blanco
        productContext.fillStyle = '#ffffff';
        productContext.fillRect(0, 0, productCanvas.width, productCanvas.height);

        // Copiar la región EXACTA sin redimensionar
        productContext.drawImage(
            canvas,
            region.x,
            region.y,
            region.width,
            region.height,
            0,
            0,
            region.width,
            region.height
        );

        const productData = productCanvas.toDataURL('image/png');

        products.push({
            data: productData,
            pageNum: pageNum,
            productNum: i + 1,
            width: region.width,
            height: region.height
        });
    }

    return products;
}

// Detectar productos usando método de cuadrícula (Columnas x Filas DINÁMICO)
function detectProductGrid(pageWidth, pageHeight, config = null) {
    const regions = [];

    // Valores por defecto (Fricción: 4 Cols x 2 Rows)
    let cols = 4;
    let rows = 2;

    let marginTop, marginBottom, marginLeft, marginRight, gapX, gapY;

    if (config) {
        // Usar configuración personalizada
        // Si la config tiene filas/columnas, las usamos. Si no, fallback a 4x2
        if (config.cols) cols = parseInt(config.cols);
        if (config.rows) rows = parseInt(config.rows);

        marginTop = pageHeight * (parseFloat(config.marginTop) / 100);
        marginBottom = pageHeight * (parseFloat(config.marginBottom) / 100);
        marginLeft = pageWidth * (parseFloat(config.marginLeft) / 100);
        marginRight = pageWidth * (parseFloat(config.marginRight) / 100);

        // Gaps recalculados
        const usableW = pageWidth - marginLeft - marginRight;
        const usableH = pageHeight - marginTop - marginBottom;

        gapX = usableW * (parseFloat(config.gapX) / 100);
        gapY = usableH * (parseFloat(config.gapY) / 100);

    } else {
        // CONFIGURACIÓN POR DEFECTO (FRICCIÓN)
        marginTop = pageHeight * 0.1310;
        marginBottom = pageHeight * 0.0710;
        marginLeft = pageWidth * 0.0310;
        marginRight = pageWidth * 0.0280;

        const usableW = pageWidth - marginLeft - marginRight;
        const usableH = pageHeight - marginTop - marginBottom;
        gapX = usableW * 0.0090;
        gapY = usableH * 0.0100;
    }

    // Área útil
    const usableWidth = pageWidth - marginLeft - marginRight;
    const usableHeight = pageHeight - marginTop - marginBottom;

    // Dimensiones de cada celda
    const cellWidth = (usableWidth - (gapX * (cols - 1))) / cols;
    const cellHeight = (usableHeight - (gapY * (rows - 1))) / rows;

    // Crear regiones para cada producto
    for (let row = 0; row < rows; row++) {
        for (let col = 0; col < cols; col++) {
            const x = marginLeft + (col * (cellWidth + gapX));
            const y = marginTop + (row * (cellHeight + gapY));

            regions.push({
                x: Math.round(x),
                y: Math.round(y),
                width: Math.round(cellWidth),
                height: Math.round(cellHeight)
            });
        }
    }

    return regions;
}

function displayExtractedImages() {
    const imagesSection = document.getElementById('imagesSection');
    const imagesGrid = document.getElementById('imagesGrid');
    const imageBadge = document.getElementById('imageBadge');

    imagesSection.style.display = 'block';
    imageBadge.textContent = extractedImages.length;

    imagesGrid.innerHTML = '';

    extractedImages.forEach((image, index) => {
        const card = document.createElement('div');
        card.className = 'image-card';

        // Determinar el texto de identificación
        let labelText = `Pág ${image.pageNum}`;
        if (image.productNum) {
            labelText += ` - Prod ${image.productNum}`;
        }

        card.innerHTML = `
            <img src="${image.data}" alt="Imagen ${index + 1}">
            <div class="image-card-footer">
                <span class="image-number">${labelText}</span>
                <div class="card-actions">
                    <button class="btn-icon delete" onclick="deleteExtractedImage(${index})" title="Eliminar">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path d="M6 18L18 6M6 6l12 12" stroke-width="2" stroke-linecap="round" />
                        </svg>
                    </button>
                    <button class="btn-add" onclick="openProductModal(${index})">
                        Agregar
                    </button>
                </div>
            </div>
        `;
        imagesGrid.appendChild(card);
    });
}

function deleteExtractedImage(index) {
    extractedImages.splice(index, 1);
    displayExtractedImages();
    showToast('Imagen eliminada', 'success');
}

async function saveAllProducts() {
    if (extractedImages.length === 0) {
        showToast('No hay imágenes para guardar', 'error');
        return;
    }

    if (!confirm(`¿Estás seguro de guardar ${extractedImages.length} productos automáticamente? Esto puede tardar unos momentos.`)) {
        return;
    }

    const progressContainer = document.getElementById('progressContainer');
    progressContainer.style.display = 'block';

    let savedCount = 0;
    let errorCount = 0;

    for (let i = 0; i < extractedImages.length; i++) {
        const image = extractedImages[i];
        updateProgress(((i + 1) / extractedImages.length) * 100, `Procesando producto ${i + 1} de ${extractedImages.length}...`);

        try {
            // 1. Ejecutar OCR para obtener datos
            const ocrData = await performOCR(image.data);

            // 2. Preparar datos (usar valores por defecto si falla OCR)
            const productData = {
                codigo: ocrData.code || `SIN-CODIGO-${Date.now()}-${i}`,
                aplicacion: ocrData.application || 'Sin Aplicación Detectada', // nombre -> aplicacion
                medida: ocrData.measure || 'Sin Medida Detectada', // descripcion -> medida
                precio: 0.00,
                imagen: image.data
            };

            // 3. Enviar al servidor
            const response = await fetch('api/save_product.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(productData)
            });

            const textResponse = await response.text();
            let result;
            try {
                result = JSON.parse(textResponse);
            } catch (e) {
                console.error('Server Response NOT JSON:', textResponse);
                throw new Error('Respuesta inválida del servidor: ' + textResponse.substring(0, 100));
            }

            if (!response.ok) {
                throw new Error(result.error || `HTTP Error: ${response.status}`);
            }

            if (result.success) {
                savedCount++;
            } else {
                console.error(`Error guardando prod ${i}:`, result.error);
                errorCount++;
            }

        } catch (error) {
            console.error(`Error procesando prod ${i}:`, error);
            errorCount++;
        }
    }

    // Finalizar
    progressContainer.style.display = 'none';
    extractedImages = []; // Limpiar lista
    displayExtractedImages();
    loadProducts(); // Recargar lista de guardados

    if (errorCount === 0) {
        showToast(`¡${savedCount} productos guardados exitosamente!`, 'success');
    } else {
        showToast(`Se guardaron ${savedCount} productos. ${errorCount} fallaron.`, 'warning');
    }
}

function updateProgress(percentage, text) {
    document.getElementById('progressFill').style.width = percentage + '%';
    document.getElementById('progressText').textContent = text;
}

function removeFile() {
    document.getElementById('uploadArea').style.display = 'block';
    document.getElementById('fileInfo').style.display = 'none';
    document.getElementById('extractionConfig').style.display = 'none'; // Nuevo
    document.getElementById('pdfInput').value = '';
    document.getElementById('imagesSection').style.display = 'none';
    extractedImages = [];
    currentPDFDocument = null; // Resetear documento
}

// ============================================
// MODAL DE PRODUCTO
// ============================================
async function openProductModal(imageIndex) {
    currentImageData = extractedImages[imageIndex];
    const modal = document.getElementById('productModal');
    const productImage = document.getElementById('productImage');

    productImage.src = currentImageData.data;
    modal.classList.add('active');

    // Resetear formulario (Variables locales para UI)
    document.getElementById('productCode').value = 'Detectando...';
    document.getElementById('productName').value = 'Detectando...';
    document.getElementById('productDescription').value = 'Detectando...';
    document.getElementById('productPrice').value = '0.00';

    // Ejecutar OCR
    showToast('Analizando texto de la imagen...', 'info');
    try {
        const details = await performOCR(currentImageData.data);

        document.getElementById('productCode').value = details.code || '';
        document.getElementById('productName').value = details.application || '';
        document.getElementById('productDescription').value = details.measure || '';

        // Si no detectó algo, dejar vacío para que el usuario escriba
        if (!details.code) document.getElementById('productCode').value = '';
        if (!details.application) document.getElementById('productName').value = '';
        if (!details.measure) document.getElementById('productDescription').value = '';

        showToast('Texto detectado', 'success');
    } catch (error) {
        console.error('OCR Error:', error);
        showToast('No se pudo detectar el texto automáticamente', 'error');
        document.getElementById('productCode').value = '';
        document.getElementById('productName').value = '';
        document.getElementById('productDescription').value = '';
    }

    document.getElementById('productCode').focus();
}


async function performOCR(imageData) {
    if (typeof Tesseract === 'undefined') return {};

    try {
        const result = await Tesseract.recognize(
            imageData,
            'eng', // Usamos inglés porque funciona mejor para caracteres alfanuméricos generales
            { logger: m => console.log(m) }
        );

        const text = result.data.text;
        console.log('OCR Raw Text:', text);

        // Procesar el texto
        const lines = text.split('\n').map(l => l.trim()).filter(l => l.length > 0);

        let code = '';
        let application = '';
        let measure = '';

        // 1. Buscar Código (Generalmente la primera línea o empieza con D)
        // Buscamos patrones como D1234, D-1234
        const codeRegex = /D\s*[\d]{3,5}[A-Z]*/i;

        // Buscar código en las primeras líneas
        for (let i = 0; i < Math.min(3, lines.length); i++) {
            const match = lines[i].match(codeRegex);
            if (match) {
                code = match[0].replace(/\s+/g, '').toUpperCase();
                break;
            }
        }

        // 2. Buscar Aplicación y Medida
        // Estrategia: Buscar las palabras clave "APLICACION" y "MEDIDA" con flexibilidad (regex)
        const fullText = lines.join(' ');

        // Normalizar texto para búsqueda
        const normalizedText = fullText.toUpperCase();

        // Buscar índices aproximados usando Regex para tolerar fallos de OCR
        // Ej: APLICACION, APLICACIÓN, APLICAC10N, etc.
        const appMatch = normalizedText.match(/APLICACI[OÓ0]N/);
        const measureMatch = normalizedText.match(/MEDID[A4]/);

        const appIndex = appMatch ? appMatch.index : -1;
        const measureIndex = measureMatch ? measureMatch.index : -1;

        if (appIndex !== -1) {
            let start = appIndex + 10; // Largo de APLICACION
            let end = measureIndex !== -1 && measureIndex > appIndex ? measureIndex : normalizedText.length;

            // Extraer del texto original usando los índices
            // (La longitud de APLICACION puede variar si es fuzzy, pero +10 es seguro aprox)
            application = fullText.substring(start, end).trim();

            // Limpiar basura del inicio (: . -)
            application = application.replace(/^[:\.\-\s]+/, '');
        }

        if (measureIndex !== -1) {
            let start = measureIndex + 6; // Largo de MEDIDA
            measure = fullText.substring(start).trim();
            // Limpiar basura del inicio
            measure = measure.replace(/^[:\.\-\s]+/, '');
        }

        return { code, application, measure };

    } catch (e) {
        console.error(e);
        return {};
    }
}

function closeProductModal() {
    const modal = document.getElementById('productModal');
    modal.classList.remove('active');
    currentImageData = null;
}

// Click fuera del modal para cerrar
document.addEventListener('click', (e) => {
    const modal = document.getElementById('productModal');
    if (e.target === modal) {
        closeProductModal();
    }
});

// ============================================
// GUARDAR PRODUCTO
// ============================================
async function saveProduct() {
    const codigo = document.getElementById('productCode').value.trim();
    // Element IDs are still same as per HTML, but variables map to new fields
    const aplicacion = document.getElementById('productName').value.trim();
    const medida = document.getElementById('productDescription').value.trim();
    const precio = parseFloat(document.getElementById('productPrice').value);

    // Validation
    if (!codigo || !aplicacion || isNaN(precio)) {
        showToast('Por favor, completa todos los campos requeridos', 'error');
        return;
    }

    if (!currentImageData) {
        showToast('No hay imagen seleccionada', 'error');
        return;
    }

    try {
        const response = await fetch('api/save_product.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                codigo: codigo,
                aplicacion: aplicacion, // Mapped to new field
                medida: medida, // Mapped to new field
                precio: precio,
                imagen: currentImageData.data // Enviamos la imagen en base64
            })
        });

        const textResponse = await response.text();
        let result;
        try {
            result = JSON.parse(textResponse);
        } catch (e) {
            console.error('Server Response NOT JSON:', textResponse);
            showToast('Error del servidor (ver consola): ' + textResponse.substring(0, 50), 'error');
            return;
        }

        if (result.success) {
            showToast('Producto guardado exitosamente', 'success');
            closeProductModal();
            loadProducts();
        } else {
            showToast(result.error || 'Error al guardar el producto', 'error');
        }

    } catch (error) {
        console.error('Error:', error);
        showToast('Error de conexión con el servidor', 'error');
    }
}

// ============================================
// CARGAR PRODUCTOS
// ============================================
async function loadProducts() {
    try {
        const response = await fetch('api/get_products.php');
        const result = await response.json();

        if (result.success) {
            products = result.products;
            displayProducts();
        } else {
            console.error('Error al cargar productos:', result.error);
        }

    } catch (error) {
        console.error('Error al cargar productos:', error);
    }
}

function displayProducts() {
    const productsGrid = document.getElementById('productsGrid');
    const productBadge = document.getElementById('productBadge');

    productBadge.textContent = products.length;

    if (products.length === 0) {
        productsGrid.innerHTML = `
            <div class="empty-state">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                    <path d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <p>No hay productos guardados</p>
                <p class="empty-hint">Extrae imágenes de un PDF y agrega productos</p>
            </div>
        `;
        return;
    }

    productsGrid.innerHTML = '';

    products.forEach(product => {
        const card = document.createElement('div');
        card.className = 'product-card';
        card.innerHTML = `
            <img src="${product.imagen_url}" alt="${escapeHtml(product.aplicacion)}" class="product-image">
            <div class="product-info">
                <div class="product-code">${escapeHtml(product.codigo)}</div>
                <h3 class="product-name">${escapeHtml(product.aplicacion)}</h3>
                ${product.medida ? `<p class="product-description">${escapeHtml(product.medida)}</p>` : ''}
                <p class="product-price">$${formatPrice(product.precio)}</p>
                <div class="product-actions">
                    <button class="btn-delete" onclick="deleteProduct(${product.id})">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        Eliminar
                    </button>
                </div>
            </div>
        `;
        productsGrid.appendChild(card);
    });
}

// ============================================
// ELIMINAR PRODUCTO
// ============================================
async function deleteProduct(productId) {
    if (!confirm('¿Estás seguro de que deseas eliminar este producto?')) {
        return;
    }

    try {
        const response = await fetch('api/delete_product.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ id: productId })
        });

        const result = await response.json();

        if (result.success) {
            showToast('Producto eliminado exitosamente', 'success');
            loadProducts();
        } else {
            showToast(result.error || 'Error al eliminar el producto', 'error');
        }

    } catch (error) {
        console.error('Error:', error);
        showToast('Error de conexión con el servidor', 'error');
    }
}

// ============================================
// UTILIDADES
// ============================================
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
}

function formatPrice(price) {
    return parseFloat(price).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function showToast(message, type = 'info') {
    const container = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;

    let icon = '';
    if (type === 'success') {
        icon = '<svg class="toast-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    } else if (type === 'error') {
        icon = '<svg class="toast-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    } else {
        icon = '<svg class="toast-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    }

    toast.innerHTML = `
        ${icon}
        <span class="toast-message">${escapeHtml(message)}</span>
    `;

    container.appendChild(toast);

    setTimeout(() => {
        toast.style.animation = 'slideInRight 0.3s ease-out reverse';
        setTimeout(() => {
            container.removeChild(toast);
        }, 300);
    }, 3000);
}
