<?php
/**
 * Prepare disposable Inventory DB clone + Apache override file for UI E2E.
 *
 * Usage: php Inventory/CLI/prepare_inventory_ui_e2e_env.php
 * Output JSON to stdout with run metadata.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');
set_time_limit(0);

$WWW = dirname(__DIR__, 2);
$HOST = getenv('INVENTORY_DB_HOST') ?: '127.0.0.1';
$USER = getenv('INVENTORY_DB_USERNAME') ?: 'root';
$PASS = getenv('INVENTORY_DB_PASSWORD');
if ($PASS === false) {
    $PASS = 'mysql';
}
$LIVE = 'inventory_db';
$RUN_SUFFIX = date('Ymd-His') . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
$RUN_ID = 'INV-UI-E2E-' . $RUN_SUFFIX;
$PFX = 'INV-UI-E2E-' . $RUN_SUFFIX . '-';
$CLONE = 'inventory_ui_e2e_' . date('Ymd_His');
$OVERRIDE = $WWW . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'inventory_ui_e2e_override.json';
$STATE = $WWW . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'inventory_ui_e2e_state.json';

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

function cloneDatabase(mysqli $admin, $live, $clone, $host, $user, $pass)
{
    $admin->query("DROP DATABASE IF EXISTS `{$clone}`");
    $admin->query("CREATE DATABASE `{$clone}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $dumpBin = 'C:\\Program Files\\Ampps\\mysql\\bin\\mysqldump.exe';
    $mysqlBin = 'C:\\Program Files\\Ampps\\mysql\\bin\\mysql.exe';
    $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $clone . '.sql';
    $dumpCmd = 'cmd /c ""' . $dumpBin . '" -h' . $host . ' -u' . $user . ' -p' . $pass . ' --single-transaction --routines --triggers --set-gtid-purged=OFF ' . $live . ' > "' . $tmp . '""';
    $loadCmd = 'cmd /c ""' . $mysqlBin . '" -h' . $host . ' -u' . $user . ' -p' . $pass . ' ' . $clone . ' < "' . $tmp . '""';
    exec($dumpCmd, $o1, $c1);
    if ($c1 !== 0) {
        throw new RuntimeException("mysqldump failed code={$c1}");
    }
    exec($loadCmd, $o2, $c2);
    if ($c2 !== 0) {
        throw new RuntimeException("mysql load failed code={$c2}");
    }
    @unlink($tmp);
    $admin->select_db($clone);
    return (int) $admin->query('SHOW TABLES')->num_rows;
}

mysqli_report(MYSQLI_REPORT_OFF);
$admin = @new mysqli($HOST, $USER, $PASS, $LIVE, 3306);
if ($admin->connect_errno) {
    fwrite(STDERR, "DB connect failed: {$admin->connect_error}\n");
    exit(1);
}

$liveBefore = fingerprint($admin, $LIVE);
$tableCount = cloneDatabase($admin, $LIVE, $CLONE, $HOST, $USER, $PASS);

// Clone-only: enable warehouse_transfer as Inventory demand (mirrors supplemental suite).
$admin->select_db($CLONE);
@$admin->query("UPDATE inventory_request_purposes SET allow_inventory_demand=1, manual_creation_allowed=1, source_document_required=0 WHERE purpose_code='warehouse_transfer'");

$override = array(
    'token' => 'INV-UI-E2E',
    'database' => $CLONE,
    'run_id' => $RUN_ID,
    'prefix' => $PFX,
    'created_at' => date('c'),
);
if (!is_dir(dirname($OVERRIDE))) {
    mkdir(dirname($OVERRIDE), 0777, true);
}
file_put_contents($OVERRIDE, json_encode($override, JSON_PRETTY_PRINT));

$state = array(
    'run_id' => $RUN_ID,
    'prefix' => $PFX,
    'clone' => $CLONE,
    'live' => $LIVE,
    'live_before' => $liveBefore,
    'cloned_tables' => $tableCount,
    'override_path' => $OVERRIDE,
    'auth' => array(
        'user_id' => 177,
        'email' => 'prafulsshah@yahoo.com',
        'brand_id' => 1,
        'branch_id' => 1,
        'login_url' => 'http://localhost/index.php/signin',
        'inventory_base_url' => 'http://localhost/index.php/inventory',
        'role_hint' => 'inv_admin / inventory module access via ERP brand access',
    ),
    'fixtures' => array(
        'src_warehouse_id' => 5,
        'src_location_id' => 12,
        'src_outbound_staging_id' => 66,
        'dest_warehouse_id' => 3,
        'dest_receiving_id' => 56,
        'dest_location_id' => 9,
        'unit_id' => 2,
        'category_id' => 40,
    ),
    'prepared_at' => date('c'),
);
file_put_contents($STATE, json_encode($state, JSON_PRETTY_PRINT));

echo json_encode($state, JSON_PRETTY_PRINT) . PHP_EOL;
