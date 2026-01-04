<?php
$basePath = "c:/xampp/htdocs/lacasadelfreno2.0/v1/LaCasaDelFreno/img_items/";

function resolveImagePath($baseName, $basePath) {
    static $dirCache = null;
    if ($dirCache === null && is_dir($basePath)) {
        $dirCache = scandir($basePath);
    }

    $extensions = ['.png', '.jpg', '.jpeg'];
    $suffixes = [' CR', ' CR1', '_1', '_2', ' (1)', ' (2)', ' (3)', ' CR_1', 'A', 'B', 'SA', 'N', ' CR ', 'CR', 'CP'];
    
    $baseName = trim($baseName);
    if (!$baseName) return $baseName . '.png';
    
    $check = function($name) use ($basePath, $extensions) {
        $name = trim($name);
        if (!$name) return null;
        foreach ($extensions as $ext) {
            if (file_exists($basePath . $name . $ext)) return $name . $ext;
            if (file_exists($basePath . $name . " " . $ext)) return $name . " " . $ext;
        }
        return null;
    };

    // 1. Exacto
    if ($res = $check($baseName)) return $res;
    
    // 2. O/0 swaps
    if ($res = $check(str_replace('0', 'O', $baseName))) return $res;
    if ($res = $check(str_replace('O', '0', $baseName))) return $res;
    $lastChar = substr($baseName, -1);
    if ($lastChar === '0') {
        if ($res = $check(substr($baseName, 0, -1) . 'O')) return $res;
    } elseif (strtoupper($lastChar) === 'O') {
        if ($res = $check(substr($baseName, 0, -1) . '0')) return $res;
    }

    // 3. Sufijos
    foreach ($suffixes as $suffix) {
        if (str_ends_with(strtoupper($baseName), strtoupper($suffix))) {
            $cleanName = substr($baseName, 0, -strlen($suffix));
            if ($res = $check($cleanName)) return $res;
            if ($res = $check(str_replace('0', 'O', $cleanName))) return $res;
            if ($res = $check(str_replace('O', '0', $cleanName))) return $res;
        }
    }
    
    // 4. Ultra Clean
    $ultraClean = str_replace([' ', '-', '_'], '', $baseName);
    if ($ultraClean !== $baseName) {
        if ($res = $check($ultraClean)) return $res;
    }

    // 5. Deep Search (Substrings)
    if ($dirCache && strlen($baseName) >= 4) {
        $cleanBase = strtoupper(str_replace([' ', '-', '_'], '', $baseName));
        
        // Primero buscar si el código es SUBSTRING del archivo
        foreach ($dirCache as $file) {
            if ($file === '.' || $file === '..') continue;
            $fileUpper = strtoupper($file);
            $fileClean = str_replace([' ', '-', '_'], '', $fileUpper);
            $fileNoExt = pathinfo($fileClean, PATHINFO_FILENAME);
            
            if (strpos($fileNoExt, $cleanBase) !== false) return $file;
        }
        
        // Segundo buscar si la PARTE NUMÉRICA es substring (si tiene 4+ dígitos)
        preg_match('/\d{4,}/', $baseName, $matches);
        if ($matches) {
            $numPart = $matches[0];
            foreach ($dirCache as $file) {
                if ($file === '.' || $file === '..') continue;
                $fileUpper = strtoupper($file);
                $fileClean = str_replace([' ', '-', '_'], '', $fileUpper);
                $fileNoExt = pathinfo($fileClean, PATHINFO_FILENAME);
                
                if (strpos($fileNoExt, $numPart) !== false) return $file;
            }
        }
    }

    return $baseName . '.png';
}

$testCodes = [
    'D2037CR',
    'D3437A',
    'D10141',
    'W25979 CR_2',
    'D7656',
    'D3144 CR',
    '04465 02350'
];

foreach ($testCodes as $code) {
    $res = resolveImagePath($code, $basePath);
    $exists = file_exists($basePath . $res) ? "YES" : "NO";
    echo "[$code] -> [$res] ($exists)\n";
}
