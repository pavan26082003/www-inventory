<?php
/**
 * Remove demo/mock ERP requests that never posted stock-in,
 * then prepare PO #5 + inbound #25 for a 5-item PRN sample (return 1 item type from UI).
 *
 * Run: php writable/tests/cleanup_and_setup_prn_sample.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require $root . '/app/Config/ERP_Database.php';
require $root . '/app/Config/Inventory_Database.php';
require $root . '/app/Config/Procurement_Native_Database.php';

$erp = Config\ERP_Database::connect();
$inv = Config\Inventory_Database::connect();
$proc = Config\Procurement_Native_Database::connect();

$brandId = 1;
$stockInInboundIds = array(6, 7, 8); // posted stock vouchers — do not remove

function say(string $msg): void
{
    echo $msg . PHP_EOL;
}

function esc($db, $v): string
{
    return $db->real_escape_string((string) $v);
}

$erp->begin_transaction();
$inv->begin_transaction();
$proc->begin_transaction();

try {
    // --- 1. Collect ERP request ids safe to remove ---
    $idsToRemove = array();
    $res = $erp->query("SELECT id, request_no, request_title, request_type FROM erp_requests WHERE status != 'deleted'");
    while ($row = $res->fetch_assoc()) {
        $id = (int) $row['id'];
        $no = (string) $row['request_no'];
        $title = (string) $row['request_title'];
        $type = (string) $row['request_type'];

        if (strpos($no, 'MOCK-') === 0) {
            $idsToRemove[] = $id;
            continue;
        }
        if (stripos($title, 'Mock sales fulfillment') !== false) {
            $idsToRemove[] = $id;
            continue;
        }
        if (stripos($title, 'Notification test') !== false) {
            $idsToRemove[] = $id;
            continue;
        }
        if ($type === 'purchase_return_request' && $id !== 0) {
            // Remove old PRN test requests except we'll recreate fresh on inbound 25
            $idsToRemove[] = $id;
            continue;
        }
        if ($type === 'material_request' && stripos($title, 'Mock sales') !== false) {
            $idsToRemove[] = $id;
            continue;
        }
        if ($type === 'material_request' && stripos($title, 'SO-DEBUG') !== false) {
            $idsToRemove[] = $id;
            continue;
        }
    }

    // Keep live purchase flows tied to stock-in inbounds (25,26,27) and current REQ-00051 (51)
    $keepRequestIds = array(25, 26, 27, 51);
    $idsToRemove = array_values(array_diff(array_unique($idsToRemove), $keepRequestIds));

    say('Removing ERP requests: ' . implode(',', $idsToRemove));

    if (!empty($idsToRemove)) {
        $in = implode(',', array_map('intval', $idsToRemove));
        $erp->query("UPDATE erp_requests SET status='deleted', request_status='cancelled', updated_at=NOW() WHERE id IN ($in)");
        $erp->query("DELETE FROM erp_request_items WHERE request_id IN ($in)");
        $erp->query("DELETE FROM erp_module_integration_requests WHERE request_id IN ($in)");
    }

    // Remove MIR rows pointing at mock procurement returns / orphan finance rows
    $erp->query("DELETE FROM erp_module_integration_requests WHERE reference_type IN ('procurement_vendor_return','inventory_purchase_return')");

    // --- 2. Procurement mock PRNs ---
    $proc->query("UPDATE proc_pm_purchase_returns SET status='deleted', return_status='deleted', updated_at=NOW() WHERE return_no LIKE 'MOCK-PRN%'");
    $proc->query("UPDATE proc_pm_purchase_returns SET status='deleted', return_status='deleted', updated_at=NOW() WHERE erp_request_id IN (" . (empty($idsToRemove) ? '0' : implode(',', $idsToRemove)) . ")");

    // --- 3. Remove mock replacement inbounds (no stock-in) ---
    $inv->query("DELETE FROM inventory_inbound_receiving_lines WHERE inbound_delivery_id IN (21,22,23,24)");
    $inv->query("DELETE FROM inventory_inbound_deliveries WHERE id IN (21,22,23,24)");
    $inv->query("DELETE FROM inventory_gate_passes WHERE reference_type='inbound_delivery' AND reference_id IN (21,22,23,24)");

    // Demo inbound #1 (no real PO stock-in)
    $inv->query("DELETE FROM inventory_inbound_receiving_lines WHERE inbound_delivery_id = 1");
    $inv->query("DELETE FROM inventory_inbound_deliveries WHERE id = 1");

    // Clear receiving on cancelled inbound 25 before re-seeding sample
    $inv->query("DELETE FROM inventory_inbound_receiving_lines WHERE inbound_delivery_id = 25");

    // --- 4. Extend PO 5 to five item types ---
    $poId = 5;
    $erpRequestId = 51;
    $sampleItems = array(
        array('id' => 4, 'code' => 'ITM-00004', 'name' => 'Carton Box', 'qty' => 20, 'price' => 23.00, 'line' => 1),
        array('id' => 7, 'code' => 'ITM-00007', 'name' => 'Electric Screwdriver', 'qty' => 5, 'price' => 6.00, 'line' => 2),
        array('id' => 8, 'code' => 'RM-MOTOR-001', 'name' => 'BLDC Motor 24V', 'qty' => 2, 'price' => 34.00, 'line' => 3),
        array('id' => 9, 'code' => 'RM-PCB-001', 'name' => 'Controller PCB Board', 'qty' => 10, 'price' => 45.00, 'line' => 4),
        array('id' => 10, 'code' => 'RM-WIRE-001', 'name' => 'Copper Wire 1mm', 'qty' => 15, 'price' => 12.00, 'line' => 5),
    );

    $proc->query("DELETE FROM proc_pm_purchase_order_items WHERE po_id = {$poId}");
    foreach ($sampleItems as $item) {
        $proc->query("INSERT INTO proc_pm_purchase_order_items
            (po_id, line_no, item_code, item_name, uom, ordered_qty, unit_price, line_total, created_at)
            VALUES ({$poId}, {$item['line']}, '" . esc($proc, $item['code']) . "', '" . esc($proc, $item['name']) . "', 'Nos',
            {$item['qty']}, {$item['price']}, " . ($item['qty'] * $item['price']) . ", NOW())");
    }

    // Sync ERP request 51 items to 5 lines
    $erp->query("DELETE FROM erp_request_items WHERE request_id = {$erpRequestId}");
    foreach ($sampleItems as $item) {
        $erp->query("INSERT INTO erp_request_items
            (request_id, brand_id, line_no, item_source_module, item_reference_type, item_reference_id,
             item_code, item_name, requested_qty, estimated_unit_price, estimated_total, currency_code, item_status, status, created_at, updated_at)
            VALUES ({$erpRequestId}, {$brandId}, {$item['line']}, 'inventory', 'inventory_item', {$item['id']},
            '" . esc($erp, $item['code']) . "', '" . esc($erp, $item['name']) . "', {$item['qty']}, {$item['price']}, " . ($item['qty'] * $item['price']) . ",
            'INR', 'ordered', 'active', NOW(), NOW())");
    }
    $erp->query("UPDATE erp_requests SET request_status='approved', fulfillment_status='po_sent_to_inventory', request_title='PRN sample purchase (5 items)', updated_at=NOW() WHERE id = {$erpRequestId}");

    // --- 5. Reset inbound 25 for PO 5 sample receiving ---
    $inboundId = 25;
    $inv->query("UPDATE inventory_inbound_deliveries SET
        inbound_status='checking',
        reference_type='purchase_order',
        reference_id={$poId},
        vendor_id=2,
        delivery_date=CURDATE(),
        updated_at=NOW()
        WHERE id = {$inboundId}");

    foreach ($sampleItems as $item) {
        $accepted = $item['id'] === 8 ? 1.000 : (float) $item['qty'];
        $damaged = $item['id'] === 8 ? 1.000 : 0.000;
        $rejected = 0.000;
        $received = $accepted + $damaged + $rejected;
        $notes = $item['id'] === 8 ? 'Motor housing cracked — return one unit to vendor' : '';
        $inv->query("INSERT INTO inventory_inbound_receiving_lines
            (brand_id, inbound_delivery_id, item_id, item_code, item_name, ordered_qty, received_qty, accepted_qty, damaged_qty, rejected_qty, line_status, notes, created_at, updated_at)
            VALUES ({$brandId}, {$inboundId}, {$item['id']}, '" . esc($inv, $item['code']) . "', '" . esc($inv, $item['name']) . "',
            {$item['qty']}, {$received}, {$accepted}, {$damaged}, {$rejected}, 'checking', '" . esc($inv, $notes) . "', NOW(), NOW())");
    }

    $erp->commit();
    $inv->commit();
    $proc->commit();

    say('');
    say('=== Cleanup + PRN sample setup complete ===');
    say('Purchase request: REQ-00020 (erp_request_id=51)');
    say('PO: PO-20260626-015745-564 (id=5) — 5 item types');
    say('Inbound: INB-20260626-015803-4C16 (id=25) — status=checking');
    say('Return candidate: BLDC Motor 24V (RM-MOTOR-001) — 1 damaged of 2 ordered');
    say('');
    say('UI steps:');
    say('1. Inventory → Inbound Deliveries → open INB-20260626-015803-4C16');
    say('2. Exceptions / PRN tab → Create PRN (quality rejected / replacement)');
    say('3. Procurement → Purchase Returns → Review PRN → send to vendor');
    say('');
    say('Stock-in inbounds kept untouched: ' . implode(',', $stockInInboundIds));
} catch (Throwable $e) {
    $erp->rollback();
    $inv->rollback();
    $proc->rollback();
    fwrite(STDERR, 'FAILED: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
