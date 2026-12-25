<?php
require dirname(__DIR__, 2) . '/app/Config/Inventory_Storage.php';
require dirname(__DIR__, 2) . '/app/Services/Inventory/InventoryStorageService.php';

use App\Services\Inventory\InventoryStorageService;

$s = new InventoryStorageService();
echo 'ROOT=' . $s->root() . PHP_EOL;
$k = $s->uploaderKey(1002, 'dispatch', 984, 'pod', 'pod_001.jpg');
echo 'KEY=' . $k . PHP_EOL;
echo 'ABS=' . $s->absolutePath($k) . PHP_EOL;

try {
    $s->brandKey(1, 'dispatch');
    echo "BRAND_KEY_UNEXPECTED\n";
} catch (Throwable $e) {
    echo 'BRAND_KEY_BLOCKED=1' . PHP_EOL;
}

try {
    $s->normalizeStorageKey('brands/1/inventory/dispatch/1/x.jpg');
    echo "NORM_UNEXPECTED\n";
} catch (Throwable $e) {
    echo 'BRAND_PATH_REJECTED=1' . PHP_EOL;
}

$dir = $s->ensureDirectory($s->uploaderDirectoryKey(1002, 'dispatch', 984, 'pod'));
echo 'ENSURE_DIR_OK=' . (is_dir($dir) ? '1' : '0') . PHP_EOL;
