<?php
/**
 * Cleanup for INV-E2E-20260730-2a1e75c8 using TEST_MANIFEST.json only.
 * Usage: php cleanup_test.php INV-E2E-20260730-2a1e75c8
 */
$expected = 'INV-E2E-20260730-2a1e75c8';
$runId = isset($argv[1]) ? (string) $argv[1] : '';
if ($runId !== $expected) {
    fwrite(STDERR, "Refusing cleanup: run ID mismatch. Expected {$expected}\n");
    exit(1);
}

define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['CI_ENVIRONMENT'] = 'development';
require realpath(FCPATH . 'app/Config/Paths.php');
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

$dir = __DIR__;
$manifest = json_decode(file_get_contents($dir . '/TEST_MANIFEST.json'), true);
$pre = json_decode(file_get_contents($dir . '/PRE_TEST_SNAPSHOT.json'), true);
if (!$manifest || !$pre) {
    fwrite(STDERR, "Missing manifest or pre snapshot\n");
    exit(1);
}

$brandId = 1;
$itemId = (int) ($manifest['item']['id'] ?? 26);
$warehouseId = (int) ($manifest['warehouse_id'] ?? 1);
$locationId = (int) ($manifest['location_id'] ?? 1);
$preBal = $pre['item_balance'];

function inv() { return Config\Inventory_Database::connect(); }
function erp() { return Config\ERP_Database::connect(); }
function q1($db, $sql) { $r = $db->query($sql); return ($r && ($row = $r->fetch_assoc())) ? $row : array(); }
function qall($db, $sql) {
    $r = $db->query($sql); $rows = array();
    if ($r) { while ($row = $r->fetch_assoc()) { $rows[] = $row; } }
    return $rows;
}
function deleteByIds($db, $table, array $ids) {
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (empty($ids)) return 0;
    $db->query('DELETE FROM `' . $table . '` WHERE id IN (' . implode(',', $ids) . ')');
    return (int) $db->affected_rows;
}
function idsOf($manifest, $table) {
    $out = array();
    foreach (($manifest['ids'][$table] ?? array()) as $e) { $out[] = (int) $e['id']; }
    return array_values(array_unique(array_filter($out)));
}

$inv = inv();
$erp = erp();
$log = array();

// 1) Restore reserved on test balance rows to pre-test
$bal = q1($inv, "SELECT * FROM inventory_stock_balances WHERE brand_id={$brandId} AND item_id={$itemId} AND warehouse_id={$warehouseId} AND status='active' ORDER BY id LIMIT 1");
if (!empty($bal['id'])) {
    $preReserved = (float) $preBal['reserved_quantity'];
    $onHand = (float) $bal['quantity_on_hand'];
    $avail = $onHand - $preReserved;
    $inv->query(sprintf(
        "UPDATE inventory_stock_balances SET reserved_quantity=%.4f, available_quantity=%.4f, updated_at=NOW() WHERE id=%d AND brand_id=%d AND item_id=%d",
        $preReserved, $avail, (int) $bal['id'], $brandId, $itemId
    ));
    $log[] = 'restored reserved on balance ' . $bal['id'];
}

// 2) Compensate on-hand to pre-test via inventory_db posting
$bal = q1($inv, "SELECT * FROM inventory_stock_balances WHERE brand_id={$brandId} AND item_id={$itemId} AND warehouse_id={$warehouseId} AND status='active' ORDER BY id LIMIT 1");
$onHand = (float) ($bal['quantity_on_hand'] ?? 0);
$target = (float) $preBal['quantity_on_hand'];
$delta = $onHand - $target;
if (abs($delta) > 0.0001) {
    $voucherType = $delta > 0 ? 'stock_out' : 'stock_in';
    $qty = abs($delta);
    $voucherNo = ($voucherType === 'stock_in' ? 'SIN' : 'SOUT') . '-CLN-' . date('YmdHis');
    $fromWh = $voucherType === 'stock_out' ? $warehouseId : 'NULL';
    $toWh = $voucherType === 'stock_in' ? $warehouseId : 'NULL';
    $inv->query(sprintf(
        "INSERT INTO inventory_stock_vouchers (brand_id, branch_id, voucher_no, voucher_type, voucher_date, source_module, reference_type, from_warehouse_id, to_warehouse_id, approval_status, remarks, status, created_by_user_id, approved_by_user_id, approved_at, posted_by_user_id, posted_at, created_at)
         VALUES (1,2,'%s','%s',CURDATE(),'inventory','e2e_cleanup_reverse',%s,%s,'approved','%s CLEANUP','posted',177,177,NOW(),177,NOW(),NOW())",
        $inv->real_escape_string($voucherNo),
        $voucherType,
        $fromWh === 'NULL' ? 'NULL' : (string) (int) $fromWh,
        $toWh === 'NULL' ? 'NULL' : (string) (int) $toWh,
        $inv->real_escape_string($runId)
    ));
    $vid = (int) $inv->insert_id;
    $manifest['ids']['inventory_stock_vouchers'][] = array('id' => $vid, 'role' => 'cleanup');
    $loc = $locationId > 0 ? (string) $locationId : 'NULL';
    $inv->query(sprintf(
        "INSERT INTO inventory_stock_voucher_items (brand_id, voucher_id, item_id, from_location_id, to_location_id, quantity, unit_cost, total_value, remarks, created_at)
         VALUES (1,%d,26,%s,%s,%.4f,10,%.4f,'%s',NOW())",
        $vid,
        $voucherType === 'stock_out' ? $loc : 'NULL',
        $voucherType === 'stock_in' ? $loc : 'NULL',
        $qty,
        $qty * 10,
        $inv->real_escape_string($runId)
    ));
    $viid = (int) $inv->insert_id;
    $manifest['ids']['inventory_stock_voucher_items'][] = array('id' => $viid, 'role' => 'cleanup');
    $newOnHand = $target;
    $newReserved = (float) $preBal['reserved_quantity'];
    $newAvail = $newOnHand - $newReserved;
    if (!empty($bal['id'])) {
        $inv->query(sprintf(
            "UPDATE inventory_stock_balances SET quantity_on_hand=%.4f, reserved_quantity=%.4f, available_quantity=%.4f, total_value=quantity_on_hand*average_cost, updated_at=NOW() WHERE id=%d",
            $newOnHand, $newReserved, $newAvail, (int) $bal['id']
        ));
    }
    $inv->query(sprintf(
        "INSERT INTO inventory_stock_ledger (brand_id, branch_id, warehouse_id, location_id, item_id, voucher_id, voucher_item_id, movement_date, movement_type, source_module, reference_type, quantity_in, quantity_out, balance_after, unit_cost, total_value, remarks, created_by_user_id, created_at)
         VALUES (1,2,1,%s,26,%d,%d,NOW(),'%s','inventory','e2e_cleanup_reverse',%.4f,%.4f,%.4f,10,%.4f,'%s',177,NOW())",
        $loc,
        $vid,
        $viid,
        $voucherType,
        $voucherType === 'stock_in' ? $qty : 0,
        $voucherType === 'stock_out' ? $qty : 0,
        $newOnHand,
        $qty * 10,
        $inv->real_escape_string($runId)
    ));
    $manifest['ids']['inventory_stock_ledger'][] = array('id' => (int) $inv->insert_id, 'role' => 'cleanup');
    $log[] = "compensated {$voucherType} qty={$qty} voucher={$vid}";
}

// Verify stock match
$bal = q1($inv, "SELECT COALESCE(SUM(quantity_on_hand),0) oh, COALESCE(SUM(reserved_quantity),0) rq, COALESCE(SUM(available_quantity),0) aq FROM inventory_stock_balances WHERE brand_id=1 AND item_id={$itemId} AND warehouse_id={$warehouseId} AND status='active'");
if (abs((float)$bal['oh'] - (float)$preBal['quantity_on_hand']) > 0.0001
    || abs((float)$bal['rq'] - (float)$preBal['reserved_quantity']) > 0.0001
    || abs((float)$bal['aq'] - (float)$preBal['available_quantity']) > 0.0001) {
    // If pre had no rows and we are at zeros, OK to delete rows below
    if (!(empty($preBal['row_ids']) && abs((float)$bal['oh']) < 0.0001 && abs((float)$bal['rq']) < 0.0001)) {
        fwrite(STDERR, 'Stock not restored: ' . json_encode($bal) . ' vs ' . json_encode($preBal) . "\n");
        file_put_contents($dir . '/CLEANUP_PARTIAL.json', json_encode(array('log' => $log, 'bal' => $bal), JSON_PRETTY_PRINT));
        exit(2);
    }
}

$order = array(
    array($inv, 'inventory_delivery_proofs'),
    array($inv, 'inventory_outbound_package_items'),
    array($inv, 'inventory_outbound_packages'),
    array($inv, 'inventory_outbound_events'),
    array($inv, 'inventory_outbound_exceptions'),
    array($inv, 'inventory_outbound_reservation_allocations'),
    array($inv, 'inventory_outbound_dispatch_lines'),
    array($inv, 'inventory_gate_passes'),
    array($inv, 'inventory_outbound_dispatches'),
    array($inv, 'inventory_reservation_items'),
    array($inv, 'inventory_reservations'),
    array($inv, 'inventory_request_supply_components'),
    array($inv, 'inventory_request_supply_plan_lines'),
    array($inv, 'inventory_request_supply_plans'),
    array($erp, 'erp_request_module_links'),
    array($erp, 'erp_request_comments'),
    array($erp, 'erp_request_events'),
    array($erp, 'erp_request_items'),
    array($erp, 'erp_requests'),
    array($inv, 'inventory_stock_ledger'),
    array($inv, 'inventory_stock_voucher_items'),
    array($inv, 'inventory_stock_vouchers'),
);

foreach ($order as $pair) {
    list($db, $table) = $pair;
    $ids = idsOf($manifest, $table);
    // Also discover by run id for vouchers/ledger created in this cleanup
    if ($table === 'inventory_stock_vouchers') {
        foreach (qall($inv, "SELECT id FROM inventory_stock_vouchers WHERE remarks LIKE '%" . $inv->real_escape_string($runId) . "%'") as $r) {
            $ids[] = (int) $r['id'];
        }
    }
    if ($table === 'inventory_stock_voucher_items') {
        $vIds = idsOf($manifest, 'inventory_stock_vouchers');
        foreach (qall($inv, "SELECT id FROM inventory_stock_vouchers WHERE remarks LIKE '%" . $inv->real_escape_string($runId) . "%'") as $r) {
            $vIds[] = (int) $r['id'];
        }
        $vIds = array_values(array_unique(array_filter($vIds)));
        if (!empty($vIds)) {
            foreach (qall($inv, 'SELECT id FROM inventory_stock_voucher_items WHERE voucher_id IN (' . implode(',', $vIds) . ')') as $r) {
                $ids[] = (int) $r['id'];
            }
        }
    }
    if ($table === 'inventory_stock_ledger') {
        $vIds = array();
        foreach (qall($inv, "SELECT id FROM inventory_stock_vouchers WHERE remarks LIKE '%" . $inv->real_escape_string($runId) . "%'") as $r) {
            $vIds[] = (int) $r['id'];
        }
        foreach (idsOf($manifest, 'inventory_stock_vouchers') as $vid) { $vIds[] = $vid; }
        $vIds = array_values(array_unique(array_filter($vIds)));
        if (!empty($vIds)) {
            foreach (qall($inv, 'SELECT id FROM inventory_stock_ledger WHERE voucher_id IN (' . implode(',', $vIds) . ')') as $r) {
                $ids[] = (int) $r['id'];
            }
        }
    }
    if ($table === 'erp_request_events' || $table === 'erp_request_comments' || $table === 'erp_request_module_links' || $table === 'erp_request_items') {
        $reqIds = idsOf($manifest, 'erp_requests');
        if (!empty($reqIds)) {
            $col = $table === 'erp_request_items' || true ? 'request_id' : 'request_id';
            foreach (qall($erp, "SELECT id FROM `{$table}` WHERE request_id IN (" . implode(',', $reqIds) . ")") as $r) {
                $ids[] = (int) $r['id'];
            }
        }
    }
    if ($table === 'inventory_outbound_events') {
        $dIds = idsOf($manifest, 'inventory_outbound_dispatches');
        if (!empty($dIds)) {
            foreach (qall($inv, 'SELECT id FROM inventory_outbound_events WHERE dispatch_id IN (' . implode(',', $dIds) . ')') as $r) {
                $ids[] = (int) $r['id'];
            }
        }
    }
    $n = deleteByIds($db, $table, $ids);
    if ($n > 0) { $log[] = "deleted {$table} n={$n} ids=" . implode(',', array_unique($ids)); }
}

// Delete zero balance created by test when pre had none
if (empty($preBal['row_ids'])) {
    $zero = qall($inv, "SELECT id FROM inventory_stock_balances WHERE brand_id=1 AND item_id={$itemId} AND warehouse_id={$warehouseId} AND ABS(quantity_on_hand)<0.0001 AND ABS(reserved_quantity)<0.0001");
    $zids = array();
    foreach ($zero as $z) { $zids[] = (int) $z['id']; }
    foreach (idsOf($manifest, 'inventory_stock_balances') as $bid) { $zids[] = $bid; }
    $n = deleteByIds($inv, 'inventory_stock_balances', $zids);
    if ($n > 0) { $log[] = "deleted balances n={$n}"; }
}

file_put_contents($dir . '/CLEANUP_LOG.json', json_encode(array('run_id' => $runId, 'log' => $log), JSON_PRETTY_PRINT));
echo "Cleanup finished for {$runId}\n";
foreach ($log as $line) { echo " - {$line}\n"; }
exit(0);
