<?php
/**
 * Generate the exact rollback data set for the disabled PMS demo cleanup/seed.
 *
 * Database access is read-only. The only write is the requested SQL artifact.
 * PHP 7.4 compatible.
 */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/app/Config/HRMS_Database.php';

use Config\HRMS_Database;

function pdbRows(mysqli $db, string $sql): array
{
    $result = $db->query($sql);
    if (!$result) {
        throw new RuntimeException($db->error . ' :: ' . $sql);
    }
    $rows = array();
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $result->free();
    return $rows;
}

function pdbIds(array $rows, string $column = 'id'): array
{
    $ids = array();
    foreach ($rows as $row) {
        $id = (int) ($row[$column] ?? 0);
        if ($id > 0) {
            $ids[$id] = $id;
        }
    }
    return array_values($ids);
}

function pdbSqlValue(mysqli $db, $value): string
{
    if ($value === null) {
        return 'NULL';
    }
    return "'" . $db->real_escape_string((string) $value) . "'";
}

function pdbAdd(array &$export, string $table, array $rows): void
{
    foreach ($rows as $index => $row) {
        $key = isset($row['id']) ? 'id:' . (string) $row['id'] : 'row:' . md5(json_encode($row));
        $export[$table][$key] = $row;
    }
}

function pdbSelectIfTable(mysqli $db, string $table, string $where): array
{
    $tableExists = pdbRows(
        $db,
        "SELECT COUNT(*) c FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() "
        . "AND TABLE_NAME='" . $db->real_escape_string($table) . "' AND TABLE_TYPE='BASE TABLE'"
    );
    if ((int) ($tableExists[0]['c'] ?? 0) !== 1) {
        return array();
    }
    return pdbRows($db, 'SELECT * FROM `' . $table . '` WHERE ' . $where);
}

try {
    $db = HRMS_Database::connect();
    $export = array();

    $fixtureCodes = array(
        'EXITV2_20260801102254_3727_PRIMARY',
        'EXITV2_20260801102254_3727_RECIPIENT',
        'EXITV2_20260801102254_3727_APPROVER',
        'EXITV2_20260801103534_8546_PRIMARY',
        'EXITV2_20260801103534_8546_RECIPIENT',
        'EXITV2_20260801103534_8546_APPROVER',
    );
    $seedEmployeeCodes = array('EMP002', 'EMP003', 'EMP004', 'EMP006', 'EMP007', 'TM-DEMO-SYNC-001');
    $quotedCodes = array_map(function (string $code) use ($db): string {
        return "'" . $db->real_escape_string($code) . "'";
    }, array_merge($fixtureCodes, $seedEmployeeCodes));
    $users = pdbRows($db, 'SELECT * FROM hrms_users WHERE brand_id=1 AND employee_code IN (' . implode(',', $quotedCodes) . ')');
    pdbAdd($export, 'hrms_users', $users);

    $fixtureUsers = array_values(array_filter($users, function (array $row) use ($fixtureCodes): bool {
        return in_array((string) ($row['employee_code'] ?? ''), $fixtureCodes, true);
    }));
    $fixtureIds = pdbIds($fixtureUsers);
    if (count($fixtureIds) !== 6) {
        throw new RuntimeException('Expected exactly six confirmed Exit V2 fixture employees; found ' . count($fixtureIds) . '.');
    }
    $fixtureIdList = implode(',', $fixtureIds);

    $candidateColumns = array(
        'employee_id', 'user_id', 'hrms_user_id', 'manager_id', 'manager_user_id', 'reporting_manager_id',
        'hod_id', 'hod_user_id', 'reviewer_id', 'reviewer_user_id', 'actor_user_id', 'created_by_user_id',
        'updated_by_user_id', 'assigned_to_user_id', 'owner_user_id', 'subject_user_id', 'affected_user_id',
        'approver_user_id', 'requested_by_user_id', 'decided_by_user_id', 'completed_by_user_id',
        'recipient_user_id', 'hr_owner_employee_id', 'manager_employee_id', 'head_employee_id'
    );
    $columnList = "'" . implode("','", $candidateColumns) . "'";
    $referenceColumns = pdbRows(
        $db,
        "SELECT c.TABLE_NAME,c.COLUMN_NAME FROM information_schema.COLUMNS c
         INNER JOIN information_schema.TABLES t ON t.TABLE_SCHEMA=c.TABLE_SCHEMA AND t.TABLE_NAME=c.TABLE_NAME
         WHERE c.TABLE_SCHEMA=DATABASE() AND c.TABLE_NAME LIKE 'hrms\\_%'
           AND c.COLUMN_NAME IN ({$columnList}) AND t.TABLE_TYPE='BASE TABLE'
         ORDER BY c.TABLE_NAME,c.ORDINAL_POSITION"
    );
    $byTable = array();
    foreach ($referenceColumns as $column) {
        $table = (string) $column['TABLE_NAME'];
        if ($table === 'hrms_users') {
            continue;
        }
        $byTable[$table][] = (string) $column['COLUMN_NAME'];
    }
    foreach ($byTable as $table => $columns) {
        $where = array();
        foreach ($columns as $column) {
            $where[] = '`' . $column . '` IN (' . $fixtureIdList . ')';
        }
        pdbAdd($export, $table, pdbSelectIfTable($db, $table, implode(' OR ', $where)));
    }

    $dailyIds = isset($export['hrms_daily_attendance']) ? pdbIds($export['hrms_daily_attendance']) : array();
    $payrollItemIds = isset($export['hrms_payroll_run_items']) ? pdbIds($export['hrms_payroll_run_items']) : array();
    $exitRecordIds = isset($export['hrms_exit_records']) ? pdbIds($export['hrms_exit_records']) : array();
    $exitCaseIds = isset($export['hrms_exit_v2_cases']) ? pdbIds($export['hrms_exit_v2_cases']) : array();

    $closures = array(
        'daily_attendance_id' => $dailyIds,
        'payroll_run_item_id' => $payrollItemIds,
        'exit_record_id' => $exitRecordIds,
        'exit_case_id' => $exitCaseIds,
    );
    foreach ($closures as $column => $ids) {
        if (!$ids) {
            continue;
        }
        $tables = pdbRows(
            $db,
            "SELECT c.TABLE_NAME FROM information_schema.COLUMNS c
             INNER JOIN information_schema.TABLES t ON t.TABLE_SCHEMA=c.TABLE_SCHEMA AND t.TABLE_NAME=c.TABLE_NAME
             WHERE c.TABLE_SCHEMA=DATABASE() AND c.COLUMN_NAME='" . $db->real_escape_string($column) . "'
               AND c.TABLE_NAME LIKE 'hrms\\_%' AND t.TABLE_TYPE='BASE TABLE'"
        );
        foreach ($tables as $tableRow) {
            $table = (string) $tableRow['TABLE_NAME'];
            pdbAdd($export, $table, pdbSelectIfTable($db, $table, '`' . $column . '` IN (' . implode(',', $ids) . ')'));
        }
    }

    // Existing organization/appraisal rows changed by the seed are included too.
    pdbAdd($export, 'hrms_departments', pdbSelectIfTable($db, 'hrms_departments', "brand_id=1 AND department_code IN ('AF-OPS-PROD','AF-CORP-HR','AF-CORP-FIN','AF-OPS-WH','AF-CSOL-SALES')"));
    pdbAdd($export, 'hrms_org_units', pdbSelectIfTable($db, 'hrms_org_units', "brand_id=1 AND code IN ('AF-OPS-PROD','AF-CORP-HR','AF-CORP-FIN','AF-OPS-WH','AF-CSOL-SALES')"));
    $seedIds = pdbIds(array_values(array_filter($users, function (array $row) use ($seedEmployeeCodes): bool {
        return in_array((string) ($row['employee_code'] ?? ''), $seedEmployeeCodes, true);
    })));
    if ($seedIds) {
        $seedIdList = implode(',', $seedIds);
        pdbAdd($export, 'hrms_employee_position_assignments', pdbSelectIfTable($db, 'hrms_employee_position_assignments', 'brand_id=1 AND employee_id IN (' . $seedIdList . ')'));
        pdbAdd($export, 'hrms_employee_job_assignments', pdbSelectIfTable($db, 'hrms_employee_job_assignments', 'brand_id=1 AND user_id IN (' . $seedIdList . ')'));
        pdbAdd($export, 'hrms_employee_employment_periods', pdbSelectIfTable($db, 'hrms_employee_employment_periods', 'brand_id=1 AND user_id IN (' . $seedIdList . ')'));
    }
    pdbAdd($export, 'hrms_performance_framework_applicability', pdbSelectIfTable($db, 'hrms_performance_framework_applicability', 'brand_id=1'));

    ksort($export);
    $date = date('Ymd');
    $backupDir = $root . '/Databases/performance_pms_v2/backups';
    if (!is_dir($backupDir) && !mkdir($backupDir, 0775, true) && !is_dir($backupDir)) {
        throw new RuntimeException('Unable to create backup directory.');
    }
    $path = $backupDir . '/PMS_Demo_Cleanup_Backup_' . $date . '.sql';
    $lines = array(
        '-- Exact rollback export for Performance_PMS_Demo_Organization_Cleanup_Seed.sql',
        '-- Generated from hrms_db brand 1 at ' . date(DATE_ATOM) . '.',
        '-- Contains only confirmed fixture rows to be removed and existing rows the seed may change.',
        '-- Review before execution. This file restores source rows; it does not remove newly seeded rows.',
        'SET NAMES utf8mb4;',
        'SET FOREIGN_KEY_CHECKS=0;',
        'START TRANSACTION;',
    );
    $rowTotal = 0;
    foreach ($export as $table => $tableRows) {
        if (!$tableRows) {
            continue;
        }
        $lines[] = '';
        $lines[] = '-- ' . $table . ': ' . count($tableRows) . ' row(s)';
        foreach ($tableRows as $row) {
            $columns = array_keys($row);
            $values = array_map(function ($value) use ($db): string {
                return pdbSqlValue($db, $value);
            }, array_values($row));
            $updates = array_map(function (string $column): string {
                return '`' . $column . '`=VALUES(`' . $column . '`)';
            }, $columns);
            $lines[] = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $columns) . '`) VALUES ('
                . implode(',', $values) . ') ON DUPLICATE KEY UPDATE ' . implode(',', $updates) . ';';
            $rowTotal++;
        }
    }
    $lines[] = '';
    $lines[] = 'COMMIT;';
    $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';
    $lines[] = '';
    file_put_contents($path, implode(PHP_EOL, $lines));

    echo 'BACKUP=' . $path . PHP_EOL;
    echo 'TABLES=' . count(array_filter($export)) . PHP_EOL;
    echo 'ROWS=' . $rowTotal . PHP_EOL;
    echo 'SHA256=' . hash_file('sha256', $path) . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, '[FAIL] ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
