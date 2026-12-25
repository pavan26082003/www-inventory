<?php

namespace App\Models\HRMS\Employees;

/**
 * Persistence for hrms_position_seats.
 * Occupancy is derived from active assignments — not stored on the seat.
 * PHP 7.4 compatible.
 */
class PositionSeatModel extends EmployeeBaseModel
{
    public const TABLE = 'hrms_position_seats';

    public function tableReady(): bool
    {
        return $this->hasTable(self::TABLE);
    }

    /**
     * @param array $filters
     * @return array
     */
    public function listSeats($brandId, array $filters = array()): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->tableReady()) {
            return array();
        }

        $where = array('s.brand_id = ?');
        $binds = array($brandId);
        if (!empty($filters['position_id'])) {
            $where[] = 's.position_id = ?';
            $binds[] = (int) $filters['position_id'];
        }
        if (!empty($filters['control_status'])) {
            $where[] = 's.control_status = ?';
            $binds[] = (string) $filters['control_status'];
        }

        return $this->fetchAll(
            'SELECT s.*,
                    p.position_code, p.position_name, p.status AS position_status,
                    ou.id AS org_unit_id, ou.code AS org_unit_code, ou.name AS org_unit_name, ou.status AS org_unit_status,
                    a.id AS active_assignment_id,
                    a.employee_id AS occupant_employee_id,
                    u.display_name AS occupant_display_name,
                    u.employee_code AS occupant_employee_code,
                    CASE WHEN a.id IS NOT NULL THEN \'filled\' ELSE \'vacant\' END AS occupancy
             FROM ' . self::TABLE . ' s
             INNER JOIN hrms_positions p ON p.id = s.position_id AND p.brand_id = s.brand_id
             LEFT JOIN hrms_org_units ou ON ou.id = p.org_unit_id AND ou.brand_id = p.brand_id
             LEFT JOIN hrms_employee_position_assignments a
               ON a.seat_id = s.id AND a.brand_id = s.brand_id AND a.status = \'active\' AND a.is_primary = 1
             LEFT JOIN hrms_users u ON u.id = a.employee_id AND u.brand_id = s.brand_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY s.seat_code ASC, s.id ASC',
            $binds
        );
    }

    public function getSeat($brandId, int $seatId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $seatId = (int) $seatId;
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $seatId <= 0 || !$this->tableReady()) {
            return array();
        }
        foreach ($this->listSeats($brandId, array()) as $row) {
            if ((int) ($row['id'] ?? 0) === $seatId) {
                return $row;
            }
        }
        return $this->fetchOne(
            'SELECT * FROM ' . self::TABLE . ' WHERE id = ? AND brand_id = ? LIMIT 1',
            array($seatId, $brandId)
        );
    }

    public function countCountableSeats($brandId, int $positionId): int
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS c FROM ' . self::TABLE . '
             WHERE brand_id = ? AND position_id = ? AND control_status IN (\'active\',\'frozen\',\'future\')',
            array($brandId, $positionId)
        );
        return (int) ($row['c'] ?? 0);
    }

    public function countFilledSeats($brandId, int $positionId): int
    {
        $row = $this->fetchOne(
            'SELECT COUNT(DISTINCT s.id) AS c
             FROM ' . self::TABLE . ' s
             INNER JOIN hrms_employee_position_assignments a
               ON a.seat_id = s.id AND a.brand_id = s.brand_id AND a.status = \'active\' AND a.is_primary = 1
             WHERE s.brand_id = ? AND s.position_id = ? AND s.control_status IN (\'active\',\'frozen\',\'future\')',
            array($brandId, $positionId)
        );
        return (int) ($row['c'] ?? 0);
    }

    /**
     * @return array
     */
    public function listVacantSeats($brandId, array $filters = array()): array
    {
        $filters = $filters;
        $all = $this->listSeats($brandId, $filters);
        $out = array();
        foreach ($all as $row) {
            // Recruitable vacancies: active seats only (not frozen/future/abolished).
            if (($row['occupancy'] ?? '') !== 'vacant') {
                continue;
            }
            if ((string) ($row['control_status'] ?? '') !== 'active') {
                continue;
            }
            if ((string) ($row['position_status'] ?? 'active') !== 'active') {
                continue;
            }
            if ((string) ($row['org_unit_status'] ?? 'active') !== 'active') {
                continue;
            }
            $out[] = $row;
        }
        return $out;
    }

    public function codeExists($brandId, string $code, int $excludeId = 0): bool
    {
        $row = $this->fetchOne(
            'SELECT id FROM ' . self::TABLE . ' WHERE brand_id = ? AND seat_code = ? LIMIT 1',
            array($brandId, trim($code))
        );
        if (empty($row['id'])) {
            return false;
        }
        return $excludeId <= 0 || (int) $row['id'] !== $excludeId;
    }

    /**
     * @param array $data
     */
    public function insertSeat(array $data): int
    {
        if (!$this->tableReady()) {
            return 0;
        }
        return (int) $this->insertRow(self::TABLE, $data);
    }

    /**
     * @param array $data
     */
    public function updateSeat($brandId, int $seatId, array $data): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $seatId <= 0 || empty($data) || !$this->tableReady()) {
            return false;
        }
        return $this->updateRows(self::TABLE, $data, array('id' => $seatId, 'brand_id' => $brandId));
    }

    /**
     * Deterministic next seat sequence for a position.
     * Uses MAX of numeric suffixes in seat_code (…-S###), not COUNT(*), so
     * batch creates and re-runs do not skip numbers.
     */
    public function nextSeatSequence($brandId, int $positionId): int
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $positionId = (int) $positionId;
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $positionId <= 0 || !$this->tableReady()) {
            return 1;
        }

        $rows = $this->fetchAll(
            'SELECT seat_code FROM ' . self::TABLE . ' WHERE brand_id = ? AND position_id = ?',
            array($brandId, $positionId)
        );
        $max = 0;
        foreach ($rows as $row) {
            $code = (string) ($row['seat_code'] ?? '');
            if (preg_match('/-S(\\d+)\\s*$/i', $code, $m)) {
                $n = (int) $m[1];
                if ($n > $max) {
                    $max = $n;
                }
            }
        }
        return $max + 1;
    }

    /**
     * Build the next collision-safe seat code for a position (canonical generator).
     */
    public function allocateSeatCode($brandId, int $positionId, string $positionCode): string
    {
        $positionCode = trim($positionCode) !== '' ? trim($positionCode) : ('POS' . $positionId);
        $seq = $this->nextSeatSequence($brandId, $positionId);
        for ($guard = 0; $guard < 500; $guard++) {
            $seatCode = $positionCode . '-S' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            if (!$this->codeExists($brandId, $seatCode)) {
                return $seatCode;
            }
            $seq++;
        }
        return $positionCode . '-S' . $positionId . '-' . time();
    }

    public function deleteByPositionIds($brandId, array $positionIds): int
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || empty($positionIds) || !$this->tableReady()) {
            return 0;
        }
        $n = 0;
        foreach ($positionIds as $pid) {
            $pid = (int) $pid;
            $rows = $this->fetchAll('SELECT id FROM ' . self::TABLE . ' WHERE brand_id = ? AND position_id = ?', array($brandId, $pid));
            foreach ($rows as $row) {
                if ($this->executeStatement('DELETE FROM ' . self::TABLE . ' WHERE id = ? AND brand_id = ? LIMIT 1', array((int) $row['id'], $brandId))) {
                    $n++;
                }
            }
        }
        return $n;
    }
}
