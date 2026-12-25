<?php
/**
 * Diagnose DISPLAY CSV import errors.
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

$path = $WWW . '/writable/display_items_import_check.csv';
$raw = file_get_contents($path);
$raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
$lines = preg_split('/\r\n|\n|\r/', $raw);
$lines = array_values(array_filter($lines, function ($l) { return trim($l) !== ''; }));

function splitLine($line) {
    $out = array();
    $current = '';
    $quoted = false;
    $len = strlen($line);
    for ($i = 0; $i < $len; $i++) {
        $ch = $line[$i];
        if ($ch === '"') {
            if ($quoted && isset($line[$i + 1]) && $line[$i + 1] === '"') {
                $current .= '"';
                $i++;
            } else {
                $quoted = !$quoted;
            }
            continue;
        }
        if ($ch === ',' && !$quoted) {
            $out[] = $current;
            $current = '';
            continue;
        }
        $current .= $ch;
    }
    $out[] = $current;
    return array_map(function ($v) { return trim($v); }, $out);
}

$headers = splitLine($lines[0]);
$rows = array();
for ($i = 1; $i < count($lines); $i++) {
    $cols = splitLine($lines[$i]);
    $row = array();
    foreach ($headers as $hi => $h) {
        $row[$h] = isset($cols[$hi]) ? $cols[$hi] : '';
    }
    $rows[] = $row;
}

$model = new InventoryItemMasterModel(Inventory_Database::connect());
$context = array('brand_id' => 1, 'branch_id' => 1, 'user_id' => 1);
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
    'location_id' => 26,
    'opening_date' => date('Y-m-d'),
);

$preview = $model->previewImport($context, array_merge(array(
    'file_name' => 'display_check.csv',
    'rows' => $rows,
    'mapping' => $mapping,
), $options));

$errors = isset($preview['errors']) ? $preview['errors'] : array();
$detail = array();
foreach ($errors as $err) {
    $rowNum = (int) ($err['row'] ?? 0);
    $idx = $rowNum - 1;
    $src = isset($rows[$idx]) ? $rows[$idx] : array();
    $detail[] = array(
        'row' => $rowNum,
        'errors' => $err['errors'] ?? array(),
        'name' => $src['VARIENTS'] ?? '',
        'sub_group' => $src['SUB GROUP'] ?? '',
        'qty' => $src['AS ON 31.07.2026'] ?? '',
    );
}

// Also find duplicate names locally for clarity
$nameCounts = array();
foreach ($rows as $i => $r) {
    $n = strtolower(trim((string) ($r['VARIENTS'] ?? '')));
    if ($n === '') {
        continue;
    }
    if (!isset($nameCounts[$n])) {
        $nameCounts[$n] = array();
    }
    $nameCounts[$n][] = $i + 1;
}
$dups = array();
foreach ($nameCounts as $n => $idxs) {
    if (count($idxs) > 1) {
        $dups[] = array('name' => $n, 'rows' => $idxs);
    }
}

echo json_encode(array(
    'total' => count($rows),
    'valid' => $preview['valid'],
    'invalid' => $preview['invalid'],
    'error_count' => count($detail),
    'errors' => $detail,
    'duplicate_name_groups' => $dups,
), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
