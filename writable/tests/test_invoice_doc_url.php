<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
define('ENVIRONMENT', 'development');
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

$model = new App\Models\Inventory\InventoryLogisticsModel();
$ctx = array('brand_id' => 1, 'branch_id' => 1, 'user_id' => 177, 'can_access' => true);

$found = 0;
for ($id = 1; $id <= 20; $id++) {
    try {
        $d = $model->getInboundDeliveryDetail($ctx, $id);
        if (empty($d['inbound'])) {
            continue;
        }
        $invoices = isset($d['invoices']) ? $d['invoices'] : array();
        $docs = isset($d['documents']) ? $d['documents'] : array();
        $vendorDoc = null;
        foreach ($docs as $doc) {
            if ((string) ($doc['type'] ?? '') === 'vendor_invoice') {
                $vendorDoc = $doc;
                break;
            }
        }
        if (empty($invoices) && (!$vendorDoc || ($vendorDoc['status'] ?? '') !== 'available')) {
            continue;
        }
        $found++;
        echo "inbound id={$id} delivery=" . ($d['inbound']['delivery_no'] ?? '') . "\n";
        foreach ($invoices as $inv) {
            echo "  invoice: " . ($inv['invoice_no'] ?? '') . " attachment_status=" . ($inv['attachment_status'] ?? '') . "\n";
            echo "    attachment_url=" . ($inv['attachment_url'] ?? '') . "\n";
            echo "    attachment_path=" . ($inv['attachment_path'] ?? '') . "\n";
            echo "    message=" . ($inv['attachment_message'] ?? '') . "\n";
        }
        if ($vendorDoc) {
            echo "  vendor_invoice doc: status=" . ($vendorDoc['status'] ?? '') . " url=" . ($vendorDoc['url'] ?? '') . "\n";
            echo "    file_name=" . ($vendorDoc['file_name'] ?? '') . " message=" . ($vendorDoc['message'] ?? '') . "\n";
        }
        echo "\n";
    } catch (Throwable $e) {
        // skip
    }
}

if ($found === 0) {
    echo "No inbound with invoice attachment found in ids 1-20\n";
}
