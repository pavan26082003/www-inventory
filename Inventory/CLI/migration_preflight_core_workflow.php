<?php
/**
 * Migration preflight — reports what the 2026-08-06 core workflow patches would create/alter.
 * Does NOT modify the database.
 *
 * Usage:
 *   php Inventory/CLI/migration_preflight_core_workflow.php
 *   php Inventory/CLI/migration_preflight_core_workflow.php --database=inventory_db
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$dbName = 'inventory_db';
foreach ($argv as $arg) {
    if (strpos($arg, '--database=') === 0) {
        $dbName = substr($arg, 11);
    }
}

$host = getenv('INVENTORY_DB_HOST') ?: '127.0.0.1';
$user = getenv('INVENTORY_DB_USERNAME') ?: (getenv('INVENTORY_DB_USER') ?: 'root');
$pass = getenv('INVENTORY_DB_PASSWORD');
if ($pass === false) {
    $pass = getenv('INVENTORY_DB_PASS');
}
if ($pass === false) {
    $pass = 'mysql';
}

$mysqli = @new mysqli($host, $user, $pass, $dbName);
if ($mysqli->connect_errno) {
    fwrite(STDERR, 'Connect failed: ' . $mysqli->connect_error . PHP_EOL);
    exit(1);
}
$mysqli->set_charset('utf8mb4');

function tableExists(mysqli $db, $table)
{
    $table = preg_replace('/[^a-z0-9_]/i', '', $table);
    $res = $db->query("SHOW TABLES LIKE '" . $db->real_escape_string($table) . "'");
    return $res && $res->num_rows > 0;
}
function columnExists(mysqli $db, $table, $column)
{
    $table = preg_replace('/[^a-z0-9_]/i', '', $table);
    $column = preg_replace('/[^a-z0-9_]/i', '', $column);
    $res = $db->query("SHOW COLUMNS FROM `{$table}` LIKE '" . $db->real_escape_string($column) . "'");
    return $res && $res->num_rows > 0;
}
function indexExists(mysqli $db, $table, $index)
{
    $table = preg_replace('/[^a-z0-9_]/i', '', $table);
    $res = $db->query("SHOW INDEX FROM `{$table}` WHERE Key_name='" . $db->real_escape_string($index) . "'");
    return $res && $res->num_rows > 0;
}
function migExists(mysqli $db, $key)
{
    if (!tableExists($db, 'inventory_schema_migrations')) {
        return false;
    }
    $stmt = $db->prepare('SELECT 1 FROM inventory_schema_migrations WHERE migration_key=? LIMIT 1');
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $stmt->store_result();
    $ok = $stmt->num_rows > 0;
    $stmt->close();
    return $ok;
}

$report = array(
    'database' => $dbName,
    'mode' => 'preflight_readonly',
    'information_schema_used' => false,
    'destructive_ops' => false,
    'actions' => array(),
);

$tables = array(
    'inventory_outbound_execution_allocations',
    'inventory_outbound_return_allocations',
);
foreach ($tables as $t) {
    $exists = tableExists($mysqli, $t);
    $report['actions'][] = array(
        'object' => $t,
        'action' => $exists ? 'skip_exists' : 'would_create_table',
        'exists' => $exists,
    );
}

$cols = array(
    array('inventory_outbound_return_lines', 'batch_id'),
    array('inventory_outbound_return_lines', 'serial_id'),
    array('inventory_outbound_dispatches', 'transport_mode'),
    array('inventory_outbound_dispatches', 'estimated_departure_at'),
    array('inventory_outbound_dispatches', 'estimated_delivery_at'),
    array('inventory_outbound_dispatches', 'transport_remarks'),
    array('inventory_inbound_deliveries', 'exception_posting_status'),
    array('inventory_inbound_deliveries', 'exception_posting_error'),
    array('inventory_inbound_deliveries', 'exception_posted_at'),
);
foreach ($cols as $pair) {
    list($t, $c) = $pair;
    if (!tableExists($mysqli, $t)) {
        $report['actions'][] = array('object' => "{$t}.{$c}", 'action' => 'table_missing', 'exists' => false);
        continue;
    }
    $exists = columnExists($mysqli, $t, $c);
    $report['actions'][] = array(
        'object' => "{$t}.{$c}",
        'action' => $exists ? 'skip_exists' : 'would_add_column',
        'exists' => $exists,
    );
}

$idxExists = tableExists($mysqli, 'inventory_stock_vouchers')
    && indexExists($mysqli, 'inventory_stock_vouchers', 'uq_inv_stock_voucher_idempotency');
$report['actions'][] = array(
    'object' => 'inventory_stock_vouchers.uq_inv_stock_voucher_idempotency',
    'action' => $idxExists ? 'skip_exists' : 'would_add_unique_index',
    'exists' => $idxExists,
    'note' => $idxExists ? null : 'Applier should verify null/duplicate idempotency keys before ADD UNIQUE',
);

foreach (array(
    '20260806_inventory_core_workflow_execution_returns_v1',
    '20260806_inventory_core_workflow_alters_v1',
) as $key) {
    $report['actions'][] = array(
        'object' => 'migration:' . $key,
        'action' => migExists($mysqli, $key) ? 'already_recorded' : 'would_insert_ignore',
        'exists' => migExists($mysqli, $key),
    );
}

$wouldChange = 0;
foreach ($report['actions'] as $a) {
    if (strpos($a['action'], 'would_') === 0) {
        $wouldChange++;
    }
}
$report['summary'] = array(
    'would_change' => $wouldChange,
    'already_applied' => count($report['actions']) - $wouldChange,
);

$outPath = dirname(__DIR__) . '/CLI/_migration_preflight_last.json';
file_put_contents($outPath, json_encode($report, JSON_PRETTY_PRINT));

echo "Preflight database={$dbName}\n";
echo "Would change={$wouldChange} Already applied=" . $report['summary']['already_applied'] . "\n";
foreach ($report['actions'] as $a) {
    echo sprintf("  [%s] %s\n", $a['action'], $a['object']);
}
echo "Wrote {$outPath}\n";
echo "No database changes were made.\n";
exit(0);
