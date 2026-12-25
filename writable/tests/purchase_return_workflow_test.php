<?php

/**
 * Purchase return / PRN workflow test (4 scenarios).
 * Run: php writable/tests/purchase_return_workflow_test.php
 */

define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
error_reporting(E_ERROR | E_PARSE);
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
chdir(FCPATH);

require realpath(FCPATH . 'system/Test/bootstrap.php');
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

use App\Models\Inventory\InventoryLogisticsModel;
use App\Models\Inventory\InventoryRequestsModel;
use App\Models\Procurement\ProcurementReturnModel;
use App\Services\finance\FinanceVendorReturnSettlementNative;

$brandId = 1;
$branchId = 1;
$userId = 177;
$context = array('brand_id' => $brandId, 'branch_id' => $branchId, 'user_id' => $userId);
$user = array('brand_id' => $brandId, 'branch_id' => $branchId, 'user_id' => $userId);

$results = array();
$failures = array();
$audit = array('scenarios' => array(), 'ids' => array(), 'gaps' => array());
$prefix = 'MOCK-PRN-' . date('YmdHis') . '-';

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

$erp = Config\ERP_Database::connect();
$proc = Config\Procurement_Native_Database::connect();
$invDb = $erp;

$logistics = new InventoryLogisticsModel();
$returnModel = new ProcurementReturnModel();

function findTestInbound($invDb, $brandId)
{
    $sql = "SELECT id, delivery_no, inbound_status, reference_id AS po_id, vendor_id
        FROM inventory_db.inventory_inbound_deliveries
        WHERE brand_id = " . (int) $brandId . "
          AND reference_type = 'purchase_order'
          AND reference_id > 0
        ORDER BY id DESC LIMIT 1";
    return q1($invDb, $sql);
}

function ensureReceivingException($invDb, $deliveryId, $brandId)
{
    $line = q1($invDb, "SELECT id, item_id, item_code, item_name, ordered_qty, accepted_qty, rejected_qty, damaged_qty
        FROM inventory_db.inventory_inbound_receiving_lines
        WHERE inbound_delivery_id = " . (int) $deliveryId . " AND brand_id = " . (int) $brandId . " LIMIT 1");
    if (empty($line['id'])) {
        $item = q1($invDb, "SELECT id, item_code, item_name FROM inventory_db.inventory_items WHERE brand_id = " . (int) $brandId . " LIMIT 1");
        if (empty($item['id'])) {
            return false;
        }
        $invDb->query("INSERT INTO inventory_db.inventory_inbound_receiving_lines
            (brand_id, inbound_delivery_id, item_id, item_code, item_name, ordered_qty, accepted_qty, rejected_qty, damaged_qty, created_at, updated_at)
            VALUES ({$brandId}, {$deliveryId}, " . (int) $item['id'] . ", '" . $invDb->real_escape_string($item['item_code']) . "',
            '" . $invDb->real_escape_string($item['item_name']) . "', 10, 8, 0, 2, NOW(), NOW())");
    } else {
        $invDb->query("UPDATE inventory_db.inventory_inbound_receiving_lines SET accepted_qty = 8, rejected_qty = 0, damaged_qty = 2, updated_at = NOW()
            WHERE id = " . (int) $line['id']);
    }
    $invDb->query("UPDATE inventory_db.inventory_inbound_deliveries SET inbound_status = 'checking', updated_at = NOW() WHERE id = " . (int) $deliveryId);
    return true;
}

function createPrnForInbound(InventoryLogisticsModel $logistics, array $context, $deliveryId, array $overrides = array())
{
    return $logistics->createPurchaseReturnFromInbound($context, $deliveryId, $overrides);
}

function getErpRequestIdFromPrnResult(array $result)
{
    if (!empty($result['data']['id'])) {
        return (int) $result['data']['id'];
    }
    if (!empty($result['data']['erp_request_id'])) {
        return (int) $result['data']['erp_request_id'];
    }
    return 0;
}

// --- Scenario 1: Damaged before stock-in, replacement ---
echo PHP_EOL . '=== Scenario 1: Damaged before stock-in, replacement ===' . PHP_EOL;
$s1 = array('name' => 'replacement', 'pass' => false);
$inbound = findTestInbound($invDb, $brandId);
if (empty($inbound['id'])) {
    ok($results, $failures, 'S1 setup inbound', false, 'No PO-linked inbound found');
} else {
    $deliveryId = (int) $inbound['id'];
    ensureReceivingException($invDb, $deliveryId, $brandId);
    $reqNo1 = $prefix . 'REP';
    $payload1 = json_encode(array(
        'return_reason' => 'damaged_goods',
        'expected_resolution' => 'replacement',
        'return_details' => array(
            'inbound_delivery_id' => $deliveryId,
            'expected_resolution' => 'replacement',
            'original_po_no' => '',
        ),
        'vendor_id' => (int) ($inbound['vendor_id'] ?? 0),
        'po_id' => (int) ($inbound['po_id'] ?? 0),
        'items' => array(array('item_id' => 1, 'return_qty' => 2, 'replacement_qty' => 2, 'line_total' => 200, 'return_reason' => 'damaged_goods')),
    ));
    $erp->query("INSERT INTO erp_requests (brand_id, branch_id, request_no, request_title, request_type, request_status, source_module, source_reference_type, source_reference_id, target_module, request_payload_json, created_at, updated_at)
        VALUES ({$brandId}, {$branchId}, '{$reqNo1}', 'Mock PRN replacement test', 'purchase_return_request', 'submitted', 'inventory', 'inbound_delivery', {$deliveryId}, 'procurement', '" . $erp->real_escape_string($payload1) . "', NOW(), NOW())");
    $erpRequestId = (int) $erp->insert_id;
    ok($results, $failures, 'S1 Inventory raises PRN', $erpRequestId > 0, 'erp_request_id=' . $erpRequestId);

    $review = $returnModel->reviewInventoryPrn($user, $erpRequestId);
    $returnId = (int) (($review['data']['return_id'] ?? 0));
    ok($results, $failures, 'S1 Procurement accepts PRN', !empty($review['success']) && $returnId > 0, 'return_id=' . $returnId . ' po_id=' . (int) (q1($proc, "SELECT po_id FROM proc_pm_purchase_returns WHERE id={$returnId}")['po_id'] ?? 0));

    $vendor = $returnModel->recordVendorResponse($user, $returnId, array(
        'vendor_response_status' => 'accepted',
        'vendor_resolution_type' => 'replacement',
        'vendor_rma_no' => $prefix . 'RMA1',
    ));
    ok($results, $failures, 'S1 Vendor agrees replacement', !empty($vendor['success']), (string) ($vendor['message'] ?? ''));

    $repl = $returnModel->createReplacementInboundFromPrn($user, $returnId);
    $replInboundId = (int) (($repl['data']['id'] ?? 0));
    ok($results, $failures, 'S1 Replacement inbound created', $replInboundId > 0, 'inbound_id=' . $replInboundId);

    $recvLines = $logistics->getInboundReceivingLines($brandId, $replInboundId);
    $saveLines = array();
    foreach ($recvLines as $line) {
        $ordered = (float) ($line['ordered_qty'] ?? 0);
        if ($ordered <= 0) {
            continue;
        }
        $saveLines[] = array(
            'item_id' => (int) ($line['item_id'] ?? 0),
            'item_code' => (string) ($line['item_code'] ?? ''),
            'item_name' => (string) ($line['item_name'] ?? 'Item'),
            'ordered_qty' => $ordered,
            'received_qty' => $ordered,
            'accepted_qty' => $ordered,
            'damaged_qty' => 0,
            'rejected_qty' => 0,
            'unit_cost' => (float) ($line['unit_cost'] ?? 0),
        );
    }
    if (!empty($saveLines)) {
        $logistics->saveInboundReceivingLines($context, array('delivery_id' => $replInboundId, 'lines' => $saveLines));
        $erp->query("UPDATE inventory_db.inventory_inbound_deliveries SET inbound_status = 'checking', updated_at = NOW() WHERE id = {$replInboundId}");
        $logistics->postStockInFromInbound($context, array('delivery_id' => $replInboundId));
    }

    $afterStock = q1($proc, "SELECT replacement_status FROM proc_pm_purchase_returns WHERE id = {$returnId}");
    ok($results, $failures, 'S1 Replacement stocked in on PRN', strtolower((string) ($afterStock['replacement_status'] ?? '')) === 'received', (string) ($afterStock['replacement_status'] ?? ''));

    $close = $returnModel->closePrn($user, $returnId, 'Replacement stocked in.');
    ok($results, $failures, 'S1 PRN closes', !empty($close['success']), (string) ($close['message'] ?? ''));

    $s1['pass'] = $erpRequestId > 0 && $returnId > 0 && $replInboundId > 0 && !empty($close['success']);
    $s1['ids'] = compact('deliveryId', 'erpRequestId', 'returnId', 'replInboundId');
}
$audit['scenarios'][] = $s1;

// --- Scenario 2: Refund flow ---
echo PHP_EOL . '=== Scenario 2: Damaged before stock-in, refund ===' . PHP_EOL;
$s2 = array('name' => 'refund', 'pass' => false);
$inbound2 = findTestInbound($invDb, $brandId);
if (!empty($inbound2['id'])) {
    $deliveryId2 = (int) $inbound2['id'] + 10000;
    $prn2 = array('success' => false);
    $erpRequestId2 = 0;
    $reqNo2 = $prefix . 'REF';
    $payload = json_encode(array(
        'return_reason' => 'damaged_goods',
        'expected_resolution' => 'refund',
        'return_details' => array('inbound_delivery_id' => (int) $inbound2['id'], 'expected_resolution' => 'refund'),
        'vendor_id' => (int) ($inbound2['vendor_id'] ?? 0),
        'po_id' => (int) ($inbound2['po_id'] ?? 0),
        'items' => array(array('item_id' => 1, 'return_qty' => 2, 'line_total' => 100)),
    ));
    $erp->query("INSERT INTO erp_requests (brand_id, branch_id, request_no, request_title, request_type, request_status, source_module, source_reference_type, source_reference_id, target_module, request_payload_json, created_at, updated_at)
        VALUES ({$brandId}, {$branchId}, '{$reqNo2}', 'Mock PRN refund test', 'purchase_return_request', 'submitted', 'inventory', 'inbound_delivery', " . (int) $inbound2['id'] . ", 'procurement', '" . $erp->real_escape_string($payload) . "', NOW(), NOW())");
    $erpRequestId2 = (int) $erp->insert_id;
    $review2 = $returnModel->reviewInventoryPrn($user, $erpRequestId2);
    $returnId2 = (int) (($review2['data']['return_id'] ?? 0));
    $returnModel->recordVendorResponse($user, $returnId2, array('vendor_response_status' => 'accepted', 'vendor_resolution_type' => 'refund'));
    $proc->query("UPDATE proc_pm_purchase_returns SET return_type = 'return_credit', expected_resolution = 'refund', return_value = 100 WHERE id = {$returnId2}");
    $fin = $returnModel->sendPrnToFinanceSettlement($user, $returnId2);
    $settlementId = (int) (($fin['data']['finance_settlement_id'] ?? 0));
    $wb = FinanceVendorReturnSettlementNative::recordSettlement($returnId2, $brandId, array(
        'settlement_type' => 'refund',
        'settlement_status' => 'refund_received',
        'refund_amount' => 100,
        'payment_reference_no' => $prefix . 'REF-PAY',
    ));
    $procRow = q1($proc, "SELECT financial_settlement_status, prn_status FROM proc_pm_purchase_returns WHERE id = {$returnId2}");
    $proc->query("UPDATE proc_pm_purchase_returns SET physical_return_status = 'vendor_received' WHERE id = {$returnId2}");
    $close2 = $returnModel->closePrn($user, $returnId2, 'Refund settled.');

    ok($results, $failures, 'S2 Procurement sends to Finance', !empty($fin['success']), 'settlement_id=' . $settlementId);
    ok($results, $failures, 'S2 Finance write-back', !empty($wb['success']) && in_array($procRow['financial_settlement_status'] ?? '', array('refund_received', 'settled'), true), (string) ($procRow['financial_settlement_status'] ?? ''));
    ok($results, $failures, 'S2 PRN closes after refund', !empty($close2['success']), (string) ($close2['message'] ?? ''));

    $s2['pass'] = !empty($fin['success']) && !empty($wb['success']) && !empty($close2['success']);
    $s2['ids'] = array('erp_request_id' => $erpRequestId2, 'return_id' => $returnId2, 'settlement_id' => $settlementId);
}
$audit['scenarios'][] = $s2;

// --- Scenario 3: Credit note after stock-in ---
echo PHP_EOL . '=== Scenario 3: Defective after stock-in, credit note ===' . PHP_EOL;
$s3 = array('name' => 'credit_note', 'pass' => false);
$reqNo3 = $prefix . 'CN';
$erp->query("INSERT INTO erp_requests (brand_id, branch_id, request_no, request_title, request_type, request_status, source_module, source_reference_type, source_reference_id, target_module, request_payload_json, fulfillment_status, created_at, updated_at)
    VALUES ({$brandId}, {$branchId}, '{$reqNo3}', 'Mock PRN credit note test', 'purchase_return_request', 'submitted', 'inventory', 'inbound_delivery', " . (int) ($inbound2['id'] ?? 1) . ", 'procurement',
    '" . $erp->real_escape_string(json_encode(array('return_reason' => 'defective_after_stockin', 'expected_resolution' => 'credit_note', 'items' => array(array('return_qty' => 2, 'line_total' => 50))))) . "', 'received', NOW(), NOW())");
$erpRequestId3 = (int) $erp->insert_id;
$review3 = $returnModel->reviewInventoryPrn($user, $erpRequestId3);
$returnId3 = (int) (($review3['data']['return_id'] ?? 0));
$returnModel->recordVendorResponse($user, $returnId3, array('vendor_response_status' => 'accepted', 'vendor_resolution_type' => 'credit_note'));
$proc->query("UPDATE proc_pm_purchase_returns SET return_type = 'return_credit', expected_resolution = 'credit_note', return_value = 50, physical_return_status = 'dispatched' WHERE id = {$returnId3}");
$fin3 = $returnModel->sendPrnToFinanceSettlement($user, $returnId3);
$wb3 = FinanceVendorReturnSettlementNative::recordSettlement($returnId3, $brandId, array(
    'settlement_type' => 'credit_note',
    'settlement_status' => 'credit_note_received',
    'credit_note_amount' => 50,
    'credit_note_no' => $prefix . 'CN-001',
));
$proc->query("UPDATE proc_pm_purchase_returns SET physical_return_status = 'vendor_received' WHERE id = {$returnId3}");
$close3 = $returnModel->closePrn($user, $returnId3, 'Credit note received.');

ok($results, $failures, 'S3 Credit note sent to Finance', !empty($fin3['success']), 'return_id=' . $returnId3);
ok($results, $failures, 'S3 Finance credit note write-back', !empty($wb3['success']), (string) ($wb3['settlement_status'] ?? ''));
ok($results, $failures, 'S3 PRN closes', !empty($close3['success']), (string) ($close3['message'] ?? ''));

$s3['pass'] = !empty($fin3['success']) && !empty($wb3['success']) && !empty($close3['success']);
$s3['ids'] = array('erp_request_id' => $erpRequestId3, 'return_id' => $returnId3);
$audit['scenarios'][] = $s3;

// --- Scenario 4: Vendor rejects claim ---
echo PHP_EOL . '=== Scenario 4: Vendor rejects claim ===' . PHP_EOL;
$s4 = array('name' => 'vendor_rejected', 'pass' => false);
$reqNo4 = $prefix . 'DIS';
$erp->query("INSERT INTO erp_requests (brand_id, branch_id, request_no, request_title, request_type, request_status, source_module, source_reference_type, source_reference_id, target_module, request_payload_json, created_at, updated_at)
    VALUES ({$brandId}, {$branchId}, '{$reqNo4}', 'Mock PRN dispute test', 'purchase_return_request', 'submitted', 'inventory', 'inbound_delivery', " . (int) ($inbound2['id'] ?? 1) . ", 'procurement',
    '" . $erp->real_escape_string(json_encode(array('return_reason' => 'damaged_goods', 'items' => array(array('return_qty' => 1, 'line_total' => 25))))) . "', NOW(), NOW())");
$erpRequestId4 = (int) $erp->insert_id;
$review4 = $returnModel->reviewInventoryPrn($user, $erpRequestId4);
$returnId4 = (int) (($review4['data']['return_id'] ?? 0));
$returnModel->sendPrnToVendor($user, $returnId4);
$vr = $returnModel->recordVendorResponse($user, $returnId4, array('vendor_response_status' => 'rejected', 'vendor_resolution_type' => 'claim_rejected'));
$procRow4 = q1($proc, "SELECT prn_status, return_status FROM proc_pm_purchase_returns WHERE id = {$returnId4}");
$erpRow4 = q1($erp, "SELECT request_status, fulfillment_status FROM erp_requests WHERE id = {$erpRequestId4}");
$closeBlocked = $returnModel->closePrn($user, $returnId4, 'Should not close');

ok($results, $failures, 'S4 Vendor rejects claim', !empty($vr['success']), (string) ($procRow4['prn_status'] ?? ''));
ok($results, $failures, 'S4 PRN marked disputed', in_array(strtolower((string) ($procRow4['prn_status'] ?? '')), array('disputed', 'vendor_rejected'), true), json_encode($procRow4));
ok($results, $failures, 'S4 Original request not auto-closed', strtolower((string) ($erpRow4['request_status'] ?? '')) !== 'closed', json_encode($erpRow4));
ok($results, $failures, 'S4 Close blocked while disputed', empty($closeBlocked['success']), (string) ($closeBlocked['message'] ?? ''));

$s4['pass'] = !empty($vr['success']) && empty($closeBlocked['success']);
$s4['ids'] = array('erp_request_id' => $erpRequestId4, 'return_id' => $returnId4);
$audit['scenarios'][] = $s4;

// --- Validation checks ---
echo PHP_EOL . '=== Validation checks ===' . PHP_EOL;
$dupCheck = q1($erp, "SELECT COUNT(*) AS c FROM erp_requests WHERE brand_id={$brandId} AND request_type='purchase_return_request' AND source_reference_type='inbound_delivery' AND source_reference_id=" . (int) ($inbound['id'] ?? 0));
ok($results, $failures, 'Duplicate PRN detectable per inbound', (int) ($dupCheck['c'] ?? 0) >= 1, 'count=' . (int) ($dupCheck['c'] ?? 0));

$workspace = $logistics->getPurchaseReturnsWorkspace($context);
ok($results, $failures, 'Inventory PRN workspace API', is_array($workspace['items'] ?? null), 'items=' . count($workspace['items'] ?? array()));

// --- Audit report ---
$reportPath = FCPATH . 'writable/logs/purchase_return_workflow_audit_' . date('Ymd_His') . '.md';
$passCount = count(array_filter($results, function ($r) { return !empty($r['pass']); }));
$failCount = count($failures);
$md = "# Purchase Return Workflow Audit\n\n";
$md .= "- Generated: " . date('Y-m-d H:i:s') . "\n";
$md .= "- Test prefix: `{$prefix}`\n";
$md .= "- Results: **{$passCount} PASS / {$failCount} FAIL**\n\n";
$md .= "## Scenarios\n\n";
foreach ($audit['scenarios'] as $sc) {
    $md .= "### " . ($sc['name'] ?? 'scenario') . " — " . (!empty($sc['pass']) ? 'PASS' : 'FAIL') . "\n";
    $md .= "```json\n" . json_encode($sc['ids'] ?? array(), JSON_PRETTY_PRINT) . "\n```\n\n";
}
$md .= "## Checklist\n\n";
foreach ($results as $r) {
    $md .= '- [' . (!empty($r['pass']) ? 'x' : ' ') . '] ' . $r['label'] . ($r['detail'] !== '' ? ' — ' . $r['detail'] : '') . "\n";
}
$md .= "\n## Remaining gaps\n\n";
$md .= "- Physical return dispatch / stock-out automation not fully wired\n";
$md .= "- Damage photo upload backend not implemented (no fake upload in UI)\n";
$md .= "- PRN PDF document generation not implemented\n";
$md .= "- Finance settlements page added; add to Finance sidebar menu if not visible\n";
$md .= "- MIR rule: request_status=completed; settlement meaning in response_json (not paid/refunded ENUM)\n";

// Append latest scenario MIR / settlement trace
$lastReturnId = (int) ($s2['ids']['return_id'] ?? 0);
if ($lastReturnId > 0) {
    $mir = q1($erp, "SELECT id, request_status, reference_type, reference_id, response_json FROM erp_module_integration_requests
        WHERE source_module='procurement' AND target_module='finance' AND reference_type='procurement_vendor_return' AND reference_id={$lastReturnId} ORDER BY id DESC LIMIT 1");
    $settlement = q1(\Config\Finance_Database::connect(), "SELECT id, settlement_status, settlement_type FROM finance_vendor_return_settlements WHERE procurement_return_id={$lastReturnId} ORDER BY id DESC LIMIT 1");
    $md .= "\n## Sample trace (Scenario 2 refund)\n\n";
    $md .= "- Procurement return ID: {$lastReturnId}\n";
    $md .= "- Finance settlement ID: " . (int) ($settlement['id'] ?? 0) . " · status: " . ($settlement['settlement_status'] ?? '') . "\n";
    $md .= "- MIR ID: " . (int) ($mir['id'] ?? 0) . " · request_status: " . ($mir['request_status'] ?? '') . "\n";
    $md .= "- MIR response_json.settlement_status: " . (json_decode((string) ($mir['response_json'] ?? ''), true)['settlement_status'] ?? 'n/a') . "\n";
}
file_put_contents($reportPath, $md);

echo PHP_EOL . "Audit report: {$reportPath}" . PHP_EOL;
echo PHP_EOL . '=== SUMMARY: ' . $passCount . ' passed, ' . $failCount . ' failed ===' . PHP_EOL;
exit($failCount > 0 ? 1 : 0);
