<?php
/**
 * Inventory core workflow — targeted backend validation runner.
 * Static + schema + code-path presence checks. Does NOT create demo transactional data.
 *
 * Usage: php Inventory/CLI/run_core_workflow_validation.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$results = array(
    'passed' => 0,
    'failed' => 0,
    'skipped' => 0,
    'cases' => array(),
);

function record(array &$results, string $id, string $title, bool $ok, string $detail = '', bool $skip = false): void
{
    if ($skip) {
        $results['skipped']++;
        $status = 'SKIP';
    } elseif ($ok) {
        $results['passed']++;
        $status = 'PASS';
    } else {
        $results['failed']++;
        $status = 'FAIL';
    }
    $results['cases'][] = array('id' => $id, 'title' => $title, 'status' => $status, 'detail' => $detail);
    echo sprintf("[%s] %s %s%s\n", $status, $id, $title, $detail !== '' ? ' — ' . $detail : '');
}

$phpBin = PHP_BINARY;
$files = array(
    $root . '/app/Models/Inventory/InventoryOutboundOperationsModel.php',
    $root . '/app/Models/Inventory/InventoryOutboundExecutionTrait.php',
    $root . '/app/Models/Inventory/InventoryOutboundPlanningModel.php',
    $root . '/app/Models/Inventory/InventoryLogisticsModel.php',
    $root . '/app/Models/Inventory/InventoryTrackingModel.php',
    $root . '/app/Models/Inventory/InventoryInboundReceivingModel.php',
    $root . '/app/Models/Inventory/InventoryStockControlModel.php',
    $root . '/API/V1/Inventory/InventoryLogisticsApiController.php',
    $root . '/app/Config/Inventory_Routes.php',
);

foreach ($files as $i => $file) {
    $id = 'PHP-LINT-' . ($i + 1);
    if (!is_file($file)) {
        record($results, $id, basename($file) . ' exists', false, 'missing file');
        continue;
    }
    $out = array();
    $code = 0;
    exec(escapeshellarg($phpBin) . ' -l ' . escapeshellarg($file) . ' 2>&1', $out, $code);
    record($results, $id, 'PHP lint ' . basename($file), $code === 0, implode(' ', $out));
}

// PHP 8-only syntax scan on changed Inventory models
$php8Patterns = array(
    '/\bmatch\s*\(/' => 'match expression',
    '/\?->/' => 'nullsafe operator',
    '/#\[[^\]]+\]/' => 'attributes',
    '/\bstr_contains\s*\(/' => 'str_contains',
    '/\bstr_starts_with\s*\(/' => 'str_starts_with',
    '/\bstr_ends_with\s*\(/' => 'str_ends_with',
);
$scanTargets = glob($root . '/app/Models/Inventory/*.php') ?: array();
$php8Hits = array();
foreach ($scanTargets as $file) {
    $src = file_get_contents($file);
    foreach ($php8Patterns as $re => $label) {
        if (preg_match($re, $src)) {
            $php8Hits[] = basename($file) . ':' . $label;
        }
    }
}
record($results, 'PHP74-SCAN', 'No PHP 8-only syntax in Inventory models', empty($php8Hits), empty($php8Hits) ? '' : implode('; ', $php8Hits));

// Source presence checks (scenarios mapped to code guarantees)
$srcChecks = array(
    array('INB-01', 'Serial pending putaway state', 'InventoryInboundReceivingModel.php', 'receiving_pending_putaway'),
    array('INB-02', 'Serial pending quarantine state', 'InventoryInboundReceivingModel.php', 'receiving_pending_quarantine'),
    array('INB-03', 'Mixed serial disposition validation', 'InventoryInboundReceivingModel.php', 'Serial dispositions must match'),
    array('INB-04', 'Exception posting durable status', 'InventoryLogisticsModel.php', 'exception_posting_status'),
    array('INB-05', 'Manual serial create blocked for in_stock', 'InventoryTrackingModel.php', 'Active serials must be created through inbound receiving'),
    array('OUT-01', 'Execution allocations table registration', 'InventoryOutboundOperationsModel.php', 'outbound_execution_allocations'),
    array('OUT-02', 'Atomic release creates execution allocations', 'InventoryOutboundPlanningModel.php', 'createExecutionAllocationsForRelease'),
    array('OUT-03', 'FEFO eligible stock fetch', 'InventoryOutboundPlanningModel.php', 'fetchEligibleStockBalancesForReservation'),
    array('OUT-04', 'Execution pick/pack progress', 'InventoryOutboundExecutionTrait.php', 'updateExecutionProgress'),
    array('OUT-05', 'Deterministic stock-out key', 'InventoryOutboundExecutionTrait.php', 'outbound-stockout:'),
    array('OUT-06', 'Serial issued on stock-out', 'InventoryOutboundExecutionTrait.php', "'issued'"),
    array('OUT-07', 'Transport assignment method', 'InventoryOutboundExecutionTrait.php', 'function assignTransport'),
    array('OUT-08', 'Transport route', 'Inventory_Routes.php', 'outbound-dispatch/transport'),
    array('OUT-09', 'Gate-out FOR UPDATE lock', 'InventoryOutboundOperationsModel.php', 'LIMIT 1 FOR UPDATE'),
    array('OUT-10', 'POD idempotent already_exists', 'InventoryOutboundOperationsModel.php', "'already_exists' => !empty(\$existingProof)"),
    array('RET-01', 'Return allocations table registration', 'InventoryOutboundOperationsModel.php', 'outbound_return_allocations'),
    array('RET-02', 'Return posting keys', 'InventoryOutboundOperationsModel.php', 'out-return:'),
    array('UI-01', 'Dispatch transport drawer wiring', 'outbound-dispatch-detail.php', 'data-transport-url'),
    array('UI-02', 'Execution allocation pick form', 'outbound-dispatch-detail.php', 'execAllocForm'),
    array('UI-03', 'Inbound per-serial disposition UI', 'inbound-delivery-detail.php', 'parseSerialDispositionLines'),
);

foreach ($srcChecks as $check) {
    list($id, $title, $file, $needle) = $check;
    $path = null;
    $candidates = array(
        $root . '/app/Models/Inventory/' . $file,
        $root . '/app/Config/' . $file,
        $root . '/app/Views/Inventory/Pages/Logistics/' . $file,
    );
    foreach ($candidates as $c) {
        if (is_file($c)) {
            $path = $c;
            break;
        }
    }
    if ($path === null) {
        record($results, $id, $title, false, 'file not found: ' . $file);
        continue;
    }
    $hay = file_get_contents($path);
    record($results, $id, $title, strpos($hay, $needle) !== false, $file);
}

// Schema checks against inventory_db if credentials available
$dbHost = getenv('INVENTORY_DB_HOST') ?: '127.0.0.1';
$dbUser = getenv('INVENTORY_DB_USER') ?: 'root';
$dbPass = getenv('INVENTORY_DB_PASS');
if ($dbPass === false) {
    $dbPass = 'mysql';
}
$dbName = getenv('INVENTORY_DB_NAME') ?: 'inventory_db';

$mysqli = @new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($mysqli->connect_errno) {
    record($results, 'DB-00', 'Connect inventory_db for schema checks', false, $mysqli->connect_error, true);
} else {
    $mysqli->set_charset('utf8mb4');
    $tables = array(
        'inventory_outbound_execution_allocations',
        'inventory_outbound_return_allocations',
    );
    foreach ($tables as $ti => $table) {
        $res = $mysqli->query("SHOW TABLES LIKE '" . $mysqli->real_escape_string($table) . "'");
        $ok = $res && $res->num_rows > 0;
        record($results, 'DB-T' . ($ti + 1), 'Table exists: ' . $table, $ok);
    }

    $cols = array(
        array('inventory_outbound_dispatches', 'transport_mode'),
        array('inventory_outbound_dispatches', 'transport_remarks'),
        array('inventory_inbound_deliveries', 'exception_posting_status'),
    );
    // Detect inbound receipt event table name variants
    foreach ($cols as $ci => $pair) {
        list($table, $col) = $pair;
        $res = $mysqli->query("SHOW COLUMNS FROM `" . $table . "` LIKE '" . $mysqli->real_escape_string($col) . "'");
        if ($mysqli->errno) {
            // try alternate table names for exception posting
            if ($col === 'exception_posting_status') {
                $altOk = false;
                $alts = array('inventory_inbound_receiving_events', 'inventory_receipt_events', 'inventory_inbound_receipts');
                foreach ($alts as $alt) {
                    $r2 = @$mysqli->query("SHOW COLUMNS FROM `" . $alt . "` LIKE 'exception_posting_status'");
                    if ($r2 && $r2->num_rows > 0) {
                        $altOk = true;
                        $table = $alt;
                        break;
                    }
                }
                record($results, 'DB-C' . ($ci + 1), "Column {$col} present", $altOk, $altOk ? $table : 'not found on known inbound tables');
                continue;
            }
            record($results, 'DB-C' . ($ci + 1), "Column {$table}.{$col}", false, $mysqli->error);
            continue;
        }
        record($results, 'DB-C' . ($ci + 1), "Column {$table}.{$col}", $res && $res->num_rows > 0);
    }

    $migKeys = array(
        '20260806_inventory_core_workflow_execution_returns_v1',
        '20260806_inventory_core_workflow_alters_v1',
    );
    $hasMigTable = false;
    $r = $mysqli->query("SHOW TABLES LIKE 'inventory_schema_migrations'");
    $hasMigTable = $r && $r->num_rows > 0;
    record($results, 'DB-MIG-TABLE', 'inventory_schema_migrations exists', $hasMigTable);
    if ($hasMigTable) {
        foreach ($migKeys as $mi => $key) {
            $stmt = $mysqli->prepare('SELECT migration_key FROM inventory_schema_migrations WHERE migration_key=? LIMIT 1');
            $stmt->bind_param('s', $key);
            $stmt->execute();
            $stmt->store_result();
            record($results, 'DB-MIG-' . ($mi + 1), 'Migration recorded: ' . $key, $stmt->num_rows > 0);
            $stmt->close();
        }
    }

    // Runtime scenario placeholders — require controlled fixtures; mark skipped honestly
    $runtimeScenarios = range(1, 35);
    foreach ($runtimeScenarios as $n) {
        record(
            $results,
            sprintf('RT-%02d', $n),
            'Runtime workflow scenario ' . $n,
            false,
            'Not executed in this pass — no isolated fixture brand; avoid live transactional pollution',
            true
        );
    }

    $mysqli->close();
}

$outDir = $root . '/Inventory';
@mkdir($outDir, 0775, true);
$jsonPath = $outDir . '/CLI/_core_workflow_validation_last.json';
file_put_contents($jsonPath, json_encode($results, JSON_PRETTY_PRINT));
echo "\nSummary: passed={$results['passed']} failed={$results['failed']} skipped={$results['skipped']}\n";
echo "Wrote {$jsonPath}\n";
exit($results['failed'] > 0 ? 1 : 0);
