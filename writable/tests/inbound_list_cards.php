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
$dash = $m->getInboundDeliveriesDashboard($ctx, array());
foreach ($dash['rows'] as $row) {
    $c = $row['list_card'] ?? array();
    $pc = $row['procurement_context'] ?? array();
    echo $row['delivery_no'] . ' card_po=' . ($c['po_no'] ?? '') . ' ctx_po=' . ($pc['po_no'] ?? '') . ' vendor=' . ($c['vendor_name'] ?? '') . PHP_EOL;
}
