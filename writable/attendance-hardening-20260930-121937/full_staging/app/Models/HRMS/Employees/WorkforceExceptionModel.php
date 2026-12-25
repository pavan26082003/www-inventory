<?php

namespace App\Models\HRMS\Employees;

/**
 * Approved workforce readiness exceptions (e.g. unmapped active employee accepted).
 * PHP 7.4 compatible.
 */
class WorkforceExceptionModel extends EmployeeBaseModel
{
    public const TABLE = 'hrms_workforce_exceptions';

    public function tableReady(): bool
    {
        return $this->hasTable(self::TABLE);
    }

    /**
     * @return array
     */
    public function listActive(int $brandId, array $filters = array()): array
    {
        $brandId = (int) $brandId;
        if ($brandId <= 0 || !$this->tableReady()) {
            return array();
        }
        $where = array('e.brand_id = ?', "e.status = 'active'");
        $binds = array($brandId);
        if (!empty($filters['employee_id'])) {
            $where[] = 'e.employee_id = ?';
            $binds[] = (int) $filters['employee_id'];
        }
        if (!empty($filters['exception_type'])) {
            $where[] = 'e.exception_type = ?';
            $binds[] = (string) $filters['exception_type'];
        }
        return $this->fetchAll(
            'SELECT e.*, u.display_name AS employee_name, u.employee_code
             FROM ' . self::TABLE . ' e
             LEFT JOIN hrms_users u ON u.id = e.employee_id AND u.brand_id = e.brand_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY e.id DESC',
            $binds
        );
    }

    public function findActive(int $brandId, int $employeeId, string $type = 'unmapped_employee'): array
    {
        if ($brandId <= 0 || $employeeId <= 0 || !$this->tableReady()) {
            return array();
        }
        return $this->fetchOne(
            'SELECT * FROM ' . self::TABLE . '
             WHERE brand_id = ? AND employee_id = ? AND exception_type = ? AND status = \'active\'
             LIMIT 1',
            array($brandId, $employeeId, $type)
        );
    }

    /**
     * Upsert active exception. Idempotent for same brand/employee/type.
     *
     * @return array
     */
    public function accept(int $brandId, int $employeeId, string $type, string $reason, int $actorId): array
    {
        $brandId = (int) $brandId;
        $employeeId = (int) $employeeId;
        $type = trim($type) !== '' ? trim($type) : 'unmapped_employee';
        $reason = trim($reason);
        if ($brandId <= 0 || $employeeId <= 0 || $reason === '' || !$this->tableReady()) {
            return array('success' => false, 'message' => 'Invalid exception payload.');
        }

        $existing = $this->fetchOne(
            'SELECT * FROM ' . self::TABLE . '
             WHERE brand_id = ? AND employee_id = ? AND exception_type = ?
             LIMIT 1',
            array($brandId, $employeeId, $type)
        );
        $now = date('Y-m-d H:i:s');
        if (!empty($existing['id'])) {
            $this->updateRows(self::TABLE, array(
                'status' => 'active',
                'reason' => $reason,
                'created_by_user_id' => $actorId > 0 ? $actorId : null,
                'revoked_by_user_id' => null,
                'revoked_at' => null,
                'updated_at' => $now,
            ), array('id' => (int) $existing['id'], 'brand_id' => $brandId));
            $id = (int) $existing['id'];
        } else {
            $id = (int) $this->insertRow(self::TABLE, array(
                'brand_id' => $brandId,
                'employee_id' => $employeeId,
                'exception_type' => $type,
                'reason' => $reason,
                'status' => 'active',
                'created_by_user_id' => $actorId > 0 ? $actorId : null,
                'created_at' => $now,
            ));
        }
        return array(
            'success' => true,
            'exception_id' => $id,
            'exception' => $this->fetchOne('SELECT * FROM ' . self::TABLE . ' WHERE id = ? AND brand_id = ? LIMIT 1', array($id, $brandId)),
        );
    }

    public function revoke(int $brandId, int $exceptionId, int $actorId, string $reason = ''): array
    {
        $brandId = (int) $brandId;
        $exceptionId = (int) $exceptionId;
        if ($brandId <= 0 || $exceptionId <= 0 || !$this->tableReady()) {
            return array('success' => false, 'message' => 'Not found.');
        }
        $row = $this->fetchOne(
            'SELECT * FROM ' . self::TABLE . ' WHERE id = ? AND brand_id = ? LIMIT 1',
            array($exceptionId, $brandId)
        );
        if (empty($row['id'])) {
            return array('success' => false, 'message' => 'Exception not found in brand.');
        }
        $now = date('Y-m-d H:i:s');
        $this->updateRows(self::TABLE, array(
            'status' => 'revoked',
            'revoked_by_user_id' => $actorId > 0 ? $actorId : null,
            'revoked_at' => $now,
            'updated_at' => $now,
        ), array('id' => $exceptionId, 'brand_id' => $brandId));
        return array('success' => true, 'before' => $row, 'reason' => $reason);
    }

    /**
     * @return array employee_id => exception row
     */
    public function activeMapByEmployee(int $brandId, string $type = 'unmapped_employee'): array
    {
        $map = array();
        foreach ($this->listActive($brandId, array('exception_type' => $type)) as $row) {
            $eid = (int) ($row['employee_id'] ?? 0);
            if ($eid > 0) {
                $map[$eid] = $row;
            }
        }
        return $map;
    }
}
