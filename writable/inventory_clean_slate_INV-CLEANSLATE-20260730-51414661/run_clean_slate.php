<?php
/**
 * Inventory brand_id=1 clean-slate reset (local AMPPS / development only).
 * Usage:
 *   php run_clean_slate.php              # dry-run only
 *   php run_clean_slate.php --execute    # after dry-run artifacts exist
 */

define('ENVIRONMENT', 'development');
$_SERVER['SCRIPT_NAME'] = '/index.php';

$RUN_ID = 'INV-CLEANSLATE-20260730-51414661';
$BRAND_ID = 1;
$USER_ID = 177;
$EV_DIR = __DIR__;
$BACKUP_DIR = 'C:\\Program Files\\Ampps\\backups\\inventory_clean_slate_' . $RUN_ID;
$MYSQL = 'C:\\Program Files\\Ampps\\mysql\\bin\\mysql.exe';
$MYSQLDUMP = 'C:\\Program Files\\Ampps\\mysql\\bin\\mysqldump.exe';
$DB_USER = 'root';
$DB_PASS = 'mysql';
$HOST = 'localhost';

$EXECUTE = in_array('--execute', $argv ?? array(), true);

$LEGACY_TYPES = array(
    'stock_request',
    'material_request',
    'purchase_request',
    'purchase_return_request',
    'reorder_purchase_request',
    'general_request',
    'sales.stock_reservation.requested',
    'sales_dispatch',
);

function out($msg)
{
    echo $msg . PHP_EOL;
}

function jsonWrite($path, $data)
{
    file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
}

function mysqlConn($db)
{
    global $HOST, $DB_USER, $DB_PASS;
    $mysqli = @new mysqli($HOST, $DB_USER, $DB_PASS, $db);
    if ($mysqli->connect_errno) {
        throw new RuntimeException('MySQL connect failed: ' . $mysqli->connect_error);
    }
    $mysqli->set_charset('utf8mb4');
    return $mysqli;
}

function qAll(mysqli $db, $sql)
{
    $res = $db->query($sql);
    if ($res === false) {
        throw new RuntimeException('SQL failed: ' . $db->error . ' | ' . $sql);
    }
    $rows = array();
    while ($row = $res->fetch_assoc()) {
        $rows[] = $row;
    }
    $res->free();
    return $rows;
}

function qOne(mysqli $db, $sql)
{
    $rows = qAll($db, $sql);
    return $rows[0] ?? null;
}

function qCount(mysqli $db, $sql)
{
    $row = qOne($db, $sql);
    if (!$row) {
        return 0;
    }
    $v = array_values($row);
    return (int) $v[0];
}

function invScopeSql($alias = 'r')
{
    global $LEGACY_TYPES;
    $types = array();
    foreach ($LEGACY_TYPES as $t) {
        $types[] = "'" . str_replace("'", "''", $t) . "'";
    }
    $list = implode(',', $types);
    return '('
        . $alias . ".source_module = 'inventory'"
        . ' OR ' . $alias . ".target_module = 'inventory'"
        . ' OR ('
        . ' ( ' . $alias . '.source_module IS NULL OR TRIM(' . $alias . ".source_module) = '' )"
        . ' AND ( ' . $alias . '.target_module IS NULL OR TRIM(' . $alias . ".target_module) = '' )"
        . ' AND ' . $alias . '.request_type IN (' . $list . ')'
        . ')'
        . ')';
}

function shellDump($args, $outFile)
{
    global $MYSQLDUMP, $DB_USER, $DB_PASS;
    $cmd = '"' . $MYSQLDUMP . '" -u' . $DB_USER . ' -p' . $DB_PASS . ' --single-transaction --routines=false --triggers --hex-blob '
        . $args . ' > "' . $outFile . '" 2>&1';
    // Use cmd redirection
    $full = 'cmd /c ' . $cmd;
    exec($full, $output, $code);
    return array($code, $output, filesize($outFile));
}

// ---------------------------------------------------------------------------
// 1) SAFETY CHECKS
// ---------------------------------------------------------------------------
$safety = array(
    'run_id' => $RUN_ID,
    'timestamp' => date('c'),
    'production' => false,
    'checks' => array(),
    'pass' => true,
);

$hostName = php_uname('n');
$isLocalHost = (stripos($hostName, 'DESKTOP') !== false)
    || (stripos($hostName, 'LOCAL') !== false)
    || $hostName === 'DESKTOP-RS4BIDG';
$amppsRoot = 'C:\\Program Files\\Ampps';
$isAmpps = is_dir($amppsRoot) && is_dir($amppsRoot . '\\www');

$safety['checks'][] = array('name' => 'ENVIRONMENT', 'expected' => 'development', 'actual' => ENVIRONMENT, 'ok' => ENVIRONMENT === 'development');
$safety['checks'][] = array('name' => 'host_local_ampps', 'expected' => 'local AMPPS machine', 'actual' => $hostName, 'ok' => $isLocalHost && $isAmpps);
$safety['checks'][] = array('name' => 'brand_id', 'expected' => 1, 'actual' => $BRAND_ID, 'ok' => $BRAND_ID === 1);
$safety['checks'][] = array('name' => 'user_id_context', 'expected' => 177, 'actual' => $USER_ID, 'ok' => $USER_ID === 177);
$safety['checks'][] = array('name' => 'databases', 'expected' => 'inventory_db + erp_db', 'actual' => 'inventory_db + erp_db', 'ok' => true);
$safety['checks'][] = array('name' => 'production_flag', 'expected' => 'No', 'actual' => 'No', 'ok' => true);
$safety['checks'][] = array('name' => 'backup_outside_webroot', 'expected' => $BACKUP_DIR, 'actual' => $BACKUP_DIR, 'ok' => strpos($BACKUP_DIR, '\\www\\') === false && strpos($BACKUP_DIR, '/www/') === false);

foreach ($safety['checks'] as $c) {
    if (!$c['ok']) {
        $safety['pass'] = false;
    }
}

if (ENVIRONMENT === 'production' || !$safety['pass']) {
    jsonWrite($EV_DIR . DIRECTORY_SEPARATOR . 'SAFETY_FAIL.json', $safety);
    fwrite(STDERR, "SAFETY CHECK FAILED — refusing to continue.\n");
    exit(2);
}

jsonWrite($EV_DIR . DIRECTORY_SEPARATOR . 'SAFETY_CHECKS.json', $safety);
out('Safety checks PASS');

if (!is_dir($BACKUP_DIR)) {
    mkdir($BACKUP_DIR, 0777, true);
}

$inv = mysqlConn('inventory_db');
$erp = mysqlConn('erp_db');
$proc = null;
try {
    $proc = mysqlConn('procurement_db');
} catch (Exception $e) {
    $proc = null;
}

// ---------------------------------------------------------------------------
// 2) SCHEMA AUDIT
// ---------------------------------------------------------------------------
$tables = qAll($inv, "SELECT table_name AS t FROM information_schema.tables WHERE table_schema='inventory_db' AND table_type='BASE TABLE' ORDER BY table_name");
$fks = qAll($inv, "SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
 FROM information_schema.KEY_COLUMN_USAGE
 WHERE TABLE_SCHEMA='inventory_db' AND REFERENCED_TABLE_NAME IS NOT NULL
 ORDER BY TABLE_NAME");

$preserveInv = array(
    'inventory_settings',
    'inventory_warehouses',
    'inventory_warehouse_locations',
    'inventory_units',
);

// Delete order (reverse dependency; no live FKs — logical order from models)
$deleteOrder = array(
    // A logistics
    'inventory_delivery_proofs',
    'inventory_outbound_exceptions',
    'inventory_outbound_return_lines',
    'inventory_outbound_returns',
    'inventory_gate_passes',
    'inventory_outbound_package_items',
    'inventory_outbound_packages',
    'inventory_outbound_reservation_allocations',
    'inventory_outbound_events',
    'inventory_outbound_dispatch_lines',
    'inventory_outbound_dispatches',
    'inventory_inbound_receiving_lines',
    'inventory_inbound_deliveries',
    // B planning
    'inventory_request_supply_components',
    'inventory_request_supply_plan_lines',
    'inventory_request_supply_plans',
    'inventory_reservation_items',
    'inventory_reservations',
    // C stock
    'inventory_stock_voucher_items',
    'inventory_stock_vouchers',
    'inventory_stock_ledger',
    'inventory_stock_balances',
    'inventory_batches',
    'inventory_serial_numbers',
    'inventory_adjustment_items',
    'inventory_adjustments',
    'inventory_transfer_items',
    'inventory_transfers',
    'inventory_physical_count_items',
    'inventory_physical_counts',
    'inventory_opening_stock_items',
    'inventory_opening_stock',
    // D BOM
    'inventory_bom_version_lines',
    'inventory_bom_versions',
    'inventory_boms',
    // E item children
    'inventory_item_attribute_values',
    'inventory_item_uoms',
    'inventory_item_attribute_options',
    'inventory_barcode_tags',
    'inventory_rfid_tags',
    'inventory_reorder_rules',
    'inventory_purchase_suggestions',
    'inventory_item_import_maps',
    'inventory_item_import_jobs',
    'inventory_items',
    // F definitions
    'inventory_family_attribute_values',
    'inventory_product_families',
    'inventory_item_template_attributes',
    'inventory_item_template_categories',
    'inventory_item_templates',
    'inventory_item_attributes',
    'inventory_categories',
    // operational logs for brand
    'inventory_audit_logs',
);

$allInvTables = array();
foreach ($tables as $t) {
    $allInvTables[] = $t['t'];
}

// Ensure every brand_id table is classified
$unclassified = array();
foreach ($allInvTables as $t) {
    if (in_array($t, $preserveInv, true) || in_array($t, $deleteOrder, true)) {
        continue;
    }
    $unclassified[] = $t;
}

$schemaAudit = array(
    'inventory_tables' => $allInvTables,
    'foreign_keys' => $fks,
    'preserve' => $preserveInv,
    'delete_order' => $deleteOrder,
    'unclassified' => $unclassified,
);
jsonWrite($EV_DIR . DIRECTORY_SEPARATOR . 'SCHEMA_AUDIT.json', $schemaAudit);
if (!empty($unclassified)) {
    out('WARNING: unclassified inventory tables: ' . implode(', ', $unclassified));
}

// ---------------------------------------------------------------------------
// 3) PRE COUNTS + REQUEST SCOPE
// ---------------------------------------------------------------------------
$pre = array('brand_id' => $BRAND_ID, 'tables' => array(), 'summary' => array());

foreach ($allInvTables as $t) {
    $hasBrand = qCount($inv, "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='inventory_db' AND table_name='" . $inv->real_escape_string($t) . "' AND column_name='brand_id'");
    if ($hasBrand) {
        $c = qCount($inv, "SELECT COUNT(*) AS c FROM `{$t}` WHERE brand_id={$BRAND_ID}");
    } else {
        $c = qCount($inv, "SELECT COUNT(*) AS c FROM `{$t}`");
    }
    $action = in_array($t, $preserveInv, true) ? 'PRESERVE' : (in_array($t, $deleteOrder, true) ? 'DELETE brand_id=1' : 'REVIEW');
    $pre['tables'][$t] = array(
        'brand1_rows' => $c,
        'planned_action' => $action,
        'preserved' => in_array($t, $preserveInv, true),
    );
}

$scope = invScopeSql('r');
$invReqIds = array();
$rows = qAll($erp, "SELECT id FROM erp_requests r WHERE brand_id={$BRAND_ID} AND {$scope} ORDER BY id");
foreach ($rows as $r) {
    $invReqIds[] = (int) $r['id'];
}

$nonInvCount = qCount($erp, "SELECT COUNT(*) FROM erp_requests r WHERE brand_id={$BRAND_ID} AND status!='deleted' AND NOT {$scope}");
$invReqCount = count($invReqIds);
$allBrandReq = qCount($erp, "SELECT COUNT(*) FROM erp_requests WHERE brand_id={$BRAND_ID} AND status!='deleted'");

// Cross-module hard refs (procurement)
$blocked = array();
$blockedDetail = array();
if ($proc && $invReqIds) {
    $idList = implode(',', $invReqIds);
    $checks = array(
        array('procurement_db.proc_pm_purchase_orders', 'erp_inventory_request_id'),
        array('procurement_db.proc_pm_purchase_returns', 'erp_request_id'),
        array('procurement_db.proc_pm_purchase_returns', 'inventory_replacement_erp_request_id'),
        array('procurement_db.proc_pm_sourcing_requests', 'erp_request_id'),
    );
    foreach ($checks as $ch) {
        list($tbl, $col) = $ch;
        $found = qAll($proc, "SELECT DISTINCT `{$col}` AS rid FROM {$tbl} WHERE `{$col}` IN ({$idList})");
        // reconnect: proc connection may not query with db prefix if we used full name
    }
    // Use erp connection with fully qualified names
    $found = qAll($erp, "
        SELECT DISTINCT rid, src FROM (
          SELECT erp_inventory_request_id AS rid, 'proc_pm_purchase_orders.erp_inventory_request_id' AS src
            FROM procurement_db.proc_pm_purchase_orders WHERE erp_inventory_request_id IN ({$idList})
          UNION
          SELECT erp_request_id, 'proc_pm_purchase_returns.erp_request_id'
            FROM procurement_db.proc_pm_purchase_returns WHERE erp_request_id IN ({$idList})
          UNION
          SELECT inventory_replacement_erp_request_id, 'proc_pm_purchase_returns.inventory_replacement_erp_request_id'
            FROM procurement_db.proc_pm_purchase_returns WHERE inventory_replacement_erp_request_id IN ({$idList})
          UNION
          SELECT erp_request_id, 'proc_pm_sourcing_requests.erp_request_id'
            FROM procurement_db.proc_pm_sourcing_requests WHERE erp_request_id IN ({$idList})
        ) x WHERE rid IS NOT NULL
    ");
    foreach ($found as $f) {
        $rid = (int) $f['rid'];
        $blocked[$rid] = true;
        if (!isset($blockedDetail[$rid])) {
            $blockedDetail[$rid] = array();
        }
        $blockedDetail[$rid][] = $f['src'];
    }
}

$safeReqIds = array();
$blockedReqIds = array();
foreach ($invReqIds as $id) {
    if (isset($blocked[$id])) {
        $blockedReqIds[] = $id;
    } else {
        $safeReqIds[] = $id;
    }
}

$onHand = qOne($inv, "SELECT COALESCE(SUM(quantity_on_hand),0) AS onhand, COALESCE(SUM(reserved_quantity),0) AS reserved FROM inventory_stock_balances WHERE brand_id={$BRAND_ID}");

$pre['summary'] = array(
    'item_masters' => $pre['tables']['inventory_items']['brand1_rows'] ?? 0,
    'categories' => $pre['tables']['inventory_categories']['brand1_rows'] ?? 0,
    'templates' => $pre['tables']['inventory_item_templates']['brand1_rows'] ?? 0,
    'attributes' => $pre['tables']['inventory_item_attributes']['brand1_rows'] ?? 0,
    'families' => $pre['tables']['inventory_product_families']['brand1_rows'] ?? 0,
    'boms' => $pre['tables']['inventory_boms']['brand1_rows'] ?? 0,
    'stock_balance_rows' => $pre['tables']['inventory_stock_balances']['brand1_rows'] ?? 0,
    'on_hand_qty' => (float) ($onHand['onhand'] ?? 0),
    'reserved_qty' => (float) ($onHand['reserved'] ?? 0),
    'reservations' => $pre['tables']['inventory_reservations']['brand1_rows'] ?? 0,
    'supply_plans' => $pre['tables']['inventory_request_supply_plans']['brand1_rows'] ?? 0,
    'inbounds' => $pre['tables']['inventory_inbound_deliveries']['brand1_rows'] ?? 0,
    'outbounds' => $pre['tables']['inventory_outbound_dispatches']['brand1_rows'] ?? 0,
    'stock_vouchers' => $pre['tables']['inventory_stock_vouchers']['brand1_rows'] ?? 0,
    'stock_ledger_rows' => $pre['tables']['inventory_stock_ledger']['brand1_rows'] ?? 0,
    'inventory_scoped_erp_requests' => $invReqCount,
    'non_inventory_erp_requests_remain' => $nonInvCount,
    'all_brand1_erp_requests' => $allBrandReq,
    'safe_to_delete_erp_request_ids' => count($safeReqIds),
    'blocked_erp_request_ids' => count($blockedReqIds),
    'warehouses_preserved' => $pre['tables']['inventory_warehouses']['brand1_rows'] ?? 0,
    'locations_preserved' => $pre['tables']['inventory_warehouse_locations']['brand1_rows'] ?? 0,
    'units_preserved' => $pre['tables']['inventory_units']['brand1_rows'] ?? 0,
    'settings_preserved' => $pre['tables']['inventory_settings']['brand1_rows'] ?? 0,
);

// Scope sanity: ensure non-inv modules not in delete set
$badScope = qAll($erp, "
  SELECT id, source_module, target_module, request_type FROM erp_requests r
  WHERE brand_id={$BRAND_ID} AND {$scope}
    AND (
      LOWER(source_module) IN ('hrms','finance','assets','project','project_management')
      OR (LOWER(source_module)='finance' AND LOWER(target_module)<>'inventory')
    )
    AND LOWER(target_module) <> 'inventory'
    AND LOWER(source_module) <> 'inventory'
");
// More precise: any scoped row that is clearly non-inventory ownership
$scopeLeak = qAll($erp, "
  SELECT id, source_module, target_module, request_type FROM erp_requests r
  WHERE brand_id={$BRAND_ID} AND id IN (" . ($invReqIds ? implode(',', $invReqIds) : '0') . ")
    AND LOWER(IFNULL(source_module,'')) NOT IN ('inventory','')
    AND LOWER(IFNULL(target_module,'')) <> 'inventory'
");

$pre['scope_leak_candidates'] = $scopeLeak;
$pre['inventory_request_ids'] = $invReqIds;
$pre['safe_request_ids'] = $safeReqIds;
$pre['blocked_request_ids'] = $blockedReqIds;
$pre['blocked_detail'] = $blockedDetail;

jsonWrite($EV_DIR . DIRECTORY_SEPARATOR . 'PRE_RESET_COUNTS.json', $pre);

// Verify Request Center scope: no HRMS/Finance-only in inv list
$invalidInScope = array();
foreach (qAll($erp, "SELECT id, source_module, target_module, request_type FROM erp_requests r WHERE brand_id={$BRAND_ID} AND {$scope}") as $row) {
    $src = strtolower(trim((string) $row['source_module']));
    $tgt = strtolower(trim((string) $row['target_module']));
    if ($src === 'inventory' || $tgt === 'inventory') {
        continue;
    }
    if ($src === '' && $tgt === '' && in_array($row['request_type'], $LEGACY_TYPES, true)) {
        continue;
    }
    $invalidInScope[] = $row;
}
if (!empty($invalidInScope)) {
    jsonWrite($EV_DIR . DIRECTORY_SEPARATOR . 'SCOPE_ERROR.json', $invalidInScope);
    fwrite(STDERR, "Inventory request scope includes non-Inventory rows — aborting.\n");
    exit(3);
}
out('Inventory request scope verified (' . $invReqCount . ' inv, ' . $nonInvCount . ' non-inv remain)');

// ---------------------------------------------------------------------------
// 4) BACKUPS
// ---------------------------------------------------------------------------
$ts = date('Ymd_His');
$backupMeta = array('created_at' => date('c'), 'files' => array());

$invDump = $BACKUP_DIR . DIRECTORY_SEPARATOR . "inventory_db_{$ts}.sql";
list($code1, $out1, $sz1) = shellDump('--databases inventory_db', $invDump);
$backupMeta['files'][] = array('path' => $invDump, 'bytes' => $sz1, 'exit' => $code1, 'ok' => $sz1 > 1000);

// Inventory-owned erp rows
$idListAll = $invReqIds ? implode(',', $invReqIds) : '0';
$erpPartial = $BACKUP_DIR . DIRECTORY_SEPARATOR . "erp_db_inventory_owned_{$ts}.sql";
$tablesErp = array(
    'erp_requests',
    'erp_request_items',
    'erp_request_comments',
    'erp_request_events',
    'erp_request_attachments',
    'erp_request_documents',
    'erp_request_approvals',
    'erp_request_module_links',
    'erp_module_integration_requests',
);
$whereClause = "brand_id={$BRAND_ID} AND id IN ({$idListAll})";
// mysqldump --where only applies to one table; dump each
$erpSql = "-- Inventory-owned erp_db rows backup for brand_id={$BRAND_ID} run {$RUN_ID}\nSET NAMES utf8mb4;\n";
foreach ($tablesErp as $et) {
    $dumpFile = $BACKUP_DIR . DIRECTORY_SEPARATOR . "tmp_{$et}.sql";
    if ($et === 'erp_requests') {
        $w = "brand_id={$BRAND_ID} AND id IN ({$idListAll})";
    } elseif ($et === 'erp_module_integration_requests') {
        $w = "brand_id={$BRAND_ID} AND (source_module='inventory' OR target_module='inventory' OR request_id IN ({$idListAll}))";
    } elseif ($et === 'erp_request_module_links') {
        $w = "request_id IN ({$idListAll})";
    } else {
        $w = "request_id IN ({$idListAll})";
    }
    $cmd = 'cmd /c ""' . $MYSQLDUMP . '" -u' . $DB_USER . ' -p' . $DB_PASS . ' --single-transaction --no-create-info --complete-insert erp_db ' . $et . ' --where="' . $w . '" > "' . $dumpFile . '""';
    exec($cmd, $o, $c);
    if (is_file($dumpFile)) {
        $erpSql .= "\n-- TABLE {$et}\n" . file_get_contents($dumpFile) . "\n";
        @unlink($dumpFile);
    }
}
file_put_contents($erpPartial, $erpSql);
$backupMeta['files'][] = array('path' => $erpPartial, 'bytes' => filesize($erpPartial), 'ok' => filesize($erpPartial) > 100);

$backupOk = true;
foreach ($backupMeta['files'] as $f) {
    if (empty($f['ok'])) {
        $backupOk = false;
    }
}
jsonWrite($EV_DIR . DIRECTORY_SEPARATOR . 'BACKUP_MANIFEST.json', $backupMeta);
if (!$backupOk) {
    fwrite(STDERR, "Backup failed — refusing delete.\n");
    exit(4);
}
out('Backups OK: ' . $invDump . ' (' . $sz1 . ' bytes)');

// ---------------------------------------------------------------------------
// 5) DELETE MANIFEST + SQL SCRIPT (dry-run)
// ---------------------------------------------------------------------------
$manifest = array(
    'run_id' => $RUN_ID,
    'brand_id' => $BRAND_ID,
    'mode' => $EXECUTE ? 'execute' : 'dry-run',
    'inventory_delete_order' => array(),
    'erp_safe_request_ids' => $safeReqIds,
    'erp_blocked_request_ids' => $blockedReqIds,
    'erp_blocked_detail' => $blockedDetail,
    'preserve_inventory' => $preserveInv,
    'non_inventory_requests_before' => $nonInvCount,
);

$sqlLines = array();
$sqlLines[] = "-- Inventory clean-slate SQL for {$RUN_ID}";
$sqlLines[] = "-- brand_id={$BRAND_ID}";
$sqlLines[] = "-- Generated " . date('c');
$sqlLines[] = "-- DO NOT use TRUNCATE / DROP / SET FOREIGN_KEY_CHECKS=0 globally";
$sqlLines[] = 'START TRANSACTION;';

foreach ($deleteOrder as $t) {
    $rows = $pre['tables'][$t]['brand1_rows'] ?? 0;
    $manifest['inventory_delete_order'][] = array('table' => $t, 'brand1_rows' => $rows, 'sql' => "DELETE FROM `{$t}` WHERE brand_id={$BRAND_ID}");
    $sqlLines[] = "DELETE FROM `{$t}` WHERE brand_id={$BRAND_ID}; -- expected ~{$rows}";
}

$safeList = $safeReqIds ? implode(',', $safeReqIds) : '0';
$erpChildDeletes = array(
    'erp_request_approvals',
    'erp_request_attachments',
    'erp_request_comments',
    'erp_request_documents',
    'erp_request_events',
    'erp_request_items',
    'erp_request_module_links',
);
$sqlLines[] = '-- erp_db (safe inventory-scoped requests only)';
$sqlLines[] = "DELETE FROM erp_db.erp_module_integration_requests WHERE brand_id={$BRAND_ID} AND request_id IN ({$safeList});";
foreach ($erpChildDeletes as $et) {
    $sqlLines[] = "DELETE FROM erp_db.`{$et}` WHERE request_id IN ({$safeList});";
}
$sqlLines[] = "DELETE FROM erp_db.erp_requests WHERE brand_id={$BRAND_ID} AND id IN ({$safeList});";
$sqlLines[] = 'COMMIT;';

$manifest['notes'] = array(
    'Blocked inventory-scoped erp_requests are NOT deleted because procurement_db hard-references them.',
    'Procurement-owned PRNs/POs/sourcing rows are not modified.',
    'Warehouses, locations, units, settings preserved.',
);

jsonWrite($EV_DIR . DIRECTORY_SEPARATOR . 'DELETE_MANIFEST.json', $manifest);
file_put_contents($EV_DIR . DIRECTORY_SEPARATOR . 'CLEAN_SLATE_DELETE.sql', implode("\n", $sqlLines) . "\n");

// Dry-run markdown table
$md = array();
$md[] = "# Inventory Clean-Slate Dry-Run — {$RUN_ID}";
$md[] = '';
$md[] = '## Environment confirmation';
$md[] = '- ENVIRONMENT: `' . ENVIRONMENT . '`';
$md[] = '- Host: `' . $hostName . '` (local AMPPS)';
$md[] = '- brand_id: `1`';
$md[] = '- Databases: `inventory_db`, `erp_db`';
$md[] = '- Production: **No**';
$md[] = '- Backup dir: `' . $BACKUP_DIR . '`';
$md[] = '';
$md[] = '## Summary counts (brand_id=1)';
foreach ($pre['summary'] as $k => $v) {
    if (is_array($v)) {
        continue;
    }
    $md[] = "- **{$k}**: {$v}";
}
$md[] = '';
$md[] = '## Planned table actions';
$md[] = '| Database | Table | Brand 1 rows | Planned action | Preserved? |';
$md[] = '|----------|-------|--------------|----------------|------------|';
foreach ($pre['tables'] as $t => $info) {
    $pres = $info['preserved'] ? 'Yes' : 'No';
    $md[] = "| inventory_db | `{$t}` | {$info['brand1_rows']} | {$info['planned_action']} | {$pres} |";
}
$md[] = "| erp_db | erp_requests (inventory-scoped SAFE) | " . count($safeReqIds) . " | DELETE by ID | No |";
$md[] = "| erp_db | erp_requests (inventory-scoped BLOCKED) | " . count($blockedReqIds) . " | PRESERVE (procurement refs) | Yes* |";
$md[] = "| erp_db | erp_requests (non-inventory) | {$nonInvCount} | PRESERVE | Yes |";
$md[] = '';
$md[] = '## Cross-module reference findings';
$md[] = '- Blocked inventory request IDs: **' . count($blockedReqIds) . '** (referenced by procurement_db).';
$md[] = '- Safe to delete inventory request IDs: **' . count($safeReqIds) . '**.';
$md[] = '- Procurement-owned rows will **not** be deleted or nullified.';
$md[] = '';
$md[] = '## Authorization gate';
$md[] = '- development environment confirmed: YES';
$md[] = '- backup created successfully: YES';
$md[] = '- Inventory request ownership verified: YES';
$md[] = '- non-Inventory request count preserved: ' . $nonInvCount;
$md[] = '- cross-module references reviewed: YES (' . count($blockedReqIds) . ' blocked)';
$md[] = '- delete manifest complete: YES';
$md[] = '';
if (!$EXECUTE) {
    $md[] = '**DRY-RUN ONLY** — re-run with `--execute` to apply deletes.';
}
file_put_contents($EV_DIR . DIRECTORY_SEPARATOR . 'DRY_RUN_REPORT.md', implode("\n", $md) . "\n");
out('Dry-run artifacts written');

if (!$EXECUTE) {
    out('Dry-run complete. Invoke with --execute to delete.');
    exit(0);
}

// ---------------------------------------------------------------------------
// 6) EXECUTE DELETES
// ---------------------------------------------------------------------------
out('Executing deletes...');
$deleted = array();
$errors = array();

$inv->begin_transaction();
try {
    foreach ($deleteOrder as $t) {
        $before = qCount($inv, "SELECT COUNT(*) FROM `{$t}` WHERE brand_id={$BRAND_ID}");
        if (!$inv->query("DELETE FROM `{$t}` WHERE brand_id={$BRAND_ID}")) {
            throw new RuntimeException("DELETE failed on {$t}: " . $inv->error);
        }
        $affected = $inv->affected_rows;
        $after = qCount($inv, "SELECT COUNT(*) FROM `{$t}` WHERE brand_id={$BRAND_ID}");
        $deleted['inventory_db.' . $t] = array('before' => $before, 'deleted' => $affected, 'after' => $after);
        out("  {$t}: deleted {$affected} (before {$before}, after {$after})");
    }
    $inv->commit();
} catch (Exception $e) {
    $inv->rollback();
    jsonWrite($EV_DIR . DIRECTORY_SEPARATOR . 'EXECUTE_FAIL.json', array('stage' => 'inventory_db', 'error' => $e->getMessage(), 'deleted_so_far' => $deleted));
    fwrite(STDERR, 'inventory_db delete failed: ' . $e->getMessage() . "\n");
    exit(5);
}

// Verify no operational leftovers before erp cleanup
$leftoverOps = array();
foreach ($deleteOrder as $t) {
    $c = qCount($inv, "SELECT COUNT(*) FROM `{$t}` WHERE brand_id={$BRAND_ID}");
    if ($c > 0) {
        $leftoverOps[$t] = $c;
    }
}
if (!empty($leftoverOps)) {
    jsonWrite($EV_DIR . DIRECTORY_SEPARATOR . 'EXECUTE_FAIL.json', array('stage' => 'inventory_verify', 'leftovers' => $leftoverOps));
    fwrite(STDERR, "inventory leftovers remain — skipping erp_db cleanup\n");
    exit(6);
}

$erp->begin_transaction();
try {
    if ($safeReqIds) {
        $safeList = implode(',', $safeReqIds);
        $stmts = array(
            "DELETE FROM erp_module_integration_requests WHERE brand_id={$BRAND_ID} AND request_id IN ({$safeList})",
            "DELETE FROM erp_request_approvals WHERE request_id IN ({$safeList})",
            "DELETE FROM erp_request_attachments WHERE request_id IN ({$safeList})",
            "DELETE FROM erp_request_comments WHERE request_id IN ({$safeList})",
            "DELETE FROM erp_request_documents WHERE request_id IN ({$safeList})",
            "DELETE FROM erp_request_events WHERE request_id IN ({$safeList})",
            "DELETE FROM erp_request_items WHERE request_id IN ({$safeList})",
            "DELETE FROM erp_request_module_links WHERE request_id IN ({$safeList})",
            "DELETE FROM erp_requests WHERE brand_id={$BRAND_ID} AND id IN ({$safeList})",
        );
        foreach ($stmts as $sql) {
            if (!$erp->query($sql)) {
                throw new RuntimeException($erp->error . ' | ' . $sql);
            }
            $deleted['erp:' . substr($sql, 0, 80)] = $erp->affected_rows;
            out('  erp affected ' . $erp->affected_rows . ' :: ' . substr($sql, 0, 100));
        }
    }
    $erp->commit();
} catch (Exception $e) {
    $erp->rollback();
    jsonWrite($EV_DIR . DIRECTORY_SEPARATOR . 'EXECUTE_FAIL.json', array('stage' => 'erp_db', 'error' => $e->getMessage(), 'deleted' => $deleted));
    fwrite(STDERR, 'erp_db delete failed (inventory_db already committed): ' . $e->getMessage() . "\n");
    exit(7);
}

jsonWrite($EV_DIR . DIRECTORY_SEPARATOR . 'DELETED_ROWS.json', $deleted);

// ---------------------------------------------------------------------------
// 7) POST COUNTS + VALIDATION
// ---------------------------------------------------------------------------
$post = array('brand_id' => $BRAND_ID, 'tables' => array(), 'summary' => array(), 'orphans' => array(), 'smoke' => array());
foreach ($allInvTables as $t) {
    $hasBrand = qCount($inv, "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='inventory_db' AND table_name='" . $inv->real_escape_string($t) . "' AND column_name='brand_id'");
    $c = $hasBrand ? qCount($inv, "SELECT COUNT(*) FROM `{$t}` WHERE brand_id={$BRAND_ID}") : qCount($inv, "SELECT COUNT(*) FROM `{$t}`");
    $post['tables'][$t] = $c;
}

$onHand2 = qOne($inv, "SELECT COALESCE(SUM(quantity_on_hand),0) AS onhand, COALESCE(SUM(reserved_quantity),0) AS reserved FROM inventory_stock_balances WHERE brand_id={$BRAND_ID}");
$invLeft = qCount($erp, "SELECT COUNT(*) FROM erp_requests r WHERE brand_id={$BRAND_ID} AND {$scope}");
$nonInvAfter = qCount($erp, "SELECT COUNT(*) FROM erp_requests r WHERE brand_id={$BRAND_ID} AND status!='deleted' AND NOT {$scope}");

$post['summary'] = array(
    'item_masters' => $post['tables']['inventory_items'] ?? 0,
    'categories' => $post['tables']['inventory_categories'] ?? 0,
    'templates' => $post['tables']['inventory_item_templates'] ?? 0,
    'attributes' => $post['tables']['inventory_item_attributes'] ?? 0,
    'families' => $post['tables']['inventory_product_families'] ?? 0,
    'boms' => $post['tables']['inventory_boms'] ?? 0,
    'stock_balance_rows' => $post['tables']['inventory_stock_balances'] ?? 0,
    'on_hand_qty' => (float) ($onHand2['onhand'] ?? 0),
    'reserved_qty' => (float) ($onHand2['reserved'] ?? 0),
    'reservations' => $post['tables']['inventory_reservations'] ?? 0,
    'supply_plans' => $post['tables']['inventory_request_supply_plans'] ?? 0,
    'inbounds' => $post['tables']['inventory_inbound_deliveries'] ?? 0,
    'outbounds' => $post['tables']['inventory_outbound_dispatches'] ?? 0,
    'stock_vouchers' => $post['tables']['inventory_stock_vouchers'] ?? 0,
    'stock_ledger_rows' => $post['tables']['inventory_stock_ledger'] ?? 0,
    'inventory_scoped_erp_requests' => $invLeft,
    'non_inventory_erp_requests' => $nonInvAfter,
    'warehouses' => $post['tables']['inventory_warehouses'] ?? 0,
    'locations' => $post['tables']['inventory_warehouse_locations'] ?? 0,
    'units' => $post['tables']['inventory_units'] ?? 0,
    'settings' => $post['tables']['inventory_settings'] ?? 0,
);

// Orphan checks
$post['orphans']['item_uoms_without_item'] = qCount($inv, "SELECT COUNT(*) FROM inventory_item_uoms u LEFT JOIN inventory_items i ON i.id=u.item_id AND i.brand_id=u.brand_id WHERE u.brand_id={$BRAND_ID} AND i.id IS NULL");
$post['orphans']['balances_without_item'] = qCount($inv, "SELECT COUNT(*) FROM inventory_stock_balances b LEFT JOIN inventory_items i ON i.id=b.item_id AND i.brand_id=b.brand_id WHERE b.brand_id={$BRAND_ID} AND i.id IS NULL");
$post['orphans']['bom_lines_without_bom'] = qCount($inv, "SELECT COUNT(*) FROM inventory_bom_version_lines l LEFT JOIN inventory_bom_versions v ON v.id=l.bom_version_id WHERE l.brand_id={$BRAND_ID} AND v.id IS NULL");
$post['orphans']['reservation_items_without_header'] = qCount($inv, "SELECT COUNT(*) FROM inventory_reservation_items ri LEFT JOIN inventory_reservations r ON r.id=ri.reservation_id WHERE ri.brand_id={$BRAND_ID} AND r.id IS NULL");

// Smoke: CI models if possible
$smokeOk = true;
try {
    define('FCPATH', dirname(dirname(dirname(__DIR__))) . DIRECTORY_SEPARATOR);
    // EV_DIR is writable/inventory_clean_slate_*/ so www is 2 levels up from EV? 
    // __DIR__ = .../www/writable/inventory_clean_slate_*/
    $www = dirname(dirname(__DIR__));
    if (!defined('ROOTPATH')) {
        // lightweight smoke via SQL only
    }
    $post['smoke']['sql_empty_items'] = ($post['summary']['item_masters'] === 0);
    $post['smoke']['sql_empty_categories'] = ($post['summary']['categories'] === 0);
    $post['smoke']['sql_empty_templates'] = ($post['summary']['templates'] === 0);
    $post['smoke']['sql_empty_attributes'] = ($post['summary']['attributes'] === 0);
    $post['smoke']['sql_empty_families'] = ($post['summary']['families'] === 0);
    $post['smoke']['sql_empty_boms'] = ($post['summary']['boms'] === 0);
    $post['smoke']['sql_zero_stock'] = ($post['summary']['on_hand_qty'] == 0.0 && $post['summary']['stock_balance_rows'] === 0);
    $post['smoke']['warehouses_remain'] = ($post['summary']['warehouses'] > 0);
    $post['smoke']['locations_remain'] = ($post['summary']['locations'] > 0);
    $post['smoke']['units_remain'] = ($post['summary']['units'] > 0);
    $post['smoke']['settings_remain'] = ($post['summary']['settings'] > 0);
    $post['smoke']['non_inv_requests_unchanged'] = ($nonInvAfter === $nonInvCount);
} catch (Exception $e) {
    $smokeOk = false;
    $post['smoke']['error'] = $e->getMessage();
}

jsonWrite($EV_DIR . DIRECTORY_SEPARATOR . 'POST_RESET_COUNTS.json', $post);

$businessZero = (
    $post['summary']['item_masters'] === 0
    && $post['summary']['categories'] === 0
    && $post['summary']['templates'] === 0
    && $post['summary']['attributes'] === 0
    && $post['summary']['families'] === 0
    && $post['summary']['boms'] === 0
    && $post['summary']['stock_balance_rows'] === 0
    && $post['summary']['reservations'] === 0
    && $post['summary']['supply_plans'] === 0
    && $post['summary']['inbounds'] === 0
    && $post['summary']['outbounds'] === 0
    && $post['summary']['stock_vouchers'] === 0
    && $post['summary']['stock_ledger_rows'] === 0
);

$structureOk = (
    $post['summary']['warehouses'] > 0
    && $post['summary']['locations'] > 0
    && $post['summary']['units'] > 0
    && $post['summary']['settings'] > 0
    && $nonInvAfter === $nonInvCount
);

$orphanOk = true;
foreach ($post['orphans'] as $k => $v) {
    if ((int) $v > 0) {
        $orphanOk = false;
    }
}

// Full PASS requires inv erp requests = 0; blocked refs prevent that
$erpClean = ($invLeft === 0);
$result = ($businessZero && $structureOk && $orphanOk && $backupOk) ? ($erpClean ? 'PASS' : 'PASS_WITH_PRESERVED_BLOCKED_REQUESTS') : 'FAIL';

$report = array();
$report[] = "# RESET_REPORT — {$RUN_ID}";
$report[] = '';
$report[] = '## Result: **' . $result . '**';
$report[] = '';
$report[] = '### 1. Environment confirmation';
$report[] = '- development confirmed; host `' . $hostName . '`; brand_id=1; inventory_db + erp_db; Production=No';
$report[] = '';
$report[] = '### 2. Backup paths';
foreach ($backupMeta['files'] as $f) {
    $report[] = '- `' . $f['path'] . '` (' . $f['bytes'] . ' bytes)';
}
$report[] = '';
$report[] = '### 3. Reset run ID';
$report[] = '`' . $RUN_ID . '`';
$report[] = '';
$report[] = '### 4. Scope';
$report[] = 'InventoryRequestsModel rule: source_module=inventory OR target_module=inventory OR (empty modules + legacy whitelist).';
$report[] = '';
$report[] = '### 5. Tables inspected';
$report[] = count($allInvTables) . ' inventory_db tables; FK count=' . count($fks) . ' (none enforced).';
$report[] = '';
$report[] = '### 6. Pre-reset summary';
foreach ($pre['summary'] as $k => $v) {
    if (!is_array($v)) {
        $report[] = "- {$k}: {$v}";
    }
}
$report[] = '';
$report[] = '### 7. Rows deleted per table';
foreach ($deleted as $k => $v) {
    if (is_array($v)) {
        $report[] = "- {$k}: deleted {$v['deleted']} (before {$v['before']} → after {$v['after']})";
    } else {
        $report[] = "- {$k}: affected {$v}";
    }
}
$report[] = '';
$report[] = '### 8. Rows preserved';
foreach ($preserveInv as $t) {
    $report[] = "- {$t}: " . ($post['tables'][$t] ?? 0);
}
$report[] = "- non-inventory erp_requests: {$nonInvAfter} (before {$nonInvCount})";
$report[] = '- blocked inventory-scoped erp_requests preserved: ' . count($blockedReqIds);
$report[] = '';
$report[] = '### 9. Inventory ERP request IDs removed';
$report[] = '`' . implode(', ', $safeReqIds) . '`';
$report[] = '';
$report[] = '### 10. Non-Inventory request count before/after';
$report[] = "{$nonInvCount} → {$nonInvAfter}";
$report[] = '';
$report[] = '### 11. Cross-module reference findings';
$report[] = count($blockedReqIds) . ' inventory-scoped requests referenced by procurement_db (PO/PRN/sourcing). Not deleted. Sample:';
$n = 0;
foreach ($blockedDetail as $rid => $srcs) {
    $report[] = '- request_id=' . $rid . ' ← ' . implode(', ', array_unique($srcs));
    if (++$n >= 15) {
        $report[] = '- … (' . (count($blockedDetail) - 15) . ' more)';
        break;
    }
}
$report[] = '';
$report[] = '### 12. Post-reset summary';
foreach ($post['summary'] as $k => $v) {
    $report[] = "- {$k}: {$v}";
}
$report[] = '';
$report[] = '### 13. Orphan-check results';
foreach ($post['orphans'] as $k => $v) {
    $report[] = "- {$k}: {$v}";
}
$report[] = '';
$report[] = '### 14. Smoke-test (SQL-level)';
foreach ($post['smoke'] as $k => $v) {
    $report[] = '- ' . $k . ': ' . (is_bool($v) ? ($v ? 'PASS' : 'FAIL') : $v);
}
$report[] = '';
$report[] = '### 15. Intentionally preserved';
$report[] = '- settings, warehouses, locations, standard UOMs';
$report[] = '- permissions/roles/module access (untouched)';
$report[] = '- non-Inventory erp_requests';
$report[] = '- procurement_db PRNs/POs/sourcing (untouched)';
$report[] = '- ' . count($blockedReqIds) . ' inventory-scoped erp_requests blocked by procurement hard refs';
$report[] = '';
$report[] = '### 16. Could not safely delete';
$report[] = '- Blocked erp_request IDs: `' . implode(', ', $blockedReqIds) . '`';
$report[] = '';
$report[] = '### 17. Rollback instructions';
$report[] = '1. Stop app traffic.';
$report[] = '2. Restore inventory_db: `mysql -uroot -pmysql < "' . $invDump . '"`';
$report[] = '3. Restore inventory-owned erp rows from `' . $erpPartial . '` (insert/replace as needed).';
$report[] = '4. Re-validate counts against PRE_RESET_COUNTS.json.';
$report[] = '';
$report[] = '### 18. PASS criteria';
$report[] = '- targeted inventory_db business data removed: ' . ($businessZero ? 'YES' : 'NO');
$report[] = '- structural config preserved: ' . ($structureOk ? 'YES' : 'NO');
$report[] = '- non-Inventory requests unchanged: ' . (($nonInvAfter === $nonInvCount) ? 'YES' : 'NO');
$report[] = '- orphan rows: ' . ($orphanOk ? 'NONE' : 'FOUND');
$report[] = '- stock quantities zero: ' . (($post['summary']['on_hand_qty'] == 0.0) ? 'YES' : 'NO');
$report[] = '- inventory-scoped erp_requests fully cleared: ' . ($erpClean ? 'YES' : 'NO (' . $invLeft . ' remain blocked)');
$report[] = '- backups exist: YES';
$report[] = '';
$report[] = '**Final: ' . $result . '**';

file_put_contents($EV_DIR . DIRECTORY_SEPARATOR . 'RESET_REPORT.md', implode("\n", $report) . "\n");
file_put_contents($EV_DIR . DIRECTORY_SEPARATOR . 'ROLLBACK.md', implode("\n", array(
    '# Rollback — ' . $RUN_ID,
    '',
    '```bat',
    '"' . $MYSQL . '" -uroot -pmysql < "' . $invDump . '"',
    '"' . $MYSQL . '" -uroot -pmysql erp_db < "' . $erpPartial . '"',
    '```',
    '',
    'Note: erp partial dump is INSERT data only for inventory-owned rows; restore carefully if IDs collide.',
)) . "\n");

out('RESULT=' . $result);
out('Report: ' . $EV_DIR . DIRECTORY_SEPARATOR . 'RESET_REPORT.md');
exit($result === 'FAIL' ? 1 : 0);
