<?php

ini_set('memory_limit', '256M');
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
        $file = $base . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require_once $file;
            return true;
        }
    }
    return false;
});

use App\Services\procurement\ProcurementPaymentAdviceService;

$proc = Config\Procurement_Native_Database::connect();
$userId = 177;
$brandId = 1;

function q1($db, $sql)
{
    $res = $db->query($sql);
    return ($res && ($row = $res->fetch_assoc())) ? $row : array();
}

echo "=== Payment receipt send invoice 4 (kirantechhero) ===\n";
$inv = q1($proc, "SELECT vi.*, po.po_no, v.vendor_name, v.email, v.primary_contact_email
    FROM proc_pm_vendor_invoices vi
    LEFT JOIN proc_pm_purchase_orders po ON po.id = vi.po_id
    LEFT JOIN proc_vendors v ON v.id = vi.vendor_id
    WHERE vi.id = 4 LIMIT 1");
echo 'Before: mail_status=' . ($inv['vendor_payment_mail_status'] ?? '') . ' advice=' . ($inv['payment_advice_status'] ?? '') . ' email=' . ($inv['email'] ?? '') . "\n";

if (strtolower((string) ($inv['payment_advice_status'] ?? '')) === 'not_generated') {
    $gen = ProcurementPaymentAdviceService::afterFinancePaymentSuccess(4, $brandId, array(
        'status' => 'paid',
        'bank_reference_no' => (string) ($inv['payment_reference_no'] ?? ''),
    ), $userId, false);
    echo 'Advice gen: ' . json_encode($gen) . "\n";
    $inv = q1($proc, "SELECT vi.*, po.po_no, v.vendor_name, v.email, v.primary_contact_email
        FROM proc_pm_vendor_invoices vi
        LEFT JOIN proc_pm_purchase_orders po ON po.id = vi.po_id
        LEFT JOIN proc_vendors v ON v.id = vi.vendor_id
        WHERE vi.id = 4 LIMIT 1");
}

$send = ProcurementPaymentAdviceService::sendPaymentAdviceEmail($inv, 'manual', $userId);
echo 'Send result: ' . json_encode($send) . "\n";
$after = q1($proc, "SELECT vendor_payment_mail_status, vendor_payment_mail_error FROM proc_pm_vendor_invoices WHERE id = 4");
$log = q1($proc, "SELECT id, mail_status, LEFT(error_message,120) err FROM proc_vendor_payment_advice_mail_logs WHERE invoice_id = 4 ORDER BY id DESC LIMIT 1");
echo 'After: ' . json_encode($after) . ' log=' . json_encode($log) . "\n";

echo "\n=== RFQ vendor row 9 state ===\n";
$rv = q1($proc, "SELECT rv.id, rv.mail_status, rv.mail_error, v.email FROM proc_pm_rfq_vendors rv LEFT JOIN proc_vendors v ON v.id = rv.vendor_id WHERE rv.id = 9");
echo json_encode($rv) . "\n";
