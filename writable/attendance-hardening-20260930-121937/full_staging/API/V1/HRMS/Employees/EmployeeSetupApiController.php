<?php

namespace Api\V1\HRMS\Employees;

use App\Models\HRMS\HRMSEmployeeSetupModel;
use App\Services\HRMS\Employees\EmployeePermissionResolver;

/**
 * Employee Master V1 - Simple Setup workspace.
 *
 * Existing mutation routes stay on their current controllers so Recruitment
 * and other HRMS workflows are not redirected or rewritten.
 *
 * PHP target: 7.4.33
 * CodeIgniter target: 4.1.1
 */
class EmployeeSetupApiController extends EmployeeBaseApiController
{
    /** @var HRMSEmployeeSetupModel */
    private $setupModel;

    public function __construct()
    {
        parent::__construct();
        $this->setupModel = new HRMSEmployeeSetupModel();
    }

    public function page()
    {
        $guard = $this->guardEmployeeIntent('organization.view');
        if ($guard) {
            return $guard;
        }

        try {
            $payload = $this->buildPayload($this->requireBrandId());

            $viewData = $this->getHrmsBaseViewData(array_merge(
                $payload,
                array(
                    'page_title' => 'Employee Configuration',
                    'active_page' => 'employee-configuration',
                    'module_key' => 'employees',
                )
            ));

            return $this->renderHrmsPartial('employees/setup', $viewData);
        } catch (\Throwable $e) {
            log_message('error', 'Employee Setup V1 page failed: ' . $e->getMessage());
            return $this->hrmsHtmlError('Employee Configuration could not be loaded.', 500);
        }
    }

    public function data()
    {
        $guard = $this->guardEmployeeIntent('organization.view');
        if ($guard) {
            return $guard;
        }

        try {
            return $this->hrmsJsonSuccess(
                $this->buildPayload($this->requireBrandId()),
                'Employee Setup loaded.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'Employee Setup V1 data failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Employee Configuration could not be loaded.', 500);
        }
    }

    private function buildPayload(int $brandId): array
    {
        $payload = $this->setupModel->getSetupPageData($brandId);
        $permissions = method_exists($this, 'getHrmsPermissions')
            ? (array) $this->getHrmsPermissions()
            : array();

        $wildcard = in_array('*', $permissions, true);

        $payload['setup_permissions'] = array(
            'can_manage_departments' => EmployeePermissionResolver::can($permissions, 'setup.departments.manage'),
            'can_manage_designations' => EmployeePermissionResolver::can($permissions, 'setup.designations.manage'),
            'can_manage_workforce' => EmployeePermissionResolver::can($permissions, 'workforce.manage'),
            'can_manage_organization' => EmployeePermissionResolver::can($permissions, 'organization.manage'),
            'can_manage_attendance_profiles' => $wildcard || in_array('organization_rules.manage', $permissions, true),
        );

        return $payload;
    }
}
