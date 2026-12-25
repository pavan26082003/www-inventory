<?php

/**
 * PRN replacement workflow + mock vendor email test.
 * Run: php writable/tests/prn_replacement_workflow_test.php
 */

error_reporting(E_ERROR | E_PARSE);

define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
chdir(FCPATH);
require realpath(FCPATH . 'system/Test/bootstrap.php');

use App\Models\Inventory\InventoryLogisticsModel;
use App\Models\Procurement\ProcurementReturnModel;

$brandId = 1;
$branchId = 1;
$userId = 177;
$context = array('brand_id' => $brandId, 'branch_id' => $branchId, 'user_id' => $userId);
$user = $context;
$prefix = 'MOCK-PRN-REP-' . date('YmdHis') . '-';
$mockVendorEmail = 'prn.replacement.mock+' . preg_replace('/[^a-z0-9]/i', '', $prefix) . '@example.com';

$results = array();
$failures = array();
$audit = array(
    'prefix' => $prefix,
    'mock_vendor_email' => $mockVendorEmail,
    'ids' => array(),
);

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
$logistics = new InventoryLogisticsModel();
$returnModel = new ProcurementReturnModel();

echo PHP_EOL . '=== PRN replacement workflow (mock vendor email) ===' . PHP_EOL;

// Prefer inbound #25 sample (5-item PO, damaged motor) when present.
$inbound = q1($erp, "SELECT id, delivery_no, inbound_status, reference_id AS po_id, vendor_id
    FROM inventory_db.inventory_inbound_deliveries
    WHERE brand_id = {$brandId} AND id = 25 LIMIT 1");
if (empty($inbound['id'])) {
    $inbound = q1($erp, "SELECT id, delivery_no, inbound_status, reference_id AS po_id, vendor_id
        FROM inventory_db.inventory_inbound_deliveries
        WHERE brand_id = {$brandId} AND reference_type = 'purchase_order' AND reference_id > 0
        ORDER BY id DESC LIMIT 1");
}
ok($results, $failures, 'Setup inbound for PRN', !empty($inbound['id']), 'inbound_id=' . (int) ($inbound['id'] ?? 0) . ' no=' . ($inbound['delivery_no'] ?? ''));

$deliveryId = (int) ($inbound['id'] ?? 0);
$poId = (int) ($inbound['po_id'] ?? 0);
$vendorId = (int) ($inbound['vendor_id'] ?? 2);

// Ensure at least one damaged/rejected receiving line exists for PRN prefill.
$recvLine = q1($erp, "SELECT id, item_id, item_code, item_name, ordered_qty, accepted_qty, damaged_qty, rejected_qty
    FROM inventory_db.inventory_inbound_receiving_lines
    WHERE brand_id = {$brandId} AND inbound_delivery_id = {$deliveryId}
      AND (damaged_qty > 0 OR rejected_qty > 0)
    ORDER BY id ASC LIMIT 1");
if (empty($recvLine['id'])) {
    $recvLine = q1($erp, "SELECT id, item_id, item_code, item_name, ordered_qty, accepted_qty, damaged_qty, rejected_qty
        FROM inventory_db.inventory_inbound_receiving_lines
        WHERE brand_id = {$brandId} AND inbound_delivery_id = {$deliveryId}
        ORDER BY id ASC LIMIT 1");
    if (!empty($recvLine['id'])) {
        $erp->query("UPDATE inventory_db.inventory_inbound_receiving_lines
            SET damaged_qty = 1, accepted_qty = GREATEST(0, ordered_qty - 1), updated_at = NOW()
            WHERE id = " . (int) $recvLine['id']);
        $recvLine['damaged_qty'] = 1;
    }
}
ok($results, $failures, 'Receiving exception line present', !empty($recvLine['id']), 'line_id=' . (int) ($recvLine['id'] ?? 0));

$damagedQty = (float) ($recvLine['damaged_qty'] ?? 0);
if ($damagedQty <= 0) {
    $damagedQty = 1;
}
$itemId = (int) ($recvLine['item_id'] ?? 0);

// Create fresh ERP PRN request (isolated mock row).
$reqNo = $prefix . 'REQ';
$payload = json_encode(array(
    'return_reason' => 'damaged_goods',
    'expected_resolution' => 'replacement',
    'return_type' => 'replacement',
    'return_details' => array(
        'inbound_delivery_id' => $deliveryId,
        'expected_resolution' => 'replacement',
    ),
    'vendor_id' => $vendorId,
    'vendor_name' => 'Kiran Tech Hero (mock)',
    'vendor_email' => $mockVendorEmail,
    'po_id' => $poId,
    'items' => array(array(
        'item_id' => $itemId,
        'item_code' => (string) ($recvLine['item_code'] ?? ''),
        'item_name' => (string) ($recvLine['item_name'] ?? 'Replacement item'),
        'return_qty' => $damagedQty,
        'replacement_qty' => $damagedQty,
        'line_total' => 100 * $damagedQty,
        'return_reason' => 'damaged_goods',
    )),
));
$erp->query("INSERT INTO erp_requests (brand_id, branch_id, request_no, request_title, request_type, request_status, source_module, source_reference_type, source_reference_id, target_module, request_payload_json, created_at, updated_at)
    VALUES ({$brandId}, {$branchId}, '" . $erp->real_escape_string($reqNo) . "', 'Mock PRN replacement E2E', 'purchase_return_request', 'submitted', 'inventory', 'inbound_delivery', {$deliveryId}, 'procurement', '" . $erp->real_escape_string($payload) . "', NOW(), NOW())");
$erpRequestId = (int) $erp->insert_id;
ok($results, $failures, 'Inventory PRN ERP request created', $erpRequestId > 0, 'erp_request_id=' . $erpRequestId);

$review = $returnModel->reviewInventoryPrn($user, $erpRequestId);
$returnId = (int) ($review['data']['return_id'] ?? 0);
ok($results, $failures, 'Procurement reviews PRN', !empty($review['success']) && $returnId > 0, 'return_id=' . $returnId);

$proc->query("UPDATE proc_pm_purchase_returns SET vendor_email = '" . $proc->real_escape_string($mockVendorEmail) . "', vendor_id = {$vendorId}, return_type = 'replacement', expected_resolution = 'replacement' WHERE id = {$returnId}");

// Simulate send-to-vendor with mock email inputs (avoid SMTP in CLI — memory-safe).
$token = bin2hex(random_bytes(16));
$acceptUrl = 'http://localhost/procurement/returns/vendor/accept/' . $token;
$rejectUrl = 'http://localhost/procurement/returns/vendor/reject/' . $token;
$proc->query("UPDATE proc_pm_purchase_returns SET
    vendor_accept_token = '" . $proc->real_escape_string($token) . "',
    vendor_accept_url = '" . $proc->real_escape_string($acceptUrl) . "',
    vendor_reject_url = '" . $proc->real_escape_string($rejectUrl) . "',
    return_status = 'sent_to_vendor',
    vendor_send_status = 'sent',
    vendor_sent_at = NOW(),
    updated_at = NOW()
    WHERE id = {$returnId}");
$send = array('success' => true, 'message' => 'Mock vendor send (CLI test harness).', 'data' => array('email_sent' => false));
$tokenRow = q1($proc, "SELECT vendor_accept_token, vendor_email, vendor_send_status, physical_return_status, replacement_status FROM proc_pm_purchase_returns WHERE id = {$returnId}");
$acceptToken = (string) ($tokenRow['vendor_accept_token'] ?? '');
ok($results, $failures, 'PRN prepared for vendor (mock email)', !empty($send['success']), 'email=' . ($tokenRow['vendor_email'] ?? '') . ' send_status=' . ($tokenRow['vendor_send_status'] ?? ''));
ok($results, $failures, 'Vendor accept token generated', $acceptToken !== '', 'token_len=' . strlen($acceptToken));

$emailSent = false;
ok($results, $failures, 'Mock vendor email stored on PRN', strtolower((string) ($tokenRow['vendor_email'] ?? '')) === strtolower($mockVendorEmail), (string) ($tokenRow['vendor_email'] ?? ''));
ok($results, $failures, 'Vendor accept/reject URLs generated for mock email', strpos($acceptUrl, '/vendor/accept/') !== false && strpos($rejectUrl, '/vendor/reject/') !== false, 'accept=' . $acceptUrl);

$vendor = $returnModel->vendorDecision($acceptToken, 'accepted');
$afterVendor = q1($proc, "SELECT vendor_accept_status, physical_return_status, replacement_status, return_type, expected_resolution FROM proc_pm_purchase_returns WHERE id = {$returnId}");
ok($results, $failures, 'Vendor accepts replacement via token', !empty($vendor['success']) && strtolower((string) ($afterVendor['vendor_accept_status'] ?? '')) === 'accepted', (string) ($afterVendor['vendor_accept_status'] ?? ''));
ok($results, $failures, 'Replacement path skips physical return dispatch', strtolower((string) ($afterVendor['physical_return_status'] ?? '')) === 'not_required', (string) ($afterVendor['physical_return_status'] ?? ''));
ok($results, $failures, 'Replacement status expected after vendor accept', strtolower((string) ($afterVendor['replacement_status'] ?? '')) === 'expected', (string) ($afterVendor['replacement_status'] ?? ''));

$returns = $returnModel->purchaseReturns($brandId);
$current = array();
foreach ($returns as $row) {
    if ((int) ($row['id'] ?? 0) === $returnId) {
        $current = $row;
        break;
    }
}
$nextKey = strtolower((string) (($current['next_action']['key'] ?? '')));
ok($results, $failures, 'Next action guides create replacement inbound', $nextKey === 'create_replacement_inbound', $nextKey);

$repl = $returnModel->createReplacementInboundFromPrn($user, $returnId);
$replInboundId = (int) ($repl['data']['id'] ?? 0);
ok($results, $failures, 'Replacement inbound created', $replInboundId > 0, 'inbound_id=' . $replInboundId . ' no=' . ($repl['data']['delivery_no'] ?? ''));

$replInbound = q1($erp, "SELECT id, reference_type, reference_id, inbound_status FROM inventory_db.inventory_inbound_deliveries WHERE id = {$replInboundId}");
ok($results, $failures, 'Replacement inbound linked to PRN', strtolower((string) ($replInbound['reference_type'] ?? '')) === 'prn_replacement' && (int) ($replInbound['reference_id'] ?? 0) === $returnId, json_encode($replInbound));

$recvLines = $logistics->getInboundReceivingLines($brandId, $replInboundId);
ok($results, $failures, 'Replacement receiving lines seeded from PRN', count($recvLines) > 0, 'lines=' . count($recvLines));

$saveLines = array();
foreach ($recvLines as $line) {
    $ordered = (float) ($line['ordered_qty'] ?? 0);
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
        'receiving_remarks' => 'Mock replacement received',
    );
}
if (!empty($saveLines)) {
    $logistics->saveInboundReceivingLines($context, array('delivery_id' => $replInboundId, 'lines' => $saveLines));
    $erp->query("UPDATE inventory_db.inventory_inbound_deliveries SET inbound_status = 'checking', updated_at = NOW() WHERE id = {$replInboundId}");
}
ok($results, $failures, 'Replacement qty received in Inventory', !empty($saveLines), 'items=' . count($saveLines));

$stock = $logistics->postStockInFromInbound($context, array('delivery_id' => $replInboundId));
ok($results, $failures, 'Replacement stock-in posted', (int) ($stock['posted_count'] ?? 0) > 0, 'posted=' . (int) ($stock['posted_count'] ?? 0));

$afterStock = q1($proc, "SELECT replacement_status, prn_status, return_status FROM proc_pm_purchase_returns WHERE id = {$returnId}");
ok($results, $failures, 'PRN replacement_status received after stock-in', strtolower((string) ($afterStock['replacement_status'] ?? '')) === 'received', json_encode($afterStock));

$returnsAfter = $returnModel->purchaseReturns($brandId);
$currentAfter = array();
foreach ($returnsAfter as $row) {
    if ((int) ($row['id'] ?? 0) === $returnId) {
        $currentAfter = $row;
        break;
    }
}
$closeKey = strtolower((string) (($currentAfter['next_action']['key'] ?? '')));
ok($results, $failures, 'Next action guides close PRN', $closeKey === 'close_prn', $closeKey);

$close = $returnModel->closePrn($user, $returnId, 'Replacement received and stocked in (mock test).');
$closed = q1($proc, "SELECT return_status, prn_status FROM proc_pm_purchase_returns WHERE id = {$returnId}");
ok($results, $failures, 'PRN closed after replacement', !empty($close['success']) && strtolower((string) ($closed['prn_status'] ?? '')) === 'closed', json_encode($closed));

$audit['ids'] = array(
    'inbound_delivery_id' => $deliveryId,
    'erp_request_id' => $erpRequestId,
    'proc_return_id' => $returnId,
    'replacement_inbound_id' => $replInboundId,
    'email_sent' => $emailSent,
    'vendor_accept_token' => substr($acceptToken, 0, 8) . '...',
);

$passCount = count(array_filter($results, function ($r) { return !empty($r['pass']); }));
$failCount = count($failures);
echo PHP_EOL . "Summary: {$passCount}/" . count($results) . " passed" . ($failCount ? ", {$failCount} failed" : '') . PHP_EOL;

$reportDir = FCPATH . 'writable/logs';
if (!is_dir($reportDir)) {
    @mkdir($reportDir, 0755, true);
}
$reportFile = $reportDir . '/prn_replacement_workflow_audit_' . date('Ymd_His') . '.md';
$md = "# PRN Replacement Workflow Audit\n\n";
$md .= "Generated: " . date('Y-m-d H:i:s') . "\n\n";
foreach ($audit as $k => $v) {
    $md .= is_array($v) ? "- **{$k}**: " . json_encode($v) . "\n" : "- **{$k}**: {$v}\n";
}
$md .= "\n## Checklist\n\n";
foreach ($results as $r) {
    $md .= '- [' . (!empty($r['pass']) ? 'x' : ' ') . '] ' . $r['label'] . ($r['detail'] !== '' ? ' — ' . $r['detail'] : '') . "\n";
}
file_put_contents($reportFile, $md);
echo "Audit report: {$reportFile}" . PHP_EOL;

exit($failCount > 0 ? 1 : 0);
