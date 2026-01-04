<?php
$basePath = "v1/LaCasaDelFreno/img_items/";
$logFile = "scripts/test_results.txt";

function resolveImagePath($baseName, $basePath) {
    $extensions = ['.png', '.jpg', '.jpeg'];
    $suffixes = [' CR', ' CR1', '_1', '_2', ' (1)', ' (2)', ' CR_1'];
    
    $log = "Resolving: $baseName\n";
    
    // 1. Intentar coincidencia exacta con todas las extensiones
    foreach ($extensions as $ext) {
        $path = $basePath . $baseName . $ext;
        if (file_exists($path)) {
            $log .= "  Found exact: " . basename($path) . "\n";
            return [$baseName . $ext, $log];
        }
    }
    
    // 2. Intentar buscar quitando sufijos conocidos
    $cleanName = $baseName;
    foreach ($suffixes as $suffix) {
        if (str_ends_with(strtoupper($baseName), strtoupper($suffix))) {
            $cleanName = substr($baseName, 0, -strlen($suffix));
            $log .= "  Trying clean name: $cleanName (stripped $suffix)\n";
            break;
        }
    }
    
    // Si el nombre cambió (se quitó un sufijo), intentar buscar el archivo base
    if ($cleanName !== $baseName) {
        foreach ($extensions as $ext) {
            $path = $basePath . $cleanName . $ext;
            if (file_exists($path)) {
                $log .= "  Found base: " . basename($path) . "\n";
                return [$cleanName . $ext, $log];
            }
        }
    }
    
    $log .= "  No match found, falling back to .png\n";
    return [$baseName . '.png', $log];
}

$testCodes = ['D1303', 'D1303 CR', 'D1303_1', 'D1303 CR_1', '04465 02350', 'D1212 CR'];
$finalLog = "";

foreach ($testCodes as $code) {
    list($resolved, $log) = resolveImagePath($code, $basePath);
    $finalLog .= $log . "Result for [$code] -> [$resolved]\n\n";
}

file_put_contents($logFile, $finalLog);
echo "Results written to $logFile\n";
