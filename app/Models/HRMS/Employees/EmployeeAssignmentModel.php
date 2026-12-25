<?php

namespace App\Models\HRMS\Employees;

/**
 * Persistence for hrms_employee_position_assignments.
 * PHP 7.4 compatible.
 */
class EmployeeAssignmentModel extends EmployeeBaseModel
{
    public const TABLE = 'hrms_employee_position_assignments';

    public function tableReady(): bool
    {
        return $this->hasTable(self::TABLE);
    }

    /**
     * @param array $filters
     * @return array
     */
    public function listAssignments($brandId, array $filters = array()): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableReady()) {
            return array();
        }
        $where = array('a.brand_id = ?');
        $binds = array($brandId);
        if (!empty($filters['employee_id'])) {
            $where[] = 'a.employee_id = ?';
            $binds[] = (int) $filters['employee_id'];
        }
        if (!empty($filters['position_id'])) {
            $where[] = 'a.position_id = ?';
            $binds[] = (int) $filters['position_id'];
        }
        if (!empty($filters['seat_id'])) {
            $where[] = 'a.seat_id = ?';
            $binds[] = (int) $filters['seat_id'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'a.status = ?';
            $binds[] = (string) $filters['status'];
        }

        return $this->fetchAll(
            'SELECT a.*,
                    u.display_name AS employee_name, u.employee_code,
                    p.position_code, p.position_name,
                    s.seat_code
             FROM ' . self::TABLE . ' a
             LEFT JOIN hrms_users u ON u.id = a.employee_id AND u.brand_id = a.brand_id
             LEFT JOIN hrms_positions p ON p.id = a.position_id AND p.brand_id = a.brand_id
             LEFT JOIN hrms_position_seats s ON s.id = a.seat_id AND s.brand_id = a.brand_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY a.effective_from DESC, a.id DESC',
            $binds
        );
    }

    public function getAssignment($brandId, int $assignmentId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $assignmentId <= 0 || !$this->tableReady()) {
            return array();
        }
        return $this->fetchOne(
            'SELECT * FROM ' . self::TABLE . ' WHERE id = ? AND brand_id = ? LIMIT 1',
            array($assignmentId, $brandId)
        );
    }

    public function findActivePrimaryForEmployee($brandId, int $employeeId): array
    {
        return $this->fetchOne(
            'SELECT * FROM ' . self::TABLE . '
             WHERE brand_id = ? AND employee_id = ? AND status = \'active\' AND is_primary = 1
             LIMIT 1',
            array($brandId, $employeeId)
        );
    }

    public function findActivePrimaryForSeat($brandId, int $seatId): array
    {
        return $this->fetchOne(
            'SELECT * FROM ' . self::TABLE . '
             WHERE brand_id = ? AND seat_id = ? AND status = \'active\' AND is_primary = 1
             LIMIT 1',
            array($brandId, $seatId)
        );
    }

    /**
     * @param array $data
     */
    public function insertAssignment(array $data): int
    {
        if (!$this->tableReady()) {
            return 0;
        }
        return (int) $this->insertRow(self::TABLE, $data);
    }

    /**
     * @param array $data
     */
    public function updateAssignment($brandId, int $assignmentId, array $data): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $assignmentId <= 0 || empty($data) || !$this->tableReady()) {
            return false;
        }
        return $this->updateRows(self::TABLE, $data, array('id' => $assignmentId, 'brand_id' => $brandId));
    }

    public function deleteByPositionIds($brandId, array $positionIds): int
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || empty($positionIds) || !$this->tableReady()) {
            return 0;
        }
        $n = 0;
        foreach ($positionIds as $pid) {
            $rows = $this->fetchAll(
                'SELECT id FROM ' . self::TABLE . ' WHERE brand_id = ? AND position_id = ?',
                array($brandId, (int) $pid)
            );
            foreach ($rows as $row) {
                if ($this->executeStatement('DELETE FROM ' . self::TABLE . ' WHERE id = ? AND brand_id = ? LIMIT 1', array((int) $row['id'], $brandId))) {
                    $n++;
                }
            }
        }
        return $n;
    }

    /**
     * Compatibility sync for unambiguous current-state fields on hrms_users.
     *
     * @param array $fields
     */
    public function syncEmployeeLegacyFields($brandId, int $employeeId, array $fields): bool
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $employeeId = (int) $employeeId;
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0 || empty($fields)) {
            return false;
        }
        $allowed = array('branch_id' => true, 'department_id' => true, 'designation_id' => true);
        $data = array();
        foreach ($fields as $k => $v) {
            if (!isset($allowed[$k])) {
                continue;
            }
            $data[$k] = (int) $v > 0 ? (int) $v : null;
        }
        if (empty($data)) {
            return false;
        }
        $data['updated_at'] = date('Y-m-d H:i:s');
        return $this->updateRows('hrms_users', $data, array('id' => $employeeId, 'brand_id' => $brandId));
    }
}
