<?php
require __DIR__ . '/../../app/Config/Inventory_Database.php';
$inv = Config\Inventory_Database::connect();
$q = $inv->query("SELECT id, item_code, sku, item_name FROM inventory_items WHERE id IN (4) OR item_code IN ('PKG-BOX-001','ITM-00004')");
while ($q && ($r = $q->fetch_assoc())) echo json_encode($r) . PHP_EOL;

echo "\nVouchers for inbound 30:\n";
$q = $inv->query("SELECT v.id, v.voucher_no, v.voucher_date, vi.item_id, i.item_code, i.item_name, vi.quantity
    FROM inventory_stock_vouchers v
    JOIN inventory_stock_voucher_items vi ON vi.voucher_id=v.id
    JOIN inventory_items i ON i.id=vi.item_id
    WHERE v.reference_type='inbound_delivery' AND v.reference_id=30");
while ($q && ($r = $q->fetch_assoc())) echo json_encode($r) . PHP_EOL;

echo "\nLedger rows for item 4:\n";
$q = $inv->query("SELECT id, voucher_no, movement_type, quantity_in, quantity_out, balance_after, reference_type, reference_id, remarks
    FROM inventory_stock_ledger WHERE item_id=4 ORDER BY id DESC LIMIT 10");
while ($q && ($r = $q->fetch_assoc())) echo json_encode($r) . PHP_EOL;
