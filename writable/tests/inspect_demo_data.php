<?php

require __DIR__ . '/../../app/Config/ERP_Database.php';
require __DIR__ . '/../../app/Config/Inventory_Database.php';
require __DIR__ . '/../../app/Config/Procurement_Native_Database.php';

$erp = Config\ERP_Database::connect();
$inv = Config\Inventory_Database::connect();
$proc = Config\Procurement_Native_Database::connect();

function dumpRows($db, $sql, $label)
{
    echo "\n=== {$label} ===\n";
    $res = $db->query($sql);
    if (!$res) {
        echo $db->error . "\n";
        return;
    }
    while ($row = $res->fetch_assoc()) {
        echo json_encode($row, JSON_UNESCAPED_UNICODE) . "\n";
    }
}

dumpRows($erp, "SELECT id, request_no, request_type, request_title, request_status, fulfillment_status, source_module, target_module, created_at FROM erp_requests WHERE status != 'deleted' ORDER BY id DESC LIMIT 40", 'ERP REQUESTS');
dumpRows($erp, "SELECT id, request_id, source_module, target_module, request_status, reference_type, reference_id, created_at FROM erp_module_integration_requests ORDER BY id DESC LIMIT 30", 'MIR');
dumpRows($inv, "SHOW TABLES", 'INV TABLES');
dumpRows($inv, "SELECT id, delivery_no, inbound_status, reference_type, reference_id, vendor_id, stock_in_posted, brand_id, created_at FROM inventory_inbound_deliveries ORDER BY id DESC LIMIT 25", 'INBOUND');
dumpRows($inv, "SELECT id, delivery_id, item_id, accepted_qty, rejected_qty, damaged_qty FROM inventory_inbound_receiving_lines ORDER BY id DESC LIMIT 30", 'RECEIVING LINES');
dumpRows($inv, "SELECT id, reference_type, reference_id, movement_type, voucher_no, created_at FROM inventory_stock_movements WHERE reference_type='inbound_delivery' ORDER BY id DESC LIMIT 20", 'STOCK MOVEMENTS');
dumpRows($inv, "SELECT id, item_code, item_name, status FROM inventory_items WHERE brand_id=1 AND status='active' ORDER BY id LIMIT 20", 'ITEMS');
dumpRows($proc, "SELECT id, po_no, vendor_id, erp_inventory_request_id, inventory_send_status, vendor_accept_status FROM proc_pm_purchase_orders ORDER BY id DESC LIMIT 15", 'POs');
dumpRows($proc, "SELECT id, return_no, erp_request_id, po_id, return_status, prn_status FROM proc_pm_purchase_returns WHERE status != 'deleted' ORDER BY id DESC LIMIT 15", 'PRNs');
