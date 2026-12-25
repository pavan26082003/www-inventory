<?php
/**
 * Cross-module workflow consistency audit: ERP requests, inbound deliveries, PRNs, stock vouchers/ledger.
 */
define('ENVIRONMENT', getenv('CI_ENVIRONMENT') ?: 'development');

require __DIR__ . '/../../app/Config/ERP_Database.php';
require __DIR__ . '/../../app/Config/Inventory_Database.php';
require __DIR__ . '/../../app/Config/Procurement_Native_Database.php';

$brandId = 1;
$erp = Config\ERP_Database::connect();
$inv = Config\Inventory_Database::connect();
$proc = Config\Procurement_Native_Database::connect();

$issues = array();
$ok = array();

function issue(array &$issues, string $code, string $msg, array $ctx = array()): void
{
    $issues[] = array('code' => $code, 'message' => $msg, 'context' => $ctx);
}

function ok(array &$ok, string $msg): void
{
    $ok[] = $msg;
}

echo "=== WORKFLOW CONSISTENCY AUDIT (brand {$brandId}) ===\n\n";

// --- Inbound deliveries vs stock vouchers ---
echo "--- Inbound deliveries ---\n";
$res = $inv->query("SELECT id, delivery_no, inbound_status, reference_type, reference_id, vendor_id, created_at, updated_at
    FROM inventory_inbound_deliveries WHERE brand_id = {$brandId} ORDER BY id ASC");
$inbounds = array();
while ($res && ($row = $res->fetch_assoc())) {
    $inbounds[] = $row;
    $id = (int) $row['id'];
    $status = (string) ($row['inbound_status'] ?? '');
    $vRes = $inv->query("SELECT v.id, v.voucher_no, v.voucher_type, v.status, SUM(vi.quantity) AS total_qty
        FROM inventory_stock_vouchers v
        INNER JOIN inventory_stock_voucher_items vi ON vi.voucher_id = v.id AND vi.brand_id = v.brand_id
        WHERE v.brand_id = {$brandId} AND v.reference_type = 'inbound_delivery' AND v.reference_id = {$id}
          AND v.voucher_type = 'stock_in' AND v.status = 'posted'
        GROUP BY v.id, v.voucher_no, v.voucher_type, v.status");
    $vouchers = array();
    if ($vRes) {
        while ($v = $vRes->fetch_assoc()) {
            $vouchers[] = $v;
        }
    }
    $hasStockIn = !empty($vouchers);
    $recvRes = $inv->query("SELECT item_id, item_code, item_name, ordered_qty, accepted_qty, received_qty, line_status
        FROM inventory_inbound_receiving_lines WHERE brand_id = {$brandId} AND inbound_delivery_id = {$id}");
    $recvLines = array();
    if ($recvRes) {
        while ($rl = $recvRes->fetch_assoc()) {
            $recvLines[] = $rl;
        }
    }
    $acceptedTotal = 0;
    foreach ($recvLines as $rl) {
        $acceptedTotal += (float) ($rl['accepted_qty'] ?? 0);
    }
    $postedTotal = 0;
    foreach ($vouchers as $v) {
        $postedTotal += (float) ($v['total_qty'] ?? 0);
    }

    echo sprintf("INB #%d %s | status=%s | ref=%s:%s | recv_lines=%d accepted=%.3f | stock_in=%s posted=%.3f\n",
        $id, $row['delivery_no'], $status, $row['reference_type'], $row['reference_id'],
        count($recvLines), $acceptedTotal, $hasStockIn ? 'yes' : 'no', $postedTotal);

    if ($status === 'received' && !$hasStockIn) {
        issue($issues, 'INB_RECEIVED_NO_VOUCHER', "Inbound {$row['delivery_no']} marked received but no stock-in voucher", array('inbound_id' => $id));
    }
    if ($hasStockIn && $status !== 'received') {
        issue($issues, 'INB_VOUCHER_STATUS_MISMATCH', "Inbound {$row['delivery_no']} has stock-in but status is {$status}", array('inbound_id' => $id));
    }
    if ($hasStockIn && $acceptedTotal > 0 && abs($postedTotal - $acceptedTotal) > 0.001) {
        issue($issues, 'INB_QTY_MISMATCH', "Inbound {$row['delivery_no']}: posted qty {$postedTotal} != accepted qty {$acceptedTotal}", array(
            'inbound_id' => $id, 'posted' => $postedTotal, 'accepted' => $acceptedTotal, 'recv_lines' => $recvLines,
        ));
    }

    // PRN replacement qty check
    if (strtolower((string) ($row['reference_type'] ?? '')) === 'prn_replacement') {
        $prnId = (int) ($row['reference_id'] ?? 0);
        if ($prnId > 0) {
            $prnRes = $proc->query("SELECT return_no, replacement_status, prn_status, return_status FROM proc_pm_purchase_returns WHERE id = {$prnId} LIMIT 1");
            $prn = ($prnRes && ($p = $prnRes->fetch_assoc())) ? $p : array();
            $itemRes = $proc->query("SELECT SUM(COALESCE(NULLIF(replacement_qty,0), return_qty)) AS repl_qty FROM proc_pm_purchase_return_items WHERE return_id = {$prnId}");
            $expectedQty = 0;
            if ($itemRes && ($ir = $itemRes->fetch_assoc())) {
                $expectedQty = (float) ($ir['repl_qty'] ?? 0);
            }
            if ($expectedQty > 0 && abs($postedTotal - $expectedQty) > 0.001 && $hasStockIn) {
                issue($issues, 'PRN_REPL_QTY_OVER', "PRN {$prn['return_no']} replacement expected {$expectedQty} but inbound {$row['delivery_no']} posted {$postedTotal}", array(
                    'prn_id' => $prnId, 'inbound_id' => $id, 'expected' => $expectedQty, 'posted' => $postedTotal,
                ));
            }
            $replStatus = strtolower((string) ($prn['replacement_status'] ?? ''));
            if ($hasStockIn && !in_array($replStatus, array('received', 'completed', 'closed'), true)) {
                issue($issues, 'PRN_REPL_STATUS', "PRN {$prn['return_no']} replacement_status is {$replStatus} but inbound stock-in posted", array('prn_id' => $prnId));
            }
            if (!$hasStockIn && in_array($replStatus, array('received', 'completed'), true)) {
                issue($issues, 'PRN_REPL_NO_STOCK', "PRN {$prn['return_no']} replacement_status={$replStatus} but no stock-in on inbound {$row['delivery_no']}", array('prn_id' => $prnId));
            }
        }
    }
}

// --- PRNs ---
echo "\n--- Purchase returns (PRNs) ---\n";
$res = $proc->query("SELECT id, return_no, return_type, expected_resolution, erp_request_id, po_id, inbound_delivery_id,
    inventory_replacement_erp_request_id, vendor_accept_status, prn_status, return_status, replacement_status,
    inventory_status, financial_settlement_status
    FROM proc_pm_purchase_returns WHERE brand_id = {$brandId} AND (status IS NULL OR status != 'deleted')
    ORDER BY id ASC");
while ($res && ($prn = $res->fetch_assoc())) {
    $id = (int) $prn['id'];
    echo sprintf("PRN #%d %s | type=%s | vendor=%s | prn=%s | repl=%s | fin=%s | repl_inb=%s\n",
        $id, $prn['return_no'], $prn['return_type'], $prn['vendor_accept_status'], $prn['prn_status'],
        $prn['replacement_status'], $prn['financial_settlement_status'], $prn['inventory_replacement_erp_request_id']);

    $rtype = strtolower((string) ($prn['return_type'] ?? ''));
    $expected = strtolower((string) ($prn['expected_resolution'] ?? ''));
    if (in_array($rtype, array('replacement', 'replace'), true) || $expected === 'replacement') {
        $replInb = (int) ($prn['inventory_replacement_erp_request_id'] ?? 0);
        if ($replInb <= 0 && strtolower((string) ($prn['vendor_accept_status'] ?? '')) === 'accepted') {
            issue($issues, 'PRN_NO_REPL_INBOUND', "Replacement PRN {$prn['return_no']} accepted but no replacement inbound linked", array('prn_id' => $id));
        }
        if (strtolower((string) ($prn['financial_settlement_status'] ?? '')) !== 'not_required'
            && strtolower((string) ($prn['financial_settlement_status'] ?? '')) !== '') {
            issue($issues, 'PRN_REPL_FINANCE', "Replacement PRN {$prn['return_no']} has financial_settlement_status={$prn['financial_settlement_status']} (should be not_required)", array('prn_id' => $id));
        }
    } else {
        if (strtolower((string) ($prn['vendor_accept_status'] ?? '')) === 'accepted'
            && strtolower((string) ($prn['financial_settlement_status'] ?? '')) === 'not_required'
            && !in_array(strtolower((string) ($prn['prn_status'] ?? '')), array('closed', 'cancelled'), true)) {
            issue($issues, 'PRN_REFUND_NO_FINANCE', "Refund/credit PRN {$prn['return_no']} accepted but financial_settlement still not_required", array('prn_id' => $id));
        }
    }

    $erpId = (int) ($prn['erp_request_id'] ?? 0);
    if ($erpId > 0) {
        $eq = $erp->query("SELECT id, request_no, request_status, fulfillment_status FROM erp_requests WHERE id = {$erpId} LIMIT 1");
        if ($eq && ($er = $eq->fetch_assoc())) {
            if (strtolower((string) ($prn['prn_status'] ?? '')) === 'closed' && !in_array(strtolower((string) ($er['fulfillment_status'] ?? '')), array('closed', 'completed'), true)) {
                issue($issues, 'ERP_PRN_STATUS', "PRN {$prn['return_no']} closed but ERP request {$er['request_no']} fulfillment={$er['fulfillment_status']}", array('erp_id' => $erpId));
            }
        } else {
            issue($issues, 'PRN_ORPHAN_ERP', "PRN {$prn['return_no']} references missing ERP request {$erpId}", array('prn_id' => $id));
        }
    }
}

// --- ERP purchase return requests ---
echo "\n--- ERP purchase return requests ---\n";
$res = $erp->query("SELECT id, request_no, request_status, fulfillment_status, request_type, source_reference_type, source_reference_id
    FROM erp_requests WHERE brand_id = {$brandId} AND request_type IN ('purchase_return', 'purchase_return_request') ORDER BY id ASC");
while ($res && ($row = $res->fetch_assoc())) {
    echo sprintf("ERP #%d %s | status=%s | fulfillment=%s | type=%s\n",
        $row['id'], $row['request_no'], $row['request_status'], $row['fulfillment_status'], $row['request_type']);
    $prnRes = $proc->query("SELECT id, return_no, prn_status FROM proc_pm_purchase_returns WHERE erp_request_id = " . (int) $row['id'] . " LIMIT 1");
    if (!$prnRes || !($prnRes->fetch_assoc())) {
        if (!in_array(strtolower((string) ($row['request_status'] ?? '')), array('cancelled', 'rejected'), true)) {
            issue($issues, 'ERP_NO_LOCAL_PRN', "ERP purchase_return {$row['request_no']} has no local procurement PRN", array('erp_id' => $row['id']));
        }
    }
}

// --- Stock ledger balance consistency per item/warehouse ---
echo "\n--- Stock ledger vs balances ---\n";
$res = $inv->query("SELECT l.item_id, i.item_code, i.item_name, l.warehouse_id, w.warehouse_name,
    SUM(l.quantity_in) AS total_in, SUM(l.quantity_out) AS total_out,
    MAX(l.balance_after) AS last_balance_after
    FROM inventory_stock_ledger l
    INNER JOIN inventory_items i ON i.id = l.item_id AND i.brand_id = l.brand_id
    LEFT JOIN inventory_warehouses w ON w.id = l.warehouse_id AND w.brand_id = l.brand_id
    WHERE l.brand_id = {$brandId}
    GROUP BY l.item_id, i.item_code, i.item_name, l.warehouse_id, w.warehouse_name
    ORDER BY i.item_code, l.warehouse_id");
while ($res && ($row = $res->fetch_assoc())) {
    $itemId = (int) $row['item_id'];
    $whId = (int) $row['warehouse_id'];
    $computed = (float) ($row['total_in'] ?? 0) - (float) ($row['total_out'] ?? 0);
    $lastBal = $inv->query("SELECT balance_after FROM inventory_stock_ledger
        WHERE brand_id = {$brandId} AND item_id = {$itemId} AND warehouse_id = {$whId}
        ORDER BY movement_date DESC, id DESC LIMIT 1");
    $lastBalance = 0;
    if ($lastBal && ($lb = $lastBal->fetch_assoc())) {
        $lastBalance = (float) ($lb['balance_after'] ?? 0);
    }
    $balRes = $inv->query("SELECT quantity_on_hand, available_quantity FROM inventory_stock_balances
        WHERE brand_id = {$brandId} AND item_id = {$itemId} AND warehouse_id = {$whId} LIMIT 1");
    $onHand = null;
    if ($balRes && ($b = $balRes->fetch_assoc())) {
        $onHand = (float) ($b['quantity_on_hand'] ?? 0);
    }
    $line = sprintf("Item %s (%s) @ %s | ledger_in=%.3f out=%.3f net=%.3f last_bal=%.3f balance_table=%s",
        $row['item_code'], $row['item_name'], $row['warehouse_name'] ?: ('WH#' . $whId),
        $row['total_in'], $row['total_out'], $computed, $lastBalance,
        $onHand === null ? 'N/A' : number_format($onHand, 3));
    echo $line . "\n";
    if (abs($computed - $lastBalance) > 0.001) {
        issue($issues, 'LEDGER_BALANCE_CHAIN', "Ledger chain break for {$row['item_code']} WH{$whId}: sum(in-out)={$computed} != last balance_after={$lastBalance}", array('item_id' => $itemId));
    }
    if ($onHand !== null && abs($onHand - $lastBalance) > 0.001) {
        issue($issues, 'BALANCE_TABLE_MISMATCH', "Stock balance table ({$onHand}) != ledger last balance ({$lastBalance}) for {$row['item_code']} WH{$whId}", array('item_id' => $itemId));
    }
}

// --- Duplicate finance settlements ---
echo "\n--- Finance settlement duplicates (procurement MIR) ---\n";
$finDb = null;
if (file_exists(__DIR__ . '/../../app/Config/Finance_Database.php')) {
    require __DIR__ . '/../../app/Config/Finance_Database.php';
    try {
        $finDb = Config\Finance_Database::connect();
    } catch (\Throwable $e) {
        echo "Finance DB skip: " . $e->getMessage() . "\n";
    }
}
if ($finDb) {
    $tableCheck = $finDb->query("SHOW TABLES LIKE 'finance_vendor_return_settlements'");
    if ($tableCheck && $tableCheck->num_rows > 0) {
        $dup = $finDb->query("SELECT procurement_return_id, settlement_type, COUNT(*) AS cnt
            FROM finance_vendor_return_settlements WHERE settlement_status = 'pending' AND brand_id = {$brandId}
            GROUP BY procurement_return_id, settlement_type HAVING cnt > 1");
        while ($dup && ($d = $dup->fetch_assoc())) {
            issue($issues, 'FIN_DUP_PENDING', "Duplicate pending finance settlements for PRN #{$d['procurement_return_id']} type {$d['settlement_type']} ({$d['cnt']} rows)", array());
        }
    }
}

echo "\n=== SUMMARY ===\n";
echo "Checks passed notes: " . count($ok) . "\n";
echo "Issues found: " . count($issues) . "\n\n";
foreach ($issues as $i => $issue) {
    echo ($i + 1) . ". [{$issue['code']}] {$issue['message']}\n";
    if (!empty($issue['context'])) {
        echo "   " . json_encode($issue['context'], JSON_UNESCAPED_UNICODE) . "\n";
    }
}

exit(count($issues) > 0 ? 1 : 0);
