<?php
require __DIR__ . '/../../app/Config/Inventory_Database.php';
$inv = Config\Inventory_Database::connect();
foreach (['inventory_inbound_deliveries','inventory_inbound_receiving_lines','inventory_stock_vouchers'] as $t) {
    echo "\n=== DESCRIBE $t ===\n";
    $r = $inv->query("DESCRIBE `$t`");
    while ($row = $r->fetch_assoc()) echo $row['Field'] . ' ' . $row['Type'] . "\n";
}
echo "\n=== INBOUND ALL ===\n";
$r = $inv->query("SELECT * FROM inventory_inbound_deliveries ORDER BY id DESC");
while ($row = $r->fetch_assoc()) echo json_encode($row) . "\n";
echo "\n=== VOUCHERS inbound ===\n";
$r = $inv->query("SELECT id, voucher_no, voucher_type, reference_type, reference_id, status FROM inventory_stock_vouchers WHERE reference_type='inbound_delivery' ORDER BY id DESC");
while ($row = $r->fetch_assoc()) echo json_encode($row) . "\n";
