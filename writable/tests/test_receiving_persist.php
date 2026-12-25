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
$deliveryId = 8;

$detail = $model->getInboundDeliveryDetail($ctx, $deliveryId);
$items = isset($detail['items']) ? $detail['items'] : array();
if (empty($items)) {
    echo "FAIL: no items on inbound {$deliveryId}\n";
    exit(1);
}

$item = $items[0];
$payload = array(
    'delivery_id' => $deliveryId,
    'lines' => array(
        array(
            'item_id' => (int) ($item['item_id'] ?? 0),
            'item_code' => (string) ($item['item_code'] ?? ''),
            'item_name' => (string) ($item['item_name'] ?? 'Item'),
            'ordered_qty' => (float) ($item['ordered_qty'] ?? 0),
            'received_qty' => (float) ($item['received_qty'] ?? ($item['ordered_qty'] ?? 0)),
            'accepted_qty' => (float) ($item['accepted_qty'] ?? 5),
            'rejected_qty' => 0,
            'damaged_qty' => 0,
            'batch_no' => 'BATCH-TEST-001',
            'storage_location' => 'Rack A-12',
            'receiving_remarks' => 'Persistence test remarks',
        ),
    ),
);

try {
    $save = $model->saveInboundReceivingLines($ctx, $payload);
    echo "Saved {$save['saved_lines']} line(s)\n";
} catch (Throwable $e) {
    echo 'FAIL save: ' . $e->getMessage() . "\n";
    exit(1);
}

$detail2 = $model->getInboundDeliveryDetail($ctx, $deliveryId);
$item2 = $detail2['items'][0] ?? array();
$batch = (string) ($item2['batch_no'] ?? '');
$loc = (string) ($item2['location_code'] ?? ($item2['storage_location'] ?? ''));
$remarks = (string) ($item2['receiving_remarks'] ?? '');

$ok = ($batch === 'BATCH-TEST-001' && $loc === 'Rack A-12' && $remarks === 'Persistence test remarks');
echo ($ok ? 'PASS' : 'FAIL') . " persistence batch={$batch} loc={$loc} remarks={$remarks}\n";
exit($ok ? 0 : 1);
