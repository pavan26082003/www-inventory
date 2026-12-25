<?php
/**
 * Convert erp_db, hrms_db, tracking_db, inventory_db to utf8mb4 / utf8mb4_unicode_ci.
 *
 * - Alters database defaults
 * - Converts every table (CONVERT TO)
 * - Reports any leftover non-unicode_ci columns
 *
 * Usage: php writable/_collation_convert.php
 */
$m = @new mysqli('localhost', 'root', 'mysql');
if ($m->connect_errno) {
    fwrite(STDERR, 'CONNECT FAIL: ' . $m->connect_error . PHP_EOL);
    exit(1);
}
$m->set_charset('utf8mb4');

$dbs = array('erp_db', 'hrms_db', 'tracking_db', 'inventory_db');
$targetCharset = 'utf8mb4';
$targetCollation = 'utf8mb4_unicode_ci';
$failures = 0;

foreach ($dbs as $db) {
    echo PHP_EOL . '=== ' . $db . ' ===' . PHP_EOL;

    $exists = $m->query(
        "SELECT 1 FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = '" . $m->real_escape_string($db) . "'"
    );
    if (!$exists || !$exists->fetch_row()) {
        echo "SKIP missing database\n";
        continue;
    }

    $sql = "ALTER DATABASE `{$db}` CHARACTER SET {$targetCharset} COLLATE {$targetCollation}";
    if (!$m->query($sql)) {
        echo "FAIL database: " . $m->error . PHP_EOL;
        $failures++;
        continue;
    }
    echo "OK database default -> {$targetCollation}\n";

    if (!$m->select_db($db)) {
        echo "FAIL select_db: " . $m->error . PHP_EOL;
        $failures++;
        continue;
    }

    $tables = $m->query('SHOW FULL TABLES WHERE Table_type = \'BASE TABLE\'');
    if (!$tables) {
        echo "FAIL SHOW TABLES: " . $m->error . PHP_EOL;
        $failures++;
        continue;
    }

    $converted = 0;
    $tableFails = 0;
    while ($row = $tables->fetch_row()) {
        $table = $row[0];
        $alter = "ALTER TABLE `{$table}` CONVERT TO CHARACTER SET {$targetCharset} COLLATE {$targetCollation}";
        if (!$m->query($alter)) {
            echo "FAIL table {$table}: " . $m->error . PHP_EOL;
            $tableFails++;
            $failures++;
            continue;
        }
        $converted++;
    }
    echo "OK tables converted={$converted} failed={$tableFails}\n";

    // Leftover columns (should be 0 after CONVERT TO, unless weird types)
    $leftover = $m->query(
        "SELECT TABLE_NAME, COLUMN_NAME, COLLATION_NAME
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = '" . $m->real_escape_string($db) . "'
           AND COLLATION_NAME IS NOT NULL
           AND COLLATION_NAME != '{$targetCollation}'
         ORDER BY TABLE_NAME, COLUMN_NAME"
    );
    $left = 0;
    while ($c = $leftover->fetch_assoc()) {
        $left++;
        echo "LEFTOVER {$c['TABLE_NAME']}.{$c['COLUMN_NAME']} = {$c['COLLATION_NAME']}\n";
    }
    if ($left === 0) {
        echo "OK no leftover columns\n";
    }

    $check = $m->query(
        "SELECT DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME
         FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = '" . $m->real_escape_string($db) . "'"
    )->fetch_assoc();
    echo "VERIFY db=" . $check['DEFAULT_CHARACTER_SET_NAME'] . '/' . $check['DEFAULT_COLLATION_NAME'] . PHP_EOL;
}

echo PHP_EOL . 'RESULT: ' . ($failures === 0 ? 'PASS' : "FAIL ({$failures})") . PHP_EOL;
exit($failures === 0 ? 0 : 1);
