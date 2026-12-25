<?php
/**
 * Seed vendor-return-settlements into finance_permissions + role links.
 * Run: php writable/tests/seed_vendor_return_settlements_permissions.php
 */
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require realpath(FCPATH . 'system/Test/bootstrap.php');

$model = new App\Models\finance\FinancePermissionsCatalogModel();
$ok = $model->ensureInstalled(1);
echo ($ok ? 'PASS' : 'FAIL') . ' ensureInstalled company_id=1' . PHP_EOL;

$db = Config\Finance_Database::connect();
$res = $db->query("SELECT module_key, permission_key FROM finance_permissions WHERE module_key = 'vendor-return-settlements' ORDER BY id ASC");
$count = 0;
while ($res && ($row = $res->fetch_assoc())) {
    echo '  ' . $row['permission_key'] . PHP_EOL;
    $count++;
}
echo 'Permissions seeded: ' . $count . PHP_EOL;
