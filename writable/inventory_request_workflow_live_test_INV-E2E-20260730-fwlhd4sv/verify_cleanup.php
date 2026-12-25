<?php
$expected = 'INV-E2E-20260730-fwlhd4sv';
$runId = isset($argv[1]) ? (string) $argv[1] : $expected;
if ($runId !== $expected) {
    fwrite(STDERR, "Run ID mismatch\n");
    exit(1);
}
require dirname(__DIR__, 2) . '/app/Config/Inventory_Database.php';
require dirname(__DIR__, 2) . '/app/Config/ERP_Database.php';
$inv = Config\Inventory_Database::connect();
$erp = Config\ERP_Database::connect();
$like = '%' . $inv->real_escape_string($runId) . '%';
$checks = array(
    'requests' => (int) ($erp->query("SELECT COUNT(*) c FROM erp_requests WHERE request_title LIKE '{$like}' OR source_reference_no='{$runId}'")->fetch_assoc()['c'] ?? 0),
    'vouchers' => (int) ($inv->query("SELECT COUNT(*) c FROM inventory_stock_vouchers WHERE remarks LIKE '{$like}'")->fetch_assoc()['c'] ?? 0),
    'outbound' => (int) ($inv->query("SELECT COUNT(*) c FROM inventory_outbound_dispatches WHERE delivery_instructions LIKE '{$like}'")->fetch_assoc()['c'] ?? 0),
    'balances_item26' => (int) ($inv->query('SELECT COUNT(*) c FROM inventory_stock_balances WHERE brand_id=1 AND item_id=26')->fetch_assoc()['c'] ?? 0),
);
$checks['total'] = array_sum($checks);
echo json_encode(array('run_id' => $runId, 'remaining' => $checks, 'status' => $checks['total'] === 0 ? 'CLEAN' : 'DIRTY'), JSON_PRETTY_PRINT), PHP_EOL;
exit($checks['total'] === 0 ? 0 : 1);
