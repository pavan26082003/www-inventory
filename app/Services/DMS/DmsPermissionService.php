<?php

namespace App\Services\Dms;

use App\Models\Dms\DmsBaseModel;

/**
 * DMS permission checks — role + document-level access.
 * PHP 7.4.33 compatible.
 */
class DmsPermissionService extends DmsBaseModel
{
    /**
     * @return array
     */
    public function getUserContext()
    {
        $session = session();
        $ctx = $session ? $session->get('dms_context') : null;
        $ctx = is_array($ctx) ? $ctx : array();

        if (empty($ctx['can_login']) || (int) ($ctx['user_id'] ?? 0) <= 0) {
            return array(
                'user_id' => 0,
                'user_name' => 'Unknown User',
                'role_key' => 'employee',
                'department' => '',
                'department_id' => 0,
                'branch' => '',
                'branch_id' => 0,
                'brand_id' => 0,
                'permissions' => array(),
                'is_admin' => false,
                'can_login' => false,
            );
        }

        return array(
            'user_id' => (int) ($ctx['user_id'] ?? 0),
            'user_name' => (string) ($ctx['display_name'] ?? $ctx['name'] ?? 'Website User'),
            'role_key' => strtolower((string) ($ctx['role_key'] ?? 'employee')),
            'department' => (string) ($ctx['department_name'] ?? ''),
            'department_id' => (int) ($ctx['department_id'] ?? 0),
            'branch' => (string) ($ctx['branch_name'] ?? ''),
            'branch_id' => (int) ($ctx['branch_id'] ?? 0),
            'brand_id' => (int) ($ctx['brand_id'] ?? 0),
            'permissions' => is_array($ctx['permissions'] ?? null) ? $ctx['permissions'] : array(),
            'email' => (string) ($ctx['email'] ?? ''),
            'role_keys' => is_array($ctx['role_keys'] ?? null) ? $ctx['role_keys'] : array((string) ($ctx['role_key'] ?? 'employee')),
            'is_admin' => !empty($ctx['is_admin']),
            'can_login' => true,
        );
    }

    /**
     * @param int   $documentId
     * @param array $userContext
     * @return bool
     */
    public function canViewDocument($documentId, array $userContext = array())
    {
        return $this->checkPermission((int) $documentId, 'can_view', $userContext);
    }

    /**
     * @param int   $documentId
     * @param array $userContext
     * @return bool
     */
    public function canDownloadDocument($documentId, array $userContext = array())
    {
        return $this->checkPermission((int) $documentId, 'can_download', $userContext);
    }

    /**
     * @param int   $documentId
     * @param array $userContext
     * @return bool
     */
    public function canShareDocument($documentId, array $userContext = array())
    {
        return $this->checkPermission((int) $documentId, 'can_share', $userContext);
    }

    /**
     * @param int   $documentId
     * @param array $userContext
     * @return bool
     */
    public function canApproveDocument($documentId, array $userContext = array())
    {
        return $this->checkPermission((int) $documentId, 'can_approve', $userContext);
    }

    /**
     * @param int   $documentId
     * @param array $userContext
     * @return bool
     */
    public function canSignDocument($documentId, array $userContext = array())
    {
        return $this->checkPermission((int) $documentId, 'can_sign', $userContext);
    }

    /**
     * @param int   $documentId
     * @param array $userContext
     * @return bool
     */
    public function canManageDocument($documentId, array $userContext = array())
    {
        return $this->checkPermission((int) $documentId, 'can_manage', $userContext);
    }

    /**
     * @param int    $documentId
     * @param string $permission
     * @param array  $userContext
     * @return bool
     */
    protected function checkPermission($documentId, $permission, array $userContext = array())
    {
        $userContext = !empty($userContext) ? $userContext : $this->getUserContext();
        $userId = (int) ($userContext['user_id'] ?? 0);

        if (empty($userContext['can_login']) || $userId <= 0 || $documentId <= 0) {
            return false;
        }

        if (!$this->contextAllowsAction($permission, $userContext)
            || !$this->tableExists('dms_documents')) {
            return false;
        }

        try {
            $doc = $this->dmsDb()->table('dms_documents')
                ->where('id', (int) $documentId)->get()->getRowArray();
            if (empty($doc) || !empty($doc['deleted_at'])) { return false; }

            $actorBrandId = (int) ($userContext['brand_id'] ?? 0);
            $actorBranchId = (int) ($userContext['branch_id'] ?? 0);
            if ($actorBrandId > 0 && (int) ($doc['brand_id'] ?? 0) > 0
                && (int) $doc['brand_id'] !== $actorBrandId) { return false; }
            if ($actorBranchId > 0 && (int) ($doc['branch_id'] ?? 0) > 0
                && (int) $doc['branch_id'] !== $actorBranchId) { return false; }

            $roleKey = strtolower(trim((string) ($userContext['role_key'] ?? 'employee')));
            $isReadAction = in_array($permission, array('can_view', 'can_download'), true);

            if (!empty($userContext['is_admin'])
                || in_array($roleKey, array('dms_admin', 'admin', 'owner', 'erp_owner', 'brand_admin'), true)) {
                return true;
            }

            // Managers receive broad operational access only for non-sensitive
            // tenant documents. Confidential/restricted records require ownership,
            // department scope, assignment or an explicit share/access grant.
            if (in_array($roleKey, array('dms_manager', 'manager'), true)) {
                if (!$this->isSensitiveDocument($doc)) { return true; }
                $managerDepartmentId = (int) ($userContext['department_id'] ?? 0);
                if ($managerDepartmentId > 0 && (int) ($doc['department_id'] ?? 0) === $managerDepartmentId) { return true; }
            }
            if (in_array($roleKey, array('auditor', 'dms_auditor'), true)) { return $isReadAction; }

            if ($this->documentMatchesTrustedActor($doc, $userId)) { return true; }

            if (in_array($roleKey, array('dms_hr', 'hr'), true)
                && $this->isHrDocument($doc, $userContext)) {
                return true;
            }

            if ($this->tableExists('dms_document_access')) {
                $access = $this->resolveDocumentAccess((int) $documentId, $userContext);
                if ($access !== null && array_key_exists($permission, $access)) {
                    return !empty($access[$permission]);
                }
            }

            if ($this->isSharedWithUser((int) $documentId, $permission, $userContext)) {
                return true;
            }
            if ($this->hasAssignedApproval((int) $documentId, $permission, $userContext)) {
                return true;
            }
            if ($this->hasAssignedSignature((int) $documentId, $permission, $userContext)) {
                return true;
            }

            if ($this->tableExists('dms_permission_rules')
                && $this->matchPermissionRule($doc, $permission, $userContext)) {
                return true;
            }

            // Do not expose company/global/legacy records to employees merely from
            // a generic visibility label. Employee access must be a verified link,
            // explicit share, assigned approval, or assigned signature.
            return false;
        } catch (\Throwable $e) {
            log_message('error', 'DmsPermissionService::checkPermission failed: ' . $e->getMessage());
            return false;
        }
    }

    protected function documentMatchesTrustedActor(array $doc, $userId)
    {
        $userId = (int) $userId;
        $trusted = array('factor_user', 'main_user_api', 'main_user_api_verified');

        return ((int) ($doc['subject_user_id'] ?? 0) === $userId
                && in_array(strtolower((string) ($doc['subject_user_source'] ?? '')), $trusted, true))
            || ((int) ($doc['uploaded_by_user_id'] ?? 0) === $userId
                && in_array(strtolower((string) ($doc['uploaded_by_user_source'] ?? '')), $trusted, true));
    }

    protected function isSensitiveDocument(array $doc)
    {
        $security = strtolower(trim((string) ($doc['security_level'] ?? '')));
        $scope = strtolower(trim((string) ($doc['document_scope'] ?? '')));
        $confidentiality = strtolower(trim((string) ($doc['confidentiality_level'] ?? $doc['confidentiality'] ?? '')));
        return in_array($security, array('confidential', 'restricted'), true)
            || $scope === 'confidential'
            || strpos($confidentiality, 'confidential') !== false
            || strpos($confidentiality, 'restricted') !== false;
    }

    protected function isHrDocument(array $doc, array $userContext = array())
    {
        $text = strtolower(implode(' ', array_filter(array(
            (string) ($doc['department_name'] ?? $doc['department'] ?? ''),
            (string) ($doc['module_name'] ?? $doc['business_module'] ?? ''),
            (string) ($doc['document_type'] ?? ''),
            (string) ($doc['category_name'] ?? ''),
            (string) ($doc['folder_name'] ?? ''),
            (string) ($doc['record_type'] ?? $doc['related_record_type'] ?? ''),
        ))));

        return preg_match('/\b(hr|hrms|human\s*resources?|employee|staff|people\s*(ops|operations)?|talent|recruit(?:ment|er)?|payroll|attendance|appraisal|offer\s*letter|appointment\s*letter)\b/i', $text) === 1;
    }

    protected function contextAllowsAction($permission, array $userContext)
    {
        $permissions = is_array($userContext['permissions'] ?? null) ? $userContext['permissions'] : array();
        if (in_array('*', $permissions, true)) {
            return true;
        }

        $map = array(
            'can_view' => array('dms.documents.view', 'dms.documents.preview'),
            'can_download' => array('dms.documents.download'),
            'can_share' => array('dms.sharing.share'),
            'can_approve' => array('dms.approvals.approve', 'dms.approvals.review'),
            'can_sign' => array('dms.esign.sign'),
            'can_manage' => array('dms.documents.manage', 'dms.documents.edit'),
        );

        foreach ((array) ($map[$permission] ?? array()) as $permissionKey) {
            if (in_array($permissionKey, $permissions, true)) {
                return true;
            }
        }

        return false;
    }

    protected function isSharedWithUser($documentId, $permission, array $userContext)
    {
        if (!$this->tableExists('dms_document_shares')) {
            return false;
        }

        $userId = (int) ($userContext['user_id'] ?? 0);
        $email = trim((string) ($userContext['email'] ?? ''));
        $builder = $this->dmsDb()->table('dms_document_shares')->where('document_id', (int) $documentId);

        $builder->groupStart()->where('shared_with_id', $userId);
        if ($email !== '' && $this->hasDmsColumn('dms_document_shares', 'shared_with_email')) {
            $builder->orWhere('shared_with_email', $email);
        }
        $builder->groupEnd();

        if ($this->hasDmsColumn('dms_document_shares', 'share_status')) {
            $builder->where('share_status', 'active');
        }

        $rows = $builder->get()->getResultArray();
        $access = new DocumentAccessService();
        foreach ($rows as $row) {
            if (!empty($row['expires_at']) && strtotime((string) $row['expires_at']) < time()) {
                continue;
            }
            if (!empty($row['valid_from']) && strtotime((string) $row['valid_from']) > time()) {
                continue;
            }
            $level = (string) ($row['permission_level'] ?? 'Viewer');
            if ($permission === 'can_view') {
                if (empty($row['allow_preview']) || (int) $row['allow_preview'] === 1 || $access->permissionRank($level) >= 1) {
                    return true;
                }
            }
            if ($permission === 'can_download') {
                if (!empty($row['allow_download'])
                    || stripos($level, 'download') !== false
                    || $access->permissionRank($level) >= 3) {
                    return true;
                }
            }
            if ($permission === 'can_share' && ($access->levelAllows($level, 'manager') || !empty($row['allow_reshare']))) {
                return true;
            }
            if ($permission === 'can_manage' && $access->levelAllows($level, 'manager')) {
                return true;
            }
        }

        return false;
    }

    protected function hasAssignedApproval($documentId, $permission, array $userContext)
    {
        if (!in_array($permission, array('can_view', 'can_download', 'can_approve'), true) || !$this->tableExists('dms_approvals')) {
            return false;
        }

        return $this->dmsDb()->table('dms_approvals')
            ->where('document_id', (int) $documentId)
            ->where('approver_user_id', (int) ($userContext['user_id'] ?? 0))
            ->countAllResults() > 0;
    }

    protected function hasAssignedSignature($documentId, $permission, array $userContext)
    {
        if (!in_array($permission, array('can_view', 'can_download', 'can_sign'), true) || !$this->tableExists('dms_esign_requests')) {
            return false;
        }

        $userId = (int) ($userContext['user_id'] ?? 0);
        $email = trim((string) ($userContext['email'] ?? ''));
        $builder = $this->dmsDb()->table('dms_esign_requests')->where('document_id', (int) $documentId);
        $builder->groupStart()->where('signer_user_id', $userId);
        if ($email !== '' && $this->hasDmsColumn('dms_esign_requests', 'signer_email')) {
            $builder->orWhere('signer_email', $email);
        }
        $builder->groupEnd();

        return $builder->countAllResults() > 0;
    }

    protected function hasDmsColumn($table, $column)
    {
        try {
            return $this->dmsDb()->fieldExists($column, $table);
        } catch (\Throwable $e) {
            try {
                return in_array($column, $this->dmsDb()->getFieldNames($table), true);
            } catch (\Throwable $ignored) {
                return false;
            }
        }
    }

    /**
     * @param int   $documentId
     * @param array $userContext
     * @return array|null
     */
    protected function resolveDocumentAccess($documentId, array $userContext)
    {
        $rows = $this->dmsDb()->table('dms_document_access')
            ->where('document_id', (int) $documentId)
            ->where('status', 'active')
            ->groupStart()
                ->where('user_id', (int) ($userContext['user_id'] ?? 0))
                ->orWhere('role_key', (string) ($userContext['role_key'] ?? ''))
            ->groupEnd()
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            if (!empty($row['expires_at']) && strtotime((string) $row['expires_at']) < time()) {
                continue;
            }
            return $row;
        }

        return null;
    }

    /**
     * @param array  $doc
     * @param string $permission
     * @param array  $userContext
     * @return bool
     */
    protected function matchPermissionRule(array $doc, $permission, array $userContext)
    {
        $rules = $this->dmsDb()->table('dms_permission_rules')
            ->where('status', 'active')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $roleKey = (string) ($userContext['role_key'] ?? '');
        $department = (string) ($userContext['department'] ?? '');
        $branch = (string) ($userContext['branch'] ?? '');

        foreach ($rules as $rule) {
            if (!$this->ruleMatchesDocument($rule, $doc, $roleKey, $department, $branch)) {
                continue;
            }
            return !empty($rule[$permission]);
        }

        return false;
    }

    /**
     * @param array  $rule
     * @param array  $doc
     * @param string $roleKey
     * @param string $department
     * @param string $branch
     * @return bool
     */
    protected function ruleMatchesDocument(array $rule, array $doc, $roleKey, $department, $branch)
    {
        $ruleRole = strtolower(trim((string) ($rule['role_key'] ?? '')));
        if ($ruleRole !== '' && $ruleRole !== '*' && $ruleRole !== strtolower($roleKey)) {
            return false;
        }

        $ruleModule = trim((string) ($rule['module_name'] ?? ''));
        if ($ruleModule !== '' && $ruleModule !== '*' && strcasecmp($ruleModule, (string) ($doc['module_name'] ?? '')) !== 0) {
            return false;
        }

        $ruleType = trim((string) ($rule['document_type'] ?? ''));
        if ($ruleType !== '' && strcasecmp($ruleType, (string) ($doc['document_type'] ?? '')) !== 0) {
            return false;
        }

        $ruleConf = trim((string) ($rule['confidentiality'] ?? ''));
        if ($ruleConf !== '' && strcasecmp($ruleConf, (string) ($doc['confidentiality'] ?? '')) !== 0) {
            return false;
        }

        $ruleDept = trim((string) ($rule['department'] ?? ''));
        if ($ruleDept !== '' && strcasecmp($ruleDept, $department) !== 0) {
            return false;
        }

        $ruleBranch = trim((string) ($rule['branch'] ?? ''));
        if ($ruleBranch !== '' && strcasecmp($ruleBranch, $branch) !== 0) {
            return false;
        }

        return true;
    }

    /**
     * @param string     $action
     * @param int        $documentId
     * @param array|null $userContext
     * @return void
     */
    public function logAccessDenied($action, $documentId, array $userContext = null)
    {
        $userContext = $userContext ?: $this->getUserContext();
        if (!$this->tableExists('dms_security_events')) {
            return;
        }

        try {
            $this->dmsDb()->table('dms_security_events')->insert(array(
                'document_id' => (int) $documentId > 0 ? (int) $documentId : null,
                'user_id' => (int) ($userContext['user_id'] ?? 0),
                'user_name' => (string) ($userContext['user_name'] ?? ''),
                'event_type' => 'access_denied',
                'event_title' => 'Permission denied: ' . $action,
                'event_description' => 'User attempted ' . $action . ' without permission.',
                'severity' => 'warning',
                'ip_address' => $this->requestIp(),
                'device_info' => $this->requestUserAgent(),
                'status' => 'logged',
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            log_message('error', 'DmsPermissionService::logAccessDenied failed: ' . $e->getMessage());
        }
    }

    /**
     * @return string
     */
    protected function requestIp()
    {
        if (function_exists('service')) {
            try {
                return (string) service('request')->getIPAddress();
            } catch (\Throwable $e) {
                /* ignore */
            }
        }
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    }

    /**
     * @return string
     */
    protected function requestUserAgent()
    {
        return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }
}
