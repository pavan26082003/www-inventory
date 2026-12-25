<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('memory_limit', '256M');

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
echo "calling saveStockIn\n";
try {
    $ctrl = new InventoryStockControlModel();
    $res = $ctrl->saveStockIn($ctx, array(
        'item_id' => 26,
        'warehouse_id' => 1,
        'location_id' => 1,
        'quantity' => 1,
        'unit_cost' => 1,
        'remarks' => 'probe-stock-in',
        'reference_type' => 'probe',
    ));
    echo 'voucher=' . json_encode($res) . "\n";
} catch (Throwable $e) {
    echo 'ERR: ' . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine() . "\n";
    echo substr($e->getTraceAsString(), 0, 2000) . "\n";
}
