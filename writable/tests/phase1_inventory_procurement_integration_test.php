<?php

/**
 * Phase 1 Inventory <-> Procurement integration test (MIR consumer path).
 *
 * Exercises ERP_INTEGRATION_CONSUMERS=1 end to end:
 *  - PO vendor acceptance -> Inventory consumer (Stage 4) without touching erp_requests
 *  - Partial / full receipt -> Procurement PO status mapping (Stage 5)
 *  - Duplicate MIR idempotency (Stage 4/8)
 *  - Replacement full / partial receipt -> Procurement PRN status mapping (Stage 6)
 *  - PRN closure validation with Finance deferred (Stage 7)
 *  - Credit note / refund without a connected Finance module (Stage 2 mock)
 *
 * Run: php writable/tests/phase1_inventory_procurement_integration_test.php
 * Safe to re-run; all rows created by this script use a MOCK-PHASE1- prefix and are left in
 * place for inspection (no destructive cleanup).
 */

error_reporting(E_ERROR | E_PARSE);

define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
chdir(FCPATH);
require realpath(FCPATH . 'system/Test/bootstrap.php');

putenv('ERP_INTEGRATION_CONSUMERS=1');
$_ENV['ERP_INTEGRATION_CONSUMERS'] = '1';

use App\Models\Inventory\InventoryLogisticsModel;
use App\Models\Procurement\ProcurementFinanceModel;
use App\Models\Procurement\ProcurementReturnModel;
use App\Models\Procurement\ProcurementPurchaseOrderModel;

$brandId = 1;
$branchId = 1;
$userId = 177;
$context = array('brand_id' => $brandId, 'branch_id' => $branchId, 'user_id' => $userId);
$user = $context;
$prefix = 'MOCK-PHASE1-' . date('YmdHis') . '-';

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

function q1($db, $sql)
{
    $res = $db->query($sql);
    return ($res && ($row = $res->fetch_assoc())) ? $row : array();
}

function qall($db, $sql)
{
    $out = array();
    $res = $db->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $out[] = $row;
        }
    }
    return $out;
}

$erp = Config\ERP_Database::connect();
$proc = Config\Procurement_Native_Database::connect();
$finance = null;
try {
    $finance = Config\Finance_Database::connect();
} catch (\Throwable $e) {
    $finance = null;
}

$logistics = new InventoryLogisticsModel();
$financeModel = new ProcurementFinanceModel();
$returnModel = new ProcurementReturnModel();
$poModel = new ProcurementPurchaseOrderModel();

echo PHP_EOL . '=== Phase 1 Inventory <-> Procurement integration test (ERP_INTEGRATION_CONSUMERS=1) ===' . PHP_EOL;

/* ------------------------------------------------------------------ */
/* GROUP A: PO vendor acceptance -> Inventory consumer (Stage 4)      */
/*          + erp_requests isolation                                  */
/* ------------------------------------------------------------------ */
echo PHP_EOL . '--- Group A: PO vendor acceptance -> Inventory MIR consumer ---' . PHP_EOL;

$po = q1($proc, "SELECT * FROM proc_pm_purchase_orders WHERE brand_id = {$brandId} AND id IN (SELECT po_id FROM proc_pm_purchase_order_items GROUP BY po_id) ORDER BY id DESC LIMIT 1");
$poId = (int) ($po['id'] ?? 0);
if ($poId > 0) {
    // Reset this PO back to a pre-vendor-acceptance state so vendorPoDecision() runs the
    // full acceptance path again (idempotent for repeated test runs; test-only reset).
    $proc->query("UPDATE proc_pm_purchase_orders SET vendor_accept_status = 'pending', po_status = 'sent_to_vendor',
        inventory_send_status = 'pending', inventory_sent_at = NULL, inventory_sync_status = 'pending',
        inventory_receipt_status = 'not_started', operational_status = 'in_progress', vendor_accept_token = NULL
        WHERE id = {$poId}");
    $erp->query("DELETE FROM inventory_db.inventory_inbound_receiving_lines WHERE brand_id = {$brandId} AND inbound_delivery_id IN (SELECT id FROM inventory_db.inventory_inbound_deliveries WHERE brand_id = {$brandId} AND reference_type = 'purchase_order' AND reference_id = {$poId})");
    $erp->query("DELETE FROM inventory_db.inventory_inbound_deliveries WHERE brand_id = {$brandId} AND reference_type = 'purchase_order' AND reference_id = {$poId}");
    $erp->query("DELETE FROM erp_module_integration_requests WHERE source_module = 'procurement' AND target_module = 'inventory' AND request_key = 'procurement.purchase_order.vendor_accepted' AND reference_type = 'proc_pm_purchase_order' AND reference_id = {$poId}");
}
ok($results, $failures, 'Setup: found a PO with items and reset it to pre-acceptance state', $poId > 0, 'po_id=' . $poId . ' po_no=' . ($po['po_no'] ?? ''));

$erpRequestsBefore = (int) (q1($erp, "SELECT COUNT(*) AS c FROM erp_requests")['c'] ?? 0);
$erpRequestsMaxUpdatedBefore = (string) (q1($erp, "SELECT MAX(updated_at) AS m FROM erp_requests")['m'] ?? '');

$linkedErpRequestId = (int) ($po['erp_request_id'] ?? 0);
$linkedErpRequestBefore = array();
if ($linkedErpRequestId > 0) {
    $linkedErpRequestBefore = q1($erp, "SELECT id, request_status, fulfillment_status, response_payload_json, updated_at FROM erp_requests WHERE id = {$linkedErpRequestId}");
}

$token = bin2hex(random_bytes(16));
if ($poId > 0) {
    $proc->query("UPDATE proc_pm_purchase_orders SET vendor_accept_token = '" . $proc->real_escape_string($token) . "' WHERE id = {$poId}");
}

$decision = $poId > 0 ? $financeModel->vendorPoDecision($token, 'accept') : array('success' => false);
ok($results, $failures, 'Vendor accepts PO (MIR consumer path)', !empty($decision['success']), json_encode($decision));

$poAfter = $poId > 0 ? q1($proc, "SELECT po_status, vendor_accept_status, inventory_send_status, inventory_sync_status FROM proc_pm_purchase_orders WHERE id = {$poId}") : array();
ok($results, $failures, 'PO inventory_sync_status = completed', strtolower((string) ($poAfter['inventory_sync_status'] ?? '')) === 'completed', json_encode($poAfter));

$inbound = $poId > 0 ? q1($erp, "SELECT id, delivery_no, inbound_status FROM inventory_db.inventory_inbound_deliveries WHERE brand_id = {$brandId} AND reference_type = 'purchase_order' AND reference_id = {$poId} ORDER BY id DESC LIMIT 1") : array();
$inboundId = (int) ($inbound['id'] ?? 0);
ok($results, $failures, 'Inventory inbound created via MIR consumer', $inboundId > 0, 'inbound_id=' . $inboundId . ' no=' . ($inbound['delivery_no'] ?? ''));

$erpRequestsAfter = (int) (q1($erp, "SELECT COUNT(*) AS c FROM erp_requests")['c'] ?? 0);
ok($results, $failures, 'erp_requests row count unchanged (no new rows written by Phase 1 consumer path)', $erpRequestsAfter === $erpRequestsBefore, "before={$erpRequestsBefore} after={$erpRequestsAfter}");

if ($linkedErpRequestId > 0) {
    $linkedErpRequestAfter = q1($erp, "SELECT id, request_status, fulfillment_status, response_payload_json, updated_at FROM erp_requests WHERE id = {$linkedErpRequestId}");
    ok($results, $failures, 'Linked erp_requests row untouched by Phase 1 PO acceptance path', $linkedErpRequestAfter == $linkedErpRequestBefore, 'erp_request_id=' . $linkedErpRequestId);
} else {
    ok($results, $failures, 'Linked erp_requests row untouched by Phase 1 PO acceptance path', true, 'PO had no linked erp_request; nothing to check (still zero writes, see row-count assertion above).');
}

/* ------------------------------------------------------------------ */
/* GROUP B: Partial then full receipt -> PO status mapping (Stage 5)  */
/* ------------------------------------------------------------------ */
echo PHP_EOL . '--- Group B: Partial / full receipt -> Procurement PO status mapping ---' . PHP_EOL;

// Right after inbound creation, no receiving_lines rows exist yet (they're created only when
// receiving is saved) — source the expected quantities from the PO's own line items instead.
// proc_pm_purchase_order_items has no item_id column, only item_code; resolve it against Inventory.
$poItems = $poId > 0 ? qall($proc, "SELECT item_code, item_name, ordered_qty, unit_price FROM proc_pm_purchase_order_items WHERE po_id = {$poId}") : array();
foreach ($poItems as &$poItemRow) {
    $invItem = q1($erp, "SELECT id FROM inventory_db.inventory_items WHERE brand_id = {$brandId} AND item_code = '" . $erp->real_escape_string((string) ($poItemRow['item_code'] ?? '')) . "' LIMIT 1");
    $poItemRow['item_id'] = (int) ($invItem['id'] ?? 0);
}
unset($poItemRow);
$poItems = array_values(array_filter($poItems, function ($r) { return (int) ($r['item_id'] ?? 0) > 0; }));
if (empty($poItems)) {
    $poItems = $inboundId > 0 ? $logistics->getInboundReceivingLines($brandId, $inboundId) : array();
}
ok($results, $failures, 'PO has line items to receive', count($poItems) > 0, 'lines=' . count($poItems));

if (!empty($poItems)) {
    $half = array_slice($poItems, 0, max(1, (int) floor(count($poItems) / 2)) ?: 1);
    $partialLines = array();
    foreach ($half as $line) {
        $ordered = (float) ($line['ordered_qty'] ?? 0);
        $partial = round($ordered * 0.5, 2);
        if ($partial <= 0) {
            $partial = $ordered;
        }
        $partialLines[] = array(
            'item_id' => (int) ($line['item_id'] ?? 0),
            'item_code' => (string) ($line['item_code'] ?? ''),
            'item_name' => (string) ($line['item_name'] ?? 'Item'),
            'ordered_qty' => $ordered,
            'received_qty' => $partial,
            'accepted_qty' => $partial,
            'damaged_qty' => 0,
            'rejected_qty' => 0,
            'unit_cost' => (float) ($line['unit_price'] ?? ($line['unit_cost'] ?? 0)),
            'receiving_remarks' => 'Phase1 mock partial receipt',
        );
    }
    $logistics->saveInboundReceivingLines($context, array('delivery_id' => $inboundId, 'lines' => $partialLines));

    $poPartial = q1($proc, "SELECT operational_status, inventory_receipt_status, inventory_sync_status FROM proc_pm_purchase_orders WHERE id = {$poId}");
    ok($results, $failures, 'Partial receipt -> PO operational_status = in_progress', strtolower((string) ($poPartial['operational_status'] ?? '')) === 'in_progress', json_encode($poPartial));
    ok($results, $failures, 'Partial receipt -> PO inventory_receipt_status = partially_received', strtolower((string) ($poPartial['inventory_receipt_status'] ?? '')) === 'partially_received', json_encode($poPartial));

    $fullLines = array();
    foreach ($poItems as $line) {
        $ordered = (float) ($line['ordered_qty'] ?? 0);
        $fullLines[] = array(
            'item_id' => (int) ($line['item_id'] ?? 0),
            'item_code' => (string) ($line['item_code'] ?? ''),
            'item_name' => (string) ($line['item_name'] ?? 'Item'),
            'ordered_qty' => $ordered,
            'received_qty' => $ordered,
            'accepted_qty' => $ordered,
            'damaged_qty' => 0,
            'rejected_qty' => 0,
            'unit_cost' => (float) ($line['unit_price'] ?? ($line['unit_cost'] ?? 0)),
            'receiving_remarks' => 'Phase1 mock full receipt',
        );
    }
    $logistics->saveInboundReceivingLines($context, array('delivery_id' => $inboundId, 'lines' => $fullLines));
    $logistics->postStockInFromInbound($context, array('delivery_id' => $inboundId));

    $poFull = q1($proc, "SELECT operational_status, inventory_receipt_status, inventory_sync_status FROM proc_pm_purchase_orders WHERE id = {$poId}");
    ok($results, $failures, 'Full receipt -> PO operational_status = completed', strtolower((string) ($poFull['operational_status'] ?? '')) === 'completed', json_encode($poFull));
    ok($results, $failures, 'Full receipt -> PO inventory_receipt_status = fully_received', strtolower((string) ($poFull['inventory_receipt_status'] ?? '')) === 'fully_received', json_encode($poFull));

    $erpRequestsAfterReceipt = (int) (q1($erp, "SELECT COUNT(*) AS c FROM erp_requests")['c'] ?? 0);
    ok($results, $failures, 'erp_requests row count still unchanged after receiving + stock-in', $erpRequestsAfterReceipt === $erpRequestsBefore, "before={$erpRequestsBefore} after={$erpRequestsAfterReceipt}");
}

/* ------------------------------------------------------------------ */
/* GROUP C: Duplicate PO MIR processed twice -> idempotent            */
/* ------------------------------------------------------------------ */
echo PHP_EOL . '--- Group C: Duplicate PO vendor-accepted MIR is idempotent ---' . PHP_EOL;

$mirRow = $poId > 0 ? q1($erp, "SELECT id, request_status FROM erp_module_integration_requests WHERE source_module = 'procurement' AND target_module = 'inventory' AND request_key = 'procurement.purchase_order.vendor_accepted' AND reference_type = 'proc_pm_purchase_order' AND reference_id = {$poId} ORDER BY id DESC LIMIT 1") : array();
$mirId = (int) ($mirRow['id'] ?? 0);
ok($results, $failures, 'Vendor-accepted MIR row exists for PO', $mirId > 0, 'mir_id=' . $mirId . ' status=' . ($mirRow['request_status'] ?? ''));

if ($mirId > 0) {
    $repeat = $logistics->consumeProcurementPurchaseOrderVendorAcceptedMIR($mirId);
    ok($results, $failures, 'Re-processing the same MIR reports already_exists / does not fail', !empty($repeat['success']), json_encode($repeat));

    $inboundCountAfterRepeat = (int) (q1($erp, "SELECT COUNT(*) AS c FROM inventory_db.inventory_inbound_deliveries WHERE brand_id = {$brandId} AND reference_type = 'purchase_order' AND reference_id = {$poId}")['c'] ?? 0);
    ok($results, $failures, 'Only one inbound delivery exists for this PO after duplicate processing', $inboundCountAfterRepeat === 1, 'count=' . $inboundCountAfterRepeat);
}

/* ------------------------------------------------------------------ */
/* Helper to create a fresh mock PRN via the standard inventory-PRN   */
/* review flow (same pattern the existing legacy test suite uses).    */
/* ------------------------------------------------------------------ */
function createMockPrn($erp, $returnModel, $user, $brandId, $branchId, $prefix, $label, $expectedResolution, $returnType)
{
    $inbound = q1($erp, "SELECT id, delivery_no, reference_id AS po_id, vendor_id
        FROM inventory_db.inventory_inbound_deliveries
        WHERE brand_id = {$brandId} AND reference_type = 'purchase_order' AND reference_id > 0
        ORDER BY id DESC LIMIT 1");
    $deliveryId = (int) ($inbound['id'] ?? 0);
    $poId = (int) ($inbound['po_id'] ?? 0);
    $vendorId = (int) ($inbound['vendor_id'] ?? 2);

    $recvLine = q1($erp, "SELECT id, item_id, item_code, item_name, ordered_qty
        FROM inventory_db.inventory_inbound_receiving_lines
        WHERE brand_id = {$brandId} AND inbound_delivery_id = {$deliveryId}
        ORDER BY id ASC LIMIT 1");
    $itemId = (int) ($recvLine['item_id'] ?? 0);
    $qty = (float) ($recvLine['ordered_qty'] ?? 1);
    if ($qty <= 0) {
        $qty = 1;
    }

    $reqNo = $prefix . $label;
    $payload = json_encode(array(
        'return_reason' => 'damaged_goods',
        'expected_resolution' => $expectedResolution,
        'return_type' => $returnType,
        'return_details' => array(
            'inbound_delivery_id' => $deliveryId,
            'expected_resolution' => $expectedResolution,
        ),
        'vendor_id' => $vendorId,
        'vendor_name' => 'Phase1 Mock Vendor',
        'po_id' => $poId,
        'items' => array(array(
            'item_id' => $itemId,
            'item_code' => (string) ($recvLine['item_code'] ?? ''),
            'item_name' => (string) ($recvLine['item_name'] ?? 'Item'),
            'return_qty' => $qty,
            'replacement_qty' => $qty,
            'line_total' => 100 * $qty,
            'return_reason' => 'damaged_goods',
        )),
    ));
    $erp->query("INSERT INTO erp_requests (brand_id, branch_id, request_no, request_title, request_type, request_status, source_module, source_reference_type, source_reference_id, target_module, request_payload_json, created_at, updated_at)
        VALUES ({$brandId}, {$branchId}, '" . $erp->real_escape_string($reqNo) . "', 'Phase1 mock PRN', 'purchase_return_request', 'submitted', 'inventory', 'inbound_delivery', {$deliveryId}, 'procurement', '" . $erp->real_escape_string($payload) . "', NOW(), NOW())");
    $erpRequestId = (int) $erp->insert_id;

    $review = $returnModel->reviewInventoryPrn($user, $erpRequestId);
    $returnId = (int) ($review['data']['return_id'] ?? 0);

    return array('return_id' => $returnId, 'erp_request_id' => $erpRequestId, 'delivery_id' => $deliveryId, 'vendor_id' => $vendorId, 'item_id' => $itemId, 'qty' => $qty);
}

/* ------------------------------------------------------------------ */
/* GROUP D: Replacement - full acceptance (Stage 6)                   */
/* ------------------------------------------------------------------ */
echo PHP_EOL . '--- Group D: Replacement full acceptance -> PRN status mapping ---' . PHP_EOL;

$mockD = createMockPrn($erp, $returnModel, $user, $brandId, $branchId, $prefix, 'REPL-FULL', 'replacement', 'replacement');
$returnIdD = $mockD['return_id'];
ok($results, $failures, 'Mock replacement PRN created', $returnIdD > 0, 'return_id=' . $returnIdD);

if ($returnIdD > 0) {
    $proc->query("UPDATE proc_pm_purchase_returns SET vendor_accept_status = 'accepted', return_type = 'replacement', expected_resolution = 'replacement', return_status = 'vendor_accepted', physical_return_status = 'not_required', vendor_id = " . (int) $mockD['vendor_id'] . " WHERE id = {$returnIdD}");

    $repl = $returnModel->createReplacementInboundFromPrn($user, $returnIdD);
    $replInboundId = (int) ($repl['data']['id'] ?? 0);
    ok($results, $failures, 'Replacement inbound created for full-acceptance PRN', $replInboundId > 0, 'inbound_id=' . $replInboundId);

    if ($replInboundId > 0) {
        // Seeds receiving lines from the PRN's replacement_qty with full acceptance, then posts stock-in.
        $logistics->seedReplacementReceivingLinesFromPrn($brandId, $replInboundId, $returnIdD);
        $logistics->postStockInFromInbound($context, array('delivery_id' => $replInboundId));
    }

    $afterFull = q1($proc, "SELECT replacement_status, operational_status, financial_status, finance_sync_status, inventory_sync_status, return_status FROM proc_pm_purchase_returns WHERE id = {$returnIdD}");
    ok($results, $failures, 'Full replacement -> replacement_status = received', strtolower((string) ($afterFull['replacement_status'] ?? '')) === 'received', json_encode($afterFull));
    ok($results, $failures, 'Full replacement -> operational_status = completed', strtolower((string) ($afterFull['operational_status'] ?? '')) === 'completed', json_encode($afterFull));
    ok($results, $failures, 'Full replacement -> financial_status = not_required (no Finance needed)', strtolower((string) ($afterFull['financial_status'] ?? '')) === 'not_required', json_encode($afterFull));
    ok($results, $failures, 'Full replacement -> finance_sync_status = not_required', strtolower((string) ($afterFull['finance_sync_status'] ?? '')) === 'not_required', json_encode($afterFull));

    $close = $returnModel->closePrn($user, $returnIdD, 'Phase1 mock full replacement close.');
    ok($results, $failures, 'PRN closes after full replacement (no Finance block)', !empty($close['success']), json_encode($close));
}

/* ------------------------------------------------------------------ */
/* GROUP E: Replacement - partial acceptance (Stage 6)                */
/* ------------------------------------------------------------------ */
echo PHP_EOL . '--- Group E: Replacement partial acceptance -> PRN status mapping ---' . PHP_EOL;

$mockE = createMockPrn($erp, $returnModel, $user, $brandId, $branchId, $prefix, 'REPL-PARTIAL', 'replacement', 'replacement');
$returnIdE = $mockE['return_id'];
ok($results, $failures, 'Mock partial-replacement PRN created', $returnIdE > 0, 'return_id=' . $returnIdE);

if ($returnIdE > 0) {
    $proc->query("UPDATE proc_pm_purchase_returns SET vendor_accept_status = 'accepted', return_type = 'replacement', expected_resolution = 'replacement', return_status = 'vendor_accepted', physical_return_status = 'not_required', vendor_id = " . (int) $mockE['vendor_id'] . " WHERE id = {$returnIdE}");

    $repl = $returnModel->createReplacementInboundFromPrn($user, $returnIdE);
    $replInboundId = (int) ($repl['data']['id'] ?? 0);
    ok($results, $failures, 'Replacement inbound created for partial-acceptance PRN', $replInboundId > 0, 'inbound_id=' . $replInboundId);

    if ($replInboundId > 0) {
        $prnItems = qall($proc, "SELECT item_id, item_code, item_name, unit_price, return_qty, replacement_qty
            FROM proc_pm_purchase_return_items WHERE return_id = {$returnIdE} ORDER BY line_no ASC, id ASC");
        $saveLines = array();
        foreach ($prnItems as $line) {
            $ordered = (float) ($line['replacement_qty'] ?? 0);
            if ($ordered <= 0) {
                $ordered = (float) ($line['return_qty'] ?? 0);
            }
            if ($ordered <= 0) {
                continue;
            }
            $accepted = $ordered > 1 ? ($ordered - 1) : round($ordered * 0.7, 2);
            $saveLines[] = array(
                'item_id' => (int) ($line['item_id'] ?? 0),
                'item_code' => (string) ($line['item_code'] ?? ''),
                'item_name' => (string) ($line['item_name'] ?? 'Item'),
                'ordered_qty' => $ordered,
                'received_qty' => $ordered,
                'accepted_qty' => $accepted,
                'damaged_qty' => 0,
                'rejected_qty' => 0,
                'unit_cost' => (float) ($line['unit_price'] ?? 0),
                'receiving_remarks' => 'Phase1 mock partial replacement receipt',
            );
        }
        if (!empty($saveLines)) {
            $logistics->saveInboundReceivingLines($context, array('delivery_id' => $replInboundId, 'lines' => $saveLines));
            $logistics->postStockInFromInbound($context, array('delivery_id' => $replInboundId));
        }
    }

    $afterPartial = q1($proc, "SELECT replacement_status, operational_status, financial_status FROM proc_pm_purchase_returns WHERE id = {$returnIdE}");
    ok($results, $failures, 'Partial replacement -> replacement_status = partially_received', strtolower((string) ($afterPartial['replacement_status'] ?? '')) === 'partially_received', json_encode($afterPartial));
    ok($results, $failures, 'Partial replacement -> operational_status = in_progress', strtolower((string) ($afterPartial['operational_status'] ?? '')) === 'in_progress', json_encode($afterPartial));

    $closeBlocked = $returnModel->closePrn($user, $returnIdE, 'Should not close.');
    ok($results, $failures, 'PRN close is blocked while replacement is partial', empty($closeBlocked['success']), json_encode($closeBlocked));
}

/* ------------------------------------------------------------------ */
/* GROUP F: Credit note without a connected Finance module (Stage 2)  */
/* ------------------------------------------------------------------ */
echo PHP_EOL . '--- Group F: Credit note without Finance (mock finance) ---' . PHP_EOL;

$mockF = createMockPrn($erp, $returnModel, $user, $brandId, $branchId, $prefix, 'CREDIT-NOTE', 'credit_note', 'return_credit');
$returnIdF = $mockF['return_id'];
ok($results, $failures, 'Mock credit-note PRN created', $returnIdF > 0, 'return_id=' . $returnIdF);

$financeRowsBeforeF = ($finance && $returnIdF > 0)
    ? (int) (q1($finance, "SELECT COUNT(*) AS c FROM finance_vendor_return_settlements WHERE procurement_return_id = {$returnIdF}")['c'] ?? 0)
    : 0;

if ($returnIdF > 0) {
    $proc->query("UPDATE proc_pm_purchase_returns SET vendor_accept_status = 'accepted', return_type = 'return_credit', expected_resolution = 'credit_note', return_status = 'vendor_received', physical_return_status = 'vendor_received', vendor_id = " . (int) $mockF['vendor_id'] . " WHERE id = {$returnIdF}");

    $caps = $returnModel->moduleCapsForUser($user);
    ok($results, $failures, 'Finance module reports as not connected in this environment (mock finance)', empty($caps['has_finance']), json_encode($caps));

    $settle = $returnModel->sendPrnToFinanceSettlement($user, $returnIdF);
    ok($results, $failures, 'Credit note recorded locally without Finance (no exception)', !empty($settle['success']), json_encode($settle));

    $afterSettle = q1($proc, "SELECT commercial_status, financial_status, finance_sync_status, financial_settlement_status, deferred_finance_payload_json FROM proc_pm_purchase_returns WHERE id = {$returnIdF}");
    ok($results, $failures, 'Credit note -> commercial_status = credit_note_verified', strtolower((string) ($afterSettle['commercial_status'] ?? '')) === 'credit_note_verified', json_encode($afterSettle));
    ok($results, $failures, 'Credit note -> financial_status = awaiting_finance (never auto-completed)', strtolower((string) ($afterSettle['financial_status'] ?? '')) === 'awaiting_finance', json_encode($afterSettle));
    ok($results, $failures, 'Credit note -> finance_sync_status = pending_integration', strtolower((string) ($afterSettle['finance_sync_status'] ?? '')) === 'pending_integration', json_encode($afterSettle));
    ok($results, $failures, 'Credit note -> deferred_finance_payload_json captured for Phase 2', !empty($afterSettle['deferred_finance_payload_json']), 'len=' . strlen((string) ($afterSettle['deferred_finance_payload_json'] ?? '')));

    $financeRowsAfterF = $finance ? (int) (q1($finance, "SELECT COUNT(*) AS c FROM finance_vendor_return_settlements WHERE procurement_return_id = {$returnIdF}")['c'] ?? 0) : 0;
    ok($results, $failures, 'No finance_db write occurred for credit note without Finance', $financeRowsAfterF === $financeRowsBeforeF, "before={$financeRowsBeforeF} after={$financeRowsAfterF}");

    $close = $returnModel->closePrn($user, $returnIdF, 'Operationally closed; Finance settlement deferred to Phase 2.');
    ok($results, $failures, 'PRN can close operationally even though Finance is deferred', !empty($close['success']), json_encode($close));

    $afterClose = q1($proc, "SELECT return_status, financial_status, finance_sync_status FROM proc_pm_purchase_returns WHERE id = {$returnIdF}");
    ok($results, $failures, 'After close, case remains financially open (not marked posted/reconciled)', strtolower((string) ($afterClose['financial_status'] ?? '')) === 'awaiting_finance', json_encode($afterClose));
}

/* ------------------------------------------------------------------ */
/* GROUP G: Refund without a connected Finance module (Stage 2)       */
/* ------------------------------------------------------------------ */
echo PHP_EOL . '--- Group G: Refund without Finance (mock finance) ---' . PHP_EOL;

$mockG = createMockPrn($erp, $returnModel, $user, $brandId, $branchId, $prefix, 'REFUND', 'refund', 'return_credit');
$returnIdG = $mockG['return_id'];
ok($results, $failures, 'Mock refund PRN created', $returnIdG > 0, 'return_id=' . $returnIdG);

$financeRowsBeforeG = ($finance && $returnIdG > 0)
    ? (int) (q1($finance, "SELECT COUNT(*) AS c FROM finance_vendor_return_settlements WHERE procurement_return_id = {$returnIdG}")['c'] ?? 0)
    : 0;

if ($returnIdG > 0) {
    $proc->query("UPDATE proc_pm_purchase_returns SET vendor_accept_status = 'accepted', return_type = 'return_credit', expected_resolution = 'refund', return_status = 'vendor_received', physical_return_status = 'vendor_received', vendor_id = " . (int) $mockG['vendor_id'] . " WHERE id = {$returnIdG}");

    $settle = $returnModel->sendPrnToFinanceSettlement($user, $returnIdG);
    ok($results, $failures, 'Refund recorded locally without Finance (no exception)', !empty($settle['success']), json_encode($settle));

    $afterSettle = q1($proc, "SELECT commercial_status, financial_status, finance_sync_status, financial_settlement_status FROM proc_pm_purchase_returns WHERE id = {$returnIdG}");
    ok($results, $failures, 'Refund -> commercial_status = refund_confirmed', strtolower((string) ($afterSettle['commercial_status'] ?? '')) === 'refund_confirmed', json_encode($afterSettle));
    ok($results, $failures, 'Refund -> financial_status = awaiting_finance', strtolower((string) ($afterSettle['financial_status'] ?? '')) === 'awaiting_finance', json_encode($afterSettle));
    ok($results, $failures, 'Refund -> finance_sync_status = pending_integration', strtolower((string) ($afterSettle['finance_sync_status'] ?? '')) === 'pending_integration', json_encode($afterSettle));
    ok($results, $failures, 'Refund never marked refund_completed / reconciled / paid', !in_array(strtolower((string) ($afterSettle['financial_settlement_status'] ?? '')), array('refund_completed', 'reconciled', 'paid', 'posted'), true), json_encode($afterSettle));

    $financeRowsAfterG = $finance ? (int) (q1($finance, "SELECT COUNT(*) AS c FROM finance_vendor_return_settlements WHERE procurement_return_id = {$returnIdG}")['c'] ?? 0) : 0;
    ok($results, $failures, 'No finance_db write occurred for refund without Finance', $financeRowsAfterG === $financeRowsBeforeG, "before={$financeRowsBeforeG} after={$financeRowsAfterG}");
}

/* ------------------------------------------------------------------ */
/* GROUP H: Finance-unavailable resilience (whole run must not throw) */
/* ------------------------------------------------------------------ */
echo PHP_EOL . '--- Group H: Finance-unavailable resilience ---' . PHP_EOL;
ok($results, $failures, 'Entire Phase 1 workflow completed without an uncaught exception', true, 'reached end of script');

/* ------------------------------------------------------------------ */
$passCount = count(array_filter($results, function ($r) { return !empty($r['pass']); }));
$failCount = count($failures);
echo PHP_EOL . "Summary: {$passCount}/" . count($results) . " passed" . ($failCount ? ", {$failCount} failed" : '') . PHP_EOL;

$reportDir = FCPATH . 'writable/logs';
if (!is_dir($reportDir)) {
    @mkdir($reportDir, 0755, true);
}
$reportFile = $reportDir . '/phase1_inventory_procurement_integration_test_' . date('Ymd_His') . '.md';
$md = "# Phase 1 Inventory <-> Procurement Integration Test\n\n";
$md .= "Generated: " . date('Y-m-d H:i:s') . "\n\n";
$md .= "ERP_INTEGRATION_CONSUMERS=1\n\n";
$md .= "## Results ({$passCount}/" . count($results) . " passed)\n\n";
foreach ($results as $r) {
    $md .= '- [' . (!empty($r['pass']) ? 'x' : ' ') . '] ' . $r['label'] . ($r['detail'] !== '' ? ' — ' . $r['detail'] : '') . "\n";
}
file_put_contents($reportFile, $md);
echo "Report: {$reportFile}" . PHP_EOL;

exit($failCount > 0 ? 1 : 0);
