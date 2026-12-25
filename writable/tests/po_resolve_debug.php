<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
define('ENVIRONMENT', 'development');
chdir(FCPATH);
spl_autoload_register(function ($class) {
    foreach (array('Config\\' => FCPATH . 'app/Config/', 'App\\' => FCPATH . 'app/') as $prefix => $base) {
        if (strpos($class, $prefix) !== 0) continue;
        $file = $base . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) { require_once $file; return; }
    }
});

try {
    $cfg = new Config\Procurement_Database();
    $db = Config\Database::connect($cfg->procurement, false);
    $row = $db->table('proc_pm_purchase_orders')->where('brand_id', 1)->where('id', 2)->get(1)->getRowArray();
    echo 'Direct CI query PO id=2: ' . json_encode($row) . PHP_EOL;
} catch (Throwable $e) {
    echo 'Direct CI query FAIL: ' . $e->getMessage() . PHP_EOL;
}

$m = new App\Models\Inventory\InventoryLogisticsModel();
$ref = new ReflectionClass($m);
$cols = $ref->getMethod('procurementTableColumns');
$cols->setAccessible(true);
$has = $ref->getMethod('procurementTableHasColumn');
$has->setAccessible(true);
$find = $ref->getMethod('findProcurementPoByColumn');
$find->setAccessible(true);
$resolve = $ref->getMethod('resolveProcurementPoContext');
$resolve->setAccessible(true);

try {
    $cfg = new Config\Procurement_Database();
    $db = Config\Database::connect($cfg->procurement, false);
    $c = $cols->invoke($m, $db, 'proc_pm_purchase_orders');
    echo 'Columns count: ' . count($c) . ' has id=' . ($has->invoke($m, $db, 'proc_pm_purchase_orders', 'id') ? 'yes' : 'no') . PHP_EOL;
    $found = $find->invoke($m, $db, 1, 'id', 2);
    echo 'findProcurementPoByColumn id=2: ' . json_encode($found ? array('id' => $found['id'], 'po_no' => $found['po_no']) : array()) . PHP_EOL;
} catch (Throwable $e) {
    echo 'Reflection test FAIL: ' . $e->getMessage() . PHP_EOL;
}

$delivery = array('reference_id' => 2, 'reference_type' => 'purchase_order', 'vendor_id' => 2, 'delivery_date' => '2026-06-24', 'source_module' => 'procurement');
$po = $resolve->invoke($m, 1, $delivery);
echo 'resolveProcurementPoContext: ' . json_encode($po ? array('id' => $po['id'], 'po_no' => $po['po_no'], 'by' => $po['_resolved_by'] ?? '') : array()) . PHP_EOL;
