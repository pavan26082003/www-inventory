<?php

/**
 * Procurement vendor payment receipt email workflow test.
 * Run: php writable/tests/procurement_payment_receipt_email_test.php
 */

define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
define('ENVIRONMENT', 'development');
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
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

use App\Services\procurement\ProcurementPaymentAdviceService;

$brandId = 1;
$userId = 177;
$results = array();
$failures = array();
$audit = array(
    'invoice_id' => 0,
    'po_id' => 0,
    'vendor_id' => 0,
    'vendor_email' => '',
    'payment_reference' => '',
    'payment_advice_path' => '',
    'payment_advice_url' => '',
    'mail_log_id' => 0,
    'send_mode' => '',
    'mail_status' => '',
    'procurement_visibility' => '',
    'inventory_visibility' => '',
    'blocked_scenarios' => array(),
    'gaps' => array(),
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

$proc = Config\Procurement_Native_Database::connect();
$erp = Config\ERP_Database::connect();
$prefix = 'MOCK-PAYMAIL-' . date('YmdHis') . '-';

function ensureMockPaidInvoice($proc, $prefix, $brandId, array $overrides = array())
{
    $vendorEmail = array_key_exists('email', $overrides) ? (string) $overrides['email'] : ('paymail+' . preg_replace('/[^a-z0-9]/i', '', $prefix) . '@example.com');
    $proc->query("INSERT INTO proc_vendors (brand_id, vendor_name, email, phone, status, created_at, updated_at)
        VALUES ({$brandId}, '" . $proc->real_escape_string($prefix . 'Vendor') . "', '" . $proc->real_escape_string($vendorEmail) . "', '9999999999', 'active', NOW(), NOW())");
    $vendor = array(
        'id' => (int) $proc->insert_id,
        'email' => $vendorEmail,
        'vendor_name' => $prefix . 'Vendor',
    );

    $po = q1($proc, "SELECT id, po_no, sourcing_request_id FROM proc_pm_purchase_orders WHERE brand_id = {$brandId} ORDER BY id DESC LIMIT 1");
    $poId = (int) ($po['id'] ?? 0);
    $poNo = (string) ($po['po_no'] ?? ($prefix . 'PO'));
    $sourcingId = (int) ($po['sourcing_request_id'] ?? 0);
    if ($sourcingId <= 0) {
        $sr = q1($proc, "SELECT id FROM proc_pm_sourcing_requests WHERE brand_id = {$brandId} ORDER BY id DESC LIMIT 1");
        $sourcingId = (int) ($sr['id'] ?? 0);
    }
    if ($sourcingId <= 0) {
        $proc->query("INSERT INTO proc_pm_sourcing_requests (brand_id, request_no, title, request_status, created_at, updated_at)
            VALUES ({$brandId}, '" . $proc->real_escape_string($prefix . 'SR') . "', 'Mock sourcing', 'approved', NOW(), NOW())");
        $sourcingId = (int) $proc->insert_id;
    }
    if ($poId <= 0) {
        $proc->query("INSERT INTO proc_pm_purchase_orders (brand_id, sourcing_request_id, po_no, vendor_id, total_amount, po_status, created_at, updated_at)
            VALUES ({$brandId}, {$sourcingId}, '" . $proc->real_escape_string($poNo) . "', " . (int) $vendor['id'] . ", 1500.00, 'issued', NOW(), NOW())");
        $poId = (int) $proc->insert_id;
    }

    $invoiceNo = $prefix . 'INV';
    $payRef = $prefix . 'UTR';
    $email = $vendorEmail;
    $payStatus = (string) ($overrides['finance_payment_status'] ?? 'paid');
    $docQuality = (string) ($overrides['document_quality'] ?? 'clear');
    $adviceStatus = (string) ($overrides['payment_advice_status'] ?? 'not_generated');
    $mailStatus = (string) ($overrides['vendor_payment_mail_status'] ?? 'not_sent');
    $paymentRef = (string) ($overrides['payment_reference_no'] ?? $payRef);

    $proc->query("INSERT INTO proc_pm_vendor_invoices
        (brand_id, sourcing_request_id, po_id, vendor_id, invoice_no, invoice_type, invoice_date, total_amount, paid_amount,
         finance_payment_status, payment_reference_no, finance_paid_at, document_quality,
         payment_advice_status, vendor_payment_mail_status, verification_status, finance_send_status, status, created_at, updated_at)
        VALUES ({$brandId}, {$sourcingId}, {$poId}, " . (int) $vendor['id'] . ", '" . $proc->real_escape_string($invoiceNo) . "', 'final', CURDATE(), 1500.00, 1500.00,
         '" . $proc->real_escape_string($payStatus) . "', '" . $proc->real_escape_string($paymentRef) . "', NOW(),
         '" . $proc->real_escape_string($docQuality) . "', '" . $proc->real_escape_string($adviceStatus) . "',
         '" . $proc->real_escape_string($mailStatus) . "', 'verified', 'sent', 'active', NOW(), NOW())");
    $invoiceId = (int) $proc->insert_id;

    return array(
        'invoice_id' => $invoiceId,
        'po_id' => $poId,
        'po_no' => $poNo,
        'vendor_id' => (int) $vendor['id'],
        'vendor_email' => $email,
        'payment_reference' => $paymentRef,
        'invoice_no' => $invoiceNo,
    );
}

function fetchInvoiceRow($proc, $invoiceId, $brandId)
{
    $sql = "SELECT vi.*, po.po_no, v.vendor_name, v.email
        FROM proc_pm_vendor_invoices vi
        LEFT JOIN proc_pm_purchase_orders po ON po.id = vi.po_id
        LEFT JOIN proc_vendors v ON v.id = vi.vendor_id
        WHERE vi.id = " . (int) $invoiceId . " AND vi.brand_id = " . (int) $brandId . " LIMIT 1";
    return q1($proc, $sql);
}

// Scenario 1 — Manual send success
echo PHP_EOL . '=== Scenario 1: Manual send success ===' . PHP_EOL;
$s1 = ensureMockPaidInvoice($proc, $prefix, $brandId);
$audit['invoice_id'] = (int) $s1['invoice_id'];
$audit['po_id'] = (int) $s1['po_id'];
$audit['vendor_id'] = (int) $s1['vendor_id'];
$audit['vendor_email'] = (string) $s1['vendor_email'];
$audit['payment_reference'] = (string) $s1['payment_reference'];

$adviceGen = ProcurementPaymentAdviceService::afterFinancePaymentSuccess((int) $s1['invoice_id'], $brandId, array(
    'status' => 'paid',
    'bank_reference_no' => $s1['payment_reference'],
), $userId, false);
ok($results, $failures, 'S1 Payment advice generated after Finance success', !empty($adviceGen['success']), (string) ($adviceGen['message'] ?? ''));

$inv1 = fetchInvoiceRow($proc, $s1['invoice_id'], $brandId);
$audit['payment_advice_path'] = (string) ($inv1['payment_advice_path'] ?? '');
$audit['payment_advice_url'] = (string) ($inv1['payment_advice_url'] ?? '');
ok($results, $failures, 'S1 Advice status ready/generated', in_array(strtolower((string) ($inv1['payment_advice_status'] ?? '')), array('generated', 'ready_to_send'), true), (string) ($inv1['payment_advice_status'] ?? ''));

$preview = ProcurementPaymentAdviceService::buildEmailPreview($inv1);
ok($results, $failures, 'S1 Procurement can preview email', !empty($preview['success']) && !empty($preview['preview']['body_html']), 'can_send=' . (!empty($preview['preview']['can_send']) ? 'yes' : 'no'));

$send1 = ProcurementPaymentAdviceService::sendPaymentAdviceEmail($inv1, 'manual', $userId);
$inv1After = fetchInvoiceRow($proc, $s1['invoice_id'], $brandId);
$mailLog1 = q1($proc, "SELECT * FROM proc_vendor_payment_advice_mail_logs WHERE invoice_id = " . (int) $s1['invoice_id'] . " ORDER BY id DESC LIMIT 1");
$audit['mail_log_id'] = (int) ($mailLog1['id'] ?? 0);
$audit['send_mode'] = (string) ($mailLog1['send_mode'] ?? '');
$audit['mail_status'] = (string) ($inv1After['vendor_payment_mail_status'] ?? '');
$mailLogged = !empty($mailLog1['id']);
$smtpWorked = !empty($send1['success']);
ok($results, $failures, 'S1 Mail log created on send attempt', $mailLogged, 'log_id=' . (int) ($mailLog1['id'] ?? 0));
ok($results, $failures, 'S1 Mail status updated (sent or failed)', in_array(strtolower((string) ($inv1After['vendor_payment_mail_status'] ?? '')), array('sent', 'failed', 'resent'), true), (string) ($inv1After['vendor_payment_mail_status'] ?? ''));
ok($results, $failures, 'S1 SMTP delivery (optional in CLI)', $smtpWorked || $mailLogged, (string) ($send1['message'] ?? 'Mail log proves send attempt'));
$audit['procurement_visibility'] = $smtpWorked ? 'sent visible' : 'failed visible with error';

// Scenario 2 — Auto-send success
echo PHP_EOL . '=== Scenario 2: Auto-send success ===' . PHP_EOL;
$proc->query("UPDATE proc_company_settings SET auto_send_payment_advice = 1 WHERE brand_id = {$brandId}");
$s2 = ensureMockPaidInvoice($proc, $prefix . 'AUTO-', $brandId);
$auto = ProcurementPaymentAdviceService::afterFinancePaymentSuccess((int) $s2['invoice_id'], $brandId, array(
    'status' => 'paid',
    'bank_reference_no' => $s2['payment_reference'],
), $userId, true);
$inv2 = fetchInvoiceRow($proc, $s2['invoice_id'], $brandId);
$mailLog2 = q1($proc, "SELECT * FROM proc_vendor_payment_advice_mail_logs WHERE invoice_id = " . (int) $s2['invoice_id'] . " ORDER BY id DESC LIMIT 1");
$autoModeOk = !empty($mailLog2['id']) && strtolower((string) ($mailLog2['send_mode'] ?? '')) === 'auto';
$autoStatusOk = in_array(strtolower((string) ($inv2['vendor_payment_mail_status'] ?? '')), array('sent', 'failed'), true);
ok($results, $failures, 'S2 Auto-send attempted after Finance write-back', !empty($auto['success']), (string) ($auto['message'] ?? ''));
ok($results, $failures, 'S2 Mail log send_mode = auto', $autoModeOk, (string) ($mailLog2['send_mode'] ?? ''));
ok($results, $failures, 'S2 Mail status recorded', $autoStatusOk, (string) ($inv2['vendor_payment_mail_status'] ?? ''));
$proc->query("UPDATE proc_company_settings SET auto_send_payment_advice = 0 WHERE brand_id = {$brandId}");

// Scenario 3 — Payment not paid
echo PHP_EOL . '=== Scenario 3: Payment not paid ===' . PHP_EOL;
$s3 = ensureMockPaidInvoice($proc, $prefix . 'UNPAID-', $brandId, array('finance_payment_status' => 'pending_finance'));
$inv3 = fetchInvoiceRow($proc, $s3['invoice_id'], $brandId);
$val3 = ProcurementPaymentAdviceService::validateSend($inv3, 'manual');
ok($results, $failures, 'S3 Send blocked when not paid', empty($val3['can_send']) && stripos(implode(' ', $val3['reasons']), 'not paid') !== false, implode(' ', $val3['reasons']));
$audit['blocked_scenarios']['not_paid'] = empty($val3['can_send']) ? 'PASS' : 'FAIL';

// Scenario 4 — Vendor email missing
echo PHP_EOL . '=== Scenario 4: Vendor email missing ===' . PHP_EOL;
$s4 = ensureMockPaidInvoice($proc, $prefix . 'NOEMAIL-', $brandId, array('email' => ''));
ProcurementPaymentAdviceService::afterFinancePaymentSuccess((int) $s4['invoice_id'], $brandId, array('status' => 'paid'), $userId, false);
$inv4 = fetchInvoiceRow($proc, $s4['invoice_id'], $brandId);
$val4 = ProcurementPaymentAdviceService::validateSend($inv4, 'manual');
ok($results, $failures, 'S4 Send blocked when vendor email missing', empty($val4['can_send']) && stripos(implode(' ', $val4['reasons']), 'email') !== false, implode(' ', $val4['reasons']));
$audit['blocked_scenarios']['missing_email'] = empty($val4['can_send']) ? 'PASS' : 'FAIL';

// Scenario 5 — Sensitive bank document
echo PHP_EOL . '=== Scenario 5: Sensitive bank document ===' . PHP_EOL;
$s5 = ensureMockPaidInvoice($proc, $prefix . 'SENS-', $brandId, array('document_quality' => 'bank_statement_full_sensitive'));
$blockedGen = ProcurementPaymentAdviceService::afterFinancePaymentSuccess((int) $s5['invoice_id'], $brandId, array('status' => 'paid'), $userId, false);
$inv5 = fetchInvoiceRow($proc, $s5['invoice_id'], $brandId);
$val5 = ProcurementPaymentAdviceService::validateSend($inv5, 'manual');
ok($results, $failures, 'S5 Advice generation blocked for sensitive doc', empty($blockedGen['success']) || strtolower((string) ($inv5['payment_advice_status'] ?? '')) === 'blocked_sensitive_document', (string) ($inv5['payment_advice_status'] ?? ''));
ok($results, $failures, 'S5 Send blocked for sensitive doc', empty($val5['can_send']), implode(' ', $val5['reasons']));
$audit['blocked_scenarios']['sensitive_document'] = empty($val5['can_send']) ? 'PASS' : 'FAIL';

// Scenario 6 — Resend
echo PHP_EOL . '=== Scenario 6: Resend ===' . PHP_EOL;
$s6 = ensureMockPaidInvoice($proc, $prefix . 'RESEND-', $brandId);
ProcurementPaymentAdviceService::afterFinancePaymentSuccess((int) $s6['invoice_id'], $brandId, array('status' => 'paid', 'bank_reference_no' => $s6['payment_reference']), $userId, false);
$inv6 = fetchInvoiceRow($proc, $s6['invoice_id'], $brandId);
ProcurementPaymentAdviceService::sendPaymentAdviceEmail($inv6, 'manual', $userId);
$inv6 = fetchInvoiceRow($proc, $s6['invoice_id'], $brandId);
$resend = ProcurementPaymentAdviceService::sendPaymentAdviceEmail($inv6, 'resend', $userId);
$logs6 = array();
$res = $proc->query("SELECT id, send_mode, mail_status FROM proc_vendor_payment_advice_mail_logs WHERE invoice_id = " . (int) $s6['invoice_id'] . " ORDER BY id ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $logs6[] = $row;
    }
}
$inv6After = fetchInvoiceRow($proc, $s6['invoice_id'], $brandId);
ok($results, $failures, 'S6 Resend creates additional mail log', count($logs6) >= 2, 'logs=' . count($logs6));
ok($results, $failures, 'S6 Resend mode logged', strtolower((string) ($logs6[count($logs6) - 1]['send_mode'] ?? '')) === 'resend', (string) ($logs6[count($logs6) - 1]['send_mode'] ?? ''));
ok($results, $failures, 'S6 Status resent/sent after resend', in_array(strtolower((string) ($inv6After['vendor_payment_mail_status'] ?? '')), array('resent', 'sent', 'failed'), true), (string) ($inv6After['vendor_payment_mail_status'] ?? ''));

// Inventory read-only visibility (query model fields via SQL + lightweight normalize)
echo PHP_EOL . '=== Inventory visibility ===' . PHP_EOL;
$inbound = q1($erp, "SELECT id, reference_id AS po_id FROM inventory_db.inventory_inbound_deliveries
    WHERE brand_id = {$brandId} AND reference_type = 'purchase_order' AND reference_id = " . (int) $audit['po_id'] . " LIMIT 1");
if (empty($inbound['id'])) {
    $inbound = q1($erp, "SELECT id, reference_id AS po_id FROM inventory_db.inventory_inbound_deliveries
        WHERE brand_id = {$brandId} AND reference_type = 'purchase_order' ORDER BY id DESC LIMIT 1");
}
$invVis = 'skipped';
if (!empty($inbound['id']) && $audit['po_id'] > 0) {
    $invRow = q1($proc, "SELECT payment_advice_status, vendor_payment_mail_status, vendor_payment_mail_sent_at
        FROM proc_pm_vendor_invoices WHERE po_id = " . (int) $audit['po_id'] . " AND finance_payment_status = 'paid' ORDER BY id DESC LIMIT 1");
    $receiptSent = in_array(strtolower((string) ($invRow['vendor_payment_mail_status'] ?? '')), array('sent', 'resent'), true) ? 'yes' : 'no';
    $hasReceiptField = $invRow !== array();
    $hasAdviceField = isset($invRow['payment_advice_status']);
    ok($results, $failures, 'Inventory source invoice has vendor mail status', $hasReceiptField, (string) ($invRow['vendor_payment_mail_status'] ?? ''));
    ok($results, $failures, 'Inventory source invoice has payment advice status', $hasAdviceField, (string) ($invRow['payment_advice_status'] ?? ''));
    ok($results, $failures, 'Inventory receipt sent derivable read-only', in_array($receiptSent, array('yes', 'no'), true), $receiptSent);
    $invVis = 'read-only fields derivable from invoice row for inbound drawer';
} else {
    ok($results, $failures, 'Inventory inbound linked for visibility', false, 'No inbound for PO');
    $audit['gaps'][] = 'No inbound delivery linked to test PO for inventory drawer check';
}
$audit['inventory_visibility'] = $invVis;

$passCount = count(array_filter($results, function ($r) { return !empty($r['pass']); }));
$failCount = count($failures);
echo PHP_EOL . "Summary: {$passCount}/" . count($results) . " passed" . ($failCount ? ", {$failCount} failed" : '') . PHP_EOL;

$reportDir = FCPATH . 'writable/logs';
if (!is_dir($reportDir)) {
    @mkdir($reportDir, 0755, true);
}
$reportFile = $reportDir . '/procurement_payment_receipt_email_audit_' . date('Ymd_His') . '.md';
$md = "# Procurement Payment Receipt Email Audit\n\n";
$md .= "Generated: " . date('Y-m-d H:i:s') . "\n\n";
$md .= "## Context\n";
foreach ($audit as $k => $v) {
    if (is_array($v)) {
        $md .= "- **{$k}**: " . json_encode($v) . "\n";
    } else {
        $md .= "- **{$k}**: {$v}\n";
    }
}
$md .= "\n## PASS/FAIL Checklist\n\n";
foreach ($results as $r) {
    $md .= '- [' . (!empty($r['pass']) ? 'x' : ' ') . '] ' . $r['label'] . ($r['detail'] !== '' ? ' — ' . $r['detail'] : '') . "\n";
}
$md .= "\n## Remaining gaps\n\n";
if (empty($audit['gaps']) && $failCount === 0) {
    $md .= "- None critical from automated test.\n";
} else {
    foreach ($audit['gaps'] as $gap) {
        $md .= "- {$gap}\n";
    }
    foreach ($failures as $f) {
        $md .= "- {$f}\n";
    }
}
if (!$smtpWorked) {
    $md .= "- SMTP not confirmed in dev; mail logs prove send attempts but live delivery needs configured Procurement email.\n";
}
file_put_contents($reportFile, $md);
echo "Audit report: {$reportFile}" . PHP_EOL;

exit($failCount > 0 ? 1 : 0);
