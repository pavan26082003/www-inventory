<?php
require __DIR__ . '/../../app/Config/Inventory_Database.php';
$inv = Config\Inventory_Database::connect();

echo "=== Ledger items 4 and 11 ===\n";
$q = $inv->query("SELECT id, item_id, movement_type, quantity_in, quantity_out, balance_after, reference_type, reference_id, movement_date
    FROM inventory_stock_ledger WHERE item_id IN (4, 11) ORDER BY movement_date DESC, id DESC LIMIT 20");
while ($q && ($r = $q->fetch_assoc())) {
    echo json_encode($r) . PHP_EOL;
}

echo "\n=== Balances ===\n";
$q = $inv->query("SELECT item_id, warehouse_id, quantity_on_hand FROM inventory_stock_balances WHERE item_id IN (4,11)");
while ($q && ($r = $q->fetch_assoc())) echo json_encode($r) . PHP_EOL;

echo "\n=== PRN 29 stock out (return) ===\n";
$q = $inv->query("SELECT v.voucher_no, v.voucher_type, vi.item_id, i.item_code, vi.quantity
    FROM inventory_stock_vouchers v
    JOIN inventory_stock_voucher_items vi ON vi.voucher_id=v.id
    JOIN inventory_items i ON i.id=vi.item_id
    WHERE v.reference_type IN ('purchase_return','procurement_return','erp_request')
    ORDER BY v.id DESC LIMIT 15");
while ($q && ($r = $q->fetch_assoc())) echo json_encode($r) . PHP_EOL;

echo "\n=== Inbound 26 (source PRN return) ===\n";
$q = $inv->query("SELECT * FROM inventory_inbound_receiving_lines WHERE inbound_delivery_id=26");
while ($q && ($r = $q->fetch_assoc())) echo json_encode($r) . PHP_EOL;
