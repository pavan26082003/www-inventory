<?php

/**
 * Procurement -> Inventory item master -> receiving -> putaway UAT.
 *
 * This harness is intentionally destructive inside two disposable cloned
 * databases. It refuses to run unless both configured database names have the
 * expected test prefixes. No live Procurement or Inventory row is modified.
 *
 * PHP 7.4 compatible.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');
set_time_limit(0);

define('ENVIRONMENT', 'development');
$_SERVER['CI_ENVIRONMENT'] = 'development';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SERVER_NAME'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REQUEST_METHOD'] = 'CLI';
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
use Config\Procurement_Native_Database;

$inventoryDatabase = (string) (getenv('INVENTORY_DB_DATABASE') ?: '');
$procurementDatabase = (string) (getenv('PROCUREMENT_DB_DATABASE') ?: '');
$inventoryPrefix = 'inventory_procurement_putaway_test_';
$procurementPrefix = 'procurement_inventory_putaway_test_';

if (strpos($inventoryDatabase, $inventoryPrefix) !== 0
    || strpos($procurementDatabase, $procurementPrefix) !== 0) {
    fwrite(STDERR, "Refusing to run: disposable Inventory and Procurement database names are required.\n");
    exit(2);
}

// Disable live integration consumers. All Procurement reads still target the
// disposable clone selected above.
putenv('ERP_INTEGRATION_CONSUMERS=0');

$results = array();
$evidence = array();

function pimu_result(array &$results, string $case, bool $passed, string $detail, array $data = array()): void
{
    $results[] = array(
        'case' => $case,
        'status' => $passed ? 'PASS' : 'FAIL',
        'detail' => $detail,
        'evidence' => $data,
    );
    echo '[' . ($passed ? 'PASS' : 'FAIL') . '] ' . $case . ': ' . $detail . PHP_EOL;
}

function pimu_gap(array &$results, string $case, string $detail, array $data = array()): void
{
    $results[] = array(
        'case' => $case,
        'status' => 'KNOWN_GAP',
        'detail' => $detail,
        'evidence' => $data,
    );
    echo '[KNOWN_GAP] ' . $case . ': ' . $detail . PHP_EOL;
}

function pimu_require(array &$results, string $case, bool $condition, string $pass, string $fail, array $data = array()): void
{
    pimu_result($results, $case, $condition, $condition ? $pass : $fail, $data);
    if (!$condition) {
        throw new RuntimeException($case . ': ' . $fail);
    }
}

function pimu_scalar(mysqli $db, string $sql): float
{
    $result = $db->query($sql);
    if (!$result) {
        throw new RuntimeException($db->error);
    }
    $row = $result->fetch_row();
    return (float) ($row[0] ?? 0);
}

function pimu_row(mysqli $db, string $sql): array
{
    $result = $db->query($sql);
    if (!$result) {
        throw new RuntimeException($db->error);
    }
    $row = $result->fetch_assoc();
    return is_array($row) ? $row : array();
}

function pimu_expect_exception(array &$results, string $case, callable $callable, string $messageFragment): void
{
    try {
        $callable();
        pimu_result($results, $case, false, 'Expected validation rejection was not raised.');
        throw new RuntimeException($case . ': expected rejection was not raised.');
    } catch (Throwable $error) {
        if (strpos($error->getMessage(), $case . ':') === 0) {
            throw $error;
        }
        $matched = stripos($error->getMessage(), $messageFragment) !== false;
        pimu_result($results, $case, $matched, $error->getMessage());
        if (!$matched) {
            throw $error;
        }
    }
}

try {
    $inventoryDb = Inventory_Database::connect();
    $procurementDb = Procurement_Native_Database::connect();
    $actualInventory = (string) (pimu_row($inventoryDb, 'SELECT DATABASE() AS db')['db'] ?? '');
    $actualProcurement = (string) (pimu_row($procurementDb, 'SELECT DATABASE() AS db')['db'] ?? '');
    pimu_require(
        $results,
        'Disposable database isolation',
        $actualInventory === $inventoryDatabase && $actualProcurement === $procurementDatabase,
        'Both model connections point to the disposable clones.',
        'A model connection does not point to the requested clone.',
        array('inventory' => $actualInventory, 'procurement' => $actualProcurement)
    );

    $logistics = new InventoryLogisticsModel($inventoryDb);
    $putaway = new InventoryWarehousePutawayModel($inventoryDb);
    $context = array('brand_id' => 1, 'branch_id' => 1, 'user_id' => 177);
    $tag = 'PI-UAT-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
    $sqlTag = $inventoryDb->real_escape_string($tag);

    // This clone is a point-in-time copy of live data. First prove the current
    // integration gap: existing PO lines do not resolve to Item Master.
    $mappedExisting = pimu_scalar(
        $procurementDb,
        "SELECT COUNT(*)
         FROM proc_pm_purchase_orders po
         JOIN proc_pm_purchase_order_items poi ON poi.po_id = po.id
         WHERE po.po_no NOT LIKE 'PI-UAT-%'
           AND EXISTS (
             SELECT 1
             FROM `{$inventoryDatabase}`.inventory_items i
             WHERE i.brand_id = po.brand_id
               AND (
                    (COALESCE(poi.item_code, '') <> '' AND (
                        i.item_code COLLATE utf8mb4_unicode_ci = poi.item_code COLLATE utf8mb4_unicode_ci
                        OR i.sku COLLATE utf8mb4_unicode_ci = poi.item_code COLLATE utf8mb4_unicode_ci
                    ))
                    OR (COALESCE(poi.item_name, '') <> ''
                        AND i.item_name COLLATE utf8mb4_unicode_ci = poi.item_name COLLATE utf8mb4_unicode_ci)
               )
         )"
    );
    if ($mappedExisting > 0) {
        pimu_result(
            $results,
            'Existing Procurement snapshot mapping audit',
            true,
            (int) $mappedExisting . ' existing PO line(s) resolve to Item Master.',
            array('mapped_existing_po_lines' => (int) $mappedExisting)
        );
    } else {
        pimu_gap(
            $results,
            'Existing Procurement snapshot mapping audit',
            'No existing PO line resolves to Item Master; the live-data workflow is currently blocked at mapping.',
            array('mapped_existing_po_lines' => 0)
        );
    }

    $wantedCodes = array('PKG-BAG-ESD-001', 'PKG-CTN-CORR-001', 'CMP-PSU-12V2A-001');
    $items = array();
    $quotedCodes = array();
    foreach ($wantedCodes as $code) {
        $quotedCodes[] = "'" . $inventoryDb->real_escape_string($code) . "'";
    }
    $itemResult = $inventoryDb->query(
        "SELECT id, item_code, item_name, unit_id, item_type, is_stockable,
                batch_tracking_enabled, serial_tracking_enabled, status
         FROM inventory_items
         WHERE brand_id = 1 AND item_code IN (" . implode(',', $quotedCodes) . ")"
    );
    if (!$itemResult) {
        throw new RuntimeException($inventoryDb->error);
    }
    while ($item = $itemResult->fetch_assoc()) {
        $items[(string) $item['item_code']] = $item;
    }
    $usable = count($items) === 3;
    foreach ($wantedCodes as $code) {
        $item = $items[$code] ?? array();
        $usable = $usable
            && (int) ($item['is_stockable'] ?? 0) === 1
            && (int) ($item['batch_tracking_enabled'] ?? 0) === 0
            && (int) ($item['serial_tracking_enabled'] ?? 0) === 0
            && (string) ($item['status'] ?? '') === 'active';
    }
    pimu_require(
        $results,
        'Item Master eligibility',
        $usable,
        'Three active, stockable, untracked Item Masters selected.',
        'The three required Item Masters are not eligible for authoritative receipt.',
        array('item_codes' => $wantedCodes)
    );

    $warehouse = pimu_row(
        $inventoryDb,
        "SELECT id, warehouse_code, warehouse_name
         FROM inventory_warehouses
         WHERE brand_id = 1 AND branch_id = 1 AND status = 'active'
         ORDER BY CASE WHEN warehouse_code = 'MAIN-WH' THEN 0 ELSE 1 END, id
         LIMIT 1"
    );
    pimu_require(
        $results,
        'Warehouse assignment prerequisite',
        (int) ($warehouse['id'] ?? 0) > 0,
        'An active branch-1 warehouse is available.',
        'No active branch-1 warehouse is available.',
        $warehouse
    );
    $warehouseId = (int) $warehouse['id'];

    $receivingId = (int) $putaway->saveLocation($context, array(
        'warehouse_id' => $warehouseId,
        'location_type' => 'receiving_staging',
        'location_code' => $tag . '-RCV',
        'location_name' => $tag . ' Receiving Staging',
        'is_receiving_staging' => 1,
        'status' => 'active',
    ))['id'];
    $zoneId = (int) $putaway->saveLocation($context, array(
        'warehouse_id' => $warehouseId,
        'location_type' => 'zone',
        'location_code' => $tag . '-ZONE',
        'location_name' => $tag . ' Storage Zone',
        'is_stock_holding' => 0,
        'status' => 'active',
    ))['id'];
    $rackId = (int) $putaway->saveLocation($context, array(
        'warehouse_id' => $warehouseId,
        'parent_id' => $zoneId,
        'location_type' => 'rack',
        'location_code' => $tag . '-RACK',
        'location_name' => $tag . ' Rack',
        'status' => 'active',
    ))['id'];
    $binOneId = (int) $putaway->saveLocation($context, array(
        'warehouse_id' => $warehouseId,
        'parent_id' => $rackId,
        'location_type' => 'bin',
        'location_code' => $tag . '-BIN-01',
        'location_name' => $tag . ' Bin 01',
        'capacity_quantity' => 100,
        'status' => 'active',
    ))['id'];
    $binTwoId = (int) $putaway->saveLocation($context, array(
        'warehouse_id' => $warehouseId,
        'parent_id' => $rackId,
        'location_type' => 'bin',
        'location_code' => $tag . '-BIN-02',
        'location_name' => $tag . ' Bin 02',
        'capacity_quantity' => 100,
        'status' => 'active',
    ))['id'];
    $palletId = (int) $putaway->saveLocation($context, array(
        'warehouse_id' => $warehouseId,
        'parent_id' => $zoneId,
        'location_type' => 'pallet_position',
        'location_code' => $tag . '-PALLET-01',
        'location_name' => $tag . ' Pallet Position 01',
        'capacity_quantity' => 100,
        'status' => 'active',
    ))['id'];
    $floorId = (int) $putaway->saveLocation($context, array(
        'warehouse_id' => $warehouseId,
        'location_type' => 'floor_position',
        'location_code' => $tag . '-FLOOR-01',
        'location_name' => $tag . ' Floor Position 01',
        'capacity_quantity' => 100,
        'status' => 'active',
    ))['id'];

    $bagId = (int) $items['PKG-BAG-ESD-001']['id'];
    $cartonId = (int) $items['PKG-CTN-CORR-001']['id'];
    $powerId = (int) $items['CMP-PSU-12V2A-001']['id'];
    $putaway->saveStorageProfile($context, array(
        'item_id' => $bagId,
        'storage_mode' => 'restricted',
        'preferred_location_type' => 'bin',
        'allowed_location_types' => array('bin'),
    ));
    $putaway->saveStorageProfile($context, array(
        'item_id' => $cartonId,
        'storage_mode' => 'pallet',
        'preferred_location_type' => 'pallet_position',
        'allowed_location_types' => array('pallet_position'),
        'requires_pallet' => 1,
    ));
    $putaway->saveStorageProfile($context, array(
        'item_id' => $powerId,
        'storage_mode' => 'floor',
        'preferred_location_type' => 'floor_position',
        'allowed_location_types' => array('floor_position'),
        'requires_floor_space' => 1,
        'stackable' => 0,
    ));
    pimu_result(
        $results,
        'Item-specific storage profiles',
        true,
        'Bag -> bin, carton -> pallet position, power supply -> floor position.',
        array('bin_locations' => array($binOneId, $binTwoId), 'pallet_location' => $palletId, 'floor_location' => $floorId)
    );

    pimu_expect_exception(
        $results,
        'Wrong storage type is rejected',
        function () use ($putaway, $context, $bagId, $warehouseId, $palletId): void {
            $putaway->assertSuitableDestination($context, $bagId, $warehouseId, $palletId, 1);
        },
        'not allowed'
    );

    $vendor = pimu_row(
        $procurementDb,
        'SELECT vendor_id FROM proc_pm_purchase_orders WHERE brand_id = 1 AND vendor_id > 0 ORDER BY id DESC LIMIT 1'
    );
    $vendorId = (int) ($vendor['vendor_id'] ?? 1);
    $uniqueBase = 900000000 + random_int(10000, 99999);
    $poNo = $tag . '-PO';
    $stmt = $procurementDb->prepare(
        "INSERT INTO proc_pm_purchase_orders
         (brand_id, branch_id, sourcing_request_id, finance_handoff_id, quotation_id, vendor_id,
          po_no, po_date, expected_delivery_date, subtotal_amount, tax_amount, total_amount,
          payment_terms, po_status, vendor_accept_status, vendor_send_status, inventory_send_status,
          operational_status, inventory_receipt_status, inventory_sync_status, finance_sync_status,
          erp_inventory_request_id, created_by_user_id, created_at)
         VALUES (1, 1, ?, ?, ?, ?, ?, CURDATE(), CURDATE(), 1455.00, 0.00, 1455.00,
                 'UAT clone only', 'vendor_accepted', 'accepted', 'sent', 'sent',
                 'in_progress', 'not_started', 'pending', 'not_required', NULL, 177, NOW())"
    );
    if (!$stmt) {
        throw new RuntimeException($procurementDb->error);
    }
    $sourcingId = $uniqueBase;
    $financeId = $uniqueBase + 1;
    $quotationId = $uniqueBase + 2;
    $stmt->bind_param('iiiis', $sourcingId, $financeId, $quotationId, $vendorId, $poNo);
    if (!$stmt->execute()) {
        throw new RuntimeException($stmt->error);
    }
    $poId = (int) $stmt->insert_id;
    $stmt->close();

    $poLines = array(
        array('code' => 'PKG-BAG-ESD-001', 'qty' => 30.0, 'unit_cost' => 8.50),
        array('code' => 'PKG-CTN-CORR-001', 'qty' => 12.0, 'unit_cost' => 40.00),
        array('code' => 'CMP-PSU-12V2A-001', 'qty' => 6.0, 'unit_cost' => 120.00),
    );
    $lineStmt = $procurementDb->prepare(
        'INSERT INTO proc_pm_purchase_order_items
         (po_id, line_no, item_code, item_name, uom, ordered_qty, unit_price, line_total, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())'
    );
    if (!$lineStmt) {
        throw new RuntimeException($procurementDb->error);
    }
    foreach ($poLines as $index => $line) {
        $lineNo = $index + 1;
        $code = $line['code'];
        $name = (string) $items[$code]['item_name'];
        $uom = 'EA';
        $qty = (float) $line['qty'];
        $cost = (float) $line['unit_cost'];
        $total = $qty * $cost;
        $lineStmt->bind_param('iisssddd', $poId, $lineNo, $code, $name, $uom, $qty, $cost, $total);
        if (!$lineStmt->execute()) {
            throw new RuntimeException($lineStmt->error);
        }
    }
    $lineStmt->close();
    pimu_result(
        $results,
        'Procurement PO fixture',
        true,
        'A three-line PO was created only in the Procurement clone.',
        array('po_id' => $poId, 'po_no' => $poNo, 'line_count' => 3)
    );

    $inbound = $logistics->createExpectedInboundFromPurchaseOrder(array(
        'brand_id' => 1,
        'branch_id' => 1,
        'po_id' => $poId,
        'vendor_id' => $vendorId,
        'expected_delivery_date' => date('Y-m-d'),
        'warehouse_id' => $warehouseId,
        'receiving_location_id' => $receivingId,
        'source_delivery_key' => $tag,
    ));
    $inboundId = (int) ($inbound['id'] ?? 0);
    $expected = (new App\Models\Inventory\InventoryInboundWorkflowModel($inventoryDb))
        ->listExpectedLines(1, $inboundId);
    $mappedCount = 0;
    foreach ($expected as $expectedLine) {
        if ((int) ($expectedLine['item_id'] ?? 0) > 0) {
            $mappedCount++;
        }
    }
    pimu_require(
        $results,
        'PO import and Item Master mapping',
        $inboundId > 0 && count($expected) === 3 && $mappedCount === 3,
        'All three Procurement lines became authoritative expected lines and mapped to Item Master.',
        'The PO did not create three mapped expected lines.',
        array('inbound_id' => $inboundId, 'delivery_no' => $inbound['delivery_no'] ?? '', 'expected_lines' => count($expected), 'mapped_lines' => $mappedCount)
    );

    $gatePass = $logistics->createInboundGatePass($context, array('delivery_id' => $inboundId));
    $statusAfterGate = (string) (pimu_row(
        $inventoryDb,
        'SELECT inbound_status FROM inventory_inbound_deliveries WHERE id = ' . $inboundId
    )['inbound_status'] ?? '');
    pimu_require(
        $results,
        'Gate-in control',
        $statusAfterGate === 'arrived',
        'Gate pass created and inbound moved to arrived.',
        'Inbound did not move to arrived.',
        array('gate_pass_id' => (int) ($gatePass['id'] ?? 0), 'gate_pass_no' => $gatePass['gate_pass_no'] ?? '')
    );

    $receiptLines = array();
    foreach ($expected as $expectedLine) {
        $receiptLines[] = array(
            'expected_line_id' => (int) $expectedLine['id'],
            'received_qty' => (float) $expectedLine['expected_quantity'],
            'accepted_qty' => (float) $expectedLine['expected_quantity'],
            'damaged_qty' => 0,
            'rejected_qty' => 0,
            'notes' => $tag . ' accepted against PO and Item Master',
        );
    }
    $receiptPayload = array(
        'delivery_id' => $inboundId,
        'idempotency_key' => $tag . '-RECEIPT-1',
        'receipt_reference' => $tag . '-GRN',
        'lines' => $receiptLines,
    );
    $receipt = $logistics->saveInboundReceivingLines($context, $receiptPayload);
    $receiptRetry = $logistics->saveInboundReceivingLines($context, $receiptPayload);
    $receivedTotal = pimu_scalar(
        $inventoryDb,
        'SELECT COALESCE(SUM(received_qty),0) FROM inventory_inbound_receiving_lines WHERE inbound_delivery_id = ' . $inboundId
    );
    pimu_require(
        $results,
        'Authoritative receipt wave',
        (int) ($receipt['saved_lines'] ?? 0) === 3 && abs($receivedTotal - 48.0) < 0.0001,
        '48 units across three expected lines were accepted.',
        'Receipt line count or total is incorrect.',
        array('receipt_event_id' => (int) ($receipt['receipt_event_id'] ?? 0), 'wave_no' => (int) ($receipt['receipt_wave_no'] ?? 0), 'received_total' => $receivedTotal)
    );
    pimu_require(
        $results,
        'Receipt idempotency',
        !empty($receiptRetry['idempotent']) && (int) ($receiptRetry['saved_lines'] ?? -1) === 0,
        'A repeated receipt key did not duplicate stock-receipt lines.',
        'The repeated receipt was not idempotent.'
    );

    $task = $putaway->createPutawayTask($context, array(
        'inbound_delivery_id' => $inboundId,
        'idempotency_key' => $tag . '-PUTAWAY-1',
        'assigned_user_id' => 177,
    ));
    $tasks = $putaway->listPutawayTasks($context, array());
    $taskDetail = array();
    foreach ($tasks as $candidate) {
        if ((int) ($candidate['id'] ?? 0) === (int) $task['id']) {
            $taskDetail = $candidate;
            break;
        }
    }
    $taskLineByItem = array();
    foreach (($taskDetail['lines'] ?? array()) as $taskLine) {
        $taskLineByItem[(int) $taskLine['item_id']] = $taskLine;
    }
    pimu_require(
        $results,
        'Putaway task generation',
        count($taskLineByItem) === 3,
        'One putaway task contains all three accepted Item Master lines.',
        'Putaway task lines are incomplete.',
        array('task_id' => (int) $task['id'], 'task_no' => $task['task_no'] ?? '')
    );

    $allocationPayloads = array(
        array('task_line_id' => (int) $taskLineByItem[$bagId]['id'], 'target_location_id' => $binOneId, 'planned_quantity' => 18, 'idempotency_key' => $tag . '-BAG-1'),
        array('task_line_id' => (int) $taskLineByItem[$bagId]['id'], 'target_location_id' => $binTwoId, 'planned_quantity' => 12, 'idempotency_key' => $tag . '-BAG-2'),
        array('task_line_id' => (int) $taskLineByItem[$cartonId]['id'], 'target_location_id' => $palletId, 'planned_quantity' => 12, 'idempotency_key' => $tag . '-CARTON'),
        array('task_line_id' => (int) $taskLineByItem[$powerId]['id'], 'target_location_id' => $floorId, 'planned_quantity' => 6, 'idempotency_key' => $tag . '-POWER'),
    );
    $assignment = $putaway->assignPutaway($context, array(
        'task_id' => (int) $task['id'],
        'assigned_user_id' => 177,
        'allocations' => $allocationPayloads,
    ));
    pimu_require(
        $results,
        'Profile-driven putaway assignment',
        count($assignment['allocation_ids'] ?? array()) === 4,
        'Four allocations created: bag split over two bins, carton to pallet, power supply to floor.',
        'Expected four storage allocations.',
        array('allocation_ids' => $assignment['allocation_ids'] ?? array())
    );

    $allocationIds = array_map('intval', $assignment['allocation_ids']);
    $firstPosting = $putaway->confirmPutaway($context, array('allocation_id' => $allocationIds[0]));
    $firstRetry = $putaway->confirmPutaway($context, array('allocation_id' => $allocationIds[0]));
    pimu_require(
        $results,
        'Putaway posting idempotency',
        !empty($firstRetry['already_confirmed'])
            && pimu_scalar($inventoryDb, "SELECT COUNT(*) FROM inventory_stock_vouchers WHERE reference_type='putaway_allocation' AND reference_id=" . $allocationIds[0]) === 1.0,
        'Repeated confirmation reused the existing official stock voucher.',
        'Repeated confirmation created or attempted another posting.',
        array('voucher_id' => (int) ($firstPosting['voucher_id'] ?? 0))
    );
    for ($index = 1; $index < count($allocationIds); $index++) {
        $putaway->confirmPutaway($context, array('allocation_id' => $allocationIds[$index]));
    }

    $reconcileProblems = pimu_scalar(
        $inventoryDb,
        "SELECT COUNT(*)
         FROM inventory_putaway_allocations a
         JOIN inventory_item_storage_profiles p ON p.brand_id=a.brand_id AND p.item_id=a.item_id
         JOIN inventory_warehouse_locations l ON l.id=a.target_location_id AND l.brand_id=a.brand_id
         LEFT JOIN inventory_stock_voucher_items vi ON vi.id=a.stock_voucher_item_id
         LEFT JOIN inventory_stock_ledger sl ON sl.id=a.stock_ledger_id
         WHERE a.putaway_task_id=" . (int) $task['id'] . "
           AND (
                a.status <> 'completed'
                OR vi.id IS NULL OR sl.id IS NULL
                OR ABS(a.confirmed_quantity - vi.quantity) > 0.0001
                OR ABS(a.confirmed_quantity - sl.quantity_in) > 0.0001
                OR vi.to_location_id <> a.target_location_id
                OR sl.location_id <> a.target_location_id
                OR JSON_CONTAINS(p.allowed_location_types, JSON_QUOTE(l.location_type)) = 0
           )"
    );
    $postedTotal = pimu_scalar(
        $inventoryDb,
        'SELECT COALESCE(SUM(confirmed_quantity),0) FROM inventory_putaway_allocations WHERE putaway_task_id=' . (int) $task['id'] . " AND status='completed'"
    );
    $voucherCount = pimu_scalar(
        $inventoryDb,
        "SELECT COUNT(*) FROM inventory_stock_vouchers WHERE brand_id=1 AND reference_type='putaway_allocation' AND reference_id IN (" . implode(',', $allocationIds) . ") AND status='posted'"
    );
    $ledgerTotal = pimu_scalar(
        $inventoryDb,
        "SELECT COALESCE(SUM(sl.quantity_in),0)
         FROM inventory_stock_ledger sl
         JOIN inventory_stock_vouchers v ON v.id=sl.voucher_id AND v.brand_id=sl.brand_id
         WHERE v.reference_type='putaway_allocation' AND v.reference_id IN (" . implode(',', $allocationIds) . ")"
    );
    $balanceTotal = pimu_scalar(
        $inventoryDb,
        "SELECT COALESCE(SUM(quantity_on_hand),0)
         FROM inventory_stock_balances
         WHERE brand_id=1 AND location_id IN ({$binOneId},{$binTwoId},{$palletId},{$floorId})
           AND item_id IN ({$bagId},{$cartonId},{$powerId}) AND status='active'"
    );
    pimu_require(
        $results,
        'Voucher, ledger, and balance reconciliation',
        $reconcileProblems === 0.0
            && abs($postedTotal - 48.0) < 0.0001
            && abs($ledgerTotal - 48.0) < 0.0001
            && abs($balanceTotal - 48.0) < 0.0001
            && $voucherCount === 4.0,
        '48 units reconcile through allocations, four vouchers, ledger entries, and final-location balances.',
        'Posting quantities or destination controls do not reconcile.',
        array(
            'reconcile_problems' => $reconcileProblems,
            'posted_quantity' => $postedTotal,
            'voucher_count' => $voucherCount,
            'ledger_quantity_in' => $ledgerTotal,
            'balance_quantity_on_hand' => $balanceTotal,
        )
    );

    $finalState = pimu_row(
        $inventoryDb,
        "SELECT d.inbound_status, d.putaway_status, t.status AS task_status,
                (SELECT COUNT(*) FROM inventory_inbound_receipt_events re WHERE re.inbound_delivery_id=d.id) receipt_events,
                (SELECT COUNT(*) FROM inventory_inbound_receipt_event_lines rel WHERE rel.inbound_delivery_id=d.id) receipt_event_lines
         FROM inventory_inbound_deliveries d
         JOIN inventory_putaway_tasks t ON t.inbound_delivery_id=d.id AND t.brand_id=d.brand_id
         WHERE d.id={$inboundId} AND t.id=" . (int) $task['id']
    );
    pimu_require(
        $results,
        'Workflow completion state',
        ($finalState['inbound_status'] ?? '') === 'received'
            && ($finalState['putaway_status'] ?? '') === 'completed'
            && ($finalState['task_status'] ?? '') === 'completed'
            && (int) ($finalState['receipt_events'] ?? 0) === 1
            && (int) ($finalState['receipt_event_lines'] ?? 0) === 3,
        'Inbound is received, putaway is completed, and one three-line receipt event is preserved.',
        'Final inbound, putaway, or receipt-event state is incorrect.',
        $finalState
    );

    $expectedPoMismatch = pimu_scalar(
        $inventoryDb,
        "SELECT COUNT(*)
         FROM inventory_inbound_delivery_items e
         LEFT JOIN `{$procurementDatabase}`.proc_pm_purchase_order_items poi ON poi.id=e.source_line_id
         LEFT JOIN inventory_items i ON i.id=e.item_id AND i.brand_id=e.brand_id
         WHERE e.inbound_delivery_id={$inboundId}
           AND (poi.id IS NULL
                OR i.id IS NULL
                OR i.item_code COLLATE utf8mb4_unicode_ci <> poi.item_code COLLATE utf8mb4_unicode_ci
                OR ABS(e.expected_quantity-poi.ordered_qty)>0.0001)"
    );
    pimu_require(
        $results,
        'Procurement-to-Inventory source traceability',
        $expectedPoMismatch === 0.0,
        'Every expected line retains its Procurement PO-line ID, Item Master ID, code, and ordered quantity.',
        'At least one expected line lost source or Item Master traceability.'
    );

    $storageRows = array();
    $storageResult = $inventoryDb->query(
        "SELECT i.item_code, i.item_name, l.location_code, l.location_type, sb.quantity_on_hand
         FROM inventory_stock_balances sb
         JOIN inventory_items i ON i.id=sb.item_id AND i.brand_id=sb.brand_id
         JOIN inventory_warehouse_locations l ON l.id=sb.location_id AND l.brand_id=sb.brand_id
         WHERE sb.location_id IN ({$binOneId},{$binTwoId},{$palletId},{$floorId})
           AND sb.item_id IN ({$bagId},{$cartonId},{$powerId})
           AND sb.quantity_on_hand > 0
         ORDER BY i.item_code, l.location_code"
    );
    if (!$storageResult) {
        throw new RuntimeException($inventoryDb->error);
    }
    while ($storageRow = $storageResult->fetch_assoc()) {
        $storageRows[] = $storageRow;
    }

    $passed = count(array_filter($results, function (array $result): bool {
        return $result['status'] === 'PASS';
    }));
    $failed = count(array_filter($results, function (array $result): bool {
        return $result['status'] === 'FAIL';
    }));
    $knownGaps = count(array_filter($results, function (array $result): bool {
        return $result['status'] === 'KNOWN_GAP';
    }));
    $output = array(
        'run' => array(
            'tag' => $tag,
            'inventory_database' => $inventoryDatabase,
            'procurement_database' => $procurementDatabase,
            'po_id' => $poId,
            'po_no' => $poNo,
            'inbound_id' => $inboundId,
            'task_id' => (int) $task['id'],
        ),
        'summary' => array('passed' => $passed, 'failed' => $failed, 'known_gaps' => $knownGaps, 'total' => count($results)),
        'results' => $results,
        'stored_items' => $storageRows,
    );
    $outputPath = (string) (getenv('PROCUREMENT_PUTAWAY_UAT_OUTPUT') ?: '');
    if ($outputPath !== '') {
        file_put_contents($outputPath, json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
    echo json_encode($output['summary'], JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit($failed > 0 ? 1 : 0);
} catch (Throwable $error) {
    pimu_result($results, 'UAT harness execution', false, $error->getMessage(), array('exception' => get_class($error)));
    $passed = count(array_filter($results, function (array $result): bool {
        return $result['status'] === 'PASS';
    }));
    $failed = count(array_filter($results, function (array $result): bool {
        return $result['status'] === 'FAIL';
    }));
    $knownGaps = count(array_filter($results, function (array $result): bool {
        return $result['status'] === 'KNOWN_GAP';
    }));
    $output = array(
        'run' => array('inventory_database' => $inventoryDatabase, 'procurement_database' => $procurementDatabase),
        'summary' => array('passed' => $passed, 'failed' => $failed, 'known_gaps' => $knownGaps, 'total' => count($results)),
        'results' => $results,
    );
    $outputPath = (string) (getenv('PROCUREMENT_PUTAWAY_UAT_OUTPUT') ?: '');
    if ($outputPath !== '') {
        file_put_contents($outputPath, json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
    exit(1);
}
