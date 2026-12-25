<?php

namespace App\Services\Dms;

use App\Models\Dms\DmsBaseModel;

/**
 * Canonical document action resolver.
 *
 * Resolves RBAC/document ownership through DmsPermissionService and augments it
 * with explicit user, role, department, team and ERP-module share principals.
 * Permission hierarchy: Viewer < Commenter < Editor < Manager.
 * PHP 7.4 compatible.
 */
class DocumentAccessService extends DmsBaseModel
{
    /** @var DmsPermissionService */
    protected $permissions;

    /** @var array<int,array<int,array<string,mixed>>> Shares per document for this request. */
    protected $shareCache = array();

    /** @var array<int,array<string,mixed>|null> Document rows per document for this request. */
    protected $documentCache = array();

    public function __construct(DmsPermissionService $permissions = null)
    {
        $this->permissions = $permissions ?: new DmsPermissionService();
    }

    public function normalizePermissionLevel($level)
    {
        $level = strtolower(trim((string) $level));
        if (in_array($level, array('manager','admin','owner','manage'), true)) { return 'manager'; }
        if (in_array($level, array('editor','edit','contribute','upload','edit metadata'), true)) { return 'editor'; }
        if (in_array($level, array('commenter','comment'), true)) { return 'commenter'; }
        return 'viewer';
    }

    public function permissionRank($level)
    {
        $map = array('viewer' => 1, 'commenter' => 2, 'editor' => 3, 'manager' => 4);
        $normalized = $this->normalizePermissionLevel($level);
        return (int) ($map[$normalized] ?? 1);
    }

    public function levelAllows($grantedLevel, $neededLevel)
    {
        return $this->permissionRank($grantedLevel) >= $this->permissionRank($neededLevel);
    }

    public function canView($documentId, array $userContext = array())
    {
        return $this->permissions->canViewDocument((int) $documentId, $userContext)
            || $this->shareAllows((int) $documentId, 'viewer', $userContext);
    }

    public function canDownload($documentId, array $userContext = array())
    {
        // Share-first: Viewer/Commenter never download unless allow_download is explicitly on.
        // Editor/Manager shares may download. Own/RBAC download still applies when not share-only.
        $shares = $this->activeSharesForActor((int) $documentId, $userContext);
        $hasViewerOnlyShare = false;
        foreach ($shares as $share) {
            $level = $this->normalizePermissionLevel((string) ($share['permission_level'] ?? 'Viewer'));
            if (in_array($level, array('viewer', 'commenter'), true)) {
                $hasViewerOnlyShare = true;
                if (!empty($share['allow_download'])) {
                    return true;
                }
                continue;
            }
            if ($this->levelAllows($level, 'editor') || !empty($share['allow_download'])) {
                return true;
            }
        }

        // Owned / HR / manager RBAC path — but do not let a Viewer share escalate via RBAC
        // when the actor only has access through that share (no trusted ownership).
        if ($this->permissions->canDownloadDocument((int) $documentId, $userContext)) {
            if ($hasViewerOnlyShare && !$this->actorOwnsOrSubjectsDocument((int) $documentId, $userContext)) {
                // Explicit Viewer share without allow_download wins over generic role download.
                $hasElevatedShare = false;
                foreach ($shares as $share) {
                    if ($this->levelAllows((string) ($share['permission_level'] ?? ''), 'editor') || !empty($share['allow_download'])) {
                        $hasElevatedShare = true;
                        break;
                    }
                }
                if (!$hasElevatedShare) {
                    return false;
                }
            }
            return true;
        }
        return false;
    }

    protected function actorOwnsOrSubjectsDocument($documentId, array $userContext)
    {
        $documentId = (int) $documentId;
        $userId = (int) ($userContext['user_id'] ?? 0);
        if ($userId <= 0 || !$this->tableExists('dms_documents')) { return false; }
        try {
            if (!array_key_exists($documentId, $this->documentCache)) {
                $this->documentCache[$documentId] = $this->dmsDb()->table('dms_documents')
                    ->where('id', $documentId)->get()->getRowArray();
            }
            $doc = $this->documentCache[$documentId];
            if (empty($doc)) { return false; }
            $trusted = array('factor_user', 'main_user_api', 'main_user_api_verified');
            return ((int) ($doc['subject_user_id'] ?? 0) === $userId
                    && in_array(strtolower((string) ($doc['subject_user_source'] ?? '')), $trusted, true))
                || ((int) ($doc['uploaded_by_user_id'] ?? 0) === $userId
                    && in_array(strtolower((string) ($doc['uploaded_by_user_source'] ?? '')), $trusted, true))
                || ((int) ($doc['owner_user_id'] ?? 0) === $userId);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function canComment($documentId, array $userContext = array())
    {
        // Viewer alone must never imply Commenter.
        return $this->permissions->canManageDocument((int) $documentId, $userContext)
            || $this->shareAllows((int) $documentId, 'commenter', $userContext);
    }

    public function canEdit($documentId, array $userContext = array())
    {
        return $this->permissions->canManageDocument((int) $documentId, $userContext)
            || $this->shareAllows((int) $documentId, 'editor', $userContext);
    }

    public function canUploadVersion($documentId, array $userContext = array())
    {
        return $this->canEdit($documentId, $userContext);
    }

    public function canShare($documentId, array $userContext = array())
    {
        if ($this->permissions->canShareDocument((int) $documentId, $userContext)) { return true; }
        foreach ($this->activeSharesForActor((int) $documentId, $userContext) as $share) {
            if ($this->levelAllows((string) ($share['permission_level'] ?? ''), 'manager') || !empty($share['allow_reshare'])) {
                return true;
            }
        }
        return false;
    }

    public function canManageAccess($documentId, array $userContext = array())
    {
        return $this->permissions->canManageDocument((int) $documentId, $userContext)
            || $this->shareAllows((int) $documentId, 'manager', $userContext);
    }

    public function canApprove($documentId, array $userContext = array())
    {
        return $this->permissions->canApproveDocument((int) $documentId, $userContext);
    }

    public function canSign($documentId, array $userContext = array())
    {
        return $this->permissions->canSignDocument((int) $documentId, $userContext);
    }

    public function canDelete($documentId, array $userContext = array())
    {
        return $this->permissions->canManageDocument((int) $documentId, $userContext);
    }

    public function canArchive($documentId, array $userContext = array())
    {
        return $this->permissions->canManageDocument((int) $documentId, $userContext);
    }

    public function capabilities($documentId, array $userContext = array())
    {
        $documentId = (int) $documentId;
        return array(
            'can_view' => $this->canView($documentId, $userContext),
            'can_download' => $this->canDownload($documentId, $userContext),
            'can_comment' => $this->canComment($documentId, $userContext),
            'can_edit' => $this->canEdit($documentId, $userContext),
            'can_upload_version' => $this->canUploadVersion($documentId, $userContext),
            'can_share' => $this->canShare($documentId, $userContext),
            'can_manage_access' => $this->canManageAccess($documentId, $userContext),
            'can_approve' => $this->canApprove($documentId, $userContext),
            'can_sign' => $this->canSign($documentId, $userContext),
            'can_delete' => $this->canDelete($documentId, $userContext),
            'can_archive' => $this->canArchive($documentId, $userContext),
        );
    }

    protected function shareAllows($documentId, $neededLevel, array $userContext)
    {
        foreach ($this->activeSharesForActor($documentId, $userContext) as $row) {
            if ($this->levelAllows((string) ($row['permission_level'] ?? 'Viewer'), $neededLevel)) { return true; }
        }
        return false;
    }

    protected function activeSharesForActor($documentId, array $userContext)
    {
        $documentId = (int) $documentId;
        $userContext = !empty($userContext) ? $userContext : $this->permissions->getUserContext();
        if (!$this->tableExists('dms_document_shares')) { return array(); }
        if (array_key_exists($documentId, $this->shareCache)) {
            return $this->shareCache[$documentId];
        }

        try {
            $rows = $this->dmsDb()->table('dms_document_shares')
                ->where('document_id', $documentId)->get()->getResultArray();
            $out = array();
            foreach ($rows as $row) {
                if (!$this->shareIsActive($row) || !$this->shareMatchesActor($row, $userContext)) { continue; }
                $out[] = $row;
            }
            $this->shareCache[$documentId] = $out;
            return $out;
        } catch (\Throwable $e) {
            log_message('error', 'DocumentAccessService::activeSharesForActor failed: ' . $e->getMessage());
            return array();
        }
    }

    protected function shareMatchesActor(array $row, array $context)
    {
        $type = strtolower(trim((string) ($row['shared_with_type'] ?? 'user')));
        $id = (int) ($row['shared_with_id'] ?? 0);
        $name = strtolower(trim((string) ($row['shared_with_name'] ?? '')));
        $shareEmail = strtolower(trim((string) ($row['shared_with_email'] ?? '')));
        $userId = (int) ($context['user_id'] ?? 0);
        $email = strtolower(trim((string) ($context['email'] ?? $context['actor_email'] ?? '')));

        if (in_array($type, array('', 'user','employee','individual'), true)) {
            return $id === $userId || ($email !== '' && ($shareEmail === $email || $name === $email));
        }
        if ($type === 'external') { return $email !== '' && ($shareEmail === $email || $name === $email); }

        $roles = $this->contextValues($context, array('role_keys','roles'));
        $primaryRole = strtolower(trim((string) ($context['role_key'] ?? $context['actor_role'] ?? '')));
        if ($primaryRole !== '') { $roles[] = $primaryRole; }
        $roleLabels = array();
        foreach ($roles as $role) {
            $roleLabels[] = strtolower($role);
            $roleLabels[] = strtolower(str_replace('_', ' ', preg_replace('/^dms_/', '', $role)));
        }
        if ($type === 'role') { return in_array($name, array_values(array_unique($roleLabels)), true); }

        $departmentId = (int) ($context['department_id'] ?? 0);
        $departmentName = strtolower(trim((string) ($context['department_name'] ?? $context['department'] ?? '')));
        if (in_array($type, array('department','dept'), true)) {
            return ($departmentId > 0 && $id === $departmentId) || ($departmentName !== '' && $name === $departmentName);
        }

        if (in_array($type, array('module','application'), true)) {
            $modules = array();
            foreach ($this->contextValues($context, array('module_codes','modules','allowed_modules','erp_modules','applications')) as $module) {
                $modules[] = $this->normalizeCode($module);
            }
            return $name !== '' && in_array($this->normalizeCode($name), array_values(array_unique($modules)), true);
        }

        if (in_array($type, array('team','group'), true)) {
            $teamIds = array_map('intval', $this->contextValues($context, array('team_ids','group_ids')));
            $teamNames = array_map('strtolower', $this->contextValues($context, array('team_names','group_names','teams','groups')));
            return ($id > 0 && in_array($id, $teamIds, true)) || ($name !== '' && in_array($name, $teamNames, true));
        }

        if ($type === 'company') {
            $localCompanyId = (int) ($context['local_company_id'] ?? $context['company_id'] ?? 0);
            return $id <= 0 || $localCompanyId <= 0 || $id === $localCompanyId;
        }

        return false;
    }

    protected function shareIsActive(array $row)
    {
        if (!empty($row['revoked_at'])) { return false; }
        if (!empty($row['expires_at']) && strtotime((string) $row['expires_at']) < time()) { return false; }
        if (!empty($row['valid_from']) && strtotime((string) $row['valid_from']) > time()) { return false; }
        $status = strtolower(trim((string) ($row['share_status'] ?? 'active')));
        return $status === '' || $status === 'active';
    }

    protected function contextValues(array $context, array $keys)
    {
        $values = array();
        foreach ($keys as $key) {
            $items = $context[$key] ?? array();
            if (is_string($items)) { $items = preg_split('/[,;|]+/', $items); }
            if (!is_array($items)) { continue; }
            foreach ($items as $item) {
                if (is_array($item)) { $item = $item['code'] ?? $item['key'] ?? $item['name'] ?? $item['id'] ?? ''; }
                $item = trim((string) $item); if ($item !== '') { $values[] = $item; }
            }
        }
        return array_values(array_unique($values));
    }

    protected function normalizeCode($value)
    {
        return strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', (string) $value), '_'));
    }
}
