<?php
/** Read-only: Finance PRN settlement state. Run: php writable/tests/inspect_finance_prn_settlements.php */
require __DIR__ . '/../../app/Config/Finance_Database.php';
require __DIR__ . '/../../app/Config/Procurement_Native_Database.php';
require __DIR__ . '/../../app/Config/ERP_Database.php';

$f = Config\Finance_Database::connect();
$p = Config\Procurement_Native_Database::connect();
$e = Config\ERP_Database::connect();

function rows($db, $sql) {
    $out = array();
    $r = $db->query($sql);
    if ($r) { while ($row = $r->fetch_assoc()) { $out[] = $row; } }
    return $out;
}

echo "=== finance_requests (procurement returns) ===\n";
foreach (rows($f, "SELECT id, request_code, request_type, status, amount, reference_type, reference_id, created_at
    FROM finance_requests WHERE source_module='procurement'
    AND (request_type LIKE '%return%' OR reference_type LIKE '%vendor_return%')
    ORDER BY id DESC LIMIT 15") as $row) {
    echo json_encode($row) . "\n";
}

echo "\n=== finance_vendor_return_settlements ===\n";
$sett = rows($f, "SELECT id, procurement_return_id, settlement_type, settlement_status, refund_amount, credit_note_amount, payment_reference_no, credit_note_no, created_at
    FROM finance_vendor_return_settlements ORDER BY id DESC LIMIT 15");
if (empty($sett)) { echo "(none)\n"; }
foreach ($sett as $row) { echo json_encode($row) . "\n"; }

echo "\n=== proc_pm_purchase_returns ===\n";
foreach (rows($p, "SELECT id, return_no, return_type, expected_resolution, vendor_accept_status, finance_send_status, financial_settlement_status, replacement_status, prn_status, return_status, return_value
    FROM proc_pm_purchase_returns WHERE status != 'deleted' ORDER BY id DESC LIMIT 15") as $row) {
    echo json_encode($row) . "\n";
}

echo "\n=== MIR procurement -> finance (vendor return) ===\n";
foreach (rows($e, "SELECT id, request_id, reference_type, reference_id, request_status, created_at
    FROM erp_module_integration_requests WHERE source_module='procurement' AND target_module='finance'
    AND reference_type='procurement_vendor_return' ORDER BY id DESC LIMIT 15") as $row) {
    echo json_encode($row) . "\n";
}
