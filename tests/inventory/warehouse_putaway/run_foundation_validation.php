<?php

/**
 * Warehouse/putaway service validation. Run only against a disposable cloned
 * Inventory database selected through INVENTORY_DB_DATABASE.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');
set_time_limit(0);

define('ENVIRONMENT', 'development');
$_SERVER['CI_ENVIRONMENT'] = 'development';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';

$root = dirname(__DIR__, 3);
define('FCPATH', $root . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\Inventory\InventoryLogisticsModel;
use App\Models\Inventory\InventoryWarehousePutawayModel;
use Config\Inventory_Database;

$database = getenv('INVENTORY_DB_DATABASE') ?: '';
if ($database === '' || strpos($database, 'inventory_putaway_test_') !== 0) {
    fwrite(STDERR, "Refusing to run: INVENTORY_DB_DATABASE must name a disposable inventory_putaway_test_* database.\n");
    exit(2);
}

$db = Inventory_Database::connect();
$model = new InventoryWarehousePutawayModel($db);
$logistics = new InventoryLogisticsModel($db);
$context = array('brand_id' => 1, 'branch_id' => 1, 'user_id' => 177);
$tag = 'WMSV1-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
$results = array();

function result(array &$results, string $scenario, string $layer, bool $passed, string $evidence): void
{
    $results[] = array('scenario' => $scenario, 'layer' => $layer, 'status' => $passed ? 'PASS' : 'FAIL', 'evidence' => $evidence);
    echo '[' . ($passed ? 'PASS' : 'FAIL') . '] ' . $scenario . ': ' . $evidence . PHP_EOL;
}

function expectException(array &$results, string $scenario, string $layer, callable $callable, string $messageFragment = ''): void
{
    try {
        $callable();
        result($results, $scenario, $layer, false, 'Expected rejection was not raised.');
    } catch (Throwable $e) {
        $matched = $messageFragment === '' || stripos($e->getMessage(), $messageFragment) !== false;
        result($results, $scenario, $layer, $matched, $e->getMessage());
    }
}

function scalar(mysqli $db, string $sql): float
{
    $res = $db->query($sql);
    if (!$res) throw new RuntimeException($db->error);
    $row = $res->fetch_row();
    return (float) ($row[0] ?? 0);
}

try {
    $items = array();
    $res = $db->query("SELECT id, item_code FROM inventory_items WHERE brand_id = 1 AND status = 'active' AND is_stockable = 1 ORDER BY id LIMIT 4");
    while ($row = $res->fetch_assoc()) $items[] = $row;
    if (count($items) < 4) throw new RuntimeException('Four active stockable items are required.');

    $warehouseId = 5;
    $receivingId = $model->saveLocation($context, array('warehouse_id'=>$warehouseId,'location_type'=>'receiving_staging','location_code'=>$tag.'-RCV','location_name'=>$tag.' Receiving Staging','is_receiving_staging'=>1,'status'=>'active'))['id'];
    $zoneId = $model->saveLocation($context, array('warehouse_id'=>$warehouseId,'location_type'=>'zone','location_code'=>$tag.'-ZONE','location_name'=>$tag.' Structural Zone','is_stock_holding'=>0,'status'=>'active'))['id'];
    $rackId = $model->saveLocation($context, array('warehouse_id'=>$warehouseId,'parent_id'=>$zoneId,'location_type'=>'rack','location_code'=>$tag.'-RACK','location_name'=>$tag.' Rack','status'=>'active'))['id'];
    $shelfId = $model->saveLocation($context, array('warehouse_id'=>$warehouseId,'parent_id'=>$rackId,'location_type'=>'shelf','location_code'=>$tag.'-SHELF','location_name'=>$tag.' Shelf','status'=>'active'))['id'];
    $binId = $model->saveLocation($context, array('warehouse_id'=>$warehouseId,'parent_id'=>$shelfId,'location_type'=>'bin','location_code'=>$tag.'-BIN','location_name'=>$tag.' Bin','status'=>'active'))['id'];
    $pallet1 = $model->saveLocation($context, array('warehouse_id'=>$warehouseId,'parent_id'=>$zoneId,'location_type'=>'pallet_position','location_code'=>$tag.'-P01','location_name'=>$tag.' Pallet 01','status'=>'active'))['id'];
    $pallet2 = $model->saveLocation($context, array('warehouse_id'=>$warehouseId,'parent_id'=>$zoneId,'location_type'=>'pallet_position','location_code'=>$tag.'-P02','location_name'=>$tag.' Pallet 02','status'=>'active'))['id'];
    $floorId = $model->saveLocation($context, array('warehouse_id'=>$warehouseId,'location_type'=>'floor_position','location_code'=>$tag.'-FLOOR','location_name'=>$tag.' Floor Position','status'=>'active'))['id'];
    $bulkId = $model->saveLocation($context, array('warehouse_id'=>$warehouseId,'location_type'=>'bulk_zone','location_code'=>$tag.'-BULK','location_name'=>$tag.' Bulk Zone','is_stock_holding'=>1,'is_putaway_enabled'=>1,'status'=>'active'))['id'];
    $inactiveId = $model->saveLocation($context, array('warehouse_id'=>$warehouseId,'location_type'=>'floor_position','location_code'=>$tag.'-INACTIVE','location_name'=>$tag.' Inactive','status'=>'inactive'))['id'];
    $blockedId = $model->saveLocation($context, array('warehouse_id'=>$warehouseId,'location_type'=>'floor_position','location_code'=>$tag.'-BLOCKED','location_name'=>$tag.' Blocked','status'=>'blocked'))['id'];

    $model->saveStorageProfile($context, array('item_id'=>$items[0]['id'],'storage_mode'=>'restricted','preferred_location_type'=>'bin','allowed_location_types'=>array('bin','shelf')));
    $model->saveStorageProfile($context, array('item_id'=>$items[1]['id'],'storage_mode'=>'restricted','preferred_location_type'=>'pallet_position','allowed_location_types'=>array('pallet_position','floor_position','bulk_zone')));
    $model->saveStorageProfile($context, array('item_id'=>$items[2]['id'],'storage_mode'=>'floor','preferred_location_type'=>'floor_position','allowed_location_types'=>array('floor_position','bulk_zone'),'requires_floor_space'=>1,'stackable'=>0));
    $model->saveStorageProfile($context, array('item_id'=>$items[3]['id'],'storage_mode'=>'bulk','preferred_location_type'=>'bulk_zone','allowed_location_types'=>array('bulk_zone')));

    $model->assertSuitableDestination($context, (int)$items[0]['id'], $warehouseId, $binId, 1);
    result($results, '1. Small component stored in a bin', 'service', true, 'Bin destination accepted.');
    $model->assertSuitableDestination($context, (int)$items[1]['id'], $warehouseId, $pallet1, 1);
    result($results, '2. Packaging cartons stored in a pallet position', 'service', true, 'Pallet destination accepted.');
    $model->assertSuitableDestination($context, (int)$items[2]['id'], $warehouseId, $floorId, 1);
    result($results, '3. Large equipment stored in a floor position', 'service', true, 'Floor destination accepted.');
    $model->assertSuitableDestination($context, (int)$items[3]['id'], $warehouseId, $bulkId, 1);
    result($results, '4. Bulk item stored in a stock-holding zone', 'service', true, 'Bulk zone accepted without a bin.');

    expectException($results, '7. Wrong warehouse destination rejected', 'service', function () use ($model,$context,$items,$warehouseId) {
        $model->assertSuitableDestination($context, (int)$items[0]['id'], $warehouseId, 9, 1);
    }, 'another warehouse');

    $db->query("INSERT INTO inventory_warehouse_locations (brand_id,branch_id,warehouse_id,parent_id,location_type,location_code,location_name,is_stock_holding,is_putaway_enabled,status,created_at) VALUES (1,2,5,NULL,'floor_position','{$tag}-BAD-BRANCH','{$tag} Wrong Branch',1,1,'active',NOW())");
    $wrongBranchId = (int) $db->insert_id;
    expectException($results, '8. Wrong branch destination rejected', 'service', function () use ($model,$context,$items,$warehouseId,$wrongBranchId) {
        $model->assertSuitableDestination($context, (int)$items[1]['id'], $warehouseId, $wrongBranchId, 1);
    }, 'another branch');
    expectException($results, '9. Structural non-stock-holding zone rejected', 'service', function () use ($model,$context,$items,$warehouseId,$zoneId) {
        $model->assertSuitableDestination($context, (int)$items[1]['id'], $warehouseId, $zoneId, 1);
    }, 'structural');
    expectException($results, '10. Inactive destination rejected', 'service', function () use ($model,$context,$items,$warehouseId,$inactiveId) {
        $model->assertSuitableDestination($context, (int)$items[1]['id'], $warehouseId, $inactiveId, 1);
    }, 'inactive or blocked');
    expectException($results, '11. Blocked destination rejected', 'service', function () use ($model,$context,$items,$warehouseId,$blockedId) {
        $model->assertSuitableDestination($context, (int)$items[1]['id'], $warehouseId, $blockedId, 1);
    }, 'inactive or blocked');
    expectException($results, '12. Item/storage incompatibility rejected', 'service', function () use ($model,$context,$items,$warehouseId,$pallet1) {
        $model->assertSuitableDestination($context, (int)$items[0]['id'], $warehouseId, $pallet1, 1);
    }, 'not allowed');

    $inbound = $logistics->saveInboundDelivery($context, array(
        'branch_id'=>1,'warehouse_id'=>$warehouseId,'receiving_location_id'=>$receivingId,
        'delivery_no'=>$tag.'-INB','delivery_date'=>date('Y-m-d'),'source_module'=>'manual',
        'reference_type'=>'vendor_delivery','inbound_status'=>'checking'
    ));
    $inboundId = (int) $inbound['id'];
    $logistics->saveInboundReceivingLines($context, array('delivery_id'=>$inboundId,'lines'=>array(array(
        'item_id'=>(int)$items[1]['id'],'item_code'=>$items[1]['item_code'],'item_name'=>'Validation cartons',
        'ordered_qty'=>103,'received_qty'=>103,'accepted_qty'=>100,'damaged_qty'=>2,'rejected_qty'=>1,'notes'=>'Validation exception quantities'
    ))));
    expectException($results, 'Accepted stock cannot bypass putaway', 'service', function () use ($logistics,$context,$inboundId,$warehouseId) {
        $logistics->postStockInFromInbound($context, array('delivery_id'=>$inboundId,'warehouse_id'=>$warehouseId));
    }, 'Direct inbound stock posting is disabled');

    $task = $model->createPutawayTask($context, array('inbound_delivery_id'=>$inboundId,'idempotency_key'=>$tag.'-TASK'));
    $tasks = $model->listPutawayTasks($context, array());
    $selected = null;
    foreach ($tasks as $candidate) if ((int)$candidate['id'] === (int)$task['id']) $selected = $candidate;
    if (!$selected || count($selected['lines']) !== 1) throw new RuntimeException('Created task line not found.');
    $taskLineId = (int) $selected['lines'][0]['id'];
    $allocationResult = $model->assignPutaway($context, array('task_id'=>$task['id'],'allocations'=>array(
        array('task_line_id'=>$taskLineId,'target_location_id'=>$pallet1,'planned_quantity'=>60,'idempotency_key'=>$tag.'-A1'),
        array('task_line_id'=>$taskLineId,'target_location_id'=>$pallet2,'planned_quantity'=>30,'idempotency_key'=>$tag.'-A2'),
        array('task_line_id'=>$taskLineId,'target_location_id'=>$bulkId,'planned_quantity'=>10,'idempotency_key'=>$tag.'-A3'),
    )));
    result($results, '5. One item split across three destinations', 'service', count($allocationResult['allocation_ids']) === 3, 'Created 60 / 30 / 10 allocations.');

    expectException($results, '14. Quantity above accepted amount rejected', 'service', function () use ($model,$context,$task,$taskLineId,$floorId,$tag) {
        $model->assignPutaway($context, array('task_id'=>$task['id'],'allocations'=>array(array('task_line_id'=>$taskLineId,'target_location_id'=>$floorId,'planned_quantity'=>1,'idempotency_key'=>$tag.'-OVER'))));
    }, 'exceeds');

    $first = $model->confirmPutaway($context, array('allocation_id'=>$allocationResult['allocation_ids'][0]));
    $partial = $model->listPutawayTasks($context, array('status'=>'partially_putaway'));
    $partialFound = false; foreach ($partial as $row) if ((int)$row['id'] === (int)$task['id']) $partialFound = true;
    result($results, '6. Partial putaway', 'service', $partialFound, 'Task remains partially_putaway after first destination confirmation.');
    $duplicate = $model->confirmPutaway($context, array('allocation_id'=>$allocationResult['allocation_ids'][0]));
    $voucherCount = scalar($db, "SELECT COUNT(*) FROM inventory_stock_vouchers WHERE brand_id=1 AND reference_type='putaway_allocation' AND reference_id=".(int)$allocationResult['allocation_ids'][0]." AND status='posted'");
    result($results, '13. Duplicate confirmation is idempotent', 'service+database', !empty($duplicate['already_confirmed']) && $voucherCount === 1.0, 'Duplicate returned already_confirmed and voucher count stayed 1.');
    $model->confirmPutaway($context, array('allocation_id'=>$allocationResult['allocation_ids'][1]));
    $model->confirmPutaway($context, array('allocation_id'=>$allocationResult['allocation_ids'][2]));

    $reconcileProblems = scalar($db, "SELECT COUNT(*) FROM inventory_putaway_allocations a LEFT JOIN inventory_stock_voucher_items vi ON vi.id=a.stock_voucher_item_id LEFT JOIN inventory_stock_ledger sl ON sl.id=a.stock_ledger_id WHERE a.putaway_task_id=".(int)$task['id']." AND (a.status<>'completed' OR vi.id IS NULL OR sl.id IS NULL OR ABS(a.confirmed_quantity-vi.quantity)>0.0001 OR ABS(a.confirmed_quantity-sl.quantity_in)>0.0001 OR vi.to_location_id<>a.target_location_id OR sl.location_id<>a.target_location_id)");
    $postedTotal = scalar($db, "SELECT COALESCE(SUM(confirmed_quantity),0) FROM inventory_putaway_allocations WHERE putaway_task_id=".(int)$task['id']." AND status='completed'");
    result($results, '15. Voucher, ledger and balance reconcile', 'database', $reconcileProblems === 0.0 && abs($postedTotal-100.0)<0.0001, 'All three destinations reconcile at 100 accepted units.');
    $inboundDirectVoucher = scalar($db, "SELECT COUNT(*) FROM inventory_stock_vouchers WHERE brand_id=1 AND reference_type IN ('inbound_delivery','inbound_quarantine') AND reference_id={$inboundId}");
    result($results, '16. Damaged and rejected quantities remain unavailable', 'database', $inboundDirectVoucher === 0.0 && abs($postedTotal-100.0)<0.0001, 'Only 100 accepted units posted; 3 exception units were not made available.');

    expectException($results, 'Occupied location cannot be deactivated', 'service', function () use ($model,$context,$pallet1) {
        $model->toggleLocation($context, $pallet1);
    }, 'Occupied location');

    $barcode = $model->generateLocationBarcode($context, array('location_id'=>$bulkId));
    result($results, 'Location barcode record prepared', 'service', !empty($barcode['barcode_value']), (string)$barcode['barcode_value']);
    $locator = $model->itemLocator($context, array('search'=>$tag));
    result($results, 'Item Locator returns all matching storage locations', 'service', $locator['count'] === 3, 'Three split destinations found by storage path.');

    $passed = count(array_filter($results, function ($r) { return $r['status'] === 'PASS'; }));
    $failed = count($results) - $passed;
    $output = array('database'=>$database,'tag'=>$tag,'summary'=>array('passed'=>$passed,'failed'=>$failed,'total'=>count($results)),'results'=>$results);
    $outputPath = getenv('WMS_TEST_OUTPUT');
    if ($outputPath) file_put_contents($outputPath, json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    exit($failed > 0 ? 1 : 0);
} catch (Throwable $e) {
    result($results, 'Validation harness execution', 'service', false, $e->getMessage());
    $output = array('database'=>$database,'tag'=>$tag,'summary'=>array('passed'=>0,'failed'=>1,'total'=>1),'results'=>$results);
    $outputPath = getenv('WMS_TEST_OUTPUT');
    if ($outputPath) file_put_contents($outputPath, json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    exit(1);
}
