<?php
require __DIR__ . '/../../app/Config/Inventory_Database.php';
require __DIR__ . '/../../app/Config/Procurement_Native_Database.php';

$p = Config\Procurement_Native_Database::connect();
$inv = Config\Inventory_Database::connect();

echo "=== PRN REQ-00022 / id 29 ===\n";
$r = $p->query("SELECT id, return_no, return_type, expected_resolution, vendor_accept_status, prn_status, return_status,
    replacement_status, inventory_status, inventory_replacement_erp_request_id, inbound_delivery_id, po_id, financial_settlement_status
    FROM proc_pm_purchase_returns WHERE id = 29 OR return_no = 'REQ-00022' LIMIT 1");
if ($r && ($row = $r->fetch_assoc())) {
    echo json_encode($row, JSON_PRETTY_PRINT) . "\n";
    $replId = (int) ($row['inventory_replacement_erp_request_id'] ?? 0);
    if ($replId > 0) {
        $q = $inv->query("SELECT id, delivery_no, inbound_status, reference_type, reference_id FROM inventory_inbound_deliveries WHERE id = {$replId} LIMIT 1");
        if ($q && ($inb = $q->fetch_assoc())) {
            echo "replacement_inbound: " . json_encode($inb) . "\n";
        }
    }
    $inbId = (int) ($row['inbound_delivery_id'] ?? 0);
    if ($inbId > 0) {
        $q = $inv->query("SELECT id, delivery_no, inbound_status, reference_type, reference_id FROM inventory_inbound_deliveries WHERE id = {$inbId} LIMIT 1");
        if ($q && ($inb = $q->fetch_assoc())) {
            echo "source_inbound: " . json_encode($inb) . "\n";
        }
    }
}

echo "\n=== All replacement inbounds for PRN 29 ===\n";
$q = $inv->query("SELECT id, delivery_no, inbound_status, reference_type, reference_id, created_at
    FROM inventory_inbound_deliveries WHERE reference_type = 'prn_replacement' AND reference_id = 29 ORDER BY id DESC");
if ($q) {
    while ($row = $q->fetch_assoc()) {
        echo json_encode($row) . "\n";
    }
}
