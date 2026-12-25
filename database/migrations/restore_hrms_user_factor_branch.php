<?php
/**
 * Restore each employee's Factor Branch ID from the pre-cutover HRMS backup.
 * Does not recreate hrms_branches and does not rewrite attendance history.
 *
 * Usage: php restore_hrms_user_factor_branch.php
 */

$backup = 'C:/Users/ADMIN/Downloads/hrms_db_before_org_cutover_20261026.sql';
$mysql = 'C:/Program Files/Ampps/mysql/bin/mysql.exe';
$company = 'BR26W3Z5V8AD';

$branchMap = array(
    '1' => 'BH26NDX76FG5',
    '2' => 'BH2694RPE5FP',
    '3' => 'BH26DLHS95Z5',
    '4' => 'BH268666XV85',
    '6' => 'BH26P69MFU8F',
    '7' => 'BH26T7XE7Z2F',
    '8' => 'BH26HCTTGVD9',
);

function mysql_rows($mysql, $sql)
{
    $command = escapeshellarg($mysql) . ' -uroot -N -B -e ' . escapeshellarg($sql);
    $output = array();
    $code = 0;
    exec($command, $output, $code);
    if ($code !== 0) {
        fwrite(STDERR, "mysql failed\n");
        exit(1);
    }

    return $output;
}

function mysql_exec($mysql, $sql)
{
    $command = escapeshellarg($mysql) . ' -uroot --batch';
    $descriptors = array(0 => array('pipe', 'r'), 1 => array('pipe', 'w'), 2 => array('pipe', 'w'));
    $process = proc_open($command, $descriptors, $pipes);
    if (!is_resource($process)) {
        fwrite(STDERR, "mysql could not start\n");
        exit(1);
    }
    fwrite($pipes[0], $sql);
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($process);
    if ($code !== 0) {
        fwrite(STDERR, trim($err) . "\n");
        exit(1);
    }

    return $out;
}

$dump = file_get_contents($backup);
if ($dump === false) {
    fwrite(STDERR, "backup unreadable\n");
    exit(1);
}

$marker = "INSERT INTO `hrms_users` VALUES ";
$start = strpos($dump, $marker);
if ($start === false) {
    fwrite(STDERR, "users insert missing\n");
    exit(1);
}
$start += strlen($marker);
$end = strpos($dump, ";\n", $start);
$values = substr($dump, $start, $end - $start);

$backupUsers = array();
$length = strlen($values);
$index = 0;
while ($index < $length) {
    if ($values[$index] !== '(') {
        $index++;
        continue;
    }
    $index++;
    $fields = array();
    $field = '';
    $quoted = false;
    $depth = 0;
    while ($index < $length) {
        $char = $values[$index];
        if ($quoted) {
            if ($char === '\\' && $index + 1 < $length) {
                $field .= $values[$index + 1];
                $index += 2;
                continue;
            }
            if ($char === "'") {
                $quoted = false;
                $index++;
                continue;
            }
            $field .= $char;
            $index++;
            continue;
        }
        if ($char === "'") {
            $quoted = true;
            $index++;
            continue;
        }
        if ($char === '(') {
            $depth++;
            $field .= $char;
            $index++;
            continue;
        }
        if ($char === ')' && $depth === 0) {
            $fields[] = $field;
            $index++;
            break;
        }
        if ($char === ')' && $depth > 0) {
            $depth--;
            $field .= $char;
            $index++;
            continue;
        }
        if ($char === ',' && $depth === 0) {
            $fields[] = $field;
            $field = '';
            $index++;
            continue;
        }
        $field .= $char;
        $index++;
    }
    $userId = (int) trim($fields[0]);
    $oldBrand = trim($fields[1]);
    $oldBranch = strtoupper(trim($fields[2]));
    $backupUsers[$userId] = array(
        'brand' => $oldBrand,
        'branch' => ($oldBranch === 'NULL' || $oldBranch === '') ? '' : $oldBranch,
    );
}

$column = mysql_rows($mysql, "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='hrms_db' AND TABLE_NAME='hrms_users' AND COLUMN_NAME='factor_branch_id'");
if ((int) $column[0] === 0) {
    mysql_exec($mysql, "ALTER TABLE hrms_db.hrms_users ADD COLUMN factor_branch_id VARCHAR(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL AFTER branch_id, ADD KEY idx_hrms_users_factor_branch (brand_id, factor_branch_id)");
    echo "column_added yes\n";
} else {
    echo "column_added already\n";
}

$live = mysql_rows($mysql, "SELECT id, brand_id, IFNULL(branch_id,''), user_type FROM hrms_db.hrms_users ORDER BY id");
$validBranches = array();
foreach (mysql_rows($mysql, "SELECT id, brand_id FROM factor_db2.branches") as $line) {
    $parts = explode("\t", $line);
    $validBranches[$parts[0]] = $parts[1];
}

$updates = 0;
$matched = 0;
$unassigned = 0;
$missingBackup = 0;
$rejected = 0;
$employees = 0;
$sql = "START TRANSACTION;\n";
foreach ($live as $line) {
    $parts = explode("\t", $line);
    $userId = (int) $parts[0];
    $brandId = $parts[1];
    $current = $parts[2];
    $userType = $parts[3];
    if ($userType !== 'employee' || $brandId !== $company) {
        continue;
    }
    $employees++;
    if (!isset($backupUsers[$userId])) {
        $missingBackup++;
        continue;
    }
    $oldBranch = $backupUsers[$userId]['branch'];
    $expected = '';
    if ($oldBranch !== '') {
        $expected = isset($branchMap[$oldBranch]) ? $branchMap[$oldBranch] : '';
        if ($expected === '' || !isset($validBranches[$expected]) || $validBranches[$expected] !== $brandId) {
            $rejected++;
            $expected = '';
        }
    }
    if ($expected === '') {
        $unassigned++;
    }
    if ($current === $expected) {
        $matched++;
    }
    $value = $expected === '' ? 'NULL' : ("'" . $expected . "'");
    $sql .= "UPDATE hrms_db.hrms_users SET branch_id = {$value}, factor_branch_id = {$value} WHERE id = {$userId} AND brand_id = '{$company}' AND user_type = 'employee' LIMIT 1;\n";
    $updates++;
}
$sql .= "COMMIT;\n";
mysql_exec($mysql, $sql);

echo "employees {$employees}\n";
echo "restored {$updates}\n";
echo "already_matched {$matched}\n";
echo "unassigned {$unassigned}\n";
echo "missing_backup {$missingBackup}\n";
echo "cross_company_rejected {$rejected}\n";

foreach (mysql_rows($mysql, "SELECT IFNULL(factor_branch_id,'NULL'), COUNT(*) FROM hrms_db.hrms_users WHERE brand_id='{$company}' AND user_type='employee' GROUP BY factor_branch_id ORDER BY factor_branch_id") as $line) {
    echo "factor " . str_replace("\t", " ", $line) . "\n";
}
$masters = mysql_rows($mysql, "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='hrms_db' AND TABLE_NAME='hrms_branches'");
echo "hrms_branches " . $masters[0] . "\n";
$attendance = mysql_rows($mysql, "SELECT COUNT(*) FROM hrms_db.hrms_daily_attendance WHERE brand_id='{$company}'");
echo "attendance {$attendance[0]}\n";
$headcount = mysql_rows($mysql, "SELECT COUNT(*) FROM hrms_db.hrms_users WHERE brand_id='{$company}' AND user_type='employee'");
echo "headcount {$headcount[0]}\n";
