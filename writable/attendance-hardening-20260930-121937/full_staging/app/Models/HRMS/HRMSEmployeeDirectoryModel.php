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

    public function getDirectoryPageData(int $brandId): array
    {
        $brandId = (int) $brandId;

        if ($brandId <= 0) {
            return $this->emptyPayload();
        }

        $branches = $this->getBranches($brandId);
        $departments = $this->getDepartments($brandId);
        $designations = $this->getDesignations($brandId);
        $rolesByUser = $this->getRolesByUser($brandId);
        $invitationsByUser = $this->getInvitationsByUser($brandId);
        $employees = $this->getEmployees($brandId, $branches, $departments, $designations, $rolesByUser, $invitationsByUser);

        $summary = array(
            'total' => count($employees),
            'active' => 0,
            'inactive' => 0,
            'verified' => 0,
            'login_enabled' => 0,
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

    private function getEmployees(
        int $brandId,
        array $branches,
        array $departments,
        array $designations,
        array $rolesByUser,
        array $invitationsByUser
    ): array {
        $usersTable = $this->tableName('users');

        $factorUserSelect = $this->hasColumn($usersTable, 'factor_user_id')
            ? 'factor_user_id'
            : 'NULL AS factor_user_id';

        $factorVerifiedSelect = $this->hasColumn($usersTable, 'factor_verified_at')
            ? 'factor_verified_at'
            : 'NULL AS factor_verified_at';

        $externalUserSelect = $this->hasColumn($usersTable, 'external_user_id')
            ? 'external_user_id'
            : 'NULL AS external_user_id';

        $externalEmailSelect = $this->hasColumn($usersTable, 'external_email')
            ? 'external_email'
            : "'' AS external_email";

        $sql = "
            SELECT
                id,
                brand_id,
                branch_id,
                department_id,
                designation_id,
                {$externalUserSelect},
                {$factorUserSelect},
                {$factorVerifiedSelect},
                {$externalEmailSelect},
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
            $branchId = (int) ($row['branch_id'] ?? 0);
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
                'external_user_id' => (int) ($row['external_user_id'] ?? 0),
                'external_email' => (string) ($row['external_email'] ?? ''),
                'identity_status' => $identityStatus,
                'hrms_access_status' => empty($row['can_login']) ? 'no_access'
                    : (strtolower((string) ($rolesByUser[$employeeId] ?? '')) === 'manager'
                        ? 'manager' : 'employee_self_service'),
            );
        }

        return $employees;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getBranches(int $brandId): array
    {
        $table = $this->tableName('branches');
        $rows = $this->fetchAll(
            "SELECT id, branch_name, branch_code, status
             FROM {$table}
             WHERE brand_id = ?
             ORDER BY branch_name ASC",
            array($brandId)
        );

        return $this->indexById($rows);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getDepartments(int $brandId): array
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
    private function getDesignations(int $brandId): array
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
    private function getRolesByUser(int $brandId): array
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

    private function getInvitationsByUser(int $brandId): array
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
    private function getRolesRawForOptions(int $brandId): array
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
            ),
            'branchesRaw' => array(),
            'departmentsRaw' => array(),
            'designationsRaw' => array(),
            'rolesRaw' => array(),
        );
    }
}
