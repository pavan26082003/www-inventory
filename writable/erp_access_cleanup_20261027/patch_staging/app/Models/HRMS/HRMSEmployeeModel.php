<?php

namespace App\Models\HRMS;

use Config\Database;
use Config\ERP_Database;

class HRMSEmployeeModel extends HRMSBaseModel
{
    private ?HRMSPortalModel $erpCommonModel = null;

    public function get_dashboard_summary(int $hrmsUserId, $brandId = 0): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);

        return [
            'total_employees'     => $this->getTotalEmployees($brandId),
            'active_employees'    => $this->getActiveEmployees($brandId),
            'login_users'         => $this->getLoginUsersCount($brandId),
            'departments'         => $this->getDepartmentsCount($brandId),
            'designations'        => $this->getDesignationsCount($brandId),
            'branches'            => $this->getBranchesCount($brandId),
            'present_today'       => 0,
            'absent_today'        => 0,
            'late_today'          => 0,
            'on_leave'            => 0,
            'overtime_today'      => 0,
            'pending_corrections' => 0,
            'payroll_pending'     => 0,
            'user_id'             => $hrmsUserId,
            'brand_id'            => $brandId,
        ];
    }

    /**
     * Most recent step reached inside getEmployeeListPageData().
     * Read by the controller when the payload throws, so the browser can name
     * the failing step. Fixed vocabulary; never carries data.
     *
     * @var string
     */
    private $payloadStage = '';

    public function getPayloadStage(): string
    {
        return $this->payloadStage;
    }

    /**
     * Build a filter dropdown list ("All X" followed by each name) from rows
     * that have already been fetched.
     */
    private function filterOptionsFrom(string $allLabel, array $rows, string $key): array
    {
        $options = array($allLabel);

        foreach ($rows as $row) {
            $name = trim((string) ($row[$key] ?? ''));
            if ($name !== '') {
                $options[] = $name;
            }
        }

        return $options;
    }

    public function getEmployeeListPageData($brandId = 0): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);

        /*
         * Each step is assigned separately rather than inline in the returned
         * array so a failure can be attributed to one specific lookup.
         */
        $this->payloadStage = 'payload:employees';
        $employees = $this->getEmployeesForList($brandId, array('limit' => 500));

        /*
         * Each lookup runs once. The filter dropdowns are derived from the same
         * rows the page already needs, rather than calling the *ForFilter
         * variants, which would repeat every query and ERP enrichment.
         */
        $this->payloadStage = 'payload:branches';
        $branchesRaw = $this->getBranchesRaw($brandId);

        $this->payloadStage = 'payload:departments';
        $departmentsRaw = $this->getDepartmentsRaw($brandId);

        $this->payloadStage = 'payload:designations';
        $designationsRaw = $this->getDesignationsRaw($brandId);

        $this->payloadStage = 'payload:roles';
        $rolesRaw = $this->getRolesRaw();

        $branches = $this->filterOptionsFrom('All Branches', $branchesRaw, 'branch_name');
        $departments = $this->filterOptionsFrom('All Departments', $departmentsRaw, 'department_name');
        $designations = $this->filterOptionsFrom('All Designations', $designationsRaw, 'designation_name');
        $roles = $this->filterOptionsFrom('All Roles', $rolesRaw, 'role_name');

        $this->payloadStage = 'payload:total';
        $totalEmployees = $this->getTotalEmployees($brandId);

        $this->payloadStage = 'payload:summary';
        $summary = $this->getEmployeeSummary($brandId, $employees);

        $this->payloadStage = 'payload:done';

        return [
            'todayLabel' => date('M d, Y'),
            'branches'     => $branches,
            'departments'  => $departments,
            'designations' => $designations,
            'roles'        => $roles,
            'branchesRaw'     => $branchesRaw,
            'departmentsRaw'  => $departmentsRaw,
            'designationsRaw' => $designationsRaw,
            'rolesRaw'        => $rolesRaw,
            'employmentStatuses' => [
                'All Employment Statuses',
                'Active',
                'Inactive',
                'Blocked',
                'Resigned',
            ],
            'attendanceStatuses' => [
                'All Today Statuses',
                'Present',
                'Late',
                'Absent',
                'On Leave',
            ],
            'employees'      => $employees,
            'totalEmployees' => $totalEmployees,
            'summary'        => $summary,
        ];
    }

    public function getEmployeesForList($brandId = 0, array $filters = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);

        $usersTable        = $this->tableName('users');
        $branchesTable     = $this->tableName('branches');
        $departmentsTable  = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');
        $userRolesTable    = $this->tableName('user_roles');
        $rolesTable        = $this->tableName('roles');

        $hasFactorUserId = $this->hasColumn($usersTable, 'factor_user_id');
        $hasFactorVerifiedAt = $this->hasColumn($usersTable, 'factor_verified_at');
        $hasEmploymentStage = $this->hasColumn($usersTable, 'employment_stage');
        $hasMainUserSyncStatus = $this->hasColumn($usersTable, 'main_user_sync_status');
        $hasUserSettingsTable = $this->tableExists('hrms_user_settings');
        $factorUserIdSelect = $hasFactorUserId ? 'u.factor_user_id' : 'NULL AS factor_user_id';
        $factorVerifiedAtSelect = $hasFactorVerifiedAt ? 'u.factor_verified_at' : 'NULL AS factor_verified_at';
        $employmentStageSelect = $hasEmploymentStage ? 'u.employment_stage' : "'' AS employment_stage";
        $mainUserSyncStatusSelect = $hasMainUserSyncStatus ? 'u.main_user_sync_status' : "'' AS main_user_sync_status";
        $profilePhotoSelect = $hasUserSettingsTable ? 'us.profile_photo_path' : 'NULL AS profile_photo_path';
        $profilePhotoGroupBy = $hasUserSettingsTable ? "                us.profile_photo_path,\n" : '';
        $hasAssignmentStructure = $this->tableExists('hrms_employee_position_assignments')
            && $this->tableExists('hrms_positions')
            && $this->tableExists('hrms_position_seats')
            && $this->tableExists('hrms_org_units');
        $hasReconciliationReviews = $this->tableExists('hrms_position_bootstrap_reviews');

        $assignmentSelect = "
                NULL AS primary_assignment_id,
                0 AS active_primary_count,
                NULL AS assignment_type,
                NULL AS assignment_effective_from,
                NULL AS position_id,
                NULL AS position_code,
                NULL AS position_name,
                NULL AS seat_id,
                NULL AS seat_code,
                NULL AS seat_control_status,
                NULL AS org_unit_id,
                NULL AS org_unit_code,
                NULL AS org_unit_name,
                NULL AS org_unit_status,
                NULL AS reporting_position_name,
                NULL AS manager_name,";
        $assignmentJoins = '';
        $assignmentGroupBy = '';

        if ($hasAssignmentStructure) {
            $assignmentSelect = "
                a.id AS primary_assignment_id,
                ax.active_primary_count,
                a.assignment_type,
                a.effective_from AS assignment_effective_from,
                p.id AS position_id,
                p.position_code,
                p.position_name,
                s.id AS seat_id,
                s.seat_code,
                s.control_status AS seat_control_status,
                ou.id AS org_unit_id,
                ou.code AS org_unit_code,
                ou.name AS org_unit_name,
                ou.status AS org_unit_status,
                rp.position_name AS reporting_position_name,
                (
                    SELECT manager_user.display_name
                    FROM hrms_employee_position_assignments manager_assignment
                    INNER JOIN {$usersTable} manager_user
                        ON manager_user.id = manager_assignment.employee_id
                       AND manager_user.brand_id = manager_assignment.brand_id
                    WHERE manager_assignment.brand_id = u.brand_id
                      AND manager_assignment.position_id = p.reports_to_position_id
                      AND manager_assignment.status = 'active'
                      AND manager_assignment.is_primary = 1
                    ORDER BY manager_assignment.id ASC
                    LIMIT 1
                ) AS manager_name,";
            $assignmentJoins = "
            LEFT JOIN (
                SELECT brand_id, employee_id, MIN(id) AS assignment_id, COUNT(*) AS active_primary_count
                FROM hrms_employee_position_assignments
                WHERE status = 'active' AND is_primary = 1
                GROUP BY brand_id, employee_id
            ) ax ON ax.brand_id = u.brand_id AND ax.employee_id = u.id
            LEFT JOIN hrms_employee_position_assignments a
                ON a.id = ax.assignment_id AND a.brand_id = u.brand_id
            LEFT JOIN hrms_positions p
                ON p.id = a.position_id AND p.brand_id = a.brand_id
            LEFT JOIN hrms_position_seats s
                ON s.id = a.seat_id AND s.brand_id = a.brand_id
            LEFT JOIN hrms_org_units ou
                ON ou.id = p.org_unit_id AND ou.brand_id = p.brand_id
            LEFT JOIN hrms_positions rp
                ON rp.id = p.reports_to_position_id AND rp.brand_id = p.brand_id";
            $assignmentGroupBy = "
                a.id,
                ax.active_primary_count,
                a.assignment_type,
                a.effective_from,
                p.id,
                p.position_code,
                p.position_name,
                p.reports_to_position_id,
                s.id,
                s.seat_code,
                s.control_status,
                ou.id,
                ou.code,
                ou.name,
                ou.status,
                rp.position_name,";
        }

        $reviewSelect = "
                NULL AS reconciliation_classification,
                NULL AS reconciliation_message,";
        $reviewJoins = '';
        $reviewGroupBy = '';

        if ($hasReconciliationReviews) {
            $reviewSelect = "
                rr.classification AS reconciliation_classification,
                rr.message AS reconciliation_message,";
            $reviewJoins = "
            LEFT JOIN (
                SELECT brand_id, source_id, MAX(id) AS latest_id
                FROM hrms_position_bootstrap_reviews
                WHERE source_type = 'employee'
                GROUP BY brand_id, source_id
            ) rrx ON rrx.brand_id = u.brand_id AND rrx.source_id = u.id
            LEFT JOIN hrms_position_bootstrap_reviews rr
                ON rr.id = rrx.latest_id AND rr.brand_id = u.brand_id";
            $reviewGroupBy = "
                rr.classification,
                rr.message,";
        }
        $factorGroupBy = '';
        if ($hasFactorUserId) {
            $factorGroupBy .= "                u.factor_user_id,\n";
        }
        if ($hasFactorVerifiedAt) {
            $factorGroupBy .= "                u.factor_verified_at,\n";
        }
        if ($hasEmploymentStage) {
            $factorGroupBy .= "                u.employment_stage,\n";
        }
        if ($hasMainUserSyncStatus) {
            $factorGroupBy .= "                u.main_user_sync_status,\n";
        }

        $userSettingsJoins = '';
        if ($hasUserSettingsTable) {
            $userSettingsJoins = "
            LEFT JOIN (
                SELECT brand_id, user_id, MAX(id) AS latest_id
                FROM hrms_user_settings
                GROUP BY brand_id, user_id
            ) usx ON usx.brand_id = u.brand_id AND usx.user_id = u.id
            LEFT JOIN hrms_user_settings us ON us.id = usx.latest_id";
        }

        $where = [
            'u.brand_id = ?',
            "u.user_type = 'employee'",
        ];
        $binds = [$brandId];

        $branchFilter = \App\Services\ERP\FactorBranchId::normalize($filters['branch_id'] ?? '');
        if (isset($filters['branch_id']) && trim((string) $filters['branch_id']) !== '') {
            if ($branchFilter === '') {
                $where[] = '1 = 0';
            } elseif ($this->tableExists('hrms_employee_branch_assignments')) {
                // Match primary or any active additional assignment.
                $where[] = '(u.branch_id = ? OR EXISTS (
                    SELECT 1 FROM hrms_employee_branch_assignments eba
                    WHERE eba.brand_id = u.brand_id
                      AND eba.employee_user_id = u.id
                      AND eba.branch_id = ?
                      AND eba.status = \'active\'
                ))';
                $binds[] = $branchFilter;
                $binds[] = $branchFilter;
            } else {
                $where[] = 'u.branch_id = ?';
                $binds[] = $branchFilter;
            }
        }

        if (!empty($filters['department_id'])) {
            $where[] = 'u.department_id = ?';
            $binds[] = (int) $filters['department_id'];
        }

        if (!empty($filters['designation_id'])) {
            $where[] = 'u.designation_id = ?';
            $binds[] = (int) $filters['designation_id'];
        }

        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $where[] = 'u.status = ?';
            $binds[] = $filters['status'];
        }

        $searchFilter = trim((string) ($filters['search'] ?? ($filters['q'] ?? '')));
        if ($searchFilter !== '') {
            $where[] = "(
                u.display_name LIKE ?
                OR u.employee_code LIKE ?
                OR u.work_email LIKE ?
                OR u.mobile LIKE ?
            )";
            $search = '%' . $searchFilter . '%';
            $binds[] = $search;
            $binds[] = $search;
            $binds[] = $search;
            $binds[] = $search;
        }

        $whereSql = implode(' AND ', $where);
        $limit = $this->safeLimit($filters['limit'] ?? 100, 100, 500);

        $sql = "
            SELECT
                u.id,
                u.branch_id,
                u.department_id,
                u.designation_id,
                u.external_email,
                {$factorUserIdSelect},
                {$factorVerifiedAtSelect},
                u.employee_code,
                u.biometric_code,
                u.first_name,
                u.last_name,
                u.display_name,
                u.work_email,
                u.personal_email,
                u.mobile,
                u.joining_date,
                u.employment_type,
                {$employmentStageSelect},
                {$mainUserSyncStatusSelect},
                u.status,
                u.can_login,
{$assignmentSelect}
{$reviewSelect}
                {$profilePhotoSelect},
                br.branch_name,
                br.branch_code,
                br.id AS factor_branch_id,
                d.department_name,
                d.department_code,
                des.designation_name,
                des.designation_code,
                GROUP_CONCAT(DISTINCT r.role_name ORDER BY r.role_name SEPARATOR ', ') AS role_names
            FROM {$usersTable} u
            LEFT JOIN {$branchesTable} br ON br.id = u.branch_id
            LEFT JOIN {$departmentsTable} d ON d.id = u.department_id
            LEFT JOIN {$designationsTable} des ON des.id = u.designation_id
{$assignmentJoins}
{$reviewJoins}
{$userSettingsJoins}
            LEFT JOIN {$userRolesTable} ur ON ur.user_id = u.id AND ur.status = 'active'
            LEFT JOIN {$rolesTable} r ON r.id = ur.role_id AND r.status = 'active'
            WHERE {$whereSql}
            GROUP BY
                u.id,
                u.branch_id,
                u.department_id,
                u.designation_id,
                u.external_email,
{$factorGroupBy}                u.employee_code,
                u.biometric_code,
                u.first_name,
                u.last_name,
                u.display_name,
                u.work_email,
                u.personal_email,
                u.mobile,
                u.joining_date,
                u.employment_type,
                u.status,
                u.can_login,
{$assignmentGroupBy}
{$reviewGroupBy}
{$profilePhotoGroupBy}                br.branch_name,
                br.branch_code,
                br.id,
                d.department_name,
                d.department_code,
                des.designation_name,
                des.designation_code
            ORDER BY u.id DESC
            LIMIT {$limit}
        ";

        $rows = $this->fetchAll($sql, $binds);
        $rows = $this->enrichEmployeeRowsWithErpCommon($rows, $brandId);
        $employees = [];

        foreach ($rows as $row) {
            $employees[] = $this->formatEmployeeForView($row);
        }

        return $employees;
    }

    public function getDepartmentsPageData($brandId = 0): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);

        $departmentsTable = $this->tableName('departments');
        $branchesTable    = $this->tableName('branches');
        $usersTable       = $this->tableName('users');

        $rows = $this->fetchAll(
            "
            SELECT
                d.id,
                d.department_name,
                d.department_code,
                d.description,
                d.status,
                d.branch_id,
                br.branch_name,
                COUNT(e.id) AS headcount,
                COALESCE(m.display_name, 'Not assigned') AS manager_name,
                COALESCE(m.user_type, 'manager') AS manager_role_key
            FROM {$departmentsTable} d
            LEFT JOIN {$branchesTable} br
                ON br.id = d.branch_id
            LEFT JOIN {$usersTable} e
                ON e.department_id = d.id
                AND e.brand_id = d.brand_id
                AND e.user_type = 'employee'
                AND e.status = 'active'
            LEFT JOIN {$usersTable} m
                ON m.id = d.manager_user_id
                AND m.brand_id = d.brand_id
            WHERE d.brand_id = ?
            GROUP BY
                d.id,
                d.department_name,
                d.department_code,
                d.description,
                d.status,
                d.branch_id,
                br.branch_name,
                m.display_name,
                m.user_type
            ORDER BY d.department_name ASC
            ",
            [$brandId]
        );

        $rows = $this->enrichDepartmentRowsWithErpCommon($rows, $brandId);
        $departments = [];

        foreach ($rows as $row) {
            $departmentName = $row['department_name'] ?? 'Untitled Department';
            $departmentCode = $row['department_code'] ?? '';
            $branchName     = $row['branch_name'] ?? 'Company-wide';
            $managerName    = $row['manager_name'] ?? 'Not assigned';
            $status         = ucfirst((string) ($row['status'] ?? 'active'));
            $managerRole    = $this->formatManagerRole((string) ($row['manager_role_key'] ?? 'manager'));

            $departments[] = [
                // Exact keys required by app/Views/Hrms/pages/departments.php
                'id'            => (int) ($row['id'] ?? 0),
                'name'          => $departmentName,
                'manager'       => $managerName,
                'manager_role'  => $managerRole,
                'avatar'        => $this->makeInitials($managerName),
                'headcount'     => (int) ($row['headcount'] ?? 0),
                'active_shifts' => 0,
                'status'        => $status,

                // Extra keys for forms/filters/future UI
                'title'           => $departmentName,
                'code'            => $departmentCode,
                'branch'          => $branchName,
                'branch_name'     => $branchName,
                'activeShifts'    => 0,
                'description'     => $row['description'] ?? '',
                'department_name' => $departmentName,
                'department_code' => $departmentCode,
                'erp_department_id' => (int) ($row['erp_department_id'] ?? 0),
                'erp_branch_id' => \App\Services\ERP\FactorBranchId::normalize($row['erp_branch_id'] ?? ''),
                'common_source' => (string) ($row['common_source'] ?? 'hrms'),
            ];
        }

        $totalDepartments = count($departments);
        $totalEmployees = array_sum(array_column($departments, 'headcount'));
        $activeShifts = array_sum(array_column($departments, 'active_shifts'));

        return [
            'departments'      => $departments,
            'totalDepartments' => $totalDepartments,
            'totalEmployees'   => $totalEmployees,
            'activeShifts'     => $activeShifts,
            'avgHeadcount'     => $totalDepartments > 0 ? (int) round($totalEmployees / $totalDepartments) : 0,
            'departmentMeta'   => [
                'source'   => 'database',
                'brand_id' => $brandId,
            ],
        ];
    }

    public function getDesignationsPageData($brandId = 0): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);

        $designationsTable = $this->tableName('designations');
        $departmentsTable  = $this->tableName('departments');
        $usersTable        = $this->tableName('users');

        $rows = $this->fetchAll(
            "
            SELECT
                des.id,
                des.designation_name,
                des.designation_code,
                des.pay_grade,
                des.level_name,
                des.status,
                des.description,
                dep.department_name,
                COALESCE(parent.designation_name, 'Top Level') AS reports_to,
                COUNT(u.id) AS employees_count
            FROM {$designationsTable} des
            INNER JOIN {$departmentsTable} dep
                ON dep.id = des.department_id
            LEFT JOIN {$designationsTable} parent
                ON parent.id = des.reports_to_designation_id
            LEFT JOIN {$usersTable} u
                ON u.designation_id = des.id
                AND u.brand_id = des.brand_id
                AND u.user_type = 'employee'
                AND u.status = 'active'
            WHERE des.brand_id = ?
            GROUP BY
                des.id,
                des.designation_name,
                des.designation_code,
                des.pay_grade,
                des.level_name,
                des.status,
                des.description,
                dep.department_name,
                parent.designation_name
            ORDER BY dep.department_name ASC, des.designation_name ASC
            ",
            [$brandId]
        );

        $rows = $this->enrichDesignationRowsWithErpCommon($rows, $brandId);
        $designations = [];

        foreach ($rows as $row) {
            $designationName = $row['designation_name'] ?? 'Untitled Designation';
            $designationCode = $row['designation_code'] ?? '';
            $departmentName  = $row['department_name'] ?? 'Not assigned';
            $payGrade        = $row['pay_grade'] ?? '-';
            $levelName       = $row['level_name'] ?? '-';
            $reportsTo       = $row['reports_to'] ?? 'Top Level';
            $employeesCount  = (int) ($row['employees_count'] ?? 0);
            $status          = ucfirst((string) ($row['status'] ?? 'active'));

            $designations[] = [
                // Exact keys required by app/Views/Hrms/pages/designations.php
                'id'         => (int) ($row['id'] ?? 0),
                'title'      => $designationName,
                'department' => $departmentName,
                'grade'      => $payGrade,
                'reports_to' => $reportsTo,
                'employees'  => $employeesCount,

                // Extra keys for forms/filters/future UI
                'name'             => $designationName,
                'code'             => $designationCode,
                'pay_grade'        => $payGrade,
                'payGrade'         => $payGrade,
                'level'            => $levelName,
                'level_name'       => $levelName,
                'reportsTo'        => $reportsTo,
                'headcount'        => $employeesCount,
                'status'           => $status,
                'description'      => $row['description'] ?? '',
                'designation_name' => $designationName,
                'designation_code' => $designationCode,
                'erp_designation_id' => (int) ($row['erp_designation_id'] ?? 0),
                'erp_department_id' => (int) ($row['erp_department_id'] ?? 0),
                'common_source' => (string) ($row['common_source'] ?? 'hrms'),
            ];
        }

        return [
            'designations'      => $designations,
            'totalDesignations' => count($designations),
            'designationMeta'   => [
                'source'   => 'database',
                'brand_id' => $brandId,
            ],
        ];
    }


    public function getDepartmentDetailsPageData($brandId, int $departmentId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $departmentId = (int) $departmentId;
        $emptySummary = array(
            'employees' => 0,
            'designations' => 0,
            'approved_headcount' => 0,
            'joining_soon' => 0,
            'vacancies' => 0,
        );

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $departmentId <= 0) {
            return array(
                'departmentDetail' => array(),
                'departmentDesignations' => array(),
                'departmentEmployees' => array(),
                'departmentSummary' => $emptySummary,
                'notFound' => true,
            );
        }

        $departmentPage = $this->getDepartmentsPageData($brandId);
        $department = array();
        foreach ((array) ($departmentPage['departments'] ?? array()) as $row) {
            if ((int) ($row['id'] ?? 0) === $departmentId) {
                $department = $row;
                break;
            }
        }

        if (empty($department)) {
            return array(
                'departmentDetail' => array(),
                'departmentDesignations' => array(),
                'departmentEmployees' => array(),
                'departmentSummary' => $emptySummary,
                'notFound' => true,
            );
        }

        // The department list is a presentation projection and intentionally
        // omits IDs needed by the detail editor. Resolve the authoritative row.
        $departmentRecord = $this->fetchOne(
            'SELECT id, branch_id, manager_user_id, department_name, department_code, description, status FROM hrms_departments WHERE brand_id = ? AND id = ? LIMIT 1',
            array($brandId, $departmentId)
        );
        if (!empty($departmentRecord)) {
            $department = array_merge($department, $departmentRecord);
            $hod = (int) ($departmentRecord['manager_user_id'] ?? 0);
            if ($hod > 0) {
                $department['hod_employee'] = $this->fetchOne(
                    'SELECT u.id,u.display_name,u.department_id,g.designation_name FROM hrms_users u LEFT JOIN hrms_designations g ON g.id=u.designation_id AND g.brand_id=u.brand_id WHERE u.brand_id=? AND u.id=? AND u.status=\'active\' LIMIT 1',
                    array($brandId, $hod)
                );
            }
        }

        $designationPage = $this->getDesignationsPageData($brandId);
        $designationViewMap = array();
        foreach ((array) ($designationPage['designations'] ?? array()) as $row) {
            $designationViewMap[(int) ($row['id'] ?? 0)] = $row;
        }

        $coverageRows = array();
        try {
            $coverage = $this->getWorkforceCoverage($brandId);
            $coverageRows = is_array($coverage['rows'] ?? null) ? $coverage['rows'] : array();
        } catch (\Throwable $e) {
            log_message('error', 'Department detail workforce coverage failed: ' . $e->getMessage());
        }

        $capacityByDesignation = array();
        foreach ($coverageRows as $row) {
            if ((int) ($row['department_id'] ?? 0) !== $departmentId) {
                continue;
            }
            $designationId = (int) ($row['designation_id'] ?? 0);
            if ($designationId <= 0) {
                continue;
            }
            if (!isset($capacityByDesignation[$designationId])) {
                $capacityByDesignation[$designationId] = array(
                    'approved_headcount' => 0,
                    'current_employees' => 0,
                    'joining_soon' => 0,
                    'recruiting' => 0,
                    'available_vacancies' => 0,
                );
            }
            $capacityByDesignation[$designationId]['approved_headcount'] += (int) ($row['planned_headcount'] ?? $row['approved_headcount'] ?? 0);
            $capacityByDesignation[$designationId]['current_employees'] += (int) ($row['active_employees'] ?? 0);
            $capacityByDesignation[$designationId]['joining_soon'] += (int) ($row['joining_soon'] ?? 0);
            $capacityByDesignation[$designationId]['recruiting'] += (int) ($row['remaining_recruiting'] ?? 0);
            $capacityByDesignation[$designationId]['available_vacancies'] += (int) ($row['unallocated_hiring_need'] ?? 0);
        }

        $designations = array();
        foreach ($this->getDesignationsRaw($brandId) as $raw) {
            if ((int) ($raw['department_id'] ?? 0) !== $departmentId) {
                continue;
            }
            $designationId = (int) ($raw['id'] ?? 0);
            $view = $designationViewMap[$designationId] ?? array();
            $cap = $capacityByDesignation[$designationId] ?? array(
                'approved_headcount' => 0,
                'current_employees' => 0,
                'joining_soon' => 0,
                'recruiting' => 0,
                'available_vacancies' => 0,
            );
            $designations[] = array_merge($raw, $view, $cap, array(
                'id' => $designationId,
                'title' => (string) ($view['title'] ?? $raw['designation_name'] ?? 'Designation'),
                'code' => (string) ($view['code'] ?? $raw['designation_code'] ?? ''),
                'level' => (string) ($view['level'] ?? $raw['level_name'] ?? ''),
            ));
        }

        $employees = $this->getEmployeesForList($brandId, array(
            'department_id' => $departmentId,
            'status' => 'active',
            'limit' => 500,
        ));
        $reportingLines = $this->getDepartmentReportingLines($brandId, $departmentId);
        $detailEmployees = array();
        foreach ($employees as $employee) {
            $line = $reportingLines[(int) ($employee['db_id'] ?? 0)] ?? array();
            $detailEmployees[] = array(
                'employee_id' => (int) ($employee['db_id'] ?? 0),
                'display_name' => (string) ($employee['name'] ?? ''),
                'name' => (string) ($employee['name'] ?? ''),
                'employee_code' => (string) ($employee['id'] ?? ''),
                'designation_name' => (string) ($employee['designation'] ?? ''),
                'department_name' => (string) ($employee['department'] ?? ''),
                'branch_name' => (string) ($employee['branch'] ?? ''),
                'reporting_manager_id' => (int) ($line['manager_user_id'] ?? 0),
                'reporting_manager_name' => (string) ($line['manager_name'] ?? 'Not assigned'),
                'employment_type' => (string) ($employee['employment_type'] ?? ''),
                'joining_date' => (string) ($employee['joining'] ?? ''),
            );
        }

        $summary = $emptySummary;
        $summary['employees'] = count($detailEmployees);
        $summary['designations'] = count($designations);
        foreach ($designations as $row) {
            $summary['approved_headcount'] += (int) ($row['approved_headcount'] ?? 0);
            $summary['joining_soon'] += (int) ($row['joining_soon'] ?? 0);
            $summary['vacancies'] += (int) ($row['available_vacancies'] ?? 0);
        }

        return array(
            'departmentDetail' => $department,
            'departmentDesignations' => $designations,
            'departmentEmployees' => $detailEmployees,
            'departmentSummary' => $summary,
            'notFound' => false,
        );
    }

    public function getDepartmentStaffOptions($brandId): array
    {
        return $this->fetchAll(
            'SELECT u.id,u.display_name,u.employee_code,u.branch_id,u.department_id,u.designation_id,d.department_name,g.designation_name FROM hrms_users u LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id LEFT JOIN hrms_designations g ON g.id=u.designation_id AND g.brand_id=u.brand_id WHERE u.brand_id=? AND u.status=\'active\' AND u.user_type=\'employee\' ORDER BY u.display_name,u.id LIMIT 500',
            array($brandId)
        );
    }

    public function getActiveDepartmentEmployees($brandId, int $departmentId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $departmentId <= 0) return array();
        return $this->fetchAll(
            "SELECT id, display_name, employee_code, department_id, designation_id
             FROM hrms_users WHERE brand_id = ? AND department_id = ?
               AND user_type = 'employee' AND status = 'active'
             ORDER BY display_name, id",
            array($brandId, $departmentId)
        );
    }

    public function hasReportingAssignmentHistory(): bool
    {
        return $this->tableExists('hrms_employee_job_assignments');
    }

    public function getDepartmentReportingLines($brandId, int $departmentId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $departmentId <= 0 || !$this->tableExists('hrms_employee_job_assignments')) {
            return array();
        }
        $rows = $this->fetchAll(
            "SELECT u.id AS employee_id, ja.reports_to_user_id AS manager_user_id,
                    mgr.display_name AS manager_name
             FROM hrms_users u
             LEFT JOIN hrms_employee_job_assignments ja ON ja.id = (
                 SELECT j.id FROM hrms_employee_job_assignments j
                 WHERE j.brand_id = u.brand_id AND j.user_id = u.id AND j.status = 'active'
                 ORDER BY j.effective_from DESC, j.id DESC LIMIT 1
             )
             LEFT JOIN hrms_users mgr ON mgr.id = ja.reports_to_user_id AND mgr.brand_id = u.brand_id
             WHERE u.brand_id = ? AND u.department_id = ? AND u.user_type = 'employee' AND u.status = 'active'",
            array($brandId, $departmentId)
        );
        $result = array();
        foreach ($rows as $row) {
            $id = (int) ($row['employee_id'] ?? 0);
            if ($id > 0) {
                $result[$id] = array(
                    'manager_user_id' => (int) ($row['manager_user_id'] ?? 0),
                    'manager_name' => (string) ($row['manager_name'] ?? 'Not assigned'),
                );
            }
        }
        return $result;
    }

    public function getDesignationDetailsPageData($brandId, int $designationId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $designationId = (int) $designationId;
        $emptySummary = array(
            'approved_headcount' => 0,
            'current_employees' => 0,
            'joining_soon' => 0,
            'vacancies' => 0,
        );

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $designationId <= 0) {
            return array(
                'designationDetail' => array(),
                'designationDepartment' => array(),
                'designationEmployees' => array(),
                'designationSummary' => $emptySummary,
                'notFound' => true,
            );
        }

        $designationPage = $this->getDesignationsPageData($brandId);
        $designation = array();
        foreach ((array) ($designationPage['designations'] ?? array()) as $row) {
            if ((int) ($row['id'] ?? 0) === $designationId) {
                $designation = $row;
                break;
            }
        }

        $rawDesignation = array();
        foreach ($this->getDesignationsRaw($brandId) as $row) {
            if ((int) ($row['id'] ?? 0) === $designationId) {
                $rawDesignation = $row;
                break;
            }
        }

        if (empty($designation) && empty($rawDesignation)) {
            return array(
                'designationDetail' => array(),
                'designationDepartment' => array(),
                'designationEmployees' => array(),
                'designationSummary' => $emptySummary,
                'notFound' => true,
            );
        }

        $designation = array_merge($rawDesignation, $designation);
        $departmentId = (int) ($designation['department_id'] ?? $rawDesignation['department_id'] ?? 0);
        $department = array();
        if ($departmentId > 0) {
            $department = $this->fetchOne(
                'SELECT id, department_name, manager_user_id, status FROM hrms_departments WHERE brand_id = ? AND id = ? LIMIT 1',
                array($brandId, $departmentId)
            );
            foreach ((array) (($this->getDepartmentsPageData($brandId))['departments'] ?? array()) as $row) {
                if ((int) ($row['id'] ?? 0) === $departmentId) {
                    $department = array_merge($row, $department);
                    break;
                }
            }
        }

        $summary = $emptySummary;
        try {
            $coverage = $this->getWorkforceCoverage($brandId);
            foreach ((array) ($coverage['rows'] ?? array()) as $row) {
                if ((int) ($row['designation_id'] ?? 0) !== $designationId) {
                    continue;
                }
                $summary['approved_headcount'] += (int) ($row['planned_headcount'] ?? $row['approved_headcount'] ?? 0);
                $summary['current_employees'] += (int) ($row['active_employees'] ?? 0);
                $summary['joining_soon'] += (int) ($row['joining_soon'] ?? 0);
                $summary['vacancies'] += (int) ($row['unallocated_hiring_need'] ?? 0);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Designation detail workforce coverage failed: ' . $e->getMessage());
        }

        $employees = $this->getEmployeesForList($brandId, array(
            'designation_id' => $designationId,
            'status' => 'active',
            'limit' => 500,
        ));
        $reportingLines = $this->getDepartmentReportingLines($brandId, $departmentId);
        $detailEmployees = array();
        foreach ($employees as $employee) {
            $line = $reportingLines[(int) ($employee['db_id'] ?? 0)] ?? array();
            $detailEmployees[] = array(
                'employee_id' => (int) ($employee['db_id'] ?? 0),
                'display_name' => (string) ($employee['name'] ?? ''),
                'name' => (string) ($employee['name'] ?? ''),
                'employee_code' => (string) ($employee['id'] ?? ''),
                'designation_name' => (string) ($employee['designation'] ?? ''),
                'department_name' => (string) ($employee['department'] ?? ''),
                'branch_name' => (string) ($employee['branch'] ?? ''),
                'reporting_manager_id' => (int) ($line['manager_user_id'] ?? 0),
                'reporting_manager_name' => (string) ($line['manager_name'] ?? 'Not assigned'),
                'employment_type' => (string) ($employee['employment_type'] ?? ''),
                'joining_date' => (string) ($employee['joining'] ?? ''),
            );
        }
        if ($summary['current_employees'] === 0 && !empty($detailEmployees)) {
            $summary['current_employees'] = count($detailEmployees);
        }

        return array(
            'designationDetail' => $designation,
            'designationDepartment' => $department,
            'designationEmployees' => $detailEmployees,
            'designationSummary' => $summary,
            'notFound' => false,
        );
    }

    public function getTotalEmployees($brandId = 0): int
    {
        return $this->countRows('users', "brand_id = ? AND user_type = 'employee'", [$brandId]);
    }

    public function getActiveEmployees($brandId = 0): int
    {
        return $this->countRows('users', "brand_id = ? AND user_type = 'employee' AND status = 'active'", [$brandId]);
    }

    public function getLoginUsersCount($brandId = 0): int
    {
        return $this->countRows('users', "brand_id = ? AND can_login = 1 AND status = 'active'", [$brandId]);
    }

    public function getDepartmentsCount($brandId = 0): int
    {
        $erpCount = $this->countErpCommonByCodeMap($brandId, 'departments');
        return $erpCount > 0 ? $erpCount : $this->countRows('departments', "brand_id = ? AND status = 'active'", [$brandId]);
    }

    public function getDesignationsCount($brandId = 0): int
    {
        $erpCount = $this->countErpCommonByCodeMap($brandId, 'designations');
        return $erpCount > 0 ? $erpCount : $this->countRows('designations', "brand_id = ? AND status = 'active'", [$brandId]);
    }

    public function getBranchesCount($brandId = 0): int
    {
        $erpCount = $this->countErpCommonByCodeMap($brandId, 'branches');
        return $erpCount > 0 ? $erpCount : $this->countRows('branches', "brand_id = ? AND status = 'active'", [$brandId]);
    }

    public function getEmployeeSummary($brandId = 0, array $employees = array()): array
    {
        if (!empty($employees)) {
            $summary = array(
                'active' => 0,
                'probation' => 0,
                'inactive' => 0,
                'missing_device' => 0,
                'login_enabled' => 0,
                'pending_docs' => 0,
                'approved_workforce' => 0,
                'review_required' => 0,
                'test_demo' => 0,
                'assigned' => 0,
            );

            foreach ($employees as $employee) {
                $status = strtolower((string) ($employee['raw_status'] ?? $employee['status'] ?? ''));
                $recordClass = (string) ($employee['record_classification'] ?? 'workforce');
                $qualityState = (string) ($employee['quality_state'] ?? 'review_required');

                if ($recordClass === 'test_demo') {
                    $summary['test_demo']++;
                    continue;
                }

                if ($recordClass === 'identity_review') {
                    $summary['review_required']++;
                    continue;
                }

                if ($status === 'active') {
                    $summary['active']++;
                    $summary['approved_workforce']++;
                } else {
                    $summary['inactive']++;
                }
                if ((string) ($employee['employment_stage'] ?? '') === 'probation') {
                    $summary['probation']++;
                }
                if (empty($employee['biometric_code'])) {
                    $summary['missing_device']++;
                }
                if ($status === 'active' && (int) ($employee['can_login'] ?? 0) === 1) {
                    $summary['login_enabled']++;
                }
                if ((int) ($employee['primary_assignment_id'] ?? 0) > 0) {
                    $summary['assigned']++;
                }
                if ($status === 'active' && $qualityState !== 'ready') {
                    $summary['review_required']++;
                }
            }

            return $summary;
        }

        $usersTable = $this->tableName('users');

        $active = $this->fetchOne("SELECT COUNT(*) AS total FROM {$usersTable} WHERE brand_id = ? AND user_type = 'employee' AND status = 'active'", [$brandId]);
        $inactive = $this->fetchOne("SELECT COUNT(*) AS total FROM {$usersTable} WHERE brand_id = ? AND user_type = 'employee' AND status IN ('inactive', 'blocked', 'resigned')", [$brandId]);
        $missingDevice = $this->fetchOne("SELECT COUNT(*) AS total FROM {$usersTable} WHERE brand_id = ? AND user_type = 'employee' AND (biometric_code IS NULL OR biometric_code = '')", [$brandId]);
        $loginEnabled = $this->fetchOne("SELECT COUNT(*) AS total FROM {$usersTable} WHERE brand_id = ? AND user_type = 'employee' AND can_login = 1 AND status = 'active'", [$brandId]);

        return [
            'active'         => (int) ($active['total'] ?? 0),
            'probation'      => 0,
            'inactive'       => (int) ($inactive['total'] ?? 0),
            'missing_device' => (int) ($missingDevice['total'] ?? 0),
            'login_enabled'  => (int) ($loginEnabled['total'] ?? 0),
            'pending_docs'   => 0,
            'approved_workforce' => 0,
            'review_required' => 0,
            'test_demo' => 0,
            'assigned' => 0,
        ];
    }

    public function getBranchesRaw($brandId = 0): array
    {
        $table = $this->tableName('branches');
        $rows = $this->fetchAll("SELECT id, branch_name, branch_code FROM {$table} WHERE brand_id = ? AND status = 'active' ORDER BY branch_name ASC", [$brandId]);
        return $this->enrichBranchRowsWithErpCommon($rows, $brandId);
    }

    public function getDepartmentsRaw($brandId = 0): array
    {
        $table = $this->tableName('departments');
        $rows = $this->fetchAll("SELECT id, branch_id, department_name, department_code FROM {$table} WHERE brand_id = ? AND status = 'active' ORDER BY department_name ASC", [$brandId]);
        return $this->enrichDepartmentRowsWithErpCommon($rows, $brandId);
    }

    public function getDesignationsRaw($brandId = 0): array
    {
        $table = $this->tableName('designations');
        $rows = $this->fetchAll("SELECT id, department_id, designation_name, designation_code, pay_grade, level_name FROM {$table} WHERE brand_id = ? AND status = 'active' ORDER BY designation_name ASC", [$brandId]);
        // Only assignable designations: both designation AND its parent department are active.
        $validDepartments = $this->fetchAll("SELECT id FROM " . $this->tableName('departments') . " WHERE brand_id=? AND status='active'", [$brandId]);
        $validIds = array_fill_keys(array_map('intval', array_column($validDepartments, 'id')), true);
        $rows = array_values(array_filter($rows, static function ($row) use ($validIds) {
            return isset($validIds[(int) ($row['department_id'] ?? 0)]);
        }));
        return $this->enrichDesignationRowsWithErpCommon($rows, $brandId);
    }

    public function getRolesRaw(): array
    {
        $table = $this->tableName('roles');
        return $this->fetchAll("SELECT id, role_key, role_name FROM {$table} WHERE status = 'active' ORDER BY role_name ASC");
    }

    public function getBranchesForFilter($brandId = 0): array
    {
        $options = ['All Branches'];
        foreach ($this->getBranchesRaw($brandId) as $row) {
            $options[] = $row['branch_name'];
        }
        return $options;
    }

    public function getDepartmentsForFilter($brandId = 0): array
    {
        $options = ['All Departments'];
        foreach ($this->getDepartmentsRaw($brandId) as $row) {
            $options[] = $row['department_name'];
        }
        return $options;
    }

    public function getDesignationsForFilter($brandId = 0): array
    {
        $options = ['All Designations'];
        foreach ($this->getDesignationsRaw($brandId) as $row) {
            $options[] = $row['designation_name'];
        }
        return $options;
    }

    public function getRolesForFilter(): array
    {
        $options = ['All Roles'];
        foreach ($this->getRolesRaw() as $row) {
            $options[] = $row['role_name'];
        }
        return $options;
    }


    /**
     * Verify an eFactor account and prepare safe HRMS + ERP identity fields.
     * HRMS external_user_id continues to store the ERP user id; factor_user_id stores factor_db2.users.id.
     */
    public function prepareEfactorEmployeePayload($brandId, array $data, int $employeeId = 0, int $actorUserId = 0): array
    {
        $factorUserId = (int) ($data['factor_user_id'] ?? ($data['efactor_user_id'] ?? 0));
        $email = trim((string) ($data['efactor_email'] ?? ($data['external_email'] ?? ($data['work_email'] ?? ($data['personal_email'] ?? '')))));
        $mobile = trim((string) ($data['efactor_mobile'] ?? ($data['mobile'] ?? '')));

        $identityInput = $this->validateEfactorIdentityInput($factorUserId, $email, $mobile);
        if (empty($identityInput['success'])) {
            return array(
                'success' => false,
                'message' => (string) ($identityInput['message'] ?? 'Enter eFactor User ID, email, and mobile number, then verify again.'),
            );
        }

        $resolvedIdentity = $this->resolveEfactorUserIdentifiers($factorUserId, $email, $mobile);
        if (empty($resolvedIdentity['success'])) {
            return array(
                'success' => false,
                'reason' => (string) ($resolvedIdentity['reason'] ?? 'not_found'),
                'message' => (string) ($resolvedIdentity['message'] ?? 'No matching eFactor account was found.'),
            );
        }
        $factorUser = is_array($resolvedIdentity['user'] ?? null) ? $resolvedIdentity['user'] : array();

        if (!$this->isEfactorUserUsable($factorUser)) {
            return array(
                'success' => false,
                'message' => 'The matched eFactor user is inactive or deleted.',
            );
        }

        $duplicate = $this->findDuplicateFactorEmployee($brandId, (int) $factorUser['id'], $employeeId);
        if (!empty($duplicate)) {
            return array(
                'success' => false,
                'message' => 'This eFactor user is already linked to employee ' . (($duplicate['employee_code'] ?? '') ?: ('#' . (int) $duplicate['id'])) . '.',
            );
        }

        $erpUserId = $this->syncEfactorUserToErp($brandId, $factorUser, $data, $actorUserId);
        if ($erpUserId > 0) {
            $duplicate = $this->findDuplicateFactorEmployee($brandId, (int) $factorUser['id'], $employeeId, $erpUserId);
            if (!empty($duplicate)) {
                return array(
                    'success' => false,
                    'message' => 'This eFactor user is already linked to employee ' . (($duplicate['employee_code'] ?? '') ?: ('#' . (int) $duplicate['id'])) . '.',
                );
            }
        }
        if ($erpUserId <= 0) {
            return array(
                'success' => false,
                'message' => 'The eFactor user was found, but ERP user sync failed.',
            );
        }

        $payload = array(
            'external_email' => $this->nullIfEmpty($factorUser['email'] ?? null),
            'main_user_sync_status' => 'synced',
            'main_user_sync_error' => null,
            'main_user_synced_at' => $this->now(),
        );

        if ($this->hasColumn($this->tableName('users'), 'factor_user_id')) {
            $payload['factor_user_id'] = (int) $factorUser['id'];
        }
        if ($this->hasColumn($this->tableName('users'), 'factor_verified_at')) {
            $payload['factor_verified_at'] = $this->now();
        }
        if (empty($data['work_email']) && !empty($factorUser['email'])) {
            $payload['work_email'] = (string) $factorUser['email'];
        }
        if (empty($data['mobile']) && !empty($factorUser['phone'])) {
            $payload['mobile'] = (string) $factorUser['phone'];
        }
        if (empty($data['first_name']) && !empty($factorUser['first_name'])) {
            $payload['first_name'] = (string) $factorUser['first_name'];
        }
        if (empty($data['last_name']) && !empty($factorUser['last_name'])) {
            $payload['last_name'] = (string) $factorUser['last_name'];
        }

        return array(
            'success' => true,
            'employee_payload' => $payload,
            'factor_user' => $factorUser,
            'erp_user_id' => $erpUserId,
            'reason' => 'verified',
        );
    }

    public function verifyEfactorUser($brandId, array $data, int $employeeId = 0): array
    {
        $factorUserId = (int) ($data['factor_user_id'] ?? ($data['efactor_user_id'] ?? 0));
        $email = trim((string) ($data['efactor_email'] ?? ($data['email'] ?? ($data['work_email'] ?? ''))));
        $mobile = trim((string) ($data['efactor_mobile'] ?? ($data['mobile'] ?? '')));

        $identityInput = $this->validateEfactorIdentityInput($factorUserId, $email, $mobile);
        if (empty($identityInput['success'])) {
            return array('found' => false, 'message' => (string) ($identityInput['message'] ?? 'Enter eFactor User ID, email, and mobile number.'));
        }

        $resolvedIdentity = $this->resolveEfactorUserIdentifiers($factorUserId, $email, $mobile);
        if (empty($resolvedIdentity['success'])) {
            return array(
                'found' => false,
                'reason' => (string) ($resolvedIdentity['reason'] ?? 'not_found'),
                'message' => (string) ($resolvedIdentity['message'] ?? 'No matching eFactor account was found.'),
            );
        }

        return $this->buildEfactorVerificationResult(
            $brandId,
            is_array($resolvedIdentity['user'] ?? null) ? $resolvedIdentity['user'] : array(),
            $employeeId
        );
    }

    /**
     * Recruitment onboarding verification intentionally does not ask HR for the
     * eFactor user id. The candidate registers in eFactor with the same email
     * and mobile number, then onboarding stores the matched eFactor user id.
     */
    public function verifyEfactorUserByEmailMobile($brandId, string $email, string $mobile, int $employeeId = 0): array
    {
        $email = trim((string) $email);
        $mobile = trim((string) $mobile);
        $digits = $this->normalizePhoneDigits($mobile);

        if ($email === '' || $digits === '') {
            return array(
                'found' => false,
                'message' => 'Candidate email and mobile number are required for eFactor onboarding verification.',
            );
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return array(
                'found' => false,
                'message' => 'Candidate eFactor email address is invalid.',
            );
        }

        if (strlen($digits) < 8) {
            return array(
                'found' => false,
                'message' => 'Candidate eFactor mobile number is invalid.',
            );
        }

        $resolvedIdentity = $this->resolveEfactorUserIdentifiers(0, $email, $mobile);
        if (empty($resolvedIdentity['success'])) {
            return array(
                'found' => false,
                'reason' => (string) ($resolvedIdentity['reason'] ?? 'not_found'),
                'message' => (string) ($resolvedIdentity['message'] ?? 'No eFactor account matched this candidate email and mobile number.'),
            );
        }

        return $this->buildEfactorVerificationResult(
            $brandId,
            is_array($resolvedIdentity['user'] ?? null) ? $resolvedIdentity['user'] : array(),
            $employeeId
        );
    }

    private function buildEfactorVerificationResult($brandId, array $factorUser, int $employeeId = 0): array
    {
        $usable = $this->isEfactorUserUsable($factorUser);
        $duplicate = $this->findDuplicateFactorEmployee($brandId, (int) ($factorUser['id'] ?? 0), $employeeId);

        return array(
            'found' => true,
            'usable' => $usable,
            'duplicate' => !empty($duplicate),
            'duplicate_employee' => $duplicate,
            'user' => array(
                'id' => (int) ($factorUser['id'] ?? 0),
                'first_name' => (string) ($factorUser['first_name'] ?? ''),
                'last_name' => (string) ($factorUser['last_name'] ?? ''),
                'display_name' => trim((string) (($factorUser['first_name'] ?? '') . ' ' . ($factorUser['last_name'] ?? ''))),
                'email' => (string) ($factorUser['email'] ?? ''),
                'phone' => (string) ($factorUser['phone'] ?? ''),
                'status' => (string) ($factorUser['status'] ?? ''),
                'disable_login' => (int) ($factorUser['disable_login'] ?? 0),
                'deleted' => (int) ($factorUser['deleted'] ?? 0),
            ),
            'message' => $usable && empty($duplicate) ? 'eFactor user verified.' : 'eFactor user found, but cannot be linked safely.',
        );
    }


    public function getFactorDocumentTypes(): array
    {
        $fallback = array(
            array('id' => 0, 'document_type_code' => 'aadhaar', 'document_type_name' => 'Aadhaar Card', 'document_category' => 'identity'),
            array('id' => 0, 'document_type_code' => 'pan', 'document_type_name' => 'PAN Card', 'document_category' => 'identity'),
            array('id' => 0, 'document_type_code' => 'passport', 'document_type_name' => 'Passport', 'document_category' => 'identity'),
            array('id' => 0, 'document_type_code' => 'voter_id', 'document_type_name' => 'Voter ID', 'document_category' => 'identity'),
            array('id' => 0, 'document_type_code' => 'cancelled_cheque', 'document_type_name' => 'Cancelled Cheque', 'document_category' => 'bank'),
            array('id' => 0, 'document_type_code' => 'education_certificate', 'document_type_name' => 'Education Certificate', 'document_category' => 'education'),
            array('id' => 0, 'document_type_code' => 'experience_letter', 'document_type_name' => 'Experience Letter', 'document_category' => 'employment'),
            array('id' => 0, 'document_type_code' => 'custom', 'document_type_name' => 'Custom Document', 'document_category' => 'custom'),
        );

        try {
            $db = $this->factorDb();
            if (!$this->factorTableExists('user_document_types')) {
                return $fallback;
            }

            $extraColumns = '';
            if ($this->factorColumnExists('user_document_types', 'field_schema_json')) {
                $extraColumns .= ', field_schema_json';
            }
            if ($this->factorColumnExists('user_document_types', 'file_schema_json')) {
                $extraColumns .= ', file_schema_json';
            }
            if ($this->factorColumnExists('user_document_types', 'is_custom_allowed')) {
                $extraColumns .= ', is_custom_allowed';
            }

            $rows = $db->query(
                "SELECT id, document_type_code, document_type_name, document_category, description, requires_number, requires_issue_date, requires_expiry_date, requires_front_file, requires_back_file, requires_single_file, is_system, status, sort_order{$extraColumns}
                 FROM user_document_types
                 WHERE status = 'active'
                 ORDER BY sort_order ASC, document_type_name ASC"
            )->getResultArray();

            if (!is_array($rows) || empty($rows)) {
                return $fallback;
            }

            foreach ($rows as $index => $row) {
                $fieldSchema = $row['field_schema_json'] ?? null;
                $fileSchema = $row['file_schema_json'] ?? null;
                $rows[$index]['field_schema'] = $this->decodeJsonArray($fieldSchema);
                $rows[$index]['file_schema'] = $this->decodeJsonArray($fileSchema);
            }

            return $rows;
        } catch (\Throwable $e) {
            log_message('error', 'factor document type lookup failed: ' . $e->getMessage());
            return $fallback;
        }
    }

    public function getFactorUserDocuments(int $factorUserId): array
    {
        $factorUserId = (int) $factorUserId;
        if ($factorUserId <= 0) {
            return array();
        }

        try {
            if (!$this->factorTableExists('user_documents') || !$this->factorTableExists('user_document_files')) {
                return array();
            }

            $db = $this->factorDb();
            $documents = $db->query(
                "SELECT d.id, d.document_uuid, d.user_id, d.document_type_id, d.document_type_code, d.document_type_name,
                        d.document_category, d.document_number_last4, d.document_text_json, d.issue_date, d.expiry_date,
                        d.issue_country, d.issue_state, d.verification_status, d.verified_at, d.rejection_reason,
                        d.source_module, d.source_reference_type, d.source_reference_id, d.is_primary, d.status,
                        d.created_at, d.updated_at
                 FROM user_documents d
                 WHERE d.user_id = ?
                   AND d.deleted = 0
                   AND d.status <> 'deleted'
                 ORDER BY d.updated_at DESC, d.id DESC",
                array($factorUserId)
            )->getResultArray();

            if (empty($documents)) {
                return array();
            }

            $ids = array();
            foreach ($documents as $document) {
                $ids[] = (int) ($document['id'] ?? 0);
            }
            $ids = array_values(array_filter(array_unique($ids)));

            $filesByDocument = array();
            if (!empty($ids)) {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $files = $db->query(
                    "SELECT id, document_id, file_uuid, file_label, original_name, stored_name, file_path, file_url,
                            mime_type, extension, size_bytes, file_hash, storage_driver, version_no, is_current,
                            uploaded_by_user_id, uploaded_at, status
                     FROM user_document_files
                     WHERE document_id IN ({$placeholders})
                       AND deleted = 0
                       AND status <> 'deleted'
                     ORDER BY document_id ASC, is_current DESC, version_no DESC, id DESC",
                    $ids
                )->getResultArray();

                foreach ($files as $file) {
                    $documentId = (int) ($file['document_id'] ?? 0);
                    if (!isset($filesByDocument[$documentId])) {
                        $filesByDocument[$documentId] = array();
                    }
                    $filesByDocument[$documentId][] = $file;
                }
            }

            foreach ($documents as $index => $document) {
                $textJson = $document['document_text_json'] ?? null;
                $textDetails = array();
                if (is_string($textJson) && trim($textJson) !== '') {
                    $decoded = json_decode($textJson, true);
                    $textDetails = is_array($decoded) ? $decoded : array();
                }
                $textDetails = $this->sanitizeFactorDocumentTextDetails($textDetails);
                $documentId = (int) ($document['id'] ?? 0);
                $last4 = trim((string) ($document['document_number_last4'] ?? ''));
                $documents[$index]['document_number_masked'] = $last4 !== '' ? ('XXXX' . $last4) : '';
                $documents[$index]['text_details'] = $textDetails;
                $documents[$index]['files'] = $filesByDocument[$documentId] ?? array();
                unset($documents[$index]['document_text_json']);
            }

            return $documents;
        } catch (\Throwable $e) {
            log_message('error', 'factor user documents lookup failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * Resolve one Factor-owned Employee Master file for an authenticated
     * controller. Raw storage references must never be returned to browsers.
     */
    public function getFactorUserDocumentFile(
        int $factorUserId,
        int $documentId,
        int $fileId
    ): array {
        if ($factorUserId <= 0 || $documentId <= 0 || $fileId <= 0) {
            return array();
        }

        try {
            if (!$this->factorTableExists('user_documents') || !$this->factorTableExists('user_document_files')) {
                return array();
            }

            return $this->factorDb()->query(
                "SELECT f.id, f.document_id, f.file_uuid, f.file_label, f.original_name,
                        f.stored_name, f.file_path, f.file_url, f.mime_type, f.extension,
                        f.size_bytes, f.version_no, f.is_current, f.status,
                        d.user_id, d.document_type_code, d.document_category
                 FROM user_document_files f
                 INNER JOIN user_documents d
                    ON d.id = f.document_id
                   AND d.deleted = 0
                   AND d.status <> 'deleted'
                 WHERE d.user_id = ?
                   AND d.id = ?
                   AND f.id = ?
                   AND f.deleted = 0
                   AND f.status <> 'deleted'
                 LIMIT 1",
                array($factorUserId, $documentId, $fileId)
            )->getRowArray() ?: array();
        } catch (\Throwable $e) {
            log_message('error', 'factor employee document file lookup failed: ' . $e->getMessage());
            return array();
        }
    }

    public function saveFactorUserDocument(int $factorUserId, array $data, $uploadedFiles = null, int $actorUserId = 0): array
    {
        $factorUserId = (int) $factorUserId;
        $actorUserId = (int) $actorUserId;

        if ($factorUserId <= 0) {
            return array('success' => false, 'message' => 'Invalid eFactor user ID.');
        }

        try {
            if (!$this->factorTableExists('user_documents') || !$this->factorTableExists('user_document_files')) {
                return array(
                    'success' => false,
                    'message' => 'factor_db2 personal document tables are missing. Run factor_db2_universal_user_assets_patch.sql first.',
                );
            }

            if (!$this->factorUserExists($factorUserId)) {
                return array('success' => false, 'message' => 'The selected eFactor user does not exist.');
            }

            $db = $this->factorDb();
            $documentId = (int) ($data['document_id'] ?? 0);
            $typeCode = $this->normalizeCode($data['document_type_code'] ?? 'custom');
            if ($typeCode === '') {
                $typeCode = 'custom';
            }

            $type = $this->findFactorDocumentType($typeCode);
            $documentTypeId = (int) ($type['id'] ?? 0);
            $documentTypeName = trim((string) ($type['document_type_name'] ?? ''));
            $documentCategory = trim((string) ($type['document_category'] ?? 'custom'));

            if ($documentTypeName === '') {
                $documentTypeName = ucwords(str_replace('_', ' ', $typeCode));
            }
            if ($documentCategory === '') {
                $documentCategory = 'custom';
            }

            $sourceModule = $this->normalizeCode($data['source_module'] ?? 'hrms');
            if ($sourceModule === '') {
                $sourceModule = 'hrms';
            }
            $sourceReferenceType = $this->normalizeCode($data['source_reference_type'] ?? 'manual_employee_form');
            if ($sourceReferenceType === '') {
                $sourceReferenceType = 'manual_employee_form';
            }
            $sourceReferenceId = trim((string) ($data['source_reference_id'] ?? ''));
            if ($sourceReferenceId === '') {
                $sourceReferenceId = (string) $actorUserId;
            }

            $textDetails = $this->collectFactorDocumentTextDetails($data);
            $documentNumber = $this->pickFactorDocumentNumber($data, $textDetails);
            $textDetails = $this->sanitizeFactorDocumentTextDetails($textDetails);
            $numberHash = null;
            $numberLast4 = null;
            if ($documentNumber !== '') {
                $normalizedNumber = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $documentNumber));
                if ($normalizedNumber !== '') {
                    $numberHash = hash('sha256', $normalizedNumber);
                    $numberLast4 = substr($normalizedNumber, -4);
                }
            }

            $textDetails['captured_from_module'] = $sourceModule;
            $textDetails['captured_at'] = date('Y-m-d H:i:s');
            $textDetails = array_filter($textDetails, static function ($value) {
                return $value !== null && $value !== '' && $value !== array();
            });

            $issueDate = $this->safeDate($data['issue_date'] ?? ($textDetails['issue_date'] ?? null));
            $expiryDate = $this->safeDate($data['expiry_date'] ?? ($textDetails['expiry_date'] ?? null));
            $issueCountry = strtoupper(trim((string) ($data['issue_country'] ?? ($textDetails['issue_country'] ?? ($textDetails['country'] ?? 'IN')))));
            $issueState = trim((string) ($data['issue_state'] ?? ($textDetails['issue_state'] ?? ($textDetails['state'] ?? ''))));
            $now = date('Y-m-d H:i:s');

            $existing = array();
            if ($documentId > 0) {
                $existing = $db->query(
                    "SELECT * FROM user_documents WHERE id = ? AND user_id = ? AND deleted = 0 AND status <> 'deleted' LIMIT 1",
                    array($documentId, $factorUserId)
                )->getRowArray() ?: array();

                if (empty($existing)) {
                    return array('success' => false, 'message' => 'Document record was not found for this eFactor user.');
                }
            }

            $documentUuid = trim((string) ($existing['document_uuid'] ?? ''));
            if ($documentUuid === '') {
                $documentUuid = $this->generateUuid();
            }

            $row = array(
                'user_id' => $factorUserId,
                'document_type_id' => $documentTypeId > 0 ? $documentTypeId : null,
                'document_type_code' => $typeCode,
                'document_type_name' => $documentTypeName,
                'document_category' => $documentCategory,
                'document_text_json' => !empty($textDetails) ? json_encode($textDetails, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
                'issue_date' => $issueDate,
                'expiry_date' => $expiryDate,
                'issue_country' => $issueCountry !== '' ? $issueCountry : null,
                'issue_state' => $issueState !== '' ? $issueState : null,
                'verification_status' => 'pending',
                'source_module' => $sourceModule,
                'source_reference_type' => $sourceReferenceType,
                'source_reference_id' => $sourceReferenceId !== '' ? $sourceReferenceId : null,
                'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'updated_at' => $now,
            );

            if ($numberHash !== null) {
                $row['document_number_hash'] = $numberHash;
                $row['document_number_last4'] = $numberLast4;
            }

            if ($documentId > 0) {
                $db->table('user_documents')->where('id', $documentId)->where('user_id', $factorUserId)->update($row);
            } else {
                $row['document_uuid'] = $documentUuid;
                $row['created_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
                $row['created_at'] = $now;
                $db->table('user_documents')->insert($row);
                $documentId = (int) $db->insertID();
            }

            if ($documentId <= 0) {
                return array('success' => false, 'message' => 'Unable to save document metadata.');
            }

            $fileResults = array();
            $normalizedFiles = $this->normalizeUploadedDocumentFiles($uploadedFiles);
            foreach ($normalizedFiles as $fileLabel => $uploadedFile) {
                $filePayload = $data;
                $filePayload['file_label'] = $fileLabel;
                $fileResult = $this->saveFactorDocumentFile($factorUserId, $documentId, $documentUuid, $filePayload, $uploadedFile, $actorUserId);
                if (empty($fileResult['success'])) {
                    return $fileResult;
                }
                if (!empty($fileResult['file_id'])) {
                    $fileResults[] = $fileResult;
                }
            }

            $this->insertFactorAssetLog($factorUserId, 'document', $documentId, $documentId > 0 && !empty($existing) ? 'changed' : 'submitted', $actorUserId, array(
                'document_type_code' => $typeCode,
                'source_module' => $sourceModule,
                'source_reference_type' => $sourceReferenceType,
                'source_reference_id' => $sourceReferenceId,
            ));

            return array(
                'success' => true,
                'factor_user_id' => $factorUserId,
                'document_id' => $documentId,
                'document_uuid' => $documentUuid,
                'files' => $fileResults,
            );
        } catch (\Throwable $e) {
            log_message('error', 'factor user document save failed: ' . $e->getMessage());
            return array(
                'success' => false,
                'message' => 'Unable to save personal document.',
                'debug' => $this->publicSaveDebug($e),
            );
        }
    }

    public function getFactorUserBankAccounts(int $factorUserId): array
    {
        $factorUserId = (int) $factorUserId;
        if ($factorUserId <= 0) {
            return array();
        }

        try {
            if (!$this->factorTableExists('user_bank_accounts')) {
                return array();
            }

            $db = $this->factorDb();
            $purposeJoin = $this->factorTableExists('user_bank_account_purposes')
                ? "LEFT JOIN user_bank_account_purposes p ON p.bank_account_id = b.id AND p.user_id = b.user_id AND p.purpose_code = 'payroll' AND p.is_enabled = 1"
                : "";
            $purposeSelect = $this->factorTableExists('user_bank_account_purposes')
                ? ", COALESCE(MAX(p.is_primary), 0) AS is_primary_payroll, COALESCE(MAX(p.is_enabled), 0) AS payroll_purpose_enabled"
                : ", 0 AS is_primary_payroll, 0 AS payroll_purpose_enabled";

            $rows = $db->query(
                "SELECT b.id, b.account_uuid, b.user_id, b.account_holder_name, b.bank_name, b.branch_name,
                        b.ifsc_code, b.micr_code, b.swift_code, b.iban, b.account_type,
                        b.account_number_last4, b.account_number_masked, b.verification_document_id,
                        b.verification_status, b.verified_by_user_id, b.verified_at, b.rejection_reason,
                        b.allow_payroll_credit, b.allow_reimbursement_credit, b.allow_refund_credit,
                        b.bank_text_json, b.status, b.created_at, b.updated_at
                        {$purposeSelect}
                 FROM user_bank_accounts b
                 {$purposeJoin}
                 WHERE b.user_id = ?
                   AND b.deleted = 0
                   AND b.status <> 'deleted'
                 GROUP BY b.id, b.account_uuid, b.user_id, b.account_holder_name, b.bank_name, b.branch_name,
                        b.ifsc_code, b.micr_code, b.swift_code, b.iban, b.account_type,
                        b.account_number_last4, b.account_number_masked, b.verification_document_id,
                        b.verification_status, b.verified_by_user_id, b.verified_at, b.rejection_reason,
                        b.allow_payroll_credit, b.allow_reimbursement_credit, b.allow_refund_credit,
                        b.bank_text_json, b.status, b.created_at, b.updated_at
                 ORDER BY is_primary_payroll DESC, b.allow_payroll_credit DESC, b.updated_at DESC, b.id DESC",
                array($factorUserId)
            )->getResultArray();

            foreach ($rows as $index => $row) {
                $textJson = $row['bank_text_json'] ?? null;
                $bankText = array();
                if (is_string($textJson) && trim($textJson) !== '') {
                    $decoded = json_decode($textJson, true);
                    $bankText = is_array($decoded) ? $decoded : array();
                }
                $rows[$index]['bank_text'] = $bankText;
                $rows[$index]['is_primary_payroll'] = (int) ($row['is_primary_payroll'] ?? 0);
                $rows[$index]['allow_payroll_credit'] = (int) ($row['allow_payroll_credit'] ?? 0);
                unset($rows[$index]['bank_text_json']);
            }

            return $rows;
        } catch (\Throwable $e) {
            log_message('error', 'factor user bank accounts lookup failed: ' . $e->getMessage());
            return array();
        }
    }

    public function saveFactorUserBankAccount(int $factorUserId, array $data, int $actorUserId = 0): array
    {
        $factorUserId = (int) $factorUserId;
        $actorUserId = (int) $actorUserId;

        if ($factorUserId <= 0) {
            return array('success' => false, 'message' => 'Invalid eFactor user ID.');
        }

        try {
            if (!$this->factorTableExists('user_bank_accounts')) {
                return array('success' => false, 'message' => 'factor_db2.user_bank_accounts table is missing.');
            }
            if (!$this->factorUserExists($factorUserId)) {
                return array('success' => false, 'message' => 'The selected eFactor user does not exist.');
            }

            $db = $this->factorDb();
            $bankAccountId = (int) ($data['bank_account_id'] ?? ($data['id'] ?? 0));
            $now = date('Y-m-d H:i:s');

            $accountHolderName = trim((string) ($data['account_holder_name'] ?? ''));
            $bankName = trim((string) ($data['bank_name'] ?? ''));
            $branchName = trim((string) ($data['branch_name'] ?? ''));
            $ifscCode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($data['ifsc_code'] ?? '')));
            $accountType = $this->normalizeCode($data['account_type'] ?? 'salary');
            $verificationStatus = $this->normalizeCode($data['verification_status'] ?? 'pending');
            $allowPayroll = !empty($data['allow_payroll_credit']) ? 1 : 0;
            $isPrimaryPayroll = !empty($data['is_primary_payroll']) ? 1 : 0;

            $allowedTypes = array('savings', 'current', 'salary', 'nre', 'nro', 'other');
            if (!in_array($accountType, $allowedTypes, true)) {
                $accountType = 'salary';
            }
            $allowedStatuses = array('not_submitted', 'pending', 'verified', 'rejected');
            if (!in_array($verificationStatus, $allowedStatuses, true)) {
                $verificationStatus = 'pending';
            }

            if ($accountHolderName === '' || $bankName === '' || $ifscCode === '') {
                return array('success' => false, 'message' => 'Account holder name, bank name, and IFSC code are required.');
            }
            if (!preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifscCode)) {
                return array('success' => false, 'message' => 'Invalid IFSC code format.');
            }

            $existing = array();
            if ($bankAccountId > 0) {
                $existing = $db->query(
                    "SELECT * FROM user_bank_accounts WHERE id = ? AND user_id = ? AND deleted = 0 AND status <> 'deleted' LIMIT 1",
                    array($bankAccountId, $factorUserId)
                )->getRowArray() ?: array();
                if (empty($existing)) {
                    return array('success' => false, 'message' => 'Bank account record was not found for this eFactor user.');
                }
            }

            $accountNumber = trim((string) ($data['account_number'] ?? ''));
            $confirmAccountNumber = trim((string) ($data['confirm_account_number'] ?? ''));
            $normalizedAccountNumber = '';
            if ($accountNumber !== '' || $confirmAccountNumber !== '') {
                if ($accountNumber !== $confirmAccountNumber) {
                    return array('success' => false, 'message' => 'Account number and confirm account number do not match.');
                }
                $normalizedAccountNumber = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $accountNumber));
                $len = strlen($normalizedAccountNumber);
                if ($len < 6 || $len > 32) {
                    return array('success' => false, 'message' => 'Account number must be 6 to 32 letters/digits.');
                }
            }

            if ($bankAccountId <= 0 && $normalizedAccountNumber === '') {
                return array('success' => false, 'message' => 'Account number is required for a new bank account.');
            }

            $accountHash = null;
            $accountLast4 = null;
            $accountMasked = null;
            $accountEncrypted = null;
            if ($normalizedAccountNumber !== '') {
                $accountHash = hash('sha256', $normalizedAccountNumber);
                $accountLast4 = substr($normalizedAccountNumber, -4);
                $accountMasked = str_repeat('X', max(6, strlen($normalizedAccountNumber) - 4)) . $accountLast4;
                $accountEncrypted = $this->encryptSensitiveValue($normalizedAccountNumber);
                if ($accountEncrypted === null) {
                    return array(
                        'success' => false,
                        'message' => 'Bank account number could not be protected. Ask an administrator to configure HRMS bank encryption and try again.',
                    );
                }

                $duplicate = $db->query(
                    "SELECT id, user_id, account_number_masked FROM user_bank_accounts
                     WHERE account_number_hash = ?
                       AND UPPER(COALESCE(ifsc_code, '')) = ?
                       AND deleted = 0
                       AND status <> 'deleted'
                       AND id <> ?
                     LIMIT 1",
                    array($accountHash, $ifscCode, $bankAccountId)
                )->getRowArray();

                if (!empty($duplicate)) {
                    if ((int) ($duplicate['user_id'] ?? 0) === $factorUserId) {
                        return array('success' => false, 'message' => 'This bank account already exists for this eFactor user.');
                    }
                    return array('success' => false, 'message' => 'This bank account is already linked to another eFactor user.');
                }
            }

            $bankText = array(
                'source_module' => 'hrms',
                'captured_from' => 'manual_employee_form',
                'captured_at' => $now,
                'allow_payroll_credit' => $allowPayroll,
                'is_primary_payroll' => $isPrimaryPayroll,
                'requested_primary_payroll' => !empty($data['requested_primary_payroll']) ? 1 : 0,
            );

            $row = array(
                'user_id' => $factorUserId,
                'account_holder_name' => $accountHolderName,
                'bank_name' => $bankName,
                'branch_name' => $branchName !== '' ? $branchName : null,
                'ifsc_code' => $ifscCode,
                'account_type' => $accountType,
                'verification_status' => $verificationStatus,
                'allow_payroll_credit' => $allowPayroll,
                'allow_reimbursement_credit' => !empty($data['allow_reimbursement_credit']) ? 1 : 0,
                'allow_refund_credit' => !empty($data['allow_refund_credit']) ? 1 : 0,
                'bank_text_json' => json_encode($bankText, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'status' => 'active',
                'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'updated_at' => $now,
                'deleted' => 0,
            );

            if ($verificationStatus === 'verified') {
                $row['verified_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
                $row['verified_at'] = $now;
                $row['rejection_reason'] = null;
            } elseif ($verificationStatus === 'rejected') {
                $row['rejection_reason'] = trim((string) ($data['rejection_reason'] ?? 'Rejected from HRMS bank entry.'));
                $row['verified_by_user_id'] = null;
                $row['verified_at'] = null;
            } else {
                $row['verified_by_user_id'] = null;
                $row['verified_at'] = null;
                $row['rejection_reason'] = null;
            }

            if ($normalizedAccountNumber !== '') {
                $row['account_number_hash'] = $accountHash;
                $row['account_number_last4'] = $accountLast4;
                $row['account_number_masked'] = $accountMasked;
                if ($accountEncrypted !== null) {
                    $row['account_number_encrypted'] = $accountEncrypted;
                }
            }

            $db->transStart();

            if ($bankAccountId > 0) {
                $db->table('user_bank_accounts')->where('id', $bankAccountId)->where('user_id', $factorUserId)->update($row);
            } else {
                $row['account_uuid'] = $this->generateUuid();
                $row['created_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
                $row['created_at'] = $now;
                $db->table('user_bank_accounts')->insert($row);
                $bankAccountId = (int) $db->insertID();
            }

            if ($bankAccountId > 0 && $this->factorTableExists('user_bank_account_purposes')) {
                if ($allowPayroll) {
                    if ($isPrimaryPayroll) {
                        $db->table('user_bank_account_purposes')
                            ->where('user_id', $factorUserId)
                            ->where('purpose_code', 'payroll')
                            ->update(array('is_primary' => 0, 'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null, 'updated_at' => $now));
                    }

                    $existingPurpose = $db->query(
                        "SELECT id FROM user_bank_account_purposes WHERE user_id = ? AND bank_account_id = ? AND purpose_code = 'payroll' LIMIT 1",
                        array($factorUserId, $bankAccountId)
                    )->getRowArray();

                    if (empty($existingPurpose) && !$isPrimaryPayroll) {
                        $primaryExists = $db->query(
                            "SELECT id FROM user_bank_account_purposes WHERE user_id = ? AND purpose_code = 'payroll' AND is_enabled = 1 AND is_primary = 1 LIMIT 1",
                            array($factorUserId)
                        )->getRowArray();
                        if (empty($primaryExists)) {
                            $isPrimaryPayroll = 1;
                        }
                    }

                    $purposeRow = array(
                        'user_id' => $factorUserId,
                        'bank_account_id' => $bankAccountId,
                        'purpose_code' => 'payroll',
                        'is_primary' => $isPrimaryPayroll ? 1 : 0,
                        'is_enabled' => 1,
                        'effective_from' => date('Y-m-d'),
                        'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                        'updated_at' => $now,
                    );

                    if (!empty($existingPurpose['id'])) {
                        $db->table('user_bank_account_purposes')->where('id', (int) $existingPurpose['id'])->update($purposeRow);
                    } else {
                        $purposeRow['created_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
                        $purposeRow['created_at'] = $now;
                        $db->table('user_bank_account_purposes')->insert($purposeRow);
                    }
                } else {
                    $db->table('user_bank_account_purposes')
                        ->where('user_id', $factorUserId)
                        ->where('bank_account_id', $bankAccountId)
                        ->where('purpose_code', 'payroll')
                        ->update(array('is_enabled' => 0, 'is_primary' => 0, 'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null, 'updated_at' => $now));
                }
            }

            $db->transComplete();
            if ($db->transStatus() === false) {
                return array('success' => false, 'message' => 'Unable to save bank account transaction.');
            }

            $this->insertFactorAssetLog($factorUserId, 'bank_account', $bankAccountId, !empty($existing) ? 'changed' : 'submitted', $actorUserId, array(
                'bank_name' => $bankName,
                'ifsc_code' => $ifscCode,
                'account_number_last4' => $normalizedAccountNumber !== '' ? $accountLast4 : ($existing['account_number_last4'] ?? null),
                'allow_payroll_credit' => $allowPayroll,
                'is_primary_payroll' => $isPrimaryPayroll,
            ));

            return array(
                'success' => true,
                'factor_user_id' => $factorUserId,
                'bank_account_id' => $bankAccountId,
                'bank_accounts' => $this->getFactorUserBankAccounts($factorUserId),
            );
        } catch (\Throwable $e) {
            log_message('error', 'factor user bank account save failed: ' . $e->getMessage());
            return array(
                'success' => false,
                'message' => 'Unable to save bank account.',
                'debug' => $this->publicSaveDebug($e),
            );
        }
    }

    public function deleteFactorUserBankAccount(int $factorUserId, int $bankAccountId, int $actorUserId = 0): array
    {
        $factorUserId = (int) $factorUserId;
        $bankAccountId = (int) $bankAccountId;
        $actorUserId = (int) $actorUserId;

        if ($factorUserId <= 0 || $bankAccountId <= 0) {
            return array('success' => false, 'message' => 'Invalid bank account request.');
        }

        try {
            if (!$this->factorTableExists('user_bank_accounts')) {
                return array('success' => false, 'message' => 'factor_db2.user_bank_accounts table is missing.');
            }
            $db = $this->factorDb();
            $existing = $db->query(
                "SELECT * FROM user_bank_accounts WHERE id = ? AND user_id = ? AND deleted = 0 AND status <> 'deleted' LIMIT 1",
                array($bankAccountId, $factorUserId)
            )->getRowArray();

            if (empty($existing)) {
                return array('success' => false, 'message' => 'Bank account record was not found.');
            }

            $now = date('Y-m-d H:i:s');
            $db->transStart();
            $db->table('user_bank_accounts')
                ->where('id', $bankAccountId)
                ->where('user_id', $factorUserId)
                ->update(array(
                    'status' => 'deleted',
                    'deleted' => 1,
                    'allow_payroll_credit' => 0,
                    'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                    'updated_at' => $now,
                ));

            if ($this->factorTableExists('user_bank_account_purposes')) {
                $db->table('user_bank_account_purposes')
                    ->where('user_id', $factorUserId)
                    ->where('bank_account_id', $bankAccountId)
                    ->update(array('is_enabled' => 0, 'is_primary' => 0, 'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null, 'updated_at' => $now));
            }
            $db->transComplete();
            if ($db->transStatus() === false) {
                return array('success' => false, 'message' => 'Unable to delete bank account transaction.');
            }

            $this->insertFactorAssetLog($factorUserId, 'bank_account', $bankAccountId, 'deleted', $actorUserId, array(
                'bank_name' => $existing['bank_name'] ?? '',
                'account_number_last4' => $existing['account_number_last4'] ?? '',
            ));

            return array(
                'success' => true,
                'factor_user_id' => $factorUserId,
                'bank_account_id' => $bankAccountId,
                'bank_accounts' => $this->getFactorUserBankAccounts($factorUserId),
            );
        } catch (\Throwable $e) {
            log_message('error', 'factor user bank account delete failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to delete bank account.');
        }
    }

    private function encryptSensitiveValue(string $plainValue): ?string
    {
        $plainValue = trim($plainValue);
        if ($plainValue === '') {
            return null;
        }

        if (!function_exists('openssl_encrypt')) {
            log_message('error', 'HRMS bank encryption unavailable: OpenSSL is not installed.');
            return null;
        }

        $keySource = $this->resolveSensitiveEncryptionKey();
        if ($keySource === null) {
            log_message('error', 'HRMS bank encryption unavailable: no secure encryption key is configured.');
            return null;
        }

        try {
            $key = hash('sha256', (string) $keySource, true);
            $iv = random_bytes(16);
            $cipher = openssl_encrypt($plainValue, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
            if ($cipher === false) {
                return null;
            }
            return $iv . $cipher;
        } catch (\Throwable $e) {
            log_message('error', 'bank account encryption failed: ' . $e->getMessage());
            return null;
        }
    }

    private function resolveSensitiveEncryptionKey(): ?string
    {
        $candidates = array(
            getenv('HRMS_BANK_ENCRYPTION_KEY'),
            getenv('hrms.bankEncryptionKey'),
            getenv('app.encryptionKey'),
            getenv('encryption.key'),
            getenv('CI_ENCRYPTION_KEY'),
        );
        foreach (array('HRMS_BANK_ENCRYPTION_KEY', 'hrms.bankEncryptionKey', 'app.encryptionKey', 'encryption.key', 'CI_ENCRYPTION_KEY') as $envKey) {
            if (isset($_ENV[$envKey])) {
                $candidates[] = $_ENV[$envKey];
            }
            if (isset($_SERVER[$envKey])) {
                $candidates[] = $_SERVER[$envKey];
            }
        }
        try {
            if (class_exists('\\Config\\Encryption')) {
                $encryption = new \Config\Encryption();
                if (isset($encryption->key)) {
                    $candidates[] = $encryption->key;
                }
            }
        } catch (\Throwable $e) {
        }
        try {
            if (class_exists('\\Config\\App')) {
                $appConfig = new \Config\App();
                if (isset($appConfig->encryption_key)) {
                    $candidates[] = $appConfig->encryption_key;
                }
            }
        } catch (\Throwable $e) {
        }
        $blocked = array('change_me', 'changeme', 'default');

        foreach ($candidates as $candidate) {
            if (!is_string($candidate)) {
                continue;
            }
            $candidate = trim($candidate);
            if ($candidate === '' || strlen($candidate) < 15) {
                continue;
            }
            $candidateLabel = strtolower($candidate);
            if (
                in_array($candidateLabel, $blocked, true)
                || strpos($candidateLabel, 'change_in_production') !== false
                || strpos($candidateLabel, 'change-in-production') !== false
            ) {
                continue;
            }
            return $candidate;
        }

        return null;
    }

    private function factorDb()
    {
        return Database::connect('default', false);
    }

    private function factorTableExists(string $table): bool
    {
        try {
            $db = $this->factorDb();
            // MySQL rejects "SHOW TABLES LIKE ?" as a prepared statement.
            $row = $db->query(
                'SELECT TABLE_NAME AS table_name
                 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = ?
                 LIMIT 1',
                array($table)
            )->getRowArray();
            return !empty($row);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function factorColumnExists(string $table, string $column): bool
    {
        try {
            $db = $this->factorDb();
            $row = $db->query(
                'SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                array($table, $column)
            )->getRowArray();
            return (int) ($row['total'] ?? 0) > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function decodeJsonArray($value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (!is_string($value) || trim($value) === '') {
            return array();
        }
        $decoded = json_decode($value, true);
        if (!is_array($decoded)) {
            return array();
        }
        if (isset($decoded['fields']) && is_array($decoded['fields'])) {
            return $decoded['fields'];
        }
        if (isset($decoded['files']) && is_array($decoded['files'])) {
            return $decoded['files'];
        }
        return $decoded;
    }

    private function factorUserExists(int $factorUserId): bool
    {
        try {
            $db = $this->factorDb();
            $row = $db->query('SELECT id FROM users WHERE id = ? LIMIT 1', array($factorUserId))->getRowArray();
            return !empty($row);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function findFactorDocumentType(string $typeCode): array
    {
        $typeCode = $this->normalizeCode($typeCode);
        if ($typeCode === '') {
            $typeCode = 'custom';
        }

        try {
            if (!$this->factorTableExists('user_document_types')) {
                return array(
                    'id' => 0,
                    'document_type_code' => $typeCode,
                    'document_type_name' => ucwords(str_replace('_', ' ', $typeCode)),
                    'document_category' => 'custom',
                );
            }

            $db = $this->factorDb();
            $row = $db->query(
                'SELECT * FROM user_document_types WHERE document_type_code = ? LIMIT 1',
                array($typeCode)
            )->getRowArray();

            if (!empty($row)) {
                return $row;
            }
        } catch (\Throwable $e) {
            log_message('error', 'factor document type lookup failed: ' . $e->getMessage());
        }

        return array(
            'id' => 0,
            'document_type_code' => $typeCode,
            'document_type_name' => ucwords(str_replace('_', ' ', $typeCode)),
            'document_category' => 'custom',
        );
    }

    private function collectFactorDocumentTextDetails(array $data): array
    {
        $details = array();

        if (isset($data['document_fields']) && is_array($data['document_fields'])) {
            $details = $data['document_fields'];
        }

        $json = $data['document_fields_json'] ?? ($data['doc_fields_json'] ?? null);
        if (is_string($json) && trim($json) !== '') {
            $decoded = json_decode($json, true);
            if (is_array($decoded)) {
                $details = array_merge($details, $decoded);
            }
        }

        $directKeys = array(
            'document_number', 'name_on_document', 'remarks', 'notes', 'issue_date', 'expiry_date', 'issue_country', 'issue_state',
            'aadhaar_number', 'name_on_aadhaar', 'dob', 'gender', 'address', 'pincode',
            'pan_number', 'name_on_pan', 'father_name',
            'passport_number', 'name_on_passport', 'nationality', 'place_of_issue',
            'voter_id_number', 'name_on_voter_id', 'state',
            'license_number', 'name_on_license',
            'account_holder_name', 'bank_name', 'branch_name', 'ifsc_code', 'account_number', 'account_type',
            'certificate_name', 'certificate_number', 'institution_name', 'course_name', 'completion_year',
            'company_name', 'designation', 'from_date', 'to_date',
            'custom_document_name', 'issued_by', 'reference_number', 'nominee_name', 'relationship'
        );

        foreach ($directKeys as $key) {
            if (array_key_exists($key, $data) && !array_key_exists($key, $details)) {
                $details[$key] = $data[$key];
            }
        }

        $clean = array();
        foreach ($details as $key => $value) {
            $key = $this->normalizeCode($key);
            if ($key === '') {
                continue;
            }
            if (is_array($value)) {
                $clean[$key] = $value;
                continue;
            }
            $value = trim((string) $value);
            if ($value !== '') {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }

    /**
     * Remove full identity/account numbers from ordinary document JSON.
     * Hash and last-four values are stored in dedicated document columns.
     */
    private function sanitizeFactorDocumentTextDetails(array $details): array
    {
        $sensitiveKeys = array(
            'document_number', 'aadhaar_number', 'aadhar_number', 'pan_number',
            'passport_number', 'voter_id_number', 'license_number',
            'driving_license_number', 'account_number', 'bank_account_number',
            'certificate_number', 'reference_number', 'employee_id_number',
            'identity_number', 'national_id_number', 'national_id', 'tax_id',
            'tin', 'ssn',
        );
        $safe = array();

        foreach ($details as $key => $value) {
            $normalizedKey = $this->normalizeCode($key);
            if ($normalizedKey === '' || in_array($normalizedKey, $sensitiveKeys, true)) {
                continue;
            }

            if (preg_match('/^(aadhaar|aadhar|pan|passport|voter_id|license|driving_license|account|bank_account|identity|national_id|tax_id|ssn).*(number|_no)$/', $normalizedKey)) {
                continue;
            }

            if (is_array($value)) {
                $value = $this->sanitizeFactorDocumentTextDetails($value);
            }
            $safe[$normalizedKey] = $value;
        }

        return $safe;
    }

    private function pickFactorDocumentNumber(array $data, array $details): string
    {
        $priority = array(
            'document_number', 'aadhaar_number', 'pan_number', 'passport_number', 'voter_id_number', 'license_number',
            'account_number', 'certificate_number', 'reference_number', 'employee_id_number'
        );

        foreach ($priority as $key) {
            if (isset($data[$key]) && trim((string) $data[$key]) !== '') {
                return trim((string) $data[$key]);
            }
            if (isset($details[$key]) && trim((string) $details[$key]) !== '') {
                return trim((string) $details[$key]);
            }
        }

        return '';
    }

    private function normalizeUploadedDocumentFiles($uploadedFiles): array
    {
        $files = array();

        if ($this->hasUploadedDocumentFile($uploadedFiles)) {
            $files['single'] = $uploadedFiles;
            return $files;
        }

        if (!is_array($uploadedFiles)) {
            return $files;
        }

        foreach ($uploadedFiles as $label => $file) {
            if (is_array($file)) {
                foreach ($file as $nestedLabel => $nestedFile) {
                    if ($this->hasUploadedDocumentFile($nestedFile)) {
                        $cleanLabel = $this->normalizeCode(is_string($nestedLabel) ? $nestedLabel : $label);
                        $files[$cleanLabel !== '' ? $cleanLabel : 'single'] = $nestedFile;
                    }
                }
                continue;
            }

            if ($this->hasUploadedDocumentFile($file)) {
                $cleanLabel = $this->normalizeCode((string) $label);
                $files[$cleanLabel !== '' ? $cleanLabel : 'single'] = $file;
            }
        }

        return $files;
    }

    private function hasUploadedDocumentFile($uploadedFile): bool
    {
        if (!is_object($uploadedFile)) {
            return false;
        }

        if (method_exists($uploadedFile, 'getError') && (int) $uploadedFile->getError() === UPLOAD_ERR_NO_FILE) {
            return false;
        }

        return method_exists($uploadedFile, 'isValid') && $uploadedFile->isValid();
    }

    private function uploadHeaderMatchesExtension(string $tempName, string $extension): bool
    {
        if ($tempName === '' || !is_file($tempName)) {
            return false;
        }
        $handle = @fopen($tempName, 'rb');
        if (!$handle) {
            return false;
        }
        $header = (string) fread($handle, 16);
        fclose($handle);
        if ($extension === 'pdf') {
            return strncmp($header, '%PDF', 4) === 0;
        }
        if ($extension === 'jpg' || $extension === 'jpeg') {
            return strlen($header) >= 3 && substr($header, 0, 3) === "\xFF\xD8\xFF";
        }
        if ($extension === 'png') {
            return strlen($header) >= 8 && substr($header, 0, 8) === "\x89PNG\r\n\x1A\n";
        }
        if ($extension === 'webp') {
            return strlen($header) >= 12 && substr($header, 0, 4) === 'RIFF' && substr($header, 8, 4) === 'WEBP';
        }
        return false;
    }

    private function publicSaveDebug(\Throwable $e): string
    {
        $detail = trim($e->getMessage());
        if ($detail === '') {
            return 'Unknown save error.';
        }
        if (strlen($detail) > 300) {
            return substr($detail, 0, 300);
        }
        return $detail;
    }

    private function saveFactorDocumentFile(int $factorUserId, int $documentId, string $documentUuid, array $data, $uploadedFile, int $actorUserId = 0): array
    {
        if (!$this->hasUploadedDocumentFile($uploadedFile)) {
            return array('success' => true);
        }

        $extension = strtolower((string) $uploadedFile->getClientExtension());
        if ($extension === '') {
            $clientName = (string) $uploadedFile->getClientName();
            $extension = strtolower(pathinfo($clientName, PATHINFO_EXTENSION));
        }

        $allowedExtensions = array('pdf', 'jpg', 'jpeg', 'png', 'webp');
        if (!in_array($extension, $allowedExtensions, true)) {
            return array('success' => false, 'message' => 'Only PDF, JPG, PNG, and WEBP files are allowed.');
        }

        $sizeBytes = method_exists($uploadedFile, 'getSize') ? (int) $uploadedFile->getSize() : 0;
        if ($sizeBytes > 10 * 1024 * 1024) {
            return array('success' => false, 'message' => 'Document file must be 10 MB or smaller.');
        }

        $allowedMimeTypes = array(
            'pdf' => array('application/pdf'),
            'jpg' => array('image/jpeg'),
            'jpeg' => array('image/jpeg'),
            'png' => array('image/png'),
            'webp' => array('image/webp'),
        );
        $mimeType = method_exists($uploadedFile, 'getMimeType')
            ? strtolower(trim((string) $uploadedFile->getMimeType()))
            : '';
        $acceptedMimes = $allowedMimeTypes[$extension];
        if ($extension === 'jpg' || $extension === 'jpeg') {
            $acceptedMimes = array('image/jpeg', 'image/jpg', 'image/pjpeg');
        }
        $tempName = method_exists($uploadedFile, 'getTempName') ? (string) $uploadedFile->getTempName() : '';
        if ($mimeType === '' || !in_array($mimeType, $acceptedMimes, true)) {
            if ($this->uploadHeaderMatchesExtension($tempName, $extension)) {
                $mimeType = $allowedMimeTypes[$extension][0];
            } else {
                return array('success' => false, 'message' => 'The selected file content does not match its PDF or image extension.');
            }
        }

        $fileLabel = $this->normalizeCode($data['file_label'] ?? 'single');
        if ($fileLabel === '') {
            $fileLabel = 'single';
        }

        // Canonical HRMS employee storage: {HRMS_STORAGE_ROOT}/users/{factorUserId}/hrms/employee-master/...
        // DB stores portable public-relative key files/users/... for URL compatibility.
        $storage = new \App\Services\HRMS\HRMSStorageService();
        $fileUuid = $this->generateUuid();
        $storedName = $fileLabel . '_' . date('YmdHis') . '_' . substr(str_replace('-', '', $fileUuid), 0, 10) . '.' . $extension;
        $storageKeyDir = $storage->employeeKey(
            $factorUserId,
            \App\Services\HRMS\HRMSStorageService::CAT_EMPLOYEE_MASTER,
            'employment-documents/' . $documentUuid
        );
        try {
            $targetDir = $storage->ensureDirectory($storageKeyDir);
        } catch (\Throwable $e) {
            log_message('error', 'factor user document mkdir failed: ' . $e->getMessage());
            return array(
                'success' => false,
                'message' => $e->getMessage(),
            );
        }

        $originalName = method_exists($uploadedFile, 'getClientName') ? (string) $uploadedFile->getClientName() : $storedName;
        try {
            $uploadedFile->move($targetDir, $storedName, true);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'factor user document move failed: ' . $e->getMessage()
                . ' key=' . $storageKeyDir
                . ' absolute=' . $targetDir
            );
            return array(
                'success' => false,
                'message' => 'Unable to move uploaded document file into employee HRMS storage.',
            );
        }

        $storedPath = rtrim($targetDir, "\\/") . DIRECTORY_SEPARATOR . $storedName;
        $relativePath = $storage->publicUrlPath($storageKeyDir . '/' . $storedName);
        $relativePath = str_replace('\\', '/', $relativePath);
        $hash = is_file($storedPath) ? hash_file('sha256', $storedPath) : null;
        $db = $this->factorDb();

        $versionRow = $db->query(
            'SELECT COALESCE(MAX(version_no), 0) + 1 AS next_version FROM user_document_files WHERE document_id = ? AND file_label = ?',
            array($documentId, $fileLabel)
        )->getRowArray();
        $versionNo = (int) ($versionRow['next_version'] ?? 1);
        if ($versionNo <= 0) {
            $versionNo = 1;
        }

        $db->table('user_document_files')
            ->where('document_id', $documentId)
            ->where('file_label', $fileLabel)
            ->update(array('is_current' => 0));

        $db->table('user_document_files')->insert(array(
            'document_id' => $documentId,
            'file_uuid' => $fileUuid,
            'file_label' => $fileLabel,
            'original_name' => $originalName,
            'stored_name' => $storedName,
            'file_path' => $relativePath,
            'file_url' => $relativePath,
            'mime_type' => $mimeType,
            'extension' => $extension,
            'size_bytes' => $sizeBytes > 0 ? $sizeBytes : null,
            'file_hash' => $hash,
            'storage_driver' => 'local',
            'version_no' => $versionNo,
            'is_current' => 1,
            'uploaded_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'uploaded_at' => date('Y-m-d H:i:s'),
            'status' => 'active',
            'deleted' => 0,
        ));

        $fileId = (int) $db->insertID();
        $this->insertFactorAssetLog($factorUserId, 'document_file', $fileId, 'submitted', $actorUserId, array(
            'document_id' => $documentId,
            'file_label' => $fileLabel,
            'file_path' => $relativePath,
        ));

        return array(
            'success' => true,
            'file_id' => $fileId,
            'file_uuid' => $fileUuid,
            'file_path' => $relativePath,
            'file_label' => $fileLabel,
        );
    }


    /**
     * Resolve public storage root for HRMS user files.
     * Prefer DOCUMENT_ROOT (matches /var/www/html/files/... tests), then FCPATH.
     */
    private function resolvePublicStorageRoot(): string
    {
        if (!empty($_SERVER['DOCUMENT_ROOT'])) {
            $docRoot = rtrim((string) $_SERVER['DOCUMENT_ROOT'], DIRECTORY_SEPARATOR);
            if ($docRoot !== '' && is_dir($docRoot)) {
                return $docRoot;
            }
        }

        if (defined('FCPATH')) {
            $fcpath = rtrim((string) FCPATH, DIRECTORY_SEPARATOR);
            if ($fcpath !== '' && is_dir($fcpath)) {
                return $fcpath;
            }
        }

        return defined('FCPATH')
            ? rtrim(FCPATH, DIRECTORY_SEPARATOR)
            : rtrim((string) getcwd(), DIRECTORY_SEPARATOR);
    }

    private function insertFactorAssetLog(int $factorUserId, string $entityType, int $entityId, string $action, int $actorUserId = 0, array $payload = array()): void
    {
        try {
            if (!$this->factorTableExists('user_asset_verification_logs')) {
                return;
            }

            $this->factorDb()->table('user_asset_verification_logs')->insert(array(
                'user_id' => $factorUserId,
                'entity_type' => $entityType,
                'entity_id' => $entityId > 0 ? $entityId : null,
                'action' => $action,
                'from_status' => null,
                'to_status' => 'pending',
                'remarks' => 'Updated from HRMS manual employee form.',
                'payload_json' => !empty($payload) ? json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
                'performed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'performed_by_module' => 'hrms',
                'performed_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            log_message('error', 'factor asset log insert failed: ' . $e->getMessage());
        }
    }

    private function normalizeCode($value): string
    {
        $value = strtolower(trim((string) $value));
        $value = preg_replace('/[^a-z0-9_\-]+/', '_', $value);
        $value = trim((string) $value, '_-');
        return $value;
    }

    private function safeDate($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $time = strtotime($value);
        return $time ? date('Y-m-d', $time) : null;
    }

    private function generateUuid(): string
    {
        try {
            $data = random_bytes(16);
            $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
            $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
            return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
        } catch (\Throwable $e) {
            return sprintf(
                '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                mt_rand(0, 0xffff),
                mt_rand(0, 0xffff),
                mt_rand(0, 0xffff),
                mt_rand(0, 0x0fff) | 0x4000,
                mt_rand(0, 0x3fff) | 0x8000,
                mt_rand(0, 0xffff),
                mt_rand(0, 0xffff),
                mt_rand(0, 0xffff)
            );
        }
    }

    private function validateEfactorIdentityInput(int $factorUserId, string $email = '', string $mobile = ''): array
    {
        $factorUserId = (int) $factorUserId;
        $email = trim((string) $email);
        $mobile = trim((string) $mobile);
        $digits = $this->normalizePhoneDigits($mobile);

        if ($factorUserId <= 0 && $email === '' && $digits === '') {
            return array(
                'success' => false,
                'reason' => 'missing_identifier',
                'message' => 'Enter an eFactor User ID, email address, or mobile number.',
            );
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return array(
                'success' => false,
                'reason' => 'invalid_identifier',
                'message' => 'Enter a valid eFactor email address before verification.',
            );
        }

        if ($mobile !== '' && strlen($digits) < 8) {
            return array(
                'success' => false,
                'reason' => 'invalid_identifier',
                'message' => 'Enter a valid eFactor mobile number before verification.',
            );
        }

        return array('success' => true);
    }

    /**
     * Resolve one or more identifiers to exactly one canonical Factor user.
     * Every supplied identifier must include the same user in its candidate
     * set. This prevents both ambiguous single-field selection and silent
     * conflict resolution when HR enters multiple values.
     */
    private function resolveEfactorUserIdentifiers(int $factorUserId = 0, string $email = '', string $mobile = ''): array
    {
        $factorUserId = (int) $factorUserId;
        $email = trim((string) $email);
        $mobileDigits = $this->normalizePhoneDigits($mobile);

        $validation = $this->validateEfactorIdentityInput($factorUserId, $email, $mobile);
        if (empty($validation['success'])) {
            return $validation;
        }

        try {
            $candidateGroups = array();

            if ($factorUserId > 0) {
                $candidateGroups['user_id'] = $this->findEfactorCandidates('user_id', (string) $factorUserId);
            }
            if ($email !== '') {
                $candidateGroups['email'] = $this->findEfactorCandidates('email', $email);
            }
            if ($mobileDigits !== '') {
                $candidateGroups['mobile'] = $this->findEfactorCandidates('mobile', $mobileDigits);
            }

            return $this->selectCanonicalEfactorCandidate($candidateGroups);
        } catch (\Throwable $e) {
            log_message('error', 'eFactor identifier lookup failed: ' . $e->getMessage());

            return array(
                'success' => false,
                'reason' => 'lookup_unavailable',
                'message' => 'eFactor identity lookup is temporarily unavailable.',
            );
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function findEfactorCandidates(string $identifier, string $value): array
    {
        $value = trim((string) $value);
        if ($value === '') {
            return array();
        }

        $columns = 'id, first_name, last_name, email, phone, status, disable_login, deleted, client_id, user_type, user_type_1, role_id, image, created_at';
        $db = $this->factorDb();

        if ($identifier === 'user_id') {
            $query = $db->query(
                'SELECT ' . $columns . ' FROM users WHERE id = ? LIMIT 2',
                array((int) $value)
            );
            $rows = $query ? $query->getResultArray() : array();
            return is_array($rows) ? $rows : array();
        }

        if ($identifier === 'email') {
            $query = $db->query(
                'SELECT ' . $columns . ' FROM users WHERE LOWER(email) = LOWER(?) ORDER BY id DESC LIMIT 26',
                array($value)
            );
            $rows = $query ? $query->getResultArray() : array();
            return is_array($rows) ? $rows : array();
        }

        if ($identifier !== 'mobile') {
            return array();
        }

        $digits = $this->normalizePhoneDigits($value);
        $phoneSql = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '+', ''), '-', ''), '(', ''), ')', ''), '.', ''), '/', '')";
        $params = array($digits);
        $where = $phoneSql . ' = ?';
        if (strlen($digits) >= 10) {
            $where .= ' OR RIGHT(' . $phoneSql . ', 10) = ?';
            $params[] = substr($digits, -10);
        }
        $query = $db->query(
            'SELECT ' . $columns . ' FROM users WHERE (' . $where . ') ORDER BY id DESC LIMIT 26',
            $params
        );
        $rows = $query ? $query->getResultArray() : array();
        if (!is_array($rows)) {
            return array();
        }

        return array_values(array_filter($rows, function ($row) use ($digits) {
            return is_array($row) && $this->phoneDigitsMatch(
                $digits,
                (string) ($row['phone'] ?? '')
            );
        }));
    }

    /**
     * Pure candidate reconciliation kept separate for synthetic regression
     * tests and to make ambiguity/conflict behavior explicit.
     *
     * @param array<string,array<int,array<string,mixed>>> $candidateGroups
     */
    private function selectCanonicalEfactorCandidate(array $candidateGroups): array
    {
        if (empty($candidateGroups)) {
            return array(
                'success' => false,
                'reason' => 'missing_identifier',
                'message' => 'Enter an eFactor User ID, email address, or mobile number.',
            );
        }

        $commonIds = null;
        $rowsById = array();

        foreach ($candidateGroups as $identifier => $rows) {
            $ids = array();
            foreach ((array) $rows as $row) {
                $id = (int) ($row['id'] ?? 0);
                if ($id <= 0) {
                    continue;
                }
                $ids[$id] = $id;
                $rowsById[$id] = $row;
            }

            if (empty($ids)) {
                return array(
                    'success' => false,
                    'reason' => 'not_found',
                    'message' => 'No matching eFactor account was found.',
                );
            }

            $commonIds = $commonIds === null
                ? $ids
                : array_intersect_key($commonIds, $ids);
        }

        $commonIds = is_array($commonIds) ? array_values($commonIds) : array();
        if (empty($commonIds)) {
            return array(
                'success' => false,
                'reason' => 'identifier_conflict',
                'message' => 'The supplied eFactor identifiers belong to different accounts. Review the values and try again.',
            );
        }

        if (count($commonIds) !== 1) {
            return array(
                'success' => false,
                'reason' => 'ambiguous_match',
                'message' => 'More than one eFactor account matches this identifier. Add another identifier to confirm the correct account.',
            );
        }

        $id = (int) $commonIds[0];
        return array(
            'success' => true,
            'reason' => 'verified',
            'user' => is_array($rowsById[$id] ?? null) ? $rowsById[$id] : array(),
        );
    }

    private function normalizePhoneDigits(string $value): string
    {
        return preg_replace('/\D+/', '', (string) $value) ?: '';
    }

    private function phoneDigitsMatch(string $inputDigits, string $storedDigits): bool
    {
        $inputDigits = $this->normalizePhoneDigits($inputDigits);
        $storedDigits = $this->normalizePhoneDigits($storedDigits);
        if ($inputDigits === '' || $storedDigits === '') {
            return false;
        }
        if ($inputDigits === $storedDigits) {
            return true;
        }
        if (strlen($inputDigits) >= 10 && strlen($storedDigits) >= 10) {
            return substr($inputDigits, -10) === substr($storedDigits, -10);
        }
        return false;
    }

    private function isEfactorUserUsable(array $user): bool
    {
        return (int) ($user['id'] ?? 0) > 0
            && strtolower((string) ($user['status'] ?? '')) === 'active'
            && (int) ($user['deleted'] ?? 0) === 0;
    }

    private function findDuplicateFactorEmployee($brandId, int $factorUserId, int $employeeId = 0, int $erpUserId = 0): array
    {
        if ($factorUserId <= 0 && $erpUserId <= 0) {
            return array();
        }

        $usersTable = $this->tableName('users');
        $where = 'brand_id = ? AND user_type = \'employee\'';
        $params = array($brandId);
        $identityWhere = array();

        if ($factorUserId > 0 && $this->hasColumn($usersTable, 'factor_user_id')) {
            $identityWhere[] = 'factor_user_id = ?';
            $params[] = $factorUserId;
        }

        if (empty($identityWhere)) {
            return array();
        }

        $where .= ' AND (' . implode(' OR ', $identityWhere) . ')';

        $where .= " AND status = 'active'";

        if ($employeeId > 0) {
            $where .= ' AND id <> ?';
            $params[] = $employeeId;
        }

        return $this->fetchOne("SELECT id, employee_code, display_name, work_email FROM {$usersTable} WHERE {$where} LIMIT 1", $params);
    }

    /**
     * Resolve a canonical ERP identity. Never treat an equal numeric ID as
     * proof that an ERP record belongs to an eFactor account.
     * This operation intentionally does NOT provision company/module grants.
     */
    private function syncEfactorUserToErp($brandId, array $factorUser, array $data, int $actorUserId = 0): int
    {
        $factorUserId = (int) ($factorUser['id'] ?? 0);
        $email = strtolower(trim((string) ($factorUser['email'] ?? '')));
        if ($factorUserId <= 0 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 0;
        }
        $proof = (new \App\Services\ERP\ErpFactorIdentityVerifier())->verify($factorUserId);
        if (empty($proof['verified']) || (int) ($proof['factor_user_id'] ?? 0) !== $factorUserId) {
            log_message('error', 'Unverified Factor identity for ERP link ' . $factorUserId);
            return 0;
        }
        try {
            $db = ERP_Database::connect();
            $now = $this->now();
            $stmt = $db->prepare("SELECT id, status, user_type FROM erp_users WHERE id=? LIMIT 2");
            if (!$stmt) { return 0; }
            $stmt->bind_param('i', $factorUserId);
            $stmt->execute();
            $result = $stmt->get_result();
            $matches = $result ? $result->fetch_all(MYSQLI_ASSOC) : array();
            $stmt->close();
            if (count($matches) > 1) {
                log_message('error', 'Ambiguous canonical ERP mapping for Factor user ' . $factorUserId);
                return 0;
            }
            $existing = $matches ? $matches[0] : array();
            if (!empty($existing['id']) && (int) $existing['id'] !== $factorUserId) {
                log_message('error', 'Refusing to overwrite an unrelated ERP user for Factor user ' . $factorUserId);
                return 0;
            }
            $erpUserId = (int) ($existing['id'] ?? 0);

            // Do not claim an existing account by its email or by a coinciding
            // numeric primary key; both are collision checks, not identity proofs.
            $collision = $db->prepare('SELECT id FROM erp_users WHERE id=? OR LOWER(email)=? OR LOWER(external_email)=?');
            if (!$collision) { return 0; }
            $collision->bind_param('iss', $factorUserId, $email, $email);
            $collision->execute();
            $collisionResult = $collision->get_result();
            $collisionRows = $collisionResult ? $collisionResult->fetch_all(MYSQLI_ASSOC) : array();
            $collision->close();
            foreach ($collisionRows as $collisionRow) {
                if ((int) ($collisionRow['id'] ?? 0) === $erpUserId && $erpUserId > 0) {
                    continue;
                }
                log_message('error', 'ERP identity collision for Factor user ' . $factorUserId . '; manual identity resolution required.');
                return 0;
            }

            if ($erpUserId > 0) {
                // A suspended ERP identity cannot be reactivated by linking
                // an HRMS employee; nor may its ERP account type be changed.
                if (strtolower((string) ($existing['status'] ?? '')) !== 'active') {
                    log_message('warning', 'Inactive canonical ERP identity for Factor user ' . $factorUserId);
                    return 0;
                }
                return $erpUserId;
            }

            // This deployment uses an explicitly assigned ERP user PK. For a
            // free numeric ID we may create a new identity, but never replace
            // any record that is already using it.
            $firstName = trim((string) ($factorUser['first_name'] ?? ($data['first_name'] ?? '')));
            $lastName = trim((string) ($factorUser['last_name'] ?? ($data['last_name'] ?? '')));
            $displayName = trim($firstName . ' ' . $lastName);
            if ($displayName === '') { $displayName = trim((string) ($data['display_name'] ?? 'Employee')); }
            $phone = trim((string) ($factorUser['phone'] ?? ''));
            $stmt = $db->prepare("INSERT INTO erp_users (id, external_email, display_name, first_name, last_name, email, phone, user_type, status, last_synced_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'employee', 'active', ?, ?, ?)");
            if (!$stmt) { return 0; }
            $stmt->bind_param('isssssssss', $factorUserId, $email, $displayName, $firstName, $lastName, $email, $phone, $now, $now, $now);
            $ok = $stmt->execute();
            if (!$ok) {
                log_message('error', 'ERP identity insertion rejected for Factor user ' . $factorUserId . ': ' . $stmt->error);
            }
            $stmt->close();
            return $ok ? $factorUserId : 0;
        } catch (\Throwable $e) {
            log_message('error', 'ERP eFactor identity resolution failed: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * HRMS login reads erp_user_brand_access. erp_brand_members is a different table.
     */
    private function ensureErpUserBrandAccess(\mysqli $db, int $erpUserId, $brandId, $branchId, int $actorUserId = 0): bool
    {
        $stmt = $db->prepare('SELECT id, access_status FROM erp_user_brand_access WHERE user_id = ? AND brand_id = ? ORDER BY id ASC LIMIT 1');
        if (!$stmt) {
            log_message('error', 'ERP brand access lookup failed: ' . $db->error);
            return false;
        }
        $stmt->bind_param('ii', $erpUserId, $brandId);
        if (!$stmt->execute()) {
            log_message('error', 'ERP brand access lookup failed: ' . $stmt->error);
            $stmt->close();
            return false;
        }
        $res = $stmt->get_result();
        $existing = $res ? $res->fetch_assoc() : array();
        $stmt->close();

        $now = $this->now();
        if (!empty($existing['id'])) {
            return (string) ($existing['access_status'] ?? '') === 'active';
        }

        if ($branchId !== null && \App\Services\ERP\FactorBranchId::normalize($branchId) !== '') {
            $branchValue = \App\Services\ERP\FactorBranchId::normalize($branchId);
            $stmt = $db->prepare("INSERT INTO erp_user_brand_access (user_id, brand_id, branch_id, access_status, is_default, created_by_user_id, created_at, updated_at) VALUES (?, ?, ?, 'active', 1, ?, ?, ?)");
            if (!$stmt) {
                log_message('error', 'ERP brand access insert failed: ' . $db->error);
                return false;
            }
            $stmt->bind_param('iisiss', $erpUserId, $brandId, $branchValue, $actorUserId, $now, $now);
        } else {
            log_message('error', 'ERP brand access refused without a Factor branch.');
            return false;
        }
        $ok = $stmt->execute();
        if (!$ok) {
            log_message('error', 'ERP brand access insert failed: ' . $stmt->error);
        }
        $stmt->close();
        return $ok;
    }

    private function ensureErpBrandMember(\mysqli $db, int $erpUserId, $brandId, int $actorUserId = 0): void
    {
        $now = $this->now();
        $stmt = $db->prepare("SELECT id FROM erp_brand_members WHERE brand_id = ? AND user_id = ? LIMIT 1");
        if (!$stmt) {
            return;
        }
        $stmt->bind_param('ii', $brandId, $erpUserId);
        $stmt->execute();
        $res = $stmt->get_result();
        $existing = $res ? $res->fetch_assoc() : array();
        $stmt->close();

        if (!empty($existing['id'])) {
            return;
        }

        $stmt = $db->prepare("INSERT INTO erp_brand_members (brand_id, user_id, member_type, member_status, joined_at, created_by_user_id, updated_by_user_id, created_at, updated_at) VALUES (?, ?, 'staff', 'active', ?, ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param('iisiiss', $brandId, $erpUserId, $now, $actorUserId, $actorUserId, $now, $now);
            $stmt->execute();
            $stmt->close();
        }
    }

    private function ensureErpHrmsEmployeeRole(\mysqli $db, int $erpUserId, $brandId, $branchId, int $actorUserId = 0): void
    {
        $branchId = \App\Services\ERP\FactorBranchId::normalize($branchId);
        if ($branchId === '') {
            return;
        }
        $roleId = 0;
        $stmt = $db->prepare("SELECT id FROM erp_roles WHERE module_key = 'hrms' AND role_key IN ('hrms_employee', 'employee') AND status = 'active' AND (brand_id = ? OR brand_id IS NULL) ORDER BY CASE WHEN brand_id = ? THEN 0 ELSE 1 END, id DESC LIMIT 1");
        if ($stmt) {
            $stmt->bind_param('ii', $brandId, $brandId);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res ? $res->fetch_assoc() : array();
            $stmt->close();
            $roleId = (int) ($row['id'] ?? 0);
        }

        if ($roleId <= 0) {
            return;
        }

        $now = $this->now();
        $stmt = $db->prepare("SELECT id FROM erp_user_roles WHERE user_id = ? AND brand_id = ? AND module_key = 'hrms' AND role_id = ? LIMIT 1");
        if (!$stmt) {
            return;
        }
        $stmt->bind_param('iii', $erpUserId, $brandId, $roleId);
        $stmt->execute();
        $res = $stmt->get_result();
        $existing = $res ? $res->fetch_assoc() : array();
        $stmt->close();

        if (!empty($existing['id'])) {
            $id = (int) $existing['id'];
            $stmt = $db->prepare("UPDATE erp_user_roles SET branch_id = ?, is_primary = 1, status = 'active', assigned_by_user_id = ?, assigned_at = ?, updated_at = ? WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param('sissi', $branchId, $actorUserId, $now, $now, $id);
                $stmt->execute();
                $stmt->close();
            }
            return;
        }

        $stmt = $db->prepare("INSERT INTO erp_user_roles (user_id, brand_id, branch_id, module_key, role_id, is_primary, status, assigned_by_user_id, assigned_at, created_at, updated_at) VALUES (?, ?, ?, 'hrms', ?, 1, 'active', ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param('iisiisss', $erpUserId, $brandId, $branchId, $roleId, $actorUserId, $now, $now, $now);
            $stmt->execute();
            $stmt->close();
        }
    }

    private function ensureErpModuleAccess(\mysqli $db, string $table, int $erpUserId, $brandId, $branchId, string $moduleKey, string $accessLevel, int $actorUserId = 0): void
    {
        $branchId = \App\Services\ERP\FactorBranchId::normalize($branchId);
        if ($branchId === '') {
            return;
        }
        $stmt = $db->prepare("SELECT id, access_status FROM {$table} WHERE user_id = ? AND brand_id = ? AND module_key = ? LIMIT 1");
        if (!$stmt) {
            return;
        }
        $stmt->bind_param('iis', $erpUserId, $brandId, $moduleKey);
        $stmt->execute();
        $res = $stmt->get_result();
        $existing = $res ? $res->fetch_assoc() : array();
        $stmt->close();

        $now = $this->now();
        if (!empty($existing['id'])) {
            return;
        }

        $stmt = $db->prepare("INSERT INTO {$table} (user_id, brand_id, branch_id, module_key, access_status, access_level, created_by_user_id, created_at, updated_at) VALUES (?, ?, ?, ?, 'active', ?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param('iisssiss', $erpUserId, $brandId, $branchId, $moduleKey, $accessLevel, $actorUserId, $now, $now);
            $stmt->execute();
            $stmt->close();
        }
    }

    private function locationFactorBranch($brandId, $factorBranchId): string
    {
        $factorBranchId = \App\Services\ERP\FactorBranchId::normalize($factorBranchId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $factorBranchId === '') {
            return '';
        }
        $row = $this->fetchOne(
            "SELECT id AS factor_branch_id FROM factor_db2.branches WHERE id = ? AND brand_id = ? AND status = 'active' LIMIT 1",
            array($factorBranchId, $brandId)
        );
        $branchId = \App\Services\ERP\FactorBranchId::normalize($row['factor_branch_id'] ?? '');
        if ($branchId === '') {
            return '';
        }
        $verifier = $this->companyOrganizationVerifier($brandId);
        if ($verifier <= 0) {
            return '';
        }
        try {
            $check = (new \App\Services\ERP\ErpOrganizationService())->branchBelongsToCompany($verifier, $brandId, $branchId);
        } catch (\Throwable $error) {
            return '';
        }
        return !empty($check['ok']) ? $branchId : '';
    }

    /** An active HRMS owner or admin is used only to ask Factor whether the branch is real. */
    private function companyOrganizationVerifier($brandId): int
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return 0;
        }
        try {
            $db = \Config\ERP_Database::connect();
        } catch (\Throwable $error) {
            return 0;
        }
        $statement = $db->prepare(
            "SELECT user_id FROM erp_user_module_access
             WHERE brand_id = ? AND module_key = 'hrms' AND access_status = 'active'
               AND access_level IN ('owner','admin') AND branch_id IS NOT NULL AND branch_id <> ''
             ORDER BY CASE access_level WHEN 'owner' THEN 0 ELSE 1 END, id ASC
             LIMIT 1"
        );
        if (!$statement) {
            return 0;
        }
        $statement->bind_param('s', $brandId);
        $statement->execute();
        $result = $statement->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $statement->close();
        return (int) ($row['user_id'] ?? 0);
    }

    public function lockEmployeeCreate($brandId): bool
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return false;
        }
        $row = $this->fetchOne('SELECT GET_LOCK(?, 8) AS locked', array('hrms-emp-create-' . $brandId));

        return (int) ($row['locked'] ?? 0) === 1;
    }

    public function unlockEmployeeCreate($brandId): void
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return;
        }
        $this->fetchOne('SELECT RELEASE_LOCK(?) AS released', array('hrms-emp-create-' . $brandId));
    }

    /**
     * Brand-scoped duplicate check for a create request.
     * Explicit code, work email, and mobile never insert twice.
     * A repeated create of the same person within two minutes is returned for reuse.
     *
     * @return array{employee_id:int,reuse:bool,message:string,external_user_id:int}
     */
    public function findEmployeeCreateConflict($brandId, array $data): array
    {
        $empty = array('employee_id' => 0, 'reuse' => false, 'message' => '', 'external_user_id' => 0);
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return $empty;
        }

        $usersTable = $this->tableName('users');
        $code = trim((string) ($data['employee_code'] ?? ''));
        $email = strtolower(trim((string) ($data['work_email'] ?? '')));
        $mobileDigits = preg_replace('/\D+/', '', (string) ($data['mobile'] ?? ''));
        $mobileTail = strlen((string) $mobileDigits) >= 8 ? substr((string) $mobileDigits, -10) : '';
        $requestId = trim((string) ($data['create_request_id'] ?? ''));
        $firstName = trim((string) ($data['first_name'] ?? ''));
        $lastName = trim((string) ($data['last_name'] ?? ''));
        $joining = trim((string) ($data['joining_date'] ?? ''));
        $departmentId = (int) ($data['department_id'] ?? 0);
        $branchId = \App\Services\HRMS\FactorOrganizationKey::id($data['branch_id'] ?? '');

        $parts = array();
        $params = array($brandId);
        if ($code !== '') {
            $parts[] = 'LOWER(employee_code) = ?';
            $params[] = strtolower($code);
        }
        if ($email !== '') {
            $parts[] = 'LOWER(work_email) = ?';
            $params[] = $email;
        }
        if ($mobileTail !== '') {
            $parts[] = "RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(IFNULL(mobile, ''), ' ', ''), '-', ''), '+', ''), '(', ''), ')', ''), 10) = ?";
            $params[] = $mobileTail;
        }
        if ($parts === array()) {
            if ($requestId === '' || $firstName === '') {
                return $empty;
            }
            $parts[] = 'LOWER(first_name) = ? AND LOWER(IFNULL(last_name, \'\')) = ? AND IFNULL(joining_date, \'\') = ? AND IFNULL(department_id, 0) = ? AND IFNULL(branch_id, 0) = ? AND created_at >= ?';
            $params[] = strtolower($firstName);
            $params[] = strtolower($lastName);
            $params[] = $joining;
            $params[] = $departmentId;
            $params[] = $branchId;
            $params[] = date('Y-m-d H:i:s', time() - 120);
        }

        $row = $this->fetchOne(
            "SELECT id, employee_code, work_email, mobile, factor_user_id, first_name, last_name, joining_date, department_id, branch_id, created_at
             FROM {$usersTable}
             WHERE brand_id = ? AND user_type = 'employee' AND (" . implode(' OR ', $parts) . ")
             ORDER BY id DESC LIMIT 1",
            $params
        );
        if (empty($row['id'])) {
            return $empty;
        }

        $createdAt = strtotime((string) ($row['created_at'] ?? ''));
        $recent = $createdAt !== false && (time() - $createdAt) <= 120;
        $samePerson = strcasecmp(trim((string) ($row['first_name'] ?? '')), $firstName) === 0
            && strcasecmp(trim((string) ($row['last_name'] ?? '')), $lastName) === 0
            && trim((string) ($row['joining_date'] ?? '')) === $joining
            && (int) ($row['department_id'] ?? 0) === $departmentId
            && \App\Services\HRMS\FactorOrganizationKey::id($row['branch_id'] ?? '') === $branchId;
        $codeMatch = $code !== '' && strcasecmp(trim((string) ($row['employee_code'] ?? '')), $code) === 0;
        // Browser retry: same person within 2 minutes with request id OR matching employee code.
        if ($recent && $samePerson && ($requestId !== '' || $codeMatch)) {
            return array(
                'employee_id' => (int) $row['id'],
                'reuse' => true,
                'message' => 'This employee was already created.',
                'external_user_id' => (int) ($row['factor_user_id'] ?? 0),
            );
        }

        $message = 'An employee with these details already exists in this company.';
        if ($code !== '' && strcasecmp(trim((string) ($row['employee_code'] ?? '')), $code) === 0) {
            $message = 'An employee with this code already exists in this company.';
        } elseif ($email !== '' && strcasecmp(trim((string) ($row['work_email'] ?? '')), $email) === 0) {
            $message = 'An employee with this work email already exists in this company.';
        } elseif ($mobileTail !== '') {
            $existingTail = substr((string) preg_replace('/\D+/', '', (string) ($row['mobile'] ?? '')), -10);
            if ($existingTail !== '' && $existingTail === $mobileTail) {
                $message = 'An employee with this mobile number already exists in this company.';
            }
        }

        return array(
            'employee_id' => (int) $row['id'],
            'reuse' => false,
            'message' => $message,
            'external_user_id' => (int) ($row['factor_user_id'] ?? 0),
        );
    }

    private function generateEmployeeCode($brandId): string
    {
        $usersTable = $this->tableName('users');
        $prefix = 'EMP-' . date('Y') . '-';
        $row = $this->fetchOne("SELECT employee_code FROM {$usersTable} WHERE brand_id = ? AND employee_code LIKE ? ORDER BY id DESC LIMIT 1", array($brandId, $prefix . '%'));
        $next = 1;
        if (!empty($row['employee_code']) && preg_match('/(\d+)$/', (string) $row['employee_code'], $m)) {
            $next = max(1, (int) $m[1] + 1);
        }
        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Schema probes are cached per request. The employee list alone asks about
     * six optional columns/tables, and the schema cannot change mid-request.
     */
    private function hasColumn(string $table, string $column): bool
    {
        static $cache = array();
        $key = $table . '.' . $column;

        if (!array_key_exists($key, $cache)) {
            $row = $this->fetchOne(
                "SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?",
                array($table, $column)
            );
            $cache[$key] = (int) ($row['total'] ?? 0) > 0;
        }

        return $cache[$key];
    }

    private function tableExists(string $table): bool
    {
        static $cache = array();

        if (!array_key_exists($table, $cache)) {
            $row = $this->fetchOne(
                "SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?",
                array($table)
            );
            $cache[$table] = (int) ($row['total'] ?? 0) > 0;
        }

        return $cache[$table];
    }

    public function createEmployee($brandId, array $data, int $createdByUserId = 0): int
    {
        $usersTable = $this->tableName('users');

        $employeeCode = $this->nullIfEmpty($data['employee_code'] ?? null);
        if ($employeeCode === null) {
            $employeeCode = $this->generateEmployeeCode($brandId);
        }

        $locationId = \App\Services\ERP\FactorBranchId::normalize($data['branch_id'] ?? '');
        $factorBranch = $this->locationFactorBranch($brandId, $locationId);
        if ($factorBranch === '') {
            return 0;
        }

        $payload = [
            'brand_id'         => $brandId,
            'branch_id'        => $locationId,
            'factor_branch_id' => $factorBranch,
            'department_id'    => !empty($data['department_id']) ? (int) $data['department_id'] : null,
            'designation_id'   => !empty($data['designation_id']) ? (int) $data['designation_id'] : null,
            'external_email'   => $this->nullIfEmpty($data['external_email'] ?? null),
            'employee_code'    => $employeeCode,
            'biometric_code'   => null,
            'first_name'       => $this->safeString($data['first_name'] ?? ''),
            'last_name'        => $this->nullIfEmpty($data['last_name'] ?? null),
            'display_name'     => $this->makeDisplayName($data),
            'work_email'       => $this->nullIfEmpty($data['work_email'] ?? null),
            'personal_email'   => $this->nullIfEmpty($data['personal_email'] ?? null),
            'mobile'           => $this->nullIfEmpty($data['mobile'] ?? null),
            'user_type'        => 'employee',
            'can_login'        => !empty($data['can_login']) ? 1 : 0,
            'joining_date'     => $this->nullIfEmpty($data['joining_date'] ?? null),
            'employment_type'  => $data['employment_type'] ?? 'full_time',
            'status'           => $data['status'] ?? 'active',
            'created_at'       => $this->now(),
        ];

        if (!$this->hasColumn($usersTable, 'factor_branch_id')) {
            unset($payload['factor_branch_id']);
        }

        foreach (['factor_user_id', 'factor_verified_at', 'main_user_sync_status', 'main_user_sync_error', 'main_user_synced_at', 'employment_stage', 'recruited_from_candidate_id'] as $optionalColumn) {
            if (array_key_exists($optionalColumn, $data) && $this->hasColumn($usersTable, $optionalColumn)) {
                $payload[$optionalColumn] = $data[$optionalColumn];
            }
        }

        if ($payload['first_name'] === '') {
            return 0;
        }

        $employeeId = $this->insertRow($usersTable, $payload);

        if ($employeeId > 0) {
            $this->assignDefaultEmployeeRole($brandId, $employeeId);
            $this->addAuditLog([
                'brand_id'     => $brandId,
                'user_id'      => $createdByUserId ?: null,
                'action_key'   => 'employee.created',
                'module_key'   => 'employees',
                'record_table' => $usersTable,
                'record_id'    => $employeeId,
                'new_data'     => $payload,
            ]);
        }

        return $employeeId;
    }

    /**
     * Persist only a server-verified canonical identity on an existing HRMS
     * employee. General browser data is deliberately not accepted here.
     */
    public function linkVerifiedEfactorIdentity($brandId, int $employeeId, array $identityPayload): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0) {
            return false;
        }

        $usersTable = $this->tableName('users');
        $existing = $this->fetchOne(
            "SELECT * FROM {$usersTable} WHERE id = ? AND brand_id = ? AND user_type = 'employee' LIMIT 1",
            array($employeeId, $brandId)
        );
        if (empty($existing)) {
            return false;
        }

        $factorUserId = (int) ($identityPayload['factor_user_id'] ?? 0);
        if ($factorUserId <= 0) {
            return false;
        }

        $currentFactorUserId = (int) ($existing['factor_user_id'] ?? 0);
        $replacing = $currentFactorUserId > 0 && $currentFactorUserId !== $factorUserId;
        if ($replacing && empty($identityPayload['allow_replace'])) {
            return false;
        }

        $payload = array('updated_at' => $this->now(), 'can_login' => 0);
        foreach (array(
            'factor_user_id', 'factor_verified_at', 'external_email',
            'main_user_sync_status', 'main_user_sync_error', 'main_user_synced_at',
        ) as $column) {
            if (array_key_exists($column, $identityPayload) && $this->hasColumn($usersTable, $column)) {
                $payload[$column] = $identityPayload[$column];
            }
        }

        if (!$replacing && empty($existing['work_email']) && !empty($identityPayload['work_email'])) {
            $payload['work_email'] = $this->nullIfEmpty($identityPayload['work_email']);
        }
        if (!$replacing && empty($existing['mobile']) && !empty($identityPayload['mobile'])) {
            $payload['mobile'] = $this->nullIfEmpty($identityPayload['mobile']);
        }

        return $this->updateRows(
            $usersTable,
            $payload,
            array('id' => $employeeId, 'brand_id' => $brandId, 'user_type' => 'employee')
        );
    }

    /**
     * Best-effort compensation only when the new identity is still linked.
     * Never overwrite a newer concurrent relink.
     */
    public function restorePreviousEfactorIdentity($brandId, int $employeeId, int $expectedNewFactorId, array $previous): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0 || $expectedNewFactorId <= 0) { return false; }
        $usersTable = $this->tableName('users');
        $current = $this->fetchOne(
            "SELECT factor_user_id FROM {$usersTable} WHERE id=? AND brand_id=? AND user_type='employee' LIMIT 1",
            array($employeeId, $brandId)
        );
        if (!$current || (int) ($current['factor_user_id'] ?? 0) !== $expectedNewFactorId) {
            return false;
        }
        $fields = array('factor_user_id','factor_verified_at','external_email',
            'main_user_sync_status','main_user_sync_error','main_user_synced_at','can_login');
        $restore = array('updated_at' => $this->now());
        foreach ($fields as $key) {
            if (array_key_exists($key, $previous) && $this->hasColumn($usersTable, $key)) {
                $restore[$key] = $previous[$key];
            }
        }
        return $this->updateRows($usersTable, $restore, array(
            'id'=>$employeeId, 'brand_id'=>$brandId, 'user_type'=>'employee',
            'factor_user_id'=>$expectedNewFactorId
        ));
    }

    public function updateEmployee($brandId, int $employeeId, array $data, int $updatedByUserId = 0): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0) {
            return false;
        }

        $usersTable = $this->tableName('users');
        $existing = $this->fetchOne("SELECT * FROM {$usersTable} WHERE id = ? AND brand_id = ? AND user_type = 'employee' LIMIT 1", [$employeeId, $brandId]);

        if (!$existing) {
            return false;
        }

        $storedBranchId = \App\Services\ERP\FactorBranchId::normalize($existing['branch_id'] ?? '');
        if ($storedBranchId === '') {
            $storedBranchId = \App\Services\ERP\FactorBranchId::normalize($existing['factor_branch_id'] ?? '');
        }
        $nextBranchId = array_key_exists('branch_id', $data)
            ? \App\Services\ERP\FactorBranchId::normalize($data['branch_id'] ?? '')
            : $storedBranchId;
        if (array_key_exists('branch_id', $data) && $this->locationFactorBranch($brandId, $nextBranchId) === '') {
            return false;
        }

        $payload = [
            'branch_id'       => $nextBranchId !== '' ? $nextBranchId : null,
            'factor_branch_id'=> $nextBranchId !== '' ? $nextBranchId : null,
            'department_id'   => array_key_exists('department_id', $data) ? (!empty($data['department_id']) ? (int) $data['department_id'] : null) : $existing['department_id'],
            'designation_id'  => array_key_exists('designation_id', $data) ? (!empty($data['designation_id']) ? (int) $data['designation_id'] : null) : $existing['designation_id'],
            'external_email'   => array_key_exists('external_email', $data) ? $this->nullIfEmpty($data['external_email']) : $existing['external_email'],
            'employee_code'   => array_key_exists('employee_code', $data) && trim((string) $data['employee_code']) !== '' ? $this->nullIfEmpty($data['employee_code']) : $existing['employee_code'],
            'biometric_code'  => $existing['biometric_code'],
            'first_name'      => array_key_exists('first_name', $data) ? $this->safeString($data['first_name']) : $existing['first_name'],
            'last_name'       => array_key_exists('last_name', $data) ? $this->nullIfEmpty($data['last_name']) : $existing['last_name'],
            'display_name'    => array_key_exists('display_name', $data)
                ? $this->safeString($data['display_name'])
                : trim((array_key_exists('first_name', $data) ? $this->safeString($data['first_name']) : (string) $existing['first_name']) . ' ' . (array_key_exists('last_name', $data) ? $this->safeString($data['last_name']) : (string) ($existing['last_name'] ?? ''))),
            'work_email'      => array_key_exists('work_email', $data) ? $this->nullIfEmpty($data['work_email']) : $existing['work_email'],
            'personal_email'  => array_key_exists('personal_email', $data) ? $this->nullIfEmpty($data['personal_email']) : $existing['personal_email'],
            'mobile'          => array_key_exists('mobile', $data) ? $this->nullIfEmpty($data['mobile']) : $existing['mobile'],
            'can_login'       => array_key_exists('can_login', $data) ? (!empty($data['can_login']) ? 1 : 0) : $existing['can_login'],
            'joining_date'    => array_key_exists('joining_date', $data) ? $this->nullIfEmpty($data['joining_date']) : $existing['joining_date'],
            'employment_type' => array_key_exists('employment_type', $data) ? $data['employment_type'] : $existing['employment_type'],
            'status'          => array_key_exists('status', $data) ? $data['status'] : $existing['status'],
            'updated_at'      => $this->now(),
        ];

        if (!$this->hasColumn($usersTable, 'factor_branch_id')) {
            unset($payload['factor_branch_id']);
        }

        foreach (['factor_user_id', 'factor_verified_at', 'main_user_sync_status', 'main_user_sync_error', 'main_user_synced_at', 'employment_stage', 'recruited_from_candidate_id'] as $optionalColumn) {
            if (array_key_exists($optionalColumn, $data) && $this->hasColumn($usersTable, $optionalColumn)) {
                $payload[$optionalColumn] = $data[$optionalColumn];
            }
        }

        if ($payload['display_name'] === '') {
            $payload['display_name'] = trim($payload['first_name'] . ' ' . ($payload['last_name'] ?? ''));
        }

        $updated = $this->updateRows($usersTable, $payload, ['id' => $employeeId, 'brand_id' => $brandId]);

        if ($updated) {
            $this->addAuditLog([
                'brand_id'     => $brandId,
                'user_id'      => $updatedByUserId ?: null,
                'action_key'   => 'employee.updated',
                'module_key'   => 'employees',
                'record_table' => $usersTable,
                'record_id'    => $employeeId,
                'old_data'     => $existing,
                'new_data'     => $payload,
            ]);
        }

        return $updated;
    }


    public function updateEmployeeLifecycle($brandId, int $employeeId, array $data, int $updatedByUserId = 0): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0) {
            return false;
        }

        $usersTable = $this->tableName('users');
        $existing = $this->fetchOne("SELECT * FROM {$usersTable} WHERE id = ? AND brand_id = ? AND user_type = 'employee' LIMIT 1", [$employeeId, $brandId]);

        if (!$existing) {
            return false;
        }

        $employmentTypes = ['full_time', 'part_time', 'contract', 'intern', 'consultant'];
        $employmentStages = ['onboarding', 'intern', 'trainee', 'probation', 'confirmed', 'contract_active', 'notice_period', 'exited'];
        $statuses = ['active', 'inactive', 'blocked', 'resigned'];

        $payload = [];

        foreach (['branch_id', 'department_id', 'designation_id'] as $field) {
            if (array_key_exists($field, $data)) {
                $value = trim((string) $data[$field]);
                $payload[$field] = $value !== '' && (int) $value > 0 ? (int) $value : null;
            }
        }

        if (array_key_exists('employment_type', $data)) {
            $type = strtolower(trim((string) $data['employment_type']));
            if (in_array($type, $employmentTypes, true)) {
                $payload['employment_type'] = $type;
            }
        }

        if (array_key_exists('employment_stage', $data)) {
            $stage = strtolower(trim((string) $data['employment_stage']));
            if (in_array($stage, $employmentStages, true)) {
                $payload['employment_stage'] = $stage;
            }
        }

        if (array_key_exists('status', $data)) {
            $status = strtolower(trim((string) $data['status']));
            if (in_array($status, $statuses, true)) {
                $payload['status'] = $status;
            }
        }

        foreach ([
            'joining_date',
            'probation_start_date',
            'probation_end_date',
            'confirmation_date',
            'contract_start_date',
            'contract_end_date',
            'exit_date',
        ] as $field) {
            if (array_key_exists($field, $data)) {
                $payload[$field] = $this->normalizeDateForEmployeeLifecycle($data[$field] ?? null);
            }
        }

        $effectiveDate = $this->normalizeDateForEmployeeLifecycle($data['effective_date'] ?? null);
        $reason = $this->safeString($data['change_reason'] ?? ($data['reason'] ?? ''));

        if (($payload['employment_stage'] ?? '') === 'confirmed' && empty($payload['confirmation_date']) && empty($existing['confirmation_date'])) {
            $payload['confirmation_date'] = $effectiveDate ?: date('Y-m-d');
        }

        if (($payload['employment_stage'] ?? '') === 'exited') {
            if (empty($payload['exit_date']) && empty($existing['exit_date'])) {
                $payload['exit_date'] = $effectiveDate ?: date('Y-m-d');
            }
            if (!array_key_exists('status', $payload)) {
                $payload['status'] = 'resigned';
            }
        }

        if (empty($payload)) {
            return false;
        }

        $payload['updated_at'] = $this->now();

        $updated = $this->updateRows($usersTable, $payload, ['id' => $employeeId, 'brand_id' => $brandId]);

        if ($updated) {
            $this->addAuditLog([
                'brand_id'     => $brandId,
                'branch_id'    => $payload['branch_id'] ?? ($existing['branch_id'] ?? null),
                'user_id'      => $updatedByUserId ?: null,
                'action_key'   => 'employee.lifecycle.updated',
                'module_key'   => 'employees',
                'record_table' => $usersTable,
                'record_id'    => $employeeId,
                'old_data'     => $existing,
                'new_data'     => array_merge($payload, [
                    'effective_date' => $effectiveDate,
                    'change_reason'  => $reason,
                ]),
            ]);
        }

        return $updated;
    }

    private function normalizeDateForEmployeeLifecycle($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '0000-00-00' || $value === '0000-00-00 00:00:00') {
            return null;
        }

        $timestamp = strtotime($value);
        if (!$timestamp) {
            return null;
        }

        return date('Y-m-d', $timestamp);
    }

    public function deactivateEmployee($brandId, int $employeeId, int $updatedByUserId = 0): bool
    {
        return $this->updateEmployee($brandId, $employeeId, ['status' => 'inactive', 'can_login' => 0], $updatedByUserId);
    }

    public function assignDefaultEmployeeRole($brandId, int $employeeId): bool
    {
        $rolesTable = $this->tableName('roles');
        $userRolesTable = $this->tableName('user_roles');
        $role = $this->fetchOne("SELECT id FROM {$rolesTable} WHERE role_key = 'employee' AND status = 'active' LIMIT 1");

        if (!$role || empty($role['id'])) {
            return false;
        }

        $existing = $this->fetchOne("SELECT id FROM {$userRolesTable} WHERE brand_id = ? AND user_id = ? AND role_id = ? LIMIT 1", [$brandId, $employeeId, (int) $role['id']]);

        if ($existing) {
            return true;
        }

        $id = $this->insertRow($userRolesTable, [
            'brand_id'   => $brandId,
            'branch_id'  => null,
            'user_id'    => $employeeId,
            'role_id'    => (int) $role['id'],
            'is_primary' => 1,
            'status'     => 'active',
            'created_at' => $this->now(),
        ]);

        return $id > 0;
    }

    public function assignRoleToEmployee($brandId, int $employeeId, int $roleId, $branchId = null): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0 || $roleId <= 0) {
            return false;
        }

        $userRolesTable = $this->tableName('user_roles');
        $existing = $this->fetchOne(
            "
            SELECT id
            FROM {$userRolesTable}
            WHERE brand_id = ?
              AND user_id = ?
              AND role_id = ?
              AND (
                    branch_id = ?
                    OR (branch_id IS NULL AND ? IS NULL)
              )
            LIMIT 1
            ",
            [$brandId, $employeeId, $roleId, $branchId, $branchId]
        );

        if ($existing) {
            return true;
        }

        $id = $this->insertRow($userRolesTable, [
            'brand_id'   => $brandId,
            'branch_id'  => $branchId,
            'user_id'    => $employeeId,
            'role_id'    => $roleId,
            'is_primary' => 0,
            'status'     => 'active',
            'created_at' => $this->now(),
        ]);

        return $id > 0;
    }

    public function debugHrmsDatabase(): array
    {
        $usersTable = $this->tableName('users');
        $database = null;
        $result = $this->db->query('SELECT DATABASE() AS db');

        if ($result) {
            $row = $result->fetch_assoc();
            $database = $row['db'] ?? null;
        }

        return [
            'connected' => $this->db->ping(),
            'database' => $database,
            'users_total' => (int) ($this->fetchOne("SELECT COUNT(*) AS total FROM {$usersTable}")['total'] ?? 0),
            'sample_users' => $this->fetchAll("SELECT id, employee_code, display_name, user_type, status FROM {$usersTable} ORDER BY id ASC LIMIT 10"),
        ];
    }

    private function countRows(string $tableKey, string $whereSql, array $binds): int
    {
        $table = $this->tableName($tableKey);
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM {$table} WHERE {$whereSql}", $binds);
        return (int) ($row['total'] ?? 0);
    }

    private function formatEmployeeForView(array $row): array
    {
        $name = trim((string) ($row['display_name'] ?? ''));

        if ($name === '') {
            $name = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
        }

        if ($name === '') {
            $name = 'Unnamed Employee';
        }

        $employeeCode = trim((string) ($row['employee_code'] ?? ''));

        if ($employeeCode === '') {
            $employeeCode = 'EMP' . str_pad((string) ($row['id'] ?? 0), 5, '0', STR_PAD_LEFT);
        }

        $recordClassification = $this->classifyEmployeeDirectoryRecord($row);
        $qualityState = $this->employeeDirectoryQualityState($row, $recordClassification);
        $identityStatus = $this->employeeIdentityStatus($row);

        return [
            'id'                  => $employeeCode,
            'db_id'               => (int) ($row['id'] ?? 0),
            'branch_id'           => \App\Services\HRMS\FactorOrganizationKey::id($row['branch_id'] ?? ''),
            'factor_branch_id'    => (string) ($row['factor_branch_id'] ?? ''),
            'department_id'       => (int) ($row['department_id'] ?? 0),
            'designation_id'      => (int) ($row['designation_id'] ?? 0),
            'name'                => $name,
            'erp_user_id'          => !empty($row['erp_user_id']) ? (int) $row['erp_user_id'] : (!empty($row['factor_user_id']) ? (int) $row['factor_user_id'] : 0),
            'factor_user_id'       => !empty($row['factor_user_id']) ? (int) $row['factor_user_id'] : 0,
            'factor_verified_at'   => (string) ($row['factor_verified_at'] ?? ''),
            'external_email'       => (string) ($row['external_email'] ?? ''),
            'erp_display_name'     => (string) ($row['erp_display_name'] ?? ''),
            'erp_email'            => (string) ($row['erp_email'] ?? ''),
            'department'          => $this->valueOrFallback($row['department_name'] ?? null, 'Not Assigned'),
            'designation'         => $this->valueOrFallback($row['designation_name'] ?? null, 'Not Assigned'),
            'shift'               => 'General Shift',
            'shift_time'          => '09:00 AM – 06:00 PM',
            'today_status'        => 'Present',
            'employment_status'   => $this->formatEmploymentStatus((string) ($row['status'] ?? 'active')),
            'status'              => strtolower((string) ($row['status'] ?? 'active')),
            'raw_status'          => strtolower((string) ($row['status'] ?? 'active')),
            'profile_completion'  => $this->estimateProfileCompletion($row),
            'documents_completed' => 0,
            'documents_total'     => 6,
            'phone'               => $this->valueOrFallback($row['mobile'] ?? null, '-'),
            'joining'             => $this->formatDate($row['joining_date'] ?? null),
            'branch'              => $this->valueOrFallback($row['branch_name'] ?? null, 'Not Assigned'),
            'avatar'              => $this->makeInitials($name),
            'profile_photo_path'  => $this->normalizeEmployeePublicPath((string) ($row['profile_photo_path'] ?? '')),
            'profile_photo_url'   => $this->normalizeEmployeePublicPath((string) ($row['profile_photo_path'] ?? '')),
            'roles'               => $this->valueOrFallback($row['role_names'] ?? null, 'Employee'),
            'can_login'           => (int) ($row['can_login'] ?? 0),
            'work_email'          => (string) ($row['work_email'] ?? ''),
            'personal_email'      => (string) ($row['personal_email'] ?? ''),
            'employment_type'     => (string) ($row['employment_type'] ?? 'full_time'),
            'employment_stage'    => (string) ($row['employment_stage'] ?? ''),
            'primary_assignment_id' => (int) ($row['primary_assignment_id'] ?? 0),
            'active_primary_count' => (int) ($row['active_primary_count'] ?? 0),
            'active_primary_assignment_count' => (int) ($row['active_primary_count'] ?? 0),
            'assignment_type'      => (string) ($row['assignment_type'] ?? ''),
            'assignment_effective_from' => (string) ($row['assignment_effective_from'] ?? ''),
            'position_id'          => (int) ($row['position_id'] ?? 0),
            'position_code'        => (string) ($row['position_code'] ?? ''),
            'position_name'        => $this->valueOrFallback($row['position_name'] ?? null, 'Position not assigned'),
            'seat_id'              => (int) ($row['seat_id'] ?? 0),
            'seat_code'            => $this->valueOrFallback($row['seat_code'] ?? null, 'Seat not assigned'),
            'seat_control_status'  => (string) ($row['seat_control_status'] ?? ''),
            'org_unit_id'          => (int) ($row['org_unit_id'] ?? 0),
            'org_unit_code'        => (string) ($row['org_unit_code'] ?? ''),
            'org_unit_name'        => $this->valueOrFallback($row['org_unit_name'] ?? null, 'Organization unit not assigned'),
            'organization_unit_name' => (string) ($row['org_unit_name'] ?? ''),
            'org_unit_status'      => (string) ($row['org_unit_status'] ?? ''),
            'reporting_position_name' => (string) ($row['reporting_position_name'] ?? ''),
            'manager_name'         => $this->valueOrFallback($row['manager_name'] ?? null, 'Reporting manager not assigned'),
            'reconciliation_classification' => (string) ($row['reconciliation_classification'] ?? ''),
            'reconciliation_message' => (string) ($row['reconciliation_message'] ?? ''),
            'record_classification' => $recordClassification,
            'quality_state'        => $qualityState,
            'identity_status'      => $identityStatus,
        ];
    }

    private function classifyEmployeeDirectoryRecord(array $row): string
    {
        $employeeId = (int) ($row['id'] ?? $row['db_id'] ?? $row['employee_id'] ?? 0);
        $activePrimary = (int) ($row['active_primary_count'] ?? 0);
        $status = strtolower((string) ($row['status'] ?? ''));

        // Owner-approved seat assignment promotes the record into workforce KPIs,
        // even when the identity still carries historical demo markers.
        if ($status === 'active' && $activePrimary > 0 && (int) ($row['primary_assignment_id'] ?? 0) > 0) {
            return 'workforce';
        }

        $parts = array(
            (string) ($row['employee_code'] ?? ''),
            (string) ($row['display_name'] ?? ''),
            (string) ($row['work_email'] ?? ''),
            (string) ($row['personal_email'] ?? ''),
            (string) ($row['external_email'] ?? ''),
        );
        $haystack = strtolower(implode(' ', $parts));
        $markers = array(
            'tm-demo', 'tmdemo', 'talentdemo', 'e2e', 'test emp', 'foundval',
            'wrv1test', '@demo.', 'demo.com', 'efactor-payroll-demo', 'dummy', 'probe',
        );

        foreach ($markers as $marker) {
            if (strpos($haystack, $marker) !== false) {
                return 'test_demo';
            }
        }

        // Resigned fixture IDs with no live seat stay out of workforce KPIs.
        if (in_array($employeeId, array(2, 52, 56, 319, 320, 321), true)) {
            return 'test_demo';
        }

        return 'workforce';
    }

    private function employeeDirectoryQualityState(array $row, string $recordClassification): string
    {
        if ($recordClassification === 'test_demo') {
            return 'test_demo';
        }

        $status = strtolower((string) ($row['status'] ?? ''));
        if ($status !== 'active') {
            return 'historical';
        }

        $activePrimaryCount = (int) ($row['active_primary_count'] ?? 0);
        if ($activePrimaryCount > 1) {
            return 'assignment_conflict';
        }
        if ($activePrimaryCount <= 0 || (int) ($row['primary_assignment_id'] ?? 0) <= 0) {
            return 'seat_required';
        }
        if ((int) ($row['factor_user_id'] ?? 0) <= 0) {
            return 'identity_review';
        }
        if ((string) ($row['org_unit_status'] ?? '') !== 'active') {
            return 'organization_review';
        }
        if (!in_array((string) ($row['seat_control_status'] ?? ''), array('active', 'future'), true)) {
            return 'seat_review';
        }

        return 'ready';
    }

    private function employeeIdentityStatus(array $row): string
    {
        $factorUserId = (int) ($row['factor_user_id'] ?? 0);
        return $factorUserId > 0 ? 'verified' : 'unverified';
    }


    private function getErpCommonModel(): ?HRMSPortalModel
    {
        if ($this->erpCommonModel instanceof HRMSPortalModel) {
            return $this->erpCommonModel;
        }

        try {
            $this->erpCommonModel = $this->createPortalModel();
            return $this->erpCommonModel;
        } catch (\Throwable $e) {
            log_message('error', 'ERP common model init failed: ' . $e->getMessage());
            return null;
        }
    }

    private function getErpCommonMaps($brandId): array
    {
        $erp = $this->getErpCommonModel();

        if (!$erp || \App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return array(
                'branches_by_code' => array(),
                'departments_by_code' => array(),
                'designations_by_code' => array(),
            );
        }

        try {
            $rows = $this->fetchAll(
                "SELECT id, brand_id, branch_name, branch_code, id AS factor_branch_id, status
                 FROM factor_db2.branches WHERE brand_id = ? AND status = 'active' ORDER BY branch_name ASC",
                array($brandId)
            );
            $map = array();
            foreach ($rows as $row) {
                $code = strtoupper(trim((string) ($row['branch_code'] ?? '')));
                if ($code !== '') {
                    $map[$code] = $row;
                }
            }
            return array(
                'branches_by_code' => $map,
                'departments_by_code' => array(),
                'designations_by_code' => array(),
            );
        } catch (\Throwable $e) {
            log_message('error', 'ERP common maps load failed: ' . $e->getMessage());
            return array(
                'branches_by_code' => array(),
                'departments_by_code' => array(),
                'designations_by_code' => array(),
            );
        }
    }

    private function enrichBranchRowsWithErpCommon(array $rows, $brandId): array
    {
        if (empty($rows)) {
            return $rows;
        }

        $maps = $this->getErpCommonMaps($brandId);
        $branchesByCode = $maps['branches_by_code'] ?? array();

        foreach ($rows as $index => $row) {
            $code = strtoupper(trim((string) ($row['branch_code'] ?? '')));
            if ($code !== '' && isset($branchesByCode[$code])) {
                $erpRow = $branchesByCode[$code];
            $rows[$index]['factor_branch_id'] = \App\Services\ERP\FactorBranchId::normalize($row['factor_branch_id'] ?? ($erpRow['factor_branch_id'] ?? ''));
            $rows[$index]['common_source'] = $rows[$index]['factor_branch_id'] !== '' ? 'factor' : 'hrms';
            } else {
                $rows[$index]['common_source'] = 'hrms';
            }
        }

        return $rows;
    }

    private function enrichDepartmentRowsWithErpCommon(array $rows, $brandId): array
    {
        if (empty($rows)) {
            return $rows;
        }

        $maps = $this->getErpCommonMaps($brandId);
        $departmentsByCode = $maps['departments_by_code'] ?? array();

        foreach ($rows as $index => $row) {
            $code = strtoupper(trim((string) ($row['department_code'] ?? '')));
            if ($code !== '' && isset($departmentsByCode[$code])) {
                $erpRow = $departmentsByCode[$code];
                $rows[$index]['department_name'] = $erpRow['department_name'] ?? ($row['department_name'] ?? '');
                $rows[$index]['erp_department_id'] = (int) ($erpRow['id'] ?? 0);
                $rows[$index]['erp_branch_id'] = !empty($erpRow['branch_id']) ? \App\Services\ERP\FactorBranchId::normalize($erpRow['branch_id'] ?? '') : 0;
                $rows[$index]['common_source'] = 'erp';
            } else {
                $rows[$index]['common_source'] = 'hrms';
            }
        }

        return $rows;
    }

    private function enrichDesignationRowsWithErpCommon(array $rows, $brandId): array
    {
        if (empty($rows)) {
            return $rows;
        }

        $maps = $this->getErpCommonMaps($brandId);
        $designationsByCode = $maps['designations_by_code'] ?? array();

        foreach ($rows as $index => $row) {
            $code = strtoupper(trim((string) ($row['designation_code'] ?? '')));
            if ($code !== '' && isset($designationsByCode[$code])) {
                $erpRow = $designationsByCode[$code];
                $rows[$index]['designation_name'] = $erpRow['designation_name'] ?? ($row['designation_name'] ?? '');
                $rows[$index]['level_name'] = $erpRow['level_name'] ?? ($row['level_name'] ?? '');
                $rows[$index]['erp_designation_id'] = (int) ($erpRow['id'] ?? 0);
                $rows[$index]['erp_department_id'] = !empty($erpRow['department_id']) ? (int) $erpRow['department_id'] : 0;
                $rows[$index]['common_source'] = 'erp';
            } else {
                $rows[$index]['common_source'] = 'hrms';
            }
        }

        return $rows;
    }

    private function enrichEmployeeRowsWithErpCommon(array $rows, $brandId): array
    {
        if (empty($rows)) {
            return $rows;
        }

        $maps = $this->getErpCommonMaps($brandId);
        $branchesByCode = $maps['branches_by_code'] ?? array();
        $departmentsByCode = $maps['departments_by_code'] ?? array();
        $designationsByCode = $maps['designations_by_code'] ?? array();

        $erpUserIds = array();
        foreach ($rows as $row) {
            $externalUserId = (int) ($row['factor_user_id'] ?? 0);
            if ($externalUserId > 0) {
                $erpUserIds[$externalUserId] = $externalUserId;
            }
        }

        $erpUsers = array();
        $erp = $this->getErpCommonModel();
        if ($erp && !empty($erpUserIds)) {
            try {
                $erpUsers = $erp->getUsersByIds(array_values($erpUserIds));
            } catch (\Throwable $e) {
                log_message('error', 'ERP user enrichment failed: ' . $e->getMessage());
                $erpUsers = array();
            }
        }

        foreach ($rows as $index => $row) {
            $externalUserId = (int) ($row['factor_user_id'] ?? 0);
            if ($externalUserId > 0 && isset($erpUsers[$externalUserId])) {
                $erpUser = $erpUsers[$externalUserId];
                $erpName = trim((string) ($erpUser['display_name'] ?? ''));
                $erpEmail = trim((string) ($erpUser['email'] ?? ($erpUser['external_email'] ?? '')));

                $rows[$index]['erp_user_id'] = $externalUserId;
                $rows[$index]['erp_display_name'] = $erpName;
                $rows[$index]['erp_email'] = $erpEmail;
                $rows[$index]['erp_user_type'] = (string) ($erpUser['user_type'] ?? '');

                if ($erpName !== '') {
                    $rows[$index]['display_name'] = $erpName;
                }

                if (empty($rows[$index]['work_email']) && $erpEmail !== '') {
                    $rows[$index]['work_email'] = $erpEmail;
                }

                if (empty($rows[$index]['mobile']) && !empty($erpUser['phone'])) {
                    $rows[$index]['mobile'] = $erpUser['phone'];
                }
            }

            $branchCode = strtoupper(trim((string) ($row['branch_code'] ?? '')));
            if ($branchCode !== '' && isset($branchesByCode[$branchCode])) {
                $erpBranch = $branchesByCode[$branchCode];
                $rows[$index]['branch_name'] = $erpBranch['branch_name'] ?? ($row['branch_name'] ?? '');
                $rows[$index]['erp_branch_id'] = \App\Services\ERP\FactorBranchId::normalize($erpBranch['id'] ?? '');
            }

            $departmentCode = strtoupper(trim((string) ($row['department_code'] ?? '')));
            if ($departmentCode !== '' && isset($departmentsByCode[$departmentCode])) {
                $erpDepartment = $departmentsByCode[$departmentCode];
                $rows[$index]['department_name'] = $erpDepartment['department_name'] ?? ($row['department_name'] ?? '');
                $rows[$index]['erp_department_id'] = (int) ($erpDepartment['id'] ?? 0);
            }

            $designationCode = strtoupper(trim((string) ($row['designation_code'] ?? '')));
            if ($designationCode !== '' && isset($designationsByCode[$designationCode])) {
                $erpDesignation = $designationsByCode[$designationCode];
                $rows[$index]['designation_name'] = $erpDesignation['designation_name'] ?? ($row['designation_name'] ?? '');
                $rows[$index]['level_name'] = $erpDesignation['level_name'] ?? ($row['level_name'] ?? '');
                $rows[$index]['erp_designation_id'] = (int) ($erpDesignation['id'] ?? 0);
            }

            $rows[$index]['common_source'] = 'erp_with_hrms_fallback';
        }

        return $rows;
    }

    private function formatEmploymentStatus(string $status): string
    {
        switch ($status) {
            case 'active':
                return 'Active';
            case 'inactive':
                return 'Inactive';
            case 'blocked':
                return 'Blocked';
            case 'resigned':
                return 'Resigned';
            default:
                return 'Active';
        }
    }

    private function estimateProfileCompletion(array $row): int
    {
        $fields = [
            'employee_code',
            'display_name',
            'work_email',
            'mobile',
            'joining_date',
            'branch_name',
            'department_name',
            'designation_name',
        ];

        $completed = 0;

        foreach ($fields as $field) {
            if (!empty($row[$field])) {
                $completed++;
            }
        }

        return (int) round(($completed / count($fields)) * 100);
    }

    private function makeInitials(string $name): string
    {
        $name = trim($name);

        if ($name === '' || strtolower($name) === 'not assigned') {
            return 'NA';
        }

        $parts = preg_split('/\s+/', $name);
        $initials = '';

        foreach ($parts as $part) {
            if ($part !== '') {
                $initials .= strtoupper(substr($part, 0, 1));
            }

            if (strlen($initials) >= 2) {
                break;
            }
        }

        return $initials !== '' ? $initials : 'NA';
    }

    private function makeDisplayName(array $data): string
    {
        $displayName = $this->safeString($data['display_name'] ?? '');

        if ($displayName !== '') {
            return $displayName;
        }

        return trim($this->safeString($data['first_name'] ?? '') . ' ' . $this->safeString($data['last_name'] ?? ''));
    }

    private function formatManagerRole(string $userType): string
    {
        switch ($userType) {
            case 'brand_admin':
                return 'Brand Admin';
            case 'employee':
                return 'Department Manager';
            case 'contractor':
                return 'Contractor';
            case 'system':
                return 'System User';
            default:
                return 'Department Manager';
        }
    }


    // =========================================================================
    // Employee Details Page
    // =========================================================================

    public function getEmployeeDetailsPageData($brandId, int $employeeId, array $sectionAccess = array()): array
    {
        $employee = $this->getEmployeeDetailsRecord($brandId, $employeeId);

        if (empty($employee)) {
            return array(
                'employeeDetails' => array(),
                'attendanceSnapshot' => array(),
                'requestsSnapshot' => array(),
                'appraisalSnapshot' => array(),
                'payrollSnapshot' => array(),
                'profileFormSnapshot' => array(),
                'assignmentSnapshot' => array(),
                'leaveSnapshot' => array(),
                'qualitySnapshot' => array(),
                'movementHistorySnapshot' => array(),
                'assetsSnapshot' => array(),
                'auditSnapshot' => array(),
            );
        }

        $assignment = $this->getEmployeeAssignmentSnapshot($brandId, $employeeId);
        if (!empty($assignment)) {
            $employee = array_merge($employee, $assignment);
        }

        return array(
            'employeeDetails' => $employee,
            'attendanceSnapshot' => $this->getEmployeeAttendanceSnapshot($brandId, $employeeId),
            'requestsSnapshot' => $this->getEmployeeRequestsSnapshot($brandId, $employeeId),
            'appraisalSnapshot' => $this->getEmployeeAppraisalSnapshot($brandId, $employeeId),
            'payrollSnapshot' => $this->getEmployeePayrollSnapshot($brandId, $employeeId),
            'profileFormSnapshot' => $this->getEmployeeProfileFormSnapshot($brandId, $employee),
            'assignmentSnapshot' => $assignment,
            'leaveSnapshot' => $this->getEmployeeLeaveSnapshot($brandId, $employeeId),
            'qualitySnapshot' => $this->getEmployeeQualitySnapshot($brandId, $employee),
            'movementHistorySnapshot' => $this->getEmployeeMovementHistorySnapshot($brandId, $employeeId),
            'assetsSnapshot' => $this->getEmployeeAssetsSnapshot($brandId, $employeeId),
            'auditSnapshot' => !array_key_exists('can_view_audit', $sectionAccess) || !empty($sectionAccess['can_view_audit'])
                ? $this->getEmployeeAuditSnapshot($brandId, $employeeId)
                : array(),
        );
    }

    public function getEmployeeAssignmentSnapshot($brandId, int $employeeId): array
    {
        $empty = array(
            'primary_assignment_id' => 0,
            'active_primary_count' => 0,
            'assignment_status' => '',
            'assignment_type' => '',
            'assignment_effective_from' => '',
            'assignment_effective_to' => '',
            'position_id' => 0,
            'position_code' => '',
            'position_name' => 'Position not assigned',
            'seat_id' => 0,
            'seat_code' => 'Seat not assigned',
            'seat_control_status' => '',
            'org_unit_id' => 0,
            'org_unit_code' => '',
            'org_unit_name' => 'Organization unit not assigned',
            'org_unit_status' => '',
            'reporting_position_name' => '',
            'manager_employee_id' => 0,
            'manager_name' => 'Reporting manager not assigned',
        );

        if (
            \App\Services\HRMS\FactorOrganizationKey::id($brandId) === ''
            || $employeeId <= 0
            || !$this->tableExists('hrms_employee_position_assignments')
            || !$this->tableExists('hrms_positions')
            || !$this->tableExists('hrms_position_seats')
            || !$this->tableExists('hrms_org_units')
        ) {
            return $empty;
        }

        try {
            $row = $this->fetchOne(
                "
                SELECT
                    a.id AS primary_assignment_id,
                    conflicts.active_primary_count,
                    a.status AS assignment_status,
                    a.assignment_type,
                    a.effective_from AS assignment_effective_from,
                    a.effective_to AS assignment_effective_to,
                    p.id AS position_id,
                    p.position_code,
                    p.position_name,
                    s.id AS seat_id,
                    s.seat_code,
                    s.control_status AS seat_control_status,
                    ou.id AS org_unit_id,
                    ou.code AS org_unit_code,
                    ou.name AS org_unit_name,
                    ou.status AS org_unit_status,
                    rp.position_name AS reporting_position_name,
                    manager_assignment.employee_id AS manager_employee_id,
                    manager_user.display_name AS manager_name
                FROM hrms_employee_position_assignments a
                INNER JOIN (
                    SELECT brand_id, employee_id, MIN(id) AS assignment_id, COUNT(*) AS active_primary_count
                    FROM hrms_employee_position_assignments
                    WHERE brand_id = ? AND employee_id = ? AND status = 'active' AND is_primary = 1
                    GROUP BY brand_id, employee_id
                ) conflicts
                    ON conflicts.assignment_id = a.id
                   AND conflicts.brand_id = a.brand_id
                INNER JOIN hrms_positions p
                    ON p.id = a.position_id AND p.brand_id = a.brand_id
                INNER JOIN hrms_position_seats s
                    ON s.id = a.seat_id AND s.brand_id = a.brand_id
                INNER JOIN hrms_org_units ou
                    ON ou.id = p.org_unit_id AND ou.brand_id = p.brand_id
                LEFT JOIN hrms_positions rp
                    ON rp.id = p.reports_to_position_id AND rp.brand_id = p.brand_id
                LEFT JOIN hrms_employee_position_assignments manager_assignment
                    ON manager_assignment.brand_id = p.brand_id
                   AND manager_assignment.position_id = p.reports_to_position_id
                   AND manager_assignment.status = 'active'
                   AND manager_assignment.is_primary = 1
                LEFT JOIN hrms_users manager_user
                    ON manager_user.id = manager_assignment.employee_id
                   AND manager_user.brand_id = manager_assignment.brand_id
                WHERE a.brand_id = ? AND a.employee_id = ?
                ORDER BY manager_assignment.id ASC
                LIMIT 1
                ",
                array($brandId, $employeeId, $brandId, $employeeId)
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee assignment snapshot failed: ' . $e->getMessage());
            return $empty;
        }

        if (empty($row)) {
            return $empty;
        }

        return array_merge($empty, array(
            'primary_assignment_id' => (int) ($row['primary_assignment_id'] ?? 0),
            'active_primary_count' => (int) ($row['active_primary_count'] ?? 0),
            'assignment_status' => (string) ($row['assignment_status'] ?? ''),
            'assignment_type' => (string) ($row['assignment_type'] ?? ''),
            'assignment_effective_from' => (string) ($row['assignment_effective_from'] ?? ''),
            'assignment_effective_to' => (string) ($row['assignment_effective_to'] ?? ''),
            'position_id' => (int) ($row['position_id'] ?? 0),
            'position_code' => (string) ($row['position_code'] ?? ''),
            'position_name' => $this->valueOrFallback($row['position_name'] ?? null, 'Position not assigned'),
            'seat_id' => (int) ($row['seat_id'] ?? 0),
            'seat_code' => $this->valueOrFallback($row['seat_code'] ?? null, 'Seat not assigned'),
            'seat_control_status' => (string) ($row['seat_control_status'] ?? ''),
            'org_unit_id' => (int) ($row['org_unit_id'] ?? 0),
            'org_unit_code' => (string) ($row['org_unit_code'] ?? ''),
            'org_unit_name' => $this->valueOrFallback($row['org_unit_name'] ?? null, 'Organization unit not assigned'),
            'org_unit_status' => (string) ($row['org_unit_status'] ?? ''),
            'reporting_position_name' => (string) ($row['reporting_position_name'] ?? ''),
            'manager_employee_id' => (int) ($row['manager_employee_id'] ?? 0),
            'manager_name' => $this->valueOrFallback($row['manager_name'] ?? null, 'Reporting manager not assigned'),
        ));
    }

    public function getEmployeeLeaveSnapshot($brandId, int $employeeId): array
    {
        $snapshot = array(
            'balances' => array(),
            'available_days' => 0,
            'pending_requests' => 0,
            'pending_corrections' => 0,
        );

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0) {
            return $snapshot;
        }

        try {
            if ($this->tableExists('hrms_leave_balances')) {
                $balances = $this->fetchAll(
                    "SELECT leave_type, available_days, used_days, balance_year
                     FROM hrms_leave_balances
                     WHERE brand_id = ? AND user_id = ? AND status = 'active'
                     ORDER BY balance_year DESC, leave_type ASC",
                    array($brandId, $employeeId)
                );
                foreach ($balances as $balance) {
                    $snapshot['available_days'] += (float) ($balance['available_days'] ?? 0);
                    $snapshot['balances'][] = array(
                        'leave_type' => (string) ($balance['leave_type'] ?? ''),
                        'available_days' => (float) ($balance['available_days'] ?? 0),
                        'used_days' => (float) ($balance['used_days'] ?? 0),
                        'balance_year' => (int) ($balance['balance_year'] ?? 0),
                    );
                }
            }

            if ($this->tableExists('hrms_requests')) {
                $pending = $this->fetchOne(
                    "SELECT COUNT(*) AS total
                     FROM hrms_requests
                     WHERE brand_id = ? AND user_id = ? AND status = 'pending'
                       AND request_type IN ('leave','work_from_home','attendance_correction')",
                    array($brandId, $employeeId)
                );
                $snapshot['pending_requests'] = (int) ($pending['total'] ?? 0);
            }

            if ($this->tableExists('hrms_attendance_corrections')) {
                $corrections = $this->fetchOne(
                    "SELECT COUNT(*) AS total
                     FROM hrms_attendance_corrections
                     WHERE brand_id = ? AND user_id = ? AND status = 'pending'",
                    array($brandId, $employeeId)
                );
                $snapshot['pending_corrections'] = (int) ($corrections['total'] ?? 0);
            }
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee leave snapshot failed: ' . $e->getMessage());
        }

        return $snapshot;
    }

    public function getEmployeeQualitySnapshot($brandId, array $employee): array
    {
        $classification = $this->classifyEmployeeDirectoryRecord($employee);
        $qualityState = $this->employeeDirectoryQualityState($employee, $classification);
        $warnings = array();

        if ((int) ($employee['active_primary_count'] ?? 0) > 1) {
            $warnings[] = 'Multiple active primary assignments require review.';
        } elseif ((int) ($employee['primary_assignment_id'] ?? 0) <= 0 && (string) ($employee['status'] ?? '') === 'active') {
            $warnings[] = 'No active primary position and seat assignment.';
        }
        if ((int) ($employee['factor_user_id'] ?? 0) <= 0) {
            $warnings[] = 'Main ERP identity is not linked.';
        }
        if ((string) ($employee['main_user_sync_status'] ?? '') === 'failed') {
            $warnings[] = 'Main user synchronization failed.';
        }
        if ((string) ($employee['main_user_sync_error'] ?? '') !== '') {
            $warnings[] = (string) $employee['main_user_sync_error'];
        }

        $review = array();
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) !== '' && !empty($employee['id']) && $this->tableExists('hrms_position_bootstrap_reviews')) {
            try {
                $review = $this->fetchOne(
                    "SELECT classification, message, created_at
                     FROM hrms_position_bootstrap_reviews
                     WHERE brand_id = ? AND source_type = 'employee' AND source_id = ?
                     ORDER BY id DESC
                     LIMIT 1",
                    array($brandId, (int) $employee['id'])
                );
                if (!empty($review['message']) && !in_array((string) $review['message'], $warnings, true)) {
                    $warnings[] = (string) $review['message'];
                }
            } catch (\Throwable $e) {
                $review = array();
            }
        }

        return array(
            'record_classification' => $classification,
            'quality_state' => $qualityState,
            'identity_status' => $this->employeeIdentityStatus($employee),
            'profile_completion' => (int) ($employee['profile_completion'] ?? 0),
            'warnings' => array_values(array_unique(array_filter($warnings))),
            'latest_reconciliation' => $review,
        );
    }

    public function getEmployeeMovementHistorySnapshot($brandId, int $employeeId, int $limit = 20): array
    {
        if (
            \App\Services\HRMS\FactorOrganizationKey::id($brandId) === ''
            || $employeeId <= 0
            || !$this->tableExists('hrms_employee_position_assignments')
            || !$this->tableExists('hrms_positions')
            || !$this->tableExists('hrms_position_seats')
            || !$this->tableExists('hrms_org_units')
        ) {
            return array();
        }

        $limit = $this->safeLimit($limit, 20, 50);

        try {
            return $this->fetchAll(
                "SELECT
                    a.id,
                    a.assignment_type,
                    a.is_primary,
                    a.effective_from,
                    a.effective_to,
                    a.status,
                    p.position_code,
                    p.position_name,
                    s.seat_code,
                    ou.code AS org_unit_code,
                    ou.name AS org_unit_name,
                    a.created_at,
                    a.updated_at
                 FROM hrms_employee_position_assignments a
                 INNER JOIN hrms_positions p
                    ON p.id = a.position_id AND p.brand_id = a.brand_id
                 INNER JOIN hrms_position_seats s
                    ON s.id = a.seat_id AND s.brand_id = a.brand_id
                 INNER JOIN hrms_org_units ou
                    ON ou.id = p.org_unit_id AND ou.brand_id = p.brand_id
                 WHERE a.brand_id = ? AND a.employee_id = ?
                 ORDER BY a.effective_from DESC, a.id DESC
                 LIMIT {$limit}",
                array($brandId, $employeeId)
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee movement history snapshot failed: ' . $e->getMessage());
            return array();
        }
    }

    public function getEmployeeAssetsSnapshot($brandId, int $employeeId): array
    {
        $snapshot = array(
            'rows' => array(),
            'total' => 0,
            'source' => 'hrms_onboarding_asset_handovers',
            'integration_note' => 'Asset Management remains authoritative for current assignments.',
        );

        if (
            \App\Services\HRMS\FactorOrganizationKey::id($brandId) === ''
            || $employeeId <= 0
            || !$this->tableExists('hrms_onboarding_asset_handovers')
        ) {
            return $snapshot;
        }

        try {
            $rows = $this->fetchAll(
                "SELECT
                    id,
                    asset_type,
                    asset_name,
                    asset_code,
                    serial_number,
                    quantity,
                    condition_status,
                    issue_status,
                    issued_at,
                    return_required,
                    notes,
                    created_at,
                    updated_at
                 FROM hrms_onboarding_asset_handovers
                 WHERE brand_id = ? AND employee_user_id = ?
                 ORDER BY
                    CASE WHEN issue_status IN ('issued','assigned','active') THEN 0 ELSE 1 END,
                    issued_at DESC,
                    id DESC
                 LIMIT 100",
                array($brandId, $employeeId)
            );

            $snapshot['rows'] = is_array($rows) ? $rows : array();
            $snapshot['total'] = count($snapshot['rows']);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee assets snapshot failed: ' . $e->getMessage());
        }

        return $snapshot;
    }

    public function getEmployeeAuditSnapshot($brandId, int $employeeId, int $limit = 12): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0 || !$this->tableExists('hrms_audit_logs')) {
            return array();
        }

        $limit = $this->safeLimit($limit, 12, 30);

        try {
            $rows = $this->fetchAll(
                "SELECT id, user_id, action_key, module_key, record_table, record_id,
                        old_data, new_data, created_at
                 FROM hrms_audit_logs
                 WHERE brand_id = ?
                   AND (
                        (record_table = 'hrms_users' AND record_id = ?)
                        OR (module_key IN ('employees','employees.assignments','employees.movements') AND record_id = ?)
                   )
                 ORDER BY created_at DESC, id DESC
                 LIMIT {$limit}",
                array($brandId, $employeeId, $employeeId)
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee audit snapshot failed: ' . $e->getMessage());
            return array();
        }

        foreach ($rows as &$row) {
            $oldData = json_decode((string) ($row['old_data'] ?? ''), true);
            $newData = json_decode((string) ($row['new_data'] ?? ''), true);
            $row['old_data'] = is_array($oldData) ? $oldData : array();
            $row['new_data'] = is_array($newData) ? $newData : array();
        }
        unset($row);

        return $rows;
    }

    public function getEmployeeDetailsRecord($brandId, int $employeeId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0) {
            return array();
        }

        $usersTable        = $this->tableName('users');
        $branchesTable     = $this->tableName('branches');
        $departmentsTable  = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');

        try {
            $row = $this->fetchOne(
                "
                SELECT
                    u.*,
                    br.branch_name,
                    br.branch_code,
                    d.department_name,
                    d.department_code,
                    des.designation_name,
                    des.designation_code,
                    des.pay_grade,
                    des.level_name,
                    us.profile_photo_path
                FROM {$usersTable} u
                LEFT JOIN {$branchesTable} br ON br.id = u.branch_id
                LEFT JOIN {$departmentsTable} d ON d.id = u.department_id
                LEFT JOIN {$designationsTable} des ON des.id = u.designation_id
                LEFT JOIN (
                    SELECT brand_id, user_id, MAX(id) AS latest_id
                    FROM hrms_user_settings
                    GROUP BY brand_id, user_id
                ) usx ON usx.brand_id = u.brand_id AND usx.user_id = u.id
                LEFT JOIN hrms_user_settings us ON us.id = usx.latest_id
                WHERE u.brand_id = ? AND u.id = ?
                LIMIT 1
                ",
                array($brandId, $employeeId)
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee details record failed: ' . $e->getMessage());
            return array();
        }

        if (empty($row)) {
            return array();
        }

        $enrichedRows = $this->enrichEmployeeRowsWithErpCommon(array($row), $brandId);
        if (!empty($enrichedRows[0])) {
            $row = $enrichedRows[0];
        }

        $row['role_names'] = $this->getEmployeeRoleNames($brandId, $employeeId);
        $row['profile_photo_path'] = $this->normalizeEmployeePublicPath((string) ($row['profile_photo_path'] ?? ''));

        $formatted = $this->formatEmployeeDetailsRecord($row);
        $branchAssignments = new \App\Services\HRMS\Employees\EmployeeBranchAssignmentService();
        $assignedBranchIds = $branchAssignments->activeBranchIds($brandId, $employeeId);
        $primaryBranchId = \App\Services\ERP\FactorBranchId::normalize($formatted['branch_id'] ?? '');
        $additionalBranchIds = array();
        foreach ($assignedBranchIds as $assignedBranchId) {
            if ($assignedBranchId !== $primaryBranchId) {
                $additionalBranchIds[] = $assignedBranchId;
            }
        }
        $formatted['assigned_branch_ids'] = $assignedBranchIds;
        $formatted['additional_branch_ids'] = $additionalBranchIds;

        return $formatted;
    }

    public function searchEmployeesForDetails($brandId, string $search = '', int $departmentId = 0, int $limit = 40): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return array();
        }

        $usersTable        = $this->tableName('users');
        $departmentsTable  = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');

        $where = array("u.brand_id = ?", "u.user_type = 'employee'");
        $binds = array($brandId);

        if ($brandId === 1) {
            $where[] = 'u.id NOT IN (2,3,4,5,7,8,9,51,53,54,55,91,319,320,321)';
        }

        if ($departmentId > 0) {
            $where[] = 'u.department_id = ?';
            $binds[] = $departmentId;
        }

        $search = trim($search);
        if ($search !== '') {
            $where[] = "(u.display_name LIKE ? OR u.employee_code LIKE ? OR u.work_email LIKE ? OR u.mobile LIKE ?)";
            $like = '%' . $search . '%';
            $binds[] = $like;
            $binds[] = $like;
            $binds[] = $like;
            $binds[] = $like;
        }

        $whereSql = implode(' AND ', $where);
        $limit = $this->safeLimit($limit, 40, 80);

        try {
            $rows = $this->fetchAll(
                "
                SELECT
                    u.id,
                    u.employee_code,
                    u.display_name,
                    u.work_email,
                    u.mobile,
                    u.department_id,
                    u.designation_id,
                    u.status,
                    d.department_name,
                    des.designation_name,
                    us.profile_photo_path
                FROM {$usersTable} u
                LEFT JOIN {$departmentsTable} d ON d.id = u.department_id
                LEFT JOIN {$designationsTable} des ON des.id = u.designation_id
                LEFT JOIN (
                    SELECT brand_id, user_id, MAX(id) AS latest_id
                    FROM hrms_user_settings
                    GROUP BY brand_id, user_id
                ) usx ON usx.brand_id = u.brand_id AND usx.user_id = u.id
                LEFT JOIN hrms_user_settings us ON us.id = usx.latest_id
                WHERE {$whereSql}
                ORDER BY u.status = 'active' DESC, u.display_name ASC
                LIMIT {$limit}
                ",
                $binds
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee search for details failed: ' . $e->getMessage());
            return array();
        }

        foreach ($rows as &$row) {
            $row['profile_photo_path'] = $this->normalizeEmployeePublicPath((string) ($row['profile_photo_path'] ?? ''));
        }
        unset($row);

        return $rows;
    }


    public function getEmployeeProfileFormSnapshot($brandId, array $employee): array
    {
        $data = array(
            'address' => '',
            'current_address' => '',
            'permanent_address' => '',
            'city' => '',
            'state' => '',
            'postal_code' => '',
            'emergency_contact_name' => '',
            'emergency_contact_relationship' => '',
            'emergency_contact_phone' => '',
            'bank_account' => '',
            'id_proof' => '',
            'status' => '',
            'submitted_at' => '',
            'source' => '',
        );

        $employeeId = (int) ($employee['id'] ?? 0);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0) {
            return $data;
        }

        $identityWhere = array('reference_id = ?');
        $binds = array($brandId, $employeeId);

        $emails = array(
            trim((string) ($employee['work_email'] ?? '')),
            trim((string) ($employee['personal_email'] ?? '')),
            trim((string) ($employee['external_email'] ?? '')),
        );
        $emails = array_values(array_unique(array_filter($emails)));

        foreach ($emails as $email) {
            $identityWhere[] = 'submitted_email = ?';
            $binds[] = $email;
        }

        $mobile = trim((string) ($employee['mobile'] ?? ''));
        if ($mobile !== '') {
            $identityWhere[] = 'submitted_mobile = ?';
            $binds[] = $mobile;
        }

        try {
            $row = $this->fetchOne(
                "
                SELECT form_type, submitted_name, submitted_email, submitted_mobile, submission_json, status, created_at
                FROM hrms_public_form_submissions
                WHERE brand_id = ?
                  AND form_type IN ('employee_profile_sync', 'onboarding_details')
                  AND (" . implode(' OR ', $identityWhere) . ")
                ORDER BY id DESC
                LIMIT 1
                ",
                $binds
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee profile form snapshot failed: ' . $e->getMessage());
            return $data;
        }

        if (empty($row)) {
            return $data;
        }

        $submission = json_decode((string) ($row['submission_json'] ?? ''), true);
        if (!is_array($submission)) {
            $submission = array();
        }

        $data['address'] = $this->submissionValue($submission, array('address', 'current_address', 'currentAddress'));
        $data['current_address'] = $this->submissionValue($submission, array('current_address', 'currentAddress', 'address'));
        $data['permanent_address'] = $this->submissionValue($submission, array('permanent_address', 'permanentAddress'));
        $data['city'] = $this->submissionValue($submission, array('city', 'current_city'));
        $data['state'] = $this->submissionValue($submission, array('state', 'current_state'));
        $data['postal_code'] = $this->submissionValue($submission, array('postal_code', 'pincode', 'pin_code', 'zip'));
        $data['emergency_contact_name'] = $this->submissionValue($submission, array('emergency_contact_name', 'emergencyContactName', 'emergency_name'));
        $data['emergency_contact_relationship'] = $this->submissionValue($submission, array('emergency_contact_relationship', 'emergencyContactRelationship', 'emergency_relationship'));
        $data['emergency_contact_phone'] = $this->submissionValue($submission, array('emergency_contact_phone', 'emergencyContactPhone', 'emergency_phone'));
        $data['bank_account'] = $this->submissionValue($submission, array('bank_account', 'bankAccount', 'account_number'));
        $data['id_proof'] = $this->submissionValue($submission, array('id_proof', 'idProof', 'aadhaar', 'pan'));
        $data['status'] = (string) ($row['status'] ?? '');
        $data['submitted_at'] = (string) ($row['created_at'] ?? '');
        $data['source'] = (string) ($row['form_type'] ?? '');

        return $data;
    }

    private function submissionValue(array $submission, array $keys): string
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $submission)) {
                $value = $submission[$key];
                if (is_array($value)) {
                    $value = implode(', ', array_filter(array_map('strval', $value)));
                }
                $value = trim((string) $value);
                if ($value !== '') {
                    return $value;
                }
            }
        }

        return '';
    }

    public function getEmployeeAttendanceSnapshot($brandId, int $employeeId): array
    {
        $month = date('Y-m-01');
        $snapshot = array(
            'attendance_month' => $month,
            'present_days' => '0',
            'late_days' => '0',
            'absent_days' => '0',
            'leave_days' => '0',
            'payable_days' => '0',
            'attendance_percentage' => '0',
            'latest_date' => '',
            'latest_status' => '',
            'latest_check_in' => '',
            'latest_check_out' => '',
            'latest_source' => '',
        );

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0) {
            return $snapshot;
        }

        try {
            $monthly = $this->fetchOne(
                "
                SELECT attendance_month, present_days, late_days, absent_days, leave_days, payable_days, attendance_percentage
                FROM hrms_monthly_attendance_summaries
                WHERE brand_id = ? AND user_id = ?
                ORDER BY attendance_month DESC
                LIMIT 1
                ",
                array($brandId, $employeeId)
            );

            if (!empty($monthly)) {
                foreach ($monthly as $key => $value) {
                    $snapshot[$key] = (string) $value;
                }
            } else {
                $daily = $this->fetchOne(
                    "
                    SELECT
                        SUM(CASE WHEN status IN ('present','late','half_day','work_from_home') THEN 1 ELSE 0 END) AS present_days,
                        SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) AS late_days,
                        SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) AS absent_days,
                        SUM(CASE WHEN status = 'on_leave' THEN 1 ELSE 0 END) AS leave_days,
                        COUNT(*) AS total_days
                    FROM hrms_daily_attendance
                    WHERE brand_id = ? AND user_id = ? AND attendance_date >= ?
                    ",
                    array($brandId, $employeeId, $month)
                );

                $totalDays = (int) ($daily['total_days'] ?? 0);
                $presentDays = (int) ($daily['present_days'] ?? 0);
                $snapshot['present_days'] = (string) $presentDays;
                $snapshot['late_days'] = (string) ((int) ($daily['late_days'] ?? 0));
                $snapshot['absent_days'] = (string) ((int) ($daily['absent_days'] ?? 0));
                $snapshot['leave_days'] = (string) ((int) ($daily['leave_days'] ?? 0));
                $snapshot['payable_days'] = (string) $presentDays;
                $snapshot['attendance_percentage'] = $totalDays > 0 ? (string) round(($presentDays / $totalDays) * 100, 2) : '0';
            }

            $latest = $this->fetchOne(
                "
                SELECT attendance_date, status, check_in_at, check_out_at, source
                FROM hrms_daily_attendance
                WHERE brand_id = ? AND user_id = ?
                ORDER BY attendance_date DESC, id DESC
                LIMIT 1
                ",
                array($brandId, $employeeId)
            );

            if (!empty($latest)) {
                $snapshot['latest_date'] = (string) ($latest['attendance_date'] ?? '');
                $snapshot['latest_status'] = (string) ($latest['status'] ?? '');
                $snapshot['latest_check_in'] = $this->formatDateTimeValue($latest['check_in_at'] ?? null);
                $snapshot['latest_check_out'] = $this->formatDateTimeValue($latest['check_out_at'] ?? null);
                $snapshot['latest_source'] = (string) ($latest['source'] ?? '');
            }
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee attendance snapshot failed: ' . $e->getMessage());
        }

        return $snapshot;
    }

    public function getEmployeeRequestsSnapshot($brandId, int $employeeId): array
    {
        $data = array(
            'total' => 0,
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0,
            'cancelled' => 0,
            'latest_title' => 'Not set',
            'latest_status' => '',
        );

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0) {
            return $data;
        }

        try {
            $counts = $this->fetchAll(
                "
                SELECT status, COUNT(*) AS total
                FROM hrms_requests
                WHERE brand_id = ? AND user_id = ?
                GROUP BY status
                ",
                array($brandId, $employeeId)
            );

            foreach ($counts as $row) {
                $status = (string) ($row['status'] ?? '');
                $count = (int) ($row['total'] ?? 0);
                if ($status !== '' && array_key_exists($status, $data)) {
                    $data[$status] = $count;
                }
                $data['total'] += $count;
            }

            $latest = $this->fetchOne(
                "
                SELECT title, status
                FROM hrms_requests
                WHERE brand_id = ? AND user_id = ?
                ORDER BY id DESC
                LIMIT 1
                ",
                array($brandId, $employeeId)
            );

            if (!empty($latest)) {
                $data['latest_title'] = (string) ($latest['title'] ?? 'Not set');
                $data['latest_status'] = (string) ($latest['status'] ?? '');
            }
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee request snapshot failed: ' . $e->getMessage());
        }

        return $data;
    }

    public function getEmployeeAppraisalSnapshot($brandId, int $employeeId): array
    {
        $data = array(
            'performance_score' => '0',
            'rank_no' => '—',
            'period_start' => '',
            'period_end' => '',
            'badge_label' => '',
        );

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0) {
            return $data;
        }

        try {
            $row = $this->fetchOne(
                "
                SELECT performance_score, rank_no, period_start, period_end, badge_label
                FROM hrms_appraisal_leaderboard_snapshots
                WHERE brand_id = ? AND user_id = ?
                ORDER BY period_end DESC, id DESC
                LIMIT 1
                ",
                array($brandId, $employeeId)
            );

            if (!empty($row)) {
                $data['performance_score'] = (string) ($row['performance_score'] ?? '0');
                $data['rank_no'] = (string) ($row['rank_no'] ?? '—');
                $data['period_start'] = (string) ($row['period_start'] ?? '');
                $data['period_end'] = (string) ($row['period_end'] ?? '');
                $data['badge_label'] = (string) ($row['badge_label'] ?? '');
            }
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee appraisal snapshot failed: ' . $e->getMessage());
        }

        return $data;
    }

    public function getEmployeePayrollSnapshot($brandId, int $employeeId): array
    {
        $data = array(
            'monthly_ctc' => null,
            'monthly_gross' => null,
            'basic_amount' => null,
            'structure_status' => '',
            'payslip_number' => 'Not set',
            'payslip_month' => '',
            'payslip_status' => '',
        );

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0) {
            return $data;
        }

        try {
            $salary = $this->fetchOne(
                "
                SELECT monthly_ctc, monthly_gross, basic_amount, status
                FROM hrms_employee_salary_structures
                WHERE brand_id = ? AND user_id = ?
                ORDER BY id DESC
                LIMIT 1
                ",
                array($brandId, $employeeId)
            );

            if (!empty($salary)) {
                $data['monthly_ctc'] = $salary['monthly_ctc'] ?? null;
                $data['monthly_gross'] = $salary['monthly_gross'] ?? null;
                $data['basic_amount'] = $salary['basic_amount'] ?? null;
                $data['structure_status'] = (string) ($salary['status'] ?? '');
            }

            $payslip = $this->fetchOne(
                "
                SELECT payslip_number, payslip_month, status
                FROM hrms_payslips
                WHERE brand_id = ? AND user_id = ? AND status = 'released'
                ORDER BY payslip_month DESC, id DESC
                LIMIT 1
                ",
                array($brandId, $employeeId)
            );

            if (!empty($payslip)) {
                $data['payslip_number'] = (string) ($payslip['payslip_number'] ?? 'Not set');
                $data['payslip_month'] = (string) ($payslip['payslip_month'] ?? '');
                $data['payslip_status'] = (string) ($payslip['status'] ?? '');
            }
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee payroll snapshot failed: ' . $e->getMessage());
        }

        return $data;
    }

    private function getEmployeeRoleNames($brandId, int $employeeId): string
    {
        try {
            $userRolesTable = $this->tableName('user_roles');
            $rolesTable = $this->tableName('roles');
            $row = $this->fetchOne(
                "
                SELECT GROUP_CONCAT(DISTINCT r.role_name ORDER BY r.role_name SEPARATOR ', ') AS role_names
                FROM {$userRolesTable} ur
                INNER JOIN {$rolesTable} r ON r.id = ur.role_id
                WHERE ur.brand_id = ? AND ur.user_id = ? AND ur.status = 'active' AND r.status = 'active'
                ",
                array($brandId, $employeeId)
            );

            return $this->valueOrFallback($row['role_names'] ?? null, 'Employee');
        } catch (\Throwable $e) {
            return 'Employee';
        }
    }

    private function formatEmployeeDetailsRecord(array $row): array
    {
        $name = trim((string) ($row['display_name'] ?? ''));
        if ($name === '') {
            $name = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
        }
        if ($name === '') {
            $name = 'Unnamed Employee';
        }

        return array(
            'id' => (int) ($row['id'] ?? 0),
            'brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? ''),
            'branch_id' => \App\Services\ERP\FactorBranchId::normalize($row['branch_id'] ?? ''),
            'department_id' => !empty($row['department_id']) ? (int) $row['department_id'] : 0,
            'designation_id' => !empty($row['designation_id']) ? (int) $row['designation_id'] : 0,
            'external_user_id' => !empty($row['factor_user_id']) ? (int) $row['factor_user_id'] : 0,
            'erp_user_id' => !empty($row['erp_user_id']) ? (int) $row['erp_user_id'] : (!empty($row['factor_user_id']) ? (int) $row['factor_user_id'] : 0),
            'factor_user_id' => !empty($row['factor_user_id']) ? (int) $row['factor_user_id'] : 0,
            'factor_verified_at' => (string) ($row['factor_verified_at'] ?? ''),
            'erp_display_name' => (string) ($row['erp_display_name'] ?? ''),
            'erp_email' => (string) ($row['erp_email'] ?? ''),
            'external_email' => (string) ($row['external_email'] ?? ''),
            'employee_code' => (string) ($row['employee_code'] ?? ''),
            'biometric_code' => (string) ($row['biometric_code'] ?? ''),
            'first_name' => (string) ($row['first_name'] ?? ''),
            'last_name' => (string) ($row['last_name'] ?? ''),
            'display_name' => $name,
            'work_email' => (string) ($row['work_email'] ?? ''),
            'personal_email' => (string) ($row['personal_email'] ?? ''),
            'mobile' => (string) ($row['mobile'] ?? ''),
            'user_type' => (string) ($row['user_type'] ?? 'employee'),
            'can_login' => (int) ($row['can_login'] ?? 0),
            'joining_date' => (string) ($row['joining_date'] ?? ''),
            'employment_type' => (string) ($row['employment_type'] ?? ''),
            'employment_stage' => (string) ($row['employment_stage'] ?? ''),
            'probation_start_date' => (string) ($row['probation_start_date'] ?? ''),
            'probation_end_date' => (string) ($row['probation_end_date'] ?? ''),
            'confirmation_date' => (string) ($row['confirmation_date'] ?? ''),
            'contract_start_date' => (string) ($row['contract_start_date'] ?? ''),
            'contract_end_date' => (string) ($row['contract_end_date'] ?? ''),
            'exit_date' => (string) ($row['exit_date'] ?? ''),
            'main_user_sync_status' => (string) ($row['main_user_sync_status'] ?? 'pending'),
            'main_user_sync_error' => (string) ($row['main_user_sync_error'] ?? ''),
            'main_user_synced_at' => (string) ($row['main_user_synced_at'] ?? ''),
            'status' => (string) ($row['status'] ?? 'active'),
            'last_login_at' => (string) ($row['last_login_at'] ?? ''),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
            'branch_name' => $this->valueOrFallback($row['branch_name'] ?? null, 'Not Assigned'),
            'branch_code' => (string) ($row['branch_code'] ?? ''),
            'department_name' => $this->valueOrFallback($row['department_name'] ?? null, 'Not Assigned'),
            'department_code' => (string) ($row['department_code'] ?? ''),
            'designation_name' => $this->valueOrFallback($row['designation_name'] ?? null, 'Not Assigned'),
            'designation_code' => (string) ($row['designation_code'] ?? ''),
            'pay_grade' => (string) ($row['pay_grade'] ?? ''),
            'level_name' => (string) ($row['level_name'] ?? ''),
            'profile_photo_path' => $this->normalizeEmployeePublicPath((string) ($row['profile_photo_path'] ?? '')),
            'role_names' => (string) ($row['role_names'] ?? 'Employee'),
            'profile_completion' => $this->estimateProfileCompletion($row),
            'identity_status' => $this->employeeIdentityStatus($row),
        );
    }

    private function formatDateTimeValue($value): string
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '0000-00-00 00:00:00') {
            return 'Not set';
        }
        $ts = strtotime($value);
        return $ts ? date('M d, Y h:i A', $ts) : 'Not set';
    }

    private function normalizeEmployeePublicPath(string $path): string
    {
        try {
            return (new \App\Services\HRMS\HRMSStorageService())->existingPublicPath($path);
        } catch (\Throwable $e) {
            return '';
        }
    }

    // =========================================================================
    // Headcount Plan / Workforce Coverage
    // =========================================================================

    public function getHeadcountPlanPageData($brandId): array
    {
        $coverage = $this->getWorkforceCoverage($brandId);

        return array(
            'plans' => $this->getHeadcountPlans($brandId),
            'coverage' => $coverage,
            'lookups' => $this->getHeadcountLookups($brandId),
            'meta' => array(
                'brand_id' => $brandId,
                'source' => 'headcount_plan',
                'generated_at' => $this->now(),
            ),
        );
    }

    public function getHeadcountPlans($brandId, array $filters = array()): array
    {
        if (!$this->tableExists('hrms_headcount_plans')) {
            return array();
        }

        $status = $this->safeString($filters['status'] ?? '');
        $where = 'hp.brand_id = ?';
        $params = array($brandId);

        if ($status !== '') {
            $where .= ' AND hp.status = ?';
            $params[] = $status;
        }

        $rows = $this->fetchAll(
            "SELECT hp.*, b.branch_name, b.branch_code, d.department_name, d.department_code,
                    des.designation_name, des.designation_code, des.pay_grade, des.level_name,
                    cu.display_name AS created_by_name, uu.display_name AS updated_by_name
             FROM hrms_headcount_plans hp
             LEFT JOIN factor_db2.branches b ON b.id = hp.branch_id AND b.brand_id = hp.brand_id
             LEFT JOIN hrms_departments d ON d.id = hp.department_id AND d.brand_id = hp.brand_id
             LEFT JOIN hrms_designations des ON des.id = hp.designation_id AND des.brand_id = hp.brand_id
             LEFT JOIN hrms_users cu ON cu.id = hp.created_by_user_id AND cu.brand_id = hp.brand_id
             LEFT JOIN hrms_users uu ON uu.id = hp.updated_by_user_id AND uu.brand_id = hp.brand_id
             WHERE {$where}
             ORDER BY hp.status = 'active' DESC, b.branch_name ASC, d.department_name ASC, des.designation_name ASC, hp.employment_type ASC",
            $params
        );

        foreach ($rows as &$row) {
            $row = $this->formatHeadcountPlanRow($row);
        }
        unset($row);

        return $rows;
    }

    public function saveHeadcountPlan($brandId, int $actorUserId, array $payload): array
    {
        if (!$this->tableExists('hrms_headcount_plans')) {
            throw new \RuntimeException('Headcount plan table is missing. Run the headcount SQL installer first.');
        }

        $planId = (int) ($payload['id'] ?? $payload['plan_id'] ?? 0);
        $departmentId = (int) ($payload['department_id'] ?? 0);
        $designationId = (int) ($payload['designation_id'] ?? 0);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($payload['branch_id'] ?? '');
        $branchId = $branchId !== '' ? $branchId : null;
        $employmentType = $this->normalizeHeadcountEmploymentType((string) ($payload['employment_type'] ?? 'full_time'));
        // Canonical: planned_headcount. Legacy required_headcount mirrored for compatibility.
        $planned = max(0, (int) ($payload['planned_headcount'] ?? $payload['approved_headcount'] ?? $payload['required_headcount'] ?? 0));
        $minimum = max(0, (int) ($payload['minimum_headcount'] ?? 0));
        $required = max(0, (int) ($payload['required_headcount'] ?? $planned));
        if ($planned <= 0 && $required > 0) {
            $planned = $required;
        }
        $required = $planned;
        $status = $this->normalizeHeadcountStatus((string) ($payload['status'] ?? 'active'));
        $now = $this->now();

        if ($departmentId <= 0) {
            throw new \InvalidArgumentException('Department is required.');
        }
        if ($designationId <= 0) {
            throw new \InvalidArgumentException('Designation is required.');
        }

        $this->assertHeadcountScopeExists($brandId, $branchId, $departmentId, $designationId);

        $data = array(
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'department_id' => $departmentId,
            'designation_id' => $designationId,
            'employment_type' => $employmentType,
            'required_headcount' => $required,
            'minimum_headcount' => $minimum,
            'planned_headcount' => $planned,
            'effective_from' => $this->nullIfEmpty($payload['effective_from'] ?? date('Y-m-d')),
            'effective_to' => $this->nullIfEmpty($payload['effective_to'] ?? null),
            'reason' => $this->nullIfEmpty($payload['reason'] ?? null),
            'notes' => $this->nullIfEmpty($payload['notes'] ?? null),
            'status' => $status,
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $now,
        );

        if ($planId > 0) {
            $existing = $this->fetchOne('SELECT * FROM hrms_headcount_plans WHERE id = ? AND brand_id = ? LIMIT 1', array($planId, $brandId));
            if (empty($existing)) {
                throw new \InvalidArgumentException('Headcount plan was not found.');
            }
            $this->updateRows('hrms_headcount_plans', $data, array('id' => $planId, 'brand_id' => $brandId));
            $id = $planId;
        } else {
            $duplicate = $this->findHeadcountPlanDuplicate($brandId, $branchId, $departmentId, $designationId, $employmentType);
            if (!empty($duplicate)) {
                $id = (int) $duplicate['id'];
                $this->updateRows('hrms_headcount_plans', $data, array('id' => $id, 'brand_id' => $brandId));
            } else {
                $data['created_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
                $data['created_at'] = $now;
                $id = $this->insertRow('hrms_headcount_plans', $data);
            }
        }

        if ($id <= 0) {
            throw new \RuntimeException('Unable to save headcount plan.');
        }

        $row = $this->getHeadcountPlanById($brandId, $id);
        if (!empty($row)) {
            $this->addAuditLog(array(
                'brand_id' => $brandId,
                'user_id' => $actorUserId ?: null,
                'action_key' => 'headcount_plan.saved',
                'module_key' => 'headcount_plan',
                'record_table' => 'hrms_headcount_plans',
                'record_id' => $id,
                'new_data' => $row,
            ));
        }

        return $row;
    }

    public function updateHeadcountPlanStatus($brandId, int $planId, string $status, int $actorUserId = 0): array
    {
        if (!$this->tableExists('hrms_headcount_plans')) {
            throw new \RuntimeException('Headcount plan table is missing. Run the headcount SQL installer first.');
        }
        if ($planId <= 0) {
            throw new \InvalidArgumentException('Invalid headcount plan.');
        }

        $status = $this->normalizeHeadcountStatus($status);
        $ok = $this->updateRows('hrms_headcount_plans', array(
            'status' => $status,
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $this->now(),
        ), array('id' => $planId, 'brand_id' => $brandId));

        if (!$ok) {
            throw new \RuntimeException('Unable to update headcount plan status.');
        }

        return $this->getHeadcountPlanById($brandId, $planId);
    }

    public function getWorkforceCoverage($brandId): array
    {
        $service = new \App\Services\HRMS\Recruitment\WorkforcePlanningService();
        return $service->getWorkforceCoverage($brandId);
    }

    /** @deprecated Internal maps retained for compatibility; prefer WorkforcePlanningService. */
    private function __legacyWorkforceCoverageDelegated(): void
    {
    }

    private function getActiveEmployeeCoverageMapLegacyStub($brandId): array
    {
        return array();
    }

    public function getHeadcountLookups($brandId): array
    {
        return array(
            'branches' => $this->getBranchesRaw($brandId),
            'departments' => $this->getDepartmentsRaw($brandId),
            'designations' => $this->getDesignationsRaw($brandId),
            'employment_types' => array(
                array('value' => 'full_time', 'label' => 'Full Time'),
                array('value' => 'part_time', 'label' => 'Part Time'),
                array('value' => 'contract', 'label' => 'Contract'),
                array('value' => 'intern', 'label' => 'Intern'),
                array('value' => 'consultant', 'label' => 'Consultant'),
            ),
        );
    }

    private function getHeadcountPlanById($brandId, int $id): array
    {
        if ($id <= 0 || !$this->tableExists('hrms_headcount_plans')) {
            return array();
        }

        $rows = $this->fetchAll(
            "SELECT hp.*, b.branch_name, b.branch_code, d.department_name, d.department_code,
                    des.designation_name, des.designation_code, des.pay_grade, des.level_name,
                    cu.display_name AS created_by_name, uu.display_name AS updated_by_name
             FROM hrms_headcount_plans hp
             LEFT JOIN factor_db2.branches b ON b.id = hp.branch_id AND b.brand_id = hp.brand_id
             LEFT JOIN hrms_departments d ON d.id = hp.department_id AND d.brand_id = hp.brand_id
             LEFT JOIN hrms_designations des ON des.id = hp.designation_id AND des.brand_id = hp.brand_id
             LEFT JOIN hrms_users cu ON cu.id = hp.created_by_user_id AND cu.brand_id = hp.brand_id
             LEFT JOIN hrms_users uu ON uu.id = hp.updated_by_user_id AND uu.brand_id = hp.brand_id
             WHERE hp.brand_id = ? AND hp.id = ?
             LIMIT 1",
            array($brandId, $id)
        );

        return !empty($rows[0]) ? $this->formatHeadcountPlanRow($rows[0]) : array();
    }

    private function findHeadcountPlanDuplicate($brandId, $branchId, int $departmentId, int $designationId, string $employmentType): array
    {
        return $this->fetchOne(
            "SELECT id FROM hrms_headcount_plans
             WHERE brand_id = ?
               AND department_id = ?
               AND designation_id = ?
               AND employment_type = ?
               AND ((branch_id = ?) OR (branch_id IS NULL AND ? IS NULL))
             ORDER BY status = 'active' DESC, id DESC
             LIMIT 1",
            array($brandId, $departmentId, $designationId, $employmentType, $branchId, $branchId)
        );
    }

    private function assertHeadcountScopeExists($brandId, $branchId, int $departmentId, int $designationId): void
    {
        if ($branchId !== null) {
            $branch = $this->fetchOne('SELECT id FROM factor_db2.branches WHERE id = ? AND brand_id = ? LIMIT 1', array($branchId, $brandId));
            if (empty($branch)) {
                throw new \InvalidArgumentException('Selected branch was not found.');
            }
        }

        $department = $this->fetchOne('SELECT id FROM hrms_departments WHERE id = ? AND brand_id = ? LIMIT 1', array($departmentId, $brandId));
        if (empty($department)) {
            throw new \InvalidArgumentException('Selected department was not found.');
        }

        $designation = $this->fetchOne('SELECT id, department_id FROM hrms_designations WHERE id = ? AND brand_id = ? LIMIT 1', array($designationId, $brandId));
        if (empty($designation)) {
            throw new \InvalidArgumentException('Selected designation was not found.');
        }
    }

    private function formatHeadcountPlanRow(array $row): array
    {
        $row['id'] = (int) ($row['id'] ?? 0);
        $row['branch_id'] = \App\Services\HRMS\FactorOrganizationKey::id($row['branch_id'] ?? '');
        $row['department_id'] = (int) ($row['department_id'] ?? 0);
        $row['designation_id'] = (int) ($row['designation_id'] ?? 0);
        $row['required_headcount'] = (int) ($row['required_headcount'] ?? 0);
        $row['minimum_headcount'] = (int) ($row['minimum_headcount'] ?? 0);
        $row['planned_headcount'] = (int) ($row['planned_headcount'] ?? $row['required_headcount']);
        $row['employment_type'] = $this->normalizeHeadcountEmploymentType((string) ($row['employment_type'] ?? 'full_time'));
        $row['employment_type_label'] = $this->formatHeadcountEmploymentType($row['employment_type']);
        $row['branch_name'] = $this->valueOrFallback($row['branch_name'] ?? null, 'Company-wide');
        $row['department_name'] = $this->valueOrFallback($row['department_name'] ?? null, 'Not assigned');
        $row['designation_name'] = $this->valueOrFallback($row['designation_name'] ?? null, 'Not assigned');
        $row['status'] = $this->normalizeHeadcountStatus((string) ($row['status'] ?? 'active'));
        return $row;
    }

    private function buildCoverageRow(array $plan, int $active, int $jobs, int $joining, int $requests, bool $hasPlan): array
    {
        $required = (int) ($plan['required_headcount'] ?? 0);
        $covered = $active + $jobs + $joining;
        $gap = max(0, $required - $covered);
        $overstaffed = max(0, $active - $required);

        return array(
            'plan_id' => (int) ($plan['id'] ?? 0),
            'has_plan' => $hasPlan ? 1 : 0,
            'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($plan['branch_id'] ?? ''),
            'department_id' => (int) ($plan['department_id'] ?? 0),
            'designation_id' => (int) ($plan['designation_id'] ?? 0),
            'branch_name' => (string) ($plan['branch_name'] ?? 'Company-wide'),
            'department_name' => (string) ($plan['department_name'] ?? 'Not assigned'),
            'designation_name' => (string) ($plan['designation_name'] ?? 'Not assigned'),
            'employment_type' => $this->normalizeHeadcountEmploymentType((string) ($plan['employment_type'] ?? 'full_time')),
            'employment_type_label' => $this->formatHeadcountEmploymentType((string) ($plan['employment_type'] ?? 'full_time')),
            'required_headcount' => $required,
            'minimum_headcount' => (int) ($plan['minimum_headcount'] ?? 0),
            'planned_headcount' => (int) ($plan['planned_headcount'] ?? $required),
            'active_employees' => $active,
            'open_jobs' => $jobs,
            'joining_soon' => $joining,
            'pending_requests' => $requests,
            'covered_headcount' => $covered,
            'gap_after_pipeline' => $gap,
            'overstaffed' => $overstaffed,
            'status' => $gap > 0 ? 'gap' : ($overstaffed > 0 && $required > 0 ? 'overstaffed' : ($hasPlan ? 'covered' : 'unplanned')),
        );
    }

    private function makeSyntheticHeadcountPlan($brandId, $branchId, int $departmentId, int $designationId, string $employmentType): array
    {
        $branch = \App\Services\HRMS\FactorOrganizationKey::id($branchId) !== '' ? $this->fetchOne('SELECT branch_name FROM factor_db2.branches WHERE id = ? AND brand_id = ? LIMIT 1', array($branchId, $brandId)) : array();
        $department = $departmentId > 0 ? $this->fetchOne('SELECT department_name FROM hrms_departments WHERE id = ? AND brand_id = ? LIMIT 1', array($departmentId, $brandId)) : array();
        $designation = $designationId > 0 ? $this->fetchOne('SELECT designation_name FROM hrms_designations WHERE id = ? AND brand_id = ? LIMIT 1', array($designationId, $brandId)) : array();

        return array(
            'id' => 0,
            'branch_id' => $branchId,
            'department_id' => $departmentId,
            'designation_id' => $designationId,
            'branch_name' => $this->valueOrFallback($branch['branch_name'] ?? null, 'Company-wide'),
            'department_name' => $this->valueOrFallback($department['department_name'] ?? null, 'Not assigned'),
            'designation_name' => $this->valueOrFallback($designation['designation_name'] ?? null, 'Not assigned'),
            'employment_type' => $this->normalizeHeadcountEmploymentType($employmentType),
            'required_headcount' => 0,
            'minimum_headcount' => 0,
            'planned_headcount' => 0,
            'status' => 'unplanned',
        );
    }

    private function getActiveEmployeeCoverageMap($brandId): array
    {
        $rows = $this->fetchAll(
            "SELECT COALESCE(branch_id, 0) AS branch_id, COALESCE(department_id, 0) AS department_id,
                    COALESCE(designation_id, 0) AS designation_id, COALESCE(employment_type, 'full_time') AS employment_type,
                    COUNT(*) AS total
             FROM hrms_users
             WHERE brand_id = ? AND user_type = 'employee' AND status = 'active'
             GROUP BY COALESCE(branch_id, 0), COALESCE(department_id, 0), COALESCE(designation_id, 0), COALESCE(employment_type, 'full_time')",
            array($brandId)
        );
        return $this->coverageRowsToMap($rows);
    }

    private function getOpenJobCoverageMap($brandId): array
    {
        $rows = $this->fetchAll(
            "SELECT COALESCE(branch_id, 0) AS branch_id, COALESCE(department_id, 0) AS department_id,
                    COALESCE(designation_id, 0) AS designation_id, COALESCE(employment_type, 'full_time') AS employment_type,
                    SUM(GREATEST(CAST(openings AS SIGNED) - CAST(hired_count AS SIGNED), 0)) AS total
             FROM hrms_recruitment_jobs
             WHERE brand_id = ? AND status IN ('open','paused')
             GROUP BY COALESCE(branch_id, 0), COALESCE(department_id, 0), COALESCE(designation_id, 0), COALESCE(employment_type, 'full_time')",
            array($brandId)
        );
        return $this->coverageRowsToMap($rows);
    }

    private function getJoiningSoonCoverageMap($brandId): array
    {
        $rows = $this->fetchAll(
            "SELECT COALESCE(o.offered_branch_id, j.branch_id, 0) AS branch_id,
                    COALESCE(o.offered_department_id, j.department_id, 0) AS department_id,
                    COALESCE(o.offered_designation_id, j.designation_id, 0) AS designation_id,
                    COALESCE(o.employment_type, j.employment_type, 'full_time') AS employment_type,
                    COUNT(DISTINCT o.id) AS total
             FROM hrms_recruitment_offers o
             LEFT JOIN hrms_recruitment_jobs j ON j.id = o.job_id AND j.brand_id = o.brand_id
             LEFT JOIN hrms_onboarding_records ob ON ob.offer_id = o.id AND ob.brand_id = o.brand_id
             WHERE o.brand_id = ?
               AND o.offer_status = 'accepted'
               AND (ob.id IS NULL OR ob.onboarding_status NOT IN ('completed','cancelled'))
             GROUP BY COALESCE(o.offered_branch_id, j.branch_id, 0),
                      COALESCE(o.offered_department_id, j.department_id, 0),
                      COALESCE(o.offered_designation_id, j.designation_id, 0),
                      COALESCE(o.employment_type, j.employment_type, 'full_time')",
            array($brandId)
        );
        return $this->coverageRowsToMap($rows);
    }

    private function getHiringRequestCoverageMap($brandId): array
    {
        $rows = $this->fetchAll(
            "SELECT COALESCE(branch_id, 0) AS branch_id, COALESCE(department_id, 0) AS department_id,
                    COALESCE(designation_id, 0) AS designation_id, COALESCE(employment_type, 'full_time') AS employment_type,
                    SUM(vacancies) AS total
             FROM hrms_hiring_requests
             WHERE brand_id = ? AND status IN ('submitted','under_review','approved')
             GROUP BY COALESCE(branch_id, 0), COALESCE(department_id, 0), COALESCE(designation_id, 0), COALESCE(employment_type, 'full_time')",
            array($brandId)
        );
        return $this->coverageRowsToMap($rows);
    }

    private function coverageRowsToMap(array $rows): array
    {
        $map = array();
        foreach ($rows as $row) {
            $key = $this->coverageKey($row['branch_id'] ?? 0, $row['department_id'] ?? 0, $row['designation_id'] ?? 0, $row['employment_type'] ?? 'full_time');
            $map[$key] = (int) ($row['total'] ?? 0);
        }
        return $map;
    }

    private function coverageKey($branchId, $departmentId, $designationId, $employmentType): string
    {
        return \App\Services\HRMS\FactorOrganizationKey::id($branchId) . '|' . (int) $departmentId . '|' . (int) $designationId . '|' . $this->normalizeHeadcountEmploymentType((string) $employmentType);
    }

    private function normalizeHeadcountEmploymentType(string $value): string
    {
        $value = strtolower(trim(str_replace(array(' ', '-'), '_', $value)));
        $allowed = array('full_time', 'part_time', 'contract', 'intern', 'consultant');
        return in_array($value, $allowed, true) ? $value : 'full_time';
    }

    private function formatHeadcountEmploymentType(string $value): string
    {
        return ucwords(str_replace('_', ' ', $this->normalizeHeadcountEmploymentType($value)));
    }

    private function normalizeHeadcountStatus(string $value): string
    {
        $value = strtolower(trim($value));
        $allowed = array('draft', 'active', 'inactive', 'archived');
        return in_array($value, $allowed, true) ? $value : 'active';
    }

    // =========================================================================
    // Department CRUD
    // =========================================================================

    public function createDepartment($brandId, array $data, int $createdByUserId = 0): int
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || empty(trim((string) ($data['department_name'] ?? '')))) {
            return 0;
        }

        $table = $this->tableName('departments');

        $payload = [
            'brand_id'        => $brandId,
            'branch_id'       => \App\Services\ERP\FactorBranchId::normalize($data['branch_id'] ?? '') ?: null,
            'manager_user_id' => !empty($data['manager_user_id']) ? (int) $data['manager_user_id'] : null,
            'department_name' => $this->safeString($data['department_name'] ?? ''),
            'department_code' => $this->nullIfEmpty($data['department_code'] ?? null) ?: $this->makeHrmsCommonCode($data['department_name'] ?? '', 'DEPT'),
            'description'     => $this->nullIfEmpty($data['description'] ?? null),
            'status'          => in_array($data['status'] ?? '', ['active', 'inactive'], true) ? $data['status'] : 'active',
            'created_at'      => $this->now(),
        ];

        $departmentId = $this->insertRow($table, $payload);

        if ($departmentId > 0) {
            $this->mirrorDepartmentToErpCommon($brandId, array_merge($payload, array('id' => $departmentId)), $createdByUserId);
            $this->addAuditLog([
                'brand_id'     => $brandId,
                'user_id'      => $createdByUserId ?: null,
                'action_key'   => 'department.created',
                'module_key'   => 'departments',
                'record_table' => $table,
                'record_id'    => $departmentId,
                'new_data'     => $payload,
            ]);
        }

        return $departmentId;
    }

    public function updateDepartment($brandId, int $departmentId, array $data, int $updatedByUserId = 0): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $departmentId <= 0) {
            return false;
        }

        $table    = $this->tableName('departments');
        $existing = $this->fetchOne(
            "SELECT * FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1",
            [$departmentId, $brandId]
        );

        if (!$existing) {
            return false;
        }

        $payload = [
            'branch_id'       => array_key_exists('branch_id', $data) ? (\App\Services\ERP\FactorBranchId::normalize($data['branch_id'] ?? '') ?: null) : $existing['branch_id'],
            'manager_user_id' => array_key_exists('manager_user_id', $data) ? (!empty($data['manager_user_id']) ? (int) $data['manager_user_id'] : null) : $existing['manager_user_id'],
            'department_name' => array_key_exists('department_name', $data) ? $this->safeString($data['department_name']) : $existing['department_name'],
            'department_code' => array_key_exists('department_code', $data) ? ($this->nullIfEmpty($data['department_code']) ?: $this->makeHrmsCommonCode($data['department_name'] ?? $existing['department_name'], 'DEPT')) : $existing['department_code'],
            'description'     => array_key_exists('description', $data) ? $this->nullIfEmpty($data['description']) : $existing['description'],
            'status'          => array_key_exists('status', $data) && in_array($data['status'], ['active', 'inactive'], true) ? $data['status'] : $existing['status'],
            'updated_at'      => $this->now(),
        ];

        if ($payload['department_name'] === '') {
            return false;
        }

        $updated = $this->updateRows($table, $payload, ['id' => $departmentId, 'brand_id' => $brandId]);

        if ($updated) {
            $this->mirrorDepartmentToErpCommon($brandId, array_merge($existing, $payload, array('id' => $departmentId)), $updatedByUserId);
            $this->addAuditLog([
                'brand_id'     => $brandId,
                'user_id'      => $updatedByUserId ?: null,
                'action_key'   => 'department.updated',
                'module_key'   => 'departments',
                'record_table' => $table,
                'record_id'    => $departmentId,
                'old_data'     => $existing,
                'new_data'     => $payload,
            ]);
        }

        return $updated;
    }

    public function deleteDepartment($brandId, int $departmentId, int $updatedByUserId = 0): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $departmentId <= 0) {
            return false;
        }

        $table = $this->tableName('departments');
        $existing = $this->fetchOne("SELECT * FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", [$departmentId, $brandId]);
        $updated = $this->updateDepartment($brandId, $departmentId, ['status' => 'inactive'], $updatedByUserId);

        if ($updated && !empty($existing['department_code'])) {
            $erp = $this->getErpCommonModel();
            if ($erp) {
                try {
                    $erp->setDepartmentCommonStatusByCode($brandId, (string) $existing['department_code'], 'inactive', $updatedByUserId);
                } catch (\Throwable $e) {
                    log_message('error', 'ERP department deactivate mirror failed: ' . $e->getMessage());
                }
            }
        }

        return $updated;
    }

    // =========================================================================
    // Designation CRUD
    // =========================================================================

    public function createDesignation($brandId, array $data, int $createdByUserId = 0): int
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || empty(trim((string) ($data['designation_name'] ?? '')))) {
            return 0;
        }

        $table = $this->tableName('designations');

        $payload = [
            'brand_id'                  => $brandId,
            'department_id'             => !empty($data['department_id']) ? (int) $data['department_id'] : null,
            'reports_to_designation_id' => !empty($data['reports_to_designation_id']) ? (int) $data['reports_to_designation_id'] : null,
            'designation_name'          => $this->safeString($data['designation_name'] ?? ''),
            'designation_code'          => $this->nullIfEmpty($data['designation_code'] ?? null) ?: $this->makeHrmsCommonCode($data['designation_name'] ?? '', 'DESG'),
            'pay_grade'                 => $this->nullIfEmpty($data['pay_grade'] ?? null),
            'description'               => $this->nullIfEmpty($data['description'] ?? null),
            'status'                    => in_array($data['status'] ?? '', ['active', 'inactive'], true) ? $data['status'] : 'active',
            'created_at'                => $this->now(),
        ];

        $designationId = $this->insertRow($table, $payload);

        if ($designationId > 0) {
            $this->mirrorDesignationToErpCommon($brandId, array_merge($payload, array('id' => $designationId)), $createdByUserId);
            $this->addAuditLog([
                'brand_id'     => $brandId,
                'user_id'      => $createdByUserId ?: null,
                'action_key'   => 'designation.created',
                'module_key'   => 'designations',
                'record_table' => $table,
                'record_id'    => $designationId,
                'new_data'     => $payload,
            ]);
        }

        return $designationId;
    }

    public function updateDesignation($brandId, int $designationId, array $data, int $updatedByUserId = 0): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $designationId <= 0) {
            return false;
        }

        $table    = $this->tableName('designations');
        $existing = $this->fetchOne(
            "SELECT * FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1",
            [$designationId, $brandId]
        );

        if (!$existing) {
            return false;
        }

        $payload = [
            'department_id'             => array_key_exists('department_id', $data) ? (!empty($data['department_id']) ? (int) $data['department_id'] : null) : $existing['department_id'],
            'reports_to_designation_id' => array_key_exists('reports_to_designation_id', $data) ? (!empty($data['reports_to_designation_id']) ? (int) $data['reports_to_designation_id'] : null) : $existing['reports_to_designation_id'],
            'designation_name'          => array_key_exists('designation_name', $data) ? $this->safeString($data['designation_name']) : $existing['designation_name'],
            'designation_code'          => array_key_exists('designation_code', $data) ? ($this->nullIfEmpty($data['designation_code']) ?: $this->makeHrmsCommonCode($data['designation_name'] ?? $existing['designation_name'], 'DESG')) : $existing['designation_code'],
            'pay_grade'                 => array_key_exists('pay_grade', $data) ? $this->nullIfEmpty($data['pay_grade']) : $existing['pay_grade'],
            'description'               => array_key_exists('description', $data) ? $this->nullIfEmpty($data['description']) : $existing['description'],
            'status'                    => array_key_exists('status', $data) && in_array($data['status'], ['active', 'inactive'], true) ? $data['status'] : $existing['status'],
            'updated_at'                => $this->now(),
        ];

        if ($payload['designation_name'] === '') {
            return false;
        }

        $updated = $this->updateRows($table, $payload, ['id' => $designationId, 'brand_id' => $brandId]);

        if ($updated) {
            $this->mirrorDesignationToErpCommon($brandId, array_merge($existing, $payload, array('id' => $designationId)), $updatedByUserId);
            $this->addAuditLog([
                'brand_id'     => $brandId,
                'user_id'      => $updatedByUserId ?: null,
                'action_key'   => 'designation.updated',
                'module_key'   => 'designations',
                'record_table' => $table,
                'record_id'    => $designationId,
                'old_data'     => $existing,
                'new_data'     => $payload,
            ]);
        }

        return $updated;
    }

    public function deleteDesignation($brandId, int $designationId, int $updatedByUserId = 0): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $designationId <= 0) {
            return false;
        }

        $table = $this->tableName('designations');
        $existing = $this->fetchOne("SELECT * FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", [$designationId, $brandId]);
        $updated = $this->updateDesignation($brandId, $designationId, ['status' => 'inactive'], $updatedByUserId);

        if ($updated && !empty($existing['designation_code'])) {
            $erp = $this->getErpCommonModel();
            if ($erp) {
                try {
                    $erp->setDesignationCommonStatusByCode($brandId, (string) $existing['designation_code'], 'inactive', $updatedByUserId);
                } catch (\Throwable $e) {
                    log_message('error', 'ERP designation deactivate mirror failed: ' . $e->getMessage());
                }
            }
        }

        return $updated;
    }

    private function mirrorDepartmentToErpCommon($brandId, array $department, int $userId = 0): void
    {
        $erp = $this->getErpCommonModel();
        if (!$erp) {
            return;
        }

        try {
            $branchId = \App\Services\HRMS\FactorOrganizationKey::id($department['branch_id'] ?? '');
            $branch = \App\Services\HRMS\FactorOrganizationKey::id($branchId) !== '' ? $this->getHrmsBranchById($brandId, $branchId) : array();
            $erpBranchId = '';

            if (!empty($branch['branch_code'])) {
                $erpBranch = $erp->getBranchByCode($brandId, (string) $branch['branch_code']);
                $erpBranchId = \App\Services\ERP\FactorBranchId::normalize($erpBranch['id'] ?? '');
            }

            $managerUserId = (int) ($department['manager_user_id'] ?? 0);
            $erpManagerUserId = $managerUserId > 0 ? $this->mapHrmsUserIdToErpUserId($managerUserId) : 0;

            $erp->saveDepartmentCommon($brandId, array(
                'department_name' => $department['department_name'] ?? '',
                'department_code' => $department['department_code'] ?? '',
                'erp_branch_id' => $erpBranchId !== '' ? $erpBranchId : null,
                'erp_manager_user_id' => $erpManagerUserId > 0 ? $erpManagerUserId : null,
                'description' => $department['description'] ?? null,
                'status' => $department['status'] ?? 'active',
            ), $userId);
        } catch (\Throwable $e) {
            log_message('error', 'ERP department mirror failed: ' . $e->getMessage());
        }
    }

    private function mirrorDesignationToErpCommon($brandId, array $designation, int $userId = 0): void
    {
        $erp = $this->getErpCommonModel();
        if (!$erp) {
            return;
        }

        try {
            $departmentId = (int) ($designation['department_id'] ?? 0);
            $department = $departmentId > 0 ? $this->getHrmsDepartmentById($brandId, $departmentId) : array();
            $erpDepartmentId = 0;

            if (!empty($department['department_code'])) {
                $erpDepartment = $erp->getDepartmentByCode($brandId, (string) $department['department_code']);
                $erpDepartmentId = (int) ($erpDepartment['id'] ?? 0);
            }

            $erp->saveDesignationCommon($brandId, array(
                'designation_name' => $designation['designation_name'] ?? '',
                'designation_code' => $designation['designation_code'] ?? '',
                'erp_department_id' => $erpDepartmentId > 0 ? $erpDepartmentId : null,
                'level_name' => $designation['level_name'] ?? null,
                'description' => $designation['description'] ?? null,
                'status' => $designation['status'] ?? 'active',
            ), $userId);
        } catch (\Throwable $e) {
            log_message('error', 'ERP designation mirror failed: ' . $e->getMessage());
        }
    }

    private function getHrmsBranchById($brandId, $branchId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || \App\Services\HRMS\FactorOrganizationKey::id($branchId) === '') {
            return array();
        }
        $table = $this->tableName('branches');
        return $this->fetchOne("SELECT * FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", array($branchId, $brandId));
    }

    private function getHrmsDepartmentById($brandId, int $departmentId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $departmentId <= 0) {
            return array();
        }
        $table = $this->tableName('departments');
        return $this->fetchOne("SELECT * FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", array($departmentId, $brandId));
    }

    private function mapHrmsUserIdToErpUserId(int $hrmsUserId): int
    {
        if ($hrmsUserId <= 0) {
            return 0;
        }
        $table = $this->tableName('users');
        $row = $this->fetchOne("SELECT factor_user_id FROM {$table} WHERE id = ? LIMIT 1", array($hrmsUserId));
        return (int) ($row['factor_user_id'] ?? 0);
    }

    private function countErpCommonByCodeMap($brandId, string $type): int
    {
        $erp = $this->getErpCommonModel();
        if (!$erp || \App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return 0;
        }

        try {
            if ($type === 'branches') {
                return count($erp->getBranchesByCode($brandId));
            }
            if ($type === 'departments') {
                return count($erp->getDepartmentsByCode($brandId));
            }
            if ($type === 'designations') {
                return count($erp->getDesignationsByCode($brandId));
            }
        } catch (\Throwable $e) {
            log_message('error', 'ERP common count failed: ' . $e->getMessage());
        }

        return 0;
    }

    private function makeHrmsCommonCode($name, string $prefix): string
    {
        $code = strtoupper(preg_replace('/[^A-Z0-9]+/', '-', trim((string) $name)));
        $code = trim($code, '-');
        return $code !== '' ? substr($code, 0, 50) : $prefix . '-' . date('His');
    }
}
