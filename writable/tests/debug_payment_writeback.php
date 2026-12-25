<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
require FCPATH . 'app/Config/Procurement_Native_Database.php';
require FCPATH . 'app/Config/ERP_Database.php';
require FCPATH . 'app/Services/finance/ProcurementPaymentWritebackNative.php';

$p = Config\Procurement_Native_Database::connect();
$before = $p->query('SELECT id, finance_payment_status FROM proc_pm_vendor_invoices WHERE id=3')->fetch_assoc();
echo "Before: "; print_r($before);

$r = App\Services\finance\ProcurementPaymentWritebackNative::applyInvoicePaymentStatus(3, 1, array(
    'status' => 'paid',
    'bank_reference_no' => 'TEST-REF-001',
    'paid_at' => date('Y-m-d H:i:s'),
    'amount' => 600,
));
echo "Writeback: "; print_r($r);

$after = $p->query('SELECT id, finance_payment_status, invoice_status FROM proc_pm_vendor_invoices WHERE id=3')->fetch_assoc();
echo "After: "; print_r($after);

$erp = Config\ERP_Database::connect();
$mir = $erp->query("SELECT id, request_status, source_module, target_module, reference_type, reference_id FROM erp_module_integration_requests WHERE id=20")->fetch_assoc();
echo "MIR: "; print_r($mir);

$mirFind = $erp->query("SELECT id FROM erp_module_integration_requests WHERE source_module = 'procurement' AND target_module = 'finance' AND reference_type = 'proc_pm_vendor_invoice' AND reference_id = 3 ORDER BY id DESC LIMIT 1")->fetch_assoc();
echo "MIR find: "; print_r($mirFind);

if (!empty($mirFind['id'])) {
    $mid = (int) $mirFind['id'];
    $rj = $erp->real_escape_string(json_encode(array('payment_status' => 'paid')));
    $ok = $erp->query("UPDATE erp_module_integration_requests SET request_status = 'paid', response_json = '{$rj}', processed_at = NOW() WHERE id = {$mid}");
    echo "Update ok=" . ($ok ? '1' : '0') . " err=" . $erp->error . " affected=" . $erp->affected_rows . "\n";
    $mir2 = $erp->query("SELECT request_status FROM erp_module_integration_requests WHERE id={$mid}")->fetch_assoc();
    echo "MIR after manual update: "; print_r($mir2);
}
