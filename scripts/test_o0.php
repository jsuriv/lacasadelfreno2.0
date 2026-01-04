<?php
$basePath = "c:/xampp/htdocs/lacasadelfreno2.0/v1/LaCasaDelFreno/img_items/";

function resolveImagePath($baseName, $basePath) {
    $extensions = ['.png', '.jpg', '.jpeg'];
    $suffixes = [' CR', ' CR1', '_1', '_2', ' (1)', ' (2)', ' CR_1', 'A', 'B', 'SA', 'N', ' CR '];
    
    $baseName = trim($baseName);
    echo "Resolving: $baseName\n";
    
    $check = function($name) use ($basePath, $extensions) {
        $name = trim($name);
        if (!$name) return null;
        foreach ($extensions as $ext) {
            if (file_exists($basePath . $name . $ext)) {
                echo "  Found: $name$ext\n";
                return $name . $ext;
            }
            if (file_exists($basePath . $name . " " . $ext)) {
                echo "  Found (trailing space): $name $ext\n";
                return $name . " " . $ext;
            }
        }
        return null;
    };

    if ($res = $check($baseName)) return $res;
    
    echo "  Trying O/0 swaps...\n";
    if ($res = $check(str_replace('0', 'O', $baseName))) return $res;
    if ($res = $check(str_replace('O', '0', $baseName))) return $res;
    
    $lastChar = substr($baseName, -1);
    if ($lastChar === '0') {
        echo "  Trying last char to O...\n";
        if ($res = $check(substr($baseName, 0, -1) . 'O')) return $res;
    } elseif (strtoupper($lastChar) === 'O') {
        echo "  Trying last char to 0...\n";
        if ($res = $check(substr($baseName, 0, -1) . '0')) return $res;
    }

    echo "  Trying suffixes...\n";
    foreach ($suffixes as $suffix) {
        if (str_ends_with(strtoupper($baseName), strtoupper($suffix))) {
            $cleanName = substr($baseName, 0, -strlen($suffix));
            echo "  Stripped $suffix, trying $cleanName\n";
            if ($res = $check($cleanName)) return $res;
            if ($res = $check(str_replace('0', 'O', $cleanName))) return $res;
            if ($res = $check(str_replace('O', '0', $cleanName))) return $res;
        }
    }
    
    return $baseName . '.png';
}

$test = '3501110XSZ0';
$res = resolveImagePath($test, $basePath);
echo "Final: $res\n";
