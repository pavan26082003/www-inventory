<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
define('SYSTEMPATH', realpath(rtrim($paths->systemDirectory, '\\/ ')) . DIRECTORY_SEPARATOR);
define('APPPATH', realpath(rtrim($paths->appDirectory, '\\/ ')) . DIRECTORY_SEPARATOR);
define('ROOTPATH', realpath(APPPATH . '../') . DIRECTORY_SEPARATOR);
define('WRITEPATH', realpath(rtrim($paths->writableDirectory, '\\/ ')) . DIRECTORY_SEPARATOR);
define('ENVIRONMENT', 'development');

require SYSTEMPATH . 'Config/DotEnv.php';
(new CodeIgniter\Config\DotEnv(ROOTPATH))->load();
require SYSTEMPATH . 'Common.php';
require APPPATH . 'Config/Constants.php';

$cfg = new Config\Procurement_Database();
$db = Config\Database::connect($cfg->procurement, false);
$row = $db->table('proc_pm_purchase_orders')->where('brand_id', 1)->where('id', 2)->get(1)->getRowArray();
echo 'CI Database PO id=2: ' . json_encode($row ? array('id' => $row['id'], 'po_no' => $row['po_no']) : array()) . PHP_EOL;

spl_autoload_register(function ($class) {
    foreach (array('Config\\' => FCPATH . 'app/Config/', 'App\\' => FCPATH . 'app/') as $prefix => $base) {
        if (strpos($class, $prefix) !== 0) continue;
        $file = $base . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) { require_once $file; return; }
    }
});
$ctx = array('brand_id' => 1, 'branch_id' => 1, 'user_id' => 177, 'can_access' => true);
$m = new App\Models\Inventory\InventoryLogisticsModel();
$d = $m->getInboundDeliveryDetail($ctx, 6);
echo 'Detail 6 po=' . ($d['po']['po_number'] ?? 'none') . ' vendor=' . ($d['vendor']['vendor_name'] ?? '') . PHP_EOL;
