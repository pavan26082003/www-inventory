<?php

namespace Api\V1\HRMS\Employees;

use App\Services\HRMS\Employees\SimpleEmployeeMovementService;

/**
 * Employee Master V1 - Simple Employee Movements controller.
 *
 * Existing route contract is preserved:
 * GET  hrms/admin/page/employee-movements
 * GET  hrms/admin/employees/movements/data
 * POST hrms/admin/employees/movements/apply
 *
 * PHP target: 7.4.33
 * CodeIgniter target: 4.1.1
 */
class EmployeeMovementsApiController extends EmployeeBaseApiController
{
    /** @var SimpleEmployeeMovementService */
    private $movementService;

    public function __construct()
    {
        parent::__construct();
        $this->movementService = new SimpleEmployeeMovementService();
    }

    public function page()
    {
        $manageGuard = $this->guardEmployeeIntent('movements.manage');
        $canManage = $manageGuard === null;

        if (!$canManage) {
            $viewGuard = $this->guardEmployeeIntent('directory.view');
            if ($viewGuard) {
                return $viewGuard;
            }
        }

        try {
            $payload = $this->movementService->getWorkspaceData($this->requireBrandId());
            $payload['can_manage_movements'] = $canManage;
            $payload['apply_url'] = function_exists('site_url')
                ? site_url('hrms/admin/employees/movements/apply')
                : '/hrms/admin/employees/movements/apply';
            $payload['data_url'] = function_exists('site_url')
                ? site_url('hrms/admin/employees/movements/data')
                : '/hrms/admin/employees/movements/data';

            $viewData = $this->getHrmsBaseViewData(array_merge(
                $payload,
                array(
                    'page_title' => 'Employee Movements',
                    'active_page' => 'employee-movements',
                    'module_key' => 'employees',
                )
            ));

            return $this->renderHrmsPartial('employees/movements', $viewData);
        } catch (\Throwable $e) {
            log_message('error', 'Simple Employee Movements page failed: ' . $e->getMessage());
            return $this->hrmsHtmlError('Employee Movements could not be loaded.', 500);
        }
    }

    public function data()
    {
        $manageGuard = $this->guardEmployeeIntent('movements.manage');

        if ($manageGuard) {
            $viewGuard = $this->guardEmployeeIntent('directory.view');
            if ($viewGuard) {
                return $viewGuard;
            }
        }

        try {
            $payload = $this->movementService->getWorkspaceData($this->requireBrandId());
            $scope = $this->movementScope();
            if ($scope['mode'] === 'none') {
                return $this->hrmsJsonError('You do not have access to employee movement data.', 403);
            }
            $payload = $this->scopeWorkspacePayload($payload, $scope);

            return $this->hrmsJsonSuccess(
                $payload,
                'Employee Movements loaded.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'Simple Employee Movements data failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Employee Movements could not be loaded.', 500);
        }
    }

    public function apply()
    {
        $guard = $this->guardEmployeeIntent('movements.manage');
        if ($guard) {
            return $guard;
        }

        try {
            $data = $this->getRequestData();
            $employeeId = $this->postedId($data, array('employee_id', 'id', 'user_id'));

            $employee = $this->requireEmployeeInBrand($employeeId);
            if (!is_array($employee) || empty($employee['found'])) {
                return $employee;
            }

            $scope = $this->movementScope();
            if (!$this->canManageMovementTarget($employeeId, $scope)) {
                return $this->hrmsJsonError('You cannot change employment for employees outside your permitted scope.', 403);
            }

            $movementType = strtolower(trim((string) ($data['movement_type'] ?? '')));

            $result = $this->movementService->apply(
                $this->requireBrandId(),
                $employeeId,
                $movementType,
                $data,
                (int) $this->getHrmsUserId()
            );

            if (empty($result['success'])) {
                return $this->hrmsJsonError(
                    (string) ($result['message'] ?? 'Unable to apply employee movement.'),
                    422,
                    $result
                );
            }

            return $this->hrmsJsonSuccess(
                $result,
                (string) ($result['message'] ?? 'Employee movement applied.')
            );
        } catch (\Throwable $e) {
            log_message('error', 'Simple Employee Movements apply failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to apply employee movement.', 500);
        }
    }

    /**
     * Employee movement scope mirrors the simplified Employee Master record:
     * HR/Admin = all employees; managers = own department; employees = none.
     *
     * @return array{mode:string,department_id:int}
     */
    private function movementScope(): array
    {
        $context = method_exists($this, 'getHrmsContext') ? (array) $this->getHrmsContext() : array();
        $permissions = method_exists($this, 'getHrmsPermissions') ? (array) $this->getHrmsPermissions() : array();
        $roles = array_map('strtolower', array_map('strval', (array) ($context['role_keys'] ?? array())));
        $userType = strtolower((string) ($context['user_type'] ?? ''));
        $accessLevel = strtolower((string) ($context['erp_access_level'] ?? ($context['access_level'] ?? '')));

        if (
            in_array('*', $permissions, true)
            || in_array('factor_assets.manage', $permissions, true)
            || in_array($userType, array('brand_admin', 'hr', 'hr_admin'), true)
            || in_array($accessLevel, array('owner', 'admin', 'brand_admin', 'super_admin'), true)
            || (bool) array_intersect($roles, array('erp_owner', 'brand_admin', 'admin', 'super_admin', 'hrms_admin', 'hr_admin', 'hr', 'human_resources'))
        ) {
            return array('mode' => 'all', 'department_id' => 0);
        }

        if ((bool) array_intersect($roles, array('manager', 'department_manager', 'team_lead', 'supervisor'))) {
            $departmentId = (int) ($context['department_id'] ?? 0);
            return array(
                'mode' => $departmentId > 0 ? 'department' : 'none',
                'department_id' => $departmentId,
            );
        }

        return array('mode' => 'none', 'department_id' => 0);
    }

    private function canManageMovementTarget(int $employeeId, array $scope): bool
    {
        if (($scope['mode'] ?? '') === 'all') {
            return true;
        }
        if (($scope['mode'] ?? '') !== 'department') {
            return false;
        }

        $record = $this->employeeModel->getEmployeeDetailsRecord($this->requireBrandId(), $employeeId);
        return !empty($record)
            && (int) ($record['department_id'] ?? 0) > 0
            && (int) ($record['department_id'] ?? 0) === (int) ($scope['department_id'] ?? 0);
    }

    private function scopeWorkspacePayload(array $payload, array $scope): array
    {
        if (($scope['mode'] ?? '') === 'all') {
            return $payload;
        }

        $departmentId = (int) ($scope['department_id'] ?? 0);
        $allowedEmployeeIds = array();
        $employees = array();
        foreach ((array) ($payload['employees'] ?? array()) as $employee) {
            if ((int) ($employee['department_id'] ?? 0) !== $departmentId) {
                continue;
            }
            $employees[] = $employee;
            $id = (int) ($employee['id'] ?? 0);
            if ($id > 0) {
                $allowedEmployeeIds[$id] = true;
            }
        }
        $payload['employees'] = $employees;

        $history = array();
        foreach ((array) ($payload['history'] ?? array()) as $row) {
            if (isset($allowedEmployeeIds[(int) ($row['employee_id'] ?? 0)])) {
                $history[] = $row;
            }
        }
        $payload['history'] = $history;

        return $payload;
    }
}
