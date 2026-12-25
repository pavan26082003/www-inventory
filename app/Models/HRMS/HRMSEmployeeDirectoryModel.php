<?php

namespace App\Models\HRMS;

/**
 * Simple Employee Directory read model.
 *
 * Purpose:
 * - Keep Employee Directory independent from Positions, seats, org units,
 *   attendance, payroll, documents and ERP enrichment.
 * - Read only HRMS-owned core employee/master tables.
 * - Fail soft for optional identity columns so older production schemas can
 *   still render the directory.
 *
 * PHP target: 7.4.33
 * CodeIgniter target: 4.1.1
 */
class HRMSEmployeeDirectoryModel extends HRMSBaseModel
{
    /** @var array<string, bool> */
    private $columnCache = array();

    public function getDirectoryPageData($brandId, array $scope = array()): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return $this->emptyPayload();
        }

        $authorizedBranchIds = array();
        foreach ((array) ($scope['authorized_branch_ids'] ?? array()) as $id) {
            $normalized = \App\Services\HRMS\Authorization\FactorBranchId::normalize($id);
            if ($normalized !== '') {
                $authorizedBranchIds[$normalized] = true;
            }
        }

        // Fail closed: no verified branch scope must never mean full company data.
        if (!$authorizedBranchIds) {
            return $this->emptyPayload();
        }

        $branches = $this->getBranches($brandId);
        if ($authorizedBranchIds) {
            $branches = array_filter($branches, static function ($row) use ($authorizedBranchIds) {
                $id = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['id'] ?? '');
                return $id !== '' && isset($authorizedBranchIds[$id]);
            });
        }
        $departments = $this->getDepartments($brandId);
        if ($authorizedBranchIds) {
            $departments = array_filter($departments, static function ($row) use ($authorizedBranchIds) {
                $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['branch_id'] ?? '');
                return $branchId === '' || isset($authorizedBranchIds[$branchId]);
            });
        }
        $designations = $this->getDesignations($brandId);
        $allowedDepartmentIds = array();
        foreach ($departments as $departmentId => $department) {
            $allowedDepartmentIds[(int) $departmentId] = true;
        }
        if ($authorizedBranchIds) {
            $designations = array_filter($designations, static function ($row) use ($allowedDepartmentIds) {
                $departmentId = (int) ($row['department_id'] ?? 0);
                return $departmentId <= 0 || isset($allowedDepartmentIds[$departmentId]);
            });
        }
        $rolesByUser = $this->getRolesByUser($brandId);
        $invitationsByUser = $this->getInvitationsByUser($brandId);
        $managersByEmployee = $this->getManagersByEmployee($brandId);
        $assignmentBranchesByEmployee = $this->getAssignmentBranchesByEmployee($brandId);
        $attendanceModesByEmployee = $this->getAttendanceWorkModesByEmployee($brandId);
        $employees = $this->getEmployees(
            $brandId,
            $branches,
            $departments,
            $designations,
            $rolesByUser,
            $invitationsByUser,
            $managersByEmployee,
            $assignmentBranchesByEmployee,
            $attendanceModesByEmployee
        );

        if ($authorizedBranchIds) {
            $employees = array_values(array_filter($employees, static function ($employee) use ($authorizedBranchIds) {
                $primary = \App\Services\HRMS\Authorization\FactorBranchId::normalize($employee['branch_id'] ?? '');
                return $primary !== '' && isset($authorizedBranchIds[$primary]);
            }));
        }

        $summary = array(
            'total' => count($employees),
            'active' => 0,
            'inactive' => 0,
            'verified' => 0,
            'login_enabled' => 0,
            'field_wfh' => 0,
        );

        foreach ($employees as $employee) {
            $status = strtolower(trim((string) ($employee['status'] ?? '')));
            if ($status === 'active') {
                $summary['active']++;
            } else {
                $summary['inactive']++;
            }

            if ((string) ($employee['identity_status'] ?? '') === 'linked') {
                $summary['verified']++;
            }

            if ((int) ($employee['can_login'] ?? 0) === 1) {
                $summary['login_enabled']++;
            }

            $workMode = strtolower(trim((string) ($employee['attendance_work_mode'] ?? 'office')));
            if (in_array($workMode, array('field', 'wfh', 'hybrid'), true)) {
                $summary['field_wfh']++;
            }
        }

        return array(
            'todayLabel' => date('M d, Y'),
            'employees' => $employees,
            'totalEmployees' => count($employees),
            'summary' => $summary,
            'branchesRaw' => array_values($branches),
            'departmentsRaw' => array_values($departments),
            'designationsRaw' => array_values($designations),
            'rolesRaw' => $this->getRolesRawForOptions($brandId),
        );
    }

    /**
     * Header quick search over the employee directory. Same branch scope as the directory,
     * returns HRMS employee ids (what the employee record opens by), any employment status.
     *
     * @param array<int,string> $authorizedBranchIds
     * @return array<int,array<string,mixed>>
     */
    public function quickSearch($brandId, string $query, array $authorizedBranchIds, int $limit = 8): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $branchIds = array();
        foreach ($authorizedBranchIds as $id) {
            $normalized = \App\Services\HRMS\Authorization\FactorBranchId::normalize($id);
            if ($normalized !== '') {
                $branchIds[$normalized] = $normalized;
            }
        }
        $query = trim(preg_replace('/\s+/', ' ', $query));
        // Fail closed: no verified branch scope means no results.
        if ($brandId === '' || !$branchIds || strlen($query) < 2) {
            return array();
        }
        $limit = max(1, min(20, $limit));

        $users = $this->tableName('users');
        $departments = $this->tableName('departments');
        $designations = $this->tableName('designations');
        $hasGrid = $this->hasColumn($users, 'grid_id');

        $tokens = array_slice(array_values(array_filter(explode(' ', $query), static function ($t) { return $t !== ''; })), 0, 4);
        $escape = static function ($value) {
            return str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $value);
        };

        $params = array($brandId);
        $branchHolders = implode(',', array_fill(0, count($branchIds), '?'));
        foreach ($branchIds as $id) {
            $params[] = $id;
        }
        $where = "u.brand_id = ? AND u.branch_id IN ({$branchHolders})";
        foreach ($tokens as $token) {
            $like = '%' . $escape($token) . '%';
            $fields = array('u.display_name LIKE ?', 'u.employee_code LIKE ?', 'u.work_email LIKE ?', 'u.mobile LIKE ?');
            $tokenParams = array($like, $like, $like, $like);
            if ($hasGrid) {
                $fields[] = 'u.grid_id LIKE ?';
                $tokenParams[] = $like;
            }
            if (ctype_digit($token)) {
                $fields[] = 'u.id = ?';
                $tokenParams[] = (int) $token;
            }
            $where .= ' AND (' . implode(' OR ', $fields) . ')';
            $params = array_merge($params, $tokenParams);
        }
        $prefix = $escape($query) . '%';
        $params[] = $query;
        $params[] = $prefix;
        $params[] = $prefix;

        return $this->fetchAll(
            "SELECT u.id, u.employee_code, u.display_name, u.work_email, u.mobile, u.status,
                    d.department_name, des.designation_name
             FROM {$users} u
             LEFT JOIN {$departments} d ON d.id = u.department_id AND d.brand_id = u.brand_id
             LEFT JOIN {$designations} des ON des.id = u.designation_id AND des.brand_id = u.brand_id
             WHERE {$where}
             ORDER BY (u.status = 'active') DESC,
                      (u.employee_code = ?) DESC,
                      (u.display_name LIKE ? OR u.employee_code LIKE ?) DESC,
                      u.display_name ASC, u.id ASC
             LIMIT {$limit}",
            $params
        );
    }

    /**
     * Effective attendance work modes from active special profiles.
     * Mapped to directory-facing values: office | wfh | field | hybrid.
     *
     * @return array<int, array{mode:string,label:string,profile_type:string}>
     */
    private function getAttendanceWorkModesByEmployee($brandId): array
    {
        $exists = $this->fetchOne(
            "SELECT COUNT(*) AS c
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'hrms_employee_attendance_profiles'
             LIMIT 1"
        );
        if ((int) ($exists['c'] ?? 0) <= 0) {
            return array();
        }

        $today = date('Y-m-d');
        $rows = $this->fetchAll(
            "SELECT user_id, profile_type, profile_name, effective_from, effective_to, status, id
             FROM hrms_employee_attendance_profiles
             WHERE brand_id = ?
               AND status = 'active'
             ORDER BY user_id ASC, id DESC",
            array($brandId)
        );

        $map = array();
        foreach ($rows as $row) {
            $employeeId = (int) ($row['user_id'] ?? 0);
            if ($employeeId <= 0 || isset($map[$employeeId])) {
                continue;
            }

            $from = trim((string) ($row['effective_from'] ?? ''));
            $to = trim((string) ($row['effective_to'] ?? ''));
            if ($from !== '' && $from !== '0000-00-00' && $from > $today) {
                continue;
            }
            if ($to !== '' && $to !== '0000-00-00' && $to < $today) {
                continue;
            }

            $profileType = strtolower(trim((string) ($row['profile_type'] ?? '')));
            $mode = $this->mapAttendanceProfileTypeToWorkMode($profileType);
            if ($mode === 'office') {
                continue;
            }

            $map[$employeeId] = array(
                'mode' => $mode,
                'label' => $this->attendanceWorkModeLabel($mode),
                'profile_type' => $profileType,
            );
        }

        return $map;
    }

    private function mapAttendanceProfileTypeToWorkMode(string $profileType): string
    {
        if (in_array($profileType, array('field_work', 'field', 'mobile', 'out_of_office'), true)) {
            return 'field';
        }
        if (in_array($profileType, array('remote', 'work_from_home', 'wfh'), true)) {
            return 'wfh';
        }
        if (in_array($profileType, array('hybrid', 'flexible'), true)) {
            return 'hybrid';
        }

        return 'office';
    }

    private function attendanceWorkModeLabel(string $mode): string
    {
        if ($mode === 'field') {
            return 'Field';
        }
        if ($mode === 'wfh') {
            return 'Work From Home';
        }
        if ($mode === 'hybrid') {
            return 'Hybrid';
        }

        return 'Office';
    }

    /**
     * @return array<int, list<string>>
     */
    private function getAssignmentBranchesByEmployee($brandId): array
    {
        $exists = $this->fetchOne(
            "SELECT COUNT(*) AS c
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'hrms_employee_branch_assignments'
             LIMIT 1"
        );
        if ((int) ($exists['c'] ?? 0) <= 0) {
            return array();
        }

        $rows = $this->fetchAll(
            "SELECT employee_user_id, branch_id
             FROM hrms_employee_branch_assignments
             WHERE brand_id = ?
               AND status = 'active'",
            array($brandId)
        );

        $map = array();
        foreach ($rows as $row) {
            $employeeId = (int) ($row['employee_user_id'] ?? 0);
            $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['branch_id'] ?? '');
            if ($employeeId <= 0 || $branchId === '') {
                continue;
            }
            if (!isset($map[$employeeId])) {
                $map[$employeeId] = array();
            }
            $map[$employeeId][$branchId] = $branchId;
        }

        foreach ($map as $employeeId => $ids) {
            $map[$employeeId] = array_values($ids);
        }

        return $map;
    }

    private function getEmployees(
        $brandId,
        array $branches,
        array $departments,
        array $designations,
        array $rolesByUser,
        array $invitationsByUser,
        array $managersByEmployee,
        array $assignmentBranchesByEmployee = array(),
        array $attendanceModesByEmployee = array()
    ): array {
        $usersTable = $this->tableName('users');

        $factorUserSelect = $this->hasColumn($usersTable, 'factor_user_id')
            ? 'factor_user_id'
            : 'NULL AS factor_user_id';

        $factorVerifiedSelect = $this->hasColumn($usersTable, 'factor_verified_at')
            ? 'factor_verified_at'
            : 'NULL AS factor_verified_at';

        $externalUserSelect = 'NULL AS external_user_id';

        $externalEmailSelect = $this->hasColumn($usersTable, 'external_email')
            ? 'external_email'
            : "'' AS external_email";

        $factorBranchSelect = $this->hasColumn($usersTable, 'factor_branch_id')
            ? 'factor_branch_id'
            : 'NULL AS factor_branch_id';

        $gridIdSelect = $this->hasColumn($usersTable, 'grid_id')
            ? 'grid_id'
            : 'NULL AS grid_id';

        $sql = "
            SELECT
                id,
                brand_id,
                {$factorBranchSelect},
                branch_id,
                department_id,
                designation_id,
                {$externalUserSelect},
                {$factorUserSelect},
                {$factorVerifiedSelect},
                {$externalEmailSelect},
                {$gridIdSelect},
                employee_code,
                first_name,
                last_name,
                display_name,
                work_email,
                mobile,
                can_login,
                joining_date,
                employment_type,
                status
            FROM {$usersTable}
            WHERE brand_id = ?
              AND user_type = 'employee'
            ORDER BY
                CASE WHEN status = 'active' THEN 0 ELSE 1 END,
                display_name ASC,
                id ASC
        ";

        $rows = $this->fetchAll($sql, array($brandId));
        $employees = array();

        foreach ($rows as $row) {
            $employeeId = (int) ($row['id'] ?? 0);
            $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['factor_branch_id'] ?? '');
            if ($branchId === '') {
                $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['branch_id'] ?? '');
            }
            $departmentId = (int) ($row['department_id'] ?? 0);
            $designationId = (int) ($row['designation_id'] ?? 0);
            $factorUserId = (int) ($row['factor_user_id'] ?? 0);
            $factorVerifiedAt = trim((string) ($row['factor_verified_at'] ?? ''));

            // A legacy ERP/external identifier is not proof of a canonical
            // eFactor link. Only factor_user_id represents verified identity.
            $identityStatus = $factorUserId > 0 && $factorVerifiedAt !== ''
                ? 'linked'
                : (string) ($invitationsByUser[$employeeId] ?? 'not_linked');

            $displayName = trim((string) ($row['display_name'] ?? ''));
            if ($displayName === '') {
                $displayName = trim(
                    (string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? '')
                );
            }

            $assignedBranchIds = isset($assignmentBranchesByEmployee[$employeeId])
                ? $assignmentBranchesByEmployee[$employeeId]
                : array();
            if ($branchId !== '' && !in_array($branchId, $assignedBranchIds, true)) {
                $assignedBranchIds[] = $branchId;
            }
            $additionalBranchIds = array();
            foreach ($assignedBranchIds as $assignedBranchId) {
                if ($assignedBranchId !== $branchId) {
                    $additionalBranchIds[] = $assignedBranchId;
                }
            }

            $attendanceMode = isset($attendanceModesByEmployee[$employeeId])
                ? $attendanceModesByEmployee[$employeeId]
                : array('mode' => 'office', 'label' => 'Office', 'profile_type' => '');
            $gridId = trim((string) ($row['grid_id'] ?? ''));

            $employees[] = array(
                'employee_id' => $employeeId,
                'db_id' => $employeeId,
                'employee_code' => (string) ($row['employee_code'] ?? ''),
                'name' => $displayName,
                'display_name' => $displayName,
                'first_name' => (string) ($row['first_name'] ?? ''),
                'last_name' => (string) ($row['last_name'] ?? ''),
                'work_email' => (string) ($row['work_email'] ?? ''),
                'mobile' => (string) ($row['mobile'] ?? ''),
                'branch_id' => $branchId,
                'factor_branch_id' => $branchId,
                'assigned_branch_ids' => $assignedBranchIds,
                'additional_branch_ids' => $additionalBranchIds,
                'branch_name' => isset($branches[$branchId])
                    ? (string) ($branches[$branchId]['branch_name'] ?? '')
                    : '',
                'department_id' => $departmentId,
                'department_name' => isset($departments[$departmentId])
                    ? (string) ($departments[$departmentId]['department_name'] ?? '')
                    : '',
                'designation_id' => $designationId,
                'designation_name' => isset($designations[$designationId])
                    ? (string) ($designations[$designationId]['designation_name'] ?? '')
                    : '',
                'reporting_manager_id' => (int) ($managersByEmployee[$employeeId]['manager_user_id'] ?? 0),
                'reporting_manager_name' => (string) ($managersByEmployee[$employeeId]['manager_name'] ?? ''),
                'role_name' => isset($rolesByUser[$employeeId])
                    ? (string) $rolesByUser[$employeeId]
                    : 'Employee',
                'employment_type' => (string) ($row['employment_type'] ?? ''),
                'joining_date' => (string) ($row['joining_date'] ?? ''),
                'status' => (string) ($row['status'] ?? ''),
                'raw_status' => (string) ($row['status'] ?? ''),
                'can_login' => (int) ($row['can_login'] ?? 0),
                'factor_user_id' => $factorUserId,
                'factor_verified_at' => $factorVerifiedAt,
                'grid_id' => $gridId,
                'external_user_id' => (int) ($row['external_user_id'] ?? 0),
                'external_email' => (string) ($row['external_email'] ?? ''),
                'identity_status' => $identityStatus,
                'attendance_work_mode' => (string) ($attendanceMode['mode'] ?? 'office'),
                'attendance_work_mode_label' => (string) ($attendanceMode['label'] ?? 'Office'),
                'attendance_profile_type' => (string) ($attendanceMode['profile_type'] ?? ''),
                'hrms_access_status' => empty($row['can_login']) ? 'no_access'
                    : (strtolower((string) ($rolesByUser[$employeeId] ?? '')) === 'manager'
                        ? 'manager' : 'employee_self_service'),
            );
        }

        return $employees;
    }

    private function getManagersByEmployee($brandId): array
    {
        $rows = $this->fetchAll(
            "SELECT ja.user_id, ja.reports_to_user_id AS manager_user_id, manager.display_name AS manager_name
             FROM hrms_employee_job_assignments ja
             LEFT JOIN hrms_users manager ON manager.id = ja.reports_to_user_id AND manager.brand_id = ja.brand_id
             WHERE ja.brand_id = ? AND ja.status = 'active'
             ORDER BY ja.user_id ASC, ja.effective_from DESC, ja.id DESC",
            array($brandId)
        );
        $map = array();
        foreach ($rows as $row) {
            $employeeId = (int) ($row['user_id'] ?? 0);
            if ($employeeId > 0 && !isset($map[$employeeId])) {
                $map[$employeeId] = $row;
            }
        }
        return $map;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getBranches($brandId): array
    {
        $table = $this->tableName('branches');
        $rows = $this->fetchAll(
            "SELECT id, branch_name, branch_code, status
             FROM {$table}
             WHERE brand_id = ?
             ORDER BY branch_name ASC",
            array($brandId)
        );

        $map = array();
        foreach ($rows as $row) {
            $id = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['id'] ?? '');
            if ($id === '') {
                continue;
            }
            $row['id'] = $id;
            $map[$id] = $row;
        }

        return $map;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getDepartments($brandId): array
    {
        $table = $this->tableName('departments');
        $rows = $this->fetchAll(
            "SELECT id, branch_id, department_name, department_code, status
             FROM {$table}
             WHERE brand_id = ?
             ORDER BY department_name ASC",
            array($brandId)
        );

        return $this->indexById($rows);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getDesignations($brandId): array
    {
        $table = $this->tableName('designations');
        $rows = $this->fetchAll(
            "SELECT id, department_id, designation_name, designation_code, status
             FROM {$table}
             WHERE brand_id = ?
             ORDER BY designation_name ASC",
            array($brandId)
        );

        return $this->indexById($rows);
    }

    /**
     * Role lookup is isolated. If role data is unavailable, Directory still loads.
     *
     * @return array<int, string>
     */
    private function getRolesByUser($brandId): array
    {
        $userRoles = $this->tableName('user_roles');
        $roles = $this->tableName('roles');

        $rows = $this->fetchAll(
            "SELECT ur.user_id, r.role_name, ur.is_primary
             FROM {$userRoles} ur
             INNER JOIN {$roles} r ON r.id = ur.role_id
             WHERE ur.brand_id = ?
               AND ur.status = 'active'
               AND r.status = 'active'
             ORDER BY ur.user_id ASC, ur.is_primary DESC, ur.id ASC",
            array($brandId)
        );

        $map = array();

        foreach ($rows as $row) {
            $userId = (int) ($row['user_id'] ?? 0);
            if ($userId > 0 && !isset($map[$userId])) {
                $map[$userId] = trim((string) ($row['role_name'] ?? 'Employee')) ?: 'Employee';
            }
        }

        return $map;
    }

    private function getInvitationsByUser($brandId): array
    {
        $exists = $this->fetchOne("SELECT COUNT(*) total FROM INFORMATION_SCHEMA.TABLES
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_employee_invitations'");
        if (empty($exists['total'])) { return array(); }
        $rows = $this->fetchAll('SELECT employee_id,status FROM hrms_employee_invitations WHERE brand_id=?', array($brandId));
        $map = array();
        foreach ($rows as $row) { $map[(int) $row['employee_id']] = (string) $row['status']; }
        return $map;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getRolesRawForOptions($brandId): array
    {
        $roles = $this->tableName('roles');

        return $this->fetchAll(
            "SELECT id, role_key, role_name, status
             FROM {$roles}
             WHERE status = 'active'
             ORDER BY role_name ASC"
        );
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function indexById(array $rows): array
    {
        $map = array();

        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0) {
                $map[$id] = $row;
            }
        }

        return $map;
    }

    private function hasColumn(string $table, string $column): bool
    {
        $cacheKey = $table . '.' . $column;

        if (array_key_exists($cacheKey, $this->columnCache)) {
            return $this->columnCache[$cacheKey];
        }

        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?",
            array($table, $column)
        );

        $this->columnCache[$cacheKey] = (int) ($row['total'] ?? 0) > 0;

        return $this->columnCache[$cacheKey];
    }

    private function emptyPayload(): array
    {
        return array(
            'todayLabel' => date('M d, Y'),
            'employees' => array(),
            'totalEmployees' => 0,
            'summary' => array(
                'total' => 0,
                'active' => 0,
                'inactive' => 0,
                'verified' => 0,
                'login_enabled' => 0,
                'field_wfh' => 0,
            ),
            'branchesRaw' => array(),
            'departmentsRaw' => array(),
            'designationsRaw' => array(),
            'rolesRaw' => array(),
        );
    }
}
