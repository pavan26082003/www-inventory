<?php

require dirname(__DIR__) . '/app/Services/Grid/GridColumnMap.php';

$databases = array(
    'hrms_db' => App\Services\Grid\GridColumnMap::hrms(),
    'inventory_db' => App\Services\Grid\GridColumnMap::inventory(),
    'tracking_db' => App\Services\Grid\GridColumnMap::tracking(),
    'messaging_db' => App\Services\Grid\GridColumnMap::messaging(),
);
$indexes = App\Services\Grid\GridColumnMap::secondaryIndexes();
$varByDb = array(
    'hrms_db' => '@hrms_db',
    'inventory_db' => '@inventory_db',
    'tracking_db' => '@tracking_db',
    'messaging_db' => '@messaging_db',
);
$colSql = 'varchar(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL';
$lines = array();
$lines[] = '-- Module GRID companion columns only.';
$lines[] = '-- MySQL 5.7.44 / phpMyAdmin. Rerunnable. Schema only. No data updates.';
$lines[] = '-- DDL commits implicitly. This script is not one transaction and is not reversible by ROLLBACK.';
$lines[] = '-- factor_db / factor_db2 is not modified. attendance_db is not modified.';
$lines[] = '-- A missing or incompatible Factor users.grid_id column is reported and is not corrected.';
$lines[] = '-- Required privileges: ALTER, CREATE, INDEX, SELECT on the module schemas';
$lines[] = '-- and SELECT on information_schema.';
$lines[] = '';
$lines[] = "-- Read-only label for the existing Factor schema. This name is never used in ALTER.";
$lines[] = "SET @factor_db = 'factor_db2';";
$lines[] = "SET @hrms_db = 'hrms_db';";
$lines[] = "SET @inventory_db = 'inventory_db';";
$lines[] = "SET @tracking_db = 'tracking_db';";
$lines[] = "SET @messaging_db = 'messaging_db';";
$lines[] = "SET @grid_abort = '';";
$lines[] = "SET @grid_missing = '';";
$lines[] = "SET @grid_incompatible = '';";
$lines[] = '';
$lines[] = "SELECT 'GRID module migration starting. Factor and attendance are excluded.' AS grid_migration_note, NOW() AS started_at;";
$lines[] = 'SELECT @hrms_db AS hrms_db, @inventory_db AS inventory_db, @tracking_db AS tracking_db, @messaging_db AS messaging_db;';
$lines[] = "SET @grid_abort = IF(@hrms_db REGEXP '^[A-Za-z0-9_]+$' AND @inventory_db REGEXP '^[A-Za-z0-9_]+$' AND @tracking_db REGEXP '^[A-Za-z0-9_]+$' AND @messaging_db REGEXP '^[A-Za-z0-9_]+$', '', 'module schema names must match [A-Za-z0-9_]+');";
$lines[] = 'SELECT CASE';
$lines[] = "  WHEN (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @factor_db AND TABLE_NAME = 'users' AND COLUMN_NAME = 'grid_id' AND DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci')) = 1 THEN 'Factor users.grid_id is present and was not modified'";
$lines[] = "  WHEN (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @factor_db AND TABLE_NAME = 'users' AND COLUMN_NAME = 'grid_id') = 0 THEN 'REPORT ONLY: Factor users.grid_id is missing. This script does not add it.'";
$lines[] = "  ELSE 'REPORT ONLY: Factor users.grid_id is incompatible. This script does not change it.'";
$lines[] = 'END AS factor_grid_schema_report;';

foreach ($databases as $dbName => $tables) {
    $var = $varByDb[$dbName];
    $lines[] = '';
    $lines[] = '-- preflight ' . $dbName;
    $lines[] = 'SET @grid_schema_exists = (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ' . $var . ');';
    $lines[] = 'SELECT IF(@grid_schema_exists = 1, CONCAT(' . $var . ", ' schema present'), CONCAT('SKIP optional schema ', " . $var . ')) AS grid_migration_note;';
    foreach ($tables as $table => $pairs) {
        $lines[] = 'SET @grid_table_exists = IF(@grid_schema_exists = 1, (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ' . $var . ' AND TABLE_NAME = ' . sqlStr($table) . '), 1);';
        $lines[] = 'SET @grid_missing = IF(@grid_schema_exists = 1 AND @grid_table_exists = 0, CONCAT(@grid_missing, ' . sqlStr(' ' . $dbName . '.' . $table) . '), @grid_missing);';
        foreach ($pairs as $numeric => $grid) {
            $lines[] = 'SET @grid_source_exists = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ' . $var . ' AND TABLE_NAME = ' . sqlStr($table) . ' AND COLUMN_NAME = ' . sqlStr($numeric) . '), 1);';
            $lines[] = 'SET @grid_missing = IF(@grid_source_exists = 0, CONCAT(@grid_missing, ' . sqlStr(' ' . $dbName . '.' . $table . '.' . $numeric) . '), @grid_missing);';
            $lines[] = 'SET @grid_companion_bad = IF(@grid_schema_exists = 1 AND @grid_table_exists = 1, (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ' . $var . ' AND TABLE_NAME = ' . sqlStr($table) . ' AND COLUMN_NAME = ' . sqlStr($grid) . " AND NOT (DATA_TYPE = 'varchar' AND CHARACTER_MAXIMUM_LENGTH >= 100 AND IS_NULLABLE = 'YES' AND CHARACTER_SET_NAME IN ('utf8', 'utf8mb3') AND COLLATION_NAME IN ('utf8_unicode_ci', 'utf8mb3_unicode_ci'))), 0);";
            $lines[] = 'SET @grid_incompatible = IF(@grid_companion_bad > 0, CONCAT(@grid_incompatible, ' . sqlStr(' ' . $dbName . '.' . $table . '.' . $grid) . '), @grid_incompatible);';
        }
    }
}

$lines[] = '';
$lines[] = "SET @grid_abort = IF(@grid_abort = '' AND @grid_missing = '', '', IF(@grid_abort <> '', @grid_abort, CONCAT('missing required tables:', @grid_missing)));";
$lines[] = "SET @grid_abort = IF(@grid_abort = '' AND @grid_incompatible = '', '', IF(@grid_abort <> '', @grid_abort, CONCAT('incompatible companion columns:', @grid_incompatible)));";
$lines[] = "SELECT IF(@grid_abort = '', 'preflight passed', CONCAT('STOP ', @grid_abort)) AS grid_preflight;";
$lines[] = "SET @grid_sql = IF(@grid_abort = '', 'SELECT 1', 'SELECT `GRID_MIGRATION_ABORTED` FROM `__grid_migration_abort`');";
$lines[] = 'PREPARE grid_stmt FROM @grid_sql;';
$lines[] = 'EXECUTE grid_stmt;';
$lines[] = 'DEALLOCATE PREPARE grid_stmt;';
$lines[] = '';
$lines[] = '-- Module companion columns. Factor is not a target of these statements.';
foreach ($databases as $dbName => $tables) {
    $var = $varByDb[$dbName];
    $lines[] = '';
    $lines[] = '-- ' . $dbName;
    foreach ($tables as $table => $pairs) {
        foreach ($pairs as $numeric => $grid) {
            $lines[] = 'SET @grid_sql = (';
            $lines[] = '  SELECT IF(';
            $lines[] = "    @grid_abort = ''";
            $lines[] = '    AND (SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ' . $var . ') = 1';
            $lines[] = '    AND (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ' . $var . ' AND TABLE_NAME = ' . sqlStr($table) . ') = 1';
            $lines[] = '    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ' . $var . ' AND TABLE_NAME = ' . sqlStr($table) . ' AND COLUMN_NAME = ' . sqlStr($grid) . ') = 0';
            $lines[] = '    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ' . $var . ' AND TABLE_NAME = ' . sqlStr($table) . ' AND COLUMN_NAME = ' . sqlStr($numeric) . ') = 1,';
            $lines[] = "    CONCAT('ALTER TABLE `', {$var}, '`.`{$table}` ADD COLUMN `{$grid}` {$colSql}'),";
            $lines[] = "    'SELECT ''skip {$dbName}.{$table}.{$grid}'' AS grid_migration_note'";
            $lines[] = '  )';
            $lines[] = ');';
            $lines[] = 'PREPARE grid_stmt FROM @grid_sql;';
            $lines[] = 'EXECUTE grid_stmt;';
            $lines[] = 'DEALLOCATE PREPARE grid_stmt;';
        }
    }
}

$lines[] = '';
$lines[] = '-- Non-unique companion indexes. Multiple rows may share one GRID ID.';
foreach ($indexes as $dbName => $tables) {
    $var = $varByDb[$dbName];
    foreach ($tables as $table => $column) {
        $index = 'idx_' . $table . '_' . $column;
        if (strlen($index) > 60) {
            $index = 'idx_' . substr(md5($table . '.' . $column), 0, 20);
        }
        $lines[] = 'SET @grid_sql = (';
        $lines[] = '  SELECT IF(';
        $lines[] = "    @grid_abort = ''";
        $lines[] = '    AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ' . $var . ' AND TABLE_NAME = ' . sqlStr($table) . ' AND COLUMN_NAME = ' . sqlStr($column) . ') = 1';
        $lines[] = '    AND (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ' . $var . ' AND TABLE_NAME = ' . sqlStr($table) . ' AND INDEX_NAME = ' . sqlStr($index) . ') = 0,';
        $lines[] = "    CONCAT('ALTER TABLE `', {$var}, '`.`{$table}` ADD INDEX `{$index}` (`{$column}`)'),";
        $lines[] = "    'SELECT ''skip index {$dbName}.{$table}.{$index}'' AS grid_migration_note'";
        $lines[] = '  )';
        $lines[] = ');';
        $lines[] = 'PREPARE grid_stmt FROM @grid_sql;';
        $lines[] = 'EXECUTE grid_stmt;';
        $lines[] = 'DEALLOCATE PREPARE grid_stmt;';
    }
}

$lines[] = '';
$lines[] = 'SELECT TABLE_SCHEMA, TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLLATION_NAME';
$lines[] = 'FROM information_schema.COLUMNS';
$lines[] = 'WHERE TABLE_SCHEMA IN (@hrms_db, @inventory_db, @tracking_db, @messaging_db)';
$lines[] = '  AND (COLUMN_NAME = \'grid_id\' OR COLUMN_NAME LIKE \'%\\_grid\\_id\')';
$lines[] = 'ORDER BY TABLE_SCHEMA, TABLE_NAME, COLUMN_NAME;';
$lines[] = "SELECT 'factor database was not modified' AS grid_migration_note;";
$lines[] = "SELECT 'attendance_db was not modified' AS grid_migration_note;";
$lines[] = "SELECT 'GRID module migration finished. Population is performed by the application sync, not by this file.' AS grid_migration_note, NOW() AS finished_at;";
$lines[] = '';

$path = dirname(__DIR__) . '/database/GRID_ID_SERVER_MIGRATION.sql';
file_put_contents($path, implode("\n", $lines));
echo "wrote {$path} bytes=" . filesize($path) . " lines=" . count($lines) . PHP_EOL;

$map = array();
$map[] = '# Module GRID companion columns';
$map[] = '';
$map[] = 'Factor is not altered. `attendance_db` is not altered. Each companion is nullable `varchar(100)` and stores the GRID ID of the numeric Factor user in the source column.';
$map[] = '';
$map[] = '| Database | Table | Numeric Factor column | Companion column |';
$map[] = '| --- | --- | --- | --- |';
foreach ($databases as $dbName => $tables) {
    foreach ($tables as $table => $pairs) {
        foreach ($pairs as $numeric => $grid) {
            $map[] = '| ' . $dbName . ' | ' . $table . ' | ' . $numeric . ' | ' . $grid . ' |';
        }
    }
}
$map[] = '';
$map[] = 'Non-unique indexes: `hrms_users.grid_id`, `inventory_employees.grid_id`, `tracking_subjects.grid_id`, `msg_directory_profiles.grid_id`.';
$map[] = '';
file_put_contents(dirname(__DIR__) . '/docs/grid_identity/COLUMN_MAPPING.md', implode("\n", $map));

function sqlStr($value)
{
    return "'" . str_replace("'", "''", $value) . "'";
}
