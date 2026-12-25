<?php

namespace App\Services\Dms;

use App\Models\Dms\DmsBaseModel;

/**
 * One permission-scoped document query used by DMS workspace/governance pages.
 *
 * This service prevents each page from inventing a different tenant, actor or
 * lifecycle query. It returns raw dms_documents rows; presentation formatting
 * remains in DmsUiDataService / page models.
 * PHP 7.4 compatible.
 */
class DmsDocumentQueryService extends DmsBaseModel
{
    /** @var DmsDocumentLifecycleService */
    protected $lifecycle;

    public function __construct(DmsDocumentLifecycleService $lifecycle = null)
    {
        $this->lifecycle = $lifecycle ?: new DmsDocumentLifecycleService();
    }

    /**
     * @param array  $filters
     * @param string $lifecycleScope active|archived|trash|disposed|all
     * @param int    $limit
     * @return array
     */
    public function query(array $filters = array(), $lifecycleScope = 'active', $limit = 100)
    {
        if (!$this->tableExists('dms_documents')) { return array(); }
        $limit = max(1, min(1000, (int) $limit));

        try {
            $builder = $this->dmsDb()->table('dms_documents');
            $this->applyTenantScope($builder, $filters);
            $this->lifecycle->applyScopeToBuilder($builder, $lifecycleScope, 'dms_documents');
            $this->applyActorScope($builder, $filters);
            $this->applyDocumentFilters($builder, $filters);

            $order = $this->columnExists('dms_documents', 'updated_at') ? 'updated_at' : 'id';
            $rows = $builder->orderBy($order, 'DESC')->limit($limit)->get()->getResultArray();
            foreach ($rows as $index => $row) {
                $rows[$index]['canonical_lifecycle_state'] = $this->lifecycle->canonicalState($row);
            }
            return $rows;
        } catch (\Throwable $e) {
            log_message('error', 'DmsDocumentQueryService::query failed: ' . $e->getMessage());

            // Never turn a SQL compatibility error into an apparently empty DMS.
            // Retry without SQL lifecycle predicates and classify the already
            // tenant/actor-scoped rows in PHP using the same canonical resolver.
            return $this->fallbackQueryWithoutSqlLifecycle(
                $filters,
                $lifecycleScope,
                $limit
            );
        }
    }

    /**
     * MySQL-safe fallback for legacy/strict-mode lifecycle schemas.
     *
     * @param array  $filters
     * @param string $lifecycleScope
     * @param int    $limit
     * @return array
     */
    protected function fallbackQueryWithoutSqlLifecycle(array $filters, $lifecycleScope, $limit)
    {
        try {
            $builder = $this->dmsDb()->table('dms_documents');
            $this->applyTenantScope($builder, $filters);
            $this->applyActorScope($builder, $filters);
            $this->applyDocumentFilters($builder, $filters);

            $order = $this->columnExists('dms_documents', 'updated_at') ? 'updated_at' : 'id';
            $rows = $builder->orderBy($order, 'DESC')->limit(1000)->get()->getResultArray();
            $scope = strtolower(trim((string) $lifecycleScope));
            $items = array();

            foreach ($rows as $row) {
                $state = $this->lifecycle->canonicalState($row);
                $include = $scope === 'all'
                    || ($scope === 'active' && $state === DmsDocumentLifecycleService::STATE_ACTIVE)
                    || ($scope === 'archived' && $state === DmsDocumentLifecycleService::STATE_ARCHIVED)
                    || (in_array($scope, array('trash', 'trashed'), true) && $state === DmsDocumentLifecycleService::STATE_TRASHED)
                    || ($scope === 'disposed' && $state === DmsDocumentLifecycleService::STATE_DISPOSED);

                if (!$include) {
                    continue;
                }

                $row['canonical_lifecycle_state'] = $state;
                $items[] = $row;
                if (count($items) >= max(1, (int) $limit)) {
                    break;
                }
            }

            return $items;
        } catch (\Throwable $fallbackError) {
            log_message(
                'error',
                'DmsDocumentQueryService fallback failed: ' . $fallbackError->getMessage()
            );
            return array();
        }
    }

    /**
     * IDs granted through shares/access/approvals/signatures for this actor.
     *
     * @param array $context
     * @return array
     */
    public function explicitDocumentIds(array $context)
    {
        $userId = (int) ($context['user_id'] ?? 0);
        if ($userId <= 0) { return array(); }

        $ids = array();
        $email = strtolower(trim((string) ($context['actor_email'] ?? $context['email'] ?? '')));
        $roleKeys = $this->contextList($context, array('role_keys', 'roles'));
        $primaryRole = strtolower(trim((string) ($context['actor_role'] ?? $context['role_key'] ?? 'employee')));
        if ($primaryRole !== '') { $roleKeys[] = $primaryRole; }
        $roleKeys = array_values(array_unique(array_filter(array_map('strtolower', $roleKeys))));
        $roleLabels = $this->roleLabels($roleKeys);
        $departmentId = (int) ($context['department_id'] ?? 0);
        $departmentName = strtolower(trim((string) ($context['department_name'] ?? $context['department'] ?? '')));
        $moduleCodes = $this->moduleCodes($context);
        $teamIds = array_values(array_unique(array_filter(array_map('intval', $this->contextList($context, array('team_ids','group_ids'))))));
        $teamNames = array_values(array_unique(array_filter(array_map('strtolower', $this->contextList($context, array('team_names','group_names','teams','groups'))))));
        // Share principals still use the independent local company key. Document
        // tenant scope itself uses the canonical Factor-format brand_id below.
        $brandId = (int) ($context['local_company_id'] ?? $context['company_id'] ?? 0);

        try {
            if ($this->tableExists('dms_document_access')) {
                $accessBuilder = $this->dmsDb()->table('dms_document_access');
                if ($this->columnExists('dms_document_access', 'status')) {
                    $accessBuilder->groupStart()->where('status', 'active')->orWhere('status', null)->orWhere('status', '')->groupEnd();
                }
                $rows = $accessBuilder->get()->getResultArray();
                foreach ($rows as $row) {
                    if (!$this->rowIsActive($row)) { continue; }
                    if ($this->accessRowMatches($row, $userId, $roleKeys, $roleLabels, $departmentId, $departmentName, $moduleCodes)) {
                        $id = (int) ($row['document_id'] ?? 0);
                        $principal = strtolower(trim((string) (($row['subject_type'] ?? '') ?: ((int) ($row['user_id'] ?? 0) > 0 ? 'user' : 'role'))));
                        if ($id > 0 && $this->broadPrincipalAllowsDocument($id, $userId, $principal)) { $ids[] = $id; }
                    }
                }
            }

            if ($this->tableExists('dms_document_shares')) {
                $rows = $this->dmsDb()->table('dms_document_shares')->get()->getResultArray();
                foreach ($rows as $row) {
                    if (!$this->shareIsActive($row)) { continue; }
                    if ($this->shareRowMatches($row, $userId, $email, $roleKeys, $roleLabels, $departmentId, $departmentName, $moduleCodes, $teamIds, $teamNames, $brandId)) {
                        $id = (int) ($row['document_id'] ?? 0);
                        $principal = strtolower(trim((string) ($row['shared_with_type'] ?? 'user')));
                        if ($id > 0 && $this->broadPrincipalAllowsDocument($id, $userId, $principal)) { $ids[] = $id; }
                    }
                }
            }

            if ($this->tableExists('dms_document_permissions')) {
                $b = $this->dmsDb()->table('dms_document_permissions')
                    ->where('is_allowed', 1)
                    ->groupStart()->where('user_id', $userId);
                foreach ($roleKeys as $roleKey) { $b->orWhere('role_key', $roleKey); }
                $b->groupEnd();
                foreach ($b->get()->getResultArray() as $row) {
                    if (!$this->rowIsActive($row)) { continue; }
                    $id = (int) ($row['document_id'] ?? 0);
                    $principal = ((int) ($row['user_id'] ?? 0) === (int) $userId) ? 'user' : 'role';
                    if ($id > 0 && $this->broadPrincipalAllowsDocument($id, $userId, $principal)) { $ids[] = $id; }
                }
            }

            if ($this->tableExists('dms_approvals')) {
                $b = $this->dmsDb()->table('dms_approvals')->select('document_id');
                if ($this->columnExists('dms_approvals', 'approver_user_id')) { $b->where('approver_user_id', $userId); }
                else { $b->where('id', 0); }
                foreach ($b->get()->getResultArray() as $row) {
                    $id = (int) ($row['document_id'] ?? 0); if ($id > 0) { $ids[] = $id; }
                }
            }

            if ($this->tableExists('dms_esign_requests')) {
                $b = $this->dmsDb()->table('dms_esign_requests')->select('document_id')->groupStart();
                $used = false;
                foreach (array('signer_user_id', 'assigned_user_id') as $column) {
                    if (!$this->columnExists('dms_esign_requests', $column)) { continue; }
                    $used ? $b->orWhere($column, $userId) : $b->where($column, $userId); $used = true;
                }
                if ($email !== '' && $this->columnExists('dms_esign_requests', 'signer_email')) {
                    $used ? $b->orWhere('LOWER(signer_email)', $email) : $b->where('LOWER(signer_email)', $email); $used = true;
                }
                if (!$used) { $b->where('id', 0); }
                $b->groupEnd();
                foreach ($b->get()->getResultArray() as $row) {
                    $id = (int) ($row['document_id'] ?? 0); if ($id > 0) { $ids[] = $id; }
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', 'DMS explicit document principal resolution failed: ' . $e->getMessage());
        }

        return array_values(array_unique(array_map('intval', $ids)));
    }

    protected function applyTenantScope($builder, array $filters)
    {
        $brandId = strtoupper(trim((string) ($filters['brand_id'] ?? '')));
        $branchId = strtoupper(trim((string) ($filters['branch_id'] ?? '')));
        $userId = (int) ($filters['user_id'] ?? 0);
        $explicitIds = array();
        if (!empty($filters['strict_actor_scope'])) {
            $explicitIds = $this->explicitDocumentIds($filters);
        }

        $allowedBrandIds = array();
        foreach ((array) ($filters['companies'] ?? $filters['allowed_brand_ids'] ?? array()) as $company) {
            $candidate = is_array($company)
                ? strtoupper(trim((string) ($company['id'] ?? '')))
                : strtoupper(trim((string) $company));
            if ($candidate !== '' && preg_match('/^BR[A-Z0-9]+$/', $candidate)) {
                $allowedBrandIds[] = $candidate;
            }
        }
        if ($brandId !== '') {
            $allowedBrandIds[] = $brandId;
        }
        $allowedBrandIds = array_values(array_unique(array_filter($allowedBrandIds)));

        // An authenticated non-admin request without a verified tenant must fail
        // closed instead of falling through to an unscoped document query.
        if (!empty($filters['strict_actor_scope']) && empty($allowedBrandIds)) {
            $builder->where('dms_documents.id', 0);
            return;
        }

        if (!empty($allowedBrandIds) && $this->columnExists('dms_documents', 'brand_id')) {
            $builder->groupStart()->whereIn('dms_documents.brand_id', $allowedBrandIds);
            if (!empty($explicitIds)) {
                $builder->orWhereIn('dms_documents.id', $explicitIds);
            }
            if ($userId > 0 && !empty($filters['strict_actor_scope'])) {
                if ($this->columnExists('dms_documents', 'subject_user_id')
                    && $this->columnExists('dms_documents', 'subject_user_source')) {
                    $builder->orGroupStart()
                        ->where('dms_documents.subject_user_id', $userId)
                        ->whereIn('dms_documents.subject_user_source', array('factor_user', 'main_user_api', 'main_user_api_verified'))
                        ->groupEnd();
                }
                if ($this->columnExists('dms_documents', 'uploaded_by_user_id')
                    && $this->columnExists('dms_documents', 'uploaded_by_user_source')) {
                    $builder->orGroupStart()
                        ->where('dms_documents.uploaded_by_user_id', $userId)
                        ->whereIn('dms_documents.uploaded_by_user_source', array('factor_user', 'main_user_api', 'main_user_api_verified'))
                        ->groupEnd();
                }
            }
            $builder->groupEnd();
        }
        if ($branchId !== '' && $this->columnExists('dms_documents', 'branch_id')) {
            $builder->groupStart()->where('dms_documents.branch_id', $branchId)
                ->orWhere('dms_documents.branch_id', null)->orWhere('dms_documents.branch_id', '')->groupEnd();
        }
    }

    protected function applyActorScope($builder, array $filters)
    {
        if (empty($filters['strict_actor_scope'])) { return; }
        $userId = (int) ($filters['user_id'] ?? 0);
        $role = strtolower(trim((string) ($filters['actor_role'] ?? 'employee')));
        $isAdmin = !empty($filters['actor_is_admin'])
            || in_array($role, array('dms_admin','admin','owner','erp_owner','brand_admin','super_admin'), true);
        if ($isAdmin || in_array($role, array('auditor','dms_auditor'), true)) { return; }
        if ($userId <= 0) { $builder->where('dms_documents.id', 0); return; }

        $explicitIds = $this->explicitDocumentIds($filters);
        $departmentId = (int) ($filters['department_id'] ?? 0);
        $departmentName = trim((string) ($filters['department_name'] ?? ''));
        $trustedSources = array('factor_user','main_user_api','main_user_api_verified');
        $isEmployee = in_array($role, array('employee', 'staff', 'user', '', 'hrms_employee', 'erp_employee', 'dms_employee'), true)
            || (bool) preg_match('/(^|_)employee(_|$)/', $role)
            || (!in_array($role, array('dms_hr','hr','dms_manager','manager','approver'), true) && !$isAdmin);

        $builder->groupStart();
        $used = false;

        // Trusted subject documents (employee's own HR/payslip/offer records).
        if ($this->columnExists('dms_documents', 'subject_user_id')) {
            $builder->groupStart()->where('dms_documents.subject_user_id', $userId);
            if ($this->columnExists('dms_documents', 'subject_user_source')) {
                $builder->whereIn('dms_documents.subject_user_source', $trustedSources);
            }
            $builder->groupEnd(); $used = true;
        }
        // Trusted uploads by this actor.
        if ($this->columnExists('dms_documents', 'uploaded_by_user_id')) {
            $used ? $builder->orGroupStart() : $builder->groupStart();
            $builder->where('dms_documents.uploaded_by_user_id', $userId);
            if ($this->columnExists('dms_documents', 'uploaded_by_user_source')) {
                $builder->whereIn('dms_documents.uploaded_by_user_source', $trustedSources);
            }
            $builder->groupEnd(); $used = true;
        }

        // Employees must NOT inherit other people's docs via untrusted owner/created_by.
        // Managers/HR may still match owned/created rows for operational queues.
        if (!$isEmployee) {
            foreach (array('owner_user_id','created_by','restricted_owner_user_id','renewal_owner_user_id') as $column) {
                if (!$this->columnExists('dms_documents', $column)) { continue; }
                $used ? $builder->orWhere('dms_documents.' . $column, $userId) : $builder->where('dms_documents.' . $column, $userId); $used = true;
            }
        }

        if (in_array($role, array('dms_hr','hr'), true)) {
            $used ? $builder->orGroupStart() : $builder->groupStart();
            $hrUsed = false;
            if ($this->columnExists('dms_documents', 'module_name')) { $builder->whereIn('dms_documents.module_name', array('HRMS','HR','Human Resources')); $hrUsed = true; }
            if ($departmentId > 0 && $this->columnExists('dms_documents', 'department_id')) { $hrUsed ? $builder->orWhere('dms_documents.department_id', $departmentId) : $builder->where('dms_documents.department_id', $departmentId); $hrUsed = true; }
            if ($departmentName !== '' && $this->columnExists('dms_documents', 'department_name')) { $hrUsed ? $builder->orWhere('dms_documents.department_name', $departmentName) : $builder->where('dms_documents.department_name', $departmentName); $hrUsed = true; }
            if (!$hrUsed) { $builder->where('dms_documents.id', 0); }
            $builder->groupEnd(); $used = true;
        }

        if (in_array($role, array('dms_manager','manager'), true)) {
            // Managers receive company-wide non-sensitive records. Confidential /
            // restricted / employee-subject records remain limited to department or explicit grant.
            $used ? $builder->orGroupStart() : $builder->groupStart();
            $sensitiveUsed = false;
            if ($this->columnExists('dms_documents', 'security_level')) {
                $builder->groupStart()->whereNotIn('dms_documents.security_level', array('confidential','restricted'))
                    ->orWhere('dms_documents.security_level', null)->orWhere('dms_documents.security_level', '')->groupEnd();
                $sensitiveUsed = true;
            }
            // Never auto-include another employee's subject dossier for managers via this branch.
            if ($this->columnExists('dms_documents', 'subject_user_id')) {
                $builder->groupStart()
                    ->where('dms_documents.subject_user_id', null)
                    ->orWhere('dms_documents.subject_user_id', 0)
                    ->orWhere('dms_documents.subject_user_id', $userId)
                    ->groupEnd();
            }
            if ($departmentId > 0 && $this->columnExists('dms_documents', 'department_id')) {
                $sensitiveUsed ? $builder->orWhere('dms_documents.department_id', $departmentId) : $builder->where('dms_documents.department_id', $departmentId); $sensitiveUsed = true;
            }
            if (!$sensitiveUsed) { $builder->where('dms_documents.id >', 0); }
            $builder->groupEnd(); $used = true;
        }

        if (!empty($explicitIds)) {
            $used ? $builder->orWhereIn('dms_documents.id', $explicitIds) : $builder->whereIn('dms_documents.id', $explicitIds); $used = true;
        }

        if (!$used) { $builder->where('dms_documents.id', 0); }
        $builder->groupEnd();
    }

    protected function applyDocumentFilters($builder, array $filters)
    {
        if (!empty($filters['exclude_vault'])) {
            if ($this->columnExists('dms_documents', 'security_level')) {
                $builder->groupStart()->whereNotIn('dms_documents.security_level', array('confidential','restricted'))
                    ->orWhere('dms_documents.security_level', null)->orWhere('dms_documents.security_level', '')->groupEnd();
            }
            if ($this->columnExists('dms_documents', 'document_scope')) {
                $builder->groupStart()->where('dms_documents.document_scope !=', 'confidential')
                    ->orWhere('dms_documents.document_scope', null)->orWhere('dms_documents.document_scope', '')->groupEnd();
            }
        }

        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $builder->groupStart(); $used = false;
            foreach (array('document_title','title','file_name','document_no','related_record_no') as $column) {
                if (!$this->columnExists('dms_documents', $column)) { continue; }
                $used ? $builder->orLike('dms_documents.' . $column, $search) : $builder->like('dms_documents.' . $column, $search); $used = true;
            }
            if (!$used) { $builder->where('dms_documents.id', 0); }
            $builder->groupEnd();
        }

        $map = array(
            'module' => 'module_name', 'department' => 'department', 'status' => 'status',
            'document_type' => 'document_type', 'confidentiality' => 'confidentiality_level',
            'folder' => 'folder_name', 'document_scope' => 'document_scope',
            'security_level' => 'security_level', 'retention_status' => 'retention_status',
            'company_document_type' => 'company_document_type',
            'company_document_category' => 'company_document_category',
            'compliance_area' => 'compliance_area', 'renewal_status' => 'renewal_status',
            'ocr_status' => 'ocr_status', 'ai_metadata_status' => 'ai_metadata_status',
        );
        foreach ($map as $key => $column) {
            if (isset($filters[$key]) && $filters[$key] !== '' && $this->columnExists('dms_documents', $column)) {
                $builder->where('dms_documents.' . $column, $filters[$key]);
            }
        }
        if (!empty($filters['from_date']) && $this->columnExists('dms_documents', 'created_at')) {
            $builder->where('dms_documents.created_at >=', (string) $filters['from_date'] . ' 00:00:00');
        }
        if (!empty($filters['to_date']) && $this->columnExists('dms_documents', 'created_at')) {
            $builder->where('dms_documents.created_at <=', (string) $filters['to_date'] . ' 23:59:59');
        }
    }

    protected function accessRowMatches(array $row, $userId, array $roleKeys, array $roleLabels, $departmentId, $departmentName, array $moduleCodes)
    {
        if ((int) ($row['user_id'] ?? 0) === (int) $userId) { return true; }
        $role = strtolower(trim((string) ($row['role_key'] ?? '')));
        if ($role !== '' && in_array($role, $roleKeys, true)) { return true; }
        if ($departmentId > 0 && (int) ($row['department_id'] ?? 0) === $departmentId) { return true; }
        $rowDepartment = strtolower(trim((string) ($row['department_name'] ?? '')));
        if ($departmentName !== '' && $rowDepartment !== '' && $rowDepartment === $departmentName) { return true; }
        $module = $this->normalizeCode((string) ($row['module_name'] ?? ''));
        if ($module !== '' && in_array($module, $moduleCodes, true)) { return true; }
        return $this->subjectMatches((string) ($row['subject_type'] ?? ''), (string) ($row['subject_value'] ?? ''), $userId, $roleKeys, $roleLabels, $departmentId, $departmentName, $moduleCodes);
    }

    protected function shareRowMatches(array $row, $userId, $email, array $roleKeys, array $roleLabels, $departmentId, $departmentName, array $moduleCodes, array $teamIds, array $teamNames, $brandId = 0)
    {
        $type = strtolower(trim((string) ($row['shared_with_type'] ?? 'user')));
        $id = (int) ($row['shared_with_id'] ?? 0);
        $name = strtolower(trim((string) ($row['shared_with_name'] ?? '')));
        $rowEmail = strtolower(trim((string) ($row['shared_with_email'] ?? '')));
        $brandId = (int) $brandId;

        if (in_array($type, array('', 'user', 'employee', 'individual'), true)) {
            return $id === (int) $userId || ($email !== '' && ($rowEmail === $email || $name === $email));
        }
        if ($type === 'external') { return $email !== '' && ($rowEmail === $email || $name === $email); }
        if ($type === 'role') {
            // "All Employees" / employee role labels map to self-service actors only.
            if (in_array($name, array('all employees', 'employee', 'employees', 'staff', 'hrms employee', 'hrms_employee'), true)) {
                return true;
            }
            return in_array($name, $roleKeys, true) || in_array($name, $roleLabels, true);
        }
        if (in_array($type, array('department','dept'), true)) { return ($departmentId > 0 && $id === $departmentId) || ($departmentName !== '' && $name === $departmentName); }
        if (in_array($type, array('module','application'), true)) { return $name !== '' && in_array($this->normalizeCode($name), $moduleCodes, true); }
        if (in_array($type, array('team','group'), true)) {
            return ($id > 0 && in_array($id, $teamIds, true))
                || ($name !== '' && in_array($name, $teamNames, true));
        }
        if ($type === 'company') {
            // Require brand match when the share targets a specific company id.
            return $id <= 0 || $brandId <= 0 || $id === $brandId;
        }
        return $id === (int) $userId;
    }

    /**
     * Role/department/module/company grants must not unlock another employee's
     * subject dossier (payslip, offer letter, ID proof). Personal User shares may.
     */
    protected function broadPrincipalAllowsDocument($documentId, $userId, $principalType)
    {
        $documentId = (int) $documentId;
        $userId = (int) $userId;
        $type = strtolower(trim((string) $principalType));
        if (in_array($type, array('', 'user', 'employee', 'individual', 'external'), true)) {
            return true;
        }
        if ($documentId <= 0 || !$this->tableExists('dms_documents')) {
            return false;
        }
        try {
            $doc = $this->dmsDb()->table('dms_documents')->select('id, subject_user_id, document_scope, company_document_type')
                ->where('id', $documentId)->get()->getRowArray();
            if (empty($doc)) { return false; }
            $subjectId = (int) ($doc['subject_user_id'] ?? 0);
            $scope = strtolower(trim((string) ($doc['document_scope'] ?? '')));
            // Company policies / handbooks may be shared to All Employees even if a
            // legacy subject_user_id was stamped incorrectly.
            if ($scope === 'company_general') {
                return true;
            }
            if ($subjectId > 0 && $subjectId !== $userId) {
                // Another person's employee record — broad role/company grants never apply.
                return false;
            }
            if ($scope === 'employee' && $subjectId > 0 && $subjectId !== $userId) {
                return false;
            }
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function subjectMatches($type, $value, $userId, array $roleKeys, array $roleLabels, $departmentId, $departmentName, array $moduleCodes)
    {
        $type = strtolower(trim($type)); $value = strtolower(trim($value));
        if ($type === 'user') { return (int) $value === (int) $userId; }
        if ($type === 'role') { return in_array($value, $roleKeys, true) || in_array($value, $roleLabels, true); }
        if ($type === 'department') { return ((int) $value > 0 && (int) $value === (int) $departmentId) || ($departmentName !== '' && $value === $departmentName); }
        if ($type === 'module') { return in_array($this->normalizeCode($value), $moduleCodes, true); }
        return false;
    }

    protected function rowIsActive(array $row)
    {
        if (!empty($row['expires_at']) && strtotime((string) $row['expires_at']) < time()) { return false; }
        if (!empty($row['valid_from']) && strtotime((string) $row['valid_from']) > time()) { return false; }
        if (!empty($row['revoked_at'])) { return false; }
        $status = strtolower(trim((string) ($row['status'] ?? 'active')));
        return $status === '' || in_array($status, array('active','approved','granted'), true);
    }

    protected function shareIsActive(array $row)
    {
        if (!empty($row['expires_at']) && strtotime((string) $row['expires_at']) < time()) { return false; }
        if (!empty($row['valid_from']) && strtotime((string) $row['valid_from']) > time()) { return false; }
        if (!empty($row['revoked_at'])) { return false; }
        $status = strtolower(trim((string) ($row['share_status'] ?? 'active')));
        return $status === '' || $status === 'active';
    }

    protected function contextList(array $context, array $keys)
    {
        $out = array();
        foreach ($keys as $key) {
            $value = $context[$key] ?? array();
            if (is_string($value)) { $value = preg_split('/[,;|]+/', $value); }
            if (!is_array($value)) { continue; }
            foreach ($value as $item) {
                if (is_array($item)) { $item = $item['code'] ?? $item['key'] ?? $item['name'] ?? $item['id'] ?? ''; }
                $item = trim((string) $item); if ($item !== '') { $out[] = $item; }
            }
        }
        return array_values(array_unique($out));
    }

    protected function moduleCodes(array $context)
    {
        $items = $this->contextList($context, array('module_codes','modules','allowed_modules','erp_modules','applications'));
        $out = array();
        foreach ($items as $item) { $out[] = $this->normalizeCode($item); }
        return array_values(array_unique(array_filter($out)));
    }

    protected function roleLabels(array $roleKeys)
    {
        $labels = array();
        foreach ($roleKeys as $role) {
            $labels[] = $role;
            $labels[] = str_replace('_', ' ', preg_replace('/^dms_/', '', $role));
        }
        return array_values(array_unique(array_filter(array_map('strtolower', $labels))));
    }

    protected function normalizeCode($value)
    {
        return strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', (string) $value), '_'));
    }

    protected function columnExists($table, $column)
    {
        try { return $this->tableExists($table) && $this->dmsDb()->fieldExists((string) $column, (string) $table); }
        catch (\Throwable $e) { return false; }
    }
}
