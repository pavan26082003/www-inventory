<?php

namespace Api\V1\customerSupport\Access;

/**
 * Access Control, support users and role matrix data. PHP 7.4.33 compatible.
 */
class AccessDataApiController extends \Api\V1\customerSupport\AccessControlController
{
    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function supportUsers()
    {
        return $this->payload('support-users');
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function roleMatrix()
    {
        return $this->payload('role-matrix');
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function rolesPermissions()
    {
        try {
            if (!$this->canCustomerSupport('role.view')
                && !$this->canCustomerSupport('role.manage')
                && !$this->canCustomerSupport('role.permission.manage')) {
                return $this->fail('You do not have permission to view roles and permissions.', 403);
            }
            $this->requireCustomerSupportBrandId();

            $filters = $this->peopleFiltersFromRequest();
            $filters['per_page'] = 100;
            $filters['page'] = 1;

            return $this->ok($this->service()->rolesPermissions($filters));
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0;

            return $this->fail(
                $denied ? 'You do not have permission to view roles and permissions.' : 'Unable to load roles and permissions.',
                $denied ? 403 : 500
            );
        }
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function employeeDirectory()
    {
        try {
            if (!$this->canCustomerSupport('employee.view')
                && !$this->canCustomerSupport('role.view')
                && !$this->canCustomerSupport('role.manage')
                && !$this->canCustomerSupport('role.permission.manage')) {
                return $this->fail('You do not have permission to view the employee directory.', 403);
            }
            $this->requireCustomerSupportBrandId();
            $entered = strtolower(trim((string) $this->request->getGet('entered')));
            $filters = array(
                'q' => trim((string) $this->request->getGet('q')),
                'brand_id' => trim((string) $this->request->getGet('brand_id')),
                'branch_id' => trim((string) $this->request->getGet('branch_id')),
                'entered' => in_array($entered, array('1', 'true', 'yes', 'on'), true),
                'role' => trim((string) $this->request->getGet('role')),
                'status' => trim((string) $this->request->getGet('status')),
                'page' => (int) $this->request->getGet('page'),
                'per_page' => (int) $this->request->getGet('per_page')
            );

            return $this->ok($this->service()->employeeDirectory($filters));
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0;

            return $this->fail(
                $denied ? 'You do not have permission to view the employee directory.' : 'Unable to load the employee directory.',
                $denied ? 403 : 500
            );
        }
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function inviteEmployee()
    {
        try {
            if (!$this->canCustomerSupport('employee.invite')
                && !$this->canCustomerSupport('employee.create')
                && !$this->canCustomerSupport('role.manage')) {
                return $this->fail('Access denied.', 403);
            }
            $sendInvitation = (string) $this->request->getPost('send_invitation');
            $result = $this->service()->inviteEmployee(
                (string) $this->request->getPost('display_name'),
                (string) $this->request->getPost('email'),
                array(
                    'phone' => (string) $this->request->getPost('phone'),
                    'department_name' => (string) $this->request->getPost('department_name'),
                    'designation_name' => (string) $this->request->getPost('designation_name'),
                    'brand_id' => trim((string) $this->request->getPost('brand_id')),
                    'branch_id' => trim((string) $this->request->getPost('branch_id')),
                    'branch_code' => trim((string) $this->request->getPost('branch_code')),
                    'role_id' => (int) $this->request->getPost('role_id'),
                    'send_invitation' => in_array(strtolower($sendInvitation), array('1', 'true', 'yes', 'on'), true)
                )
            );

            return $this->ok($result);
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0;

            return $this->fail($denied ? 'Access denied.' : $e->getMessage(), $denied ? 403 : 400);
        }
    }

    /**
     * Add verified existing Factor employee (Factor grant + local activation).
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function addExistingEmployee()
    {
        try {
            if (!$this->canCustomerSupport('employee.grant')
                && !$this->canCustomerSupport('employee.create')
                && !$this->canCustomerSupport('role.manage')) {
                return $this->fail('Access denied.', 403);
            }
            $confirm = strtolower(trim((string) $this->request->getPost('confirm_remote_grant')));
            if (!in_array($confirm, array('1', 'true', 'yes', 'on'), true)) {
                return $this->fail('Confirm remote Factor grant before continuing.', 400);
            }

            return $this->ok($this->service()->addExistingEmployee(array(
                'factor_user_id' => (int) $this->request->getPost('factor_user_id'),
                'email' => (string) $this->request->getPost('email'),
                'role_id' => (int) $this->request->getPost('role_id'),
                // Factor branch ids are BH… strings, never numeric CS ids.
                'brand_id' => trim((string) $this->request->getPost('brand_id')),
                'branch_id' => trim((string) $this->request->getPost('branch_id')),
                'branch_code' => trim((string) $this->request->getPost('branch_code')),
                'access_level' => strtolower(trim((string) $this->request->getPost('access_level'))),
                'designation_name' => (string) $this->request->getPost('designation_name'),
                'department_name' => (string) $this->request->getPost('department_name')
            )));
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0;

            return $this->fail($denied ? 'Access denied.' : $e->getMessage(), $denied ? 403 : 400);
        }
    }

    /**
     * Save a pending directory employee. Does not write Factor.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function savePendingEmployee()
    {
        try {
            if (!$this->canCustomerSupport('employee.create')
                && !$this->canCustomerSupport('employee.invite')
                && !$this->canCustomerSupport('role.manage')) {
                return $this->fail('Access denied.', 403);
            }
            return $this->ok($this->service()->savePendingEmployee(array(
                'factor_user_id' => (int) $this->request->getPost('factor_user_id'),
                'email' => (string) $this->request->getPost('email'),
                'display_name' => (string) $this->request->getPost('display_name'),
                'department_name' => (string) $this->request->getPost('department_name'),
                'designation_name' => (string) $this->request->getPost('designation_name')
            )));
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0;
            return $this->fail($denied ? 'Access denied.' : $e->getMessage(), $denied ? 403 : 400);
        }
    }

    /**
     * Update directory contact details. Roles are not changed.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function updateDirectoryEmployee()
    {
        try {
            if (!$this->canCustomerSupport('employee.create')
                && !$this->canCustomerSupport('employee.invite')
                && !$this->canCustomerSupport('role.manage')) {
                return $this->fail('Access denied.', 403);
            }
            $input = array('person_id' => (int) $this->request->getPost('person_id'));
            foreach (array('display_name', 'email', 'phone', 'department_name', 'designation_name') as $key) {
                $value = $this->request->getPost($key);
                if ($value !== null) {
                    $input[$key] = (string) $value;
                }
            }
            return $this->ok($this->service()->updateDirectoryEmployee($input));
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0;
            return $this->fail($denied ? 'Access denied.' : $e->getMessage(), $denied ? 403 : 400);
        }
    }

    /**
     * Turn local directory access off. Factor is not written. Roles are not changed.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function offboardDirectoryEmployee()
    {
        try {
            if (!$this->canCustomerSupport('permission.manage')) {
                return $this->fail('You do not have permission to delete employees. Owner/Admin access is required.', 403);
            }
            return $this->ok($this->service()->offboardDirectoryEmployee((int) $this->request->getPost('person_id')));
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0
                || strpos($e->getMessage(), 'You do not have permission') === 0;
            return $this->fail($denied ? $e->getMessage() : $e->getMessage(), $denied ? 403 : 400);
        }
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function cancelInvitation()
    {
        try {
            if (!$this->canCustomerSupport('employee.invite')
                && !$this->canCustomerSupport('employee.revoke')
                && !$this->canCustomerSupport('role.manage')) {
                return $this->fail('Access denied.', 403);
            }

            return $this->ok($this->service()->cancelInvitation((int) $this->request->getPost('invitation_id')));
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0;

            return $this->fail($denied ? 'Access denied.' : $e->getMessage(), $denied ? 403 : 400);
        }
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function verifyEmployee()
    {
        try {
            if (!$this->canCustomerSupport('employee.grant')
                && !$this->canCustomerSupport('employee.create')
                && !$this->canCustomerSupport('role.manage')) {
                return $this->fail('Access denied.', 403);
            }
            $lookupOnly = strtolower(trim((string) $this->request->getPost('lookup_only')));
            $result = $this->service()->verifyEmployee(
                (int) $this->request->getPost('factor_user_id'),
                (string) $this->request->getPost('email'),
                in_array($lookupOnly, array('1', 'true', 'yes', 'on'), true)
            );
            if (empty($result['found'])) {
                return $this->fail($result['message'], 404);
            }

            return $this->ok($result);
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0;

            return $this->fail($denied ? 'Access denied.' : $e->getMessage(), $denied ? 403 : 400);
        }
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function resendInvitation()
    {
        try {
            if (!$this->canCustomerSupport('employee.invite') && !$this->canCustomerSupport('role.manage')) {
                return $this->fail('Access denied.', 403);
            }
            return $this->ok($this->service()->resendInvitation((int) $this->request->getPost('invitation_id')));
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0;
            return $this->fail($denied ? 'Access denied.' : $e->getMessage(), $denied ? 403 : 400);
        }
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function refreshInvitation()
    {
        try {
            if (!$this->canCustomerSupport('employee.invite')
                && !$this->canCustomerSupport('employee.grant')
                && !$this->canCustomerSupport('role.manage')) {
                return $this->fail('Access denied.', 403);
            }
            return $this->ok($this->service()->refreshInvitation((int) $this->request->getPost('invitation_id')));
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0;
            return $this->fail($denied ? 'Access denied.' : $e->getMessage(), $denied ? 403 : 400);
        }
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function revokeLocalRole()
    {
        try {
            $this->requireCustomerSupportPermission('role.manage');
            return $this->ok($this->service()->revokeLocalRole((int) $this->request->getPost('user_role_id')));
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0;
            return $this->fail($denied ? 'Access denied.' : $e->getMessage(), $denied ? 403 : 400);
        }
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function assignLocalRole()
    {
        try {
            $this->requireCustomerSupportPermission('role.manage');
            $replace = in_array(
                strtolower(trim((string) $this->request->getPost('replace'))),
                array('1', 'true', 'yes', 'on'),
                true
            );
            if ($replace) {
                return $this->ok($this->service()->changeVerifiedLocalRole(
                    (int) $this->request->getPost('person_id'),
                    (int) $this->request->getPost('role_id'),
                    (int) $this->request->getPost('branch_id')
                ));
            }

            return $this->ok($this->service()->assignVerifiedLocalRole(
                (int) $this->request->getPost('person_id'),
                (int) $this->request->getPost('role_id'),
                (int) $this->request->getPost('branch_id')
            ));
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0;
            return $this->fail($denied ? 'Access denied.' : $e->getMessage(), $denied ? 403 : 400);
        }
    }

    /**
     * Replace the active primary role in one company/branch scope.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function changeLocalRole()
    {
        try {
            $this->requireCustomerSupportPermission('role.manage');
            return $this->ok($this->service()->changeVerifiedLocalRole(
                (int) $this->request->getPost('person_id'),
                (int) $this->request->getPost('role_id'),
                (int) $this->request->getPost('branch_id')
            ));
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0;
            return $this->fail($denied ? 'Access denied.' : $e->getMessage(), $denied ? 403 : 400);
        }
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function updateRole()
    {
        try {
            $this->requireCustomerSupportPermission('role.manage');
            return $this->ok($this->service()->updateCustomRole(
                (int) $this->request->getPost('role_id'),
                (string) $this->request->getPost('role_name'),
                (string) $this->request->getPost('description')
            ));
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0;
            return $this->fail($denied ? 'Access denied.' : $e->getMessage(), $denied ? 403 : 400);
        }
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function suspendRole()
    {
        try {
            $this->requireCustomerSupportPermission('role.manage');
            return $this->ok($this->service()->suspendRole((int) $this->request->getPost('role_id')));
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0;
            return $this->fail($denied ? 'Access denied.' : $e->getMessage(), $denied ? 403 : 400);
        }
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function reactivateRole()
    {
        try {
            $this->requireCustomerSupportPermission('role.manage');
            return $this->ok($this->service()->reactivateRole((int) $this->request->getPost('role_id')));
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0;
            return $this->fail($denied ? 'Access denied.' : $e->getMessage(), $denied ? 403 : 400);
        }
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function archiveRole()
    {
        try {
            $this->requireCustomerSupportPermission('role.manage');
            return $this->ok($this->service()->archiveRole((int) $this->request->getPost('role_id')));
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0;
            return $this->fail($denied ? 'Access denied.' : $e->getMessage(), $denied ? 403 : 400);
        }
    }

    /**
     * Assign a person to an authorized Factor branch reference.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function assignBranchAccess()
    {
        try {
            $this->requireCustomerSupportPermission('role.manage');
            $service = new \App\Services\CustomerSupport\BranchAdministrationService($this->authorizationService);
            $asAdmin = in_array(
                strtolower(trim((string) $this->request->getPost('as_branch_admin'))),
                array('1', 'true', 'yes', 'on'),
                true
            );

            return $this->ok($service->assignPersonBranch(
                (int) $this->request->getPost('person_id'),
                (int) $this->request->getPost('branch_id'),
                $asAdmin
            ));
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0;
            return $this->fail($denied ? 'Access denied.' : $e->getMessage(), $denied ? 403 : 400);
        }
    }

    /**
     * Remove a person from an authorized Factor branch reference.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function removeBranchAccess()
    {
        try {
            $this->requireCustomerSupportPermission('role.manage');
            $service = new \App\Services\CustomerSupport\BranchAdministrationService($this->authorizationService);

            return $this->ok($service->removePersonBranch(
                (int) $this->request->getPost('person_id'),
                (int) $this->request->getPost('branch_id')
            ));
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0;
            return $this->fail($denied ? 'Access denied.' : $e->getMessage(), $denied ? 403 : 400);
        }
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function savePermissionMatrix()
    {
        try {
            $this->requireCustomerSupportPermission('permission.manage');
            $keys = $this->request->getPost('permission_keys');
            if (!is_array($keys)) {
                $keys = explode(',', (string) $keys);
            }
            return $this->ok($this->service()->savePermissionMatrix((int) $this->request->getPost('role_id'), $keys));
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0;
            return $this->fail($denied ? 'Access denied.' : $e->getMessage(), $denied ? 403 : 400);
        }
    }

    /**
     * Attempt workspace Factor/ERP company map reconciliation via approved ERP API.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    public function reconcileOrganization()
    {
        try {
            $this->requireCustomerSupportPermission('permission.manage');
            $this->requireCustomerSupportBrandId();

            return $this->ok($this->service()->reconcileOrganizationMapping(
                (int) $this->request->getPost('factor_brand_id')
            ));
        } catch (\Throwable $e) {
            $denied = strpos($e->getMessage(), 'Access denied.') === 0;

            return $this->fail($denied ? 'Access denied.' : $e->getMessage(), $denied ? 403 : 400);
        }
    }

    /**
     * @param string $section
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function payload($section)
    {
        try {
            return $this->ok($this->pagePayload($section));
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support access data API failed: ' . $e->getMessage());
            $status = $e->getMessage() === 'Access denied.' ? 403 : 500;
            $message = $status === 403
                ? 'You do not have permission to view access control.'
                : 'Unable to load access control.';

            return $this->fail($message, $status);
        }
    }

    /**
     * @param array $data
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function ok(array $data)
    {
        return $this->response->setJSON(array(
            'success' => true,
            'data' => $data
        ));
    }

    /**
     * @param string $message
     * @param int $status
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function fail($message, $status)
    {
        return $this->response->setStatusCode((int) $status)->setJSON(array(
            'success' => false,
            'message' => (string) $message
        ));
    }
}
