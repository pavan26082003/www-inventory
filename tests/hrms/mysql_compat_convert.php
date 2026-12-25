<?php
/**
 * Safely normalize hrms_db table collations to utf8mb4 / utf8mb4_general_ci.
 * Preserves intentional ascii_bin hash columns on hrms_location_attendance_events.
 */
declare(strict_types=1);

$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';
use Config\HRMS_Database;

const TARGET_CHARSET = 'utf8mb4';
const TARGET_COLLATION = 'utf8mb4_general_ci';

$log = array();
$db = HRMS_Database::connect();
$dbName = (string) ($db->query('SELECT DATABASE() AS db')->fetch_assoc()['db'] ?? 'hrms_db');

function log_line(array &$log, string $line): void
{
    $log[] = $line;
    echo $line . PHP_EOL;
}

// Pre row counts
$keyTables = array(
    'hrms_users', 'hrms_daily_attendance', 'hrms_attendance_punches', 'hrms_departments',
    'hrms_requests', 'hrms_payroll_runs', 'hrms_recruitment_candidates', 'hrms_exit_records',
);
$beforeCounts = array();
foreach ($keyTables as $tbl) {
    $safe = $db->real_escape_string($tbl);
    $exists = $db->query("SELECT COUNT(*) c FROM information_schema.TABLES WHERE TABLE_SCHEMA='{$dbName}' AND TABLE_NAME='{$safe}' AND TABLE_TYPE='BASE TABLE'");
    if ($exists && (int) ($exists->fetch_assoc()['c'] ?? 0) === 1) {
        $beforeCounts[$tbl] = (int) ($db->query("SELECT COUNT(*) c FROM `{$tbl}`")->fetch_assoc()['c'] ?? 0);
    }
}
log_line($log, '=== BEFORE ROW COUNTS ===');
foreach ($beforeCounts as $t => $c) {
    log_line($log, "$t: $c");
}

// Ensure database default
if (!$db->query('ALTER DATABASE `' . str_replace('`', '``', $dbName) . '` CHARACTER SET ' . TARGET_CHARSET . ' COLLATE ' . TARGET_COLLATION)) {
    throw new RuntimeException('ALTER DATABASE failed: ' . $db->error);
}
log_line($log, 'ALTER DATABASE applied.');

$res = $db->query("SELECT TABLE_NAME, TABLE_COLLATION FROM information_schema.TABLES
 WHERE TABLE_SCHEMA='{$dbName}' AND TABLE_TYPE='BASE TABLE'
 AND (TABLE_COLLATION IS NULL OR TABLE_COLLATION <> '" . $db->real_escape_string(TARGET_COLLATION) . "')
 ORDER BY TABLE_NAME");

$converted = array();
$failed = array();
while ($row = $res->fetch_assoc()) {
    $table = $row['TABLE_NAME'];
    $coll = $row['TABLE_COLLATION'] ?? 'NULL';
    $sql = 'ALTER TABLE `' . str_replace('`', '``', $table) . '` CONVERT TO CHARACTER SET ' . TARGET_CHARSET . ' COLLATE ' . TARGET_COLLATION;
    if ($db->query($sql)) {
        $converted[] = $table;
        log_line($log, "CONVERTED: {$table} (was {$coll})");
    } else {
        $failed[] = array('table' => $table, 'error' => $db->error);
        log_line($log, "FAILED: {$table} - {$db->error}");
    }
}

// Restore intentional ascii_bin hash columns if altered
$restoreSql = "ALTER TABLE `hrms_location_attendance_events`
 MODIFY `live_photo_sha256` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 MODIFY `evidence_hash` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL";
if ($db->query($restoreSql)) {
    log_line($log, 'Restored ascii_bin columns on hrms_location_attendance_events.');
} else {
    log_line($log, 'WARN: could not restore ascii_bin columns: ' . $db->error);
}

// Post row counts
$afterCounts = array();
foreach ($beforeCounts as $tbl => $c) {
    $afterCounts[$tbl] = (int) ($db->query("SELECT COUNT(*) c FROM `{$tbl}`")->fetch_assoc()['c'] ?? 0);
}
log_line($log, '=== AFTER ROW COUNTS ===');
foreach ($afterCounts as $t => $c) {
    $delta = $c - ($beforeCounts[$t] ?? 0);
    log_line($log, "$t: $c (delta $delta)");
}

$summary = array(
    'converted_count' => count($converted),
    'failed' => $failed,
    'before_counts' => $beforeCounts,
    'after_counts' => $afterCounts,
    'log' => $log,
);
$out = $root . '/writable/logs/hrms_mysql_compat_conversion.json';
file_put_contents($out, json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
log_line($log, 'Summary written to ' . $out);
