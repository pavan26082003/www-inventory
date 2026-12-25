<?php

namespace App\Models\Dms;

use App\Services\Dms\DmsDocumentQueryService;

/**
 * Workspace model.
 *
 * One model supports the workspace group pages:
 * Dashboard, Document Library, My Documents, Upload Center, Folders & Categories.
 * PHP 7.4.33 compatible.
 */
class DmsWorkspaceModel extends DmsBaseModel
{

    /** @var DmsDocumentQueryService|null */
    protected $documentQueryService;

    protected function documentQueryService()
    {
        if (!$this->documentQueryService instanceof DmsDocumentQueryService) {
            $this->documentQueryService = new DmsDocumentQueryService();
        }
        return $this->documentQueryService;
    }

    protected $titles = array(
        'dashboard' => 'Dashboard',
        'document-library' => 'Document Library',
        'confidential-vault' => 'Confidential Vault',
        'my-documents' => 'My Documents',
        'upload-center' => 'Upload Center',
        'folders-categories' => 'Folders & Categories',
    );

    public function getPageData($pageSlug, array $filters = array())
    {
        $pageSlug = $this->normalizePageSlug($pageSlug);
        $documents = $this->getDocuments($this->documentFiltersForPage($pageSlug, $filters));
        $stats = $this->buildDocumentStats($documents);

        $data = array(
            'group' => 'workspace',
            'page_slug' => $pageSlug,
            'title' => isset($this->titles[$pageSlug]) ? $this->titles[$pageSlug] : 'Workspace',
            'stats' => $stats,
            'documents' => $documents,
            'recent_documents' => array_slice($documents, 0, 10),
            'activity' => $this->getActivityForDocuments($documents, $filters, 20),
            'filters' => $filters,
            'data_source' => $this->tableExists('dms_documents') ? 'database' : 'unavailable',
            'company_documents' => $this->buildCompanyDocumentSummary($documents),
        );

        if ($pageSlug === 'dashboard') {
            $data['completeness'] = $this->buildCompletenessSummary($documents);
            $data['missing_radar'] = $this->buildMissingRadar($documents);
        } elseif ($pageSlug === 'upload-center') {
            $data['upload_queue'] = $this->getUploadQueue(25);
            $data['metadata_fields'] = $this->getMetadataFields();
            $data['document_types'] = $this->getDocumentTypeRows();
            $data['ai_suggestions'] = $this->getAiSuggestionSummary();
            $data['company_document_catalog'] = $this->getCompanyDocumentBootstrap();
            $data['ocr'] = class_exists('\\App\\Models\\Dms\\DmsOcrModel') ? (new \App\Models\Dms\DmsOcrModel())->getOcrBootstrap() : array();
        } elseif ($pageSlug === 'folders-categories') {
            $data['folders'] = $this->buildFolders($documents);
            $data['categories'] = $this->buildCategories($documents);
        }

        return $data;
    }

    public function getStatsOnly($pageSlug, array $filters = array())
    {
        $pageSlug = $this->normalizePageSlug($pageSlug);
        $documents = $this->getDocuments($this->documentFiltersForPage($pageSlug, $filters));
        return $this->buildDocumentStats($documents);
    }

    protected function normalizePageSlug($pageSlug)
    {
        $slug = strtolower(trim((string) $pageSlug));
        $legacy = array(
            'document-vault' => 'document-library',
            'upload-documents' => 'upload-center',
        );
        return isset($legacy[$slug]) ? $legacy[$slug] : $slug;
    }
    protected function documentFiltersForPage($pageSlug, array $filters)
    {
        // Actor scoping is applied by applyActorDocumentScope(). Do not add a
        // legacy owner_user_id filter here because Factor IDs and old local IDs
        // can have the same numeric value.
        $filters['page_slug'] = $pageSlug;
        if (in_array($pageSlug, array('document-library', 'my-documents', 'folders-categories', 'dashboard'), true)) {
            $filters['exclude_vault'] = 1;
        }
        return $filters;
    }

    public function getDocuments(array $filters = array(), $limit = 75)
    {
        try {
            $rows = $this->documentQueryService()->query($filters, 'active', (int) $limit);
            $items = array();
            $access = class_exists('\\App\\Services\\Dms\\DocumentAccessService')
                ? new \App\Services\Dms\DocumentAccessService()
                : null;
            // DocumentAccessService expects user_id/email/role_key/permissions shape.
            $accessCtx = $filters;
            if (empty($accessCtx['email']) && !empty($accessCtx['actor_email'])) {
                $accessCtx['email'] = $accessCtx['actor_email'];
            }
            if (empty($accessCtx['role_key']) && !empty($accessCtx['actor_role'])) {
                $accessCtx['role_key'] = $accessCtx['actor_role'];
            }
            if (!isset($accessCtx['is_admin']) && !empty($accessCtx['actor_is_admin'])) {
                $accessCtx['is_admin'] = 1;
            }
            foreach ($rows as $row) {
                $doc = $this->formatWorkspaceDocument($row);
                if ($access) {
                    try {
                        $caps = $access->capabilities((int) ($doc['id'] ?? $row['id'] ?? 0), $accessCtx);
                        $doc = array_merge($doc, $caps);
                    } catch (\Throwable $e) {
                        // keep list usable without caps
                    }
                }
                $items[] = $doc;
            }
            return $items;
        } catch (\Throwable $e) {
            log_message('warning', 'DmsWorkspaceModel central document read failed: ' . $e->getMessage());
            return array();
        }
    }

    protected function applyActorDocumentScope($builder, array $filters)
    {
        if (empty($filters['strict_actor_scope'])) { return; }

        $userId = (int) ($filters['user_id'] ?? 0);
        $role = strtolower((string) ($filters['actor_role'] ?? 'employee'));
        $isAdmin = !empty($filters['actor_is_admin'])
            || in_array($role, array('dms_admin','admin','erp_owner','brand_admin','owner'), true);
        $brandId = (int) ($filters['brand_id'] ?? 0);
        $branchId = (int) ($filters['branch_id'] ?? 0);

        if ($brandId > 0 && $this->hasColumn('dms_documents', 'brand_id')) {
            $builder->where('brand_id', $brandId);
        }
        if ($branchId > 0 && $this->hasColumn('dms_documents', 'branch_id')) {
            $builder->groupStart()->where('branch_id', $branchId)
                ->orWhere('branch_id', null)->orWhere('branch_id', 0)->groupEnd();
        }

        if ($isAdmin || in_array($role, array('dms_manager','manager','auditor','dms_auditor'), true)) {
            return;
        }
        if ($userId <= 0) { $builder->where('id', 0); return; }

        $ids = $this->actorAccessibleDocumentIds($userId, $role, $filters);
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

        if (in_array($role, array('dms_hr', 'hr'), true)) {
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

        if (!empty($ids)) {
            $used ? $builder->orWhereIn('id', $ids) : $builder->whereIn('id', $ids);
            $used = true;
        }

        if (!$used) { $builder->where('id', 0); }
        $builder->groupEnd();
    }
    protected function actorAccessibleDocumentIds($userId, $role, array $filters = array())
    {
        $ids = array();
        $userId = (int) $userId;
        if ($userId <= 0) { return $ids; }

        try {
            if ($this->tableExists('dms_document_access')) {
                $builder = $this->dmsDb()->table('dms_document_access')->select('document_id')
                    ->groupStart()->where('user_id', $userId)->orWhere('role_key', $role)->groupEnd();
                if ($this->hasColumn('dms_document_access', 'status')) { $builder->where('status', 'active'); }
                if ($this->hasColumn('dms_document_access', 'expires_at')) {
                    $builder->groupStart()->where('expires_at', null)->orWhere('expires_at >=', date('Y-m-d H:i:s'))->groupEnd();
                }
                foreach ($builder->get()->getResultArray() as $row) {
                    if (!empty($row['document_id'])) { $ids[] = (int) $row['document_id']; }
                }
            }

            if ($this->tableExists('dms_document_permissions')) {
                $builder = $this->dmsDb()->table('dms_document_permissions')->select('document_id')
                    ->where('is_allowed', 1)
                    ->groupStart()->where('user_id', $userId)->orWhere('role_key', $role)->groupEnd();
                if ($this->hasColumn('dms_document_permissions', 'expires_at')) {
                    $builder->groupStart()->where('expires_at', null)->orWhere('expires_at >=', date('Y-m-d H:i:s'))->groupEnd();
                }
                foreach ($builder->get()->getResultArray() as $row) {
                    if (!empty($row['document_id'])) { $ids[] = (int) $row['document_id']; }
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
            log_message('warning', 'DMS actor document scope failed: ' . $e->getMessage());
        }

        return array_values(array_unique($ids));
    }

    protected function formatWorkspaceDocument(array $row)
    {
        $doc = $this->normalizeDocumentLifecycle($row);
        $doc['document_no'] = (string) ($doc['document_no'] ?? ('DMS-' . ($doc['id'] ?? '')));
        $doc['title'] = (string) ($doc['title'] ?? $doc['document_title'] ?? $doc['file_name'] ?? 'Untitled');
        $doc['type'] = (string) ($doc['type'] ?? $doc['document_type'] ?? 'Document');
        $doc['category'] = (string) ($doc['category'] ?? $doc['category_name'] ?? $doc['document_type'] ?? '—');
        $doc['folder'] = (string) ($doc['folder'] ?? $doc['folder_name'] ?? $doc['module_name'] ?? 'General');
        $doc['department'] = (string) ($doc['department'] ?? $doc['department_name'] ?? $doc['module_name'] ?? 'DMS');
        $doc['owner'] = (string) ($doc['owner'] ?? $doc['owner_name'] ?? 'Unassigned');
        $doc['status'] = (string) ($doc['status'] ?? 'Uploaded');
        $doc['version'] = (string) ($doc['version'] ?? $doc['version_no'] ?? $doc['current_version'] ?? '1.0');
        $doc['document_scope_label'] = $this->getScopeLabel($doc['document_scope']);
        $doc['source_type_label'] = $this->getSourceTypeLabel($doc['source_type']);
        $doc['lifecycle_status_label'] = $this->humanizeLifecycleKey($doc['lifecycle_status']);
        $doc['workflow_status_label'] = $this->humanizeLifecycleKey($doc['workflow_status']);
        $doc['approval_status_label'] = $this->humanizeLifecycleKey($doc['approval_status']);
        $doc['esign_status_label'] = $this->humanizeLifecycleKey($doc['esign_status']);
        $doc['version_status_label'] = $this->humanizeLifecycleKey($doc['version_status']);
        $doc['retention_status_label'] = $this->humanizeLifecycleKey($doc['retention_status']);
        $doc['security_level_label'] = $this->humanizeLifecycleKey($doc['security_level']);
        $doc['ocr_status'] = (string) ($doc['ocr_status'] ?? 'not_started');
        $doc['ocr_status_label'] = $this->humanizeLifecycleKey($doc['ocr_status']);
        $doc['ocr_provider'] = (string) ($doc['ocr_provider'] ?? '');
        $doc['ocr_confidence_score'] = isset($doc['ocr_confidence_score']) ? (float) $doc['ocr_confidence_score'] : 0;
        $doc['ai_metadata_status'] = (string) ($doc['ai_metadata_status'] ?? 'not_started');
        $doc['ai_metadata_status_label'] = $this->humanizeLifecycleKey($doc['ai_metadata_status']);
        $doc['ai_classification_status'] = (string) ($doc['ai_classification_status'] ?? 'not_started');
        $doc['ai_classification_status_label'] = $this->humanizeLifecycleKey($doc['ai_classification_status']);
        if (($doc['document_scope'] ?? '') === 'company_general') {
            $doc = $this->normalizeCompanyDocumentFields($doc);
            if (!empty($doc['company_document_type_label'])) {
                $doc['type'] = (string) $doc['company_document_type_label'];
                $doc['document_type'] = (string) $doc['company_document_type_label'];
            }
            if (!empty($doc['company_document_category'])) {
                $doc['category'] = (string) $doc['company_document_category'];
            }
        }
        return $doc;
    }

    protected function buildDocumentStats(array $documents)
    {
        $stats = array(
            'total_documents' => count($documents),
            'pending_approvals' => 0,
            'expiring_soon' => 0,
            'published' => 0,
            'archived' => 0,
            'active_shares' => 0,
            'confidential' => 0,
            'draft' => 0,
            'company_documents' => 0,
            'company_expiring_soon' => 0,
            'company_expired' => 0,
            'mandatory_company_missing' => 0,
            'ocr_pending' => 0,
            'ocr_completed' => 0,
            'metadata_review' => 0,
        );

        $today = strtotime(date('Y-m-d'));
        $next30 = strtotime('+30 days');
        foreach ($documents as $doc) {
            $status = strtolower((string) ($doc['status'] ?? $doc['approval_status'] ?? ''));
            $conf = strtolower((string) ($doc['confidentiality_level'] ?? $doc['confidentiality'] ?? ''));
            $expiry = (string) ($doc['expiry_date'] ?? $doc['valid_to'] ?? '');

            if (strpos($status, 'pending') !== false || strpos($status, 'review') !== false || strpos($status, 'approval') !== false) { $stats['pending_approvals']++; }
            if (strpos($status, 'publish') !== false || strpos($status, 'approved') !== false || strpos($status, 'signed') !== false || strpos($status, 'active') !== false) { $stats['published']++; }
            if (strpos($status, 'archive') !== false) { $stats['archived']++; }
            if (strpos($status, 'draft') !== false) { $stats['draft']++; }
            if (strpos($conf, 'confidential') !== false || strpos($conf, 'restricted') !== false || strpos($conf, 'legal') !== false) { $stats['confidential']++; }
            $ocrStatus = strtolower((string) ($doc['ocr_status'] ?? 'not_started'));
            $metadataStatus = strtolower((string) ($doc['ai_metadata_status'] ?? $doc['metadata_review_status'] ?? ''));
            if (in_array($ocrStatus, array('queued', 'processing', 'review_required'), true)) { $stats['ocr_pending']++; }
            if ($ocrStatus === 'completed') { $stats['ocr_completed']++; }
            if (strpos($metadataStatus, 'review') !== false || strtolower((string) ($doc['lifecycle_status'] ?? '')) === 'metadata_review') { $stats['metadata_review']++; }
            if (($doc['document_scope'] ?? '') === 'company_general') {
                $stats['company_documents']++;
            }
            if ($expiry !== '') {
                $ts = strtotime($expiry);
                if ($ts !== false && $ts >= $today && $ts <= $next30) {
                    $stats['expiring_soon']++;
                    if (($doc['document_scope'] ?? '') === 'company_general') { $stats['company_expiring_soon']++; }
                }
                if ($ts !== false && $ts < $today && (($doc['document_scope'] ?? '') === 'company_general')) {
                    $stats['company_expired']++;
                }
            }
        }

        $companySummary = $this->buildCompanyDocumentSummary($documents);
        $stats['mandatory_company_missing'] = count($companySummary['required_missing']);
        $documentIds = array();
        foreach ($documents as $document) {
            $id = (int) ($document['id'] ?? $document['db_id'] ?? 0);
            if ($id > 0) { $documentIds[] = $id; }
        }
        $stats['active_shares'] = $this->countActiveSharesForDocuments($documentIds);

        return $stats;
    }

    protected function buildCompanyDocumentSummary(array $documents)
    {
        $summary = array(
            'total' => 0,
            'expired' => 0,
            'expiring_soon' => 0,
            'by_category' => array(),
            'by_compliance_area' => array(),
            'renewal_queue' => array(),
            'required_missing' => array(),
        );
        $today = strtotime(date('Y-m-d'));
        $next60 = strtotime('+60 days');
        $seenTypes = array();

        foreach ($documents as $doc) {
            if (($doc['document_scope'] ?? '') !== 'company_general') {
                continue;
            }
            $summary['total']++;
            $typeKey = (string) ($doc['company_document_type'] ?? '');
            if ($typeKey !== '') { $seenTypes[$typeKey] = true; }
            $category = trim((string) ($doc['company_document_category'] ?? $doc['category'] ?? 'Company Document'));
            $area = trim((string) ($doc['compliance_area'] ?? 'General Compliance'));
            if ($category === '') { $category = 'Company Document'; }
            if ($area === '') { $area = 'General Compliance'; }
            if (!isset($summary['by_category'][$category])) { $summary['by_category'][$category] = 0; }
            if (!isset($summary['by_compliance_area'][$area])) { $summary['by_compliance_area'][$area] = 0; }
            $summary['by_category'][$category]++;
            $summary['by_compliance_area'][$area]++;
            $expiry = (string) ($doc['valid_to'] ?? $doc['expiry_date'] ?? '');
            if ($expiry !== '') {
                $ts = strtotime($expiry);
                if ($ts !== false && $ts < $today) {
                    $summary['expired']++;
                    $summary['renewal_queue'][] = $doc;
                } elseif ($ts !== false && $ts <= $next60) {
                    $summary['expiring_soon']++;
                    $summary['renewal_queue'][] = $doc;
                }
            }
        }

        foreach ($this->getCompanyDocumentTypeCatalog() as $type) {
            $key = (string) ($type['type_key'] ?? '');
            if ($key !== '' && !empty($type['is_mandatory']) && empty($seenTypes[$key])) {
                $summary['required_missing'][] = array(
                    'type_key' => $key,
                    'type_label' => (string) ($type['type_label'] ?? $this->humanizeLifecycleKey($key)),
                    'compliance_area' => (string) ($type['compliance_area'] ?? 'General Compliance'),
                    'criticality' => (string) ($type['criticality'] ?? 'high'),
                );
            }
        }

        $summary['by_category'] = $this->mapCountsToRows($summary['by_category'], 'category');
        $summary['by_compliance_area'] = $this->mapCountsToRows($summary['by_compliance_area'], 'compliance_area');
        $summary['renewal_queue'] = array_slice($summary['renewal_queue'], 0, 10);
        return $summary;
    }

    protected function mapCountsToRows(array $counts, $nameKey)
    {
        $rows = array();
        foreach ($counts as $name => $count) {
            $rows[] = array($nameKey => (string) $name, 'count' => (int) $count);
        }
        return $rows;
    }

    protected function buildFolders(array $documents)
    {
        $folders = array();
        foreach ($documents as $doc) {
            $name = trim((string) ($doc['folder_name'] ?? $doc['folder'] ?? $doc['department'] ?? 'General'));
            if ($name === '') { $name = 'General'; }
            if (!isset($folders[$name])) {
                $folders[$name] = array('name' => $name, 'document_count' => 0, 'confidential_count' => 0, 'latest_update' => '');
            }
            $folders[$name]['document_count']++;
            $conf = strtolower((string) ($doc['confidentiality_level'] ?? $doc['confidentiality'] ?? ''));
            if (strpos($conf, 'confidential') !== false || strpos($conf, 'restricted') !== false) { $folders[$name]['confidential_count']++; }
            $updated = (string) ($doc['updated_at'] ?? $doc['created_at'] ?? '');
            if ($updated > $folders[$name]['latest_update']) { $folders[$name]['latest_update'] = $updated; }
        }
        return array_values($folders);
    }

    protected function buildCategories(array $documents)
    {
        $categories = array();
        foreach ($documents as $doc) {
            $name = trim((string) ($doc['document_type'] ?? $doc['type'] ?? 'General Document'));
            if ($name === '') { $name = 'General Document'; }
            if (!isset($categories[$name])) {
                $categories[$name] = array('name' => $name, 'document_count' => 0);
            }
            $categories[$name]['document_count']++;
        }
        return array_values($categories);
    }

    protected function getUploadQueue($limit = 25)
    {
        if (!$this->tableExists('dms_upload_queue')) {
            return array();
        }
        try {
            return $this->dmsDb()->table('dms_upload_queue')->orderBy('id', 'DESC')->limit((int) $limit)->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('warning', 'DmsWorkspaceModel upload queue failed: ' . $e->getMessage());
            return array();
        }
    }

    protected function getMetadataFields()
    {
        if (!$this->tableExists('dms_metadata_fields')) {
            return array();
        }
        try {
            return $this->dmsDb()->table('dms_metadata_fields')->orderBy('sort_order', 'ASC')->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function getAiSuggestionSummary()
    {
        $summary = array('pending_review' => 0, 'auto_applied' => 0, 'low_confidence' => 0);
        if (!$this->tableExists('dms_ai_extractions')) {
            return $summary;
        }
        try {
            $rows = $this->dmsDb()->table('dms_ai_extractions')->select('status, confidence_score')->limit(250)->get()->getResultArray();
            foreach ($rows as $row) {
                $status = strtolower((string) ($row['status'] ?? 'pending'));
                $confidence = (float) ($row['confidence_score'] ?? 0);
                if ($status === 'applied' || $status === 'auto_applied') { $summary['auto_applied']++; }
                else { $summary['pending_review']++; }
                if ($confidence > 0 && $confidence < 70) { $summary['low_confidence']++; }
            }
        } catch (\Throwable $e) { /* keep empty */ }
        return $summary;
    }

    protected function buildCompletenessSummary(array $documents)
    {
        $byModule = array();
        foreach ($documents as $doc) {
            $module = trim((string) ($doc['module_name'] ?? $doc['module'] ?? 'General'));
            if ($module === '') { $module = 'General'; }
            if (!isset($byModule[$module])) {
                $byModule[$module] = array('module' => $module, 'total' => 0, 'complete' => 0, 'missing' => 0, 'score' => 0);
            }
            $byModule[$module]['total']++;
            $score = (int) ($doc['completeness_score'] ?? 0);
            if ($score >= 90 || strtolower((string) ($doc['status'] ?? '')) === 'complete') { $byModule[$module]['complete']++; }
            else { $byModule[$module]['missing']++; }
        }
        foreach ($byModule as &$row) {
            $row['score'] = $row['total'] > 0 ? (int) round(($row['complete'] / $row['total']) * 100) : 0;
        }
        unset($row);
        return array_values($byModule);
    }

    protected function buildMissingRadar(array $documents)
    {
        $radar = array();
        foreach ($documents as $doc) {
            $module = trim((string) ($doc['module_name'] ?? $doc['module'] ?? 'General'));
            $type = trim((string) ($doc['document_type'] ?? $doc['type'] ?? 'Document'));
            $key = $module . '|' . $type;
            if (!isset($radar[$key])) {
                $radar[$key] = array('module' => $module, 'document_type' => $type, 'count' => 0);
            }
            if (strpos(strtolower((string) ($doc['status'] ?? '')), 'missing') !== false) {
                $radar[$key]['count']++;
            }
        }
        return array_values($radar);
    }

    protected function countActiveSharesForDocuments(array $documentIds)
    {
        $documentIds = array_values(array_unique(array_filter(array_map('intval', $documentIds))));
        if (empty($documentIds) || !$this->tableExists('dms_document_shares')) { return 0; }
        try {
            $builder = $this->dmsDb()->table('dms_document_shares')->whereIn('document_id', $documentIds);
            if ($this->hasColumn('dms_document_shares', 'share_status')) {
                $builder->groupStart()->where('share_status', 'active')->orWhere('share_status', null)->orWhere('share_status', '')->groupEnd();
            } elseif ($this->hasColumn('dms_document_shares', 'status')) {
                $builder->where('status', 'active');
            }
            if ($this->hasColumn('dms_document_shares', 'expires_at')) {
                $builder->groupStart()->where('expires_at', null)->orWhere('expires_at >=', date('Y-m-d H:i:s'))->groupEnd();
            }
            return (int) $builder->countAllResults();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    protected function getActivityForDocuments(array $documents, array $filters, $limit = 20)
    {
        if (!$this->tableExists('dms_audit_logs')) { return array(); }
        $ids = array();
        foreach ($documents as $document) {
            $id = (int) ($document['id'] ?? $document['db_id'] ?? 0);
            if ($id > 0) { $ids[] = $id; }
        }
        $ids = array_values(array_unique($ids));
        if (empty($ids)) { return array(); }

        try {
            $role = strtolower((string) ($filters['actor_role'] ?? 'employee'));
            $userId = (int) ($filters['user_id'] ?? 0);
            $builder = $this->dmsDb()->table('dms_audit_logs')->whereIn('document_id', $ids);
            if (!in_array($role, array('dms_admin','admin','owner','dms_manager','manager','auditor','dms_auditor','dms_hr','hr'), true)
                && $this->hasColumn('dms_audit_logs', 'user_id')) {
                $builder->where('user_id', $userId);
            }
            return $builder->orderBy('created_at', 'DESC')->limit((int) $limit)->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function getActivity($limit = 20)
    {
        if (!$this->tableExists('dms_audit_logs')) {
            return array();
        }
        try {
            return $this->dmsDb()->table('dms_audit_logs')->orderBy('created_at', 'DESC')->limit((int) $limit)->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function demoDocuments()
    {
        return array();
    }

    /** @return array<int,array<string,mixed>> */
    protected function getDocumentTypeRows()
    {
        if (!$this->tableExists('dms_document_types')) { return array(); }
        try {
            return $this->dmsDb()->table('dms_document_types')
                ->orderBy($this->hasColumn('dms_document_types', 'sort_order') ? 'sort_order' : 'id', 'ASC')
                ->limit(150)->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('warning', 'DMS workspace document type lookup failed: ' . $e->getMessage());
            return array();
        }
    }

    protected function hasColumn($table, $column)
    {
        try { return in_array($column, $this->dmsDb()->getFieldNames($table), true); } catch (\Throwable $e) { return false; }
    }

    protected function countRows($table, array $where = array())
    {
        if (!$this->tableExists($table)) {
            return 0;
        }
        try {
            $builder = $this->dmsDb()->table($table);
            foreach ($where as $key => $value) {
                if ($this->hasColumn($table, $key)) { $builder->where($key, $value); }
            }
            return (int) $builder->countAllResults();
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
