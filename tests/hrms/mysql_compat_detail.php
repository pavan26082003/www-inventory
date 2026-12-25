<?php
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';
use Config\HRMS_Database;
$db = HRMS_Database::connect();
$dbName = $db->query('SELECT DATABASE() AS db')->fetch_assoc()['db'];

echo "=== TABLES BY COLLATION ===\n";
$r = $db->query("SELECT TABLE_COLLATION, GROUP_CONCAT(TABLE_NAME ORDER BY TABLE_NAME SEPARATOR ', ') AS tables
 FROM information_schema.TABLES WHERE TABLE_SCHEMA='{$dbName}' AND TABLE_TYPE='BASE TABLE'
 GROUP BY TABLE_COLLATION ORDER BY TABLE_COLLATION");
while ($row = $r->fetch_assoc()) {
    echo ($row['TABLE_COLLATION'] ?: 'NULL') . ":\n  " . $row['tables'] . "\n\n";
}

echo "=== NON-TARGET COLUMNS (excluding backup_*) ===\n";
$r = $db->query("SELECT TABLE_NAME, COLUMN_NAME, COLLATION_NAME, COLUMN_TYPE
 FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA='{$dbName}'
 AND DATA_TYPE IN ('char','varchar','text','tinytext','mediumtext','longtext','enum','set')
 AND (COLLATION_NAME IS NULL OR COLLATION_NAME != 'utf8mb4_general_ci')
 AND TABLE_NAME NOT LIKE 'backup_%'
 ORDER BY COLLATION_NAME, TABLE_NAME, COLUMN_NAME");
$byColl = [];
while ($row = $r->fetch_assoc()) {
    $c = $row['COLLATION_NAME'] ?: 'NULL';
    $byColl[$c] = ($byColl[$c] ?? 0) + 1;
}
foreach ($byColl as $c => $n) echo "$c: $n columns\n";

echo "\n=== utf8mb4_0900_ai_ci TABLES ===\n";
$r = $db->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='{$dbName}' AND TABLE_COLLATION='utf8mb4_0900_ai_ci'");
while ($row = $r->fetch_assoc()) echo $row['TABLE_NAME'] . "\n";

echo "\n=== utf8mb3 columns ===\n";
$r = $db->query("SELECT TABLE_NAME, COLUMN_NAME, COLLATION_NAME, COLUMN_TYPE FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA='{$dbName}' AND COLLATION_NAME LIKE 'utf8mb3%'");
while ($row = $r->fetch_assoc()) {
    echo "{$row['TABLE_NAME']}.{$row['COLUMN_NAME']} ({$row['COLLATION_NAME']}) {$row['COLUMN_TYPE']}\n";
}

echo "\n=== DMS tables in hrms_db ===\n";
$r = $db->query("SELECT TABLE_NAME, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA='{$dbName}' AND TABLE_NAME LIKE 'dms_%'");
while ($row = $r->fetch_assoc()) echo "{$row['TABLE_NAME']}: {$row['TABLE_COLLATION']}\n";
