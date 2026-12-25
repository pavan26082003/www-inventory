<?php

namespace App\Models\HRMS;

use App\Services\HRMS\Recruitment\WorkforcePlanningService;

/**
 * Employee Master V1 - Simple Setup read model.
 *
 * Scope:
 * - Departments
 * - Designations
 * - Existing Positions
 * - Recruitment headcount/capacity plans
 * - Employment type/status reference values
 *
 * It deliberately does not require Organization/Org Chart services.
 *
 * PHP target: 7.4.33
 * CodeIgniter target: 4.1.1
 */
class HRMSEmployeeSetupModel extends HRMSBaseModel
{
    /** @var array */
    private $columnCache = array();

    public function getSetupPageData($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return $this->emptyPayload();
        }

        $branches = $this->getBranches($brandId);
        $departments = $this->getDepartments($brandId);
        $designations = $this->getDesignations($brandId);
        $positions = $this->getPositions($brandId);
        $capacity = $this->getHiringCapacity($brandId);

        /*
         * Recruitment capacity is read from the same WorkforcePlanningService
         * used by Hiring Requests. This makes Employee Configuration the UI
         * source for approved headcount while Recruitment remains the authority
         * for joining/recruiting/pending reservations.
         */
        $recruitmentCoverage = array(
            'summary' => array(),
            'rows' => array(),
        );

        /*
         * Organization hierarchy and special attendance profiles are optional
         * Employee Configuration features. They must never take down the whole
         * configuration page when a production database is on an older/partial
         * schema.
         */
        $optionalWarnings = array();

        try {
            $planningService = new WorkforcePlanningService();
            $coverage = $planningService->getWorkforceCoverage($brandId);

            if (is_array($coverage)) {
                $recruitmentCoverage['summary'] = is_array($coverage['summary'] ?? null)
                    ? $coverage['summary']
                    : array();
                $recruitmentCoverage['rows'] = is_array($coverage['rows'] ?? null)
                    ? $coverage['rows']
                    : array();
            }

            $capacity = $this->mergeRecruitmentCoverage(
                $capacity,
                $recruitmentCoverage['rows']
            );
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Employee Configuration recruitment capacity failed: ' . $e->getMessage()
            );

            $optionalWarnings[] =
                'Recruitment capacity could not be loaded. Approved headcount remains visible, but joining/recruiting reservations are temporarily unavailable.';
        }

        $organizationUnits = $this->safeOptionalLoad(
            'organization hierarchy',
            function () use ($brandId) {
                return $this->getOrganizationUnits($brandId);
            },
            $optionalWarnings
        );

        $attendanceProfiles = $this->safeOptionalLoad(
            'attendance modes',
            function () use ($brandId) {
                return $this->getAttendanceProfiles($brandId);
            },
            $optionalWarnings
        );

        $employees = $this->safeOptionalLoad(
            'employee selector data',
            function () use ($brandId) {
                return $this->getEmployeeOptions($brandId);
            },
            $optionalWarnings
        );

        $coverageSummary = is_array($recruitmentCoverage['summary'] ?? null)
            ? $recruitmentCoverage['summary']
            : array();

        $summary = array(
            'departments' => count($departments),
            'designations' => count($designations),
            'positions' => count($positions),
            'approved_headcount' => (int) ($coverageSummary['approved_headcount'] ?? 0),
            'filled_headcount' => (int) ($coverageSummary['active_employees'] ?? 0),
            'joining_headcount' => (int) ($coverageSummary['joining_soon'] ?? 0),
            'recruiting_headcount' => (int) ($coverageSummary['remaining_recruiting'] ?? 0),
            'pending_requests' => (int) ($coverageSummary['pending_requests'] ?? 0),
            'available_headcount' => (int) ($coverageSummary['unallocated_hiring_need'] ?? 0),
            'unplanned_roles' => (int) ($coverageSummary['unplanned_roles'] ?? 0),
            'overstaffed_roles' => (int) ($coverageSummary['overstaffed_roles'] ?? 0),
        );

        /*
         * Fail-soft fallback when Recruitment coverage is unavailable.
         * Keep the page useful with approved/active numbers from the local
         * Employee Configuration query instead of returning a 500.
         */
        if (empty($coverageSummary)) {
            foreach ($capacity as $row) {
                if ((string) ($row['status'] ?? '') !== 'active') {
                    continue;
                }

                $summary['approved_headcount'] += (int) ($row['planned_headcount'] ?? 0);
                $summary['filled_headcount'] += (int) ($row['filled_headcount'] ?? 0);
                $summary['available_headcount'] += (int) ($row['available_headcount'] ?? 0);
            }
        }

        return array(
            'branches' => $branches,
            'departments' => $departments,
            'designations' => $designations,
            'positions' => $positions,
            'capacity' => $capacity,
            'recruitment_capacity_rows' => $recruitmentCoverage['rows'],
            'organization_units' => $organizationUnits,
            'attendance_profiles' => $attendanceProfiles,
            'employees' => $employees,
            'configuration_warnings' => $optionalWarnings,
            'headcount_available' => $this->tableExists('hrms_headcount_plans'),
            'organization_available' => $this->tableExists('hrms_org_units'),
            'attendance_profiles_available' => $this->tableExists('hrms_employee_attendance_profiles'),
            'positions_available' => $this->tableExists('hrms_positions'),
            'summary' => $summary,
            'employment_types' => $this->employmentTypes(),
            'employee_statuses' => $this->employeeStatuses(),
            'urls' => array(
                'department_store' => $this->siteUrl('hrms/admin/departments/store'),
                'department_update_base' => $this->siteUrl('hrms/admin/departments/update'),
                'designation_store' => $this->siteUrl('hrms/admin/designations/store'),
                'designation_update_base' => $this->siteUrl('hrms/admin/designations/update'),
                'headcount_save' => $this->siteUrl('hrms/admin/headcount-plan/save'),
                'organization_store' => $this->siteUrl('hrms/admin/employees/organization/units/store'),
                'organization_update_base' => $this->siteUrl('hrms/admin/employees/organization/units/update'),
                'organization_move_base' => $this->siteUrl('hrms/admin/employees/organization/units/move'),
                'attendance_profile_store' => $this->siteUrl('hrms/admin/organization/profiles/store'),
            ),
        );
    }

    private function getBranches($brandId): array
    {
        return $this->fetchAll(
            "SELECT id, branch_name, branch_code, status
             FROM " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches
             WHERE brand_id = ?
             ORDER BY status = 'active' DESC, branch_name ASC",
            array($brandId)
        );
    }

    private function getDepartments($brandId): array
    {
        $headcountSelect = $this->tableExists('hrms_headcount_plans')
            ? "(SELECT COALESCE(SUM(hp.planned_headcount), 0)
                FROM hrms_headcount_plans hp
                WHERE hp.brand_id = d.brand_id
                  AND hp.department_id = d.id
                  AND hp.status = 'active')"
            : "0";

        return $this->fetchAll(
            "SELECT
                d.id,
                d.brand_id,
                d.branch_id,
                d.department_name,
                d.department_code,
                d.manager_user_id,
                d.description,
                d.status,
                br.branch_name,
                COALESCE(m.display_name, '') AS manager_name,
                (
                    SELECT COUNT(*)
                    FROM hrms_users u
                    WHERE u.brand_id = d.brand_id
                      AND u.department_id = d.id
                      AND u.user_type = 'employee'
                      AND u.status = 'active'
                ) AS active_employees,
                {$headcountSelect} AS approved_headcount
             FROM hrms_departments d
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches br
                ON br.id = d.branch_id AND br.brand_id = d.brand_id
             LEFT JOIN hrms_users m
                ON m.id = d.manager_user_id AND m.brand_id = d.brand_id
             WHERE d.brand_id = ?
             ORDER BY d.status = 'active' DESC, d.department_name ASC",
            array($brandId)
        );
    }

    private function getDesignations($brandId): array
    {
        $headcountSelect = $this->tableExists('hrms_headcount_plans')
            ? "(SELECT COALESCE(SUM(hp.planned_headcount), 0)
                FROM hrms_headcount_plans hp
                WHERE hp.brand_id = des.brand_id
                  AND hp.designation_id = des.id
                  AND hp.status = 'active')"
            : "0";

        return $this->fetchAll(
            "SELECT
                des.id,
                des.brand_id,
                des.department_id,
                des.designation_name,
                des.designation_code,
                des.pay_grade,
                des.level_name,
                des.reports_to_designation_id,
                des.description,
                des.status,
                d.department_name,
                (
                    SELECT COUNT(*)
                    FROM hrms_users u
                    WHERE u.brand_id = des.brand_id
                      AND u.designation_id = des.id
                      AND u.user_type = 'employee'
                      AND u.status = 'active'
                ) AS active_employees,
                {$headcountSelect} AS approved_headcount
             FROM hrms_designations des
             LEFT JOIN hrms_departments d
                ON d.id = des.department_id AND d.brand_id = des.brand_id
             WHERE des.brand_id = ?
             ORDER BY des.status = 'active' DESC, d.department_name ASC, des.designation_name ASC",
            array($brandId)
        );
    }

    private function getPositions($brandId): array
    {
        if (!$this->tableExists('hrms_positions')) {
            return array();
        }

        $assignmentJoin = '';
        $assignmentSelect = '0 AS filled_headcount';

        if (
            $this->tableExists('hrms_employee_position_assignments')
            && $this->hasColumn('hrms_employee_position_assignments', 'position_id')
            && $this->hasColumn('hrms_employee_position_assignments', 'employee_id')
            && $this->hasColumn('hrms_employee_position_assignments', 'brand_id')
            && $this->hasColumn('hrms_employee_position_assignments', 'status')
        ) {
            $assignmentJoin = "
                LEFT JOIN (
                    SELECT position_id, brand_id, COUNT(DISTINCT employee_id) AS filled_headcount
                    FROM hrms_employee_position_assignments
                    WHERE brand_id = ?
                      AND status = 'active'
                    GROUP BY position_id, brand_id
                ) pa
                  ON pa.position_id = p.id AND pa.brand_id = p.brand_id
            ";
            $assignmentSelect = "COALESCE(pa.filled_headcount, 0) AS filled_headcount";
        }

        $select = array(
            'p.id',
            'p.brand_id',
            'p.position_code',
            'p.position_name',
            'p.designation_id',
            'p.branch_id',
            "'' AS employment_type",
            '0 AS approved_headcount',
            '0 AS minimum_headcount',
            "'active' AS status",
            "'' AS description",
            'des.designation_name',
            'des.department_id',
            'd.department_name',
            'br.branch_name',
            $assignmentSelect,
        );

        foreach (array(
            'employment_type',
            'approved_headcount',
            'minimum_headcount',
            'status',
            'description',
        ) as $column) {
            if ($this->hasColumn('hrms_positions', $column)) {
                foreach ($select as $index => $expression) {
                    if (preg_match('/\bAS\s+' . preg_quote($column, '/') . '$/i', trim($expression))) {
                        $select[$index] = 'p.' . $column;
                        break;
                    }
                }
            }
        }

        $sql = "SELECT " . implode(",\n                ", $select) . "
                FROM hrms_positions p
                LEFT JOIN hrms_designations des
                  ON des.id = p.designation_id AND des.brand_id = p.brand_id
                LEFT JOIN hrms_departments d
                  ON d.id = des.department_id AND d.brand_id = p.brand_id
                LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches br
                  ON br.id = p.branch_id AND br.brand_id = p.brand_id
                {$assignmentJoin}
                WHERE p.brand_id = ?
                ORDER BY p.position_name ASC, p.id ASC";

        $params = array();
        if ($assignmentJoin !== '') {
            $params[] = $brandId;
        }
        $params[] = $brandId;

        $rows = $this->fetchAll($sql, $params);

        foreach ($rows as &$row) {
            $approved = (int) ($row['approved_headcount'] ?? 0);
            $filled = (int) ($row['filled_headcount'] ?? 0);
            $row['available_headcount'] = max(0, $approved - $filled);
        }
        unset($row);

        return $rows;
    }

    private function getHiringCapacity($brandId): array
    {
        if (!$this->tableExists('hrms_headcount_plans')) {
            return array();
        }

        $rows = $this->fetchAll(
            "SELECT
                hp.id,
                hp.brand_id,
                hp.branch_id,
                hp.department_id,
                hp.designation_id,
                hp.employment_type,
                hp.required_headcount,
                hp.minimum_headcount,
                hp.planned_headcount,
                hp.effective_from,
                hp.effective_to,
                hp.reason,
                hp.notes,
                hp.status,
                br.branch_name,
                d.department_name,
                des.designation_name,
                (
                    SELECT COUNT(*)
                    FROM hrms_users u
                    WHERE u.brand_id = hp.brand_id
                      AND u.user_type = 'employee'
                      AND u.status = 'active'
                      AND u.department_id = hp.department_id
                      AND u.designation_id = hp.designation_id
                      AND u.employment_type = hp.employment_type
                      AND (hp.branch_id IS NULL OR u.branch_id = hp.branch_id)
                ) AS filled_headcount
             FROM hrms_headcount_plans hp
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches br
                ON br.id = hp.branch_id AND br.brand_id = hp.brand_id
             LEFT JOIN hrms_departments d
                ON d.id = hp.department_id AND d.brand_id = hp.brand_id
             LEFT JOIN hrms_designations des
                ON des.id = hp.designation_id AND des.brand_id = hp.brand_id
             WHERE hp.brand_id = ?
             ORDER BY hp.status = 'active' DESC, d.department_name ASC, des.designation_name ASC, hp.employment_type ASC",
            array($brandId)
        );

        foreach ($rows as &$row) {
            $row['id'] = (int) ($row['id'] ?? 0);
            $row['branch_id'] = \App\Services\HRMS\FactorOrganizationKey::id($row['branch_id'] ?? '');
            $row['department_id'] = (int) ($row['department_id'] ?? 0);
            $row['designation_id'] = (int) ($row['designation_id'] ?? 0);
            $row['planned_headcount'] = (int) ($row['planned_headcount'] ?? $row['required_headcount'] ?? 0);
            $row['minimum_headcount'] = (int) ($row['minimum_headcount'] ?? 0);
            $row['filled_headcount'] = (int) ($row['filled_headcount'] ?? 0);
            $row['available_headcount'] = max(
                0,
                $row['planned_headcount'] - $row['filled_headcount']
            );
        }
        unset($row);

        return $rows;
    }


    /**
     * Fail-soft wrapper for optional configuration datasets.
     *
     * @param callable $loader
     * @param array $warnings
     * @return array
     */
    /**
     * Merge Recruitment's live pipeline reservations into the editable
     * hrms_headcount_plans rows shown by Employee Configuration.
     */
    private function mergeRecruitmentCoverage(array $plans, array $coverageRows): array
    {
        $coverageMap = array();

        foreach ($coverageRows as $row) {
            $key = $this->capacityScopeKey(
                \App\Services\HRMS\FactorOrganizationKey::id($row['branch_id'] ?? ''),
                (int) ($row['department_id'] ?? 0),
                (int) ($row['designation_id'] ?? 0),
                (string) ($row['employment_type'] ?? 'full_time')
            );
            $coverageMap[$key] = $row;
        }

        foreach ($plans as &$plan) {
            $key = $this->capacityScopeKey(
                \App\Services\HRMS\FactorOrganizationKey::id($plan['branch_id'] ?? ''),
                (int) ($plan['department_id'] ?? 0),
                (int) ($plan['designation_id'] ?? 0),
                (string) ($plan['employment_type'] ?? 'full_time')
            );

            if (!isset($coverageMap[$key])) {
                $plan['joining_soon'] = 0;
                $plan['remaining_recruiting'] = 0;
                $plan['pending_requests'] = 0;
                $plan['covered_headcount'] = (int) ($plan['filled_headcount'] ?? 0);
                continue;
            }

            $coverage = $coverageMap[$key];

            $plan['filled_headcount'] = (int) ($coverage['active_employees'] ?? 0);
            $plan['joining_soon'] = (int) ($coverage['joining_soon'] ?? 0);
            $plan['remaining_recruiting'] = (int) ($coverage['remaining_recruiting'] ?? 0);
            $plan['pending_requests'] = (int) ($coverage['pending_requests'] ?? 0);
            $plan['covered_headcount'] = (int) ($coverage['covered_headcount'] ?? 0);
            $plan['available_headcount'] = (int) ($coverage['unallocated_hiring_need'] ?? 0);
            $plan['capacity_health'] = (string) ($coverage['status'] ?? '');
            $plan['has_plan'] = !empty($coverage['has_plan']) ? 1 : 0;
        }
        unset($plan);

        return $plans;
    }

    private function capacityScopeKey(
        $branchId,
        int $departmentId,
        int $designationId,
        string $employmentType
    ): string {
        $employmentType = strtolower(trim($employmentType));
        if ($employmentType === '') {
            $employmentType = 'full_time';
        }

        return $branchId . '|'
            . $departmentId . '|'
            . $designationId . '|'
            . $employmentType;
    }

    private function safeOptionalLoad(string $label, callable $loader, array &$warnings): array
    {
        try {
            $rows = $loader();
            return is_array($rows) ? $rows : array();
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Employee Configuration optional loader failed [' . $label . ']: ' . $e->getMessage()
            );

            $warnings[] = ucfirst($label)
                . ' could not be loaded from the current database schema. The rest of Employee Configuration is still available.';

            return array();
        }
    }

    private function getOrganizationUnits($brandId): array
    {
        if (!$this->tableExists('hrms_org_units')) {
            return array();
        }

        foreach (array(
            'id',
            'brand_id',
            'parent_id',
            'unit_type',
            'code',
            'name',
            'status'
        ) as $requiredColumn) {
            if (!$this->hasColumn('hrms_org_units', $requiredColumn)) {
                throw new \RuntimeException(
                    'hrms_org_units is missing required column: ' . $requiredColumn
                );
            }
        }

        $rows = $this->fetchAll(
            "SELECT
                ou.id,
                ou.parent_id,
                ou.unit_type,
                ou.code,
                ou.name,
                ou.description,
                ou.legacy_department_id,
                ou.branch_id,
                ou.head_employee_id,
                ou.status,
                ou.sort_order,
                parent.name AS parent_name,
                br.branch_name,
                dept.department_name AS linked_department_name,
                head.display_name AS head_employee_name
             FROM hrms_org_units ou
             LEFT JOIN hrms_org_units parent
               ON parent.id = ou.parent_id AND parent.brand_id = ou.brand_id
             LEFT JOIN ' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.branches br
               ON br.id = ou.branch_id AND br.brand_id = ou.brand_id
             LEFT JOIN hrms_departments dept
               ON dept.id = ou.legacy_department_id AND dept.brand_id = ou.brand_id
             LEFT JOIN hrms_users head
               ON head.id = ou.head_employee_id AND head.brand_id = ou.brand_id
             WHERE ou.brand_id = ?
             ORDER BY COALESCE(ou.parent_id, 0), ou.sort_order, ou.name",
            array($brandId)
        );

        $byParent = array();
        foreach ($rows as $row) {
            $parentId = (int) ($row['parent_id'] ?? 0);
            if (!isset($byParent[$parentId])) {
                $byParent[$parentId] = array();
            }
            $byParent[$parentId][] = $row;
        }

        $flat = array();
        $visited = array();

        $walk = function ($parentId, $depth) use (&$walk, &$byParent, &$flat, &$visited) {
            if (!isset($byParent[$parentId])) {
                return;
            }
            foreach ($byParent[$parentId] as $row) {
                $id = (int) ($row['id'] ?? 0);
                if ($id <= 0 || isset($visited[$id])) {
                    continue;
                }
                $visited[$id] = true;
                $row['depth'] = $depth;
                $flat[] = $row;
                $walk($id, $depth + 1);
            }
        };

        $walk(0, 0);

        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0 && !isset($visited[$id])) {
                $row['depth'] = 0;
                $flat[] = $row;
            }
        }

        return $flat;
    }

    private function getAttendanceProfiles($brandId): array
    {
        if (!$this->tableExists('hrms_employee_attendance_profiles')) {
            return array();
        }

        foreach (array(
            'id',
            'brand_id',
            'user_id',
            'profile_type',
            'calculation_mode',
            'config_json',
            'effective_from',
            'status'
        ) as $requiredColumn) {
            if (!$this->hasColumn('hrms_employee_attendance_profiles', $requiredColumn)) {
                throw new \RuntimeException(
                    'hrms_employee_attendance_profiles is missing required column: ' . $requiredColumn
                );
            }
        }

        $rows = $this->fetchAll(
            "SELECT
                p.id,
                p.user_id,
                p.profile_code,
                p.profile_name,
                p.profile_type,
                p.calculation_mode,
                p.config_json,
                p.effective_from,
                p.effective_to,
                p.status,
                p.notes,
                u.employee_code,
                u.display_name,
                d.department_name
             FROM hrms_employee_attendance_profiles p
             INNER JOIN hrms_users u
               ON u.id = p.user_id AND u.brand_id = p.brand_id
             LEFT JOIN hrms_departments d
               ON d.id = u.department_id AND d.brand_id = u.brand_id
             WHERE p.brand_id = ?
             ORDER BY p.status = 'active' DESC, p.profile_type, u.display_name",
            array($brandId)
        );

        foreach ($rows as &$row) {
            $config = json_decode((string) ($row['config_json'] ?? '{}'), true);
            $row['config'] = is_array($config) ? $config : array();
        }
        unset($row);

        return $rows;
    }

    private function getEmployeeOptions($brandId): array
    {
        return $this->fetchAll(
            "SELECT id, employee_code, display_name, department_id, designation_id, status
             FROM hrms_users
             WHERE brand_id = ?
               AND user_type = 'employee'
             ORDER BY CASE WHEN status = 'active' THEN 0 ELSE 1 END, display_name",
            array($brandId)
        );
    }

    private function employmentTypes(): array
    {
        return array(
            array('value' => 'full_time', 'label' => 'Full Time', 'description' => 'Regular full-time employment.'),
            array('value' => 'part_time', 'label' => 'Part Time', 'description' => 'Reduced scheduled working hours.'),
            array('value' => 'contract', 'label' => 'Contract', 'description' => 'Fixed-term or contract engagement.'),
            array('value' => 'intern', 'label' => 'Intern', 'description' => 'Internship or student engagement.'),
            array('value' => 'consultant', 'label' => 'Consultant', 'description' => 'Consulting engagement.'),
        );
    }

    private function employeeStatuses(): array
    {
        return array(
            array('value' => 'active', 'label' => 'Active', 'description' => 'Current active employee.'),
            array('value' => 'inactive', 'label' => 'Inactive', 'description' => 'Temporarily or administratively inactive.'),
            array('value' => 'blocked', 'label' => 'Blocked', 'description' => 'Employee access or record is blocked.'),
            array('value' => 'resigned', 'label' => 'Resigned', 'description' => 'Employment ended by resignation.'),
            array('value' => 'terminated', 'label' => 'Terminated', 'description' => 'Employment ended by termination.'),
            array('value' => 'retired', 'label' => 'Retired', 'description' => 'Employment ended by retirement.'),
            array('value' => 'contract_completed', 'label' => 'Contract Completed', 'description' => 'Contract engagement completed.'),
            array('value' => 'internship_completed', 'label' => 'Internship Completed', 'description' => 'Internship completed.'),
            array('value' => 'separated_absconding', 'label' => 'Separated - Absconding', 'description' => 'Separated under absconding status.'),
            array('value' => 'mutually_separated', 'label' => 'Mutually Separated', 'description' => 'Employment ended by mutual separation.'),
            array('value' => 'deceased', 'label' => 'Deceased', 'description' => 'Employment ended due to death.'),
        );
    }

    /**
     * Local schema guard for optional Employee Configuration tables.
     *
     * HRMSBaseModel does not expose tableExists(), so this model must provide
     * its own implementation. Without this method, any call such as
     * $this->tableExists('hrms_headcount_plans') causes a fatal Error and the
     * Employee Configuration route returns HTTP 500.
     */
    private function tableExists(string $table): bool
    {
        $table = trim($table);

        if ($table === '') {
            return false;
        }

        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?",
            array($table)
        );

        return (int) ($row['total'] ?? 0) > 0;
    }

    private function hasColumn(string $table, string $column): bool
    {
        $key = $table . '.' . $column;

        if (array_key_exists($key, $this->columnCache)) {
            return (bool) $this->columnCache[$key];
        }

        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?",
            array($table, $column)
        );

        $this->columnCache[$key] = (int) ($row['total'] ?? 0) > 0;

        return (bool) $this->columnCache[$key];
    }

    private function siteUrl(string $path): string
    {
        return function_exists('site_url')
            ? site_url($path)
            : '/' . ltrim($path, '/');
    }

    private function emptyPayload(): array
    {
        return array(
            'branches' => array(),
            'departments' => array(),
            'designations' => array(),
            'positions' => array(),
            'capacity' => array(),
            'recruitment_capacity_rows' => array(),
            'organization_units' => array(),
            'attendance_profiles' => array(),
            'employees' => array(),
            'configuration_warnings' => array(),
            'headcount_available' => false,
            'organization_available' => false,
            'attendance_profiles_available' => false,
            'positions_available' => false,
            'summary' => array(
                'departments' => 0,
                'designations' => 0,
                'positions' => 0,
                'approved_headcount' => 0,
                'filled_headcount' => 0,
                'joining_headcount' => 0,
                'recruiting_headcount' => 0,
                'pending_requests' => 0,
                'available_headcount' => 0,
                'unplanned_roles' => 0,
                'overstaffed_roles' => 0,
            ),
            'employment_types' => $this->employmentTypes(),
            'employee_statuses' => $this->employeeStatuses(),
            'urls' => array(),
        );
    }
}
