<?php
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';
use Config\HRMS_Database;
$db = HRMS_Database::connect();
$dbName = $db->query('SELECT DATABASE() AS db')->fetch_assoc()['db'];

echo "=== FOREIGN KEYS ===\n";
$r = $db->query("SELECT CONSTRAINT_NAME, TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
 FROM information_schema.KEY_COLUMN_USAGE
 WHERE TABLE_SCHEMA='{$dbName}' AND REFERENCED_TABLE_NAME IS NOT NULL
 ORDER BY TABLE_NAME");
$count = 0;
while ($row = $r->fetch_assoc()) { $count++; if ($count <= 30) print_r($row); }
echo "Total FKs: $count\n";

echo "\n=== INDEX LENGTH RISK (utf8mb4 indexed varchar > 191) ===\n";
$r = $db->query("SELECT t.TABLE_NAME, c.COLUMN_NAME, c.COLUMN_TYPE, c.COLUMN_KEY, s.INDEX_NAME, s.SEQ_IN_INDEX
 FROM information_schema.COLUMNS c
 JOIN information_schema.STATISTICS s ON s.TABLE_SCHEMA=c.TABLE_SCHEMA AND s.TABLE_NAME=c.TABLE_NAME AND s.COLUMN_NAME=c.COLlation_NAME
 WHERE c.TABLE_SCHEMA='{$dbName}' AND c.DATA_TYPE='varchar' AND c.COLUMN_KEY IN ('PRI','UNI','MUL')
 AND CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(c.COLUMN_TYPE,'(',-1),')',1) AS UNSIGNED) > 191
 LIMIT 5");
// fix query
$r = $db->query("SELECT c.TABLE_NAME, c.COLUMN_NAME, c.COLUMN_TYPE, c.COLUMN_KEY
 FROM information_schema.COLUMNS c
 WHERE c.TABLE_SCHEMA='{$dbName}' AND c.DATA_TYPE='varchar' AND c.COLUMN_KEY IN ('PRI','UNI','MUL')
 AND c.CHARACTER_MAXIMUM_LENGTH > 191
 ORDER BY c.CHARACTER_MAXIMUM_LENGTH DESC LIMIT 30");
while ($row = $r->fetch_assoc()) {
    echo "{$row['TABLE_NAME']}.{$row['COLUMN_NAME']} {$row['COLUMN_TYPE']} key={$row['COLUMN_KEY']}\n";
}

echo "\n=== TABLES utf8mb4_general_ci already ===\n";
$r = $db->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='{$dbName}' AND TABLE_COLLATION='utf8mb4_general_ci'");
while ($row = $r->fetch_assoc()) echo $row['TABLE_NAME'] . "\n";
