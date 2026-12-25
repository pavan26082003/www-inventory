<?php

namespace App\Models\HRMS;

class HRMSOrganizationModel extends HRMSBaseModel
{
    protected array $organizationTables = [
        'rule_sets'       => 'hrms_org_rule_sets',
        'rules'           => 'hrms_org_rules',
        'calendar_events' => 'hrms_org_calendar_events',
        'profiles'        => 'hrms_employee_attendance_profiles',
        'audit_logs'      => 'hrms_org_rule_audit_logs',
    ];

    protected function orgTable(string $key): string
    {
        if (!isset($this->organizationTables[$key])) {
            throw new \RuntimeException('Unknown HRMS organization table key: ' . $key);
        }

        return $this->organizationTables[$key];
    }

    public function getOrganizationPageData(int $brandId, string $page = 'company-rules'): array
    {
        $ruleTypes = $this->ruleTypesForPage($page);
        $rules = $this->getRules($brandId, $ruleTypes);

        return [
            'rule_sets'       => $this->getRuleSets($brandId),
            'rules'           => $rules,
            'rules_by_type'   => $this->groupRulesByType($rules),
            'calendar_events' => $this->getCalendarEvents($brandId),
            'profiles'        => $this->getEmployeeAttendanceProfiles($brandId),
            'audit_logs'      => $this->getRecentAuditLogs($brandId, 25),
            'lookups'         => $this->getLookups($brandId),
            'stats'           => $this->getOrganizationStats($brandId),
        ];
    }

    public function ruleTypesForPage(string $page): array
    {
        switch ($page) {
            case 'company-rules':
                return ['company_policy', 'payroll_policy', 'approval_policy'];
            case 'attendance-settings':
                return [
                    'company_policy',
                    'shift_policy',
                    'attendance_policy',
                    'overtime_policy',
                    'attendance_mode_policy',
                    'weekly_off_policy',
                    'holiday_policy',
                ];
            case 'attendance-rules':
                return ['shift_policy', 'attendance_policy', 'leave_cl_policy', 'overtime_policy', 'attendance_mode_policy'];
            case 'calendar-off-days':
                return ['weekly_off_policy', 'holiday_policy'];
            default:
                return [];
        }
    }

    public function getLookups(int $brandId): array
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

    public function getRuleSets(int $brandId): array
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

    public function getRules(int $brandId, array $ruleTypes = []): array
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

    public function getCalendarEvents(int $brandId): array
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

    public function getEmployeeAttendanceProfiles(int $brandId): array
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

    public function getRecentAuditLogs(int $brandId, int $limit = 20): array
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

    public function getOrganizationStats(int $brandId): array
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
    public function getAttendanceRuleContext(int $brandId, int $userId, string $date, array $userContext = []): array
    {
        $brandId = (int) $brandId;
        $userId = (int) $userId;
        $date = $this->validDateOrToday($date);

        if ($brandId <= 0 || $userId <= 0) {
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
        $user['brand_id'] = (int) ($user['brand_id'] ?? $brandId);
        $user['branch_id'] = (int) ($user['branch_id'] ?? 0);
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
     * Resolve one leave type from the effective Attendance Settings rule.
     * `leave_cl_policy` is retained as the persisted rule_type for backward
     * compatibility, but now represents the complete Leave Policy surface.
     */
    public function getLeavePolicyForEmployeeDate(int $brandId, int $userId, string $date, string $leaveType, array $userContext = []): array
    {
        $leaveType = strtolower(trim($leaveType));
        $defaults = $this->defaultLeavePolicies();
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
        ];
        foreach ($map as $target => $suffix) {
            $key = $prefix . $suffix;
            if (!array_key_exists($key, $config)) {
                continue;
            }
            if (in_array($target, ['annual_entitlement', 'monthly_accrual', 'max_carry_forward'], true)) {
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

    public function getAllLeavePoliciesForEmployeeDate(int $brandId, int $userId, string $date, array $userContext = []): array
    {
        $out = [];
        foreach (array_keys($this->defaultLeavePolicies()) as $leaveType) {
            $out[$leaveType] = $this->getLeavePolicyForEmployeeDate($brandId, $userId, $date, $leaveType, $userContext);
        }
        return $out;
    }

    /**
     * Resolve the effective OT rule once so Requests, Workbench and Payroll
     * reconciliation all share the exact same policy semantics.
     */
    public function getOvertimePolicyForEmployeeDate(int $brandId, int $userId, string $date, array $userContext = []): array
    {
        $defaults = [
            'overtime_enabled' => 1,
            'minimum_overtime_minutes' => 60,
            'rounding_interval_minutes' => 30,
            'rounding_method' => 'down',
            'max_overtime_minutes_per_day' => 240,
            'hourly_multiplier' => 1.5,
            'full_day_min_minutes' => 420,
            'full_day_multiplier' => 1.5,
            'full_day_allow_week_off' => 1,
            'full_day_allow_holiday' => 1,
            'retroactive_requests_allowed' => 1,
            'requires_approval' => 1,
            'source' => 'default',
        ];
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
        return [
            'casual_leave' => [
                'leave_type' => 'casual_leave', 'label' => 'Casual Leave', 'enabled' => 1,
                'is_paid' => 1, 'balance_required' => 1, 'annual_entitlement' => 12.0,
                'monthly_accrual' => 1.0, 'carry_forward' => 1, 'max_carry_forward' => 12.0,
                'lop_after_exhaustion' => 1, 'allow_half_day' => 1, 'requires_approval' => 1, 'source' => 'default',
            ],
            'sick_leave' => [
                'leave_type' => 'sick_leave', 'label' => 'Sick Leave', 'enabled' => 1,
                'is_paid' => 1, 'balance_required' => 1, 'annual_entitlement' => 12.0,
                'monthly_accrual' => 0.0, 'carry_forward' => 0, 'max_carry_forward' => 0.0,
                'lop_after_exhaustion' => 1, 'allow_half_day' => 1, 'requires_approval' => 1, 'source' => 'default',
            ],
            'earned_leave' => [
                'leave_type' => 'earned_leave', 'label' => 'Earned Leave', 'enabled' => 1,
                'is_paid' => 1, 'balance_required' => 1, 'annual_entitlement' => 18.0,
                'monthly_accrual' => 1.5, 'carry_forward' => 1, 'max_carry_forward' => 45.0,
                'lop_after_exhaustion' => 1, 'allow_half_day' => 1, 'requires_approval' => 1, 'source' => 'default',
            ],
            'unpaid_leave' => [
                'leave_type' => 'unpaid_leave', 'label' => 'Unpaid Leave', 'enabled' => 1,
                'is_paid' => 0, 'balance_required' => 0, 'annual_entitlement' => 0.0,
                'monthly_accrual' => 0.0, 'carry_forward' => 0, 'max_carry_forward' => 0.0,
                'lop_after_exhaustion' => 1, 'allow_half_day' => 1, 'requires_approval' => 1, 'source' => 'default',
            ],
        ];
    }

    public function getCalendarStatusForEmployeeDate(int $brandId, array $user, string $date, array $weeklyOffConfig = []): array
    {
        $brandId = (int) $brandId;
        $date = $this->validDateOrToday($date);
        $branchId = (int) ($user['branch_id'] ?? 0);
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

            return [
                'status' => 'working_day',
                'source' => 'calendar_reference_event',
                'event' => $event,
                'is_paid' => 0,
            ];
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
            'source' => 'default',
            'event' => [],
            'is_paid' => 0,
        ];
    }

    protected function getUserForRuleContext(int $brandId, int $userId): array
    {
        $table = $this->tableName('users');

        return $this->fetchOne(
            "
            SELECT id, brand_id, branch_id, department_id, designation_id, user_type, employee_code, display_name, status
            FROM {$table}
            WHERE brand_id = ?
              AND id = ?
            LIMIT 1
            ",
            [$brandId, $userId]
        );
    }

    protected function getActiveRuleSetsForEmployeeDate(int $brandId, array $user, string $date): array
    {
        $table = $this->orgTable('rule_sets');
        $branchId = (int) ($user['branch_id'] ?? 0);
        $departmentId = (int) ($user['department_id'] ?? 0);
        $designationId = (int) ($user['designation_id'] ?? 0);
        $userId = (int) ($user['id'] ?? 0);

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
                priority DESC,
                FIELD(scope_type, 'employee', 'designation', 'department', 'branch', 'company') ASC,
                effective_from DESC,
                id DESC
            ",
            [$brandId, $date, $date, $branchId, $departmentId, $designationId, $userId]
        );
    }

    protected function getActiveRulesByTypeForRuleSets(int $brandId, array $ruleSets): array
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
                rs.priority DESC,
                FIELD(rs.scope_type, 'employee', 'designation', 'department', 'branch', 'company') ASC,
                r.rule_type ASC,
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

    protected function getActiveEmployeeAttendanceProfileForDate(int $brandId, int $userId, string $date): array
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

    protected function findCalendarEventForDate(int $brandId, string $date, int $branchId, int $departmentId): array
    {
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

    public function saveRuleSet(int $brandId, array $data, int $userId): int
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
            $branchId = $this->nullablePositiveInt($data['branch_id'] ?? null);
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

    public function saveRule(int $brandId, array $data, int $userId): int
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
        ];

        if ($ruleSetId <= 0 || $ruleType === '' || $ruleName === '' || !in_array($ruleType, $allowedRuleTypes, true)) {
            return 0;
        }

        if (!$this->ruleSetBelongsToBrand($brandId, $ruleSetId)) {
            return 0;
        }

        $config = $this->normalizeConfig($data['config'] ?? ($data['config_json'] ?? []));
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

    public function saveCalendarEvent(int $brandId, array $data, int $userId): int
    {
        $table = $this->orgTable('calendar_events');
        $id = (int) ($data['id'] ?? 0);
        $eventName = $this->safeString($data['event_name'] ?? '');
        $eventDate = $this->nullableDate($data['event_date'] ?? null);

        if ($eventName === '' || $eventDate === null) {
            return 0;
        }

        $branchId = $this->nullablePositiveInt($data['branch_id'] ?? null);
        $departmentId = $this->nullablePositiveInt($data['department_id'] ?? null);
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

    public function saveEmployeeAttendanceProfile(int $brandId, array $data, int $userId): int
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
            'profile_code' => $this->valueOrFallback($data['profile_code'] ?? '', $this->makeCode('PROFILE', $profileName)),
            'profile_name' => $profileName,
            'profile_type' => $this->safeString($data['profile_type'] ?? 'regular'),
            'calculation_mode' => $this->safeString($data['calculation_mode'] ?? 'standard_shift'),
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

    public function changeRuleStatus(int $brandId, int $id, string $status, int $userId): bool
    {
        return $this->changeStatus('rules', $brandId, $id, $status, $userId, 'rule_id');
    }

    public function changeRuleSetStatus(int $brandId, int $id, string $status, int $userId): bool
    {
        return $this->changeStatus('rule_sets', $brandId, $id, $status, $userId, 'rule_set_id');
    }

    public function changeCalendarEventStatus(int $brandId, int $id, string $status, int $userId): bool
    {
        return $this->changeStatus('calendar_events', $brandId, $id, $status, $userId, 'calendar_event_id');
    }

    public function changeProfileStatus(int $brandId, int $id, string $status, int $userId): bool
    {
        return $this->changeStatus('profiles', $brandId, $id, $status, $userId, 'employee_profile_id');
    }

    protected function changeStatus(string $tableKey, int $brandId, int $id, string $status, int $userId, string $auditKey): bool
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

    protected function getRuleSetById(int $brandId, int $id): array
    {
        $table = $this->orgTable('rule_sets');
        return $this->fetchOne("SELECT * FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", [$id, $brandId]);
    }

    protected function getRuleById(int $brandId, int $id): array
    {
        $table = $this->orgTable('rules');
        return $this->fetchOne("SELECT * FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", [$id, $brandId]);
    }

    protected function getCalendarEventById(int $brandId, int $id): array
    {
        $table = $this->orgTable('calendar_events');
        return $this->fetchOne("SELECT * FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", [$id, $brandId]);
    }

    protected function getProfileById(int $brandId, int $id): array
    {
        $table = $this->orgTable('profiles');
        return $this->fetchOne("SELECT * FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", [$id, $brandId]);
    }

    protected function entityBelongsToBrand(string $tableKey, int $brandId, int $id): bool
    {
        if ($brandId <= 0 || $id <= 0 || !in_array($tableKey, ['branches', 'departments', 'designations'], true)) {
            return false;
        }
        $table = $this->tableName($tableKey);
        $row = $this->fetchOne("SELECT id FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", [$id, $brandId]);
        return !empty($row);
    }

    protected function hasOverlappingAttendanceProfile(int $brandId, int $employeeId, string $effectiveFrom, ?string $effectiveTo, int $excludeId = 0): bool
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

    protected function ruleSetBelongsToBrand(int $brandId, int $ruleSetId): bool
    {
        $table = $this->orgTable('rule_sets');
        $row = $this->fetchOne("SELECT id FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", [$ruleSetId, $brandId]);
        return !empty($row);
    }

    protected function employeeBelongsToBrand(int $brandId, int $employeeId): bool
    {
        $table = $this->tableName('users');
        $row = $this->fetchOne("SELECT id FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", [$employeeId, $brandId]);
        return !empty($row);
    }

    protected function addRuleAudit(int $brandId, string $actionType, array $data = []): int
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
