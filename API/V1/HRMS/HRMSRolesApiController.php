<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;

use App\Models\HRMS\HRMSRolesModel;

/**
 * HRMS_RolesController
 *
 * Roles & Permissions module controller.
 * PHP 7.4.33 compatible.
 */
class HRMSRolesApiController extends HRMSBaseController
{
    protected HRMSRolesModel $rolesModel;

    public function __construct()
    {
        parent::__construct();
        $this->rolesModel = new HRMSRolesModel();
    }

    public function roles_permissions()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireRolesPermission('view');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $payload = $this->filterPagePayloadForActor(
                $this->rolesModel->getPagePayload($this->getHrmsBrandId(), $this->getHrmsUserId())
            );

            return $this->renderHrmsPartial('roles-permissions', $this->getHrmsBaseViewData(array(
                'page_title' => 'Roles & Permissions',
                'active_page' => 'roles-permissions',
                'module_key' => 'roles_permissions',
                'roles_page_payload' => $payload,
                'can_manage_roles' => $this->canManageRoles(),
                'can_assign_roles' => $this->canAssignUserRoles(),
                'can_assign_permissions' => $this->canAssignPermissions(),
                'can_manage_user_overrides' => $this->canManageUserOverrides(),
                'can_view_permission_audit' => $this->canViewPermissionAudit(),
            )));
        } catch (\Throwable $e) {
            log_message('error', 'HRMS roles page failed: ' . $e->getMessage());
            return $this->hrmsHtmlException('Unable to load Roles & Permissions.', $e, 500);
        }
    }

    public function data()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireRolesPermission('view');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            return $this->hrmsJsonSuccess(
                $this->filterPagePayloadForActor(
                    $this->rolesModel->getPagePayload($this->getHrmsBrandId(), $this->getHrmsUserId())
                ),
                'Roles and permissions loaded.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS roles data failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load roles and permissions.', 500);
        }
    }

    public function save_role()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $input = $this->inputData();
        $roleId = isset($input['id']) ? (int) $input['id'] : 0;
        $required = $roleId > 0 ? 'roles.edit' : 'roles.create';

        $permissionError = $this->requireRolesPermission($required);
        if ($permissionError) {
            return $permissionError;
        }

        // Never trust the client to provide pre-authorized permission keys.
        unset($input['_authorized_copy_keys']);
        $copyRoleId = (int) ($input['copy_role_id'] ?? 0);
        if ($copyRoleId > 0) {
            if ($roleId > 0) return $this->hrmsJsonError('Copying requires a new role.', 422);
            $permissionError = $this->requireRolesPermission('assign_permissions');
            if ($permissionError) return $permissionError;
            $source = $this->rolesModel->getRoleById($copyRoleId);
            $brand = $this->getHrmsBrandId();
            $prefix = 'custom_' . $brand . '_';
            if (empty($source) || ((int) ($source['is_system'] ?? 0) !== 1 && strpos((string) ($source['role_key'] ?? ''), $prefix) !== 0)) {
                return $this->hrmsJsonError('Source role is outside your company scope.', 403);
            }
            $map = $this->rolesModel->getRolePermissionMap($brand);
            $keys = (array) ($map[(string) $copyRoleId] ?? array());
            $grantError = $this->validateCanGrantPermissions($keys);
            if ($grantError) return $grantError;
            $input['_authorized_copy_keys'] = $keys;
        }
        try {
            $result = $this->rolesModel->saveRole($this->getHrmsBrandId(), $this->getHrmsUserId(), $input);
            if (empty($result['success'])) {
                return $this->hrmsJsonError(isset($result['message']) ? $result['message'] : 'Unable to save role.', 422);
            }

            return $this->hrmsJsonSuccess($this->filterPagePayloadForActor($this->rolesModel->getPagePayload($this->getHrmsBrandId(), $this->getHrmsUserId())), isset($result['message']) ? $result['message'] : 'Role saved.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS save_role failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to save role.', 500);
        }
    }

    public function disable_role()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireRolesPermission('roles.delete');
        if ($permissionError) {
            return $permissionError;
        }

        $input = $this->inputData();
        $roleId = isset($input['role_id']) ? (int) $input['role_id'] : (isset($input['id']) ? (int) $input['id'] : 0);

        try {
            $result = $this->rolesModel->disableRole($this->getHrmsBrandId(), $this->getHrmsUserId(), $roleId);
            if (empty($result['success'])) {
                return $this->hrmsJsonError(isset($result['message']) ? $result['message'] : 'Unable to disable role.', 422);
            }

            return $this->hrmsJsonSuccess($this->filterPagePayloadForActor($this->rolesModel->getPagePayload($this->getHrmsBrandId(), $this->getHrmsUserId())), isset($result['message']) ? $result['message'] : 'Role disabled.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS disable_role failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to disable role.', 500);
        }
    }

    public function save_role_permissions()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireRolesPermission('assign_permissions');
        if ($permissionError) {
            return $permissionError;
        }

        $input = $this->inputData();
        $roleId = isset($input['role_id']) ? (int) $input['role_id'] : 0;
        $permissions = isset($input['permissions']) && is_array($input['permissions']) ? $input['permissions'] : array();

        $grantError = $this->validateCanGrantPermissions($permissions);
        if ($grantError) {
            return $grantError;
        }

        try {
            $result = $this->rolesModel->saveRolePermissions($this->getHrmsBrandId(), $this->getHrmsUserId(), $roleId, $permissions);
            if (empty($result['success'])) {
                return $this->hrmsJsonError(isset($result['message']) ? $result['message'] : 'Unable to save role permissions.', 422);
            }

            return $this->hrmsJsonSuccess($this->filterPagePayloadForActor($this->rolesModel->getPagePayload($this->getHrmsBrandId(), $this->getHrmsUserId())), isset($result['message']) ? $result['message'] : 'Role permissions saved.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS save_role_permissions failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to save role permissions.', 500);
        }
    }

    public function assign_user_role()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireRolesPermission('assign_users');
        if ($permissionError) {
            return $permissionError;
        }

        $input = $this->inputData();
        $targetUserId = isset($input['user_id']) ? (int) $input['user_id'] : 0;
        $roleId = isset($input['role_id']) ? (int) $input['role_id'] : 0;

        try {
            $result = $this->rolesModel->assignUserRole($this->getHrmsBrandId(), $this->getHrmsUserId(), $targetUserId, $roleId);
            if (empty($result['success'])) {
                return $this->hrmsJsonError(isset($result['message']) ? $result['message'] : 'Unable to assign user role.', 422);
            }

            return $this->hrmsJsonSuccess($this->filterPagePayloadForActor($this->rolesModel->getPagePayload($this->getHrmsBrandId(), $this->getHrmsUserId())), isset($result['message']) ? $result['message'] : 'User role assigned.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS assign_user_role failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to assign user role.', 500);
        }
    }

    public function save_user_permissions()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireRolesPermission('user_overrides');
        if ($permissionError) {
            return $permissionError;
        }

        $input = $this->inputData();
        $targetUserId = isset($input['user_id']) ? (int) $input['user_id'] : 0;
        $overrides = isset($input['overrides']) && is_array($input['overrides']) ? $input['overrides'] : array();

        $grantKeys = array();
        foreach ($overrides as $key => $state) {
            if ((string) $state === 'allow') {
                $grantKeys[] = (string) $key;
            }
        }

        $grantError = $this->validateCanGrantPermissions($grantKeys);
        if ($grantError) {
            return $grantError;
        }

        try {
            $result = $this->rolesModel->saveUserPermissionOverrides($this->getHrmsBrandId(), $this->getHrmsUserId(), $targetUserId, $overrides);
            if (empty($result['success'])) {
                return $this->hrmsJsonError(isset($result['message']) ? $result['message'] : 'Unable to save user permissions.', 422);
            }

            return $this->hrmsJsonSuccess($this->filterPagePayloadForActor($this->rolesModel->getPagePayload($this->getHrmsBrandId(), $this->getHrmsUserId())), isset($result['message']) ? $result['message'] : 'User permission overrides saved.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS save_user_permissions failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to save user permission overrides.', 500);
        }
    }

    public function audit_logs()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireRolesPermission('audit.view');
        if ($permissionError) {
            return $permissionError;
        }

        return $this->hrmsJsonSuccess(array(
            'audit_logs' => $this->rolesModel->getAuditLogs($this->getHrmsBrandId(), 100),
        ), 'Audit logs loaded.');
    }

    protected function filterPagePayloadForActor(array $payload)
    {
        $canSeeUserAccess = $this->canAssignUserRoles() || $this->canManageUserOverrides();
        $canSeeAudit = $this->canViewPermissionAudit();

        if (!$canSeeUserAccess) {
            $payload['users'] = array();
            $payload['user_overrides'] = array();
            if (isset($payload['summary']) && is_array($payload['summary'])) {
                $payload['summary']['users'] = 0;
            }
        }

        if (!$canSeeAudit) {
            $payload['audit_logs'] = array();
            if (isset($payload['summary']) && is_array($payload['summary'])) {
                $payload['summary']['audits'] = 0;
            }
        }

        $payload['access'] = array(
            'can_manage_roles' => $this->canManageRoles(),
            'can_assign_roles' => $this->canAssignUserRoles(),
            'can_assign_permissions' => $this->canAssignPermissions(),
            'can_manage_user_overrides' => $this->canManageUserOverrides(),
            'can_view_permission_audit' => $canSeeAudit,
            'can_view_user_access' => $canSeeUserAccess,
        );

        return $payload;
    }

    protected function requireRolesPermission($ability)
    {
        if ($this->canUseRolesAbility($ability)) {
            return null;
        }

        return $this->hrmsJsonError('Permission denied for Roles & Permissions.', 403);
    }

    protected function canUseRolesAbility($ability)
    {
        $ability = (string) $ability;

        if ($this->hasHrmsPermission('*') || $this->hasHrmsPermission('roles.manage')) {
            return true;
        }

        $map = array(
            'view' => array('roles_permissions.view'),
            'roles.create' => array('roles_permissions.roles.create'),
            'roles.edit' => array('roles_permissions.roles.edit'),
            'roles.delete' => array('roles_permissions.roles.delete'),
            'assign_users' => array('roles_permissions.assign_users'),
            'assign_permissions' => array('roles_permissions.assign_permissions'),
            'user_overrides' => array('roles_permissions.user_overrides'),
            'audit.view' => array('roles_permissions.audit.view'),
        );

        $keys = isset($map[$ability]) ? $map[$ability] : array();
        foreach ($keys as $permissionKey) {
            if ($this->hasHrmsPermission($permissionKey)) {
                return true;
            }
        }

        return false;
    }

    protected function canManageRoles()
    {
        return $this->canUseRolesAbility('roles.create') || $this->canUseRolesAbility('roles.edit');
    }

    protected function canAssignUserRoles()
    {
        return $this->canUseRolesAbility('assign_users');
    }

    protected function canAssignPermissions()
    {
        return $this->canUseRolesAbility('assign_permissions');
    }

    protected function canManageUserOverrides()
    {
        return $this->canUseRolesAbility('user_overrides');
    }

    protected function canViewPermissionAudit()
    {
        return $this->canUseRolesAbility('audit.view');
    }

    protected function validateCanGrantPermissions(array $permissionKeys)
    {
        if ($this->hasHrmsPermission('*')) {
            return null;
        }

        $actorPermissions = $this->getHrmsPermissions();
        foreach ($permissionKeys as $permissionKey) {
            $permissionKey = trim((string) $permissionKey);
            if ($permissionKey === '') {
                continue;
            }
            if (!in_array($permissionKey, $actorPermissions, true)) {
                return $this->hrmsJsonError('You cannot grant a permission that your own role does not have: ' . $permissionKey, 403);
            }
        }

        return null;
    }

    protected function inputData()
    {
        $data = $this->request->getPost();
        $raw = (string) $this->request->getBody();

        if ($raw !== '') {
            $json = json_decode($raw, true);
            if (is_array($json)) {
                $data = array_merge($data, $json);
            }
        }

        return is_array($data) ? $data : array();
    }
}
