<?php
$erp = new mysqli('127.0.0.1', 'root', 'mysql', 'erp_db', 3306);
$proc = new mysqli('127.0.0.1', 'root', 'mysql', 'procurement_db', 3306);

echo "=== INBOUND DELIVERIES ===\n";
$r = $erp->query("SELECT id, delivery_no, inbound_status, reference_type, reference_id, vendor_id, source_module FROM inventory_db.inventory_inbound_deliveries WHERE brand_id=1 ORDER BY id");
while ($row = $r->fetch_assoc()) {
    echo json_encode($row) . "\n";
}

echo "\n=== PROCUREMENT POs ===\n";
$r2 = $proc->query("SELECT id, po_number, vendor_id, erp_inventory_request_id, erp_request_id, po_status FROM proc_pm_purchase_orders WHERE brand_id=1 ORDER BY id DESC LIMIT 5");
while ($row = $r2->fetch_assoc()) {
    echo json_encode($row) . "\n";
}

echo "\n=== ERP REQUESTS (recent) ===\n";
$r3 = $erp->query("SELECT id, request_no, request_status, target_module, fulfillment_status FROM erp_requests WHERE brand_id=1 ORDER BY id DESC LIMIT 8");
while ($row = $r3->fetch_assoc()) {
    echo json_encode($row) . "\n";
}

echo "\n=== MIR QUEUE (pending) ===\n";
$r4 = $erp->query("SELECT id, request_id, target_module, request_status FROM erp_module_integration_requests WHERE request_status='pending' ORDER BY id DESC LIMIT 5");
while ($row = $r4->fetch_assoc()) {
    echo json_encode($row) . "\n";
}
