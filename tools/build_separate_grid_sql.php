<?php

/**
 * Local generator. Reads the uploaded production dumps and writes four
 * independent SQL files. Not a production application file.
 */

$downloads = 'C:\\Users\\ADMIN\\Downloads';
$dumps = array(
    'hrms_db' => $downloads . '\\hrms_db (26).sql',
    'inventory_db' => $downloads . '\\inventory_db (7).sql',
    'tracking_db' => $downloads . '\\tracking_db (2).sql',
    'attendance_db' => $downloads . '\\attendance_db (10).sql',
);

require dirname(__DIR__) . '/app/Services/Grid/GridColumnMap.php';

$schemas = array();
foreach ($dumps as $name => $path) {
    if (!is_file($path)) {
        fwrite(STDERR, "missing dump {$path}\n");
        exit(1);
    }
    $schemas[$name] = parseDump($path);
    echo $name . ' tables=' . count($schemas[$name]['tables']) . ' bytes=' . filesize($path) . PHP_EOL;
}

$outDir = $downloads . '\\GRID_ID_SEPARATE_SQL';
if (!is_dir($outDir) && !mkdir($outDir, 0777, true)) {
    fwrite(STDERR, "cannot create {$outDir}\n");
    exit(1);
}

$hrmsMap = \App\Services\Grid\GridColumnMap::hrms();
$inventoryMap = \App\Services\Grid\GridColumnMap::inventory();
$trackingMap = \App\Services\Grid\GridColumnMap::tracking();
$indexes = \App\Services\Grid\GridColumnMap::secondaryIndexes();

$report = array();
$report[] = writeModule(
    $outDir . '\\01_HRMS_GRID_ID_UPDATE.sql',
    'hrms_db',
    $schemas['hrms_db'],
    $hrmsMap,
    isset($indexes['hrms_db']) ? $indexes['hrms_db'] : array(),
    isset($indexes['messaging_db']) ? $indexes['messaging_db'] : array()
);
$report[] = writeModule(
    $outDir . '\\02_INVENTORY_GRID_ID_UPDATE.sql',
    'inventory_db',
    $schemas['inventory_db'],
    $inventoryMap,
    isset($indexes['inventory_db']) ? $indexes['inventory_db'] : array(),
    array()
);
$report[] = writeModule(
    $outDir . '\\03_TRACKING_GRID_ID_UPDATE.sql',
    'tracking_db',
    $schemas['tracking_db'],
    $trackingMap,
    isset($indexes['tracking_db']) ? $indexes['tracking_db'] : array(),
    array()
);
$report[] = writeAttendance($outDir . '\\04_ATTENDANCE_GRID_ID_CHECK.sql', $schemas['attendance_db']);

file_put_contents($outDir . '\\SCHEMA_COMPARISON.txt', implode("\n", $report) . "\n");
echo "wrote {$outDir}\n";

function writeModule($path, $database, array $schema, array $map, array $primaryIndexes, array $extraIndexes)
{
    $indexes = $primaryIndexes + $extraIndexes;
    $accepted = array();
    $notes = array();
    $notes[] = '## ' . $database;
    $notes[] = 'dump tables: ' . count($schema['tables']);
    $notes[] = 'dump grid columns: ' . count(gridColumns($schema));

    foreach ($map as $table => $pairs) {
        if (!isset($schema['tables'][$table])) {
            $notes[] = 'SKIP missing table ' . $database . '.' . $table;
            continue;
        }
        $keep = array();
        foreach ($pairs as $source => $grid) {
            if (!isset($schema['tables'][$table]['columns'][$source])) {
                $notes[] = 'SKIP missing source ' . $database . '.' . $table . '.' . $source;
                continue;
            }
            if (isset($schema['tables'][$table]['columns'][$grid])) {
                $notes[] = 'DUMP ALREADY HAS ' . $database . '.' . $table . '.' . $grid;
            }
            $keep[$source] = $grid;
        }
        if ($keep) {
            $accepted[$table] = $keep;
        }
    }

    $identityHits = identityColumns($schema);
    foreach ($identityHits as $hit) {
        $table = $hit['table'];
        $column = $hit['column'];
        $mapped = isset($accepted[$table]) && array_key_exists($column, $accepted[$table]);
        if (!$mapped && isset($map[$table]) && array_key_exists($column, $map[$table])) {
            $mapped = true;
        }
        if (!$mapped) {
            $notes[] = 'UNMAPPED identity-like column ' . $database . '.' . $table . '.' . $column . ' ' . $hit['type'];
        }
    }

    $lines = array();
    $lines[] = '-- ' . basename($path);
    $lines[] = '-- Target database: ' . $database;
    $lines[] = '-- Source dump inspected: ' . $schema['file'] . ' (' . count($schema['tables']) . ' tables, ' . count(gridColumns($schema)) . ' existing GRID columns).';
    $lines[] = '-- MySQL 5.7.44 / phpMyAdmin 4.4.15. Ordinary SQL only. No prepared statements.';
    $lines[] = '-- This file does not read or modify any Factor database.';
    $lines[] = '-- Additive schema only. Existing rows, numeric IDs, and any GRID value already stored are left unchanged.';
    $lines[] = '--';
    $lines[] = '-- Part 1 is read-only. Run it first when a previous import may have added some columns.';
    $lines[] = '-- The review_then_execute_separately column returns text. It does not change the database.';
    $lines[] = '-- Copy those rows, review them, and execute that text only if Part 2 cannot be imported as a whole.';
    $lines[] = '--';
    $lines[] = '-- Part 2 matches this dump, which has none of these GRID columns.';
    $lines[] = '-- Do not import Part 2 when Part 1 shows a required GRID column already present or incompatible.';
    $lines[] = '-- A duplicate-column error means stop. Re-run Part 1 and execute only the statements it still lists.';
    $lines[] = '-- These static ALTER statements are not automatically rerunnable on MySQL 5.7.';
    $lines[] = '';
    $lines[] = 'SELECT \'GRID preflight ' . $database . '\' AS grid_note, DATABASE() AS selected_database, NOW() AS checked_at;';
    $lines[] = '';
    $lines[] = '-- Required tables from the inspected dump.';
    $lines[] = 'SELECT expected.table_name,';
    $lines[] = '       IF(t.TABLE_NAME IS NULL, \'MISSING TABLE\', \'present\') AS table_status';
    $lines[] = 'FROM (';
    $lines[] = unionTables(array_keys($accepted));
    $lines[] = ') expected';
    $lines[] = 'LEFT JOIN information_schema.TABLES t';
    $lines[] = '  ON t.TABLE_SCHEMA = ' . sqlStr($database);
    $lines[] = ' AND t.TABLE_NAME = expected.table_name';
    $lines[] = 'ORDER BY expected.table_name;';
    $lines[] = '';
    $lines[] = '-- Source identity columns that must already exist. No companion is added for a missing source.';
    $lines[] = 'SELECT expected.table_name, expected.column_name,';
    $lines[] = '       IF(c.COLUMN_NAME IS NULL, \'MISSING SOURCE COLUMN\', c.COLUMN_TYPE) AS source_status';
    $lines[] = 'FROM (';
    $lines[] = unionPairs($accepted, false);
    $lines[] = ') expected';
    $lines[] = 'LEFT JOIN information_schema.COLUMNS c';
    $lines[] = '  ON c.TABLE_SCHEMA = ' . sqlStr($database);
    $lines[] = ' AND c.TABLE_NAME = expected.table_name';
    $lines[] = ' AND c.COLUMN_NAME = expected.column_name';
    $lines[] = 'ORDER BY expected.table_name, expected.column_name;';
    $lines[] = '';
    $lines[] = '-- GRID columns already on the server, including any partial earlier attempt.';
    $lines[] = 'SELECT c.TABLE_NAME, c.COLUMN_NAME, c.COLUMN_TYPE, c.IS_NULLABLE, c.CHARACTER_SET_NAME, c.COLLATION_NAME,';
    $lines[] = '       CASE';
    $lines[] = '         WHEN c.DATA_TYPE = \'varchar\' AND c.CHARACTER_MAXIMUM_LENGTH >= 100 AND c.IS_NULLABLE = \'YES\'';
    $lines[] = '          AND c.CHARACTER_SET_NAME IN (\'utf8\', \'utf8mb3\')';
    $lines[] = '          AND c.COLLATION_NAME IN (\'utf8_unicode_ci\', \'utf8mb3_unicode_ci\') THEN \'compatible\'';
    $lines[] = '         ELSE \'INCOMPATIBLE — do not alter automatically\'';
    $lines[] = '       END AS definition_status';
    $lines[] = 'FROM information_schema.COLUMNS c';
    $lines[] = 'JOIN (';
    $lines[] = unionPairs($accepted, true);
    $lines[] = ') expected';
    $lines[] = '  ON expected.table_name = c.TABLE_NAME';
    $lines[] = ' AND expected.column_name = c.COLUMN_NAME';
    $lines[] = 'WHERE c.TABLE_SCHEMA = ' . sqlStr($database);
    $lines[] = 'ORDER BY c.TABLE_NAME, c.COLUMN_NAME;';
    $lines[] = '';
    $lines[] = '-- Missing GRID columns. Copy alter_sql, review it, and run it separately. This SELECT changes nothing.';
    $lines[] = 'SELECT expected.table_name, expected.column_name AS missing_grid_column,';
    $lines[] = '       CONCAT(';
    $lines[] = '         \'ALTER TABLE `' . $database . '`.`\', expected.table_name, \'` ADD COLUMN `\', expected.column_name,';
    $lines[] = '         \'` VARCHAR(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL;\') AS review_then_execute_separately';
    $lines[] = 'FROM (';
    $lines[] = unionPairs($accepted, true);
    $lines[] = ') expected';
    $lines[] = 'LEFT JOIN information_schema.COLUMNS c';
    $lines[] = '  ON c.TABLE_SCHEMA = ' . sqlStr($database);
    $lines[] = ' AND c.TABLE_NAME = expected.table_name';
    $lines[] = ' AND c.COLUMN_NAME = expected.column_name';
    $lines[] = 'WHERE c.COLUMN_NAME IS NULL';
    $lines[] = 'ORDER BY expected.table_name, expected.column_name;';
    $lines[] = '';
    if ($indexes) {
        $lines[] = '-- Lookup indexes. Non-unique. The same GRID ID may appear on many rows.';
        $lines[] = 'SELECT expected.table_name, expected.index_name,';
        $lines[] = '       IF(s.INDEX_NAME IS NULL, \'missing\', \'present\') AS index_status';
        $lines[] = 'FROM (';
        $lines[] = unionIndexes($accepted, $indexes);
        $lines[] = ') expected';
        $lines[] = 'LEFT JOIN information_schema.STATISTICS s';
        $lines[] = '  ON s.TABLE_SCHEMA = ' . sqlStr($database);
        $lines[] = ' AND s.TABLE_NAME = expected.table_name';
        $lines[] = ' AND s.INDEX_NAME = expected.index_name';
        $lines[] = 'GROUP BY expected.table_name, expected.index_name, s.INDEX_NAME';
        $lines[] = 'ORDER BY expected.table_name;';
        $lines[] = '';
        $lines[] = 'SELECT expected.table_name, expected.index_name,';
        $lines[] = '       CONCAT(';
        $lines[] = '         \'ALTER TABLE `' . $database . '`.`\', expected.table_name, \'` ADD INDEX `\', expected.index_name,';
        $lines[] = '         \'` (`\', expected.column_name, \'`);\') AS review_then_execute_separately';
        $lines[] = 'FROM (';
        $lines[] = unionIndexes($accepted, $indexes);
        $lines[] = ') expected';
        $lines[] = 'LEFT JOIN information_schema.STATISTICS s';
        $lines[] = '  ON s.TABLE_SCHEMA = ' . sqlStr($database);
        $lines[] = ' AND s.TABLE_NAME = expected.table_name';
        $lines[] = ' AND s.INDEX_NAME = expected.index_name';
        $lines[] = 'WHERE s.INDEX_NAME IS NULL';
        $lines[] = 'GROUP BY expected.table_name, expected.index_name, expected.column_name';
        $lines[] = 'ORDER BY expected.table_name;';
        $lines[] = '';
    }
    $lines[] = '-- End of read-only preflight.';
    $lines[] = '-- Part 2 below is the static migration for a database that matches the uploaded dump.';
    $lines[] = '';

    foreach ($accepted as $table => $pairs) {
        $adds = array();
        foreach ($pairs as $source => $grid) {
            $adds[] = '  ADD COLUMN `' . $grid . '` VARCHAR(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL';
            $notes[] = 'ADD ' . $database . '.' . $table . '.' . $grid . ' for ' . $source . ' ' . $schema['tables'][$table]['columns'][$source];
        }
        $lines[] = 'ALTER TABLE `' . $database . '`.`' . $table . '`';
        $lines[] = implode(",\n", $adds) . ';';
        $lines[] = '';
    }
    foreach ($indexes as $table => $column) {
        if (!isset($accepted[$table])) {
            $notes[] = 'SKIP index, table not in accepted map ' . $table;
            continue;
        }
        $index = indexName($table, $column);
        $lines[] = 'ALTER TABLE `' . $database . '`.`' . $table . '`';
        $lines[] = '  ADD INDEX `' . $index . '` (`' . $column . '`);';
        $lines[] = '';
        $notes[] = 'INDEX ' . $database . '.' . $table . '.' . $index;
    }
    $lines[] = 'SELECT \'GRID columns after static migration\' AS grid_note;';
    $lines[] = 'SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, CHARACTER_SET_NAME, COLLATION_NAME';
    $lines[] = 'FROM information_schema.COLUMNS';
    $lines[] = 'WHERE TABLE_SCHEMA = ' . sqlStr($database);
    $lines[] = '  AND (COLUMN_NAME = \'grid_id\' OR COLUMN_NAME LIKE \'%\\_grid\\_id\')';
    $lines[] = 'ORDER BY TABLE_NAME, COLUMN_NAME;';
    $lines[] = '';

    file_put_contents($path, implode("\n", $lines));
    $notes[] = 'file ' . $path . ' bytes ' . filesize($path);
    return implode("\n", $notes);
}

function writeAttendance($path, array $schema)
{
    $notes = array();
    $notes[] = '## attendance_db';
    $notes[] = 'dump tables: ' . count($schema['tables']);
    $grids = gridColumns($schema);
    $notes[] = 'dump grid columns: ' . count($grids);
    $identity = identityColumns($schema);
    foreach ($identity as $hit) {
        $notes[] = 'attendance identity-like ' . $hit['table'] . '.' . $hit['column'] . ' ' . $hit['type'];
    }
    $userish = array();
    foreach ($schema['tables'] as $table => $info) {
        foreach ($info['columns'] as $column => $type) {
            if (preg_match('/user|employee|factor|grid/i', $column)) {
                $userish[] = $table . '.' . $column . ' ' . $type;
            }
        }
    }
    foreach ($userish as $line) {
        $notes[] = 'attendance userish ' . $line;
    }

    $lines = array();
    $lines[] = '-- 04_ATTENDANCE_GRID_ID_CHECK.sql';
    $lines[] = '-- Target database: attendance_db';
    $lines[] = '-- Read-only verification. This file has no ALTER, UPDATE, INSERT, DELETE, DROP, or TRUNCATE.';
    $lines[] = '-- Attendance keeps local user IDs and HRMS employee references.';
    $lines[] = '-- HRMS resolves a Factor GRID ID from hrms_db.hrms_users.factor_user_id and hrms_users.grid_id.';
    $lines[] = '-- This file does not read or modify Factor, and it does not modify attendance.';
    $lines[] = '-- Dump inspected: ' . $schema['file'] . ' (' . count($schema['tables']) . ' tables, ' . count($grids) . ' GRID columns).';
    $lines[] = '';
    $lines[] = 'SELECT \'attendance GRID check\' AS grid_note, DATABASE() AS selected_database, NOW() AS checked_at;';
    $lines[] = '';
    $lines[] = 'SELECT COUNT(*) AS attendance_table_count';
    $lines[] = 'FROM information_schema.TABLES';
    $lines[] = 'WHERE TABLE_SCHEMA = \'attendance_db\';';
    $lines[] = '';
    $lines[] = 'SELECT TABLE_NAME';
    $lines[] = 'FROM information_schema.TABLES';
    $lines[] = 'WHERE TABLE_SCHEMA = \'attendance_db\'';
    $lines[] = 'ORDER BY TABLE_NAME;';
    $lines[] = '';
    $lines[] = '-- Any GRID companion already stored. Expected result: no rows.';
    $lines[] = 'SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, CHARACTER_SET_NAME, COLLATION_NAME';
    $lines[] = 'FROM information_schema.COLUMNS';
    $lines[] = 'WHERE TABLE_SCHEMA = \'attendance_db\'';
    $lines[] = '  AND (COLUMN_NAME = \'grid_id\' OR COLUMN_NAME LIKE \'%\\_grid\\_id\' OR COLUMN_NAME LIKE \'%grid%\')';
    $lines[] = 'ORDER BY TABLE_NAME, COLUMN_NAME;';
    $lines[] = '';
    $lines[] = '-- Factor identity column names. Expected result: no rows.';
    $lines[] = 'SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE';
    $lines[] = 'FROM information_schema.COLUMNS';
    $lines[] = 'WHERE TABLE_SCHEMA = \'attendance_db\'';
    $lines[] = '  AND (COLUMN_NAME = \'factor_user_id\'';
    $lines[] = '    OR COLUMN_NAME = \'main_user_id\'';
    $lines[] = '    OR COLUMN_NAME LIKE \'%\\_factor\\_user\\_id\')';
    $lines[] = 'ORDER BY TABLE_NAME, COLUMN_NAME;';
    $lines[] = '';
    $lines[] = '-- Local attendance and HRMS employee references. These stay unchanged.';
    $lines[] = 'SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_KEY';
    $lines[] = 'FROM information_schema.COLUMNS';
    $lines[] = 'WHERE TABLE_SCHEMA = \'attendance_db\'';
    $lines[] = '  AND (COLUMN_NAME = \'user_id\'';
    $lines[] = '    OR COLUMN_NAME LIKE \'%\\_user\\_id\'';
    $lines[] = '    OR COLUMN_NAME LIKE \'%employee%\')';
    $lines[] = 'ORDER BY TABLE_NAME, COLUMN_NAME;';
    $lines[] = '';
    $lines[] = 'SELECT \'attendance check finished. No schema or data changes were made.\' AS grid_note;';
    $lines[] = '';

    file_put_contents($path, implode("\n", $lines));
    $notes[] = 'file ' . $path . ' bytes ' . filesize($path);
    return implode("\n", $notes);
}

function unionTables(array $tables)
{
    $rows = array();
    foreach ($tables as $table) {
        $rows[] = '  SELECT ' . sqlStr($table) . ' AS table_name';
    }
    return implode("\n  UNION ALL\n", $rows);
}

function unionPairs(array $accepted, $gridSide)
{
    $rows = array();
    foreach ($accepted as $table => $pairs) {
        foreach ($pairs as $source => $grid) {
            $column = $gridSide ? $grid : $source;
            $rows[] = '  SELECT ' . sqlStr($table) . ' AS table_name, ' . sqlStr($column) . ' AS column_name';
        }
    }
    return implode("\n  UNION ALL\n", $rows);
}

function unionIndexes(array $accepted, array $indexes)
{
    $rows = array();
    foreach ($indexes as $table => $column) {
        if (!isset($accepted[$table])) {
            continue;
        }
        $rows[] = '  SELECT ' . sqlStr($table) . ' AS table_name, ' . sqlStr(indexName($table, $column)) . ' AS index_name, ' . sqlStr($column) . ' AS column_name';
    }
    if (!$rows) {
        $rows[] = '  SELECT \'\' AS table_name, \'\' AS index_name, \'\' AS column_name';
    }
    return implode("\n  UNION ALL\n", $rows);
}

function indexName($table, $column)
{
    $index = 'idx_' . $table . '_' . $column;
    if (strlen($index) > 60) {
        $index = 'idx_' . substr(md5($table . '.' . $column), 0, 20);
    }
    return $index;
}

function gridColumns(array $schema)
{
    $found = array();
    foreach ($schema['tables'] as $table => $info) {
        foreach ($info['columns'] as $column => $type) {
            if ($column === 'grid_id' || substr($column, -8) === '_grid_id' || strpos($column, 'grid') !== false) {
                $found[] = $table . '.' . $column;
            }
        }
    }
    return $found;
}

function identityColumns(array $schema)
{
    $found = array();
    foreach ($schema['tables'] as $table => $info) {
        foreach ($info['columns'] as $column => $type) {
            if ($column === 'factor_user_id'
                || $column === 'main_user_id'
                || $column === 'created_by'
                || substr($column, -8) === '_user_id'
                || substr($column, -12) === '_factor_user'
            ) {
                $found[] = array('table' => $table, 'column' => $column, 'type' => $type);
            }
        }
    }
    return $found;
}

function sqlStr($value)
{
    return '\'' . str_replace('\'', '\'\'', $value) . '\'';
}

function parseDump($path)
{
    $handle = fopen($path, 'rb');
    $tables = array();
    $current = null;
    while (($line = fgets($handle)) !== false) {
        if ($current === null) {
            if (preg_match('/^CREATE TABLE(?:\s+IF\s+NOT\s+EXISTS)?\s+`([^`]+)`\s*\(/i', $line, $match)) {
                $current = $match[1];
                $tables[$current] = array('columns' => array(), 'indexes' => array());
            }
            continue;
        }
        if (preg_match('/^\)\s*(ENGINE|\/\*\!)/', $line)) {
            $current = null;
            continue;
        }
        if (preg_match('/^\s*`([^`]+)`\s+(.+?),?\s*$/', $line, $match)) {
            $tables[$current]['columns'][$match[1]] = rtrim(trim($match[2]), ',');
            continue;
        }
        if (preg_match('/^\s*(PRIMARY KEY|UNIQUE KEY|KEY|INDEX|CONSTRAINT)\s+/i', $line)) {
            $tables[$current]['indexes'][] = trim($line);
        }
    }
    fclose($handle);
    return array('file' => $path, 'tables' => $tables);
}
