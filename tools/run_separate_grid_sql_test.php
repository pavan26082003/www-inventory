<?php

$mysql = 'C:\\Program Files\\Ampps\\mysql\\bin\\mysql.exe';
$srcDir = 'C:\\Users\\ADMIN\\Downloads\\GRID_ID_SEPARATE_SQL';
$work = getenv('LOCALAPPDATA') . '\\Temp\\grid_sql_test';
if (!is_dir($work)) {
    mkdir($work, 0777, true);
}

$beforeFactor = scalar("SELECT CONCAT(COUNT(*),'|',SUM(id),'|',SUM(grid_id IS NOT NULL)) FROM factor_db2.users");
$results = array();

$pairs = array(
    array('01_HRMS_GRID_ID_UPDATE.sql', 'hrms_db', 'gridtest_hrms'),
    array('02_INVENTORY_GRID_ID_UPDATE.sql', 'inventory_db', 'gridtest_inventory'),
    array('03_TRACKING_GRID_ID_UPDATE.sql', 'tracking_db', 'gridtest_tracking'),
    array('04_ATTENDANCE_GRID_ID_CHECK.sql', 'attendance_db', 'gridtest_attendance'),
);

foreach ($pairs as $pair) {
    list($file, $from, $to) = $pair;
    $body = file_get_contents($srcDir . '\\' . $file);
    $body = str_replace('`' . $from . '`', '`' . $to . '`', $body);
    $body = str_replace("'" . $from . "'", "'" . $to . "'", $body);
    $path = $work . '\\' . $file;
    file_put_contents($path, $body);
    $snapBefore = snapshot($to);
    $output = shellMysql($path);
    $snapAfter = snapshot($to);
    $errors = array();
    if (preg_match_all('/^ERROR.+$/m', $output, $found)) {
        $errors = $found[0];
    }
    $results[] = array(
        'file' => $file,
        'database' => $to,
        'errors' => $errors,
        'before' => $snapBefore,
        'after' => $snapAfter,
        'same_data' => preg_replace('/grid_columns=\d+ /', '', $snapBefore) === preg_replace('/grid_columns=\d+ /', '', $snapAfter),
    );
}

$partial = partialTest($work);
$incompatible = incompatibleTest();
$afterFactor = scalar("SELECT CONCAT(COUNT(*),'|',SUM(id),'|',SUM(grid_id IS NOT NULL)) FROM factor_db2.users");

echo "FACTOR {$beforeFactor} => {$afterFactor} " . ($beforeFactor === $afterFactor ? 'UNCHANGED' : 'CHANGED') . PHP_EOL;
foreach ($results as $row) {
    echo $row['file'] . ' errors=' . count($row['errors']) . ' data=' . ($row['same_data'] ? 'UNCHANGED' : 'CHANGED') . PHP_EOL;
    echo '  before ' . $row['before'] . PHP_EOL;
    echo '  after  ' . $row['after'] . PHP_EOL;
    foreach ($row['errors'] as $error) {
        echo '  ' . $error . PHP_EOL;
    }
}
echo 'PARTIAL ' . $partial . PHP_EOL;
echo 'INCOMPATIBLE ' . $incompatible . PHP_EOL;

function partialTest($work)
{
    $sql = "ALTER TABLE `gridtest_hrms_partial`.`hrms_users` ADD COLUMN `grid_id` VARCHAR(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL";
    query($sql);
    $before = snapshot('gridtest_hrms_partial');
    $missing = queryRows("SELECT expected.column_name FROM (
        SELECT 'hrms_users' AS table_name, 'grid_id' AS column_name
      ) expected
      LEFT JOIN information_schema.COLUMNS c
        ON c.TABLE_SCHEMA = 'gridtest_hrms_partial' AND c.TABLE_NAME = expected.table_name AND c.COLUMN_NAME = expected.column_name
      WHERE c.COLUMN_NAME IS NULL");
    $listedUsers = false;
    $src = file_get_contents('C:\\Users\\ADMIN\\Downloads\\GRID_ID_SEPARATE_SQL\\01_HRMS_GRID_ID_UPDATE.sql');
    if (!preg_match('/-- Missing GRID columns.*?FROM \(\n(.*?)\) expected/s', $src, $match)) {
        return 'could not extract missing-column list';
    }
    $union = str_replace("'hrms_db'", "'gridtest_hrms_partial'", $match[1]);
    $rows = queryRows("SELECT expected.table_name, expected.column_name,
        CONCAT('ALTER TABLE `gridtest_hrms_partial`.`', expected.table_name, '` ADD COLUMN `', expected.column_name, '` VARCHAR(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL') AS stmt
      FROM (" . $union . ") expected
      LEFT JOIN information_schema.COLUMNS c
        ON c.TABLE_SCHEMA = 'gridtest_hrms_partial' AND c.TABLE_NAME = expected.table_name AND c.COLUMN_NAME = expected.column_name
      WHERE c.COLUMN_NAME IS NULL");
    $ran = 0;
    foreach ($rows as $row) {
        if ($row[0] === 'hrms_users' && $row[1] === 'grid_id') {
            $listedUsers = true;
        }
        query($row[2]);
        $ran++;
    }
    query("ALTER TABLE `gridtest_hrms_partial`.`hrms_users` ADD INDEX `idx_hrms_users_grid_id` (`grid_id`)");
    query("ALTER TABLE `gridtest_hrms_partial`.`msg_directory_profiles` ADD INDEX `idx_msg_directory_profiles_grid_id` (`grid_id`)");
    $after = snapshot('gridtest_hrms_partial');
    $stillMissing = scalar("SELECT COUNT(*) FROM (
        SELECT expected.column_name FROM (" . $union . ") expected
        LEFT JOIN information_schema.COLUMNS c
          ON c.TABLE_SCHEMA = 'gridtest_hrms_partial' AND c.TABLE_NAME = expected.table_name AND c.COLUMN_NAME = expected.column_name
        WHERE c.COLUMN_NAME IS NULL
      ) missing_cols");
    $usersDef = scalar("SELECT CONCAT(COLUMN_TYPE,'|',IS_NULLABLE,'|',CHARACTER_SET_NAME,'|',COLLATION_NAME) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='gridtest_hrms_partial' AND TABLE_NAME='hrms_users' AND COLUMN_NAME='grid_id'");
    return 'preexisting_omitted=' . ($listedUsers ? 'no' : 'yes')
        . ' reviewed_statements=' . $ran
        . ' still_missing=' . $stillMissing
        . ' users_grid=' . $usersDef
        . ' data=' . (preg_replace('/grid_columns=\d+ /', '', $before) === preg_replace('/grid_columns=\d+ /', '', $after) ? 'UNCHANGED' : 'CHANGED');
}

function incompatibleTest()
{
    query('DROP DATABASE IF EXISTS gridtest_defs');
    query('CREATE DATABASE gridtest_defs');
    query('CREATE TABLE gridtest_defs.hrms_users (id int NOT NULL, factor_user_id int DEFAULT NULL, grid_id varchar(20) DEFAULT NULL)');
    $status = scalar("SELECT CASE
        WHEN DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES'
         AND CHARACTER_SET_NAME IN ('utf8','utf8mb3')
         AND COLLATION_NAME IN ('utf8_unicode_ci','utf8mb3_unicode_ci') THEN 'compatible'
        ELSE 'INCOMPATIBLE'
      END
      FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA='gridtest_defs' AND TABLE_NAME='hrms_users' AND COLUMN_NAME='grid_id'");
    $after = scalar("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='gridtest_defs' AND TABLE_NAME='hrms_users' AND COLUMN_NAME='grid_id'");
    query('DROP DATABASE IF EXISTS gridtest_defs');
    return $status . ' left_as=' . $after;
}

function snapshot($schema)
{
    $grid = scalar("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='{$schema}' AND (COLUMN_NAME='grid_id' OR COLUMN_NAME LIKE '%\\_grid\\_id')");
    $tables = scalar("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='{$schema}'");
    $parts = array($schema, 'tables=' . $tables, 'grid_columns=' . $grid);
    $checks = array(
        'gridtest_hrms' => array(
            "SELECT CONCAT('users:', COUNT(*), ':', IFNULL(SUM(id),0), ':', IFNULL(SUM(IFNULL(factor_user_id,0)),0)) FROM gridtest_hrms.hrms_users",
            "SELECT CONCAT('messages:', COUNT(*), ':', IFNULL(SUM(id),0)) FROM gridtest_hrms.hrms_messages",
            "SELECT CONCAT('msg:', COUNT(*), ':', IFNULL(SUM(id),0)) FROM gridtest_hrms.msg_messages",
        ),
        'gridtest_hrms_partial' => array(
            "SELECT CONCAT('users:', COUNT(*), ':', IFNULL(SUM(id),0), ':', IFNULL(SUM(IFNULL(factor_user_id,0)),0)) FROM gridtest_hrms_partial.hrms_users",
            "SELECT CONCAT('messages:', COUNT(*), ':', IFNULL(SUM(id),0)) FROM gridtest_hrms_partial.hrms_messages",
        ),
        'gridtest_inventory' => array(
            "SELECT CONCAT('ledger:', COUNT(*), ':', IFNULL(SUM(id),0)) FROM gridtest_inventory.inventory_stock_ledger",
            "SELECT CONCAT('employees:', COUNT(*), ':', IFNULL(SUM(id),0)) FROM gridtest_inventory.inventory_employees",
            "SELECT CONCAT('balances:', COUNT(*), ':', IFNULL(SUM(quantity_on_hand),0)) FROM gridtest_inventory.inventory_stock_balances",
        ),
        'gridtest_tracking' => array(
            "SELECT CONCAT('points:', COUNT(*), ':', IFNULL(SUM(id),0)) FROM gridtest_tracking.tracking_location_points",
            "SELECT CONCAT('sessions:', COUNT(*), ':', IFNULL(SUM(id),0)) FROM gridtest_tracking.tracking_sessions",
        ),
        'gridtest_attendance' => array(
            "SELECT CONCAT('events:', COUNT(*), ':', IFNULL(SUM(id),0), ':', IFNULL(SUM(user_id),0)) FROM gridtest_attendance.attendance_events",
            "SELECT CONCAT('columns:', COUNT(*)) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='gridtest_attendance'",
        ),
    );
    if (isset($checks[$schema])) {
        foreach ($checks[$schema] as $sql) {
            $parts[] = scalar($sql);
        }
    }
    return implode(' ', $parts);
}

function shellMysql($path)
{
    global $mysql;
    $command = '"' . $mysql . '" -uroot -pmysql --default-character-set=utf8 < "' . $path . '" 2>&1';
    $output = shell_exec('cmd /c ' . $command);
    return (string) $output;
}

function query($sql)
{
    global $mysql;
    $file = getenv('LOCALAPPDATA') . '\\Temp\\grid_sql_test\\one.sql';
    file_put_contents($file, $sql . ";\n");
    $command = '"' . $mysql . '" -uroot -pmysql --default-character-set=utf8 < "' . $file . '" 2>&1';
    $output = shell_exec('cmd /c ' . $command);
    if (strpos((string) $output, 'ERROR') !== false) {
        fwrite(STDERR, $output . PHP_EOL);
        exit(1);
    }
}

function queryRows($sql)
{
    global $mysql;
    $file = getenv('LOCALAPPDATA') . '\\Temp\\grid_sql_test\\rows.sql';
    file_put_contents($file, $sql . ";\n");
    $command = '"' . $mysql . '" -uroot -pmysql -N --default-character-set=utf8 < "' . $file . '" 2>&1';
    $output = shell_exec('cmd /c ' . $command);
    $rows = array();
    foreach (preg_split('/\r\n|\n|\r/', trim((string) $output)) as $line) {
        if ($line === '' || strpos($line, 'Warning') !== false) {
            continue;
        }
        if (strpos($line, 'ERROR') !== false) {
            fwrite(STDERR, $output . PHP_EOL);
            exit(1);
        }
        $rows[] = explode("\t", $line);
    }
    return $rows;
}

function scalar($sql)
{
    $rows = queryRows($sql);
    return isset($rows[0][0]) ? $rows[0][0] : '';
}
