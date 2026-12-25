<?php

namespace App\Models\Dms;

/**
 * Enterprise DMS role / permission matrix model.
 *
 * Step 13 hardens DMS action access without introducing middleware or new
 * Composer packages. All logic stays PHP 7.4 compatible and falls back safely
 * when the SQL has not been imported yet.
 */
class DmsPermissionModel extends DmsBaseModel
{
    public function getPermissionBootstrap(array $filters = array())
    {
        return array(
            'stats' => $this->getStatsOnly(),
            'roles' => $this->getRoles(),
            'actions' => $this->getPermissionActions(),
            'matrix' => $this->getMatrix(),
            'recent_decisions' => $this->getDecisionLogs(25),
            'filters' => $filters,
        );
    }

    public function getStatsOnly()
    {
        return array(
            'roles' => count($this->getRoles()),
            'actions' => count($this->getPermissionActions()),
            'role_permissions' => $this->tableExists('dms_role_permissions') ? $this->countRows('dms_role_permissions') : 0,
            'user_overrides' => $this->tableExists('dms_user_permissions') ? $this->countRows('dms_user_permissions') : 0,
            'denied_24h' => $this->countRecentDenied(),
        );
    }

    public function getRoles()
    {
        if ($this->tableExists('dms_roles')) {
            try {
                $rows = $this->dmsDb()->table('dms_roles')->where('status', 'active')->orderBy('sort_order', 'ASC')->orderBy('role_name', 'ASC')->get()->getResultArray();
                if (!empty($rows)) { return $rows; }
            } catch (\Throwable $e) { log_message('warning', 'DMS roles load failed: ' . $e->getMessage()); }
        }
        return $this->fallbackRoles();
    }

    public function getPermissionActions()
    {
        if ($this->tableExists('dms_permission_actions')) {
            try {
                $rows = $this->dmsDb()->table('dms_permission_actions')->where('status', 'active')->orderBy('sort_order', 'ASC')->orderBy('permission_key', 'ASC')->get()->getResultArray();
                if (!empty($rows)) { return $rows; }
            } catch (\Throwable $e) { log_message('warning', 'DMS permission actions load failed: ' . $e->getMessage()); }
        }
        return $this->fallbackActions();
    }

    public function getMatrix()
    {
        $roles = $this->getRoles();
        $actions = $this->getPermissionActions();
        $matrix = array();
        foreach ($roles as $role) {
            $roleKey = (string) ($role['role_key'] ?? '');
            if ($roleKey === '') { continue; }
            $matrix[$roleKey] = array();
            foreach ($actions as $action) {
                $key = (string) ($action['permission_key'] ?? '');
                if ($key !== '') { $matrix[$roleKey][$key] = $this->fallbackRoleAllowed($roleKey, $key) ? 1 : 0; }
            }
        }

        if ($this->tableExists('dms_role_permissions')) {
            try {
                $rows = $this->dmsDb()->table('dms_role_permissions')->where('status', 'active')->get()->getResultArray();
                foreach ($rows as $row) {
                    $roleKey = (string) ($row['role_key'] ?? '');
                    $permissionKey = (string) ($row['permission_key'] ?? '');
                    if ($roleKey !== '' && $permissionKey !== '') {
                        if (!isset($matrix[$roleKey])) { $matrix[$roleKey] = array(); }
                        $matrix[$roleKey][$permissionKey] = !empty($row['is_allowed']) ? 1 : 0;
                    }
                }
            } catch (\Throwable $e) { log_message('warning', 'DMS permission matrix load failed: ' . $e->getMessage()); }
        }
        return $matrix;
    }

    public function saveRolePermission($roleKey, $permissionKey, $isAllowed, array $options = array())
    {
        $roleKey = strtolower(trim((string) $roleKey));
        $permissionKey = strtolower(trim((string) $permissionKey));
        if ($roleKey === '' || $permissionKey === '') {
            return array('success' => false, 'message' => 'Role and permission are required.', 'status' => 422);
        }
        if (!$this->tableExists('dms_role_permissions')) {
            return array('success' => false, 'message' => 'Import Step 13 SQL before saving permissions.', 'status' => 500);
        }
        try {
            $payload = array(
                'role_key' => $roleKey,
                'permission_key' => $permissionKey,
                'is_allowed' => !empty($isAllowed) ? 1 : 0,
                'can_delegate' => !empty($options['can_delegate']) ? 1 : 0,
                'requires_reason' => !empty($options['requires_reason']) ? 1 : 0,
                'status' => 'active',
                'updated_by' => $this->currentUserId(),
                'updated_by_name' => $this->currentUserName(),
                'updated_at' => $this->nowDateTime(),
            );
            $existing = $this->dmsDb()->table('dms_role_permissions')->where('role_key', $roleKey)->where('permission_key', $permissionKey)->get()->getRowArray();
            if (!empty($existing)) {
                $this->dmsDb()->table('dms_role_permissions')->where('id', (int) $existing['id'])->update($payload);
            } else {
                $payload['created_by'] = $this->currentUserId();
                $payload['created_by_name'] = $this->currentUserName();
                $payload['created_at'] = $this->nowDateTime();
                $this->dmsDb()->table('dms_role_permissions')->insert($payload);
            }
            $this->writeAuditLog(array(
                'action' => 'permission_matrix_updated',
                'description' => 'Permission ' . $permissionKey . ' for role ' . $roleKey . ' set to ' . (!empty($isAllowed) ? 'allowed' : 'denied'),
                'module_name' => 'DMS Settings',
                'severity' => 'warning',
                'new_value_json' => $payload,
            ));
            return array('success' => true, 'message' => 'Permission saved.', 'role_key' => $roleKey, 'permission_key' => $permissionKey, 'is_allowed' => !empty($isAllowed) ? 1 : 0);
        } catch (\Throwable $e) {
            log_message('error', 'DMS permission save failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to save permission: ' . $e->getMessage(), 'status' => 500);
        }
    }

    public function saveBulkPermissions(array $items)
    {
        $saved = 0;
        $errors = array();
        foreach ($items as $item) {
            if (!is_array($item)) { continue; }
            $result = $this->saveRolePermission((string) ($item['role_key'] ?? ''), (string) ($item['permission_key'] ?? ''), !empty($item['is_allowed']), $item);
            if (!empty($result['success'])) { $saved++; } else { $errors[] = (string) ($result['message'] ?? 'Save failed.'); }
        }
        return array('success' => empty($errors), 'saved' => $saved, 'errors' => $errors, 'message' => empty($errors) ? 'Permissions saved.' : 'Some permissions could not be saved.');
    }

    /**
     * Admin override for a specific Factor user ID.
     * Stored in dms_user_permissions and applied above role defaults.
     */
    public function saveUserPermission($userId, $permissionKey, $isAllowed, array $options = array())
    {
        $userId = (int) $userId;
        $permissionKey = strtolower(trim((string) $permissionKey));
        if ($userId <= 0 || $permissionKey === '') {
            return array('success' => false, 'message' => 'User ID and permission key are required.', 'status' => 422);
        }
        if (!$this->tableExists('dms_user_permissions')) {
            return array('success' => false, 'message' => 'Import the DMS roles/permissions SQL before saving user overrides.', 'status' => 500);
        }
        try {
            $payload = array(
                'user_id' => $userId,
                'permission_key' => $permissionKey,
                'is_allowed' => !empty($isAllowed) ? 1 : 0,
                'status' => 'active',
                'expires_at' => !empty($options['expires_at']) ? (string) $options['expires_at'] : null,
                'notes' => (string) ($options['notes'] ?? $options['reason'] ?? ''),
                'updated_by' => $this->currentUserId(),
                'updated_by_name' => $this->currentUserName(),
                'updated_at' => $this->nowDateTime(),
            );
            $existing = $this->dmsDb()->table('dms_user_permissions')
                ->where('user_id', $userId)
                ->where('permission_key', $permissionKey)
                ->orderBy('id', 'DESC')
                ->limit(1)->get()->getRowArray();
            if (!empty($existing)) {
                $this->dmsDb()->table('dms_user_permissions')->where('id', (int) $existing['id'])->update($payload);
            } else {
                $payload['created_by'] = $this->currentUserId();
                $payload['created_by_name'] = $this->currentUserName();
                $payload['created_at'] = $this->nowDateTime();
                $this->dmsDb()->table('dms_user_permissions')->insert($payload);
            }
            $this->writeAuditLog(array(
                'action' => 'user_permission_updated',
                'description' => 'Permission ' . $permissionKey . ' for user ' . $userId . ' set to ' . (!empty($isAllowed) ? 'allowed' : 'denied'),
                'module_name' => 'DMS Settings',
                'severity' => 'warning',
                'new_value_json' => $payload,
            ));
            return array(
                'success' => true,
                'message' => 'User permission saved.',
                'user_id' => $userId,
                'permission_key' => $permissionKey,
                'is_allowed' => !empty($isAllowed) ? 1 : 0,
            );
        } catch (\Throwable $e) {
            log_message('error', 'DMS user permission save failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to save user permission: ' . $e->getMessage(), 'status' => 500);
        }
    }

    public function getDecisionLogs($limit = 50)
    {
        if (!$this->tableExists('dms_permission_decisions')) { return array(); }
        try {
            return $this->dmsDb()->table('dms_permission_decisions')->orderBy('id', 'DESC')->limit((int) $limit)->get()->getResultArray();
        } catch (\Throwable $e) { return array(); }
    }

    public function logDecision(array $data)
    {
        if (!$this->tableExists('dms_permission_decisions')) { return false; }
        try {
            $ctxRole = strtolower((string) ($data['role_key'] ?? ''));
            $payload = array(
                'permission_key' => (string) ($data['permission_key'] ?? ''),
                'document_id' => isset($data['document_id']) ? (int) $data['document_id'] : null,
                'role_key' => $ctxRole,
                'user_id' => isset($data['user_id']) ? (int) $data['user_id'] : $this->currentUserId(),
                'user_name' => (string) ($data['user_name'] ?? $this->currentUserName()),
                'decision' => (string) ($data['decision'] ?? 'denied'),
                'reason' => (string) ($data['reason'] ?? ''),
                'source' => (string) ($data['source'] ?? 'controller'),
                'ip_address' => (string) ($data['ip_address'] ?? $this->requestIpAddress()),
                'device_info' => (string) ($data['device_info'] ?? $this->requestUserAgent()),
                'created_at' => (string) ($data['created_at'] ?? $this->nowDateTime()),
            );
            $this->dmsDb()->table('dms_permission_decisions')->insert($payload);
            return true;
        } catch (\Throwable $e) { log_message('warning', 'DMS permission decision log failed: ' . $e->getMessage()); return false; }
    }

    protected function countRows($table)
    {
        if (!$this->tableExists($table)) { return 0; }
        try { return (int) $this->dmsDb()->table($table)->countAllResults(); } catch (\Throwable $e) { return 0; }
    }

    protected function countRecentDenied()
    {
        if (!$this->tableExists('dms_permission_decisions')) { return 0; }
        try {
            return (int) $this->dmsDb()->table('dms_permission_decisions')->where('decision', 'denied')->where('created_at >=', date('Y-m-d H:i:s', time() - 86400))->countAllResults();
        } catch (\Throwable $e) { return 0; }
    }

    protected function fallbackRoles()
    {
        return array(
            array('role_key' => 'dms_admin', 'role_name' => 'DMS Admin', 'role_type' => 'system', 'sort_order' => 10, 'status' => 'active'),
            array('role_key' => 'dms_manager', 'role_name' => 'DMS Manager', 'role_type' => 'business', 'sort_order' => 20, 'status' => 'active'),
            array('role_key' => 'dms_hr', 'role_name' => 'HR Document Officer', 'role_type' => 'business', 'sort_order' => 25, 'status' => 'active'),
            array('role_key' => 'approver', 'role_name' => 'Approver', 'role_type' => 'workflow', 'sort_order' => 30, 'status' => 'active'),
            array('role_key' => 'auditor', 'role_name' => 'Auditor', 'role_type' => 'audit', 'sort_order' => 40, 'status' => 'active'),
            array('role_key' => 'employee', 'role_name' => 'Employee', 'role_type' => 'user', 'sort_order' => 50, 'status' => 'active'),
        );
    }

    protected function fallbackActions()
    {
        $rows = array();
        $items = array(
            array('dms.dashboard.view', 'Workspace', 'Dashboard View', 10),
            array('dms.documents.view', 'Documents', 'View Documents', 20),
            array('dms.documents.preview', 'Documents', 'Preview Documents', 30),
            array('dms.documents.download', 'Documents', 'Download Documents', 40),
            array('dms.documents.upload', 'Documents', 'Upload Documents', 50),
            array('dms.documents.edit', 'Documents', 'Edit Metadata', 60),
            array('dms.documents.manage', 'Documents', 'Manage Documents', 70),
            array('dms.sharing.share', 'Sharing', 'Share Documents', 80),
            array('dms.approvals.submit', 'Workflow', 'Submit For Approval', 90),
            array('dms.approvals.review', 'Workflow', 'Review Approvals', 100),
            array('dms.approvals.approve', 'Workflow', 'Approve Documents', 110),
            array('dms.esign.send', 'E-Sign', 'Send For E-Sign', 120),
            array('dms.esign.sign', 'E-Sign', 'Sign Documents', 130),
            array('dms.versions.checkout', 'Versions', 'Check Out', 140),
            array('dms.versions.checkin', 'Versions', 'Check In', 150),
            array('dms.versions.restore', 'Versions', 'Restore Version', 160),
            array('dms.versions.compare', 'Versions', 'Compare Versions', 165),
            array('dms.versions.lock', 'Versions', 'Lock Final Version', 168),
            array('dms.retention.manage', 'Governance', 'Retention Manage', 170),
            array('dms.retention.legal_hold', 'Governance', 'Legal Hold', 180),
            array('dms.retention.archive', 'Governance', 'Archive / Restore', 190),
            array('dms.retention.dispose', 'Governance', 'Disposal', 200),
            array('dms.ocr.view', 'OCR', 'View OCR', 210),
            array('dms.ocr.run', 'OCR', 'Run OCR', 220),
            array('dms.ocr.apply', 'OCR', 'Apply OCR Metadata', 230),
            array('dms.ingestion.view', 'Ingestion', 'View Ingestion', 240),
            array('dms.ingestion.manage', 'Ingestion', 'Manage Ingestion', 250),
            array('dms.erp_attachments.view', 'ERP Attachments', 'View ERP Attachments', 260),
            array('dms.erp_attachments.link', 'ERP Attachments', 'Link ERP Attachments', 270),
            array('dms.reports.view', 'Reports', 'View Reports', 280),
            array('dms.reports.export', 'Reports', 'Export Reports', 290),
            array('dms.reports.schedule', 'Reports', 'Schedule Reports', 300),
            array('dms.settings.view', 'Settings', 'View Settings', 310),
            array('dms.settings.manage', 'Settings', 'Manage Settings', 320),
            array('dms.settings.permissions_manage', 'Settings', 'Manage Permissions', 330),
        );
        foreach ($items as $i) {
            $rows[] = array('permission_key' => $i[0], 'group_key' => $i[1], 'action_label' => $i[2], 'sort_order' => $i[3], 'status' => 'active');
        }
        return $rows;
    }

    protected function fallbackRoleAllowed($roleKey, $permissionKey)
    {
        $roleKey = strtolower((string) $roleKey);
        $permissionKey = strtolower((string) $permissionKey);
        if (in_array($roleKey, array('admin', 'superadmin', 'dms_admin', 'management'), true)) { return true; }
        if (strpos($roleKey, 'admin') !== false) { return true; }
        if ($roleKey === 'auditor') {
            return strpos($permissionKey, '.view') !== false || strpos($permissionKey, 'reports.') !== false || strpos($permissionKey, 'audit') !== false || $permissionKey === 'dms.documents.preview';
        }
        if ($roleKey === 'approver') {
            return in_array($permissionKey, array('dms.dashboard.view','dms.documents.view','dms.documents.preview','dms.documents.download','dms.approvals.review','dms.approvals.approve','dms.esign.sign','dms.reports.view'), true);
        }
        if ($roleKey === 'dms_manager' || strpos($roleKey, 'manager') !== false || strpos($roleKey, 'head') !== false) {
            return !in_array($permissionKey, array('dms.settings.permissions_manage','dms.retention.dispose'), true);
        }
        if ($roleKey === 'dms_hr' || $roleKey === 'hr') {
            return in_array($permissionKey, array(
                'dms.dashboard.view',
                'dms.documents.view','dms.documents.preview','dms.documents.download','dms.documents.upload','dms.documents.edit','dms.documents.manage',
                'dms.sharing.view','dms.sharing.share',
                'dms.workflows.view','dms.approvals.submit',
                'dms.esign.send','dms.esign.sign',
                'dms.versions.view','dms.versions.compare','dms.versions.checkout','dms.versions.checkin','dms.versions.restore',
                'dms.retention.archive',
                'dms.ocr.view','dms.ocr.run','dms.ocr.apply',
                'dms.erp_attachments.view','dms.erp_attachments.link',
                'dms.notifications.view',
            ), true);
        }
        return in_array($permissionKey, array('dms.dashboard.view','dms.documents.view','dms.documents.preview','dms.documents.download','dms.documents.upload','dms.esign.sign','dms.erp_attachments.view'), true);
    }
}
