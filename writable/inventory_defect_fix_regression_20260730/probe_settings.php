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

echo "start\n";
require realpath(FCPATH . 'app/Config/Paths.php');
$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
require realpath($bootstrap) ?: $bootstrap;
echo "boot ok\n";

$s = new App\Models\Inventory\InventorySettingsModel();
$ref = new ReflectionClass($s);
$p = $ref->getProperty('db');
$p->setAccessible(true);
$db = $p->getValue($s);
echo 'db=' . $db->getDatabase() . "\n";
$db->query('SELECT 1 FROM inventory_settings LIMIT 1');
echo "settings ok\n";

$ctx = array('brand_id' => 1, 'branch_id' => 2, 'user_id' => 177);
$payload = $s->getInventorySettings($ctx);
echo 'settings keys=' . count($payload['settings'] ?? array()) . "\n";
echo "done\n";
