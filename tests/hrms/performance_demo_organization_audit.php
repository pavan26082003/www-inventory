<?php
/**
 * Read-only Employee Master fixture/demo organization audit.
 *
 * This script never mutates the database. It inventories brand-1 employees,
 * classifies suspicious identities conservatively, and reports HRMS references
 * which must be handled before a confirmed automated fixture can be removed.
 *
 * PHP 7.4 compatible.
 */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root . '/app/Config/HRMS_Database.php';

use Config\HRMS_Database;

function pdoaRows(mysqli $db, string $sql, array $params = array()): array
{
    $statement = $db->prepare($sql);
    if (!$statement) {
        throw new RuntimeException($db->error . ' :: ' . $sql);
    }

    if ($params) {
        $types = '';
        foreach ($params as $value) {
            $types .= is_int($value) ? 'i' : (is_float($value) ? 'd' : 's');
        }
        $statement->bind_param($types, ...$params);
    }

    if (!$statement->execute()) {
        $message = $statement->error;
        $statement->close();
        throw new RuntimeException($message . ' :: ' . $sql);
    }

    $result = $statement->get_result();
    $rows = array();
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    $statement->close();

    return $rows;
}

function pdoaColumns(mysqli $db, string $table): array
{
    $rows = pdoaRows(
        $db,
        'SELECT COLUMN_NAME,DATA_TYPE,IS_NULLABLE,COLUMN_DEFAULT,COLUMN_KEY,EXTRA '
        . 'FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION',
        array($table)
    );
    $columns = array();
    foreach ($rows as $row) {
        $columns[(string) $row['COLUMN_NAME']] = $row;
    }

    return $columns;
}

function pdoaFirstColumn(array $columns, array $candidates): ?string
{
    foreach ($candidates as $candidate) {
        if (isset($columns[$candidate])) {
            return $candidate;
        }
    }

    return null;
}

function pdoaValue(array $row, ?string $column)
{
    return $column !== null && array_key_exists($column, $row) ? $row[$column] : null;
}

function pdoaClassify(array $row): array
{
    $code = strtoupper(trim((string) ($row['employee_code'] ?? '')));
    $name = strtoupper(trim((string) ($row['display_name'] ?? '')));
    $email = strtolower(trim((string) ($row['work_email'] ?? '')));
    $personal = strtolower(trim((string) ($row['personal_email'] ?? '')));
    $haystack = $code . ' ' . $name . ' ' . strtoupper($email) . ' ' . strtoupper($personal);
    $evidence = array();

    $knownPrefixes = array(
        'EXIT-BROWSER-UAT-', 'EXIT-UAT-', 'EXIT-V2-', 'EXITV2_', 'EXIT-DOC-', 'EXIT-CLOSURE-',
        'PMSV1-', 'PMSV2-', 'EMV1-', 'HRCASE-', 'ER-V2-', 'ERQA-',
        'REC-', 'WORKFORCE-', 'CODEX-ER-', 'PGR-'
    );
    foreach ($knownPrefixes as $prefix) {
        if (strpos($code, $prefix) === 0 || strpos($name, $prefix) === 0) {
            $evidence[] = 'known_test_prefix:' . $prefix;
        }
    }

    if (substr($email, -13) === '@example.test' || substr($personal, -13) === '@example.test') {
        $evidence[] = 'reserved_test_email_domain:example.test';
    }
    if (substr($email, -8) === '.invalid' || substr($personal, -8) === '.invalid') {
        $evidence[] = 'reserved_invalid_email_domain';
    }
    if (preg_match('/\b(FIXTURE|AUTOMATED[ _-]?TEST|TEST[ _-]?USER|QA[ _-]?USER)\b/', $haystack)) {
        $evidence[] = 'explicit_fixture_or_test_identity';
    }
    if (preg_match('/\b(PRIMARY|APPROVER|RECIPIENT)\b/', $name)
        && preg_match('/\b(EXIT|FIXTURE|UAT|QA|TEST)\b/', $haystack)) {
        $evidence[] = 'fixture_role_identity';
    }

    $isKnownFixture = false;
    foreach ($evidence as $item) {
        if (strpos($item, 'known_test_prefix:') === 0) {
            $isKnownFixture = true;
            break;
        }
    }
    $reservedEmail = in_array('reserved_test_email_domain:example.test', $evidence, true)
        || in_array('reserved_invalid_email_domain', $evidence, true);
    $explicitFixture = in_array('explicit_fixture_or_test_identity', $evidence, true)
        || in_array('fixture_role_identity', $evidence, true);

    if (($isKnownFixture && ($reservedEmail || $explicitFixture)) || ($reservedEmail && $explicitFixture)) {
        return array('classification' => 'CONFIRMED_AUTOMATED_FIXTURE', 'evidence' => $evidence);
    }

    if (preg_match('/^(TM-?DEMO-|PMS-DEMO-)/', $code) || substr($email, -16) === '@talentdemo.test') {
        $evidence[] = 'controlled_demo_identifier';
        return array('classification' => 'CONFIRMED_DEMO_DATA', 'evidence' => array_values(array_unique($evidence)));
    }

    if (preg_match('/^EMP00[1-7]$/', $code) && preg_match('/@demo\.(hrms|com)$/', $email)) {
        $evidence[] = 'baseline_demo_employee_identifier';
        return array('classification' => 'CONFIRMED_DEMO_DATA', 'evidence' => array_values(array_unique($evidence)));
    }

    if (preg_match('/\bDEMO\b/', $haystack) && $reservedEmail) {
        return array('classification' => 'CONFIRMED_DEMO_DATA', 'evidence' => $evidence);
    }

    if (strpos($code, 'ATTAPI_') === 0) {
        $evidence[] = 'attendance_api_style_code_without_fixture_email';
    }

    if ($evidence || preg_match('/\b(TEST|QA|FIXTURE|PRIMARY|APPROVER|RECIPIENT|DEMO)\b/', $haystack)) {
        if (!$evidence) {
            $evidence[] = 'suspicious_name_or_code_without_corrobating_fixture_marker';
        }
        return array('classification' => 'UNKNOWN', 'evidence' => $evidence);
    }

    return array('classification' => 'REAL_OR_POSSIBLY_REAL', 'evidence' => array());
}

function pdoaDependencyCounts(mysqli $db, array $employeeIds): array
{
    if (!$employeeIds) {
        return array();
    }

    $ids = array_values(array_unique(array_map('intval', $employeeIds)));
    $idList = implode(',', $ids);
    $candidateColumns = array(
        'employee_id', 'user_id', 'hrms_user_id', 'manager_id', 'manager_user_id',
        'reporting_manager_id', 'hod_id', 'hod_user_id', 'reviewer_id', 'reviewer_user_id',
        'actor_user_id', 'created_by_user_id', 'updated_by_user_id', 'assigned_to_user_id',
        'owner_user_id', 'subject_user_id', 'affected_user_id', 'approver_user_id',
        'requested_by_user_id', 'decided_by_user_id', 'completed_by_user_id',
        'recipient_user_id', 'hr_owner_employee_id', 'manager_employee_id', 'head_employee_id'
    );
    $placeholders = implode(',', array_fill(0, count($candidateColumns), '?'));
    $columns = pdoaRows(
        $db,
        'SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS '
        . 'WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME LIKE \'hrms\\_%\' '
        . 'AND COLUMN_NAME IN (' . $placeholders . ') ORDER BY TABLE_NAME,COLUMN_NAME',
        $candidateColumns
    );
    $tableColumns = array();
    foreach ($columns as $column) {
        $table = (string) $column['TABLE_NAME'];
        if ($table === 'hrms_users') {
            continue;
        }
        if (!isset($tableColumns[$table])) {
            $tableColumns[$table] = array();
        }
        $tableColumns[$table][] = (string) $column['COLUMN_NAME'];
    }

    $references = array();
    foreach ($tableColumns as $table => $cols) {
        foreach ($cols as $column) {
            $sql = 'SELECT `' . $column . '` employee_id,COUNT(*) row_count FROM `' . $table . '` '
                . 'WHERE `' . $column . '` IN (' . $idList . ') GROUP BY `' . $column . '`';
            try {
                foreach (pdoaRows($db, $sql) as $row) {
                    $employeeId = (int) $row['employee_id'];
                    if (!isset($references[$employeeId])) {
                        $references[$employeeId] = array();
                    }
                    $references[$employeeId][] = array(
                        'table' => $table,
                        'column' => $column,
                        'rows' => (int) $row['row_count'],
                    );
                }
            } catch (Throwable $ignored) {
                // Continue the read-only inventory if an optional table is inaccessible.
            }
        }
    }

    return $references;
}

try {
    $db = HRMS_Database::connect();
    $userColumns = pdoaColumns($db, 'hrms_users');
    $departmentColumns = pdoaColumns($db, 'hrms_departments');
    $designationColumns = pdoaColumns($db, 'hrms_designations');
    $branchColumns = pdoaColumns($db, 'hrms_branches');
    $positionColumns = pdoaColumns($db, 'hrms_positions');
    $seatColumns = pdoaColumns($db, 'hrms_position_seats');
    $positionAssignmentColumns = pdoaColumns($db, 'hrms_employee_position_assignments');
    $jobAssignmentColumns = pdoaColumns($db, 'hrms_employee_job_assignments');
    $employmentPeriodColumns = pdoaColumns($db, 'hrms_employee_employment_periods');
    $attendanceColumns = pdoaColumns($db, 'hrms_daily_attendance');
    $performancePeriodColumns = pdoaColumns($db, 'hrms_performance_periods');
    $objectiveColumns = pdoaColumns($db, 'hrms_performance_objectives');
    $kpiColumns = pdoaColumns($db, 'hrms_performance_kpis');
    $orgUnitColumns = pdoaColumns($db, 'hrms_org_units');
    $frameworkColumns = pdoaColumns($db, 'hrms_performance_frameworks');
    $applicabilityColumns = pdoaColumns($db, 'hrms_performance_framework_applicability');

    $managerColumn = pdoaFirstColumn($userColumns, array('reporting_manager_id', 'manager_user_id', 'manager_id'));
    $hodColumn = pdoaFirstColumn($userColumns, array('hod_user_id', 'hod_id', 'department_head_id'));
    $departmentManagerColumn = pdoaFirstColumn($departmentColumns, array('hod_user_id', 'manager_user_id', 'head_user_id'));

    $users = pdoaRows($db, 'SELECT * FROM hrms_users WHERE brand_id=1 ORDER BY id');
    $departments = pdoaRows($db, 'SELECT * FROM hrms_departments WHERE brand_id=1 ORDER BY id');
    $designations = $designationColumns ? pdoaRows($db, 'SELECT * FROM hrms_designations WHERE brand_id=1 ORDER BY id') : array();
    $branches = $branchColumns ? pdoaRows($db, 'SELECT * FROM hrms_branches WHERE brand_id=1 ORDER BY id') : array();
    $orgUnits = $orgUnitColumns ? pdoaRows($db, 'SELECT * FROM hrms_org_units WHERE brand_id=1 ORDER BY id') : array();
    $positions = $positionColumns ? pdoaRows($db, 'SELECT * FROM hrms_positions WHERE brand_id=1 ORDER BY id') : array();
    $positionAssignments = $positionAssignmentColumns ? pdoaRows($db, 'SELECT * FROM hrms_employee_position_assignments WHERE brand_id=1 ORDER BY id') : array();
    $performancePeriods = $performancePeriodColumns ? pdoaRows($db, 'SELECT * FROM hrms_performance_periods WHERE brand_id=1 ORDER BY id') : array();
    $frameworks = $frameworkColumns ? pdoaRows($db, 'SELECT * FROM hrms_performance_frameworks WHERE brand_id=1 ORDER BY id') : array();
    $applicability = $applicabilityColumns ? pdoaRows($db, 'SELECT * FROM hrms_performance_framework_applicability WHERE brand_id=1 ORDER BY id') : array();
    $roleAssignments = pdoaRows(
        $db,
        "SELECT ur.user_id,r.role_key,r.role_name FROM hrms_user_roles ur
         INNER JOIN hrms_roles r ON r.id=ur.role_id
         INNER JOIN hrms_users u ON u.id=ur.user_id AND u.brand_id=ur.brand_id
         WHERE ur.brand_id=1 ORDER BY ur.user_id,r.role_key"
    );

    $departmentNames = array();
    foreach ($departments as $department) {
        $departmentNames[(int) $department['id']] = (string) ($department['name'] ?? $department['department_name'] ?? '');
    }
    $designationNames = array();
    foreach ($designations as $designation) {
        $designationNames[(int) $designation['id']] = (string) ($designation['name'] ?? $designation['designation_name'] ?? '');
    }
    $branchNames = array();
    foreach ($branches as $branch) {
        $branchNames[(int) $branch['id']] = (string) ($branch['name'] ?? $branch['branch_name'] ?? '');
    }
    $userNames = array();
    foreach ($users as $user) {
        $userNames[(int) $user['id']] = (string) ($user['display_name'] ?? '');
    }

    $positionManagers = array();
    try {
        $positionManagerRows = pdoaRows(
            $db,
            "SELECT ea.employee_id,ma.employee_id manager_id
             FROM hrms_employee_position_assignments ea
             INNER JOIN hrms_positions ep ON ep.id=ea.position_id AND ep.brand_id=ea.brand_id
             INNER JOIN hrms_employee_position_assignments ma ON ma.position_id=ep.reports_to_position_id
               AND ma.brand_id=ea.brand_id AND ma.status='active' AND ma.is_primary=1
             WHERE ea.brand_id=1 AND ea.status='active' AND ea.is_primary=1"
        );
        foreach ($positionManagerRows as $positionManagerRow) {
            $positionManagers[(int) $positionManagerRow['employee_id']] = (int) $positionManagerRow['manager_id'];
        }
    } catch (Throwable $ignored) {
        $positionManagers = array();
    }

    $jobManagers = array();
    if (isset($jobAssignmentColumns['reports_to_user_id'])) {
        try {
            $jobManagerRows = pdoaRows(
                $db,
                "SELECT ja.user_id employee_id,ja.reports_to_user_id manager_id
                 FROM hrms_employee_job_assignments ja
                 WHERE ja.brand_id=1 AND ja.status='active'
                   AND ja.reports_to_user_id IS NOT NULL
                 ORDER BY ja.user_id,ja.effective_from DESC,ja.id DESC"
            );
            foreach ($jobManagerRows as $jobManagerRow) {
                $employeeId = (int) $jobManagerRow['employee_id'];
                if (!isset($jobManagers[$employeeId])) {
                    $jobManagers[$employeeId] = (int) $jobManagerRow['manager_id'];
                }
            }
        } catch (Throwable $ignored) {
            $jobManagers = array();
        }
    }

    $auditRows = array();
    $suspiciousIds = array();
    $classificationCounts = array(
        'CONFIRMED_AUTOMATED_FIXTURE' => 0,
        'CONFIRMED_DEMO_DATA' => 0,
        'REAL_OR_POSSIBLY_REAL' => 0,
        'UNKNOWN' => 0,
    );
    foreach ($users as $user) {
        $classification = pdoaClassify($user);
        $classificationCounts[$classification['classification']]++;
        if ($classification['classification'] !== 'REAL_OR_POSSIBLY_REAL') {
            $suspiciousIds[] = (int) $user['id'];
        }
        $employeeId = (int) $user['id'];
        $managerId = (int) (pdoaValue($user, $managerColumn) ?: 0);
        $hodId = (int) (pdoaValue($user, $hodColumn) ?: 0);
        if ($hodId <= 0 && !empty($user['department_id'])) {
            foreach ($departments as $department) {
                if ((int) $department['id'] === (int) $user['department_id']) {
                    $hodId = (int) (pdoaValue($department, $departmentManagerColumn) ?: 0);
                    break;
                }
            }
        }
        if (isset($positionManagers[$employeeId]) && $positionManagers[$employeeId] !== $employeeId) {
            $managerId = $positionManagers[$employeeId];
        } elseif (isset($jobManagers[$employeeId]) && $jobManagers[$employeeId] !== $employeeId) {
            $managerId = $jobManagers[$employeeId];
        } elseif ($managerId <= 0 && $hodId > 0 && $hodId !== $employeeId) {
            $managerId = $hodId;
        }
        $auditRows[] = array(
            'employee_id' => (int) $user['id'],
            'factor_user_id' => isset($user['factor_user_id']) ? (int) $user['factor_user_id'] : null,
            'external_user_id' => isset($user['external_user_id']) ? (int) $user['external_user_id'] : null,
            'can_login' => !empty($user['can_login']),
            'employee_code' => (string) ($user['employee_code'] ?? ''),
            'name' => (string) ($user['display_name'] ?? ''),
            'work_email' => (string) ($user['work_email'] ?? ''),
            'department' => $departmentNames[(int) ($user['department_id'] ?? 0)] ?? null,
            'designation' => $designationNames[(int) ($user['designation_id'] ?? 0)] ?? null,
            'employment_status' => (string) ($user['status'] ?? ''),
            'employment_stage' => (string) ($user['employment_stage'] ?? ''),
            'reporting_manager_id' => $managerId ?: null,
            'reporting_manager' => $managerId > 0 ? ($userNames[$managerId] ?? null) : null,
            'hod_id' => $hodId ?: null,
            'hod' => $hodId > 0 ? ($userNames[$hodId] ?? null) : null,
            'branch' => $branchNames[(int) ($user['branch_id'] ?? 0)] ?? null,
            'created_at' => $user['created_at'] ?? null,
            'classification' => $classification['classification'],
            'classification_evidence' => $classification['evidence'],
        );
    }

    $dependencies = pdoaDependencyCounts($db, $suspiciousIds);
    $foreignKeys = pdoaRows(
        $db,
        "SELECT TABLE_NAME,COLUMN_NAME,CONSTRAINT_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME
         FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL
           AND (TABLE_NAME LIKE 'hrms\\_%' OR REFERENCED_TABLE_NAME LIKE 'hrms\\_%')
         ORDER BY TABLE_NAME,CONSTRAINT_NAME,ORDINAL_POSITION"
    );
    foreach ($auditRows as &$auditRow) {
        $employeeId = (int) $auditRow['employee_id'];
        $auditRow['references'] = $dependencies[$employeeId] ?? array();
        $auditRow['reference_row_count'] = array_sum(array_map(function (array $reference): int {
            return (int) $reference['rows'];
        }, $auditRow['references']));
    }
    unset($auditRow);

    $activeRows = array_values(array_filter($auditRows, function (array $row): bool {
        return strtolower((string) $row['employment_status']) === 'active';
    }));
    $missingManager = array_values(array_filter($activeRows, function (array $row): bool {
        return empty($row['reporting_manager_id']);
    }));
    $missingHod = array_values(array_filter($activeRows, function (array $row): bool {
        return empty($row['hod_id']);
    }));

    $report = array(
        'generated_at' => date(DATE_ATOM),
        'database' => 'hrms_db',
        'brand_id' => 1,
        'read_only' => true,
            'schema_resolution' => array(
            'manager_column' => $managerColumn,
            'employee_hod_column' => $hodColumn,
            'department_hod_column' => $departmentManagerColumn,
        ),
        'schema_columns' => array(
            'hrms_users' => array_keys($userColumns),
            'hrms_departments' => array_keys($departmentColumns),
            'hrms_designations' => array_keys($designationColumns),
            'hrms_branches' => array_keys($branchColumns),
            'hrms_positions' => array_keys($positionColumns),
            'hrms_position_seats' => array_keys($seatColumns),
            'hrms_employee_position_assignments' => array_keys($positionAssignmentColumns),
            'hrms_employee_job_assignments' => array_keys($jobAssignmentColumns),
            'hrms_employee_employment_periods' => array_keys($employmentPeriodColumns),
            'hrms_daily_attendance' => array_keys($attendanceColumns),
            'hrms_performance_periods' => array_keys($performancePeriodColumns),
            'hrms_performance_objectives' => array_keys($objectiveColumns),
            'hrms_performance_kpis' => array_keys($kpiColumns),
            'hrms_org_units' => array_keys($orgUnitColumns),
            'hrms_performance_frameworks' => array_keys($frameworkColumns),
            'hrms_performance_framework_applicability' => array_keys($applicabilityColumns),
        ),
        'schema_definitions' => array(
            'hrms_users' => array_values($userColumns),
            'hrms_departments' => array_values($departmentColumns),
            'hrms_designations' => array_values($designationColumns),
            'hrms_positions' => array_values($positionColumns),
            'hrms_position_seats' => array_values($seatColumns),
            'hrms_employee_position_assignments' => array_values($positionAssignmentColumns),
            'hrms_employee_job_assignments' => array_values($jobAssignmentColumns),
            'hrms_employee_employment_periods' => array_values($employmentPeriodColumns),
            'hrms_daily_attendance' => array_values($attendanceColumns),
            'hrms_performance_periods' => array_values($performancePeriodColumns),
            'hrms_performance_objectives' => array_values($objectiveColumns),
            'hrms_performance_kpis' => array_values($kpiColumns),
            'hrms_org_units' => array_values($orgUnitColumns),
            'hrms_performance_frameworks' => array_values($frameworkColumns),
            'hrms_performance_framework_applicability' => array_values($applicabilityColumns),
        ),
        'organization_reference_data' => array(
            'departments' => $departments,
            'designations' => $designations,
            'branches' => $branches,
            'org_units' => $orgUnits,
            'positions' => $positions,
            'position_assignments' => $positionAssignments,
        ),
        'foreign_keys' => $foreignKeys,
        'performance_reference_data' => array(
            'periods' => $performancePeriods,
            'frameworks' => $frameworks,
            'applicability' => $applicability,
            'roles' => $roleAssignments,
        ),
        'summary' => array(
            'employee_master_total' => count($auditRows),
            'active_employees' => count($activeRows),
            'inactive_employees' => count($auditRows) - count($activeRows),
            'departments' => count($departments),
            'designations' => count($designations),
            'branches' => count($branches),
            'active_missing_manager' => count($missingManager),
            'active_missing_hod' => count($missingHod),
            'classifications' => $classificationCounts,
        ),
        'employees' => $auditRows,
    );

    echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, '[FAIL] ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
