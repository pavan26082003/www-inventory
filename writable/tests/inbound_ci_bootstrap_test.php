<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require realpath(FCPATH . 'app/Config/Paths.php');
$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
require realpath($bootstrap) ?: $bootstrap;

$ctx = array('brand_id' => 1, 'branch_id' => 1, 'user_id' => 177, 'can_access' => true);
$m = new App\Models\Inventory\InventoryLogisticsModel();

echo "=== With CI bootstrap ===\n";
$dash = $m->getInboundDeliveriesDashboard($ctx, array());
foreach ($dash['rows'] as $row) {
    $c = $row['list_card'] ?? array();
    echo $row['delivery_no'] . ' po=' . ($c['po_no'] ?? '') . ' vendor=' . ($c['vendor_name'] ?? '') . PHP_EOL;
}

foreach (array(1, 6, 7, 8) as $id) {
    $d = $m->getInboundDeliveryDetail($ctx, $id);
    $po = $d['po'] ?? array();
    echo "Detail {$id}: po=" . ($po['po_number'] ?? 'none') . ' items=' . count($d['items']) . PHP_EOL;
}
