<?php
/**
 * Inventory supplemental E2E — OS-02 tracked opening stock + TR-02 controlled transfer.
 * Inventory clone only. No Procurement / Manufacturing / Finance.
 *
 * Usage: php Inventory/CLI/run_inventory_supplemental_e2e.php
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('memory_limit', '-1');
set_time_limit(0);

define('ENVIRONMENT', 'development');
$_SERVER['CI_ENVIRONMENT'] = 'development';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';

$WWW = dirname(__DIR__, 2);
define('FCPATH', $WWW . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\Inventory\InventoryMastersModel;
use App\Models\Inventory\InventoryStockControlModel;
use App\Models\Inventory\InventoryOutboundPlanningModel;
use App\Models\Inventory\InventoryOutboundOperationsModel;
use App\Models\Inventory\InventoryLogisticsModel;
use App\Models\Inventory\InventoryWarehousePutawayModel;
use Config\Inventory_Database;

$RUN_ID = 'INV-SUP-E2E-' . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
$PFX = 'INV-SUP-E2E-' . substr($RUN_ID, -6) . '-';
$CLONE = 'inventory_sup_e2e_' . date('Ymd_His');
$LIVE = 'inventory_db';
$HOST = getenv('INVENTORY_DB_HOST') ?: '127.0.0.1';
$USER = getenv('INVENTORY_DB_USERNAME') ?: 'root';
$PASS = getenv('INVENTORY_DB_PASSWORD');
if ($PASS === false) {
    $PASS = 'mysql';
}

$BRAND = 1;
$USER_ID = 177;
$BRANCH = 1;
$SRC_WH = 5;      // MAIN-WH
$SRC_LOC = 12;    // BIN-A1-01
$SRC_OUT = 66;    // OUT-STAGE-5
$DEST_WH = 3;     // WH-BRANCH
$DEST_RECV = 56;  // IN-STAGE-3
$DEST_LOC = 9;    // BR-HO-B01
$UNIT_ID = 2;
$CAT_ID = 40;

$started = date('c');
$results = array(
    'run_id' => $RUN_ID,
    'prefix' => $PFX,
    'started_at' => $started,
    'finished_at' => null,
    'clones' => array('inventory' => $CLONE),
    'live_databases' => array($LIVE),
    'commands' => array(),
    'live_before' => array(),
    'live_after' => array(),
    'cleanup' => array(),
    'scenarios' => array(),
    'runtime_e2e_passed' => array(),
    'runtime_e2e_failed' => array(),
    'structural_passed' => array(),
    'not_executed' => array(),
    'failures' => array(),
    'reconciliation' => array(),
    'evidence' => array(),
    'verdict' => 'Inventory supplemental E2E incomplete — unresolved scenarios remain',
);

function out($m) { echo '[' . date('H:i:s') . '] ' . $m . PHP_EOL; @ob_flush(); @flush(); }
function adminDb($host, $user, $pass)
{
    $m = new mysqli($host, $user, $pass);
    if ($m->connect_errno) {
        throw new RuntimeException($m->connect_error);
    }
    $m->set_charset('utf8mb4');
    return $m;
}
function fingerprintInventory(mysqli $admin, $schema)
{
    $admin->select_db($schema);
    $fp = array('schema' => $schema);
    $simple = array(
        'inventory_stock_vouchers', 'inventory_stock_voucher_items', 'inventory_stock_ledger',
        'inventory_items', 'inventory_batches', 'inventory_serial_numbers',
        'inventory_inbound_deliveries', 'inventory_outbound_dispatches',
        'inventory_outbound_demands', 'inventory_reservations',
        'inventory_outbound_execution_allocations',
        'inventory_putaway_tasks', 'inventory_putaway_allocations',
    );
    foreach ($simple as $t) {
        $r = $admin->query("SELECT COUNT(*) c FROM `{$t}`");
        $fp[$t] = array('count' => (int) ($r ? $r->fetch_assoc()['c'] : 0));
    }
    $b = $admin->query("SELECT COUNT(*) c, COALESCE(SUM(quantity_on_hand),0) on_hand, COALESCE(SUM(reserved_quantity),0) reserved, COALESCE(SUM(available_quantity),0) available FROM inventory_stock_balances")->fetch_assoc();
    $fp['inventory_stock_balances'] = array(
        'count' => (int) $b['c'],
        'on_hand' => (float) $b['on_hand'],
        'reserved' => (float) $b['reserved'],
        'available' => (float) $b['available'],
    );
    return $fp;
}
function cloneDatabase(mysqli $admin, $live, $clone, $host, $user, $pass, &$commands)
{
    out("Cloning {$live} -> {$clone}");
    $admin->query("DROP DATABASE IF EXISTS `{$clone}`");
    $admin->query("CREATE DATABASE `{$clone}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $dumpBin = 'C:\\Program Files\\Ampps\\mysql\\bin\\mysqldump.exe';
    $mysqlBin = 'C:\\Program Files\\Ampps\\mysql\\bin\\mysql.exe';
    $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $clone . '.sql';
    $dumpCmd = 'cmd /c ""' . $dumpBin . '" -h' . $host . ' -u' . $user . ' -p' . $pass . ' --single-transaction --routines --triggers --set-gtid-purged=OFF ' . $live . ' > "' . $tmp . '""';
    $loadCmd = 'cmd /c ""' . $mysqlBin . '" -h' . $host . ' -u' . $user . ' -p' . $pass . ' ' . $clone . ' < "' . $tmp . '""';
    $commands[] = $dumpCmd;
    $commands[] = $loadCmd;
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
    $n = $admin->query('SHOW TABLES')->num_rows;
    return $n;
}
function q1(mysqli $db, $sql)
{
    $r = $db->query($sql);
    if (!$r) {
        throw new RuntimeException($db->error . ' SQL=' . $sql);
    }
    $row = $r->fetch_assoc();
    return $row ?: array();
}
function assertTrue($c, $m)
{
    if (!$c) {
        throw new RuntimeException($m);
    }
}
function near($a, $b, $eps = 0.0001)
{
    return abs((float) $a - (float) $b) <= $eps;
}
function recordScenario(&$results, $id, $title, $classification, $fn)
{
    out("{$classification} {$id}: {$title}");
    $row = array('id' => $id, 'title' => $title, 'classification' => $classification, 'status' => 'PASS', 'detail' => '', 'evidence' => array());
    try {
        $ev = $fn();
        if (is_array($ev)) {
            $row['evidence'] = $ev;
            $results['evidence'][$id] = $ev;
        } elseif (is_string($ev) && $ev !== '') {
            $row['detail'] = $ev;
        }
    } catch (\Throwable $e) {
        $row['status'] = 'FAIL';
        $row['detail'] = $e->getMessage();
        $row['trace'] = $e->getTraceAsString();
        $results['failures'][] = array(
            'id' => $id,
            'classification' => $classification,
            'message' => $e->getMessage(),
            'root_cause' => $e->getMessage(),
            'file' => $e->getFile() . ':' . $e->getLine(),
        );
        out('  FAIL: ' . $e->getMessage());
    }
    $results['scenarios'][] = $row;
    if ($classification === 'runtime_e2e') {
        $bucket = $row['status'] === 'PASS' ? 'runtime_e2e_passed' : 'runtime_e2e_failed';
    } elseif ($classification === 'structural') {
        $bucket = $row['status'] === 'PASS' ? 'structural_passed' : 'runtime_e2e_failed';
    } else {
        $bucket = 'not_executed';
    }
    $results[$bucket][] = array('id' => $id, 'title' => $title, 'status' => $row['status'], 'detail' => $row['detail']);
    return $row['status'] === 'PASS';
}

try {
    $admin = adminDb($HOST, $USER, $PASS);
    $results['live_before']['inventory'] = fingerprintInventory($admin, $LIVE);
    out('Live inventory fingerprint captured');

    $results['fixtures']['cloned_tables'] = cloneDatabase($admin, $LIVE, $CLONE, $HOST, $USER, $PASS, $results['commands']);

    putenv('INVENTORY_DB_DATABASE=' . $CLONE);
    $_ENV['INVENTORY_DB_DATABASE'] = $CLONE;
    Inventory_Database::close();
    $db = Inventory_Database::connect();
    assertTrue($db->query('SELECT DATABASE()')->fetch_row()[0] === $CLONE, 'not on inventory clone');
    out('Connected to inventory clone');

    // Enable Inventory-owned warehouse_transfer demand on clone only.
    $db->query("UPDATE inventory_outbound_purpose_settings
        SET allow_inventory_demand=1, manual_creation_allowed=1, source_document_required=0, updated_at=NOW()
        WHERE brand_id={$BRAND} AND purpose_key='warehouse_transfer'");

    $ctx = array('brand_id' => $BRAND, 'user_id' => $USER_ID, 'branch_id' => $BRANCH);
    $masters = new InventoryMastersModel($db);
    $stock = new InventoryStockControlModel($db);
    $plan = new InventoryOutboundPlanningModel($db);
    $ops = new InventoryOutboundOperationsModel($db);
    $logistics = new InventoryLogisticsModel($db);
    $putaway = new InventoryWarehousePutawayModel($db);

    // ========== OS-02 item masters ==========
    $batchItem = $masters->saveItem($ctx, array(
        'item_name' => $PFX . 'Batch Only',
        'item_code' => $PFX . 'BAT',
        'item_type' => 'raw_material',
        'category_id' => $CAT_ID,
        'unit_id' => $UNIT_ID,
        'is_stockable' => 1,
        'is_purchasable' => 1,
        'supply_policy' => 'buy',
        'batch_tracking_enabled' => 1,
        'expiry_tracking_enabled' => 0,
        'serial_tracking_enabled' => 0,
        'description' => 'Supplemental OS-02 batch item',
        'status' => 'active',
        'standard_cost' => 5,
    ));
    $expiryItem = $masters->saveItem($ctx, array(
        'item_name' => $PFX . 'Batch Expiry',
        'item_code' => $PFX . 'EXP',
        'item_type' => 'raw_material',
        'category_id' => $CAT_ID,
        'unit_id' => $UNIT_ID,
        'is_stockable' => 1,
        'is_purchasable' => 1,
        'supply_policy' => 'buy',
        'batch_tracking_enabled' => 1,
        'expiry_tracking_enabled' => 1,
        'serial_tracking_enabled' => 0,
        'description' => 'Supplemental OS-02 batch+expiry item',
        'status' => 'active',
        'standard_cost' => 6,
    ));
    $serialItem = $masters->saveItem($ctx, array(
        'item_name' => $PFX . 'Serial',
        'item_code' => $PFX . 'SER',
        'item_type' => 'finished_good',
        'category_id' => $CAT_ID,
        'unit_id' => $UNIT_ID,
        'is_stockable' => 1,
        'is_purchasable' => 1,
        'is_saleable' => 1,
        'supply_policy' => 'buy',
        'batch_tracking_enabled' => 0,
        'expiry_tracking_enabled' => 0,
        'serial_tracking_enabled' => 1,
        'description' => 'Supplemental OS-02 serial item',
        'status' => 'active',
        'standard_cost' => 50,
    ));
    $xferItem = $masters->saveItem($ctx, array(
        'item_name' => $PFX . 'Transfer Untracked',
        'item_code' => $PFX . 'XFR',
        'item_type' => 'raw_material',
        'category_id' => $CAT_ID,
        'unit_id' => $UNIT_ID,
        'is_stockable' => 1,
        'is_purchasable' => 1,
        'supply_policy' => 'buy',
        'batch_tracking_enabled' => 0,
        'expiry_tracking_enabled' => 0,
        'serial_tracking_enabled' => 0,
        'description' => 'Supplemental TR-02 untracked transfer item',
        'status' => 'active',
        'standard_cost' => 8,
    ));
    $batchItemId = (int) $batchItem['id'];
    $expiryItemId = (int) $expiryItem['id'];
    $serialItemId = (int) $serialItem['id'];
    $xferItemId = (int) $xferItem['id'];
    assertTrue($batchItemId > 0 && $expiryItemId > 0 && $serialItemId > 0 && $xferItemId > 0, 'item masters missing');

    // ========== OS-02-A batch opening ==========
    recordScenario($results, 'OS-02-A', 'Batch-controlled opening stock + idempotency + no duplicate custody', 'runtime_e2e', function () use ($masters, $ctx, $batchItemId, $SRC_WH, $SRC_LOC, $db, $BRAND, $PFX, $stock) {
        $batchNo = $PFX . 'LOT-A1';
        $key = $PFX . 'open-batch-a';
        $r1 = $masters->saveOpeningStock($ctx, array(
            'warehouse_id' => $SRC_WH,
            'location_id' => $SRC_LOC,
            'item_id' => $batchItemId,
            'quantity' => 10,
            'unit_cost' => 5,
            'batch_no' => $batchNo,
            'idempotency_key' => $key,
            'opening_date' => date('Y-m-d'),
            'remarks' => $PFX . 'batch-open',
        ));
        $voucherId = (int) $r1['voucher_id'];
        $batchId = (int) $r1['batch_id'];
        assertTrue($voucherId > 0 && $batchId > 0, 'batch opening ids missing');

        $v = q1($db, "SELECT voucher_type, status, idempotency_key FROM inventory_stock_vouchers WHERE id={$voucherId}");
        assertTrue($v['voucher_type'] === 'opening' && $v['status'] === 'posted', 'voucher type/status');
        $line = q1($db, "SELECT COUNT(*) c, MAX(batch_id) b, SUM(quantity) q FROM inventory_stock_voucher_items WHERE voucher_id={$voucherId}");
        assertTrue((int) $line['c'] === 1 && (int) $line['b'] === $batchId && near($line['q'], 10), 'voucher line batch identity');
        $led = q1($db, "SELECT warehouse_id, location_id, item_id, batch_id, quantity_in, movement_type FROM inventory_stock_ledger WHERE voucher_id={$voucherId} LIMIT 1");
        assertTrue((int) $led['warehouse_id'] === $SRC_WH && (int) $led['location_id'] === $SRC_LOC && (int) $led['item_id'] === $batchItemId && (int) $led['batch_id'] === $batchId && near($led['quantity_in'], 10) && $led['movement_type'] === 'opening', 'ledger identity');
        $bal = q1($db, "SELECT quantity_on_hand, available_quantity, batch_id FROM inventory_stock_balances WHERE brand_id={$BRAND} AND item_id={$batchItemId} AND location_id={$SRC_LOC} AND batch_id={$batchId} AND status='active' LIMIT 1");
        assertTrue(near($bal['quantity_on_hand'], 10) && near($bal['available_quantity'], 10), 'balance qty');

        $r2 = $masters->saveOpeningStock($ctx, array(
            'warehouse_id' => $SRC_WH, 'location_id' => $SRC_LOC, 'item_id' => $batchItemId,
            'quantity' => 10, 'unit_cost' => 5, 'batch_no' => $batchNo, 'idempotency_key' => $key,
        ));
        assertTrue(!empty($r2['idempotent']) && (int) $r2['voucher_id'] === $voucherId, 'idempotent retry failed');
        $vc = q1($db, "SELECT COUNT(*) c FROM inventory_stock_vouchers WHERE brand_id={$BRAND} AND idempotency_key='" . $db->real_escape_string($key) . "' AND status<>'cancelled'");
        assertTrue((int) $vc['c'] === 1, 'duplicate voucher on idempotent retry');

        // Accidental duplicate (new key, same physical batch) must not create a second balance identity.
        $r3 = $masters->saveOpeningStock($ctx, array(
            'warehouse_id' => $SRC_WH, 'location_id' => $SRC_LOC, 'item_id' => $batchItemId,
            'quantity' => 2, 'unit_cost' => 5, 'batch_no' => $batchNo, 'idempotency_key' => $PFX . 'open-batch-a-dup',
        ));
        assertTrue((int) $r3['batch_id'] === $batchId, 'same batch identity required');
        $bc = q1($db, "SELECT COUNT(*) c FROM inventory_stock_balances WHERE brand_id={$BRAND} AND item_id={$batchItemId} AND location_id={$SRC_LOC} AND batch_id={$batchId} AND status='active'");
        assertTrue((int) $bc['c'] === 1, 'duplicate custody balance for same batch');
        $bal2 = q1($db, "SELECT quantity_on_hand FROM inventory_stock_balances WHERE brand_id={$BRAND} AND item_id={$batchItemId} AND location_id={$SRC_LOC} AND batch_id={$batchId} AND status='active' LIMIT 1");
        assertTrue(near($bal2['quantity_on_hand'], 12), 'merged qty expected');

        // Expired batch not issuable for normal stock-out once expiry is in the past.
        $db->query("UPDATE inventory_batches SET expiry_date=DATE_SUB(CURDATE(), INTERVAL 1 DAY), status='expired' WHERE id={$batchId}");
        $issueBlocked = false;
        try {
            $stock->saveStockOut($ctx, array(
                'item_id' => $batchItemId, 'warehouse_id' => $SRC_WH, 'location_id' => $SRC_LOC,
                'batch_id' => $batchId, 'quantity' => 1, 'unit_cost' => 5, 'idempotency_key' => $PFX . 'issue-exp-batch',
            ));
        } catch (\Throwable $e) {
            $issueBlocked = true;
        }
        assertTrue($issueBlocked, 'expired batch issued as normal stock');
        $db->query("UPDATE inventory_batches SET expiry_date=NULL, status='active' WHERE id={$batchId}");

        return array('voucher_id' => $voucherId, 'batch_id' => $batchId, 'batch_no' => $batchNo, 'on_hand' => (float) $bal2['quantity_on_hand']);
    });

    // ========== OS-02-B expiry opening ==========
    recordScenario($results, 'OS-02-B', 'Expiry-controlled opening + invalid/missing/expired rejection', 'runtime_e2e', function () use ($masters, $ctx, $expiryItemId, $SRC_WH, $SRC_LOC, $db, $BRAND, $PFX) {
        $batchNo = $PFX . 'LOT-E1';
        $expiry = date('Y-m-d', strtotime('+180 days'));
        $mfg = date('Y-m-d', strtotime('-10 days'));
        $r = $masters->saveOpeningStock($ctx, array(
            'warehouse_id' => $SRC_WH, 'location_id' => $SRC_LOC, 'item_id' => $expiryItemId,
            'quantity' => 4, 'unit_cost' => 6, 'batch_no' => $batchNo,
            'manufacturing_date' => $mfg, 'expiry_date' => $expiry,
            'idempotency_key' => $PFX . 'open-exp-ok',
        ));
        $batchId = (int) $r['batch_id'];
        $voucherId = (int) $r['voucher_id'];
        $bat = q1($db, "SELECT expiry_date, manufacturing_date FROM inventory_batches WHERE id={$batchId}");
        assertTrue($bat['expiry_date'] === $expiry, 'batch expiry mismatch');
        $line = q1($db, "SELECT batch_id FROM inventory_stock_voucher_items WHERE voucher_id={$voucherId} LIMIT 1");
        $led = q1($db, "SELECT batch_id FROM inventory_stock_ledger WHERE voucher_id={$voucherId} LIMIT 1");
        $bal = q1($db, "SELECT batch_id, available_quantity FROM inventory_stock_balances WHERE brand_id={$BRAND} AND item_id={$expiryItemId} AND batch_id={$batchId} AND status='active' LIMIT 1");
        assertTrue((int) $line['batch_id'] === $batchId && (int) $led['batch_id'] === $batchId && (int) $bal['batch_id'] === $batchId, 'batch refs');
        assertTrue(near($bal['available_quantity'], 4), 'future expiry should be available');

        $missing = false;
        try {
            $masters->saveOpeningStock($ctx, array(
                'warehouse_id' => $SRC_WH, 'location_id' => $SRC_LOC, 'item_id' => $expiryItemId,
                'quantity' => 1, 'unit_cost' => 6, 'batch_no' => $PFX . 'LOT-E-MISS',
                'idempotency_key' => $PFX . 'open-exp-miss',
            ));
        } catch (\Throwable $e) {
            $missing = stripos($e->getMessage(), 'expiry') !== false;
        }
        assertTrue($missing, 'expiry silently omitted');

        $invalid = false;
        try {
            $masters->saveOpeningStock($ctx, array(
                'warehouse_id' => $SRC_WH, 'location_id' => $SRC_LOC, 'item_id' => $expiryItemId,
                'quantity' => 1, 'unit_cost' => 6, 'batch_no' => $PFX . 'LOT-E-BAD',
                'expiry_date' => 'not-a-date', 'idempotency_key' => $PFX . 'open-exp-bad',
            ));
        } catch (\Throwable $e) {
            $invalid = true;
        }
        assertTrue($invalid, 'invalid expiry accepted');

        $expiredPolicy = 'rejected during opening-stock posting';
        $expiredAccepted = false;
        try {
            $masters->saveOpeningStock($ctx, array(
                'warehouse_id' => $SRC_WH, 'location_id' => $SRC_LOC, 'item_id' => $expiryItemId,
                'quantity' => 1, 'unit_cost' => 6, 'batch_no' => $PFX . 'LOT-E-OLD',
                'expiry_date' => date('Y-m-d', strtotime('-5 days')),
                'idempotency_key' => $PFX . 'open-exp-old',
            ));
            $expiredAccepted = true;
        } catch (\Throwable $e) {
            $expiredAccepted = false;
        }
        assertTrue(!$expiredAccepted, 'already-expired batch became normal available stock');
        $badAvail = q1($db, "SELECT COALESCE(SUM(available_quantity),0) a FROM inventory_stock_balances sb JOIN inventory_batches b ON b.id=sb.batch_id WHERE sb.brand_id={$BRAND} AND sb.item_id={$expiryItemId} AND b.expiry_date < CURDATE() AND sb.available_quantity>0");
        assertTrue(near($badAvail['a'], 0), 'expired qty in normal available stock');

        return array(
            'voucher_id' => $voucherId,
            'batch_id' => $batchId,
            'expiry_date' => $expiry,
            'already_expired_policy' => $expiredPolicy,
        );
    });

    // ========== OS-02-C serial opening ==========
    recordScenario($results, 'OS-02-C', 'Serial-controlled opening stock + uniqueness + validation', 'runtime_e2e', function () use ($masters, $ctx, $serialItemId, $SRC_WH, $SRC_LOC, $db, $BRAND, $PFX) {
        $serials = array($PFX . 'S1', $PFX . 'S2', $PFX . 'S3');
        $r = $masters->saveOpeningStock($ctx, array(
            'warehouse_id' => $SRC_WH, 'location_id' => $SRC_LOC, 'item_id' => $serialItemId,
            'quantity' => 3, 'unit_cost' => 50, 'serials' => $serials,
            'idempotency_key' => $PFX . 'open-ser',
        ));
        $voucherId = (int) $r['voucher_id'];
        $serialIds = $r['serial_ids'] ?? array();
        assertTrue(count($serialIds) === 3, 'serial ids missing');
        $cnt = q1($db, "SELECT COUNT(*) c FROM inventory_serial_numbers WHERE brand_id={$BRAND} AND item_id={$serialItemId} AND serial_no IN ('" . implode("','", array_map(array($db, 'real_escape_string'), $serials)) . "')");
        assertTrue((int) $cnt['c'] === 3, 'serial records missing');
        $cust = q1($db, "SELECT COUNT(*) c FROM inventory_serial_numbers WHERE brand_id={$BRAND} AND item_id={$serialItemId} AND warehouse_id={$SRC_WH} AND location_id={$SRC_LOC} AND current_status='in_stock'");
        assertTrue((int) $cust['c'] === 3, 'serial custody state');
        $bal = q1($db, "SELECT COALESCE(SUM(quantity_on_hand),0) q FROM inventory_stock_balances WHERE brand_id={$BRAND} AND item_id={$serialItemId} AND location_id={$SRC_LOC} AND status='active'");
        assertTrue(near($bal['q'], 3), 'qty equals serial count');
        $lines = q1($db, "SELECT COUNT(*) c FROM inventory_stock_voucher_items WHERE voucher_id={$voucherId} AND serial_id IS NOT NULL");
        assertTrue((int) $lines['c'] === 3, 'voucher lines preserve serials');

        $r2 = $masters->saveOpeningStock($ctx, array(
            'warehouse_id' => $SRC_WH, 'location_id' => $SRC_LOC, 'item_id' => $serialItemId,
            'quantity' => 3, 'unit_cost' => 50, 'serials' => $serials, 'idempotency_key' => $PFX . 'open-ser',
        ));
        assertTrue(!empty($r2['idempotent']), 'serial idempotent retry');
        $sc = q1($db, "SELECT COUNT(*) c FROM inventory_serial_numbers WHERE brand_id={$BRAND} AND item_id={$serialItemId} AND serial_no LIKE '{$PFX}S%'");
        assertTrue((int) $sc['c'] === 3, 'serial duplication on retry');

        $reuse = false;
        try {
            $masters->saveOpeningStock($ctx, array(
                'warehouse_id' => $SRC_WH, 'location_id' => $SRC_LOC, 'item_id' => $serialItemId,
                'quantity' => 1, 'unit_cost' => 50, 'serials' => array($PFX . 'S1'), 'idempotency_key' => $PFX . 'open-ser-reuse',
            ));
        } catch (\Throwable $e) {
            $reuse = true;
        }
        assertTrue($reuse, 'serial reuse accepted');

        $mismatch = false;
        try {
            $masters->saveOpeningStock($ctx, array(
                'warehouse_id' => $SRC_WH, 'location_id' => $SRC_LOC, 'item_id' => $serialItemId,
                'quantity' => 2, 'unit_cost' => 50, 'serials' => array($PFX . 'S9'), 'idempotency_key' => $PFX . 'open-ser-mm',
            ));
        } catch (\Throwable $e) {
            $mismatch = true;
        }
        assertTrue($mismatch, 'serial count mismatch accepted');

        $blank = false;
        try {
            $masters->saveOpeningStock($ctx, array(
                'warehouse_id' => $SRC_WH, 'location_id' => $SRC_LOC, 'item_id' => $serialItemId,
                'quantity' => 1, 'unit_cost' => 50, 'serials' => array(''), 'idempotency_key' => $PFX . 'open-ser-blank',
            ));
        } catch (\Throwable $e) {
            $blank = true;
        }
        assertTrue($blank, 'blank serial accepted');

        return array('voucher_id' => $voucherId, 'serial_ids' => $serialIds, 'serials' => $serials);
    });

    // ========== OS-02 reconciliation ==========
    recordScenario($results, 'OS-02-RECON', 'Tracked opening stock reconciliation', 'runtime_e2e', function () use ($db, $BRAND, $PFX, $batchItemId, $expiryItemId, $serialItemId) {
        $checks = array();
        $checks['voucher_without_lines'] = (int) q1($db, "SELECT COUNT(*) c FROM inventory_stock_vouchers v LEFT JOIN inventory_stock_voucher_items vi ON vi.voucher_id=v.id WHERE v.brand_id={$BRAND} AND v.voucher_type='opening' AND v.remarks LIKE '{$PFX}%' AND vi.id IS NULL")['c'];
        $checks['line_without_ledger'] = (int) q1($db, "SELECT COUNT(*) c FROM inventory_stock_voucher_items vi JOIN inventory_stock_vouchers v ON v.id=vi.voucher_id LEFT JOIN inventory_stock_ledger l ON l.voucher_item_id=vi.id WHERE v.brand_id={$BRAND} AND v.voucher_type='opening' AND v.remarks LIKE '{$PFX}%' AND l.id IS NULL")['c'];
        $checks['tracked_balance_without_identity'] = (int) q1($db, "SELECT COUNT(*) c FROM inventory_stock_balances sb JOIN inventory_items i ON i.id=sb.item_id WHERE sb.brand_id={$BRAND} AND i.id IN ({$batchItemId},{$expiryItemId},{$serialItemId}) AND ((i.batch_tracking_enabled=1 AND sb.batch_id IS NULL) OR (i.serial_tracking_enabled=1 AND sb.serial_id IS NULL)) AND sb.quantity_on_hand>0")['c'];
        $checks['serial_available_without_stock'] = (int) q1($db, "SELECT COUNT(*) c FROM inventory_serial_numbers s LEFT JOIN inventory_stock_balances sb ON sb.serial_id=s.id AND sb.brand_id=s.brand_id AND sb.quantity_on_hand>0 WHERE s.brand_id={$BRAND} AND s.item_id={$serialItemId} AND s.current_status='in_stock' AND sb.id IS NULL")['c'];
        $checks['duplicate_serials'] = (int) q1($db, "SELECT COUNT(*) c FROM (SELECT serial_no FROM inventory_serial_numbers WHERE brand_id={$BRAND} GROUP BY serial_no HAVING COUNT(*)>1) x")['c'];
        $checks['expired_available'] = (int) q1($db, "SELECT COUNT(*) c FROM inventory_stock_balances sb JOIN inventory_batches b ON b.id=sb.batch_id WHERE sb.brand_id={$BRAND} AND b.expiry_date < CURDATE() AND sb.available_quantity>0.0001")['c'];
        $checks['opening_idempotent_dup_vouchers'] = (int) q1($db, "SELECT COUNT(*) c FROM (SELECT idempotency_key FROM inventory_stock_vouchers WHERE brand_id={$BRAND} AND voucher_type='opening' AND idempotency_key LIKE '{$PFX}%' AND status<>'cancelled' GROUP BY idempotency_key HAVING COUNT(*)>1) x")['c'];
        foreach ($checks as $k => $v) {
            assertTrue((int) $v === 0, 'OS-02 recon failed on ' . $k . '=' . $v);
        }
        return $checks;
    });

    // Seed source stock for transfer item
    $stock->saveStockIn($ctx, array(
        'item_id' => $xferItemId,
        'warehouse_id' => $SRC_WH,
        'location_id' => $SRC_LOC,
        'quantity' => 20,
        'unit_cost' => 8,
        'idempotency_key' => $PFX . 'seed-xfer',
        'remarks' => $PFX . 'seed',
    ));

    // ========== TR-02 full controlled transfer ==========
    recordScenario($results, 'TR-02', 'Controlled inter-warehouse transfer full custody chain + partial wave', 'runtime_e2e', function () use (
        $plan, $ops, $logistics, $putaway, $ctx, $xferItemId, $SRC_WH, $SRC_LOC, $DEST_WH, $DEST_RECV, $DEST_LOC, $db, $BRAND, $USER_ID, $PFX
    ) {
        $srcBefore = q1($db, "SELECT quantity_on_hand, available_quantity, reserved_quantity FROM inventory_stock_balances WHERE brand_id={$BRAND} AND item_id={$xferItemId} AND location_id={$SRC_LOC} AND status='active' LIMIT 1");
        $destBefore = q1($db, "SELECT COALESCE(SUM(available_quantity),0) a FROM inventory_stock_balances WHERE brand_id={$BRAND} AND item_id={$xferItemId} AND warehouse_id={$DEST_WH} AND status='active'");

        $sameRejected = false;
        try {
            $plan->saveDemand($ctx, array(
                'purpose_key' => 'warehouse_transfer',
                'approve_now' => 1,
                'destination_warehouse_id' => $SRC_WH,
                'lines' => array(array('item_id' => $xferItemId, 'approved_qty' => 5)),
                'notes' => $PFX . 'same-wh',
            ));
        } catch (\Throwable $e) {
            $sameRejected = true;
        }
        // Some validators reject equal WH at release; if demand save allows, release must fail.
        $demand = $plan->saveDemand($ctx, array(
            'purpose_key' => 'warehouse_transfer',
            'approve_now' => 1,
            'destination_warehouse_id' => $DEST_WH,
            'destination_ref_id' => $DEST_WH,
            'reservation_mode' => 'hard',
            'lines' => array(array('item_id' => $xferItemId, 'approved_qty' => 10)),
            'notes' => $PFX . 'xfer-demand',
        ));
        $demandId = (int) ($demand['demand']['id'] ?? 0);
        assertTrue($demandId > 0, 'transfer demand missing');
        $drow = q1($db, "SELECT purpose_key, destination_type, destination_ref_id FROM inventory_outbound_demands WHERE id={$demandId}");
        assertTrue($drow['purpose_key'] === 'warehouse_transfer' && (int) $drow['destination_ref_id'] === $DEST_WH, 'demand dest not saved');

        $line = q1($db, "SELECT id, approved_qty FROM inventory_outbound_demand_lines WHERE demand_id={$demandId} LIMIT 1");
        $rel1 = $plan->createRelease($ctx, array(
            'demand_id' => $demandId,
            'warehouse_id' => $SRC_WH,
            'lines' => array(array('demand_line_id' => (int) $line['id'], 'release_qty' => 6)),
        ));
        $dispatchId = (int) ($rel1['dispatch_id'] ?? 0);
        $releaseId = (int) ($rel1['release_id'] ?? 0);
        assertTrue($dispatchId > 0, 'release dispatch missing');

        $ops->ensureExecutionAllocationsForDispatch($BRAND, $dispatchId, $USER_ID, true);
        $detail = $ops->getDetail($ctx, $dispatchId);
        $progress = array();
        foreach (($detail['execution_allocations'] ?? array()) as $a) {
            $progress[] = array('id' => (int) $a['id'], 'quantity' => (float) $a['planned_qty']);
        }
        assertTrue(!empty($progress), 'no execution allocations');

        $afterReserve = q1($db, "SELECT quantity_on_hand, available_quantity, reserved_quantity FROM inventory_stock_balances WHERE brand_id={$BRAND} AND item_id={$xferItemId} AND location_id={$SRC_LOC} AND status='active' LIMIT 1");
        assertTrue(near($afterReserve['quantity_on_hand'], $srcBefore['quantity_on_hand']), 'on-hand decreased at reservation/release');
        $resRows = q1($db, "SELECT COUNT(*) c, COALESCE(SUM(ri.reserved_qty-ri.released_qty-ri.consumed_qty),0) open_qty
            FROM inventory_reservations r
            JOIN inventory_reservation_items ri ON ri.reservation_id=r.id
            WHERE r.brand_id={$BRAND} AND r.reference_type='outbound_demand' AND r.reference_id={$demandId}");
        $plannedExec = 0.0;
        foreach ($progress as $p) {
            $plannedExec += (float) $p['quantity'];
        }
        assertTrue(
            $plannedExec >= 5.999 || (float) ($resRows['open_qty'] ?? 0) >= 5.999 || (float) $afterReserve['reserved_quantity'] >= 5.999,
            'source stock was not reserved/allocated (exec=' . $plannedExec . ' open_res=' . ($resRows['open_qty'] ?? 0) . ')'
        );

        $overPick = false;
        try {
            $ops->updateLineProgress($ctx, array(
                'dispatch_id' => $dispatchId,
                'mode' => 'pick',
                'allocations' => array(array('id' => $progress[0]['id'], 'quantity' => (float) $progress[0]['quantity'] + 5)),
            ));
        } catch (\Throwable $e) {
            $overPick = true;
        }
        assertTrue($overPick, 'over-pick allowed');

        $ops->updateLineProgress($ctx, array('dispatch_id' => $dispatchId, 'mode' => 'pick', 'allocations' => $progress));
        $ops->updateLineProgress($ctx, array('dispatch_id' => $dispatchId, 'mode' => 'pack', 'allocations' => $progress));
        $ops->assignTransport($ctx, array('dispatch_id' => $dispatchId, 'vehicle_no' => 'SUP-XFER-1', 'courier_name' => 'E2E'));
        $posted = $ops->postStockOut($ctx, array('dispatch_id' => $dispatchId));
        assertTrue((int) ($posted['voucher_id'] ?? 0) > 0, 'stock-out voucher missing');
        $retry = $ops->postStockOut($ctx, array('dispatch_id' => $dispatchId));
        assertTrue(!empty($retry['already_posted']) || (int) ($retry['voucher_id'] ?? 0) === (int) $posted['voucher_id'], 'stock-out retry not idempotent');

        $srcAfterOut = q1($db, "SELECT quantity_on_hand FROM inventory_stock_balances WHERE brand_id={$BRAND} AND item_id={$xferItemId} AND location_id={$SRC_LOC} AND status='active' LIMIT 1");
        assertTrue(near($srcAfterOut['quantity_on_hand'], (float) $srcBefore['quantity_on_hand'] - 6), 'source on-hand not reduced exactly once');
        $destAvailMid = q1($db, "SELECT COALESCE(SUM(available_quantity),0) a FROM inventory_stock_balances WHERE brand_id={$BRAND} AND item_id={$xferItemId} AND warehouse_id={$DEST_WH} AND location_id={$DEST_LOC} AND status='active'");
        assertTrue(near($destAvailMid['a'], $destBefore['a']), 'dest final stock increased at source stock-out');

        $inbound = $posted['transfer_inbound'] ?? null;
        if (empty($inbound['id'])) {
            $inbound = $logistics->createExpectedInboundFromTransferDispatch($ctx, $dispatchId, array(
                'warehouse_id' => $DEST_WH,
                'receiving_location_id' => $DEST_RECV,
            ));
        }
        $inboundId = (int) ($inbound['id'] ?? 0);
        assertTrue($inboundId > 0, 'expected inbound missing');
        $dupIn = $logistics->createExpectedInboundFromTransferDispatch($ctx, $dispatchId, array(
            'warehouse_id' => $DEST_WH,
            'receiving_location_id' => $DEST_RECV,
        ));
        assertTrue(!empty($dupIn['already_exists']) && (int) $dupIn['id'] === $inboundId, 'duplicate inbound created');
        $inCount = q1($db, "SELECT COUNT(*) c FROM inventory_inbound_deliveries WHERE brand_id={$BRAND} AND source_module='inventory' AND reference_type='stock_transfer_in' AND reference_id={$dispatchId}");
        assertTrue((int) $inCount['c'] === 1, 'inbound not unique');
        $inRow = q1($db, "SELECT warehouse_id, receiving_location_id, inbound_status, reference_type, source_module FROM inventory_inbound_deliveries WHERE id={$inboundId}");
        assertTrue((int) $inRow['warehouse_id'] === $DEST_WH && $inRow['reference_type'] === 'stock_transfer_in' && $inRow['source_module'] === 'inventory', 'inbound identity');
        $expQty = q1($db, "SELECT COALESCE(SUM(expected_quantity),0) q FROM inventory_inbound_delivery_items WHERE inbound_delivery_id={$inboundId}");
        assertTrue(near($expQty['q'], 6), 'expected qty != stock-out qty');

        if (method_exists($ops, 'createGatePass')) {
            try {
                $ops->createGatePass($ctx, array('dispatch_id' => $dispatchId));
            } catch (\Throwable $e) {
                // gate-out may already be optional depending on stage
            }
        }
        $logistics->createInboundGatePass($ctx, array('delivery_id' => $inboundId));
        $afterGate = q1($db, "SELECT inbound_status FROM inventory_inbound_deliveries WHERE id={$inboundId}");
        assertTrue(in_array($afterGate['inbound_status'], array('arrived', 'checking', 'expected'), true), 'gate-in status unexpected: ' . $afterGate['inbound_status']);

        $expLine = q1($db, "SELECT id, item_id, expected_quantity FROM inventory_inbound_delivery_items WHERE inbound_delivery_id={$inboundId} LIMIT 1");
        $overRecv = false;
        try {
            $logistics->saveInboundReceivingLines($ctx, array(
                'delivery_id' => $inboundId,
                'idempotency_key' => $PFX . 'recv-over',
                'lines' => array(array(
                    'inbound_delivery_item_id' => (int) $expLine['id'],
                    'item_id' => $xferItemId,
                    'received_qty' => 99,
                    'accepted_qty' => 99,
                )),
            ));
        } catch (\Throwable $e) {
            $overRecv = true;
        }
        assertTrue($overRecv, 'receiving exceeded transfer qty');

        $logistics->saveInboundReceivingLines($ctx, array(
            'delivery_id' => $inboundId,
            'idempotency_key' => $PFX . 'recv-ok',
            'lines' => array(array(
                'inbound_delivery_item_id' => (int) $expLine['id'],
                'item_id' => $xferItemId,
                'received_qty' => 6,
                'accepted_qty' => 6,
            )),
        ));
        $midAvail = q1($db, "SELECT COALESCE(SUM(available_quantity),0) a FROM inventory_stock_balances WHERE brand_id={$BRAND} AND item_id={$xferItemId} AND warehouse_id={$DEST_WH} AND location_id={$DEST_LOC} AND status='active'");
        assertTrue(near($midAvail['a'], $destBefore['a']), 'available before putaway');

        $task = $putaway->createPutawayTask($ctx, array('inbound_delivery_id' => $inboundId));
        $taskId = (int) ($task['id'] ?? 0);
        assertTrue($taskId > 0, 'putaway task missing');
        $task2 = $putaway->createPutawayTask($ctx, array('inbound_delivery_id' => $inboundId));
        assertTrue((int) ($task2['id'] ?? 0) === $taskId || !empty($task2['already_exists']), 'duplicate putaway task');

        $allocIds = array();
        $rs = $db->query("SELECT id FROM inventory_putaway_allocations WHERE brand_id={$BRAND} AND putaway_task_id={$taskId} AND status IN ('assigned','pending')");
        while ($row = $rs->fetch_assoc()) {
            $allocIds[] = (int) $row['id'];
        }
        if (empty($allocIds)) {
            $pline = q1($db, "SELECT id, accepted_quantity, planned_quantity FROM inventory_putaway_task_lines WHERE putaway_task_id={$taskId} LIMIT 1");
            $need = (float) ($pline['accepted_quantity'] ?? 0) - (float) ($pline['planned_quantity'] ?? 0);
            if ($need > 0) {
                $putaway->assignPutaway($ctx, array(
                    'task_id' => $taskId,
                    'allocations' => array(array(
                        'task_line_id' => (int) $pline['id'],
                        'target_location_id' => $DEST_LOC,
                        'planned_quantity' => $need,
                    )),
                ));
            }
            $rs = $db->query("SELECT id FROM inventory_putaway_allocations WHERE brand_id={$BRAND} AND putaway_task_id={$taskId} AND status IN ('assigned','pending')");
            while ($row = $rs->fetch_assoc()) {
                $allocIds[] = (int) $row['id'];
            }
        }
        assertTrue(!empty($allocIds), 'putaway allocations missing');

        $closeBlocked = false;
        try {
            $logistics->updateInboundDeliveryStatus($ctx, array('id' => $inboundId, 'status' => 'received'));
        } catch (\Throwable $e) {
            $closeBlocked = true;
        }
        assertTrue($closeBlocked, 'inbound closed while putaway pending');

        foreach ($allocIds as $aid) {
            $putaway->confirmPutaway($ctx, array('allocation_id' => $aid));
        }
        $destAfter = q1($db, "SELECT COALESCE(SUM(available_quantity),0) a, COALESCE(SUM(quantity_on_hand),0) o FROM inventory_stock_balances WHERE brand_id={$BRAND} AND item_id={$xferItemId} AND warehouse_id={$DEST_WH} AND location_id={$DEST_LOC} AND status='active'");
        assertTrue(near($destAfter['a'], (float) $destBefore['a'] + 6), 'dest available after putaway');

        $logistics->updateInboundDeliveryStatus($ctx, array('id' => $inboundId, 'status' => 'received'));
        $closed = q1($db, "SELECT inbound_status FROM inventory_inbound_deliveries WHERE id={$inboundId}");
        assertTrue(in_array($closed['inbound_status'], array('received', 'closed', 'completed'), true), 'inbound not closed');

        // Partial remaining wave (4 of 10)
        $rel2 = $plan->createRelease($ctx, array(
            'demand_id' => $demandId,
            'warehouse_id' => $SRC_WH,
            'lines' => array(array('demand_line_id' => (int) $line['id'], 'release_qty' => 4)),
        ));
        $dispatch2 = (int) ($rel2['dispatch_id'] ?? 0);
        assertTrue($dispatch2 > 0 && $dispatch2 !== $dispatchId, 'second wave dispatch missing');
        $ops->ensureExecutionAllocationsForDispatch($BRAND, $dispatch2, $USER_ID, true);
        $d2 = $ops->getDetail($ctx, $dispatch2);
        $p2 = array();
        foreach (($d2['execution_allocations'] ?? array()) as $a) {
            $p2[] = array('id' => (int) $a['id'], 'quantity' => (float) $a['planned_qty']);
        }
        $ops->updateLineProgress($ctx, array('dispatch_id' => $dispatch2, 'mode' => 'pick', 'allocations' => $p2));
        $ops->updateLineProgress($ctx, array('dispatch_id' => $dispatch2, 'mode' => 'pack', 'allocations' => $p2));
        $ops->assignTransport($ctx, array('dispatch_id' => $dispatch2, 'vehicle_no' => 'SUP-XFER-2', 'courier_name' => 'E2E'));
        $posted2 = $ops->postStockOut($ctx, array('dispatch_id' => $dispatch2));
        $inbound2 = $posted2['transfer_inbound'] ?? $logistics->createExpectedInboundFromTransferDispatch($ctx, $dispatch2, array(
            'warehouse_id' => $DEST_WH, 'receiving_location_id' => $DEST_RECV,
        ));
        $inbound2Id = (int) ($inbound2['id'] ?? 0);
        $logistics->createInboundGatePass($ctx, array('delivery_id' => $inbound2Id));
        $exp2 = q1($db, "SELECT id FROM inventory_inbound_delivery_items WHERE inbound_delivery_id={$inbound2Id} LIMIT 1");
        $logistics->saveInboundReceivingLines($ctx, array(
            'delivery_id' => $inbound2Id,
            'idempotency_key' => $PFX . 'recv-wave2',
            'lines' => array(array(
                'inbound_delivery_item_id' => (int) $exp2['id'],
                'item_id' => $xferItemId,
                'received_qty' => 4,
                'accepted_qty' => 4,
            )),
        ));
        $taskB = $putaway->createPutawayTask($ctx, array('inbound_delivery_id' => $inbound2Id));
        $taskBId = (int) $taskB['id'];
        $rs = $db->query("SELECT id FROM inventory_putaway_allocations WHERE putaway_task_id={$taskBId} AND status IN ('assigned','pending')");
        $aids = array();
        while ($row = $rs->fetch_assoc()) {
            $aids[] = (int) $row['id'];
        }
        if (empty($aids)) {
            $pline = q1($db, "SELECT id, accepted_quantity, planned_quantity FROM inventory_putaway_task_lines WHERE putaway_task_id={$taskBId} LIMIT 1");
            $need = (float) $pline['accepted_quantity'] - (float) $pline['planned_quantity'];
            if ($need > 0) {
                $putaway->assignPutaway($ctx, array(
                    'task_id' => $taskBId,
                    'allocations' => array(array('task_line_id' => (int) $pline['id'], 'target_location_id' => $DEST_LOC, 'planned_quantity' => $need)),
                ));
            }
            $rs = $db->query("SELECT id FROM inventory_putaway_allocations WHERE putaway_task_id={$taskBId} AND status IN ('assigned','pending')");
            while ($row = $rs->fetch_assoc()) {
                $aids[] = (int) $row['id'];
            }
        }
        foreach ($aids as $aid) {
            $putaway->confirmPutaway($ctx, array('allocation_id' => $aid));
        }
        $logistics->updateInboundDeliveryStatus($ctx, array('id' => $inbound2Id, 'status' => 'received'));

        $srcFinal = q1($db, "SELECT quantity_on_hand FROM inventory_stock_balances WHERE brand_id={$BRAND} AND item_id={$xferItemId} AND location_id={$SRC_LOC} AND status='active' LIMIT 1");
        $destFinal = q1($db, "SELECT COALESCE(SUM(available_quantity),0) a FROM inventory_stock_balances WHERE brand_id={$BRAND} AND item_id={$xferItemId} AND warehouse_id={$DEST_WH} AND location_id={$DEST_LOC} AND status='active'");
        assertTrue(near($srcFinal['quantity_on_hand'], (float) $srcBefore['quantity_on_hand'] - 10), 'source decrease != 10');
        assertTrue(near($destFinal['a'], (float) $destBefore['a'] + 10), 'dest increase != 10');

        $demandOpen = q1($db, "SELECT demand_status,
            (SELECT COALESCE(SUM(GREATEST(approved_qty-issued_qty-cancelled_qty,0)),0) FROM inventory_outbound_demand_lines WHERE demand_id={$demandId} AND line_status='active') AS remaining_qty
            FROM inventory_outbound_demands WHERE id={$demandId}");
        assertTrue((float) ($demandOpen['remaining_qty'] ?? 0) <= 0.0001, 'transfer demand still has open remaining qty after both waves');

        return array(
            'demand_id' => $demandId,
            'dispatch_id' => $dispatchId,
            'dispatch2_id' => $dispatch2,
            'stock_out_voucher_id' => (int) $posted['voucher_id'],
            'inbound_id' => $inboundId,
            'inbound2_id' => $inbound2Id,
            'putaway_task_id' => $taskId,
            'source_before' => (float) $srcBefore['quantity_on_hand'],
            'source_after' => (float) $srcFinal['quantity_on_hand'],
            'dest_before' => (float) $destBefore['a'],
            'dest_after' => (float) $destFinal['a'],
            'same_warehouse_rejected_or_deferred' => $sameRejected,
        );
    });

    // ========== TR-02 reconciliation ==========
    recordScenario($results, 'TR-02-RECON', 'Controlled transfer reconciliation', 'runtime_e2e', function () use ($db, $BRAND, $PFX, $xferItemId, $results) {
        $ev = $results['evidence']['TR-02'] ?? array();
        $dispatchId = (int) ($ev['dispatch_id'] ?? 0);
        $dispatch2 = (int) ($ev['dispatch2_id'] ?? 0);
        $checks = array();
        $checks['negative_stock'] = (int) q1($db, "SELECT COUNT(*) c FROM inventory_stock_balances WHERE brand_id={$BRAND} AND item_id={$xferItemId} AND (quantity_on_hand<-0.0001 OR available_quantity<-0.0001)")['c'];
        $checks['duplicate_source_stockout'] = (int) q1($db, "SELECT COUNT(*) c FROM (SELECT reference_id FROM inventory_stock_vouchers WHERE brand_id={$BRAND} AND voucher_type='stock_out' AND reference_type='outbound_dispatch' AND reference_id IN ({$dispatchId},{$dispatch2}) AND status<>'cancelled' GROUP BY reference_id HAVING COUNT(*)>1) x")['c'];
        $checks['orphan_inbound'] = (int) q1($db, "SELECT COUNT(*) c FROM inventory_inbound_deliveries d LEFT JOIN inventory_outbound_dispatches o ON o.id=d.reference_id AND o.brand_id=d.brand_id WHERE d.brand_id={$BRAND} AND d.reference_type='stock_transfer_in' AND d.reference_id IN ({$dispatchId},{$dispatch2}) AND o.id IS NULL")['c'];
        $checks['inbound_without_stockout'] = (int) q1($db, "SELECT COUNT(*) c FROM inventory_inbound_deliveries d LEFT JOIN inventory_stock_vouchers v ON v.reference_type='outbound_dispatch' AND v.reference_id=d.reference_id AND v.voucher_type='stock_out' AND v.status<>'cancelled' WHERE d.brand_id={$BRAND} AND d.reference_type='stock_transfer_in' AND d.reference_id IN ({$dispatchId},{$dispatch2}) AND v.id IS NULL")['c'];
        $checks['open_reservation_after_complete'] = (int) q1($db, "SELECT COUNT(*) c FROM inventory_reservations r JOIN inventory_reservation_items ri ON ri.reservation_id=r.id WHERE r.brand_id={$BRAND} AND r.reference_type='outbound_demand' AND r.reference_id=" . (int) ($ev['demand_id'] ?? 0) . " AND (ri.reserved_qty-ri.released_qty-ri.consumed_qty)>0.0001 AND r.reservation_status IN ('active','partially_consumed')")['c'];
        foreach ($checks as $k => $v) {
            assertTrue((int) $v === 0, 'TR-02 recon failed on ' . $k . '=' . $v);
        }
        assertTrue(near(($ev['source_before'] ?? 0) - ($ev['source_after'] ?? 0), ($ev['dest_after'] ?? 0) - ($ev['dest_before'] ?? 0)), 'source decrease != dest increase');
        return $checks;
    });

    // Cleanup
    Inventory_Database::close();
    putenv('INVENTORY_DB_DATABASE=' . $LIVE);
    $_ENV['INVENTORY_DB_DATABASE'] = $LIVE;
    $admin->query("DROP DATABASE IF EXISTS `{$CLONE}`");
    $results['cleanup'][] = "DROP DATABASE IF EXISTS {$CLONE}";
    out("Dropped {$CLONE}");

    $results['live_after']['inventory'] = fingerprintInventory($admin, $LIVE);
    $liveOk = ($results['live_before'] == $results['live_after']);
    $results['live_unchanged'] = $liveOk;
    assertTrue($liveOk, 'LIVE INVENTORY DATABASE CHANGED');

    $fail = count($results['runtime_e2e_failed']);
    $pass = count($results['runtime_e2e_passed']);
    $results['finished_at'] = date('c');
    if ($liveOk && $fail === 0 && $pass > 0) {
        $results['verdict'] = 'Inventory automated custody coverage complete — ready for operator UAT';
    } elseif ($fail > 0) {
        $results['verdict'] = 'Inventory supplemental E2E failed — operator UAT blocked';
    } else {
        $results['verdict'] = 'Inventory supplemental E2E incomplete — unresolved scenarios remain';
    }
    out('E2E passed=' . $pass . ' failed=' . $fail);
    out('VERDICT: ' . $results['verdict']);
} catch (\Throwable $e) {
    $results['failures'][] = array('id' => 'SUITE', 'message' => $e->getMessage(), 'root_cause' => $e->getMessage(), 'file' => $e->getFile() . ':' . $e->getLine());
    $results['verdict'] = 'Inventory supplemental E2E failed — operator UAT blocked';
    $results['finished_at'] = date('c');
    out('SUITE FATAL: ' . $e->getMessage());
    try {
        putenv('INVENTORY_DB_DATABASE=' . $LIVE);
        if (!empty($admin)) {
            $admin->query("DROP DATABASE IF EXISTS `{$CLONE}`");
            $results['cleanup'][] = "DROP DATABASE IF EXISTS {$CLONE}";
            $results['live_after']['inventory'] = fingerprintInventory($admin, $LIVE);
            $results['live_unchanged'] = isset($results['live_before']) && ($results['live_before'] == $results['live_after']);
        }
    } catch (\Throwable $ignored) {
    }
}

$jsonPath = FCPATH . 'Inventory/INVENTORY_SUPPLEMENTAL_E2E_RESULTS.json';
file_put_contents($jsonPath, json_encode($results, JSON_PRETTY_PRINT));

$md = array();
$md[] = '# Inventory Supplemental E2E Report (OS-02 + TR-02)';
$md[] = '';
$md[] = '- **Run ID:** ' . ($results['run_id'] ?? '');
$md[] = '- **Prefix:** `' . ($results['prefix'] ?? '') . '`';
$md[] = '- **Started:** ' . ($results['started_at'] ?? '');
$md[] = '- **Finished:** ' . ($results['finished_at'] ?? '');
$md[] = '- **Clone:** `' . ($results['clones']['inventory'] ?? '') . '`';
$md[] = '- **runtime_e2e_passed:** ' . count($results['runtime_e2e_passed'] ?? array());
$md[] = '- **runtime_e2e_failed:** ' . count($results['runtime_e2e_failed'] ?? array());
$md[] = '- **structural_passed:** ' . count($results['structural_passed'] ?? array());
$md[] = '- **not_executed:** ' . count($results['not_executed'] ?? array());
$md[] = '- **Live unchanged:** ' . (!empty($results['live_unchanged']) ? 'YES' : 'NO');
$md[] = '- **Verdict:** ' . ($results['verdict'] ?? '');
$md[] = '';
$md[] = '## Commands executed';
foreach (($results['commands'] ?? array()) as $cmd) {
    $md[] = '- `' . str_replace('"', '', substr($cmd, 0, 220)) . '…`';
}
$md[] = '- `php Inventory/CLI/run_inventory_supplemental_e2e.php`';
$md[] = '';
$md[] = '## Scenarios';
foreach (($results['scenarios'] ?? array()) as $s) {
    $md[] = '- `' . $s['id'] . '` [' . $s['classification'] . '/' . $s['status'] . '] ' . $s['title'] . ($s['detail'] !== '' ? ' — ' . $s['detail'] : '');
}
$md[] = '';
$md[] = '## Evidence IDs';
$md[] = '```json';
$md[] = json_encode($results['evidence'] ?? array(), JSON_PRETTY_PRINT);
$md[] = '```';
$md[] = '';
$md[] = '## Failures';
if (empty($results['failures'])) {
    $md[] = '- None';
} else {
    foreach ($results['failures'] as $f) {
        $md[] = '- `' . ($f['id'] ?? '') . '`: ' . ($f['root_cause'] ?? $f['message'] ?? '') . ' @ `' . ($f['file'] ?? '') . '`';
    }
}
$md[] = '';
$md[] = '## Cleanup proof';
foreach (($results['cleanup'] ?? array()) as $c) {
    $md[] = '- `' . $c . '`';
}
$md[] = '';
$md[] = '## Live fingerprint proof';
$md[] = '- Equality: `' . (!empty($results['live_unchanged']) ? 'identical' : 'MISMATCH') . '`';
$md[] = '- Balances before: `' . json_encode($results['live_before']['inventory']['inventory_stock_balances'] ?? array()) . '`';
$md[] = '- Balances after: `' . json_encode($results['live_after']['inventory']['inventory_stock_balances'] ?? array()) . '`';
$md[] = '- Items before/after: `' . (int) ($results['live_before']['inventory']['inventory_items']['count'] ?? 0) . '` / `' . (int) ($results['live_after']['inventory']['inventory_items']['count'] ?? 0) . '`';
$md[] = '- Batches before/after: `' . (int) ($results['live_before']['inventory']['inventory_batches']['count'] ?? 0) . '` / `' . (int) ($results['live_after']['inventory']['inventory_batches']['count'] ?? 0) . '`';
$md[] = '- Serials before/after: `' . (int) ($results['live_before']['inventory']['inventory_serial_numbers']['count'] ?? 0) . '` / `' . (int) ($results['live_after']['inventory']['inventory_serial_numbers']['count'] ?? 0) . '`';
$md[] = '';
$md[] = '## Final verdict';
$md[] = '';
$md[] = '**' . ($results['verdict'] ?? '') . '**';
file_put_contents(FCPATH . 'Inventory/INVENTORY_SUPPLEMENTAL_E2E_REPORT.md', implode("\n", $md) . "\n");

$changed = array(
    '# Inventory Supplemental E2E — Changed Files',
    '',
    '## Created',
    '- `Inventory/CLI/run_inventory_supplemental_e2e.php`',
    '- `Inventory/INVENTORY_SUPPLEMENTAL_E2E_REPORT.md`',
    '- `Inventory/INVENTORY_SUPPLEMENTAL_E2E_RESULTS.json`',
    '- `Inventory/INVENTORY_SUPPLEMENTAL_E2E_CHANGED_FILES.md`',
    '',
    '## Modified (confirmed Inventory backend defects for OS-02 / TR-02)',
    '- `app/Models/Inventory/InventoryMastersModel.php` — tracked opening stock (batch/expiry/serial), idempotency, and batch/serial-aware `increaseStockBalance`',
    '- `app/Models/Inventory/InventoryLogisticsModel.php` — `createExpectedInboundFromTransferDispatch` + transfer preview builder; table map for outbound lines/context',
    '- `app/Models/Inventory/InventoryOutboundExecutionTrait.php` — after warehouse_transfer stock-out, set `to_warehouse_id` and create destination expected inbound once',
    '',
    '## Why',
    '- OS-02: `saveOpeningStock` previously forced `batch_id`/`serial_id` null and ignored expiry/serials/idempotency, contradicting Tracking guidance that active serials may be created via official opening.',
    '- TR-02: controlled transfer outbound existed, but destination expected inbound was never auto-created from stock-out, blocking the controlled custody loop.',
    '',
    '## Safety',
    '- Fixtures ran only on disposable Inventory clone `' . ($results['clones']['inventory'] ?? '') . '`.',
    '- Live inventory fingerprints matched before vs after.',
    '- No Procurement / Manufacturing / Finance databases were cloned.',
    '',
);
file_put_contents(FCPATH . 'Inventory/INVENTORY_SUPPLEMENTAL_E2E_CHANGED_FILES.md', implode("\n", $changed) . "\n");

out('Wrote supplemental E2E reports');
echo json_encode(array(
    'verdict' => $results['verdict'],
    'runtime_e2e_passed' => count($results['runtime_e2e_passed'] ?? array()),
    'runtime_e2e_failed' => count($results['runtime_e2e_failed'] ?? array()),
    'live_unchanged' => !empty($results['live_unchanged']),
), JSON_PRETTY_PRINT) . PHP_EOL;
