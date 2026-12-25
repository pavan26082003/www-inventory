<?php

namespace App\Controllers\finance;

use App\Models\finance\FinanceRolesPermissionsModel;

/**
 * FinanceRolesPermissionsController
 *
 * JSON endpoints for the database-backed Roles & Permissions page.
 * PHP 7.4.33 compatible.
 */
class FinanceRolesPermissionsController extends Finance_BaseController
{
    protected FinanceRolesPermissionsModel $rolesPermissionsModel;

    public function __construct()
    {
        parent::__construct();
        $this->rolesPermissionsModel = new FinanceRolesPermissionsModel();
    }

    public function data()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('roles-permissions', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $companyId = $this->activeCompanyId();
            $branchId = $this->activeBranchId();

            $data = $this->rolesPermissionsModel->getPageData($companyId, $branchId);

            return $this->financeJsonSuccess($data, 'Roles and permissions loaded.');
        } catch (\Throwable $e) {
            return $this->financeJsonError('Unable to load roles and permissions data: ' . $e->getMessage(), 500);
        }
    }

    public function saveRole($roleId = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $payload = $this->jsonOrPost();
        $roleId = (int) $roleId;
        $permissionAction = $roleId > 0 ? 'edit' : 'create';
        $permissionCheck = $this->requireFinancePermission('roles-permissions', $permissionAction);
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $companyId = $this->activeCompanyId();

            $result = $this->rolesPermissionsModel->saveRole($companyId, $payload, $roleId);

            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Role could not be saved.'), 422, $result);
            }

            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Role saved.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError('Unable to save role: ' . $e->getMessage(), 500);
        }
    }

    public function togglePermission()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('roles-permissions', 'edit');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $payload = $this->jsonOrPost();
            $companyId = $this->activeCompanyId();
            $roleId = (int) ($payload['role_id'] ?? 0);
            $permissionId = (int) ($payload['permission_id'] ?? 0);
            $isAllowed = !empty($payload['is_allowed']);

            $ok = $this->rolesPermissionsModel->setRolePermission($companyId, $roleId, $permissionId, $isAllowed);

            if (!$ok) {
                return $this->financeJsonError('Permission could not be updated.', 422);
            }

            return $this->financeJsonSuccess(array(
                'role_id' => $roleId,
                'permission_id' => $permissionId,
                'is_allowed' => $isAllowed ? 1 : 0,
                'summary' => $this->rolesPermissionsModel->getSummary($companyId),
            ), 'Permission updated.');
        } catch (\Throwable $e) {
            return $this->financeJsonError('Unable to update permission: ' . $e->getMessage(), 500);
        }
    }

    public function assignUserRole()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('roles-permissions', 'edit');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $payload = $this->jsonOrPost();
            $companyId = $this->activeCompanyId();
            $branchId = $this->activeBranchId();
            $userId = (int) ($payload['user_id'] ?? 0);
            $roleId = (int) ($payload['role_id'] ?? 0);

            $ok = $this->rolesPermissionsModel->assignUserRole($companyId, $branchId, $userId, $roleId);

            if (!$ok) {
                return $this->financeJsonError('User role could not be assigned.', 422);
            }

            return $this->financeJsonSuccess(array(
                'user_id' => $userId,
                'role_id' => $roleId,
            ), 'User role assigned.');
        } catch (\Throwable $e) {
            return $this->financeJsonError('Unable to assign user role: ' . $e->getMessage(), 500);
        }
    }

    public function deleteRole($roleId = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('roles-permissions', 'delete');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $companyId = $this->activeCompanyId();
            $result = $this->rolesPermissionsModel->deleteRole($companyId, (int) $roleId);

            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Role could not be deleted.'), 422, $result);
            }

            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Role deleted.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError('Unable to delete role: ' . $e->getMessage(), 500);
        }
    }

    private function jsonOrPost(): array
    {
        $payload = $this->request->getJSON(true);

        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }

        return is_array($payload) ? $payload : array();
    }

    private function activeCompanyId(): int
    {
        $context = $this->getFinanceContext();
        $companyId = (int) ($context['company_id'] ?? 0);

        if ($companyId <= 0) {
            $companyId = (int) ($this->request->getGet('company_id') ?: 0);
        }

        return $companyId;
    }

    private function activeBranchId(): int
    {
        $context = $this->getFinanceContext();
        $branchId = (int) ($context['branch_id'] ?? 0);

        if ($branchId <= 0) {
            $branchId = (int) ($this->request->getGet('branch_id') ?: 0);
        }

        return $branchId;
    }
}
