<?php
/**
 * LOCAL AMPPS ONLY — backup then DROP erp_users + erp_user_module_access.
 * Refuses remote/production hosts.
 */
error_reporting(E_ALL);
mysqli_report(MYSQLI_REPORT_OFF);

$host = '127.0.0.1';
$user = 'root';
$pass = 'mysql';
$port = 3306;
$schema = 'erp_db';
$backupDir = getenv('USERPROFILE') . DIRECTORY_SEPARATOR . 'Downloads' . DIRECTORY_SEPARATOR
    . 'erp_identity_table_backup_20261030';

$db = new mysqli($host, $user, $pass, $schema, $port);
if ($db->connect_errno) {
    fwrite(STDERR, "Connect failed: {$db->connect_error}\n");
    exit(2);
}
$info = $db->host_info;
if (stripos($info, '127.0.0.1') === false && stripos($info, 'localhost') === false) {
    fwrite(STDERR, "REFUSED: not local AMPPS ({$info})\n");
    exit(3);
}
$dbName = $db->query('SELECT DATABASE()')->fetch_row()[0];
if ($dbName !== 'erp_db') {
    fwrite(STDERR, "REFUSED: unexpected schema {$dbName}\n");
    exit(4);
}

if (!is_dir($backupDir)) {
    mkdir($backupDir, 0777, true);
}

function dumpTable(mysqli $db, $table, $dir)
{
    $exists = $db->query("SHOW TABLES LIKE '" . $db->real_escape_string($table) . "'");
    if (!$exists || $exists->num_rows === 0) {
        file_put_contents($dir . DIRECTORY_SEPARATOR . $table . '.MISSING.txt', "Table absent before drop\n");
        echo "SKIP backup {$table} (already absent)\n";
        return;
    }
    $schemaOut = array();
    $create = $db->query('SHOW CREATE TABLE `' . $table . '`')->fetch_assoc();
    $schemaOut[] = $create['Create Table'] . ";\n";
    file_put_contents($dir . DIRECTORY_SEPARATOR . $table . '_schema.sql', implode("\n", $schemaOut));

    $rows = $db->query('SELECT * FROM `' . $table . '`');
    $fh = fopen($dir . DIRECTORY_SEPARATOR . $table . '_data.sql', 'wb');
    fwrite($fh, "-- backup {$table} " . date('c') . "\n");
    while ($row = $rows->fetch_assoc()) {
        $cols = array();
        $vals = array();
        foreach ($row as $k => $v) {
            $cols[] = '`' . $k . '`';
            if ($v === null) {
                $vals[] = 'NULL';
            } else {
                $vals[] = "'" . $db->real_escape_string($v) . "'";
            }
        }
        fwrite($fh, 'INSERT INTO `' . $table . '` (' . implode(',', $cols) . ') VALUES (' . implode(',', $vals) . ");\n");
    }
    fclose($fh);
    echo "BACKED UP {$table}\n";
}

dumpTable($db, 'erp_users', $backupDir);
dumpTable($db, 'erp_user_module_access', $backupDir);

$sqlFile = dirname(__DIR__) . '/database/migrations/20261030_drop_erp_identity_tables_local.sql';
$statements = array(
    'DROP TABLE IF EXISTS `erp_user_module_access`',
    'DROP TABLE IF EXISTS `erp_users`',
);
foreach ($statements as $sql) {
    if (!$db->query($sql)) {
        fwrite(STDERR, "DROP failed: {$db->error} :: {$sql}\n");
        exit(5);
    }
    echo "OK {$sql}\n";
}

$check = $db->query(
    "SELECT TABLE_NAME FROM information_schema.TABLES
     WHERE TABLE_SCHEMA='erp_db' AND TABLE_NAME IN ('erp_users','erp_user_module_access')"
);
$remaining = array();
while ($row = $check->fetch_assoc()) {
    $remaining[] = $row['TABLE_NAME'];
}
if ($remaining) {
    fwrite(STDERR, "STILL PRESENT: " . implode(',', $remaining) . "\n");
    exit(6);
}
echo "EVIDENCE: both tables absent from erp_db\n";
echo "BACKUP_DIR={$backupDir}\n";
exit(0);
