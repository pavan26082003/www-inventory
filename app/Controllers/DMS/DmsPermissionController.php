<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsPermissionModel;
use App\Models\Dms\DmsModuleDocumentModel;

/**
 * Step 13 role / permission matrix controller.
 * PHP 7.4.33 compatible.
 */
class DmsPermissionController extends DmsBaseController
{
    /** @var DmsPermissionModel */
    protected $permissionModel;

    protected function model()
    {
        if (!$this->permissionModel) { $this->permissionModel = new DmsPermissionModel(); }
        return $this->permissionModel;
    }

    public function data()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.settings.view', 'permission_matrix_view');
            if ($denied !== null) { return $denied; }
            return $this->jsonSuccess($this->model()->getPermissionBootstrap($this->collectFilters()), 200, 'Permission matrix loaded.');
        });
    }

    public function matrix()
    {
        return $this->data();
    }

    public function myPermissions()
    {
        return $this->safeJson(function () {
            $ctx = $this->userContext();
            return $this->jsonSuccess(array(
                'user' => $ctx,
                'role_key' => strtolower((string) ($ctx['role'] ?? 'employee')),
                'permissions' => $this->model()->getMatrix(),
            ), 200, 'Current DMS permissions loaded.');
        });
    }

    public function decisionLogs()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.settings.permissions_manage', 'permission_decision_logs');
            if ($denied !== null) { return $denied; }
            return $this->jsonSuccess(array('logs' => $this->model()->getDecisionLogs(100)), 200, 'Permission decision logs loaded.');
        });
    }

    public function save()
    {
        if (strtolower($this->request->getMethod()) !== 'post') { return $this->jsonError('Invalid request method.', 405); }
        return $this->safeJson(function () {
            $denied = $this->requirePermissionAdmin('permission_matrix_update');
            if ($denied !== null) { return $denied; }
            $payload = $this->collectPostPayload();
            $result = $this->model()->saveRolePermission(
                (string) ($payload['role_key'] ?? ''),
                (string) ($payload['permission_key'] ?? ''),
                !empty($payload['is_allowed']),
                $payload
            );
            return $this->respondModelResult($result);
        });
    }

    public function bulkSave()
    {
        if (strtolower($this->request->getMethod()) !== 'post') { return $this->jsonError('Invalid request method.', 405); }
        return $this->safeJson(function () {
            $denied = $this->requirePermissionAdmin('permission_matrix_bulk_update');
            if ($denied !== null) { return $denied; }
            $payload = $this->collectPostPayload();
            $items = isset($payload['items']) && is_array($payload['items']) ? $payload['items'] : array();
            return $this->respondModelResult($this->model()->saveBulkPermissions($items));
        });
    }

    public function saveUserPermission()
    {
        if (strtolower($this->request->getMethod()) !== 'post') { return $this->jsonError('Invalid request method.', 405); }
        return $this->safeJson(function () {
            $denied = $this->requirePermissionAdmin('user_permission_override');
            if ($denied !== null) { return $denied; }
            $payload = $this->collectPostPayload();
            $result = $this->model()->saveUserPermission(
                (int) ($payload['user_id'] ?? $payload['factor_user_id'] ?? 0),
                (string) ($payload['permission_key'] ?? ''),
                !empty($payload['is_allowed']),
                $payload
            );
            return $this->respondModelResult($result);
        });
    }


    /**
     * Central Settings endpoint for document-level permission rules.
     * Document Library does not expose row-level Access buttons; this endpoint powers Settings > Permissions.
     */
    public function documentRules($documentId = null)
    {
        return $this->safeJson(function () use ($documentId) {
            $denied = $this->requireDmsPermission('dms.settings.permissions_manage', 'settings_document_permission_rules');
            if ($denied !== null) { return $denied; }

            $documentId = (int) ($documentId ?: $this->request->getGet('document_id'));
            if ($documentId > 0) {
                $model = new DmsModuleDocumentModel();
                $result = $model->getPermissionSnapshot($documentId);
                if (empty($result['success'])) {
                    return $this->jsonError((string) ($result['message'] ?? 'Unable to load document permission rules.'), (int) ($result['status'] ?? 400));
                }
                return $this->jsonSuccess($result, 200, 'Document permission rules loaded from Settings.');
            }

            return $this->jsonSuccess(array(
                'rules' => $this->collectDocumentPermissionRules($this->collectFilters()),
                'filters' => $this->collectFilters(),
                'note' => 'Use document_id to inspect or change one document access policy from Settings.'
            ), 200, 'Document permission rules loaded.');
        });
    }

    public function saveDocumentRule()
    {
        if (strtolower($this->request->getMethod()) !== 'post') { return $this->jsonError('Invalid request method.', 405); }
        return $this->safeJson(function () {
            $denied = $this->requirePermissionAdmin('settings_document_permission_save');
            if ($denied !== null) { return $denied; }
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? $payload['id'] ?? 0);
            if ($documentId <= 0) { return $this->jsonError('Document ID is required.'); }
            $model = new DmsModuleDocumentModel();
            $result = $model->saveDocumentPermission($documentId, $payload);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Unable to save document permission rule.'), (int) ($result['status'] ?? 400));
            }
            return $this->jsonSuccess($result, 200, 'Document permission rule saved from Settings.');
        });
    }

    public function revokeDocumentRule()
    {
        if (strtolower($this->request->getMethod()) !== 'post') { return $this->jsonError('Invalid request method.', 405); }
        return $this->safeJson(function () {
            $denied = $this->requirePermissionAdmin('settings_document_permission_revoke');
            if ($denied !== null) { return $denied; }
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? $payload['id'] ?? 0);
            if ($documentId <= 0) { return $this->jsonError('Document ID is required.'); }
            $model = new DmsModuleDocumentModel();
            $result = $model->revokeDocumentPermission($documentId, $payload);
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'Unable to revoke document permission rule.'), (int) ($result['status'] ?? 400));
            }
            return $this->jsonSuccess($result, 200, 'Document permission rule revoked from Settings.');
        });
    }

    /**
     * Permission editing is intentionally admin-only.
     * This prevents department/module users from changing their own access.
     */
    protected function requirePermissionAdmin($actionLabel)
    {
        $ctx = $this->userContext();
        $role = strtolower((string) ($ctx['role'] ?? ''));
        if ($this->isDmsAdminRole($role)) { return null; }
        $this->writeControllerAudit(array(
            'action' => 'settings_permission_change_denied',
            'module_name' => 'DMS Settings',
            'description' => 'Non-admin user attempted to change DMS permissions: ' . (string) $actionLabel,
            'severity' => 'warning',
            'status' => 'Denied',
        ));
        return $this->jsonError('Only DMS Admin / Admin users can change permissions.', 403, array('errors' => array('permission' => 'admin_required')));
    }

    protected function collectDocumentPermissionRules(array $filters = array())
    {
        $rules = array();
        foreach (array('dms_document_permissions', 'dms_document_access') as $table) {
            if (!$this->tableExists($table)) { continue; }
            try {
                $builder = $this->dmsDb()->table($table);
                if (!empty($filters['search'])) {
                    $search = (string) $filters['search'];
                    $builder->groupStart();
                    $used = false;
                    foreach (array('permission_key', 'access_level', 'subject_type', 'subject_value', 'role_key', 'user_name', 'module_name', 'department_name', 'notes') as $column) {
                        if ($this->hasDmsColumn($table, $column)) {
                            $used ? $builder->orLike($column, $search) : $builder->like($column, $search);
                            $used = true;
                        }
                    }
                    if (!$used && $this->hasDmsColumn($table, 'document_id')) { $builder->like('document_id', $search); }
                    $builder->groupEnd();
                }
                if (!empty($filters['role_key']) && $this->hasDmsColumn($table, 'role_key')) { $builder->where('role_key', $filters['role_key']); }
                if (!empty($filters['status']) && $this->hasDmsColumn($table, 'status')) { $builder->where('status', $filters['status']); }
                $order = $this->hasDmsColumn($table, 'updated_at') ? 'updated_at' : ($this->hasDmsColumn($table, 'id') ? 'id' : null);
                if ($order !== null) { $builder->orderBy($order, 'DESC'); }
                $rows = $builder->limit(200)->get()->getResultArray();
                foreach ($rows as $row) { $row['source_table'] = $table; $rules[] = $row; }
            } catch (\Throwable $e) { log_message('warning', 'DMS Settings document permission rules failed: ' . $e->getMessage()); }
        }
        return $rules;
    }

    protected function hasDmsColumn($table, $column)
    {
        try { return in_array($column, $this->dmsDb()->getFieldNames($table), true); } catch (\Throwable $e) { return false; }
    }

    protected function collectFilters()
    {
        return array(
            'role_key' => trim((string) $this->request->getGet('role_key')),
            'group_key' => trim((string) $this->request->getGet('group_key')),
            'search' => trim((string) $this->request->getGet('search')),
            'status' => trim((string) $this->request->getGet('status')),
        );
    }
}
