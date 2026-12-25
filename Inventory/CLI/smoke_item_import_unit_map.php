<?php
/**
 * Smoke: DISPLAY catalogue CSV shape + opening qty import.
 * Usage: php Inventory/CLI/smoke_item_import_unit_map.php
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

define('ENVIRONMENT', 'development');
$_SERVER['CI_ENVIRONMENT'] = 'development';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';

$WWW = dirname(__DIR__, 2);
define('FCPATH', $WWW . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\Inventory\InventoryItemMasterModel;
use Config\Inventory_Database;

$db = Inventory_Database::connect();
$databaseName = (string) ($db->query('SELECT DATABASE()')->fetch_row()[0] ?? '');
if (strpos($databaseName, 'inventory_smoke_test_') !== 0
    && strpos($databaseName, 'inventory_cleanup_test_') !== 0) {
    fwrite(STDERR, "Refusing to run: INVENTORY_DB_DATABASE must select a disposable inventory_smoke_test_* or inventory_cleanup_test_* database.\n");
    exit(2);
}
$model = new InventoryItemMasterModel($db);

$context = array(
    'brand_id' => 1,
    'branch_id' => 1,
    'user_id' => 1,
);

$suffix = date('His');
$rows = array(
    array(
        'CATEGORY' => 'DISPLAY',
        'SUB GROUP' => 'SMOKE BOXES',
        'VARIENTS' => 'SMOKE IMPORT BANGLE BOX ' . $suffix,
        'SIZE' => '10x10',
        'AS ON 31.07.2026' => '3',
    ),
    array(
        'CATEGORY' => 'DISPLAY',
        'SUB GROUP' => 'SMOKE BOXES',
        'VARIENTS' => 'SMOKE IMPORT ZERO QTY ' . $suffix,
        'SIZE' => '5x5',
        'AS ON 31.07.2026' => '0',
    ),
);

$mapping = array(
    'CATEGORY' => 'category_group',
    'SUB GROUP' => 'category_code',
    'VARIENTS' => 'item_name',
    'SIZE' => 'description',
    'AS ON 31.07.2026' => 'opening_qty',
);

$options = array(
    'default_unit_code' => 'PCS',
    'default_item_type' => 'finished_goods',
    'auto_create_categories' => true,
    'post_opening_stock' => true,
    'warehouse_id' => 5,
    'location_id' => 12,
    'opening_date' => date('Y-m-d'),
);

$preview = $model->previewImport($context, array_merge(array(
    'file_name' => 'display-smoke.csv',
    'rows' => $rows,
    'mapping' => $mapping,
), $options));

$out = array(
    'preview_valid' => $preview['valid'],
    'preview_invalid' => $preview['invalid'],
    'opening_stock_rows' => $preview['opening_stock_rows'],
    'first_error' => isset($preview['errors'][0]['errors'][0]) ? $preview['errors'][0]['errors'][0] : null,
    'unit_id' => isset($preview['rows'][0]['unit_id']) ? $preview['rows'][0]['unit_id'] : null,
    'opening_qty' => isset($preview['rows'][0]['opening_qty']) ? $preview['rows'][0]['opening_qty'] : null,
);

if ((int) $preview['invalid'] === 0 && (int) $preview['valid'] === 2) {
    $commit = $model->commitImport($context, array_merge(array(
        'job_id' => $preview['job_id'],
    ), $options));
    $out['commit'] = array(
        'created' => $commit['created'],
        'updated' => $commit['updated'],
        'failed' => $commit['failed'],
        'stock_posted' => $commit['stock_posted'],
        'message' => $commit['message'],
    );
    $out['pass'] = ((int) $commit['created'] + (int) $commit['updated']) >= 2
        && (int) $commit['failed'] === 0
        && (int) $commit['stock_posted'] === 1;
} else {
    $out['pass'] = false;
}

echo json_encode($out, JSON_PRETTY_PRINT) . PHP_EOL;
