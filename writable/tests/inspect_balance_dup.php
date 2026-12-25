<?php
require __DIR__ . '/../../app/Config/Inventory_Database.php';
$inv = Config\Inventory_Database::connect();

echo "=== All balances item 4 ===\n";
$q = $inv->query("SELECT id, brand_id, branch_id, warehouse_id, location_id, quantity_on_hand, status, created_at FROM inventory_stock_balances WHERE item_id=4");
while ($q && ($r = $q->fetch_assoc())) echo json_encode($r) . PHP_EOL;

echo "\n=== Opening voucher item 4 ===\n";
$q = $inv->query("SELECT v.id, v.voucher_no, vi.quantity, v.to_warehouse_id, vi.to_location_id
    FROM inventory_stock_vouchers v JOIN inventory_stock_voucher_items vi ON vi.voucher_id=v.id
    WHERE vi.item_id=4 AND v.voucher_type='opening'");
while ($q && ($r = $q->fetch_assoc())) echo json_encode($r) . PHP_EOL;

echo "\n=== Stock in vouchers item 4 ===\n";
$q = $inv->query("SELECT v.id, v.voucher_no, vi.quantity, v.to_warehouse_id, vi.to_location_id, v.reference_id
    FROM inventory_stock_vouchers v JOIN inventory_stock_voucher_items vi ON vi.voucher_id=v.id
    WHERE vi.item_id=4 AND v.voucher_type='stock_in' ORDER BY v.id");
while ($q && ($r = $q->fetch_assoc())) echo json_encode($r) . PHP_EOL;
