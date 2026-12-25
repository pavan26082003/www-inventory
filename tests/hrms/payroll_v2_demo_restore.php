<?php

/**
 * Restore a backup created by payroll_v2_demo_reset.php.
 * Preview is read-only. Execution is restricted to explicit local test mode.
 * PHP 7.4 compatible.
 */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
define('FCPATH', $root . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

function pv2RestoreArgs(array $argv): array
{
    $args = array('file' => '', 'execute' => false, 'confirm' => '');
    foreach (array_slice($argv, 1) as $arg) {
        if ($arg === '--execute') $args['execute'] = true;
        elseif (strpos($arg, '--file=') === 0) $args['file'] = (string) substr($arg, 7);
        elseif (strpos($arg, '--confirm=') === 0) $args['confirm'] = (string) substr($arg, 10);
    }
    return $args;
}

function pv2RestoreAll(mysqli $db, string $sql): array
{
    $result = $db->query($sql);
    if (!$result) throw new RuntimeException($db->error);
    $rows = array();
    while ($row = $result->fetch_assoc()) $rows[] = $row;
    return $rows;
}

function pv2RestoreColumns(mysqli $db, string $table): array
{
    $safe = $db->real_escape_string($table);
    $rows = pv2RestoreAll($db, "SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='{$safe}' ORDER BY ORDINAL_POSITION");
    $columns = array();
    foreach ($rows as $row) $columns[(string) $row['COLUMN_NAME']] = true;
    return $columns;
}

function pv2RestoreValue(mysqli $db, $value): string
{
    if ($value === null) return 'NULL';
    return "'" . $db->real_escape_string((string) $value) . "'";
}

function pv2RestoreRow(mysqli $db, string $table, array $row, bool $updateExisting = false): void
{
    $available = pv2RestoreColumns($db, $table);
    if (!$available) throw new RuntimeException('Restore table is missing: ' . $table);
    $filtered = array_intersect_key($row, $available);
    if (!$filtered) throw new RuntimeException('No restorable columns for ' . $table);
    $columns = array_keys($filtered);
    $quotedColumns = array_map(function (string $column): string { return '`' . str_replace('`', '``', $column) . '`'; }, $columns);
    $values = array_map(function ($value) use ($db): string { return pv2RestoreValue($db, $value); }, array_values($filtered));
    $sql = "INSERT INTO `{$table}` (" . implode(',', $quotedColumns) . ') VALUES (' . implode(',', $values) . ')';
    if ($updateExisting) {
        $updates = array();
        foreach ($quotedColumns as $column) {
            if ($column === '`id`') continue;
            $updates[] = $column . '=VALUES(' . $column . ')';
        }
        if ($updates) $sql .= ' ON DUPLICATE KEY UPDATE ' . implode(',', $updates);
    }
    if (!$db->query($sql)) throw new RuntimeException($db->error . ' [' . $table . ']');
}

$args = pv2RestoreArgs($argv);
if ($args['file'] === '') throw new InvalidArgumentException('Provide --file=<backup.json>.');
$backupPath = realpath($args['file']);
$allowedRoot = realpath(FCPATH . 'writable' . DIRECTORY_SEPARATOR . 'backup');
if ($backupPath === false || $allowedRoot === false || strpos(strtolower($backupPath), strtolower($allowedRoot . DIRECTORY_SEPARATOR)) !== 0) {
    throw new RuntimeException('Backup must exist inside writable/backup.');
}
$backup = json_decode((string) file_get_contents($backupPath), true);
if (!is_array($backup) || !is_array($backup['metadata'] ?? null) || !is_array($backup['tables'] ?? null)) throw new RuntimeException('Invalid Payroll V2 backup format.');

$db = \Config\HRMS_Database::connect();
$environment = defined('ENVIRONMENT') ? strtolower((string) ENVIRONMENT) : 'unknown';
$server = pv2RestoreAll($db, 'SELECT DATABASE() AS database_name, @@hostname AS database_host')[0] ?? array();
$databaseName = strtolower((string) ($server['database_name'] ?? ''));
$databaseHost = strtolower((string) ($server['database_host'] ?? ''));
$nonProductionEnvironment = in_array($environment, array('development', 'testing', 'test'), true);
$localDatabase = in_array($databaseHost, array('localhost', '127.0.0.1', '::1'), true)
    || strpos($databaseName, 'demo') !== false
    || strpos($databaseName, 'test') !== false
    || is_file(FCPATH . '.hrms-demo-environment');
$sameDatabase = strtolower((string) ($backup['metadata']['database_name'] ?? '')) === $databaseName;
$brandId = (int) ($backup['metadata']['brand_id'] ?? 0);
$runs = (array) ($backup['tables']['hrms_payroll_runs'] ?? array());
$runIds = array();
foreach ($runs as $run) if ((int) ($run['id'] ?? 0) > 0) $runIds[] = (int) $run['id'];
$runIdSql = $runIds ? implode(',', array_unique($runIds)) : '0';
$existingRuns = pv2RestoreAll($db, "SELECT id,payroll_month,status FROM hrms_payroll_runs WHERE brand_id={$brandId} AND id IN ({$runIdSql})");

$safetyErrors = array();
if (!$nonProductionEnvironment) $safetyErrors[] = 'CI environment is not development/testing.';
if (!$localDatabase) $safetyErrors[] = 'Database is not explicitly identified as local/test/demo.';
if (!$sameDatabase) $safetyErrors[] = 'Backup database name does not match the connected database.';
if ($brandId <= 0 || !$runIds) $safetyErrors[] = 'Backup contains no valid payroll runs.';
if ($existingRuns) $safetyErrors[] = 'One or more target payroll run IDs already exist; restore will not overwrite them.';
if ($args['execute'] && $args['confirm'] !== 'RESTORE_DEMO_PAYROLL_2026') $safetyErrors[] = 'Execution confirmation token is missing or invalid.';

$result = array(
    'mode' => $args['execute'] ? 'execute' : 'preview',
    'mutated' => false,
    'backup_path' => $backupPath,
    'backup_sha256' => hash_file('sha256', $backupPath),
    'brand_id' => $brandId,
    'run_ids' => $runIds,
    'existing_target_runs' => $existingRuns,
    'safety_errors' => $safetyErrors,
);
if (!$args['execute']) {
    $result['decision'] = $safetyErrors ? 'BLOCKED: preview only; nothing restored.' : 'Restore preview passed; explicit execution confirmation is still required.';
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(0);
}
if ($safetyErrors) {
    $result['decision'] = 'BLOCKED: nothing restored.';
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit(2);
}

$tables = (array) $backup['tables'];
$order = array(
    'hrms_payroll_runs',
    'hrms_payroll_run_items',
    'hrms_payroll_run_item_components',
    'hrms_payroll_erp_exports',
    'hrms_payroll_erp_export_items',
    'hrms_payroll_finance_exports',
    'hrms_payslips',
    'hrms_payroll_audit_logs',
    'hrms_payroll_adjustments',
);
foreach (array_keys($tables) as $table) if (!in_array($table, $order, true)) $order[] = $table;

$db->begin_transaction();
try {
    foreach ($order as $table) {
        if (empty($tables[$table]) || !is_array($tables[$table])) continue;
        $updateExisting = $table === 'hrms_payroll_adjustments';
        foreach ($tables[$table] as $row) pv2RestoreRow($db, $table, (array) $row, $updateExisting);
    }
    $db->commit();
    $result['mutated'] = true;
    $result['decision'] = 'Backup restored successfully.';
} catch (Throwable $e) {
    $db->rollback();
    $result['decision'] = 'ROLLED BACK: ' . $e->getMessage();
}

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;

