<?php

define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
spl_autoload_register(function ($class) {
    $map = array('Config\\' => FCPATH . 'app/Config/', 'App\\' => FCPATH . 'app/');
    foreach ($map as $prefix => $base) {
        if (strpos($class, $prefix) !== 0) continue;
        $file = $base . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) { require_once $file; return true; }
    }
    return false;
});

use App\Services\finance\ProcurementPaymentWritebackNative;
use App\Services\procurement\ProcurementPaymentAdviceService;

$bank = Config\Finance_Database::connect()->query("SELECT * FROM finance_bank_payment_requests WHERE id = 4")->fetch_assoc();
$hint = array(
    'status' => 'paid',
    'bank_reference_no' => (string) ($bank['bank_reference_no'] ?? ''),
    'voucher_no' => (string) ($bank['voucher_no'] ?? ''),
    'paid_at' => (string) ($bank['paid_at'] ?? date('Y-m-d H:i:s')),
    'amount' => (float) ($bank['amount'] ?? 0),
);

$wb = ProcurementPaymentWritebackNative::applyInvoicePaymentStatus(28, 1, $hint);
echo 'Writeback: ' . json_encode($wb) . PHP_EOL;

$advice = ProcurementPaymentAdviceService::afterFinancePaymentSuccess(28, 1, $hint, 177, false);
echo 'Advice: ' . json_encode($advice) . PHP_EOL;

$proc = Config\Procurement_Native_Database::connect();
$inv = $proc->query("SELECT id, invoice_no, finance_payment_status, payment_reference_no, finance_paid_at, payment_advice_status FROM proc_pm_vendor_invoices WHERE id = 28")->fetch_assoc();
echo 'Invoice: ' . json_encode($inv) . PHP_EOL;
