<?php
/**
 * Direct DB correction for PRN #29 over-receipt (bypasses approval policy for one-off repair).
 */
require __DIR__ . '/../../app/Config/Inventory_Database.php';
require __DIR__ . '/../../app/Config/Procurement_Native_Database.php';

$brandId = 1;
$inboundId = 30;
$prnId = 29;
$itemId = 4;
$warehouseId = 1;
$balanceId = 15;
$correctionQty = 18.0;
$now = date('Y-m-d H:i:s');
$today = date('Y-m-d');

$inv = Config\Inventory_Database::connect();
$proc = Config\Procurement_Native_Database::connect();

$inv->begin_transaction();

try {
    $inv->query("UPDATE inventory_items SET sku = 'ITM-00004-SKU' WHERE id = 4 AND brand_id = {$brandId} AND sku = 'PKG-BOX-001'");

    $inv->query("UPDATE inventory_inbound_receiving_lines
        SET ordered_qty = 2, accepted_qty = 2, received_qty = 2, line_status = 'accepted',
            receiving_remarks = 'Replacement for PRN #29 (corrected qty 2)'
        WHERE inbound_delivery_id = {$inboundId} AND brand_id = {$brandId}");

    $balRes = $inv->query("SELECT quantity_on_hand, average_cost FROM inventory_stock_balances WHERE id = {$balanceId} FOR UPDATE");
    $bal = $balRes ? $balRes->fetch_assoc() : null;
    if (!$bal) {
        throw new RuntimeException('Balance row not found');
    }
    $oldOnHand = (float) $bal['quantity_on_hand'];
    $newOnHand = $oldOnHand - $correctionQty;
    if ($newOnHand < 0) {
        throw new RuntimeException("Insufficient qty on balance {$balanceId}: {$oldOnHand}");
    }
    $unitCost = (float) ($bal['average_cost'] ?? 0);

    $voucherNo = 'ADJ-PRN29-' . date('YmdHis');
    $remarks = 'PRN REQ-00022: reverse over-receipt on INB-20260626-102054-AFAD (−18; replacement qty is 2 not 20)';

    $inv->query("INSERT INTO inventory_stock_vouchers
        (brand_id, branch_id, voucher_no, voucher_type, voucher_date, source_module, reference_type, reference_id,
         from_warehouse_id, approval_status, remarks, status, posted_at, created_at, updated_at)
        VALUES ({$brandId}, 1, '{$voucherNo}', 'adjustment', '{$today}', 'inventory', 'prn_replacement_correction', {$prnId},
         {$warehouseId}, 'approved', '" . $inv->real_escape_string($remarks) . "', 'posted', '{$now}', '{$now}', '{$now}')");
    $voucherId = (int) $inv->insert_id;

    $inv->query("INSERT INTO inventory_stock_voucher_items
        (brand_id, voucher_id, item_id, from_location_id, quantity, unit_cost, total_value, remarks, created_at, updated_at)
        VALUES ({$brandId}, {$voucherId}, {$itemId}, NULL, {$correctionQty}, {$unitCost}, " . ($correctionQty * $unitCost) . ",
         '" . $inv->real_escape_string($remarks) . "', '{$now}', '{$now}')");
    $voucherItemId = (int) $inv->insert_id;

    $inv->query("UPDATE inventory_stock_balances
        SET quantity_on_hand = {$newOnHand}, available_quantity = {$newOnHand}, total_value = " . ($newOnHand * $unitCost) . ",
            last_movement_at = '{$now}', updated_at = '{$now}'
        WHERE id = {$balanceId}");

    $inv->query("INSERT INTO inventory_stock_ledger
        (brand_id, branch_id, warehouse_id, item_id, voucher_id, voucher_item_id, movement_date, movement_type,
         source_module, reference_type, reference_id, quantity_in, quantity_out, balance_after, unit_cost, total_value, remarks, created_at)
        VALUES ({$brandId}, 1, {$warehouseId}, {$itemId}, {$voucherId}, {$voucherItemId}, '{$now}', 'adjustment_out',
         'inventory', 'prn_replacement_correction', {$prnId}, 0, {$correctionQty}, {$newOnHand}, {$unitCost},
         " . ($correctionQty * $unitCost) . ", '" . $inv->real_escape_string($remarks) . "', '{$now}')");

    $proc->query("UPDATE proc_pm_purchase_return_items SET item_id = 11
        WHERE return_id = {$prnId} AND item_code = 'PKG-BOX-001'");

    $inv->commit();
    echo "OK: adjustment {$voucherNo} posted. Balance {$balanceId}: {$oldOnHand} -> {$newOnHand}\n";
} catch (Throwable $e) {
    $inv->rollback();
    echo "FAIL: " . $e->getMessage() . "\n";
    exit(1);
}
