<?php
/**
 * One-time helper: update namespaces in API/V1 copied controllers.
 */
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
$root = FCPATH;
$base = $root . 'API' . DIRECTORY_SEPARATOR . 'V1';
$map = array(
    'namespace App\\Controllers\\Api\\V1\\HRMS;' => 'namespace Api\\V1\\HRMS;',
    'namespace App\\Controllers\\Api\\V1\\Inventory;' => 'namespace Api\\V1\\Inventory;',
    'namespace App\\Controllers\\Api\\V1\\Procurement;' => 'namespace Api\\V1\\Procurement;',
);
$count = 0;
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base));
foreach ($iterator as $file) {
    if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
        continue;
    }
    $path = $file->getPathname();
    $content = file_get_contents($path);
    $updated = strtr($content, $map);
    if ($updated !== $content) {
        file_put_contents($path, $updated);
        $count++;
        echo "Updated: {$path}\n";
    }
}
echo "Namespace updates applied to {$count} files.\n";
