<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\Employees\EmployeeAssignmentModel;
use App\Models\HRMS\Employees\OrganizationModel;
use App\Models\HRMS\Employees\PositionModel;
use App\Models\HRMS\Employees\PositionSeatModel;

/**
 * Controlled employee position assignments (V1 — not full movements).
 * PHP 7.4 compatible.
 */
class EmployeeAssignmentService
{
    /** @var EmployeeAssignmentModel */
    protected $assignments;

    /** @var PositionModel */
    protected $positions;

    /** @var PositionSeatModel */
    protected $seats;

    /** @var EmployeeIdentityResolver */
    protected $identity;

    /** @var OrganizationModel */
    protected $organization;

    public function __construct(
        ?EmployeeAssignmentModel $assignments = null,
        ?PositionModel $positions = null,
        ?PositionSeatModel $seats = null,
        ?EmployeeIdentityResolver $identity = null,
        ?OrganizationModel $organization = null
    ) {
        $this->assignments = $assignments !== null ? $assignments : new EmployeeAssignmentModel();
        $this->positions = $positions !== null ? $positions : new PositionModel();
        $this->seats = $seats !== null ? $seats : new PositionSeatModel();
        $this->identity = $identity !== null ? $identity : new EmployeeIdentityResolver();
        $this->organization = $organization !== null ? $organization : new OrganizationModel();
    }

    public function assignments(): EmployeeAssignmentModel
    {
        return $this->assignments;
    }

    /**
     * Assign employee to a vacant seat as active primary.
     *
     * @param array $data
     * @return array
     */
    public function assignPrimary($brandId, array $data, int $actorEmployeeId = 0): array
    {
        if (!$this->assignments->tableReady()) {
            return $this->fail('Assignments table is not installed.');
        }

        $employeeId = (int) ($data['employee_id'] ?? 0);
        $seatId = (int) ($data['seat_id'] ?? 0);
        $positionId = (int) ($data['position_id'] ?? 0);
        $reason = trim((string) ($data['reason'] ?? ''));
        $type = strtolower(trim((string) ($data['assignment_type'] ?? 'hire')));
        $allowedTypes = array('hire', 'transfer', 'promotion', 'position_change', 'temporary', 'acting', 'legacy_migration');
        if (!in_array($type, $allowedTypes, true)) {
            return $this->fail('Invalid assignment_type.');
        }
        if ($employeeId <= 0 || $seatId <= 0) {
            return $this->fail('employee_id and seat_id are required.');
        }
        if ($reason === '' && $type !== 'legacy_migration') {
            return $this->fail('A reason is required for assignment correction/assignment.');
        }

        $emp = $this->identity->assertEmployeeInBrand($brandId, $employeeId);
        if (empty($emp['found'])) {
            return $this->fail('Employee must belong to the current brand.');
        }
        $empRow = isset($emp['row']) && is_array($emp['row']) ? $emp['row'] : array();
        if (strtolower((string) ($empRow['status'] ?? '')) !== 'active') {
            return $this->fail('Only active employees can hold an approved seat.');
        }
        if ((int) ($emp['factor_user_id'] ?? 0) <= 0 || (int) ($emp['erp_user_id'] ?? 0) <= 0) {
            return $this->fail('Employee must have a verified eFactor/ERP identity before assignment.');
        }

        $seat = $this->seats->getSeat($brandId, $seatId);
        if (empty($seat['id'])) {
            return $this->fail('Seat must belong to the current brand.');
        }
        if ($positionId <= 0) {
            $positionId = (int) ($seat['position_id'] ?? 0);
        }
        if ((int) ($seat['position_id'] ?? 0) !== $positionId) {
            return $this->fail('Seat does not belong to the specified position.');
        }
        $position = $this->positions->getPosition($brandId, $positionId);
        if (empty($position['id'])) {
            return $this->fail('Position must belong to the current brand.');
        }
        if ((string) ($position['status'] ?? '') !== 'active') {
            return $this->fail('Position is not active and cannot receive an assignment.');
        }
        if (!in_array((string) ($seat['control_status'] ?? ''), array('active', 'future'), true)) {
            return $this->fail('Seat is not available for assignment (control status).');
        }

        $existingEmployee = $this->assignments->findActivePrimaryForEmployee($brandId, $employeeId);
        if (!empty($existingEmployee['id'])) {
            return $this->fail('Employee already has an active primary seat assignment.');
        }
        $existingSeat = $this->assignments->findActivePrimaryForSeat($brandId, $seatId);
        if (!empty($existingSeat['id'])) {
            return $this->fail('Seat already has an active primary employee assignment.');
        }

        $from = !empty($data['effective_from']) ? (string) $data['effective_from'] : date('Y-m-d');
        $to = !empty($data['effective_to']) ? (string) $data['effective_to'] : null;
        if ($to !== null && $to !== '' && $to < $from) {
            return $this->fail('effective_to must be on or after effective_from.');
        }

        $id = $this->assignments->insertAssignment(array(
            'brand_id' => $brandId,
            'employee_id' => $employeeId,
            'position_id' => $positionId,
            'seat_id' => $seatId,
            'assignment_type' => $type,
            'is_primary' => 1,
            'effective_from' => $from,
            'effective_to' => ($to !== null && $to !== '') ? $to : null,
            'status' => 'active',
            'reason' => $reason !== '' ? $reason : null,
            'source_type' => isset($data['source_type']) ? (string) $data['source_type'] : null,
            'source_id' => !empty($data['source_id']) ? (int) $data['source_id'] : null,
            'created_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
            'updated_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
            'created_at' => date('Y-m-d H:i:s'),
        ));
        if ($id <= 0) {
            return $this->fail('Unable to create assignment.');
        }

        $sync = $this->syncLegacyFieldsIfUnambiguous($brandId, $employeeId, $position);
        $after = $this->assignments->getAssignment($brandId, $id);
        $this->audit($brandId, $actorEmployeeId, 'employee.position_assigned', $id, null, $after, $reason);

        return array(
            'success' => true,
            'assignment_id' => $id,
            'assignment' => $after,
            'legacy_sync' => $sync,
            'message' => 'Employee assigned to position seat.',
        );
    }

    /**
     * End an active assignment (history preserved).
     *
     * @return array
     */
    public function endAssignment($brandId, int $assignmentId, int $actorEmployeeId = 0, string $reason = ''): array
    {
        $before = $this->assignments->getAssignment($brandId, $assignmentId);
        if (empty($before['id'])) {
            return $this->fail('Assignment not found in the current brand.');
        }
        if ((string) ($before['status'] ?? '') !== 'active') {
            return $this->fail('Only active assignments can be ended.');
        }
        if ($reason === '') {
            return $this->fail('A reason is required to end an assignment.');
        }
        if (!$this->assignments->updateAssignment($brandId, $assignmentId, array(
            'status' => 'ended',
            'effective_to' => date('Y-m-d'),
            'reason' => $reason,
            'updated_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ))) {
            return $this->fail('Unable to end assignment.');
        }
        $after = $this->assignments->getAssignment($brandId, $assignmentId);
        $this->audit($brandId, $actorEmployeeId, 'employee.position_assignment_ended', $assignmentId, $before, $after, $reason);
        return array('success' => true, 'assignment' => $after, 'message' => 'Assignment ended.');
    }

    /**
     * Correct by ending current primary (if any) and assigning a new seat — requires reason.
     *
     * @param array $data
     * @return array
     */
    public function correctPrimaryAssignment($brandId, array $data, int $actorEmployeeId = 0): array
    {
        $reason = trim((string) ($data['reason'] ?? ''));
        if ($reason === '') {
            return $this->fail('A reason is required for assignment correction.');
        }
        $employeeId = (int) ($data['employee_id'] ?? 0);
        if ($employeeId <= 0) {
            return $this->fail('employee_id is required.');
        }

        $startedTx = false;
        try {
            if ($this->assignments->beginTransaction()) {
                $startedTx = true;
            }
        } catch (\Throwable $e) {
            $startedTx = false;
        }

        $existing = $this->assignments->findActivePrimaryForEmployee($brandId, $employeeId);
        if (!empty($existing['id'])) {
            $ended = $this->endAssignment($brandId, (int) $existing['id'], $actorEmployeeId, $reason);
            if (empty($ended['success'])) {
                if ($startedTx) {
                    $this->assignments->rollbackTransaction();
                }
                return $ended;
            }
        }
        $data['assignment_type'] = isset($data['assignment_type']) ? $data['assignment_type'] : 'position_change';
        $data['reason'] = $reason;
        $assigned = $this->assignPrimary($brandId, $data, $actorEmployeeId);
        if (empty($assigned['success'])) {
            if ($startedTx) {
                $this->assignments->rollbackTransaction();
            }
            return $assigned;
        }

        if ($startedTx) {
            $this->assignments->commitTransaction();
        }
        $this->audit($brandId, $actorEmployeeId, 'employee.position_assignment_corrected', (int) $assigned['assignment_id'], $existing, $assigned['assignment'], $reason);
        return $assigned;
    }

    /**
     * Sync hrms_users.branch_id/department_id/designation_id only when unambiguous.
     *
     * @param array $position
     * @return array
     */
    protected function syncLegacyFieldsIfUnambiguous($brandId, int $employeeId, array $position): array
    {
        $updates = array();
        $designationId = (int) ($position['designation_id'] ?? 0);
        $branchId = \App\Services\HRMS\FactorOrganizationKey::id($position['branch_id'] ?? '');
        $orgUnitId = (int) ($position['org_unit_id'] ?? 0);
        $deptId = 0;
        if ($orgUnitId > 0) {
            $ou = $this->organization->orgUnits()->getUnit($brandId, $orgUnitId);
            $deptId = (int) ($ou['legacy_department_id'] ?? 0);
        }

        if ($designationId > 0) {
            $updates['designation_id'] = $designationId;
        }
        if (\App\Services\HRMS\FactorOrganizationKey::id($branchId) !== '') {
            $updates['branch_id'] = $branchId;
        }
        if ($deptId > 0) {
            $updates['department_id'] = $deptId;
        }
        if (empty($updates)) {
            return array('synced' => false, 'reason' => 'No unambiguous legacy mapping fields on position.');
        }

        $ok = $this->assignments->syncEmployeeLegacyFields($brandId, $employeeId, $updates);
        return array('synced' => (bool) $ok, 'fields' => $updates);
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
            $this->organization->addAuditLogPublic(array(
                'brand_id' => $brandId,
                'user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
                'action_key' => $actionKey,
                'module_key' => 'employees.assignments',
                'record_table' => 'hrms_employee_position_assignments',
                'record_id' => $recordId,
                'old_data' => $old,
                'new_data' => $newData,
            ));
        } catch (\Throwable $e) {
            // ignore
        }
    }

    /**
     * @return array
     */
    protected function fail(string $message): array
    {
        return array('success' => false, 'message' => $message);
    }
}
