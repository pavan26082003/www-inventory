<?php
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require realpath(FCPATH . 'system/Test/bootstrap.php');

$proc = Config\Procurement_Native_Database::connect();

echo "-- POs with items, brand 1 --" . PHP_EOL;
$res = $proc->query("SELECT po.id, po.po_no, po.po_status, po.vendor_accept_status, po.inventory_send_status,
    (SELECT COUNT(*) FROM proc_pm_purchase_order_items i WHERE i.po_id = po.id) AS item_count
    FROM proc_pm_purchase_orders po WHERE po.brand_id = 1 ORDER BY po.id DESC LIMIT 15");
while ($row = $res->fetch_assoc()) { echo json_encode($row) . PHP_EOL; }

echo PHP_EOL . "-- Purchase returns brand 1 with replacement type --" . PHP_EOL;
$res2 = $proc->query("SELECT id, return_no, return_type, expected_resolution, vendor_accept_status, replacement_status, return_status FROM proc_pm_purchase_returns WHERE brand_id = 1 ORDER BY id DESC LIMIT 10");
while ($row = $res2->fetch_assoc()) { echo json_encode($row) . PHP_EOL; }
