<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\Employees\EmployeeBaseModel;

/**
 * Employee Master V1 - Simple Employee Movements.
 *
 * Supported:
 * - transfer
 * - promotion
 * - department_change
 * - designation_change
 * - position_designation_change (legacy position/seat compatibility)
 * - manager_change
 *
 * Design rules:
 * - Existing HRMS employee ids remain authoritative.
 * - hrms_users remains the current branch/department/designation state.
 * - hrms_employee_job_assignments keeps reporting-manager/job history when installed.
 * - hrms_employee_position_assignments remains authoritative for actual Position/Seat changes.
 * - hrms_audit_logs stores exact before/after movement snapshots for the Movement history UI.
 * - No Exit/Onboarding/Appraisal mutation is performed here.
 * - V1 applies movements immediately; future-dated scheduling is intentionally not implemented.
 *
 * PHP target: 7.4.33
 * CodeIgniter target: 4.1.1
 */
class SimpleEmployeeMovementService
{
    /** @var EmployeeBaseModel */
    private $base;

    /** @var EmployeeIdentityResolver */
    private $identity;

    /** @var EmployeeAssignmentService */
    private $assignmentService;

    public function __construct(
        ?EmployeeBaseModel $base = null,
        ?EmployeeIdentityResolver $identity = null,
        ?EmployeeAssignmentService $assignmentService = null
    ) {
        $this->base = $base !== null ? $base : new EmployeeBaseModel();
        $this->identity = $identity !== null ? $identity : new EmployeeIdentityResolver($this->base);
        $this->assignmentService = $assignmentService !== null
            ? $assignmentService
            : new EmployeeAssignmentService(null, null, null, $this->identity);
    }

    public function allowedTypes(): array
    {
        return array(
            'transfer',
            'promotion',
            'department_change',
            'designation_change',
            'position_designation_change',
            'manager_change',
        );
    }

    public function typeLabels(): array
    {
        return array(
            'transfer' => 'Transfer',
            'promotion' => 'Promotion',
            'department_change' => 'Department Change',
            'designation_change' => 'Designation Change',
            'position_designation_change' => 'Position / Designation Change',
            'manager_change' => 'Reporting Manager Change',
        );
    }

    public function getWorkspaceData($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return $this->emptyWorkspace();
        }

        $employees = $this->employees($brandId);
        $branches = $this->branches($brandId);
        $departments = $this->departments($brandId);
        $designations = $this->designations($brandId);
        $positions = $this->positions($brandId);
        $history = $this->movementHistory($brandId, 120);

        $summary = array(
            'total' => count($history),
            'transfers' => 0,
            'promotions' => 0,
            'manager_changes' => 0,
        );

        foreach ($history as $row) {
            $type = (string) ($row['movement_type'] ?? '');
            if ($type === 'transfer' || $type === 'department_change') {
                $summary['transfers']++;
            }
            if ($type === 'promotion' || $type === 'designation_change' || $type === 'position_designation_change') {
                $summary['promotions']++;
            }
            if ($type === 'manager_change') {
                $summary['manager_changes']++;
            }
        }

        return array(
            'employees' => $employees,
            'branches' => $branches,
            'departments' => $departments,
            'designations' => $designations,
            'positions' => $positions,
            'history' => $history,
            'summary' => $summary,
            'allowed_types' => $this->allowedTypes(),
            'type_labels' => $this->typeLabels(),
            'capabilities' => array(
                'manager_change' => $this->base->hasTable('hrms_employee_job_assignments'),
                'position_change' => (
                    $this->base->hasTable('hrms_positions')
                    && $this->base->hasTable('hrms_position_seats')
                    && $this->base->hasTable('hrms_employee_position_assignments')
                ),
                'scheduled_movements' => false,
            ),
        );
    }

    public function apply(
        $brandId,
        int $employeeId,
        string $movementType,
        array $payload,
        int $actorEmployeeId = 0
    ): array {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $employeeId = (int) $employeeId;
        $movementType = strtolower(trim($movementType));
        $reason = trim((string) ($payload['reason'] ?? ''));

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0) {
            return $this->fail('Employee and company context are required.');
        }

        if (!in_array($movementType, $this->allowedTypes(), true)) {
            return $this->fail('Unsupported employee movement type.');
        }

        if ($reason === '') {
            return $this->fail('A reason is required for every employee movement.');
        }

        $effectiveDate = trim((string) ($payload['effective_date'] ?? date('Y-m-d')));
        if (!$this->validDate($effectiveDate)) {
            return $this->fail('Effective date is invalid.');
        }

        /*
         * V1 intentionally applies immediately. We do not fake a scheduled queue.
         */
        if ($effectiveDate !== date('Y-m-d')) {
            return $this->fail('Employee Master V1 applies movements immediately. Use today as the effective date.');
        }

        $employeeCheck = $this->identity->assertEmployeeInBrand($brandId, $employeeId);
        if (empty($employeeCheck['found'])) {
            return $this->fail((string) ($employeeCheck['message'] ?? 'Employee was not found.'));
        }

        $before = $this->employeeSnapshot($brandId, $employeeId);
        if (empty($before)) {
            return $this->fail('Employee record could not be loaded.');
        }

        if (strtolower((string) ($before['status'] ?? '')) !== 'active') {
            return $this->fail('Only active employees can receive an internal movement.');
        }

        if ($movementType === 'position_designation_change') {
            return $this->applyPositionMovement(
                $brandId,
                $employeeId,
                $payload,
                $reason,
                $effectiveDate,
                $before,
                $actorEmployeeId
            );
        }

        $changes = array();
        $managerId = (int) ($before['manager_user_id'] ?? 0);

        if ($movementType === 'transfer') {
            $branchId = \App\Services\HRMS\FactorOrganizationKey::id($payload['branch_id'] ?? '');
            $departmentId = (int) ($payload['department_id'] ?? 0);
            $designationId = (int) ($payload['designation_id'] ?? 0);

            if (\App\Services\HRMS\FactorOrganizationKey::id($branchId) === '' || $departmentId <= 0 || $designationId <= 0) {
                return $this->fail('Transfer requires target branch, department and designation.');
            }

            $org = $this->validateAssignmentRefs($brandId, $branchId, $departmentId, $designationId);
            if (empty($org['ok'])) {
                return $this->fail((string) $org['message']);
            }

            $changes = array(
                'branch_id' => $branchId,
                'department_id' => $departmentId,
                'designation_id' => $designationId,
            );
        } elseif ($movementType === 'promotion') {
            $designationId = (int) ($payload['designation_id'] ?? 0);
            if ($designationId <= 0) {
                return $this->fail('Promotion requires a target designation.');
            }

            $designation = $this->designation($brandId, $designationId);
            if (empty($designation['id'])) {
                return $this->fail('Target designation is not valid for this company.');
            }

            $changes['designation_id'] = $designationId;

            $designationDepartment = (int) ($designation['department_id'] ?? 0);
            if ($designationDepartment > 0) {
                $changes['department_id'] = $designationDepartment;
            }
        } elseif ($movementType === 'department_change') {
            $departmentId = (int) ($payload['department_id'] ?? 0);
            $designationId = (int) ($payload['designation_id'] ?? 0);

            if ($departmentId <= 0 || $designationId <= 0) {
                return $this->fail('Department change requires target department and designation.');
            }

            $org = $this->validateAssignmentRefs(
                $brandId,
                \App\Services\HRMS\FactorOrganizationKey::id($before['branch_id'] ?? ''),
                $departmentId,
                $designationId
            );
            if (empty($org['ok'])) {
                return $this->fail((string) $org['message']);
            }

            $changes = array(
                'department_id' => $departmentId,
                'designation_id' => $designationId,
            );
        } elseif ($movementType === 'designation_change') {
            $designationId = (int) ($payload['designation_id'] ?? 0);
            if ($designationId <= 0) {
                return $this->fail('Designation change requires a target designation.');
            }

            $designation = $this->designation($brandId, $designationId);
            if (empty($designation['id'])) {
                return $this->fail('Target designation is not valid for this company.');
            }

            $currentDepartmentId = (int) ($before['department_id'] ?? 0);
            $designationDepartmentId = (int) ($designation['department_id'] ?? 0);
            if ($currentDepartmentId <= 0 || $designationDepartmentId !== $currentDepartmentId) {
                return $this->fail('Use Department Change when the new designation belongs to another department.');
            }

            $changes = array('designation_id' => $designationId);
        } elseif ($movementType === 'manager_change') {
            if (!$this->base->hasTable('hrms_employee_job_assignments')) {
                return $this->fail('Reporting-manager history is not installed in this database.');
            }

            $managerId = (int) ($payload['manager_user_id'] ?? 0);
            if ($managerId <= 0) {
                return $this->fail('Select a reporting manager.');
            }

            if ($managerId === $employeeId) {
                return $this->fail('An employee cannot report to themselves.');
            }

            $manager = $this->base->queryOne(
                "SELECT id, display_name
                 FROM hrms_users
                 WHERE id = ?
                   AND brand_id = ?
                   AND user_type = 'employee'
                   AND status = 'active'
                 LIMIT 1",
                array($managerId, $brandId)
            );

            if (empty($manager['id'])) {
                return $this->fail('Reporting manager must be an active employee in the current company.');
            }

            // Department detail pages only offer the HOD or employees who
            // already report to that HOD. Recheck on the server; form values
            // must not be able to bypass the reporting hierarchy.
            if (!empty($payload['department_hierarchy'])) {
                $departmentId = (int) ($before['department_id'] ?? 0);
                $department = $this->base->queryOne(
                    'SELECT manager_user_id FROM hrms_departments WHERE id = ? AND brand_id = ? AND status = \'active\' LIMIT 1',
                    array($departmentId, $brandId)
                );
                $hodId = (int) ($department['manager_user_id'] ?? 0);
                $managerDepartment = $this->base->queryOne(
                    'SELECT department_id FROM hrms_users WHERE id = ? AND brand_id = ? LIMIT 1',
                    array($managerId, $brandId)
                );
                if ($hodId <= 0 || (int) ($managerDepartment['department_id'] ?? 0) !== $departmentId) {
                    return $this->fail('Assign an active HOD in this department before changing reporting lines.');
                }
                if ($employeeId === $hodId) {
                    return $this->fail('The department HOD cannot be assigned below a reporting manager here.');
                }
                if ($managerId !== $hodId) {
                    $managerLine = $this->currentManager($brandId, $managerId);
                    if ((int) ($managerLine['manager_user_id'] ?? 0) !== $hodId) {
                        return $this->fail('The selected reporting manager must report directly to the department HOD first.');
                    }
                }
            }

            // Never permit A -> B -> A, including chains created from the
            // Employee Master movement page outside the department workflow.
            $visited = array();
            $cursor = $managerId;
            while ($cursor > 0 && !isset($visited[$cursor])) {
                if ($cursor === $employeeId) {
                    return $this->fail('This reporting change would create a management cycle.');
                }
                $visited[$cursor] = true;
                $line = $this->currentManager($brandId, $cursor);
                $cursor = (int) ($line['manager_user_id'] ?? 0);
            }
            if ($cursor > 0) {
                return $this->fail('The selected manager has a cyclic reporting line that must be repaired first.');
            }
        }

        if ($movementType !== 'manager_change' && !$this->hasActualCoreChange($before, $changes)) {
            return $this->fail('The selected movement does not change the employee assignment.');
        }

        if ($movementType === 'manager_change' && $managerId === (int) ($before['manager_user_id'] ?? 0)) {
            return $this->fail('The selected reporting manager is already assigned.');
        }

        $started = false;

        try {
            $started = $this->base->beginTransaction();

            if (!empty($changes)) {
                $ok = $this->updateEmployeeCore($brandId, $employeeId, $changes);
                if (!$ok) {
                    throw new \RuntimeException('Unable to update the current employee assignment.');
                }
            }

            $afterCore = $this->employeeSnapshot($brandId, $employeeId);
            if (empty($afterCore)) {
                throw new \RuntimeException('Updated employee record could not be reloaded.');
            }

            $afterCore['manager_user_id'] = $managerId;
            $managerRow = $managerId > 0
                ? $this->base->queryOne(
                    "SELECT display_name FROM hrms_users WHERE id = ? AND brand_id = ? LIMIT 1",
                    array($managerId, $brandId)
                )
                : array();
            $afterCore['manager_name'] = (string) ($managerRow['display_name'] ?? '');

            if ($this->base->hasTable('hrms_employee_job_assignments')) {
                $saved = $this->writeJobAssignment(
                    $brandId,
                    $employeeId,
                    $movementType,
                    $afterCore,
                    $effectiveDate,
                    $reason,
                    $actorEmployeeId
                );

                if (!$saved) {
                    throw new \RuntimeException('Unable to record employee assignment history.');
                }
            }

            // Transfer changes primary employment branch; additional memberships
            // are not invented for non-transfer movements.
            if ($movementType === 'transfer'
                && array_key_exists('branch_id', $changes)
                && $this->base->hasTable(EmployeeBranchAssignmentService::TABLE)
            ) {
                $branchAssignments = (new EmployeeBranchAssignmentService($this->base))
                    ->shareConnectionTransaction();
                $transferSync = $branchAssignments->transferPrimary(
                    $brandId,
                    $employeeId,
                    \App\Services\HRMS\FactorOrganizationKey::id($changes['branch_id'] ?? ''),
                    $actorEmployeeId,
                    $effectiveDate,
                    true
                );
                if (empty($transferSync['ok'])) {
                    throw new \RuntimeException((string) ($transferSync['message'] ?? 'Unable to update branch assignments for transfer.'));
                }
            }

            $auditId = $this->writeMovementAudit(
                $brandId,
                $employeeId,
                $movementType,
                $before,
                $afterCore,
                $effectiveDate,
                $reason,
                $actorEmployeeId
            );

            if ($auditId <= 0) {
                throw new \RuntimeException('Unable to record movement audit history.');
            }

            if ($started) {
                $this->base->commitTransaction();
            }

            return array(
                'success' => true,
                'employee_id' => $employeeId,
                'movement_type' => $movementType,
                'message' => $this->typeLabels()[$movementType] . ' applied successfully.',
                'audit_id' => $auditId,
            );
        } catch (\Throwable $e) {
            if ($started) {
                try {
                    $this->base->rollbackTransaction();
                } catch (\Throwable $ignored) {
                }
            }

            log_message('error', 'Simple Employee Movement failed: ' . $e->getMessage());

            return $this->fail($e->getMessage() !== '' ? $e->getMessage() : 'Unable to apply employee movement.');
        }
    }

    private function applyPositionMovement(
        $brandId,
        int $employeeId,
        array $payload,
        string $reason,
        string $effectiveDate,
        array $before,
        int $actorEmployeeId
    ): array {
        if (
            !$this->base->hasTable('hrms_positions')
            || !$this->base->hasTable('hrms_position_seats')
            || !$this->base->hasTable('hrms_employee_position_assignments')
        ) {
            return $this->fail('Position assignment is not installed in this database.');
        }

        $positionId = (int) ($payload['position_id'] ?? 0);
        if ($positionId <= 0) {
            return $this->fail('Select a target position.');
        }

        $position = $this->position($brandId, $positionId);
        if (empty($position['id'])) {
            return $this->fail('Target position is not valid for the current company.');
        }

        if ((int) ($before['position_id'] ?? 0) === $positionId) {
            return $this->fail('The employee is already assigned to this position.');
        }

        $seat = $this->firstVacantSeat($brandId, $positionId);
        if (empty($seat['id'])) {
            return $this->fail('This position has no vacant approved seat. Increase capacity or free a seat first.');
        }

        $result = $this->assignmentService->correctPrimaryAssignment(
            $brandId,
            array(
                'employee_id' => $employeeId,
                'position_id' => $positionId,
                'seat_id' => (int) $seat['id'],
                'assignment_type' => 'position_change',
                'effective_from' => $effectiveDate,
                'reason' => $reason,
                'source_type' => 'employee_movement',
            ),
            $actorEmployeeId
        );

        if (empty($result['success'])) {
            return $this->fail((string) ($result['message'] ?? 'Unable to change employee position.'));
        }

        $after = $this->employeeSnapshot($brandId, $employeeId);
        if (empty($after)) {
            $after = $before;
        }

        $after['position_id'] = $positionId;
        $after['position_name'] = (string) ($position['position_name'] ?? '');
        $after['position_code'] = (string) ($position['position_code'] ?? '');
        $after['seat_id'] = (int) $seat['id'];
        $after['seat_code'] = (string) ($seat['seat_code'] ?? '');

        /*
         * Keep legacy job-assignment/reporting history in sync when available.
         * Position assignment itself is already authoritative and historical, so
         * a secondary history write failure must not misreport the position move
         * as failed after the authoritative assignment succeeded.
         */
        try {
            if ($this->base->hasTable('hrms_employee_job_assignments')) {
                $this->writeJobAssignment(
                    $brandId,
                    $employeeId,
                    'position_designation_change',
                    $after,
                    $effectiveDate,
                    $reason,
                    $actorEmployeeId,
                    (int) ($result['assignment_id'] ?? 0)
                );
            }

            $auditId = $this->writeMovementAudit(
                $brandId,
                $employeeId,
                'position_designation_change',
                $before,
                $after,
                $effectiveDate,
                $reason,
                $actorEmployeeId
            );
        } catch (\Throwable $e) {
            log_message('error', 'Position movement secondary history failed: ' . $e->getMessage());
            $auditId = 0;
        }

        return array(
            'success' => true,
            'employee_id' => $employeeId,
            'movement_type' => 'position_designation_change',
            'assignment_id' => (int) ($result['assignment_id'] ?? 0),
            'audit_id' => (int) $auditId,
            'message' => 'Position / Designation Change applied successfully.',
        );
    }

    private function employees($brandId): array
    {
        $rows = $this->base->queryAll(
            "SELECT
                u.id,
                u.employee_code,
                u.display_name,
                u.work_email,
                u.branch_id,
                u.department_id,
                u.designation_id,
                u.employment_type,
                u.status,
                br.branch_name,
                d.department_name,
                des.designation_name
             FROM hrms_users u
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches br
               ON br.id = u.branch_id AND br.brand_id = u.brand_id
             LEFT JOIN hrms_departments d
               ON d.id = u.department_id AND d.brand_id = u.brand_id
             LEFT JOIN hrms_designations des
               ON des.id = u.designation_id AND des.brand_id = u.brand_id
             WHERE u.brand_id = ?
               AND u.user_type = 'employee'
             ORDER BY
               CASE WHEN u.status = 'active' THEN 0 ELSE 1 END,
               u.display_name ASC,
               u.id ASC",
            array($brandId)
        );

        foreach ($rows as &$row) {
            $manager = $this->currentManager($brandId, (int) ($row['id'] ?? 0));
            $position = $this->currentPosition($brandId, (int) ($row['id'] ?? 0));
            $row['manager_user_id'] = (int) ($manager['manager_user_id'] ?? 0);
            $row['manager_name'] = (string) ($manager['manager_name'] ?? '');
            $row['position_id'] = (int) ($position['position_id'] ?? 0);
            $row['position_name'] = (string) ($position['position_name'] ?? '');
        }
        unset($row);

        return $rows;
    }

    private function branches($brandId): array
    {
        return $this->base->queryAll(
            "SELECT id, branch_name, branch_code, status
             FROM " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches
             WHERE brand_id = ?
             ORDER BY status = 'active' DESC, branch_name ASC",
            array($brandId)
        );
    }

    private function departments($brandId): array
    {
        return $this->base->queryAll(
            "SELECT id, branch_id, department_name, department_code, status
             FROM hrms_departments
             WHERE brand_id = ?
             ORDER BY status = 'active' DESC, department_name ASC",
            array($brandId)
        );
    }

    private function designations($brandId): array
    {
        return $this->base->queryAll(
            "SELECT id, department_id, designation_name, designation_code, status
             FROM hrms_designations
             WHERE brand_id = ?
             ORDER BY status = 'active' DESC, designation_name ASC",
            array($brandId)
        );
    }

    private function positions($brandId): array
    {
        if (!$this->base->hasTable('hrms_positions')) {
            return array();
        }

        $hasSeats = $this->base->hasTable('hrms_position_seats');
        $hasAssignments = $this->base->hasTable('hrms_employee_position_assignments');

        if (!$hasSeats || !$hasAssignments) {
            return $this->base->queryAll(
                "SELECT
                    p.id,
                    p.position_code,
                    p.position_name,
                    p.designation_id,
                    p.branch_id,
                    p.status,
                    des.designation_name,
                    des.department_id,
                    d.department_name,
                    0 AS vacancy_count
                 FROM hrms_positions p
                 LEFT JOIN hrms_designations des
                   ON des.id = p.designation_id AND des.brand_id = p.brand_id
                 LEFT JOIN hrms_departments d
                   ON d.id = des.department_id AND d.brand_id = p.brand_id
                 WHERE p.brand_id = ?
                   AND p.status = 'active'
                 ORDER BY d.department_name ASC, p.position_name ASC",
                array($brandId)
            );
        }

        return $this->base->queryAll(
            "SELECT
                p.id,
                p.position_code,
                p.position_name,
                p.designation_id,
                p.branch_id,
                p.status,
                des.designation_name,
                des.department_id,
                d.department_name,
                SUM(
                    CASE
                        WHEN s.control_status = 'active' AND a.id IS NULL THEN 1
                        ELSE 0
                    END
                ) AS vacancy_count
             FROM hrms_positions p
             LEFT JOIN hrms_designations des
               ON des.id = p.designation_id AND des.brand_id = p.brand_id
             LEFT JOIN hrms_departments d
               ON d.id = des.department_id AND d.brand_id = p.brand_id
             LEFT JOIN hrms_position_seats s
               ON s.position_id = p.id AND s.brand_id = p.brand_id
             LEFT JOIN hrms_employee_position_assignments a
               ON a.seat_id = s.id
              AND a.brand_id = s.brand_id
              AND a.status = 'active'
              AND a.is_primary = 1
             WHERE p.brand_id = ?
               AND p.status = 'active'
             GROUP BY
                p.id,
                p.position_code,
                p.position_name,
                p.designation_id,
                p.branch_id,
                p.status,
                des.designation_name,
                des.department_id,
                d.department_name
             ORDER BY d.department_name ASC, p.position_name ASC",
            array($brandId)
        );
    }

    private function movementHistory($brandId, int $limit): array
    {
        if (!$this->base->hasTable('hrms_audit_logs')) {
            return array();
        }

        $limit = max(1, min(250, (int) $limit));

        $rows = $this->base->queryAll(
            "SELECT
                a.id,
                a.record_id AS employee_id,
                a.user_id AS actor_employee_id,
                a.action_key,
                a.old_data,
                a.new_data,
                a.created_at,
                u.display_name AS employee_name,
                u.employee_code,
                actor.display_name AS actor_name
             FROM hrms_audit_logs a
             LEFT JOIN hrms_users u
               ON u.id = a.record_id AND u.brand_id = a.brand_id
             LEFT JOIN hrms_users actor
               ON actor.id = a.user_id AND actor.brand_id = a.brand_id
             WHERE a.brand_id = ?
               AND a.module_key = 'employees.movements'
               AND a.action_key LIKE 'employee.movement.%'
             ORDER BY a.id DESC
             LIMIT {$limit}",
            array($brandId)
        );

        $out = array();

        foreach ($rows as $row) {
            $old = $this->jsonArray($row['old_data'] ?? '');
            $new = $this->jsonArray($row['new_data'] ?? '');
            $type = (string) ($new['_movement']['type'] ?? '');

            if ($type === '') {
                $key = (string) ($row['action_key'] ?? '');
                $type = strpos($key, 'employee.movement.') === 0
                    ? substr($key, strlen('employee.movement.'))
                    : '';
            }

            $out[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'employee_id' => (int) ($row['employee_id'] ?? 0),
                'employee_name' => (string) ($row['employee_name'] ?? $new['display_name'] ?? 'Employee'),
                'employee_code' => (string) ($row['employee_code'] ?? $new['employee_code'] ?? ''),
                'movement_type' => $type,
                'movement_label' => (string) ($this->typeLabels()[$type] ?? $this->humanize($type)),
                'from_label' => $this->movementSideLabel($type, $old),
                'to_label' => $this->movementSideLabel($type, $new),
                'reason' => (string) ($new['_movement']['reason'] ?? ''),
                'effective_date' => (string) ($new['_movement']['effective_date'] ?? ''),
                'actor_name' => (string) ($row['actor_name'] ?? ''),
                'created_at' => (string) ($row['created_at'] ?? ''),
            );
        }

        return $out;
    }

    private function employeeSnapshot($brandId, int $employeeId): array
    {
        $row = $this->base->queryOne(
            "SELECT
                u.id,
                u.employee_code,
                u.display_name,
                u.work_email,
                u.branch_id,
                u.department_id,
                u.designation_id,
                u.employment_type,
                u.status,
                br.branch_name,
                d.department_name,
                des.designation_name
             FROM hrms_users u
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches br
               ON br.id = u.branch_id AND br.brand_id = u.brand_id
             LEFT JOIN hrms_departments d
               ON d.id = u.department_id AND d.brand_id = u.brand_id
             LEFT JOIN hrms_designations des
               ON des.id = u.designation_id AND des.brand_id = u.brand_id
             WHERE u.id = ?
               AND u.brand_id = ?
               AND u.user_type = 'employee'
             LIMIT 1",
            array($employeeId, $brandId)
        );

        if (empty($row['id'])) {
            return array();
        }

        $manager = $this->currentManager($brandId, $employeeId);
        $position = $this->currentPosition($brandId, $employeeId);

        $row['manager_user_id'] = (int) ($manager['manager_user_id'] ?? 0);
        $row['manager_name'] = (string) ($manager['manager_name'] ?? '');
        $row['position_id'] = (int) ($position['position_id'] ?? 0);
        $row['position_name'] = (string) ($position['position_name'] ?? '');
        $row['position_code'] = (string) ($position['position_code'] ?? '');
        $row['seat_id'] = (int) ($position['seat_id'] ?? 0);
        $row['seat_code'] = (string) ($position['seat_code'] ?? '');

        return $row;
    }

    private function currentManager($brandId, int $employeeId): array
    {
        if (!$this->base->hasTable('hrms_employee_job_assignments')) {
            return array('manager_user_id' => 0, 'manager_name' => '');
        }

        $row = $this->base->queryOne(
            "SELECT
                ja.reports_to_user_id AS manager_user_id,
                mgr.display_name AS manager_name
             FROM hrms_employee_job_assignments ja
             LEFT JOIN hrms_users mgr
               ON mgr.id = ja.reports_to_user_id AND mgr.brand_id = ja.brand_id
             WHERE ja.brand_id = ?
               AND ja.user_id = ?
               AND ja.status = 'active'
             ORDER BY ja.effective_from DESC, ja.id DESC
             LIMIT 1",
            array($brandId, $employeeId)
        );

        return array(
            'manager_user_id' => (int) ($row['manager_user_id'] ?? 0),
            'manager_name' => (string) ($row['manager_name'] ?? ''),
        );
    }

    private function currentPosition($brandId, int $employeeId): array
    {
        if (
            !$this->base->hasTable('hrms_employee_position_assignments')
            || !$this->base->hasTable('hrms_positions')
        ) {
            return array();
        }

        return $this->base->queryOne(
            "SELECT
                a.position_id,
                a.seat_id,
                p.position_name,
                p.position_code,
                s.seat_code
             FROM hrms_employee_position_assignments a
             INNER JOIN hrms_positions p
               ON p.id = a.position_id AND p.brand_id = a.brand_id
             LEFT JOIN hrms_position_seats s
               ON s.id = a.seat_id AND s.brand_id = a.brand_id
             WHERE a.brand_id = ?
               AND a.employee_id = ?
               AND a.status = 'active'
               AND a.is_primary = 1
             ORDER BY a.effective_from DESC, a.id DESC
             LIMIT 1",
            array($brandId, $employeeId)
        );
    }

    private function firstVacantSeat($brandId, int $positionId): array
    {
        return $this->base->queryOne(
            "SELECT s.id, s.seat_code
             FROM hrms_position_seats s
             LEFT JOIN hrms_employee_position_assignments a
               ON a.seat_id = s.id
              AND a.brand_id = s.brand_id
              AND a.status = 'active'
              AND a.is_primary = 1
             WHERE s.brand_id = ?
               AND s.position_id = ?
               AND s.control_status = 'active'
               AND a.id IS NULL
             ORDER BY s.id ASC
             LIMIT 1",
            array($brandId, $positionId)
        );
    }

    private function position($brandId, int $positionId): array
    {
        if (!$this->base->hasTable('hrms_positions')) {
            return array();
        }

        return $this->base->queryOne(
            "SELECT
                p.id,
                p.position_code,
                p.position_name,
                p.designation_id,
                p.branch_id,
                p.org_unit_id,
                p.status,
                des.designation_name,
                des.department_id,
                d.department_name
             FROM hrms_positions p
             LEFT JOIN hrms_designations des
               ON des.id = p.designation_id AND des.brand_id = p.brand_id
             LEFT JOIN hrms_departments d
               ON d.id = des.department_id AND d.brand_id = p.brand_id
             WHERE p.id = ?
               AND p.brand_id = ?
               AND p.status = 'active'
             LIMIT 1",
            array($positionId, $brandId)
        );
    }

    private function designation($brandId, int $designationId): array
    {
        return $this->base->queryOne(
            "SELECT id, department_id, designation_name, designation_code, status
             FROM hrms_designations
             WHERE id = ?
               AND brand_id = ?
               AND status = 'active'
             LIMIT 1",
            array($designationId, $brandId)
        );
    }

    private function validateAssignmentRefs(
        $brandId,
        $branchId,
        int $departmentId,
        int $designationId
    ): array {
        $branch = $this->base->queryOne(
            "SELECT id FROM " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches WHERE id = ? AND brand_id = ? AND status = 'active' LIMIT 1",
            array($branchId, $brandId)
        );
        if (empty($branch['id'])) {
            return array('ok' => false, 'message' => 'Target branch is not active in the current company.');
        }

        $department = $this->base->queryOne(
            "SELECT id, branch_id
             FROM hrms_departments
             WHERE id = ? AND brand_id = ? AND status = 'active'
             LIMIT 1",
            array($departmentId, $brandId)
        );
        if (empty($department['id'])) {
            return array('ok' => false, 'message' => 'Target department is not active in the current company.');
        }

        $departmentBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($department['branch_id'] ?? '');
        $targetBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($branchId);
        if ($departmentBranch !== '' && $targetBranch !== '' && $departmentBranch !== $targetBranch) {
            return array('ok' => false, 'message' => 'Target department does not belong to the selected branch.');
        }

        $designation = $this->designation($brandId, $designationId);
        if (empty($designation['id'])) {
            return array('ok' => false, 'message' => 'Target designation is not active in the current company.');
        }

        $designationDepartment = (int) ($designation['department_id'] ?? 0);
        if ($designationDepartment > 0 && $designationDepartment !== $departmentId) {
            return array('ok' => false, 'message' => 'Target designation does not belong to the selected department.');
        }

        return array('ok' => true, 'message' => '');
    }

    private function updateEmployeeCore($brandId, int $employeeId, array $changes): bool
    {
        $allowed = array('branch_id', 'department_id', 'designation_id');
        $set = array();
        $params = array();

        foreach ($allowed as $field) {
            if (!array_key_exists($field, $changes)) {
                continue;
            }
            if ($field === 'branch_id') {
                $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($changes[$field]);
                $set[] = "`branch_id` = ?";
                $params[] = $branchId !== '' ? $branchId : null;
                $set[] = "`factor_branch_id` = ?";
                $params[] = $branchId !== '' ? $branchId : null;
                continue;
            }
            $set[] = "`{$field}` = ?";
            $params[] = (int) $changes[$field];
        }

        if (empty($set)) {
            return true;
        }

        $set[] = "`updated_at` = ?";
        $params[] = date('Y-m-d H:i:s');
        $params[] = $employeeId;
        $params[] = $brandId;

        return $this->base->executeStatementPublic(
            "UPDATE hrms_users
             SET " . implode(', ', $set) . "
             WHERE id = ?
               AND brand_id = ?
               AND user_type = 'employee'
             LIMIT 1",
            $params
        );
    }

    private function writeJobAssignment(
        $brandId,
        int $employeeId,
        string $movementType,
        array $snapshot,
        string $effectiveDate,
        string $reason,
        int $actorEmployeeId,
        int $sourceReferenceId = 0
    ): bool {
        if (!$this->base->hasTable('hrms_employee_job_assignments')) {
            return true;
        }

        $existing = $this->base->queryOne(
            "SELECT *
             FROM hrms_employee_job_assignments
             WHERE brand_id = ?
               AND user_id = ?
               AND status = 'active'
             ORDER BY effective_from DESC, id DESC
             LIMIT 1",
            array($brandId, $employeeId)
        );

        $changeType = 'correction';
        if ($movementType === 'promotion') {
            $changeType = 'promotion';
        } elseif ($movementType === 'transfer' || $movementType === 'department_change') {
            $changeType = 'transfer';
        }

        $data = array(
            'branch_id' => (($movementBranchId = \App\Services\HRMS\FactorOrganizationKey::id($snapshot['branch_id'] ?? '')) !== '') ? $movementBranchId : null,
            'department_id' => (int) ($snapshot['department_id'] ?? 0) > 0 ? (int) $snapshot['department_id'] : null,
            'designation_id' => (int) ($snapshot['designation_id'] ?? 0) > 0 ? (int) $snapshot['designation_id'] : null,
            'reports_to_user_id' => (int) ($snapshot['manager_user_id'] ?? 0) > 0 ? (int) $snapshot['manager_user_id'] : null,
            'change_type' => $changeType,
            'source_module' => 'employee_master.' . $movementType,
            'source_reference_id' => $sourceReferenceId > 0 ? $sourceReferenceId : null,
            'change_note' => $reason,
            'status' => 'active',
            'updated_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
            'updated_at' => date('Y-m-d H:i:s'),
        );

        if (!empty($existing['id']) && (string) ($existing['effective_from'] ?? '') === $effectiveDate) {
            return $this->base->executeStatementPublic(
                "UPDATE hrms_employee_job_assignments
                 SET branch_id = ?,
                     department_id = ?,
                     designation_id = ?,
                     reports_to_user_id = ?,
                     change_type = ?,
                     source_module = ?,
                     source_reference_id = ?,
                     change_note = ?,
                     status = 'active',
                     updated_by_user_id = ?,
                     updated_at = ?
                 WHERE id = ?
                   AND brand_id = ?
                 LIMIT 1",
                array(
                    $data['branch_id'],
                    $data['department_id'],
                    $data['designation_id'],
                    $data['reports_to_user_id'],
                    $data['change_type'],
                    $data['source_module'],
                    $data['source_reference_id'],
                    $data['change_note'],
                    $data['updated_by_user_id'],
                    $data['updated_at'],
                    (int) $existing['id'],
                    $brandId,
                )
            );
        }

        if (!empty($existing['id'])) {
            $endDate = date('Y-m-d', strtotime($effectiveDate . ' -1 day'));

            $ended = $this->base->executeStatementPublic(
                "UPDATE hrms_employee_job_assignments
                 SET status = 'inactive',
                     effective_to = ?,
                     updated_by_user_id = ?,
                     updated_at = ?
                 WHERE brand_id = ?
                   AND user_id = ?
                   AND status = 'active'",
                array(
                    $endDate,
                    $actorEmployeeId > 0 ? $actorEmployeeId : null,
                    date('Y-m-d H:i:s'),
                    $brandId,
                    $employeeId,
                )
            );

            if (!$ended) {
                return false;
            }
        }

        $id = $this->base->insertRowPublic('hrms_employee_job_assignments', array(
            'brand_id' => $brandId,
            'user_id' => $employeeId,
            'branch_id' => $data['branch_id'],
            'department_id' => $data['department_id'],
            'designation_id' => $data['designation_id'],
            'reports_to_user_id' => $data['reports_to_user_id'],
            'effective_from' => $effectiveDate,
            'effective_to' => null,
            'change_type' => $data['change_type'],
            'source_module' => $data['source_module'],
            'source_reference_id' => $data['source_reference_id'],
            'change_note' => $data['change_note'],
            'status' => 'active',
            'created_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
            'updated_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
            'created_at' => date('Y-m-d H:i:s'),
        ));

        return $id > 0;
    }

    private function writeMovementAudit(
        $brandId,
        int $employeeId,
        string $movementType,
        array $before,
        array $after,
        string $effectiveDate,
        string $reason,
        int $actorEmployeeId
    ): int {
        $before = $this->auditSnapshot($before);
        $after = $this->auditSnapshot($after);

        $meta = array(
            'type' => $movementType,
            'effective_date' => $effectiveDate,
            'reason' => $reason,
        );

        $before['_movement'] = $meta;
        $after['_movement'] = $meta;

        return $this->base->insertRowPublic('hrms_audit_logs', array(
            'brand_id' => $brandId,
            'branch_id' => (($auditBranchId = \App\Services\HRMS\FactorOrganizationKey::id($after['branch_id'] ?? '')) !== '') ? $auditBranchId : null,
            'user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
            'action_key' => 'employee.movement.' . $movementType,
            'module_key' => 'employees.movements',
            'record_table' => 'hrms_users',
            'record_id' => $employeeId,
            'old_data' => json_encode($before, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'new_data' => json_encode($after, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    private function auditSnapshot(array $row): array
    {
        return array(
            'employee_id' => (int) ($row['id'] ?? 0),
            'employee_code' => (string) ($row['employee_code'] ?? ''),
            'display_name' => (string) ($row['display_name'] ?? ''),
            'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($row['branch_id'] ?? ''),
            'branch_name' => (string) ($row['branch_name'] ?? ''),
            'department_id' => (int) ($row['department_id'] ?? 0),
            'department_name' => (string) ($row['department_name'] ?? ''),
            'designation_id' => (int) ($row['designation_id'] ?? 0),
            'designation_name' => (string) ($row['designation_name'] ?? ''),
            'manager_user_id' => (int) ($row['manager_user_id'] ?? 0),
            'manager_name' => (string) ($row['manager_name'] ?? ''),
            'position_id' => (int) ($row['position_id'] ?? 0),
            'position_name' => (string) ($row['position_name'] ?? ''),
            'position_code' => (string) ($row['position_code'] ?? ''),
            'seat_id' => (int) ($row['seat_id'] ?? 0),
            'seat_code' => (string) ($row['seat_code'] ?? ''),
            'employment_type' => (string) ($row['employment_type'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
        );
    }

    private function movementSideLabel(string $type, array $row): string
    {
        if ($type === 'manager_change') {
            return $this->nonEmpty((string) ($row['manager_name'] ?? ''), 'No reporting manager');
        }

        if ($type === 'promotion') {
            return $this->nonEmpty((string) ($row['designation_name'] ?? ''), 'No designation');
        }

        if ($type === 'department_change') {
            $parts = array(
                (string) ($row['department_name'] ?? ''),
                (string) ($row['designation_name'] ?? ''),
            );
            return $this->joinNonEmpty($parts);
        }

        if ($type === 'position_designation_change') {
            $parts = array(
                (string) ($row['position_name'] ?? ''),
                (string) ($row['designation_name'] ?? ''),
            );
            return $this->joinNonEmpty($parts);
        }

        $parts = array(
            (string) ($row['branch_name'] ?? ''),
            (string) ($row['department_name'] ?? ''),
            (string) ($row['designation_name'] ?? ''),
        );

        return $this->joinNonEmpty($parts);
    }

    private function hasActualCoreChange(array $before, array $changes): bool
    {
        foreach ($changes as $field => $value) {
            if ((int) ($before[$field] ?? 0) !== (int) $value) {
                return true;
            }
        }
        return false;
    }

    private function jsonArray($value): array
    {
        if (is_array($value)) {
            return $value;
        }

        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : array();
    }

    private function humanize(string $value): string
    {
        return ucwords(str_replace(array('_', '-'), ' ', $value));
    }

    private function nonEmpty(string $value, string $fallback): string
    {
        $value = trim($value);
        return $value !== '' ? $value : $fallback;
    }

    private function joinNonEmpty(array $parts): string
    {
        $out = array();

        foreach ($parts as $part) {
            $part = trim((string) $part);
            if ($part !== '') {
                $out[] = $part;
            }
        }

        return !empty($out) ? implode(' · ', $out) : 'Not assigned';
    }

    private function validDate(string $value): bool
    {
        $date = \DateTime::createFromFormat('Y-m-d', $value);
        return $date instanceof \DateTime && $date->format('Y-m-d') === $value;
    }

    private function emptyWorkspace(): array
    {
        return array(
            'employees' => array(),
            'branches' => array(),
            'departments' => array(),
            'designations' => array(),
            'positions' => array(),
            'history' => array(),
            'summary' => array(
                'total' => 0,
                'transfers' => 0,
                'promotions' => 0,
                'manager_changes' => 0,
            ),
            'allowed_types' => $this->allowedTypes(),
            'type_labels' => $this->typeLabels(),
            'capabilities' => array(
                'manager_change' => false,
                'position_change' => false,
                'scheduled_movements' => false,
            ),
        );
    }

    private function fail(string $message): array
    {
        return array(
            'success' => false,
            'message' => $message,
        );
    }
}
