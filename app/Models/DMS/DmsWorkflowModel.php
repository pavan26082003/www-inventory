<?php

namespace App\Models\Dms;

/**
 * Workflow model.
 *
 * One model supports Approvals, Workflows and Version Control.
 * PHP 7.4.33 compatible.
 */
class DmsWorkflowModel extends DmsBaseModel
{
    protected $titles = array(
        'approvals' => 'Approvals',
        'workflows' => 'Workflows',
        'versions' => 'Version Control',
    );

    public function getPageData($pageSlug, array $filters = array())
    {
        $pageSlug = $this->normalizePageSlug($pageSlug);
        $data = array(
            'group' => 'workflow',
            'page_slug' => $pageSlug,
            'title' => isset($this->titles[$pageSlug]) ? $this->titles[$pageSlug] : 'Workflow',
            'filters' => $filters,
            'data_source' => 'database',
        );

        if ($pageSlug === 'approvals') {
            $queue = $this->getApprovals($filters);
            $data['approvals'] = $queue;
            $data['queue'] = $queue;
            $data['esign_requests'] = $this->getEsignRequests($filters);
            $data['stats'] = $this->buildApprovalStats($queue, $data['esign_requests']);
        } elseif ($pageSlug === 'workflows') {
            $workflows = $this->getWorkflows($filters);
            $data['workflows'] = $workflows;
            $data['workflow_steps_by_id'] = $this->getWorkflowStepsGrouped();
            $data['approval_rules'] = $this->getApprovalRules();
            $data['engine_stats'] = $this->getWorkflowEngineCounts();
            $data['permission_roles'] = $this->getPermissionRoleLabels();
            $data['stats'] = $this->buildSimpleStats($workflows, 'status');
        } else {
            $versions = $this->getVersions($filters);
            $data['versions'] = $versions;
            $data['stats'] = $this->buildSimpleStats($versions, 'status');
        }

        return $data;
    }

    public function getStatsOnly($pageSlug, array $filters = array())
    {
        $data = $this->getPageData($pageSlug, $filters);
        return isset($data['stats']) && is_array($data['stats']) ? $data['stats'] : array();
    }

    protected function normalizePageSlug($pageSlug)
    {
        $slug = strtolower(trim((string) $pageSlug));
        return $slug === 'approvals-esign' ? 'approvals' : $slug;
    }

    protected function getApprovals(array $filters = array())
    {
        // Current production schema uses dms_approvals. Keep the legacy table name
        // as a migration fallback, but never return another user's queue.
        foreach (array('dms_approvals', 'dms_approval_requests') as $table) {
            if (!$this->tableExists($table)) { continue; }
            try {
                $builder = $this->dmsDb()->table($table);
                $this->applyCommonFilters($builder, $table, $filters);
                return $builder->orderBy($this->hasColumn($table, 'created_at') ? 'created_at' : 'id', 'DESC')->limit(75)->get()->getResultArray();
            } catch (\Throwable $e) {
                log_message('warning', 'DmsWorkflowModel approvals failed for ' . $table . ': ' . $e->getMessage());
            }
        }

        $docs = $this->fallbackDocuments($filters);
        $rows = array();
        foreach ($docs as $doc) {
            $status = strtolower((string) ($doc['approval_status'] ?? $doc['status'] ?? ''));
            if (strpos($status, 'pending') !== false || strpos($status, 'review') !== false || strpos($status, 'approval') !== false) {
                $rows[] = $doc;
            }
        }
        return $rows;
    }

    protected function getEsignRequests(array $filters = array())
    {
        if (!$this->tableExists('dms_esign_requests')) {
            return array();
        }
        try {
            $builder = $this->dmsDb()->table('dms_esign_requests');
            $this->applyCommonFilters($builder, 'dms_esign_requests', $filters);
            return $builder->orderBy($this->hasColumn('dms_esign_requests', 'created_at') ? 'created_at' : 'id', 'DESC')->limit(75)->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function getWorkflows(array $filters = array())
    {
        foreach (array('dms_workflows', 'dms_workflow_rules', 'dms_approval_rules') as $table) {
            if ($this->tableExists($table)) {
                try {
                    $builder = $this->dmsDb()->table($table);
                    $this->applyCommonFilters($builder, $table, $filters);
                    $rows = $builder->orderBy($this->hasColumn($table, 'sort_order') ? 'sort_order' : 'id', 'ASC')->limit(75)->get()->getResultArray();
                    if ($table === 'dms_workflows') {
                        $stepsGrouped = $this->getWorkflowStepsGrouped();
                        foreach ($rows as &$row) {
                            $workflowId = (int) ($row['id'] ?? 0);
                            $steps = isset($stepsGrouped[$workflowId]) ? $stepsGrouped[$workflowId] : array();
                            $row['name'] = (string) ($row['workflow_name'] ?? $row['rule_name'] ?? 'Workflow #' . $workflowId);
                            $row['dept'] = (string) ($row['module_name'] ?? 'DMS');
                            $row['steps'] = count($steps);
                            $row['applies'] = trim((string) ($row['document_scope'] ?? '') . ' ' . (string) ($row['document_type'] ?? ''));
                            if ($row['applies'] === '') { $row['applies'] = 'All documents'; }
                            $row['status'] = (string) ($row['status'] ?? $row['workflow_status'] ?? 'active');
                        }
                        unset($row);
                    }
                    return $rows;
                } catch (\Throwable $e) { /* try next */ }
            }
        }
        return array();
    }

    protected function getWorkflowStepsGrouped()
    {
        $grouped = array();
        if (!$this->tableExists('dms_workflow_steps')) { return $grouped; }
        try {
            $rows = $this->dmsDb()->table('dms_workflow_steps')->orderBy('workflow_id', 'ASC')->orderBy('step_no', 'ASC')->get()->getResultArray();
            foreach ($rows as $row) {
                $workflowId = (int) ($row['workflow_id'] ?? 0);
                if ($workflowId <= 0) { continue; }
                if (!isset($grouped[$workflowId])) { $grouped[$workflowId] = array(); }
                $grouped[$workflowId][] = $row;
            }
        } catch (\Throwable $e) { return array(); }
        return $grouped;
    }

    protected function getApprovalRules()
    {
        if (!$this->tableExists('dms_approval_rules')) { return array(); }
        try { return $this->dmsDb()->table('dms_approval_rules')->orderBy('id', 'DESC')->limit(75)->get()->getResultArray(); }
        catch (\Throwable $e) { return array(); }
    }

    protected function getTemplates(array $filters = array())
    {
        if (class_exists('App\\Models\\Dms\\DmsTemplateBuilderModel')) {
            try {
                $builderModel = new \App\Models\Dms\DmsTemplateBuilderModel();
                return $builderModel->templates($filters);
            } catch (\Throwable $e) {
                log_message('warning', 'DmsWorkflowModel template builder bridge failed: ' . $e->getMessage());
            }
        }
        if ($this->tableExists('dms_templates')) {
            try {
                $builder = $this->dmsDb()->table('dms_templates');
                $this->applyCommonFilters($builder, 'dms_templates', $filters);
                $rows = $builder->orderBy($this->hasColumn('dms_templates', 'updated_at') ? 'updated_at' : 'id', 'DESC')->limit(75)->get()->getResultArray();
                $out = array();
                foreach ($rows as $row) {
                    $name = (string) ($row['template_name'] ?? $row['name'] ?? 'Template');
                    $key = (string) ($row['template_key'] ?? $row['key'] ?? '');
                    $module = (string) ($row['module_name'] ?? $row['module'] ?? 'DMS');
                    $type = (string) ($row['document_type'] ?? $row['type'] ?? 'General');
                    $out[] = array_merge($row, array(
                        'key' => $key,
                        'name' => $name,
                        'template_name' => $name,
                        'module' => $module,
                        'dept' => (string) ($row['department'] ?? $module),
                        'type' => $type,
                        'version' => (string) ($row['template_version_no'] ?? $row['version_no'] ?? '1.0'),
                        'createdBy' => (string) ($row['owner_name'] ?? $row['created_by_name'] ?? 'System'),
                        'updated' => (string) ($row['updated_at'] ?? $row['created_at'] ?? ''),
                    ));
                }
                return $out;
            } catch (\Throwable $e) { log_message('warning', 'DmsWorkflowModel templates failed: ' . $e->getMessage()); }
        }
        return $this->demoTemplates();
    }

    protected function getVersions(array $filters = array())
    {
        if ($this->tableExists('dms_document_versions')) {
            try {
                $db = $this->dmsDb();
                $builder = $db->table('dms_document_versions v');
                $builder->select('v.*, d.document_title, d.title, d.document_no, d.module_name, d.department, d.version_status AS document_version_status, d.is_checked_out, d.checked_out_by_name, d.checked_out_at');
                if ($this->tableExists('dms_documents')) {
                    $builder->join('dms_documents d', 'd.id = v.document_id', 'left');
                }
                if (!empty($filters['search'])) {
                    $term = (string) $filters['search'];
                    $builder->groupStart()
                        ->like('v.file_name', $term)
                        ->orLike('v.version_no', $term)
                        ->orLike('d.document_title', $term)
                        ->orLike('d.title', $term)
                        ->groupEnd();
                }
                if (!empty($filters['status'])) {
                    $builder->where('v.status', (string) $filters['status']);
                }
                if (!empty($filters['module'])) {
                    $builder->where('d.module_name', (string) $filters['module']);
                }
                $this->applyVersionActorScope($builder, $filters);
                $rows = $builder->orderBy($this->hasColumn('dms_document_versions', 'uploaded_at') ? 'v.uploaded_at' : 'v.id', 'DESC')->limit(100)->get()->getResultArray();
                $out = array();
                foreach ($rows as $row) {
                    $size = (int) ($row['file_size'] ?? 0);
                    $out[] = array(
                        'id' => (int) ($row['id'] ?? 0),
                        'version_id' => (int) ($row['id'] ?? 0),
                        'doc_id' => (int) ($row['document_id'] ?? 0),
                        'document_id' => (int) ($row['document_id'] ?? 0),
                        'doc' => (string) ($row['document_title'] ?? $row['title'] ?? $row['file_name'] ?? 'Document'),
                        'document_no' => (string) ($row['document_no'] ?? ''),
                        'module' => (string) ($row['module_name'] ?? ''),
                        'version' => (string) ($row['version_no'] ?? '1.0'),
                        'version_no' => (string) ($row['version_no'] ?? '1.0'),
                        'uploadedBy' => (string) ($row['created_by_name'] ?? $row['uploaded_by_name'] ?? $row['uploaded_by'] ?? ''),
                        'uploaded_by' => (string) ($row['created_by_name'] ?? $row['uploaded_by_name'] ?? $row['uploaded_by'] ?? ''),
                        'uploadedAt' => (string) ($row['uploaded_at'] ?? $row['created_at'] ?? ''),
                        'uploaded_at' => (string) ($row['uploaded_at'] ?? $row['created_at'] ?? ''),
                        'note' => (string) ($row['change_reason'] ?? ''),
                        'change_reason' => (string) ($row['change_reason'] ?? ''),
                        'size' => $this->formatWorkflowBytes($size),
                        'file_size' => $size,
                        'file_name' => (string) ($row['file_name'] ?? ''),
                        'status' => (string) ($row['status'] ?? 'Active'),
                        'version_status' => (string) ($row['version_status'] ?? 'Active'),
                        'is_current' => !empty($row['is_current']),
                        'is_locked' => !empty($row['is_locked']),
                        'source_action' => (string) ($row['source_action'] ?? 'upload'),
                        'is_checked_out' => !empty($row['is_checked_out']),
                        'checked_out_by_name' => (string) ($row['checked_out_by_name'] ?? ''),
                        'checked_out_at' => (string) ($row['checked_out_at'] ?? ''),
                    );
                }
                return $out;
            } catch (\Throwable $e) { log_message('warning', 'DmsWorkflowModel versions failed: ' . $e->getMessage()); }
        }
        return array();
    }

    protected function formatWorkflowBytes($bytes)
    {
        $bytes = (int) $bytes;
        if ($bytes >= 1073741824) { return round($bytes / 1073741824, 2) . ' GB'; }
        if ($bytes >= 1048576) { return round($bytes / 1048576, 2) . ' MB'; }
        if ($bytes >= 1024) { return round($bytes / 1024, 2) . ' KB'; }
        return $bytes > 0 ? $bytes . ' B' : '—';
    }

    protected function buildApprovalStats(array $approvals, array $esignRequests)
    {
        $stats = array('pending' => 0, 'approved' => 0, 'rejected' => 0, 'overdue' => 0, 'esign_pending' => 0, 'signed' => 0);
        foreach ($approvals as $row) {
            $status = strtolower((string) ($row['status'] ?? $row['approval_status'] ?? 'pending'));
            if (strpos($status, 'approved') !== false) { $stats['approved']++; }
            elseif (strpos($status, 'reject') !== false) { $stats['rejected']++; }
            else { $stats['pending']++; }
            $due = (string) ($row['due_date'] ?? $row['sla_due_at'] ?? '');
            if ($due !== '' && strtotime($due) !== false && strtotime($due) < time() && strpos($status, 'approved') === false) { $stats['overdue']++; }
        }
        foreach ($esignRequests as $row) {
            $status = strtolower((string) ($row['status'] ?? 'pending'));
            if (strpos($status, 'signed') !== false || strpos($status, 'completed') !== false) { $stats['signed']++; }
            else { $stats['esign_pending']++; }
        }
        return $stats;
    }

    protected function buildTemplateStats(array $templates)
    {
        $stats = array('total_templates' => count($templates), 'active' => 0, 'draft' => 0, 'inactive' => 0);
        foreach ($templates as $row) {
            $status = strtolower((string) ($row['status'] ?? ($row['is_active'] ?? 1 ? 'active' : 'inactive')));
            if (strpos($status, 'draft') !== false) { $stats['draft']++; }
            elseif (strpos($status, 'inactive') !== false || $status === '0') { $stats['inactive']++; }
            else { $stats['active']++; }
        }
        return $stats;
    }

    protected function buildSimpleStats(array $rows, $statusKey)
    {
        $stats = array('total' => count($rows), 'active' => 0, 'pending' => 0, 'closed' => 0);
        foreach ($rows as $row) {
            $status = strtolower((string) ($row[$statusKey] ?? ($row['is_active'] ?? 1 ? 'active' : 'closed')));
            if (strpos($status, 'pending') !== false || strpos($status, 'review') !== false) { $stats['pending']++; }
            elseif (strpos($status, 'closed') !== false || strpos($status, 'inactive') !== false || strpos($status, 'archive') !== false) { $stats['closed']++; }
            else { $stats['active']++; }
        }
        return $stats;
    }

    protected function fallbackDocuments(array $filters = array())
    {
        try {
            if ($this->tableExists('dms_documents')) {
                $builder = $this->dmsDb()->table('dms_documents');
                $this->applyCommonFilters($builder, 'dms_documents', $filters);
                return $builder->orderBy($this->hasColumn('dms_documents', 'updated_at') ? 'updated_at' : 'id', 'DESC')->limit(75)->get()->getResultArray();
            }
        } catch (\Throwable $e) { /* return a closed result for authenticated actors */ }
        if (!empty($filters['strict_actor_scope'])) { return array(); }
        return array();
    }

    protected function demoTemplates()
    {
        return array();
    }

    protected function applyCommonFilters($builder, $table, array $filters)
    {
        if (!empty($filters['search'])) {
            $search = (string) $filters['search'];
            $builder->groupStart();
            $used = false;
            foreach (array('title', 'document_title', 'template_name', 'workflow_name', 'document_no', 'file_name', 'approval_no', 'request_no', 'approver_name', 'signer_name') as $column) {
                if ($this->hasColumn($table, $column)) {
                    $used ? $builder->orLike($column, $search) : $builder->like($column, $search);
                    $used = true;
                }
            }
            if (!$used && $this->hasColumn($table, 'id')) { $builder->like('id', $search); }
            $builder->groupEnd();
        }

        foreach (array('module' => 'module_name', 'status' => 'status', 'document_type' => 'document_type') as $filterKey => $column) {
            if (isset($filters[$filterKey]) && $filters[$filterKey] !== '' && $this->hasColumn($table, $column)) {
                $builder->where($column, $filters[$filterKey]);
            }
        }
        if (!empty($filters['from_date']) && $this->hasColumn($table, 'created_at')) { $builder->where('created_at >=', $filters['from_date'] . ' 00:00:00'); }
        if (!empty($filters['to_date']) && $this->hasColumn($table, 'created_at')) { $builder->where('created_at <=', $filters['to_date'] . ' 23:59:59'); }

        $this->applyTenantFilter($builder, $table, $filters);
        $this->applyWorkflowActorScope($builder, $table, $filters);
    }

    protected function applyTenantFilter($builder, $table, array $filters)
    {
        $brandId = (int) ($filters['brand_id'] ?? 0);
        $branchId = (int) ($filters['branch_id'] ?? 0);
        if ($brandId > 0 && $this->hasColumn($table, 'brand_id')) { $builder->where('brand_id', $brandId); }
        if ($branchId > 0 && $this->hasColumn($table, 'branch_id')) {
            $builder->groupStart()->where('branch_id', $branchId)->orWhere('branch_id', null)->orWhere('branch_id', 0)->groupEnd();
        }
    }

    protected function applyWorkflowActorScope($builder, $table, array $filters)
    {
        if (empty($filters['strict_actor_scope']) || $this->isAdminActor($filters)) { return; }
        $userId = (int) ($filters['user_id'] ?? 0);
        if ($userId <= 0) { $builder->where('id', 0); return; }

        $directColumns = array(
            'dms_approvals' => array('approver_user_id'),
            'dms_approval_requests' => array('approver_user_id', 'assigned_to_user_id', 'reviewer_user_id'),
            'dms_workflow_tasks' => array('assigned_to_user_id'),
            'dms_esign_requests' => array('signer_user_id'),
        );
        if (isset($directColumns[$table])) {
            $columns = array_values(array_filter($directColumns[$table], function ($column) use ($table) {
                return $this->hasColumn($table, $column);
            }));
            if (empty($columns)) { $builder->where('id', 0); return; }
            $builder->groupStart();
            foreach ($columns as $index => $column) {
                $index === 0 ? $builder->where($column, $userId) : $builder->orWhere($column, $userId);
            }
            $builder->groupEnd();
            return;
        }

        if ($table === 'dms_documents') {
            $this->applyDocumentActorScope($builder, $filters, '');
            return;
        }

        if ($this->hasColumn($table, 'document_id')) {
            $ids = $this->actorAccessibleDocumentIds($filters);
            empty($ids) ? $builder->where('document_id', 0) : $builder->whereIn('document_id', $ids);
        }
    }

    protected function applyVersionActorScope($builder, array $filters)
    {
        if (empty($filters['strict_actor_scope'])) { return; }
        $brandId = (int) ($filters['brand_id'] ?? 0);
        $branchId = (int) ($filters['branch_id'] ?? 0);
        if ($brandId > 0 && $this->hasColumn('dms_documents', 'brand_id')) { $builder->where('d.brand_id', $brandId); }
        if ($branchId > 0 && $this->hasColumn('dms_documents', 'branch_id')) {
            $builder->groupStart()->where('d.branch_id', $branchId)->orWhere('d.branch_id', null)->orWhere('d.branch_id', 0)->groupEnd();
        }
        if ($this->isAdminActor($filters)) { return; }
        $ids = $this->actorAccessibleDocumentIds($filters);
        empty($ids) ? $builder->where('v.document_id', 0) : $builder->whereIn('v.document_id', $ids);
    }
    protected function applyDocumentActorScope($builder, array $filters, $alias = '')
    {
        if ($this->isAdminActor($filters)) { return; }

        $prefix = $alias !== '' ? rtrim($alias, '.') . '.' : '';
        $ids = $this->actorAccessibleDocumentIds($filters);
        if (empty($ids)) {
            $builder->where($prefix . 'id', 0);
            return;
        }
        $builder->whereIn($prefix . 'id', $ids);
    }
    protected function actorAccessibleDocumentIds(array $filters)
    {
        $userId = (int) ($filters['user_id'] ?? 0);
        $role = strtolower((string) ($filters['actor_role'] ?? 'employee'));
        if ($userId <= 0) { return array(); }

        $ids = array();
        try {
            if ($this->tableExists('dms_documents')) {
                $builder = $this->dmsDb()->table('dms_documents')->select('id');
                $brandId = (int) ($filters['brand_id'] ?? 0);
                $branchId = (int) ($filters['branch_id'] ?? 0);
                if ($brandId > 0 && $this->hasColumn('dms_documents', 'brand_id')) {
                    $builder->where('brand_id', $brandId);
                }
                if ($branchId > 0 && $this->hasColumn('dms_documents', 'branch_id')) {
                    $builder->groupStart()->where('branch_id', $branchId)
                        ->orWhere('branch_id', null)->orWhere('branch_id', 0)->groupEnd();
                }

                $trusted = array('factor_user', 'main_user_api', 'main_user_api_verified');
                $builder->groupStart();
                $used = false;

                if ($this->hasColumn('dms_documents', 'subject_user_id')
                    && $this->hasColumn('dms_documents', 'subject_user_source')) {
                    $builder->groupStart()->where('subject_user_id', $userId)
                        ->whereIn('subject_user_source', $trusted)->groupEnd();
                    $used = true;
                }
                if ($this->hasColumn('dms_documents', 'uploaded_by_user_id')
                    && $this->hasColumn('dms_documents', 'uploaded_by_user_source')) {
                    $used ? $builder->orGroupStart() : $builder->groupStart();
                    $builder->where('uploaded_by_user_id', $userId)
                        ->whereIn('uploaded_by_user_source', $trusted)->groupEnd();
                    $used = true;
                }

                if (in_array($role, array('dms_hr','hr'), true)) {
                    $columns = array('department_name','department','module_name','business_module','document_type','category_name','folder_name','record_type','related_record_type');
                    $terms = array('HR','HRMS','Human Resource','Employee','Staff','People','Talent','Recruit','Payroll','Attendance','Appraisal','Offer Letter','Appointment Letter');
                    $available = array();
                    foreach ($columns as $column) {
                        if ($this->hasColumn('dms_documents', $column)) { $available[] = $column; }
                    }
                    if (!empty($available)) {
                        $used ? $builder->orGroupStart() : $builder->groupStart();
                        $first = true;
                        foreach ($available as $column) {
                            foreach ($terms as $term) {
                                $first ? $builder->like($column, $term) : $builder->orLike($column, $term);
                                $first = false;
                            }
                        }
                        $builder->groupEnd();
                        $used = true;
                    }
                }

                if (!$used) { $builder->where('id', 0); }
                $builder->groupEnd();

                foreach ($builder->get()->getResultArray() as $row) {
                    if (!empty($row['id'])) { $ids[] = (int) $row['id']; }
                }
            }

            if ($this->tableExists('dms_document_shares')) {
                $builder = $this->dmsDb()->table('dms_document_shares')->select('document_id');
                $builder->groupStart()->where('shared_with_id', $userId);
                $email = strtolower(trim((string) ($filters['actor_email'] ?? '')));
                if ($email !== '' && $this->hasColumn('dms_document_shares', 'shared_with_email')) {
                    $builder->orWhere('LOWER(shared_with_email)', $email);
                }
                $builder->groupEnd();
                if ($this->hasColumn('dms_document_shares', 'share_status')) {
                    $builder->groupStart()->where('share_status', 'active')->orWhere('share_status', null)->orWhere('share_status', '')->groupEnd();
                }
                if ($this->hasColumn('dms_document_shares', 'expires_at')) {
                    $builder->groupStart()->where('expires_at', null)->orWhere('expires_at >=', date('Y-m-d H:i:s'))->groupEnd();
                }
                foreach ($builder->get()->getResultArray() as $row) {
                    if (!empty($row['document_id'])) { $ids[] = (int) $row['document_id']; }
                }
            }

            if ($this->tableExists('dms_approvals') && $this->hasColumn('dms_approvals', 'approver_user_id')) {
                foreach ($this->dmsDb()->table('dms_approvals')->select('document_id')
                    ->where('approver_user_id', $userId)->get()->getResultArray() as $row) {
                    if (!empty($row['document_id'])) { $ids[] = (int) $row['document_id']; }
                }
            }

            if ($this->tableExists('dms_esign_requests')) {
                $builder = $this->dmsDb()->table('dms_esign_requests')->select('document_id');
                $builder->groupStart();
                $used = false;
                if ($this->hasColumn('dms_esign_requests', 'signer_user_id')) {
                    $builder->where('signer_user_id', $userId); $used = true;
                } elseif ($this->hasColumn('dms_esign_requests', 'assigned_user_id')) {
                    $builder->where('assigned_user_id', $userId); $used = true;
                }
                $email = strtolower(trim((string) ($filters['actor_email'] ?? '')));
                if ($email !== '' && $this->hasColumn('dms_esign_requests', 'signer_email')) {
                    $used ? $builder->orWhere('LOWER(signer_email)', $email) : $builder->where('LOWER(signer_email)', $email);
                    $used = true;
                }
                if (!$used) { $builder->where('id', 0); }
                $builder->groupEnd();
                foreach ($builder->get()->getResultArray() as $row) {
                    if (!empty($row['document_id'])) { $ids[] = (int) $row['document_id']; }
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', 'DMS workflow actor scope failed: ' . $e->getMessage());
        }

        return array_values(array_unique($ids));
    }
    protected function isAdminActor(array $filters)
    {
        $role = strtolower((string) ($filters['actor_role'] ?? 'employee'));
        return !empty($filters['actor_is_admin'])
            || in_array($role, array(
                'dms_admin','admin','owner','erp_owner','brand_admin','super_admin',
                'dms_manager','manager','auditor','dms_auditor'
            ), true);
    }

    /** @return array<int,string> */
    protected function getPermissionRoleLabels()
    {
        if (!$this->tableExists('dms_roles')) { return array(); }
        try {
            $builder = $this->dmsDb()->table('dms_roles');
            if ($this->hasColumn('dms_roles', 'status')) {
                $builder->groupStart()->where('status', 'active')->orWhere('status', null)->orWhere('status', '')->groupEnd();
            }
            $rows = $builder->orderBy($this->hasColumn('dms_roles', 'sort_order') ? 'sort_order' : 'id', 'ASC')->get()->getResultArray();
            $labels = array();
            foreach ($rows as $row) {
                $label = trim((string) (($row['role_name'] ?? '') ?: ($row['role_key'] ?? '')));
                if ($label !== '') { $labels[$label] = true; }
            }
            return array_values(array_keys($labels));
        } catch (\Throwable $e) {
            log_message('warning', 'DMS workflow role lookup failed: ' . $e->getMessage());
            return array();
        }
    }

    protected function hasColumn($table, $column)
    {
        try { return in_array($column, $this->dmsDb()->getFieldNames($table), true); } catch (\Throwable $e) { return false; }
    }
}
