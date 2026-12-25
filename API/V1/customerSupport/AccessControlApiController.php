<?php

namespace Api\V1\customerSupport;

/**
 * Session or portal action controller.
 * URLs and permissions stay on the existing Customer Support routes.
 * PHP 7.4.33 compatible.
 */
class AccessControlApiController extends AccessControlController
{

    public function bootstrapOwner()
    {
        try {
            $this->requireCustomerSupportBrandId();
            $this->service()->bootstrapOwner();

            return redirect()
                ->to(site_url('customer-support/access-control/support-users'))
                ->with('customer_support_success', 'Current E-Factor user was linked and assigned the Owner role. RBAC enforcement is now active.');

        } catch (\Throwable $e) {
            return redirect()
                ->to(site_url('customer-support/access-control/support-users'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function createRole()
    {
        $wantsJson = $this->wantsJsonResponse();

        try {
            $this->requireCustomerSupportBrandId();
            $this->requireCustomerSupportPermission('role.manage');

            $name = trim((string) $this->request->getPost('role_name'));
            $description = trim((string) $this->request->getPost('description'));

            $roleId = $this->service()->createCustomRole(
                $name,
                $description
            );

            if ($wantsJson) {
                $role = $this->service()->getRoleByIdForUi((int) $roleId);

                return $this->response->setJSON(array(
                    'success' => true,
                    'message' => 'Internal support role created successfully.',
                    'data' => array(
                        'role_id' => (int) $roleId,
                        'role' => $role
                    )
                ));
            }

            return redirect()
                ->to($this->roleMatrixUrl($roleId))
                ->with('customer_support_success', 'Internal support role created successfully.');

        } catch (\Throwable $e) {
            if ($wantsJson) {
                $denied = strpos($e->getMessage(), 'Access denied.') === 0;

                return $this->response->setStatusCode($denied ? 403 : 400)->setJSON(array(
                    'success' => false,
                    'message' => $e->getMessage()
                ));
            }

            return redirect()
                ->to($this->roleMatrixUrl())
                ->with('customer_support_error', $e->getMessage());
        }
    }

    /**
     * @return bool
     */
    protected function wantsJsonResponse()
    {
        $accept = strtolower((string) $this->request->getHeaderLine('Accept'));
        if (strpos($accept, 'application/json') !== false) {
            return true;
        }

        $requested = strtolower((string) $this->request->getHeaderLine('X-Requested-With'));

        return $requested === 'xmlhttprequest';
    }

    public function updateRole($roleId)
    {
        try {
            $this->requireCustomerSupportBrandId();
            $this->requireCustomerSupportPermission('role.manage');

            $name = trim((string) $this->request->getPost('role_name'));
            $description = trim((string) $this->request->getPost('description'));

            $this->service()->updateCustomRole(
                (int) $roleId,
                $name,
                $description
            );

            return redirect()
                ->to($this->roleMatrixUrl($roleId))
                ->with('customer_support_success', 'Custom role updated.');

        } catch (\Throwable $e) {
            return redirect()
                ->to($this->roleMatrixUrl((int) $roleId))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function deleteRole($roleId)
    {
        try {
            $this->requireCustomerSupportBrandId();
            $this->requireCustomerSupportPermission('role.manage');

            $this->service()->deactivateCustomRole((int) $roleId);

            return redirect()
                ->to($this->roleMatrixUrl())
                ->with('customer_support_success', 'Custom role deactivated.');

        } catch (\Throwable $e) {
            return redirect()
                ->to($this->roleMatrixUrl((int) $roleId))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function grantAccess()
    {
        try {
            $this->requireCustomerSupportBrandId();
            $this->requireCustomerSupportPermission('role.manage');

            $result = $this->service()->grantAccess(array(
                'factor_user_id' => (int) $this->request->getPost('factor_user_id'),
                'role_id' => (int) $this->request->getPost('role_id'),
                'team_id' => (int) $this->request->getPost('team_id'),
                'assignment_enabled' => (int) $this->request->getPost('assignment_enabled') === 1
            ));

            $name = isset($result['employee']['display_name'])
                ? trim((string) $result['employee']['display_name'])
                : 'Employee';
            $roleName = isset($result['assignment']['role_name'])
                ? trim((string) $result['assignment']['role_name'])
                : 'application role';

            return redirect()
                ->to($this->accessControlReturnUrl('efactor-employees'))
                ->with(
                    'customer_support_success',
                    $name . ' was granted Customer Support access as ' . $roleName . '.'
                );

        } catch (\Throwable $e) {
            return redirect()
                ->to($this->accessControlReturnUrl('efactor-employees'))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function assignRole()
    {
        try {
            $this->requireCustomerSupportBrandId();
            $this->requireCustomerSupportPermission('role.manage');

            $personId = (int) $this->request->getPost('person_id');
            $roleId = (int) $this->request->getPost('role_id');
            $branchId = (int) $this->request->getPost('branch_id');

            $assignment = $this->service()->assignRole($personId, $roleId, $branchId);

            $personName = isset($assignment['display_name'])
                ? trim((string) $assignment['display_name'])
                : 'Person';

            $roleName = isset($assignment['role_name'])
                ? trim((string) $assignment['role_name'])
                : 'role';

            return redirect()
                ->to(
                    $this->accessControlReturnUrl(
                        'person-' . (int) $personId
                    )
                )
                ->with(
                    'customer_support_success',
                    $roleName . ' was assigned to ' . $personName . ' successfully.'
                );

        } catch (\Throwable $e) {
            return redirect()
                ->to($this->accessControlReturnUrl())
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function removeRole($userRoleId)
    {
        try {
            $this->requireCustomerSupportBrandId();
            $this->requireCustomerSupportPermission('role.manage');

            $this->service()->removeRoleAssignment((int) $userRoleId);

            return redirect()
                ->to($this->accessControlReturnUrl('person-' . (int) $this->request->getPost('person_id')))
                ->with('customer_support_success', 'Role assignment removed.');

        } catch (\Throwable $e) {
            return redirect()
                ->to($this->accessControlReturnUrl())
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function saveRolePermissions($roleId)
    {
        try {
            $this->requireCustomerSupportBrandId();
            $this->requireCustomerSupportPermission('permission.manage');

            $permissionIds = $this->request->getPost('permission_ids');

            if (!is_array($permissionIds)) {
                $permissionIds = array();
            }

            $this->service()->saveRolePermissions(
                (int) $roleId,
                $permissionIds
            );

            return redirect()
                ->to($this->roleMatrixUrl($roleId))
                ->with('customer_support_success', 'Role permissions updated.');

        } catch (\Throwable $e) {
            return redirect()
                ->to($this->roleMatrixUrl((int) $roleId))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function saveRoleScope($roleId)
    {
        try {
            $this->requireCustomerSupportBrandId();
            $this->requireCustomerSupportPermission('role.manage');

            $scopeType = (string) $this->request->getPost('scope_type');
            $teamIds = $this->request->getPost('team_ids');

            if (!is_array($teamIds)) {
                $teamIds = array();
            }

            $this->service()->saveRoleTicketScope(
                (int) $roleId,
                $scopeType,
                $teamIds
            );

            return redirect()
                ->to($this->roleMatrixUrl($roleId))
                ->with('customer_support_success', 'Role ticket data scope updated.');

        } catch (\Throwable $e) {
            return redirect()
                ->to($this->roleMatrixUrl((int) $roleId))
                ->with('customer_support_error', $e->getMessage());
        }
    }

    public function saveUserTeams($personId)
    {
        try {
            $this->requireCustomerSupportBrandId();
            $this->requireCustomerSupportPermission('role.manage');

            $teamIds = $this->request->getPost('team_ids');

            if (!is_array($teamIds)) {
                $teamIds = array();
            }

            $this->service()->saveUserSelectedTeams(
                (int) $personId,
                $teamIds
            );

            return redirect()
                ->to($this->accessControlReturnUrl('person-' . (int) $personId))
                ->with('customer_support_success', 'Selected-team grants updated.');

        } catch (\Throwable $e) {
            return redirect()
                ->to($this->accessControlReturnUrl())
                ->with('customer_support_error', $e->getMessage());
        }
    }
}
