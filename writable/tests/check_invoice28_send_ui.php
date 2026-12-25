<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
spl_autoload_register(function ($class) {
    foreach (array('Config\\' => 'app/Config/', 'App\\' => 'app/') as $p => $b) {
        if (strpos($class, $p) !== 0) continue;
        $f = FCPATH . $b . str_replace('\\', '/', substr($class, strlen($p))) . '.php';
        if (is_file($f)) { require_once $f; return; }
    }
});
$proc = Config\Procurement_Native_Database::connect();
$r = $proc->query("SELECT vi.*, po.po_no, v.vendor_name, v.email, v.primary_contact_email
    FROM proc_pm_vendor_invoices vi
    LEFT JOIN proc_pm_purchase_orders po ON po.id = vi.po_id
    LEFT JOIN proc_vendors v ON v.id = vi.vendor_id
    WHERE vi.id = 28")->fetch_assoc();
$r = App\Services\procurement\ProcurementVendorContactService::applyResolvedEmail($r);
$v = App\Services\procurement\ProcurementPaymentAdviceService::validateSend($r, 'manual');
$p = App\Services\procurement\ProcurementPaymentAdviceService::buildEmailPreview($r);
echo json_encode(array('validate' => $v, 'preview_can_send' => $p['preview']['can_send'] ?? null), JSON_PRETTY_PRINT);
