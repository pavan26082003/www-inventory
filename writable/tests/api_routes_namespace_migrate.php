<?php
/**
 * Update route files for Api\V1 namespace migration.
 */
$root = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR;

$files = array(
    $root . 'app' . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'HRMS_Routes.php',
    $root . 'app' . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'Inventory_Routes.php',
    $root . 'app' . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'ProcurementRoutes.php',
);

foreach ($files as $file) {
    if (!is_file($file)) {
        echo "Missing: {$file}\n";
        continue;
    }
    $content = file_get_contents($file);
    $original = $content;

    $content = str_replace('\\App\\Controllers\\Api\\V1\\', '\\Api\\V1\\', $content);
    $content = str_replace("'Api\\V1\\", "'\\Api\\V1\\", $content);
    $content = str_replace("'Api\\\\V1\\\\", "'\\\\Api\\\\V1\\\\", $content);
    $content = str_replace("'\\'\\Api\\V1\\", "'\\Api\\V1\\", $content);
    $content = str_replace("'\\\\'\\\\Api\\\\V1\\\\", "'\\\\Api\\\\V1\\\\", $content);

    $content = str_replace("'namespace' => 'App\\\\Controllers\\\\Api\\\\V1\\\\Inventory'", "'namespace' => 'Api\\\\V1\\\\Inventory'", $content);
    $content = str_replace("'namespace' => 'App\\Controllers\\Api\\V1\\Inventory'", "'namespace' => 'Api\\V1\\Inventory'", $content);
    $content = str_replace("'namespace' => 'App\\\\Controllers\\\\Api\\\\V1\\\\Procurement'", "'namespace' => 'Api\\\\V1\\\\Procurement'", $content);
    $content = str_replace("'namespace' => 'App\\Controllers\\Api\\V1\\Procurement'", "'namespace' => 'Api\\V1\\Procurement'", $content);

    if ($content !== $original) {
        file_put_contents($file, $content);
        echo "Updated routes: {$file}\n";
    } else {
        echo "No changes: {$file}\n";
    }
}
