<?php

/**
 * Resuelve la ruta de la imagen buscando coincidencias exactas, prefijos de marca, 
 * confusiones O/0, sufijos y búsqueda profunda por substrings.
 */
function resolveImagePath($baseName, $basePath) {
    if (!$basePath) return $baseName . '.png';
    static $dirCache = [];
    $realBasePath = realpath($basePath);
    
    if ($realBasePath) {
        $basePath = $realBasePath . DIRECTORY_SEPARATOR;
        if (!isset($dirCache[$basePath])) {
            $dirCache[$basePath] = is_dir($basePath) ? scandir($basePath) : [];
        }
    } else {
        $basePath = rtrim($basePath, '/\\') . DIRECTORY_SEPARATOR;
    }
    
    $currentDirCache = isset($dirCache[$basePath]) ? $dirCache[$basePath] : null;

    $extensions = ['.png', '.jpg', '.jpeg'];
    $suffixes = [' CR', ' CR1', '_1', '_2', ' (1)', ' (2)', ' (3)', ' CR_1', 'A', 'B', 'SA', 'N', ' CR ', 'CR', 'CP'];
    
    $baseName = trim($baseName);
    if (!$baseName) return $baseName . '.png';
    
    // Función auxiliar para probar variaciones físicas
    $check = function($name) use ($basePath, $extensions) {
        $name = trim($name);
        if (!$name) return null;
        foreach ($extensions as $ext) {
            $path = $basePath . DIRECTORY_SEPARATOR . $name . $ext;
            if (file_exists($path)) return $name . $ext;
            
            // Probar con espacio antes de la extensión
            $pathSpace = $basePath . DIRECTORY_SEPARATOR . $name . " " . $ext;
            if (file_exists($pathSpace)) return $name . " " . $ext;

            // Probar con punto-espacio (ej: . jpg)
            $pathPointSpace = $basePath . DIRECTORY_SEPARATOR . $name . " ." . $ext;
            if (file_exists($pathPointSpace)) return $name . " ." . $ext;
        }
        return null;
    };

    // 1. Intentar coincidencia exacta
    if ($res = $check($baseName)) return $res;
    
    // 2. Intentar intercambio O / 0
    if ($res = $check(str_replace('0', 'O', $baseName))) return $res;
    if ($res = $check(str_replace('O', '0', $baseName))) return $res;
    
    $lastChar = substr($baseName, -1);
    if ($lastChar === '0') {
        if ($res = $check(substr($baseName, 0, -1) . 'O')) return $res;
    } elseif (strtoupper($lastChar) === 'O') {
        if ($res = $check(substr($baseName, 0, -1) . '0')) return $res;
    }

    // 3. Intentar con prefijos de marcas comunes
    $brandPrefixes = [
        'D' => ['GDB', 'MDB', 'FDB', 'MK D', 'BP', 'LP'],
        'W' => ['WVA']
    ];
    $firstChar = strtoupper(substr($baseName, 0, 1));
    if (isset($brandPrefixes[$firstChar]) && strlen($baseName) > 2) {
        $rest = substr($baseName, 1);
        foreach ($brandPrefixes[$firstChar] as $pref) {
            if ($res = $check($pref . $rest)) return $res;
            if ($res = $check($pref . " " . $rest)) return $res;
        }
    }

    // 4. Intentar buscar quitando sufijos conocidos
    foreach ($suffixes as $suffix) {
        if (str_ends_with(strtoupper($baseName), strtoupper($suffix))) {
            $cleanName = substr($baseName, 0, -strlen($suffix));
            if ($res = $check($cleanName)) return $res;
            if ($res = $check(str_replace('0', 'O', $cleanName))) return $res;
            if ($res = $check(str_replace('O', '0', $cleanName))) return $res;
        }
    }
    
    // 5. Intentar quitando espacios y guiones
    $ultraClean = str_replace([' ', '-', '_'], '', $baseName);
    if ($ultraClean !== $baseName) {
        if ($res = $check($ultraClean)) return $res;
    }

    // 6. Deep Search: Substring matching (solo para códigos largos)
    $intentarDeep = function($nombre) use ($currentDirCache) {
        if (!$currentDirCache || strlen($nombre) < 3) return null;
        
        $clean = strtoupper(str_replace([' ', '-', '_'], '', $nombre));
        
        // Función interna para buscar en el cache
        $searchInCache = function($needle) use ($currentDirCache) {
            foreach ($currentDirCache as $file) {
                if ($file === '.' || $file === '..') continue;
                $fileClean = strtoupper(str_replace([' ', '-', '_'], '', pathinfo($file, PATHINFO_FILENAME)));
                if (strpos($fileClean, $needle) !== false) return $file;
            }
            return null;
        };

        // 1. Probar con el nombre limpio tal cual
        if ($res = $searchInCache($clean)) return $res;
        
        // 2. Si empieza por una letra, probar quitándola (ej: D1303 -> 1303)
        if (ctype_alpha($clean[0]) && strlen($clean) >= 4) {
            if ($res = $searchInCache(substr($clean, 1))) return $res;
        }

        // 3. Partes numéricas significativas
        preg_match_all('/\d{3,}/', $nombre, $allMatches);
        if ($allMatches[0]) {
            // Ordenar por longitud descendente para buscar primero la parte más "distintiva"
            usort($allMatches[0], function($a, $b) { return strlen($b) - strlen($a); });
            foreach ($allMatches[0] as $numPart) {
                if ($res = $searchInCache($numPart)) return $res;
            }
        }
        
        return null;
    };

    $res_deep = $intentarDeep($baseName);
    if ($res_deep) return $res_deep;

    // Buscar si al quitar sufijos el base name tiene un deep match
    foreach ($suffixes as $suffix) {
        if (str_ends_with(strtoupper($baseName), strtoupper($suffix))) {
            $cleanName = substr($baseName, 0, -strlen($suffix));
            if ($res = $intentarDeep($cleanName)) return $res;
        }
    }

    return $baseName . '.png';
}
