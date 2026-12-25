<?php
require __DIR__ . '/../../app/Config/Procurement_Native_Database.php';
require __DIR__ . '/../../app/Config/ERP_Database.php';
$proc = Config\Procurement_Native_Database::connect();
$erp = Config\ERP_Database::connect();

echo "=== PO 5 items ===\n";
$r = $proc->query("SELECT * FROM proc_pm_purchase_order_items WHERE po_id=5");
while ($row = $r->fetch_assoc()) echo json_encode($row) . "\n";

echo "\n=== PO 4 items ===\n";
$r = $proc->query("SELECT * FROM proc_pm_purchase_order_items WHERE po_id=4");
while ($row = $r->fetch_assoc()) echo json_encode($row) . "\n";

echo "\n=== PO 5 header ===\n";
$r = $proc->query("SELECT id, po_no, vendor_id, erp_inventory_request_id, sourcing_request_id FROM proc_pm_purchase_orders WHERE id=5");
echo json_encode($r->fetch_assoc()) . "\n";

echo "\n=== Receiving lines inbound 8 ===\n";
require __DIR__ . '/../../app/Config/Inventory_Database.php';
$inv = Config\Inventory_Database::connect();
$r = $inv->query("SELECT * FROM inventory_inbound_receiving_lines WHERE inbound_delivery_id=8");
while ($row = $r->fetch_assoc()) echo json_encode($row) . "\n";

echo "\n=== ERP request 51 items ===\n";
$r = $erp->query("SELECT * FROM erp_request_items WHERE request_id=51");
while ($row = $r->fetch_assoc()) echo json_encode($row) . "\n";
