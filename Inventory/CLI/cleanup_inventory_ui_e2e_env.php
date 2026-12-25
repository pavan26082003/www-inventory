<?php
/**
 * Tear down Inventory UI E2E: fingerprint live, drop clone, remove override.
 *
 * Usage: php Inventory/CLI/cleanup_inventory_ui_e2e_env.php
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$WWW = dirname(__DIR__, 2);
$HOST = getenv('INVENTORY_DB_HOST') ?: '127.0.0.1';
$USER = getenv('INVENTORY_DB_USERNAME') ?: 'root';
$PASS = getenv('INVENTORY_DB_PASSWORD');
if ($PASS === false) {
    $PASS = 'mysql';
}
$STATE = $WWW . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'inventory_ui_e2e_state.json';
$OVERRIDE = $WWW . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'inventory_ui_e2e_override.json';

function fingerprint(mysqli $admin, $db)
{
    $admin->select_db($db);
    $fp = array();
    $tables = array(
        'inventory_items', 'inventory_warehouses', 'inventory_locations',
        'inventory_stock_vouchers', 'inventory_stock_voucher_lines', 'inventory_stock_ledger',
        'inventory_stock_balances', 'inventory_batches', 'inventory_serials',
        'inventory_reservations', 'inventory_outbound_dispatches', 'inventory_inbound_deliveries',
        'inventory_putaway_tasks', 'inventory_requests',
    );
    foreach ($tables as $t) {
        $r = @$admin->query("SELECT COUNT(*) c FROM `{$t}`");
        $fp[$t] = array('count' => (int) ($r && ($row = $r->fetch_assoc()) ? $row['c'] : 0));
    }
    $b = @$admin->query("SELECT COUNT(*) c, COALESCE(SUM(quantity_on_hand),0) on_hand, COALESCE(SUM(available_quantity),0) available FROM inventory_stock_balances");
    if ($b && ($row = $b->fetch_assoc())) {
        $fp['inventory_stock_balances'] = array(
            'count' => (int) $row['c'],
            'on_hand' => (float) $row['on_hand'],
            'available' => (float) $row['available'],
        );
    }
    return $fp;
}

$state = array();
if (is_file($STATE)) {
    $state = json_decode((string) file_get_contents($STATE), true) ?: array();
}

$LIVE = isset($state['live']) ? (string) $state['live'] : 'inventory_db';
$CLONE = isset($state['clone']) ? (string) $state['clone'] : '';
$liveBefore = isset($state['live_before']) && is_array($state['live_before']) ? $state['live_before'] : array();

mysqli_report(MYSQLI_REPORT_OFF);
$admin = @new mysqli($HOST, $USER, $PASS, $LIVE, 3306);
if ($admin->connect_errno) {
    fwrite(STDERR, "DB connect failed: {$admin->connect_error}\n");
    exit(1);
}

$liveAfter = fingerprint($admin, $LIVE);
// Normalize via JSON so int/float encoding differences do not false-fail safety checks.
$unchanged = json_encode($liveBefore) === json_encode($liveAfter);

if ($CLONE !== '' && preg_match('/^inventory_ui_e2e_[a-zA-Z0-9_]+$/', $CLONE)) {
    $admin->query("DROP DATABASE IF EXISTS `{$CLONE}`");
}

@unlink($OVERRIDE);

$result = array(
    'run_id' => $state['run_id'] ?? null,
    'clone_dropped' => $CLONE,
    'live_unchanged' => $unchanged,
    'live_before' => $liveBefore,
    'live_after' => $liveAfter,
    'override_removed' => !is_file($OVERRIDE),
    'finished_at' => date('c'),
);

$state['cleanup'] = $result;
$state['live_after'] = $liveAfter;
file_put_contents($STATE, json_encode($state, JSON_PRETTY_PRINT));

echo json_encode($result, JSON_PRETTY_PRINT) . PHP_EOL;
exit($unchanged ? 0 : 2);
