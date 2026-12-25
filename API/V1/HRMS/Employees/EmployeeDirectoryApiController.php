<?php

namespace Api\V1\HRMS\Employees;

use App\Services\HRMS\Employees\EmployeeProfileService;

/**
 * Employee Directory HTTP surface (list/details/create/update/verify).
 * Shared identity reads use ERP via EmployeeIdentityResolver — not Factor per row.
 * Factor remains for verify/sync and factor-assets endpoints only.
 * PHP 7.4 compatible.
 */
class EmployeeDirectoryApiController extends EmployeeBaseApiController
{
    /** @var EmployeeProfileService */
    protected $profileService;

    public function __construct()
    {
        parent::__construct();
        $this->profileService = new EmployeeProfileService($this->employeeModel, $this->identityResolver);
    }

    public function employee_list()
    {
        return $this->page('employee-list');
    }

    public function employee_details()
    {
        return $this->page('employee-details');
    }

    public function page($page = 'employee-list')
    {
        $guard = $this->guardEmployeeIntent('directory.view');
        if ($guard) {
            return $guard;
        }

        $brandId = $this->requireBrandId();
        $viewData = $this->getHrmsBaseViewData(array(
            'page_title' => ucwords(str_replace('-', ' ', (string) $page)),
            'active_page' => $page,
            'module_key' => 'employees',
        ));

        if ($page === 'employee-list') {
            $viewData = array_merge($viewData, $this->employeeModel->getEmployeeListPageData($brandId));
        } elseif ($page === 'employee-details') {
            $employeeId = (int) ($this->request->getGet('employee_id') ?? ($this->request->getGet('id') ?? 0));
            if ($employeeId > 0) {
                $pack = $this->identityResolver->assertEmployeeInBrand($brandId, $employeeId);
                if (empty($pack['found'])) {
                    return $this->hrmsHtmlError('Employee not found in the current brand.', 404);
                }
            }
            $viewData = array_merge($viewData, $this->employeeModel->getEmployeeDetailsPageData($brandId, $employeeId));
            if ($employeeId > 0) {
                $canonical = $this->profileService->getCanonicalIdentity($brandId, $employeeId);
                $viewData['canonical_identity'] = $canonical;
            }
        }

        return $this->renderHrmsPartial($page, $viewData);
    }

    public function employees_data()
    {
        $guard = $this->guardEmployeeIntent('directory.view');
        if ($guard) {
            return $guard;
        }

        $brandId = $this->requireBrandId();
        $filters = $this->directoryFilters();
        $rows = $this->employeeModel->getEmployeesForList($brandId, $filters);

        // Enrich with ERP canonical identity fields without Factor DB per-row queries.
        $enriched = array();
        foreach ((array) $rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $employeeId = (int) ($row['id'] ?? ($row['employee_id'] ?? 0));
            $erpUserId = (int) ($row['external_user_id'] ?? ($row['erp_user_id'] ?? 0));
            $row['employee_id'] = $employeeId;
            $row['erp_user_id'] = $erpUserId;
            $enriched[] = $row;
        }

        return $this->hrmsJsonSuccess(array(
            'employees' => $enriched,
            'summary' => $this->employeeModel->getEmployeeSummary($brandId),
            'filters' => $filters,
        ), 'Employees loaded.');
    }

    public function create()
    {
        $guard = $this->guardEmployeeIntent('directory.create');
        if ($guard) {
            return $guard;
        }

        try {
            $brandId = $this->requireBrandId();
            $actorId = (int) $this->getHrmsUserId();
            $data = method_exists($this, 'getRequestData') ? $this->getRequestData() : (array) $this->request->getPost();
            $result = $this->profileService->createEmployee($brandId, $data, $actorId);
            if (empty($result['success'])) {
                return $this->respondEmployeeFailure((string) $result['message'], 422, 'employee-list');
            }
            return $this->respondEmployeeSuccess(array(
                'employee_id' => (int) $result['employee_id'],
                'erp_user_id' => (int) $result['erp_user_id'],
                'factor_user_id' => (int) ($result['factor_user_id'] ?? 0),
                'created' => !empty($result['created']),
            ), (string) $result['message'], 'employee-list');
        } catch (\Throwable $e) {
            log_message('error', 'EmployeeDirectory create failed: ' . $e->getMessage());
            return $this->respondEmployeeFailure('Unable to create employee.', 500, 'employee-list');
        }
    }

    public function storeEmployee()
    {
        return $this->create();
    }

    public function updateEmployee($employeeId = 0)
    {
        return $this->update($employeeId);
    }

    public function update($employeeId = 0)
    {
        $guard = $this->guardEmployeeIntent('directory.update');
        if ($guard) {
            return $guard;
        }

        try {
            $brandId = $this->requireBrandId();
            $data = method_exists($this, 'getRequestData') ? $this->getRequestData() : (array) $this->request->getPost();
            $employeeId = (int) $employeeId;
            if ($employeeId <= 0) {
                $employeeId = $this->postedId($data, array('id', 'employee_id', 'user_id'));
            }
            $pack = $this->requireEmployeeInBrand($employeeId);
            if (!is_array($pack) || empty($pack['found'])) {
                return $pack;
            }

            $result = $this->profileService->updateEmployee($brandId, $employeeId, $data, (int) $this->getHrmsUserId());
            if (empty($result['success'])) {
                return $this->respondEmployeeFailure((string) $result['message'], 422, 'employee-details');
            }
            return $this->respondEmployeeSuccess(array(
                'employee_id' => (int) $result['employee_id'],
                'erp_user_id' => (int) $result['erp_user_id'],
            ), (string) $result['message'], 'employee-details');
        } catch (\Throwable $e) {
            log_message('error', 'EmployeeDirectory update failed: ' . $e->getMessage());
            return $this->respondEmployeeFailure('Unable to update employee.', 500, 'employee-details');
        }
    }

    public function updateLifecycle($employeeId = 0)
    {
        $guard = $this->guardEmployeeIntent('lifecycle.update');
        if ($guard) {
            return $guard;
        }

        try {
            $brandId = $this->requireBrandId();
            $data = method_exists($this, 'getRequestData') ? $this->getRequestData() : (array) $this->request->getPost();
            $employeeId = (int) $employeeId;
            if ($employeeId <= 0) {
                $employeeId = $this->postedId($data, array('id', 'employee_id', 'user_id'));
            }
            $pack = $this->requireEmployeeInBrand($employeeId);
            if (!is_array($pack) || empty($pack['found'])) {
                return $pack;
            }

            $result = $this->profileService->updateLifecycle($brandId, $employeeId, $data, (int) $this->getHrmsUserId());
            if (empty($result['success'])) {
                return $this->respondEmployeeFailure((string) $result['message'], 422, 'employee-details');
            }
            return $this->respondEmployeeSuccess(array(
                'employee_id' => (int) $result['employee_id'],
                'erp_user_id' => (int) ($result['erp_user_id'] ?? 0),
            ), (string) $result['message'], 'employee-details');
        } catch (\Throwable $e) {
            log_message('error', 'EmployeeDirectory lifecycle failed: ' . $e->getMessage());
            return $this->respondEmployeeFailure('Unable to update employee lifecycle.', 500, 'employee-details');
        }
    }

    public function verifyEfactorUser()
    {
        $guard = $this->guardEmployeeIntent('identity.verify');
        if ($guard) {
            return $guard;
        }

        try {
            $data = method_exists($this, 'getRequestData') ? $this->getRequestData() : (array) $this->request->getPost();
            $employeeId = $this->postedId($data, array('id', 'employee_id', 'user_id'));
            $result = $this->profileService->verifyEfactorUser($this->requireBrandId(), $data, $employeeId);

            if (empty($result['found'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'No matching eFactor user found.'), 404);
            }
            if (!empty($result['duplicate'])) {
                return $this->hrmsJsonError('This eFactor user is already linked to another employee.', 409, $result);
            }
            if (empty($result['usable'])) {
                return $this->hrmsJsonError('The matched eFactor user is not active for login.', 422, $result);
            }
            return $this->hrmsJsonSuccess($result, 'eFactor user verified.');
        } catch (\Throwable $e) {
            log_message('error', 'EmployeeDirectory verifyEfactor failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to verify eFactor user.', 500);
        }
    }
}
