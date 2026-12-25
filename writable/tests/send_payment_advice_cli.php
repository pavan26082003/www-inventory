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
require_once FCPATH . 'system/Common.php';
require_once FCPATH . 'system/Config/Services.php';

use App\Services\procurement\ProcurementPaymentAdviceService;
use Config\Services;

$proc = Config\Procurement_Native_Database::connect();
$inv = $proc->query("SELECT vi.*, po.po_no, v.email, v.vendor_name FROM proc_pm_vendor_invoices vi
    LEFT JOIN proc_pm_purchase_orders po ON po.id = vi.po_id
    LEFT JOIN proc_vendors v ON v.id = vi.vendor_id
    WHERE vi.id = 27 LIMIT 1")->fetch_assoc();
if (!$inv) { echo "invoice 27 not found\n"; exit(1); }

$ref = new ReflectionClass(ProcurementPaymentAdviceService::class);
$m = $ref->getMethod('resolveMailTransportAndIdentity');
$m->setAccessible(true);
$setup = $m->invoke(null, 1);
echo "mail setup source: " . ($setup['source'] ?? '') . "\n";
echo "from: " . ($setup['from'] ?? '') . "\n";
echo "host: " . ($setup['transport']['SMTPHost'] ?? '') . "\n";

$result = ProcurementPaymentAdviceService::sendPaymentAdviceEmail($inv, 'manual', 177);
echo json_encode($result, JSON_PRETTY_PRINT) . "\n";
