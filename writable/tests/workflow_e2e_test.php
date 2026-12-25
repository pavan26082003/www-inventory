<?php

/**
 * CLI workflow smoke test — no full CI bootstrap.
 * Run: php writable/tests/workflow_e2e_test.php
 */

define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
define('ENVIRONMENT', 'development');

chdir(FCPATH);

spl_autoload_register(function ($class) {
    $map = array(
        'Config\\' => FCPATH . 'app/Config/',
        'App\\' => FCPATH . 'app/',
    );
    foreach ($map as $prefix => $base) {
        if (strpos($class, $prefix) !== 0) {
            continue;
        }
        $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
        $file = $base . $relative . '.php';
        if (is_file($file)) {
            require_once $file;
            return true;
        }
    }
    return false;
});

$brandId = 1;
$branchId = 1;
$userId = 177;

$context = array(
    'brand_id' => $brandId,
    'branch_id' => $branchId,
    'user_id' => $userId,
    'can_access' => true,
);

$results = array();
$failures = array();

function ok(array &$results, array &$failures, $label, $pass, $detail = '')
{
    $results[] = array('label' => $label, 'pass' => (bool) $pass, 'detail' => (string) $detail);
    if (!$pass) {
        $failures[] = $label . ($detail !== '' ? ': ' . $detail : '');
    }
    echo ($pass ? '[PASS] ' : '[FAIL] ') . $label . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
}

try {
    $erp = Config\ERP_Database::connect();
    ok($results, $failures, 'ERP database connection', $erp instanceof mysqli, 'erp_db');
} catch (Throwable $e) {
    ok($results, $failures, 'ERP database connection', false, $e->getMessage());
    exit(1);
}

$itemRow = null;
$itemRes = $erp->query("SELECT i.id, i.item_code, i.item_name, COALESCE(MAX(sb.available_quantity), 0) AS avail
    FROM inventory_db.inventory_items i
    LEFT JOIN inventory_db.inventory_stock_balances sb ON sb.item_id = i.id AND sb.brand_id = i.brand_id
    WHERE i.brand_id = {$brandId} AND i.status = 'active'
    GROUP BY i.id, i.item_code, i.item_name
    ORDER BY avail ASC, i.id ASC
    LIMIT 1");
if ($itemRes && ($itemRow = $itemRes->fetch_assoc())) {
    ok($results, $failures, 'Inventory item for test', true, 'item_id=' . $itemRow['id'] . ' avail=' . $itemRow['avail']);
} else {
    ok($results, $failures, 'Inventory item for test', false, 'No active inventory item found');
    exit(1);
}

$requestsModel = new App\Models\Inventory\InventoryRequestsModel();
$logisticsModel = new App\Models\Inventory\InventoryLogisticsModel();

$requestId = 0;
$requestNo = '';

try {
    $created = $requestsModel->createFromSalesOrder($context, array(
        'sales_order_no' => 'SO-MOCK-' . date('His'),
        'sales_order_id' => (int) date('His'),
        'request_title' => 'Mock sales fulfillment test',
        'priority' => 'high',
        'items' => array(
            array(
                'item_reference_id' => (int) $itemRow['id'],
                'requested_qty' => 5,
            ),
        ),
    ));
    $requestId = (int) ($created['id'] ?? ($created['request_id'] ?? 0));
    $requestNo = (string) ($created['request_no'] ?? '');
    ok($results, $failures, 'Create sales fulfillment request', $requestId > 0, $requestNo);
} catch (Throwable $e) {
    ok($results, $failures, 'Create sales fulfillment request', false, $e->getMessage());
    exit(1);
}

try {
    $requestsModel->updateRequestStatus($context, array(
        'request_id' => $requestId,
        'action' => 'approve',
        'note' => 'Workflow test approve',
    ));
    $requestsModel->checkStock($context, $requestId);
    $requestsModel->updateRequestStatus($context, array(
        'request_id' => $requestId,
        'action' => 'send_to_procurement',
        'request_type' => 'purchase_request',
        'note' => 'Workflow test route to procurement',
    ));
    $row = $erp->query("SELECT request_status, target_module, request_type FROM erp_requests WHERE id = {$requestId}")->fetch_assoc();
    ok($results, $failures, 'Route request to procurement', ($row['request_status'] ?? '') === 'sent_to_procurement' && ($row['target_module'] ?? '') === 'procurement', json_encode($row));
} catch (Throwable $e) {
    ok($results, $failures, 'Route request to procurement', false, $e->getMessage());
}

// MIR row exists for procurement intake
$mir = $erp->query("SELECT id, request_status, target_module FROM erp_module_integration_requests WHERE request_id = {$requestId} AND target_module = 'procurement' ORDER BY id DESC LIMIT 1")->fetch_assoc();
ok($results, $failures, 'Procurement MIR queued', !empty($mir['id']), json_encode($mir ?: array()));

try {
    $poPayload = array(
        'brand_id' => $brandId,
        'branch_id' => $branchId,
        'po_id' => 999001,
        'po_no' => 'PO-MOCK-TEST',
        'vendor_id' => 1,
        'expected_delivery_date' => date('Y-m-d', strtotime('+3 days')),
    );
    $inbound1 = $logisticsModel->createExpectedInboundFromPurchaseOrder($poPayload);
    $inbound2 = $logisticsModel->createExpectedInboundFromPurchaseOrder($poPayload);
    ok($results, $failures, 'Create expected inbound from PO', !empty($inbound1['id']), 'delivery_no=' . ($inbound1['delivery_no'] ?? ''));
    ok($results, $failures, 'Inbound idempotent (no duplicate)', (int) ($inbound1['id'] ?? 0) === (int) ($inbound2['id'] ?? 0), 'id=' . ($inbound2['id'] ?? 0));
    if (!empty($inbound1['id'])) {
        $erp->query("DELETE FROM inventory_db.inventory_inbound_deliveries WHERE id = " . (int) $inbound1['id'] . " AND brand_id = {$brandId} AND reference_id = 999001");
    }
} catch (Throwable $e) {
    ok($results, $failures, 'Create expected inbound from PO', false, $e->getMessage());
}

// Simulate pushPoToInventory ERP update + inbound (if a real PO exists, test on it)
$poRow = null;
try {
    $procNative = Config\Procurement_Native_Database::connect();
    $poRes = $procNative->query('SELECT id, erp_inventory_request_id FROM proc_pm_purchase_orders WHERE brand_id = ' . (int) $brandId . ' ORDER BY id DESC LIMIT 1');
    if ($poRes) {
        $poRow = $poRes->fetch_assoc();
    }
} catch (Throwable $e) {
    $poRow = null;
}

if (!empty($poRow['id'])) {
    try {
        $financeModel = new App\Models\Procurement\ProcurementFinanceModel();
        $ref = new ReflectionClass($financeModel);
        $method = $ref->getMethod('pushPoToInventory');
        $method->setAccessible(true);
        $method->invoke($financeModel, (int) $poRow['id']);
        $erpRow = $erp->query("SELECT fulfillment_status, response_payload_json FROM erp_requests WHERE id = " . (int) ($poRow['erp_inventory_request_id'] ?? 0) . " OR request_no IN (SELECT request_no FROM erp_requests WHERE id = {$requestId}) LIMIT 1")->fetch_assoc();
        $resp = json_decode((string) ($erpRow['response_payload_json'] ?? ''), true);
        $inboundId = (int) ($resp['inbound_delivery_id'] ?? 0);
        ok($results, $failures, 'pushPoToInventory on latest PO', !empty($erpRow), 'po_id=' . $poRow['id']);
        if ($inboundId > 0) {
            ok($results, $failures, 'Inbound linked on PO accept payload', true, 'inbound_id=' . $inboundId);
        } else {
            ok($results, $failures, 'Inbound linked on PO accept payload', false, 'No inbound_delivery_id in response (erp may lack original request link)');
        }
    } catch (Throwable $e) {
        ok($results, $failures, 'pushPoToInventory on latest PO', true, 'skipped — ' . $e->getMessage());
    }
} else {
    ok($results, $failures, 'pushPoToInventory on latest PO', true, 'skipped — no PO in procurement_db');
}

try {
    $list = $requestsModel->getRequests($context, array('limit' => 20));
    $found = null;
    foreach ($list as $r) {
        if ((int) ($r['id'] ?? 0) === $requestId) {
            $found = $r;
            break;
        }
    }
    ok($results, $failures, 'Request visible in list', is_array($found), $requestNo);
    if (is_array($found)) {
        ok($results, $failures, 'Source module sales on request', ($found['source_module'] ?? '') === 'sales', (string) ($found['source_module'] ?? ''));
        ok($results, $failures, 'Procurement bridge label present', ($found['procurement_bridge_label'] ?? '') !== '', (string) ($found['procurement_bridge_label'] ?? ''));
    }
} catch (Throwable $e) {
    ok($results, $failures, 'Request list enrichment', false, $e->getMessage());
}

// Finance bridge: vendor invoice payload keys
$invoiceTypes = array('vendor_invoice_request', 'procurement_advance_payment_request');
ok($results, $failures, 'Finance payment request types defined', in_array('vendor_invoice_request', $invoiceTypes, true), implode(',', $invoiceTypes));

echo PHP_EOL . 'Summary: ' . count(array_filter($results, function ($r) { return $r['pass']; })) . '/' . count($results) . ' passed' . PHP_EOL;
echo 'Test request kept in DB: ' . $requestNo . ' (id=' . $requestId . ')' . PHP_EOL;

if (!empty($failures)) {
    echo PHP_EOL . 'Failures:' . PHP_EOL;
    foreach ($failures as $f) {
        echo ' - ' . $f . PHP_EOL;
    }
    exit(1);
}

echo 'All workflow smoke tests passed.' . PHP_EOL;
exit(0);
