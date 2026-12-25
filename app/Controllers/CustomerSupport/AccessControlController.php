<?php

namespace App\Controllers\CustomerSupport;

/**
 * Access Control page selection. PHP 7.4.33 compatible.
 */
class AccessControlController extends CustomerSupportBaseController
{
    /**
     * @return mixed
     */
    public function index()
    {
        return redirect()->to(site_url('customer-support/access-control/support-users'));
    }

    /**
     * @return mixed
     */
    public function supportUsers()
    {
        if (!$this->canOpenAccess()) {
            return $this->denyInternalCustomerSupportAccess('dashboard', 'dashboard.view');
        }

        return $this->showStaffPage('access-control', 'Access Control', '', array(
            'json' => 'customer-support/api/access-control/support-users'
        ));
    }

    /**
     * @return mixed
     */
    public function roleMatrix()
    {
        if (!$this->canOpenAccess()) {
            return $this->denyInternalCustomerSupportAccess('dashboard', 'dashboard.view');
        }

        return $this->showStaffPage('access-control', 'Access Control', '', array(
            'json' => 'customer-support/api/access-control/role-matrix'
        ));
    }

    /**
     * @return mixed
     */
    public function employeeDirectory()
    {
        if (!$this->canOpenAccess()) {
            return $this->denyInternalCustomerSupportAccess('dashboard', 'dashboard.view');
        }

        return $this->showStaffPage('employee-directory', 'Employee Directory', '', array(
            'json' => 'customer-support/api/access-control/employee-directory'
        ));
    }

    /**
     * @return mixed
     */
    public function rolesPermissions()
    {
        if (!$this->canOpenAccess()) {
            return $this->denyInternalCustomerSupportAccess('dashboard', 'dashboard.view');
        }

        return $this->showStaffPage('roles-permissions', 'Roles & Permissions', '', array(
            'json' => 'customer-support/api/access-control/roles-permissions'
        ));
    }

    /**
     * @return bool
     */
    protected function canOpenAccess()
    {
        return $this->canCustomerSupport('employee.view')
            || $this->canCustomerSupport('employee.invite')
            || $this->canCustomerSupport('employee.grant')
            || $this->canCustomerSupport('role.view')
            || $this->canCustomerSupport('role.manage')
            || $this->canCustomerSupport('permission.manage')
            || $this->canCustomerSupport('permission.view');
    }
}
