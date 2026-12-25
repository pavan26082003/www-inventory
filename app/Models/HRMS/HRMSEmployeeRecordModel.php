<?php

namespace App\Models\HRMS;

/**
 * Simple Employee Record read model.
 *
 * Scope:
 * - Core employee record only.
 * - No attendance/payroll/appraisal/workforce/org-chart dependencies.
 * - Branch/department/designation + role labels only.
 *
 * PHP target: 7.4.33
 * CodeIgniter target: 4.1.1
 */
class HRMSEmployeeRecordModel extends HRMSBaseModel
{
    /** @var array */
    private $columnCache = array();

    public function getEmployeeRecord($brandId, int $employeeId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0) {
            return array();
        }

        $users = $this->tableName('users');
        $branches = $this->tableName('branches');
        $departments = $this->tableName('departments');
        $designations = $this->tableName('designations');

        $select = array(
            'u.id',
            'u.brand_id',
            'u.branch_id',
            'u.department_id',
            'u.designation_id',
            'u.employee_code',
            'u.first_name',
            'u.last_name',
            'u.display_name',
            'u.work_email',
            'u.mobile',
            'u.user_type',
            'u.can_login',
            'u.joining_date',
            'u.employment_type',
            'u.status',
            'br.branch_name',
            'br.branch_code',
            'd.department_name',
            'd.department_code',
            'des.designation_name',
            'des.designation_code',
        );

        $optional = array(
            'external_user_id' => 'NULL',
            'factor_user_id' => 'NULL',
            'factor_verified_at' => 'NULL',
            'external_email' => "''",
            'personal_email' => "''",
            'employment_stage' => "''",
            'probation_start_date' => 'NULL',
            'probation_end_date' => 'NULL',
            'confirmation_date' => 'NULL',
            'contract_start_date' => 'NULL',
            'contract_end_date' => 'NULL',
            'exit_date' => 'NULL',
            'last_login_at' => 'NULL',
            'created_at' => 'NULL',
            'updated_at' => 'NULL',
        );

        foreach ($optional as $column => $fallback) {
            if ($this->hasColumn($users, $column)) {
                $select[] = 'u.' . $column;
            } else {
                $select[] = $fallback . ' AS ' . $column;
            }
        }

        $row = $this->fetchOne(
            "SELECT " . implode(",\n                ", $select) . "
             FROM {$users} u
             LEFT JOIN {$branches} br
                ON br.id = u.branch_id AND br.brand_id = u.brand_id
             LEFT JOIN {$departments} d
                ON d.id = u.department_id AND d.brand_id = u.brand_id
             LEFT JOIN {$designations} des
                ON des.id = u.designation_id AND des.brand_id = u.brand_id
             WHERE u.brand_id = ?
               AND u.id = ?
               AND u.user_type = 'employee'
             LIMIT 1",
            array($brandId, $employeeId)
        );

        if (empty($row)) {
            return array();
        }

        $row['role_names'] = $this->getEmployeeRoleNames($brandId, $employeeId);
        $row['identity_status'] = $this->identityStatus($row);

        return $row;
    }

    public function searchEmployees($brandId, string $search = '', int $departmentId = 0, int $limit = 60): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return array();
        }

        $users = $this->tableName('users');
        $departments = $this->tableName('departments');
        $designations = $this->tableName('designations');

        $where = array(
            'u.brand_id = ?',
            "u.user_type = 'employee'",
        );
        $binds = array($brandId);

        if ($departmentId > 0) {
            $where[] = 'u.department_id = ?';
            $binds[] = $departmentId;
        }

        $search = trim($search);
        if ($search !== '') {
            $where[] = '(u.display_name LIKE ? OR u.employee_code LIKE ? OR u.work_email LIKE ? OR u.mobile LIKE ?)';
            $like = '%' . $search . '%';
            $binds[] = $like;
            $binds[] = $like;
            $binds[] = $like;
            $binds[] = $like;
        }

        $limit = max(1, min(80, $limit));

        return $this->fetchAll(
            "SELECT
                u.id,
                u.employee_code,
                u.display_name,
                u.work_email,
                u.department_id,
                u.designation_id,
                u.status,
                d.department_name,
                des.designation_name
             FROM {$users} u
             LEFT JOIN {$departments} d
                ON d.id = u.department_id AND d.brand_id = u.brand_id
             LEFT JOIN {$designations} des
                ON des.id = u.designation_id AND des.brand_id = u.brand_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY
                CASE WHEN u.status = 'active' THEN 0 ELSE 1 END,
                u.display_name ASC,
                u.id ASC
             LIMIT {$limit}",
            $binds
        );
    }

    private function getEmployeeRoleNames($brandId, int $employeeId): array
    {
        $userRoles = $this->tableName('user_roles');
        $roles = $this->tableName('roles');

        try {
            $rows = $this->fetchAll(
                "SELECT r.role_name
                 FROM {$userRoles} ur
                 INNER JOIN {$roles} r ON r.id = ur.role_id
                 WHERE ur.brand_id = ?
                   AND ur.user_id = ?
                   AND ur.status = 'active'
                   AND r.status = 'active'
                 ORDER BY ur.is_primary DESC, ur.id ASC",
                array($brandId, $employeeId)
            );
        } catch (\Throwable $e) {
            log_message('error', 'Simple Employee Record role lookup failed: ' . $e->getMessage());
            return array('Employee');
        }

        $names = array();

        foreach ($rows as $row) {
            $name = trim((string) ($row['role_name'] ?? ''));
            if ($name !== '' && !in_array($name, $names, true)) {
                $names[] = $name;
            }
        }

        return !empty($names) ? $names : array('Employee');
    }

    private function identityStatus(array $row): string
    {
        $factorUserId = (int) ($row['factor_user_id'] ?? 0);
        return $factorUserId > 0 ? 'verified' : 'unverified';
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
}
