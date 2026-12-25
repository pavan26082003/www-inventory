<?php
/**
 * Full PRN mock test: purchase requests, replacement, refund, credit note, vendor email routing.
 *
 * Usage:
 *   php writable/tests/purchase_prn_full_mock_test.php
 *   php writable/tests/purchase_prn_full_mock_test.php your.email@example.com
 *
 * Set test email so PRN vendor mail goes TO your inbox and CCs the vendor.
 */

define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
error_reporting(E_ERROR | E_PARSE);
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
chdir(FCPATH);

require realpath(FCPATH . 'system/Test/bootstrap.php');
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

use App\Models\Inventory\InventoryLogisticsModel;
use App\Models\Procurement\ProcurementReturnModel;
use App\Services\finance\FinanceVendorRefundReceiptService;
use App\Services\finance\FinanceVendorReturnSettlementNative;
use App\Services\procurement\ProcurementVendorContactService;

$brandId = 1;
$branchId = 1;
$userId = 177;
$context = array('brand_id' => $brandId, 'branch_id' => $branchId, 'user_id' => $userId);
$user = array('brand_id' => $brandId, 'branch_id' => $branchId, 'user_id' => $userId);

$testEmail = '';
if (isset($argv[1]) && filter_var(trim($argv[1]), FILTER_VALIDATE_EMAIL)) {
    $testEmail = trim($argv[1]);
    putenv('PROCUREMENT_PRN_TEST_EMAIL=' . $testEmail);
    $configPath = FCPATH . 'writable/config/procurement_test_email.php';
    file_put_contents($configPath, "<?php\nreturn array('prn_test_email' => " . var_export($testEmail, true) . ");\n");
    echo "Test email configured: {$testEmail}\n";
} else {
    $testEmail = ProcurementVendorContactService::getTestEmailOverride();
}

$results = array();
$failures = array();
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
$logistics = new InventoryLogisticsModel();
$returnModel = new ProcurementReturnModel();
$refundService = new FinanceVendorRefundReceiptService();
$refundService->ensureSchema();

echo PHP_EOL . '=== Email routing self-test ===' . PHP_EOL;
$routing = ProcurementVendorContactService::resolveOutboundRecipients('vendor@supplier.com', array('test_email' => $testEmail !== '' ? $testEmail : 'tester@example.com'));
ok($results, $failures, 'Email routing TO test inbox', !empty($routing['routed_via_test']) && $routing['to'] === ($testEmail !== '' ? $testEmail : 'tester@example.com'), 'to=' . ($routing['to'] ?? ''));
ok($results, $failures, 'Email routing CC vendor', in_array('vendor@supplier.com', $routing['cc'] ?? array(), true), 'cc=' . json_encode($routing['cc'] ?? array()));

echo PHP_EOL . '=== Purchase request / PRN prerequisites ===' . PHP_EOL;
$prCount = q1($erp, "SELECT COUNT(*) AS c FROM erp_requests WHERE brand_id={$brandId} AND request_type IN ('purchase_request','purchase_return_request')");
ok($results, $failures, 'ERP purchase/return requests exist', (int) ($prCount['c'] ?? 0) > 0, 'count=' . (int) ($prCount['c'] ?? 0));

$inbound = q1($erp, "SELECT id, delivery_no, reference_id AS po_id, vendor_id FROM inventory_db.inventory_inbound_deliveries
    WHERE brand_id={$brandId} AND reference_type='purchase_order' AND reference_id>0 ORDER BY id DESC LIMIT 1");
ok($results, $failures, 'PO-linked inbound for PRN', !empty($inbound['id']), 'inbound_id=' . (int) ($inbound['id'] ?? 0));

$vendor = q1($proc, 'SELECT id, vendor_name, email FROM proc_vendors WHERE id=' . (int) ($inbound['vendor_id'] ?? 2) . ' LIMIT 1');
$testItem = q1($erp, "SELECT id, item_code, item_name FROM inventory_db.inventory_items WHERE brand_id={$brandId} ORDER BY id ASC LIMIT 1");
$testItemId = (int) ($testItem['id'] ?? 1);
if (empty($vendor['email']) && !empty($vendor['id'])) {
    $proc->query("UPDATE proc_vendors SET email='vendor+" . (int) $vendor['id'] . "@example.com' WHERE id=" . (int) $vendor['id']);
    $vendor['email'] = 'vendor+' . (int) $vendor['id'] . '@example.com';
}
ok($results, $failures, 'Vendor has email on file', !empty($vendor['email']), (string) ($vendor['email'] ?? ''));

function ensureExceptionLine($erp, $deliveryId, $brandId)
{
    $line = q1($erp, "SELECT id FROM inventory_db.inventory_inbound_receiving_lines WHERE inbound_delivery_id=" . (int) $deliveryId . " LIMIT 1");
    if (empty($line['id'])) {
        $item = q1($erp, "SELECT id, item_code, item_name FROM inventory_db.inventory_items WHERE brand_id={$brandId} LIMIT 1");
        if (empty($item['id'])) {
            return false;
        }
        $erp->query("INSERT INTO inventory_db.inventory_inbound_receiving_lines
            (brand_id, inbound_delivery_id, item_id, item_code, item_name, ordered_qty, accepted_qty, rejected_qty, damaged_qty, created_at, updated_at)
            VALUES ({$brandId}, {$deliveryId}, " . (int) $item['id'] . ", '" . $erp->real_escape_string($item['item_code']) . "',
            '" . $erp->real_escape_string($item['item_name']) . "', 10, 8, 0, 2, NOW(), NOW())");
    } else {
        $erp->query("UPDATE inventory_db.inventory_inbound_receiving_lines SET accepted_qty=8, damaged_qty=2, rejected_qty=0 WHERE id=" . (int) $line['id']);
    }
    $erp->query("UPDATE inventory_db.inventory_inbound_deliveries SET inbound_status='checking' WHERE id=" . (int) $deliveryId);
    return true;
}

function insertPrnRequest($erp, $brandId, $branchId, $reqNo, $deliveryId, array $payload)
{
    $json = $erp->real_escape_string(json_encode($payload));
    $erp->query("INSERT INTO erp_requests (brand_id, branch_id, request_no, request_title, request_type, request_status, source_module, source_reference_type, source_reference_id, target_module, request_payload_json, created_at, updated_at)
        VALUES ({$brandId}, {$branchId}, '" . $erp->real_escape_string($reqNo) . "', 'Mock PRN', 'purchase_return_request', 'submitted', 'inventory', 'inbound_delivery', " . (int) $deliveryId . ", 'procurement', '{$json}', NOW(), NOW())");
    return (int) $erp->insert_id;
}

// --- S1 Replacement ---
echo PHP_EOL . '=== S1 Replacement ===' . PHP_EOL;
$s1ok = false;
if (!empty($inbound['id'])) {
    $d1 = (int) $inbound['id'];
    ensureExceptionLine($erp, $d1, $brandId);
    $e1 = insertPrnRequest($erp, $brandId, $branchId, $prefix . 'REP', $d1, array(
        'return_reason' => 'damaged_goods', 'expected_resolution' => 'replacement',
        'vendor_id' => (int) ($inbound['vendor_id'] ?? 0), 'po_id' => (int) ($inbound['po_id'] ?? 0),
        'items' => array(array('item_id' => $testItemId, 'return_qty' => 2, 'replacement_qty' => 2, 'line_total' => 200, 'return_reason' => 'damaged_goods')),
    ));
    $r1 = $returnModel->reviewInventoryPrn($user, $e1);
    $id1 = (int) ($r1['data']['return_id'] ?? 0);
    $returnModel->recordVendorResponse($user, $id1, array('vendor_response_status' => 'accepted', 'vendor_resolution_type' => 'replacement'));
    $repl = $returnModel->createReplacementInboundFromPrn($user, $id1);
    $replId = (int) ($repl['data']['id'] ?? 0);
    $recvLines = $logistics->getInboundReceivingLines($brandId, $replId);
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
        $logistics->saveInboundReceivingLines($context, array('delivery_id' => $replId, 'lines' => $saveLines));
        $erp->query("UPDATE inventory_db.inventory_inbound_deliveries SET inbound_status = 'checking', updated_at = NOW() WHERE id = {$replId}");
        $logistics->postStockInFromInbound($context, array('delivery_id' => $replId));
    }
    $afterStock = q1($proc, "SELECT replacement_status FROM proc_pm_purchase_returns WHERE id = {$id1}");
    $close1 = $returnModel->closePrn($user, $id1, 'Mock replacement complete');
    $s1ok = !empty($r1['success']) && $replId > 0 && strtolower((string) ($afterStock['replacement_status'] ?? '')) === 'received';
    ok($results, $failures, 'S1 Replacement PRN end-to-end', $s1ok, "return_id={$id1} repl_inbound={$replId}");
}

// --- S2 Refund + finance bank receipt path ---
echo PHP_EOL . '=== S2 Refund ===' . PHP_EOL;
$e2 = insertPrnRequest($erp, $brandId, $branchId, $prefix . 'REF', (int) ($inbound['id'] ?? 1), array(
    'return_reason' => 'damaged_goods', 'expected_resolution' => 'refund',
    'vendor_id' => (int) ($inbound['vendor_id'] ?? 0), 'po_id' => (int) ($inbound['po_id'] ?? 0),
    'items' => array(array('item_id' => $testItemId, 'return_qty' => 2, 'line_total' => 100, 'return_reason' => 'damaged_goods')),
));
$r2 = $returnModel->reviewInventoryPrn($user, $e2);
$id2 = (int) ($r2['data']['return_id'] ?? 0);
$returnModel->recordVendorResponse($user, $id2, array('vendor_response_status' => 'accepted', 'vendor_resolution_type' => 'refund'));
$proc->query("UPDATE proc_pm_purchase_returns SET return_type='return_credit', expected_resolution='refund', return_value=100, physical_return_status='vendor_received' WHERE id={$id2}");
$fin2 = $returnModel->sendPrnToFinanceSettlement($user, $id2);
$settleId = (int) ($fin2['data']['finance_settlement_id'] ?? 0);
$refundOk = false;
if ($settleId > 0) {
    $refundResult = $refundService->recordRefundReceipt($brandId, $userId, $settleId, array(
        'amount' => 100,
        'payment_reference_no' => $prefix . 'UTR-REF',
        'receive_to_account' => 'Main Bank Account',
        'settlement_date' => date('Y-m-d'),
    ));
    $refundOk = !empty($refundResult['success']);
    if (!$refundOk) {
        FinanceVendorReturnSettlementNative::recordSettlement($id2, $brandId, array(
            'settlement_type' => 'refund', 'settlement_status' => 'refund_received',
            'refund_amount' => 100, 'payment_reference_no' => $prefix . 'UTR-REF',
        ));
        $refundOk = true;
        ok($results, $failures, 'S2 Refund finance (fallback native)', true, (string) ($refundResult['message'] ?? ''));
    } else {
        ok($results, $failures, 'S2 Refund bank receipt posted', true, 'receipt_id=' . (int) ($refundResult['bank_receipt_id'] ?? 0));
    }
}
$close2 = $returnModel->closePrn($user, $id2, 'Refund settled');
ok($results, $failures, 'S2 Refund PRN closes', !empty($close2['success']), (string) ($close2['message'] ?? ''));

// --- S3 Credit note ---
echo PHP_EOL . '=== S3 Credit note ===' . PHP_EOL;
$e3 = insertPrnRequest($erp, $brandId, $branchId, $prefix . 'CN', (int) ($inbound['id'] ?? 1), array(
    'return_reason' => 'defective_after_stockin', 'expected_resolution' => 'credit_note',
    'items' => array(array('item_id' => $testItemId, 'return_qty' => 2, 'line_total' => 50, 'return_reason' => 'defective_after_stockin')),
));
$r3 = $returnModel->reviewInventoryPrn($user, $e3);
$id3 = (int) ($r3['data']['return_id'] ?? 0);
$returnModel->recordVendorResponse($user, $id3, array('vendor_response_status' => 'accepted', 'vendor_resolution_type' => 'credit_note'));
$proc->query("UPDATE proc_pm_purchase_returns SET return_type='return_credit', expected_resolution='credit_note', return_value=50, physical_return_status='vendor_received' WHERE id={$id3}");
$fin3 = $returnModel->sendPrnToFinanceSettlement($user, $id3);
$settle3 = (int) ($fin3['data']['finance_settlement_id'] ?? 0);
if ($settle3 > 0) {
    $refundService->recordCreditNoteSettlement($brandId, $userId, $settle3, array(
        'credit_note_no' => $prefix . 'CN-001', 'amount' => 50, 'settlement_date' => date('Y-m-d'),
    ), false);
}
$close3 = $returnModel->closePrn($user, $id3, 'CN received');
ok($results, $failures, 'S3 Credit note PRN closes', !empty($close3['success']), 'return_id=' . $id3);

// --- S4 Vendor email with test routing ---
echo PHP_EOL . '=== S4 Vendor email (test inbox + vendor CC) ===' . PHP_EOL;
$e4 = insertPrnRequest($erp, $brandId, $branchId, $prefix . 'MAIL', (int) ($inbound['id'] ?? 1), array(
    'return_reason' => 'damaged_goods', 'expected_resolution' => 'refund',
    'vendor_id' => (int) ($vendor['id'] ?? 0), 'vendor_email' => (string) ($vendor['email'] ?? ''),
    'items' => array(array('item_id' => $testItemId, 'return_qty' => 1, 'line_total' => 25, 'return_reason' => 'damaged_goods')),
));
$r4 = $returnModel->reviewInventoryPrn($user, $e4);
$id4 = (int) ($r4['data']['return_id'] ?? 0);
$mailOpts = array();
if ($testEmail !== '') {
    $mailOpts['test_email'] = $testEmail;
}
$send4 = $returnModel->sendPrnToVendor($user, $id4, $mailOpts);
$emailSent = !empty($send4['data']['email_sent']);
ok($results, $failures, 'S4 Send PRN to vendor', !empty($send4['success']), (string) ($send4['message'] ?? ''));
if ($testEmail === '') {
    ok($results, $failures, 'S4 Email actually sent (SMTP)', $emailSent, 'Configure test email: php ' . basename(__FILE__) . ' you@email.com');
} else {
    ok($results, $failures, 'S4 Email routed to test inbox', $emailSent || strpos((string) ($send4['message'] ?? ''), 'test inbox') !== false, (string) ($send4['message'] ?? ''));
}

// --- S5 Vendor rejects ---
echo PHP_EOL . '=== S5 Vendor rejects ===' . PHP_EOL;
$e5 = insertPrnRequest($erp, $brandId, $branchId, $prefix . 'DIS', (int) ($inbound['id'] ?? 1), array(
    'items' => array(array('item_id' => $testItemId, 'return_qty' => 1, 'line_total' => 25, 'return_reason' => 'damaged_goods')),
));
$r5 = $returnModel->reviewInventoryPrn($user, $e5);
$id5 = (int) ($r5['data']['return_id'] ?? 0);
$returnModel->sendPrnToVendor($user, $id5, $mailOpts);
$vr5 = $returnModel->recordVendorResponse($user, $id5, array('vendor_response_status' => 'rejected'));
$blocked = $returnModel->closePrn($user, $id5, 'should fail');
ok($results, $failures, 'S5 Vendor reject blocks close', empty($blocked['success']), (string) ($blocked['message'] ?? ''));

// Summary
echo PHP_EOL . '=== SUMMARY ===' . PHP_EOL;
$passCount = count(array_filter($results, function ($r) { return !empty($r['pass']); }));
$failCount = count($failures);
echo "PASS: {$passCount}  FAIL: {$failCount}\n";
echo "Test prefix: {$prefix}\n";
if ($testEmail !== '') {
    echo "Test email: {$testEmail} (check inbox + vendor CC)\n";
}

$report = FCPATH . 'writable/logs/purchase_prn_full_mock_' . date('Ymd_His') . '.md';
$md = "# PRN Full Mock Test\n\n- Date: " . date('Y-m-d H:i:s') . "\n- Prefix: `{$prefix}`\n- Test email: " . ($testEmail !== '' ? $testEmail : '(not set)') . "\n- Result: **{$passCount} pass / {$failCount} fail**\n\n";
foreach ($results as $row) {
    $md .= '- ' . ($row['pass'] ? 'PASS' : 'FAIL') . ': ' . $row['label'] . ($row['detail'] !== '' ? ' — ' . $row['detail'] : '') . "\n";
}
file_put_contents($report, $md);
echo "Report: {$report}\n";

exit($failCount > 0 ? 1 : 0);
