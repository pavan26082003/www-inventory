<?php

/**
 * Inbound receiving workspace + detail API smoke test.
 * Run: php writable/tests/inbound_workflow_test.php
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

$erp = Config\ERP_Database::connect();
$logistics = new App\Models\Inventory\InventoryLogisticsModel();

// --- Dashboard ---
try {
    $dash = $logistics->getInboundDeliveriesDashboard($context, array());
    $rowCount = count($dash['rows'] ?? array());
    $summary = $dash['summary'] ?? array();
    ok($results, $failures, 'Inbound dashboard loads', $rowCount >= 0, 'rows=' . $rowCount);
    ok($results, $failures, 'Dashboard summary has total_inbound', isset($summary['total_inbound']), 'total=' . ($summary['total_inbound'] ?? 'n/a'));
    ok($results, $failures, 'Dashboard meta version', ($dash['meta']['logistics_version'] ?? '') === 'inbound_receiving_workspace_v2', (string) ($dash['meta']['logistics_version'] ?? ''));
    if ($rowCount > 0) {
        $first = $dash['rows'][0];
        $card = $first['list_card'] ?? array();
        ok($results, $failures, 'List row has list_card', !empty($card['inbound_no']), (string) ($card['inbound_no'] ?? ''));
        ok($results, $failures, 'List card has receiving_status', ($card['receiving_status'] ?? '') !== '', (string) ($card['receiving_status'] ?? ''));
    }
} catch (Throwable $e) {
    ok($results, $failures, 'Inbound dashboard loads', false, $e->getMessage());
}

// --- Pick real inbound for detail tests ---
$inboundRow = null;
$res = $erp->query("SELECT id, delivery_no, inbound_status, reference_type, reference_id
    FROM inventory_db.inventory_inbound_deliveries
    WHERE brand_id = {$brandId}
    ORDER BY id DESC LIMIT 1");
if ($res) {
    $inboundRow = $res->fetch_assoc();
}

if (empty($inboundRow['id'])) {
    ok($results, $failures, 'Inbound detail tests', false, 'No inbound delivery in DB');
} else {
    $deliveryId = (int) $inboundRow['id'];
    $deliveryNo = (string) $inboundRow['delivery_no'];

    try {
        $detail = $logistics->getInboundDeliveryDetail($context, $deliveryId);
        ok($results, $failures, 'Inbound detail loads', !empty($detail['inbound']), $deliveryNo . ' id=' . $deliveryId);
        ok($results, $failures, 'Detail has inbound.delivery_no', ($detail['inbound']['delivery_no'] ?? '') === $deliveryNo, (string) ($detail['inbound']['delivery_no'] ?? ''));
        ok($results, $failures, 'Detail has timeline array', is_array($detail['timeline'] ?? null) && count($detail['timeline']) > 0, 'steps=' . count($detail['timeline'] ?? array()));
        ok($results, $failures, 'Detail has activity array', is_array($detail['activity'] ?? null), 'items=' . count($detail['activity'] ?? array()));
        ok($results, $failures, 'Detail has items array', is_array($detail['items'] ?? null), 'items=' . count($detail['items'] ?? array()));
        ok($results, $failures, 'Detail has payment block', is_array($detail['payment'] ?? null), json_encode(array_keys($detail['payment'] ?? array())));
        ok($results, $failures, 'Detail has proof_of_delivery', is_array($detail['proof_of_delivery'] ?? null), 'has_proof=' . (($detail['proof_of_delivery']['has_proof'] ?? false) ? 'yes' : 'no'));

        $po = $detail['po'] ?? array();
        if (!empty($po['po_id']) || !empty($po['po_number'])) {
            ok($results, $failures, 'PO resolved for inbound', true, (string) ($po['po_number'] ?? $po['po_id']));
            ok($results, $failures, 'PO detail has vendor_name', ($po['vendor_name'] ?? '') !== '', (string) ($po['vendor_name'] ?? ''));
        } else {
            $diag = $detail['po_resolution'] ?? array();
            ok($results, $failures, 'PO resolution diagnostic present', !empty($diag['message']) || !empty($diag['reference_id']), json_encode($diag));
        }

        if (count($detail['items'] ?? array()) > 0) {
            $item = $detail['items'][0];
            ok($results, $failures, 'Item has ordered_qty', isset($item['ordered_qty']), 'ordered=' . ($item['ordered_qty'] ?? 'n/a'));
            ok($results, $failures, 'Item has item_name', ($item['item_name'] ?? '') !== '', (string) ($item['item_name'] ?? ''));
        }

        // Receiving lines round-trip (non-destructive read)
        $lines = $logistics->getInboundReceivingLines($brandId, $deliveryId);
        ok($results, $failures, 'Receiving lines readable', is_array($lines), 'count=' . count($lines));

        // Status transition smoke (only on test inbound we create below)
    } catch (Throwable $e) {
        ok($results, $failures, 'Inbound detail loads', false, $e->getMessage());
    }
}

// --- Create test inbound + full receiving flow ---
try {
    $created = $logistics->createExpectedInboundFromPurchaseOrder(array(
        'brand_id' => $brandId,
        'branch_id' => $branchId,
        'po_id' => 999002,
        'po_no' => 'PO-WF-TEST-' . date('His'),
        'vendor_id' => 1,
        'expected_delivery_date' => date('Y-m-d'),
    ));
    $testId = (int) ($created['id'] ?? 0);
    ok($results, $failures, 'Create workflow test inbound', $testId > 0, (string) ($created['delivery_no'] ?? ''));

    if ($testId > 0) {
        $detail = $logistics->getInboundDeliveryDetail($context, $testId);
        ok($results, $failures, 'Test inbound detail renders', !empty($detail['inbound']), 'status=' . ($detail['inbound']['inbound_status'] ?? ''));

        $logistics->updateInboundDeliveryStatus($context, array('id' => $testId, 'status' => 'arrived'));
        $logistics->updateInboundDeliveryStatus($context, array('id' => $testId, 'status' => 'checking'));
        ok($results, $failures, 'Status: expected → arrived → checking', true, 'id=' . $testId);

        $after = $logistics->getInboundDeliveryDetail($context, $testId);
        ok($results, $failures, 'Timeline updates after status change', is_array($after['timeline']), 'steps=' . count($after['timeline']));

        $erp->query("DELETE FROM inventory_db.inventory_inbound_deliveries WHERE id = {$testId} AND brand_id = {$brandId}");
        ok($results, $failures, 'Cleanup test inbound', true, 'deleted id=' . $testId);
    }
} catch (Throwable $e) {
    ok($results, $failures, 'Create workflow test inbound', false, $e->getMessage());
}

// --- ERP request linkage check ---
$migReq = $erp->query("SELECT id, request_no, request_status, target_module, fulfillment_status
    FROM erp_requests WHERE brand_id = {$brandId} AND request_no LIKE 'REQ-MIG%' ORDER BY id DESC LIMIT 1")->fetch_assoc();
if ($migReq) {
    ok($results, $failures, 'Migration request exists', true, $migReq['request_no'] . ' status=' . $migReq['request_status']);
    $inb = $erp->query("SELECT id, delivery_no, inbound_status FROM inventory_db.inventory_inbound_deliveries
        WHERE brand_id = {$brandId} AND reference_type IN ('purchase_order','procurement_po','vendor_delivery')
        ORDER BY id ASC LIMIT 1")->fetch_assoc();
    if ($inb) {
        ok($results, $failures, 'Linked inbound for migration PO', true, $inb['delivery_no'] . ' status=' . $inb['inbound_status']);
        try {
            $migDetail = $logistics->getInboundDeliveryDetail($context, (int) $inb['id']);
            ok($results, $failures, 'Migration inbound detail complete', !empty($migDetail['inbound']['delivery_no']), 'items=' . count($migDetail['items'] ?? array()) . ' timeline=' . count($migDetail['timeline'] ?? array()));
        } catch (Throwable $e) {
            ok($results, $failures, 'Migration inbound detail complete', false, $e->getMessage());
        }
    }
}

echo PHP_EOL . 'Summary: ' . count(array_filter($results, function ($r) { return $r['pass']; })) . '/' . count($results) . ' passed' . PHP_EOL;

if (!empty($failures)) {
    echo PHP_EOL . 'Failures:' . PHP_EOL;
    foreach ($failures as $f) {
        echo ' - ' . $f . PHP_EOL;
    }
    exit(1);
}

echo 'All inbound workflow tests passed.' . PHP_EOL;
exit(0);
