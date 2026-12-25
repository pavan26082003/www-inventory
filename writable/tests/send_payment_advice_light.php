<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
define('ENVIRONMENT', 'development');
chdir(FCPATH);
spl_autoload_register(function ($class) {
    $prefixes = array(
        'Config\\' => FCPATH . 'app/Config/',
        'App\\' => FCPATH . 'app/',
        'CodeIgniter\\' => FCPATH . 'system/',
    );
    foreach ($prefixes as $prefix => $base) {
        if (strpos($class, $prefix) !== 0) continue;
        $file = $base . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) { require_once $file; return true; }
    }
    return false;
});

use App\Services\procurement\ProcurementPaymentAdviceService;

$proc = Config\Procurement_Native_Database::connect();
$res = $proc->query("SELECT vi.*, po.po_no, v.email, v.vendor_name FROM proc_pm_vendor_invoices vi
    LEFT JOIN proc_pm_purchase_orders po ON po.id = vi.po_id
    LEFT JOIN proc_vendors v ON v.id = vi.vendor_id WHERE vi.id = 27 LIMIT 1");
$inv = ($res && ($row = $res->fetch_assoc())) ? $row : array();
if (empty($inv['id'])) { echo "no invoice\n"; exit(1); }

$result = ProcurementPaymentAdviceService::sendPaymentAdviceEmail($inv, 'manual', 177);
echo json_encode($result, JSON_PRETTY_PRINT) . "\n";
