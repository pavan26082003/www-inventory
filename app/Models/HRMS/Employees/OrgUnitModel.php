<?php

namespace App\Models\HRMS\Employees;

/**
 * Persistence for hrms_org_units (Organization Management V1).
 * Brand-scoped. Does not alter hrms_departments.
 * PHP 7.4 compatible.
 */
class OrgUnitModel extends EmployeeBaseModel
{
    public const TABLE = 'hrms_org_units';

    /** @return array */
    public static function allowedUnitTypes(): array
    {
        return array('company', 'business_unit', 'division', 'department', 'team', 'custom');
    }

    public function tableReady(): bool
    {
        return $this->hasTable(self::TABLE);
    }

    /**
     * @param array $filters
     * @return array
     */
    public function listUnits($brandId, array $filters = array()): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableReady()) {
            return array();
        }

        $where = array('u.brand_id = ?');
        $binds = array($brandId);

        if (!empty($filters['status'])) {
            $where[] = 'u.status = ?';
            $binds[] = (string) $filters['status'];
        }
        if (!empty($filters['unit_type'])) {
            $where[] = 'u.unit_type = ?';
            $binds[] = (string) $filters['unit_type'];
        }
        if (isset($filters['branch_id']) && trim((string) $filters['branch_id']) !== '') {
            $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($filters['branch_id']);
            $where[] = 'u.branch_id = ?';
            $binds[] = $branchId !== '' ? $branchId : '__INVALID_FACTOR_BRANCH__';
        }
        if (isset($filters['parent_id'])) {
            if ($filters['parent_id'] === null || $filters['parent_id'] === '' || (int) $filters['parent_id'] === 0) {
                $where[] = 'u.parent_id IS NULL';
            } else {
                $where[] = 'u.parent_id = ?';
                $binds[] = (int) $filters['parent_id'];
            }
        }
        if (!empty($filters['q'])) {
            $q = '%' . trim((string) $filters['q']) . '%';
            $where[] = '(u.name LIKE ? OR u.code LIKE ? OR u.description LIKE ?)';
            $binds[] = $q;
            $binds[] = $q;
            $binds[] = $q;
        }

        $sql = 'SELECT u.*,
                       p.name AS parent_name,
                       p.code AS parent_code,
                       b.branch_name,
                       h.display_name AS head_display_name,
                       h.employee_code AS head_employee_code,
                       h.user_type AS head_user_type,
                       d.department_name AS legacy_department_name
                FROM ' . self::TABLE . ' u
                LEFT JOIN ' . self::TABLE . ' p ON p.id = u.parent_id AND p.brand_id = u.brand_id
                LEFT JOIN ' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.branches b ON b.id = u.branch_id AND b.brand_id = u.brand_id
                LEFT JOIN hrms_users h ON h.id = u.head_employee_id AND h.brand_id = u.brand_id
                LEFT JOIN hrms_departments d ON d.id = u.legacy_department_id AND d.brand_id = u.brand_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY u.sort_order ASC, u.name ASC, u.id ASC';

        return $this->fetchAll($sql, $binds);
    }

    /**
     * @return array
     */
    public function getUnit($brandId, int $unitId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $unitId = (int) $unitId;
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $unitId <= 0 || !$this->tableReady()) {
            return array();
        }

        return $this->fetchOne(
            'SELECT u.*,
                    p.name AS parent_name,
                    p.code AS parent_code,
                    b.branch_name,
                    h.display_name AS head_display_name,
                    h.employee_code AS head_employee_code,
                    h.user_type AS head_user_type,
                    d.department_name AS legacy_department_name
             FROM ' . self::TABLE . ' u
             LEFT JOIN ' . self::TABLE . ' p ON p.id = u.parent_id AND p.brand_id = u.brand_id
             LEFT JOIN ' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.branches b ON b.id = u.branch_id AND b.brand_id = u.brand_id
             LEFT JOIN hrms_users h ON h.id = u.head_employee_id AND h.brand_id = u.brand_id
             LEFT JOIN hrms_departments d ON d.id = u.legacy_department_id AND d.brand_id = u.brand_id
             WHERE u.id = ? AND u.brand_id = ?
             LIMIT 1',
            array($unitId, $brandId)
        );
    }

    /**
     * @return array|null
     */
    public function findByLegacyDepartment($brandId, int $departmentId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $departmentId <= 0 || !$this->tableReady()) {
            return array();
        }
        return $this->fetchOne(
            'SELECT * FROM ' . self::TABLE . ' WHERE brand_id = ? AND legacy_department_id = ? LIMIT 1',
            array($brandId, $departmentId)
        );
    }

    public function codeExists($brandId, string $code, int $excludeId = 0): bool
    {
        $code = trim($code);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $code === '' || !$this->tableReady()) {
            return false;
        }
        $sql = 'SELECT id FROM ' . self::TABLE . ' WHERE brand_id = ? AND code = ?';
        $binds = array($brandId, $code);
        if ($excludeId > 0) {
            $sql .= ' AND id <> ?';
            $binds[] = $excludeId;
        }
        $sql .= ' LIMIT 1';
        $row = $this->fetchOne($sql, $binds);
        return !empty($row['id']);
    }

    /**
     * @param array $data
     */
    public function insertUnit(array $data): int
    {
        if (!$this->tableReady()) {
            return 0;
        }
        return (int) $this->insertRow(self::TABLE, $data);
    }

    /**
     * @param array $data
     */
    public function updateUnit($brandId, int $unitId, array $data): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $unitId <= 0 || empty($data) || !$this->tableReady()) {
            return false;
        }
        return $this->updateRows(self::TABLE, $data, array(
            'id' => $unitId,
            'brand_id' => $brandId,
        ));
    }

    /**
     * Descendant ids of a unit (same brand), not including self.
     *
     * @return int[]
     */
    public function descendantIds($brandId, int $unitId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $unitId = (int) $unitId;
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $unitId <= 0 || !$this->tableReady()) {
            return array();
        }

        $all = $this->fetchAll(
            'SELECT id, parent_id FROM ' . self::TABLE . ' WHERE brand_id = ?',
            array($brandId)
        );
        $childrenMap = array();
        foreach ($all as $row) {
            $pid = $row['parent_id'] !== null ? (int) $row['parent_id'] : 0;
            if (!isset($childrenMap[$pid])) {
                $childrenMap[$pid] = array();
            }
            $childrenMap[$pid][] = (int) $row['id'];
        }

        $out = array();
        $queue = array($unitId);
        $seen = array($unitId => true);
        while ($queue) {
            $current = array_shift($queue);
            $kids = isset($childrenMap[$current]) ? $childrenMap[$current] : array();
            foreach ($kids as $kid) {
                if (isset($seen[$kid])) {
                    continue;
                }
                $seen[$kid] = true;
                $out[] = $kid;
                $queue[] = $kid;
            }
        }
        return $out;
    }

    /**
     * Ancestor chain from unit upward (including self).
     *
     * @return int[]
     */
    public function ancestorIds($brandId, int $unitId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $unitId = (int) $unitId;
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $unitId <= 0 || !$this->tableReady()) {
            return array();
        }

        $byId = array();
        foreach ($this->fetchAll('SELECT id, parent_id FROM ' . self::TABLE . ' WHERE brand_id = ?', array($brandId)) as $row) {
            $byId[(int) $row['id']] = $row['parent_id'] !== null ? (int) $row['parent_id'] : 0;
        }

        $out = array();
        $current = $unitId;
        $guard = 0;
        while ($current > 0 && $guard < 500) {
            if (!isset($byId[$current])) {
                break;
            }
            $out[] = $current;
            $current = (int) $byId[$current];
            $guard++;
        }
        return $out;
    }

    public function countByBrand($brandId, ?string $status = null): int
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableReady()) {
            return 0;
        }
        if ($status !== null && $status !== '') {
            $row = $this->fetchOne(
                'SELECT COUNT(*) AS c FROM ' . self::TABLE . ' WHERE brand_id = ? AND status = ?',
                array($brandId, $status)
            );
        } else {
            $row = $this->fetchOne(
                'SELECT COUNT(*) AS c FROM ' . self::TABLE . ' WHERE brand_id = ?',
                array($brandId)
            );
        }
        return (int) ($row['c'] ?? 0);
    }

    /**
     * People counts from active primary seat assignments (authoritative).
     * Planned/inactive units contribute 0. Demo employees without seats are excluded.
     *
     * @return array<int,int> unit_id => count
     */
    public function peopleCountsByUnit($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableReady()) {
            return array();
        }

        $map = array();
        $units = $this->fetchAll(
            'SELECT id, status FROM ' . self::TABLE . ' WHERE brand_id = ?',
            array($brandId)
        );
        foreach ($units as $unit) {
            $map[(int) $unit['id']] = 0;
        }

        if (!$this->hasTable('hrms_employee_position_assignments') || !$this->hasTable('hrms_positions')) {
            return $map;
        }

        $rows = $this->fetchAll(
            'SELECT p.org_unit_id AS unit_id, COUNT(DISTINCT a.employee_id) AS people_count
             FROM hrms_employee_position_assignments a
             INNER JOIN hrms_positions p ON p.id = a.position_id AND p.brand_id = a.brand_id
             INNER JOIN ' . self::TABLE . ' u ON u.id = p.org_unit_id AND u.brand_id = a.brand_id
             INNER JOIN hrms_users emp ON emp.id = a.employee_id AND emp.brand_id = a.brand_id
             WHERE a.brand_id = ?
               AND a.status = \'active\'
               AND a.is_primary = 1
               AND p.status = \'active\'
               AND u.status = \'active\'
               AND emp.user_type = \'employee\'
               AND emp.status = \'active\'
             GROUP BY p.org_unit_id',
            array($brandId)
        );
        foreach ($rows as $row) {
            $map[(int) $row['unit_id']] = (int) $row['people_count'];
        }
        return $map;
    }

    /**
     * Occupants for a unit via active primary assignments.
     *
     * @return array
     */
    public function listAssignedEmployeesForUnit($brandId, int $unitId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $unitId = (int) $unitId;
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $unitId <= 0 || !$this->tableReady() || !$this->hasTable('hrms_employee_position_assignments')) {
            return array();
        }

        return $this->fetchAll(
            'SELECT emp.id AS employee_id, emp.employee_code, emp.display_name, emp.user_type, emp.status AS employment_status,
                    p.id AS position_id, p.position_code, p.position_name,
                    s.id AS seat_id, s.seat_code, a.id AS assignment_id
             FROM hrms_employee_position_assignments a
             INNER JOIN hrms_positions p ON p.id = a.position_id AND p.brand_id = a.brand_id
             INNER JOIN hrms_position_seats s ON s.id = a.seat_id AND s.brand_id = a.brand_id
             INNER JOIN hrms_users emp ON emp.id = a.employee_id AND emp.brand_id = a.brand_id
             WHERE a.brand_id = ?
               AND p.org_unit_id = ?
               AND a.status = \'active\'
               AND a.is_primary = 1
             ORDER BY emp.display_name ASC, emp.id ASC',
            array($brandId, $unitId)
        );
    }

    /**
     * Hard-delete test units by code prefix (tests only). Deletes leaves iteratively.
     */
    public function deleteByCodePrefix($brandId, string $prefix): int
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $prefix = trim($prefix);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $prefix === '' || !$this->tableReady()) {
            return 0;
        }

        $deleted = 0;
        for ($i = 0; $i < 100; $i++) {
            $rows = $this->fetchAll(
                'SELECT u.id
                 FROM ' . self::TABLE . ' u
                 LEFT JOIN ' . self::TABLE . ' c
                   ON c.parent_id = u.id AND c.brand_id = u.brand_id
                 WHERE u.brand_id = ?
                   AND u.code LIKE ?
                   AND c.id IS NULL
                 ORDER BY u.id DESC',
                array($brandId, $prefix . '%')
            );
            if (empty($rows)) {
                break;
            }
            foreach ($rows as $row) {
                $id = (int) $row['id'];
                if ($this->executeStatement(
                    'DELETE FROM ' . self::TABLE . ' WHERE id = ? AND brand_id = ? LIMIT 1',
                    array($id, $brandId)
                )) {
                    $deleted++;
                }
            }
        }
        return $deleted;
    }
}
