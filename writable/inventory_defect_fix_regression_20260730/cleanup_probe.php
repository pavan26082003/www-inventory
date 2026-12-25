<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
$_SERVER['CI_ENVIRONMENT'] = 'development';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';
require realpath(FCPATH . 'app/Config/Paths.php');
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\Inventory\InventoryStockControlModel;

$ctx = array('brand_id' => 1, 'branch_id' => 2, 'user_id' => 177, 'is_production' => false);
$ctrl = new InventoryStockControlModel();
$bal = \Config\Inventory_Database::connect()->query("SELECT COALESCE(SUM(quantity_on_hand),0) oh FROM inventory_stock_balances WHERE brand_id=1 AND item_id=26 AND warehouse_id=1 AND status='active'")->fetch_assoc();
$oh = (float) ($bal['oh'] ?? 0);
echo "on_hand=$oh\n";
if ($oh > 0.0001) {
    $res = $ctrl->saveStockOut($ctx, array(
        'item_id' => 26,
        'warehouse_id' => 1,
        'location_id' => 1,
        'quantity' => $oh,
        'unit_cost' => 1,
        'remarks' => 'probe reverse',
        'reference_type' => 'probe_reverse',
    ));
    echo 'reversed voucher=' . ($res['voucher_id'] ?? 0) . "\n";
}
$db = \Config\Inventory_Database::connect();
foreach (array(103, 104, 105, 106, 107, 108, 109, 110) as $id) {
    // noop range; delete by remarks
}
$res = $db->query("SELECT id FROM inventory_stock_vouchers WHERE brand_id=1 AND (remarks LIKE 'probe%' OR reference_type LIKE 'probe%')");
while ($row = $res->fetch_assoc()) {
    $id = (int) $row['id'];
    $db->query("DELETE FROM inventory_stock_ledger WHERE voucher_id={$id}");
    $db->query("DELETE FROM inventory_stock_voucher_items WHERE voucher_id={$id}");
    $db->query("DELETE FROM inventory_stock_vouchers WHERE id={$id}");
    echo "deleted voucher $id\n";
}
$db->query("DELETE FROM inventory_stock_balances WHERE brand_id=1 AND item_id=26 AND warehouse_id=1 AND ABS(quantity_on_hand)<0.0001 AND ABS(reserved_quantity)<0.0001");
echo "cleanup done\n";
