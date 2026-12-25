<?php

namespace App\Models\HRMS;

use Config\Tracking_Database;
use Throwable;

require_once ROOTPATH . 'API/V1/Tracking/_quality.php';

/**
 * HRMS Field Operations foundation.
 *
 * Keeps field-work assignment and tracking linkage inside HRMS while the
 * reusable tracking engine remains module-neutral in tracking_db.
 * PHP 7.4 compatible.
 */
class HRMSFieldOperationsModel extends HRMSBaseModel
{
    /** @var string */
    protected $lastAssignmentSaveError = '';

    protected array $fieldTables = [
        'work_types'  => 'hrms_field_work_types',
        'assignments' => 'hrms_field_assignments',
        'events'      => 'hrms_field_assignment_events',
        'profiles'    => 'hrms_field_employee_profiles',
        'policy_profiles' => 'hrms_field_policy_profiles',
        'assignment_days' => 'hrms_field_assignment_days',
        'exceptions' => 'hrms_field_assignment_exceptions',
        'reviews' => 'hrms_field_assignment_reviews',
    ];

    protected function fieldTable(string $key): string
    {
        if (!isset($this->fieldTables[$key])) {
            throw new \RuntimeException('Unknown HRMS field operations table key: ' . $key);
        }
        return $this->fieldTables[$key];
    }


    /**
     * Field Operations visibility and action access.
     * - Admin/HR/manager permissions can open/manage the module.
     * - Field agents can open it when they have an active Field Operations profile or assignments.
     * - Managers can open it when they own assignment review rows.
     */
    public function getAccessSummary($brandId, int $hrmsUserId, array $permissions = [], array $roleKeys = []): array
    {
        $permissions = is_array($permissions) ? $permissions : array();

        $canManage = in_array('*', $permissions, true)
            || in_array('field_operations.manage', $permissions, true);
        $canViewByPermission = $canManage || in_array('field_operations.view', $permissions, true);

        $profileCount = 0;
        $assignedCount = 0;
        $managedCount = 0;
        $teamCount = 0;

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) !== '' && $hrmsUserId > 0) {
            $profiles = $this->fieldTable('profiles');
            if ($this->safeTableExists($profiles)) {
                $profileRow = $this->fetchOne(
                    "SELECT COUNT(*) AS total
                     FROM {$profiles}
                     WHERE brand_id = ?
                       AND user_id = ?
                       AND status = 'active'",
                    array($brandId, $hrmsUserId)
                );
                $profileCount = (int) ($profileRow['total'] ?? 0);
            }

            $assignments = $this->fieldTable('assignments');
            $assignedRow = $this->fetchOne(
                "SELECT COUNT(*) AS total
                 FROM {$assignments}
                 WHERE brand_id = ?
                   AND employee_user_id = ?
                   AND status NOT IN ('cancelled','rejected','completed')",
                [$brandId, $hrmsUserId]
            );
            $assignedCount = (int) ($assignedRow['total'] ?? 0);

            $managedRow = $this->fetchOne(
                "SELECT COUNT(*) AS total
                 FROM {$assignments}
                 WHERE brand_id = ?
                   AND manager_user_id = ?
                   AND status NOT IN ('cancelled','completed')",
                [$brandId, $hrmsUserId]
            );
            $managedCount = (int) ($managedRow['total'] ?? 0);

            // A manager is anyone with field-enabled direct reports (Employee Master
            // reporting line), not only someone who already owns an assignment.
            $teamCount = count($this->fieldTeamEmployeeIds($brandId, $hrmsUserId));
        }

        // Agent and manager are independent roles; one person can hold both.
        $isFieldAgent = $profileCount > 0 || $assignedCount > 0;
        $hasTeam = $teamCount > 0;
        $hasManagedWork = $managedCount > 0 || $hasTeam;
        $canOpen = $canViewByPermission || $isFieldAgent || $hasManagedWork;
        $canReview = $canManage || $hasManagedWork;
        $isManager = $canManage || $canViewByPermission || $hasManagedWork;

        $defaultTab = 'assignments';
        if (!$canManage && $isManager && $hasManagedWork) {
            $defaultTab = 'review';
        } elseif (!$canManage && $isFieldAgent) {
            $defaultTab = 'mywork';
        }

        return array(
            'can_open' => $canOpen,
            'can_view' => $canOpen,
            'can_manage' => $canManage,
            'can_create_assignments' => $canManage,
            'can_configure_profiles' => $canManage,
            'can_review' => $canReview,
            'can_start_own_tracking' => $canManage || $isFieldAgent,
            'is_field_agent' => $isFieldAgent,
            'has_assigned_work' => $assignedCount > 0,
            'has_managed_work' => $hasManagedWork,
            'has_team' => $hasTeam,
            'team_count' => $teamCount,
            'is_manager' => $isManager,
            'can_reassign' => $canManage || $hasManagedWork,
            'profile_count' => $profileCount,
            'assigned_count' => $assignedCount,
            'managed_count' => $managedCount,
            'default_tab' => $defaultTab,
            'source' => $canViewByPermission ? 'permission' : ($isFieldAgent ? 'field_agent' : ($hasManagedWork ? 'manager_assignment' : 'none')),
        );
    }

    public function getPageData($brandId, array $context = [], array $filters = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $permissions = is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
        $roleKeys = is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array();
        $hrmsUserId = (int) ($context['hrms_user_id'] ?? 0);
        $access = $this->getAccessSummary($brandId, $hrmsUserId, $permissions, $roleKeys);

        // Non-admin field agents only see their own work; assignment managers see their review queue.
        $scopedFilters = $filters;
        // A person can be a field agent AND a manager. Manager scope wins for the
        // management workspaces; their own assignments always remain in My Work
        // (my_assignments / my_history_assignments below).
        if (empty($access['can_manage']) && $hrmsUserId > 0) {
            if (!empty($access['has_managed_work'])) {
                $scopedFilters['manager_scope_user_id'] = $hrmsUserId;
            } elseif (!empty($access['has_assigned_work']) || !empty($access['is_field_agent'])) {
                $scopedFilters['employee_user_id'] = $hrmsUserId;
            }
        }

        $lookups = $this->getLookups($brandId);

        // Keep daily working screens clean. Finished work becomes Work Proof/History,
        // not a growing active queue.
        $activeFilters = $scopedFilters;
        if ((string) ($activeFilters['status'] ?? '') === '') {
            $activeFilters['status'] = 'draft,assigned,accepted,tracking_active,reached,work_completed,submitted,manager_review';
        }
        $assignments = $this->getAssignments($brandId, $activeFilters);

        $myActiveFilters = array_merge($filters, array('employee_user_id' => $hrmsUserId));
        if ((string) ($myActiveFilters['status'] ?? '') === '') {
            $myActiveFilters['status'] = 'draft,assigned,accepted,tracking_active,reached,work_completed,submitted,manager_review';
        }
        $myWork = $hrmsUserId > 0 ? $this->getAssignments($brandId, $myActiveFilters) : array();

        $historyFilters = $scopedFilters;
        $historyFilters['date'] = ''; // History should not be locked to today's toolbar date by default.
        $historyFilters['history'] = 1;
        $historyFilters['limit'] = 120;
        $historyAssignments = $this->getAssignments($brandId, $historyFilters);

        $myHistory = array();
        if ($hrmsUserId > 0) {
            $myHistoryFilters = array_merge($filters, array('employee_user_id' => $hrmsUserId, 'history' => 1, 'date' => '', 'limit' => 80));
            $myHistory = $this->getAssignments($brandId, $myHistoryFilters);
        }

        $archivedAssignments = array();
        if (!empty($access['can_manage'])) {
            $archiveFilters = $filters;
            $archiveFilters['date'] = '';
            $archiveFilters['archived'] = '1';
            $archiveFilters['limit'] = 80;
            $archivedAssignments = $this->getAssignments($brandId, $archiveFilters);
        }

        $reviewFilters = array_merge($filters, ['status' => 'submitted,manager_review']);
        if (empty($access['can_manage']) && !empty($access['has_managed_work']) && $hrmsUserId > 0) {
            $reviewFilters['manager_scope_user_id'] = $hrmsUserId;
        }

        return [
            'stats' => $this->getStats($brandId),
            'work_types' => $this->getWorkTypes($brandId),
            'assignments' => $assignments,
            'my_assignments' => $myWork,
            'history_assignments' => $historyAssignments,
            'my_history_assignments' => $myHistory,
            'archived_assignments' => $archivedAssignments,
            'review_queue' => $this->getAssignments($brandId, $reviewFilters),
            'field_profiles' => $this->getFieldEmployeeProfiles($brandId),
            'lookups' => $lookups,
            'filters' => $filters,
            'tracking_summary' => $this->getTrackingSummary($brandId),
            'field_operations_access' => $access,
        ];
    }

    public function getStats($brandId): array
    {
        $assignments = $this->fieldTable('assignments');
        $profiles = $this->fieldTable('profiles');

        $archiveWhere = $this->safeColumnExists($assignments, 'archived_at') ? ' AND archived_at IS NULL' : '';
        $row = $this->fetchOne(
            "SELECT
                COUNT(*) AS total_assignments,
                SUM(status IN ('assigned','accepted','tracking_active','reached','work_completed','submitted','manager_review')) AS open_assignments,
                SUM(status = 'tracking_active') AS tracking_active,
                SUM(status = 'manager_review') AS pending_review,
                SUM(status IN ('approved','completed')) AS completed_assignments,
                SUM(assignment_date = CURDATE()) AS today_assignments
             FROM {$assignments}
             WHERE brand_id = ?{$archiveWhere}",
            [$brandId]
        );

        $profileRow = array('field_profiles' => 0);
        if ($this->safeTableExists($profiles)) {
            $profileRow = $this->fetchOne(
                "SELECT COUNT(*) AS field_profiles
                 FROM {$profiles}
                 WHERE brand_id = ?
                   AND status = 'active'",
                array($brandId)
            );
        }

        return [
            'total_assignments' => (int) ($row['total_assignments'] ?? 0),
            'open_assignments' => (int) ($row['open_assignments'] ?? 0),
            'tracking_active' => (int) ($row['tracking_active'] ?? 0),
            'pending_review' => (int) ($row['pending_review'] ?? 0),
            'completed_assignments' => (int) ($row['completed_assignments'] ?? 0),
            'today_assignments' => (int) ($row['today_assignments'] ?? 0),
            'field_profiles' => (int) ($profileRow['field_profiles'] ?? 0),
        ];
    }

    public function getLookups($brandId): array
    {
        $users = $this->tableName('users');
        $branches = $this->tableName('branches');
        $departments = $this->tableName('departments');
        $designations = $this->tableName('designations');

        // Keep the full employee list only for Field Agent configuration.
        // Assignment/dispatch controls get a separate field_employees list so
        // ordinary HRMS employees never appear as assignable field workers.
        $employees = $this->fetchAll(
            "SELECT id, factor_user_id, employee_code, display_name, work_email, branch_id, department_id, designation_id, status
             FROM {$users}
             WHERE brand_id = ? AND user_type = 'employee'
             ORDER BY status = 'active' DESC, display_name ASC
             LIMIT 700",
            [$brandId]
        );
        $activeEmployees = array_values(array_filter($employees, function ($employee) {
            return (string) ($employee['status'] ?? '') === 'active';
        }));

        return [
            'employees' => $employees,
            'field_employees' => $this->filterFieldWorkEnabledEmployees($brandId, $activeEmployees),
            'managers' => $this->fetchAll(
                "SELECT id, factor_user_id, employee_code, display_name, work_email, branch_id, department_id, designation_id, status
                 FROM {$users}
                 WHERE brand_id = ? AND status = 'active'
                 ORDER BY display_name ASC
                 LIMIT 700",
                [$brandId]
            ),
            'branches' => $this->fetchAll(
                "SELECT id, branch_name, branch_code, status FROM {$branches} WHERE brand_id = ? ORDER BY branch_name ASC",
                [$brandId]
            ),
            'departments' => $this->fetchAll(
                "SELECT id, branch_id, department_name, department_code, status FROM {$departments} WHERE brand_id = ? ORDER BY department_name ASC",
                [$brandId]
            ),
            'designations' => $this->fetchAll(
                "SELECT id, department_id, designation_name, designation_code, status FROM {$designations} WHERE brand_id = ? ORDER BY designation_name ASC",
                [$brandId]
            ),
        ];
    }

    public function getWorkTypes($brandId): array
    {
        $table = $this->fieldTable('work_types');
        return $this->fetchAll(
            "SELECT * FROM {$table} WHERE brand_id = ? ORDER BY status = 'active' DESC, sort_order ASC, type_name ASC",
            [$brandId]
        );
    }

    public function getFieldEmployeeProfiles($brandId): array
    {
        $profiles = $this->fieldTable('profiles');
        if (!$this->safeTableExists($profiles)) {
            return array();
        }

        $users = $this->tableName('users');
        $departments = $this->tableName('departments');
        $jobTable = $this->tableName('employee_job_assignments');

        $hasJobTable = $this->safeTableExists($jobTable);
        $hasTravelPolicyCol = $this->safeColumnExists($profiles, 'travel_policy_id');
        $managerJoin = '';
        $managerSelect = 'NULL AS manager_name, NULL AS manager_user_id';
        if ($hasJobTable) {
            $managerSelect = 'mgr.display_name AS manager_name, j.reports_to_user_id AS manager_user_id';
            $managerJoin = "LEFT JOIN (
                    SELECT j1.user_id, j1.brand_id, j1.reports_to_user_id
                    FROM {$jobTable} j1
                    INNER JOIN (
                        SELECT user_id, brand_id, MAX(id) AS max_id
                        FROM {$jobTable}
                        WHERE brand_id = ?
                          AND status = 'active'
                        GROUP BY user_id, brand_id
                    ) jx ON jx.max_id = j1.id
                ) j ON j.user_id = p.user_id AND j.brand_id = p.brand_id
                LEFT JOIN {$users} mgr ON mgr.id = j.reports_to_user_id AND mgr.brand_id = p.brand_id";
        }

        $travelSelect = 'NULL AS travel_policy_name, NULL AS travel_policy_method, NULL AS travel_policy_fuel, NULL AS travel_policy_rate, NULL AS travel_policy_currency';
        $travelJoin = '';
        if ($hasTravelPolicyCol && $this->safeTableExists('hrms_field_travel_policies')) {
            $travelSelect = 'tp.policy_name AS travel_policy_name, tp.calculation_method AS travel_policy_method, tp.fuel_energy_type AS travel_policy_fuel, tp.rate_per_km AS travel_policy_rate, tp.mileage_km_per_liter AS travel_policy_mileage, tp.fuel_price_per_liter AS travel_policy_fuel_price, tp.currency AS travel_policy_currency, tp.vehicle_type AS travel_policy_vehicle';
            $travelJoin = 'LEFT JOIN hrms_field_travel_policies tp ON tp.id = p.travel_policy_id AND tp.brand_id = p.brand_id';
        }

        $sql = "SELECT
                p.*,
                u.employee_code,
                u.display_name,
                u.factor_user_id,
                u.branch_id,
                u.department_id,
                u.designation_id,
                u.status AS employee_status,
                d.department_name,
                {$managerSelect},
                {$travelSelect}
             FROM {$profiles} p
             INNER JOIN {$users} u
               ON u.id = p.user_id
              AND u.brand_id = p.brand_id
              AND u.user_type = 'employee'
             LEFT JOIN {$departments} d
               ON d.id = u.department_id
              AND d.brand_id = p.brand_id
             {$managerJoin}
             {$travelJoin}
             WHERE p.brand_id = ?
             ORDER BY p.status = 'active' DESC, u.display_name ASC";

        $params = $hasJobTable ? array($brandId, $brandId) : array($brandId);
        return $this->fetchAll($sql, $params);
    }

    /**
     * Idempotent reconciliation helper:
     * Copy legitimate active Attendance field_work profiles into
     * hrms_field_employee_profiles when a Field Ops profile is missing.
     *
     * Does not overwrite existing Field Ops profiles.
     * Does not enable inactive/exited employees.
     */
    public function reconcileFieldEmployeeProfilesFromAttendance($brandId = 0, int $actorUserId = 0): array
    {
        $newTable = $this->fieldTable('profiles');
        $oldTable = 'hrms_employee_attendance_profiles';
        $users = $this->tableName('users');

        if (!$this->safeTableExists($newTable) || !$this->safeTableExists($oldTable)) {
            return array(
                'success' => false,
                'message' => 'Required profile tables are not available.',
                'inserted' => 0,
                'skipped_existing' => 0,
                'skipped_ineligible' => 0,
            );
        }

        $whereBrand = '';
        $params = array();
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) !== '') {
            $whereBrand = ' AND p.brand_id = ?';
            $params[] = $brandId;
        }

        $candidates = $this->fetchAll(
            "SELECT
                p.brand_id,
                p.user_id,
                p.profile_name,
                p.config_json,
                u.status AS employee_status,
                u.user_type,
                n.id AS existing_new_id
             FROM {$oldTable} p
             INNER JOIN {$users} u
               ON u.id = p.user_id
              AND u.brand_id = p.brand_id
             LEFT JOIN {$newTable} n
               ON n.brand_id = p.brand_id
              AND n.user_id = p.user_id
             WHERE p.profile_type = 'field_work'
               AND p.status = 'active'
               {$whereBrand}
             ORDER BY p.brand_id ASC, p.user_id ASC",
            $params
        );

        $inserted = 0;
        $skippedExisting = 0;
        $skippedIneligible = 0;

        foreach ($candidates as $row) {
            if (!empty($row['existing_new_id'])) {
                $skippedExisting++;
                continue;
            }
            if ((string) ($row['user_type'] ?? '') !== 'employee' || (string) ($row['employee_status'] ?? '') !== 'active') {
                $skippedIneligible++;
                continue;
            }

            $cfg = $this->decodeJsonValue($row['config_json'] ?? '{}');
            $payload = array(
                'user_id' => (int) ($row['user_id'] ?? 0),
                'profile_name' => $this->valueOrFallback($row['profile_name'] ?? '', 'Field Agent'),
                'tracking_required' => array_key_exists('tracking_required', $cfg) ? (!empty($cfg['tracking_required']) ? 1 : 0) : 1,
                'proof_required' => array_key_exists('proof_required', $cfg) ? (!empty($cfg['proof_required']) ? 1 : 0) : 1,
                'geofence_required' => array_key_exists('geofence_required', $cfg) ? (!empty($cfg['geofence_required']) ? 1 : 0) : 1,
                'manager_review_required' => array_key_exists('manager_review_required', $cfg) ? (!empty($cfg['manager_review_required']) ? 1 : 0) : 1,
                'default_radius_meters' => isset($cfg['default_radius_meters']) ? $cfg['default_radius_meters'] : 100,
                'status' => 'active',
                'notes' => 'Reconciled from Attendance field_work profile',
            );

            $newId = $this->saveFieldEmployeeProfile(\App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? ''), $payload, $actorUserId);
            if ($newId > 0) {
                $inserted++;
            } else {
                $skippedIneligible++;
            }
        }

        return array(
            'success' => true,
            'message' => 'Field Agent reconciliation completed.',
            'candidates' => count($candidates),
            'inserted' => $inserted,
            'skipped_existing' => $skippedExisting,
            'skipped_ineligible' => $skippedIneligible,
        );
    }

    /**
     * Field Operations eligibility authority.
     *
     * Source of truth: hrms_field_employee_profiles. This table is owned by
     * Field Operations and is independent of other HRMS profile systems.
     */
    public function isFieldWorkEnabled($brandId, int $employeeUserId): bool
    {
        $profiles = $this->fieldTable('profiles');
        if (!$this->safeTableExists($profiles) || \App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeUserId <= 0) {
            return false;
        }

        $row = $this->fetchOne(
            "SELECT id FROM {$profiles}
             WHERE brand_id = ?
               AND user_id = ?
               AND status = 'active'
             LIMIT 1",
            array($brandId, $employeeUserId)
        );
        return !empty($row);
    }

    /**
     * Filter a candidate employee list down to enabled Field Operations users.
     */
    protected function filterFieldWorkEnabledEmployees($brandId, array $employees): array
    {
        $profiles = $this->fieldTable('profiles');
        if (!$this->safeTableExists($profiles)) {
            return array();
        }

        $userIds = array();
        foreach ($employees as $emp) {
            $id = (int) ($emp['id'] ?? 0);
            if ($id > 0) {
                $userIds[$id] = true;
            }
        }
        $userIds = array_keys($userIds);
        if (empty($userIds)) {
            return array();
        }

        $placeholders = implode(',', array_fill(0, count($userIds), '?'));
        $enabledRows = $this->fetchAll(
            "SELECT DISTINCT p.user_id
             FROM {$profiles} p
             WHERE p.brand_id = ?
               AND p.status = 'active'
               AND p.user_id IN ({$placeholders})",
            array_merge(array($brandId), $userIds)
        );

        $enabled = array();
        foreach ($enabledRows as $row) {
            $enabled[(int) ($row['user_id'] ?? 0)] = true;
        }

        $filtered = array();
        foreach ($employees as $emp) {
            $id = (int) ($emp['id'] ?? 0);
            if ($id > 0 && isset($enabled[$id])) {
                $filtered[] = $emp;
            }
        }

        return $filtered;
    }

    public function getAssignments($brandId, array $filters = []): array
    {
        $table = $this->fieldTable('assignments');
        $types = $this->fieldTable('work_types');
        $users = $this->tableName('users');
        $branches = $this->tableName('branches');
        $departments = $this->tableName('departments');

        $where = ['a.brand_id = ?'];
        $params = [$brandId];

        $hasArchiveColumns = $this->safeColumnExists($table, 'archived_at');
        $archivedFilter = $this->safeString($filters['archived'] ?? '0');
        if ($hasArchiveColumns) {
            if ($archivedFilter === '1') {
                $where[] = 'a.archived_at IS NOT NULL';
            } elseif ($archivedFilter !== 'all') {
                $where[] = 'a.archived_at IS NULL';
            }
        }

        if (!empty($filters['history']) && (string) ($filters['status'] ?? '') === '') {
            $filters['status'] = 'approved,completed,rejected,cancelled';
        }

        $date = $this->safeString($filters['date'] ?? '');
        if ($date !== '') {
            $where[] = 'a.assignment_date = ?';
            $params[] = $date;
        }

        $assignmentId = (int) ($filters['assignment_id'] ?? 0);
        if ($assignmentId > 0) {
            $where[] = 'a.id = ?';
            $params[] = $assignmentId;
        }

        $employeeId = (int) ($filters['employee_user_id'] ?? 0);
        if ($employeeId > 0) {
            $where[] = 'a.employee_user_id = ?';
            $params[] = $employeeId;
        }

        $managerId = (int) ($filters['manager_user_id'] ?? 0);
        if ($managerId > 0) {
            $where[] = 'a.manager_user_id = ?';
            $params[] = $managerId;
        }

        // Manager scope: assignments I manage, or assigned to my field-enabled direct reports.
        $scopeManagerId = (int) ($filters['manager_scope_user_id'] ?? 0);
        if ($scopeManagerId > 0) {
            $teamIds = $this->fieldTeamEmployeeIds($brandId, $scopeManagerId);
            if (!empty($teamIds)) {
                $where[] = '(a.manager_user_id = ? OR a.employee_user_id IN (' . implode(',', array_fill(0, count($teamIds), '?')) . '))';
                $params[] = $scopeManagerId;
                foreach ($teamIds as $teamId) {
                    $params[] = $teamId;
                }
            } else {
                $where[] = 'a.manager_user_id = ?';
                $params[] = $scopeManagerId;
            }
        }
        $status = $this->safeString($filters['status'] ?? '');
        if ($status !== '') {
            $statusValues = array_values(array_filter(array_map('trim', explode(',', $status))));
            if (!empty($statusValues)) {
                $where[] = 'a.status IN (' . implode(',', array_fill(0, count($statusValues), '?')) . ')';
                foreach ($statusValues as $value) {
                    $params[] = $value;
                }
            }
        }

        $keyword = $this->safeString($filters['q'] ?? '');
        if ($keyword !== '') {
            $like = '%' . $keyword . '%';
            $where[] = '(a.assignment_no LIKE ? OR a.title LIKE ? OR a.site_name LIKE ? OR a.client_name LIKE ? OR emp.display_name LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $limit = $this->safeLimit($filters['limit'] ?? 80, 80, 250);

        $rows = $this->fetchAll(
            "SELECT
                a.*,
                wt.type_name AS work_type_name,
                wt.type_code AS work_type_code,
                emp.display_name AS employee_name,
                emp.employee_code AS employee_code,
                emp.factor_user_id AS employee_factor_user_id,
                emp.work_email AS employee_email,
                mgr.display_name AS manager_name,
                b.branch_name,
                d.department_name
             FROM {$table} a
             LEFT JOIN {$types} wt ON wt.id = a.work_type_id
             LEFT JOIN {$users} emp ON emp.id = a.employee_user_id
             LEFT JOIN {$users} mgr ON mgr.id = a.manager_user_id
             LEFT JOIN {$branches} b ON b.id = a.branch_id
             LEFT JOIN {$departments} d ON d.id = a.department_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY a.assignment_date DESC, a.id DESC
             LIMIT {$limit}",
            $params
        );

        foreach ($rows as $index => $row) {
            $rows[$index]['checklist'] = $this->decodeJsonValue($row['checklist_json'] ?? '[]');
            $policyJson = $row['work_policy_snapshot_json'] ?? '{}';
            $rows[$index]['work_policy_snapshot'] = $this->decodeJsonValue($policyJson);
            if (!empty($row['tracking_session_id'])) {
                $rows[$index]['tracking'] = $this->getTrackingSessionSnapshot((int) $row['tracking_session_id']);
            } else {
                $rows[$index]['tracking'] = [];
            }
            $dayRecords = $this->getAssignmentDayRecords($brandId, (int) ($row['id'] ?? 0));
            $rows[$index]['day_records'] = $dayRecords;
            $rows[$index]['latest_day'] = !empty($dayRecords) ? $dayRecords[count($dayRecords) - 1] : array();
            $rows[$index]['today_day'] = $this->findAssignmentDayRecord($dayRecords, date('Y-m-d'));
            $rows[$index]['lifecycle'] = $this->assignmentLifecycle($row, $dayRecords, date('Y-m-d'));
        }

        return $rows;
    }

    public function getAssignmentById($brandId, int $assignmentId): array
    {
        $rows = $this->getAssignments($brandId, ['assignment_id' => $assignmentId, 'limit' => 1, 'archived' => 'all']);
        if (!empty($rows)) {
            foreach ($rows as $row) {
                if ((int) ($row['id'] ?? 0) === $assignmentId) {
                    $row['events'] = $this->getAssignmentEvents($brandId, $assignmentId);
                    $row['day_records'] = $this->getAssignmentDayRecords($brandId, $assignmentId);
                    $row['lifecycle'] = $this->assignmentLifecycle($row, $row['day_records'], date('Y-m-d'));
                    return $this->enrichAssignmentNotesFields($row);
                }
            }
        }

        $table = $this->fieldTable('assignments');
        $row = $this->fetchOne("SELECT * FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", [$assignmentId, $brandId]);
        if (!empty($row)) {
            $row['checklist'] = $this->decodeJsonValue($row['checklist_json'] ?? '[]');
            $row['tracking'] = !empty($row['tracking_session_id']) ? $this->getTrackingSessionSnapshot((int) $row['tracking_session_id']) : [];
            $row['events'] = $this->getAssignmentEvents($brandId, $assignmentId);
            $row['day_records'] = $this->getAssignmentDayRecords($brandId, $assignmentId);
            $row['lifecycle'] = $this->assignmentLifecycle($row, $row['day_records'], date('Y-m-d'));
            $row = $this->enrichAssignmentNotesFields($row);
        }
        return $row;
    }

    /**
     * Surface draft / submitted employee notes from day records for UI consumers.
     * Notes are stored in assignment_days.employee_input_json, not on assignments.
     */
    protected function enrichAssignmentNotesFields(array $row): array
    {
        $days = is_array($row['day_records'] ?? null) ? $row['day_records'] : array();
        $latestInput = array();
        $savedAt = '';
        foreach ($days as $day) {
            $input = is_array($day['employee_input'] ?? null) ? $day['employee_input'] : array();
            if (empty($input)) {
                continue;
            }
            $latestInput = $input;
            $savedAt = (string) ($day['updated_at'] ?? $day['created_at'] ?? '');
        }
        $draft = trim((string) ($latestInput['employee_notes_draft'] ?? ($latestInput['employee_notes'] ?? '')));
        $submitted = trim((string) ($latestInput['employee_notes'] ?? ''));
        $notesState = (string) ($latestInput['notes_state'] ?? '');
        if ($notesState === '' && $submitted !== '') {
            $notesState = !empty($latestInput['final_submit']) || in_array(strtolower((string) ($row['status'] ?? '')), array('submitted', 'manager_review', 'approved', 'completed', 'rejected'), true)
                ? 'submitted'
                : 'draft';
        }
        $row['employee_notes'] = $submitted !== '' ? $submitted : $draft;
        $row['employee_notes_draft'] = $draft;
        $row['employee_notes_state'] = $notesState !== '' ? $notesState : ($draft !== '' ? 'draft' : '');
        $row['employee_notes_saved_at'] = $savedAt;
        $row['site_observations'] = trim((string) ($latestInput['site_observations'] ?? ''));
        $row['issue_notes'] = trim((string) ($latestInput['issue_notes'] ?? ''));
        $row['follow_up_notes'] = trim((string) ($latestInput['follow_up_notes'] ?? ''));
        return $row;
    }

    public function getAssignmentEvents($brandId, int $assignmentId, int $limit = 80): array
    {
        $assignmentId = $this->positiveInt($assignmentId);
        $limit = max(1, min((int) $limit, 200));
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $assignmentId <= 0) {
            return array();
        }

        $table = $this->fieldTable('events');
        return $this->fetchAll(
            "SELECT *
             FROM {$table}
             WHERE brand_id = ?
               AND assignment_id = ?
             ORDER BY id ASC
             LIMIT {$limit}",
            [$brandId, $assignmentId]
        );
    }


    public function getAssignmentDayRecords($brandId, int $assignmentId): array
    {
        $assignmentId = $this->positiveInt($assignmentId);
        $table = $this->fieldTable('assignment_days');
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $assignmentId <= 0 || !$this->safeTableExists($table)) {
            return array();
        }

        $rows = $this->fetchAll(
            "SELECT *
             FROM {$table}
             WHERE brand_id = ?
               AND assignment_id = ?
             ORDER BY assignment_date ASC, id ASC",
            array($brandId, $assignmentId)
        );

        foreach ($rows as $index => $row) {
            $rows[$index]['tracking_summary'] = $this->decodeJsonValue($row['tracking_summary_json'] ?? '{}');
            $rows[$index]['employee_input'] = $this->decodeJsonValue($row['employee_input_json'] ?? '{}');
            $rows[$index]['exception_summary'] = $this->decodeJsonValue($row['exception_summary_json'] ?? '[]');
            if (!empty($row['tracking_session_id'])) {
                $rows[$index]['tracking'] = $this->getTrackingSessionSnapshot((int) $row['tracking_session_id']);
            } else {
                $rows[$index]['tracking'] = array();
            }
        }

        return $rows;
    }

    protected function findAssignmentDayRecord(array $records, string $date): array
    {
        foreach ($records as $record) {
            if ((string) ($record['assignment_date'] ?? '') === $date) {
                return $record;
            }
        }
        return array();
    }

    protected function activeWorkDateFromPayload(array $data, array $assignment = array()): string
    {
        $date = $this->normalDate($data['work_date'] ?? ($data['assignment_date'] ?? null), '');
        if ($date !== '') {
            return $date;
        }
        $assignmentDate = (string) ($assignment['assignment_date'] ?? '');
        if ($assignmentDate !== '') {
            return $assignmentDate;
        }
        return date('Y-m-d');
    }

    /**
     * The employee lifecycle is deliberately additive. Existing manager-facing
     * assignment statuses continue to use tracking_active/submitted while the
     * assignment-day input records the employee's real travel/check-in/work
     * milestones. This keeps legacy assignments and manager reports compatible.
     */
    protected function assignmentLifecycle(array $assignment, array $dayRecords = array(), string $workDate = ''): array
    {
        $workDate = $workDate !== '' ? $workDate : $this->activeWorkDateFromPayload(array(), $assignment);
        $day = $this->findAssignmentDayRecord($dayRecords, $workDate);
        if (empty($day) && !empty($dayRecords)) {
            $day = $dayRecords[count($dayRecords) - 1];
        }
        $input = is_array($day['employee_input'] ?? null) ? $day['employee_input'] : array();
        $stage = 'assigned';
        if (!empty($input['work_started_at'])) {
            $stage = 'working';
        } elseif (!empty($input['checked_in_at'])) {
            $stage = 'at_site';
        } elseif (!empty($input['travel_started_at'])) {
            $stage = 'travelling';
        } elseif ((string) ($assignment['status'] ?? '') === 'tracking_active') {
            // Legacy sessions did not record a distinct travel action.
            $stage = 'tracking_active';
        }

        return array(
            'stage' => $stage,
            'travel_started_at' => (string) ($input['travel_started_at'] ?? ''),
            'checked_in_at' => (string) ($input['checked_in_at'] ?? ''),
            'work_started_at' => (string) ($input['work_started_at'] ?? ''),
            'check_in_lat' => $input['check_in_lat'] ?? null,
            'check_in_lng' => $input['check_in_lng'] ?? null,
            'check_in_distance_meters' => $input['check_in_distance_meters'] ?? null,
            'check_in_source' => (string) ($input['check_in_source'] ?? ''),
        );
    }

    protected function updateAssignmentDayLifecycle($brandId, array $assignment, int $actorUserId, array $changes, array $data = array()): bool
    {
        $table = $this->fieldTable('assignment_days');
        if (!$this->safeTableExists($table) || !$this->safeColumnExists($table, 'employee_input_json')) {
            return false;
        }

        $assignmentId = (int) ($assignment['id'] ?? 0);
        if ($assignmentId <= 0) {
            return false;
        }
        $workDate = $this->activeWorkDateFromPayload($data, $assignment);
        $records = $this->getAssignmentDayRecords($brandId, $assignmentId);
        $day = $this->findAssignmentDayRecord($records, $workDate);
        if (empty($day)) {
            return false;
        }

        $input = is_array($day['employee_input'] ?? null) ? $day['employee_input'] : array();
        foreach ($changes as $key => $value) {
            $input[$key] = $value;
        }
        $now = $this->now();
        return $this->updateRows($table, array(
            'employee_input_json' => $this->jsonValue($input),
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $now,
        ), array(
            'id' => (int) ($day['id'] ?? 0),
            'brand_id' => $brandId,
        ));
    }

    protected function fieldProfileForEmployee($brandId, int $employeeUserId): array
    {
        $table = $this->fieldTable('profiles');
        if (!$this->safeTableExists($table)) {
            return array();
        }
        return $this->fetchOne(
            "SELECT * FROM {$table} WHERE brand_id = ? AND user_id = ? AND status = 'active' LIMIT 1",
            array($brandId, $employeeUserId)
        );
    }

    protected function lifecycleDistanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earth = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) * sin($dLat / 2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) * sin($dLng / 2);
        return $earth * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    protected function upsertAssignmentDayStart($brandId, array $assignment, int $sessionId, array $data, array $snapshot, int $userId): void
    {
        $table = $this->fieldTable('assignment_days');
        if (!$this->safeTableExists($table)) {
            return;
        }

        $assignmentId = (int) ($assignment['id'] ?? 0);
        if ($assignmentId <= 0) {
            return;
        }

        $workDate = $this->activeWorkDateFromPayload($data, $assignment);
        $employeeUserId = (int) ($assignment['employee_user_id'] ?? 0);
        $managerUserId = (int) ($assignment['manager_user_id'] ?? 0);
        $startedAt = $this->nullableDateTime($data['tracking_started_at'] ?? ($snapshot['started_at'] ?? null)) ?: $this->now();
        $sessionNo = $this->nullIfEmpty($data['tracking_session_no'] ?? ($snapshot['session_no'] ?? null));
        $now = $this->now();

        $hasStartedAt = $this->safeColumnExists($table, 'started_at');
        $hasDayAction = $this->safeColumnExists($table, 'day_action');

        if ($hasStartedAt || $hasDayAction) {
            $columns = array('brand_id', 'assignment_id', 'employee_user_id', 'manager_user_id', 'assignment_date', 'tracking_session_id', 'session_no', 'day_status', 'evidence_status', 'created_by_user_id', 'updated_by_user_id', 'created_at', 'updated_at');
            $values = array($brandId, $assignmentId, $employeeUserId, $managerUserId > 0 ? $managerUserId : null, $workDate, $sessionId, $sessionNo, 'tracking_active', 'collecting', $userId > 0 ? $userId : null, $userId > 0 ? $userId : null, $now, $now);
            if ($hasStartedAt) {
                $columns[] = 'started_at';
                $values[] = $startedAt;
            }
            if ($hasDayAction) {
                $columns[] = 'day_action';
                $values[] = 'continue_tomorrow';
            }
            $placeholders = implode(',', array_fill(0, count($columns), '?'));
            $quoted = '`' . implode('`,`', $columns) . '`';
            $updates = array('`tracking_session_id` = VALUES(`tracking_session_id`)', '`session_no` = VALUES(`session_no`)', "`day_status` = 'tracking_active'", "`evidence_status` = 'collecting'", '`updated_by_user_id` = VALUES(`updated_by_user_id`)', '`updated_at` = VALUES(`updated_at`)');
            if ($hasStartedAt) {
                $updates[] = '`started_at` = COALESCE(`started_at`, VALUES(`started_at`))';
            }
            if ($hasDayAction) {
                $updates[] = '`day_action` = VALUES(`day_action`)';
            }
            $sql = "INSERT INTO {$table} ({$quoted}) VALUES ({$placeholders}) ON DUPLICATE KEY UPDATE " . implode(', ', $updates);
            $this->executeStatement($sql, $values);
            return;
        }

        $sql = "INSERT INTO {$table}
            (`brand_id`, `assignment_id`, `employee_user_id`, `manager_user_id`, `assignment_date`, `tracking_session_id`, `session_no`, `day_status`, `evidence_status`, `created_by_user_id`, `updated_by_user_id`, `created_at`, `updated_at`)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'tracking_active', 'collecting', ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                `tracking_session_id` = VALUES(`tracking_session_id`),
                `session_no` = VALUES(`session_no`),
                `day_status` = 'tracking_active',
                `evidence_status` = 'collecting',
                `updated_by_user_id` = VALUES(`updated_by_user_id`),
                `updated_at` = VALUES(`updated_at`)";
        $this->executeStatement($sql, array($brandId, $assignmentId, $employeeUserId, $managerUserId > 0 ? $managerUserId : null, $workDate, $sessionId, $sessionNo, $userId > 0 ? $userId : null, $userId > 0 ? $userId : null, $now, $now));
    }

    public function saveFieldEmployeeProfile($brandId, array $data, int $userId): int
    {
        $table = $this->fieldTable('profiles');
        if (!$this->safeTableExists($table)) {
            return 0;
        }

        $employeeId = $this->positiveInt($data['user_id'] ?? ($data['employee_user_id'] ?? null));
        if ($employeeId <= 0 || !$this->employeeBelongsToBrand($brandId, $employeeId)) {
            return 0;
        }

        $users = $this->tableName('users');
        $employee = $this->fetchOne(
            "SELECT id, status, user_type FROM {$users} WHERE id = ? AND brand_id = ? LIMIT 1",
            array($employeeId, $brandId)
        );
        if (empty($employee) || (string) ($employee['user_type'] ?? '') !== 'employee' || (string) ($employee['status'] ?? '') !== 'active') {
            return 0;
        }

        $existing = $this->fetchOne(
            "SELECT id FROM {$table} WHERE brand_id = ? AND user_id = ? LIMIT 1",
            array($brandId, $employeeId)
        );

        $payload = array(
            'profile_name' => $this->valueOrFallback($data['profile_name'] ?? '', 'Field Agent'),
            'tracking_required' => array_key_exists('tracking_required', $data) ? (!empty($data['tracking_required']) ? 1 : 0) : 1,
            'proof_required' => array_key_exists('proof_required', $data) ? (!empty($data['proof_required']) ? 1 : 0) : 1,
            'geofence_required' => array_key_exists('geofence_required', $data) ? (!empty($data['geofence_required']) ? 1 : 0) : 1,
            'manager_review_required' => array_key_exists('manager_review_required', $data) ? (!empty($data['manager_review_required']) ? 1 : 0) : 1,
            'default_radius_meters' => $this->decimalOrNull($data['default_radius_meters'] ?? null) ?: 100,
            'status' => $this->cleanValue($data['status'] ?? 'active', array('active', 'inactive', 'archived'), 'active'),
            'notes' => $this->nullIfEmpty($data['notes'] ?? null),
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        );
        if ($this->safeColumnExists($table, 'travel_policy_id') && array_key_exists('travel_policy_id', $data)) {
            $tp = (int) ($data['travel_policy_id'] ?? 0);
            $payload['travel_policy_id'] = $tp > 0 ? $tp : null;
        }

        if (!empty($existing['id'])) {
            $id = (int) $existing['id'];
            return $this->updateRows($table, $payload, array('id' => $id, 'brand_id' => $brandId)) ? $id : 0;
        }

        $payload['brand_id'] = $brandId;
        $payload['user_id'] = $employeeId;
        $payload['created_by_user_id'] = $userId > 0 ? $userId : null;
        $payload['created_at'] = $this->now();
        return $this->insertRow($table, $payload);
    }

    public function changeFieldEmployeeProfileStatus($brandId, int $profileId, string $status, int $userId): bool
    {
        $table = $this->fieldTable('profiles');
        if (!$this->safeTableExists($table) || $profileId <= 0) {
            return false;
        }
        $status = $this->cleanValue($status, array('active', 'inactive', 'archived'), 'inactive');
        return $this->updateRows(
            $table,
            array('status' => $status, 'updated_by_user_id' => $userId > 0 ? $userId : null, 'updated_at' => $this->now()),
            array('id' => $profileId, 'brand_id' => $brandId)
        );
    }

    public function saveWorkType($brandId, array $data, int $userId): int
    {
        $table = $this->fieldTable('work_types');
        $id = (int) ($data['id'] ?? 0);
        $typeName = $this->safeString($data['type_name'] ?? '');
        if ($typeName === '') {
            return 0;
        }

        $payload = [
            'brand_id' => $brandId,
            'type_code' => $this->valueOrFallback($data['type_code'] ?? '', $this->makeCode('FWT', $typeName)),
            'type_name' => $typeName,
            'description' => $this->nullIfEmpty($data['description'] ?? null),
            'default_tracking_required' => !empty($data['default_tracking_required']) ? 1 : 0,
            'default_proof_required' => !empty($data['default_proof_required']) ? 1 : 0,
            'default_geofence_required' => !empty($data['default_geofence_required']) ? 1 : 0,
            'default_manager_review_required' => array_key_exists('default_manager_review_required', $data) ? (!empty($data['default_manager_review_required']) ? 1 : 0) : 1,
            'default_radius_meters' => $this->decimalOrNull($data['default_radius_meters'] ?? null),
            'default_duration_minutes' => $this->positiveInt($data['default_duration_minutes'] ?? null) ?: null,
            'status' => $this->cleanValue($data['status'] ?? 'active', ['active', 'inactive', 'archived'], 'active'),
            'sort_order' => $this->positiveInt($data['sort_order'] ?? null),
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        ];
        if ($id > 0) {
            $ok = $this->updateRows($table, $payload, ['id' => $id, 'brand_id' => $brandId]);
            if ($ok) {
                return $id;
            }
            return 0;
        }

        $payload['created_by_user_id'] = $userId > 0 ? $userId : null;
        $payload['created_at'] = $this->now();
        return $this->insertRow($table, $payload);
    }

    public function saveAssignment($brandId, array $data, int $userId): int
    {
        $this->lastAssignmentSaveError = '';
        $table = $this->fieldTable('assignments');
        $id = (int) ($data['id'] ?? 0);
        $employeeId = $this->positiveInt($data['employee_user_id'] ?? null);
        $title = $this->safeString($data['title'] ?? '');
        $assignmentDate = $this->normalDate($data['assignment_date'] ?? null, date('Y-m-d'));

        if ($employeeId <= 0 || $title === '') {
            return 0;
        }

        if (!$this->employeeBelongsToBrand($brandId, $employeeId)) {
            return 0;
        }

        // Field Ops eligibility restriction:
        // For brand-new assignments, the selected employee must be enabled for Field Operations.
        // Updating existing assignments is allowed to avoid corrupting historical evidence.
        if ($id <= 0 && !$this->isFieldWorkEnabled($brandId, $employeeId)) {
            return 0;
        }

        $workType = $this->workTypeById($brandId, $this->positiveInt($data['work_type_id'] ?? null));
        $radius = $this->decimalOrNull($data['destination_radius_meters'] ?? null);
        if ($radius === null && !empty($workType['default_radius_meters'])) {
            $radius = (float) $workType['default_radius_meters'];
        }

        $payload = [
            'brand_id' => $brandId,
            'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($data['branch_id'] ?? '') ?: null,
            'department_id' => $this->positiveInt($data['department_id'] ?? null) ?: null,
            'employee_user_id' => $employeeId,
            'manager_user_id' => $this->positiveInt($data['manager_user_id'] ?? null) ?: null,
            'work_type_id' => $this->positiveInt($data['work_type_id'] ?? null) ?: null,
            'assignment_no' => $this->valueOrFallback($data['assignment_no'] ?? '', $this->assignmentNo()),
            'assignment_date' => $assignmentDate,
            'title' => $title,
            'site_name' => $this->nullIfEmpty($data['site_name'] ?? null),
            'client_name' => $this->nullIfEmpty($data['client_name'] ?? null),
            'destination_address' => $this->nullIfEmpty($data['destination_address'] ?? null),
            'destination_lat' => $this->decimalOrNull($data['destination_lat'] ?? null),
            'destination_lng' => $this->decimalOrNull($data['destination_lng'] ?? null),
            'destination_radius_meters' => $radius,
            'expected_start_at' => $this->nullableDateTime($data['expected_start_at'] ?? null),
            'expected_end_at' => $this->nullableDateTime($data['expected_end_at'] ?? null),
            'tracking_required' => array_key_exists('tracking_required', $data) ? (!empty($data['tracking_required']) ? 1 : 0) : (int) ($workType['default_tracking_required'] ?? 1),
            'proof_required' => array_key_exists('proof_required', $data) ? (!empty($data['proof_required']) ? 1 : 0) : (int) ($workType['default_proof_required'] ?? 1),
            'geofence_required' => array_key_exists('geofence_required', $data) ? (!empty($data['geofence_required']) ? 1 : 0) : (int) ($workType['default_geofence_required'] ?? 1),
            'manager_review_required' => array_key_exists('manager_review_required', $data) ? (!empty($data['manager_review_required']) ? 1 : 0) : (int) ($workType['default_manager_review_required'] ?? 1),
            'priority' => $this->cleanValue($data['priority'] ?? 'normal', ['low', 'normal', 'high', 'urgent'], 'normal'),
            'status' => $this->cleanValue($data['status'] ?? 'assigned', ['draft', 'assigned', 'accepted', 'tracking_active', 'reached', 'work_completed', 'submitted', 'manager_review', 'approved', 'rejected', 'cancelled', 'completed'], 'assigned'),
            'checklist_json' => $this->jsonValue($this->parseChecklist($data['checklist'] ?? ($data['checklist_json'] ?? []))),
            'instructions' => $this->nullIfEmpty($data['instructions'] ?? null),
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        ];


        if ($this->safeColumnExists($table, 'assignment_start_date')) {
            $payload['assignment_start_date'] = $this->normalDate($data['assignment_start_date'] ?? $assignmentDate, $assignmentDate);
        }
        if ($this->safeColumnExists($table, 'assignment_end_date')) {
            $payload['assignment_end_date'] = $this->normalDate($data['assignment_end_date'] ?? $assignmentDate, $assignmentDate);
        }
        if ($this->safeColumnExists($table, 'multi_day_enabled')) {
            $startDate = (string) ($payload['assignment_start_date'] ?? $assignmentDate);
            $endDate = (string) ($payload['assignment_end_date'] ?? $assignmentDate);
            $payload['multi_day_enabled'] = ($startDate !== '' && $endDate !== '' && $endDate > $startDate) ? 1 : 0;
        }
        if ($this->safeColumnExists($table, 'trip_status')) {
            $payload['trip_status'] = $this->cleanValue($data['trip_status'] ?? 'open', array('open', 'in_progress', 'final_submitted', 'closed'), 'open');
        }
        if ($this->safeColumnExists($table, 'assignment_source')) {
            $payload['assignment_source'] = $this->cleanValue(
                $data['assignment_source'] ?? 'manager',
                array('manager', 'hr', 'employee_self', 'employee_adhoc'),
                'manager'
            );
        }
        if ($this->safeColumnExists($table, 'approval_policy')) {
            $payload['approval_policy'] = $this->cleanValue(
                $data['approval_policy'] ?? 'auto',
                array('auto', 'require_manager_approval'),
                'auto'
            );
        }

        $destinationError = $this->validateAssignmentDestination($payload);
        if ($destinationError !== '') {
            $this->lastAssignmentSaveError = $destinationError;
            return 0;
        }

        if ($id > 0) {
            $ok = $this->updateRows($table, $payload, ['id' => $id, 'brand_id' => $brandId]);
            if ($ok) {
                $this->addAssignmentEvent($brandId, $id, $userId, 'assignment_updated', 'Field assignment updated.', $payload);
                return $id;
            }
            return 0;
        }

        $payload['created_by_user_id'] = $userId > 0 ? $userId : null;
        $payload['created_at'] = $this->now();
        $newId = $this->insertRow($table, $payload);
        if ($newId > 0) {
            $this->addAssignmentEvent($brandId, $newId, $userId, 'assignment_created', 'Field assignment created.', $payload);
        }
        return $newId;
    }

    public function changeAssignmentStatus($brandId, int $assignmentId, string $status, int $userId, string $note = ''): bool
    {
        $allowed = ['draft', 'assigned', 'accepted', 'tracking_active', 'reached', 'work_completed', 'submitted', 'manager_review', 'approved', 'rejected', 'cancelled', 'completed'];
        $status = $this->cleanValue($status, $allowed, 'assigned');
        $table = $this->fieldTable('assignments');
        $payload = [
            'status' => $status,
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        ];
        if ($status === 'submitted') {
            $payload['submitted_at'] = $this->now();
        }
        $ok = $this->updateRows($table, $payload, ['id' => $assignmentId, 'brand_id' => $brandId]);
        if ($ok) {
            $this->addAssignmentEvent($brandId, $assignmentId, $userId, 'status_' . $status, $note !== '' ? $note : 'Assignment status changed to ' . $status . '.', ['status' => $status]);
        }
        return $ok;
    }

    public function linkTrackingSession($brandId, int $assignmentId, array $data, int $userId): bool
    {
        $sessionId = $this->positiveInt($data['tracking_session_id'] ?? ($data['session_id'] ?? null));
        if ($sessionId <= 0) {
            return false;
        }

        $snapshot = $this->getTrackingSessionSnapshot($sessionId);
        $assignment = $this->getAssignmentById($brandId, $assignmentId);
        if (empty($assignment)) {
            return false;
        }
        $previousSessionId = (int) ($assignment['tracking_session_id'] ?? 0);
        $isRestart = $previousSessionId > 0 && $previousSessionId !== $sessionId;
        $table = $this->fieldTable('assignments');
        $payload = [
            'tracking_session_id' => $sessionId,
            'tracking_session_no' => $this->nullIfEmpty($data['tracking_session_no'] ?? ($snapshot['session_no'] ?? null)),
            'tracking_started_at' => $this->nullableDateTime($data['tracking_started_at'] ?? ($snapshot['started_at'] ?? null)),
            'status' => 'tracking_active',
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        ];
        $ok = $this->updateRows($table, $payload, ['id' => $assignmentId, 'brand_id' => $brandId]);
        if ($ok) {
            $this->upsertAssignmentDayStart($brandId, $assignment, $sessionId, $data, $snapshot, $userId);
            $lifecycleStage = (string) ($data['lifecycle_stage'] ?? '');
            if (in_array($lifecycleStage, array('travelling', 'travel_started'), true)) {
                $travelStartedAt = $this->nullableDateTime($data['travel_started_at'] ?? ($snapshot['started_at'] ?? null)) ?: $this->now();
                // Recovery on the same work date must not overwrite the original travel milestone.
                // A different work date retains its own day record and requires fresh check-in.
                $day = $this->findAssignmentDayRecord($this->getAssignmentDayRecords($brandId, $assignmentId), $this->activeWorkDateFromPayload($data, $assignment));
                $dayInput = is_array($day['employee_input'] ?? null) ? $day['employee_input'] : array();
                if ($isRestart && !empty($dayInput['travel_started_at'])) {
                    $travelStartedAt = (string) $dayInput['travel_started_at'];
                }
                $this->updateAssignmentDayLifecycle($brandId, $assignment, $userId, array(
                    'travel_started_at' => $travelStartedAt,
                    'travel_source' => 'secure_tracking_session',
                ), $data);
                if (!$isRestart) {
                    $this->addAssignmentEvent($brandId, $assignmentId, $userId, 'employee_started_travel', 'Employee started travel and linked an authorised tracking session.', array('session_id' => $sessionId, 'travel_started_at' => $travelStartedAt));
                }
            }
            if ($isRestart) {
                $this->addAssignmentEvent($brandId, $assignmentId, $userId, 'tracking_restarted', 'Tracking restarted after interruption. Previous evidence remains in its original session.', array('previous_session_id' => $previousSessionId, 'session_id' => $sessionId, 'work_date' => $this->activeWorkDateFromPayload($data, $assignment)));
            }
            (new HRMSWorkPresenceModel())->pauseOpenPresence($brandId, $userId);
            $this->addAssignmentEvent($brandId, $assignmentId, $userId, 'tracking_linked', 'Tracking session linked to field assignment day.', array_merge($data, ['tracking_snapshot' => $snapshot, 'work_date' => $this->activeWorkDateFromPayload($data, $assignment)]));
        }
        return $ok;
    }

    public function markTrackingStopped($brandId, int $assignmentId, array $data, int $userId): bool
    {
        $table = $this->fieldTable('assignments');
        $status = $this->cleanValue($data['next_status'] ?? 'submitted', ['work_completed', 'submitted', 'manager_review', 'completed'], 'submitted');
        $payload = [
            'tracking_stopped_at' => $this->now(),
            'status' => $status,
            'submitted_at' => in_array($status, ['submitted', 'manager_review'], true) ? $this->now() : null,
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        ];
        $ok = $this->updateRows($table, $payload, ['id' => $assignmentId, 'brand_id' => $brandId]);
        if ($ok) {
            $this->addAssignmentEvent($brandId, $assignmentId, $userId, 'tracking_stopped', 'Tracking stopped for field assignment.', $data);
        }
        return $ok;
    }

    /**
     * Employee stops a field work day/session and HRMS immediately evaluates
     * the submitted evidence using HRMS business policy. Tracking remains the
     * universal evidence engine; Field Operations owns work-policy/workflow decisions.
     */
    public function submitFieldWorkForPolicyReview($brandId, int $assignmentId, array $data, int $userId): array
    {
        $table = $this->fieldTable('assignments');
        $assignment = $this->getAssignmentById($brandId, $assignmentId);
        if (empty($assignment)) {
            return array('success' => false, 'message' => 'Field assignment not found.');
        }
        $input = $this->normalizeEmployeeInput($data);
        $workDate = $this->activeWorkDateFromPayload($input, $assignment);
        $input['work_date'] = $workDate;
        $submittedAt = $this->now();

        $payload = array(
            'tracking_stopped_at' => $submittedAt,
            'status' => 'submitted',
            'submitted_at' => $submittedAt,
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $submittedAt,
        );

        $ok = $this->updateRows($table, $payload, array('id' => $assignmentId, 'brand_id' => $brandId));
        if (!$ok) {
            return array('success' => false, 'message' => 'Unable to submit field work.');
        }

        $this->addAssignmentEvent(
            $brandId,
            $assignmentId,
            $userId,
            'tracking_stopped',
            'Field agent stopped tracking and submitted day/session input.',
            array_merge($data, array('employee_input' => $input, 'submitted_at' => $submittedAt))
        );

        $policyResult = $this->evaluateFieldPolicyForAssignment($brandId, $assignmentId, $userId, $input, $workDate);

        return array(
            'success' => true,
            'message' => (string) ($policyResult['message'] ?? 'Field work submitted.'),
            'policy' => $policyResult,
            'assignment_id' => $assignmentId,
        );
    }

    public function evaluateFieldPolicyForAssignment($brandId, int $assignmentId, int $userId, array $employeeInput = array(), string $workDate = ''): array
    {
        $assignment = $this->getAssignmentById($brandId, $assignmentId);
        if (empty($assignment)) {
            return array('success' => false, 'message' => 'Field assignment not found for policy evaluation.');
        }

        $workDate = $workDate !== '' ? $workDate : $this->activeWorkDateFromPayload($employeeInput, $assignment);
        if ($workDate !== '') {
            $assignment['assignment_date'] = $workDate;
        }
        $policy = $this->buildFieldPolicyRecommendation($assignment, $employeeInput);
        $autoResolved = !empty($policy['auto_resolved']);
        $dayAction = (string) ($employeeInput['day_action'] ?? 'continue_tomorrow');
        $finalSubmit = $dayAction === 'final_submit';
        $now = $this->now();
        $table = $this->fieldTable('assignments');

        $status = $autoResolved ? ($finalSubmit ? 'completed' : 'accepted') : 'manager_review';
        $workReviewStatus = $autoResolved ? 'auto_resolved' : ((int) ($policy['exception_count'] ?? 0) > 0 ? 'exception' : 'manager_review');

        $update = array(
            'status' => $status,
            'recommendation_reason' => (string) ($policy['reason'] ?? ''),
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $now,
        );
        if ($this->safeColumnExists($table, 'work_evidence_status')) {
            $update['work_evidence_status'] = $workReviewStatus;
        }
        if ($this->safeColumnExists($table, 'work_policy_snapshot_json')) {
            $update['work_policy_snapshot_json'] = $this->jsonValue($policy);
        }

        if ($this->safeColumnExists($table, 'trip_status')) {
            $update['trip_status'] = $finalSubmit ? ($autoResolved ? 'closed' : 'final_submitted') : 'in_progress';
        }
        if ($finalSubmit && $this->safeColumnExists($table, 'final_submitted_at')) {
            $update['final_submitted_at'] = $now;
        }

        if ($autoResolved) {
            $update['reviewed_by_user_id'] = null;
            $update['reviewed_at'] = $now;
            $update['review_notes'] = $finalSubmit
                ? 'Final field day auto-resolved by HRMS field policy engine. Clean evidence found.'
                : 'Field day auto-resolved by HRMS field policy engine. Assignment remains open for next day.';
        }

        $this->updateRows($table, $update, array('id' => $assignmentId, 'brand_id' => $brandId));

        $policy['assignment_status'] = $status;
        $policy['work_review_status'] = $workReviewStatus;
        $policy['evaluated_at'] = $now;
        $policy['work_date'] = $workDate;
        $policy['day_action'] = $dayAction;
        $policy['final_submit'] = $finalSubmit;

        $this->upsertAssignmentDayRecord($brandId, $assignment, $policy, $employeeInput, $userId);
        $this->syncFieldExceptions($brandId, $assignment, $policy, $userId);


        $this->addAssignmentEvent(
            $brandId,
            $assignmentId,
            $userId,
            'field_policy_evaluated',
            $autoResolved ? 'Clean field evidence auto-resolved by policy.' : 'Field evidence needs manager review.',
            $policy
        );

        $policy['success'] = true;
        $policy['message'] = $autoResolved
            ? ($finalSubmit ? 'Final day evidence passed the field policy. Assignment completed.' : 'This field day passed the field policy. Assignment stays open for the next work day.')
            : 'Field work submitted with exceptions/inputs. Manager review is required.';

        return $policy;
    }

    public function reviewAssignment($brandId, int $assignmentId, array $data, int $userId): bool
    {
        $assignment = $this->getAssignmentById($brandId, $assignmentId);
        if (empty($assignment)) {
            return false;
        }

        $decision = $this->cleanValue($data['decision'] ?? 'approved', ['approved', 'rejected', 'manager_review', 'needs_clarification'], 'approved');
        $recommendation = $this->buildWorkReviewRecommendation($assignment, $data);

        $table = $this->fieldTable('assignments');
        $payload = [
            'status' => $decision === 'approved' ? 'approved' : $decision,
            'recommendation_reason' => (string) ($recommendation['reason'] ?? ''),
            'reviewed_by_user_id' => $userId > 0 ? $userId : null,
            'reviewed_at' => $this->now(),
            'review_notes' => $this->nullIfEmpty($data['review_notes'] ?? null),
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        ];
        if ($this->safeColumnExists($table, 'work_evidence_status')) {
            $payload['work_evidence_status'] = $decision === 'approved' ? 'approved' : ($decision === 'rejected' ? 'rejected' : 'manager_review');
        }
        if ($this->safeColumnExists($table, 'work_policy_snapshot_json')) {
            $payload['work_policy_snapshot_json'] = $this->jsonValue($recommendation);
        }

        $ok = $this->updateRows($table, $payload, ['id' => $assignmentId, 'brand_id' => $brandId]);
        if ($ok) {
            $this->recordReviewDecision($brandId, $assignment, $decision, $data, $recommendation, $userId);
            $this->addAssignmentEvent($brandId, $assignmentId, $userId, 'assignment_reviewed', 'Manager reviewed field assignment.', ['decision' => $decision, 'recommendation' => $recommendation]);
        }
        return $ok;
    }


    /**
     * Combined route payload for HRMS live map and manager review.
     * Returns source/current GPS, assignment destination, planned fallback route,
     * actual GPS route, route timeline, and diagnostics in one contract.
     */
    public function getRouteSummaryForAssignment($brandId, int $assignmentId): array
    {
        $assignment = $this->getAssignmentById($brandId, $assignmentId);
        if (empty($assignment)) {
            return array();
        }

        $sessionId = $this->positiveInt($assignment['tracking_session_id'] ?? null);
        $session = array();
        $points = array();
        $proofs = array();
        $events = array();
        $exceptions = array();

        if ($sessionId > 0 && class_exists(Tracking_Database::class)) {
            try {
                $session = $this->getTrackingSessionSnapshot($sessionId);
                $points = $this->trackingFetchAll(
                    'SELECT id, session_id, latitude, longitude, accuracy_meters, speed_mps, heading, captured_at_device, received_at_server, validation_status, app_state, provider, captured_at_utc, is_mock_location
                     FROM tracking_location_points
                     WHERE session_id = ?
                     ORDER BY captured_at_device ASC, id ASC
                     LIMIT 5000',
                    array($sessionId)
                );
                $proofs = $this->trackingFetchAll(
                    'SELECT * FROM tracking_proofs WHERE session_id = ? ORDER BY uploaded_at_server ASC, id ASC',
                    array($sessionId)
                );
                $events = $this->trackingFetchAll(
                    'SELECT * FROM tracking_events WHERE session_id = ? ORDER BY event_at ASC, id ASC',
                    array($sessionId)
                );
                $exceptions = $this->trackingFetchAll(
                    'SELECT * FROM tracking_exceptions WHERE session_id = ? ORDER BY started_at ASC, id ASC',
                    array($sessionId)
                );
            } catch (Throwable $e) {
                $session = array();
                $points = array();
                $proofs = array();
                $events = array();
                $exceptions = array();
            }
        }

        if (!empty($session) && ((string)($session['brand_id'] ?? '') !== (string)$brandId || (string)($session['reference_type'] ?? '') !== 'hrms_field_assignment' || (string)($session['reference_id'] ?? '') !== (string)$assignmentId)) {
            $session = $points = $proofs = $events = $exceptions = array();
        }
        $quality = \trkv2_route($points,$session);
        $points = $quality['points'];
        $source = $this->routeSourcePoint($session, $points);
        $destination = $this->routeDestinationPoint($assignment, $session);
        $actualPoints = $this->normalizeRoutePoints($points);
        $plannedRoute = $this->buildPlannedRoute($source, $destination);
        // Never road-match across missing or unverified segments.
        $actualMatchedRoute = array('type'=>'gps_trace','provider'=>'common_tracking','points'=>$actualPoints,'is_road_matched'=>false,'distance_meters'=>$quality['distance_meters']);
        $plannedPoints = is_array($plannedRoute['points'] ?? null) ? $plannedRoute['points'] : array();
        $plannedType = (string) ($plannedRoute['type'] ?? 'waiting_for_gps');

        $distanceMeters = (float)$quality['distance_meters'];
        $maxGpsGapMinutes = $this->routeMaxGapMinutes($points);
        $workMinutes = $this->trackingSessionWorkMinutes($session, $assignment);
        $destinationReached = $this->routeDestinationReached($destination, $actualPoints, $events);
        $timeline = $this->routeTimeline($session, $actualPoints, $proofs, $events, $exceptions);
        $diagnostics = $this->routeDiagnostics($source, $destination, $actualPoints, $exceptions, $destinationReached);
        $roadMatchDiagnostics = array();
        if ($quality['gaps'] || $quality['excluded']) $diagnostics[] = array('code'=>'gps_quality_review','message'=>'GPS observations excluded or unverified segments detected. Review recorded distance.');
        if (!empty($roadMatchDiagnostics)) {
            $diagnostics = array_values(array_filter($diagnostics, function ($item) {
                return (string) ($item['code'] ?? '') !== 'route_clean';
            }));
            $diagnostics = array_merge($diagnostics, $roadMatchDiagnostics);
        }

        return array(
            'assignment' => array(
                'id' => (int) ($assignment['id'] ?? 0),
                'assignment_no' => (string) ($assignment['assignment_no'] ?? ''),
                'title' => (string) ($assignment['title'] ?? ''),
                'site_name' => (string) ($assignment['site_name'] ?? ''),
                'client_name' => (string) ($assignment['client_name'] ?? ''),
                'destination_address' => (string) ($assignment['destination_address'] ?? ''),
                'employee_user_id' => (int) ($assignment['employee_user_id'] ?? 0),
                'employee_name' => (string) ($assignment['employee_name'] ?? ''),
                'employee_code' => (string) ($assignment['employee_code'] ?? ''),
                'status' => (string) ($assignment['status'] ?? ''),
                'tracking_session_id' => $sessionId,
            ),
            'session' => array(
                'id' => (int) ($session['id'] ?? $sessionId),
                'session_no' => (string) ($session['session_no'] ?? ($assignment['tracking_session_no'] ?? '')),
                'status' => (string) ($session['status'] ?? ''),
                'started_at' => (string) ($session['started_at'] ?? ($assignment['tracking_started_at'] ?? '')),
                'ended_at' => (string) ($session['ended_at'] ?? ($assignment['tracking_stopped_at'] ?? '')),
                'last_seen_at' => (string) ($session['last_seen_at'] ?? ''),
                'last_heartbeat_at' => (string) ($session['last_heartbeat_at'] ?? ''),
                'live_status' => !empty($session) ? (string) ($session['live_status'] ?? $this->trackingLiveStatus($session)) : 'not_linked',
                'has_gps' => !empty($session['has_gps']),
                'gps_fresh' => !empty($session['gps_fresh']),
                'gps_confirmed' => !empty($session['gps_confirmed']),
                'location_age_seconds' => (int) ($session['location_age_seconds'] ?? 999999),
                'heartbeat_age_seconds' => (int) ($session['heartbeat_age_seconds'] ?? 999999),
                'last_provider' => (string) ($session['last_provider'] ?? ''),
                'last_validation_status' => (string) ($session['last_validation_status'] ?? ''),
                'last_point_received_at' => (string) ($session['last_point_received_at'] ?? ''),
                'diagnostic_phase' => (string) ($session['diagnostic_phase'] ?? ''),
                'diagnostic_label' => (string) ($session['diagnostic_label'] ?? ''),
            ),
            'source' => $source,
            'destination' => $destination,
            'planned_route' => $plannedRoute,
            'actual_route' => array(
                'type' => 'gps_trace',
                'provider' => 'common_tracking',
                'points' => $actualPoints,
                'point_count' => count($actualPoints),
                'distance_meters' => round($distanceMeters, 2),
                'display_note' => 'Chronological GPS evidence. Original observations preserved; unverified gaps excluded from distance.',
                'quality' => array_diff_key($quality,array('points'=>true,'segments'=>true)),
            ),
            'actual_route_matched' => $actualMatchedRoute,
            'timeline' => $timeline,
            'diagnostics' => $diagnostics,
            'proofs' => $this->sanitizeRouteProofsForClient($proofs, (int) ($assignment['id'] ?? 0)),
            'exceptions' => $exceptions,
            'summary' => array(
                'point_count' => count($actualPoints),
                'proof_count' => count($proofs),
                'exception_count' => count($exceptions),
                'destination_reached' => $destinationReached,
                'distance_meters' => round($distanceMeters, 2),
                'work_minutes' => $workMinutes,
                'max_gps_gap_minutes' => $maxGpsGapMinutes,
                'gps_sparse' => count($actualPoints) > 0 && count($actualPoints) < 5,
                'gps_gap_warning' => !empty($quality['gaps']),
                'first_gps_at' => !empty($actualPoints[0]['time']) ? (string) $actualPoints[0]['time'] : '',
                'last_gps_at' => !empty($actualPoints) ? (string) ($actualPoints[count($actualPoints) - 1]['time'] ?? '') : '',
                'planned_route_type' => $plannedType,
                'planned_route_provider' => (string) ($plannedRoute['provider'] ?? ''),
                'planned_route_distance_meters' => (float) ($plannedRoute['distance_meters'] ?? 0),
                'planned_route_duration_seconds' => (float) ($plannedRoute['duration_seconds'] ?? 0),
                'actual_route_display_type' => (string) ($actualMatchedRoute['type'] ?? 'gps_trace'),
                'actual_route_display_provider' => (string) ($actualMatchedRoute['provider'] ?? 'browser_gps'),
                'actual_route_is_road_matched' => !empty($actualMatchedRoute['is_road_matched']),
                'actual_route_matched_distance_meters' => (float) ($actualMatchedRoute['distance_meters'] ?? 0),
                'review_status' => empty($exceptions) && empty($quality['gaps']) && empty($quality['excluded']) && $destinationReached ? 'clean' : 'needs_review',
            ),
        );
    }

    /**
     * Expose proof metadata for UI without leaking raw storage paths.
     */
    protected function sanitizeRouteProofsForClient(array $proofs, int $assignmentId): array
    {
        $out = array();
        foreach ($proofs as $proof) {
            $id = (int) ($proof['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $mime = (string) ($proof['file_mime'] ?? '');
            $name = (string) ($proof['file_original_name'] ?? ($proof['file_stored_name'] ?? ('proof-' . $id)));
            $out[] = array(
                'id' => $id,
                'proof_type' => (string) ($proof['proof_type'] ?? ''),
                'file_original_name' => $name,
                'file_mime' => $mime,
                'file_size' => (int) ($proof['file_size'] ?? 0),
                'uploaded_at_server' => (string) ($proof['uploaded_at_server'] ?? ''),
                'verification_status' => (string) ($proof['verification_status'] ?? ''),
                'latitude' => $proof['latitude'] ?? null,
                'longitude' => $proof['longitude'] ?? null,
                'is_image' => strpos($mime, 'image/') === 0,
                'is_pdf' => $mime === 'application/pdf' || $mime === 'application/x-pdf',
                'preview_url' => $assignmentId > 0
                    ? site_url('hrms/admin/field-operations/tracking-proofs/download/' . $id . '?assignment_id=' . $assignmentId . '&inline=1')
                    : '',
                'download_url' => $assignmentId > 0
                    ? site_url('hrms/admin/field-operations/tracking-proofs/download/' . $id . '?assignment_id=' . $assignmentId)
                    : '',
            );
        }
        return $out;
    }

    public function incrementProofCount($brandId, int $assignmentId, int $userId, int $proofId = 0): bool
    {
        $table = $this->fieldTable('assignments');
        $assignment = $this->fetchOne("SELECT id, proof_count, tracking_session_id FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", [$assignmentId, $brandId]);
        if (empty($assignment)) {
            return false;
        }

        $proofId = max(0, (int) $proofId);
        if ($proofId > 0) {
            // Idempotent: do not inflate proof_count for the same tracking proof twice.
            $events = $this->getAssignmentEvents($brandId, $assignmentId, 200);
            foreach ($events as $event) {
                if ((string) ($event['event_type'] ?? '') !== 'proof_uploaded') {
                    continue;
                }
                $payload = $this->decodeJsonValue($event['payload_json'] ?? '{}');
                if ((int) ($payload['proof_id'] ?? 0) === $proofId) {
                    return true;
                }
            }
            $sessionId = (int) ($assignment['tracking_session_id'] ?? 0);
            if ($sessionId > 0) {
                $proof = $this->trackingFetchOne(
                    'SELECT id, session_id, reference_type, reference_id FROM tracking_proofs WHERE id = ? LIMIT 1',
                    array($proofId)
                );
                if (empty($proof) || (int) ($proof['session_id'] ?? 0) !== $sessionId) {
                    return false;
                }
                $refType = strtolower(trim((string) ($proof['reference_type'] ?? '')));
                $refId = (string) ($proof['reference_id'] ?? '');
                if ($refType !== '' && $refType !== 'hrms_field_assignment') {
                    return false;
                }
                if ($refId !== '' && (int) $refId !== $assignmentId) {
                    return false;
                }
            }
        }

        $count = (int) ($assignment['proof_count'] ?? 0) + 1;
        $ok = $this->updateRows($table, ['proof_count' => $count, 'updated_at' => $this->now(), 'updated_by_user_id' => $userId ?: null], ['id' => $assignmentId, 'brand_id' => $brandId]);
        if ($ok) {
            $this->addAssignmentEvent($brandId, $assignmentId, $userId, 'proof_uploaded', 'Proof uploaded for field assignment.', array(
                'proof_count' => $count,
                'proof_id' => $proofId > 0 ? $proofId : null,
            ));
        }
        return $ok;
    }

    /**
     * Persist employee draft notes without completing the visit.
     */
    public function saveEmployeeNotesDraft($brandId, int $assignmentId, array $payload, int $userId): array
    {
        $assignment = $this->getAssignmentById($brandId, $assignmentId);
        if (empty($assignment)) {
            return array('success' => false, 'message' => 'Assignment not found.');
        }
        if ((int) ($assignment['employee_user_id'] ?? 0) !== (int) $userId) {
            return array('success' => false, 'message' => 'This assignment does not belong to your account.');
        }
        $status = strtolower(trim((string) ($assignment['status'] ?? '')));
        if (in_array($status, array('submitted', 'manager_review', 'approved', 'completed', 'rejected', 'cancelled'), true)) {
            return array('success' => false, 'message' => 'Notes are locked after visit submission.');
        }

        $notes = trim((string) ($payload['employee_notes'] ?? ($payload['notes'] ?? '')));
        $observations = trim((string) ($payload['site_observations'] ?? ''));
        $issues = trim((string) ($payload['issue_notes'] ?? ''));
        $followUp = trim((string) ($payload['follow_up_notes'] ?? ''));
        if (strlen($notes) > 4000 || strlen($observations) > 2000 || strlen($issues) > 2000 || strlen($followUp) > 2000) {
            return array('success' => false, 'message' => 'Notes exceed the allowed length.');
        }

        $changes = array(
            'employee_notes_draft' => $notes,
            'employee_notes' => $notes,
            'site_observations' => $observations,
            'issue_notes' => $issues,
            'follow_up_notes' => $followUp,
            'notes_state' => 'draft',
            'notes_saved_at' => $this->now(),
            'final_submit' => false,
        );
        $ok = $this->updateAssignmentDayLifecycle($brandId, $assignment, $userId, $changes, $payload);
        if (!$ok) {
            $ok = $this->ensureAssignmentDayWithInput($brandId, $assignment, $userId, $changes, $payload);
        }
        if (!$ok) {
            return array('success' => false, 'message' => 'Unable to save notes draft.');
        }
        $savedAt = $this->now();
        return array(
            'success' => true,
            'message' => 'Notes draft saved.',
            'employee_notes' => $notes,
            'employee_notes_draft' => $notes,
            'employee_notes_state' => 'draft',
            'employee_notes_saved_at' => $savedAt,
            'site_observations' => $observations,
            'issue_notes' => $issues,
            'follow_up_notes' => $followUp,
        );
    }

    /**
     * Create a minimal assignment-day row so draft notes can persist before travel.
     */
    protected function ensureAssignmentDayWithInput($brandId, array $assignment, int $userId, array $inputChanges, array $data = array()): bool
    {
        $table = $this->fieldTable('assignment_days');
        if (!$this->safeTableExists($table) || !$this->safeColumnExists($table, 'employee_input_json')) {
            return false;
        }
        $assignmentId = (int) ($assignment['id'] ?? 0);
        if ($assignmentId <= 0) {
            return false;
        }
        $workDate = $this->activeWorkDateFromPayload($data, $assignment);
        $records = $this->getAssignmentDayRecords($brandId, $assignmentId);
        $day = $this->findAssignmentDayRecord($records, $workDate);
        $input = is_array($day['employee_input'] ?? null) ? $day['employee_input'] : array();
        foreach ($inputChanges as $key => $value) {
            $input[$key] = $value;
        }
        $now = $this->now();
        if (!empty($day['id'])) {
            return $this->updateRows($table, array(
                'employee_input_json' => $this->jsonValue($input),
                'updated_by_user_id' => $userId > 0 ? $userId : null,
                'updated_at' => $now,
            ), array(
                'id' => (int) $day['id'],
                'brand_id' => $brandId,
            ));
        }
        return (bool) $this->insertRow($table, array(
            'brand_id' => $brandId,
            'assignment_id' => $assignmentId,
            'employee_user_id' => (int) ($assignment['employee_user_id'] ?? 0) ?: null,
            'manager_user_id' => (int) ($assignment['manager_user_id'] ?? 0) ?: null,
            'assignment_date' => $workDate,
            'tracking_session_id' => (int) ($assignment['tracking_session_id'] ?? 0) ?: null,
            'day_status' => 'open',
            'evidence_status' => 'pending',
            'tracking_summary_json' => $this->jsonValue(array()),
            'employee_input_json' => $this->jsonValue($input),
            'exception_summary_json' => $this->jsonValue(array()),
            'created_by_user_id' => $userId > 0 ? $userId : null,
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'created_at' => $now,
            'updated_at' => $now,
        ));
    }

    /**
     * Store a field proof under files/hrms/field-operations/{brand}/assignments/{id}
     * and record it on the assignment tracking session. Tracking schema is unchanged.
     *
     * @param mixed $uploadedFile
     */
    public function storeAssignmentProof($brandId, int $assignmentId, int $userId, $uploadedFile, array $meta = array()): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $assignment = $brandId !== '' ? $this->getAssignmentById($brandId, $assignmentId) : array();
        if (empty($assignment)) {
            return array('success' => false, 'message' => 'Assignment not found.');
        }
        $sessionId = (int) ($assignment['tracking_session_id'] ?? 0);
        if ($sessionId <= 0) {
            return array('success' => false, 'message' => 'Start the visit before uploading proof.');
        }
        $session = $this->getTrackingSessionSnapshot($sessionId);
        if (empty($session['id'])) {
            return array('success' => false, 'message' => 'The visit tracking session was not found.');
        }
        if (!is_object($uploadedFile) || !method_exists($uploadedFile, 'isValid') || !$uploadedFile->isValid()) {
            return array('success' => false, 'message' => 'Choose a proof file to upload.');
        }

        $extension = strtolower((string) $uploadedFile->getClientExtension());
        if ($extension === '') {
            $extension = strtolower(pathinfo((string) $uploadedFile->getClientName(), PATHINFO_EXTENSION));
        }
        $allowedExtensions = array('jpg', 'jpeg', 'png', 'webp', 'pdf');
        if (!in_array($extension, $allowedExtensions, true)) {
            return array('success' => false, 'message' => 'Proof files must be JPG, PNG, WEBP, or PDF.');
        }
        $sizeBytes = method_exists($uploadedFile, 'getSize') ? (int) $uploadedFile->getSize() : 0;
        if ($sizeBytes <= 0 || $sizeBytes > 10 * 1024 * 1024) {
            return array('success' => false, 'message' => 'Proof file must be 10 MB or smaller.');
        }

        $proofType = strtolower(preg_replace('/[^a-z0-9_]+/', '', (string) ($meta['proof_type'] ?? 'site_photo')));
        if ($proofType === '') {
            $proofType = 'site_photo';
        }
        $proofType = substr($proofType, 0, 40);

        try {
            $documentUuid = $this->newStorageUuid();
            $storage = \App\Services\HRMS\HRMSStorageService::webFiles();
            $storageKeyDir = $storage->fieldProofKey($brandId, $assignmentId, $documentUuid);
            $targetDir = $storage->ensureDirectory($storageKeyDir);
        } catch (Throwable $e) {
            log_message('error', 'HRMS field proof directory failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to prepare field proof storage.');
        }

        $storedName = 'proof_' . date('YmdHis') . '_' . substr(str_replace('-', '', $documentUuid), 0, 12) . '.' . $extension . '.php';
        $originalName = method_exists($uploadedFile, 'getClientName') ? (string) $uploadedFile->getClientName() : $storedName;
        $storedPath = rtrim($targetDir, "\\/") . DIRECTORY_SEPARATOR . $storedName;
        try {
            $uploadedFile->move($targetDir, $storedName, false);
        } catch (Throwable $e) {
            log_message('error', 'HRMS field proof move failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to store the proof file.');
        }

        $allowedMimes = array(
            'jpg' => array('image/jpeg'),
            'jpeg' => array('image/jpeg'),
            'png' => array('image/png'),
            'webp' => array('image/webp'),
            'pdf' => array('application/pdf', 'application/x-pdf'),
        );
        $mime = '';
        if (function_exists('finfo_open') && is_file($storedPath)) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = (string) finfo_file($finfo, $storedPath);
                finfo_close($finfo);
            }
        }
        if ($mime === '' || !in_array($mime, $allowedMimes[$extension], true)) {
            if (is_file($storedPath)) {
                @unlink($storedPath);
            }
            return array('success' => false, 'message' => 'Uploaded proof content is not a supported file type.');
        }

        $hash = hash_file('sha256', $storedPath) ?: null;
        if (!$storage->shieldStoredFile($storedPath)) {
            if (is_file($storedPath)) {
                @unlink($storedPath);
            }
            return array('success' => false, 'message' => 'Unable to store the proof file.');
        }

        $relativePath = str_replace('\\', '/', $storage->publicUrlPath($storageKeyDir . '/' . $storedName));
        $originalName = trim(str_replace(array("\r", "\n", "\0"), '', $originalName));
        if ($originalName === '') {
            $originalName = 'field-proof.' . $extension;
        }
        $originalName = substr($originalName, 0, 180);
        $now = $this->now();
        $rawBrand = trim((string) ($session['brand_id'] ?? ''));
        $rawBranch = trim((string) ($session['branch_id'] ?? ''));
        $remarks = trim((string) ($meta['remarks'] ?? ''));
        $captured = trim((string) ($meta['captured_at_device'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}$/', $captured)) {
            $captured = '';
        }
        $proofId = $this->trackingInsert('tracking_proofs', array(
            'session_id' => $sessionId,
            'brand_id' => ctype_digit($rawBrand) ? (int) $rawBrand : 0,
            'branch_id' => ctype_digit($rawBranch) ? (int) $rawBranch : null,
            'source_module' => 'hrms',
            'reference_type' => 'hrms_field_assignment',
            'reference_id' => (string) $assignmentId,
            'factor_user_id' => (int) ($session['factor_user_id'] ?? 0),
            'proof_type' => $proofType,
            'file_original_name' => $originalName,
            'file_stored_name' => $storedName,
            'file_path' => $relativePath,
            'file_mime' => $mime,
            'file_size' => $sizeBytes,
            'hash_value' => $hash,
            'latitude' => $this->boundedFloat($meta['latitude'] ?? null, -90, 90),
            'longitude' => $this->boundedFloat($meta['longitude'] ?? null, -180, 180),
            'accuracy_meters' => $this->boundedFloat($meta['accuracy_meters'] ?? null, 0, 100000),
            'captured_at_device' => $captured !== '' ? $captured : null,
            'uploaded_at_server' => $now,
            'verification_status' => 'pending',
            'remarks' => $remarks !== '' ? substr($remarks, 0, 500) : null,
            'payload_json' => json_encode(array(
                'assignment_id' => $assignmentId,
                'proof_type' => $proofType,
                'storage' => 'hrms_public_files',
                'uploaded_by_user_id' => $userId,
            ), JSON_UNESCAPED_SLASHES),
            'created_at' => $now,
        ));
        if ($proofId <= 0) {
            if (is_file($storedPath)) {
                @unlink($storedPath);
            }
            return array('success' => false, 'message' => 'Unable to save the proof record.');
        }

        return array(
            'success' => true,
            'proof_id' => $proofId,
            'file_mime' => $mime,
            'file_original_name' => $originalName,
        );
    }

    /**
     * Resolve a tracking proof that belongs to an authorized field assignment.
     */
    public function getTrackingProofForAssignment($brandId, int $assignmentId, int $proofId): array
    {
        $assignment = $this->getAssignmentById($brandId, $assignmentId);
        if (empty($assignment) || $proofId <= 0) {
            return array();
        }
        $sessionId = (int) ($assignment['tracking_session_id'] ?? 0);
        if ($sessionId <= 0) {
            return array();
        }
        $proof = $this->trackingFetchOne('SELECT * FROM tracking_proofs WHERE id = ? AND session_id = ? LIMIT 1', array($proofId, $sessionId));
        if (empty($proof)) {
            return array();
        }
        $refType = strtolower(trim((string) ($proof['reference_type'] ?? '')));
        $refId = (string) ($proof['reference_id'] ?? '');
        if ($refType !== '' && $refType !== 'hrms_field_assignment') {
            return array();
        }
        if ($refId !== '' && (int) $refId !== $assignmentId) {
            return array();
        }
        $proof['assignment_id'] = $assignmentId;
        $proof['assignment_no'] = (string) ($assignment['assignment_no'] ?? '');
        return $proof;
    }

    public function buildWorkReviewRecommendation(array $assignment, array $overrides = []): array
    {
        $policy = $this->buildFieldPolicyRecommendation($assignment, $overrides);
        $recommendationStatus = !empty($policy['auto_resolved']) ? 'ready' : ((int) ($policy['exception_count'] ?? 0) > 0 ? 'exception' : 'manager_review');
        if (!empty($overrides['decision']) && (string) $overrides['decision'] === 'approved') {
            $recommendationStatus = 'manager_approved';
        }

        return [
            'recommendation_status' => $recommendationStatus,
            'work_evidence_status' => !empty($policy['auto_resolved']) ? 'clean' : ((int) ($policy['exception_count'] ?? 0) > 0 ? 'exception' : 'manager_review'),
            'reason' => (string) ($policy['reason'] ?? ''),
            'issues' => is_array($policy['issues'] ?? null) ? $policy['issues'] : array(),
            'proof_count' => (int) ($policy['proof_count'] ?? ($assignment['proof_count'] ?? 0)),
            'tracking' => !empty($assignment['tracking_session_id']) ? $this->getTrackingSessionSnapshot((int) $assignment['tracking_session_id']) : [],
            'manager_review_required' => !empty($policy['needs_review']),
            'policy' => $policy,
            'generated_at' => $this->now(),
        ];
    }

    public function buildFieldPolicyRecommendation(array $assignment, array $employeeInput = array()): array
    {
        $employeeInput = $this->normalizeEmployeeInput($employeeInput);
        $policy = $this->getDefaultFieldPolicy(\App\Services\HRMS\FactorOrganizationKey::id($assignment['brand_id'] ?? ''));
        $routeSummary = $this->getRouteSummaryForAssignment(\App\Services\HRMS\FactorOrganizationKey::id($assignment['brand_id'] ?? ''), (int) ($assignment['id'] ?? 0));
        $summary = is_array($routeSummary['summary'] ?? null) ? $routeSummary['summary'] : array();
        $session = is_array($routeSummary['session'] ?? null) ? $routeSummary['session'] : array();

        $issues = array();
        // The route summary currently displays the linked session only. A restart
        // must not silently auto-approve incomplete multi-session evidence.
        $restartEvent = $this->fetchOne('SELECT id FROM ' . $this->fieldTable('events') . ' WHERE brand_id = ? AND assignment_id = ? AND event_type = ? LIMIT 1', array($assignment['brand_id'] ?? '', (int) ($assignment['id'] ?? 0), 'tracking_restarted'));
        if (!empty($restartEvent)) {
            $issues[] = $this->policyIssue('tracking_interrupted', 'warning', 'Tracking was restarted during this assignment. Review all original sessions before approving evidence.');
        }
        $trackingRequired = (int) ($assignment['tracking_required'] ?? 0) === 1;
        $proofRequired = (int) ($assignment['proof_required'] ?? 0) === 1;
        $geofenceRequired = (int) ($assignment['geofence_required'] ?? 0) === 1;
        $sessionId = (int) ($assignment['tracking_session_id'] ?? 0);
        $pointCount = (int) ($summary['point_count'] ?? 0);
        $proofCount = (int) ($summary['proof_count'] ?? ($assignment['proof_count'] ?? 0));
        $destinationReached = !empty($summary['destination_reached']);
        $maxGap = (int) round((float) ($summary['max_gps_gap_minutes'] ?? 0));
        $workMinutes = (int) ($summary['work_minutes'] ?? 0);
        $sessionStatus = (string) ($session['status'] ?? '');
        $completionState = (string) ($employeeInput['completion_state'] ?? 'completed');
        $issueReason = (string) ($employeeInput['issue_reason'] ?? 'none');
        $delayMinutes = (int) ($employeeInput['delay_minutes'] ?? 0);
        $employeeRequestedReview = (string) ($employeeInput['manager_review_required'] ?? 'auto') === 'yes';

        if ($trackingRequired && $sessionId <= 0) {
            $issues[] = $this->policyIssue('tracking_missing', 'critical', 'Tracking was required but no tracking session is linked.');
        }
        if ($trackingRequired && $sessionId > 0 && $pointCount <= 0) {
            $issues[] = $this->policyIssue('gps_points_missing', 'critical', 'Tracking session exists but no GPS points were captured.');
        }
        if ($sessionStatus !== '' && in_array($sessionStatus, array('failed', 'cancelled'), true)) {
            $issues[] = $this->policyIssue('session_not_valid', 'critical', 'Tracking session status is ' . $sessionStatus . '.');
        }
        if ($sessionStatus === 'active' && empty($session['ended_at'])) {
            $issues[] = $this->policyIssue('session_still_active', 'warning', 'Tracking session is still active or was not stopped in the tracking engine.');
        }
        if ($proofRequired && $proofCount <= 0) {
            $issues[] = $this->policyIssue('proof_missing', 'warning', 'Required proof was not uploaded.');
        }
        if ($geofenceRequired) {
            $destination = is_array($routeSummary['destination'] ?? null) ? $routeSummary['destination'] : array();
            if (empty($destination['lat']) || empty($destination['lng'])) {
                $issues[] = $this->policyIssue('destination_not_mapped', 'warning', 'Destination is not mapped with latitude/longitude.');
            } elseif (!$destinationReached) {
                $issues[] = $this->policyIssue('destination_not_reached', 'warning', 'No GPS point entered the configured destination radius.');
            }
        }
        if ($maxGap > (int) ($policy['gps_gap_grace_minutes'] ?? 30)) {
            $issues[] = $this->policyIssue('gps_gap', 'warning', 'GPS gap exceeded allowed limit: ' . $maxGap . ' minutes.');
        }
        if ($workMinutes > 0 && (int) ($policy['min_work_minutes'] ?? 0) > 0 && $workMinutes < (int) $policy['min_work_minutes']) {
            $issues[] = $this->policyIssue('minimum_duration_not_met', 'warning', 'Tracked work duration is below the configured policy threshold.');
        }
        if ($completionState !== 'completed') {
            $issues[] = $this->policyIssue('employee_marked_incomplete', 'warning', 'Employee marked work as ' . str_replace('_', ' ', $completionState) . '.');
        }
        if ($issueReason !== '' && $issueReason !== 'none') {
            $issues[] = $this->policyIssue('employee_reported_issue', 'warning', 'Employee reported: ' . str_replace('_', ' ', $issueReason) . '.');
        }
        if ($delayMinutes > (int) ($policy['delay_grace_minutes'] ?? 0)) {
            $issues[] = $this->policyIssue('employee_reported_delay', 'warning', 'Employee reported a delay of ' . $delayMinutes . ' minutes.');
        }
        if ($employeeRequestedReview) {
            $issues[] = $this->policyIssue('employee_requested_review', 'info', 'Employee requested manager review.');
        }
        $trackingExceptionCount = (int) ($summary['exception_count'] ?? 0);
        if ($trackingExceptionCount > 0) {
            $issues[] = $this->policyIssue('tracking_exception', 'warning', $trackingExceptionCount . ' tracking exception(s) are attached to this session.');
        }

        $hasBlockingIssue = false;
        foreach ($issues as $issue) {
            if (in_array((string) ($issue['severity'] ?? ''), array('critical', 'warning'), true)) {
                $hasBlockingIssue = true;
                break;
            }
        }

        $autoResolveAllowed = !empty($policy['auto_resolve_clean_visits']);
        $autoResolved = $autoResolveAllowed && !$hasBlockingIssue && $completionState === 'completed';

        $reason = $autoResolved
            ? 'Clean field evidence found: tracking, geofence and proof rules passed.'
            : 'Manager review required: ' . implode(' ', array_map(function ($issue) { return (string) ($issue['message'] ?? ''); }, $issues));
        if (!$autoResolved && empty($issues)) {
            $reason = 'Manager review required by policy.';
        }

        return array(
            'policy_engine' => 'hrms_field_policy_phase2a',
            'auto_resolved' => $autoResolved,
            'needs_review' => !$autoResolved,
            'reason' => $reason,
            'issues' => $issues,
            'exception_count' => count($issues),
            'proof_count' => $proofCount,
            'tracking_summary' => array(
                'session_id' => $sessionId,
                'session_status' => $sessionStatus,
                'point_count' => $pointCount,
                'proof_count' => $proofCount,
                'destination_reached' => $destinationReached,
                'max_gps_gap_minutes' => $maxGap,
                'work_minutes' => $workMinutes,
                'distance_meters' => (float) ($summary['distance_meters'] ?? 0),
                'planned_route_type' => (string) ($summary['planned_route_type'] ?? ''),
            ),
            'employee_input' => $employeeInput,
            'policy' => $policy,
            'generated_at' => $this->now(),
        );
    }

    protected function getDefaultFieldPolicy($brandId): array
    {
        $policy = array(
            'policy_name' => 'Default Field Work Policy',
            'auto_resolve_clean_visits' => 1,
            'min_work_minutes' => 0,
            'gps_gap_grace_minutes' => 30,
            'delay_grace_minutes' => 0,
            'destination_required' => 1,
            'proof_required' => 1,
        );

        $table = $this->fieldTable('policy_profiles');
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) !== '' && $this->safeTableExists($table)) {
            $row = $this->fetchOne(
                "SELECT * FROM {$table} WHERE brand_id = ? AND status = 'active' ORDER BY is_default DESC, id ASC LIMIT 1",
                array($brandId)
            );
            if (!empty($row)) {
                $policy['policy_name'] = (string) ($row['policy_name'] ?? $policy['policy_name']);
                $policy['auto_resolve_clean_visits'] = (int) ($row['auto_resolve_clean_visits'] ?? 1);
                $policy['min_work_minutes'] = (int) ($row['min_work_minutes'] ?? 0);
                $policy['gps_gap_grace_minutes'] = (int) ($row['gps_gap_grace_minutes'] ?? 30);
                $policy['delay_grace_minutes'] = (int) ($row['delay_grace_minutes'] ?? 0);
                $policy['destination_required'] = (int) ($row['destination_required'] ?? 1);
                $policy['proof_required'] = (int) ($row['proof_required'] ?? 1);
            }
        }
        return $policy;
    }

    protected function policyIssue(string $code, string $severity, string $message): array
    {
        return array('code' => $code, 'severity' => $severity, 'message' => $message);
    }

    protected function normalizeEmployeeInput(array $data): array
    {
        return array(
            'completion_state' => $this->cleanValue($data['completion_state'] ?? 'completed', array('completed', 'partially_completed', 'not_completed'), 'completed'),
            'issue_reason' => $this->cleanValue($data['issue_reason'] ?? 'none', array('none', 'traffic_delay', 'customer_delay', 'phone_dead', 'network_issue', 'gps_issue', 'vehicle_issue', 'weather_issue', 'site_closed', 'emergency', 'other'), 'none'),
            'delay_minutes' => max(0, (int) ($data['delay_minutes'] ?? 0)),
            'manager_review_required' => $this->cleanValue($data['manager_review_required'] ?? 'auto', array('auto', 'yes', 'no'), 'auto'),
            'day_action' => $this->cleanValue($data['day_action'] ?? ($data['completion_action'] ?? 'continue_tomorrow'), array('continue_tomorrow', 'final_submit'), 'continue_tomorrow'),
            'work_date' => $this->normalDate($data['work_date'] ?? null, date('Y-m-d')),
            'employee_notes' => $this->safeString($data['employee_notes'] ?? ''),
            'employee_notes_draft' => $this->safeString($data['employee_notes_draft'] ?? ($data['employee_notes'] ?? '')),
            'site_observations' => $this->safeString($data['site_observations'] ?? ''),
            'issue_notes' => $this->safeString($data['issue_notes'] ?? ''),
            'follow_up_notes' => $this->safeString($data['follow_up_notes'] ?? ''),
            'notes_state' => 'submitted',
            'final_submit' => true,
            'notes_saved_at' => $this->now(),
            'stopped_at_device' => $this->safeString($data['stopped_at_device'] ?? ''),
        );
    }

    protected function upsertAssignmentDayRecord($brandId, array $assignment, array $policy, array $employeeInput, int $userId): void
    {
        $table = $this->fieldTable('assignment_days');
        if (!$this->safeTableExists($table)) {
            return;
        }

        $assignmentId = (int) ($assignment['id'] ?? 0);
        $employeeUserId = (int) ($assignment['employee_user_id'] ?? 0);
        $managerUserId = (int) ($assignment['manager_user_id'] ?? 0);
        $assignmentDate = $this->activeWorkDateFromPayload($employeeInput, $assignment);
        $tracking = is_array($policy['tracking_summary'] ?? null) ? $policy['tracking_summary'] : array();
        $dayStatus = !empty($policy['auto_resolved']) ? 'auto_resolved' : 'manager_review';
        $dayAction = (string) ($employeeInput['day_action'] ?? 'continue_tomorrow');
        $now = $this->now();

        $columns = array('brand_id', 'assignment_id', 'employee_user_id', 'manager_user_id', 'assignment_date', 'tracking_session_id', 'day_status', 'evidence_status', 'tracking_summary_json', 'employee_input_json', 'exception_summary_json', 'created_by_user_id', 'updated_by_user_id', 'created_at', 'updated_at');
        $values = array(
            $brandId,
            $assignmentId,
            $employeeUserId,
            $managerUserId > 0 ? $managerUserId : null,
            $assignmentDate,
            (int) ($tracking['session_id'] ?? ($assignment['tracking_session_id'] ?? 0)) ?: null,
            $dayStatus,
            !empty($policy['auto_resolved']) ? 'clean' : 'exception',
            $this->jsonValue($tracking),
            $this->jsonValue($employeeInput),
            $this->jsonValue($policy['issues'] ?? array()),
            $userId > 0 ? $userId : null,
            $userId > 0 ? $userId : null,
            $now,
            $now,
        );

        if ($this->safeColumnExists($table, 'work_review_status')) {
            $columns[] = 'work_review_status';
            $values[] = (string) ($policy['work_review_status'] ?? $dayStatus);
        }
        if ($this->safeColumnExists($table, 'stopped_at')) {
            $columns[] = 'stopped_at';
            $values[] = $now;
        }
        if ($this->safeColumnExists($table, 'day_action')) {
            $columns[] = 'day_action';
            $values[] = $dayAction;
        }
        if ($this->safeColumnExists($table, 'final_day_flag')) {
            $columns[] = 'final_day_flag';
            $values[] = $dayAction === 'final_submit' ? 1 : 0;
        }

        $quoted = '`' . implode('`,`', $columns) . '`';
        $placeholders = implode(',', array_fill(0, count($columns), '?'));
        $updates = array(
            '`tracking_session_id` = VALUES(`tracking_session_id`)',
            '`day_status` = VALUES(`day_status`)',
            '`evidence_status` = VALUES(`evidence_status`)',
            '`tracking_summary_json` = VALUES(`tracking_summary_json`)',
            '`employee_input_json` = VALUES(`employee_input_json`)',
            '`exception_summary_json` = VALUES(`exception_summary_json`)',
            '`updated_by_user_id` = VALUES(`updated_by_user_id`)',
            '`updated_at` = VALUES(`updated_at`)'
        );
        if ($this->safeColumnExists($table, 'work_review_status')) {
            $updates[] = '`work_review_status` = VALUES(`work_review_status`)';
        }
        if ($this->safeColumnExists($table, 'stopped_at')) {
            $updates[] = '`stopped_at` = VALUES(`stopped_at`)';
        }
        if ($this->safeColumnExists($table, 'day_action')) {
            $updates[] = '`day_action` = VALUES(`day_action`)';
        }
        if ($this->safeColumnExists($table, 'final_day_flag')) {
            $updates[] = '`final_day_flag` = VALUES(`final_day_flag`)';
        }

        $sql = "INSERT INTO {$table} ({$quoted}) VALUES ({$placeholders}) ON DUPLICATE KEY UPDATE " . implode(', ', $updates);
        $this->executeStatement($sql, $values);
    }

    protected function syncFieldExceptions($brandId, array $assignment, array $policy, int $userId): void
    {
        $table = $this->fieldTable('exceptions');
        if (!$this->safeTableExists($table)) {
            return;
        }
        $assignmentId = (int) ($assignment['id'] ?? 0);
        if ($assignmentId <= 0) {
            return;
        }
        $this->executeStatement("UPDATE {$table} SET status = 'resolved', resolved_at = ?, resolved_by_user_id = ?, updated_at = ? WHERE brand_id = ? AND assignment_id = ? AND status = 'open'", array($this->now(), $userId > 0 ? $userId : null, $this->now(), $brandId, $assignmentId));

        $issues = is_array($policy['issues'] ?? null) ? $policy['issues'] : array();
        foreach ($issues as $issue) {
            $this->insertRow($table, array(
                'brand_id' => $brandId,
                'assignment_id' => $assignmentId,
                'assignment_day_id' => null,
                'tracking_session_id' => (int) ($assignment['tracking_session_id'] ?? 0) ?: null,
                'exception_code' => (string) ($issue['code'] ?? 'unknown'),
                'severity' => $this->cleanValue($issue['severity'] ?? 'warning', array('info', 'warning', 'critical'), 'warning'),
                'exception_message' => (string) ($issue['message'] ?? ''),
                'source_module' => 'hrms',
                'status' => 'open',
                'payload_json' => $this->jsonValue($issue),
                'created_by_user_id' => $userId > 0 ? $userId : null,
                'created_at' => $this->now(),
                'updated_at' => $this->now(),
            ));
        }
    }

    protected function recordReviewDecision($brandId, array $assignment, string $decision, array $data, array $recommendation, int $userId): void
    {
        $table = $this->fieldTable('reviews');
        if (!$this->safeTableExists($table)) {
            return;
        }
        $payload = array(
            'brand_id' => $brandId,
            'assignment_id' => (int) ($assignment['id'] ?? 0),
            'assignment_day_id' => null,
            'decision' => $decision,
            'review_notes' => $this->nullIfEmpty($data['review_notes'] ?? null),
            'reviewed_by_user_id' => $userId > 0 ? $userId : null,
            'tracking_summary_json' => $this->jsonValue($recommendation['policy']['tracking_summary'] ?? array()),
            'employee_input_json' => $this->jsonValue($recommendation['policy']['employee_input'] ?? array()),
            'created_at' => $this->now(),
        );
        if ($this->safeColumnExists($table, 'work_review_json')) {
            $payload['work_review_json'] = $this->jsonValue($recommendation);
        }
        $this->insertRow($table, $payload);
    }

    protected function safeTableExists(string $tableName): bool
    {
        if ($tableName === '') {
            return false;
        }
        try {
            // IMPORTANT: MySQL rejects "SHOW TABLES LIKE ?" as a prepared statement.
            // Use information_schema so Field Ops profile/eligibility checks work.
            $row = $this->fetchOne(
                "SELECT TABLE_NAME AS table_name
                 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = ?
                 LIMIT 1",
                array($tableName)
            );
            return !empty($row);
        } catch (Throwable $e) {
            return false;
        }
    }

    protected function safeColumnExists(string $tableName, string $columnName): bool
    {
        if ($tableName === '' || $columnName === '') {
            return false;
        }
        try {
            $row = $this->fetchOne(
                "SELECT COLUMN_NAME AS column_name
                 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = ?
                   AND COLUMN_NAME = ?
                 LIMIT 1",
                array($tableName, $columnName)
            );
            return !empty($row);
        } catch (Throwable $e) {
            return false;
        }
    }

    public function searchDestinationLocations(string $query, float $nearLat = 0.0, float $nearLng = 0.0): array
    {
        $query = trim($this->safeString($query));
        if (strlen($query) < 3) {
            return array();
        }

        $baseUrl = $this->geocoderBaseUrl();
        $params = array(
            'format' => 'jsonv2',
            'q' => $query,
            'addressdetails' => '1',
            'limit' => '8',
            'dedupe' => '1',
        );

        if ($nearLat >= -90 && $nearLat <= 90 && $nearLng >= -180 && $nearLng <= 180 && ($nearLat != 0.0 || $nearLng != 0.0)) {
            // Give the geocoder a soft local preference without hard-filtering results.
            $delta = 0.25;
            $params['viewbox'] = $this->formatRouteCoord($nearLng - $delta) . ',' . $this->formatRouteCoord($nearLat + $delta) . ',' . $this->formatRouteCoord($nearLng + $delta) . ',' . $this->formatRouteCoord($nearLat - $delta);
            $params['bounded'] = '0';
        }

        $url = $baseUrl . '/search?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        $body = $this->routeHttpGet($url, 8);
        if ($body === '') {
            return array();
        }

        $json = json_decode($body, true);
        if (!is_array($json)) {
            return array();
        }

        $results = array();
        foreach ($json as $index => $item) {
            if (!is_array($item)) {
                continue;
            }
            $location = $this->normalizeGeocoderLocation($item, $index + 1);
            if (!empty($location)) {
                $results[] = $location;
            }
        }

        return $results;
    }

    public function reverseDestinationLocation(float $lat, float $lng): array
    {
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || ($lat == 0.0 && $lng == 0.0)) {
            return array();
        }

        $baseUrl = $this->geocoderBaseUrl();
        $params = array(
            'format' => 'jsonv2',
            'lat' => $this->formatRouteCoord($lat),
            'lon' => $this->formatRouteCoord($lng),
            'addressdetails' => '1',
            'zoom' => '18',
        );
        $url = $baseUrl . '/reverse?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        $body = $this->routeHttpGet($url, 8);
        if ($body === '') {
            return array();
        }

        $json = json_decode($body, true);
        if (!is_array($json)) {
            return array();
        }

        $json['lat'] = $lat;
        $json['lon'] = $lng;
        return $this->normalizeGeocoderLocation($json, 1);
    }

    protected function geocoderBaseUrl(): string
    {
        $baseUrl = getenv('HRMS_FIELD_GEOCODER_BASE_URL');
        if ($baseUrl === false || trim((string) $baseUrl) === '') {
            $baseUrl = 'https://nominatim.openstreetmap.org';
        }
        return rtrim(trim((string) $baseUrl), '/');
    }

    protected function normalizeGeocoderLocation(array $item, int $rank = 1): array
    {
        $lat = $item['lat'] ?? null;
        $lng = $item['lon'] ?? ($item['lng'] ?? null);
        if ($lat === null || $lng === null || !is_numeric($lat) || !is_numeric($lng)) {
            return array();
        }

        $lat = (float) $lat;
        $lng = (float) $lng;
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || ($lat == 0.0 && $lng == 0.0)) {
            return array();
        }

        $address = is_array($item['address'] ?? null) ? $item['address'] : array();
        $name = (string) ($item['name'] ?? '');
        if ($name === '') {
            $name = (string) ($address['building'] ?? $address['amenity'] ?? $address['road'] ?? $address['suburb'] ?? $address['city'] ?? $address['town'] ?? $address['village'] ?? 'Selected location');
        }

        $displayName = (string) ($item['display_name'] ?? $name);
        $city = (string) ($address['city'] ?? $address['town'] ?? $address['village'] ?? $address['municipality'] ?? '');
        $state = (string) ($address['state'] ?? '');
        $postcode = (string) ($address['postcode'] ?? '');
        $category = (string) ($item['category'] ?? ($item['class'] ?? 'place'));
        $type = (string) ($item['type'] ?? 'location');

        return array(
            'rank' => $rank,
            'place_id' => (string) ($item['place_id'] ?? ''),
            'osm_type' => (string) ($item['osm_type'] ?? ''),
            'osm_id' => (string) ($item['osm_id'] ?? ''),
            'name' => $name,
            'display_name' => $displayName,
            'short_address' => $this->compactLocationAddress($name, $city, $state),
            'lat' => $lat,
            'lng' => $lng,
            'latitude' => $lat,
            'longitude' => $lng,
            'category' => $category,
            'type' => $type,
            'city' => $city,
            'state' => $state,
            'postcode' => $postcode,
            'importance' => isset($item['importance']) && is_numeric($item['importance']) ? (float) $item['importance'] : 0.0,
            'source' => 'geocoder',
        );
    }

    protected function compactLocationAddress(string $name, string $city, string $state): string
    {
        $parts = array();
        foreach (array($name, $city, $state) as $part) {
            $part = trim((string) $part);
            if ($part !== '' && !in_array($part, $parts, true)) {
                $parts[] = $part;
            }
        }
        return implode(', ', $parts);
    }

    public function archiveAssignment($brandId, int $assignmentId, int $userId, string $reason = ''): array
    {
        $table = $this->fieldTable('assignments');
        if (!$this->safeColumnExists($table, 'archived_at')) {
            return array('success' => false, 'message' => 'Archive columns are not installed. Run the Phase 3B SQL first.');
        }

        $assignment = $this->getAssignmentById($brandId, $assignmentId);
        if (empty($assignment)) {
            return array('success' => false, 'message' => 'Field assignment not found.');
        }

        $status = (string) ($assignment['status'] ?? '');
        $hasEvidence = !empty($assignment['tracking_session_id']) || (int) ($assignment['proof_count'] ?? 0) > 0 || !empty($assignment['reviewed_at']);
        $finished = in_array($status, array('approved', 'completed', 'rejected', 'cancelled'), true);
        $safeDraft = $status === 'draft' && !$hasEvidence;
        if (!$finished && !$safeDraft) {
            return array('success' => false, 'message' => 'Only finished assignments, rejected/cancelled assignments, or empty draft assignments can be archived.');
        }

        $now = $this->now();
        $ok = $this->updateRows($table, array(
            'archived_at' => $now,
            'archived_by_user_id' => $userId > 0 ? $userId : null,
            'archive_reason' => $this->nullIfEmpty($reason !== '' ? $reason : 'Archived from Field Operations history.'),
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $now,
        ), array('id' => $assignmentId, 'brand_id' => $brandId));

        if ($ok) {
            $this->addAssignmentEvent($brandId, $assignmentId, $userId, 'assignment_archived', 'Field assignment moved to archived work proof.', array('reason' => $reason, 'archived_at' => $now));
        }

        return array('success' => $ok, 'message' => $ok ? 'Assignment archived. Evidence is preserved in history.' : 'Unable to archive assignment.');
    }

    public function restoreArchivedAssignment($brandId, int $assignmentId, int $userId): array
    {
        $table = $this->fieldTable('assignments');
        if (!$this->safeColumnExists($table, 'archived_at')) {
            return array('success' => false, 'message' => 'Archive columns are not installed. Run the Phase 3B SQL first.');
        }

        $assignment = $this->getAssignmentById($brandId, $assignmentId);
        if (empty($assignment)) {
            return array('success' => false, 'message' => 'Field assignment not found.');
        }

        $ok = $this->updateRows($table, array(
            'archived_at' => null,
            'archived_by_user_id' => null,
            'archive_reason' => null,
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => $this->now(),
        ), array('id' => $assignmentId, 'brand_id' => $brandId));

        if ($ok) {
            $this->addAssignmentEvent($brandId, $assignmentId, $userId, 'assignment_restored', 'Archived field assignment restored to history.', array());
        }

        return array('success' => $ok, 'message' => $ok ? 'Assignment restored from archive.' : 'Unable to restore assignment.');
    }

    public function addAssignmentEvent($brandId, int $assignmentId, int $userId, string $eventType, string $message, array $payload = []): int
    {
        return $this->insertRow($this->fieldTable('events'), [
            'brand_id' => $brandId,
            'assignment_id' => $assignmentId,
            'event_type' => $eventType,
            'event_message' => $message,
            'actor_user_id' => $userId > 0 ? $userId : null,
            'payload_json' => $this->jsonValue($payload),
            'created_at' => $this->now(),
        ]);
    }

    protected function workTypeById($brandId, int $id): array
    {
        if ($id <= 0) {
            return [];
        }
        $table = $this->fieldTable('work_types');
        return $this->fetchOne("SELECT * FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", [$id, $brandId]);
    }

    protected function employeeBelongsToBrand($brandId, int $employeeId): bool
    {
        $users = $this->tableName('users');
        $row = $this->fetchOne("SELECT id FROM {$users} WHERE id = ? AND brand_id = ? LIMIT 1", [$employeeId, $brandId]);
        return !empty($row['id']);
    }

    protected function getTrackingSessionSnapshot(int $sessionId): array
    {
        if ($sessionId <= 0) {
            return [];
        }

        try {
            if (!class_exists(Tracking_Database::class)) {
                return [];
            }
            $db = Tracking_Database::connect();
            $stmt = $db->prepare('SELECT id, session_no, status, brand_id, factor_user_id, hrms_user_id, source_module, purpose, reference_type, reference_id, started_at, ended_at, last_lat, last_lng, last_accuracy_meters, last_seen_at, last_heartbeat_at, destination_lat, destination_lng, destination_radius_meters, TIMESTAMPDIFF(SECOND, COALESCE(last_heartbeat_at, last_seen_at, started_at), NOW()) AS heartbeat_age_seconds, TIMESTAMPDIFF(SECOND, COALESCE(last_seen_at, last_heartbeat_at, started_at), NOW()) AS location_age_seconds FROM tracking_sessions WHERE id = ? LIMIT 1');
            if (!$stmt) {
                return [];
            }
            $stmt->bind_param('i', $sessionId);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result ? ($result->fetch_assoc() ?: []) : [];
            $stmt->close();
            if (!empty($row)) {
                $row = $this->enrichTrackingSessionGpsDiagnostics($db, $row);
            }
            return $row;
        } catch (Throwable $e) {
            return [];
        }
    }

    protected function getTrackingSummary($brandId): array
    {
        try {
            if (!class_exists(Tracking_Database::class)) {
                return ['available' => false];
            }
            $db = Tracking_Database::connect();
            // Cross-module blocker: tracking_db.brand_id is bigint unsigned; Factor
            // brand keys cannot be cast to int without zeroing. Summary stays unavailable
            // until Tracking accepts alphanumeric organization IDs.
            $factorBrand = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
            if ($factorBrand === '' || !ctype_digit((string) $brandId)) {
                return ['available' => false, 'active_sessions' => 0, 'blocker' => 'tracking_numeric_brand'];
            }
            $stmt = $db->prepare("SELECT COUNT(*) AS active_sessions FROM tracking_sessions WHERE brand_id = ? AND source_module = 'hrms' AND reference_type = 'hrms_field_assignment' AND status IN ('active','paused')");
            if (!$stmt) {
                return ['available' => false];
            }
            $numericBrand = (int) $brandId;
            $stmt->bind_param('i', $numericBrand);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result ? ($result->fetch_assoc() ?: []) : [];
            $stmt->close();
            return ['available' => true, 'active_sessions' => (int) ($row['active_sessions'] ?? 0)];
        } catch (Throwable $e) {
            return ['available' => false, 'active_sessions' => 0];
        }
    }

    protected function trackingLiveStatus(array $session): string
    {
        $status = (string) ($session['status'] ?? '');
        if ($status !== 'active') {
            return $status !== '' ? $status : 'unknown';
        }
        $lastSeen = (string) ($session['last_seen_at'] ?? '');
        $age = isset($session['location_age_seconds']) ? (int) $session['location_age_seconds'] : ($lastSeen !== '' ? (time() - strtotime($lastSeen)) : 999999);
        if ($age < 0 || $age > 172800) {
            return 'unknown';
        }
        if ($age <= 60) {
            return 'live';
        }
        if ($age <= 300) {
            return 'weak_signal';
        }
        return 'unreachable';
    }

    /**
     * Attach GPS freshness / provider diagnostics used by My Field Work status UI.
     * "gps_confirmed" means the server has a recent accepted location — never infer
     * success from session attachment alone.
     */
    protected function enrichTrackingSessionGpsDiagnostics($db, array $row): array
    {
        $sessionId = (int) ($row['id'] ?? 0);
        $now = time();
        $freshWindow = 120;
        $status = strtolower((string) ($row['status'] ?? ''));
        $row['has_gps'] = false;
        $row['gps_fresh'] = false;
        $row['gps_confirmed'] = false;
        $row['location_age_seconds'] = 999999;
        $row['heartbeat_fresh'] = false;
        $heartbeat = trkv2_epoch((string) ($row['last_heartbeat_at'] ?? ''));
        $row['heartbeat_age_seconds'] = 999999;
        if ($heartbeat !== null && $heartbeat <= $now) {
            $row['heartbeat_age_seconds'] = $now - $heartbeat;
            $row['heartbeat_fresh'] = $row['heartbeat_age_seconds'] <= $freshWindow;
        }
        $row['last_provider'] = '';
        $row['last_validation_status'] = '';
        $row['last_point_received_at'] = '';
        $row['last_accuracy_meters'] = null;
        $row['fresh_gps_lat'] = null;
        $row['fresh_gps_lng'] = null;
        $row['fresh_gps_accuracy_meters'] = null;
        $readOk = false;
        if ($sessionId > 0) {
            try {
                $pointStmt = $db->prepare('SELECT provider, validation_status, accuracy_meters, received_at_server, captured_at_device, captured_at_utc FROM tracking_location_points WHERE session_id = ? ORDER BY id DESC LIMIT 1');
                if ($pointStmt) {
                    $pointStmt->bind_param('i', $sessionId);
                    if ($pointStmt->execute()) {
                        $pointResult = $pointStmt->get_result();
                        $point = $pointResult ? ($pointResult->fetch_assoc() ?: []) : [];
                        $readOk = true;
                        if ($point) {
                            $row['has_gps'] = true;
                            $row['last_provider'] = (string) ($point['provider'] ?? '');
                            $row['last_validation_status'] = (string) ($point['validation_status'] ?? '');
                            $row['last_point_received_at'] = (string) ($point['received_at_server'] ?? '');
                            $row['last_accuracy_meters'] = $point['accuracy_meters'] ?? null;
                            $capture = !empty($point['captured_at_utc']) ? trkv2_parse((string) $point['captured_at_utc'], 'UTC') : trkv2_time((string) ($point['captured_at_device'] ?? ''), (string) ($point['provider'] ?? ''));
                            if ($capture && $capture->getTimestamp() <= $now) {
                                $row['location_age_seconds'] = $now - $capture->getTimestamp();
                            }
                        }
                    }
                    $pointStmt->close();
                }
                // Only actual, normalized, accepted observations can confirm live GPS.
                // Session start coordinates, heartbeat timestamps and delayed offline points cannot.
                $start = trkv2_epoch((string) ($row['started_at'] ?? ''));
                if ($status === 'active' && $start !== null) {
                    $minUtc = gmdate('Y-m-d H:i:s', max($now - $freshWindow, $start - 10));
                    $maxUtc = gmdate('Y-m-d H:i:s', $now);
                    $validStmt = $db->prepare("SELECT latitude, longitude, accuracy_meters, captured_at_utc FROM tracking_location_points WHERE session_id = ? AND validation_status = 'valid' AND is_mock_location = 0 AND accuracy_meters BETWEEN 0 AND 100 AND latitude BETWEEN -90 AND 90 AND longitude BETWEEN -180 AND 180 AND NOT (latitude = 0 AND longitude = 0) AND captured_at_utc BETWEEN ? AND ? ORDER BY captured_at_utc DESC, id DESC LIMIT 1");
                    if ($validStmt) {
                        $validStmt->bind_param('iss', $sessionId, $minUtc, $maxUtc);
                        if ($validStmt->execute()) {
                            $validResult = $validStmt->get_result();
                            $valid = $validResult ? ($validResult->fetch_assoc() ?: []) : [];
                            if ($valid) {
                                $row['gps_confirmed'] = $row['gps_fresh'] = true;
                                $row['fresh_gps_lat'] = (float) $valid['latitude'];
                                $row['fresh_gps_lng'] = (float) $valid['longitude'];
                                $row['fresh_gps_accuracy_meters'] = (float) $valid['accuracy_meters'];
                                $freshCapture = trkv2_parse((string) $valid['captured_at_utc'], 'UTC');
                                if ($freshCapture) { $row['location_age_seconds'] = max(0, $now - $freshCapture->getTimestamp()); }
                            }
                        } else { $readOk = false; }
                        $validStmt->close();
                    } else { $readOk = false; }
                }
            } catch (Throwable $e) { $readOk = false; }
        }
        if ($status !== 'active') {
            $row['diagnostic_phase'] = $status === 'paused' ? 'tracking_paused' : 'tracking_interrupted';
        } elseif (!$readOk) {
            $row['diagnostic_phase'] = 'tracking_data_unavailable';
        } elseif ($row['gps_confirmed']) {
            $row['diagnostic_phase'] = 'gps_synced';
        } elseif ($row['has_gps'] && $row['location_age_seconds'] <= $freshWindow && $row['last_validation_status'] !== 'valid') {
            $row['diagnostic_phase'] = 'gps_low_quality';
        } elseif ($row['has_gps']) {
            $row['diagnostic_phase'] = 'gps_stale';
        } elseif ($row['heartbeat_fresh']) {
            $row['diagnostic_phase'] = 'waiting_first_gps';
        } else {
            $row['diagnostic_phase'] = 'server_session_only';
        }
        // A session may be open without a live location.
        $row['live_status'] = $status !== 'active' ? $status : ($row['gps_confirmed'] ? 'live' : ($row['heartbeat_fresh'] ? 'weak_signal' : 'unreachable'));
        $row['diagnostic_label'] = $this->trackingDiagnosticLabel((string) $row['diagnostic_phase']);
        return $row;
    }

    protected function trackingDiagnosticLabel(string $phase): string
    {
        $labels = array(
            'connecting_native' => 'Connecting to native tracker',
            'native_active' => 'Native tracking active',
            'waiting_first_gps' => 'Waiting for first GPS location',
            'gps_synced' => 'GPS received and synchronized',
            'location_permission_required' => 'Location permission required',
            'authentication_expired' => 'Authentication expired',
            'native_service_unavailable' => 'Native service unavailable',
            'browser_fallback_active' => 'Browser fallback active',
            'tracking_interrupted' => 'Tracking interrupted',
            'server_session_only' => 'Server session active — waiting for GPS data',
            'gps_stale' => 'No recent valid GPS received',
            'gps_low_quality' => 'GPS received — location quality insufficient',
            'tracking_paused' => 'Tracking paused',
            'tracking_data_unavailable' => 'Stored GPS status unavailable',
        );
        return $labels[$phase] ?? 'Tracking status unavailable';
    }



    protected function trackingFetchAll(string $sql, array $params = array()): array
    {
        if (!class_exists(Tracking_Database::class)) {
            return array();
        }

        $db = Tracking_Database::connect();
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            return array();
        }

        if (!empty($params)) {
            $types = '';
            foreach ($params as $param) {
                $types .= is_int($param) ? 'i' : (is_float($param) ? 'd' : 's');
            }
            $stmt->bind_param($types, ...$params);
        }

        if (!$stmt->execute()) {
            $stmt->close();
            return array();
        }

        $result = $stmt->get_result();
        if (!$result) {
            $stmt->close();
            return array();
        }

        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return is_array($rows) ? $rows : array();
    }

    protected function trackingFetchOne(string $sql, array $params = array()): array
    {
        $rows = $this->trackingFetchAll($sql, $params);
        return $rows[0] ?? array();
    }

    /**
     * Insert one tracking row. Does not alter Tracking tables or API contracts.
     */
    protected function trackingInsert(string $table, array $row): int
    {
        if (!class_exists(Tracking_Database::class) || preg_match('/^[a-z_]+$/', $table) !== 1 || empty($row)) {
            return 0;
        }
        $columns = array();
        $holders = array();
        $types = '';
        $values = array();
        foreach ($row as $column => $value) {
            if (preg_match('/^[a-z_]+$/', (string) $column) !== 1) {
                return 0;
            }
            $columns[] = '`' . $column . '`';
            if ($value === null) {
                $holders[] = 'NULL';
                continue;
            }
            $holders[] = '?';
            if (is_int($value)) {
                $types .= 'i';
                $values[] = $value;
            } elseif (is_float($value)) {
                $types .= 'd';
                $values[] = $value;
            } else {
                $types .= 's';
                $values[] = (string) $value;
            }
        }
        try {
            $db = Tracking_Database::connect();
            $sql = 'INSERT INTO ' . $table . ' (' . implode(',', $columns) . ') VALUES (' . implode(',', $holders) . ')';
            $stmt = $db->prepare($sql);
            if (!$stmt) {
                log_message('error', 'HRMS tracking insert prepare failed: ' . (string) $db->error);
                return 0;
            }
            if ($types !== '') {
                $stmt->bind_param($types, ...$values);
            }
            if (!$stmt->execute()) {
                log_message('error', 'HRMS tracking insert failed: ' . (string) $stmt->error);
                $stmt->close();
                return 0;
            }
            $id = (int) $db->insert_id;
            $stmt->close();
            return $id;
        } catch (Throwable $e) {
            log_message('error', 'HRMS tracking insert failed: ' . $e->getMessage());
            return 0;
        }
    }

    protected function newStorageUuid(): string
    {
        try {
            $data = random_bytes(16);
            $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
            $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
            return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
        } catch (Throwable $e) {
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

    /**
     * @param mixed $value
     */
    protected function boundedFloat($value, float $min, float $max): ?float
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }
        $number = (float) $value;
        if ($number < $min || $number > $max) {
            return null;
        }
        return $number;
    }

    protected function routeSourcePoint(array $session, array $points): array
    {
        if (!empty($points)) {
            foreach ($points as $index => $point) {
                $routePoint = $this->routePoint($point['latitude'] ?? null, $point['longitude'] ?? null, $index === 0 ? 'Tracking start' : 'GPS point', (string) ($point['captured_at_device'] ?? ''), array(
                    'accuracy_meters' => $point['accuracy_meters'] ?? null,
                    'source' => 'gps_point',
                ));
                if (!empty($routePoint)) {
                    return $routePoint;
                }
            }
        }

        $candidates = array(
            array('start_lat', 'start_lng', 'Session start'),
            array('last_lat', 'last_lng', 'Latest location'),
            array('end_lat', 'end_lng', 'Session end'),
        );
        foreach ($candidates as $candidate) {
            $point = $this->routePoint($session[$candidate[0]] ?? null, $session[$candidate[1]] ?? null, $candidate[2], (string) ($session['started_at'] ?? $session['last_seen_at'] ?? ''), array('source' => 'session'));
            if (!empty($point)) {
                return $point;
            }
        }

        return array();
    }

    protected function routeDestinationPoint(array $assignment, array $session): array
    {
        $label = (string) ($assignment['site_name'] ?? '');
        if ($label === '') {
            $label = (string) ($assignment['title'] ?? 'Destination');
        }
        $point = $this->routePoint($assignment['destination_lat'] ?? null, $assignment['destination_lng'] ?? null, $label, '', array(
            'address' => (string) ($assignment['destination_address'] ?? ''),
            'radius_meters' => $assignment['destination_radius_meters'] ?? null,
            'source' => 'assignment_destination',
        ));
        if (!empty($point)) {
            return $point;
        }

        return $this->routePoint($session['destination_lat'] ?? null, $session['destination_lng'] ?? null, (string) ($session['destination_name'] ?? 'Destination'), '', array(
            'radius_meters' => $session['destination_radius_meters'] ?? null,
            'source' => 'session_destination',
        ));
    }

    /**
     * Build a planned route for the assignment.
     *
     * Production behavior:
     * - Try OSRM first so the map follows roads.
     * - If OSRM/network fails, always fall back to a visible straight line.
     *
     * The fallback is intentional; it guarantees the client can still see the
     * source/destination relationship even when the route provider is down.
     */
    protected function buildPlannedRoute(array $source, array $destination): array
    {
        $empty = array(
            'type' => 'waiting_for_gps',
            'provider' => 'none',
            'points' => array(),
            'point_count' => 0,
            'distance_meters' => 0,
            'duration_seconds' => 0,
            'fallback_reason' => '',
        );

        if (empty($source) && empty($destination)) {
            return $empty;
        }
        if (empty($source)) {
            $empty['type'] = 'destination_only';
            $empty['fallback_reason'] = 'Source GPS point is not available yet.';
            return $empty;
        }
        if (empty($destination)) {
            $empty['type'] = 'source_only';
            $empty['fallback_reason'] = 'Destination coordinates are missing.';
            return $empty;
        }

        $roadRoute = $this->fetchOsrmPlannedRoute($source, $destination);
        if (!empty($roadRoute['points']) && count($roadRoute['points']) >= 2) {
            return $roadRoute;
        }

        $distance = $this->routeDistanceMeters((float) $source['lat'], (float) $source['lng'], (float) $destination['lat'], (float) $destination['lng']);
        return array(
            'type' => 'fallback_straight_line',
            'provider' => 'local_fallback',
            'points' => array($source, $destination),
            'point_count' => 2,
            'distance_meters' => round($distance, 2),
            'duration_seconds' => 0,
            'fallback_reason' => (string) ($roadRoute['fallback_reason'] ?? 'Road route provider unavailable.'),
        );
    }


    /**
     * Build the manager-facing actual route display.
     *
     * Raw GPS points remain in actual_route for audit. This method tries to
     * convert those points into a road-following route so the map does not
     * visually cut across buildings when only a few GPS samples are available.
     */
    protected function buildActualRoadMatchedRoute(array $actualPoints): array
    {
        $rawCount = count($actualPoints);
        $empty = array(
            'type' => 'too_few_points',
            'provider' => 'none',
            'points' => array(),
            'point_count' => 0,
            'raw_point_count' => $rawCount,
            'sample_point_count' => 0,
            'distance_meters' => 0,
            'duration_seconds' => 0,
            'is_road_matched' => false,
            'fallback_reason' => '',
            'display_note' => '',
        );

        if ($rawCount < 2) {
            $empty['fallback_reason'] = 'At least two GPS points are required to draw an actual route.';
            $empty['display_note'] = 'Waiting for enough GPS evidence.';
            return $empty;
        }

        $sampled = $this->sampleRoutePointsForProvider($actualPoints);
        if (count($sampled) < 2) {
            return array_merge($empty, array(
                'type' => 'raw_gps_fallback',
                'provider' => 'browser_gps',
                'points' => $actualPoints,
                'point_count' => count($actualPoints),
                'distance_meters' => round($this->routeDistanceTotal($actualPoints), 2),
                'fallback_reason' => 'GPS points were too close together for road matching.',
                'display_note' => 'Showing raw GPS trace.',
            ));
        }

        $sampleCount = count($sampled);
        $matched = array('fallback_reason' => 'OSRM match was not attempted.');
        $routed = array('fallback_reason' => 'OSRM waypoint route was not attempted.');

        /*
         * Sparse browser GPS traces are better displayed as a road route through
         * the GPS waypoints. OSRM /match can split sparse points into multiple
         * disconnected matchings; when those chunks are drawn as one polyline the
         * display may still show one straight bridge. So for sparse traces, use
         * /route first. For denser traces, try /match first and use /route as a
         * safe fallback.
         */
        if ($sampleCount < 8) {
            $routed = $this->fetchOsrmWaypointActualRoute($sampled, $rawCount);
            if (!empty($routed['points']) && count($routed['points']) >= 2) {
                return $routed;
            }

            if ($sampleCount >= 3) {
                $matched = $this->fetchOsrmMatchedActualRoute($sampled, $rawCount);
                if (!empty($matched['points']) && count($matched['points']) >= 2) {
                    return $matched;
                }
            } else {
                $matched = array('fallback_reason' => 'OSRM match needs at least three GPS samples.');
            }
        } else {
            $matched = $this->fetchOsrmMatchedActualRoute($sampled, $rawCount);
            if (!empty($matched['points']) && count($matched['points']) >= 2) {
                return $matched;
            }

            $routed = $this->fetchOsrmWaypointActualRoute($sampled, $rawCount);
            if (!empty($routed['points']) && count($routed['points']) >= 2) {
                return $routed;
            }
        }

        $reason = (string) (($routed['fallback_reason'] ?? '') !== '' ? $routed['fallback_reason'] : ($matched['fallback_reason'] ?? 'Road matching provider unavailable.'));
        return array(
            'type' => 'raw_gps_fallback',
            'provider' => 'browser_gps',
            'points' => $actualPoints,
            'point_count' => count($actualPoints),
            'raw_point_count' => $rawCount,
            'sample_point_count' => count($sampled),
            'distance_meters' => round($this->routeDistanceTotal($actualPoints), 2),
            'duration_seconds' => 0,
            'is_road_matched' => false,
            'fallback_reason' => $reason,
            'display_note' => 'Showing raw GPS trace because road matching was unavailable.',
        );
    }

    protected function sampleRoutePointsForProvider(array $points): array
    {
        $maxEnv = getenv('HRMS_FIELD_ROAD_MATCH_MAX_POINTS');
        $maxPoints = $maxEnv !== false && is_numeric($maxEnv) ? max(2, min(100, (int) $maxEnv)) : 80;
        $minDistanceEnv = getenv('HRMS_FIELD_ROAD_MATCH_MIN_DISTANCE_METERS');
        $minDistance = $minDistanceEnv !== false && is_numeric($minDistanceEnv) ? max(0.0, min(100.0, (float) $minDistanceEnv)) : 15.0;

        $clean = array();
        $last = array();
        foreach ($points as $point) {
            if (!is_array($point) || !isset($point['lat'], $point['lng'])) {
                continue;
            }
            $candidate = $this->routePoint($point['lat'], $point['lng'], (string) ($point['label'] ?? 'GPS point'), (string) ($point['time'] ?? ''), array(
                'accuracy_meters' => $point['accuracy_meters'] ?? null,
            ));
            if (empty($candidate)) {
                continue;
            }
            if (!empty($last)) {
                $distance = $this->routeDistanceMeters((float) $last['lat'], (float) $last['lng'], (float) $candidate['lat'], (float) $candidate['lng']);
                if ($distance < $minDistance) {
                    // Keep the latest point in a tight cluster, but avoid
                    // sending many duplicates to the route provider.
                    $clean[count($clean) - 1] = $candidate;
                    $last = $candidate;
                    continue;
                }
            }
            $clean[] = $candidate;
            $last = $candidate;
        }

        if (count($clean) <= $maxPoints) {
            return $clean;
        }

        $sampled = array();
        $lastIndex = count($clean) - 1;
        for ($i = 0; $i < $maxPoints; $i++) {
            $index = (int) round(($i * $lastIndex) / max(1, $maxPoints - 1));
            $sampled[$index] = $clean[$index];
        }

        ksort($sampled);
        return array_values($sampled);
    }

    protected function fetchOsrmMatchedActualRoute(array $points, int $rawCount): array
    {
        $baseUrl = $this->osrmBaseUrl();
        $profile = $this->osrmProfile();
        $timeout = $this->osrmTimeoutSeconds();

        $coords = $this->routeProviderCoordinates($points);
        if ($coords === '') {
            return array('fallback_reason' => 'No valid GPS coordinates were available for OSRM match.');
        }

        $url = $baseUrl . '/match/v1/' . rawurlencode($profile) . '/' . $coords . '?overview=full&geometries=geojson&steps=false&annotations=false&gaps=ignore&tidy=true';
        $body = $this->routeHttpGet($url, $timeout);
        if ($body === '') {
            return array('fallback_reason' => 'OSRM match did not return a response.');
        }

        $json = json_decode($body, true);
        if (!is_array($json) || (string) ($json['code'] ?? '') !== 'Ok' || empty($json['matchings'])) {
            return array('fallback_reason' => 'OSRM match response did not contain a usable route.');
        }

        $matchings = (array) ($json['matchings'] ?? array());
        if (count($matchings) > 1) {
            return array('fallback_reason' => 'OSRM match split the GPS trace into disconnected road chunks. Waypoint routing is safer for this trace.');
        }

        $coordinates = array();
        $distance = 0.0;
        $duration = 0.0;
        foreach ($matchings as $matching) {
            if (!is_array($matching)) {
                continue;
            }
            $distance += is_numeric($matching['distance'] ?? null) ? (float) $matching['distance'] : 0.0;
            $duration += is_numeric($matching['duration'] ?? null) ? (float) $matching['duration'] : 0.0;
            $geometry = is_array($matching['geometry'] ?? null) ? $matching['geometry'] : array();
            $coords = is_array($geometry['coordinates'] ?? null) ? $geometry['coordinates'] : array();
            foreach ($coords as $coord) {
                $coordinates[] = $coord;
            }
        }

        $routePoints = $this->osrmCoordinatesToRoutePoints($coordinates, 'Matched actual route', 'osrm_match');
        if (count($routePoints) < 2) {
            return array('fallback_reason' => 'OSRM match returned fewer than two usable route points.');
        }

        return array(
            'type' => 'road_matched_gps_trace',
            'provider' => 'osrm_match',
            'points' => $routePoints,
            'point_count' => count($routePoints),
            'raw_point_count' => $rawCount,
            'sample_point_count' => count($points),
            'distance_meters' => round($distance > 0 ? $distance : $this->routeDistanceTotal($routePoints), 2),
            'duration_seconds' => round($duration, 2),
            'is_road_matched' => true,
            'fallback_reason' => '',
            'display_note' => 'Actual GPS trace was matched to nearby roads for manager map display.',
        );
    }

    protected function fetchOsrmWaypointActualRoute(array $points, int $rawCount): array
    {
        $baseUrl = $this->osrmBaseUrl();
        $profile = $this->osrmProfile();
        $timeout = $this->osrmTimeoutSeconds();

        $coords = $this->routeProviderCoordinates($points);
        if ($coords === '') {
            return array('fallback_reason' => 'No valid GPS coordinates were available for OSRM route.');
        }

        $url = $baseUrl . '/route/v1/' . rawurlencode($profile) . '/' . $coords . '?overview=full&geometries=geojson&steps=false&alternatives=false&continue_straight=false';
        $body = $this->routeHttpGet($url, $timeout);
        if ($body === '') {
            return array('fallback_reason' => 'OSRM waypoint route did not return a response.');
        }

        $json = json_decode($body, true);
        if (!is_array($json) || (string) ($json['code'] ?? '') !== 'Ok' || empty($json['routes'][0]['geometry']['coordinates'])) {
            return array('fallback_reason' => 'OSRM waypoint route response did not contain a usable route.');
        }

        $route = $json['routes'][0];
        $coordinates = is_array($route['geometry']['coordinates']) ? $route['geometry']['coordinates'] : array();
        $routePoints = $this->osrmCoordinatesToRoutePoints($coordinates, 'Routed actual route', 'osrm_route');
        if (count($routePoints) < 2) {
            return array('fallback_reason' => 'OSRM waypoint route returned fewer than two usable route points.');
        }

        return array(
            'type' => 'road_routed_gps_waypoints',
            'provider' => 'osrm_route',
            'points' => $routePoints,
            'point_count' => count($routePoints),
            'raw_point_count' => $rawCount,
            'sample_point_count' => count($points),
            'distance_meters' => round((float) ($route['distance'] ?? 0), 2),
            'duration_seconds' => round((float) ($route['duration'] ?? 0), 2),
            'is_road_matched' => true,
            'fallback_reason' => '',
            'display_note' => 'Sparse GPS points were routed through roads for manager map display.',
        );
    }

    protected function actualRoadMatchDiagnostics(array $matchedRoute, array $actualPoints): array
    {
        $pointCount = count($actualPoints);
        $diagnostics = array();

        if ($pointCount < 2) {
            return $diagnostics;
        }

        if ($pointCount < 8) {
            $diagnostics[] = array(
                'level' => 'info',
                'code' => 'sparse_gps_points',
                'message' => 'Only ' . $pointCount . ' GPS point(s) are available. The road-following actual route is approximate until the GPS reliability patch collects more points.',
            );
        }

        if (!empty($matchedRoute['is_road_matched'])) {
            $diagnostics[] = array(
                'level' => 'success',
                'code' => 'actual_route_road_matched',
                'message' => 'Actual route is displayed on nearby roads. Raw GPS points are still preserved for audit.',
            );
            return $diagnostics;
        }

        $diagnostics[] = array(
            'level' => 'warning',
            'code' => 'actual_route_raw_fallback',
            'message' => 'Actual route could not be matched to roads. Showing raw GPS trace, so it may cross buildings.',
        );
        return $diagnostics;
    }

    protected function routeProviderCoordinates(array $points): string
    {
        $coords = array();
        foreach ($points as $point) {
            if (!is_array($point) || !isset($point['lat'], $point['lng'])) {
                continue;
            }
            $coords[] = $this->formatRouteCoord((float) $point['lng']) . ',' . $this->formatRouteCoord((float) $point['lat']);
        }
        return implode(';', $coords);
    }

    protected function osrmCoordinatesToRoutePoints(array $coordinates, string $label, string $source): array
    {
        $points = array();
        $previousKey = '';
        foreach ($coordinates as $index => $coord) {
            if (!is_array($coord) || count($coord) < 2) {
                continue;
            }
            $point = $this->routePoint($coord[1] ?? null, $coord[0] ?? null, $index === 0 ? $label . ' start' : $label, '', array(
                'source' => $source,
                'sequence_no' => $index + 1,
            ));
            if (empty($point)) {
                continue;
            }
            $key = $this->formatRouteCoord((float) $point['lat']) . ',' . $this->formatRouteCoord((float) $point['lng']);
            if ($key === $previousKey) {
                continue;
            }
            $previousKey = $key;
            $points[] = $point;
        }
        return $points;
    }

    protected function osrmBaseUrl(): string
    {
        $baseUrl = getenv('HRMS_FIELD_OSRM_BASE_URL');
        if ($baseUrl === false || trim((string) $baseUrl) === '') {
            // Same server-to-server default this module already used.
            // A straight line is never drawn when this provider does not answer.
            $baseUrl = 'http://router.project-osrm.org';
        }
        return rtrim(trim((string) $baseUrl), '/');
    }

    protected function osrmProfile(): string
    {
        $profile = getenv('HRMS_FIELD_OSRM_PROFILE');
        $profile = $profile !== false && trim((string) $profile) !== '' ? trim((string) $profile) : 'driving';
        return preg_replace('/[^a-z0-9_\-]/i', '', $profile) ?: 'driving';
    }

    protected function osrmTimeoutSeconds(): int
    {
        $timeoutEnv = getenv('HRMS_FIELD_OSRM_TIMEOUT_SECONDS');
        return $timeoutEnv !== false && is_numeric($timeoutEnv) ? max(2, min(15, (int) $timeoutEnv)) : 5;
    }

    protected function fetchOsrmPlannedRoute(array $source, array $destination): array
    {
        $baseUrl = $this->osrmBaseUrl();
        if ($baseUrl === '') {
            return array('fallback_reason' => 'Road routing provider is not configured (set HRMS_FIELD_OSRM_BASE_URL). Use Open Navigation for external turn-by-turn directions.');
        }
        $profile = $this->osrmProfile();
        $timeout = $this->osrmTimeoutSeconds();

        $coords = $this->formatRouteCoord((float) $source['lng']) . ',' . $this->formatRouteCoord((float) $source['lat']) . ';'
            . $this->formatRouteCoord((float) $destination['lng']) . ',' . $this->formatRouteCoord((float) $destination['lat']);
        $url = $baseUrl . '/route/v1/' . rawurlencode($profile) . '/' . $coords . '?overview=full&geometries=geojson&steps=false&alternatives=true';

        $body = $this->routeHttpGet($url, $timeout);
        if ($body === '') {
            return array('fallback_reason' => 'OSRM did not return a response.');
        }

        $json = json_decode($body, true);
        if (!is_array($json) || (string) ($json['code'] ?? '') !== 'Ok' || empty($json['routes'][0]['geometry']['coordinates'])) {
            return array('fallback_reason' => 'OSRM response did not contain a usable route.');
        }

        $route = $json['routes'][0];
        $coordinates = is_array($route['geometry']['coordinates']) ? $route['geometry']['coordinates'] : array();
        $points = array();
        foreach ($coordinates as $index => $coord) {
            if (!is_array($coord) || count($coord) < 2) {
                continue;
            }
            // OSRM GeoJSON coordinates are [lng, lat].
            $point = $this->routePoint($coord[1] ?? null, $coord[0] ?? null, $index === 0 ? 'Route start' : 'Road route', '', array(
                'source' => 'osrm',
                'sequence_no' => $index + 1,
            ));
            if (!empty($point)) {
                $points[] = $point;
            }
        }

        if (count($points) < 2) {
            return array('fallback_reason' => 'OSRM route had fewer than two usable points.');
        }

        $alternatives = array();
        if (!empty($json['routes']) && is_array($json['routes'])) {
            foreach ($json['routes'] as $routeIndex => $altRoute) {
                if ($routeIndex === 0 || !is_array($altRoute)) {
                    continue;
                }
                $altCoords = is_array($altRoute['geometry']['coordinates'] ?? null) ? $altRoute['geometry']['coordinates'] : array();
                $altPoints = array();
                foreach ($altCoords as $index => $coord) {
                    if (!is_array($coord) || count($coord) < 2) {
                        continue;
                    }
                    $point = $this->routePoint($coord[1] ?? null, $coord[0] ?? null, 'Alt ' . $routeIndex, '', array(
                        'source' => 'osrm_alternative',
                        'sequence_no' => $index + 1,
                    ));
                    if (!empty($point)) {
                        $altPoints[] = $point;
                    }
                }
                if (count($altPoints) >= 2) {
                    $alternatives[] = array(
                        'points' => $altPoints,
                        'point_count' => count($altPoints),
                        'distance_meters' => round((float) ($altRoute['distance'] ?? 0), 2),
                        'duration_seconds' => round((float) ($altRoute['duration'] ?? 0), 2),
                    );
                }
            }
        }

        return array(
            'type' => 'road_route',
            'provider' => 'osrm',
            'points' => $points,
            'point_count' => count($points),
            'distance_meters' => round((float) ($route['distance'] ?? 0), 2),
            'duration_seconds' => round((float) ($route['duration'] ?? 0), 2),
            'alternatives' => $alternatives,
            'fallback_reason' => '',
        );
    }

    protected function routeHttpGet(string $url, int $timeout): string
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
            curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Accept: application/json'));
            curl_setopt($ch, CURLOPT_USERAGENT, 'HRMS-FieldOps-Route/1.0');
            if (stripos($url, 'https://') === 0) {
                $verify = getenv('HRMS_FIELD_OSRM_SSL_VERIFY');
                $verifySsl = $verify !== false && in_array(strtolower(trim((string) $verify)), array('1', 'true', 'yes'), true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $verifySsl);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, $verifySsl ? 2 : 0);
            }
            $result = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return $result !== false && $status < 400 ? (string) $result : '';
        }

        $context = stream_context_create(array(
            'http' => array(
                'method' => 'GET',
                'timeout' => $timeout,
                'header' => "Accept: application/json
User-Agent: HRMS-FieldOps-Route/1.0
",
            ),
        ));
        $result = @file_get_contents($url, false, $context);
        return is_string($result) ? $result : '';
    }

    protected function formatRouteCoord(float $value): string
    {
        return rtrim(rtrim(number_format($value, 7, '.', ''), '0'), '.');
    }

    protected function normalizeRoutePoints(array $points): array
    {
        $out = array();
        $acceptedIndex = 0;
        foreach ($points as $point) {
            $validation = strtolower(trim((string) ($point['validation_status'] ?? '')));
            // Keep unset/pending/accepted GPS evidence; exclude explicit rejects.
            if (in_array($validation, array('rejected', 'invalid', 'failed', 'discarded'), true)) {
                continue;
            }
            $acceptedIndex++;
            $routePoint = $this->routePoint($point['latitude'] ?? null, $point['longitude'] ?? null, $acceptedIndex === 1 ? 'Start' : ('Point ' . $acceptedIndex), (string) ($point['captured_at_device'] ?? ''), array(
                'id' => (int) ($point['id'] ?? 0),
                'accuracy_meters' => $point['accuracy_meters'] ?? null,
                'speed_mps' => $point['speed_mps'] ?? null,
                'heading' => $point['heading'] ?? null,
                'validation_status' => (string) ($point['validation_status'] ?? ''),
                'route_break_before' => !empty($point['route_break_before']),
                'route_step_meters' => $point['route_step_meters'] ?? null,
                'route_cumulative_meters' => $point['route_cumulative_meters'] ?? null,
                'provider' => (string)($point['provider'] ?? ''),
                'app_state' => (string) ($point['app_state'] ?? ''),
                'received_at_server' => (string) ($point['received_at_server'] ?? ''),
            ));
            if (!empty($routePoint)) {
                $out[] = $routePoint;
            }
        }
        return $out;
    }

    protected function routePoint($lat, $lng, string $label, string $time = '', array $extra = array()): array
    {
        if ($lat === null || $lng === null || $lat === '' || $lng === '' || !is_numeric($lat) || !is_numeric($lng)) {
            return array();
        }
        $lat = (float) $lat;
        $lng = (float) $lng;
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || ($lat == 0.0 && $lng == 0.0)) {
            return array();
        }
        return array_merge(array(
            'lat' => $lat,
            'lng' => $lng,
            'latitude' => $lat,
            'longitude' => $lng,
            'label' => $label,
            'time' => $time,
        ), $extra);
    }

    protected function routeMaxGapMinutes(array $points): int
    {
        $maxGap = 0;
        $lastTs = 0;
        foreach ($points as $point) {
            $time = (string) ($point['captured_at_device'] ?? ($point['received_at_server'] ?? ''));
            $ts = $time !== '' ? strtotime($time) : 0;
            if ($ts > 0 && $lastTs > 0) {
                $gap = (int) floor(($ts - $lastTs) / 60);
                if ($gap > $maxGap) {
                    $maxGap = $gap;
                }
            }
            if ($ts > 0) {
                $lastTs = $ts;
            }
        }
        return max(0, $maxGap);
    }

    protected function trackingSessionWorkMinutes(array $session, array $assignment): int
    {
        $start = (string) ($session['started_at'] ?? ($assignment['tracking_started_at'] ?? ''));
        $end = (string) ($session['ended_at'] ?? ($assignment['tracking_stopped_at'] ?? ''));
        $startTs = $start !== '' ? strtotime($start) : 0;
        $endTs = $end !== '' ? strtotime($end) : 0;
        if ($startTs <= 0 || $endTs <= 0 || $endTs < $startTs) {
            return 0;
        }
        return (int) floor(($endTs - $startTs) / 60);
    }

    protected function routeDistanceTotal(array $points): float
    {
        $distance = 0.0;
        for ($i = 1; $i < count($points); $i++) {
            $prev = $points[$i - 1];
            $curr = $points[$i];
            $distance += $this->routeDistanceMeters((float) $prev['lat'], (float) $prev['lng'], (float) $curr['lat'], (float) $curr['lng']);
        }
        return $distance;
    }

    protected function routeDestinationReached(array $destination, array $points, array $events): bool
    {
        // Historical geofence events alone are not reliable evidence.
        if (empty($destination) || empty($points)) {
            return false;
        }
        $radius = (float) ($destination['radius_meters'] ?? 100);
        $radius = $radius > 0 ? $radius : 100.0;
        foreach ($points as $point) {
            $distance = $this->routeDistanceMeters((float) $point['lat'], (float) $point['lng'], (float) $destination['lat'], (float) $destination['lng']);
            if (isset($point['accuracy_meters']) && $distance + (float)$point['accuracy_meters'] <= $radius) {
                return true;
            }
        }
        return false;
    }

    protected function routeTimeline(array $session, array $points, array $proofs, array $events, array $exceptions): array
    {
        $items = array();
        if (!empty($session['started_at'])) {
            $items[] = array('at' => (string) $session['started_at'], 'type' => 'session_started', 'title' => 'Tracking started', 'message' => 'Field tracking session started.');
        }
        if (!empty($points)) {
            $items[] = array('at' => (string) ($points[0]['time'] ?? ''), 'type' => 'first_gps', 'title' => 'First GPS point', 'message' => 'First location point received.');
            if (count($points) > 1) {
                $last = $points[count($points) - 1];
                $items[] = array('at' => (string) ($last['time'] ?? ''), 'type' => 'latest_gps', 'title' => 'Latest GPS point', 'message' => 'Latest location point received.');
            }
        }
        foreach ($events as $event) {
            $items[] = array(
                'at' => (string) ($event['event_at'] ?? ''),
                'type' => (string) ($event['event_type'] ?? 'event'),
                'title' => (string) ($event['event_title'] ?? 'Tracking event'),
                'message' => (string) ($event['event_message'] ?? ''),
            );
        }
        foreach ($proofs as $proof) {
            $items[] = array(
                'at' => (string) ($proof['uploaded_at_server'] ?? $proof['created_at'] ?? ''),
                'type' => 'proof_uploaded',
                'title' => 'Proof uploaded',
                'message' => (string) ($proof['proof_type'] ?? 'Field proof'),
            );
        }
        foreach ($exceptions as $exception) {
            $items[] = array(
                'at' => (string) ($exception['started_at'] ?? ''),
                'type' => 'exception',
                'title' => (string) ($exception['exception_type'] ?? 'Tracking exception'),
                'message' => (string) ($exception['message'] ?? ''),
            );
        }
        if (!empty($session['ended_at'])) {
            $items[] = array('at' => (string) $session['ended_at'], 'type' => 'session_stopped', 'title' => 'Tracking stopped', 'message' => 'Field tracking session stopped.');
        }
        usort($items, function ($a, $b) {
            return strcmp((string) ($a['at'] ?? ''), (string) ($b['at'] ?? ''));
        });
        return $items;
    }

    protected function routeDiagnostics(array $source, array $destination, array $actualPoints, array $exceptions, bool $destinationReached): array
    {
        $diagnostics = array();
        if (empty($source)) {
            $diagnostics[] = array('level' => 'warning', 'code' => 'source_missing', 'message' => 'Waiting for the first GPS point from the field agent.');
        }
        if (empty($destination)) {
            $diagnostics[] = array('level' => 'warning', 'code' => 'destination_missing', 'message' => 'Destination coordinates are missing on the assignment.');
        }
        if (count($actualPoints) < 2) {
            $diagnostics[] = array('level' => 'info', 'code' => 'actual_route_waiting', 'message' => 'Actual travelled route needs at least two GPS points. Planned route is shown meanwhile.');
        }
        if (!empty($destination) && !empty($actualPoints) && !$destinationReached) {
            $diagnostics[] = array('level' => 'warning', 'code' => 'destination_not_reached', 'message' => 'No GPS point has entered the destination radius yet.');
        }
        foreach ($exceptions as $exception) {
            $diagnostics[] = array('level' => 'warning', 'code' => (string) ($exception['exception_type'] ?? 'tracking_exception'), 'message' => (string) ($exception['message'] ?? 'Tracking exception recorded.'));
        }
        if (empty($diagnostics)) {
            $diagnostics[] = array('level' => 'success', 'code' => 'route_clean', 'message' => 'Route evidence looks clean.');
        }
        return $diagnostics;
    }

    protected function routeDistanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earth = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earth * $c;
    }

    protected function normalizeFilters(array $filters): array
    {
        return [
            'date' => $this->normalDate($filters['date'] ?? null, ''),
            'status' => $this->safeString($filters['status'] ?? ''),
            'q' => $this->safeString($filters['q'] ?? ''),
            'employee_user_id' => $this->positiveInt($filters['employee_user_id'] ?? null),
            'manager_user_id' => $this->positiveInt($filters['manager_user_id'] ?? null),
            'archived' => $this->cleanValue($filters['archived'] ?? '0', array('0', '1', 'all'), '0'),
            'history' => !empty($filters['history']) ? 1 : 0,
            'limit' => $this->safeLimit($filters['limit'] ?? 80, 80, 250),
        ];
    }

    protected function parseChecklist($value): array
    {
        if (is_array($value)) {
            return $value;
        }
        $value = trim((string) $value);
        if ($value === '') {
            return [];
        }
        $json = json_decode($value, true);
        if (is_array($json)) {
            return $json;
        }
        $items = preg_split('/\r\n|\r|\n/', $value);
        $out = [];
        foreach ($items as $index => $item) {
            $title = trim((string) $item);
            if ($title !== '') {
                $out[] = ['title' => $title, 'required' => true, 'sort_order' => $index + 1];
            }
        }
        return $out;
    }

    protected function positiveInt($value): int
    {
        $value = filter_var($value, FILTER_VALIDATE_INT);
        return $value !== false && (int) $value > 0 ? (int) $value : 0;
    }

    public function getLastAssignmentSaveError(): string
    {
        return $this->lastAssignmentSaveError;
    }

    /**
     * Validate destination coordinates and geofence policy before persisting assignments.
     */
    protected function validateAssignmentDestination(array $payload): string
    {
        $lat = $payload['destination_lat'] ?? null;
        $lng = $payload['destination_lng'] ?? null;

        if ($lat !== null && ($lat < -90 || $lat > 90)) {
            return 'Invalid destination latitude.';
        }
        if ($lng !== null && ($lng < -180 || $lng > 180)) {
            return 'Invalid destination longitude.';
        }
        if (($lat === null) xor ($lng === null)) {
            return 'Invalid destination coordinates.';
        }

        $geofenceRequired = (int) ($payload['geofence_required'] ?? 0) === 1;
        if ($geofenceRequired && ($lat === null || $lng === null)) {
            return 'Select the destination on the map before creating this field work.';
        }

        return '';
    }

    protected function decimalOrNull($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        return is_numeric($value) ? (float) $value : null;
    }

    protected function normalDate($value, string $fallback): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return $fallback;
        }
        $ts = strtotime($value);
        return $ts ? date('Y-m-d', $ts) : $fallback;
    }

    protected function nullableDateTime($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $ts = strtotime($value);
        return $ts ? date('Y-m-d H:i:s', $ts) : null;
    }

    protected function cleanValue($value, array $allowed, string $fallback): string
    {
        $value = trim((string) $value);
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    protected function jsonValue($value): string
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function decodeJsonValue($value): array
    {
        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : [];
    }

    protected function makeCode(string $prefix, string $label): string
    {
        $base = strtoupper(preg_replace('/[^A-Z0-9]+/i', '-', trim($label)));
        $base = trim($base, '-');
        $base = substr($base !== '' ? $base : 'ITEM', 0, 28);
        return strtoupper($prefix) . '-' . $base . '-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
    }

    protected function assignmentNo(): string
    {
        return 'HRMS-FLD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }

    // =========================================================================
    // Employee field-work session start / end
    // =========================================================================

    /**
     * Validate travel readiness. Tracking is created by the existing Tracking
     * API and securely linked afterwards; this method never trusts a client
     * supplied location or identity.
     */
    public function employeeStartTravel($brandId, int $assignmentId, int $actorUserId, array $data = array()): array
    {
        $assignment = $this->getAssignmentById($brandId, $assignmentId);
        if (empty($assignment)) {
            return array('success' => false, 'message' => 'Field assignment not found.');
        }
        if ((int) ($assignment['employee_user_id'] ?? 0) !== $actorUserId) {
            return array('success' => false, 'message' => 'This assignment does not belong to your account.', 'code' => 'not_your_assignment');
        }

        $users = $this->tableName('users');
        $employee = $this->fetchOne(
            "SELECT id, status FROM {$users} WHERE id = ? AND brand_id = ? LIMIT 1",
            array($actorUserId, $brandId)
        );
        if (empty($employee) || (string) ($employee['status'] ?? '') !== 'active') {
            return array('success' => false, 'message' => 'Your employee account is not active. Travel cannot be started.', 'code' => 'employee_inactive');
        }

        $currentStatus = (string) ($assignment['status'] ?? '');
        $isRecovery = $currentStatus === 'tracking_active' && !empty($assignment['tracking_session_id']);
        if (!$isRecovery && !$this->isFieldWorkEnabled($brandId, $actorUserId)) {
            return array('success' => false, 'message' => 'You are not enabled for Field Operations.', 'http_code' => 403);
        }

        if (!in_array($currentStatus, array('assigned', 'accepted', 'tracking_active'), true)) {
            return array('success' => false, 'message' => 'Travel cannot be started at this assignment state.', 'code' => 'invalid_status');
        }

        if (!$isRecovery && (string) ($assignment['approval_policy'] ?? 'auto') === 'require_manager_approval') {
            return array('success' => false, 'message' => 'Manager approval is required before travel can start.', 'code' => 'manager_approval_required');
        }

        if ($isRecovery) {
            $existingSession = $this->getTrackingSessionSnapshot((int) $assignment['tracking_session_id']);
            if (!$this->trackingSessionMatchesAssignment($existingSession, $assignment, $brandId)) {
                return array('success' => false, 'message' => 'Previous tracking session could not be verified. Retry the connection before restarting.', 'code' => 'session_unverified');
            }
            if (in_array((string) ($existingSession['status'] ?? ''), array('active', 'paused'), true)) {
                return array(
                    'success' => true,
                    'message' => 'Travel tracking is already active. Existing session recovered.',
                    'session_id' => (int) $assignment['tracking_session_id'],
                    'session_no' => (string) ($existingSession['session_no'] ?? ''),
                    'work_started_at' => (string) ($assignment['tracking_started_at'] ?? ($existingSession['started_at'] ?? '')),
                    'assignment' => $assignment,
                    'recovered' => true,
                );
            }
            if (!in_array((string) ($existingSession['status'] ?? ''), array('failed', 'completed', 'cancelled'), true)) {
                return array('success' => false, 'message' => 'Previous tracking state is not eligible for restart. Retry the connection.', 'code' => 'session_unverified');
            }
        }

        return array(
            'success' => true,
            'message' => 'Travel can start. Creating the secure tracking session...',
            'assignment_id' => $assignmentId,
            'ready_to_travel' => true,
        );
    }

    /**
     * Check-in records verified session GPS as assignment-day evidence. It is
     * rejected if a required location is absent, stale, or outside the actual
     * configured destination radius. No destination interpolation is used.
     */
    public function employeeCheckIn($brandId, int $assignmentId, int $actorUserId, array $data = array()): array
    {
        $assignment = $this->getAssignmentById($brandId, $assignmentId);
        if (empty($assignment) || (int) ($assignment['employee_user_id'] ?? 0) !== $actorUserId) {
            return array('success' => false, 'message' => 'This field assignment is not available for your account.', 'http_code' => 403);
        }
        if ((string) ($assignment['status'] ?? '') !== 'tracking_active' || empty($assignment['tracking_session_id'])) {
            return array('success' => false, 'message' => 'Start Travel before checking in.', 'code' => 'travel_required');
        }

        $lifecycle = is_array($assignment['lifecycle'] ?? null) ? $assignment['lifecycle'] : array();
        if (!empty($lifecycle['checked_in_at'])) {
            return array('success' => true, 'message' => 'You are already checked in.', 'already_checked_in' => true, 'lifecycle' => $lifecycle);
        }

        $sessionId = (int) $assignment['tracking_session_id'];
        $session = $this->getTrackingSessionSnapshot($sessionId);
        $point = array();
        // Require an actual normalized observation; heartbeat freshness is not GPS freshness.
        if (($session['status'] ?? '') === 'active'
            && \App\Services\HRMS\FactorOrganizationKey::id($session['brand_id'] ?? '') === \App\Services\HRMS\FactorOrganizationKey::id($brandId)
            && (string) ($session['source_module'] ?? '') === 'hrms'
            && (string) ($session['reference_type'] ?? '') === 'hrms_field_assignment'
            && (string) ($session['reference_id'] ?? '') === (string) $assignmentId) {
            try {
                $db = Tracking_Database::connect();
                $minUtc = gmdate('Y-m-d H:i:s', time() - 300);
                $maxUtc = gmdate('Y-m-d H:i:s', time() + 60);
                $startEpoch = trkv2_epoch((string) ($session['started_at'] ?? ''));
                if ($startEpoch !== null) {
                    $minUtc = max($minUtc, gmdate('Y-m-d H:i:s', $startEpoch - 10));
                    $stmt = $db->prepare("SELECT latitude, longitude, captured_at_utc FROM tracking_location_points WHERE session_id = ? AND validation_status = 'valid' AND is_mock_location = 0 AND accuracy_meters BETWEEN 0 AND 100 AND captured_at_utc BETWEEN ? AND ? ORDER BY captured_at_utc DESC,id DESC LIMIT 1");
                    if ($stmt) {
                        $stmt->bind_param('iss', $sessionId, $minUtc, $maxUtc);
                        if ($stmt->execute()) { $r = $stmt->get_result(); $point = $r ? ($r->fetch_assoc() ?: array()) : array(); }
                        $stmt->close();
                    }
                }
            } catch (Throwable $e) { $point = array(); }
        }
        $lat = isset($point['latitude']) && is_numeric($point['latitude']) ? (float) $point['latitude'] : null;
        $lng = isset($point['longitude']) && is_numeric($point['longitude']) ? (float) $point['longitude'] : null;
        $captured = trkv2_parse((string) ($point['captured_at_utc'] ?? ''), 'UTC');
        $age = $captured ? max(0, time() - $captured->getTimestamp()) : 999999;
        if ($lat === null || $lng === null || ($lat === 0.0 && $lng === 0.0) || $age > 300) {
            return array('success' => false, 'message' => 'A recent valid GPS observation has not been received for this visit. Refresh Tracking Data and retry check-in after a location arrives.', 'code' => 'location_required');
        }

        $profile = $this->fieldProfileForEmployee($brandId, $actorUserId);
        $requiresGeofence = !empty($profile['geofence_required']);
        $destLat = isset($assignment['destination_lat']) && is_numeric($assignment['destination_lat']) ? (float) $assignment['destination_lat'] : null;
        $destLng = isset($assignment['destination_lng']) && is_numeric($assignment['destination_lng']) ? (float) $assignment['destination_lng'] : null;
        $radius = isset($assignment['destination_radius_meters']) && is_numeric($assignment['destination_radius_meters']) && (float) $assignment['destination_radius_meters'] > 0
            ? (float) $assignment['destination_radius_meters']
            : (float) ($profile['default_radius_meters'] ?? 0);
        $distance = null;
        if ($destLat !== null && $destLng !== null) {
            $distance = $this->lifecycleDistanceMeters($lat, $lng, $destLat, $destLng);
        }
        if ($requiresGeofence && ($destLat === null || $destLng === null || $radius <= 0)) {
            return array('success' => false, 'message' => 'Check-in requires a configured destination and radius for this assignment.', 'code' => 'destination_not_configured');
        }
        if ($requiresGeofence && $distance !== null && $distance > $radius) {
            return array('success' => false, 'message' => 'You are outside the configured site radius. Move to the destination and try again.', 'code' => 'outside_geofence', 'distance_meters' => round($distance, 2), 'radius_meters' => $radius);
        }

        $now = $this->now();
        $checkInChanges = array(
            'checked_in_at' => $now,
            'check_in_lat' => $lat,
            'check_in_lng' => $lng,
            'check_in_distance_meters' => $distance !== null ? round($distance, 2) : null,
            'check_in_source' => 'tracking_session_gps',
        );
        $ok = $this->updateAssignmentDayLifecycle($brandId, $assignment, $actorUserId, $checkInChanges, $data);
        if (!$ok) {
            $ok = $this->ensureAssignmentDayWithInput($brandId, $assignment, $actorUserId, $checkInChanges, $data);
        }
        if (!$ok) {
            return array('success' => false, 'message' => 'Unable to save check-in evidence.');
        }
        $this->addAssignmentEvent($brandId, $assignmentId, $actorUserId, 'employee_checked_in', 'Employee checked in with current tracking GPS evidence.', array('lat' => $lat, 'lng' => $lng, 'distance_meters' => $distance, 'location_age_seconds' => $age));
        return array('success' => true, 'message' => 'Check-in recorded.', 'checked_in_at' => $now, 'distance_meters' => $distance);
    }

    /** Start actual work only after the persisted travel/check-in milestones. */
    public function employeeStartWork($brandId, int $assignmentId, int $actorUserId, array $data = array()): array
    {
        $assignment = $this->getAssignmentById($brandId, $assignmentId);
        if (empty($assignment) || (int) ($assignment['employee_user_id'] ?? 0) !== $actorUserId) {
            return array('success' => false, 'message' => 'This assignment does not belong to your account.', 'code' => 'not_your_assignment');
        }
        if ((string) ($assignment['status'] ?? '') !== 'tracking_active' || empty($assignment['tracking_session_id'])) {
            return array('success' => false, 'message' => 'Start Travel before starting work.', 'code' => 'travel_required');
        }
        $lifecycle = is_array($assignment['lifecycle'] ?? null) ? $assignment['lifecycle'] : array();
        if (empty($lifecycle['travel_started_at'])) {
            return array('success' => false, 'message' => 'Start Travel before starting work.', 'code' => 'travel_required');
        }
        if (empty($lifecycle['checked_in_at'])) {
            return array('success' => false, 'message' => 'Check in at the destination before starting work.', 'code' => 'check_in_required');
        }
        $profile = $this->fieldProfileForEmployee($brandId, $actorUserId);
        if (!empty($profile['tracking_required'])) {
            $session = $this->getTrackingSessionSnapshot((int) $assignment['tracking_session_id']);
            if (empty($session) || !in_array((string) ($session['status'] ?? ''), array('active', 'paused'), true)) {
                return array('success' => false, 'message' => 'An active tracking session is required before starting work.', 'code' => 'tracking_required');
            }
        }
        if (!empty($lifecycle['work_started_at'])) {
            return array('success' => true, 'message' => 'Field work is already in progress.', 'already_started' => true, 'lifecycle' => $lifecycle);
        }
        $now = $this->now();
        $workChanges = array('work_started_at' => $now);
        if (!$this->updateAssignmentDayLifecycle($brandId, $assignment, $actorUserId, $workChanges, $data)
            && !$this->ensureAssignmentDayWithInput($brandId, $assignment, $actorUserId, $workChanges, $data)) {
            return array('success' => false, 'message' => 'Unable to save the work start.');
        }
        $this->addAssignmentEvent($brandId, $assignmentId, $actorUserId, 'employee_started_work', 'Employee started work after check-in.', array('work_started_at' => $now));
        return array('success' => true, 'message' => 'Work started.', 'work_started_at' => $now);
    }

    /**
     * Finish an active field-work session and run the Field Operations evidence
     * policy. This method updates only Field Operations work/evidence state.
     */
    public function employeeEndWork($brandId, int $assignmentId, int $actorUserId, array $data = array()): array
    {
        $assignment = $this->getAssignmentById($brandId, $assignmentId);
        if (empty($assignment)) {
            return array('success' => false, 'message' => 'Field assignment not found.');
        }
        if ((int) ($assignment['employee_user_id'] ?? 0) !== $actorUserId) {
            return array('success' => false, 'message' => 'This assignment does not belong to your account.', 'code' => 'not_your_assignment');
        }

        $lifecycle = is_array($assignment['lifecycle'] ?? null) ? $assignment['lifecycle'] : array();
        if (empty($lifecycle['work_started_at'])) {
            return array('success' => false, 'message' => 'Start Work before completing this assignment.', 'code' => 'work_not_started');
        }
        $profile = $this->fieldProfileForEmployee($brandId, $actorUserId);
        if (!empty($profile['proof_required']) && (int) ($assignment['proof_count'] ?? 0) <= 0) {
            return array('success' => false, 'message' => 'At least one proof is required before completion.', 'code' => 'proof_required');
        }

        $currentStatus = (string) ($assignment['status'] ?? '');
        if (!in_array($currentStatus, array('tracking_active', 'reached', 'work_completed'), true)) {
            if (in_array($currentStatus, array('submitted', 'approved', 'completed', 'manager_review'), true)) {
                return array('success' => true, 'message' => 'Field work was already ended and submitted.', 'already_submitted' => true);
            }
            return array('success' => false, 'message' => 'Assignment is not in an active work state.', 'code' => 'invalid_status');
        }

        $now = $this->now();
        $policyResult = $this->submitFieldWorkForPolicyReview($brandId, $assignmentId, $data, $actorUserId);
        if (empty($policyResult['success'])) {
            // Keep the assignment and tracking retryable when the database
            // rejects submission. Do not report a false successful completion.
            return array(
                'success' => false,
                'message' => (string) ($policyResult['message'] ?? 'Unable to save field work completion.'),
                'code' => 'completion_not_saved',
            );
        }
        $this->addAssignmentEvent(
            $brandId,
            $assignmentId,
            $actorUserId,
            'employee_end_work',
            'Employee ended field work.',
            array('ended_at' => $now, 'day_action' => (string) ($data['day_action'] ?? 'continue_tomorrow'))
        );
        $resumePresence = $this->isFieldWorkEnabled($brandId, $actorUserId);
        if ($resumePresence) {
            (new HRMSWorkPresenceModel())->resumeOpenPresence($brandId, $actorUserId);
        }

        return array(
            'success' => true,
            'message' => (string) ($policyResult['message'] ?? 'Field work ended.'),
            'work_ended_at' => $now,
            'policy' => $policyResult,
            'assignment_id' => $assignmentId,
            'resume_presence' => $resumePresence,
        );
    }

    /**
     * Server-authoritative recovery of the employee's currently active field work.
     */
    public function getActiveWorkState($brandId, int $actorUserId): array
    {
        $table = $this->fieldTable('assignments');
        $assignment = $this->fetchOne(
            "SELECT * FROM {$table}
             WHERE brand_id = ?
               AND employee_user_id = ?
               AND status = 'tracking_active'
             ORDER BY updated_at DESC
             LIMIT 1",
            array($brandId, $actorUserId)
        );

        if (empty($assignment)) {
            return array('has_active_session' => false);
        }

        $sessionId = (int) ($assignment['tracking_session_id'] ?? 0);
        $trackingSession = $sessionId > 0 ? $this->getTrackingSessionSnapshot($sessionId) : array();
        $trackingActive = !empty($trackingSession)
            && in_array((string) ($trackingSession['status'] ?? ''), array('active', 'paused'), true);

        // Fail closed on unreadable or missing Tracking database records.
        // A stale HRMS assignment link alone cannot authorize GPS recovery.
        if (!$trackingActive && empty($trackingSession)) {
            return array(
                'has_active_session' => false,
                'tracking_stopped' => true,
                'assignment_id' => (int) ($assignment['id'] ?? 0),
                'message' => 'Tracking session could not be verified. Open the visit and use Start Visit.',
            );
        }
        if (!$trackingActive && $sessionId > 0 && !empty($trackingSession)) {
            $trackingStatus = (string) ($trackingSession['status'] ?? '');
            if (in_array($trackingStatus, array('completed', 'cancelled', 'failed'), true)) {
                return array(
                    'has_active_session' => false,
                    'tracking_stopped' => true,
                    'assignment_id' => (int) ($assignment['id'] ?? 0),
                    'message' => 'Tracking stopped before this visit was completed. Open the visit and finish it from My Field Work.',
                );
            }
        }

        $assignment['checklist'] = $this->decodeJsonValue($assignment['checklist_json'] ?? '[]');
        $assignment['tracking'] = $trackingSession;
        $assignment['day_records'] = $this->getAssignmentDayRecords($brandId, (int) ($assignment['id'] ?? 0));
        $assignment['lifecycle'] = $this->assignmentLifecycle($assignment, $assignment['day_records'], date('Y-m-d'));

        return array(
            'has_active_session' => true,
            'assignment_id' => (int) $assignment['id'],
            'session_id' => $sessionId,
            'session_no' => (string) ($trackingSession['session_no'] ?? ''),
            'work_started_at' => (string) ($assignment['tracking_started_at'] ?? ($trackingSession['started_at'] ?? '')),
            'tracking_live_status' => $trackingActive ? (string) ($trackingSession['live_status'] ?? 'active') : 'not_tracking',
            'lifecycle' => $assignment['lifecycle'],
            'assignment' => $assignment,
        );
    }

    /**
     * Validate and link a tracking session to an HRMS field assignment.
     *
     * Enforces:
     * - Actor must be the assignment employee.
     * - Brand must match.
     * - Tracking session must belong to actor (factor_user_id / hrms_user_id).
     * - source_module must be 'hrms'.
     * - reference_type must be 'hrms_field_assignment'.
     * - reference_id must be this assignment's ID.
     * - Tracking session must be active.
     */
    protected function trackingSessionMatchesAssignment(array $snapshot, array $assignment, $brandId): bool
    {
        $hrmsId = (int) ($assignment['employee_user_id'] ?? 0);
        $factorId = (int) ($assignment['employee_factor_user_id'] ?? 0);
        return !empty($snapshot)
            && (string) ($snapshot['brand_id'] ?? '') === (string) $brandId
            && (string) ($snapshot['source_module'] ?? '') === 'hrms'
            && (string) ($snapshot['reference_type'] ?? '') === 'hrms_field_assignment'
            && (string) ($snapshot['reference_id'] ?? '') === (string) ($assignment['id'] ?? '')
            && (($hrmsId > 0 && $hrmsId === (int) ($snapshot['hrms_user_id'] ?? 0))
                || ($factorId > 0 && $factorId === (int) ($snapshot['factor_user_id'] ?? 0)));
    }

    public function linkTrackingSessionSecure($brandId, int $assignmentId, array $data, int $actorUserId, int $actorExternalUserId): bool
    {
        $sessionId = $this->positiveInt($data['tracking_session_id'] ?? ($data['session_id'] ?? null));
        if ($sessionId <= 0) {
            return false;
        }

        $assignment = $this->getAssignmentById($brandId, $assignmentId);
        if (empty($assignment)) {
            return false;
        }

        // Actor must be the assignment employee.
        if ((int) ($assignment['employee_user_id'] ?? 0) !== $actorUserId) {
            log_message('warning', 'HRMS linkTrackingSessionSecure: actor mismatch. actor=' . $actorUserId . ' assignment_employee=' . ($assignment['employee_user_id'] ?? 0));
            return false;
        }

        $snapshot = $this->getTrackingSessionSnapshot($sessionId);
        if (empty($snapshot)) {
            return false;
        }

        // Brand check.
        if (\App\Services\HRMS\FactorOrganizationKey::id($snapshot['brand_id'] ?? '') !== $brandId) {
            log_message('warning', 'HRMS linkTrackingSessionSecure: brand mismatch. session_brand=' . ($snapshot['brand_id'] ?? 0) . ' expected=' . $brandId);
            return false;
        }

        // Ownership check: session must belong to actor.
        $sessionFactor = (int) ($snapshot['factor_user_id'] ?? 0);
        $sessionHrms   = (int) ($snapshot['hrms_user_id'] ?? 0);
        $ownSession = ($actorExternalUserId > 0 && $actorExternalUserId === $sessionFactor)
                   || ($actorUserId > 0 && $actorUserId === $sessionHrms);
        if (!$ownSession) {
            log_message('warning', 'HRMS linkTrackingSessionSecure: session ownership mismatch. actor=' . $actorUserId . ' session_factor=' . $sessionFactor . ' session_hrms=' . $sessionHrms);
            return false;
        }

        // Module/reference validation.
        if ((string) ($snapshot['source_module'] ?? '') !== 'hrms') {
            log_message('warning', 'HRMS linkTrackingSessionSecure: wrong source_module: ' . ($snapshot['source_module'] ?? ''));
            return false;
        }
        if ((string) ($snapshot['reference_type'] ?? '') !== 'hrms_field_assignment') {
            log_message('warning', 'HRMS linkTrackingSessionSecure: wrong reference_type: ' . ($snapshot['reference_type'] ?? ''));
            return false;
        }
        if ((string) ($snapshot['reference_id'] ?? '') !== (string) $assignmentId) {
            log_message('warning', 'HRMS linkTrackingSessionSecure: reference_id mismatch: ' . ($snapshot['reference_id'] ?? '') . ' expected ' . $assignmentId);
            return false;
        }

        // Session must be active.
        if (!in_array((string) ($snapshot['status'] ?? ''), array('active', 'paused'), true)) {
            return false;
        }

        // Never relink a closed business assignment, or replace a still-open session.
        if (!in_array((string) ($assignment['status'] ?? ''), array('assigned', 'accepted', 'tracking_active'), true)) {
            return false;
        }
        $previousId = (int) ($assignment['tracking_session_id'] ?? 0);
        if ($previousId === $sessionId && ($assignment['status'] ?? '') === 'tracking_active') {
            return true; // Duplicate link request must not reset visit milestones.
        }
        if ($previousId > 0 && $previousId !== $sessionId) {
            $previous = $this->getTrackingSessionSnapshot($previousId);
            if (!$this->trackingSessionMatchesAssignment($previous, $assignment, $brandId)
                || !in_array((string) ($previous['status'] ?? ''), array('failed', 'completed', 'cancelled'), true)) {
                return false;
            }
        }
        return $this->linkTrackingSession($brandId, $assignmentId, $data, $actorUserId);
    }

    // =========================================================================
    // Phase 1 — Employee Self-Created Field Work
    // =========================================================================

    /**
     * Employee creates field work for themselves.
     *
     * Rules:
     * - employee_user_id is ALWAYS set to $actorUserId (server-enforced).
     * - manager_user_id is derived from Employee Master (reports_to_user_id).
     * - assignment_source is set to 'employee_self' or 'employee_adhoc'.
     * - approval_policy defaults to 'auto' (direct work start allowed).
     */
    public function saveEmployeeSelfAssignment($brandId, array $data, int $actorUserId): int
    {
        // Validate employee is active.
        $users = $this->tableName('users');
        $empRow = $this->fetchOne(
            "SELECT id, status, brand_id FROM {$users}
             WHERE id = ? AND brand_id = ? AND user_type = 'employee' AND status = 'active'
             LIMIT 1",
            array($actorUserId, $brandId)
        );
        if (empty($empRow)) {
            return 0;
        }

        // Self-create is only allowed for employees enabled for Field Operations.
        if (!$this->isFieldWorkEnabled($brandId, $actorUserId)) {
            return 0;
        }

        // Ignore any client-supplied employee_user_id.
        $data['employee_user_id'] = $actorUserId;

        // Derive manager from Employee Master.
        $managerId = $this->getReportingManagerId($brandId, $actorUserId);
        if ($managerId > 0) {
            $data['manager_user_id'] = $managerId;
        } else {
            // No manager found: leave blank (HRMS admin will see it in review).
            $data['manager_user_id'] = null;
        }

        // Source classification.
        $isAdhoc = !empty($data['is_adhoc']);
        $source = $isAdhoc ? 'employee_adhoc' : 'employee_self';
        $data['assignment_source'] = $source;

        // Phase 1 approval policy: auto (employee can start work directly).
        $data['approval_policy'] = 'auto';

        // Default status: 'assigned' (employee is both creator and assignee).
        if (empty($data['status'])) {
            $data['status'] = 'assigned';
        }

        return $this->saveAssignment($brandId, $data, $actorUserId);
    }

    /**
     * Get the authoritative reporting manager ID for an employee.
     * Uses hrms_employee_job_assignments.reports_to_user_id (most recent active row).
     * Falls back to hrms_field_assignments.manager_user_id from previous assignments.
     */
    public function getReportingManagerId($brandId, int $employeeUserId): int
    {
        // Primary: Employee Master job assignment.
        $jobTable = $this->tableName('employee_job_assignments');
        if ($this->safeTableExists($jobTable)) {
            $row = $this->fetchOne(
                "SELECT reports_to_user_id FROM {$jobTable}
                 WHERE brand_id = ? AND user_id = ? AND status = 'active'
                 ORDER BY effective_from DESC, id DESC
                 LIMIT 1",
                array($brandId, $employeeUserId)
            );
            $managerId = (int) ($row['reports_to_user_id'] ?? 0);
            if ($managerId > 0) {
                return $managerId;
            }
        }

        // Fallback: most recent field assignment's manager.
        $assignTable = $this->fieldTable('assignments');
        $row2 = $this->fetchOne(
            "SELECT manager_user_id FROM {$assignTable}
             WHERE brand_id = ? AND employee_user_id = ? AND manager_user_id IS NOT NULL
             ORDER BY id DESC
             LIMIT 1",
            array($brandId, $employeeUserId)
        );
        return (int) ($row2['manager_user_id'] ?? 0);
    }

    // =========================================================================
    // Phase 1 — Manager Field Team
    // =========================================================================

    /**
     * Returns the list of field employees the manager is authorised to see,
     * with availability state derived from authoritative sources.
     *
     * Manager scope:
     * - Employees in hrms_employee_job_assignments where reports_to_user_id = $managerUserId.
     * - Fallback: employees with active field assignments where manager_user_id = $managerUserId.
     *
     * HR/Admin scope (when $isAdmin = true): all active employees in brand.
     */
    public function getFieldTeam($brandId, int $managerUserId, bool $isAdmin = false): array
    {
        $users     = $this->tableName('users');
        $jobTable  = $this->tableName('employee_job_assignments');
        $assignments = $this->fieldTable('assignments');

        $employees = array();

        if ($isAdmin) {
            $employees = $this->fetchAll(
                "SELECT u.id, u.employee_code, u.display_name, u.work_email,
                        u.branch_id, u.department_id, u.status, u.factor_user_id
                 FROM {$users} u
                 WHERE u.brand_id = ? AND u.user_type = 'employee' AND u.status = 'active'
                 ORDER BY u.display_name ASC
                 LIMIT 300",
                array($brandId)
            );
        } else {
            // Primary: managed via reporting structure.
            $fromJobTable = array();
            if ($this->safeTableExists($jobTable)) {
                $fromJobTable = $this->fetchAll(
                    "SELECT u.id, u.employee_code, u.display_name, u.work_email,
                            u.branch_id, u.department_id, u.status, u.factor_user_id
                     FROM {$jobTable} j
                     INNER JOIN {$users} u ON u.id = j.user_id
                     WHERE j.brand_id = ? AND j.reports_to_user_id = ? AND j.status = 'active'
                       AND u.status = 'active'
                     GROUP BY u.id
                     ORDER BY u.display_name ASC
                     LIMIT 150",
                    array($brandId, $managerUserId)
                );
            }

            // Fallback: employees assigned to this manager in field assignments.
            $fromAssignments = $this->fetchAll(
                "SELECT DISTINCT u.id, u.employee_code, u.display_name, u.work_email,
                        u.branch_id, u.department_id, u.status, u.factor_user_id
                 FROM {$assignments} a
                 INNER JOIN {$users} u ON u.id = a.employee_user_id
                 WHERE a.brand_id = ? AND a.manager_user_id = ?
                   AND u.status = 'active'
                 ORDER BY u.display_name ASC
                 LIMIT 150",
                array($brandId, $managerUserId)
            );

            // Merge, dedupe by user id.
            $seen = array();
            foreach (array_merge($fromJobTable, $fromAssignments) as $emp) {
                $empId = (int) ($emp['id'] ?? 0);
                if ($empId > 0 && !isset($seen[$empId])) {
                    $seen[$empId] = true;
                    $employees[] = $emp;
                }
            }
        }

        if (empty($employees)) {
            return array();
        }

        // Eligibility restriction:
        // Field Team must represent only employees explicitly enabled for Field Operations.
        $employees = $this->filterFieldWorkEnabledEmployees($brandId, $employees);
        if (empty($employees)) {
            return array();
        }

        // Build availability map for each employee.
        $result = array();
        $presenceMap = array();
        $userIds = array();
        foreach ($employees as $emp) {
            $userIds[] = (int) ($emp['id'] ?? 0);
        }
        $presenceMap = (new HRMSWorkPresenceModel())->presenceSnapshotsForEmployees($brandId, $userIds);
        foreach ($employees as $emp) {
            $empId = (int) ($emp['id'] ?? 0);
            $result[] = $this->enrichFieldTeamEmployee($brandId, $emp, $presenceMap[$empId] ?? array());
        }
        return $result;
    }

    /**
     * Enrich a single employee with availability and the best live location source.
     * Field Presence is used until assignment tracking is active.
     */
    protected function enrichFieldTeamEmployee($brandId, array $emp, array $presence = array()): array
    {
        $empId    = (int) ($emp['id'] ?? 0);
        $assignments = $this->fieldTable('assignments');

        $activeAssignment = $this->fetchOne(
            "SELECT id, title, status, assignment_date, assignment_start_date, assignment_end_date,
                    site_name, client_name, tracking_session_id, tracking_started_at, tracking_stopped_at
             FROM {$assignments}
             WHERE brand_id = ? AND employee_user_id = ?
               AND status IN ('assigned','accepted','tracking_active','reached','work_completed')
             ORDER BY status = 'tracking_active' DESC, assignment_date ASC, id DESC
             LIMIT 1",
            array($brandId, $empId)
        );

        $trackingInfo = array();
        $locationSource = '';
        $assignStatus = (string) ($activeAssignment['status'] ?? '');
        $assignmentSession = array();
        if ($assignStatus === 'tracking_active' && !empty($activeAssignment['tracking_session_id'])) {
            $sessionId = (int) $activeAssignment['tracking_session_id'];
            $assignmentSession = $this->getTrackingSessionSnapshot($sessionId);
            if (!empty($assignmentSession) && $this->trackingSessionMatchesAssignment($assignmentSession, $activeAssignment + array('employee_user_id'=>$empId, 'employee_factor_user_id'=>(int) ($emp['factor_user_id'] ?? 0)), $brandId) && in_array((string) ($assignmentSession['status'] ?? ''), array('active', 'paused'), true)) {
                $hasGps = !empty($assignmentSession['gps_confirmed']);
                $locAge = (int) ($assignmentSession['location_age_seconds'] ?? 999999);
                $trackingInfo = array(
                    'session_id'        => $sessionId,
                    'live_status'       => (string) ($assignmentSession['live_status'] ?? 'unknown'),
                    'last_seen_at'      => (string) ($assignmentSession['last_seen_at'] ?? ''),
                    'last_heartbeat_at' => (string) ($assignmentSession['last_heartbeat_at'] ?? ''),
                    'last_lat'          => $hasGps ? ($assignmentSession['fresh_gps_lat'] ?? null) : null,
                    'last_lng'          => $hasGps ? ($assignmentSession['fresh_gps_lng'] ?? null) : null,
                    'has_gps'           => $hasGps,
                    'location_age_seconds' => $locAge,
                    'heartbeat_age_seconds' => (int) ($assignmentSession['heartbeat_age_seconds'] ?? 999999),
                    'freshness_label'   => (new HRMSWorkPresenceModel())->freshnessFromAge($hasGps ? $locAge : (int) ($assignmentSession['heartbeat_age_seconds'] ?? 999999)),
                    'location_source'   => 'assignment_tracking',
                    'presence_type'     => 'field_work',
                );
                $locationSource = 'assignment_tracking';
            }
        }

        if ($locationSource === '' && !empty($presence) && (string) ($presence['purpose'] ?? '') !== 'remote_presence') {
            $showGps = !empty($presence['has_gps']) && (string) ($presence['live_status'] ?? '') !== 'offline';
            $trackingInfo = array(
                'session_id'        => (int) ($presence['session_id'] ?? 0),
                'live_status'       => (string) ($presence['live_status'] ?? 'unknown'),
                'last_seen_at'      => (string) ($presence['last_seen_at'] ?? ''),
                'last_heartbeat_at' => (string) ($presence['last_heartbeat_at'] ?? ''),
                'last_lat'          => $showGps ? ($presence['last_lat'] ?? null) : null,
                'last_lng'          => $showGps ? ($presence['last_lng'] ?? null) : null,
                'has_gps'           => $showGps,
                'location_age_seconds' => (int) ($presence['location_age_seconds'] ?? 999999),
                'heartbeat_age_seconds' => (int) ($presence['heartbeat_age_seconds'] ?? 999999),
                'freshness_label'   => (string) ($presence['freshness_label'] ?? ''),
                'location_source'   => 'field_presence',
                'presence_type'     => (string) ($presence['purpose'] ?? 'field_presence'),
            );
        }

        $availability = $this->computeEmployeeAvailability($emp, $activeAssignment, $trackingInfo, $assignmentSession);
        $hbAge = (int) ($trackingInfo['heartbeat_age_seconds'] ?? 999999);
        if (!($locationSource === 'assignment_tracking' && !empty($trackingInfo['has_gps'])) && (in_array($availability, array('offline', 'location_unavailable'), true) || $hbAge > 180)) {
            if ($availability !== 'on_field_work' && $availability !== 'at_site') {
                $trackingInfo['last_lat'] = null;
                $trackingInfo['last_lng'] = null;
                $trackingInfo['has_gps'] = false;
            }
        }

        return array(
            'id'              => $empId,
            'employee_code'   => (string) ($emp['employee_code'] ?? ''),
            'display_name'    => (string) ($emp['display_name'] ?? ''),
            'work_email'      => (string) ($emp['work_email'] ?? ''),
            'branch_id'       => \App\Services\HRMS\FactorOrganizationKey::id($emp['branch_id'] ?? ''),
            'department_id'   => (int) ($emp['department_id'] ?? 0),
            'status'          => (string) ($emp['status'] ?? ''),
            'availability'    => $availability,
            'presence_type'   => (string) ($trackingInfo['presence_type'] ?? 'field_presence'),
            'current_assignment' => !empty($activeAssignment) && in_array($assignStatus, array('assigned', 'accepted', 'tracking_active'), true) ? array(
                'id'             => (int) ($activeAssignment['id'] ?? 0),
                'title'          => (string) ($activeAssignment['title'] ?? ''),
                'status'         => (string) ($activeAssignment['status'] ?? ''),
                'site_name'      => (string) ($activeAssignment['site_name'] ?? ''),
                'assignment_date' => (string) ($activeAssignment['assignment_date'] ?? ''),
                'work_started_at' => (string) ($activeAssignment['tracking_started_at'] ?? ''),
            ) : null,
            'tracking'        => $trackingInfo,
        );
    }

    protected function computeEmployeeAvailability(array $emp, array $activeAssignment, array $trackingInfo, array $assignmentSession = array()): string
    {
        if ((string) ($emp['status'] ?? '') !== 'active') {
            return 'unavailable';
        }

        $assignStatus = (string) ($activeAssignment['status'] ?? '');
        $hbAge = (int) ($trackingInfo['heartbeat_age_seconds'] ?? 999999);
        $hasGps = !empty($trackingInfo['has_gps']);
        $offlineAfter = 180;

        if ($assignStatus === 'tracking_active') {
            if ($this->isAtSite($assignmentSession)) {
                return 'at_site';
            }
            $liveStatus = (string) ($trackingInfo['live_status'] ?? 'unknown');
            if (!$hasGps && ($liveStatus === 'unreachable' || $hbAge > $offlineAfter)) {
                return 'offline';
            }
            return 'on_field_work';
        }

        if (in_array($assignStatus, array('assigned', 'accepted'), true)) {
            return 'assigned';
        }

        if (empty($trackingInfo)) {
            return 'location_unavailable';
        }
        if ($hbAge > $offlineAfter) {
            return 'offline';
        }
        if (!$hasGps) {
            return 'location_unavailable';
        }

        return 'available';
    }

    protected function isAtSite(array $session): bool
    {
        $lat = isset($session['last_lat']) ? (float) $session['last_lat'] : null;
        $lng = isset($session['last_lng']) ? (float) $session['last_lng'] : null;
        $dlat = isset($session['destination_lat']) ? (float) $session['destination_lat'] : null;
        $dlng = isset($session['destination_lng']) ? (float) $session['destination_lng'] : null;
        $radius = isset($session['destination_radius_meters']) ? (float) $session['destination_radius_meters'] : 0;
        if ($lat === null || $lng === null || $dlat === null || $dlng === null || $radius <= 0) {
            return false;
        }
        if ($lat === 0.0 && $lng === 0.0) {
            return false;
        }
        $earth = 6371000.0;
        $dLat = deg2rad($dlat - $lat);
        $dLng = deg2rad($dlng - $lng);
        $a = sin($dLat / 2) * sin($dLat / 2) + cos(deg2rad($lat)) * cos(deg2rad($dlat)) * sin($dLng / 2) * sin($dLng / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return ($earth * $c) <= $radius;
    }

    /**
     * Get employee location for manager view (enforces authorization).
     * Only returns location if manager owns the employee's reporting line.
     */
    public function getEmployeeLocationForManager($brandId, int $employeeUserId, int $managerUserId, bool $isAdmin = false): array
    {
        if (!$this->isFieldWorkEnabled($brandId, $employeeUserId)) {
            return array('success' => false, 'message' => 'This employee is not enabled for Field Operations.', 'code' => 'not_field_enabled');
        }

        // Verify manager can see this employee.
        if (!$isAdmin) {
            $authorized = $this->isManagerOfEmployee($brandId, $managerUserId, $employeeUserId);
            if (!$authorized) {
                return array('success' => false, 'message' => 'You are not authorised to view this employee\'s location.', 'code' => 'unauthorized');
            }
        }

        $assignments = $this->fieldTable('assignments');
        $activeAssignment = $this->fetchOne(
            "SELECT id, tracking_session_id FROM {$assignments}
             WHERE brand_id = ? AND employee_user_id = ? AND status = 'tracking_active'
             ORDER BY id DESC LIMIT 1",
            array($brandId, $employeeUserId)
        );

        if (!empty($activeAssignment['tracking_session_id'])) {
            $sessionSnap = $this->getTrackingSessionSnapshot((int) $activeAssignment['tracking_session_id']);
            if (!empty($sessionSnap)) {
                return array(
                    'success'      => true,
                    'assignment_id' => (int) $activeAssignment['id'],
                    'session_id'   => (int) $activeAssignment['tracking_session_id'],
                    'live_status'  => (string) ($sessionSnap['live_status'] ?? 'unknown'),
                    'last_lat'     => $sessionSnap['last_lat'] ?? null,
                    'last_lng'     => $sessionSnap['last_lng'] ?? null,
                    'last_seen_at' => (string) ($sessionSnap['last_seen_at'] ?? ''),
                    'location_source' => 'assignment_tracking',
                );
            }
        }

        $presence = (new HRMSWorkPresenceModel())->presenceSnapshotForEmployee($brandId, $employeeUserId);
        if (empty($presence) || (string) ($presence['purpose'] ?? '') === 'remote_presence') {
            return array('success' => false, 'message' => 'No current Field Presence location for this employee.');
        }
        if ((string) ($presence['live_status'] ?? '') === 'offline' || empty($presence['has_gps'])) {
            return array(
                'success' => true,
                'session_id' => (int) ($presence['session_id'] ?? 0),
                'live_status' => (string) ($presence['live_status'] ?? 'location_unavailable'),
                'last_lat' => null,
                'last_lng' => null,
                'last_seen_at' => (string) ($presence['last_seen_at'] ?? ''),
                'location_source' => 'field_presence',
                'availability' => empty($presence['has_gps']) ? 'location_unavailable' : 'offline',
            );
        }

        return array(
            'success'      => true,
            'session_id'   => (int) ($presence['session_id'] ?? 0),
            'live_status'  => (string) ($presence['live_status'] ?? 'live'),
            'last_lat'     => $presence['last_lat'] ?? null,
            'last_lng'     => $presence['last_lng'] ?? null,
            'last_seen_at' => (string) ($presence['last_seen_at'] ?? ''),
            'freshness_label' => (string) ($presence['freshness_label'] ?? ''),
            'location_source' => 'field_presence',
        );
    }

    // =========================================================================
    // Manager team scope + assignment reassignment
    // =========================================================================

    /** @var array<string,array<int,int>> per-request cache */
    protected $fieldTeamIdsCache = array();

    /**
     * Active, Field-Operations-enabled direct reports of a manager
     * (Employee Master reporting line). The manager is never included.
     *
     * @return int[]
     */
    public function fieldTeamEmployeeIds($brandId, int $managerUserId): array
    {
        $key = \App\Services\HRMS\FactorOrganizationKey::id($brandId) . ':' . $managerUserId;
        if (isset($this->fieldTeamIdsCache[$key])) {
            return $this->fieldTeamIdsCache[$key];
        }
        $ids = array();
        $jobTable = $this->tableName('employee_job_assignments');
        $profiles = $this->fieldTable('profiles');
        $users = $this->tableName('users');
        if ($managerUserId > 0 && $this->safeTableExists($jobTable) && $this->safeTableExists($profiles)) {
            $rows = $this->fetchAll(
                "SELECT DISTINCT j.user_id
                 FROM {$jobTable} j
                 INNER JOIN {$users} u ON u.id = j.user_id AND u.brand_id = j.brand_id AND u.status = 'active'
                 INNER JOIN {$profiles} p ON p.user_id = j.user_id AND p.brand_id = j.brand_id AND p.status = 'active'
                 WHERE j.brand_id = ? AND j.reports_to_user_id = ? AND j.status = 'active' AND j.user_id <> ?",
                array($brandId, $managerUserId, $managerUserId)
            );
            foreach ($rows as $row) {
                $ids[] = (int) ($row['user_id'] ?? 0);
            }
        }
        $this->fieldTeamIdsCache[$key] = array_values(array_filter($ids));
        return $this->fieldTeamIdsCache[$key];
    }

    /** Can this user act as the manager of the given assignment row? */
    public function isAssignmentManager($brandId, array $assignment, int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }
        if ((int) ($assignment['manager_user_id'] ?? 0) === $userId) {
            return true;
        }
        $employeeId = (int) ($assignment['employee_user_id'] ?? 0);
        return $employeeId > 0 && $employeeId !== $userId && $this->isManagerOfEmployee($brandId, $userId, $employeeId);
    }

    /**
     * Why an assignment cannot be handed to somebody else ('' = it can).
     * Work that has started carries tracking, proof and claim evidence for the
     * original employee, so it must be finished or closed rather than moved.
     */
    public function assignmentReassignBlockReason($brandId, array $assignment): string
    {
        $status = (string) ($assignment['status'] ?? '');
        if (!empty($assignment['archived_at'])) {
            return 'Archived assignments cannot be reassigned.';
        }
        if (!in_array($status, array('draft', 'assigned', 'accepted'), true)) {
            return 'Only work that has not started can be reassigned. This assignment is ' . str_replace('_', ' ', $status) . '.';
        }
        if ((int) ($assignment['tracking_session_id'] ?? 0) > 0 || !empty($assignment['tracking_started_at']) || !empty($assignment['check_in_at'])) {
            return 'The employee has already started this work, so it cannot be reassigned.';
        }
        if ((int) ($assignment['proof_count'] ?? 0) > 0) {
            return 'Proof has already been uploaded for this work, so it cannot be reassigned.';
        }
        $assignmentId = (int) ($assignment['id'] ?? 0);
        $days = $this->fieldTable('assignment_days');
        if ($assignmentId > 0 && $this->safeTableExists($days)) {
            $started = $this->fetchOne(
                "SELECT id FROM {$days}
                 WHERE brand_id = ? AND assignment_id = ?
                   AND (started_at IS NOT NULL OR tracking_session_id IS NOT NULL OR day_status <> 'planned')
                 LIMIT 1",
                array($brandId, $assignmentId)
            );
            if (!empty($started)) {
                return 'This assignment already has recorded work days, so it cannot be reassigned.';
            }
        }
        $linked = array(
            'hrms_field_expense_claims' => 'assignment_id',
            'hrms_field_travel_budget_requests' => 'assignment_id',
            'hrms_field_monthly_travel_claim_lines' => 'assignment_id',
        );
        foreach ($linked as $table => $column) {
            if ($assignmentId > 0 && $this->safeTableExists($table) && $this->safeColumnExists($table, $column)) {
                $hit = $this->fetchOne("SELECT id FROM {$table} WHERE {$column} = ? LIMIT 1", array($assignmentId));
                if (!empty($hit)) {
                    return 'Expense or travel claims are linked to this assignment, so it cannot be reassigned.';
                }
            }
        }
        return '';
    }

    /**
     * Employees this actor may hand an assignment to.
     * HR/Admin: every active Field-Operations-enabled employee.
     * Manager: own field-enabled team (and themselves when field-enabled).
     */
    public function getReassignCandidates($brandId, array $assignment, int $actorUserId, bool $isAdmin): array
    {
        $users = $this->tableName('users');
        $profiles = $this->fieldTable('profiles');
        $assignments = $this->fieldTable('assignments');
        $currentEmployee = (int) ($assignment['employee_user_id'] ?? 0);

        $sql = "SELECT u.id, u.employee_code, u.display_name, u.department_id
                FROM {$users} u
                INNER JOIN {$profiles} p ON p.user_id = u.id AND p.brand_id = u.brand_id AND p.status = 'active'
                WHERE u.brand_id = ? AND u.user_type = 'employee' AND u.status = 'active'";
        $params = array($brandId);
        if (!$isAdmin) {
            $allowed = $this->fieldTeamEmployeeIds($brandId, $actorUserId);
            $allowed[] = $actorUserId;
            // Employees this manager has already been given to manage through assignments.
            $managed = $this->fetchAll(
                "SELECT DISTINCT employee_user_id FROM {$assignments}
                 WHERE brand_id = ? AND manager_user_id = ? AND employee_user_id IS NOT NULL",
                array($brandId, $actorUserId)
            );
            foreach ($managed as $managedRow) {
                $allowed[] = (int) ($managedRow['employee_user_id'] ?? 0);
            }
            $allowed = array_values(array_unique(array_filter($allowed)));
            $sql .= ' AND u.id IN (' . implode(',', array_fill(0, count($allowed), '?')) . ')';
            $params = array_merge($params, $allowed);
        }
        $sql .= ' ORDER BY u.display_name ASC LIMIT 400';
        $rows = $this->fetchAll($sql, $params);

        $candidates = array();
        $ids = array();
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0 || $id === $currentEmployee) {
                continue;
            }
            $ids[] = $id;
            $candidates[$id] = array(
                'id' => $id,
                'employee_code' => (string) ($row['employee_code'] ?? ''),
                'display_name' => (string) ($row['display_name'] ?? ''),
                'open_count' => 0,
                'on_date_count' => 0,
                'is_self' => $id === $actorUserId,
            );
        }
        if (!empty($ids)) {
            $date = (string) ($assignment['assignment_date'] ?? '');
            $in = implode(',', array_fill(0, count($ids), '?'));
            $load = $this->fetchAll(
                "SELECT employee_user_id, COUNT(*) AS open_count,
                        SUM(CASE WHEN assignment_date = ? THEN 1 ELSE 0 END) AS on_date_count
                 FROM {$assignments}
                 WHERE brand_id = ? AND employee_user_id IN ({$in})
                   AND status IN ('draft','assigned','accepted','tracking_active','reached','work_completed')
                   AND archived_at IS NULL
                 GROUP BY employee_user_id",
                array_merge(array($date, $brandId), $ids)
            );
            foreach ($load as $row) {
                $id = (int) ($row['employee_user_id'] ?? 0);
                if (isset($candidates[$id])) {
                    $candidates[$id]['open_count'] = (int) ($row['open_count'] ?? 0);
                    $candidates[$id]['on_date_count'] = (int) ($row['on_date_count'] ?? 0);
                }
            }
        }
        return array_values($candidates);
    }

    /**
     * Hand a not-yet-started assignment to another field employee.
     *
     * @return array{success:bool,message:string,code?:string,assignment_id?:int,from_employee_user_id?:int,to_employee_user_id?:int}
     */
    public function reassignAssignment($brandId, int $assignmentId, int $newEmployeeId, int $actorUserId, bool $isAdmin, string $reason = ''): array
    {
        $table = $this->fieldTable('assignments');
        $assignment = $this->fetchOne("SELECT * FROM {$table} WHERE id = ? AND brand_id = ? LIMIT 1", array($assignmentId, $brandId));
        if (empty($assignment)) {
            return array('success' => false, 'code' => 'not_found', 'message' => 'Field assignment not found.');
        }
        if (!$isAdmin && !$this->isAssignmentManager($brandId, $assignment, $actorUserId)) {
            return array('success' => false, 'code' => 'forbidden', 'message' => 'Only the assignment manager or HR can reassign this work.');
        }
        $oldEmployeeId = (int) ($assignment['employee_user_id'] ?? 0);
        if ($newEmployeeId <= 0) {
            return array('success' => false, 'code' => 'invalid', 'message' => 'Choose the employee who should take this work.');
        }
        if ($newEmployeeId === $oldEmployeeId) {
            return array('success' => false, 'code' => 'same', 'message' => 'This work is already assigned to that employee.');
        }
        $blocked = $this->assignmentReassignBlockReason($brandId, $assignment);
        if ($blocked !== '') {
            return array('success' => false, 'code' => 'not_reassignable', 'message' => $blocked);
        }
        $allowed = false;
        foreach ($this->getReassignCandidates($brandId, $assignment, $actorUserId, $isAdmin) as $candidate) {
            if ((int) $candidate['id'] === $newEmployeeId) {
                $allowed = true;
                break;
            }
        }
        if (!$allowed) {
            return array('success' => false, 'code' => 'invalid_target', 'message' => $isAdmin
                ? 'That employee is not active or not enabled for Field Operations.'
                : 'You can reassign work only to active field employees in your team.');
        }

        $reason = trim(preg_replace('/\s+/', ' ', $reason));
        if (function_exists('mb_substr')) {
            $reason = mb_substr($reason, 0, 300);
        } else {
            $reason = substr($reason, 0, 300);
        }

        $changes = array(
            'employee_user_id' => $newEmployeeId,
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $this->now(),
        );
        // The new employee must accept afresh.
        if ((string) ($assignment['status'] ?? '') === 'accepted') {
            $changes['status'] = 'assigned';
        }
        // Keep the reviewing manager; fill it in only when the assignment had none.
        if ((int) ($assignment['manager_user_id'] ?? 0) <= 0) {
            $managerId = $this->getReportingManagerId($brandId, $newEmployeeId);
            if ($managerId <= 0 && !$isAdmin) {
                $managerId = $actorUserId;
            }
            if ($managerId > 0 && $managerId !== $newEmployeeId) {
                $changes['manager_user_id'] = $managerId;
            }
        }

        $affected = $this->updateRowsAffected($table, $changes, array(
            'id' => $assignmentId,
            'brand_id' => $brandId,
            'employee_user_id' => $oldEmployeeId,
            'status' => (string) $assignment['status'],
        ));
        if ($affected !== 1) {
            return array('success' => false, 'code' => 'conflict', 'message' => 'This assignment changed while you were reassigning it. Refresh and try again.');
        }

        $days = $this->fieldTable('assignment_days');
        if ($this->safeTableExists($days)) {
            $dayChanges = array('employee_user_id' => $newEmployeeId, 'updated_at' => $this->now());
            if (isset($changes['manager_user_id'])) {
                $dayChanges['manager_user_id'] = $changes['manager_user_id'];
            }
            $this->updateRows($days, $dayChanges, array('assignment_id' => $assignmentId, 'brand_id' => $brandId));
        }

        $names = array();
        $users = $this->tableName('users');
        foreach ($this->fetchAll("SELECT id, display_name FROM {$users} WHERE brand_id = ? AND id IN (?,?,?)", array($brandId, $oldEmployeeId, $newEmployeeId, $actorUserId)) as $row) {
            $names[(int) $row['id']] = (string) ($row['display_name'] ?? '');
        }
        $fromName = $names[$oldEmployeeId] ?? ('Employee #' . $oldEmployeeId);
        $toName = $names[$newEmployeeId] ?? ('Employee #' . $newEmployeeId);
        $message = 'Reassigned from ' . $fromName . ' to ' . $toName . ($reason !== '' ? '. Reason: ' . $reason : '.');
        $this->addAssignmentEvent($brandId, $assignmentId, $actorUserId, 'reassigned', $message, array(
            'from_employee_user_id' => $oldEmployeeId,
            'to_employee_user_id' => $newEmployeeId,
            'previous_status' => (string) $assignment['status'],
            'reason' => $reason,
        ));

        return array(
            'success' => true,
            'message' => 'Work reassigned to ' . $toName . '.',
            'assignment_id' => $assignmentId,
            'from_employee_user_id' => $oldEmployeeId,
            'to_employee_user_id' => $newEmployeeId,
        );
    }
    /**
     * Check if $managerUserId is authorised to manage $employeeUserId.
     */
    protected function isManagerOfEmployee($brandId, int $managerUserId, int $employeeUserId): bool
    {
        $jobTable = $this->tableName('employee_job_assignments');
        if ($this->safeTableExists($jobTable)) {
            $row = $this->fetchOne(
                "SELECT id FROM {$jobTable}
                 WHERE brand_id = ? AND user_id = ? AND reports_to_user_id = ? AND status = 'active'
                 LIMIT 1",
                array($brandId, $employeeUserId, $managerUserId)
            );
            if (!empty($row)) {
                return true;
            }
        }

        // Fallback: assignment manager.
        $assignTable = $this->fieldTable('assignments');
        $row2 = $this->fetchOne(
            "SELECT id FROM {$assignTable}
             WHERE brand_id = ? AND employee_user_id = ? AND manager_user_id = ?
             LIMIT 1",
            array($brandId, $employeeUserId, $managerUserId)
        );
        return !empty($row2);
    }

    /**
     * tableName override: extends base hrmsTables with tables used in Phase 1
     * that are not in the base map (e.g. employee_job_assignments).
     */
    protected function tableName(string $key): string
    {
        $extra = array(
            'employee_job_assignments' => 'hrms_employee_job_assignments',
        );
        if (isset($extra[$key])) {
            return $extra[$key];
        }
        return parent::tableName($key);
    }
}
