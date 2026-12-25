<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\Employees\OrganizationModel;
use App\Models\HRMS\Employees\PositionModel;
use App\Models\HRMS\Employees\PositionSeatModel;

/**
 * Positions + approved headcount / seat consistency.
 * PHP 7.4 compatible.
 */
class PositionService
{
    /** @var PositionModel */
    protected $positions;

    /** @var PositionSeatModel */
    protected $seats;

    /** @var EmployeeIdentityResolver */
    protected $identity;

    /** @var OrganizationModel */
    protected $organization;

    public function __construct(
        ?PositionModel $positions = null,
        ?PositionSeatModel $seats = null,
        ?EmployeeIdentityResolver $identity = null,
        ?OrganizationModel $organization = null
    ) {
        $this->positions = $positions !== null ? $positions : new PositionModel();
        $this->seats = $seats !== null ? $seats : new PositionSeatModel();
        $this->identity = $identity !== null ? $identity : new EmployeeIdentityResolver();
        $this->organization = $organization !== null ? $organization : new OrganizationModel();
    }

    public function positions(): PositionModel
    {
        return $this->positions;
    }

    public function seats(): PositionSeatModel
    {
        return $this->seats;
    }

    /**
     * @param array $filters
     * @return array
     */
    public function listPositions($brandId, array $filters = array()): array
    {
        $rows = $this->positions->listPositions($brandId, $filters);
        foreach ($rows as &$row) {
            $pid = (int) ($row['id'] ?? 0);
            $approved = (int) ($row['approved_headcount'] ?? 0);
            $filled = $this->seats->countFilledSeats($brandId, $pid);
            $countable = $this->seats->countCountableSeats($brandId, $pid);
            $row['filled_count'] = $filled;
            $row['seat_count'] = $countable;
            $row['vacant_count'] = max(0, $countable - $filled);
            $row['approved_headcount'] = $approved;
        }
        unset($row);
        return array('positions' => $rows, 'filters' => $filters);
    }

    /**
     * @return array
     */
    public function getPositionDetails($brandId, int $positionId): array
    {
        $position = $this->positions->getPosition($brandId, $positionId);
        if (empty($position['id'])) {
            return array('found' => false, 'message' => 'Position not found in the current brand.');
        }
        $pid = (int) $position['id'];
        $seats = $this->seats->listSeats($brandId, array('position_id' => $pid));
        $filled = $this->seats->countFilledSeats($brandId, $pid);
        $countable = $this->seats->countCountableSeats($brandId, $pid);
        $position['filled_count'] = $filled;
        $position['seat_count'] = $countable;
        $position['vacant_count'] = max(0, $countable - $filled);
        return array(
            'found' => true,
            'position' => $position,
            'seats' => $seats,
        );
    }

    /**
     * @param array $data
     * @return array
     */
    public function createPosition($brandId, array $data, int $actorEmployeeId = 0): array
    {
        if (!$this->positions->tableReady() || !$this->seats->tableReady()) {
            return $this->fail('Positions/seats tables are not installed.');
        }

        $normalized = $this->normalizePositionPayload($brandId, $data, 0);
        if (empty($normalized['ok'])) {
            return $this->fail((string) $normalized['message']);
        }
        $row = $normalized['row'];
        $row['brand_id'] = $brandId;
        $row['created_by_user_id'] = $actorEmployeeId > 0 ? $actorEmployeeId : null;
        $row['updated_by_user_id'] = $actorEmployeeId > 0 ? $actorEmployeeId : null;
        $row['created_at'] = date('Y-m-d H:i:s');

        $approved = (int) ($row['approved_headcount'] ?? 0);
        $id = $this->positions->insertPosition($row);
        if ($id <= 0) {
            return $this->fail('Unable to create position.');
        }

        $seatResult = $this->syncSeatsToApproved($brandId, $id, $approved, $actorEmployeeId, 'Initial seat generation on create');
        if (empty($seatResult['success'])) {
            return $this->fail((string) ($seatResult['message'] ?? 'Position created but seat sync failed.'));
        }

        $after = $this->positions->getPosition($brandId, $id);
        $this->audit($brandId, $actorEmployeeId, 'position.created', $id, null, $after, '');
        return array(
            'success' => true,
            'position_id' => $id,
            'position' => $after,
            'seats_created' => (int) ($seatResult['created'] ?? 0),
            'message' => 'Position created.',
        );
    }

    /**
     * @param array $data
     * @return array
     */
    public function updatePosition($brandId, int $positionId, array $data, int $actorEmployeeId = 0): array
    {
        $before = $this->positions->getPosition($brandId, $positionId);
        if (empty($before['id'])) {
            return $this->fail('Position not found in the current brand.');
        }

        // Headcount changes go through adjustApprovedHeadcount.
        $requestedHeadcount = array_key_exists('approved_headcount', $data) ? (int) $data['approved_headcount'] : null;
        unset($data['approved_headcount'], $data['brand_id']);

        $merged = array_merge($before, $data);
        $normalized = $this->normalizePositionPayload($brandId, $merged, $positionId);
        if (empty($normalized['ok'])) {
            return $this->fail((string) $normalized['message']);
        }
        $row = $normalized['row'];
        unset($row['approved_headcount']); // keep existing unless adjust called
        $row['updated_by_user_id'] = $actorEmployeeId > 0 ? $actorEmployeeId : null;
        $row['updated_at'] = date('Y-m-d H:i:s');

        $reportingChanged = ((int) ($before['reports_to_position_id'] ?? 0) !== (int) ($row['reports_to_position_id'] ?? 0));

        if (!$this->positions->updatePosition($brandId, $positionId, $row)) {
            return $this->fail('Unable to update position.');
        }

        $after = $this->positions->getPosition($brandId, $positionId);
        $this->audit($brandId, $actorEmployeeId, 'position.updated', $positionId, $before, $after, '');
        if ($reportingChanged) {
            $this->audit($brandId, $actorEmployeeId, 'position.reporting_changed', $positionId, array(
                'reports_to_position_id' => $before['reports_to_position_id'] ?? null,
            ), array(
                'reports_to_position_id' => $after['reports_to_position_id'] ?? null,
            ), '');
        }

        $headcountNote = null;
        if ($requestedHeadcount !== null && $requestedHeadcount !== (int) ($before['approved_headcount'] ?? 0)) {
            $adj = $this->adjustApprovedHeadcount($brandId, $positionId, $requestedHeadcount, $actorEmployeeId, 'Updated via position edit');
            if (empty($adj['success'])) {
                return $this->fail((string) ($adj['message'] ?? 'Position updated but headcount adjust failed.'), array('position' => $after));
            }
            $headcountNote = $adj;
            $after = $this->positions->getPosition($brandId, $positionId);
        }

        return array(
            'success' => true,
            'position_id' => $positionId,
            'position' => $after,
            'headcount_adjust' => $headcountNote,
            'message' => 'Position updated.',
        );
    }

    /**
     * @return array
     */
    public function setStatus($brandId, int $positionId, string $status, int $actorEmployeeId = 0, string $reason = ''): array
    {
        $status = strtolower(trim($status));
        if (!in_array($status, PositionModel::allowedStatuses(), true)) {
            return $this->fail('Invalid position status.');
        }
        $before = $this->positions->getPosition($brandId, $positionId);
        if (empty($before['id'])) {
            return $this->fail('Position not found in the current brand.');
        }
        if (!$this->positions->updatePosition($brandId, $positionId, array(
            'status' => $status,
            'updated_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ))) {
            return $this->fail('Unable to update position status.');
        }
        $after = $this->positions->getPosition($brandId, $positionId);
        $action = 'position.updated';
        if ($status === 'frozen') {
            $action = 'position.frozen';
        } elseif (in_array($status, array('inactive', 'abolished'), true)) {
            $action = 'position.deactivated';
        }
        $this->audit($brandId, $actorEmployeeId, $action, $positionId, $before, $after, $reason);
        return array('success' => true, 'position' => $after, 'message' => 'Position status updated.');
    }

    /**
     * Safely change approved headcount and generate/abolish vacant seats.
     *
     * @return array
     */
    public function adjustApprovedHeadcount($brandId, int $positionId, int $newApproved, int $actorEmployeeId = 0, string $reason = ''): array
    {
        $newApproved = max(0, (int) $newApproved);
        $before = $this->positions->getPosition($brandId, $positionId);
        if (empty($before['id'])) {
            return $this->fail('Position not found in the current brand.');
        }
        $oldApproved = (int) ($before['approved_headcount'] ?? 0);
        if ($newApproved === $oldApproved) {
            return array('success' => true, 'created' => 0, 'abolished' => 0, 'message' => 'Approved headcount unchanged.');
        }

        $sync = $this->syncSeatsToApproved($brandId, $positionId, $newApproved, $actorEmployeeId, $reason !== '' ? $reason : 'Headcount adjustment');
        if (empty($sync['success'])) {
            return $sync;
        }

        $this->positions->updatePosition($brandId, $positionId, array(
            'approved_headcount' => $newApproved,
            'updated_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        $after = $this->positions->getPosition($brandId, $positionId);
        $this->audit($brandId, $actorEmployeeId, 'position.headcount_changed', $positionId, array(
            'approved_headcount' => $oldApproved,
        ), array(
            'approved_headcount' => $newApproved,
            'seats_created' => $sync['created'] ?? 0,
            'seats_abolished' => $sync['abolished'] ?? 0,
            'reason' => $reason,
        ), $reason);

        return array(
            'success' => true,
            'position' => $after,
            'created' => (int) ($sync['created'] ?? 0),
            'abolished' => (int) ($sync['abolished'] ?? 0),
            'message' => 'Approved headcount updated.',
        );
    }

    /**
     * @return array
     */
    public function setSeatControlStatus($brandId, int $seatId, string $status, int $actorEmployeeId = 0, string $reason = ''): array
    {
        $status = strtolower(trim($status));
        if (!in_array($status, array('active', 'frozen', 'future', 'abolished'), true)) {
            return $this->fail('Invalid seat control status.');
        }
        $seat = $this->seats->getSeat($brandId, $seatId);
        if (empty($seat['id'])) {
            return $this->fail('Seat not found in the current brand.');
        }
        if ($status === 'abolished' && ($seat['occupancy'] ?? '') === 'filled') {
            return $this->fail('Cannot abolish an occupied seat.');
        }
        if (!$this->seats->updateSeat($brandId, $seatId, array(
            'control_status' => $status,
            'updated_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ))) {
            return $this->fail('Unable to update seat status.');
        }
        $after = $this->seats->getSeat($brandId, $seatId);
        $action = 'seat.activated';
        if ($status === 'frozen') {
            $action = 'seat.frozen';
        } elseif ($status === 'abolished') {
            $action = 'seat.abolished';
        }
        $this->audit($brandId, $actorEmployeeId, $action, $seatId, $seat, $after, $reason);
        return array('success' => true, 'seat' => $after, 'message' => 'Seat status updated.');
    }

    /**
     * @return array
     */
    public function listVacancies($brandId, array $filters = array()): array
    {
        return array(
            'vacancies' => $this->seats->listVacantSeats($brandId, $filters),
            'note' => 'Vacancy = countable seat with no active primary assignment. Recruiting/Joining statuses are not shown in V1.',
        );
    }

    /**
     * Sync countable seats to approved headcount.
     *
     * @return array
     */
    protected function syncSeatsToApproved($brandId, int $positionId, int $approved, int $actorEmployeeId, string $reason): array
    {
        $position = $this->positions->getPosition($brandId, $positionId);
        if (empty($position['id'])) {
            return $this->fail('Position not found.');
        }
        $code = (string) ($position['position_code'] ?? ('POS' . $positionId));
        $current = $this->seats->listSeats($brandId, array('position_id' => $positionId));
        $countable = array();
        foreach ($current as $seat) {
            if (in_array((string) ($seat['control_status'] ?? ''), array('active', 'frozen', 'future'), true)) {
                $countable[] = $seat;
            }
        }
        $count = count($countable);
        $created = 0;
        $abolished = 0;

        if ($approved > $count) {
            $need = $approved - $count;
            for ($i = 0; $i < $need; $i++) {
                $seatCode = $this->seats->allocateSeatCode($brandId, $positionId, $code);
                $sid = $this->seats->insertSeat(array(
                    'brand_id' => $brandId,
                    'position_id' => $positionId,
                    'seat_code' => $seatCode,
                    'control_status' => 'active',
                    'effective_from' => date('Y-m-d'),
                    'created_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
                    'updated_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
                    'created_at' => date('Y-m-d H:i:s'),
                ));
                if ($sid <= 0) {
                    return $this->fail('Unable to create required seat for approved headcount.');
                }
                $created++;
                $this->audit($brandId, $actorEmployeeId, 'seat.created', $sid, null, array(
                    'seat_code' => $seatCode,
                    'position_id' => $positionId,
                    'reason' => $reason,
                ), $reason);
            }
        } elseif ($approved < $count) {
            $needRemove = $count - $approved;
            // Prefer abolishing vacant active/future seats first (newest first).
            $vacant = array();
            foreach ($countable as $seat) {
                if (($seat['occupancy'] ?? '') === 'vacant') {
                    $vacant[] = $seat;
                }
            }
            usort($vacant, function ($a, $b) {
                return ((int) ($b['id'] ?? 0)) <=> ((int) ($a['id'] ?? 0));
            });
            if (count($vacant) < $needRemove) {
                return $this->fail(
                    'Cannot decrease approved headcount: would require removing occupied seats. Free seats or end assignments first.'
                );
            }
            for ($i = 0; $i < $needRemove; $i++) {
                $seat = $vacant[$i];
                $sid = (int) $seat['id'];
                $this->seats->updateSeat($brandId, $sid, array(
                    'control_status' => 'abolished',
                    'effective_to' => date('Y-m-d'),
                    'updated_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
                $abolished++;
                $this->audit($brandId, $actorEmployeeId, 'seat.abolished', $sid, $seat, array(
                    'control_status' => 'abolished',
                    'reason' => $reason,
                ), $reason);
            }
        }

        return array(
            'success' => true,
            'created' => $created,
            'abolished' => $abolished,
            'message' => 'Seat sync complete.',
        );
    }

    /**
     * @param array $data
     * @return array
     */
    protected function normalizePositionPayload($brandId, array $data, int $positionId): array
    {
        $code = trim((string) ($data['position_code'] ?? ''));
        $name = trim((string) ($data['position_name'] ?? ''));
        $orgUnitId = (int) ($data['org_unit_id'] ?? 0);
        if ($code === '' || $name === '') {
            return array('ok' => false, 'message' => 'position_code and position_name are required.');
        }
        if ($orgUnitId <= 0) {
            return array('ok' => false, 'message' => 'org_unit_id is required.');
        }
        if ($this->positions->codeExists($brandId, $code, $positionId)) {
            return array('ok' => false, 'message' => 'position_code already exists in this brand.');
        }

        $ou = $this->organization->orgUnits()->getUnit($brandId, $orgUnitId);
        if (empty($ou['id'])) {
            return array('ok' => false, 'message' => 'Org unit must belong to the current brand.');
        }

        $designationId = (int) ($data['designation_id'] ?? 0);
        $branchId = \App\Services\HRMS\FactorOrganizationKey::id($data['branch_id'] ?? '');
        $refs = array();
        if ($designationId > 0) {
            $refs['designation_id'] = $designationId;
        }
        if (\App\Services\HRMS\FactorOrganizationKey::id($branchId) !== '') {
            $refs['branch_id'] = $branchId;
        }
        // designation_id not in assertOrgRefsInBrand — validate manually
        if ($designationId > 0) {
            $desig = $this->organization->queryOne(
                'SELECT id FROM hrms_designations WHERE id = ? AND brand_id = ? LIMIT 1',
                array($designationId, $brandId)
            );
            if (empty($desig['id'])) {
                return array('ok' => false, 'message' => 'Designation must belong to the current brand.');
            }
        }
        if (\App\Services\HRMS\FactorOrganizationKey::id($branchId) !== '') {
            $branchOk = $this->identity->assertOrgRefsInBrand($brandId, array('branch_id' => $branchId));
            if (empty($branchOk['ok'])) {
                return array('ok' => false, 'message' => (string) ($branchOk['message'] ?? 'Branch invalid for brand.'));
            }
        }

        $reportsTo = array_key_exists('reports_to_position_id', $data) ? (int) $data['reports_to_position_id'] : 0;
        if ($reportsTo > 0) {
            if ($reportsTo === $positionId && $positionId > 0) {
                return array('ok' => false, 'message' => 'A position cannot report to itself.');
            }
            $mgr = $this->positions->getPosition($brandId, $reportsTo);
            if (empty($mgr['id'])) {
                return array('ok' => false, 'message' => 'reports_to_position must belong to the current brand.');
            }
            if ($positionId > 0) {
                $ancestors = $this->positions->reportingAncestorIds($brandId, $reportsTo);
                if (in_array($positionId, $ancestors, true)) {
                    return array('ok' => false, 'message' => 'Reporting position would create a cycle.');
                }
            }
        } else {
            $reportsTo = 0;
        }

        $status = strtolower(trim((string) ($data['status'] ?? 'active')));
        if (!in_array($status, PositionModel::allowedStatuses(), true)) {
            $status = 'active';
        }

        $approved = isset($data['approved_headcount']) ? max(0, (int) $data['approved_headcount']) : 0;
        $minimum = array_key_exists('minimum_headcount', $data) && $data['minimum_headcount'] !== '' && $data['minimum_headcount'] !== null
            ? max(0, (int) $data['minimum_headcount'])
            : null;

        return array(
            'ok' => true,
            'row' => array(
                'org_unit_id' => $orgUnitId,
                'designation_id' => $designationId > 0 ? $designationId : null,
                'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($branchId) !== '' ? $branchId : null,
                'position_code' => $code,
                'position_name' => $name,
                'description' => trim((string) ($data['description'] ?? '')) !== '' ? trim((string) $data['description']) : null,
                'reports_to_position_id' => $reportsTo > 0 ? $reportsTo : null,
                'employment_type' => trim((string) ($data['employment_type'] ?? '')) !== '' ? trim((string) $data['employment_type']) : null,
                'level_name' => trim((string) ($data['level_name'] ?? '')) !== '' ? trim((string) $data['level_name']) : null,
                'pay_grade' => trim((string) ($data['pay_grade'] ?? '')) !== '' ? trim((string) $data['pay_grade']) : null,
                'approved_headcount' => $approved,
                'minimum_headcount' => $minimum,
                'status' => $status,
                'effective_from' => !empty($data['effective_from']) ? (string) $data['effective_from'] : null,
                'effective_to' => !empty($data['effective_to']) ? (string) $data['effective_to'] : null,
            ),
        );
    }

    /**
     * @param mixed $old
     * @param mixed $new
     */
    protected function audit($brandId, int $actorEmployeeId, string $actionKey, int $recordId, $old, $new, string $reason): void
    {
        try {
            $newData = is_array($new) ? $new : array();
            if ($reason !== '') {
                $newData['_reason'] = $reason;
            }
            $table = (strpos($actionKey, 'seat.') === 0) ? 'hrms_position_seats' : 'hrms_positions';
            $this->organization->addAuditLogPublic(array(
                'brand_id' => $brandId,
                'user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
                'action_key' => $actionKey,
                'module_key' => 'employees.positions',
                'record_table' => $table,
                'record_id' => $recordId,
                'old_data' => $old,
                'new_data' => $newData,
            ));
        } catch (\Throwable $e) {
            // ignore
        }
    }

    /**
     * @param array $extra
     * @return array
     */
    protected function fail(string $message, array $extra = array()): array
    {
        return array_merge(array('success' => false, 'message' => $message), $extra);
    }
}
