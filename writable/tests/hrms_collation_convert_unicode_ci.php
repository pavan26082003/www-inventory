<?php
/**
 * Convert hrms_db database + all base tables to utf8mb4 / utf8mb4_unicode_ci.
 * Idempotent. Does not drop data. PHP 7.4.
 */
mysqli_report(MYSQLI_REPORT_OFF);
$m = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
if ($m->connect_errno) {
    fwrite(STDERR, "connect failed\n");
    exit(1);
}
$m->set_charset('utf8mb4');
$m->query("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
$m->query("SET SESSION foreign_key_checks=0");
$m->query("SET SESSION unique_checks=0");

echo "=== BEFORE ===\n";
$r = $m->query("SELECT DEFAULT_COLLATION_NAME c FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='hrms_db'");
echo 'db_collation=' . $r->fetch_assoc()['c'] . "\n";

if (!$m->query("ALTER DATABASE `hrms_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
    fwrite(STDERR, 'ALTER DATABASE failed: ' . $m->error . "\n");
    exit(1);
}
echo "ALTER DATABASE ok\n";

$r = $m->query("SELECT TABLE_NAME FROM information_schema.TABLES
 WHERE TABLE_SCHEMA='hrms_db' AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME");
$tables = array();
while ($row = $r->fetch_assoc()) {
    $tables[] = $row['TABLE_NAME'];
}

$ok = 0;
$fail = 0;
$failures = array();
foreach ($tables as $table) {
    $sql = 'ALTER TABLE `' . str_replace('`', '``', $table) . '` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci';
    if ($m->query($sql)) {
        $ok++;
        if ($ok % 50 === 0) {
            echo "progress converted=$ok/" . count($tables) . "\n";
        }
    } else {
        $fail++;
        $failures[] = $table . ' => ' . $m->error;
        echo 'FAIL ' . $table . ' ' . $m->error . "\n";
    }
}

$m->query("SET SESSION foreign_key_checks=1");
$m->query("SET SESSION unique_checks=1");

echo "=== AFTER ===\n";
$r = $m->query("SELECT DEFAULT_COLLATION_NAME c FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='hrms_db'");
echo 'db_collation=' . $r->fetch_assoc()['c'] . "\n";

$r = $m->query("SELECT TABLE_COLLATION, COUNT(*) c FROM information_schema.TABLES
 WHERE TABLE_SCHEMA='hrms_db' AND TABLE_TYPE='BASE TABLE' GROUP BY TABLE_COLLATION");
while ($row = $r->fetch_assoc()) {
    echo 'tables ' . $row['TABLE_COLLATION'] . '=' . $row['c'] . "\n";
}
$r = $m->query("SELECT COLLATION_NAME, COUNT(*) c FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA='hrms_db' AND COLLATION_NAME IS NOT NULL GROUP BY COLLATION_NAME");
while ($row = $r->fetch_assoc()) {
    echo 'columns ' . $row['COLLATION_NAME'] . '=' . $row['c'] . "\n";
}

// Recreate/check views still work
foreach (array(
    'hrms_v_daily_attendance',
    'hrms_v_attendance_corrections',
    'hrms_v_manual_attendance_items',
    'hrms_v_monthly_attendance_summaries',
) as $view) {
    $r = @$m->query('SELECT 1 FROM `' . $view . '` LIMIT 1');
    echo ($r ? 'VIEW_OK ' : ('VIEW_ERR ' . $m->error . ' ')) . $view . "\n";
}

echo "converted_ok=$ok fail=$fail total=" . count($tables) . "\n";
if ($failures) {
    echo "FAILURES\n";
    foreach ($failures as $f) {
        echo "  $f\n";
    }
}
echo ($fail === 0 ? "COLLATION_CONVERT_OK\n" : "COLLATION_CONVERT_FAIL\n");
exit($fail === 0 ? 0 : 1);
