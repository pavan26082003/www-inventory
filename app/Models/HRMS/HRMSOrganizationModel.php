<?php

namespace App\Models\HRMS;

class HRMSOrganizationModel extends HRMSBaseModel
{
    /** @var array<string,array<int,array<string,mixed>>> */
    private static $calendarPool = array();

    /** @var array<string,array<string,mixed>> */
    private static $evidenceContext = array();

    protected array $organizationTables = [
        'rule_sets'       => 'hrms_org_rule_sets',
        'rules'           => 'hrms_org_rules',
        'calendar_events' => 'hrms_org_calendar_events',
        'profiles'        => 'hrms_employee_attendance_profiles',
        'audit_logs'      => 'hrms_org_rule_audit_logs',
        'shifts'          => 'hrms_shifts',
    ];

    protected function orgTable(string $key): string
    {
        if (!isset($this->organizationTables[$key])) {
            throw new \RuntimeException('Unknown HRMS organization table key: ' . $key);
        }

        return $this->organizationTables[$key];
    }

    public function getOrganizationPageData($brandId, string $page = 'company-rules'): array
    {
        $ruleTypes = $this->ruleTypesForPage($page);
        $rules = $this->getRules($brandId, $ruleTypes);
        $ruleSets = $this->getRuleSets($brandId);

        if ($page === 'attendance-settings') {
            // Keep the simplest/default scope first in Attendance forms. Legacy
            // designation scopes remain visible for audit but are placed last.
            $scopeOrder = ['company' => 1, 'branch' => 2, 'department' => 3, 'employee' => 4, 'designation' => 5];
            usort($ruleSets, static function (array $a, array $b) use ($scopeOrder): int {
                $aRank = $scopeOrder[(string) ($a['scope_type'] ?? 'company')] ?? 99;
                $bRank = $scopeOrder[(string) ($b['scope_type'] ?? 'company')] ?? 99;
                if ($aRank === $bRank) {
                    return ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0));
                }
                return $aRank <=> $bRank;
            });
        }

        $payload = [
            'rule_sets'       => $ruleSets,
            'rules'           => $rules,
            'rules_by_type'   => $this->groupRulesByType($rules),
            'calendar_events' => $this->getCalendarEvents($brandId),
            'profiles'        => $this->getEmployeeAttendanceProfiles($brandId),
            'audit_logs'      => $this->getRecentAuditLogs($brandId, 25),
            'lookups'         => $this->getLookups($brandId),
            'stats'           => $this->getOrganizationStats($brandId),
        ];

        if ($page === 'attendance-settings') {
            $payload['shifts'] = $this->getShiftTemplates($brandId);
            $payload['shift_scope_assignments'] = $this->getShiftScopeAssignments($brandId);
        }

        return $payload;
    }

    public function ruleTypesForPage(string $page): array
    {
        switch ($page) {
            case 'company-rules':
                return ['company_policy', 'payroll_policy', 'approval_policy'];
            case 'attendance-settings':
                // Active Attendance Settings surface. Legacy workday/shift/mode/
                // holiday rule types stay in the database for compatibility but
                // are no longer editable from the normal Attendance workflow.
                return [
                    'attendance_policy',
                    'leave_cl_policy',
                    'custom_leave_type',
                    'overtime_policy',
                    'weekly_off_policy',
                    'attendance_deduction_rule',
                    'attendance_bonus_rule',
                    'request_approval_policy',
                ];
            case 'attendance-rules':
                return ['shift_policy', 'attendance_policy', 'leave_cl_policy', 'overtime_policy', 'attendance_mode_policy'];
            case 'calendar-off-days':
                return ['weekly_off_policy', 'holiday_policy'];
            default:
                return [];
        }
    }

    public function getLookups($brandId): array
    {
        $branchesTable = $this->tableName('branches');
        $departmentsTable = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');
        $usersTable = $this->tableName('users');

        return [
            'branches' => $this->fetchAll(
                "SELECT id, branch_name, branch_code, status FROM {$branchesTable} WHERE brand_id = ? ORDER BY branch_name ASC",
                [$brandId]
            ),
            'departments' => $this->fetchAll(
                "SELECT id, branch_id, department_name, department_code, status FROM {$departmentsTable} WHERE brand_id = ? ORDER BY department_name ASC",
                [$brandId]
            ),
            'designations' => $this->fetchAll(
                "SELECT id, department_id, designation_name, designation_code, status FROM {$designationsTable} WHERE brand_id = ? ORDER BY designation_name ASC",
                [$brandId]
            ),
            'employees' => $this->fetchAll(
                "SELECT id, employee_code, display_name, branch_id, department_id, designation_id, status FROM {$usersTable} WHERE brand_id = ? AND user_type = 'employee' ORDER BY display_name ASC LIMIT 500",
                [$brandId]
            ),
        ];
    }

    public function getRuleSets($brandId): array
    {
        $table = $this->orgTable('rule_sets');
        $branchesTable = $this->tableName('branches');
        $departmentsTable = $this->tableName('departments');
        $designationsTable = $this->tableName('designations');
        $usersTable = $this->tableName('users');

        return $this->fetchAll(
            "
            SELECT
                rs.*,
                b.branch_name,
                d.department_name,
                des.designation_name,
                u.display_name AS employee_name
            FROM {$table} rs
            LEFT JOIN {$branchesTable} b ON b.id = rs.branch_id
            LEFT JOIN {$departmentsTable} d ON d.id = rs.department_id
            LEFT JOIN {$designationsTable} des ON des.id = rs.designation_id
            LEFT JOIN {$usersTable} u ON u.id = rs.user_id
            WHERE rs.brand_id = ?
            ORDER BY rs.status = 'active' DESC, rs.priority DESC, rs.effective_from DESC, rs.id DESC
            ",
            [$brandId]
        );
    }

    public function getRules($brandId, array $ruleTypes = []): array
    {
        $rulesTable = $this->orgTable('rules');
        $setsTable = $this->orgTable('rule_sets');
        $params = [$brandId];
        $typeWhere = '';

        if (!empty($ruleTypes)) {
            $placeholders = implode(',', array_fill(0, count($ruleTypes), '?'));
            $typeWhere = " AND r.rule_type IN ({$placeholders}) ";
            foreach ($ruleTypes as $type) {
                $params[] = $type;
            }
        }

        $rows = $this->fetchAll(
            "
            SELECT
                r.*,
                rs.rule_set_name,
                rs.rule_set_code,
                rs.scope_type,
                rs.priority,
                rs.effective_from,
                rs.effective_to
            FROM {$rulesTable} r
            INNER JOIN {$setsTable} rs ON rs.id = r.rule_set_id
            WHERE r.brand_id = ?
              {$typeWhere}
            ORDER BY r.status = 'active' DESC, r.rule_type ASC, rs.priority DESC, r.id DESC
            ",
            $params
        );

        foreach ($rows as $index => $row) {
            $rows[$index]['config'] = $this->decodeJson($row['config_json'] ?? '{}');
        }

        return $rows;
    }

    public function groupRulesByType(array $rules): array
    {
        $grouped = [];

        foreach ($rules as $rule) {
            $type = (string) ($rule['rule_type'] ?? 'unknown');
            if (!isset($grouped[$type])) {
                $grouped[$type] = [];
            }
            $grouped[$type][] = $rule;
        }

        return $grouped;
    }

    public function getCalendarEvents($brandId): array
    {
        $table = $this->orgTable('calendar_events');
        $branchesTable = $this->tableName('branches');
        $departmentsTable = $this->tableName('departments');

        return $this->fetchAll(
            "
            SELECT
                e.*,
                b.branch_name,
                d.department_name
            FROM {$table} e
            LEFT JOIN {$branchesTable} b ON b.id = e.branch_id
            LEFT JOIN {$departmentsTable} d ON d.id = e.department_id
            WHERE e.brand_id = ?
            ORDER BY e.event_date ASC, e.event_name ASC
            ",
            [$brandId]
        );
    }

    public function getEmployeeAttendanceProfiles($brandId): array
    {
        $table = $this->orgTable('profiles');
        $usersTable = $this->tableName('users');

        $rows = $this->fetchAll(
            "
            SELECT
                p.*,
                u.employee_code,
                u.display_name,
                u.branch_id,
                u.department_id,
                u.designation_id
            FROM {$table} p
            INNER JOIN {$usersTable} u ON u.id = p.user_id
            WHERE p.brand_id = ?
            ORDER BY p.status = 'active' DESC, p.profile_type ASC, u.display_name ASC
            ",
            [$brandId]
        );

        foreach ($rows as $index => $row) {
            $rows[$index]['config'] = $this->decodeJson($row['config_json'] ?? '{}');
        }

        return $rows;
    }


    /**
     * Named shift templates used by Attendance. Timing belongs to the shift;
     * grace/full-day/half-day rules remain in Attendance Policy.
     */
    public function getShiftTemplates($brandId): array
    {
        $table = $this->orgTable('shifts');
        return $this->fetchAll(
            "SELECT id, brand_id, branch_id, shift_name, shift_code, start_time, end_time,
                    is_overnight, status, created_at, updated_at
             FROM {$table}
             WHERE brand_id = ?
             ORDER BY status = 'active' DESC, start_time ASC, shift_name ASC",
            [$brandId]
        );
    }

    public function getShiftScopeAssignments($brandId): array
    {
        $rulesTable = $this->orgTable('rules');
        $setsTable = $this->orgTable('rule_sets');
        $branchesTable = $this->tableName('branches');
        $departmentsTable = $this->tableName('departments');
        $usersTable = $this->tableName('users');
        $shiftMap = [];
        foreach ($this->getShiftTemplates($brandId) as $shift) {
            $shiftMap[(int) ($shift['id'] ?? 0)] = $shift;
        }

        $rows = $this->fetchAll(
            "SELECT
                r.id,
                r.rule_set_id,
                r.rule_name,
                r.rule_code,
                r.config_json,
                r.status AS rule_status,
                rs.rule_set_name,
                rs.scope_type,
                rs.branch_id,
                rs.department_id,
                rs.user_id,
                rs.effective_from,
                rs.effective_to,
                rs.status,
                b.branch_name,
                d.department_name,
                u.display_name AS employee_name,
                u.employee_code
             FROM {$rulesTable} r
             INNER JOIN {$setsTable} rs ON rs.id = r.rule_set_id
             LEFT JOIN {$branchesTable} b ON b.id = rs.branch_id AND b.brand_id = rs.brand_id
             LEFT JOIN {$departmentsTable} d ON d.id = rs.department_id AND d.brand_id = rs.brand_id
             LEFT JOIN {$usersTable} u ON u.id = rs.user_id AND u.brand_id = rs.brand_id
             WHERE r.brand_id = ?
               AND r.rule_type = 'shift_assignment'
             ORDER BY
                rs.status = 'active' DESC,
                FIELD(rs.scope_type, 'company', 'branch', 'department', 'employee') ASC,
                rs.effective_from DESC,
                r.id DESC",
            [$brandId]
        );

        foreach ($rows as $index => $row) {
            $config = $this->decodeJson($row['config_json'] ?? '{}');
            $shiftId = (int) ($config['shift_id'] ?? 0);
            $shift = $shiftMap[$shiftId] ?? [];
            $scope = (string) ($row['scope_type'] ?? 'company');
            $target = 'Company default';
            if ($scope === 'branch') {
                $target = (string) ($row['branch_name'] ?? 'Branch');
            } elseif ($scope === 'department') {
                $target = (string) ($row['department_name'] ?? 'Department');
            } elseif ($scope === 'employee') {
                $target = trim((string) ($row['employee_name'] ?? 'Employee'));
                $code = trim((string) ($row['employee_code'] ?? ''));
                if ($code !== '') {
                    $target .= ' · ' . $code;
                }
            }

            $rows[$index]['shift_id'] = $shiftId;
            $rows[$index]['shift_name'] = (string) ($shift['shift_name'] ?? 'Missing shift');
            $rows[$index]['shift_code'] = (string) ($shift['shift_code'] ?? '');
            $rows[$index]['shift_status'] = (string) ($shift['status'] ?? 'missing');
            $rows[$index]['target_name'] = $target;
            $rows[$index]['config'] = $config;
        }

        return $rows;
    }

    /**
     * Resolve the named shift for one employee/date using deterministic scope
     * inheritance: Employee rule, then a dated direct assignment, then
     * Department -> Branch -> Company.
     */
    public function getResolvedShiftForEmployeeDate($brandId, int $userId, string $date, array $userContext = [], array $ruleContext = []): array
    {
        $date = $this->validDateOrToday($date);
        $user = !empty($userContext) ? $userContext : $this->getUserForRuleContext($brandId, $userId);
        if (empty($user)) {
            return [];
        }

        $context = !empty($ruleContext) ? $ruleContext : $this->getAttendanceRuleContext($brandId, $userId, $date, $user);
        $assignmentRule = $context['rules_by_type']['shift_assignment'] ?? [];
        $config = is_array($assignmentRule['config'] ?? null) ? $assignmentRule['config'] : [];
        $shiftId = (int) ($config['shift_id'] ?? 0);
        $scope = (string) ($assignmentRule['scope_type'] ?? '');

        // A dated direct assignment is an employee override. It wins over
        // department, branch and company rules. An employee-scoped rule is
        // newer and wins over that legacy row.
        if ($scope !== 'employee') {
            $legacyFirst = $this->legacyEmployeeShiftAssignment($brandId, $userId, $date);
            if (!empty($legacyFirst)) {
                return $legacyFirst;
            }
        }

        if ($shiftId > 0) {
            $shift = $this->getShiftTemplateById($brandId, $shiftId, true);
            if (!empty($shift)) {
                $scope = $scope !== '' ? $scope : 'company';
                $shift['assignment_source'] = $this->shiftAssignmentSourceLabel($scope);
                $shift['assignment_scope'] = $scope;
                $shift['assignment_rule_id'] = (int) ($assignmentRule['id'] ?? 0);
                $shift['assignment_rule_set_id'] = (int) ($assignmentRule['rule_set_id'] ?? 0);
                $shift['assignment_rule_set_name'] = (string) ($assignmentRule['rule_set_name'] ?? '');
                $shift['effective_from'] = (string) ($assignmentRule['effective_from'] ?? '');
                $shift['effective_to'] = (string) ($assignmentRule['effective_to'] ?? '');
                return $shift;
            }
        }

        return $this->legacyEmployeeShiftAssignment($brandId, $userId, $date);
    }

    /**
     * Historical per-user shift row. Treated as an employee override.
     */
    protected function legacyEmployeeShiftAssignment($brandId, int $userId, string $date): array
    {
        $assignmentsTable = 'hrms_user_shift_assignments';
        $shiftsTable = $this->orgTable('shifts');
        $legacy = $this->fetchOne(
            "SELECT s.*, usa.effective_from, usa.effective_to
             FROM {$assignmentsTable} usa
             INNER JOIN {$shiftsTable} s
                ON s.id = usa.shift_id
               AND s.brand_id = usa.brand_id
             WHERE usa.brand_id = ?
               AND usa.user_id = ?
               AND usa.status = 'active'
               AND s.status = 'active'
               AND usa.effective_from <= ?
               AND (usa.effective_to IS NULL OR usa.effective_to >= ?)
             ORDER BY usa.is_current DESC, usa.effective_from DESC, usa.id DESC
             LIMIT 1",
            [$brandId, $userId, $date, $date]
        );
        if (!empty($legacy)) {
            $legacy['assignment_source'] = 'Employee override';
            $legacy['assignment_scope'] = 'employee';
            $legacy['assignment_rule_id'] = 0;
            $legacy['assignment_rule_set_id'] = 0;
            $legacy['assignment_rule_set_name'] = '';
        }

        return $legacy;
    }

    public function saveShiftTemplate($brandId, array $data, int $userId): int
    {
        $table = $this->orgTable('shifts');
        $id = (int) ($data['id'] ?? 0);
        $name = $this->safeString($data['shift_name'] ?? '');
        $start = $this->normalizeClockTime($data['start_time'] ?? null);
        $end = $this->normalizeClockTime($data['end_time'] ?? null);
        $status = $this->cleanEnum($data['status'] ?? 'active', ['active', 'inactive'], 'active');
        if ($name === '' || $start === null || $end === null || $start === $end) {
            return 0;
        }

        $old = $id > 0 ? $this->getShiftTemplateById($brandId, $id, false) : [];
        if ($id > 0 && empty($old)) {
            return 0;
        }

        $code = strtoupper(trim((string) ($data['shift_code'] ?? ($old['shift_code'] ?? ''))));
        $code = preg_replace('/[^A-Z0-9_-]+/', '-', $code);
        $code = trim((string) $code, '-_');
        if ($code === '') {
            $code = substr($this->makeCode('SHIFT', $name), 0, 50);
        }

        $duplicate = $this->fetchOne(
            "SELECT id FROM {$table} WHERE brand_id = ? AND shift_code = ? AND id <> ? LIMIT 1",
            [$brandId, $code, $id]
        );
        if (!empty($duplicate)) {
            throw new \RuntimeException('Shift code already exists for this company.');
        }

        $payload = [
            'brand_id' => $brandId,
            'branch_id' => null,
            'shift_name' => $name,
            'shift_code' => $code,
            'start_time' => $start,
            'end_time' => $end,
            'is_overnight' => strcmp($end, $start) < 0 ? 1 : 0,
            'status' => $status,
            'updated_at' => $this->now(),
        ];

        if ($id > 0) {
            if (!$this->updateRows($table, $payload, ['id' => $id, 'brand_id' => $brandId])) {
                return 0;
            }
            $this->addRuleAudit($brandId, 'shift_update', ['old' => $old, 'new' => $payload, 'user_id' => $userId]);
            return $id;
        }

        // Legacy columns stay populated for compatibility but are no longer
        // editable from Attendance Settings; Attendance Policy owns thresholds.
        $payload['grace_minutes'] = 0;
        $payload['half_day_after_minutes'] = null;
        $payload['absent_after_minutes'] = null;
        $payload['min_work_minutes'] = 480;
        $payload['created_at'] = $this->now();
        $newId = $this->insertRow($table, $payload);
        if ($newId > 0) {
            $payload['id'] = $newId;
            $this->addRuleAudit($brandId, 'shift_create', ['new' => $payload, 'user_id' => $userId]);
        }
        return $newId;
    }

    public function changeShiftTemplateStatus($brandId, int $shiftId, string $status, int $userId): bool
    {
        $status = $this->cleanEnum($status, ['active', 'inactive'], 'inactive');
        $shift = $this->getShiftTemplateById($brandId, $shiftId, false);
        if (empty($shift)) {
            return false;
        }

        if ($status === 'inactive' && $this->shiftIsActivelyAssigned($brandId, $shiftId)) {
            throw new \RuntimeException('This shift is currently assigned. Change the active assignment before deactivating it.');
        }

        $ok = $this->updateRows($this->orgTable('shifts'), ['status' => $status, 'updated_at' => $this->now()], ['id' => $shiftId, 'brand_id' => $brandId]);
        if ($ok) {
            $this->addRuleAudit($brandId, 'shift_status', ['old' => $shift, 'new' => ['id' => $shiftId, 'status' => $status], 'user_id' => $userId]);
        }
        return $ok;
    }

    public function saveShiftScopeAssignment($brandId, array $data, int $userId): int
    {
        $ruleId = (int) ($data['id'] ?? 0);
        $shiftId = (int) ($data['shift_id'] ?? 0);
        $shift = $this->getShiftTemplateById($brandId, $shiftId, true);
        if (empty($shift)) {
            throw new \RuntimeException('Select an active shift.');
        }

        $scope = $this->cleanEnum($data['scope_type'] ?? 'company', ['company', 'branch', 'department', 'employee'], 'company');
        $branchId = null;
        $departmentId = null;
        $employeeId = null;
        $targetId = 0;
        if ($scope === 'branch') {
            $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($data['branch_id'] ?? null);
            if (!$branchId || !$this->entityBelongsToBrand('branches', $brandId, $branchId)) {
                throw new \RuntimeException('Select a valid branch.');
            }
            $targetId = $branchId;
        } elseif ($scope === 'department') {
            $departmentId = $this->nullablePositiveInt($data['department_id'] ?? null);
            if (!$departmentId || !$this->entityBelongsToBrand('departments', $brandId, $departmentId)) {
                throw new \RuntimeException('Select a valid department.');
            }
            $targetId = $departmentId;
        } elseif ($scope === 'employee') {
            $employeeId = $this->nullablePositiveInt($data['user_id'] ?? null);
            if (!$employeeId || !$this->employeeBelongsToBrand($brandId, $employeeId)) {
                throw new \RuntimeException('Select a valid employee.');
            }
            $targetId = $employeeId;
        }

        $effectiveFrom = $this->validDateOrToday($data['effective_from'] ?? null);
        $effectiveTo = $this->nullableDate($data['effective_to'] ?? null);
        if ($effectiveTo !== null && $effectiveTo < $effectiveFrom) {
            throw new \RuntimeException('Effective To cannot be before Effective From.');
        }

        $existingRule = $ruleId > 0 ? $this->getRuleById($brandId, $ruleId) : [];
        if ($ruleId > 0 && (empty($existingRule) || (string) ($existingRule['rule_type'] ?? '') !== 'shift_assignment')) {
            throw new \RuntimeException('Shift assignment was not found.');
        }
        $ruleSetId = (int) ($existingRule['rule_set_id'] ?? 0);

        $this->db->begin_transaction();
        try {
            if ($ruleId <= 0) {
                $this->closeCurrentShiftAssignments($brandId, $scope, $targetId, $effectiveFrom, 0, 0);
            }

            $targetLabel = $this->shiftScopeTargetLabel($brandId, $scope, $targetId);
            $assignmentName = $targetLabel . ' → ' . (string) ($shift['shift_name'] ?? 'Shift');
            $uniqueSuffix = date('YmdHis') . '-' . substr(sha1($scope . '|' . $targetId . '|' . $effectiveFrom . '|' . microtime(true)), 0, 6);

            $ruleSetId = $this->saveRuleSet($brandId, [
                'id' => $ruleSetId,
                'rule_set_code' => $ruleSetId > 0 ? (string) (($this->getRuleSetById($brandId, $ruleSetId)['rule_set_code'] ?? '')) : $this->makeCode('SHIFTSET', $scope . '-' . $targetId . '-' . $uniqueSuffix),
                'rule_set_name' => 'Shift · ' . $targetLabel,
                'scope_type' => $scope,
                'branch_id' => $branchId,
                'department_id' => $departmentId,
                'user_id' => $employeeId,
                'effective_from' => $effectiveFrom,
                'effective_to' => $effectiveTo,
                'status' => 'active',
                'notes' => 'Named shift assignment managed from Attendance Settings.',
            ], $userId);
            if ($ruleSetId <= 0) {
                throw new \RuntimeException('Unable to save shift assignment scope.');
            }

            $savedRuleId = $this->saveRule($brandId, [
                'id' => $ruleId,
                'rule_set_id' => $ruleSetId,
                'rule_type' => 'shift_assignment',
                'rule_code' => $ruleId > 0 ? (string) ($existingRule['rule_code'] ?? '') : $this->makeCode('SHIFTASSIGN', $scope . '-' . $targetId . '-' . $uniqueSuffix),
                'rule_name' => $assignmentName,
                'config' => ['shift_id' => $shiftId],
                'status' => 'active',
                'notes' => 'Resolved by Employee → Department → Branch → Company inheritance.',
            ], $userId);
            if ($savedRuleId <= 0) {
                throw new \RuntimeException('Unable to save shift assignment.');
            }

            $this->db->commit();
            return $savedRuleId;
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function changeShiftScopeAssignmentStatus($brandId, int $ruleId, string $status, int $userId): bool
    {
        $rule = $this->getRuleById($brandId, $ruleId);
        if (empty($rule) || (string) ($rule['rule_type'] ?? '') !== 'shift_assignment') {
            return false;
        }
        $status = $this->cleanEnum($status, ['active', 'inactive', 'archived'], 'inactive');
        $ruleSetId = (int) ($rule['rule_set_id'] ?? 0);
        $this->db->begin_transaction();
        try {
            if (!$this->changeRuleStatus($brandId, $ruleId, $status, $userId)) {
                throw new \RuntimeException('Unable to update shift assignment.');
            }
            if ($ruleSetId > 0 && !$this->changeRuleSetStatus($brandId, $ruleSetId, $status, $userId)) {
                throw new \RuntimeException('Unable to update shift assignment scope.');
            }
            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    protected function getShiftTemplateById($brandId, int $shiftId, bool $activeOnly = true): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $shiftId <= 0) {
            return [];
        }
        $table = $this->orgTable('shifts');
        $statusWhere = $activeOnly ? " AND status = 'active'" : '';
        return $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? {$statusWhere} LIMIT 1", [$brandId, $shiftId]);
    }

    protected function normalizeClockTime($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (!preg_match('/^(?:[01]\\d|2[0-3]):[0-5]\\d(?::[0-5]\\d)?$/', $value)) {
            return null;
        }
        return strlen($value) === 5 ? $value . ':00' : $value;
    }

    protected function shiftAssignmentSourceLabel(string $scope): string
    {
        switch ($scope) {
            case 'employee': return 'Employee override';
            case 'department': return 'Department override';
            case 'branch': return 'Branch override';
            case 'company':
            default: return 'Company default';
        }
    }

    protected function shiftScopeTargetLabel($brandId, string $scope, $targetId): string
    {
        if ($scope === 'company') {
            return 'Company default';
        }
        if ($scope === 'branch') {
            $row = $this->fetchOne("SELECT branch_name AS label FROM " . $this->tableName('branches') . " WHERE brand_id = ? AND id = ? LIMIT 1", [$brandId, $targetId]);
            return (string) ($row['label'] ?? 'Branch');
        }
        if ($scope === 'department') {
            $row = $this->fetchOne("SELECT department_name AS label FROM " . $this->tableName('departments') . " WHERE brand_id = ? AND id = ? LIMIT 1", [$brandId, $targetId]);
            return (string) ($row['label'] ?? 'Department');
        }
        $row = $this->fetchOne("SELECT display_name AS label, employee_code FROM " . $this->tableName('users') . " WHERE brand_id = ? AND id = ? LIMIT 1", [$brandId, $targetId]);
        $label = (string) ($row['label'] ?? 'Employee');
        if (!empty($row['employee_code'])) {
            $label .= ' · ' . (string) $row['employee_code'];
        }
        return $label;
    }

    protected function closeCurrentShiftAssignments($brandId, string $scope, $targetId, string $newEffectiveFrom, int $excludeRuleId = 0, int $excludeRuleSetId = 0): void
    {
        $rulesTable = $this->orgTable('rules');
        $setsTable = $this->orgTable('rule_sets');
        $where = "rs.brand_id = ? AND rs.scope_type = ? AND rs.status = 'active' AND r.rule_type = 'shift_assignment' AND r.status = 'active' AND (rs.effective_to IS NULL OR rs.effective_to >= ?)";
        $params = [$brandId, $scope, $newEffectiveFrom];
        if ($scope === 'branch') { $where .= ' AND rs.branch_id = ?'; $params[] = $targetId; }
        elseif ($scope === 'department') { $where .= ' AND rs.department_id = ?'; $params[] = $targetId; }
        elseif ($scope === 'employee') { $where .= ' AND rs.user_id = ?'; $params[] = $targetId; }
        else { $where .= ' AND rs.branch_id IS NULL AND rs.department_id IS NULL AND rs.designation_id IS NULL AND rs.user_id IS NULL'; }
        if ($excludeRuleId > 0) { $where .= ' AND r.id <> ?'; $params[] = $excludeRuleId; }
        if ($excludeRuleSetId > 0) { $where .= ' AND rs.id <> ?'; $params[] = $excludeRuleSetId; }

        $rows = $this->fetchAll("SELECT r.id AS rule_id, rs.id AS rule_set_id, rs.effective_from FROM {$rulesTable} r INNER JOIN {$setsTable} rs ON rs.id = r.rule_set_id WHERE {$where}", $params);
        $previousDay = date('Y-m-d', strtotime($newEffectiveFrom . ' -1 day'));
        foreach ($rows as $row) {
            $starts = (string) ($row['effective_from'] ?? '');
            if ($starts !== '' && $starts < $newEffectiveFrom) {
                $this->updateRows($setsTable, ['effective_to' => $previousDay, 'updated_at' => $this->now()], ['id' => (int) $row['rule_set_id'], 'brand_id' => $brandId]);
            } else {
                $this->updateRows($setsTable, ['status' => 'inactive', 'updated_at' => $this->now()], ['id' => (int) $row['rule_set_id'], 'brand_id' => $brandId]);
                $this->updateRows($rulesTable, ['status' => 'inactive', 'updated_at' => $this->now()], ['id' => (int) $row['rule_id'], 'brand_id' => $brandId]);
            }
        }
    }

    protected function shiftIsActivelyAssigned($brandId, int $shiftId): bool
    {
        $today = date('Y-m-d');
        foreach ($this->getShiftScopeAssignments($brandId) as $assignment) {
            $to = (string) ($assignment['effective_to'] ?? '');
            if ((int) ($assignment['shift_id'] ?? 0) === $shiftId
                && strtolower((string) ($assignment['status'] ?? '')) === 'active'
                && strtolower((string) ($assignment['rule_status'] ?? '')) === 'active'
                // Protect current *and scheduled* assignments. Otherwise HR could
                // deactivate a shift today and silently break a future override.
                && ($to === '' || $to >= $today)) {
                return true;
            }
        }
        $legacy = $this->fetchOne(
            "SELECT id FROM hrms_user_shift_assignments
             WHERE brand_id = ? AND shift_id = ? AND status = 'active'
               AND (effective_to IS NULL OR effective_to >= ?)
             LIMIT 1",
            [$brandId, $shiftId, $today]
        );
        return !empty($legacy);
    }

    public function getRecentAuditLogs($brandId, int $limit = 20): array
    {
        $table = $this->orgTable('audit_logs');
        $usersTable = $this->tableName('users');
        $limit = $this->safeLimit($limit, 20, 100);

        return $this->fetchAll(
            "
            SELECT
                a.*,
                u.display_name AS changed_by_name
            FROM {$table} a
            LEFT JOIN {$usersTable} u ON u.id = a.changed_by_user_id
            WHERE a.brand_id = ?
            ORDER BY a.changed_at DESC, a.id DESC
            LIMIT ?
            ",
            [$brandId, $limit]
        );
    }

    public function getOrganizationStats($brandId): array
    {
        $setsTable = $this->orgTable('rule_sets');
        $rulesTable = $this->orgTable('rules');
        $eventsTable = $this->orgTable('calendar_events');
        $profilesTable = $this->orgTable('profiles');

        $sets = $this->fetchOne("SELECT COUNT(*) AS total, SUM(status = 'active') AS active FROM {$setsTable} WHERE brand_id = ?", [$brandId]);
        $rules = $this->fetchOne("SELECT COUNT(*) AS total, SUM(status = 'active') AS active FROM {$rulesTable} WHERE brand_id = ?", [$brandId]);
        $events = $this->fetchOne("SELECT COUNT(*) AS total, SUM(status = 'active') AS active FROM {$eventsTable} WHERE brand_id = ?", [$brandId]);
        $profiles = $this->fetchOne("SELECT COUNT(*) AS total, SUM(status = 'active') AS active FROM {$profilesTable} WHERE brand_id = ?", [$brandId]);

        return [
            'rule_sets_total' => (int) ($sets['total'] ?? 0),
            'rule_sets_active' => (int) ($sets['active'] ?? 0),
            'rules_total' => (int) ($rules['total'] ?? 0),
            'rules_active' => (int) ($rules['active'] ?? 0),
            'events_total' => (int) ($events['total'] ?? 0),
            'events_active' => (int) ($events['active'] ?? 0),
            'profiles_total' => (int) ($profiles['total'] ?? 0),
            'profiles_active' => (int) ($profiles['active'] ?? 0),
        ];
    }


    /**
     * Resolve the active organization rule context for one employee/date.
     * This is used by attendance calculation so DB rules become the source of truth.
     */
    public function getAttendanceRuleContext($brandId, int $userId, string $date, array $userContext = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $userId = (int) $userId;
        $date = $this->validDateOrToday($date);

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0) {
            return [
                'user' => [],
                'rule_sets' => [],
                'rules_by_type' => [],
                'profile' => [],
                'calendar' => ['status' => 'working_day', 'source' => 'default'],
            ];
        }

        $user = !empty($userContext) ? $userContext : $this->getUserForRuleContext($brandId, $userId);

        if (empty($user)) {
            return [
                'user' => [],
                'rule_sets' => [],
                'rules_by_type' => [],
                'profile' => [],
                'calendar' => ['status' => 'working_day', 'source' => 'default'],
            ];
        }

        $user['id'] = (int) ($user['id'] ?? $userId);
        $user['brand_id'] = \App\Services\HRMS\FactorOrganizationKey::id($user['brand_id'] ?? $brandId);
        $user['branch_id'] = \App\Services\HRMS\FactorOrganizationKey::id($user['branch_id'] ?? '');
        $user['department_id'] = (int) ($user['department_id'] ?? 0);
        $user['designation_id'] = (int) ($user['designation_id'] ?? 0);

        $ruleSets = $this->getActiveRuleSetsForEmployeeDate($brandId, $user, $date);
        $rulesByType = $this->getActiveRulesByTypeForRuleSets($brandId, $ruleSets);
        $profile = $this->getActiveEmployeeAttendanceProfileForDate($brandId, $userId, $date);
        $calendar = $this->getCalendarStatusForEmployeeDate($brandId, $user, $date, $rulesByType['weekly_off_policy']['config'] ?? []);

        return [
            'user' => $user,
            'rule_sets' => $ruleSets,
            'rules_by_type' => $rulesByType,
            'profile' => $profile,
            'calendar' => $calendar,
        ];
    }

    /**
     * Human-readable snapshot of what Attendance will use for one employee/date.
     * This intentionally exposes the resolved source so HR can verify inheritance
     * during setup and live testing instead of guessing which rule won.
     */
    public function getEffectiveAttendanceSetup($brandId, int $userId, string $date): array
    {
        $date = $this->validDateOrToday($date);
        $user = $this->getUserForRuleContext($brandId, $userId);
        if (empty($user)) {
            return [];
        }

        $context = $this->getAttendanceRuleContext($brandId, $userId, $date, $user);
        $rules = is_array($context['rules_by_type'] ?? null) ? $context['rules_by_type'] : [];

        $shift = $this->getResolvedShiftForEmployeeDate($brandId, $userId, $date, $user, $context);

        $attendanceRule = $rules['attendance_policy'] ?? [];
        $weeklyOffRule = $rules['weekly_off_policy'] ?? [];
        $leaveRule = $rules['leave_cl_policy'] ?? [];
        $overtimeRule = $rules['overtime_policy'] ?? [];
        $legacyShiftRule = $rules['shift_policy'] ?? [];
        $legacyCompanyRule = $rules['company_policy'] ?? [];
        $profile = is_array($context['profile'] ?? null) ? $context['profile'] : [];

        $attendanceConfig = is_array($attendanceRule['config'] ?? null) ? $attendanceRule['config'] : [];
        $legacyShiftConfig = is_array($legacyShiftRule['config'] ?? null) ? $legacyShiftRule['config'] : [];
        $legacyCompanyConfig = is_array($legacyCompanyRule['config'] ?? null) ? $legacyCompanyRule['config'] : [];
        $standardAttendanceFallback = \App\Services\HRMS\Attendance\AttendanceStandardPolicies::attendance();
        $resolvedAttendanceConfig = [
            'early_exit_grace_minutes' => max(0, min(1440, (int) ($attendanceConfig['early_exit_grace_minutes'] ?? 0))),
            'grace_minutes' => array_key_exists('grace_minutes', $attendanceConfig)
                ? (int) $attendanceConfig['grace_minutes']
                : (isset($shift['grace_minutes']) ? (int) $shift['grace_minutes']
                    : (isset($legacyShiftConfig['grace_minutes']) ? (int) $legacyShiftConfig['grace_minutes']
                        : (int) ($legacyCompanyConfig['grace_minutes'] ?? $standardAttendanceFallback['grace_minutes']))),
            'minimum_full_day_minutes' => array_key_exists('minimum_full_day_minutes', $attendanceConfig)
                ? (int) $attendanceConfig['minimum_full_day_minutes']
                : (isset($shift['min_work_minutes']) ? (int) $shift['min_work_minutes']
                    : (isset($legacyShiftConfig['minimum_full_day_minutes']) ? (int) $legacyShiftConfig['minimum_full_day_minutes']
                        : (int) ($legacyCompanyConfig['full_day_minimum_minutes'] ?? $standardAttendanceFallback['minimum_full_day_minutes']))),
            'minimum_half_day_minutes' => array_key_exists('minimum_half_day_minutes', $attendanceConfig)
                ? (int) $attendanceConfig['minimum_half_day_minutes']
                : (isset($shift['half_day_after_minutes']) ? (int) $shift['half_day_after_minutes']
                    : (isset($legacyShiftConfig['minimum_half_day_minutes']) ? (int) $legacyShiftConfig['minimum_half_day_minutes']
                        : (int) ($legacyCompanyConfig['half_day_minimum_minutes'] ?? $standardAttendanceFallback['minimum_half_day_minutes']))),
            'auto_mark_absent' => array_key_exists('auto_mark_absent', $attendanceConfig)
                ? (!empty($attendanceConfig['auto_mark_absent']) ? 1 : 0)
                : (!array_key_exists('auto_mark_absent', $legacyCompanyConfig) || !empty($legacyCompanyConfig['auto_mark_absent']) ? 1 : 0),
        ];

        $warnings = [];
        if (empty($shift)) {
            $warnings[] = 'No named shift resolves for this employee/date. Configure a Company default shift or a scoped override.';
        } elseif (($shift['assignment_rule_id'] ?? 0) <= 0) {
            $warnings[] = 'This employee is using a legacy direct shift assignment. Attendance Settings scope inheritance can replace it when convenient.';
        }
        foreach ([$attendanceRule, $weeklyOffRule, $leaveRule, $overtimeRule] as $rule) {
            if (($rule['scope_type'] ?? '') === 'designation') {
                $warnings[] = 'A legacy designation-scoped attendance rule is still applying. New Attendance Settings no longer creates designation scopes.';
                break;
            }
        }
        if (!empty($legacyShiftRule)) {
            $warnings[] = 'A legacy Shift Policy exists. It is retained only as a fallback while the module moves to named Shift assignments.';
        }
        if (!empty($legacyCompanyRule)) {
            $warnings[] = 'A legacy Company Workday rule exists. It is retained only as a compatibility fallback.';
        }

        $profileType = strtolower(trim((string) ($profile['profile_type'] ?? '')));
        $profileConfig = is_array($profile['config'] ?? null) ? $profile['config'] : [];
        $evidencePolicy = \App\Services\HRMS\Attendance\SelfAttendanceEvidencePolicy::resolve($profileConfig);
        $specialProfileActive = in_array($profileType, ['field_work', 'field', 'mobile', 'out_of_office', 'remote', 'work_from_home', 'wfh', 'hybrid', 'flexible'], true);
        $regularProfileActive = $profileType === 'regular' && !empty($profile);
        $attendanceMode = 'office';
        $modeSource = 'default_office';
        if (in_array($profileType, ['field_work', 'field', 'mobile', 'out_of_office'], true)) {
            $attendanceMode = 'field';
            $modeSource = 'employee_profile';
        } elseif (in_array($profileType, ['remote', 'work_from_home', 'wfh'], true)) {
            $attendanceMode = 'remote';
            $modeSource = 'employee_profile';
        } elseif (in_array($profileType, ['hybrid', 'flexible'], true)) {
            $attendanceMode = 'hybrid';
            $modeSource = 'employee_profile';
        } elseif ($regularProfileActive) {
            $attendanceMode = 'office';
            $modeSource = 'employee_profile';
        }
        $needsConfiguration = empty($shift);
        if ($needsConfiguration) {
            $warnings[] = 'No shift resolves for this employee on the selected date.';
        }

        return [
            'date' => $date,
            'attendance_mode' => $attendanceMode,
            'mode_source' => $modeSource,
            'needs_configuration' => $needsConfiguration,
            'employee' => [
                'id' => (int) ($user['id'] ?? 0),
                'employee_code' => (string) ($user['employee_code'] ?? ''),
                'display_name' => (string) ($user['display_name'] ?? ''),
                'status' => (string) ($user['status'] ?? ''),
                'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($user['branch_id'] ?? ''),
                'department_id' => (int) ($user['department_id'] ?? 0),
                'designation_id' => (int) ($user['designation_id'] ?? 0),
            ],
            'shift' => [
                'assigned' => !empty($shift),
                'id' => (int) ($shift['id'] ?? 0),
                'name' => (string) ($shift['shift_name'] ?? ''),
                'code' => (string) ($shift['shift_code'] ?? ''),
                'start_time' => (string) ($shift['start_time'] ?? ''),
                'end_time' => (string) ($shift['end_time'] ?? ''),
                'is_overnight' => !empty($shift['is_overnight']),
                'effective_from' => (string) ($shift['effective_from'] ?? ''),
                'effective_to' => (string) ($shift['effective_to'] ?? ''),
                'source' => !empty($shift) ? (string) ($shift['assignment_source'] ?? 'Assigned shift') : 'Not assigned',
                'source_scope' => !empty($shift) ? (string) ($shift['assignment_scope'] ?? '') : '',
                'source_name' => !empty($shift) ? (string) ($shift['assignment_rule_set_name'] ?? '') : '',
            ],
            'attendance_policy' => array_merge(
                $this->effectiveRuleSummary($attendanceRule, [
                    'grace_minutes', 'minimum_full_day_minutes', 'minimum_half_day_minutes', 'auto_mark_absent',
                    'repeat_punch_seconds', 'break_calculation', 'paid_break_minutes', 'missing_punch_handling',
                ]),
                ['config' => $resolvedAttendanceConfig]
            ),
            'weekly_off_policy' => $this->effectiveRuleSummary($weeklyOffRule, [
                'primary_weekly_off', 'saturday_rule', 'paid_weekly_off', 'weekly_offs',
            ]),
            'leave_policy' => $this->effectiveRuleSummary($leaveRule, []),
            'overtime_policy' => $this->effectiveRuleSummary($overtimeRule, [
                'overtime_enabled', 'minimum_overtime_minutes', 'rounding_interval_minutes', 'rounding_method',
                'max_overtime_minutes_per_day', 'hourly_multiplier', 'full_day_min_minutes', 'full_day_multiplier',
            ]),
            'special_profile' => [
                'active' => $specialProfileActive || $regularProfileActive,
                'id' => (int) ($profile['id'] ?? 0),
                'name' => ($specialProfileActive || $regularProfileActive) ? (string) ($profile['profile_name'] ?? '') : '',
                'type' => ($specialProfileActive || $regularProfileActive) ? $profileType : '',
                'effective_from' => (string) ($profile['effective_from'] ?? ''),
                'effective_to' => (string) ($profile['effective_to'] ?? ''),
                'notes' => (string) ($profile['notes'] ?? ''),
                'preset_id' => (int) ($profileConfig['preset_id'] ?? 0),
                'multiple_sessions' => \App\Services\HRMS\Attendance\SelfAttendanceEvidencePolicy::enabled($profileConfig['v2_multiple_sessions'] ?? false),
                'evidence_enabled' => \App\Services\HRMS\Attendance\SelfAttendanceEvidencePolicy::enabled($profileConfig['v2_evidence_enabled'] ?? false)
                    || !empty($evidencePolicy['location_required'])
                    || !empty($evidencePolicy['live_photo_required']),
                'location_required' => $evidencePolicy['location_required'],
                'live_photo_required' => $evidencePolicy['live_photo_required'],
                'check_in_photo_required' => $evidencePolicy['check_in_photo_required'],
                'check_out_photo_required' => $evidencePolicy['check_out_photo_required'],
                'maximum_accuracy_meters' => $evidencePolicy['maximum_accuracy_meters'],
                'requires_manager_review' => !empty($profileConfig['requires_manager_review']),
                'allow_remote_without_request' => !empty($profileConfig['allow_remote_without_request']),
            ],
            'calendar' => is_array($context['calendar'] ?? null) ? $context['calendar'] : ['status' => 'working_day', 'source' => 'default'],
            'warnings' => array_values(array_unique($warnings)),
        ];
    }

    protected function effectiveRuleSummary(array $rule, array $keys): array
    {
        if (empty($rule)) {
            return [
                'configured' => false,
                'rule_id' => 0,
                'name' => '',
                'scope' => 'default',
                'scope_name' => 'System default',
                'config' => [],
            ];
        }

        $config = is_array($rule['config'] ?? null) ? $rule['config'] : [];
        if (!empty($keys)) {
            $selected = [];
            foreach ($keys as $key) {
                if (array_key_exists($key, $config)) {
                    $selected[$key] = $config[$key];
                }
            }
            $config = $selected;
        }

        return [
            'configured' => true,
            'rule_id' => (int) ($rule['id'] ?? 0),
            'name' => (string) ($rule['rule_name'] ?? ''),
            'scope' => (string) ($rule['scope_type'] ?? 'company'),
            'scope_name' => (string) ($rule['rule_set_name'] ?? ''),
            'config' => $config,
        ];
    }

    /**
     * Resolve one leave type from the effective Attendance Settings rule.
     * `leave_cl_policy` is retained as the persisted rule_type for backward
     * compatibility, but now represents the complete Leave Policy surface.
     */
    public function getLeavePolicyForEmployeeDate($brandId, int $userId, string $date, string $leaveType, array $userContext = []): array
    {
        $leaveType = strtolower(trim($leaveType));
        $defaults = $this->defaultLeavePolicies();
        if (!isset($defaults[$leaveType])) {
            // Company leave types are first-class: resolved from the company's active definition.
            $custom = $this->getActiveCustomLeaveTypes($brandId, $date);
            if (isset($custom[$leaveType])) {
                return $custom[$leaveType];
            }
        }
        $fallback = $defaults[$leaveType] ?? [
            'leave_type' => $leaveType,
            'label' => ucwords(str_replace('_', ' ', $leaveType)),
            'enabled' => 0,
            'is_paid' => 0,
            'balance_required' => 0,
            'annual_entitlement' => 0.0,
            'monthly_accrual' => 0.0,
            'carry_forward' => 0,
            'max_carry_forward' => 0.0,
            'lop_after_exhaustion' => 1,
            'allow_half_day' => 0,
            'requires_approval' => 1,
            'source' => 'default',
        ];

        $ctx = $this->getAttendanceRuleContext($brandId, $userId, $date, $userContext);
        $rule = $ctx['rules_by_type']['leave_cl_policy'] ?? [];
        $config = is_array($rule['config'] ?? null) ? $rule['config'] : [];
        if (empty($config)) {
            $fallback['rule_id'] = 0;
            $fallback['rule_name'] = '';
            $fallback['rule_set_id'] = 0;
            return $fallback;
        }

        // Legacy CL-only settings map into the Casual Leave policy until the
        // administrator saves the new multi-leave form.
        if ($leaveType === 'casual_leave') {
            if (!array_key_exists('casual_leave_annual_entitlement', $config) && array_key_exists('cl_per_year', $config)) {
                $config['casual_leave_annual_entitlement'] = $config['cl_per_year'];
            }
            if (!array_key_exists('casual_leave_lop_after_exhaustion', $config) && array_key_exists('lop_after_cl_exhausted', $config)) {
                $config['casual_leave_lop_after_exhaustion'] = $config['lop_after_cl_exhausted'];
            }
            if (!array_key_exists('casual_leave_monthly_accrual', $config) && array_key_exists('cl_per_month', $config)) {
                $config['casual_leave_monthly_accrual'] = $config['cl_per_month'];
            }
            if (!array_key_exists('casual_leave_carry_forward', $config) && array_key_exists('carry_forward', $config)) {
                $config['casual_leave_carry_forward'] = $config['carry_forward'];
            }
            if (!array_key_exists('casual_leave_max_carry_forward', $config) && array_key_exists('max_carry_forward', $config)) {
                $config['casual_leave_max_carry_forward'] = $config['max_carry_forward'];
            }
            if (!array_key_exists('casual_leave_lop_after_exhaustion', $config) && array_key_exists('lop_after_exhausted', $config)) {
                $config['casual_leave_lop_after_exhaustion'] = $config['lop_after_exhausted'];
            }
        }

        $prefix = $leaveType . '_';
        $policy = $fallback;
        $map = [
            'enabled' => 'enabled',
            'is_paid' => 'is_paid',
            'balance_required' => 'balance_required',
            'annual_entitlement' => 'annual_entitlement',
            'monthly_accrual' => 'monthly_accrual',
            'carry_forward' => 'carry_forward',
            'max_carry_forward' => 'max_carry_forward',
            'lop_after_exhaustion' => 'lop_after_exhaustion',
            'allow_half_day' => 'allow_half_day',
            'requires_approval' => 'requires_approval',
            'max_request_days' => 'max_request_days',
            'max_monthly_days' => 'max_monthly_days',
            'max_consecutive_days' => 'max_consecutive_days',
            'minimum_notice_days' => 'minimum_notice_days',
            'maximum_retroactive_days' => 'maximum_retroactive_days',
        ];
        foreach ($map as $target => $suffix) {
            $key = $prefix . $suffix;
            if (!array_key_exists($key, $config)) {
                continue;
            }
            if (in_array($target, ['annual_entitlement', 'monthly_accrual', 'max_carry_forward', 'max_request_days', 'max_monthly_days', 'max_consecutive_days', 'minimum_notice_days', 'maximum_retroactive_days'], true)) {
                $policy[$target] = max(0.0, (float) $config[$key]);
            } else {
                $policy[$target] = !empty($config[$key]) ? 1 : 0;
            }
        }

        // Unpaid leave can never accidentally become a paid balance-bearing type.
        if ($leaveType === 'unpaid_leave') {
            $policy['is_paid'] = 0;
            $policy['balance_required'] = 0;
            $policy['annual_entitlement'] = 0.0;
            $policy['monthly_accrual'] = 0.0;
            $policy['carry_forward'] = 0;
            $policy['max_carry_forward'] = 0.0;
            $policy['lop_after_exhaustion'] = 1;
        }

        $policy['source'] = 'attendance_settings';
        $policy['rule_id'] = (int) ($rule['id'] ?? 0);
        $policy['rule_name'] = (string) ($rule['rule_name'] ?? '');
        $policy['rule_set_id'] = (int) ($rule['rule_set_id'] ?? 0);
        return $policy;
    }

    public function getAllLeavePoliciesForEmployeeDate($brandId, int $userId, string $date, array $userContext = []): array
    {
        $out = [];
        foreach (array_keys($this->defaultLeavePolicies()) as $leaveType) {
            $out[$leaveType] = $this->getLeavePolicyForEmployeeDate($brandId, $userId, $date, $leaveType, $userContext);
        }
        foreach ($this->getActiveCustomLeaveTypes($brandId, $date) as $leaveType => $policy) {
            $out[$leaveType] = $policy;
        }
        return $out;
    }

    /**
     * Resolve the effective OT rule once so Requests, Workbench and Payroll
     * reconciliation all share the exact same policy semantics.
     */
    public function getOvertimePolicyForEmployeeDate($brandId, int $userId, string $date, array $userContext = []): array
    {
        $defaults = \App\Services\HRMS\Attendance\AttendanceStandardPolicies::overtime();
        $ctx = $this->getAttendanceRuleContext($brandId, $userId, $date, $userContext);
        $rule = $ctx['rules_by_type']['overtime_policy'] ?? [];
        $config = self::normalizeOvertimePolicyConfig(is_array($rule['config'] ?? null) ? $rule['config'] : []);
        $policy = $defaults;
        foreach ($defaults as $key => $default) {
            if ($key === 'source' || !array_key_exists($key, $config)) {
                continue;
            }
            if (in_array($key, ['hourly_multiplier', 'full_day_multiplier'], true)) {
                $policy[$key] = max(1.0, (float) $config[$key]);
            } elseif ($key === 'rounding_method') {
                $value = strtolower(trim((string) $config[$key]));
                $policy[$key] = in_array($value, ['down', 'nearest', 'up'], true) ? $value : 'down';
            } else {
                $policy[$key] = is_numeric($default) && !in_array($key, ['overtime_enabled','full_day_allow_week_off','full_day_allow_holiday','retroactive_requests_allowed','requires_approval'], true)
                    ? max(0, (int) $config[$key])
                    : (!empty($config[$key]) ? 1 : 0);
            }
        }
        $policy['requires_approval'] = 1; // governance is mandatory by design
        $policy['source'] = !empty($config) ? 'attendance_settings' : 'default';
        $policy['rule_id'] = (int) ($rule['id'] ?? 0);
        $policy['rule_name'] = (string) ($rule['rule_name'] ?? '');
        $policy['calendar_status'] = (string) ($ctx['calendar']['status'] ?? 'working_day');
        // Keep overtime_after_minutes for raw detection threshold when configured.
        if (array_key_exists('overtime_after_minutes', $config)) {
            $policy['overtime_after_minutes'] = max(0, (int) $config['overtime_after_minutes']);
        }
        return $policy;
    }

    /**
     * Canonical OT Settings keys with legacy aliases.
     * Single contract for raw detection and Workbench payable OT.
     */
    public static function normalizeOvertimePolicyConfig(array $config): array
    {
        if (!array_key_exists('minimum_overtime_minutes', $config) && array_key_exists('minimum_ot_minutes', $config)) {
            $config['minimum_overtime_minutes'] = $config['minimum_ot_minutes'];
        }
        if (!array_key_exists('rounding_interval_minutes', $config) && array_key_exists('rounding_minutes', $config)) {
            $config['rounding_interval_minutes'] = $config['rounding_minutes'];
        }
        if (!array_key_exists('overtime_enabled', $config) && array_key_exists('enabled', $config)) {
            $config['overtime_enabled'] = $config['enabled'];
        }
        return $config;
    }

    private function defaultLeavePolicies(): array
    {
        return \App\Services\HRMS\Attendance\AttendanceStandardPolicies::leaves();
    }

    public function getCalendarStatusForEmployeeDate($brandId, array $user, string $date, array $weeklyOffConfig = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $date = $this->validDateOrToday($date);
        $branchId = \App\Services\HRMS\FactorOrganizationKey::id($user['branch_id'] ?? '');
        $departmentId = (int) ($user['department_id'] ?? 0);

        $event = $this->findCalendarEventForDate($brandId, $date, $branchId, $departmentId);

        if (!empty($event)) {
            $eventType = (string) ($event['event_type'] ?? 'holiday');

            // Only authoritative non-working event types change attendance automatically.
            // Optional/restricted holidays and company events remain reference events until
            // an employee-specific selection/request explicitly makes them non-working.
            if ($eventType === 'holiday' || $eventType === 'weekly_off') {
                return [
                    'status' => $eventType === 'weekly_off' ? 'week_off' : 'holiday',
                    'source' => 'calendar_event',
                    'event' => $event,
                    'is_paid' => (int) ($event['is_paid'] ?? 1),
                ];
            }

            // Reference events must not cancel a scheduled weekly off.
        }

        if ($this->isWeeklyOffByPolicy($date, $weeklyOffConfig)) {
            return [
                'status' => 'week_off',
                'source' => 'weekly_off_policy',
                'event' => [],
                'is_paid' => array_key_exists('paid_weekly_off', $weeklyOffConfig)
                    ? (!empty($weeklyOffConfig['paid_weekly_off']) ? 1 : 0)
                    : 1,
            ];
        }

        return [
            'status' => 'working_day',
            'source' => empty($event) ? 'default' : 'calendar_reference_event',
            'event' => $event ?: [],
            'is_paid' => 0,
        ];
    }

    protected function getUserForRuleContext($brandId, int $userId): array
    {
        $table = $this->tableName('users');

        return $this->fetchOne(
            "
            SELECT id, brand_id, branch_id, department_id, designation_id, user_type, employee_code, display_name, status, work_email, grid_id
            FROM {$table}
            WHERE brand_id = ?
              AND id = ?
            LIMIT 1
            ",
            [$brandId, $userId]
        );
    }

    protected function getActiveRuleSetsForEmployeeDate($brandId, array $user, string $date): array
    {
        $table = $this->orgTable('rule_sets');
        $branchId = \App\Services\HRMS\FactorOrganizationKey::id($user['branch_id'] ?? '');
        $departmentId = (int) ($user['department_id'] ?? 0);
        $designationId = (int) ($user['designation_id'] ?? 0);
        $userId = (int) ($user['id'] ?? 0);

        /*
         * Attendance uses deterministic scope inheritance. Numeric priority is
         * deliberately ignored so a company rule cannot accidentally override
         * an employee/department rule merely because somebody entered a larger
         * priority number in the legacy Organization Rules UI.
         *
         * Designation remains as a compatibility-only tier for already-saved
         * data. The Attendance Settings UI no longer creates designation scopes.
         */
        return $this->fetchAll(
            "
            SELECT *
            FROM {$table}
            WHERE brand_id = ?
              AND status = 'active'
              AND effective_from <= ?
              AND (effective_to IS NULL OR effective_to >= ?)
              AND (
                    scope_type = 'company'
                 OR (scope_type = 'branch' AND branch_id = ?)
                 OR (scope_type = 'department' AND department_id = ?)
                 OR (scope_type = 'designation' AND designation_id = ?)
                 OR (scope_type = 'employee' AND user_id = ?)
              )
            ORDER BY
                FIELD(scope_type, 'employee', 'designation', 'department', 'branch', 'company') ASC,
                effective_from DESC,
                id DESC
            ",
            [$brandId, $date, $date, $branchId, $departmentId, $designationId, $userId]
        );
    }

    protected function getActiveRulesByTypeForRuleSets($brandId, array $ruleSets): array
    {
        if (empty($ruleSets)) {
            return [];
        }

        $ids = [];
        foreach ($ruleSets as $ruleSet) {
            $id = (int) ($ruleSet['id'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        if (empty($ids)) {
            return [];
        }

        $rulesTable = $this->orgTable('rules');
        $setsTable = $this->orgTable('rule_sets');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $params = array_merge([$brandId], $ids);

        $rows = $this->fetchAll(
            "
            SELECT
                r.*,
                rs.rule_set_name,
                rs.rule_set_code,
                rs.scope_type,
                rs.priority,
                rs.effective_from,
                rs.effective_to
            FROM {$rulesTable} r
            INNER JOIN {$setsTable} rs
                ON rs.id = r.rule_set_id
            WHERE r.brand_id = ?
              AND r.status = 'active'
              AND r.rule_set_id IN ({$placeholders})
            ORDER BY
                FIELD(rs.scope_type, 'employee', 'designation', 'department', 'branch', 'company') ASC,
                r.rule_type ASC,
                rs.effective_from DESC,
                r.id DESC
            ",
            $params
        );

        $rulesByType = [];

        foreach ($rows as $row) {
            $type = (string) ($row['rule_type'] ?? '');
            if ($type === '' || isset($rulesByType[$type])) {
                continue;
            }

            $row['config'] = $this->decodeJson($row['config_json'] ?? '{}');
            $rulesByType[$type] = $row;
        }

        return $rulesByType;
    }

    protected function getActiveEmployeeAttendanceProfileForDate($brandId, int $userId, string $date): array
    {
        $table = $this->orgTable('profiles');

        $row = $this->fetchOne(
            "
            SELECT *
            FROM {$table}
            WHERE brand_id = ?
              AND user_id = ?
              AND status = 'active'
              AND effective_from <= ?
              AND (effective_to IS NULL OR effective_to >= ?)
            ORDER BY effective_from DESC, id DESC
            LIMIT 1
            ",
            [$brandId, $userId, $date, $date]
        );

        if (!empty($row)) {
            $row['config'] = $this->decodeJson($row['config_json'] ?? '{}');
        }

        return $row;
    }

    /**
     * Load this brand's calendar once so payroll readiness does not query
     * every employee-day separately. Matching stays identical to the single-date query.
     */
    public function primeBrandCalendar($brandId): void
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if ($brandId === '' || isset(self::$calendarPool[$brandId])) {
            return;
        }
        $table = $this->orgTable('calendar_events');
        self::$calendarPool[$brandId] = $this->fetchAll(
            "SELECT * FROM {$table} WHERE brand_id = ? AND status = 'active' AND visibility <> 'hr_admin'",
            array($brandId)
        );
    }

    /**
     * Holiday / week-off status for one payroll evidence day.
     * Reuses one rule resolution across a stable month, and falls back to the
     * date-specific resolver when a rule or profile changes inside the window.
     */
    public function payrollEvidenceCalendar($brandId, array $user, string $date, string $rangeStart, string $rangeEnd): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $userId = (int) ($user['id'] ?? 0);
        $key = $brandId . '|' . $userId . '|' . $rangeStart . '|' . $rangeEnd;
        if (!isset(self::$evidenceContext[$key])) {
            $context = $this->getAttendanceRuleContext($brandId, $userId, $rangeStart, $user);
            self::$evidenceContext[$key] = array(
                'stable' => $this->attendanceContextCovers($brandId, $user, $context, $rangeStart, $rangeEnd),
                'context' => $context,
            );
        }
        $stored = self::$evidenceContext[$key];
        if (empty($stored['stable'])) {
            $context = $this->getAttendanceRuleContext($brandId, $userId, $date, $user);
            return is_array($context['calendar'] ?? null) ? $context['calendar'] : array('status' => 'working_day');
        }
        $weekly = $stored['context']['rules_by_type']['weekly_off_policy']['config'] ?? array();
        if (!is_array($weekly)) {
            $weekly = array();
        }
        return $this->getCalendarStatusForEmployeeDate($brandId, $user, $date, $weekly);
    }

    private function attendanceContextCovers($brandId, array $user, array $context, string $from, string $to): bool
    {
        foreach ($context['rule_sets'] ?? array() as $set) {
            $end = $set['effective_to'] ?? null;
            if ($end !== null && $end !== '' && $end < $to) {
                return false;
            }
        }
        $profile = is_array($context['profile'] ?? null) ? $context['profile'] : array();
        if ($profile) {
            $end = $profile['effective_to'] ?? null;
            if ($end !== null && $end !== '' && $end < $to) {
                return false;
            }
        }
        $branchId = \App\Services\HRMS\FactorOrganizationKey::id($user['branch_id'] ?? '');
        $departmentId = (int) ($user['department_id'] ?? 0);
        $designationId = (int) ($user['designation_id'] ?? 0);
        $userId = (int) ($user['id'] ?? 0);
        $ruleTable = $this->orgTable('rule_sets');
        $laterRules = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM {$ruleTable}
             WHERE brand_id = ? AND status = 'active'
               AND effective_from > ? AND effective_from <= ?
               AND (
                    scope_type = 'company'
                 OR (scope_type = 'branch' AND branch_id = ?)
                 OR (scope_type = 'department' AND department_id = ?)
                 OR (scope_type = 'designation' AND designation_id = ?)
                 OR (scope_type = 'employee' AND user_id = ?)
               )",
            array($brandId, $from, $to, $branchId, $departmentId, $designationId, $userId)
        );
        if ((int) ($laterRules['total'] ?? 0) > 0) {
            return false;
        }
        $profileTable = $this->orgTable('profiles');
        $laterProfile = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM {$profileTable}
             WHERE brand_id = ? AND user_id = ? AND status = 'active'
               AND effective_from > ? AND effective_from <= ?",
            array($brandId, $userId, $from, $to)
        );
        return (int) ($laterProfile['total'] ?? 0) === 0;
    }

    protected function findCalendarEventForDate($brandId, string $date, $branchId, int $departmentId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (isset(self::$calendarPool[$brandId])) {
            return $this->matchPrimedCalendarEvent(self::$calendarPool[$brandId], $date, $branchId, $departmentId);
        }
        $table = $this->orgTable('calendar_events');
        $monthDay = date('m-d', strtotime($date));
        $day = (int) date('j', strtotime($date));

        return $this->fetchOne(
            "
            SELECT *
            FROM {$table}
            WHERE brand_id = ?
              AND status = 'active'
              AND visibility <> 'hr_admin'
              AND (
                    event_date = ?
                 OR (recurring_type = 'yearly' AND DATE_FORMAT(event_date, '%m-%d') = ?)
                 OR (recurring_type = 'monthly' AND DAY(event_date) = ?)
              )
              AND (branch_id IS NULL OR branch_id = ?)
              AND (department_id IS NULL OR department_id = ?)
            ORDER BY
                branch_id IS NOT NULL DESC,
                department_id IS NOT NULL DESC,
                FIELD(event_type, 'holiday', 'weekly_off', 'optional_holiday', 'restricted_holiday', 'company_event') ASC,
                id DESC
            LIMIT 1
            ",
            [$brandId, $date, $monthDay, $day, $branchId, $departmentId]
        );
    }

    private function matchPrimedCalendarEvent(array $events, string $date, $branchId, int $departmentId): array
    {
        $monthDay = date('m-d', strtotime($date));
        $day = (int) date('j', strtotime($date));
        $branchId = \App\Services\HRMS\FactorOrganizationKey::id($branchId);
        $candidates = array();
        foreach ($events as $event) {
            if (!is_array($event)) {
                continue;
            }
            $eventDate = (string) ($event['event_date'] ?? '');
            $recurring = (string) ($event['recurring_type'] ?? '');
            $matchesDate = $eventDate === $date
                || ($recurring === 'yearly' && $eventDate !== '' && date('m-d', strtotime($eventDate)) === $monthDay)
                || ($recurring === 'monthly' && $eventDate !== '' && (int) date('j', strtotime($eventDate)) === $day);
            if (!$matchesDate) {
                continue;
            }
            $eventBranch = $event['branch_id'] ?? null;
            if ($eventBranch !== null && $eventBranch !== '' && \App\Services\HRMS\FactorOrganizationKey::id($eventBranch) !== $branchId) {
                continue;
            }
            $eventDepartment = $event['department_id'] ?? null;
            if ($eventDepartment !== null && $eventDepartment !== '' && (int) $eventDepartment !== $departmentId) {
                continue;
            }
            $candidates[] = $event;
        }
        if (!$candidates) {
            return array();
        }
        $typeOrder = array('holiday' => 0, 'weekly_off' => 1, 'optional_holiday' => 2, 'restricted_holiday' => 3, 'company_event' => 4);
        usort($candidates, static function ($left, $right) use ($typeOrder) {
            $leftBranch = ($left['branch_id'] ?? null) !== null && $left['branch_id'] !== '' ? 1 : 0;
            $rightBranch = ($right['branch_id'] ?? null) !== null && $right['branch_id'] !== '' ? 1 : 0;
            if ($leftBranch !== $rightBranch) {
                return $rightBranch - $leftBranch;
            }
            $leftDepartment = ($left['department_id'] ?? null) !== null && $left['department_id'] !== '' ? 1 : 0;
            $rightDepartment = ($right['department_id'] ?? null) !== null && $right['department_id'] !== '' ? 1 : 0;
            if ($leftDepartment !== $rightDepartment) {
                return $rightDepartment - $leftDepartment;
            }
            $leftType = $typeOrder[(string) ($left['event_type'] ?? '')] ?? 9;
            $rightType = $typeOrder[(string) ($right['event_type'] ?? '')] ?? 9;
            if ($leftType !== $rightType) {
                return $leftType - $rightType;
            }
            return ((int) ($right['id'] ?? 0)) - ((int) ($left['id'] ?? 0));
        });
        return $candidates[0];
    }

    protected function isWeeklyOffByPolicy(string $date, array $config): bool
    {
        $dayName = strtolower(date('l', strtotime($date)));
        $weekOfMonth = (int) ceil(((int) date('j', strtotime($date))) / 7);
        $items = $config['weekly_offs'] ?? [];

        // Support the richer weekly_offs[] contract when it exists.
        if (is_array($items) && !empty($items)) {
            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $ruleDay = strtolower(trim((string) ($item['day'] ?? '')));
                if ($ruleDay !== $dayName) {
                    continue;
                }

                $weekRule = $item['week'] ?? 'all';
                if ($weekRule === 'all' || $weekRule === '*' || $weekRule === '' || $weekRule === null) {
                    return true;
                }

                if (is_array($weekRule)) {
                    foreach ($weekRule as $week) {
                        if ((int) $week === $weekOfMonth) {
                            return true;
                        }
                    }
                    continue;
                }

                $parts = explode(',', (string) $weekRule);
                foreach ($parts as $part) {
                    if ((int) trim($part) === $weekOfMonth) {
                        return true;
                    }
                }
            }
        }

        // Backward-compatible support for the current Attendance Settings form.
        $primary = strtolower(trim((string) ($config['primary_weekly_off'] ?? '')));
        if ($primary !== '' && $primary === $dayName) {
            return true;
        }

        if ($dayName === 'saturday') {
            $saturdayRule = strtolower(trim((string) ($config['saturday_rule'] ?? 'none')));
            if ($saturdayRule === 'all') {
                return true;
            }
            if ($saturdayRule === '2_4' && in_array($weekOfMonth, [2, 4], true)) {
                return true;
            }
            if ($saturdayRule === '1_3' && in_array($weekOfMonth, [1, 3], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Save the simplified Attendance settings contract in one operation.
     *
     * The normal Attendance UI no longer exposes rule-set names/codes,
     * numeric priority, designation scope, or generic rule administration.
     * Those persistence details remain behind this compatibility layer so
     * existing data and the rule resolver continue to work unchanged.
     */
    public function saveAttendancePolicyDefinition($brandId, array $data, int $userId): array
    {
        $ruleType = $this->cleanEnum(
            $data['rule_type'] ?? '',
            ['attendance_policy', 'leave_cl_policy', 'overtime_policy', 'weekly_off_policy'],
            ''
        );
        if ($ruleType === '') {
            throw new \RuntimeException('Select a valid Attendance policy type.');
        }

        $scope = $this->cleanEnum(
            $data['scope_type'] ?? 'company',
            ['company', 'branch', 'department'],
            'company'
        );
        $branchId = null;
        $departmentId = null;
        $targetId = 0;
        if ($scope === 'branch') {
            $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($data['branch_id'] ?? null);
            if (!$branchId || !$this->entityBelongsToBrand('branches', $brandId, $branchId)) {
                throw new \RuntimeException('Select a valid branch.');
            }
            $targetId = $branchId;
        } elseif ($scope === 'department') {
            $departmentId = $this->nullablePositiveInt($data['department_id'] ?? null);
            if (!$departmentId || !$this->entityBelongsToBrand('departments', $brandId, $departmentId)) {
                throw new \RuntimeException('Select a valid department.');
            }
            $targetId = $departmentId;
        }

        $effectiveFrom = $this->validDateOrToday($data['effective_from'] ?? null);
        $effectiveTo = $this->nullableDate($data['effective_to'] ?? null);
        if ($effectiveTo !== null && $effectiveTo < $effectiveFrom) {
            throw new \RuntimeException('Effective To cannot be before Effective From.');
        }

        $ruleId = (int) ($data['id'] ?? ($data['rule_id'] ?? 0));
        $ruleSetId = (int) ($data['rule_set_id'] ?? 0);
        $existingRule = $ruleId > 0 ? $this->getRuleById($brandId, $ruleId) : [];
        if ($ruleId > 0 && (empty($existingRule) || (string) ($existingRule['rule_type'] ?? '') !== $ruleType)) {
            throw new \RuntimeException('Attendance policy was not found.');
        }
        if (!empty($existingRule)) {
            $ruleSetId = (int) ($existingRule['rule_set_id'] ?? $ruleSetId);
        }

        // When the simplified UI creates a scope that already has this policy,
        // update the existing policy instead of creating overlapping duplicates.
        if ($ruleId <= 0) {
            $rulesTable = $this->orgTable('rules');
            $setsTable = $this->orgTable('rule_sets');
            $targetSql = '';
            $params = [$brandId, $ruleType, $scope];
            if ($scope === 'branch') {
                $targetSql = ' AND rs.branch_id = ? ';
                $params[] = $branchId;
            } elseif ($scope === 'department') {
                $targetSql = ' AND rs.department_id = ? ';
                $params[] = $departmentId;
            }
            $match = $this->fetchOne(
                "SELECT r.id, r.rule_set_id, r.config_json, r.rule_code\n"
                . "FROM {$rulesTable} r\n"
                . "INNER JOIN {$setsTable} rs ON rs.id = r.rule_set_id\n"
                . "WHERE r.brand_id = ? AND r.rule_type = ? AND rs.scope_type = ?\n"
                . $targetSql
                . " AND r.status <> 'archived' AND rs.status <> 'archived'\n"
                . "ORDER BY r.status = 'active' DESC, rs.effective_from DESC, r.id DESC LIMIT 1",
                $params
            );
            if (!empty($match)) {
                $ruleId = (int) ($match['id'] ?? 0);
                $ruleSetId = (int) ($match['rule_set_id'] ?? 0);
                $existingRule = $this->getRuleById($brandId, $ruleId);
            }
        }

        if ($ruleType === 'weekly_off_policy' && ($existingRule['status'] ?? '') === 'draft') {
            $draftConfig = $this->decodeJson($existingRule['config_json'] ?? '{}');
            if (strpos((string) ($draftConfig['_template_id'] ?? ''), 'weekly_off.') === 0 || !empty($draftConfig['_custom_weekly_draft'])) {
                throw new \RuntimeException('Use Save Draft or Activate in Attendance Settings to manage this weekly-off starter.');
            }
        }

        $targetLabel = $scope === 'company'
            ? 'Company'
            : $this->shiftScopeTargetLabel($brandId, $scope, $targetId);
        $typeLabels = [
            'attendance_policy' => 'Attendance Policy',
            'leave_cl_policy' => 'Leave Policy',
            'overtime_policy' => 'Overtime Policy',
            'weekly_off_policy' => 'Weekly Off',
        ];
        $policyLabel = $typeLabels[$ruleType] ?? 'Attendance Policy';
        $name = $policyLabel . ' · ' . $targetLabel;

        $config = $this->normalizeConfig($data['config'] ?? ($data['config_json'] ?? []));
        $existingConfig = [];
        if (!empty($existingRule)) {
            $existingConfig = $this->decodeJson($existingRule['config_json'] ?? '{}');
        }
        // Preserve compatibility keys that are intentionally no longer exposed.
        $config = array_merge($existingConfig, $config);
        if ($ruleType === 'overtime_policy') {
            $config['requires_approval'] = 1;
        }
        if ($ruleType === 'leave_cl_policy') {
            foreach (['casual_leave', 'sick_leave', 'earned_leave'] as $prefix) {
                if (!array_key_exists($prefix . '_balance_required', $config)) {
                    $config[$prefix . '_balance_required'] = 1;
                }
                if (!array_key_exists($prefix . '_lop_after_exhaustion', $config)) {
                    $config[$prefix . '_lop_after_exhaustion'] = (int) ($prefix === 'casual_leave' ? ($config['lop_after_cl_exhausted'] ?? $config['lop_after_exhausted'] ?? 0) : 0);
                }
                $config[$prefix . '_allow_half_day'] = (int) !empty($config[$prefix . '_allow_half_day'] ?? 1);
                $config[$prefix . '_requires_approval'] = 1;
            }
            $config['unpaid_leave_is_paid'] = 0;
            $config['unpaid_leave_balance_required'] = 0;
            $config['unpaid_leave_lop_after_exhaustion'] = 1;
            $config['unpaid_leave_allow_half_day'] = (int) !empty($config['unpaid_leave_allow_half_day'] ?? 1);
            foreach (\App\Services\HRMS\Attendance\AttendanceStandardPolicies::leaves() as $prefix => $defaults) {
                foreach (['minimum_notice_days', 'maximum_retroactive_days'] as $field) {
                    $key = $prefix . '_' . $field; $value = $config[$key] ?? $defaults[$field];
                    if (!is_numeric($value) || (float) $value < 0 || (float) $value > 366 || (float) $value !== (float) (int) $value) { throw new \InvalidArgumentException('Notice and retrospective windows must be whole days from 0 to 366.'); }
                    $config[$key] = (int) $value;
                }
                foreach (['max_request_days', 'max_monthly_days', 'max_consecutive_days'] as $field) {
                    $key = $prefix . '_' . $field;
                    $value = $config[$key] ?? $defaults[$field];
                    if (!is_numeric($value) || (float) $value < 0.5 || (float) $value > 366 || abs((float) $value * 2 - round((float) $value * 2)) > 0.00001) {
                        throw new \InvalidArgumentException('Leave limits must be between 0.5 and 366 days, in half-day increments.');
                    }
                    $config[$key] = (float) $value;
                }
            }
            $config['unpaid_leave_requires_approval'] = 1;
        }
        if ($ruleType === 'attendance_policy') {
            $fullMinutes = array_key_exists('minimum_full_day_minutes', $config) ? (int) $config['minimum_full_day_minutes'] : null;
            $halfMinutes = array_key_exists('minimum_half_day_minutes', $config) ? (int) $config['minimum_half_day_minutes'] : null;
            foreach (['minimum_full_day_minutes', 'minimum_half_day_minutes'] as $key) {
                if (!array_key_exists($key, $config)) continue;
                $value = $config[$key];
                if (!is_numeric($value) || (float) $value !== (float) (int) $value || (int) $value < 1 || (int) $value > 1440) {
                    throw new \RuntimeException('Working-hour thresholds must be whole minutes from 1 to 1440.');
                }
                $config[$key] = (int) $value;
            }
            if ($fullMinutes !== null && $halfMinutes !== null && $halfMinutes >= $fullMinutes) {
                throw new \RuntimeException('Half-day minimum must be less than the full-day minimum.');
            }
            if (array_key_exists('early_exit_grace_minutes', $config)) {
                $value = $config['early_exit_grace_minutes'];
                if (!is_numeric($value) || (float) $value !== (float) (int) $value || (int) $value < 0 || (int) $value > 1440) {
                    throw new \RuntimeException('Early-exit grace must be whole minutes from 0 to 1440.');
                }
                $config['early_exit_grace_minutes'] = (int) $value;
            }
            if (array_key_exists('repeat_punch_seconds', $config)) {
                $config['repeat_punch_seconds'] = max(0, (int) $config['repeat_punch_seconds']);
            }
            if (array_key_exists('paid_break_minutes', $config)) {
                $config['paid_break_minutes'] = max(0, (int) $config['paid_break_minutes']);
            }
            if (array_key_exists('break_calculation', $config)) {
                $breakMethod = strtolower(trim((string) $config['break_calculation']));
                if ($breakMethod !== 'actual_gaps') {
                    throw new \RuntimeException('Break calculation uses the actual gap between Check Out and the next Check In.');
                }
                $config['break_calculation'] = 'actual_gaps';
            }
            if (array_key_exists('missing_punch_handling', $config) && (string) $config['missing_punch_handling'] !== 'review') {
                throw new \RuntimeException('Missing punches stay in review. HRMS does not invent a Check Out.');
            }
        }

        $existingSet = $ruleSetId > 0 ? $this->getRuleSetById($brandId, $ruleSetId) : [];
        // A policy edit must not move the scope/dates of unrelated legacy rules
        // in the same parent. Keep same-window edits on the existing rule;
        // a later-starting policy is a new independently scoped version.
        $activateDraft = false;
        if ($ruleId > 0 && !empty($existingSet)) {
            $sameScope = (string) ($existingSet['scope_type'] ?? '') === $scope
                && (string) ($existingSet['branch_id'] ?? '') === (string) ($branchId ?? '')
                && (int) ($existingSet['department_id'] ?? 0) === (int) ($departmentId ?? 0);
            $sameWindow = (string) ($existingSet['effective_from'] ?? '') === $effectiveFrom
                && (string) ($existingSet['effective_to'] ?? '') === (string) ($effectiveTo ?? '');
            if ($sameScope && ($existingSet['status'] ?? '') === 'draft' && ($existingRule['status'] ?? '') === 'draft' && $effectiveFrom >= date('Y-m-d')) {
                $siblings = $this->fetchAll('SELECT id FROM ' . $this->orgTable('rules') . ' WHERE brand_id = ? AND rule_set_id = ?', [$brandId, $ruleSetId]);
                if (count($siblings) !== 1 || (int)$siblings[0]['id'] !== $ruleId) throw new \RuntimeException('This draft shares a policy scope. Create a new independent policy instead.');
                $activateDraft = true;
            } elseif (!$sameScope || !$sameWindow) {
                if ($sameScope && $effectiveFrom <= (string) ($existingSet['effective_from'] ?? '')) {
                    throw new \RuntimeException('Use a later Effective From date to create an independent policy version. The existing policy window is preserved.');
                }
                $ruleId = 0;
                $ruleSetId = 0;
                $existingSet = [];
            } elseif (($existingSet['status'] ?? '') !== 'active') {
                $ruleId = 0;
                $ruleSetId = 0;
                $existingSet = [];
            }
        } elseif ($ruleId <= 0) {
            // Never allow the client to attach a new policy to an arbitrary parent.
            $ruleSetId = 0;
        }
        $suffix = date('YmdHis') . '-' . substr(sha1($ruleType . '|' . $scope . '|' . $targetId . '|' . microtime(true)), 0, 6);

        $this->db->begin_transaction();
        try {
            $savedSetId = $ruleSetId > 0 && !$activateDraft ? $ruleSetId : $this->saveRuleSet($brandId, [
                'id' => $ruleSetId,
                'rule_set_code' => $ruleSetId > 0
                    ? (string) ($existingSet['rule_set_code'] ?? '')
                    : $this->makeCode('ATTSET', $ruleType . '-' . $scope . '-' . $targetId . '-' . $suffix),
                'rule_set_name' => $name,
                'scope_type' => $scope,
                'branch_id' => $branchId,
                'department_id' => $departmentId,
                'effective_from' => $effectiveFrom,
                'effective_to' => $effectiveTo,
                'status' => 'active',
                'notes' => 'Managed by simplified Attendance Settings.',
            ], $userId);
            if ($savedSetId <= 0) {
                throw new \RuntimeException('Unable to save Attendance policy scope.');
            }

            $savedRuleId = $this->saveRule($brandId, [
                'id' => $ruleId,
                'rule_set_id' => $savedSetId,
                'rule_type' => $ruleType,
                'rule_code' => $ruleId > 0
                    ? (string) ($existingRule['rule_code'] ?? '')
                    : $this->makeCode('ATTRULE', $ruleType . '-' . $scope . '-' . $targetId . '-' . $suffix),
                'rule_name' => $name,
                'config' => $config,
                'status' => 'active',
                'notes' => 'Managed by simplified Attendance Settings.',
            ], $userId);
            if ($savedRuleId <= 0) {
                throw new \RuntimeException('Unable to save Attendance policy.');
            }

            $this->db->commit();
            return ['rule_id' => $savedRuleId, 'rule_set_id' => $savedSetId];
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function saveRuleSet($brandId, array $data, int $userId): int
    {
        $table = $this->orgTable('rule_sets');
        $id = (int) ($data['id'] ?? 0);
        $now = $this->now();
        $scopeType = $this->cleanEnum($data['scope_type'] ?? 'company', ['company', 'branch', 'department', 'designation', 'employee'], 'company');
        $ruleSetName = $this->safeString($data['rule_set_name'] ?? '');
        $effectiveFrom = $this->validDateOrToday($data['effective_from'] ?? null);
        $effectiveTo = $this->nullableDate($data['effective_to'] ?? null);

        if ($ruleSetName === '' || ($effectiveTo !== null && $effectiveTo < $effectiveFrom)) {
            return 0;
        }

        $branchId = null;
        $departmentId = null;
        $designationId = null;
        $employeeId = null;

        if ($scopeType === 'branch') {
            $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($data['branch_id'] ?? null);
            if (!$branchId || !$this->entityBelongsToBrand('branches', $brandId, $branchId)) {
                return 0;
            }
        } elseif ($scopeType === 'department') {
            $departmentId = $this->nullablePositiveInt($data['department_id'] ?? null);
            if (!$departmentId || !$this->entityBelongsToBrand('departments', $brandId, $departmentId)) {
                return 0;
            }
        } elseif ($scopeType === 'designation') {
            $designationId = $this->nullablePositiveInt($data['designation_id'] ?? null);
            if (!$designationId || !$this->entityBelongsToBrand('designations', $brandId, $designationId)) {
                return 0;
            }
        } elseif ($scopeType === 'employee') {
            $employeeId = $this->nullablePositiveInt($data['user_id'] ?? null);
            if (!$employeeId || !$this->employeeBelongsToBrand($brandId, $employeeId)) {
                return 0;
            }
        }

        $payload = [
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'department_id' => $departmentId,
            'designation_id' => $designationId,
            'user_id' => $employeeId,
            'rule_set_code' => $this->valueOrFallback($data['rule_set_code'] ?? '', $this->makeCode('RULESET', $ruleSetName)),
            'rule_set_name' => $ruleSetName,
            'scope_type' => $scopeType,
            'priority' => max(0, min(1000, (int) ($data['priority'] ?? $this->defaultPriorityForScope($scopeType)))),
            'effective_from' => $effectiveFrom,
            'effective_to' => $effectiveTo,
            'status' => $this->cleanEnum($data['status'] ?? 'active', ['draft', 'active', 'inactive', 'archived'], 'active'),
            'notes' => $this->nullIfEmpty($data['notes'] ?? null),
            'updated_by_user_id' => $userId > 0 ? $userId : null,
        ];

        if ($id > 0) {
            $old = $this->getRuleSetById($brandId, $id);
            if (empty($old)) {
                return 0;
            }
            $ok = $this->updateRows($table, $payload, ['id' => $id, 'brand_id' => $brandId]);
            if ($ok) {
                $this->addRuleAudit($brandId, 'update', ['rule_set_id' => $id, 'old' => $old, 'new' => $payload, 'user_id' => $userId]);
                return $id;
            }
            return 0;
        }

        $payload['created_by_user_id'] = $userId > 0 ? $userId : null;
        $payload['created_at'] = $now;
        $newId = $this->insertRow($table, $payload);

        if ($newId > 0) {
            $this->addRuleAudit($brandId, 'create', ['rule_set_id' => $newId, 'new' => $payload, 'user_id' => $userId]);
        }

        return $newId;
    }

    /** Standard keys and aliases that a company leave type may never reuse. */
    const RESERVED_LEAVE_KEYS = ['casual_leave','sick_leave','earned_leave','unpaid_leave','cl','sl','el','ul','lwp','leave'];

    /** Engine key for a company leave code, e.g. "BIRTHDAY-1" => "birthday_1". */
    public static function leaveTypeKey(string $code): string
    {
        return strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', $code), '_'));
    }

    /**
     * Validate and normalise the editable fields of a company leave type.
     * Shared by draft saves and by revisions of an active leave type.
     *
     * @param mixed $input
     * @return array<string,mixed>
     */
    public function normalizeCustomLeaveConfig($input, string $code): array
    {
        if (!is_array($input)) throw new \RuntimeException('Invalid leave configuration.');
        $allocation = (string) ($input['allocation'] ?? '');
        if (!in_array($allocation, ['annual','monthly','per_event','earned','approval'], true)) throw new \RuntimeException('Choose a valid allocation method.');
        $config = ['leave_code'=>$code,'allocation'=>$allocation,'enabled'=>0,'requires_approval'=>1];
        foreach (['is_paid','carry_forward','allow_half_day','document_required'] as $key) {
            if (!isset($input[$key]) || !in_array($input[$key], [0,1,true,false], true)) throw new \RuntimeException('Invalid leave option.');
            $config[$key] = (int) $input[$key];
        }
        foreach (['entitlement'=>[0,366,0.5],'max_request_days'=>[0.5,366,0.5],'notice_days'=>[0,366,1],'carry_limit'=>[0,366,0.5]] as $key=>$range) {
            $v = $input[$key] ?? null;
            if (!is_numeric($v) || !is_finite((float)$v) || $v<$range[0] || $v>$range[1] || abs((float)$v/$range[2]-round((float)$v/$range[2]))>0.000001) throw new \RuntimeException('Invalid '.str_replace('_',' ',$key).'.');
            $config[$key]=(float)$v;
        }
        if (!$config['carry_forward']) $config['carry_limit']=0;
        return $config;
    }

    /** Empty when the leave type can run through requests, balances, attendance and payroll. */
    public function customLeaveSupportError(array $config): string
    {
        $allocation = (string) ($config['allocation'] ?? '');
        $entitlement = (float) ($config['entitlement'] ?? 0);
        $paid = !empty($config['is_paid']);
        if ($allocation === 'earned') {
            return 'Earned-balance leave such as compensatory off needs credits from approved extra work, which is not supported yet. Keep it as a draft.';
        }
        if ($paid && in_array($allocation, ['annual','monthly'], true) && $entitlement <= 0) {
            return 'Enter a yearly entitlement greater than zero before activating a balance-based paid leave type.';
        }
        if ($paid && $allocation === 'per_event' && $entitlement <= 0) {
            return 'Enter the days allowed per event before activating.';
        }
        return '';
    }

    /**
     * Operational policy for one company leave type, in the same shape the leave
     * engine already consumes for the standard types.
     *
     * @param array<string,mixed> $row rule row with decoded config and rule-set dates
     * @return array<string,mixed>
     */
    private function customLeavePolicyFromRow(array $row): array
    {
        $c = is_array($row['config'] ?? null) ? $row['config'] : $this->decodeJson($row['config_json'] ?? '{}');
        $allocation = (string) ($c['allocation'] ?? 'approval');
        $entitlement = max(0.0, (float) ($c['entitlement'] ?? 0));
        $paid = !empty($c['is_paid']) ? 1 : 0;
        $balance = ($paid && in_array($allocation, ['annual', 'monthly'], true)) ? 1 : 0;
        $maxRequest = max(0.5, min(366.0, (float) ($c['max_request_days'] ?? 366)));
        if ($allocation === 'per_event' && $entitlement > 0) {
            $maxRequest = min($maxRequest, $entitlement);
        }
        $carry = ($balance && !empty($c['carry_forward'])) ? 1 : 0;
        return array(
            'leave_type' => self::leaveTypeKey((string) ($c['leave_code'] ?? '')),
            'label' => (string) ($row['rule_name'] ?? 'Leave'),
            'enabled' => 1,
            'is_paid' => $paid,
            'balance_required' => $balance,
            'annual_entitlement' => $balance ? $entitlement : 0.0,
            'monthly_accrual' => ($balance && $allocation === 'monthly') ? round($entitlement / 12, 4) : 0.0,
            'carry_forward' => $carry,
            'max_carry_forward' => $carry ? max(0.0, (float) ($c['carry_limit'] ?? 0)) : 0.0,
            'lop_after_exhaustion' => 0,
            'allow_half_day' => !empty($c['allow_half_day']) ? 1 : 0,
            'requires_approval' => 1,
            'document_required' => !empty($c['document_required']) ? 1 : 0,
            'max_request_days' => $maxRequest,
            'max_monthly_days' => $balance ? max(0.5, min(366.0, $maxRequest)) : 366.0,
            'max_consecutive_days' => $maxRequest,
            'minimum_notice_days' => max(0, (int) ($c['notice_days'] ?? 0)),
            'maximum_retroactive_days' => 366,
            'allocation' => $allocation,
            'source' => 'attendance_settings_custom',
            'rule_id' => (int) ($row['id'] ?? 0),
            'rule_name' => (string) ($row['rule_name'] ?? ''),
            'rule_set_id' => (int) ($row['rule_set_id'] ?? 0),
        );
    }

    /**
     * Company leave types that are active on $date, keyed by engine leave-type key.
     *
     * @return array<string,array<string,mixed>>
     */
    public function getActiveCustomLeaveTypes($brandId, string $date = ''): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if ($brandId === '') {
            return array();
        }
        $date = $this->validDateOrToday($date !== '' ? $date : null);
        $rules = $this->orgTable('rules');
        $sets = $this->orgTable('rule_sets');
        $rows = $this->fetchAll(
            "SELECT r.id, r.rule_set_id, r.rule_name, r.rule_code, r.config_json, rs.effective_from, rs.effective_to
             FROM {$rules} r INNER JOIN {$sets} rs ON rs.id = r.rule_set_id
             WHERE r.brand_id = ? AND r.rule_type = 'custom_leave_type' AND r.status = 'active'
               AND rs.status = 'active' AND rs.scope_type = 'company'
               AND rs.effective_from <= ? AND (rs.effective_to IS NULL OR rs.effective_to >= ?)
             ORDER BY rs.effective_from DESC, r.id DESC",
            array($brandId, $date, $date)
        );
        $out = array();
        foreach ((array) $rows as $row) {
            $row['config'] = $this->decodeJson($row['config_json'] ?? '{}');
            $key = self::leaveTypeKey((string) ($row['config']['leave_code'] ?? ''));
            if ($key === '' || in_array($key, self::RESERVED_LEAVE_KEYS, true) || isset($out[$key])) {
                continue;
            }
            $out[$key] = $this->customLeavePolicyFromRow($row);
        }
        return $out;
    }

    /**
     * Leave types an employee can currently choose: the standard types the effective
     * policy enables plus every active company leave type.
     *
     * @return array<int,array<string,mixed>>
     */
    public function getLeaveTypeOptions($brandId, int $userId, string $date = '', array $userContext = []): array
    {
        $date = $this->validDateOrToday($date !== '' ? $date : null);
        $options = array();
        foreach ($this->getAllLeavePoliciesForEmployeeDate($brandId, $userId, $date, $userContext) as $type => $policy) {
            if (empty($policy['enabled'])) {
                continue;
            }
            $options[] = array(
                'value' => (string) $type,
                'label' => (string) ($policy['label'] ?? ucwords(str_replace('_', ' ', (string) $type))),
                'allow_half_day' => !empty($policy['allow_half_day']),
                'document_required' => !empty($policy['document_required']),
                'custom' => ($policy['source'] ?? '') === 'attendance_settings_custom',
            );
        }
        return $options;
    }

    /**
     * Activate, revise or deactivate a company leave type. Active definitions are never
     * edited in place: a revision is a new dated version so earlier dates keep resolving
     * to the values that applied then. Employee balances are never touched here.
     *
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function transitionCustomLeave($brandId, array $data, int $actorId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $action = (string) ($data['leave_action'] ?? '');
        $id = (int) ($data['id'] ?? 0);
        if ($brandId === '' || $actorId <= 0 || $id <= 0 || !in_array($action, ['activate', 'revise', 'deactivate'], true)) {
            throw new \RuntimeException('Invalid leave action.');
        }
        $lock = 'hrms_att_cfg_init_' . sha1($brandId);
        if (empty($this->fetchOne('SELECT GET_LOCK(?, 10) AS locked', [$lock])['locked'])) {
            throw new \RuntimeException('Company configuration is busy. Try again.');
        }
        $began = false;
        try {
            $rule = $this->getRuleById($brandId, $id);
            if (empty($rule) || ($rule['rule_type'] ?? '') !== 'custom_leave_type') {
                throw new \RuntimeException('Leave type was not found.');
            }
            $set = $this->getRuleSetById($brandId, (int) $rule['rule_set_id']);
            if (empty($set) || ($set['scope_type'] ?? '') !== 'company') {
                throw new \RuntimeException('Leave type is unavailable.');
            }
            if (!hash_equals(hash('sha256', (string) $rule['rule_name'] . "\n" . (string) $rule['config_json']), (string) ($data['revision'] ?? ''))) {
                throw new \RuntimeException('This leave type changed. Reload before saving.');
            }
            $config = $this->decodeJson($rule['config_json'] ?? '{}');
            $code = (string) ($config['leave_code'] ?? '');
            $today = date('Y-m-d');
            $from = (string) ($data['effective_from'] ?? $today);
            $fromDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $from);
            if (!$fromDate || $fromDate->format('Y-m-d') !== $from) {
                throw new \RuntimeException('Enter a valid effective date.');
            }
            if ($action !== 'deactivate' && $from < $today) {
                throw new \RuntimeException('The effective date cannot be in the past.');
            }
            if (!$this->db->begin_transaction()) {
                throw new \RuntimeException('Unable to start configuration transaction.');
            }
            $began = true;
            $rulesTable = $this->orgTable('rules');
            $setsTable = $this->orgTable('rule_sets');
            $status = (string) ($rule['status'] ?? '');
            $result = array('rule_id' => $id);

            if ($action === 'activate') {
                if (!in_array($status, ['draft', 'inactive'], true)) {
                    throw new \RuntimeException('Only a draft or inactive leave type can be activated.');
                }
                $error = $this->customLeaveSupportError($config);
                if ($error !== '') {
                    throw new \RuntimeException($error);
                }
                $this->assertNoOverlappingCustomLeave($brandId, $code, $id, $from, null);
                $config['enabled'] = 1;
                $ok = $this->updateRows($setsTable, ['status' => 'active', 'effective_from' => $from, 'effective_to' => null, 'updated_by_user_id' => $actorId], ['id' => (int) $set['id'], 'brand_id' => $brandId])
                    && $this->updateRows($rulesTable, ['status' => 'active', 'config_json' => json_encode($config), 'updated_by_user_id' => $actorId], ['id' => $id, 'brand_id' => $brandId]);
                if (!$ok) {
                    throw new \RuntimeException('Unable to activate the leave type.');
                }
                $this->addRuleAudit($brandId, 'update', ['rule_id' => $id, 'rule_set_id' => (int) $set['id'], 'old' => array('status' => $status), 'new' => array('status' => 'active', 'effective_from' => $from), 'user_id' => $actorId]);
            } elseif ($action === 'deactivate') {
                if ($status !== 'active') {
                    throw new \RuntimeException('Only an active leave type can be deactivated.');
                }
                $config['enabled'] = 0;
                $ok = $this->updateRows($rulesTable, ['status' => 'inactive', 'config_json' => json_encode($config), 'updated_by_user_id' => $actorId], ['id' => $id, 'brand_id' => $brandId])
                    && $this->updateRows($setsTable, ['status' => 'inactive', 'updated_by_user_id' => $actorId], ['id' => (int) $set['id'], 'brand_id' => $brandId]);
                if (!$ok) {
                    throw new \RuntimeException('Unable to deactivate the leave type.');
                }
                // Earlier versions of the same code stop applying from today so the type is unavailable going forward.
                $yesterday = date('Y-m-d', strtotime('-1 day'));
                foreach ((array) $this->fetchAll("SELECT r.id AS rule_id, r.config_json, rs.id AS set_id, rs.effective_from, rs.effective_to FROM {$rulesTable} r INNER JOIN {$setsTable} rs ON rs.id = r.rule_set_id WHERE r.brand_id = ? AND r.rule_type = 'custom_leave_type' AND r.status = 'active' AND rs.status = 'active' AND r.id <> ?", array($brandId, $id)) as $other) {
                    $otherConfig = $this->decodeJson($other['config_json'] ?? '{}');
                    if (strcasecmp((string) ($otherConfig['leave_code'] ?? ''), $code) !== 0) {
                        continue;
                    }
                    if ((string) $other['effective_from'] >= $today) {
                        $this->updateRows($rulesTable, ['status' => 'inactive', 'updated_by_user_id' => $actorId], ['id' => (int) $other['rule_id'], 'brand_id' => $brandId]);
                        $this->updateRows($setsTable, ['status' => 'inactive', 'updated_by_user_id' => $actorId], ['id' => (int) $other['set_id'], 'brand_id' => $brandId]);
                    } elseif (empty($other['effective_to']) || (string) $other['effective_to'] >= $today) {
                        $this->updateRows($setsTable, ['effective_to' => $yesterday, 'updated_by_user_id' => $actorId], ['id' => (int) $other['set_id'], 'brand_id' => $brandId]);
                    }
                }
                $this->addRuleAudit($brandId, 'update', ['rule_id' => $id, 'rule_set_id' => (int) $set['id'], 'old' => array('status' => 'active'), 'new' => array('status' => 'inactive'), 'user_id' => $actorId]);
            } else {
                if ($status !== 'active' || ($set['status'] ?? '') !== 'active') {
                    throw new \RuntimeException('Only an active leave type can be revised.');
                }
                if ($from <= (string) $set['effective_from']) {
                    throw new \RuntimeException('Choose an effective date after the current version starts so earlier dates keep their values.');
                }
                if (!empty($set['effective_to']) && (string) $set['effective_to'] < $from) {
                    throw new \RuntimeException('The current version has already ended.');
                }
                $newConfig = $this->normalizeCustomLeaveConfig($data['config'] ?? null, $code);
                $error = $this->customLeaveSupportError($newConfig);
                if ($error !== '') {
                    throw new \RuntimeException($error);
                }
                $newConfig['enabled'] = 1;
                $newConfig['_origin'] = $config['_origin'] ?? 'company';
                if (isset($config['_template_id'])) {
                    $newConfig['_template_id'] = $config['_template_id'];
                }
                $previousEnd = date('Y-m-d', strtotime($from . ' -1 day'));
                $this->assertNoOverlappingCustomLeave($brandId, $code, $id, $from, null);
                $newSetId = $this->saveRuleSet($brandId, array(
                    'rule_set_name' => 'Leave type · ' . $rule['rule_name'],
                    'rule_set_code' => 'AV2_CUSTOM_LEAVE_' . strtoupper($code) . '_V' . str_replace('-', '', $from) . '_SET',
                    'scope_type' => 'company', 'effective_from' => $from, 'status' => 'active',
                ), $actorId);
                if ($newSetId <= 0) {
                    throw new \RuntimeException('Unable to create the new leave version.');
                }
                $newRuleId = $this->insertRow($rulesTable, array(
                    'brand_id' => $brandId, 'rule_set_id' => $newSetId, 'rule_type' => 'custom_leave_type',
                    'rule_code' => (string) $rule['rule_code'], 'rule_name' => (string) $rule['rule_name'],
                    'config_json' => json_encode($newConfig), 'status' => 'active', 'notes' => $rule['notes'] ?? null,
                    'created_by_user_id' => $actorId, 'updated_by_user_id' => $actorId, 'created_at' => $this->now(),
                ));
                if ($newRuleId <= 0 || !$this->updateRows($setsTable, ['effective_to' => $previousEnd, 'updated_by_user_id' => $actorId], ['id' => (int) $set['id'], 'brand_id' => $brandId])) {
                    throw new \RuntimeException('Unable to save the new leave version.');
                }
                $this->addRuleAudit($brandId, 'create', ['rule_id' => $newRuleId, 'rule_set_id' => $newSetId, 'new' => array('revision_of' => $id, 'effective_from' => $from), 'user_id' => $actorId]);
                $result = array('rule_id' => $newRuleId, 'rule_set_id' => $newSetId, 'previous_rule_id' => $id);
            }
            if (!$this->db->commit()) {
                throw new \RuntimeException('Unable to save the leave type.');
            }
            $began = false;
            return $result;
        } catch (\Throwable $e) {
            if ($began) {
                $this->db->rollback();
            }
            throw $e;
        } finally {
            $this->fetchOne('SELECT RELEASE_LOCK(?) AS released', [$lock]);
        }
    }

    /** A leave code may have only one active version at any moment. */
    private function assertNoOverlappingCustomLeave($brandId, string $code, int $exceptRuleId, string $from, ?string $to): void
    {
        $rules = $this->orgTable('rules');
        $sets = $this->orgTable('rule_sets');
        $rows = $this->fetchAll(
            "SELECT r.id, r.config_json, rs.effective_from, rs.effective_to
             FROM {$rules} r INNER JOIN {$sets} rs ON rs.id = r.rule_set_id
             WHERE r.brand_id = ? AND r.rule_type = 'custom_leave_type' AND r.status = 'active' AND rs.status = 'active' AND r.id <> ?",
            array($brandId, $exceptRuleId)
        );
        foreach ((array) $rows as $row) {
            $other = $this->decodeJson($row['config_json'] ?? '{}');
            if (strcasecmp((string) ($other['leave_code'] ?? ''), $code) !== 0) {
                continue;
            }
            $otherEnd = $row['effective_to'] ?? null;
            $overlaps = ($otherEnd === null || $otherEnd === '' || (string) $otherEnd >= $from)
                && ($to === null || (string) $row['effective_from'] <= $to);
            if ($overlaps) {
                throw new \RuntimeException('Another version of this leave type is already active for these dates.');
            }
        }
    }
    /** Custom leave definitions are configuration-only until request/balance/payroll support is integrated. */
    public function saveCustomLeaveDraft($brandId, array $data, int $actorId): int
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $name = trim((string) ($data['name'] ?? ''));
        $code = strtoupper(trim((string) ($data['code'] ?? '')));
        $id = (int) ($data['id'] ?? 0);
        if ($brandId === '' || $actorId <= 0 || $name === '' || strlen($name) > 160 || in_array(strtolower($name), ['casual leave','sick leave','earned leave','unpaid leave'], true) || !preg_match('/^[A-Z][A-Z0-9_-]{0,29}$/D', $code) || in_array($code, ['CL','SL','EL','UL','LWP','CASUAL_LEAVE','SICK_LEAVE','EARNED_LEAVE','UNPAID_LEAVE'], true)) {
            throw new \RuntimeException('Enter a unique leave name and code (letters, numbers, underscores or hyphens). Standard codes are reserved.');
        }
        $config = $this->normalizeCustomLeaveConfig($data['config'] ?? null, $code);

        $lock='hrms_att_cfg_init_'.sha1($brandId);
        if (empty($this->fetchOne('SELECT GET_LOCK(?, 10) AS locked',[$lock])['locked'])) throw new \RuntimeException('Company configuration is busy. Try again.');
        try {
            if (!$this->db->begin_transaction()) throw new \RuntimeException('Unable to start configuration transaction.');
            $sets=[]; foreach ($this->getRuleSets($brandId) as $set) $sets[(int)$set['id']]=$set;
            $selected=null;
            foreach ($this->getRules($brandId,['custom_leave_type']) as $rule) {
                if ((int)$rule['id']===$id) {$selected=$rule; continue;}
                if (strcasecmp((string)($rule['config']['leave_code']??''),$code)===0 || strcasecmp(trim((string)$rule['rule_name']),$name)===0) throw new \RuntimeException('A leave type with this name or code already exists.');
            }
            if ($id>0) {
                $set=$sets[(int)($selected['rule_set_id']??0)]??[];
                if (!$selected || ($selected['status']??'')!=='draft' || ($set['status']??'')!=='draft' || ($set['scope_type']??'')!=='company') throw new \RuntimeException('Leave draft is unavailable.');
                if (!hash_equals(hash('sha256',(string)$selected['rule_name']."\n".(string)$selected['config_json']), (string)($data['revision']??''))) throw new \RuntimeException('This draft changed. Reload before saving.');
                // Keep the code stable; the initializer and historical identifiers depend on it.
                if (strcasecmp((string)($selected['config']['leave_code']??''),$code)!==0) throw new \RuntimeException('The code of a saved leave type cannot be changed.');
                $config=array_replace($selected['config'],$config);
                $setId=(int)$selected['rule_set_id']; $ruleCode=$selected['rule_code'];
            } else {
                $setId=$this->saveRuleSet($brandId,['rule_set_name'=>'Leave type · '.$name,'rule_set_code'=>'AV2_CUSTOM_LEAVE_'.$code.'_SET','scope_type'=>'company','effective_from'=>date('Y-m-d'),'status'=>'draft'],$actorId);
                $ruleCode='AV2_CUSTOM_LEAVE_'.$code;
                $config['_origin']='company';
            }
            if (!$setId) throw new \RuntimeException('Unable to save leave definition.');
            $saved=$this->saveRule($brandId,['id'=>$id,'rule_set_id'=>$setId,'rule_type'=>'custom_leave_type','rule_code'=>$ruleCode,'rule_name'=>$name,'status'=>'draft','config'=>$config],$actorId);
            if (!$saved || !$this->db->commit()) throw new \RuntimeException('Unable to save leave definition.');
            return $saved;
        } catch (\Throwable $e) {
            $this->db->rollback(); throw $e;
        } finally { $this->fetchOne('SELECT RELEASE_LOCK(?) AS released',[$lock]); }
    }

    public function saveRule($brandId, array $data, int $userId): int
    {
        $table = $this->orgTable('rules');
        $id = (int) ($data['id'] ?? 0);
        $ruleSetId = (int) ($data['rule_set_id'] ?? 0);
        $ruleType = $this->safeString($data['rule_type'] ?? '');
        $ruleName = $this->safeString($data['rule_name'] ?? '');
        $allowedRuleTypes = [
            'company_policy', 'payroll_policy', 'approval_policy', 'shift_policy',
            'attendance_policy', 'leave_cl_policy', 'overtime_policy',
            'attendance_mode_policy', 'weekly_off_policy', 'holiday_policy',
            'shift_assignment',
            'attendance_deduction_rule', 'attendance_bonus_rule', 'request_approval_policy', 'custom_leave_type',
        ];

        if ($ruleSetId <= 0 || $ruleType === '' || $ruleName === '' || !in_array($ruleType, $allowedRuleTypes, true)) {
            return 0;
        }

        if (!$this->ruleSetBelongsToBrand($brandId, $ruleSetId)) {
            return 0;
        }

        $config = $this->normalizeConfig($data['config'] ?? ($data['config_json'] ?? []));
        $draftTypes = ['attendance_deduction_rule', 'attendance_bonus_rule', 'request_approval_policy', 'custom_leave_type'];
        if ($ruleType === 'custom_leave_type' && (($data['status'] ?? '') !== 'draft' || !empty($config['enabled']))) return 0;
        if (in_array($ruleType, $draftTypes, true)) {
            if (!in_array(trim((string) ($data['status'] ?? 'active')), ['draft','inactive','archived'], true) || !empty($config['enabled'])) return 0;
            if ($id > 0) {
                $existing = $this->getRuleById($brandId, $id);
                if (empty($existing) || ($existing['rule_type'] ?? '') !== $ruleType || (int)$existing['rule_set_id'] !== $ruleSetId || ($existing['status'] ?? '') === 'active') return 0;
            }
        } elseif ($id > 0) {
            $existing = $this->getRuleById($brandId, $id);
            if (in_array(($existing['rule_type'] ?? ''), $draftTypes, true)) return 0;
        }
        $ruleCode = $this->valueOrFallback($data['rule_code'] ?? '', $this->makeCode(strtoupper($ruleType), $ruleName));

        $payload = [
            'brand_id' => $brandId,
            'rule_set_id' => $ruleSetId,
            'rule_type' => $ruleType,
            'rule_code' => $ruleCode,
            'rule_name' => $ruleName,
            'config_json' => json_encode($config),
            'status' => $this->cleanEnum($data['status'] ?? 'active', ['draft', 'active', 'inactive', 'archived'], 'active'),
            'notes' => $this->nullIfEmpty($data['notes'] ?? null),
            'updated_by_user_id' => $userId > 0 ? $userId : null,
        ];

        if ($id > 0) {
            $old = $this->getRuleById($brandId, $id);
            $ok = $this->updateRows($table, $payload, ['id' => $id, 'brand_id' => $brandId]);
            if ($ok) {
                $this->addRuleAudit($brandId, 'update', ['rule_id' => $id, 'rule_set_id' => $ruleSetId, 'old' => $old, 'new' => $payload, 'user_id' => $userId]);
                return $id;
            }
            return 0;
        }

        $payload['created_by_user_id'] = $userId > 0 ? $userId : null;
        $payload['created_at'] = $this->now();
        $newId = $this->insertRow($table, $payload);

        if ($newId > 0) {
            $this->addRuleAudit($brandId, 'create', ['rule_id' => $newId, 'rule_set_id' => $ruleSetId, 'new' => $payload, 'user_id' => $userId]);
        }

        return $newId;
    }

    public function saveCalendarEvent($brandId, array $data, int $userId): int
    {
        $table = $this->orgTable('calendar_events');
        $id = (int) ($data['id'] ?? 0);
        $eventName = $this->safeString($data['event_name'] ?? '');
        $eventDate = $this->nullableDate($data['event_date'] ?? null);

        if ($eventName === '' || $eventDate === null) {
            return 0;
        }

        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($data['branch_id'] ?? null);
        $departmentId = $this->nullablePositiveInt($data['department_id'] ?? null);
        if (isset($data['branch_id']) && trim((string) $data['branch_id']) !== '' && $branchId === '') {
            return 0;
        }
        if ($branchId && !$this->entityBelongsToBrand('branches', $brandId, $branchId)) {
            return 0;
        }
        if ($departmentId && !$this->entityBelongsToBrand('departments', $brandId, $departmentId)) {
            return 0;
        }

        $payload = [
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'department_id' => $departmentId,
            'event_code' => $this->valueOrFallback($data['event_code'] ?? '', $this->makeCode('EVENT', $eventName)),
            'event_name' => $eventName,
            'event_type' => $this->cleanEnum($data['event_type'] ?? 'holiday', ['holiday', 'optional_holiday', 'weekly_off', 'company_event', 'restricted_holiday'], 'holiday'),
            'event_date' => $eventDate,
            'recurring_type' => $this->cleanEnum($data['recurring_type'] ?? 'none', ['none', 'yearly', 'monthly'], 'none'),
            'is_paid' => !empty($data['is_paid']) ? 1 : 0,
            'visibility' => $this->cleanEnum($data['visibility'] ?? 'company', ['company', 'branch', 'department', 'hr_admin'], 'company'),
            'color_label' => $this->nullIfEmpty($data['color_label'] ?? null),
            'notes' => $this->nullIfEmpty($data['notes'] ?? null),
            'status' => $this->cleanEnum($data['status'] ?? 'active', ['active', 'inactive', 'archived'], 'active'),
            'updated_by_user_id' => $userId > 0 ? $userId : null,
        ];

        if ($id > 0) {
            $old = $this->getCalendarEventById($brandId, $id);
            $ok = $this->updateRows($table, $payload, ['id' => $id, 'brand_id' => $brandId]);
            if ($ok) {
                $this->addRuleAudit($brandId, 'update', ['calendar_event_id' => $id, 'old' => $old, 'new' => $payload, 'user_id' => $userId]);
                return $id;
            }
            return 0;
        }

        $payload['created_by_user_id'] = $userId > 0 ? $userId : null;
        $payload['created_at'] = $this->now();
        $newId = $this->insertRow($table, $payload);

        if ($newId > 0) {
            $this->addRuleAudit($brandId, 'create', ['calendar_event_id' => $newId, 'new' => $payload, 'user_id' => $userId]);
        }

        return $newId;
    }

    public function saveEmployeeAttendanceProfile($brandId, array $data, int $userId): int
    {
        $table = $this->orgTable('profiles');
        $id = (int) ($data['id'] ?? 0);
        $employeeId = (int) ($data['user_id'] ?? 0);
        $profileName = $this->safeString($data['profile_name'] ?? '');

        if ($employeeId <= 0 || $profileName === '') {
            return 0;
        }

        if (!$this->employeeBelongsToBrand($brandId, $employeeId)) {
            return 0;
        }

        $config = $this->normalizeConfig($data['config'] ?? ($data['config_json'] ?? []));
        // Preserve explicit V2 evidence settings when a legacy editor omits them.
        if ($id > 0) {
            $previous = $this->getProfileById($brandId, $id);
            if (empty($previous)) { return 0; }
            $previousConfig = $this->decodeJson($previous['config_json'] ?? '{}');
            foreach (['v2_multiple_sessions', 'v2_evidence_enabled', 'v2_location_required', 'v2_check_in_photo', 'v2_check_out_photo', 'v2_maximum_accuracy_meters'] as $key) {
                if (!array_key_exists($key, $config) && array_key_exists($key, $previousConfig)) {
                    $config[$key] = $previousConfig[$key];
                }
            }
        }
        foreach (['v2_multiple_sessions', 'v2_evidence_enabled', 'v2_location_required', 'v2_check_in_photo', 'v2_check_out_photo'] as $key) {
            if (array_key_exists($key, $config)) {
                $config[$key] = \App\Services\HRMS\Attendance\SelfAttendanceEvidencePolicy::enabled($config[$key]);
            }
        }
        if (array_key_exists('v2_maximum_accuracy_meters', $config)) {
            $accuracy = $config['v2_maximum_accuracy_meters'];
            if (!is_numeric($accuracy) || (float) $accuracy !== (float) (int) $accuracy || (int) $accuracy < 20 || (int) $accuracy > 1000) {
                return 0;
            }
            $config['v2_maximum_accuracy_meters'] = (int) $accuracy;
        }
        // Special profiles control attendance capture eligibility/evidence only.
        // Attendance calculation thresholds, late treatment and overtime belong
        // to Attendance/OT policies and must not be overridden per profile.
        foreach ([
            'minimum_span_minutes_for_present',
            'minimum_span_minutes_for_half_day',
            'late_penalty_applicable',
            'overtime_applicable',
        ] as $deprecatedProfileKey) {
            unset($config[$deprecatedProfileKey]);
        }
        $effectiveFrom = $this->validDateOrToday($data['effective_from'] ?? null);
        $effectiveTo = $this->nullableDate($data['effective_to'] ?? null);
        $status = $this->cleanEnum($data['status'] ?? 'active', ['active', 'inactive', 'archived'], 'active');

        if ($effectiveTo !== null && $effectiveTo < $effectiveFrom) {
            return 0;
        }

        if ($status === 'active' && $this->hasOverlappingAttendanceProfile($brandId, $employeeId, $effectiveFrom, $effectiveTo, $id)) {
            return 0;
        }

        $payload = [
            'brand_id' => $brandId,
            'user_id' => $employeeId,
            // The code is unique per employee. An employee can legitimately have several profiles with
            // the same name over time (e.g. Hybrid, closed, then Hybrid again), so never reuse a taken code.
            'profile_code' => $this->uniqueEmployeeProfileCode(
                $brandId,
                $employeeId,
                $this->valueOrFallback($data['profile_code'] ?? '', $this->makeCode('PROFILE', $profileName)),
                $id
            ),
            'profile_name' => $profileName,
            'profile_type' => $this->safeString($data['profile_type'] ?? 'regular'),
            'calculation_mode' => 'standard_shift',
            'config_json' => json_encode($config),
            'effective_from' => $effectiveFrom,
            'effective_to' => $effectiveTo,
            'status' => $status,
            'notes' => $this->nullIfEmpty($data['notes'] ?? null),
            'updated_by_user_id' => $userId > 0 ? $userId : null,
        ];

        if ($id > 0) {
            $old = $this->getProfileById($brandId, $id);
            $ok = $this->updateRows($table, $payload, ['id' => $id, 'brand_id' => $brandId]);
            if ($ok) {
                $this->addRuleAudit($brandId, 'update', ['employee_profile_id' => $id, 'old' => $old, 'new' => $payload, 'user_id' => $userId]);
                return $id;
            }
            return 0;
        }

        $payload['created_by_user_id'] = $userId > 0 ? $userId : null;
        $payload['created_at'] = $this->now();
        $newId = $this->insertRow($table, $payload);

        if ($newId > 0) {
            $this->addRuleAudit($brandId, 'create', ['employee_profile_id' => $newId, 'new' => $payload, 'user_id' => $userId]);
        }

        return $newId;
    }

    public function changeRuleStatus($brandId, int $id, string $status, int $userId): bool
    {
        $rule = $this->getRuleById($brandId, $id);
        if (trim($status) === 'active' && in_array(($rule['rule_type'] ?? ''), ['attendance_deduction_rule','attendance_bonus_rule','request_approval_policy'], true)) return false;
        return $this->changeStatus('rules', $brandId, $id, $status, $userId, 'rule_id');
    }

    public function changeRuleSetStatus($brandId, int $id, string $status, int $userId): bool
    {
        return $this->changeStatus('rule_sets', $brandId, $id, $status, $userId, 'rule_set_id');
    }

    public function changeCalendarEventStatus($brandId, int $id, string $status, int $userId): bool
    {
        return $this->changeStatus('calendar_events', $brandId, $id, $status, $userId, 'calendar_event_id');
    }

    public function changeProfileStatus($brandId, int $id, string $status, int $userId): bool
    {
        return $this->changeStatus('profiles', $brandId, $id, $status, $userId, 'employee_profile_id');
    }

    protected function changeStatus(string $tableKey, $brandId, int $id, string $status, int $userId, string $auditKey): bool
    {
        $allowed = $tableKey === 'rule_sets' || $tableKey === 'rules'
            ? ['draft', 'active', 'inactive', 'archived']
            : ['active', 'inactive', 'archived'];

        $status = $this->cleanEnum($status, $allowed, 'inactive');
        $table = $this->orgTable($tableKey);
        $old = $this->fetchOne("SELECT * FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", [$id, $brandId]);

        if (!$old) {
            return false;
        }

        $ok = $this->updateRows($table, [
            'status' => $status,
            'updated_by_user_id' => $userId > 0 ? $userId : null,
        ], ['id' => $id, 'brand_id' => $brandId]);

        if ($ok) {
            $this->addRuleAudit($brandId, 'status_' . $status, [$auditKey => $id, 'old' => $old, 'new' => ['status' => $status], 'user_id' => $userId]);
        }

        return $ok;
    }

    protected function getRuleSetById($brandId, int $id): array
    {
        $table = $this->orgTable('rule_sets');
        return $this->fetchOne("SELECT * FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", [$id, $brandId]);
    }

    protected function getRuleById($brandId, int $id): array
    {
        $table = $this->orgTable('rules');
        return $this->fetchOne("SELECT * FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", [$id, $brandId]);
    }

    protected function getCalendarEventById($brandId, int $id): array
    {
        $table = $this->orgTable('calendar_events');
        return $this->fetchOne("SELECT * FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", [$id, $brandId]);
    }

    protected function getProfileById($brandId, int $id): array
    {
        $table = $this->orgTable('profiles');
        return $this->fetchOne("SELECT * FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", [$id, $brandId]);
    }

    protected function entityBelongsToBrand(string $tableKey, $brandId, $id): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !in_array($tableKey, ['branches', 'departments', 'designations'], true)) {
            return false;
        }
        if ($tableKey === 'branches') {
            $id = \App\Services\HRMS\Authorization\FactorBranchId::normalize($id);
            if ($id === '') { return false; }
        } else {
            $id = (int) $id;
            if ($id <= 0) { return false; }
        }
        $table = $this->tableName($tableKey);
        $row = $this->fetchOne("SELECT id FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", [$id, $brandId]);
        return !empty($row);
    }

    /** First profile_code for this employee that no other profile row already uses. */
    protected function uniqueEmployeeProfileCode($brandId, int $employeeId, string $base, int $excludeId = 0): string
    {
        $table = $this->orgTable('profiles');
        $base = substr($base, 0, 90);
        $code = $base;
        for ($n = 2; $n < 200; $n++) {
            $hit = $this->fetchOne(
                "SELECT id FROM {$table} WHERE brand_id = ? AND user_id = ? AND profile_code = ? AND id <> ? LIMIT 1",
                [$brandId, $employeeId, $code, $excludeId]
            );
            if (empty($hit)) {
                return $code;
            }
            $code = substr($base, 0, 90 - strlen((string) $n) - 1) . '-' . $n;
        }
        return $base . '-' . strtoupper(bin2hex(random_bytes(3)));
    }

    protected function hasOverlappingAttendanceProfile($brandId, int $employeeId, string $effectiveFrom, ?string $effectiveTo, int $excludeId = 0): bool
    {
        $table = $this->orgTable('profiles');
        $end = $effectiveTo ?: '9999-12-31';
        $params = [$brandId, $employeeId, $end, $effectiveFrom];
        $exclude = '';
        if ($excludeId > 0) {
            $exclude = ' AND id <> ? ';
            $params[] = $excludeId;
        }

        $row = $this->fetchOne(
            "SELECT id FROM {$table}
             WHERE brand_id = ?
               AND user_id = ?
               AND status = 'active'
               AND effective_from <= ?
               AND COALESCE(effective_to, '9999-12-31') >= ?
               {$exclude}
             LIMIT 1",
            $params
        );

        return !empty($row);
    }

    protected function ruleSetBelongsToBrand($brandId, int $ruleSetId): bool
    {
        $table = $this->orgTable('rule_sets');
        $row = $this->fetchOne("SELECT id FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", [$ruleSetId, $brandId]);
        return !empty($row);
    }

    protected function employeeBelongsToBrand($brandId, int $employeeId): bool
    {
        $table = $this->tableName('users');
        $row = $this->fetchOne("SELECT id FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", [$employeeId, $brandId]);
        return !empty($row);
    }

    protected function addRuleAudit($brandId, string $actionType, array $data = []): int
    {
        $table = $this->orgTable('audit_logs');

        return $this->insertRow($table, [
            'brand_id' => $brandId,
            'rule_set_id' => $data['rule_set_id'] ?? null,
            'rule_id' => $data['rule_id'] ?? null,
            'calendar_event_id' => $data['calendar_event_id'] ?? null,
            'employee_profile_id' => $data['employee_profile_id'] ?? null,
            'action_type' => $actionType,
            'old_data_json' => isset($data['old']) ? json_encode($data['old']) : null,
            'new_data_json' => isset($data['new']) ? json_encode($data['new']) : null,
            'reason' => $data['reason'] ?? null,
            'changed_by_user_id' => $data['user_id'] ?? null,
            'changed_at' => $this->now(),
        ]);
    }

    protected function decodeJson($json): array
    {
        $decoded = json_decode((string) $json, true);
        return is_array($decoded) ? $decoded : [];
    }

    protected function normalizeConfig($value): array
    {
        if (is_array($value)) {
            return $this->normalizeArrayValues($value);
        }

        $decoded = json_decode((string) $value, true);
        if (is_array($decoded)) {
            return $this->normalizeArrayValues($decoded);
        }

        return [];
    }

    protected function normalizeArrayValues(array $values): array
    {
        $normalized = [];

        foreach ($values as $key => $value) {
            if (is_array($value)) {
                $normalized[$key] = $this->normalizeArrayValues($value);
                continue;
            }

            if ($value === '1' || $value === 'true' || $value === 'yes' || $value === 'on') {
                $normalized[$key] = true;
                continue;
            }

            if ($value === '0' || $value === 'false' || $value === 'no' || $value === 'off') {
                $normalized[$key] = false;
                continue;
            }

            if (is_string($value) && is_numeric($value) && preg_match('/^-?\d+$/', $value)) {
                $normalized[$key] = (int) $value;
                continue;
            }

            if (is_string($value) && is_numeric($value) && preg_match('/^-?\d+\.\d+$/', $value)) {
                $normalized[$key] = (float) $value;
                continue;
            }

            $normalized[$key] = is_string($value) ? trim($value) : $value;
        }

        return $normalized;
    }

    protected function cleanEnum($value, array $allowed, string $fallback): string
    {
        $value = trim((string) $value);
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    protected function nullablePositiveInt($value): ?int
    {
        $value = (int) $value;
        return $value > 0 ? $value : null;
    }

    protected function nullableDate($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $timestamp = strtotime($value);
        return $timestamp ? date('Y-m-d', $timestamp) : null;
    }

    protected function validDateOrToday($value): string
    {
        $date = $this->nullableDate($value);
        return $date ?: date('Y-m-d');
    }

    protected function defaultPriorityForScope(string $scope): int
    {
        switch ($scope) {
            case 'employee':
                return 100;
            case 'designation':
                return 70;
            case 'department':
                return 50;
            case 'branch':
                return 30;
            case 'company':
            default:
                return 10;
        }
    }

    protected function makeCode(string $prefix, string $label): string
    {
        $prefix = preg_replace('/[^A-Z0-9]/', '', strtoupper($prefix));
        $label = strtoupper(trim($label));
        $label = preg_replace('/[^A-Z0-9]+/', '-', $label);
        $label = trim((string) $label, '-');

        if ($label === '') {
            $label = date('YmdHis');
        }

        return substr($prefix . '-' . $label, 0, 90);
    }
}
