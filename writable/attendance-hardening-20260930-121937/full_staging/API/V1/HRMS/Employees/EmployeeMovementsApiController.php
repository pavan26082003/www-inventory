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
            return $this->hrmsJsonSuccess(
                $this->movementService->getWorkspaceData($this->requireBrandId()),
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
}
