<?php
require __DIR__ . '/../../app/Config/Inventory_Database.php';
require __DIR__ . '/../../app/Config/Procurement_Native_Database.php';

$p = Config\Procurement_Native_Database::connect();
$inv = Config\Inventory_Database::connect();

$inbId = 30;
echo "=== Inbound {$inbId} ===\n";
$q = $inv->query("SELECT * FROM inventory_inbound_deliveries WHERE id = {$inbId} LIMIT 1");
if ($q && ($inb = $q->fetch_assoc())) {
    echo json_encode($inb, JSON_PRETTY_PRINT) . "\n";
    $prnId = (int) ($inb['reference_id'] ?? 0);
} else {
    die("inbound not found\n");
}

echo "\n=== Receiving lines inbound {$inbId} ===\n";
$q = $inv->query("SELECT * FROM inventory_inbound_receiving_lines WHERE inbound_delivery_id = {$inbId} ORDER BY id");
if ($q) {
    while ($row = $q->fetch_assoc()) {
        echo json_encode($row) . "\n";
    }
}

echo "\n=== PO lines for po_id " . (int)($inb['po_id'] ?? 0) . " ===\n";
$poId = (int) ($inb['po_id'] ?? 0);
if ($poId > 0) {
    $q = $p->query("SELECT item_id, item_code, item_name, uom, ordered_qty, received_qty FROM proc_pm_purchase_order_items WHERE po_id = {$poId}");
    if ($q) {
        while ($row = $q->fetch_assoc()) {
            echo json_encode($row) . "\n";
        }
    }
}

$prnId = (int) ($inb['reference_id'] ?? 0);
echo "\n=== PRN {$prnId} items ===\n";
$q = $p->query("SELECT item_id, item_code, item_name, uom, return_qty, replacement_qty, unit_price FROM proc_pm_purchase_return_items WHERE return_id = {$prnId}");
if ($q) {
    while ($row = $q->fetch_assoc()) {
        echo json_encode($row) . "\n";
    }
}

echo "\n=== PRN header ===\n";
$q = $p->query("SELECT id, return_no, return_type, erp_request_id FROM proc_pm_purchase_returns WHERE id = {$prnId}");
if ($q && ($row = $q->fetch_assoc())) {
    echo json_encode($row, JSON_PRETTY_PRINT) . "\n";
}
