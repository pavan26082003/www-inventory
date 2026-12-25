<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
require_once FCPATH . 'app/Services/finance/ProcurementFinancePaymentSyncNative.php';
require_once FCPATH . 'app/Services/finance/ProcurementPaymentWritebackNative.php';
require_once FCPATH . 'app/Services/procurement/ProcurementPaymentAdviceService.php';
require_once FCPATH . 'app/Services/procurement/ProcurementVendorContactService.php';
spl_autoload_register(function ($class) {
    foreach (array('Config\\' => FCPATH . 'app/Config/', 'App\\' => FCPATH . 'app/') as $p => $b) {
        if (strpos($class, $p) !== 0) continue;
        $f = FCPATH . $b . str_replace('\\', '/', substr($class, strlen($p))) . '.php';
        if (is_file($f)) { require_once $f; return; }
    }
});
$r = App\Services\finance\ProcurementFinancePaymentSyncNative::repairAwaitingBankInvoices(1, 177);
echo json_encode($r) . PHP_EOL;
$proc = Config\Procurement_Native_Database::connect();
echo json_encode($proc->query('SELECT id, invoice_no, finance_payment_status, payment_advice_status, payment_reference_no FROM proc_pm_vendor_invoices WHERE id=28')->fetch_assoc()) . PHP_EOL;
