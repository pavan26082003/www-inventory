<?php
/**
 * Local Factor organization cutover.
 * Usage: php apply_hrms_factor_org_cutover.php hrms_schema factor_schema erp_schema
 * Does not set FOREIGN_KEY_CHECKS=0.
 * PHP 7.4 compatible.
 */

if ($argc < 4) {
    fwrite(STDERR, "Usage: php apply_hrms_factor_org_cutover.php hrms_schema factor_schema erp_schema\n");
    exit(1);
}

$hrms = preg_replace('/[^A-Za-z0-9_]/', '', $argv[1]);
$factor = preg_replace('/[^A-Za-z0-9_]/', '', $argv[2]);
$erp = preg_replace('/[^A-Za-z0-9_]/', '', $argv[3]);
$canonical = 'BR26W3Z5V8AD';
$articFoxBranches = array(
    'BH268666XV85',
    'BH2694RPE5FP',
    'BH26DLHS95Z5',
    'BH26E6Y2K6KY',
    'BH26NDX76FG5',
);
$demoBranches = array(
    'BH26HCTTGVD9',
    'BH26P69MFU8F',
    'BH26T7XE7Z2F',
    'BH26S39BAKRY',
    'BH268L9CARPF',
);

mysqli_report(MYSQLI_REPORT_OFF);
$mysqli = new mysqli('127.0.0.1', 'root', 'mysql', '', 3306);
if ($mysqli->connect_errno) {
    fwrite(STDERR, "MySQL connection failed\n");
    exit(1);
}
$mysqli->set_charset('utf8mb4');

$log = array();
function run($mysqli, $sql, array &$log)
{
    $log[] = $sql;
    if (!$mysqli->query($sql)) {
        fwrite(STDERR, "SQL failed: " . $mysqli->error . "\n" . $sql . "\n");
        exit(1);
    }
}

function qident($name)
{
    return '`' . str_replace('`', '``', $name) . '`';
}

function scalar($mysqli, $sql)
{
    $result = $mysqli->query($sql);
    if (!$result) {
        fwrite(STDERR, $mysqli->error . "\n" . $sql . "\n");
        exit(1);
    }
    $row = $result->fetch_row();
    return $row ? $row[0] : null;
}

echo "Employees before " . scalar($mysqli, "SELECT COUNT(*) FROM " . qident($hrms) . ".hrms_users WHERE brand_id=203 AND user_type='employee'") . "\n";
echo "Attendance before " . scalar($mysqli, "SELECT COUNT(*) FROM " . qident($hrms) . ".hrms_daily_attendance WHERE brand_id=203") . "\n";

$parents = scalar($mysqli, "SELECT COUNT(*) FROM " . qident($factor) . ".branches WHERE id IN ('" . implode("','", $articFoxBranches) . "') AND brand_id='Artic-Fox-Code'");
if ((int) $parents !== 5) {
    fwrite(STDERR, "Expected 5 Artic Fox branches with parent Artic-Fox-Code, found {$parents}\n");
    exit(1);
}

foreach ($articFoxBranches as $branchId) {
    run($mysqli, "UPDATE " . qident($factor) . ".branches SET brand_id='{$canonical}' WHERE id='" . $mysqli->real_escape_string($branchId) . "' AND brand_id='Artic-Fox-Code'", $log);
}

$viewSql = array();
$viewResult = $mysqli->query("SELECT TABLE_NAME FROM information_schema.VIEWS WHERE TABLE_SCHEMA='" . $mysqli->real_escape_string($hrms) . "'");
while ($viewResult && ($view = $viewResult->fetch_assoc())) {
    $name = $view['TABLE_NAME'];
    $created = $mysqli->query('SHOW CREATE VIEW ' . qident($hrms) . '.' . qident($name));
    $row = $created ? $created->fetch_assoc() : null;
    $create = $row ? (string) ($row['Create View'] ?? '') : '';
    if ($create === '') {
        fwrite(STDERR, "Could not read view {$name}\n");
        exit(1);
    }
    $viewSql[$name] = $create;
    run($mysqli, 'DROP VIEW ' . qident($hrms) . '.' . qident($name), $log);
}

$fkResult = $mysqli->query(
    "SELECT TABLE_NAME, CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
     WHERE TABLE_SCHEMA='" . $mysqli->real_escape_string($hrms) . "'
       AND REFERENCED_TABLE_NAME IN ('hrms_brands','hrms_branches')
     GROUP BY TABLE_NAME, CONSTRAINT_NAME"
);
while ($fkResult && ($fk = $fkResult->fetch_assoc())) {
    run($mysqli, 'ALTER TABLE ' . qident($hrms) . '.' . qident($fk['TABLE_NAME']) . ' DROP FOREIGN KEY ' . qident($fk['CONSTRAINT_NAME']), $log);
}

run($mysqli, 'UPDATE ' . qident($hrms) . '.hrms_designations SET reports_to_designation_id=NULL WHERE brand_id=205', $log);
run($mysqli, 'UPDATE ' . qident($hrms) . '.hrms_positions SET reports_to_position_id=NULL WHERE brand_id=205', $log);
run($mysqli, 'UPDATE ' . qident($hrms) . '.hrms_org_units SET parent_id=NULL, head_employee_id=NULL WHERE brand_id=205', $log);
run($mysqli, 'UPDATE ' . qident($hrms) . '.hrms_departments SET manager_user_id=NULL WHERE brand_id=205', $log);
run($mysqli, 'UPDATE ' . qident($hrms) . '.hrms_users SET department_id=NULL, designation_id=NULL WHERE brand_id=205', $log);

$brandTables = array();
$tableResult = $mysqli->query(
    "SELECT TABLE_NAME FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA='" . $mysqli->real_escape_string($hrms) . "' AND COLUMN_NAME='brand_id'
       AND TABLE_NAME NOT IN ('hrms_brands')"
);
while ($tableResult && ($table = $tableResult->fetch_assoc())) {
    $brandTables[$table['TABLE_NAME']] = true;
}
$incoming = array();
foreach ($brandTables as $table => $unused) {
    $incoming[$table] = array();
}
$ignoredEdges = array(
    'hrms_departments.manager_user_id' => true,
    'hrms_org_units.parent_id' => true,
    'hrms_org_units.head_employee_id' => true,
    'hrms_designations.reports_to_designation_id' => true,
    'hrms_positions.reports_to_position_id' => true,
    'hrms_users.department_id' => true,
    'hrms_users.designation_id' => true,
);
$edgeResult = $mysqli->query(
    "SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE
     WHERE TABLE_SCHEMA='" . $mysqli->real_escape_string($hrms) . "'
       AND REFERENCED_TABLE_NAME IS NOT NULL"
);
while ($edgeResult && ($edge = $edgeResult->fetch_assoc())) {
    $child = $edge['TABLE_NAME'];
    $parent = $edge['REFERENCED_TABLE_NAME'];
    $edgeKey = $child . '.' . $edge['COLUMN_NAME'];
    if (isset($ignoredEdges[$edgeKey])) {
        continue;
    }
    if ($child !== $parent && isset($brandTables[$child]) && isset($brandTables[$parent])) {
        $incoming[$parent][$child] = true;
    }
}
$pending = $brandTables;
$guard = 0;
while (!empty($pending)) {
    $guard++;
    if ($guard > 500) {
        fwrite(STDERR, "Could not order demo deletion for: " . implode(', ', array_keys($pending)) . "\n");
        exit(1);
    }
    $ready = array();
    foreach ($pending as $table => $unused) {
        $blocked = false;
        foreach ($incoming[$table] as $child => $flag) {
            if (isset($pending[$child])) {
                $blocked = true;
                break;
            }
        }
        if (!$blocked) {
            $ready[] = $table;
        }
    }
    if (empty($ready)) {
        fwrite(STDERR, "Demo deletion cycle: " . implode(', ', array_keys($pending)) . "\n");
        exit(1);
    }
    foreach ($ready as $table) {
        run($mysqli, 'DELETE FROM ' . qident($hrms) . '.' . qident($table) . ' WHERE brand_id=205', $log);
        unset($pending[$table]);
    }
}

$branchColumns = array();
$columnResult = $mysqli->query(
    "SELECT TABLE_NAME, COLUMN_NAME, IS_NULLABLE, COLUMN_TYPE
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA='" . $mysqli->real_escape_string($hrms) . "'
       AND COLUMN_NAME IN ('branch_id','default_branch_id')
       AND DATA_TYPE IN ('int','bigint')
       AND TABLE_NAME NOT IN ('hrms_branches')"
);
while ($columnResult && ($column = $columnResult->fetch_assoc())) {
    $branchColumns[] = $column;
}

foreach ($branchColumns as $column) {
    $table = $column['TABLE_NAME'];
    $name = $column['COLUMN_NAME'];
    $temp = $name . '__factor';
    $indexes = array();
    $indexResult = $mysqli->query('SHOW INDEX FROM ' . qident($hrms) . '.' . qident($table));
    while ($indexResult && ($index = $indexResult->fetch_assoc())) {
        $indexes[$index['Key_name']][] = $index;
    }
    foreach ($indexes as $keyName => $parts) {
        $usesColumn = false;
        foreach ($parts as $part) {
            if ($part['Column_name'] === $name) {
                $usesColumn = true;
            }
        }
        if (!$usesColumn || $keyName === 'PRIMARY') {
            continue;
        }
        run($mysqli, 'ALTER TABLE ' . qident($hrms) . '.' . qident($table) . ' DROP INDEX ' . qident($keyName), $log);
    }
    $nullable = 'NULL';
    run($mysqli, 'ALTER TABLE ' . qident($hrms) . '.' . qident($table) . ' ADD COLUMN ' . qident($temp) . ' VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL', $log);
    run(
        $mysqli,
        'UPDATE ' . qident($hrms) . '.' . qident($table) . ' t
         INNER JOIN ' . qident($hrms) . '.hrms_branches b ON b.id = t.' . qident($name) . '
         SET t.' . qident($temp) . ' = b.factor_branch_id
         WHERE b.factor_branch_id IS NOT NULL AND b.factor_branch_id <> \'\'',
        $log
    );
    $lost = scalar(
        $mysqli,
        'SELECT COUNT(*) FROM ' . qident($hrms) . '.' . qident($table) . ' WHERE ' . qident($name) . ' IS NOT NULL AND ' . qident($name) . ' <> 0 AND ' . qident($temp) . ' IS NULL'
    );
    if ((int) $lost > 0) {
        fwrite(STDERR, "Unmapped branch values in {$table}.{$name}: {$lost}\n");
        exit(1);
    }
    run($mysqli, 'ALTER TABLE ' . qident($hrms) . '.' . qident($table) . ' DROP COLUMN ' . qident($name), $log);
    run($mysqli, 'ALTER TABLE ' . qident($hrms) . '.' . qident($table) . ' CHANGE ' . qident($temp) . ' ' . qident($name) . ' VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ' . $nullable, $log);
    foreach ($indexes as $keyName => $parts) {
        $usesColumn = false;
        $columns = array();
        usort($parts, function ($a, $b) {
            return (int) $a['Seq_in_index'] - (int) $b['Seq_in_index'];
        });
        foreach ($parts as $part) {
            if ($part['Column_name'] === $name) {
                $usesColumn = true;
            }
            $columns[] = qident($part['Column_name']);
        }
        if (!$usesColumn || $keyName === 'PRIMARY') {
            continue;
        }
        $unique = ((int) $parts[0]['Non_unique'] === 0) ? 'UNIQUE ' : '';
        run($mysqli, 'ALTER TABLE ' . qident($hrms) . '.' . qident($table) . ' ADD ' . $unique . 'INDEX ' . qident($keyName) . ' (' . implode(', ', $columns) . ')', $log);
    }
}

run(
    $mysqli,
    'CREATE TABLE ' . qident($hrms) . '.hrms_work_location_settings (
        factor_branch_id VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
        address TEXT NULL,
        city VARCHAR(100) NULL,
        state VARCHAR(100) NULL,
        country VARCHAR(100) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL,
        PRIMARY KEY (factor_branch_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
    $log
);
run(
    $mysqli,
    'INSERT INTO ' . qident($hrms) . '.hrms_work_location_settings (factor_branch_id, address, city, state, country, created_at)
     SELECT factor_branch_id, address, city, state, country, created_at
     FROM ' . qident($hrms) . '.hrms_branches
     WHERE brand_id=203 AND factor_branch_id IS NOT NULL AND factor_branch_id <> \'\'',
    $log
);
// Cross-database FK to Factor branches is not recreated.
// factor_branch_id already stores the canonical alphanumeric branch id.
// A REFERENCES factor_dbN.branches constraint breaks imports on the other environment.

$brandColumns = array();
$brandColumnResult = $mysqli->query(
    "SELECT TABLE_NAME, COLUMN_NAME, IS_NULLABLE, DATA_TYPE
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA='" . $mysqli->real_escape_string($hrms) . "'
       AND COLUMN_NAME='brand_id'
       AND DATA_TYPE IN ('int','bigint')
       AND TABLE_NAME NOT IN ('hrms_brands','hrms_branches')"
);
while ($brandColumnResult && ($column = $brandColumnResult->fetch_assoc())) {
    $brandColumns[] = $column;
}
foreach ($brandColumns as $column) {
    $table = $column['TABLE_NAME'];
    $indexes = array();
    $indexResult = $mysqli->query('SHOW INDEX FROM ' . qident($hrms) . '.' . qident($table));
    while ($indexResult && ($index = $indexResult->fetch_assoc())) {
        $indexes[$index['Key_name']][] = $index;
    }
    foreach ($indexes as $keyName => $parts) {
        $usesColumn = false;
        foreach ($parts as $part) {
            if ($part['Column_name'] === 'brand_id') {
                $usesColumn = true;
            }
        }
        if (!$usesColumn || $keyName === 'PRIMARY') {
            continue;
        }
        run($mysqli, 'ALTER TABLE ' . qident($hrms) . '.' . qident($table) . ' DROP INDEX ' . qident($keyName), $log);
    }
    $nullSql = $column['IS_NULLABLE'] === 'YES' ? 'NULL' : 'NOT NULL';
    run($mysqli, 'ALTER TABLE ' . qident($hrms) . '.' . qident($table) . ' MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ' . $nullSql, $log);
    run($mysqli, 'UPDATE ' . qident($hrms) . '.' . qident($table) . ' SET brand_id=\'' . $canonical . '\' WHERE brand_id=\'203\'', $log);
    $zero = scalar($mysqli, 'SELECT COUNT(*) FROM ' . qident($hrms) . '.' . qident($table) . ' WHERE brand_id IN (\'0\', \'\')');
    if ((int) $zero > 0) {
        if ($column['IS_NULLABLE'] !== 'YES') {
            run($mysqli, 'ALTER TABLE ' . qident($hrms) . '.' . qident($table) . ' MODIFY brand_id VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL', $log);
        }
        run($mysqli, 'UPDATE ' . qident($hrms) . '.' . qident($table) . ' SET brand_id=NULL WHERE brand_id IN (\'0\', \'\')', $log);
    }
    $other = scalar($mysqli, 'SELECT COUNT(*) FROM ' . qident($hrms) . '.' . qident($table) . ' WHERE brand_id IS NOT NULL AND brand_id <> \'' . $canonical . '\'');
    if ((int) $other > 0) {
        fwrite(STDERR, "Unresolved brand_id values remain in {$table}: {$other}\n");
        exit(1);
    }
    foreach ($indexes as $keyName => $parts) {
        $usesColumn = false;
        $columns = array();
        usort($parts, function ($a, $b) {
            return (int) $a['Seq_in_index'] - (int) $b['Seq_in_index'];
        });
        foreach ($parts as $part) {
            if ($part['Column_name'] === 'brand_id') {
                $usesColumn = true;
            }
            $columns[] = qident($part['Column_name']);
        }
        if (!$usesColumn || $keyName === 'PRIMARY') {
            continue;
        }
        $unique = ((int) $parts[0]['Non_unique'] === 0) ? 'UNIQUE ' : '';
        run($mysqli, 'ALTER TABLE ' . qident($hrms) . '.' . qident($table) . ' ADD ' . $unique . 'INDEX ' . qident($keyName) . ' (' . implode(', ', $columns) . ')', $log);
    }
}

run($mysqli, 'DROP TABLE ' . qident($hrms) . '.hrms_branches', $log);
run($mysqli, 'DROP TABLE ' . qident($hrms) . '.hrms_erp_brand_links', $log);
run($mysqli, 'DROP TABLE ' . qident($hrms) . '.hrms_brands', $log);

foreach ($viewSql as $name => $create) {
    $create = preg_replace('/DEFINER=`[^`]+`@`[^`]+` /', '', $create);
    $create = preg_replace(
        '/`(?:' . preg_quote($hrms, '/') . '|hrms_db)`\.`hrms_branches`|`hrms_branches`/',
        '`' . $factor . '`.`branches`',
        $create
    );
    if (strpos($create, 'hrms_branches') !== false) {
        fwrite(STDERR, "View {$name} still references hrms_branches\n");
        exit(1);
    }
    run($mysqli, $create, $log);
}

$erpTables = array();
$erpResult = $mysqli->query(
    "SELECT TABLE_NAME FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA='" . $mysqli->real_escape_string($erp) . "' AND COLUMN_NAME='brand_id' AND DATA_TYPE IN ('int','bigint')"
);
while ($erpResult && ($erpTable = $erpResult->fetch_assoc())) {
    $erpTables[$erpTable['TABLE_NAME']] = true;
}
$erpIncoming = array();
foreach ($erpTables as $table => $unused) {
    $erpIncoming[$table] = array();
}
$erpEdges = $mysqli->query(
    "SELECT TABLE_NAME, REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE
     WHERE TABLE_SCHEMA='" . $mysqli->real_escape_string($erp) . "' AND REFERENCED_TABLE_NAME IS NOT NULL"
);
while ($erpEdges && ($edge = $erpEdges->fetch_assoc())) {
    if ($edge['TABLE_NAME'] !== $edge['REFERENCED_TABLE_NAME'] && isset($erpTables[$edge['TABLE_NAME']]) && isset($erpTables[$edge['REFERENCED_TABLE_NAME']])) {
        $erpIncoming[$edge['REFERENCED_TABLE_NAME']][$edge['TABLE_NAME']] = true;
    }
}
$erpPending = $erpTables;
$guard = 0;
while (!empty($erpPending)) {
    $guard++;
    if ($guard > 500) {
        fwrite(STDERR, "Could not order ERP demo deletion\n");
        exit(1);
    }
    $ready = array();
    foreach ($erpPending as $table => $unused) {
        $blocked = false;
        foreach ($erpIncoming[$table] as $child => $flag) {
            if (isset($erpPending[$child])) {
                $blocked = true;
            }
        }
        if (!$blocked) {
            $ready[] = $table;
        }
    }
    if (empty($ready)) {
        fwrite(STDERR, "ERP demo deletion cycle\n");
        exit(1);
    }
    foreach ($ready as $table) {
        run($mysqli, 'DELETE FROM ' . qident($erp) . '.' . qident($table) . ' WHERE brand_id IN (204,205)', $log);
        unset($erpPending[$table]);
    }
}

foreach ($demoBranches as $branchId) {
    $hits = scalar(
        $mysqli,
        "SELECT COUNT(*) FROM information_schema.COLUMNS c
         WHERE c.TABLE_SCHEMA IN ('" . $mysqli->real_escape_string($hrms) . "','" . $mysqli->real_escape_string($erp) . "')"
    );
    unset($hits);
    $found = 0;
    $searchTables = $mysqli->query(
        "SELECT TABLE_SCHEMA, TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA IN ('" . $mysqli->real_escape_string($hrms) . "','" . $mysqli->real_escape_string($erp) . "','" . $mysqli->real_escape_string($factor) . "')
           AND DATA_TYPE IN ('varchar','char','text')
           AND TABLE_NAME <> 'branches'
           AND COLUMN_NAME LIKE '%branch%'"
    );
    while ($searchTables && ($search = $searchTables->fetch_assoc())) {
        $count = scalar(
            $mysqli,
            'SELECT COUNT(*) FROM ' . qident($search['TABLE_SCHEMA']) . '.' . qident($search['TABLE_NAME']) . ' WHERE ' . qident($search['COLUMN_NAME']) . '=\'' . $mysqli->real_escape_string($branchId) . '\''
        );
        $found += (int) $count;
    }
    if ($found > 0) {
        fwrite(STDERR, "Demo branch {$branchId} still has {$found} references. It was not deleted.\n");
        exit(1);
    }
    run($mysqli, 'DELETE FROM ' . qident($factor) . '.branches WHERE id=\'' . $mysqli->real_escape_string($branchId) . '\'', $log);
}


$employees = scalar($mysqli, "SELECT COUNT(*) FROM " . qident($hrms) . ".hrms_users WHERE brand_id='{$canonical}' AND user_type='employee'");
$attendance = scalar($mysqli, "SELECT COUNT(*) FROM " . qident($hrms) . ".hrms_daily_attendance WHERE brand_id='{$canonical}'");
$payroll = scalar($mysqli, "SELECT COUNT(*) FROM " . qident($hrms) . ".hrms_payroll_runs WHERE brand_id='{$canonical}'");
$brands = scalar($mysqli, "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='" . $mysqli->real_escape_string($hrms) . "' AND TABLE_NAME='hrms_brands'");
$branches = scalar($mysqli, "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='" . $mysqli->real_escape_string($hrms) . "' AND TABLE_NAME='hrms_branches'");
$links = scalar($mysqli, "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='" . $mysqli->real_escape_string($hrms) . "' AND TABLE_NAME='hrms_erp_brand_links'");
$factorBranches = scalar($mysqli, "SELECT COUNT(*) FROM " . qident($factor) . ".branches WHERE brand_id='{$canonical}'");
echo "Employees after {$employees}\n";
echo "Attendance after {$attendance}\n";
echo "Payroll runs after {$payroll}\n";
echo "Factor Artic Fox branches {$factorBranches}\n";
echo "Dropped masters brands={$brands} branches={$branches} links={$links}\n";
if ((int) $employees !== 54 || (int) $attendance !== 2181 || (int) $payroll !== 1 || (int) $brands !== 0 || (int) $branches !== 0 || (int) $links !== 0 || (int) $factorBranches !== 5) {
    fwrite(STDERR, "Integrity check failed\n");
    exit(1);
}

$out = dirname(__FILE__) . DIRECTORY_SEPARATOR . '2026_10_26_hrms_factor_org_cutover.executed.sql';
file_put_contents($out, implode(";\n\n", $log) . ";\n");
echo "SQL " . count($log) . " statements\n";
echo "OK\n";
