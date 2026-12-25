<?php
/**
 * Test vendor refund receipt service: schema, context, optional dry-run.
 * php writable/tests/vendor_refund_receipt_service_test.php
 */
require __DIR__ . '/../../app/Config/Finance_Database.php';
require __DIR__ . '/../../app/Config/Procurement_Native_Database.php';
require __DIR__ . '/../../system/Test/bootstrap.php';

$brandId = 1;
$service = new \App\Services\finance\FinanceVendorRefundReceiptService();

echo "=== ensureSchema ===\n";
$service->ensureSchema();
echo "OK\n";

$finance = \Config\Finance_Database::connect();
$res = $finance->query("SELECT id, procurement_return_id, settlement_type, settlement_status, refund_amount, credit_note_amount
    FROM finance_vendor_return_settlements
    WHERE brand_id = {$brandId} AND settlement_status IN ('pending','finance_review')
    ORDER BY id DESC LIMIT 1");
$row = ($res && ($r = $res->fetch_assoc())) ? $r : null;

if (!$row) {
    echo "No pending settlement to test context (OK if queue empty)\n";
    exit(0);
}

echo "\n=== context for settlement #{$row['id']} ===\n";
$ctx = $service->getSettlementContext($brandId, (int) $row['id']);
echo json_encode(array(
    'success' => $ctx['success'] ?? false,
    'prn_no' => $ctx['prn']['return_no'] ?? null,
    'suggested_amount' => $ctx['suggested_amount'] ?? null,
    'suggested_account' => $ctx['suggested_receive_to_account'] ?? null,
    'original_payment' => $ctx['original_bank_payment']['payment_request_no'] ?? null,
    'invoice_count' => count($ctx['vendor_invoices'] ?? array()),
), JSON_PRETTY_PRINT) . "\n";

$t = $finance->query("SHOW TABLES LIKE 'finance_vendor_refund_receipts'");
echo "\nfinance_vendor_refund_receipts table: " . (($t && $t->num_rows > 0) ? 'yes' : 'no') . "\n";

exit(!empty($ctx['success']) ? 0 : 1);
