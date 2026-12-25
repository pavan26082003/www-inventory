<?php
require __DIR__ . '/../../app/Config/ERP_Database.php';
require __DIR__ . '/../../app/Config/Inventory_Database.php';
require __DIR__ . '/../../app/Config/Procurement_Native_Database.php';
$erp = Config\ERP_Database::connect();
$inv = Config\Inventory_Database::connect();
$p = Config\Procurement_Native_Database::connect();

echo "Active ERP requests:\n";
$r = $erp->query("SELECT id, request_no, request_title, request_type, request_status FROM erp_requests WHERE status != 'deleted' ORDER BY id");
while ($row = $r->fetch_assoc()) {
    echo json_encode($row) . "\n";
}

echo "\nInbound 25:\n";
$r = $inv->query("SELECT id, delivery_no, inbound_status, reference_id, vendor_id FROM inventory_inbound_deliveries WHERE id=25");
echo json_encode($r->fetch_assoc()) . "\n";

echo "\nReceiving lines (inbound 25):\n";
$r = $inv->query("SELECT item_code, item_name, ordered_qty, accepted_qty, damaged_qty, rejected_qty FROM inventory_inbound_receiving_lines WHERE inbound_delivery_id=25 ORDER BY id");
while ($row = $r->fetch_assoc()) {
    echo json_encode($row) . "\n";
}

echo "\nPRN rows remaining:\n";
$r = $p->query("SELECT id, return_no, erp_request_id, return_status FROM proc_pm_purchase_returns WHERE status != 'deleted'");
while ($row = $r->fetch_assoc()) {
    echo json_encode($row) . "\n";
}
