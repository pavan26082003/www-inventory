<?php
ini_set('memory_limit', '256M');
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
define('ENVIRONMENT', 'development');
$_SERVER['HTTP_HOST'] = 'localhost';
chdir(FCPATH);
require realpath(FCPATH . 'app/Config/Paths.php');
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app = Config\Services::codeigniter();
$app->initialize();

use App\Services\procurement\ProcurementPaymentAdviceService;

$proc = Config\Procurement_Native_Database::connect();
$res = $proc->query("SELECT vi.*, po.po_no, v.email, v.vendor_name FROM proc_pm_vendor_invoices vi
    LEFT JOIN proc_pm_purchase_orders po ON po.id = vi.po_id
    LEFT JOIN proc_vendors v ON v.id = vi.vendor_id
    WHERE vi.id = 27 LIMIT 1");
$inv = ($res && ($row = $res->fetch_assoc())) ? $row : array();
if (empty($inv['id'])) {
    echo "Invoice 27 not found\n";
    exit(1);
}

echo "Sending payment advice for invoice 27 to " . ($inv['email'] ?? '') . "...\n";
$result = ProcurementPaymentAdviceService::sendPaymentAdviceEmail($inv, 'manual', 177);
echo json_encode(array(
    'success' => $result['success'] ?? false,
    'message' => $result['message'] ?? '',
    'mail_status' => $result['mail_status'] ?? '',
    'mail_log_id' => $result['mail_log_id'] ?? 0,
), JSON_PRETTY_PRINT) . PHP_EOL;

$log = $proc->query("SELECT id, mail_status, LEFT(error_message,120) err FROM proc_vendor_payment_advice_mail_logs WHERE invoice_id=27 ORDER BY id DESC LIMIT 1");
if ($log && ($r = $log->fetch_assoc())) {
    echo "Latest mail log: " . json_encode($r) . PHP_EOL;
}
