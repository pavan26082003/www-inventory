<?php

namespace App\Services\HRMS\Employees;

/**
 * Employee-master movements only:
 * promotion, transfer, position/designation change, manager change,
 * employment status change, temporary assignment.
 *
 * Does NOT own Exit Management or Onboarding workflows.
 * Does NOT auto-process appraisal action requests
 * (employee_promotion / employee_transfer / employee_confirmation).
 * PHP 7.4 compatible.
 */
class EmployeeMovementService
{
    /** @var EmployeeProfileService */
    protected $profiles;

    /** @var EmployeeIdentityResolver */
    protected $identity;

    public function __construct(?EmployeeProfileService $profiles = null, ?EmployeeIdentityResolver $identity = null)
    {
        $this->profiles = $profiles !== null ? $profiles : new EmployeeProfileService();
        $this->identity = $identity !== null ? $identity : new EmployeeIdentityResolver();
    }

    /**
     * Allowed movement types for Employee Master.
     *
     * @return array
     */
    public function allowedTypes(): array
    {
        return array(
            'promotion',
            'transfer',
            'position_change',
            // manager_change intentionally excluded until Organization/Position reporting lines exist.
            'employment_status_change',
            'temporary_assignment',
        );
    }

    /**
     * Types that are recognized but not yet supported (must not mutate / must not fake success).
     *
     * @return array
     */
    public function unsupportedTypes(): array
    {
        return array(
            'manager_change',
        );
    }

    /**
     * Apply a master movement via lifecycle/assignment fields.
     * Does not invoke Exit/Onboarding or appraisal action processors.
     *
     * @param array $payload
     * @return array{success:bool,employee_id:int,message:string,movement_type:string}
     */
    public function applyMovement($brandId, int $employeeId, string $movementType, array $payload, int $actorEmployeeId = 0): array
    {
        $movementType = strtolower(trim($movementType));

        if (in_array($movementType, $this->unsupportedTypes(), true)) {
            return array(
                'success' => false,
                'employee_id' => (int) $employeeId,
                'movement_type' => $movementType,
                'unsupported' => true,
                'message' => 'Manager change is not supported yet. Reporting lines will be owned by Organization/Position architecture; no manager_user_id was written.',
                'appraisal_action_requests_touched' => false,
            );
        }

        if (!in_array($movementType, $this->allowedTypes(), true)) {
            return array(
                'success' => false,
                'employee_id' => (int) $employeeId,
                'movement_type' => $movementType,
                'message' => 'Unsupported employee movement type.',
                'appraisal_action_requests_touched' => false,
            );
        }

        $check = $this->identity->assertEmployeeInBrand($brandId, $employeeId);
        if (empty($check['found'])) {
            return array(
                'success' => false,
                'employee_id' => (int) $employeeId,
                'movement_type' => $movementType,
                'message' => (string) ($check['message'] ?? 'Employee not found in the current brand.'),
                'appraisal_action_requests_touched' => false,
            );
        }

        // Map movement to existing lifecycle/assignment fields only.
        // Never accept manager_user_id as a temporary shortcut onto hrms_users.
        $data = array();
        foreach (array('branch_id', 'department_id', 'designation_id', 'employment_type', 'employment_stage', 'status', 'probation_end_date', 'confirmation_date', 'contract_end_date') as $field) {
            if (array_key_exists($field, $payload)) {
                $data[$field] = $payload[$field];
            }
        }
        if ($movementType === 'temporary_assignment' && array_key_exists('temporary_until', $payload)) {
            $data['contract_end_date'] = $payload['temporary_until'];
        }

        $org = $this->identity->assertOrgRefsInBrand($brandId, $data);
        if (empty($org['ok'])) {
            return array(
                'success' => false,
                'employee_id' => $employeeId,
                'movement_type' => $movementType,
                'message' => (string) ($org['message'] ?? 'Organization reference is invalid for the current brand.'),
                'appraisal_action_requests_touched' => false,
            );
        }

        if (empty($data)) {
            return array(
                'success' => false,
                'employee_id' => $employeeId,
                'movement_type' => $movementType,
                'message' => 'No movement fields provided.',
                'appraisal_action_requests_touched' => false,
            );
        }

        $result = $this->profiles->updateLifecycle($brandId, $employeeId, $data, $actorEmployeeId);
        return array(
            'success' => !empty($result['success']),
            'employee_id' => (int) ($result['employee_id'] ?? $employeeId),
            'erp_user_id' => (int) ($result['erp_user_id'] ?? $check['erp_user_id']),
            'movement_type' => $movementType,
            'message' => (string) ($result['message'] ?? 'Movement failed.'),
            // Explicit: appraisal action queues are not processed here.
            'appraisal_action_requests_touched' => false,
        );
    }
}