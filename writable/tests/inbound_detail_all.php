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
$ctx = array('brand_id' => 1, 'branch_id' => 1, 'user_id' => 177, 'can_access' => true);
$m = new App\Models\Inventory\InventoryLogisticsModel();
foreach (array(1, 6, 7, 8) as $id) {
    try {
        $d = $m->getInboundDeliveryDetail($ctx, $id);
        $po = $d['po'] ?? array();
        $poNo = $po['po_number'] ?? $po['po_no'] ?? 'none';
        echo "ID {$id} {$d['inbound']['delivery_no']} status={$d['inbound']['inbound_status']} items=" . count($d['items']) . " po={$poNo} timeline=" . count($d['timeline']) . PHP_EOL;
    } catch (Throwable $e) {
        echo "ID {$id} FAIL: {$e->getMessage()}" . PHP_EOL;
    }
}

$proc = new mysqli('127.0.0.1', 'root', 'mysql', 'procurement_db');
$r = $proc->query('SELECT id, po_no, vendor_id, erp_inventory_request_id, po_status FROM proc_pm_purchase_orders WHERE brand_id=1');
echo PHP_EOL . 'PO count: ' . ($r ? $r->num_rows : 0) . PHP_EOL;
while ($r && ($row = $r->fetch_assoc())) {
    echo json_encode($row) . PHP_EOL;
}
