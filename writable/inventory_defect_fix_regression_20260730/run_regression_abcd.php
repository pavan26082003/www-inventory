<?php
/**
 * Targeted regression tests for Inventory defect fixes A–D.
 * PHP 7.4 / CodeIgniter 4 / inventory_db
 *
 * A — InventorySettingsModel connects to inventory_db
 * B — executeAffectingStatement returns rows before stmt close
 * C — createOutboundFromRequest retry is idempotent
 * D — partial second Outbound still allowed
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('memory_limit', '512M');
echo "[boot] start\n";

define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
$_SERVER['CI_ENVIRONMENT'] = 'development';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';
require realpath(FCPATH . 'app/Config/Paths.php');
$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
require realpath($bootstrap) ?: $bootstrap;
echo "[boot] ok\n";

use App\Models\Inventory\InventorySettingsModel;
use App\Models\Inventory\InventoryBaseModel;
use App\Models\Inventory\InventoryOutboundOperationsModel;
use App\Models\Inventory\InventoryRequestSupplyPlanningModel;
use App\Models\Inventory\InventoryRequestsModel;
use App\Models\Inventory\InventoryStockControlModel;
echo "[boot] models loaded\n";

$DIR = __DIR__;
$BRAND_ID = 1;
$USER_ID = 177;
$BRANCH_ID = 2;
$results = array();
$failed = 0;

function out($msg)
{
    echo '[' . date('H:i:s') . '] ' . $msg . PHP_EOL;
}

function pass(array &$results, &$failed, $name, $detail = array())
{
    $results[] = array('test' => $name, 'ok' => true, 'detail' => $detail);
    out('PASS ' . $name);
}

function fail(array &$results, &$failed, $name, $msg, $detail = array())
{
    $failed++;
    $results[] = array('test' => $name, 'ok' => false, 'error' => $msg, 'detail' => $detail);
    out('FAIL ' . $name . ' — ' . $msg);
}

function inv()
{
    return \Config\Inventory_Database::connect();
}

function erp()
{
    return \Config\ERP_Database::connect();
}

function q1($db, $sql)
{
    $res = $db->query($sql);
    if (!$res) {
        throw new RuntimeException($db->error . ' | ' . $sql);
    }
    $row = $res->fetch_assoc();
    return $row ? $row : array();
}

function qall($db, $sql)
{
    $res = $db->query($sql);
    if (!$res) {
        throw new RuntimeException($db->error . ' | ' . $sql);
    }
    $rows = array();
    while ($row = $res->fetch_assoc()) {
        $rows[] = $row;
    }
    return $rows;
}

final class InventoryAffectingStatementProbe extends InventoryBaseModel
{
    public function runUpdate(string $sql, array $params): int
    {
        return $this->executeAffectingStatement($sql, $params);
    }

    public function connectionAffectedRowsAfter(): int
    {
        return (int) $this->db->affected_rows;
    }
}

final class InventoryConsumeProbe extends InventoryOutboundOperationsModel
{
    public function consumePublic(int $brandId, array $allocation, float $qty): void
    {
        $this->consumeLinkedReservationAllocation($brandId, $allocation, $qty);
    }
}

$context = array(
    'brand_id' => $BRAND_ID,
    'branch_id' => $BRANCH_ID,
    'user_id' => $USER_ID,
    'is_production' => false,
);

$item = q1(inv(), "SELECT id, item_code, sku, item_name, unit_id FROM inventory_items
    WHERE brand_id={$BRAND_ID} AND status='active'
      AND (item_code='TST-ITM-0001' OR sku='TST-BX-ECO-0001')
    LIMIT 1");
$itemId = (int) ($item['id'] ?? 0);
$warehouseId = 1;
$locationId = 1;
$marker = 'DEF-REG-' . date('YmdHis') . '-' . substr(bin2hex(random_bytes(3)), 0, 6);

out('Item id=' . $itemId . ' marker=' . $marker);

// ---------------------------------------------------------------------------
// Test A — Settings connection
// ---------------------------------------------------------------------------
try {
    $settings = new InventorySettingsModel();
    $ref = new ReflectionClass($settings);
    $dbProp = $ref->getProperty('db');
    $dbProp->setAccessible(true);
    /** @var \CodeIgniter\Database\BaseConnection $ciDb */
    $ciDb = $dbProp->getValue($settings);
    $dbName = (string) $ciDb->getDatabase();
    if ($dbName !== 'inventory_db') {
        throw new RuntimeException('Expected inventory_db, got ' . $dbName);
    }
    $row = $ciDb->table('inventory_settings')->limit(1)->get()->getRowArray();
    // table readable even if empty
    $ciDb->query('SELECT 1 FROM inventory_settings LIMIT 1');
    $payload = $settings->getInventorySettings($context);
    if (empty($payload['settings']) || !is_array($payload['settings'])) {
        throw new RuntimeException('getInventorySettings returned empty settings');
    }
    // Official stock-in path must not hit factor_db2
    $ctrl = new InventoryStockControlModel();
    $need = 1.0;
    $stockIn = $ctrl->saveStockIn($context, array(
        'item_id' => $itemId,
        'warehouse_id' => $warehouseId,
        'location_id' => $locationId,
        'quantity' => $need,
        'unit_cost' => 1,
        'remarks' => $marker . ' test-a temporary stock-in',
        'reference_type' => 'defect_regression_test_a',
    ));
    $vid = (int) ($stockIn['voucher_id'] ?? 0);
    if ($vid <= 0) {
        throw new RuntimeException('saveStockIn did not return voucher_id');
    }
    // reverse immediately
    $ctrl->saveStockOut($context, array(
        'item_id' => $itemId,
        'warehouse_id' => $warehouseId,
        'location_id' => $locationId,
        'quantity' => $need,
        'unit_cost' => 1,
        'remarks' => $marker . ' test-a reverse stock-out',
        'reference_type' => 'defect_regression_test_a_reverse',
    ));
    // cleanup vouchers created for test A
    $vids = qall(inv(), "SELECT id FROM inventory_stock_vouchers WHERE brand_id={$BRAND_ID}
        AND remarks LIKE '" . inv()->real_escape_string($marker) . "%'");
    foreach ($vids as $v) {
        $id = (int) $v['id'];
        inv()->query("DELETE FROM inventory_stock_ledger WHERE voucher_id={$id}");
        inv()->query("DELETE FROM inventory_stock_voucher_items WHERE voucher_id={$id}");
        inv()->query("DELETE FROM inventory_stock_vouchers WHERE id={$id}");
    }
    // drop zero balance rows created if any for this item/wh/loc that are empty
    inv()->query("DELETE FROM inventory_stock_balances WHERE brand_id={$BRAND_ID} AND item_id={$itemId}
        AND warehouse_id={$warehouseId} AND ABS(quantity_on_hand)<0.0001 AND ABS(reserved_quantity)<0.0001");

    pass($results, $failed, 'A_settings_connection', array(
        'database' => $dbName,
        'settings_readable' => true,
        'official_saveStockIn' => $vid,
    ));
} catch (Throwable $e) {
    fail($results, $failed, 'A_settings_connection', $e->getMessage());
}

// ---------------------------------------------------------------------------
// Test B — affected rows
// ---------------------------------------------------------------------------
try {
    $probe = new InventoryAffectingStatementProbe();
    $db = inv();
    // Use a disposable reservation_item row owned by marker.
    $db->query("INSERT INTO inventory_reservations
        (brand_id, reservation_no, reservation_date, reference_type, reference_id, reservation_status, remarks, reserved_by_user_id, created_at)
        VALUES ({$BRAND_ID}, 'RSV-{$marker}', CURDATE(), 'erp_request', 0, 'active', '{$marker}', {$USER_ID}, NOW())");
    $resId = (int) $db->insert_id;
    $db->query("INSERT INTO inventory_reservation_items
        (brand_id, reservation_id, item_id, warehouse_id, location_id, reserved_qty, released_qty, consumed_qty, created_at)
        VALUES ({$BRAND_ID}, {$resId}, {$itemId}, {$warehouseId}, {$locationId}, 10, 0, 0, NOW())");
    $riId = (int) $db->insert_id;

    $affected = $probe->runUpdate(
        "UPDATE inventory_reservation_items SET consumed_qty = consumed_qty + ?, updated_at = NOW()
         WHERE id = ? AND brand_id = ? AND consumed_qty + released_qty + ? <= reserved_qty + 0.0001",
        array(1.0, $riId, $BRAND_ID, 1.0)
    );
    $afterClose = $probe->connectionAffectedRowsAfter();
    if ($affected !== 1) {
        throw new RuntimeException('Expected affected_rows=1, got ' . $affected);
    }
    // after close connection count is unreliable (-1 typical); caller must use return value
    if ($afterClose === 1 && $affected !== 1) {
        throw new RuntimeException('unexpected');
    }

    $zero = $probe->runUpdate(
        "UPDATE inventory_reservation_items SET consumed_qty = consumed_qty + ?, updated_at = NOW()
         WHERE id = ? AND brand_id = ? AND consumed_qty + released_qty + ? <= reserved_qty + 0.0001
           AND 1 = 0",
        array(1.0, $riId, $BRAND_ID, 1.0)
    );
    if ($zero !== 0) {
        throw new RuntimeException('Expected affected_rows=0 for no-match, got ' . $zero);
    }

    // Domain guard via consumeLinkedReservationAllocation with insufficient open qty
    $db->query("UPDATE inventory_reservation_items SET reserved_qty=5, consumed_qty=5, released_qty=0 WHERE id={$riId}");
    $itemNameEsc = $db->real_escape_string((string) ($item['item_name'] ?? 'Test Item'));
    $db->query("INSERT INTO inventory_outbound_dispatches
        (brand_id, branch_id, dispatch_no, dispatch_date, warehouse_id, reference_type, reference_id, workflow_stage, dispatch_status, created_by_user_id, created_at)
        VALUES ({$BRAND_ID}, {$BRANCH_ID}, 'OB-{$marker}', CURDATE(), {$warehouseId}, 'internal_request', 0, 'packed', 'packed', {$USER_ID}, NOW())");
    $dispatchId = (int) $db->insert_id;
    $db->query("INSERT INTO inventory_outbound_dispatch_lines
        (brand_id, dispatch_id, item_id, item_name, warehouse_id, location_id, requested_qty, reserved_qty, picked_qty, packed_qty, line_status, status, created_at)
        VALUES ({$BRAND_ID}, {$dispatchId}, {$itemId}, '{$itemNameEsc}', {$warehouseId}, {$locationId}, 1, 1, 1, 1, 'packed', 'active', NOW())");
    $lineId = (int) $db->insert_id;
    $db->query("INSERT INTO inventory_outbound_reservation_allocations
        (brand_id, dispatch_id, dispatch_line_id, reservation_id, reservation_item_id, item_id, warehouse_id, location_id,
         allocated_qty, consumed_qty, released_qty, allocation_status, created_by_user_id, created_at)
        VALUES ({$BRAND_ID}, {$dispatchId}, {$lineId}, {$resId}, {$riId}, {$itemId}, {$warehouseId}, {$locationId},
         1, 0, 0, 'active', {$USER_ID}, NOW())");
    $allocId = (int) $db->insert_id;

    $consume = new InventoryConsumeProbe();
    $threw = false;
    $msg = '';
    try {
        $consume->consumePublic($BRAND_ID, array(
            'reservation_allocation_id' => $allocId,
            'reservation_id' => $resId,
            'reservation_item_id' => $riId,
        ), 1.0);
    } catch (Throwable $ex) {
        $threw = true;
        $msg = $ex->getMessage();
    }
    if (!$threw || stripos($msg, 'no longer has enough open quantity') === false) {
        throw new RuntimeException('Expected reservation open-quantity guard, got: ' . $msg);
    }

    // cleanup B fixtures
    $db->query("DELETE FROM inventory_outbound_reservation_allocations WHERE id={$allocId}");
    $db->query("DELETE FROM inventory_outbound_dispatch_lines WHERE id={$lineId}");
    $db->query("DELETE FROM inventory_outbound_dispatches WHERE id={$dispatchId}");
    $db->query("DELETE FROM inventory_reservation_items WHERE id={$riId}");
    $db->query("DELETE FROM inventory_reservations WHERE id={$resId}");

    pass($results, $failed, 'B_affected_rows', array(
        'match_affected' => $affected,
        'no_match_affected' => $zero,
        'db_affected_after_close' => $afterClose,
        'guard_message' => $msg,
    ));
} catch (Throwable $e) {
    fail($results, $failed, 'B_affected_rows', $e->getMessage());
}

// ---------------------------------------------------------------------------
// Test C — idempotent retry when reserved qty is fully linked (60/60)
// ---------------------------------------------------------------------------
$cleanupIds = array(
    'erp_requests' => array(),
    'erp_request_items' => array(),
    'erp_request_events' => array(),
    'inventory_request_supply_plans' => array(),
    'inventory_request_supply_plan_lines' => array(),
    'inventory_reservations' => array(),
    'inventory_reservation_items' => array(),
    'inventory_outbound_dispatches' => array(),
    'inventory_outbound_dispatch_lines' => array(),
    'inventory_outbound_reservation_allocations' => array(),
    'inventory_outbound_events' => array(),
    'inventory_stock_vouchers' => array(),
);

$preBal = q1(inv(), "SELECT COALESCE(SUM(available_quantity),0) a, COALESCE(SUM(quantity_on_hand),0) oh, COALESCE(SUM(reserved_quantity),0) r
    FROM inventory_stock_balances WHERE brand_id={$BRAND_ID} AND item_id={$itemId} AND warehouse_id={$warehouseId} AND status='active'");

try {
    if ($itemId <= 0) {
        throw new RuntimeException('Test item not found');
    }

    $ctrl = new InventoryStockControlModel();
    $needStock = max(0.0, 100.0 - (float) ($preBal['a'] ?? 0));
    if ($needStock > 0.0001) {
        $si = $ctrl->saveStockIn($context, array(
            'item_id' => $itemId,
            'warehouse_id' => $warehouseId,
            'location_id' => $locationId,
            'quantity' => $needStock,
            'unit_cost' => 10,
            'remarks' => $marker . ' cd stock-in',
            'reference_type' => 'defect_regression_cd',
        ));
        $cleanupIds['inventory_stock_vouchers'][] = (int) $si['voucher_id'];
    }

    $requestsModel = new InventoryRequestsModel();
    $supplyModel = new InventoryRequestSupplyPlanningModel();

    $created = $requestsModel->createRequest($context, array(
        'request_title' => 'Defect regression C ' . $marker,
        'request_description' => 'Purpose: defect regression C. Reference: ' . $marker,
        'request_type' => 'stock_request',
        'source_module' => 'inventory',
        'target_module' => 'inventory',
        'priority' => 'normal',
        'required_date' => date('Y-m-d', strtotime('+3 days')),
        'source_reference_type' => 'defect_regression_c',
        'source_reference_no' => $marker . '-C',
        'items' => array(array(
            'item_source_module' => 'inventory',
            'item_reference_type' => 'inventory_item',
            'item_reference_id' => $itemId,
            'item_code' => 'TST-ITM-0001',
            'item_name' => $item['item_name'],
            'unit_id' => (int) $item['unit_id'],
            'requested_qty' => 60,
            'warehouse_id' => $warehouseId,
            'remarks' => $marker . '-C',
        )),
    ));
    $requestId = (int) ($created['id'] ?? ($created['request_id'] ?? 0));
    $cleanupIds['erp_requests'][] = $requestId;
    foreach (qall(erp(), "SELECT id FROM erp_request_items WHERE request_id={$requestId}") as $ri) {
        $cleanupIds['erp_request_items'][] = (int) $ri['id'];
    }
    foreach (qall(erp(), "SELECT id FROM erp_request_events WHERE request_id={$requestId}") as $ev) {
        $cleanupIds['erp_request_events'][] = (int) $ev['id'];
    }

    $requestsModel->updateRequestStatus($context, array(
        'request_id' => $requestId,
        'action' => 'approve',
        'note' => $marker . ' approve C',
    ));
    $plan = $supplyModel->generatePlan($context, $requestId);
    $planId = (int) ($plan['plan']['id'] ?? ($plan['id'] ?? 0));
    if ($planId <= 0) {
        $planId = (int) (q1(inv(), "SELECT id FROM inventory_request_supply_plans WHERE brand_id={$BRAND_ID} AND erp_request_id={$requestId} ORDER BY id DESC LIMIT 1")['id'] ?? 0);
    }
    $cleanupIds['inventory_request_supply_plans'][] = $planId;
    foreach (qall(inv(), "SELECT id FROM inventory_request_supply_plan_lines WHERE brand_id={$BRAND_ID} AND erp_request_id={$requestId}") as $pl) {
        $cleanupIds['inventory_request_supply_plan_lines'][] = (int) $pl['id'];
    }
    $supplyModel->reserveFinishedStock($context, $requestId);
    foreach (qall(inv(), "SELECT id FROM inventory_reservations WHERE brand_id={$BRAND_ID} AND reference_type='erp_request' AND reference_id={$requestId}") as $rs) {
        $cleanupIds['inventory_reservations'][] = (int) $rs['id'];
        foreach (qall(inv(), "SELECT id FROM inventory_reservation_items WHERE reservation_id=" . (int) $rs['id']) as $rii) {
            $cleanupIds['inventory_reservation_items'][] = (int) $rii['id'];
        }
    }

    $ob1 = $supplyModel->createOutboundFromRequest($context, $requestId, array(
        'warehouse_id' => $warehouseId,
        'recipient_name' => 'C Receiver',
        'delivery_instructions' => $marker . '-C',
    ));
    $dispatch1 = (int) ($ob1['dispatch']['id'] ?? 0);
    if ($dispatch1 <= 0) {
        $dispatch1 = (int) (($ob1['dispatch']['detail']['dispatch']['id'] ?? 0));
    }
    if ($dispatch1 <= 0) {
        throw new RuntimeException('OB1 not created');
    }
    $cleanupIds['inventory_outbound_dispatches'][] = $dispatch1;
    foreach (qall(inv(), "SELECT id FROM inventory_outbound_dispatch_lines WHERE dispatch_id={$dispatch1}") as $ln) {
        $cleanupIds['inventory_outbound_dispatch_lines'][] = (int) $ln['id'];
    }
    foreach (qall(inv(), "SELECT id FROM inventory_outbound_reservation_allocations WHERE dispatch_id={$dispatch1}") as $a) {
        $cleanupIds['inventory_outbound_reservation_allocations'][] = (int) $a['id'];
    }
    foreach (qall(inv(), "SELECT id FROM inventory_outbound_events WHERE dispatch_id={$dispatch1}") as $e) {
        $cleanupIds['inventory_outbound_events'][] = (int) $e['id'];
    }

    $obRetry = $supplyModel->createOutboundFromRequest($context, $requestId, array('warehouse_id' => $warehouseId));
    $dispatchRetry = (int) ($obRetry['dispatch']['id'] ?? 0);
    if ($dispatchRetry <= 0) {
        $dispatchRetry = (int) (($obRetry['dispatch']['detail']['dispatch']['id'] ?? 0));
    }
    $allocAfterRetry = q1(inv(), "SELECT COALESCE(SUM(allocated_qty),0) a, COALESCE(SUM(released_qty),0) r,
        COALESCE(SUM(allocated_qty-consumed_qty-released_qty),0) o, COUNT(*) c
        FROM inventory_outbound_reservation_allocations WHERE brand_id={$BRAND_ID} AND dispatch_id={$dispatch1}");
    if (empty($obRetry['already_exists']) || $dispatchRetry !== $dispatch1) {
        throw new RuntimeException('Retry did not return existing outbound (already_exists=' . json_encode(!empty($obRetry['already_exists'])) . ', id=' . $dispatchRetry . ')');
    }
    if (abs((float) $allocAfterRetry['a'] - 60) > 0.0001 || abs((float) $allocAfterRetry['r']) > 0.0001) {
        throw new RuntimeException('Retry allocation drift allocated=' . $allocAfterRetry['a'] . ' released=' . $allocAfterRetry['r']);
    }
    if (abs((float) $allocAfterRetry['o'] - 60) > 0.0001) {
        throw new RuntimeException('Retry open qty expected 60, got ' . $allocAfterRetry['o']);
    }
    $activeDispatchCount = (int) (q1(inv(), "SELECT COUNT(*) c FROM inventory_outbound_dispatches
        WHERE brand_id={$BRAND_ID} AND reference_id={$requestId} AND dispatch_status<>'cancelled' AND workflow_stage<>'cancelled'")['c'] ?? 0);
    if ($activeDispatchCount !== 1) {
        throw new RuntimeException('Expected 1 active outbound after retry, got ' . $activeDispatchCount);
    }

    pass($results, $failed, 'C_duplicate_outbound_idempotent', array(
        'dispatch_id' => $dispatch1,
        'already_exists' => true,
        'allocated' => (float) $allocAfterRetry['a'],
        'released' => (float) $allocAfterRetry['r'],
        'open' => (float) $allocAfterRetry['o'],
    ));

    // -------------------------------------------------------------------
    // Test D — partial: reserve 100, OB1=60, OB2=40
    // -------------------------------------------------------------------
    // Clear C reservation impact on balances before D (C reservation rows deleted next).
    inv()->query("UPDATE inventory_stock_balances SET reserved_quantity = 0,
        available_quantity = quantity_on_hand, updated_at=NOW()
        WHERE brand_id={$BRAND_ID} AND item_id={$itemId} AND warehouse_id={$warehouseId}");
    // Soft-cancel C outbound so it doesn't confuse D (still cleaned at end)
    inv()->query("UPDATE inventory_outbound_reservation_allocations SET released_qty = allocated_qty - consumed_qty,
        allocation_status='released', updated_at=NOW() WHERE dispatch_id={$dispatch1}");
    inv()->query("UPDATE inventory_outbound_dispatches SET dispatch_status='cancelled', workflow_stage='cancelled', updated_at=NOW() WHERE id={$dispatch1}");
    foreach ($cleanupIds['inventory_reservation_items'] as $rid) {
        inv()->query('DELETE FROM inventory_reservation_items WHERE id=' . (int) $rid);
    }
    foreach ($cleanupIds['inventory_reservations'] as $rid) {
        inv()->query('DELETE FROM inventory_reservations WHERE id=' . (int) $rid);
    }
    $cleanupIds['inventory_reservation_items'] = array();
    $cleanupIds['inventory_reservations'] = array();

    $createdD = $requestsModel->createRequest($context, array(
        'request_title' => 'Defect regression D ' . $marker,
        'request_description' => 'Purpose: defect regression D. Reference: ' . $marker,
        'request_type' => 'stock_request',
        'source_module' => 'inventory',
        'target_module' => 'inventory',
        'priority' => 'normal',
        'required_date' => date('Y-m-d', strtotime('+3 days')),
        'source_reference_type' => 'defect_regression_d',
        'source_reference_no' => $marker . '-D',
        'items' => array(array(
            'item_source_module' => 'inventory',
            'item_reference_type' => 'inventory_item',
            'item_reference_id' => $itemId,
            'item_code' => 'TST-ITM-0001',
            'item_name' => $item['item_name'],
            'unit_id' => (int) $item['unit_id'],
            'requested_qty' => 100,
            'warehouse_id' => $warehouseId,
            'remarks' => $marker . '-D',
        )),
    ));
    $requestD = (int) ($createdD['id'] ?? ($createdD['request_id'] ?? 0));
    $cleanupIds['erp_requests'][] = $requestD;
    foreach (qall(erp(), "SELECT id FROM erp_request_items WHERE request_id={$requestD}") as $ri) {
        $cleanupIds['erp_request_items'][] = (int) $ri['id'];
    }
    foreach (qall(erp(), "SELECT id FROM erp_request_events WHERE request_id={$requestD}") as $ev) {
        $cleanupIds['erp_request_events'][] = (int) $ev['id'];
    }
    $requestsModel->updateRequestStatus($context, array(
        'request_id' => $requestD,
        'action' => 'approve',
        'note' => $marker . ' approve D',
    ));
    $planD = $supplyModel->generatePlan($context, $requestD);
    $planIdD = (int) ($planD['plan']['id'] ?? ($planD['id'] ?? 0));
    if ($planIdD <= 0) {
        $planIdD = (int) (q1(inv(), "SELECT id FROM inventory_request_supply_plans WHERE brand_id={$BRAND_ID} AND erp_request_id={$requestD} ORDER BY id DESC LIMIT 1")['id'] ?? 0);
    }
    $cleanupIds['inventory_request_supply_plans'][] = $planIdD;
    foreach (qall(inv(), "SELECT id FROM inventory_request_supply_plan_lines WHERE brand_id={$BRAND_ID} AND erp_request_id={$requestD}") as $pl) {
        $cleanupIds['inventory_request_supply_plan_lines'][] = (int) $pl['id'];
    }
    $supplyModel->reserveFinishedStock($context, $requestD);
    foreach (qall(inv(), "SELECT id FROM inventory_reservations WHERE brand_id={$BRAND_ID} AND reference_type='erp_request' AND reference_id={$requestD}") as $rs) {
        $cleanupIds['inventory_reservations'][] = (int) $rs['id'];
        foreach (qall(inv(), "SELECT id FROM inventory_reservation_items WHERE reservation_id=" . (int) $rs['id']) as $rii) {
            $cleanupIds['inventory_reservation_items'][] = (int) $rii['id'];
        }
    }

    inv()->query("UPDATE inventory_request_supply_plan_lines
        SET stock_allocation_qty = 60, allocation_warehouse_id = {$warehouseId}
        WHERE brand_id={$BRAND_ID} AND erp_request_id={$requestD}");

    $obD1 = $supplyModel->createOutboundFromRequest($context, $requestD, array(
        'warehouse_id' => $warehouseId,
        'recipient_name' => 'D Receiver 1',
        'delivery_instructions' => $marker . '-D1',
    ));
    $dispatchD1 = (int) ($obD1['dispatch']['id'] ?? 0);
    if ($dispatchD1 <= 0) {
        $dispatchD1 = (int) (($obD1['dispatch']['detail']['dispatch']['id'] ?? 0));
    }
    $cleanupIds['inventory_outbound_dispatches'][] = $dispatchD1;
    foreach (qall(inv(), "SELECT id FROM inventory_outbound_dispatch_lines WHERE dispatch_id={$dispatchD1}") as $ln) {
        $cleanupIds['inventory_outbound_dispatch_lines'][] = (int) $ln['id'];
    }
    foreach (qall(inv(), "SELECT id FROM inventory_outbound_reservation_allocations WHERE dispatch_id={$dispatchD1}") as $a) {
        $cleanupIds['inventory_outbound_reservation_allocations'][] = (int) $a['id'];
    }
    foreach (qall(inv(), "SELECT id FROM inventory_outbound_events WHERE dispatch_id={$dispatchD1}") as $e) {
        $cleanupIds['inventory_outbound_events'][] = (int) $e['id'];
    }

    inv()->query("UPDATE inventory_request_supply_plan_lines
        SET stock_allocation_qty = 100, allocation_warehouse_id = {$warehouseId}
        WHERE brand_id={$BRAND_ID} AND erp_request_id={$requestD}");

    $obD2 = $supplyModel->createOutboundFromRequest($context, $requestD, array(
        'warehouse_id' => $warehouseId,
        'recipient_name' => 'D Receiver 2',
        'delivery_instructions' => $marker . '-D2',
    ));
    $dispatchD2 = (int) ($obD2['dispatch']['id'] ?? 0);
    if ($dispatchD2 <= 0) {
        $dispatchD2 = (int) (($obD2['dispatch']['detail']['dispatch']['id'] ?? 0));
    }
    if ($dispatchD2 <= 0 || $dispatchD2 === $dispatchD1) {
        throw new RuntimeException('Expected second outbound for remaining 40, got id=' . $dispatchD2);
    }
    $cleanupIds['inventory_outbound_dispatches'][] = $dispatchD2;
    foreach (qall(inv(), "SELECT id FROM inventory_outbound_dispatch_lines WHERE dispatch_id={$dispatchD2}") as $ln) {
        $cleanupIds['inventory_outbound_dispatch_lines'][] = (int) $ln['id'];
    }
    foreach (qall(inv(), "SELECT id FROM inventory_outbound_reservation_allocations WHERE dispatch_id={$dispatchD2}") as $a) {
        $cleanupIds['inventory_outbound_reservation_allocations'][] = (int) $a['id'];
    }
    foreach (qall(inv(), "SELECT id FROM inventory_outbound_events WHERE dispatch_id={$dispatchD2}") as $e) {
        $cleanupIds['inventory_outbound_events'][] = (int) $e['id'];
    }

    $allocD1 = q1(inv(), "SELECT COALESCE(SUM(allocated_qty-consumed_qty-released_qty),0) o, COALESCE(SUM(allocated_qty),0) a
        FROM inventory_outbound_reservation_allocations WHERE dispatch_id={$dispatchD1} AND allocation_status IN ('active','partially_consumed')");
    $allocD2 = q1(inv(), "SELECT COALESCE(SUM(allocated_qty-consumed_qty-released_qty),0) o, COALESCE(SUM(allocated_qty),0) a
        FROM inventory_outbound_reservation_allocations WHERE dispatch_id={$dispatchD2} AND allocation_status IN ('active','partially_consumed')");
    $totalOpen = (float) $allocD1['o'] + (float) $allocD2['o'];
    if (abs((float) $allocD1['o'] - 60) > 0.0001 || abs((float) $allocD2['o'] - 40) > 0.0001 || abs($totalOpen - 100) > 0.0001) {
        throw new RuntimeException('Partial alloc mismatch d1=' . $allocD1['o'] . ' d2=' . $allocD2['o'] . ' total=' . $totalOpen);
    }
    if ((float) $allocD1['a'] > 100.0001 || (float) $allocD2['a'] > 100.0001) {
        throw new RuntimeException('Allocation exceeds reservation quantity');
    }

    pass($results, $failed, 'D_partial_second_outbound', array(
        'dispatch1' => $dispatchD1,
        'dispatch2' => $dispatchD2,
        'ob1_open' => (float) $allocD1['o'],
        'ob2_open' => (float) $allocD2['o'],
        'total_open_allocated' => $totalOpen,
    ));
} catch (Throwable $e) {
    fail($results, $failed, 'C_D_outbound_idempotency_partial', $e->getMessage());
}

// Cleanup CD artefacts + reverse stock
try {
    $db = inv();
    $edb = erp();
    foreach (array_unique(array_filter($cleanupIds['inventory_outbound_reservation_allocations'])) as $id) {
        $db->query('DELETE FROM inventory_outbound_reservation_allocations WHERE id=' . (int) $id);
    }
    foreach (array_unique(array_filter($cleanupIds['inventory_outbound_events'])) as $id) {
        $db->query('DELETE FROM inventory_outbound_events WHERE id=' . (int) $id);
    }
    foreach (array_unique(array_filter($cleanupIds['inventory_outbound_dispatch_lines'])) as $id) {
        $db->query('DELETE FROM inventory_outbound_dispatch_lines WHERE id=' . (int) $id);
    }
    foreach (array_unique(array_filter($cleanupIds['inventory_outbound_dispatches'])) as $id) {
        $db->query('DELETE FROM inventory_outbound_dispatches WHERE id=' . (int) $id);
    }
    foreach (array_unique(array_filter($cleanupIds['inventory_reservation_items'])) as $id) {
        $db->query('DELETE FROM inventory_reservation_items WHERE id=' . (int) $id);
    }
    foreach (array_unique(array_filter($cleanupIds['inventory_reservations'])) as $id) {
        $db->query('DELETE FROM inventory_reservations WHERE id=' . (int) $id);
        $db->query("DELETE FROM inventory_stock_ledger WHERE brand_id={$BRAND_ID} AND reference_type LIKE 'reservation%' AND remarks LIKE '%" . $db->real_escape_string($marker) . "%'");
    }
    // release reserved qty left on balances from reserveStock
    $db->query("UPDATE inventory_stock_balances SET reserved_quantity=0,
        available_quantity=quantity_on_hand, updated_at=NOW()
        WHERE brand_id={$BRAND_ID} AND item_id={$itemId} AND warehouse_id={$warehouseId}
          AND reserved_quantity > 0");

    foreach (array_unique(array_filter($cleanupIds['inventory_request_supply_plan_lines'])) as $id) {
        $db->query('DELETE FROM inventory_request_supply_plan_lines WHERE id=' . (int) $id);
    }
    foreach (array_unique(array_filter($cleanupIds['inventory_request_supply_plans'])) as $id) {
        $db->query('DELETE FROM inventory_request_supply_plans WHERE id=' . (int) $id);
    }

    // reverse stock-in via stock-out then delete vouchers for marker
    $balNow = q1($db, "SELECT COALESCE(SUM(quantity_on_hand),0) oh FROM inventory_stock_balances
        WHERE brand_id={$BRAND_ID} AND item_id={$itemId} AND warehouse_id={$warehouseId} AND status='active'");
    $targetOh = (float) ($preBal['oh'] ?? 0);
    $extra = (float) ($balNow['oh'] ?? 0) - $targetOh;
    if ($extra > 0.0001) {
        $ctrl = new InventoryStockControlModel();
        $so = $ctrl->saveStockOut($context, array(
            'item_id' => $itemId,
            'warehouse_id' => $warehouseId,
            'location_id' => $locationId,
            'quantity' => $extra,
            'unit_cost' => 10,
            'remarks' => $marker . ' cd reverse stock-out',
            'reference_type' => 'defect_regression_cd_reverse',
        ));
        $cleanupIds['inventory_stock_vouchers'][] = (int) ($so['voucher_id'] ?? 0);
    }
    $vids = qall($db, "SELECT id FROM inventory_stock_vouchers WHERE brand_id={$BRAND_ID}
        AND (remarks LIKE '" . $db->real_escape_string($marker) . "%' OR reference_type LIKE 'defect_regression_cd%')");
    foreach ($vids as $v) {
        $id = (int) $v['id'];
        $db->query("DELETE FROM inventory_stock_ledger WHERE voucher_id={$id}");
        $db->query("DELETE FROM inventory_stock_voucher_items WHERE voucher_id={$id}");
        $db->query("DELETE FROM inventory_stock_vouchers WHERE id={$id}");
    }
    $db->query("DELETE FROM inventory_stock_balances WHERE brand_id={$BRAND_ID} AND item_id={$itemId}
        AND warehouse_id={$warehouseId} AND ABS(quantity_on_hand)<0.0001 AND ABS(reserved_quantity)<0.0001");

    foreach (array_unique(array_filter($cleanupIds['erp_request_events'])) as $id) {
        $edb->query('DELETE FROM erp_request_events WHERE id=' . (int) $id);
    }
    foreach (array_unique(array_filter($cleanupIds['erp_request_items'])) as $id) {
        $edb->query('DELETE FROM erp_request_items WHERE id=' . (int) $id);
    }
    foreach (array_unique(array_filter($cleanupIds['erp_requests'])) as $id) {
        $edb->query('DELETE FROM erp_request_links WHERE request_id=' . (int) $id);
        $edb->query('DELETE FROM erp_request_comments WHERE request_id=' . (int) $id);
        $edb->query('DELETE FROM erp_requests WHERE id=' . (int) $id);
    }
    out('CLEANUP CD fixtures done');
} catch (Throwable $e) {
    out('CLEANUP warning: ' . $e->getMessage());
}

$report = array(
    'generated_at' => date('c'),
    'failed' => $failed,
    'verdict' => $failed === 0 ? 'PASS' : 'FAIL',
    'results' => $results,
);
file_put_contents($DIR . '/REGRESSION_RESULTS.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
out('VERDICT ' . $report['verdict']);
exit($failed === 0 ? 0 : 1);
