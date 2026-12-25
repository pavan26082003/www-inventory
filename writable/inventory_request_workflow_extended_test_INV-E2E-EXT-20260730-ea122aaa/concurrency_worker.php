<?php
/**
 * Concurrent reservation worker.
 * Usage: php concurrency_worker.php <requestId> <barrierFile> <outFile> <branchId>
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('memory_limit', '512M');

define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
$_SERVER['CI_ENVIRONMENT'] = 'development';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';
require realpath(FCPATH . 'app/Config/Paths.php');
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\Inventory\InventoryRequestSupplyPlanningModel;

$requestId = isset($argv[1]) ? (int) $argv[1] : 0;
$barrier = isset($argv[2]) ? (string) $argv[2] : '';
$outFile = isset($argv[3]) ? (string) $argv[3] : '';
$branchId = isset($argv[4]) ? (int) $argv[4] : 2;

$result = array(
    'request_id' => $requestId,
    'pid' => getmypid(),
    'ok' => false,
    'error' => null,
    'reserved_now_qty' => null,
    'started_at' => date('c'),
);

try {
    if ($requestId <= 0 || $barrier === '' || $outFile === '') {
        throw new RuntimeException('Invalid worker arguments');
    }
    // Wait for barrier (sync point).
    $deadline = time() + 45;
    while (time() < $deadline && !is_file($barrier)) {
        usleep(50000);
    }
    if (!is_file($barrier)) {
        throw new RuntimeException('Barrier timeout');
    }
    usleep(random_int(0, 50000));

    $context = array(
        'brand_id' => 1,
        'branch_id' => $branchId,
        'user_id' => 177,
        'is_production' => false,
    );
    $supply = new InventoryRequestSupplyPlanningModel();
    $reserve = $supply->reserveFinishedStock($context, $requestId);
    $result['ok'] = true;
    $result['reserved_now_qty'] = $reserve['reserved_now_qty'] ?? ($reserve['target_qty'] ?? null);
    $result['reservation_id'] = $reserve['reservation_id'] ?? null;
    $result['raw'] = array(
        'target_qty' => $reserve['target_qty'] ?? null,
        'reserved_now_qty' => $reserve['reserved_now_qty'] ?? null,
        'reservation_id' => $reserve['reservation_id'] ?? null,
    );
} catch (Throwable $e) {
    $result['ok'] = false;
    $result['error'] = $e->getMessage();
}
$result['finished_at'] = date('c');
file_put_contents($outFile, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
exit(!empty($result['ok']) ? 0 : 1);
