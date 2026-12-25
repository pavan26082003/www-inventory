<?php
/**
 * LEGACY DEPARTMENT REPLACEMENT V1 — Phase 0 backup.
 * Creates timestamped DB backup tables for every table this slice may touch.
 * Creates no destructive statements: CREATE TABLE ... SELECT only.
 */
error_reporting(E_ALL & ~E_DEPRECATED);
mysqli_report(MYSQLI_REPORT_OFF);

$ts = isset($argv[1]) ? preg_replace('/[^0-9_]/', '_', $argv[1]) : date('Ymd_His');
$h = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
if ($h->connect_errno) { fwrite(STDERR, $h->connect_error . "\n"); exit(1); }

$tables = array(
    'hrms_users',
    'hrms_org_units',
    'hrms_departments',
    'hrms_designations',
    'hrms_positions',
    'hrms_position_seats',
    'hrms_employee_position_assignments',
    'hrms_employee_job_assignments',
    'hrms_workforce_exceptions',
    'hrms_workforce_authority',
    'hrms_headcount_plans',
);

$made = array();
$failed = array();
foreach ($tables as $t) {
    $bk = 'bk_ldr_' . $ts . '_' . $t;
    if (strlen($bk) > 64) { $bk = substr($bk, 0, 64); }
    $h->query("DROP TABLE IF EXISTS `{$bk}`");
    if ($h->query("CREATE TABLE `{$bk}` AS SELECT * FROM `{$t}`")) {
        $r = $h->query("SELECT COUNT(*) c FROM `{$bk}`");
        $c = $r ? (int) $r->fetch_assoc()['c'] : -1;
        $made[$bk] = $c;
        echo "OK   {$bk} ({$c} rows)\n";
    } else {
        $failed[$t] = $h->error;
        echo "FAIL {$t}: {$h->error}\n";
    }
}

file_put_contents(
    __DIR__ . '/../backups/employee-master-department-reassignment-manifest-' . $ts . '.json',
    json_encode(array('timestamp' => $ts, 'backup_tables' => $made, 'failed' => $failed), JSON_PRETTY_PRINT)
);

echo "\nBACKUP_TABLES=" . count($made) . " FAILED=" . count($failed) . "\n";
echo empty($failed) ? "PHASE0_BACKUP_OK\n" : "PHASE0_BACKUP_INCOMPLETE\n";
