<?php

/**
 * Inventory-only inbound/outbound workflow validation.
 *
 * Safety contract:
 * - runs only when INVENTORY_DB_DATABASE starts with inventory_workflow_test_
 * - uses Inventory-owned models and tables only
 * - the caller must drop the disposable clone after saving the JSON evidence
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');
set_time_limit(0);
date_default_timezone_set('Asia/Kolkata');

define('ENVIRONMENT', 'development');
$_SERVER['CI_ENVIRONMENT'] = 'development';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';

$root = dirname(__DIR__, 2);
define('FCPATH', $root . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
date_default_timezone_set('Asia/Kolkata');

use App\Models\Inventory\InventoryLogisticsModel;
use App\Models\Inventory\InventoryOutboundOperationsModel;
use App\Models\Inventory\InventoryOutboundPlanningModel;
use App\Models\Inventory\InventoryWarehousePutawayModel;
use Config\Inventory_Database;

$database = (string) (getenv('INVENTORY_DB_DATABASE') ?: '');
if ($database === '' || strpos($database, 'inventory_workflow_test_') !== 0) {
    fwrite(STDERR, "REFUSED: INVENTORY_DB_DATABASE must be a disposable inventory_workflow_test_* database.\n");
    exit(2);
}

$outputPath = (string) (getenv('INVENTORY_AUDIT_OUTPUT') ?: '');
$runId = 'INV-IO-' . date('Ymd-His') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
$context = array('brand_id' => 1, 'branch_id' => 1, 'user_id' => 177, 'is_production' => false);
$db = Inventory_Database::connect();
$logistics = new InventoryLogisticsModel($db);
$putaway = new InventoryWarehousePutawayModel($db);
$planning = new InventoryOutboundPlanningModel();
$outbound = new InventoryOutboundOperationsModel();

$results = array(
    'run_id' => $runId,
    'database' => $database,
    'started_at' => date('c'),
    'scope' => 'Inventory only; service-level CLI and database validation on a disposable clone',
    'scenarios' => array(),
    'entities' => array(),
    'summary' => array(),
);
$state = array();
$currentChecks = array();

function qall(mysqli $db, string $sql): array
{
    $result = $db->query($sql);
    if (!$result) {
        throw new RuntimeException($db->error . ' | SQL: ' . $sql);
    }
    $rows = array();
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    return $rows;
}

function q1(mysqli $db, string $sql): array
{
    $rows = qall($db, $sql);
    return isset($rows[0]) ? $rows[0] : array();
}

function scalarValue(mysqli $db, string $sql): float
{
    $row = q1($db, $sql);
    if (empty($row)) {
        return 0.0;
    }
    return (float) array_values($row)[0];
}

function checkStep(string $name, bool $passed, $evidence = null): void
{
    global $currentChecks;
    $currentChecks[] = array('name' => $name, 'status' => $passed ? 'PASS' : 'FAIL', 'evidence' => $evidence);
    echo '[' . ($passed ? 'PASS' : 'FAIL') . '] ' . $name . PHP_EOL;
    if (!$passed) {
        throw new RuntimeException($name . ' failed. Evidence: ' . json_encode($evidence));
    }
}

function expectFailure(string $name, callable $callable, string $messageFragment = ''): void
{
    $caught = null;
    try {
        $callable();
    } catch (Throwable $e) {
        $caught = $e;
    }
    if (!$caught instanceof Throwable) {
        checkStep($name, false, 'Expected rejection was not raised.');
        return;
    }
    $matched = $messageFragment === '' || stripos($caught->getMessage(), $messageFragment) !== false;
    checkStep($name, $matched, $caught->getMessage());
}

function runScenario(string $name, callable $callable): void
{
    global $results, $currentChecks;
    $currentChecks = array();
    echo PHP_EOL . '=== ' . $name . ' ===' . PHP_EOL;
    try {
        $data = $callable();
        $results['scenarios'][$name] = array(
            'status' => 'PASS',
            'checks' => $currentChecks,
            'data' => is_array($data) ? $data : array(),
            'error' => null,
        );
    } catch (Throwable $e) {
        $results['scenarios'][$name] = array(
            'status' => 'FAIL',
            'checks' => $currentChecks,
            'data' => array(),
            'error' => $e->getMessage(),
            'error_file' => $e->getFile(),
            'error_line' => $e->getLine(),
        );
        echo '[SCENARIO FAIL] ' . $e->getMessage() . PHP_EOL;
    }
}

function balance(mysqli $db, int $itemId, int $warehouseId, int $locationId = 0, int $batchId = 0, int $serialId = 0): array
{
    $where = "brand_id=1 AND item_id={$itemId} AND warehouse_id={$warehouseId} AND status='active'";
    if ($locationId > 0) {
        $where .= " AND location_id={$locationId}";
    }
    if ($batchId > 0) {
        $where .= " AND batch_id={$batchId}";
    }
    if ($serialId > 0) {
        $where .= " AND serial_id={$serialId}";
    }
    $row = q1($db, "SELECT COALESCE(SUM(quantity_on_hand),0) on_hand,COALESCE(SUM(reserved_quantity),0) reserved,COALESCE(SUM(available_quantity),0) available,COUNT(*) row_count FROM inventory_stock_balances WHERE {$where}");
    return array(
        'on_hand' => (float) ($row['on_hand'] ?? 0),
        'reserved' => (float) ($row['reserved'] ?? 0),
        'available' => (float) ($row['available'] ?? 0),
        'row_count' => (int) ($row['row_count'] ?? 0),
    );
}

function findItem(mysqli $db, string $type): array
{
    if ($type === 'untracked_saleable') {
        $sql = "SELECT i.* FROM inventory_items i
                JOIN inventory_stock_balances sb ON sb.brand_id=i.brand_id AND sb.item_id=i.id AND sb.warehouse_id=5
                WHERE i.brand_id=1 AND i.status='active' AND i.is_stockable=1 AND i.is_saleable=1
                  AND i.batch_tracking_enabled=0 AND i.serial_tracking_enabled=0
                  AND i.item_type IN ('finished_goods','spare_part') AND sb.available_quantity>=20
                ORDER BY (i.id=91) DESC,sb.available_quantity DESC,i.id LIMIT 1";
    } elseif ($type === 'batch_expiry') {
        $sql = "SELECT * FROM inventory_items WHERE brand_id=1 AND status='active' AND is_stockable=1
                  AND batch_tracking_enabled=1 AND expiry_tracking_enabled=1
                ORDER BY (id=739) DESC,id LIMIT 1";
    } else {
        $sql = "SELECT * FROM inventory_items WHERE brand_id=1 AND status='active' AND is_stockable=1 AND is_saleable=1
                  AND serial_tracking_enabled=1 AND item_type IN ('finished_goods','spare_part')
                ORDER BY (id=703) DESC,id LIMIT 1";
    }
    $row = q1($db, $sql);
    if (empty($row['id'])) {
        throw new RuntimeException('No suitable ' . $type . ' Item Master exists in the clone.');
    }
    return $row;
}

function snapshotCounts(mysqli $db): array
{
    $tables = array(
        'inventory_inbound_deliveries', 'inventory_inbound_delivery_items', 'inventory_inbound_receipt_events',
        'inventory_inbound_receipt_event_lines', 'inventory_inbound_receiving_lines', 'inventory_inbound_received_units',
        'inventory_putaway_tasks', 'inventory_putaway_task_lines', 'inventory_putaway_allocations',
        'inventory_outbound_demands', 'inventory_outbound_demand_lines', 'inventory_outbound_releases',
        'inventory_outbound_release_lines', 'inventory_outbound_dispatches', 'inventory_outbound_dispatch_lines',
        'inventory_reservations', 'inventory_reservation_items', 'inventory_outbound_reservation_allocations',
        'inventory_stock_vouchers', 'inventory_stock_voucher_items', 'inventory_stock_ledger', 'inventory_stock_balances',
        'inventory_batches', 'inventory_serial_numbers', 'inventory_outbound_returns', 'inventory_outbound_return_lines',
    );
    $counts = array();
    foreach ($tables as $table) {
        $counts[$table] = (int) scalarValue($db, "SELECT COUNT(*) FROM `{$table}`");
    }
    return $counts;
}

function completePutaway(
    mysqli $db,
    InventoryWarehousePutawayModel $putaway,
    array $context,
    int $inboundId,
    int $targetLocationId,
    string $runId
): array {
    $task = $putaway->createPutawayTask($context, array(
        'inbound_delivery_id' => $inboundId,
        'idempotency_key' => $runId . ':putaway:' . $inboundId,
    ));
    $taskId = (int) ($task['id'] ?? 0);
    checkStep('Putaway task created', $taskId > 0, $task);

    $allocations = qall($db, "SELECT * FROM inventory_putaway_allocations WHERE putaway_task_id={$taskId} AND status<>'cancelled' ORDER BY id");
    if (empty($allocations)) {
        $lines = qall($db, "SELECT * FROM inventory_putaway_task_lines WHERE putaway_task_id={$taskId} ORDER BY id");
        $payload = array();
        foreach ($lines as $line) {
            $remaining = (float) $line['accepted_quantity'] - (float) $line['planned_quantity'];
            if ($remaining <= 0.0001) {
                continue;
            }
            $payload[] = array(
                'task_line_id' => (int) $line['id'],
                'target_location_id' => $targetLocationId,
                'planned_quantity' => $remaining,
                'batch_id' => (int) ($line['batch_id'] ?? 0),
                'serial_id' => (int) ($line['serial_id'] ?? 0),
                'idempotency_key' => $runId . ':allocation:' . (int) $line['id'],
            );
        }
        if (!empty($payload)) {
            $putaway->assignPutaway($context, array('task_id' => $taskId, 'allocations' => $payload));
        }
        $allocations = qall($db, "SELECT * FROM inventory_putaway_allocations WHERE putaway_task_id={$taskId} AND status<>'cancelled' ORDER BY id");
    }
    checkStep('Accepted quantity allocated', !empty($allocations), array('task_id' => $taskId, 'allocation_count' => count($allocations)));

    $firstId = (int) $allocations[0]['id'];
    $confirmed = array();
    foreach ($allocations as $allocation) {
        $confirmed[] = $putaway->confirmPutaway($context, array('allocation_id' => (int) $allocation['id']));
    }
    $retry = $putaway->confirmPutaway($context, array('allocation_id' => $firstId));
    $voucherCount = (int) scalarValue($db, "SELECT COUNT(*) FROM inventory_stock_vouchers WHERE brand_id=1 AND reference_type='putaway_allocation' AND reference_id={$firstId} AND status='posted'");
    checkStep('Putaway confirmation retry is idempotent', !empty($retry['already_confirmed']) && $voucherCount === 1, array('retry' => $retry, 'voucher_count' => $voucherCount));

    $taskState = q1($db, "SELECT status FROM inventory_putaway_tasks WHERE id={$taskId}");
    $broken = (int) scalarValue($db, "SELECT COUNT(*) FROM inventory_putaway_allocations a
        LEFT JOIN inventory_stock_voucher_items vi ON vi.id=a.stock_voucher_item_id
        LEFT JOIN inventory_stock_ledger sl ON sl.id=a.stock_ledger_id
        WHERE a.putaway_task_id={$taskId} AND (a.status<>'completed' OR vi.id IS NULL OR sl.id IS NULL
          OR ABS(a.confirmed_quantity-vi.quantity)>0.0001 OR ABS(a.confirmed_quantity-sl.quantity_in)>0.0001
          OR vi.to_location_id<>a.target_location_id OR sl.location_id<>a.target_location_id)");
    checkStep('Putaway vouchers and ledger reconcile', ($taskState['status'] ?? '') === 'completed' && $broken === 0, array('task_status' => $taskState['status'] ?? '', 'broken_rows' => $broken));
    return array('task_id' => $taskId, 'allocations' => $confirmed, 'allocation_ids' => array_map(function ($row) { return (int) $row['id']; }, $allocations));
}

function createManualInbound(
    InventoryLogisticsModel $logistics,
    array $context,
    array $item,
    float $quantity,
    string $runId,
    string $suffix
): array {
    return $logistics->saveInboundDelivery($context, array(
        'delivery_no' => $runId . '-' . $suffix,
        'delivery_date' => date('Y-m-d'),
        'source_module' => 'manual',
        'reference_type' => 'manual_receipt',
        'manual_receipt_reason' => 'Controlled disposable-clone Inventory workflow validation ' . $runId,
        'remarks' => $runId . ' ' . $suffix,
        'vehicle_no' => 'DEMO-' . substr($runId, -6),
        'driver_name' => 'Demo Inventory Driver',
        'items' => array(array(
            'item_id' => (int) $item['id'],
            'expected_quantity' => $quantity,
            'unit_cost' => (float) ($item['standard_cost'] ?? 1),
            'notes' => $runId,
        )),
    ));
}

$preCounts = snapshotCounts($db);
$results['pre_test_counts'] = $preCounts;

runScenario('Safety, schema and Inventory master prerequisites', function () use ($db, $database, $putaway, $context, &$state, &$results) {
    $actualDb = (string) (q1($db, 'SELECT DATABASE() db')['db'] ?? '');
    checkStep('Connected to the disposable clone', $actualDb === $database && strpos($actualDb, 'inventory_workflow_test_') === 0, $actualDb);
    $requiredTables = array(
        'inventory_inbound_delivery_items', 'inventory_inbound_receipt_events', 'inventory_inbound_receipt_event_lines',
        'inventory_inbound_receipt_line_details', 'inventory_inbound_received_units', 'inventory_inbound_receipt_lot_links',
        'inventory_putaway_tasks', 'inventory_putaway_allocations', 'inventory_outbound_demands', 'inventory_outbound_releases',
        'inventory_outbound_dispatches', 'inventory_outbound_reservation_allocations',
    );
    $in = "'" . implode("','", $requiredTables) . "'";
    $found = (int) scalarValue($db, "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='" . $db->real_escape_string($database) . "' AND table_name IN ({$in})");
    checkStep('Required inbound/outbound tables exist', $found === count($requiredTables), array('required' => count($requiredTables), 'found' => $found));

    $route = $putaway->resolveInboundRoute($context, 0, 1);
    $warehouseId = (int) ($route['warehouse']['id'] ?? 0);
    $receivingId = (int) ($route['location']['id'] ?? 0);
    checkStep('Default branch inbound route resolves', $warehouseId > 0 && $receivingId > 0, $route);
    $target = q1($db, "SELECT id,location_code FROM inventory_warehouse_locations WHERE brand_id=1 AND warehouse_id={$warehouseId} AND branch_id=1 AND status='active' AND is_stock_holding=1 AND is_putaway_enabled=1 ORDER BY (location_code='BIN-A1-01') DESC,id LIMIT 1");
    checkStep('Active putaway/pick storage location exists', !empty($target['id']), $target);

    $state['warehouse_id'] = $warehouseId;
    $state['receiving_location_id'] = $receivingId;
    $state['target_location_id'] = (int) $target['id'];
    $state['untracked_item'] = findItem($db, 'untracked_saleable');
    $state['batch_item'] = findItem($db, 'batch_expiry');
    $state['serial_item'] = findItem($db, 'serial_saleable');
    $state['outbound_serial_stock'] = q1($db, "SELECT sb.serial_id,sb.item_id,sb.warehouse_id,sb.location_id,sb.quantity_on_hand,sb.available_quantity,sn.serial_no
        FROM inventory_stock_balances sb
        JOIN inventory_serial_numbers sn ON sn.id=sb.serial_id AND sn.brand_id=sb.brand_id
        JOIN inventory_items i ON i.id=sb.item_id AND i.brand_id=sb.brand_id
        WHERE sb.brand_id=1 AND sb.warehouse_id={$warehouseId} AND sb.status='active' AND sb.available_quantity>=1
          AND sb.serial_id IS NOT NULL AND sn.current_status='in_stock' AND i.status='active' AND i.is_saleable=1
        ORDER BY (sb.item_id=703) DESC,sb.id LIMIT 1");
    $results['entities']['warehouse'] = $route['warehouse'];
    $results['entities']['receiving_location'] = $route['location'];
    $results['entities']['target_location'] = $target;
    $results['entities']['items'] = array(
        'untracked' => array_intersect_key($state['untracked_item'], array_flip(array('id','item_code','item_name','item_type'))),
        'batch_expiry' => array_intersect_key($state['batch_item'], array_flip(array('id','item_code','item_name','item_type'))),
        'serial' => array_intersect_key($state['serial_item'], array_flip(array('id','item_code','item_name','item_type'))),
    );
    checkStep('Three representative Item Masters and outbound serial stock resolved', !empty($state['untracked_item']['id']) && !empty($state['batch_item']['id']) && !empty($state['serial_item']['id']) && !empty($state['outbound_serial_stock']['serial_id']), array('items' => $results['entities']['items'], 'outbound_serial_stock' => $state['outbound_serial_stock']));
    return array('database' => $actualDb, 'warehouse_id' => $warehouseId, 'receiving_location_id' => $receivingId, 'target_location_id' => (int) $target['id']);
});

runScenario('Inbound: untracked manual receipt through gate-in, receiving and putaway', function () use ($db, $logistics, $putaway, $context, $runId, &$state) {
    $item = $state['untracked_item'];
    $warehouseId = (int) $state['warehouse_id'];
    $targetId = (int) $state['target_location_id'];
    $before = balance($db, (int) $item['id'], $warehouseId);
    $created = createManualInbound($logistics, $context, $item, 10, $runId, 'UNTRACKED');
    $inboundId = (int) ($created['id'] ?? 0);
    checkStep('Manual inbound starts Expected with authoritative line', $inboundId > 0 && (int) ($created['expected_item_count'] ?? 0) === 1, $created);

    $gate = $logistics->createInboundGatePass($context, array('delivery_id' => $inboundId));
    $gateRetry = $logistics->createInboundGatePass($context, array('delivery_id' => $inboundId));
    checkStep('Inbound gate-in is idempotent', (int) ($gate['id'] ?? 0) > 0 && (int) ($gateRetry['id'] ?? 0) === (int) $gate['id'] && !empty($gateRetry['already_exists']), array('first' => $gate, 'retry' => $gateRetry));

    $expected = q1($db, "SELECT * FROM inventory_inbound_delivery_items WHERE inbound_delivery_id={$inboundId} LIMIT 1");
    $receiptPayload = array(
        'delivery_id' => $inboundId,
        'idempotency_key' => $runId . ':receipt:untracked',
        'receipt_reference' => $runId . '-UNTRACKED-GRN',
        'lines' => array(array(
            'expected_line_id' => (int) $expected['id'],
            'received_qty' => 10,
            'accepted_qty' => 10,
            'notes' => $runId . ' clean untracked receipt',
        )),
    );
    $receipt = $logistics->saveInboundReceivingLines($context, $receiptPayload);
    $receiptRetry = $logistics->saveInboundReceivingLines($context, $receiptPayload);
    checkStep('Receipt event retry is idempotent', empty($receipt['idempotent']) && !empty($receiptRetry['idempotent']) && (int) $receiptRetry['receipt_event_id'] === (int) $receipt['receipt_event_id'], array('first' => $receipt, 'retry' => $receiptRetry));

    expectFailure('Over-receipt is rejected', function () use ($logistics, $context, $inboundId, $expected, $runId) {
        $logistics->saveInboundReceivingLines($context, array(
            'delivery_id' => $inboundId,
            'idempotency_key' => $runId . ':receipt:untracked:over',
            'lines' => array(array('expected_line_id' => (int) $expected['id'], 'received_qty' => 1, 'accepted_qty' => 1)),
        ));
    }, 'exceeds');
    expectFailure('Accepted inbound cannot bypass putaway', function () use ($logistics, $context, $inboundId, $warehouseId) {
        $logistics->postStockInFromInbound($context, array('delivery_id' => $inboundId, 'warehouse_id' => $warehouseId));
    }, 'Direct inbound stock posting is disabled');

    $put = completePutaway($db, $putaway, $context, $inboundId, $targetId, $runId . ':UNTRACKED');
    $closed = $logistics->updateInboundDeliveryStatus($context, array('id' => $inboundId, 'status' => 'received'));
    checkStep('Inbound closes only after putaway completion', ($closed['status'] ?? '') === 'received', $closed);
    $after = balance($db, (int) $item['id'], $warehouseId);
    checkStep('Untracked stock increased by accepted quantity', abs(($after['on_hand'] - $before['on_hand']) - 10) < 0.0001, array('before' => $before, 'after' => $after));
    $aggregate = q1($db, "SELECT ordered_qty,received_qty,accepted_qty,posted_quantity,damaged_qty,rejected_qty FROM inventory_inbound_receiving_lines WHERE inbound_delivery_id={$inboundId} LIMIT 1");
    checkStep('Expected, received, accepted and posted quantities reconcile', abs((float) $aggregate['ordered_qty'] - 10) < 0.0001 && abs((float) $aggregate['received_qty'] - 10) < 0.0001 && abs((float) $aggregate['accepted_qty'] - 10) < 0.0001 && abs((float) $aggregate['posted_quantity'] - 10) < 0.0001, $aggregate);
    $state['untracked_inbound_id'] = $inboundId;
    return array('inbound_id' => $inboundId, 'gate_pass_id' => (int) $gate['id'], 'putaway' => $put, 'stock_before' => $before, 'stock_after' => $after);
});

runScenario('Inbound: batch/expiry receipt with damaged quantity quarantine', function () use ($db, $logistics, $putaway, $context, $runId, &$state) {
    $item = $state['batch_item'];
    $warehouseId = (int) $state['warehouse_id'];
    $targetId = (int) $state['target_location_id'];
    $created = createManualInbound($logistics, $context, $item, 3, $runId, 'BATCH');
    $inboundId = (int) $created['id'];
    $logistics->createInboundGatePass($context, array('delivery_id' => $inboundId));
    $expected = q1($db, "SELECT * FROM inventory_inbound_delivery_items WHERE inbound_delivery_id={$inboundId} LIMIT 1");

    expectFailure('Expiry-tracked receipt without expiry date is rejected', function () use ($logistics, $context, $inboundId, $expected, $runId) {
        $logistics->saveInboundReceivingLines($context, array(
            'delivery_id' => $inboundId,
            'idempotency_key' => $runId . ':receipt:batch:missing-expiry',
            'lines' => array(array(
                'expected_line_id' => (int) $expected['id'], 'received_qty' => 3, 'accepted_qty' => 2,
                'damaged_qty' => 1, 'supplier_lot_no' => 'SUP-' . $runId, 'notes' => 'damaged package',
            )),
        ));
    }, 'Expiry date is required');

    $payload = array(
        'delivery_id' => $inboundId,
        'idempotency_key' => $runId . ':receipt:batch',
        'receipt_reference' => $runId . '-BATCH-GRN',
        'lines' => array(array(
            'expected_line_id' => (int) $expected['id'],
            'received_qty' => 3, 'accepted_qty' => 2, 'damaged_qty' => 1,
            'supplier_lot_no' => 'SUP-' . $runId,
            'manufacturing_date' => date('Y-m-d', strtotime('-30 days')),
            'expiry_date' => date('Y-m-d', strtotime('+365 days')),
            'package_count' => 1, 'package_type' => 'carton',
            'reason_code' => 'DAMAGED_PACKAGE', 'notes' => $runId . ' one damaged unit',
        )),
    );
    $receipt = $logistics->saveInboundReceivingLines($context, $payload);
    $retry = $logistics->saveInboundReceivingLines($context, $payload);
    checkStep('Tracked receipt retry is idempotent', !empty($retry['idempotent']) && (int) $retry['receipt_event_id'] === (int) $receipt['receipt_event_id'], array('first_event' => $receipt['receipt_event_id'], 'retry' => $retry));
    $line = q1($db, "SELECT * FROM inventory_inbound_receiving_lines WHERE inbound_delivery_id={$inboundId} LIMIT 1");
    $batchId = (int) ($line['batch_id'] ?? 0);
    $lot = q1($db, "SELECT l.internal_lot_no,l.supplier_lot_no,b.batch_no,b.manufacturing_date,b.expiry_date FROM inventory_inbound_receipt_lot_links l JOIN inventory_batches b ON b.id=l.batch_id WHERE l.batch_id={$batchId} LIMIT 1");
    checkStep('Internal lot generated and supplier lot retained separately', $batchId > 0 && ($lot['internal_lot_no'] ?? '') !== '' && ($lot['supplier_lot_no'] ?? '') === 'SUP-' . $runId && ($lot['internal_lot_no'] ?? '') !== ($lot['supplier_lot_no'] ?? ''), $lot);
    $units = q1($db, "SELECT COALESCE(SUM(CASE WHEN disposition='accepted' THEN quantity ELSE 0 END),0) accepted,COALESCE(SUM(CASE WHEN disposition='damaged' THEN quantity ELSE 0 END),0) damaged FROM inventory_inbound_received_units WHERE inbound_delivery_id={$inboundId}");
    checkStep('Accepted and damaged received-unit dispositions reconcile', abs((float) $units['accepted'] - 2) < 0.0001 && abs((float) $units['damaged'] - 1) < 0.0001, $units);
    $exceptionVoucherQty = scalarValue($db, "SELECT COALESCE(SUM(vi.quantity),0) FROM inventory_stock_vouchers v JOIN inventory_stock_voucher_items vi ON vi.voucher_id=v.id WHERE v.brand_id=1 AND v.reference_type='inbound_receiving_exception_unit' AND v.reference_id IN (SELECT id FROM inventory_inbound_received_units WHERE inbound_delivery_id={$inboundId} AND disposition IN ('quarantine','damaged','rejected')) AND v.status='posted'");
    checkStep('Damaged quantity posted only to exception/quarantine stock', abs($exceptionVoucherQty - 1) < 0.0001 && abs((float) $line['exception_posted_quantity'] - 1) < 0.0001, array('exception_voucher_qty' => $exceptionVoucherQty, 'line_exception_posted' => $line['exception_posted_quantity']));

    $beforeAccepted = balance($db, (int) $item['id'], $warehouseId, 0, $batchId);
    $state['batch_id'] = $batchId;
    $state['batch_inbound_id'] = $inboundId;
    $put = completePutaway($db, $putaway, $context, $inboundId, $targetId, $runId . ':BATCH');
    $closed = $logistics->updateInboundDeliveryStatus($context, array('id' => $inboundId, 'status' => 'received'));
    checkStep('Batch inbound closes after accepted and exception posting complete', ($closed['status'] ?? '') === 'received', $closed);
    $afterAccepted = balance($db, (int) $item['id'], $warehouseId, 0, $batchId);
    checkStep('Only two accepted batch units became pickable stock', abs(($afterAccepted['on_hand'] - $beforeAccepted['on_hand']) - 2) < 0.0001, array('before' => $beforeAccepted, 'after' => $afterAccepted));
    $batchAllocation = q1($db, "SELECT target_location_id FROM inventory_putaway_allocations WHERE inbound_delivery_id={$inboundId} AND status='completed' ORDER BY id LIMIT 1");
    $state['batch_location_id'] = (int) ($batchAllocation['target_location_id'] ?? $targetId);
    return array('inbound_id' => $inboundId, 'batch_id' => $batchId, 'lot' => $lot, 'putaway' => $put, 'exception_voucher_qty' => $exceptionVoucherQty);
});

runScenario('Inbound: serial-controlled receipt and putaway', function () use ($db, $logistics, $putaway, $context, $runId, &$state) {
    $item = $state['serial_item'];
    $warehouseId = (int) $state['warehouse_id'];
    $targetId = (int) $state['target_location_id'];
    $serialNo = 'DEMO-' . $runId . '-SER-01';
    $before = balance($db, (int) $item['id'], $warehouseId, $targetId);
    $created = createManualInbound($logistics, $context, $item, 1, $runId, 'SERIAL');
    $inboundId = (int) $created['id'];
    $logistics->createInboundGatePass($context, array('delivery_id' => $inboundId));
    $expected = q1($db, "SELECT * FROM inventory_inbound_delivery_items WHERE inbound_delivery_id={$inboundId} LIMIT 1");
    expectFailure('Serial receipt without one serial per unit is rejected', function () use ($logistics, $context, $inboundId, $expected, $runId) {
        $logistics->saveInboundReceivingLines($context, array(
            'delivery_id' => $inboundId, 'idempotency_key' => $runId . ':receipt:serial:missing',
            'lines' => array(array('expected_line_id' => (int) $expected['id'], 'received_qty' => 1, 'accepted_qty' => 1)),
        ));
    }, 'exactly one serial');
    $receipt = $logistics->saveInboundReceivingLines($context, array(
        'delivery_id' => $inboundId,
        'idempotency_key' => $runId . ':receipt:serial',
        'receipt_reference' => $runId . '-SERIAL-GRN',
        'lines' => array(array(
            'expected_line_id' => (int) $expected['id'], 'received_qty' => 1, 'accepted_qty' => 1,
            'serial_entries' => array(array('serial_no' => $serialNo, 'disposition' => 'accepted')),
            'notes' => $runId . ' serial receipt',
        )),
    ));
    $serial = q1($db, "SELECT * FROM inventory_serial_numbers WHERE brand_id=1 AND serial_no='" . $db->real_escape_string($serialNo) . "' LIMIT 1");
    $serialId = (int) ($serial['id'] ?? 0);
    $unit = q1($db, "SELECT * FROM inventory_inbound_received_units WHERE inbound_delivery_id={$inboundId} AND serial_id={$serialId} LIMIT 1");
    checkStep('Serial identity and accepted received unit were created', $serialId > 0 && (int) ($unit['id'] ?? 0) > 0 && ($unit['disposition'] ?? '') === 'accepted', array('serial' => $serial, 'received_unit' => $unit));
    $state['serial_id'] = $serialId;
    $state['serial_no'] = $serialNo;
    $state['serial_inbound_id'] = $inboundId;
    $put = completePutaway($db, $putaway, $context, $inboundId, $targetId, $runId . ':SERIAL');
    $logistics->updateInboundDeliveryStatus($context, array('id' => $inboundId, 'status' => 'received'));
    $serialAfter = q1($db, "SELECT current_status,warehouse_id,location_id FROM inventory_serial_numbers WHERE id={$serialId}");
    $after = balance($db, (int) $item['id'], $warehouseId, $targetId, 0, $serialId);
    checkStep('Serial moved to the confirmed storage location', (int) ($serialAfter['location_id'] ?? 0) === $targetId && ($serialAfter['current_status'] ?? '') === 'in_stock' && abs($after['on_hand'] - 1) < 0.0001, array('serial' => $serialAfter, 'balance' => $after));
    return array('inbound_id' => $inboundId, 'serial_id' => $serialId, 'serial_no' => $serialNo, 'receipt_event_id' => $receipt['receipt_event_id'], 'putaway' => $put, 'aggregate_before' => $before, 'serial_balance_after' => $after);
});

runScenario('Outbound configuration: destination status default', function () use ($planning, $context, $runId) {
    try {
        $destination = $planning->saveDestination($context, array(
            'destination_type' => 'manual', 'destination_code' => 'DEFAULT-' . substr($runId, -6),
            'destination_name' => 'Default Status Validation', 'external_ref_type' => 'inventory_test_fixture',
            'external_ref_id' => $runId,
        ));
        checkStep('Omitted destination status defaults to active', ($destination['status'] ?? '') === 'active', $destination);
        return array('destination_id' => (int) ($destination['id'] ?? 0));
    } catch (Throwable $e) {
        checkStep('Omitted destination status defaults to active', false, $e->getMessage());
    }
    return array();
});

runScenario('Outbound configuration: demand schedule-frequency default', function () use ($planning, $context, $runId, &$state) {
    try {
        $demand = $planning->saveDemand($context, array(
            'purpose_key' => 'manual_exception', 'source_module' => 'inventory',
            'source_reference_type' => 'inventory_test_fixture', 'source_reference_no' => $runId . '-DEFAULT-SCHEDULE',
            'destination_name' => 'Default Schedule Validation', 'destination_code' => 'DEFAULT-SCHEDULE',
            'requester_name' => 'Inventory Audit', 'release_mode' => 'on_demand', 'reservation_mode' => 'soft',
            'priority' => 'normal', 'approve_now' => 1,
            'lines' => array(array('item_id' => (int) $state['untracked_item']['id'], 'approved_qty' => 1)),
        ));
        checkStep('Omitted demand schedule frequency defaults to none', !empty($demand), $demand);
        return array('created' => true);
    } catch (Throwable $e) {
        checkStep('Omitted demand schedule frequency defaults to none', false, $e->getMessage());
    }
    return array();
});

runScenario('Outbound: demand, hard reservation, release, pick, pack, stock-out, gate-out and POD', function () use ($db, $planning, $outbound, $context, $runId, &$state) {
    $item = $state['untracked_item'];
    $warehouseId = (int) $state['warehouse_id'];
    $locationId = (int) $state['target_location_id'];
    $before = balance($db, (int) $item['id'], $warehouseId, $locationId);
    $destination = $planning->saveDestination($context, array(
        'destination_type' => 'customer', 'destination_code' => 'DEMO-' . substr($runId, -8),
        'destination_name' => 'Demo Inventory Workflow Customer', 'external_ref_type' => 'inventory_test_fixture',
        'external_ref_id' => $runId, 'contact_name' => 'Demo Receiver', 'address_text' => 'Disposable clone only',
        'status' => 'active',
    ));
    $demand = $planning->saveDemand($context, array(
        'purpose_key' => 'customer_shipment', 'source_module' => 'inventory',
        'source_reference_type' => 'inventory_test_fixture', 'source_reference_no' => $runId . '-CUSTOMER',
        'destination_id' => (int) $destination['id'], 'requester_name' => 'Inventory Audit',
        'release_mode' => 'on_demand', 'reservation_mode' => 'hard', 'schedule_frequency' => 'none', 'priority' => 'normal',
        'approve_now' => 1, 'notes' => $runId,
        'lines' => array(array('item_id' => (int) $item['id'], 'approved_qty' => 6, 'notes' => $runId)),
    ));
    $demandId = (int) ($demand['demand']['id'] ?? ($demand['id'] ?? 0));
    if ($demandId <= 0) {
        $demandId = (int) (q1($db, "SELECT id FROM inventory_outbound_demands WHERE source_reference_no='" . $db->real_escape_string($runId . '-CUSTOMER') . "' ORDER BY id DESC LIMIT 1")['id'] ?? 0);
    }
    $demandLine = q1($db, "SELECT * FROM inventory_outbound_demand_lines WHERE demand_id={$demandId} LIMIT 1");
    checkStep('Approved customer demand created', $demandId > 0 && (float) ($demandLine['approved_qty'] ?? 0) === 6.0, array('demand_id' => $demandId, 'line' => $demandLine));
    expectFailure('Release above approved demand is rejected', function () use ($planning, $context, $demandId, $warehouseId, $demandLine, $runId) {
        $planning->createRelease($context, array(
            'demand_id' => $demandId, 'warehouse_id' => $warehouseId, 'remarks' => $runId . ' excessive release',
            'lines' => array(array('demand_line_id' => (int) $demandLine['id'], 'release_qty' => 7)),
        ));
    }, 'exceeds');
    $release = $planning->createRelease($context, array(
        'demand_id' => $demandId, 'warehouse_id' => $warehouseId, 'release_date' => date('Y-m-d'),
        'remarks' => $runId . ' valid release',
        'lines' => array(array('demand_line_id' => (int) $demandLine['id'], 'release_qty' => 6)),
    ));
    $releaseId = (int) $release['release_id'];
    $dispatchId = (int) $release['dispatch_id'];
    $line = q1($db, "SELECT * FROM inventory_outbound_dispatch_lines WHERE dispatch_id={$dispatchId} LIMIT 1");
    $state['customer_destination_id'] = (int) $destination['id'];
    $state['customer_demand_id'] = $demandId;
    $state['customer_release_id'] = $releaseId;
    $state['customer_dispatch_id'] = $dispatchId;
    $state['customer_dispatch_line_id'] = (int) $line['id'];
    expectFailure('Demand-created dispatch transport header cannot be updated through the official service', function () use ($outbound, $context, $dispatchId, $demandId, $warehouseId, $runId) {
        $outbound->saveDispatch($context, array(
            'id' => $dispatchId, 'branch_id' => 1, 'warehouse_id' => $warehouseId,
            'reference_type' => 'outbound_demand', 'reference_id' => $demandId,
            'vehicle_no' => 'DEMO-' . substr($runId, -6), 'courier_name' => 'Demo Courier',
            'recipient_name' => 'Demo Receiver', 'delivery_address' => 'Disposable clone only',
        ));
    }, 'controlled through a partial release');
    $db->query("UPDATE inventory_outbound_dispatches SET vehicle_no='DEMO-" . $db->real_escape_string(substr($runId, -6)) . "',courier_name='Demo Courier',tracking_reference='" . $db->real_escape_string($runId) . "',updated_at=NOW() WHERE id={$dispatchId} AND brand_id=1");
    checkStep('Diagnostic fixture supplied transport metadata after official-path rejection', $db->affected_rows === 1, array('dispatch_id' => $dispatchId, 'fixture_only' => true));
    $reserved = balance($db, (int) $item['id'], $warehouseId, $locationId);
    $linked = scalarValue($db, "SELECT COALESCE(SUM(allocated_qty-consumed_qty-released_qty),0) FROM inventory_outbound_reservation_allocations WHERE dispatch_id={$dispatchId}");
    checkStep('Hard reservation linked to release and dispatch', abs(($reserved['reserved'] - $before['reserved']) - 6) < 0.0001 && abs($linked - 6) < 0.0001, array('before' => $before, 'reserved' => $reserved, 'linked_open_qty' => $linked));
    expectFailure('Picking above dispatch allocation is rejected', function () use ($outbound, $context, $dispatchId, $line, $locationId) {
        $outbound->updateLineProgress($context, array('dispatch_id' => $dispatchId, 'mode' => 'pick', 'lines' => array(array('id' => (int) $line['id'], 'quantity' => 7, 'location_id' => $locationId))));
    }, 'cannot exceed');
    $outbound->updateLineProgress($context, array('dispatch_id' => $dispatchId, 'mode' => 'pick', 'lines' => array(array('id' => (int) $line['id'], 'quantity' => 6, 'location_id' => $locationId))));
    expectFailure('Packing above picked quantity is rejected', function () use ($outbound, $context, $dispatchId, $line, $locationId) {
        $outbound->updateLineProgress($context, array('dispatch_id' => $dispatchId, 'mode' => 'pack', 'lines' => array(array('id' => (int) $line['id'], 'quantity' => 7, 'location_id' => $locationId))));
    }, 'cannot exceed');
    $outbound->updateLineProgress($context, array('dispatch_id' => $dispatchId, 'mode' => 'pack', 'lines' => array(array('id' => (int) $line['id'], 'quantity' => 6, 'location_id' => $locationId))));
    $outbound->savePackage($context, array(
        'dispatch_id' => $dispatchId, 'package_no' => $runId . '-PKG-01', 'package_type' => 'box',
        'weight_kg' => 2.5, 'seal_no' => $runId . '-SEAL', 'notes' => $runId,
        'items' => array(array('dispatch_line_id' => (int) $line['id'], 'packed_qty' => 6)),
    ));
    $posted = $outbound->postStockOut($context, array('dispatch_id' => $dispatchId));
    $retry = $outbound->postStockOut($context, array('dispatch_id' => $dispatchId));
    $voucherCount = (int) scalarValue($db, "SELECT COUNT(*) FROM inventory_stock_vouchers WHERE reference_type='outbound_dispatch' AND reference_id={$dispatchId} AND voucher_type='stock_out' AND status='posted'");
    checkStep('Stock-out retry is idempotent', !empty($retry['already_posted']) && (int) $retry['voucher_id'] === (int) $posted['voucher_id'] && $voucherCount === 1, array('first' => $posted, 'retry' => $retry, 'voucher_count' => $voucherCount));
    $gate = $outbound->createGatePass($context, array('dispatch_id' => $dispatchId));
    $proof = $outbound->saveDeliveryProof($context, array('dispatch_id' => $dispatchId, 'proof_type' => 'remarks', 'receiver_name' => 'Demo Receiver', 'remarks' => $runId . ' POD'));
    $after = balance($db, (int) $item['id'], $warehouseId, $locationId);
    checkStep('Stock and reservation reduced exactly once', abs(($before['on_hand'] - $after['on_hand']) - 6) < 0.0001 && abs($after['reserved'] - $before['reserved']) < 0.0001, array('before' => $before, 'after' => $after));
    $status = q1($db, "SELECT d.demand_status,r.release_status,o.dispatch_status,o.workflow_stage FROM inventory_outbound_demands d JOIN inventory_outbound_releases r ON r.demand_id=d.id JOIN inventory_outbound_dispatches o ON o.id=r.dispatch_id WHERE d.id={$demandId} AND r.id={$releaseId}");
    checkStep('Demand, release and dispatch completed coherently', ($status['demand_status'] ?? '') === 'completed' && ($status['release_status'] ?? '') === 'completed' && ($status['dispatch_status'] ?? '') === 'delivered' && ($status['workflow_stage'] ?? '') === 'delivered', $status);
    return array('destination_id' => (int) $destination['id'], 'demand_id' => $demandId, 'release_id' => $releaseId, 'dispatch_id' => $dispatchId, 'stock_out_voucher_id' => (int) $posted['voucher_id'], 'gate_pass_id' => (int) $gate['id'], 'proof_id' => (int) $proof['id'], 'stock_before' => $before, 'stock_after' => $after);
});

runScenario('Outbound: accepted and damaged customer return with idempotent repost', function () use ($db, $outbound, $context, $runId, &$state) {
    $dispatchId = (int) $state['customer_dispatch_id'];
    $lineId = (int) $state['customer_dispatch_line_id'];
    $warehouseId = (int) $state['warehouse_id'];
    $locationId = (int) $state['target_location_id'];
    $itemId = (int) $state['untracked_item']['id'];
    $before = balance($db, $itemId, $warehouseId, $locationId);
    $remarks = $runId . ' customer return';
    $created = $outbound->createReturn($context, array(
        'dispatch_id' => $dispatchId, 'warehouse_id' => $warehouseId, 'return_reason' => 'delivery_return',
        'remarks' => $remarks,
        'lines' => array(array('dispatch_line_id' => $lineId, 'return_qty' => 2, 'accepted_qty' => 1, 'damaged_qty' => 1, 'location_id' => $locationId, 'notes' => $runId)),
    ));
    $retryCreate = $outbound->createReturn($context, array(
        'dispatch_id' => $dispatchId, 'warehouse_id' => $warehouseId, 'return_reason' => 'delivery_return',
        'remarks' => $remarks,
        'lines' => array(array('dispatch_line_id' => $lineId, 'return_qty' => 2, 'accepted_qty' => 1, 'damaged_qty' => 1, 'location_id' => $locationId)),
    ));
    $returnId = (int) $created['return_id'];
    checkStep('Duplicate return request resolves to the existing return', !empty($retryCreate['already_exists']) && (int) $retryCreate['return_id'] === $returnId, array('first' => $created, 'retry' => $retryCreate));
    $received = $outbound->receiveReturn($context, array('return_id' => $returnId));
    $voucherCount1 = (int) scalarValue($db, "SELECT COUNT(*) FROM inventory_stock_vouchers WHERE reference_type IN ('outbound_return','outbound_return_quarantine') AND reference_id={$returnId} AND status='posted'");
    $receivedRetry = $outbound->receiveReturn($context, array('return_id' => $returnId));
    $voucherCount2 = (int) scalarValue($db, "SELECT COUNT(*) FROM inventory_stock_vouchers WHERE reference_type IN ('outbound_return','outbound_return_quarantine') AND reference_id={$returnId} AND status='posted'");
    checkStep('Return receipt retry does not post stock twice', (int) ($received['posted_count'] ?? 0) === 2 && (int) ($receivedRetry['posted_count'] ?? -1) === 0 && $voucherCount1 === 2 && $voucherCount2 === 2, array('first' => $received, 'retry' => $receivedRetry, 'voucher_counts' => array($voucherCount1, $voucherCount2)));
    $after = balance($db, $itemId, $warehouseId, $locationId);
    $quarantineQty = scalarValue($db, "SELECT COALESCE(SUM(vi.quantity),0) FROM inventory_stock_vouchers v JOIN inventory_stock_voucher_items vi ON vi.voucher_id=v.id WHERE v.reference_type='outbound_return_quarantine' AND v.reference_id={$returnId} AND v.status='posted'");
    checkStep('Accepted return restored one pickable unit and damaged return stayed quarantined', abs(($after['on_hand'] - $before['on_hand']) - 1) < 0.0001 && abs($quarantineQty - 1) < 0.0001, array('before' => $before, 'after' => $after, 'quarantine_qty' => $quarantineQty));
    return array('return_id' => $returnId, 'posted_vouchers' => $voucherCount2, 'stock_before' => $before, 'stock_after' => $after, 'quarantine_qty' => $quarantineQty);
});

runScenario('Outbound return: generated quarantine location governance', function () use ($db) {
    $rows = qall($db, "SELECT id,location_code,location_name,location_type,is_quarantine,is_qc_hold,is_stock_holding,is_putaway_enabled,status
        FROM inventory_warehouse_locations
        WHERE brand_id=1 AND location_code LIKE 'QUARANTINE-OUTBOUND-RET%'
        ORDER BY id DESC");
    checkStep('Generated return quarantine location carries the quarantine role flag', !empty($rows) && count(array_filter($rows, function ($row) { return (int) ($row['is_quarantine'] ?? 0) !== 1; })) === 0, $rows);
    return array('locations' => $rows);
});

runScenario('Outbound: batch-controlled material issue', function () use ($db, $planning, $outbound, $context, $runId, &$state) {
    $item = $state['batch_item'];
    $batchId = (int) $state['batch_id'];
    $warehouseId = (int) $state['warehouse_id'];
    $locationId = (int) ($state['batch_location_id'] ?? $state['target_location_id']);
    $before = balance($db, (int) $item['id'], $warehouseId, $locationId, $batchId);
    $demand = $planning->saveDemand($context, array(
        'purpose_key' => 'manual_exception', 'source_module' => 'inventory',
        'source_reference_type' => 'inventory_test_fixture', 'source_reference_no' => $runId . '-BATCH-ISSUE',
        'destination_name' => 'Demo Inventory Test Bench', 'destination_code' => 'DEMO-BENCH',
        'requester_name' => 'Inventory Audit', 'release_mode' => 'on_demand', 'reservation_mode' => 'hard',
        'schedule_frequency' => 'none', 'priority' => 'normal', 'approve_now' => 1,
        'notes' => $runId, 'lines' => array(array('item_id' => (int) $item['id'], 'approved_qty' => 1)),
    ));
    $demandId = (int) ($demand['demand']['id'] ?? ($demand['id'] ?? 0));
    if ($demandId <= 0) {
        $demandId = (int) (q1($db, "SELECT id FROM inventory_outbound_demands WHERE source_reference_no='" . $db->real_escape_string($runId . '-BATCH-ISSUE') . "' ORDER BY id DESC LIMIT 1")['id'] ?? 0);
    }
    $demandLine = q1($db, "SELECT id FROM inventory_outbound_demand_lines WHERE demand_id={$demandId} LIMIT 1");
    $release = $planning->createRelease($context, array('demand_id' => $demandId, 'warehouse_id' => $warehouseId, 'lines' => array(array('demand_line_id' => (int) $demandLine['id'], 'release_qty' => 1)), 'remarks' => $runId));
    $dispatchId = (int) $release['dispatch_id'];
    $line = q1($db, "SELECT * FROM inventory_outbound_dispatch_lines WHERE dispatch_id={$dispatchId} LIMIT 1");
    $outbound->updateLineProgress($context, array('dispatch_id' => $dispatchId, 'mode' => 'pick', 'lines' => array(array('id' => (int) $line['id'], 'quantity' => 1, 'location_id' => $locationId))));
    expectFailure('Batch-controlled stock-out without batch selection is rejected', function () use ($outbound, $context, $dispatchId) {
        $outbound->postStockOut($context, array('dispatch_id' => $dispatchId));
    }, 'batch');
    $outbound->updateLineProgress($context, array('dispatch_id' => $dispatchId, 'mode' => 'pick', 'lines' => array(array('id' => (int) $line['id'], 'quantity' => 1, 'location_id' => $locationId, 'batch_id' => $batchId))));
    $posted = $outbound->postStockOut($context, array('dispatch_id' => $dispatchId));
    $proof = $outbound->saveDeliveryProof($context, array('dispatch_id' => $dispatchId, 'proof_type' => 'remarks', 'receiver_name' => 'Demo Test Bench', 'remarks' => $runId . ' material issue acknowledgement'));
    $after = balance($db, (int) $item['id'], $warehouseId, $locationId, $batchId);
    checkStep('Selected batch decreased by exactly one unit', abs(($before['on_hand'] - $after['on_hand']) - 1) < 0.0001, array('before' => $before, 'after' => $after, 'voucher_id' => $posted['voucher_id'] ?? 0));
    $voucherBatch = (int) (q1($db, "SELECT vi.batch_id FROM inventory_stock_vouchers v JOIN inventory_stock_voucher_items vi ON vi.voucher_id=v.id WHERE v.id=" . (int) ($posted['voucher_id'] ?? 0) . " LIMIT 1")['batch_id'] ?? 0);
    checkStep('Stock-out voucher retained batch traceability', $voucherBatch === $batchId, array('expected_batch_id' => $batchId, 'voucher_batch_id' => $voucherBatch));
    return array('demand_id' => $demandId, 'release_id' => (int) $release['release_id'], 'dispatch_id' => $dispatchId, 'batch_id' => $batchId, 'voucher_id' => (int) ($posted['voucher_id'] ?? 0), 'proof_id' => (int) ($proof['id'] ?? 0));
});

runScenario('Outbound: serial-controlled customer shipment', function () use ($db, $planning, $outbound, $context, $runId, &$state) {
    $serialStock = $state['outbound_serial_stock'];
    $serialId = (int) $serialStock['serial_id'];
    $warehouseId = (int) $serialStock['warehouse_id'];
    $locationId = (int) $serialStock['location_id'];
    $item = q1($db, "SELECT * FROM inventory_items WHERE id=" . (int) $serialStock['item_id'] . " AND brand_id=1 LIMIT 1");
    $destinationId = (int) $state['customer_destination_id'];
    $before = balance($db, (int) $item['id'], $warehouseId, $locationId, 0, $serialId);
    $demand = $planning->saveDemand($context, array(
        'purpose_key' => 'customer_shipment', 'source_module' => 'inventory',
        'source_reference_type' => 'inventory_test_fixture', 'source_reference_no' => $runId . '-SERIAL-SHIPMENT',
        'destination_id' => $destinationId, 'requester_name' => 'Inventory Audit',
        'release_mode' => 'on_demand', 'reservation_mode' => 'hard', 'schedule_frequency' => 'none',
        'priority' => 'normal', 'approve_now' => 1, 'notes' => $runId,
        'lines' => array(array('item_id' => (int) $item['id'], 'approved_qty' => 1)),
    ));
    $demandId = (int) ($demand['demand']['id'] ?? ($demand['id'] ?? 0));
    if ($demandId <= 0) {
        $demandId = (int) (q1($db, "SELECT id FROM inventory_outbound_demands WHERE source_reference_no='" . $db->real_escape_string($runId . '-SERIAL-SHIPMENT') . "' ORDER BY id DESC LIMIT 1")['id'] ?? 0);
    }
    $demandLine = q1($db, "SELECT id FROM inventory_outbound_demand_lines WHERE demand_id={$demandId} LIMIT 1");
    $release = $planning->createRelease($context, array('demand_id' => $demandId, 'warehouse_id' => $warehouseId, 'lines' => array(array('demand_line_id' => (int) $demandLine['id'], 'release_qty' => 1)), 'remarks' => $runId));
    $dispatchId = (int) $release['dispatch_id'];
    $line = q1($db, "SELECT * FROM inventory_outbound_dispatch_lines WHERE dispatch_id={$dispatchId} LIMIT 1");
    $outbound->updateLineProgress($context, array('dispatch_id' => $dispatchId, 'mode' => 'pick', 'lines' => array(array('id' => (int) $line['id'], 'quantity' => 1, 'location_id' => $locationId))));
    $outbound->updateLineProgress($context, array('dispatch_id' => $dispatchId, 'mode' => 'pack', 'lines' => array(array('id' => (int) $line['id'], 'quantity' => 1, 'location_id' => $locationId))));
    $outbound->savePackage($context, array('dispatch_id' => $dispatchId, 'package_no' => $runId . '-SER-PKG', 'package_type' => 'box', 'items' => array(array('dispatch_line_id' => (int) $line['id'], 'packed_qty' => 1)), 'notes' => $runId));
    expectFailure('Serial-controlled stock-out without serial selection is rejected', function () use ($outbound, $context, $dispatchId) {
        $outbound->postStockOut($context, array('dispatch_id' => $dispatchId));
    }, 'serial');
    $outbound->updateLineProgress($context, array('dispatch_id' => $dispatchId, 'mode' => 'pick', 'lines' => array(array('id' => (int) $line['id'], 'quantity' => 1, 'location_id' => $locationId, 'serial_id' => $serialId))));
    $outbound->updateLineProgress($context, array('dispatch_id' => $dispatchId, 'mode' => 'pack', 'lines' => array(array('id' => (int) $line['id'], 'quantity' => 1, 'location_id' => $locationId, 'serial_id' => $serialId))));
    $posted = $outbound->postStockOut($context, array('dispatch_id' => $dispatchId));
    $db->query("UPDATE inventory_outbound_dispatches SET vehicle_no='DEMO-" . $db->real_escape_string(substr($runId, -6)) . "',courier_name='Demo Courier',tracking_reference='" . $db->real_escape_string($runId . '-SERIAL') . "',updated_at=NOW() WHERE id={$dispatchId} AND brand_id=1");
    $outbound->createGatePass($context, array('dispatch_id' => $dispatchId));
    $outbound->saveDeliveryProof($context, array('dispatch_id' => $dispatchId, 'proof_type' => 'remarks', 'receiver_name' => 'Demo Receiver', 'remarks' => $runId . ' serial POD'));
    $after = balance($db, (int) $item['id'], $warehouseId, $locationId, 0, $serialId);
    $voucherSerial = (int) (q1($db, "SELECT vi.serial_id FROM inventory_stock_vouchers v JOIN inventory_stock_voucher_items vi ON vi.voucher_id=v.id WHERE v.id=" . (int) ($posted['voucher_id'] ?? 0) . " LIMIT 1")['serial_id'] ?? 0);
    $serial = q1($db, "SELECT current_status,warehouse_id,location_id FROM inventory_serial_numbers WHERE id={$serialId}");
    checkStep('Serial stock issued exactly once with traceability', abs($before['on_hand'] - 1) < 0.0001 && abs($after['on_hand']) < 0.0001 && $voucherSerial === $serialId, array('before' => $before, 'after' => $after, 'voucher_serial_id' => $voucherSerial, 'serial' => $serial));
    return array('demand_id' => $demandId, 'release_id' => (int) $release['release_id'], 'dispatch_id' => $dispatchId, 'serial_id' => $serialId, 'voucher_id' => (int) ($posted['voucher_id'] ?? 0), 'serial_state' => $serial);
});

runScenario('Database reconciliation after all demo workflows', function () use ($db, $runId) {
    $negative = (int) scalarValue($db, "SELECT COUNT(*) FROM inventory_stock_balances WHERE status='active' AND (quantity_on_hand < -0.0001 OR reserved_quantity < -0.0001 OR available_quantity < -0.0001)");
    checkStep('No negative active stock fields', $negative === 0, $negative);
    $formula = (int) scalarValue($db, "SELECT COUNT(*) FROM inventory_stock_balances sb LEFT JOIN inventory_warehouse_locations l ON l.id=sb.location_id AND l.brand_id=sb.brand_id WHERE sb.status='active' AND COALESCE(l.is_quarantine,0)=0 AND COALESCE(l.is_qc_hold,0)=0 AND COALESCE(l.location_type,'') NOT IN ('quarantine','qc_hold') AND COALESCE(l.location_code,'') NOT LIKE 'QUARANTINE%' AND ABS(sb.available_quantity-(sb.quantity_on_hand-sb.reserved_quantity))>0.0001");
    checkStep('Available quantity formula remains valid outside controlled hold locations', $formula === 0, $formula);
    $reservationViolation = (int) scalarValue($db, "SELECT COUNT(*) FROM inventory_reservation_items WHERE consumed_qty+released_qty>reserved_qty+0.0001");
    checkStep('No reservation item is over-consumed or over-released', $reservationViolation === 0, $reservationViolation);
    $allocationViolation = (int) scalarValue($db, "SELECT COUNT(*) FROM inventory_outbound_reservation_allocations WHERE consumed_qty+released_qty>allocated_qty+0.0001");
    checkStep('No outbound allocation is over-consumed or over-released', $allocationViolation === 0, $allocationViolation);
    $putawayMismatch = (int) scalarValue($db, "SELECT COUNT(*) FROM inventory_putaway_allocations a JOIN inventory_inbound_deliveries d ON d.id=a.inbound_delivery_id WHERE d.remarks LIKE '%" . $db->real_escape_string($runId) . "%' AND (a.confirmed_quantity>a.planned_quantity+0.0001 OR (a.status='completed' AND (a.stock_voucher_id IS NULL OR a.stock_ledger_id IS NULL)))");
    checkStep('Test putaway allocations have no quantity/posting mismatch', $putawayMismatch === 0, $putawayMismatch);
    $duplicateOutboundVouchers = (int) scalarValue($db, "SELECT COUNT(*) FROM (SELECT reference_id,COUNT(*) c FROM inventory_stock_vouchers WHERE reference_type='outbound_dispatch' AND status='posted' GROUP BY reference_id HAVING COUNT(*)>1) x");
    checkStep('No dispatch has duplicate posted stock-out vouchers', $duplicateOutboundVouchers === 0, $duplicateOutboundVouchers);
    return array(
        'negative_balance_rows' => $negative,
        'available_formula_mismatch_rows' => $formula,
        'reservation_violation_rows' => $reservationViolation,
        'outbound_allocation_violation_rows' => $allocationViolation,
        'test_putaway_mismatch_rows' => $putawayMismatch,
        'duplicate_outbound_voucher_dispatches' => $duplicateOutboundVouchers,
    );
});

$results['post_test_counts'] = snapshotCounts($db);
$passedScenarios = 0;
$failedScenarios = 0;
$passedChecks = 0;
$failedChecks = 0;
foreach ($results['scenarios'] as $scenario) {
    if (($scenario['status'] ?? '') === 'PASS') {
        $passedScenarios++;
    } else {
        $failedScenarios++;
    }
    foreach (($scenario['checks'] ?? array()) as $check) {
        if (($check['status'] ?? '') === 'PASS') {
            $passedChecks++;
        } else {
            $failedChecks++;
        }
    }
}
$results['finished_at'] = date('c');
$results['summary'] = array(
    'overall' => $failedScenarios === 0 && $failedChecks === 0 ? 'PASS' : 'FAIL',
    'scenarios_passed' => $passedScenarios,
    'scenarios_failed' => $failedScenarios,
    'checks_passed' => $passedChecks,
    'checks_failed' => $failedChecks,
);

$json = json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
if ($outputPath !== '') {
    file_put_contents($outputPath, $json . PHP_EOL);
}
echo PHP_EOL . $json . PHP_EOL;
exit($results['summary']['overall'] === 'PASS' ? 0 : 1);
