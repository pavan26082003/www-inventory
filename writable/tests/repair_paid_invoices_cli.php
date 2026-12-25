<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
define('ENVIRONMENT', 'development');
$_SERVER['HTTP_HOST'] = 'localhost';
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

use App\Services\procurement\ProcurementPaymentAdviceService;

$brandId = 1;
echo "Repairing paid invoices...\n";
$repair = ProcurementPaymentAdviceService::repairPaidInvoices($brandId, 177, false);
echo json_encode($repair, JSON_PRETTY_PRINT) . "\n";

$proc = Config\Procurement_Native_Database::connect();
$row = $proc->query("SELECT id, invoice_no, payment_advice_status, vendor_payment_mail_status, vendor_payment_mail_error
    FROM proc_pm_vendor_invoices WHERE finance_payment_status='paid' ORDER BY id DESC LIMIT 5");
while ($r = $row->fetch_assoc()) {
    echo implode(' | ', $r) . "\n";
}
