<?php
/**
 * One clean real purchase-to-pay + PRN replacement E2E test.
 *
 * Flow: Purchase request (4 lines) → Procurement → RFQ → Quotation → Finance budget
 * → PO → Vendor accept → Inbound receive → Vendor invoice → Finance payment
 * → Payment receipt email → PRN replacement → replacement inbound stock-in.
 *
 * Usage:
 *   php writable/tests/purchase_to_pay_real_e2e_test.php
 *   php writable/tests/purchase_to_pay_real_e2e_test.php your@email.com
 */

define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
chdir(FCPATH);

require realpath(FCPATH . 'system/Test/bootstrap.php');

use App\Models\Inventory\InventoryLogisticsModel;
use App\Models\Inventory\InventoryRequestsModel;
use App\Models\Procurement\ProcurementFinanceModel;
use App\Models\Procurement\ProcurementIncomingModel;
use App\Models\Procurement\ProcurementInvoiceModel;
use App\Models\Procurement\ProcurementQuotationModel;
use App\Models\Procurement\ProcurementReturnModel;
use App\Models\Procurement\ProcurementRfqModel;
use App\Services\finance\ProcurementPaymentWritebackNative;
use App\Services\procurement\ProcurementPaymentAdviceService;
use App\Services\procurement\ProcurementVendorContactService;
use CodeIgniter\HTTP\Files\UploadedFile;

$brandId = 1;
$branchId = 1;
$userId = 177;
$user = array('brand_id' => $brandId, 'branch_id' => $branchId, 'user_id' => $userId);
$context = array_merge($user, array('can_access' => true));

$testEmail = '';
if (isset($argv[1]) && filter_var(trim($argv[1]), FILTER_VALIDATE_EMAIL)) {
    $testEmail = trim($argv[1]);
} else {
    $testEmail = ProcurementVendorContactService::getTestEmailOverride();
}
if ($testEmail !== '') {
    putenv('PROCUREMENT_PRN_TEST_EMAIL=' . $testEmail);
    file_put_contents(FCPATH . 'writable/config/procurement_test_email.php', "<?php\nreturn array('prn_test_email' => " . var_export($testEmail, true) . ");\n");
}

$results = array();
$failures = array();
$ids = array('test_email' => $testEmail);
$lineQtys = array(10, 25, 15, 8);
$unitPrice = 100.0;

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

function approveFinanceHandoffMir($erp, $erpRequestId, $handoffId, $note = 'E2E budget approved')
{
    $response = $erp->real_escape_string(json_encode(array(
        'finance_status' => 'approved',
        'decision_note' => $note,
        'finance_note' => $note,
    )));
    return $erp->query("UPDATE erp_module_integration_requests
        SET request_status = 'approved', response_json = '{$response}', processed_at = NOW()
        WHERE request_id = " . (int) $erpRequestId . "
          AND source_module = 'procurement' AND target_module = 'finance'
          AND reference_type = 'proc_pm_finance_handoff' AND reference_id = " . (int) $handoffId);
}

class E2eUploadedFile extends UploadedFile
{
    public function isValid(): bool
    {
        return is_file($this->getRealPath() ?: '') && $this->getError() === UPLOAD_ERR_OK;
    }

    public function hasMoved(): bool
    {
        return false;
    }
}

function makeTestPdfUpload($basename)
{
    $dir = WRITEPATH . 'uploads/e2e_test';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $path = $dir . DIRECTORY_SEPARATOR . $basename . '-' . uniqid('', true) . '.pdf';
    file_put_contents($path, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
    return new E2eUploadedFile($path, $basename . '.pdf', 'application/pdf', (int) filesize($path), UPLOAD_ERR_OK);
}

$erp = Config\ERP_Database::connect();
$inv = Config\Inventory_Database::connect();
$proc = Config\Procurement_Native_Database::connect();
$finance = Config\Finance_Database::connect();

$requestsModel = new InventoryRequestsModel();
$incomingModel = new ProcurementIncomingModel();
$rfqModel = new ProcurementRfqModel();
$quoteModel = new ProcurementQuotationModel();
$financeModel = new ProcurementFinanceModel();
$invoiceModel = new ProcurementInvoiceModel();
$logistics = new InventoryLogisticsModel();
$returnModel = new ProcurementReturnModel();

echo PHP_EOL . '=== Real P2P E2E — prerequisites ===' . PHP_EOL;

$items = qall($inv, "SELECT id, item_code, item_name FROM inventory_items
    WHERE brand_id = {$brandId} ORDER BY id ASC LIMIT 4");
ok($results, $failures, 'Four active inventory items', count($items) >= 4, 'count=' . count($items));
if (count($items) < 4) {
    exit(1);
}

$vendor = q1($proc, "SELECT id, vendor_name, email, primary_contact_email FROM proc_vendors
    WHERE brand_id = {$brandId} AND status = 'active' AND email IS NOT NULL AND TRIM(email) != '' ORDER BY id ASC LIMIT 1");
if (empty($vendor['id'])) {
    $vendor = q1($proc, "SELECT id, vendor_name, email, primary_contact_email FROM proc_vendors WHERE brand_id = {$brandId} ORDER BY id ASC LIMIT 1");
}
if (!empty($vendor['id']) && empty($vendor['email']) && !empty($vendor['primary_contact_email'])) {
    $proc->query("UPDATE proc_vendors SET email = '" . $proc->real_escape_string($vendor['primary_contact_email']) . "' WHERE id = " . (int) $vendor['id']);
    $vendor['email'] = $vendor['primary_contact_email'];
}
ok($results, $failures, 'Active vendor with email', !empty($vendor['email']), (string) ($vendor['email'] ?? ''));
$ids['vendor_id'] = (int) ($vendor['id'] ?? 0);

$prItems = array();
foreach ($items as $i => $item) {
    $prItems[] = array(
        'item_reference_id' => (int) $item['id'],
        'item_code' => (string) $item['item_code'],
        'item_name' => (string) $item['item_name'],
        'uom' => (string) ($item['uom'] ?? 'Nos'),
        'requested_qty' => (float) $lineQtys[$i],
    );
}

echo PHP_EOL . '=== Step 1: Inventory purchase request (4 lines) ===' . PHP_EOL;
$created = $requestsModel->createRequest($context, array(
    'request_type' => 'purchase_request',
    'request_title' => 'Production replenishment — warehouse stock (E2E ' . date('Y-m-d') . ')',
    'request_description' => 'Real-life replenishment request with four SKUs at different quantities for full workflow validation.',
    'priority' => 'normal',
    'required_date' => date('Y-m-d', strtotime('+7 days')),
    'items' => $prItems,
));
$erpRequestId = (int) ($created['id'] ?? ($created['request_id'] ?? 0));
$requestNo = (string) ($created['request_no'] ?? '');
$ids['erp_request_id'] = $erpRequestId;
$ids['request_no'] = $requestNo;
ok($results, $failures, 'Purchase request created', $erpRequestId > 0 && $requestNo !== '', $requestNo);

$mir = q1($erp, "SELECT id, request_status FROM erp_module_integration_requests
    WHERE request_id = {$erpRequestId} AND target_module = 'procurement' ORDER BY id DESC LIMIT 1");
$integrationId = (int) ($mir['id'] ?? 0);
$ids['mir_procurement_id'] = $integrationId;
ok($results, $failures, 'Procurement MIR queued', $integrationId > 0, 'mir_id=' . $integrationId);

echo PHP_EOL . '=== Step 2: Procurement accepts incoming ===' . PHP_EOL;
$accept = $incomingModel->acceptIncoming($user, $integrationId);
$sourcingId = (int) (($accept['data']['sourcing_request_id'] ?? 0));
$ids['sourcing_request_id'] = $sourcingId;
ok($results, $failures, 'Procurement accepts request', !empty($accept['success']) && $sourcingId > 0, (string) ($accept['message'] ?? ''));

$sourcingItems = qall($proc, "SELECT id, item_code, item_name, requested_qty FROM proc_pm_sourcing_items
    WHERE sourcing_request_id = {$sourcingId} ORDER BY line_no ASC, id ASC");
ok($results, $failures, 'Sourcing has 4 lines', count($sourcingItems) >= 4, 'lines=' . count($sourcingItems));

echo PHP_EOL . '=== Step 3: RFQ + vendor quotation ===' . PHP_EOL;
$sourcingItemIds = array();
foreach ($sourcingItems as $si) {
    $sourcingItemIds[] = (int) $si['id'];
}
$rfq = $rfqModel->createRfq($user, array(
    'sourcing_request_id' => $sourcingId,
    'vendor_ids' => array((int) $vendor['id']),
    'item_ids' => $sourcingItemIds,
    'due_date' => date('Y-m-d', strtotime('+5 days')),
    'rfq_title' => 'RFQ for ' . $requestNo,
    'terms' => 'Standard payment 30 days after GRN.',
    'email_note' => 'Please submit your quotation via the secure link.',
));
$rfqId = (int) (($rfq['data']['rfq_id'] ?? 0));
$ids['rfq_id'] = $rfqId;
ok($results, $failures, 'RFQ created and emailed', !empty($rfq['success']) && $rfqId > 0, (string) ($rfq['message'] ?? ''));

$rfqVendor = q1($proc, "SELECT id, public_token, rfq_id FROM proc_pm_rfq_vendors WHERE rfq_id = {$rfqId} AND vendor_id = " . (int) $vendor['id'] . " LIMIT 1");
$rfqItems = qall($proc, "SELECT id, sourcing_item_id, required_qty FROM proc_pm_rfq_items WHERE rfq_id = {$rfqId} ORDER BY id ASC");
$quoteItems = array();
foreach ($rfqItems as $ri) {
    $quoteItems[] = array(
        'rfq_item_id' => (int) $ri['id'],
        'quoted_qty' => (float) ($ri['required_qty'] ?? 0),
        'unit_price' => $unitPrice,
    );
}
$quoteSubmit = $quoteModel->submitPublicQuotation((string) ($rfqVendor['public_token'] ?? ''), array(
    'delivery_days' => 5,
    'quotation_no' => 'VQ-' . $requestNo,
    'tax_amount' => 0,
    'items' => $quoteItems,
));
$quotationId = (int) (($quoteSubmit['data']['quotation_id'] ?? 0));
$ids['quotation_id'] = $quotationId;
ok($results, $failures, 'Vendor submits quotation (portal)', !empty($quoteSubmit['success']) && $quotationId > 0, (string) ($quoteSubmit['message'] ?? ''));

$choose = $quoteModel->chooseQuotation($user, array('quotation_id' => $quotationId, 'selection_note' => 'Best price and delivery for ' . $requestNo));
ok($results, $failures, 'Quotation selected', !empty($choose['success']), (string) ($choose['message'] ?? ''));

echo PHP_EOL . '=== Step 4: Finance budget approval → PO ===' . PHP_EOL;
$finSend = $financeModel->sendToFinance($user, $quotationId);
$handoffId = (int) (($finSend['data']['finance_handoff_id'] ?? 0));
$finErpId = (int) (($finSend['data']['erp_request_id'] ?? 0));
$ids['finance_handoff_id'] = $handoffId;
$ids['finance_erp_request_id'] = $finErpId;
ok($results, $failures, 'Quotation sent to Finance', !empty($finSend['success']) && $handoffId > 0, 'handoff=' . $handoffId);

approveFinanceHandoffMir($erp, $finErpId > 0 ? $finErpId : $erpRequestId, $handoffId);
$sync = $financeModel->syncFinanceStatusesFromErp($user, $brandId);
$po = q1($proc, "SELECT id, po_no, vendor_accept_token, total_amount FROM proc_pm_purchase_orders
    WHERE sourcing_request_id = {$sourcingId} ORDER BY id DESC LIMIT 1");
$poId = (int) ($po['id'] ?? 0);
$ids['po_id'] = $poId;
$ids['po_no'] = (string) ($po['po_no'] ?? '');
ok($results, $failures, 'Finance approved → PO generated', $poId > 0, ($po['po_no'] ?? '') . ' sync=' . json_encode($sync));

echo PHP_EOL . '=== Step 5: Vendor accepts PO → inbound ===' . PHP_EOL;
$poAccept = $financeModel->vendorPoDecision((string) ($po['vendor_accept_token'] ?? ''), 'accept');
$inbound = q1($inv, "SELECT id, delivery_no, inbound_status FROM inventory_inbound_deliveries
    WHERE brand_id = {$brandId} AND reference_type = 'purchase_order' AND reference_id = {$poId} ORDER BY id DESC LIMIT 1");
$inboundId = (int) ($inbound['id'] ?? 0);
$ids['inbound_id'] = $inboundId;
$ids['inbound_no'] = (string) ($inbound['delivery_no'] ?? '');
ok($results, $failures, 'Vendor accepts PO + inbound created', !empty($poAccept['success']) && $inboundId > 0, ($inbound['delivery_no'] ?? ''));

echo PHP_EOL . '=== Step 6: Receive goods (partial damage on line 2) ===' . PHP_EOL;
$recvLines = $logistics->getInboundReceivingLines($brandId, $inboundId);
if (empty($recvLines)) {
    $poItems = qall($proc, "SELECT item_code, item_name, ordered_qty, unit_price
        FROM proc_pm_purchase_order_items WHERE po_id = {$poId} ORDER BY line_no ASC, id ASC");
    foreach ($poItems as $i => $pi) {
        $invItem = isset($items[$i]) ? $items[$i] : q1($inv, "SELECT id FROM inventory_items WHERE brand_id = {$brandId} AND item_code = '" . $inv->real_escape_string((string) $pi['item_code']) . "' LIMIT 1");
        $recvLines[] = array(
            'item_id' => (int) ($invItem['id'] ?? 0),
            'item_code' => (string) ($pi['item_code'] ?? ''),
            'item_name' => (string) ($pi['item_name'] ?? ''),
            'ordered_qty' => (float) ($pi['ordered_qty'] ?? ($lineQtys[$i] ?? 0)),
            'unit_cost' => (float) ($pi['unit_price'] ?? $unitPrice),
        );
    }
}
$saveLines = array();
$lineIndex = 0;
foreach ($recvLines as $line) {
  $ordered = (float) ($line['ordered_qty'] ?? 0);
  if ($ordered <= 0) {
      $ordered = (float) ($lineQtys[$lineIndex] ?? $ordered);
  }
  $damaged = ($lineIndex === 1) ? 2.0 : 0.0;
  $accepted = max(0, $ordered - $damaged);
  $saveLines[] = array(
      'item_id' => (int) ($line['item_id'] ?? 0),
      'item_code' => (string) ($line['item_code'] ?? ''),
      'item_name' => (string) ($line['item_name'] ?? 'Item'),
      'ordered_qty' => $ordered,
      'received_qty' => $ordered,
      'accepted_qty' => $accepted,
      'damaged_qty' => $damaged,
      'rejected_qty' => 0,
      'unit_cost' => $unitPrice,
      'line_remarks' => $damaged > 0 ? 'Carton crushed on arrival — raise PRN for replacement' : '',
      'notes' => $damaged > 0 ? 'Carton crushed on arrival — raise PRN for replacement' : '',
  );
  $lineIndex++;
}
$logistics->saveInboundReceivingLines($context, array('delivery_id' => $inboundId, 'lines' => $saveLines));
$inv->query("UPDATE inventory_inbound_deliveries SET inbound_status = 'checking', updated_at = NOW() WHERE id = {$inboundId}");
$stockIn = $logistics->postStockInFromInbound($context, array('delivery_id' => $inboundId));
$inv->query("UPDATE inventory_inbound_deliveries SET inbound_status = 'received', updated_at = NOW() WHERE id = {$inboundId}");
ok($results, $failures, 'Inbound received + stock-in posted', !empty($stockIn['posted_count']), 'posted=' . (int) ($stockIn['posted_count'] ?? 0));

echo PHP_EOL . '=== Step 7: Vendor invoice (request + portal upload) ===' . PHP_EOL;
$invoiceNo = 'INV-' . preg_replace('/[^A-Za-z0-9]/', '', $requestNo) . '-' . date('His');
$invoiceTotal = (10 + 23 + 15 + 8) * $unitPrice;

$invReq = $invoiceModel->requestInvoiceFromVendor($user, $poId, 'final');
ok($results, $failures, 'Invoice request emailed to vendor', !empty($invReq['success']), (string) ($invReq['message'] ?? ''));

$invFile = makeTestPdfUpload('vendor-invoice-' . $poId);
$invSubmit = $invoiceModel->receiveInvoice($user, array(
    'po_id' => $poId,
    'invoice_no' => $invoiceNo,
    'invoice_date' => date('Y-m-d'),
    'subtotal_amount' => $invoiceTotal,
    'tax_amount' => 0,
    'total_amount' => $invoiceTotal,
    'grn_reference' => (string) ($inbound['delivery_no'] ?? ''),
    'document_quality' => 'clear',
), $invFile);
$invoiceId = (int) (($invSubmit['data']['invoice_id'] ?? 0));
$ids['invoice_id'] = $invoiceId;
$ids['invoice_no'] = $invoiceNo;
ok($results, $failures, 'Vendor invoice recorded (with PDF)', !empty($invSubmit['success']) && $invoiceId > 0, (string) ($invSubmit['message'] ?? '') . ' ' . $invoiceNo);

$verify = $invoiceId > 0 ? $invoiceModel->verifyInvoice($user, $invoiceId) : array('success' => false, 'message' => 'No invoice');
$sendFin = $invoiceId > 0 ? $invoiceModel->sendInvoiceToFinance($user, $invoiceId) : array('success' => false, 'message' => 'No invoice');
$ids['mir_finance_invoice_id'] = $invoiceId > 0 ? (int) q1($erp, "SELECT id FROM erp_module_integration_requests
    WHERE reference_type = 'proc_pm_vendor_invoice' AND reference_id = {$invoiceId} ORDER BY id DESC LIMIT 1")['id'] : 0;
ok($results, $failures, 'Invoice verified', !empty($verify['success']), (string) ($verify['message'] ?? ''));
ok($results, $failures, 'Invoice sent to Finance', !empty($sendFin['success']), (string) ($sendFin['message'] ?? ''));

$bridge = $invoiceId > 0 ? q1($finance, "SELECT id, finance_request_id FROM finance_module_bridge_requests
    WHERE source_module = 'procurement' AND reference_type = 'proc_pm_vendor_invoice' AND reference_id = {$invoiceId} ORDER BY id DESC LIMIT 1") : array();
$financeRequestId = (int) ($bridge['finance_request_id'] ?? 0);
$ids['finance_bridge_id'] = (int) ($bridge['id'] ?? 0);
$ids['finance_request_id'] = $financeRequestId;
$mirInvoice = $invoiceId > 0 ? q1($erp, "SELECT id FROM erp_module_integration_requests
    WHERE reference_type = 'proc_pm_vendor_invoice' AND reference_id = {$invoiceId} ORDER BY id DESC LIMIT 1") : array();
ok($results, $failures, 'Finance integration for invoice', $financeRequestId > 0 || !empty($mirInvoice['id']), 'finance_request_id=' . $financeRequestId . ' mir_id=' . (int) ($mirInvoice['id'] ?? 0));

echo PHP_EOL . '=== Step 8: Bank payment + vendor payment receipt ===' . PHP_EOL;
$payRef = 'UTR-E2E-' . date('YmdHis');
$payAmount = $invoiceTotal;
if ($financeRequestId > 0) {
    $finance->query("INSERT INTO finance_bank_payment_requests
        (company_id, finance_request_id, payment_request_no, source_module, source_ref_no, payee_name, amount, status, bank_reference_no, paid_at, payload_json, created_at, updated_at)
        VALUES ({$brandId}, {$financeRequestId}, 'PAY-E2E-" . date('His') . "', 'procurement', '" . $proc->real_escape_string($invoiceNo) . "',
        '" . $proc->real_escape_string((string) ($vendor['vendor_name'] ?? 'Vendor')) . "', {$payAmount}, 'paid', '" . $proc->real_escape_string($payRef) . "', NOW(),
        '{\"finance_request\":{\"reference_type\":\"proc_pm_vendor_invoice\",\"reference_id\":" . $invoiceId . "}}', NOW(), NOW())");
}
$writeback = $invoiceId > 0 ? ProcurementPaymentWritebackNative::applyInvoicePaymentStatus($invoiceId, $brandId, array(
    'status' => 'paid',
    'bank_reference_no' => $payRef,
    'paid_at' => date('Y-m-d H:i:s'),
    'amount' => $payAmount,
)) : array('success' => false, 'updated' => false);
ok($results, $failures, 'Finance payment write-back to Procurement', !empty($writeback['updated']), json_encode($writeback));

$invRow = q1($proc, "SELECT vi.*, po.po_no, v.vendor_name, v.email FROM proc_pm_vendor_invoices vi
    LEFT JOIN proc_pm_purchase_orders po ON po.id = vi.po_id
    LEFT JOIN proc_vendors v ON v.id = vi.vendor_id WHERE vi.id = {$invoiceId} LIMIT 1");
$advice = $invoiceId > 0 ? ProcurementPaymentAdviceService::afterFinancePaymentSuccess($invoiceId, $brandId, array('bank_reference_no' => $payRef), $userId, false) : array('success' => false);
$mail = !empty($invRow['id']) ? ProcurementPaymentAdviceService::sendPaymentAdviceEmail($invRow, 'manual', $userId) : array('success' => false, 'message' => 'No invoice row');
$ids['payment_reference'] = $payRef;
$ids['payment_advice_mail_status'] = (string) ($mail['mail_status'] ?? '');
ok($results, $failures, 'Payment advice generated', !empty($advice['success']), (string) ($advice['message'] ?? ''));
ok($results, $failures, 'Payment receipt emailed (test inbox + vendor CC)', !empty($mail['success']) || ($mail['mail_status'] ?? '') === 'sent', (string) ($mail['message'] ?? ''));

$detail = $logistics->getInboundDeliveryDetail($context, $inboundId);
$payStatus = strtolower((string) (($detail['payment']['payment_status'] ?? '')));
ok($results, $failures, 'Inbound drawer shows payment paid', $payStatus === 'paid', 'payment=' . $payStatus);

echo PHP_EOL . '=== Step 9: PRN replacement (2 damaged units) ===' . PHP_EOL;
$prnCreate = $logistics->createPurchaseReturnFromInbound($context, $inboundId, array(
    'expected_resolution' => 'replacement',
    'return_reason' => 'damaged_goods',
    'items' => array(array(
        'item_id' => (int) ($saveLines[1]['item_id'] ?? 0),
        'return_qty' => 2,
        'replacement_qty' => 2,
        'line_total' => 2 * $unitPrice,
        'return_reason' => 'damaged_goods',
    )),
));
$prnErpId = (int) (($prnCreate['data']['id'] ?? ($prnCreate['data']['request_id'] ?? 0)));
$ids['prn_erp_request_id'] = $prnErpId;
ok($results, $failures, 'PRN raised from inbound', $prnErpId > 0, 'erp_request_id=' . $prnErpId);

$prnReview = $returnModel->reviewInventoryPrn($user, $prnErpId);
$returnId = (int) (($prnReview['data']['return_id'] ?? 0));
$ids['prn_id'] = $returnId;
ok($results, $failures, 'Procurement accepts PRN', !empty($prnReview['success']) && $returnId > 0, 'return_id=' . $returnId);

$mailOpts = $testEmail !== '' ? array('test_email' => $testEmail) : array();
$returnModel->sendPrnToVendor($user, $returnId, $mailOpts);
$returnModel->recordVendorResponse($user, $returnId, array(
    'vendor_response_status' => 'accepted',
    'vendor_resolution_type' => 'replacement',
    'vendor_rma_no' => 'RMA-' . $requestNo,
));
$repl = $returnModel->createReplacementInboundFromPrn($user, $returnId);
$replInboundId = (int) (($repl['data']['id'] ?? 0));
$ids['replacement_inbound_id'] = $replInboundId;

$replLines = $logistics->getInboundReceivingLines($brandId, $replInboundId);
$replSave = array();
foreach ($replLines as $line) {
    $ordered = (float) ($line['ordered_qty'] ?? 2);
    $replSave[] = array(
        'item_id' => (int) ($line['item_id'] ?? 0),
        'item_code' => (string) ($line['item_code'] ?? ''),
        'item_name' => (string) ($line['item_name'] ?? 'Item'),
        'ordered_qty' => $ordered,
        'received_qty' => $ordered,
        'accepted_qty' => $ordered,
        'damaged_qty' => 0,
        'rejected_qty' => 0,
        'unit_cost' => $unitPrice,
    );
}
if (!empty($replSave)) {
    $logistics->saveInboundReceivingLines($context, array('delivery_id' => $replInboundId, 'lines' => $replSave));
    $inv->query("UPDATE inventory_inbound_deliveries SET inbound_status = 'checking' WHERE id = {$replInboundId}");
    $logistics->postStockInFromInbound($context, array('delivery_id' => $replInboundId));
}
$closePrn = $returnModel->closePrn($user, $returnId, 'Replacement received and stocked in.');
ok($results, $failures, 'Replacement inbound + stock-in + PRN closed', !empty($closePrn['success']), (string) ($closePrn['message'] ?? ''));

// Summary report
$passed = count(array_filter($results, function ($r) { return !empty($r['pass']); }));
$failed = count($failures);
$reportDir = FCPATH . 'writable/logs';
$reportFile = $reportDir . '/purchase_to_pay_real_e2e_' . date('Ymd_His') . '.md';
$lines = array(
    '# Real Purchase-to-Pay E2E Test',
    '',
    'Date: ' . date('Y-m-d H:i:s'),
    'Request: **' . $requestNo . '**',
    'PO: **' . ($ids['po_no'] ?? '') . '**',
    'Invoice: **' . $invoiceNo . '**',
    'Test email: ' . ($testEmail !== '' ? $testEmail : '(vendor direct)'),
    '',
    '## IDs',
);
foreach ($ids as $k => $v) {
    $lines[] = '- ' . $k . ': ' . $v;
}
$lines[] = '';
$lines[] = '## Results (' . $passed . ' pass / ' . $failed . ' fail)';
foreach ($results as $r) {
    $lines[] = ($r['pass'] ? '[PASS] ' : '[FAIL] ') . $r['label'] . ($r['detail'] !== '' ? ' — ' . $r['detail'] : '');
}
$lines[] = '';
$lines[] = '## Manual UI verification';
$lines[] = '1. Inventory → Requests → open **' . $requestNo . '**';
$lines[] = '2. Procurement → PO **' . ($ids['po_no'] ?? '') . '** → invoice **' . $invoiceNo . '** paid';
$lines[] = '3. Finance → Bank payments / requests for finance_request_id **' . $financeRequestId . '**';
$lines[] = '4. Inbound **' . ($ids['inbound_no'] ?? '') . '** → payment paid, PRN closed';
$lines[] = '5. Check inbox for payment receipt + PRN vendor emails';
file_put_contents($reportFile, implode("\n", $lines) . "\n");

echo PHP_EOL . '=== SUMMARY ===' . PHP_EOL;
echo "Request: {$requestNo}" . PHP_EOL;
echo "PO: " . ($ids['po_no'] ?? '') . PHP_EOL;
echo "Invoice: {$invoiceNo}" . PHP_EOL;
echo "PASS: {$passed}  FAIL: {$failed}" . PHP_EOL;
echo "Report: {$reportFile}" . PHP_EOL;

exit($failed > 0 ? 1 : 0);
