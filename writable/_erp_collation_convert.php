<?php
$targetCharset = 'utf8mb4';
$targetCollation = 'utf8mb4_unicode_ci';
$dbName = 'erp_db';

$db = @new mysqli('localhost', 'root', 'mysql');
if ($db->connect_errno) {
    fwrite(STDERR, 'CONNECT FAIL: ' . $db->connect_error . PHP_EOL);
    exit(1);
}
$db->set_charset('utf8mb4');

$exists = $db->query("SHOW DATABASES LIKE '{$dbName}'");
if (!$exists || $exists->num_rows === 0) {
    fwrite(STDERR, "Database {$dbName} not found.\n");
    exit(1);
}

echo "=== CONVERT {$dbName} → {$targetCharset}/{$targetCollation} ===\n";

$sql = "ALTER DATABASE `{$dbName}` CHARACTER SET {$targetCharset} COLLATE {$targetCollation}";
if (!$db->query($sql)) {
    fwrite(STDERR, "ALTER DATABASE failed: {$db->error}\n");
    exit(1);
}
echo "OK database default collation\n";

$db->select_db($dbName);

$tables = $db->query(
    "SELECT TABLE_NAME, TABLE_COLLATION
     FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = '{$dbName}'
       AND TABLE_TYPE = 'BASE TABLE'
       AND TABLE_COLLATION LIKE '%0900%'
     ORDER BY TABLE_NAME"
);

$convertedTables = 0;
while ($row = $tables->fetch_assoc()) {
    $table = $row['TABLE_NAME'];
    $from = $row['TABLE_COLLATION'];
    $sql = "ALTER TABLE `{$table}` CONVERT TO CHARACTER SET {$targetCharset} COLLATE {$targetCollation}";
    if (!$db->query($sql)) {
        fwrite(STDERR, "FAIL table {$table}: {$db->error}\n");
        exit(1);
    }
    echo "OK table {$table} ({$from} → {$targetCollation})\n";
    $convertedTables++;
}

$cols = $db->query(
    "SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, COLLATION_NAME
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = '{$dbName}'
       AND COLLATION_NAME LIKE '%0900%'
     ORDER BY TABLE_NAME, ORDINAL_POSITION"
);

$convertedCols = 0;
while ($row = $cols->fetch_assoc()) {
    $table = $row['TABLE_NAME'];
    $column = $row['COLUMN_NAME'];
    $type = $row['COLUMN_TYPE'];
    $nullSql = strtoupper($row['IS_NULLABLE']) === 'YES' ? 'NULL' : 'NOT NULL';

    $defaultSql = '';
    if ($row['COLUMN_DEFAULT'] === null) {
        if (strtoupper($row['IS_NULLABLE']) === 'YES' && stripos($row['EXTRA'], 'auto_increment') === false) {
            $defaultSql = ' DEFAULT NULL';
        }
    } else {
        $defaultSql = " DEFAULT '" . $db->real_escape_string($row['COLUMN_DEFAULT']) . "'";
    }

    $extra = trim((string) $row['EXTRA']);
    $extraSql = $extra !== '' ? ' ' . $extra : '';

    $sql = "ALTER TABLE `{$table}` MODIFY `{$column}` {$type} CHARACTER SET {$targetCharset} COLLATE {$targetCollation} {$nullSql}{$defaultSql}{$extraSql}";
    if (!$db->query($sql)) {
        fwrite(STDERR, "FAIL column {$table}.{$column}: {$db->error}\n");
        exit(1);
    }
    echo "OK column {$table}.{$column}\n";
    $convertedCols++;
}

$r = $db->query("SELECT DEFAULT_COLLATION_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='{$dbName}'");
echo "schema collation now: " . $r->fetch_assoc()['DEFAULT_COLLATION_NAME'] . "\n";

$r = $db->query("SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA='{$dbName}' AND TABLE_TYPE='BASE TABLE' AND TABLE_COLLATION LIKE '%0900%'");
echo "remaining 0900 tables: " . $r->fetch_assoc()['c'] . "\n";

$r = $db->query("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='{$dbName}' AND COLLATION_NAME LIKE '%0900%'");
echo "remaining 0900 columns: " . $r->fetch_assoc()['c'] . "\n";

echo "DONE tables_converted={$convertedTables} columns_converted={$convertedCols}\n";
