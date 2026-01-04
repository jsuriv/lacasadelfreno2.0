<?php
require 'v1/LaCasaDelFreno/utils.php';

$code = '41062596R';
$dir = 'v1/LaCasaDelFreno/img_items/';

echo "Testing $code against $dir\n";

$res = resolveImagePath($code, $dir);
echo "Result: $res\n";

// Manual check of what is in dirCache
$files = scandir($dir);
echo "Files found in dir with 4106:\n";
foreach ($files as $f) {
    if (strpos($f, '4106') !== false) echo " - $f\n";
}
