<?php

/**
 * Payroll V2 demo-run reset guard and backup utility.
 *
 * Default mode is PREVIEW ONLY and never mutates the database.
 *
 * Preview + backup:
 *   php tests/hrms/payroll_v2_demo_reset.php --brand=1 --months=2026-08,2026-09 --backup
 *
 * Execution is deliberately difficult and requires all of the following:
 *   - CI ENVIRONMENT is development/testing/test
 *   - database/host is explicitly local, test or demo (or .hrms-demo-environment exists)
 *   - every selected run is marked with PAYROLL_V2_DEMO in a note/reference field
 *   - no paid/released/Finance/ERP evidence exists
 *   - --execute --confirm=RESET_DEMO_PAYROLL_2026
 *
 * PHP 7.4 compatible.
 */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
define('FCPATH', $root . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

function pv2ResetArgs(array $argv): array
{
    $out = array('brand' => 1, 'months' => array('2026-08', '2026-09'), 'backup' => false, 'execute' => false, 'confirm' => '');
    foreach (array_slice($argv, 1) as $arg) {
        if ($arg === '--backup') $out['backup'] = true;
        elseif ($arg === '--execute') $out['execute'] = true;
        elseif (strpos($arg, '--brand=') === 0) $out['brand'] = max(1, (int) substr($arg, 8));
        elseif (strpos($arg, '--months=') === 0) $out['months'] = array_values(array_filter(array_map('trim', explode(',', substr($arg, 9)))));
        elseif (strpos($arg, '--confirm=') === 0) $out['confirm'] = (string) substr($arg, 10);
    }
    return $out;
}

function pv2ResetAll(mysqli $db, string $sql): array
{
    $result = $db->query($sql);
    if (!$result) throw new RuntimeException($db->error);
    $rows = array();
    while ($row = $result->fetch_assoc()) $rows[] = $row;
    return $rows;
}

function pv2ResetColumns(mysqli $db, string $table): array
{
    $safe = $db->real_escape_string($table);
    $rows = pv2ResetAll($db, "SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='{$safe}'");
    $columns = array();
    foreach ($rows as $row) $columns[(string) $row['COLUMN_NAME']] = true;
    return $columns;
}

function pv2ResetCount(mysqli $db, string $table, string $where): int
{
    $columns = pv2ResetColumns($db, $table);
    if (!$columns) return 0;
    $rows = pv2ResetAll($db, "SELECT COUNT(*) AS total FROM `{$table}` WHERE {$where}");
    return (int) ($rows[0]['total'] ?? 0);
}

$args = pv2ResetArgs($argv);
$db = \Config\HRMS_Database::connect();
$brandId = (int) $args['brand'];
$months = array();
foreach ($args['months'] as $month) {
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) throw new InvalidArgumentException('Invalid month: ' . $month);
    $months[] = $month . '-01';
}
if (!$months) throw new InvalidArgumentException('At least one month is required.');

$environment = defined('ENVIRONMENT') ? strtolower((string) ENVIRONMENT) : 'unknown';
$server = pv2ResetAll($db, 'SELECT DATABASE() AS database_name, @@hostname AS database_host')[0] ?? array();
$databaseName = strtolower((string) ($server['database_name'] ?? ''));
$databaseHost = strtolower((string) ($server['database_host'] ?? ''));
$nonProductionEnvironment = in_array($environment, array('development', 'testing', 'test'), true);
$localDatabase = in_array($databaseHost, array('localhost', '127.0.0.1', '::1'), true)
    || strpos($databaseName, 'demo') !== false
    || strpos($databaseName, 'test') !== false
    || is_file(FCPATH . '.hrms-demo-environment');

$quotedMonths = array();
foreach ($months as $month) $quotedMonths[] = "'" . $db->real_escape_string($month) . "'";
$monthSql = implode(',', $quotedMonths);
$runs = pv2ResetAll($db, "SELECT * FROM hrms_payroll_runs WHERE brand_id={$brandId} AND payroll_month IN ({$monthSql}) ORDER BY payroll_month,id");
$runIds = array_map(function (array $run): int { return (int) $run['id']; }, $runs);
$runIdSql = $runIds ? implode(',', $runIds) : '0';

$protectedStatuses = array('locked', 'finalized', 'paid', 'completed', 'sent_to_erp', 'erp_processing', 'erp_confirmed', 'released', 'partially_paid');
$runChecks = array();
$allDemoOwned = !empty($runs);
$hasProtectedEvidence = false;
foreach ($runs as $run) {
    $runId = (int) $run['id'];
    $markerText = '';
    foreach (array('notes', 'note', 'description', 'payment_reference', 'reference_no', 'source_reference') as $field) {
        if (isset($run[$field])) $markerText .= ' ' . (string) $run[$field];
    }
    $demoOwned = stripos($markerText, 'PAYROLL_V2_DEMO') !== false || (!empty($run['is_demo']));
    $evidence = array(
        'payslips' => pv2ResetCount($db, 'hrms_payslips', "brand_id={$brandId} AND payroll_run_id={$runId}"),
        'erp_exports' => pv2ResetCount($db, 'hrms_payroll_erp_exports', "brand_id={$brandId} AND payroll_run_id={$runId}"),
        'finance_exports' => pv2ResetCount($db, 'hrms_payroll_finance_exports', "brand_id={$brandId} AND payroll_run_id={$runId}"),
    );
    $protected = in_array(strtolower((string) ($run['status'] ?? '')), $protectedStatuses, true)
        || in_array(strtolower((string) ($run['payment_status'] ?? '')), array('paid', 'processing', 'partially_paid'), true)
        || in_array(strtolower((string) ($run['erp_status'] ?? '')), array('sent', 'processing', 'confirmed'), true)
        || array_sum($evidence) > 0;
    $allDemoOwned = $allDemoOwned && $demoOwned;
    $hasProtectedEvidence = $hasProtectedEvidence || $protected;
    $runChecks[] = array(
        'id' => $runId,
        'payroll_month' => $run['payroll_month'] ?? null,
        'status' => $run['status'] ?? null,
        'payment_status' => $run['payment_status'] ?? null,
        'erp_status' => $run['erp_status'] ?? null,
        'demo_ownership_proven' => $demoOwned,
        'protected_financial_evidence' => $protected,
        'dependent_evidence' => $evidence,
    );
}

$directTables = pv2ResetAll($db,
    "SELECT DISTINCT TABLE_NAME AS table_name
       FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA=DATABASE() AND COLUMN_NAME='payroll_run_id'
      ORDER BY TABLE_NAME"
);
$backup = array('metadata' => array(
    'created_at' => date('c'), 'brand_id' => $brandId, 'months' => $months,
    'environment' => $environment, 'database_name' => $databaseName, 'database_host' => $databaseHost,
), 'tables' => array());
foreach ($directTables as $tableRow) {
    $table = (string) $tableRow['table_name'];
    $columns = pv2ResetColumns($db, $table);
    $brandWhere = isset($columns['brand_id']) ? "brand_id={$brandId} AND " : '';
    $backup['tables'][$table] = pv2ResetAll($db, "SELECT * FROM `{$table}` WHERE {$brandWhere}payroll_run_id IN ({$runIdSql}) ORDER BY payroll_run_id");
}
$adjustmentColumns = pv2ResetColumns($db, 'hrms_payroll_adjustments');
if (isset($adjustmentColumns['applied_payroll_run_id'])) {
    $backup['tables']['hrms_payroll_adjustments'] = pv2ResetAll($db, "SELECT * FROM hrms_payroll_adjustments WHERE brand_id={$brandId} AND applied_payroll_run_id IN ({$runIdSql})");
}
$backup['tables']['hrms_payroll_runs'] = $runs;

$backupPath = '';
if ($args['backup']) {
    $backupDir = FCPATH . 'writable' . DIRECTORY_SEPARATOR . 'backup';
    if (!is_dir($backupDir) && !mkdir($backupDir, 0770, true) && !is_dir($backupDir)) throw new RuntimeException('Unable to create backup directory.');
    $backupPath = $backupDir . DIRECTORY_SEPARATOR . 'payroll-v2-reset-' . date('Ymd-His') . '.json';
    $json = json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false || file_put_contents($backupPath, $json) === false) throw new RuntimeException('Unable to write backup.');
}

$safetyErrors = array();
if (!$nonProductionEnvironment) $safetyErrors[] = 'CI environment is not development/testing.';
if (!$localDatabase) $safetyErrors[] = 'Database is not explicitly identified as local/test/demo.';
if (!$runs) $safetyErrors[] = 'No matching payroll runs were found.';
if (!$allDemoOwned) $safetyErrors[] = 'Every selected run must carry an explicit PAYROLL_V2_DEMO marker.';
if ($hasProtectedEvidence) $safetyErrors[] = 'A selected run has protected paid/released/Finance/ERP evidence.';
if ($args['execute'] && !$args['backup']) $safetyErrors[] = 'Execution requires --backup.';
if ($args['execute'] && $args['confirm'] !== 'RESET_DEMO_PAYROLL_2026') $safetyErrors[] = 'Execution confirmation token is missing or invalid.';

$result = array(
    'mode' => $args['execute'] ? 'execute' : 'preview',
    'mutated' => false,
    'environment' => array('app' => $environment, 'database' => $databaseName, 'host' => $databaseHost),
    'run_checks' => $runChecks,
    'backup_path' => $backupPath,
    'backup_sha256' => $backupPath !== '' ? hash_file('sha256', $backupPath) : '',
    'affected_tables' => array_map(function (array $rows): int { return count($rows); }, $backup['tables']),
    'safety_errors' => $safetyErrors,
);

if (!$args['execute']) {
    $result['decision'] = $safetyErrors ? 'BLOCKED: preview only; do not reset these runs.' : 'Eligible only after explicit execute confirmation.';
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(0);
}
if ($safetyErrors) {
    $result['decision'] = 'BLOCKED: no database changes were made.';
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(2);
}

$deleteOrder = array(
    'hrms_payroll_erp_export_items',
    'hrms_payroll_run_item_components',
    'hrms_payslips',
    'hrms_payroll_finance_exports',
    'hrms_payroll_erp_exports',
    'hrms_payroll_audit_logs',
    'hrms_payroll_run_items',
);
$extraDirectTables = array();
foreach ($directTables as $tableRow) {
    $table = (string) ($tableRow['table_name'] ?? '');
    if ($table !== '' && !in_array($table, $deleteOrder, true)) $extraDirectTables[] = $table;
}
// Unknown/additive consumers are deleted first. They were already captured in
// the backup manifest and remain scoped to the explicitly verified demo run IDs.
$deleteOrder = array_merge($extraDirectTables, $deleteOrder);
$db->begin_transaction();
try {
    if (isset($adjustmentColumns['applied_payroll_run_id'])) {
        $db->query("UPDATE hrms_payroll_adjustments SET status='active', applied_payroll_run_id=NULL, applied_payroll_run_item_id=NULL WHERE brand_id={$brandId} AND applied_payroll_run_id IN ({$runIdSql})");
        if ($db->errno) throw new RuntimeException($db->error);
    }
    foreach ($deleteOrder as $table) {
        $columns = pv2ResetColumns($db, $table);
        if (!$columns || !isset($columns['payroll_run_id'])) continue;
        $brandWhere = isset($columns['brand_id']) ? "brand_id={$brandId} AND " : '';
        $db->query("DELETE FROM `{$table}` WHERE {$brandWhere}payroll_run_id IN ({$runIdSql})");
        if ($db->errno) throw new RuntimeException($db->error);
    }
    $db->query("DELETE FROM hrms_payroll_runs WHERE brand_id={$brandId} AND id IN ({$runIdSql})");
    if ($db->errno) throw new RuntimeException($db->error);
    $db->commit();
    $result['mutated'] = true;
    $result['decision'] = 'Verified demo runs reset successfully.';
} catch (Throwable $e) {
    $db->rollback();
    $result['decision'] = 'ROLLED BACK: ' . $e->getMessage();
}

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
