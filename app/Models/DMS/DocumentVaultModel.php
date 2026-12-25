<?php

namespace App\Models\Dms;

/**
 * DMS Document Vault data provider.
 * PHP 7.4.33 compatible.
 */
class DocumentVaultModel extends DmsBaseModel
{
    /**
     * @param array $filters
     * @return array
     */
    public function getDocuments(array $filters = array())
    {
        $strictScope = array_key_exists('visible_document_ids', $filters);
        $visibleDocumentIds = array_values(array_filter(array_unique(array_map('intval', (array) ($filters['visible_document_ids'] ?? array())))));

        if ($strictScope && empty($visibleDocumentIds)) {
            return array(
                'source' => 'database',
                'total' => 0,
                'documents' => array(),
                'filters' => $filters,
            );
        }

        if (!$this->isTableEmpty('dms_documents')) {
            try {
                $builder = $this->dmsDb()->table('dms_documents');
                if ($strictScope) {
                    $builder->whereIn('id', $visibleDocumentIds);
                }

                if (!empty($filters['module'])) {
                    $builder->where('module_name', (string) $filters['module']);
                }
                if (!empty($filters['status'])) {
                    $builder->where('status', (string) $filters['status']);
                } else {
                    // Default vault/library listing hides lifecycle-closed documents.
                    $builder->whereNotIn('status', array('Archived', 'Trashed', 'Deleted', 'archived', 'trashed', 'deleted'));
                }
                if (!empty($filters['document_scope']) && $this->tableHasColumn('dms_documents', 'document_scope')) {
                    $builder->where('document_scope', (string) $filters['document_scope']);
                }
                if (!empty($filters['lifecycle_status']) && $this->tableHasColumn('dms_documents', 'lifecycle_status')) {
                    $builder->where('lifecycle_status', (string) $filters['lifecycle_status']);
                }
                if (!empty($filters['security_level']) && $this->tableHasColumn('dms_documents', 'security_level')) {
                    $builder->where('security_level', (string) $filters['security_level']);
                }
                if (!empty($filters['retention_status']) && $this->tableHasColumn('dms_documents', 'retention_status')) {
                    $builder->where('retention_status', (string) $filters['retention_status']);
                }
                if (!empty($filters['company_document_type']) && $this->tableHasColumn('dms_documents', 'company_document_type')) {
                    $builder->where('company_document_type', (string) $filters['company_document_type']);
                }
                if (!empty($filters['company_document_category']) && $this->tableHasColumn('dms_documents', 'company_document_category')) {
                    $builder->where('company_document_category', (string) $filters['company_document_category']);
                }
                if (!empty($filters['compliance_area']) && $this->tableHasColumn('dms_documents', 'compliance_area')) {
                    $builder->where('compliance_area', (string) $filters['compliance_area']);
                }
                if (!empty($filters['renewal_status']) && $this->tableHasColumn('dms_documents', 'renewal_status')) {
                    $builder->where('renewal_status', (string) $filters['renewal_status']);
                }
                if (!empty($filters['ocr_status']) && $this->tableHasColumn('dms_documents', 'ocr_status')) {
                    $builder->where('ocr_status', (string) $filters['ocr_status']);
                }
                if (!empty($filters['search'])) {
                    $term = (string) $filters['search'];
                    $builder->groupStart()
                        ->like('document_title', $term)
                        ->orLike('file_name', $term)
                        ->orLike('document_type', $term);
                    if ($this->tableHasColumn('dms_documents', 'document_no')) { $builder->orLike('document_no', $term); }
                    if ($this->tableHasColumn('dms_documents', 'related_record_no')) { $builder->orLike('related_record_no', $term); }
                    if ($this->tableHasColumn('dms_documents', 'module_name')) { $builder->orLike('module_name', $term); }
                    if ($this->tableHasColumn('dms_documents', 'searchable_text')) { $builder->orLike('searchable_text', $term); }
                    if ($this->tableHasColumn('dms_documents', 'ocr_text_excerpt')) { $builder->orLike('ocr_text_excerpt', $term); }
                    if ($this->tableHasColumn('dms_documents', 'metadata_json')) { $builder->orLike('metadata_json', $term); }
                    if ($this->tableHasColumn('dms_documents', 'issuing_authority')) { $builder->orLike('issuing_authority', $term); }
                    if ($this->tableHasColumn('dms_documents', 'registration_no')) { $builder->orLike('registration_no', $term); }
                    if ($this->tableHasColumn('dms_documents', 'license_no')) { $builder->orLike('license_no', $term); }
                    if ($this->tableHasColumn('dms_documents', 'policy_no')) { $builder->orLike('policy_no', $term); }
                    if ($this->tableHasColumn('dms_documents', 'external_document_no')) { $builder->orLike('external_document_no', $term); }
                    if ($this->tableExists('dms_search_index')) {
                        try {
                            $indexedIds = $this->dmsDb()->table('dms_search_index')
                                ->select('document_id')
                                ->groupStart()
                                    ->like('search_text', $term)
                                    ->orLike('title_text', $term)
                                    ->orLike('keyword_json', $term);
                            if ($this->tableHasColumn('dms_search_index', 'metadata_text')) { $indexedIds->orLike('metadata_text', $term); }
                            if ($this->tableHasColumn('dms_search_index', 'version_text')) { $indexedIds->orLike('version_text', $term); }
                            if ($this->tableHasColumn('dms_search_index', 'erp_context_text')) { $indexedIds->orLike('erp_context_text', $term); }
                            $indexedRows = $indexedIds->groupEnd()->limit(500)->get()->getResultArray();
                            $ids = array();
                            foreach ($indexedRows as $indexedRow) { $ids[] = (int) ($indexedRow['document_id'] ?? 0); }
                            $ids = array_values(array_filter(array_unique($ids)));
                            if (!empty($ids)) { $builder->orWhereIn('id', $ids); }
                        } catch (\Throwable $e) { /* ignore search index fallback */ }
                    }
                    $builder->groupEnd();
                }
                if (!empty($filters['document_type'])) {
                    $builder->where('document_type', (string) $filters['document_type']);
                }
                if (!empty($filters['type'])) {
                    $builder->where('document_type', (string) $filters['type']);
                }
                if (!empty($filters['owner'])) {
                    $builder->like('owner_name', (string) $filters['owner']);
                }
                if (!empty($filters['date_from'])) {
                    $builder->where('created_at >=', (string) $filters['date_from'] . ' 00:00:00');
                }
                if (!empty($filters['date_to'])) {
                    $builder->where('created_at <=', (string) $filters['date_to'] . ' 23:59:59');
                }

                $limit = isset($filters['limit']) ? max(1, (int) $filters['limit']) : 50;
                $offset = isset($filters['offset']) ? max(0, (int) $filters['offset']) : 0;

                $rows = $builder
                    ->orderBy('updated_at', 'DESC')
                    ->limit($limit, $offset)
                    ->get()
                    ->getResultArray();

                if (!empty($rows)) {
                    $documents = array();
                    foreach ($rows as $row) {
                        $documents[] = $this->formatVaultDocument($row);
                    }
                    return array(
                        'source' => 'database',
                        'total' => count($documents),
                        'documents' => $documents,
                        'filters' => $filters,
                    );
                }
            } catch (\Throwable $e) {
                log_message('error', 'DocumentVaultModel::getDocuments failed: ' . $e->getMessage());
            }
        }

        if ($strictScope) {
            return array(
                'source' => 'database',
                'total' => 0,
                'documents' => array(),
                'filters' => $filters,
            );
        }

        $documents = $this->mockVaultDocuments();
        if (!empty($filters['module'])) {
            $module = (string) $filters['module'];
            $documents = array_values(array_filter($documents, function ($doc) use ($module) {
                return $doc['module'] === $module;
            }));
        }
        if (!empty($filters['status'])) {
            $status = (string) $filters['status'];
            $documents = array_values(array_filter($documents, function ($doc) use ($status) {
                return $doc['status'] === $status;
            }));
        }
        if (!empty($filters['search'])) {
            $term = strtolower((string) $filters['search']);
            $documents = array_values(array_filter($documents, function ($doc) use ($term) {
                return strpos(strtolower($doc['title']), $term) !== false
                    || strpos(strtolower($doc['file_name']), $term) !== false;
            }));
        }

        return array(
            'source' => 'mock',
            'total' => count($documents),
            'documents' => $documents,
            'filters' => $filters,
        );
    }

    /**
     * @param int $documentId
     * @return array
     */
    public function getDocumentPassport($documentId)
    {
        $documentId = (int) $documentId;

        if ($documentId > 0 && !$this->isTableEmpty('dms_documents')) {
            try {
                $row = $this->dmsDb()->table('dms_documents')
                    ->where('id', $documentId)
                    ->get()
                    ->getRowArray();

                if (!empty($row)) {
                    $passport = $this->formatVaultDocument($row);
                    $passport['erp_context'] = $this->buildErpContext($row);
                    $passport['erp_chain'] = $this->buildErpChain($row);
                    $passport['approval_status'] = (string) ($row['approval_status'] ?? '—');
                    $passport['esign_status'] = (string) ($row['esign_status'] ?? '—');
                    $passport['department'] = (string) ($row['department'] ?? '—');
                    $passport['branch'] = (string) ($row['branch'] ?? '—');
                    $passport['linked_record'] = array(
                        'module' => (string) ($row['module_name'] ?? $row['related_record_type'] ?? ''),
                        'record_type' => (string) ($row['related_record_type'] ?? ''),
                        'record_id' => (string) ($row['related_record_id'] ?? ''),
                        'record_no' => (string) ($row['related_record_no'] ?? ''),
                        'record_label' => (string) ($row['related_record_no'] ?? ''),
                    );
                    $passport['smart_next_action'] = $this->resolveSmartNextAction($row);
                    $foundTypes = $this->getLinkedDocumentTypesForRecord($row);
                    $passport['completeness'] = $this->calculateRecordCompleteness($row, $foundTypes);
                    $passport['recent_activity'] = $this->getActivityTimeline($documentId);
                    $passport['ai_summary'] = $this->getAiExtractionSummary($documentId);
                    $passport['metadata'] = $this->getDocumentMetadata($documentId);
                    $passport['metadata_review_status'] = (string) ($row['metadata_review_status'] ?? 'not_required');
                    $passport['ai_confidence_score'] = (float) ($row['ai_confidence_score'] ?? 0);
                    $passport['ai_detected_type'] = (string) ($row['ai_detected_type'] ?? $row['document_type'] ?? '');
                    $passport['lifecycle'] = array(
                        'document_scope' => (string) ($passport['document_scope'] ?? 'erp_record'),
                        'document_scope_label' => (string) ($passport['document_scope_label'] ?? 'ERP Record Document'),
                        'source_type' => (string) ($passport['source_type'] ?? 'manual_upload'),
                        'source_type_label' => (string) ($passport['source_type_label'] ?? 'Manual Upload'),
                        'lifecycle_status' => (string) ($passport['lifecycle_status'] ?? 'uploaded'),
                        'lifecycle_status_label' => (string) ($passport['lifecycle_status_label'] ?? 'Uploaded'),
                        'workflow_status' => (string) ($passport['workflow_status'] ?? 'not_started'),
                        'workflow_status_label' => (string) ($passport['workflow_status_label'] ?? 'Not Started'),
                        'approval_status' => (string) ($passport['approval_status'] ?? 'not_required'),
                        'esign_status' => (string) ($passport['esign_status'] ?? 'not_required'),
                        'version_status' => (string) ($passport['version_status'] ?? 'current'),
                        'version_status_label' => (string) ($passport['version_status_label'] ?? 'Current'),
                        'is_checked_out' => !empty($passport['is_checked_out']) ? 1 : 0,
                        'checked_out_by_name' => (string) ($passport['checked_out_by_name'] ?? ''),
                        'checked_out_at' => (string) ($passport['checked_out_at'] ?? ''),
                        'check_out_reason' => (string) ($passport['check_out_reason'] ?? ''),
                        'retention_status' => (string) ($passport['retention_status'] ?? 'active'),
                        'retention_status_label' => (string) ($passport['retention_status_label'] ?? 'Active'),
                        'security_level' => (string) ($passport['security_level'] ?? 'internal'),
                        'security_level_label' => (string) ($passport['security_level_label'] ?? 'Internal'),
                    );
                    $passport['security_policy'] = $this->getDocumentSecurityPolicy($row);
                    $passport['ocr'] = array(
                        'ocr_status' => (string) ($row['ocr_status'] ?? 'not_started'),
                        'ocr_status_label' => $this->humanizeLifecycleKey((string) ($row['ocr_status'] ?? 'not_started')),
                        'ocr_provider' => (string) ($row['ocr_provider'] ?? 'mock_ocr'),
                        'ocr_confidence_score' => isset($row['ocr_confidence_score']) ? (float) $row['ocr_confidence_score'] : 0,
                        'ocr_processed_at' => (string) ($row['ocr_processed_at'] ?? ''),
                        'ai_metadata_status' => (string) ($row['ai_metadata_status'] ?? 'not_started'),
                        'ai_metadata_status_label' => $this->humanizeLifecycleKey((string) ($row['ai_metadata_status'] ?? 'not_started')),
                        'ai_classification_status' => (string) ($row['ai_classification_status'] ?? 'not_started'),
                        'ocr_text_excerpt' => (string) ($row['ocr_text_excerpt'] ?? ''),
                    );
                    if (!empty($passport['security_policy']['is_confidential'])) {
                        $passport['restricted_access'] = array(
                            'policy' => (string) ($passport['restricted_access_policy'] ?? $passport['security_policy']['policy_key'] ?? ''),
                            'reason' => (string) ($passport['restricted_reason'] ?? ''),
                            'owner' => (string) ($passport['restricted_owner_name'] ?? $passport['owner'] ?? ''),
                            'external_share_allowed' => (int) ($passport['is_external_share_allowed'] ?? 0),
                            'download_allowed' => (int) ($passport['is_download_allowed'] ?? 0),
                            'requires_reason' => (int) ($passport['require_access_reason'] ?? 1),
                            'watermark_required' => (int) ($passport['watermark_required'] ?? 1),
                        );
                    }
                    if (($passport['document_scope'] ?? '') === 'company_general') {
                        $passport['company_document'] = array(
                            'type' => (string) ($passport['company_document_type'] ?? ''),
                            'type_label' => (string) ($passport['company_document_type_label'] ?? 'Company Document'),
                            'category' => (string) ($passport['company_document_category'] ?? 'Company Document'),
                            'compliance_area' => (string) ($passport['compliance_area'] ?? 'General Compliance'),
                            'issuing_authority' => (string) ($passport['issuing_authority'] ?? ''),
                            'document_no' => (string) ($passport['external_document_no'] ?? $passport['registration_no'] ?? $passport['license_no'] ?? $passport['policy_no'] ?? ''),
                            'valid_from' => (string) ($passport['valid_from'] ?? ''),
                            'valid_to' => (string) ($passport['valid_to'] ?? ''),
                            'renewal_owner' => (string) ($passport['renewal_owner_name'] ?? ''),
                            'renewal_status' => (string) ($passport['renewal_status'] ?? 'not_due'),
                            'renewal_status_label' => (string) ($passport['renewal_status_label'] ?? 'Not Due'),
                            'criticality' => (string) ($passport['criticality'] ?? 'medium'),
                            'criticality_label' => (string) ($passport['criticality_label'] ?? 'Medium'),
                            'days_to_expiry' => $passport['days_to_expiry'] ?? null,
                        );
                    }
                    $recordNo = (string) ($row['related_record_no'] ?? '');
                    $moduleName = (string) ($row['module_name'] ?? '');
                    $recordType = (string) ($row['related_record_type'] ?? '');
                    if ($recordNo !== '' && $moduleName !== '') {
                        $reqSvc = $this;
                        $passport['required_checklist'] = $reqSvc->getRecordDocumentChecklist($moduleName, $recordType, $recordNo);
                    }
                    return array('source' => 'database', 'passport' => $passport);
                }
            } catch (\Throwable $e) {
                log_message('error', 'DocumentVaultModel::getDocumentPassport failed: ' . $e->getMessage());
            }
        }

        $mockDocs = $this->mockVaultDocuments();
        foreach ($mockDocs as $doc) {
            if ((int) $doc['id'] === $documentId) {
                $mockRow = array(
                    'document_title' => $doc['title'],
                    'file_name' => $doc['file_name'],
                    'module_name' => $doc['module'],
                    'document_type' => $doc['document_type'],
                    'related_record_type' => $doc['document_type'],
                    'related_record_no' => $doc['linked_record_id'],
                    'owner_name' => $doc['owner'],
                    'department' => 'Head Office',
                    'branch' => 'Head Office',
                    'status' => $doc['status'],
                    'approval_status' => strpos(strtolower($doc['status']), 'approv') !== false ? 'Approved' : 'Pending Approval',
                    'esign_status' => strpos(strtolower($doc['status']), 'sign') !== false ? 'Signed' : 'Pending',
                    'smart_next_action' => (string) ($doc['smart_next_action'] ?? ''),
                    'confidentiality' => $doc['classification'],
                    'current_version' => $doc['version'],
                );
                $doc['erp_context'] = $this->buildErpContext($mockRow);
                $doc['erp_chain'] = $this->buildErpChain($mockRow);
                $doc['approval_status'] = $mockRow['approval_status'];
                $doc['esign_status'] = $mockRow['esign_status'];
                $doc['department'] = $mockRow['department'];
                $doc['branch'] = $mockRow['branch'];
                $doc['linked_record'] = array(
                    'module' => $doc['module'],
                    'record_type' => $doc['document_type'],
                    'record_id' => $doc['linked_record_id'],
                    'record_no' => $doc['linked_record_id'],
                    'record_label' => $doc['linked_record_label'],
                );
                $doc['smart_next_action'] = $this->resolveSmartNextAction($mockRow);
                $doc['completeness'] = $this->calculateRecordCompleteness($mockRow, array($doc['document_type']));
                $doc['recent_activity'] = $this->getActivityTimeline($documentId);
                return array('source' => 'mock', 'passport' => $doc);
            }
        }

        return array('source' => 'mock', 'passport' => null, 'success' => false, 'message' => 'Document not found.');
    }

    /**
     * Quick Attach context for ERP modules (backend-ready).
     *
     * @param string $moduleName
     * @param string $recordId
     * @return array
     */
    public function getQuickAttachContext($moduleName, $recordId)
    {
        $moduleName = trim((string) $moduleName);
        $recordId = trim((string) $recordId);

        if ($moduleName === '' || $recordId === '') {
            return array('success' => false, 'message' => 'Module and record ID are required.');
        }

        if (class_exists('\App\Models\Dms\DmsErpAttachmentModel')) {
            try {
                $bridge = new \App\Models\Dms\DmsErpAttachmentModel();
                $panel = $bridge->getPanelData(array(
                    'module_name' => $moduleName,
                    'record_no' => $recordId,
                    'record_id' => $recordId,
                    'record_type' => 'ERP Record',
                ));
                if (!empty($panel['success'])) {
                    return array_merge($panel, array('source' => 'erp_attachment_bridge'));
                }
            } catch (\Throwable $e) {
                log_message('error', 'DocumentVaultModel::getQuickAttachContext bridge failed: ' . $e->getMessage());
            }
        }

        $linked = array();
        $missing = array();
        $pendingApproval = 0;
        $pendingSignature = 0;

        if (!$this->isTableEmpty('dms_documents')) {
            try {
                $rows = $this->dmsDb()->table('dms_documents')
                    ->groupStart()
                        ->where('related_record_no', $recordId)
                        ->orWhere('related_record_id', $recordId)
                    ->groupEnd()
                    ->where('module_name', $moduleName)
                    ->orderBy('updated_at', 'DESC')
                    ->get()
                    ->getResultArray();

                $foundTypes = array();
                foreach ($rows as $row) {
                    $foundTypes[] = (string) ($row['document_type'] ?? '');
                    $linked[] = $this->formatVaultDocument($row);
                    if (stripos((string) ($row['approval_status'] ?? ''), 'pending') !== false) {
                        $pendingApproval++;
                    }
                    if (stripos((string) ($row['esign_status'] ?? ''), 'pending') !== false) {
                        $pendingSignature++;
                    }
                }

                $sample = !empty($rows) ? $rows[0] : array(
                    'module_name' => $moduleName,
                    'related_record_type' => 'ERP Record',
                    'related_record_no' => $recordId,
                );
                $completeness = $this->calculateRecordCompleteness($sample, $foundTypes);
                $missing = $completeness['missing'];

                return array(
                    'success' => true,
                    'source' => 'database',
                    'module' => $moduleName,
                    'record_id' => $recordId,
                    'linked_documents' => $linked,
                    'required_documents' => $this->getRequiredDocumentsForRecord($moduleName, (string) ($sample['related_record_type'] ?? '')),
                    'missing_documents' => $missing,
                    'completeness' => $completeness,
                    'pending_approval' => $pendingApproval,
                    'pending_signature' => $pendingSignature,
                    'actions' => array('attach_document', 'view_linked', 'required_documents', 'missing_documents', 'pending_approval', 'pending_signature'),
                );
            } catch (\Throwable $e) {
                log_message('error', 'DocumentVaultModel::getQuickAttachContext failed: ' . $e->getMessage());
            }
        }

        $mockRow = array('module_name' => $moduleName, 'related_record_type' => 'Purchase Order', 'related_record_no' => $recordId);
        $completeness = $this->calculateRecordCompleteness($mockRow, array('Purchase Order'));

        return array(
            'success' => true,
            'source' => 'mock',
            'module' => $moduleName,
            'record_id' => $recordId,
            'linked_documents' => array(),
            'required_documents' => $this->getRequiredDocumentsForRecord($moduleName, 'Purchase Order'),
            'missing_documents' => array('Vendor Invoice', 'GRN'),
            'completeness' => $completeness,
            'pending_approval' => 1,
            'pending_signature' => 0,
            'actions' => array('attach_document', 'view_linked', 'required_documents', 'missing_documents', 'pending_approval', 'pending_signature'),
        );
    }

    /**
     * @param array $row
     * @return array
     */
    private function getLinkedDocumentTypesForRecord(array $row)
    {
        $recordNo = (string) ($row['related_record_no'] ?? '');
        if ($recordNo === '' || $this->isTableEmpty('dms_documents')) {
            return array((string) ($row['document_type'] ?? ''));
        }

        try {
            $rows = $this->dmsDb()->table('dms_documents')
                ->select('document_type')
                ->groupStart()
                    ->where('related_record_no', $recordNo)
                    ->orWhere('related_record_id', $recordNo)
                ->groupEnd()
                ->get()
                ->getResultArray();

            $types = array();
            foreach ($rows as $r) {
                if (!empty($r['document_type'])) {
                    $types[] = (string) $r['document_type'];
                }
            }

            return !empty($types) ? $types : array((string) ($row['document_type'] ?? ''));
        } catch (\Throwable $e) {
            return array((string) ($row['document_type'] ?? ''));
        }
    }

    /**
     * @param int $documentId
     * @return array
     */
    public function getVersionHistory($documentId)
    {
        $documentId = (int) $documentId;

        if ($documentId > 0 && !$this->isTableEmpty('dms_document_versions')) {
            try {
                $rows = $this->dmsDb()->table('dms_document_versions')
                    ->where('document_id', $documentId)
                    ->orderBy('version_no', 'DESC')
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getResultArray();

                if (!empty($rows)) {
                    $versions = array();
                    foreach ($rows as $row) {
                        $uploadedBy = (string) ($row['created_by_name'] ?? '');
                        if ($uploadedBy === '') {
                            $uploadedBy = (string) ($row['uploaded_by_name'] ?? $row['uploaded_by'] ?? '');
                        }
                        $fileSize = (int) ($row['file_size'] ?? 0);
                        $versionStatus = (string) ($row['version_status'] ?? $row['status'] ?? 'Active');
                        $versions[] = array(
                            'id' => (int) ($row['id'] ?? 0),
                            'version_id' => (int) ($row['id'] ?? 0),
                            'document_id' => (int) ($row['document_id'] ?? $documentId),
                            'version' => (string) ($row['version_no'] ?? $row['version'] ?? '1.0'),
                            'version_no' => (string) ($row['version_no'] ?? $row['version'] ?? '1.0'),
                            'version_label' => (string) ($row['version_label'] ?? ('Version ' . (string) ($row['version_no'] ?? '1.0'))),
                            'file_name' => (string) ($row['file_name'] ?? ''),
                            'file_path' => (string) ($row['file_path'] ?? ''),
                            'file_size' => $fileSize,
                            'file_size_label' => $this->formatBytes($fileSize),
                            'file_hash' => (string) ($row['file_hash'] ?? ''),
                            'mime_type' => (string) ($row['mime_type'] ?? ''),
                            'uploaded_by' => $uploadedBy,
                            'uploaded_by_id' => (int) ($row['uploaded_by'] ?? 0),
                            'change_notes' => (string) ($row['change_reason'] ?? $row['change_notes'] ?? ''),
                            'change_reason' => (string) ($row['change_reason'] ?? $row['change_notes'] ?? ''),
                            'created_at' => (string) ($row['uploaded_at'] ?? $row['created_at'] ?? ''),
                            'uploaded_at' => (string) ($row['uploaded_at'] ?? $row['created_at'] ?? ''),
                            'is_current' => !empty($row['is_current']),
                            'status' => (string) ($row['status'] ?? 'Active'),
                            'version_status' => $versionStatus,
                            'version_status_label' => $this->humanizeLifecycleKey($versionStatus),
                            'version_type' => (string) ($row['version_type'] ?? 'minor'),
                            'parent_version_id' => (int) ($row['parent_version_id'] ?? 0),
                            'is_locked' => !empty($row['is_locked']),
                            'source_action' => (string) ($row['source_action'] ?? 'upload'),
                            'checkout_id' => (int) ($row['checkout_id'] ?? 0),
                        );
                    }
                    return array('source' => 'database', 'versions' => $versions);
                }
            } catch (\Throwable $e) {
                log_message('error', 'DocumentVaultModel::getVersionHistory failed: ' . $e->getMessage());
            }
        }

        $doc = $this->getDocumentById($documentId);
        if (!empty($doc)) {
            return array(
                'source' => 'document_current',
                'versions' => array(
                    array(
                        'id' => 0,
                        'version_id' => 0,
                        'document_id' => $documentId,
                        'version' => (string) ($doc['version'] ?? '1.0'),
                        'version_no' => (string) ($doc['version'] ?? '1.0'),
                        'version_label' => 'Current Version',
                        'file_name' => (string) ($doc['file_name'] ?? ''),
                        'uploaded_by' => (string) ($doc['owner'] ?? ''),
                        'change_notes' => 'Current document record',
                        'created_at' => (string) ($doc['created_at'] ?? ''),
                        'is_current' => true,
                        'status' => 'Active',
                        'version_status' => (string) ($doc['version_status'] ?? 'current'),
                        'file_size_label' => (string) ($doc['file_size'] ?? ''),
                    ),
                ),
            );
        }

        return array('source' => 'mock', 'versions' => array());
    }

    /**
     * @param int $documentId
     * @return array
     */
    public function getActivityTimeline($documentId)
    {
        $documentId = (int) $documentId;

        if ($documentId > 0 && !$this->isTableEmpty('dms_audit_logs')) {
            try {
                $rows = $this->dmsDb()->table('dms_audit_logs')
                    ->where('document_id', $documentId)
                    ->orderBy('created_at', 'DESC')
                    ->limit(25)
                    ->get()
                    ->getResultArray();

                if (!empty($rows)) {
                    $timeline = array();
                    foreach ($rows as $row) {
                        $timeline[] = array(
                            'id' => (int) ($row['id'] ?? 0),
                            'action' => (string) ($row['action'] ?? ''),
                            'actor' => (string) ($row['user_name'] ?? $row['actor_name'] ?? ''),
                            'details' => (string) ($row['description'] ?? $row['details'] ?? ''),
                            'created_at' => (string) ($row['created_at'] ?? ''),
                        );
                    }
                    return array('source' => 'database', 'timeline' => $timeline);
                }
            } catch (\Throwable $e) {
                log_message('error', 'DocumentVaultModel::getActivityTimeline failed: ' . $e->getMessage());
            }
        }

        return array(
            'source' => 'mock',
            'timeline' => array(
                array('action' => 'Uploaded', 'actor' => 'Procurement Lead', 'details' => 'Initial upload', 'created_at' => '2025-06-19 09:00:00'),
                array('action' => 'Metadata updated', 'actor' => 'Procurement Lead', 'details' => 'Linked to PO-2025-1456', 'created_at' => '2025-06-19 09:15:00'),
                array('action' => 'Sent for approval', 'actor' => 'Procurement Lead', 'details' => 'Routed to Finance', 'created_at' => '2025-06-19 10:00:00'),
                array('action' => 'Approved', 'actor' => 'Finance Manager', 'details' => 'Budget verified', 'created_at' => '2025-06-19 15:30:00'),
            ),
        );
    }

    /**
     * @param int $documentId
     * @return array
     */
    public function getMissingRelatedDocuments($documentId)
    {
        $documentId = (int) $documentId;

        if ($documentId > 0 && !$this->isTableEmpty('dms_documents')) {
            try {
                $doc = $this->dmsDb()->table('dms_documents')
                    ->where('id', $documentId)
                    ->get()
                    ->getRowArray();

                if (!empty($doc) && (!empty($doc['related_record_no']) || !empty($doc['related_record_id']))) {
                    $recordKey = !empty($doc['related_record_no']) ? $doc['related_record_no'] : $doc['related_record_id'];
                    $related = $this->dmsDb()->table('dms_documents')
                        ->groupStart()
                            ->where('related_record_no', $recordKey)
                            ->orWhere('related_record_id', $recordKey)
                        ->groupEnd()
                        ->where('id !=', $documentId)
                        ->get()
                        ->getResultArray();

                    $requiredTypes = array('GRN', 'Invoice', 'Contract', 'Approval');
                    $foundTypes = array();
                    foreach ($related as $row) {
                        $foundTypes[] = (string) ($row['document_type'] ?? '');
                    }

                    $missing = array();
                    foreach ($requiredTypes as $type) {
                        if (!in_array($type, $foundTypes, true)) {
                            $missing[] = array(
                                'document_type' => $type,
                                'reason' => 'Expected supporting document not found',
                                'module' => (string) ($doc['module_name'] ?? 'Admin'),
                            );
                        }
                    }

                    if (!empty($missing)) {
                        return array('source' => 'database', 'missing' => $missing);
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', 'DocumentVaultModel::getMissingRelatedDocuments failed: ' . $e->getMessage());
            }
        }

        return array(
            'source' => 'mock',
            'missing' => array(
                array('document_type' => 'GRN', 'reason' => 'Goods receipt note not attached to PO-2025-1456', 'module' => 'Inventory'),
                array('document_type' => 'Invoice', 'reason' => 'Vendor invoice pending upload', 'module' => 'Finance'),
                array('document_type' => 'Approval', 'reason' => 'Department head sign-off missing', 'module' => 'Procurement'),
            ),
        );
    }

    /**
     * @param array $data
     * @return array
     */
    public function saveDocumentAction(array $data)
    {
        $action = (string) ($data['action'] ?? '');
        $documentId = (int) ($data['document_id'] ?? 0);
        $userId = $this->currentUserId();
        $userName = $this->currentUserName();
        $now = $this->nowDateTime();

        if ($documentId <= 0 || $action === '') {
            return array('success' => false, 'message' => 'Invalid document action payload.');
        }

        if (!$this->tableExists('dms_documents')) {
            return array(
                'success' => true,
                'message' => 'Action recorded (demo mode).',
                'document_id' => $documentId,
                'action' => $action,
                'mock' => true,
            );
        }

        try {
            $db = $this->dmsDb();
            $docRow = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (empty($docRow)) {
                return array('success' => false, 'message' => 'Document not found.');
            }

            $securityPolicy = $this->getDocumentSecurityPolicy($docRow);
            if ($action === 'download' && !empty($securityPolicy['is_confidential']) && (int) ($docRow['is_download_allowed'] ?? 0) === 0) {
                $this->logDocumentSecurityEvent($documentId, 'restricted_download_blocked', 'Download blocked by confidential document policy', 'warning', 'denied', array('permission_key' => 'download', 'decision' => 'denied'));
                return array('success' => false, 'message' => 'Download is blocked for this confidential/restricted document.', 'status' => 403);
            }
            if ($action === 'share' && !empty($securityPolicy['is_confidential']) && (int) ($docRow['is_external_share_allowed'] ?? 0) === 0 && !empty($data['external_link'])) {
                $this->logDocumentSecurityEvent($documentId, 'restricted_share_blocked', 'External share blocked by confidential document policy', 'warning', 'denied', array('permission_key' => 'share', 'decision' => 'denied'));
                return array('success' => false, 'message' => 'External sharing is blocked for confidential/restricted documents.', 'status' => 403);
            }

            $docStatus = strtolower((string) ($docRow['status'] ?? ''));
            $restrictedActions = array('archive', 'approve', 'reject', 'send_approval', 'send_esign', 'share', 'checkout', 'check_out', 'checkin', 'check_in', 'cancel_checkout', 'restore_version', 'request_disposal', 'dispose', 'delete', 'trash');
            if ($docStatus === 'locked' && in_array($action, $restrictedActions, true)) {
                return array('success' => false, 'message' => 'Document is locked. This action is not allowed.');
            }

            $holdBlockedActions = array('archive', 'trash', 'delete', 'dispose', 'request_disposal', 'complete_disposal');
            if (in_array($action, $holdBlockedActions, true) && $this->isDocumentUnderLegalHold($docRow)) {
                $this->logRetentionEvent($documentId, 'legal_hold_action_blocked', (string) ($docRow['retention_status'] ?? ''), (string) ($docRow['retention_status'] ?? ''), 'Action blocked because the document is under legal hold.', array('blocked_action' => $action));
                return array('success' => false, 'message' => 'Document is under legal hold. Archive, trash, and disposal actions are blocked.', 'status' => 409);
            }

            if ($action === 'legal_hold' || $action === 'place_legal_hold') {
                return $this->placeDocumentLegalHold($documentId, (string) ($data['reason'] ?? $data['notes'] ?? ''));
            }
            if ($action === 'release_legal_hold') {
                return $this->releaseDocumentLegalHold($documentId, (string) ($data['reason'] ?? $data['notes'] ?? ''));
            }
            if ($action === 'apply_retention_rule') {
                return $this->applyRetentionRuleToDocument($documentId, (int) ($data['rule_id'] ?? 0), (string) ($data['reason'] ?? $data['notes'] ?? ''));
            }
            if ($action === 'request_disposal') {
                return $this->requestDocumentDisposal($documentId, $data);
            }
            if ($action === 'approve_disposal') {
                return $this->approveDocumentDisposal($documentId, (int) ($data['disposal_request_id'] ?? 0), (string) ($data['comments'] ?? $data['notes'] ?? ''));
            }
            if ($action === 'reject_disposal') {
                return $this->rejectDocumentDisposal($documentId, (int) ($data['disposal_request_id'] ?? 0), (string) ($data['comments'] ?? $data['notes'] ?? ''));
            }
            if ($action === 'dispose' || $action === 'complete_disposal') {
                return $this->completeDocumentDisposal($documentId, $data);
            }
            if ($action === 'checkout' || $action === 'check_out') {
                return $this->checkoutDocument($documentId, (string) ($data['reason'] ?? $data['notes'] ?? ''), (string) ($data['expected_checkin_at'] ?? ''));
            }
            if ($action === 'cancel_checkout' || $action === 'cancel-checkout') {
                return $this->cancelCheckout($documentId, (string) ($data['reason'] ?? $data['notes'] ?? ''));
            }
            if ($action === 'restore_version') {
                return $this->restoreVersion($documentId, (int) ($data['version_id'] ?? 0), (string) ($data['reason'] ?? $data['notes'] ?? ''));
            }

            $update = array('updated_at' => $now);
            $notify = $this;

            if ($action === 'archive') {
                return $this->archiveDocumentForRetention($documentId, (string) ($data['reason'] ?? $data['notes'] ?? ''));
            } elseif ($action === 'lock') {
                $update['status'] = 'Locked';
                $update['lifecycle_status'] = 'locked';
                $update['version_status'] = 'locked';
                $notify->createNotification(array(
                    'target_role_key' => 'admin',
                    'document_id' => $documentId,
                    'notification_type' => 'document_locked',
                    'title' => 'Document locked',
                    'message' => 'Document #' . $documentId . ' has been locked.',
                    'action_url' => 'dms#document-vault',
                ));
            } elseif ($action === 'approve') {
                $update['status'] = 'Approved';
                $update['lifecycle_status'] = 'approved';
                $update['workflow_status'] = 'completed';
                $update['approval_status'] = 'approved';
            } elseif ($action === 'reject') {
                $update['status'] = 'Rejected';
                $update['lifecycle_status'] = 'changes_requested';
                $update['workflow_status'] = 'rejected';
                $update['approval_status'] = 'rejected';
            } elseif ($action === 'send_approval') {
                $workflowResult = $this->startDocumentWorkflow($documentId, 'document_vault', (string) ($data['notes'] ?? 'Document sent for approval from vault'));
                $update['status'] = 'In Review';
                $update['lifecycle_status'] = 'under_review';
                $update['workflow_status'] = 'in_progress';
                $update['approval_status'] = 'pending';
                if (empty($workflowResult['success']) || !empty($workflowResult['skipped'])) {
                    if ($this->tableExists('dms_approvals')) {
                        $db->table('dms_approvals')->insert(array(
                            'document_id' => $documentId,
                            'approval_no' => 'APR-' . date('Y') . '-' . str_pad((string) $documentId, 4, '0', STR_PAD_LEFT),
                            'approval_stage' => 'Review',
                            'approver_name' => (string) ($data['approver_name'] ?? 'Approver'),
                            'approval_status' => 'Pending Approval',
                            'created_at' => $now,
                            'updated_at' => $now,
                        ));
                    }
                }
                $notify->notifyWorkflowEvent('approval_requested', array(
                    'document_id' => $documentId,
                    'module_name' => (string) ($docRow['module_name'] ?? ''),
                    'title' => !empty($workflowResult['workflow_name']) ? 'Workflow approval requested' : 'Approval requested',
                    'message' => !empty($workflowResult['workflow_name']) ? 'Routed through workflow: ' . (string) $workflowResult['workflow_name'] : (string) ($docRow['title'] ?? 'Document') . ' sent for approval.',
                    'queue_email' => true,
                ));
            } elseif ($action === 'send_esign') {
                $update['esign_status'] = 'sent';
                if ($this->tableExists('dms_esign_requests')) {
                    $db->table('dms_esign_requests')->insert(array(
                        'document_id' => $documentId,
                        'esign_no' => 'ESG-' . date('Y') . '-' . str_pad((string) $documentId, 4, '0', STR_PAD_LEFT),
                        'signer_name' => (string) ($data['signer_name'] ?? 'Signer'),
                        'signer_email' => (string) ($data['signer_email'] ?? ''),
                        'esign_status' => 'Pending',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ));
                }
                $notify->notifyWorkflowEvent('signature_requested', array(
                    'document_id' => $documentId,
                    'module_name' => (string) ($docRow['module_name'] ?? ''),
                    'title' => 'Signature requested',
                    'message' => (string) ($docRow['title'] ?? 'Document') . ' sent for e-sign.',
                    'queue_email' => true,
                    'recipient_email' => (string) ($data['signer_email'] ?? 'signer@company.com'),
                ));
            } elseif ($action === 'download') {
                return $this->getDocumentDownload($documentId);
            } elseif ($action === 'share') {
                if (!in_array(strtolower((string) ($docRow['lifecycle_status'] ?? '')), array('locked', 'archived'), true)) {
                    $update['lifecycle_status'] = 'shared';
                }
                if (!empty($data['shared_with_name']) || !empty($data['shared_with_email']) || !empty($data['shared_with'])) {
                    $shareModel = new SharingAccessModel();
                    $shareResult = $shareModel->saveShare(array(
                        'document_id' => $documentId,
                        'shared_with' => (string) ($data['shared_with'] ?? $data['shared_with_name'] ?? ''),
                        'shared_with_name' => (string) ($data['shared_with_name'] ?? ''),
                        'shared_with_email' => (string) ($data['shared_with_email'] ?? ''),
                        'shared_with_id' => (int) ($data['shared_with_id'] ?? 0),
                        'shared_with_type' => (string) ($data['shared_with_type'] ?? 'User'),
                        'permission' => (string) ($data['permission'] ?? 'Viewer'),
                        'share_type' => !empty($data['external_link']) ? 'external' : 'internal',
                        'external_link' => !empty($data['external_link']) ? 1 : 0,
                        'expires_at' => !empty($data['expires_at']) ? (string) $data['expires_at'] : null,
                        'share_reason' => (string) ($data['share_reason'] ?? $data['notes'] ?? ''),
                        'message' => (string) ($data['message'] ?? $data['notes'] ?? ''),
                    ));
                    if (empty($shareResult['success'])) {
                        return array(
                            'success' => false,
                            'message' => (string) ($shareResult['message'] ?? 'Unable to create share.'),
                        );
                    }
                }
                $notify->notifyWorkflowEvent('document_shared', array(
                    'document_id' => $documentId,
                    'module_name' => (string) ($docRow['module_name'] ?? ''),
                    'title' => 'Document shared',
                    'message' => 'Shared with ' . (string) ($data['shared_with_name'] ?? $data['shared_with_email'] ?? $data['shared_with'] ?? 'user'),
                ));
            } elseif ($action === 'restore') {
                return $this->restoreDocumentFromArchive($documentId, (string) ($data['reason'] ?? $data['notes'] ?? ''));
            } elseif ($action === 'trash') {
                $update['status'] = 'Deleted';
                $update['lifecycle_status'] = 'disposal_pending';
                $update['retention_status'] = 'disposal_due';
                $update['disposal_approval_status'] = 'not_requested';
                $update['deleted_at'] = $now;
                if (empty($docRow['original_status'])) { $update['original_status'] = (string) ($docRow['status'] ?? 'Active'); }
                $this->logRetentionEvent($documentId, 'document_moved_to_trash', (string) ($docRow['retention_status'] ?? ''), 'disposal_due', 'Moved to trash; final disposal still requires approval.', array('action' => 'trash'));
            } elseif ($action === 'delete') {
                if (strtolower((string) ($docRow['disposal_approval_status'] ?? '')) === 'approved') {
                    return $this->completeDocumentDisposal($documentId, $data);
                }
                return $this->requestDocumentDisposal($documentId, $data + array('reason' => (string) ($data['reason'] ?? $data['notes'] ?? 'Delete forever requested')));
            } elseif ($action === 'renew_expiry') {
                $meta = $this->parseMetadataJson($docRow);
                $meta['expiry_date'] = date('Y-m-d', strtotime('+1 year'));
                $update['metadata_json'] = json_encode($meta);
            }

            if ($action !== 'download') {
                $update = $this->filterExistingColumns('dms_documents', $update);
                $db->table('dms_documents')->where('id', $documentId)->update($update);
            }

            if ($action === 'lock' && true) {
                $reqSvc = $this;
                $reqSvc->updateRequiredDocumentStatus(array(
                    'module_name' => (string) ($docRow['module_name'] ?? ''),
                    'record_type' => (string) ($docRow['related_record_type'] ?? ''),
                    'record_no' => (string) ($docRow['related_record_no'] ?? ''),
                ));
            }

            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'user_id' => $userId,
                'user_name' => $userName,
                'action' => $action,
                'description' => (string) ($data['notes'] ?? 'Document action: ' . $action),
                'created_at' => $now,
            ));
            if (!empty($securityPolicy['is_confidential'])) {
                $this->logDocumentSecurityEvent($documentId, 'confidential_document_action', 'Confidential document action: ' . $action, 'warning', 'allowed', array(
                    'permission_key' => $action,
                    'decision' => 'allowed',
                    'reason' => (string) ($data['notes'] ?? $data['share_reason'] ?? ''),
                ));
            }

            return array(
                'success' => true,
                'message' => 'Document action saved.',
                'document_id' => $documentId,
                'action' => $action,
            );
        } catch (\Throwable $e) {
            log_message('error', 'DocumentVaultModel::saveDocumentAction failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to save document action.');
        }
    }

    /**
     * @param int $documentId
     * @return array
     */
    public function getDocumentMetadata($documentId)
    {
        $documentId = (int) $documentId;

        if ($documentId > 0 && $this->tableExists('dms_document_metadata')) {
            try {
                $rows = $this->dmsDb()->table('dms_document_metadata')
                    ->where('document_id', $documentId)
                    ->orderBy('field_key', 'ASC')
                    ->get()
                    ->getResultArray();

                if (!empty($rows)) {
                    $fields = array();
                    foreach ($rows as $row) {
                        $fields[] = array(
                            'field_key' => (string) ($row['field_key'] ?? ''),
                            'field_label' => (string) ($row['field_label'] ?? ''),
                            'field_value' => (string) ($row['field_value'] ?? ''),
                            'field_type' => (string) ($row['field_type'] ?? 'text'),
                            'source' => (string) ($row['source'] ?? 'manual'),
                            'confidence_score' => (float) ($row['confidence_score'] ?? 0),
                            'is_ai_suggested' => !empty($row['is_ai_suggested']),
                            'is_user_confirmed' => !empty($row['is_user_confirmed']),
                        );
                    }
                    return array('source' => 'database', 'fields' => $fields);
                }
            } catch (\Throwable $e) {
                log_message('error', 'DocumentVaultModel::getDocumentMetadata failed: ' . $e->getMessage());
            }
        }

        if ($documentId === 5) {
            return array(
                'source' => 'mock',
                'fields' => array(
                    array('field_key' => 'invoice_no', 'field_label' => 'Invoice Number', 'field_value' => 'INV-0425', 'confidence_score' => 96, 'is_ai_suggested' => true, 'is_user_confirmed' => true, 'source' => 'ai_suggestion'),
                    array('field_key' => 'vendor_name', 'field_label' => 'Vendor Name', 'field_value' => 'ABC Traders', 'confidence_score' => 91, 'is_ai_suggested' => true, 'is_user_confirmed' => true, 'source' => 'ai_suggestion'),
                    array('field_key' => 'amount', 'field_label' => 'Amount', 'field_value' => '45000', 'confidence_score' => 88, 'is_ai_suggested' => true, 'is_user_confirmed' => false, 'source' => 'ai_suggestion'),
                    array('field_key' => 'po_no', 'field_label' => 'PO Number', 'field_value' => 'PO-2026-0008', 'confidence_score' => 84, 'is_ai_suggested' => true, 'is_user_confirmed' => false, 'source' => 'ai_suggestion'),
                ),
            );
        }

        return array('source' => 'mock', 'fields' => array());
    }

    /**
     * @param int $documentId
     * @return array
     */
    public function getAiExtractionSummary($documentId)
    {
        $documentId = (int) $documentId;

        if ($documentId > 0 && $this->tableExists('dms_ai_extractions')) {
            try {
                $row = $this->dmsDb()->table('dms_ai_extractions')
                    ->where('document_id', $documentId)
                    ->orderBy('created_at', 'DESC')
                    ->limit(1)
                    ->get()
                    ->getRowArray();

                if (!empty($row)) {
                    return array(
                        'source' => 'database',
                        'summary' => array(
                            'detected_document_type' => (string) ($row['detected_document_type'] ?? ''),
                            'detected_module' => (string) ($row['detected_module'] ?? ''),
                            'confidence_score' => (float) ($row['confidence_score'] ?? 0),
                            'review_status' => (string) ($row['review_status'] ?? 'pending_review'),
                            'file_name' => (string) ($row['file_name'] ?? ''),
                        ),
                    );
                }
            } catch (\Throwable $e) {
                log_message('error', 'DocumentVaultModel::getAiExtractionSummary failed: ' . $e->getMessage());
            }
        }

        if ($documentId > 0 && !$this->isTableEmpty('dms_documents')) {
            try {
                $doc = $this->dmsDb()->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
                if (!empty($doc)) {
                    return array(
                        'source' => 'document',
                        'summary' => array(
                            'detected_document_type' => (string) ($doc['ai_detected_type'] ?? $doc['document_type'] ?? ''),
                            'detected_module' => (string) ($doc['module_name'] ?? ''),
                            'confidence_score' => (float) ($doc['ai_confidence_score'] ?? 0),
                            'review_status' => (string) ($doc['metadata_review_status'] ?? 'not_required'),
                            'file_name' => (string) ($doc['file_name'] ?? ''),
                        ),
                    );
                }
            } catch (\Throwable $e) {
                /* ignore */
            }
        }

        return array(
            'source' => 'mock',
            'summary' => array(
                'detected_document_type' => 'Vendor Invoice',
                'detected_module' => 'Finance',
                'confidence_score' => 92,
                'review_status' => 'pending_review',
                'file_name' => 'sample.pdf',
            ),
        );
    }

    /**
     * @param int $documentId
     * @return array
     */
    public function getSmartNextAction($documentId)
    {
        $documentId = (int) $documentId;

        if ($documentId > 0 && !$this->isTableEmpty('dms_documents')) {
            try {
                $row = $this->dmsDb()->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
                if (!empty($row)) {
                    return array('source' => 'database', 'action' => $this->resolveSmartNextAction($row));
                }
            } catch (\Throwable $e) {
                log_message('error', 'DocumentVaultModel::getSmartNextAction failed: ' . $e->getMessage());
            }
        }

        return array(
            'source' => 'mock',
            'action' => array(
                'action' => 'send_finance',
                'label' => 'Send to Finance',
                'description' => 'Vendor invoice uploaded — route to Finance for approval.',
                'button' => 'Send to Finance',
            ),
        );
    }

    /**
     * @param int    $documentId
     * @param string $status
     * @return array
     */
    public function updateMetadataReviewStatus($documentId, $status)
    {
        $documentId = (int) $documentId;
        $status = trim((string) $status);
        $allowed = array('not_required', 'pending_review', 'reviewed', 'applied');

        if ($documentId <= 0 || !in_array($status, $allowed, true)) {
            return array('success' => false, 'message' => 'Invalid metadata review status.');
        }

        if (!$this->tableExists('dms_documents')) {
            return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_documents table missing. Demo status update is disabled.');
        }

        try {
            $now = $this->nowDateTime();
            $this->dmsDb()->table('dms_documents')->where('id', $documentId)->update(array(
                'metadata_review_status' => $status,
                'updated_at' => $now,
            ));

            return array('success' => true, 'message' => 'Metadata review status updated.', 'status' => $status);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Failed to update review status.');
        }
    }

    /**
     * @param array $data
     * @return array
     */
    public function applyNextAction(array $data)
    {
        $documentId = (int) ($data['document_id'] ?? 0);
        $actionType = trim((string) ($data['action_type'] ?? $data['action'] ?? ''));
        if ($actionType === 'custom' && !empty($data['smart_next_action'])) {
            $mapped = $this->resolveActionTypeFromText((string) $data['smart_next_action']);
            $actionType = (string) ($mapped['action'] ?? $actionType);
        }

        if ($documentId <= 0 || $actionType === '') {
            return array('success' => false, 'message' => 'Document ID and action are required.');
        }

        $actionMap = array(
            'send_finance' => array('smart_next_action' => 'Sent to Finance', 'status' => 'Pending Approval', 'lifecycle_status' => 'under_review', 'workflow_status' => 'in_progress', 'approval_status' => 'pending'),
            'send_esign' => array('esign_status' => 'sent', 'smart_next_action' => 'Sent for E-Sign'),
            'share_vendor' => array('smart_next_action' => 'Shared with Vendor', 'lifecycle_status' => 'shared'),
            'notify_assets' => array('smart_next_action' => 'Assets team notified'),
            'lock_version' => array('status' => 'Locked', 'lifecycle_status' => 'locked', 'version_status' => 'locked', 'smart_next_action' => 'Final version locked'),
            'send_approval' => array('status' => 'In Review', 'lifecycle_status' => 'under_review', 'workflow_status' => 'in_progress', 'approval_status' => 'pending'),
            'review_approval' => array('status' => 'In Review', 'lifecycle_status' => 'under_review', 'workflow_status' => 'in_progress', 'approval_status' => 'pending'),
            'link_related' => array('smart_next_action' => 'Missing document upload requested'),
        );

        if (!$this->tableExists('dms_documents')) {
            return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_documents table missing. Demo action success is disabled.');
        }

        try {
            if (in_array($actionType, array('send_approval', 'review_approval', 'send_finance'), true)) {
                $workflowResult = $this->startDocumentWorkflow($documentId, 'smart_next_action', 'Smart action routed document for workflow approval: ' . $actionType);
                if (!empty($workflowResult['success']) && empty($workflowResult['skipped'])) {
                    return array('success' => true, 'message' => 'Smart next action applied and workflow started.', 'action' => $actionType, 'workflow' => $workflowResult);
                }
            }

            $update = isset($actionMap[$actionType]) ? $actionMap[$actionType] : array('smart_next_action' => 'Action: ' . $actionType);
            $update['updated_at'] = $this->nowDateTime();
            $update = $this->filterExistingColumns('dms_documents', $update);
            $this->dmsDb()->table('dms_documents')->where('id', $documentId)->update($update);

            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => 'smart_next_action',
                'description' => 'Applied smart action: ' . $actionType,
            ));

            return array('success' => true, 'message' => 'Smart next action applied.', 'action' => $actionType);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Failed to apply next action.');
        }
    }

    public function getDocumentFileInfo($documentId)
    {
        $documentId = (int) $documentId;
        $info = array(
            'file_name' => '',
            'file_path' => '',
            'absolute_path' => '',
            'public_url' => '',
            'resolved_file_name' => '',
            'file_size_bytes' => 0,
            'hash_sha256' => '',
            'source_column' => '',
            'path_checked' => array(),
        );

        if ($documentId > 0 && !$this->isTableEmpty('dms_documents')) {
            try {
                $row = $this->dmsDb()->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
                if (!empty($row)) {
                    $isGenerated = !empty($row['is_generated']) || (string) ($row['document_scope'] ?? '') === 'template_generated' || (string) ($row['template_key'] ?? '') !== '';
                    $candidates = array();
                    if ($isGenerated) {
                        $candidates[] = array('column' => 'generated_pdf_path', 'path' => (string) ($row['generated_pdf_path'] ?? ''));
                        $candidates[] = array('column' => 'generated_html_path', 'path' => (string) ($row['generated_html_path'] ?? ''));
                        $candidates[] = array('column' => 'preview_path', 'path' => (string) ($row['preview_path'] ?? ''));
                        $candidates[] = array('column' => 'file_path', 'path' => (string) ($row['file_path'] ?? ''));
                    } else {
                        $candidates[] = array('column' => 'file_path', 'path' => (string) ($row['file_path'] ?? ''));
                        $candidates[] = array('column' => 'storage_path', 'path' => (string) ($row['storage_path'] ?? ''));
                        $candidates[] = array('column' => 'preview_path', 'path' => (string) ($row['preview_path'] ?? ''));
                        $candidates[] = array('column' => 'generated_pdf_path', 'path' => (string) ($row['generated_pdf_path'] ?? ''));
                        $candidates[] = array('column' => 'generated_html_path', 'path' => (string) ($row['generated_html_path'] ?? ''));
                    }

                    $filePath = '';
                    $absolutePath = '';
                    $sourceColumn = '';
                    foreach ($candidates as $candidateInfo) {
                        $candidate = trim((string) ($candidateInfo['path'] ?? ''));
                        if ($candidate === '') {
                            continue;
                        }
                        $resolved = $this->resolveDmsAbsolutePath($candidate);
                        if ($resolved === '') {
                            $alternate = $this->resolveAlternatePreviewPath($candidate);
                            if ($alternate !== '') {
                                $resolved = $alternate;
                            }
                        }
                        $info['path_checked'][] = array(
                            'column' => (string) ($candidateInfo['column'] ?? ''),
                            'path' => $candidate,
                            'exists' => $resolved !== '' && is_file($resolved) ? 1 : 0,
                        );
                        if ($filePath === '') {
                            $filePath = $candidate;
                            $absolutePath = $resolved;
                            $sourceColumn = (string) ($candidateInfo['column'] ?? '');
                        }
                        if ($resolved !== '' && is_file($resolved)) {
                            $filePath = $candidate;
                            $absolutePath = $resolved;
                            $sourceColumn = (string) ($candidateInfo['column'] ?? '');
                            break;
                        }
                    }

                    $info['file_name'] = (string) ($row['file_name'] ?? ($absolutePath !== '' ? basename($absolutePath) : ''));
                    if ($info['file_name'] === '' && $filePath !== '') {
                        $info['file_name'] = basename(str_replace('\\', '/', $filePath));
                    }
                    $info['file_path'] = $filePath;
                    $info['absolute_path'] = $absolutePath;
                    $info['public_url'] = $this->resolveDmsPublicUrl($filePath);
                    $info['source_column'] = $sourceColumn;

                    if ($info['absolute_path'] !== '' && is_file($info['absolute_path'])) {
                        $info['resolved_file_name'] = basename((string) $info['absolute_path']);
                        $info['file_size_bytes'] = (int) @filesize($info['absolute_path']);
                        $info['hash_sha256'] = (string) @hash_file('sha256', $info['absolute_path']);
                        $normalizedPath = str_replace('\\', '/', ltrim($filePath, '/'));
                        if (strpos($normalizedPath, 'file/dms/') !== 0) {
                            $basename = basename($normalizedPath);
                            $fileDmsRelative = 'file/dms/' . $basename;
                            $fileDmsAbsolute = FCPATH . 'file' . DIRECTORY_SEPARATOR . 'dms' . DIRECTORY_SEPARATOR . $basename;
                            if (is_file($fileDmsAbsolute)) {
                                $info['file_path'] = $fileDmsRelative;
                                $info['absolute_path'] = $fileDmsAbsolute;
                                $info['public_url'] = $this->resolveDmsPublicUrl($fileDmsRelative);
                                $info['resolved_file_name'] = basename($fileDmsAbsolute);
                                $info['file_size_bytes'] = (int) @filesize($fileDmsAbsolute);
                                $info['hash_sha256'] = (string) @hash_file('sha256', $fileDmsAbsolute);
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', 'DocumentVaultModel::getDocumentFileInfo failed: ' . $e->getMessage());
            }
        }

        return $info;
    }

    /**
     * @param string $absolutePath
     * @return bool
     */
    public function validateSecureStoragePath($absolutePath)
    {
        return $this->isSecureDmsStoragePath($absolutePath);
    }

    /**
     * Resolve MIME type for inline document viewing.
     *
     * @param string $fileName
     * @param string $fileType
     * @return string
     */
    public function resolveDocumentMimeType($fileName, $fileType = '')
    {
        $fileType = strtolower(trim((string) $fileType));
        if ($fileType !== '' && strpos($fileType, '/') !== false) {
            return $fileType;
        }

        $ext = strtolower((string) pathinfo((string) $fileName, PATHINFO_EXTENSION));
        $map = array(
            'pdf' => 'application/pdf',
            'html' => 'text/html',
            'htm' => 'text/html',
            'txt' => 'text/plain',
            'csv' => 'text/csv',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        );

        return isset($map[$ext]) ? $map[$ext] : 'application/octet-stream';
    }

    /**
     * Preview payload for UI/API — actual document content, not passport metadata only.
     *
     * @param int $documentId
     * @return array
     */
    public function getDocumentPreview($documentId)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'Invalid document ID.');
        }

        $doc = $this->getDocumentById($documentId);
        if (empty($doc)) {
            return array('success' => false, 'message' => 'Document not found.');
        }

        $securityPolicy = $this->getDocumentSecurityPolicy($doc);
        if (!empty($securityPolicy['is_restricted']) && empty($securityPolicy['can_preview_default'])) {
            $this->logDocumentSecurityEvent($documentId, 'restricted_preview_blocked', 'Preview blocked by restricted document policy', 'warning', 'denied', array('permission_key' => 'preview', 'decision' => 'denied'));
            $this->logPreviewEvent($documentId, 'preview_blocked', 'denied', 'Preview blocked by restricted document policy', array('security_level' => (string) ($doc['security_level'] ?? '')));
            return array('success' => false, 'message' => 'Preview is blocked for this restricted document.', 'status' => 403);
        }
        if (!empty($securityPolicy['is_confidential'])) {
            $this->logDocumentSecurityEvent($documentId, 'confidential_preview_opened', 'Confidential document preview opened', 'warning', 'allowed', array('permission_key' => 'preview', 'decision' => 'allowed'));
        }

        $fileInfo = $this->getDocumentFileInfo($documentId);
        $absolute = (string) ($fileInfo['absolute_path'] ?? '');
        $fileName = (string) ($fileInfo['file_name'] !== '' ? $fileInfo['file_name'] : ($doc['file_name'] ?? ''));
        $servedName = (string) ($fileInfo['resolved_file_name'] ?? ($absolute !== '' ? basename($absolute) : $fileName));
        $mime = $this->resolveDocumentMimeType($servedName, (string) ($doc['mime_type'] ?? ''));
        $hasFile = $absolute !== '' && is_file($absolute);

        $viewUrl = base_url('index.php/dms/document-vault/view/' . $documentId);
        $downloadUrl = base_url('index.php/dms/document-vault/file/' . $documentId);
        // Never swap these for resolveDmsPublicUrl()/files/... links.
        // files/.htaccess denies direct web access, which shows Apache's
        // "Forbidden: You don't have permission to access this resource" in the iframe
        // even when the user is DMS admin/owner.
        $isGeneratedPreview = !empty($doc['is_generated']) || !empty($doc['template_key']) || !empty($doc['generated_html_path']) || (string) ($doc['document_scope'] ?? '') === 'template_generated';

        $previewMode = 'missing';
        $previewStatus = 'missing';
        $contentText = '';
        $contentFields = array();
        $fallbackMessage = '';
        $openInNewTabRecommended = 0;
        $browserNativePreview = 0;

        if ($hasFile) {
            if (strpos($mime, 'pdf') !== false) {
                $previewMode = 'pdf';
                $previewStatus = 'ready';
                $browserNativePreview = 1;
                $openInNewTabRecommended = 1;
            } elseif (strpos($mime, 'html') !== false) {
                $previewMode = 'iframe';
                $previewStatus = 'ready';
                $browserNativePreview = 1;
            } elseif (strpos($mime, 'image/') === 0) {
                $previewMode = 'image';
                $previewStatus = 'ready';
                $browserNativePreview = 1;
            } elseif (strpos($mime, 'video/') === 0 || in_array(strtolower((string) pathinfo($fileName, PATHINFO_EXTENSION)), array('mp4', 'webm', 'mov'), true)) {
                $previewMode = 'video';
                $previewStatus = 'ready';
                $browserNativePreview = 1;
            } elseif (strpos($mime, 'audio/') === 0 || in_array(strtolower((string) pathinfo($fileName, PATHINFO_EXTENSION)), array('mp3', 'wav', 'm4a'), true)) {
                $previewMode = 'audio';
                $previewStatus = 'ready';
                $browserNativePreview = 1;
            } elseif (strpos($mime, 'text/') === 0 || in_array(strtolower((string) pathinfo($fileName, PATHINFO_EXTENSION)), array('txt', 'csv', 'log', 'json', 'xml'), true)) {
                $previewMode = 'text';
                $previewStatus = 'ready';
                $raw = @file_get_contents($absolute);
                $contentText = substr((string) $raw, 0, 75000);
            } else {
                $ext = strtolower((string) pathinfo($fileName, PATHINFO_EXTENSION));
                if (in_array($ext, array('doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'), true)) {
                    $previewMode = 'office';
                    $previewStatus = 'conversion_required';
                    $fallbackMessage = 'This Office document is stored securely. Enable an Office/PDF conversion service to preview it inline, or download/open the original file.';
                } else {
                    $previewMode = 'unsupported';
                    $previewStatus = 'unsupported';
                    $fallbackMessage = 'This file type cannot be previewed inline. You can still download the original file if permitted.';
                }
            }
        }

        if (!$hasFile) {
            $ocrExcerpt = (string) ($doc['ocr_text_excerpt'] ?? '');
            $searchableText = (string) ($doc['searchable_text'] ?? '');
            if ($ocrExcerpt !== '' || $searchableText !== '') {
                $previewMode = 'text';
                $previewStatus = 'ocr_text_only';
                $contentText = substr($ocrExcerpt !== '' ? $ocrExcerpt : $searchableText, 0, 75000);
                $fallbackMessage = 'Original file is not available on disk. Showing extracted/indexed text instead.';
            }
        }

        $officePlaceholder = '';
        $ext = strtolower((string) pathinfo($fileName, PATHINFO_EXTENSION));
        if (in_array($ext, array('doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'), true)) {
            $officePlaceholder = 'Office preview requires conversion to PDF/HTML. The original file remains available through controlled download.';
            if ($previewMode === 'unsupported') {
                $previewMode = 'office';
                $previewStatus = 'conversion_required';
            }
        }

        $metadata = $this->getDocumentMetadata($documentId);
        if (!empty($metadata['fields']) && is_array($metadata['fields'])) {
            foreach ($metadata['fields'] as $field) {
                if (!is_array($field)) {
                    continue;
                }
                $contentFields[] = array(
                    'label' => (string) ($field['field_label'] ?? $field['label'] ?? $field['field_key'] ?? 'Field'),
                    'value' => (string) ($field['field_value'] ?? $field['value'] ?? ''),
                );
            }
        }

        if (empty($contentFields) && $hasFile && $previewMode === 'iframe' && strpos($mime, 'html') !== false) {
            $contentFields = $this->extractHtmlTableFields($absolute);
        }

        $this->persistPreviewSnapshot($documentId, array(
            'preview_status' => $previewStatus,
            'preview_mode' => $previewMode,
            'mime_type' => $mime,
            'file_size_bytes' => (int) ($fileInfo['file_size_bytes'] ?? 0),
            'hash_sha256' => (string) ($fileInfo['hash_sha256'] ?? ''),
            'message' => $fallbackMessage,
        ));
        $this->logPreviewEvent($documentId, 'preview_metadata_loaded', $previewStatus === 'ready' ? 'ready' : $previewStatus, $fallbackMessage, array('preview_mode' => $previewMode, 'mime_type' => $mime, 'has_file' => $hasFile ? 1 : 0));

        return array(
            'success' => true,
            'document_id' => $documentId,
            'title' => (string) ($doc['title'] ?? ''),
            'file_name' => $fileName,
            'mime_type' => $mime,
            'preview_mode' => $previewMode,
            'preview_status' => $previewStatus,
            'has_file' => $hasFile,
            'view_url' => $viewUrl,
            'preview_url' => $viewUrl,
            'download_url' => $downloadUrl,
            'storage_path' => (string) ($fileInfo['file_path'] ?? ''),
            'resolved_file_name' => (string) ($fileInfo['resolved_file_name'] ?? ''),
            'file_size_bytes' => (int) ($fileInfo['file_size_bytes'] ?? 0),
            'hash_sha256' => (string) ($fileInfo['hash_sha256'] ?? ''),
            'content_text' => $contentText,
            'content_fields' => $contentFields,
            'is_generated' => $isGeneratedPreview ? 1 : 0,
            'template_key' => (string) ($doc['template_key'] ?? ''),
            'template_version_no' => (string) ($doc['template_version_no'] ?? '1.0'),
            'generated_preview_status' => (string) ($doc['generated_preview_status'] ?? ($isGeneratedPreview ? 'ready' : 'not_generated')),
            'generated_preview_format' => (string) ($doc['generated_preview_format'] ?? ($isGeneratedPreview ? 'html' : '')),
            'generated_html_path' => (string) ($doc['generated_html_path'] ?? ''),
            'generated_pdf_path' => (string) ($doc['generated_pdf_path'] ?? ''),
            'generated_at' => (string) ($doc['generated_at'] ?? ''),
            'preview_label' => $isGeneratedPreview ? 'Generated HTML Preview' : 'Document Preview',
            'status' => (string) ($doc['status'] ?? ''),
            'office_preview_placeholder' => $officePlaceholder,
            'fallback_message' => $fallbackMessage,
            'browser_native_preview' => $browserNativePreview,
            'open_in_new_tab_recommended' => $openInNewTabRecommended,
            'security_policy' => $securityPolicy,
            'watermark_required' => !empty($securityPolicy['watermark_required']) ? 1 : 0,
            'restricted_notice' => !empty($securityPolicy['is_confidential']) ? 'Confidential access is logged and controlled by DMS security policy.' : '',
        );
    }

    /**
     * @param string $absolutePath
     * @return array
     */
    private function extractHtmlTableFields($absolutePath)
    {
        $fields = array();
        $html = @file_get_contents($absolutePath);
        if ($html === false || $html === '') {
            return $fields;
        }

        if (preg_match_all('/<tr>\s*<(?:td|th)[^>]*>(.*?)<\/(?:td|th)>\s*<td[^>]*>(.*?)<\/td>\s*<\/tr>/is', $html, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $label = trim(strip_tags((string) ($match[1] ?? '')));
                $value = trim(strip_tags((string) ($match[2] ?? '')));
                if ($label === '' && $value === '') {
                    continue;
                }
                $fields[] = array('label' => $label, 'value' => $value);
            }
        }

        if (empty($fields) && preg_match_all('/<tr>\s*<td[^>]*>(.*?)<\/td>\s*<td[^>]*>(.*?)<\/td>\s*<\/tr>/is', $html, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $label = trim(strip_tags((string) ($match[1] ?? '')));
                $value = trim(strip_tags((string) ($match[2] ?? '')));
                if ($label === '' && $value === '') {
                    continue;
                }
                $fields[] = array('label' => $label, 'value' => $value);
            }
        }

        return $fields;
    }

    /**
     * Try HTML preview sibling when original office/pdf path is missing on disk.
     *
     * @param string $filePath
     * @return string
     */
    private function resolveAlternatePreviewPath($filePath)
    {
        $base = preg_replace('/\.[^.]+$/', '', (string) $filePath);
        if ($base === '') {
            return '';
        }

        $candidates = array(
            $base . '.html',
            $base . '.htm',
        );

        foreach ($candidates as $candidate) {
            $absolute = $this->resolveDmsAbsolutePath($candidate);
            if ($absolute !== '' && is_file($absolute)) {
                return $absolute;
            }
        }

        return '';
    }

    /**
     * @param int $documentId
     * @return array
     */
    public function getDocumentDownload($documentId)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'Invalid document ID.');
        }

        $doc = $this->getDocumentById($documentId);
        if (!empty($doc)) {
            $securityPolicy = $this->getDocumentSecurityPolicy($doc);
            if (!empty($securityPolicy['is_confidential']) && (int) ($doc['is_download_allowed'] ?? 0) === 0) {
                $this->logDocumentSecurityEvent($documentId, 'restricted_download_blocked', 'Download blocked by confidential document policy', 'warning', 'denied', array('permission_key' => 'download', 'decision' => 'denied'));
                return array('success' => false, 'message' => 'Download is blocked for this confidential/restricted document.', 'status' => 403);
            }
            if (!empty($securityPolicy['is_confidential'])) {
                $this->logDocumentSecurityEvent($documentId, 'confidential_download_requested', 'Confidential document download requested', 'warning', 'allowed', array('permission_key' => 'download', 'decision' => 'allowed'));
            }
        }

        $fileInfo = $this->getDocumentFileInfo($documentId);
        $fileName = $fileInfo['file_name'] !== '' ? $fileInfo['file_name'] : 'document-' . $documentId . '.pdf';
        $downloadUrl = base_url('index.php/dms/document-vault/file/' . $documentId);
        $publicUrl = (string) ($fileInfo['public_url'] ?? '');
        if ($publicUrl !== '') {
            $downloadUrl = $publicUrl;
        }

        $this->createAuditLog(array(
            'document_id' => $documentId,
            'action' => 'downloaded',
            'description' => 'Downloaded ' . $fileName,
            'severity' => 'info',
        ));

        return array(
            'success' => true,
            'message' => 'Download ready.',
            'file_name' => $fileName,
            'file_path' => $fileInfo['file_path'],
            'download_url' => $downloadUrl,
            'document_id' => $documentId,
        );
    }

    /**
     * @param int $documentId
     * @return array|null
     */
    public function getDocumentById($documentId)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) {
            return null;
        }

        if (!$this->isTableEmpty('dms_documents')) {
            try {
                $row = $this->dmsDb()->table('dms_documents')
                    ->where('id', $documentId)
                    ->get()
                    ->getRowArray();

                if (!empty($row)) {
                    return $this->formatVaultDocument($row);
                }
            } catch (\Throwable $e) {
                log_message('error', 'DocumentVaultModel::getDocumentById failed: ' . $e->getMessage());
            }
        }

        foreach ($this->mockVaultDocuments() as $doc) {
            if ((int) $doc['id'] === $documentId) {
                return $doc;
            }
        }

        return null;
    }

    /**
     * @param int $documentId
     * @return array
     */
    public function archiveDocument($documentId)
    {
        return $this->archiveDocumentForRetention((int) $documentId, 'Archived from vault');
    }

    /**
     * @param int    $documentId
     * @param string $status
     * @return array
     */
    public function updateDocumentStatus($documentId, $status)
    {
        $documentId = (int) $documentId;
        $status = trim((string) $status);

        if ($documentId <= 0 || $status === '') {
            return array('success' => false, 'message' => 'Invalid document status update.');
        }

        if (!$this->tableExists('dms_documents')) {
            return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_documents table missing. Demo status update is disabled.');
        }

        try {
            $now = $this->nowDateTime();
            $lifecycle = $this->normalizeDocumentLifecycle(array('status' => $status));
            $update = $this->filterExistingColumns('dms_documents', array(
                'status' => $status,
                'lifecycle_status' => (string) ($lifecycle['lifecycle_status'] ?? 'uploaded'),
                'workflow_status' => (string) ($lifecycle['workflow_status'] ?? 'not_started'),
                'version_status' => (string) ($lifecycle['version_status'] ?? 'current'),
                'retention_status' => (string) ($lifecycle['retention_status'] ?? 'active'),
                'updated_at' => $now,
            ));
            $this->dmsDb()->table('dms_documents')->where('id', $documentId)->update($update);

            $this->createAuditLog(array(
                'document_id' => $documentId,
                'action' => 'status_update',
                'description' => 'Status changed to ' . $status,
                'created_at' => $now,
            ));

            return array('success' => true, 'message' => 'Document status updated.', 'status' => $status);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Failed to update document status.');
        }
    }

    /**
     * @param int   $documentId
     * @param array $metadata
     * @return array
     */
    public function updateDocumentMetadata($documentId, array $metadata)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'Document ID is required.');
        }

        if (!$this->tableExists('dms_documents')) {
            return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_documents table missing. Demo metadata update is disabled.');
        }

        try {
            $db = $this->dmsDb();
            $now = $this->nowDateTime();
            $update = array('updated_at' => $now);

            $map = array(
                'document_title' => 'document_title',
                'title' => 'document_title',
                'document_type' => 'document_type',
                'module_name' => 'module_name',
                'module' => 'module_name',
                'department' => 'department',
                'branch' => 'branch',
                'confidentiality' => 'confidentiality',
                'related_record_id' => 'related_record_id',
                'linked_record_id' => 'related_record_id',
                'related_record_no' => 'related_record_no',
                'tags' => 'tags',
                'description' => 'description',
                'document_scope' => 'document_scope',
                'source_type' => 'source_type',
                'lifecycle_status' => 'lifecycle_status',
                'workflow_status' => 'workflow_status',
                'approval_status' => 'approval_status',
                'esign_status' => 'esign_status',
                'version_status' => 'version_status',
                'retention_status' => 'retention_status',
                'security_level' => 'security_level',
                'visibility' => 'visibility',
                'subject_user_id' => 'subject_user_id',
                'factor_user_id' => 'subject_user_id',
                'employee_user_id' => 'subject_user_id',
                'department_id' => 'department_id',
                'department_name' => 'department_name',
            );

            foreach ($map as $inputKey => $column) {
                if (array_key_exists($inputKey, $metadata) && $metadata[$inputKey] !== '') {
                    $update[$column] = is_array($metadata[$inputKey])
                        ? implode(',', $metadata[$inputKey])
                        : (string) $metadata[$inputKey];
                }
            }

            if (isset($update['subject_user_id'])) {
                $subjectUserId = (int) $update['subject_user_id'];
                $update['subject_user_id'] = $subjectUserId > 0 ? $subjectUserId : null;
                $update['subject_user_source'] = $subjectUserId > 0 ? 'main_user_api' : null;
            }

            if (!empty($metadata['metadata_json']) && is_array($metadata['metadata_json'])) {
                $update['metadata_json'] = json_encode($metadata['metadata_json']);
            }
            if (isset($update['confidentiality']) && empty($metadata['security_level'])) {
                $update['security_level'] = $this->deriveSecurityLevel((string) $update['confidentiality']);
            }

            $update = $this->filterExistingColumns('dms_documents', $update);
            $db->table('dms_documents')->where('id', $documentId)->update($update);

            if ($this->tableExists('dms_document_metadata') && !empty($metadata['fields']) && is_array($metadata['fields'])) {
                foreach ($metadata['fields'] as $field) {
                    if (!is_array($field) || empty($field['field_key'])) {
                        continue;
                    }
                    $fieldKey = (string) $field['field_key'];
                    $existing = $db->table('dms_document_metadata')
                        ->where('document_id', $documentId)
                        ->where('field_key', $fieldKey)
                        ->get()
                        ->getRowArray();

                    $fieldRow = array(
                        'field_value' => (string) ($field['field_value'] ?? ''),
                        'field_label' => (string) ($field['field_label'] ?? $fieldKey),
                        'field_type' => (string) ($field['field_type'] ?? 'text'),
                        'source' => (string) ($field['source'] ?? 'manual'),
                        'is_user_confirmed' => !empty($field['is_user_confirmed']) ? 1 : 0,
                        'updated_at' => $now,
                    );

                    if (!empty($existing)) {
                        $db->table('dms_document_metadata')
                            ->where('id', (int) $existing['id'])
                            ->update($fieldRow);
                    } else {
                        $fieldRow['document_id'] = $documentId;
                        $fieldRow['field_key'] = $fieldKey;
                        $fieldRow['created_at'] = $now;
                        $db->table('dms_document_metadata')->insert($fieldRow);
                    }
                }
            }

            $this->createAuditLog(array(
                'document_id' => $documentId,
                'action' => 'metadata_update',
                'description' => 'Document metadata updated',
                'created_at' => $now,
            ));

            return array('success' => true, 'message' => 'Document metadata updated.', 'document_id' => $documentId);
        } catch (\Throwable $e) {
            log_message('error', 'DocumentVaultModel::updateDocumentMetadata failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to update metadata.');
        }
    }

    /**
     * @param int    $documentId
     * @param string $reason
     * @param string $expectedCheckinAt
     * @return array
     */
    public function checkoutDocument($documentId, $reason = '', $expectedCheckinAt = '')
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'Document ID is required.');
        }
        if (!$this->tableExists('dms_documents')) {
            return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_documents table missing. Demo checkout success is disabled.');
        }

        try {
            $db = $this->dmsDb();
            $doc = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (empty($doc)) {
                return array('success' => false, 'message' => 'Document not found.');
            }

            $blockedStatuses = array('locked', 'archived', 'disposed', 'disposal_pending');
            $lifecycle = strtolower((string) ($doc['lifecycle_status'] ?? ''));
            $status = strtolower((string) ($doc['status'] ?? ''));
            if (in_array($lifecycle, $blockedStatuses, true) || in_array($status, array('locked', 'archived', 'deleted'), true)) {
                return array('success' => false, 'message' => 'This document cannot be checked out in its current status.');
            }

            $currentUserId = $this->currentUserId();
            if (!empty($doc['is_checked_out'])) {
                $by = (int) ($doc['checked_out_by'] ?? 0);
                if ($by > 0 && $by !== $currentUserId) {
                    return array('success' => false, 'message' => 'Document is already checked out by ' . (string) ($doc['checked_out_by_name'] ?? 'another user') . '.');
                }
                return array('success' => true, 'message' => 'Document is already checked out to you.', 'document_id' => $documentId, 'already_checked_out' => true);
            }

            $now = $this->nowDateTime();
            $checkoutNo = 'CHK-' . date('Ymd') . '-' . str_pad((string) $documentId, 5, '0', STR_PAD_LEFT) . '-' . strtoupper(substr(md5((string) microtime(true)), 0, 4));
            $checkoutId = null;
            if ($this->tableExists('dms_document_checkouts')) {
                $checkoutPayload = array(
                    'document_id' => $documentId,
                    'checkout_no' => $checkoutNo,
                    'checked_out_by' => $currentUserId,
                    'checked_out_by_name' => $this->currentUserName(),
                    'checked_out_at' => $now,
                    'expected_checkin_at' => $expectedCheckinAt !== '' ? $expectedCheckinAt : null,
                    'check_out_reason' => $reason !== '' ? $reason : 'Document checked out for editing',
                    'status' => 'active',
                    'created_at' => $now,
                    'updated_at' => $now,
                );
                $db->table('dms_document_checkouts')->insert($this->filterExistingColumns('dms_document_checkouts', $checkoutPayload));
                $checkoutId = (int) $db->insertID();
            }

            $update = $this->filterExistingColumns('dms_documents', array(
                'is_checked_out' => 1,
                'checked_out_by' => $currentUserId,
                'checked_out_by_name' => $this->currentUserName(),
                'checked_out_at' => $now,
                'checked_out_until' => $expectedCheckinAt !== '' ? $expectedCheckinAt : null,
                'check_out_reason' => $reason !== '' ? $reason : 'Document checked out for editing',
                'checkout_status' => 'active',
                'lifecycle_status' => 'checked_out',
                'version_status' => 'checked_out',
                'updated_at' => $now,
            ));
            $db->table('dms_documents')->where('id', $documentId)->update($update);

            $this->createAuditLog(array(
                'document_id' => $documentId,
                'action' => 'document_checked_out',
                'description' => 'Document checked out for editing',
                'action_reason' => $reason,
                'created_at' => $now,
            ));

            return array(
                'success' => true,
                'message' => 'Document checked out successfully.',
                'document_id' => $documentId,
                'checkout_id' => $checkoutId,
                'checkout_no' => $checkoutNo,
            );
        } catch (\Throwable $e) {
            log_message('error', 'DocumentVaultModel::checkoutDocument failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to check out document.');
        }
    }

    /**
     * @param int    $documentId
     * @param string $reason
     * @return array
     */
    public function cancelCheckout($documentId, $reason = '')
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'Document ID is required.');
        }
        if (!$this->tableExists('dms_documents')) {
            return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_documents table missing. Demo checkout cancel is disabled.');
        }

        try {
            $db = $this->dmsDb();
            $doc = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (empty($doc)) {
                return array('success' => false, 'message' => 'Document not found.');
            }
            if (empty($doc['is_checked_out'])) {
                return array('success' => true, 'message' => 'Document is not checked out.', 'document_id' => $documentId);
            }

            $now = $this->nowDateTime();
            $db->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', array(
                'is_checked_out' => 0,
                'checked_out_by' => null,
                'checked_out_by_name' => null,
                'checked_out_at' => null,
                'checked_out_until' => null,
                'check_out_reason' => null,
                'checkout_status' => 'cancelled',
                'lifecycle_status' => 'uploaded',
                'version_status' => 'current',
                'updated_at' => $now,
            )));

            if ($this->tableExists('dms_document_checkouts')) {
                $active = $db->table('dms_document_checkouts')
                    ->where('document_id', $documentId)
                    ->where('status', 'active')
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getRowArray();
                if (!empty($active)) {
                    $db->table('dms_document_checkouts')->where('id', (int) $active['id'])->update($this->filterExistingColumns('dms_document_checkouts', array(
                        'status' => 'cancelled',
                        'cancelled_at' => $now,
                        'cancel_reason' => $reason !== '' ? $reason : 'Checkout cancelled',
                        'updated_at' => $now,
                    )));
                }
            }

            $this->createAuditLog(array(
                'document_id' => $documentId,
                'action' => 'checkout_cancelled',
                'description' => 'Document checkout cancelled',
                'action_reason' => $reason,
                'created_at' => $now,
            ));

            return array('success' => true, 'message' => 'Checkout cancelled.', 'document_id' => $documentId);
        } catch (\Throwable $e) {
            log_message('error', 'DocumentVaultModel::cancelCheckout failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to cancel checkout.');
        }
    }

    /**
     * @param array $data
     * @return array
     */
    public function checkInDocument(array $data)
    {
        $data['source_action'] = 'checkin';
        $result = $this->createVersion($data);
        if (empty($result['success'])) {
            return $result;
        }
        return array_merge($result, array('message' => 'Document checked in as version ' . (string) ($result['version'] ?? '') . '.'));
    }

    /**
     * @param int $documentId
     * @return array|null
     */
    private function activeCheckoutRow($documentId)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0 || !$this->tableExists('dms_document_checkouts')) {
            return null;
        }
        try {
            $row = $this->dmsDb()->table('dms_document_checkouts')
                ->where('document_id', $documentId)
                ->where('status', 'active')
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
            return !empty($row) ? $row : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @param array $doc
     * @return int
     */
    private function currentVersionIdForDocument(array $doc)
    {
        $documentId = (int) ($doc['id'] ?? 0);
        $currentVersionId = (int) ($doc['current_version_id'] ?? 0);
        if ($currentVersionId > 0) {
            return $currentVersionId;
        }
        if ($documentId <= 0 || !$this->tableExists('dms_document_versions')) {
            return 0;
        }
        try {
            $row = $this->dmsDb()->table('dms_document_versions')
                ->select('id')
                ->where('document_id', $documentId)
                ->where('is_current', 1)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
            return (int) ($row['id'] ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * @param string $currentVersion
     * @param string $type
     * @return string
     */
    private function nextVersionNo($currentVersion, $type = 'minor')
    {
        $currentVersion = trim((string) $currentVersion);
        if ($currentVersion === '') {
            $currentVersion = '1.0';
        }
        $parts = explode('.', $currentVersion);
        $major = max(0, (int) ($parts[0] ?? 1));
        $minor = max(0, (int) ($parts[1] ?? 0));
        $type = strtolower(trim((string) $type));
        if ($type === 'major') {
            return (string) ($major + 1) . '.0';
        }
        if ($type === 'patch') {
            $patch = max(0, (int) ($parts[2] ?? 0));
            return $major . '.' . $minor . '.' . ($patch + 1);
        }
        return $major . '.' . ($minor + 1);
    }

    /**
     * @param int $bytes
     * @return string
     */
    private function formatBytes($bytes)
    {
        $bytes = (int) $bytes;
        if ($bytes >= 1073741824) { return round($bytes / 1073741824, 2) . ' GB'; }
        if ($bytes >= 1048576) { return round($bytes / 1048576, 2) . ' MB'; }
        if ($bytes >= 1024) { return round($bytes / 1024, 2) . ' KB'; }
        return $bytes > 0 ? $bytes . ' B' : '—';
    }

    /**
     * @param array $data
     * @return array
     */
    public function createVersion(array $data)
    {
        $documentId = (int) ($data['document_id'] ?? 0);
        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'Document ID is required.');
        }

        if (!$this->tableExists('dms_documents')) {
            return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_documents table missing. Demo version create is disabled.');
        }

        try {
            $db = $this->dmsDb();
            $doc = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (empty($doc)) {
                return array('success' => false, 'message' => 'Document not found.');
            }

            $blockedLifecycle = strtolower((string) ($doc['lifecycle_status'] ?? ''));
            $blockedStatus = strtolower((string) ($doc['status'] ?? ''));
            if (in_array($blockedLifecycle, array('locked', 'archived', 'disposed', 'disposal_pending'), true) || in_array($blockedStatus, array('locked', 'archived', 'deleted'), true)) {
                return array('success' => false, 'message' => 'New versions are not allowed for locked, archived, or disposed documents.');
            }

            $currentUserId = $this->currentUserId();
            if (!empty($doc['is_checked_out'])) {
                $checkedOutBy = (int) ($doc['checked_out_by'] ?? 0);
                if ($checkedOutBy > 0 && $checkedOutBy !== $currentUserId) {
                    return array('success' => false, 'message' => 'Only ' . (string) ($doc['checked_out_by_name'] ?? 'the checkout owner') . ' can check in this document.');
                }
            } elseif (($data['source_action'] ?? '') === 'checkin') {
                return array('success' => false, 'message' => 'Check out the document before check-in.');
            }

            $now = $this->nowDateTime();
            $currentVersion = (string) ($doc['current_version'] ?? $doc['version_no'] ?? '1.0');
            $versionType = (string) ($data['version_type'] ?? 'minor');
            $newVersion = !empty($data['version_no']) ? (string) $data['version_no'] : $this->nextVersionNo($currentVersion, $versionType);
            $parentVersionId = $this->currentVersionIdForDocument($doc);

            $fileName = (string) ($data['file_name'] ?? $doc['file_name']);
            $filePath = (string) ($data['file_path'] ?? $doc['file_path'] ?? $doc['storage_path'] ?? '');
            $fileSize = (int) ($data['file_size'] ?? $doc['file_size'] ?? 0);
            $mimeType = (string) ($data['mime_type'] ?? $doc['mime_type'] ?? '');
            $fileHash = (string) ($data['file_hash'] ?? '');

            if (!empty($data['file']) && is_object($data['file']) && method_exists($data['file'], 'isValid')) {
                if (!$data['file']->isValid()) {
                    return array('success' => false, 'message' => 'Uploaded version file is not valid.');
                }
                $storedName = $data['file']->getRandomName();
                $storageData = array(
                    'module_name' => (string) ($doc['module_name'] ?? ''),
                    'department' => (string) ($doc['department'] ?? ''),
                    'related_record_type' => (string) ($doc['related_record_type'] ?? ''),
                    'document_type' => (string) ($doc['document_type'] ?? ''),
                );
                $relativePath = $this->buildDmsStorageRelativePath($storageData, $storedName);
                $uploadDir = $this->ensureDmsStorageDirectory($relativePath);
                $data['file']->move($uploadDir, $storedName);
                $fileName = (string) ($data['original_file_name'] ?? $data['file']->getName() ?: $storedName);
                $filePath = $relativePath;
                $fileSize = (int) $data['file']->getSize();
                $mimeType = (string) ($data['file']->getClientMimeType() ?: $mimeType);
                $absolute = $this->resolveDmsAbsolutePath($relativePath);
                if ($absolute !== '' && is_file($absolute)) {
                    $fileHash = hash_file('sha256', $absolute);
                }
            }

            $checkout = $this->activeCheckoutRow($documentId);
            $checkoutId = !empty($checkout) ? (int) ($checkout['id'] ?? 0) : null;
            $newVersionId = null;

            if ($this->tableExists('dms_document_versions')) {
                $db->table('dms_document_versions')
                    ->where('document_id', $documentId)
                    ->update($this->filterExistingColumns('dms_document_versions', array('is_current' => 0, 'version_status' => 'Superseded', 'updated_at' => $now)));

                $versionPayload = array(
                    'document_id' => $documentId,
                    'version_no' => $newVersion,
                    'version_label' => (string) ($data['version_label'] ?? ('Version ' . $newVersion)),
                    'file_name' => $fileName,
                    'file_path' => $filePath,
                    'file_size' => $fileSize,
                    'file_hash' => $fileHash !== '' ? $fileHash : null,
                    'change_reason' => (string) ($data['change_reason'] ?? $data['notes'] ?? 'New version checked in'),
                    'uploaded_by' => $currentUserId,
                    'uploaded_at' => $now,
                    'is_current' => 1,
                    'status' => 'Active',
                    'version_status' => 'Active',
                    'version_type' => $versionType,
                    'parent_version_id' => $parentVersionId ?: null,
                    'mime_type' => $mimeType,
                    'created_by_name' => $this->currentUserName(),
                    'is_locked' => 0,
                    'source_action' => (string) ($data['source_action'] ?? 'upload'),
                    'checkout_id' => $checkoutId,
                    'created_at' => $now,
                    'updated_at' => $now,
                );
                $db->table('dms_document_versions')->insert($this->filterExistingColumns('dms_document_versions', $versionPayload));
                $newVersionId = (int) $db->insertID();
            }

            $requiresApproval = !empty($data['requires_approval']) || !empty($data['approval_required']);
            $versionUpdate = array(
                'current_version' => $newVersion,
                'version_no' => $newVersion,
                'file_name' => $fileName,
                'file_path' => $filePath,
                'storage_path' => $filePath,
                'file_size' => $fileSize,
                'mime_type' => $mimeType,
                'file_hash' => $fileHash !== '' ? $fileHash : ($doc['file_hash'] ?? null),
                'current_version_id' => $newVersionId ?: null,
                'previous_version_id' => $parentVersionId ?: null,
                'last_versioned_at' => $now,
                'is_checked_out' => 0,
                'checked_out_by' => null,
                'checked_out_by_name' => null,
                'checked_out_at' => null,
                'checked_out_until' => null,
                'check_out_reason' => null,
                'checkout_status' => 'checked_in',
                'lifecycle_status' => $requiresApproval ? 'under_review' : 'version_updated',
                'workflow_status' => $requiresApproval ? 'in_progress' : (string) ($doc['workflow_status'] ?? 'not_started'),
                'approval_status' => $requiresApproval ? 'pending' : (string) ($doc['approval_status'] ?? 'not_required'),
                'version_status' => $requiresApproval ? 'draft' : 'current',
                'status' => $requiresApproval ? 'In Review' : (string) ($doc['status'] ?? 'Draft'),
                'updated_at' => $now,
            );
            $db->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', $versionUpdate));

            if ($checkoutId && $this->tableExists('dms_document_checkouts')) {
                $db->table('dms_document_checkouts')->where('id', $checkoutId)->update($this->filterExistingColumns('dms_document_checkouts', array(
                    'status' => 'checked_in',
                    'checked_in_version_id' => $newVersionId,
                    'checked_in_at' => $now,
                    'updated_at' => $now,
                )));
            }

            if ($requiresApproval) {
                $this->startDocumentWorkflow($documentId, 'version_checkin', 'New version requires approval: ' . $newVersion);
            }

            $this->createAuditLog(array(
                'document_id' => $documentId,
                'action' => ($data['source_action'] ?? '') === 'checkin' ? 'document_checked_in' : 'version_upload',
                'description' => 'Uploaded version ' . $newVersion,
                'action_reason' => (string) ($data['change_reason'] ?? $data['notes'] ?? ''),
                'created_at' => $now,
            ));

            $processing = null;
            try {
                if (class_exists('\\App\\Services\\Dms\\Processing\\DmsIngestionService') && !empty($newVersionId)) {
                    $ingestion = new \App\Services\Dms\Processing\DmsIngestionService();
                    $processing = $ingestion->afterStorageEnqueue($documentId, (int) $newVersionId, array(
                        'user_id' => $currentUserId,
                        'brand_id' => (int) ($doc['brand_id'] ?? 0),
                        'branch_id' => (int) ($doc['branch_id'] ?? 0),
                    ), array(
                        'is_new_version_upload' => true,
                        'uploaded_by_user_id' => $currentUserId,
                        'source_event' => 'version_upload',
                    ));
                }
            } catch (\Throwable $e) {
                log_message('error', 'DocumentVaultModel processing enqueue failed: ' . $e->getMessage());
            }

            return array(
                'success' => true,
                'message' => 'New version uploaded.',
                'document_id' => $documentId,
                'version' => $newVersion,
                'version_id' => $newVersionId,
                'processing_status' => is_array($processing) ? (string) ($processing['processing_status'] ?? 'queued') : null,
                'job_id' => is_array($processing) ? ($processing['job_id'] ?? null) : null,
                'requires_approval' => $requiresApproval,
                'processing' => $processing,
            );
        } catch (\Throwable $e) {
            log_message('error', 'DocumentVaultModel::createVersion failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to upload new version.');
        }
    }

    /**
     * @param int    $documentId
     * @param int    $versionId
     * @param string $reason
     * @return array
     */
    public function restoreVersion($documentId, $versionId, $reason = '')
    {
        $documentId = (int) $documentId;
        $versionId = (int) $versionId;
        if ($documentId <= 0 || $versionId <= 0) {
            return array('success' => false, 'message' => 'Document ID and version ID are required.');
        }
        if (!$this->tableExists('dms_documents') || !$this->tableExists('dms_document_versions')) {
            return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_documents table missing. Demo version restore is disabled.');
        }

        try {
            $db = $this->dmsDb();
            $doc = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            $version = $db->table('dms_document_versions')->where('id', $versionId)->where('document_id', $documentId)->get()->getRowArray();
            if (empty($doc) || empty($version)) {
                return array('success' => false, 'message' => 'Version not found.');
            }
            if (!empty($doc['is_checked_out'])) {
                return array('success' => false, 'message' => 'Cancel or check in the active checkout before restoring a version.');
            }
            if (strtolower((string) ($doc['lifecycle_status'] ?? '')) === 'locked') {
                return array('success' => false, 'message' => 'Locked documents cannot be restored to an older version.');
            }

            $now = $this->nowDateTime();
            $currentVersionId = $this->currentVersionIdForDocument($doc);
            $db->table('dms_document_versions')->where('document_id', $documentId)->update($this->filterExistingColumns('dms_document_versions', array('is_current' => 0, 'version_status' => 'Superseded', 'updated_at' => $now)));
            $db->table('dms_document_versions')->where('id', $versionId)->update($this->filterExistingColumns('dms_document_versions', array('is_current' => 1, 'version_status' => 'Restored', 'updated_at' => $now)));

            $db->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', array(
                'current_version' => (string) ($version['version_no'] ?? '1.0'),
                'version_no' => (string) ($version['version_no'] ?? '1.0'),
                'file_name' => (string) ($version['file_name'] ?? $doc['file_name'] ?? ''),
                'file_path' => (string) ($version['file_path'] ?? $doc['file_path'] ?? ''),
                'storage_path' => (string) ($version['file_path'] ?? $doc['storage_path'] ?? ''),
                'file_size' => (int) ($version['file_size'] ?? $doc['file_size'] ?? 0),
                'file_hash' => (string) ($version['file_hash'] ?? $doc['file_hash'] ?? ''),
                'mime_type' => (string) ($version['mime_type'] ?? $doc['mime_type'] ?? ''),
                'current_version_id' => $versionId,
                'previous_version_id' => $currentVersionId ?: null,
                'last_versioned_at' => $now,
                'lifecycle_status' => 'version_updated',
                'version_status' => 'restored',
                'updated_at' => $now,
            )));

            $this->createAuditLog(array(
                'document_id' => $documentId,
                'action' => 'version_restored',
                'description' => 'Restored version ' . (string) ($version['version_no'] ?? $versionId),
                'action_reason' => $reason,
                'created_at' => $now,
            ));

            return array('success' => true, 'message' => 'Version restored.', 'document_id' => $documentId, 'version_id' => $versionId);
        } catch (\Throwable $e) {
            log_message('error', 'DocumentVaultModel::restoreVersion failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to restore version.');
        }
    }

    /**
     * @param int $documentId
     * @param int $versionAId
     * @param int $versionBId
     * @return array
     */
    public function compareVersions($documentId, $versionAId, $versionBId)
    {
        $documentId = (int) $documentId;
        $versionAId = (int) $versionAId;
        $versionBId = (int) $versionBId;
        if ($documentId <= 0 || $versionAId <= 0 || $versionBId <= 0) {
            return array('success' => false, 'message' => 'Document and two version IDs are required.');
        }
        if (!$this->tableExists('dms_document_versions')) {
            return array('success' => false, 'message' => 'Version table is not available.');
        }

        try {
            $rows = $this->dmsDb()->table('dms_document_versions')
                ->where('document_id', $documentId)
                ->whereIn('id', array($versionAId, $versionBId))
                ->get()
                ->getResultArray();
            if (count($rows) < 2) {
                return array('success' => false, 'message' => 'Could not find both versions for comparison.');
            }
            $map = array();
            foreach ($rows as $row) { $map[(int) $row['id']] = $row; }
            $a = $map[$versionAId];
            $b = $map[$versionBId];
            $fields = array('version_no', 'file_name', 'file_size', 'file_hash', 'change_reason', 'uploaded_by', 'uploaded_at', 'status', 'version_status');
            $diffs = array();
            foreach ($fields as $field) {
                $av = (string) ($a[$field] ?? '');
                $bv = (string) ($b[$field] ?? '');
                if ($av !== $bv) {
                    $diffs[] = array('field' => $field, 'version_a' => $av, 'version_b' => $bv);
                }
            }
            $summary = array(
                'document_id' => $documentId,
                'version_a' => array('id' => $versionAId, 'version_no' => (string) ($a['version_no'] ?? '')),
                'version_b' => array('id' => $versionBId, 'version_no' => (string) ($b['version_no'] ?? '')),
                'diffs' => $diffs,
                'changed_fields' => count($diffs),
            );
            if ($this->tableExists('dms_version_compare_sessions')) {
                $this->dmsDb()->table('dms_version_compare_sessions')->insert(array(
                    'document_id' => $documentId,
                    'version_a_id' => $versionAId,
                    'version_b_id' => $versionBId,
                    'compared_by' => $this->currentUserId(),
                    'compared_by_name' => $this->currentUserName(),
                    'compare_summary_json' => json_encode($summary),
                    'created_at' => $this->nowDateTime(),
                ));
            }
            $this->createAuditLog(array(
                'document_id' => $documentId,
                'action' => 'versions_compared',
                'description' => 'Compared version #' . $versionAId . ' with #' . $versionBId,
            ));
            return array('success' => true, 'message' => 'Version comparison ready.', 'comparison' => $summary);
        } catch (\Throwable $e) {
            log_message('error', 'DocumentVaultModel::compareVersions failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to compare versions.');
        }
    }

    /**
     * @param array $data
     * @return bool
     */
    public function createAuditLog(array $data)
    {
        return $this->writeAuditLog($data);
    }


    /**
     * Persist lightweight preview status without failing the main preview flow.
     *
     * @param int   $documentId
     * @param array $snapshot
     * @return void
     */
    private function persistPreviewSnapshot($documentId, array $snapshot)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0 || !$this->tableExists('dms_documents')) {
            return;
        }

        try {
            $now = $this->nowDateTime();
            $documentUpdate = $this->filterExistingColumns('dms_documents', array(
                'preview_status' => (string) ($snapshot['preview_status'] ?? 'not_checked'),
                'preview_mode' => (string) ($snapshot['preview_mode'] ?? ''),
                'preview_mime_type' => (string) ($snapshot['mime_type'] ?? ''),
                'preview_file_size_bytes' => (int) ($snapshot['file_size_bytes'] ?? 0),
                'preview_hash_sha256' => (string) ($snapshot['hash_sha256'] ?? ''),
                'preview_last_checked_at' => $now,
                'preview_error_message' => substr((string) ($snapshot['message'] ?? ''), 0, 500),
                'office_preview_status' => (string) (($snapshot['preview_status'] ?? '') === 'conversion_required' ? 'conversion_required' : ''),
                'updated_at' => $now,
            ));
            if (!empty($documentUpdate)) {
                $this->dmsDb()->table('dms_documents')->where('id', $documentId)->update($documentUpdate);
            }

            if ($this->tableExists('dms_document_preview_cache')) {
                $payload = $this->filterExistingColumns('dms_document_preview_cache', array(
                    'document_id' => $documentId,
                    'preview_status' => (string) ($snapshot['preview_status'] ?? 'not_checked'),
                    'preview_mode' => (string) ($snapshot['preview_mode'] ?? ''),
                    'mime_type' => (string) ($snapshot['mime_type'] ?? ''),
                    'file_size_bytes' => (int) ($snapshot['file_size_bytes'] ?? 0),
                    'hash_sha256' => (string) ($snapshot['hash_sha256'] ?? ''),
                    'message' => substr((string) ($snapshot['message'] ?? ''), 0, 700),
                    'checked_at' => $now,
                    'updated_at' => $now,
                ));
                $existing = $this->dmsDb()->table('dms_document_preview_cache')->select('id')->where('document_id', $documentId)->get()->getRowArray();
                if (!empty($existing)) {
                    $this->dmsDb()->table('dms_document_preview_cache')->where('id', (int) $existing['id'])->update($payload);
                } else {
                    $payload['created_at'] = $now;
                    $this->dmsDb()->table('dms_document_preview_cache')->insert($payload);
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'DocumentVaultModel::persistPreviewSnapshot failed: ' . $e->getMessage());
        }
    }

    /**
     * @param int    $documentId
     * @param string $eventType
     * @param string $status
     * @param string $message
     * @param array  $meta
     * @return void
     */
    private function logPreviewEvent($documentId, $eventType, $status, $message = '', array $meta = array())
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0 || !$this->tableExists('dms_document_preview_events')) {
            return;
        }

        try {
            $payload = $this->filterExistingColumns('dms_document_preview_events', array(
                'document_id' => $documentId,
                'event_type' => (string) $eventType,
                'event_status' => (string) $status,
                'message' => substr((string) $message, 0, 700),
                'meta_json' => json_encode($meta),
                'user_id' => (int) (session('user_id') ?: session('id') ?: 0),
                'user_name' => (string) (session('name') ?: session('user_name') ?: 'System'),
                'ip_address' => $this->requestIpAddress(),
                'user_agent' => $this->requestUserAgent(),
                'created_at' => $this->nowDateTime(),
            ));
            $this->dmsDb()->table('dms_document_preview_events')->insert($payload);
        } catch (\Throwable $e) {
            log_message('error', 'DocumentVaultModel::logPreviewEvent failed: ' . $e->getMessage());
        }
    }

    /**
     * Refresh and return viewer diagnostics for support/admin troubleshooting.
     *
     * @param int $documentId
     * @return array
     */
    public function getPreviewDiagnostics($documentId)
    {
        $documentId = (int) $documentId;
        $preview = $this->getDocumentPreview($documentId);
        $fileInfo = $this->getDocumentFileInfo($documentId);
        $events = array();

        if ($documentId > 0 && $this->tableExists('dms_document_preview_events')) {
            try {
                $events = $this->dmsDb()->table('dms_document_preview_events')
                    ->where('document_id', $documentId)
                    ->orderBy('id', 'DESC')
                    ->limit(10)
                    ->get()
                    ->getResultArray();
            } catch (\Throwable $e) {
                $events = array();
            }
        }

        return array(
            'success' => !empty($preview['success']),
            'preview' => $preview,
            'file_info' => array(
                'file_name' => (string) ($fileInfo['file_name'] ?? ''),
                'file_path' => (string) ($fileInfo['file_path'] ?? ''),
                'has_absolute_file' => !empty($fileInfo['absolute_path']) && is_file((string) $fileInfo['absolute_path']) ? 1 : 0,
                'resolved_file_name' => (string) ($fileInfo['resolved_file_name'] ?? ''),
                'file_size_bytes' => (int) ($fileInfo['file_size_bytes'] ?? 0),
                'source_column' => (string) ($fileInfo['source_column'] ?? ''),
                'path_checked' => isset($fileInfo['path_checked']) ? $fileInfo['path_checked'] : array(),
            ),
            'recent_events' => $events,
        );
    }

    /**
     * @param int $documentId
     * @return array
     */
    public function refreshPreviewState($documentId)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'Invalid document ID.');
        }
        $diagnostics = $this->getPreviewDiagnostics($documentId);
        $status = (string) ($diagnostics['preview']['preview_status'] ?? 'not_checked');
        $this->logPreviewEvent($documentId, 'preview_refreshed', $status, 'Preview state refreshed from viewer.', array('status' => $status));
        return array('success' => true, 'message' => 'Preview status refreshed.', 'diagnostics' => $diagnostics);
    }

    /**
     * @param array $row
     * @return array
     */
    private function formatVaultDocument(array $row)
    {
        $row = $this->normalizeDocumentLifecycle($row);
        $meta = $this->parseMetadataJson($row);
        $lifecycleBadge = $this->getLifecycleBadge((string) ($row['lifecycle_status'] ?? 'uploaded'));

        $formatted = array(
            'id' => (int) ($row['id'] ?? 0),
            'document_no' => (string) ($row['document_no'] ?? ''),
            'title' => $this->documentTitle($row),
            'file_name' => (string) ($row['file_name'] ?? $row['document_title'] ?? ''),
            'module' => (string) ($row['module_name'] ?? $row['module'] ?? 'Admin'),
            'document_type' => (string) ($row['document_type'] ?? 'General'),
            'status' => (string) ($row['status'] ?? 'Draft'),
            'version' => (string) ($row['current_version'] ?? $row['version'] ?? '1.0'),
            'file_size' => (string) ($row['file_size'] ?? '1.2 MB'),
            'mime_type' => (string) ($row['file_type'] ?? $row['mime_type'] ?? 'application/pdf'),
            'linked_record_id' => (string) ($row['related_record_id'] ?? $row['linked_record_id'] ?? ''),
            'linked_record_label' => (string) ($row['related_record_no'] ?? $row['linked_record_label'] ?? ''),
            'created_by' => (string) ($row['owner_name'] ?? $row['created_by'] ?? ''),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
            'expiry_date' => (string) ($this->metadataValue($row, 'expiry_date', '')),
            'smart_next_action' => (string) ($row['smart_next_action'] ?? ''),
            'owner' => (string) ($row['owner_name'] ?? ''),
            'classification' => (string) ($row['confidentiality'] ?? 'Internal'),
            'department' => (string) ($row['department'] ?? ''),
            'branch' => (string) ($row['branch'] ?? ''),
            'erp_context' => $this->buildErpContext($row),
            'erp_record_no' => (string) ($row['related_record_no'] ?? ''),
            'approval_status' => (string) ($row['approval_status'] ?? ''),
            'esign_status' => (string) ($row['esign_status'] ?? ''),
            'ai_confidence_score' => (float) ($row['ai_confidence_score'] ?? 0),
            'ai_detected_type' => (string) ($row['ai_detected_type'] ?? ''),
            'metadata_review_status' => (string) ($row['metadata_review_status'] ?? 'not_required'),
            'document_scope' => (string) ($row['document_scope'] ?? 'erp_record'),
            'document_scope_label' => $this->getScopeLabel((string) ($row['document_scope'] ?? 'erp_record')),
            'source_type' => (string) ($row['source_type'] ?? 'manual_upload'),
            'source_type_label' => $this->getSourceTypeLabel((string) ($row['source_type'] ?? 'manual_upload')),
            'lifecycle_status' => (string) ($row['lifecycle_status'] ?? 'uploaded'),
            'lifecycle_status_label' => $this->humanizeLifecycleKey((string) ($row['lifecycle_status'] ?? 'uploaded')),
            'lifecycle_badge' => $lifecycleBadge,
            'workflow_status' => (string) ($row['workflow_status'] ?? 'not_started'),
            'workflow_status_label' => $this->humanizeLifecycleKey((string) ($row['workflow_status'] ?? 'not_started')),
            'version_status' => (string) ($row['version_status'] ?? 'current'),
            'version_status_label' => $this->humanizeLifecycleKey((string) ($row['version_status'] ?? 'current')),
            'is_checked_out' => !empty($row['is_checked_out']) ? 1 : 0,
            'checked_out_by' => (int) ($row['checked_out_by'] ?? 0),
            'checked_out_by_name' => (string) ($row['checked_out_by_name'] ?? ''),
            'checked_out_at' => (string) ($row['checked_out_at'] ?? ''),
            'checked_out_until' => (string) ($row['checked_out_until'] ?? ''),
            'check_out_reason' => (string) ($row['check_out_reason'] ?? ''),
            'checkout_status' => (string) ($row['checkout_status'] ?? (!empty($row['is_checked_out']) ? 'active' : 'none')),
            'current_version_id' => (int) ($row['current_version_id'] ?? 0),
            'previous_version_id' => (int) ($row['previous_version_id'] ?? 0),
            'last_versioned_at' => (string) ($row['last_versioned_at'] ?? ''),
            'can_checkout' => empty($row['is_checked_out']) && !in_array(strtolower((string) ($row['lifecycle_status'] ?? '')), array('locked', 'archived', 'disposed', 'disposal_pending'), true),
            'can_checkin' => !empty($row['is_checked_out']),
            'retention_status' => (string) ($row['retention_status'] ?? 'active'),
            'retention_status_label' => $this->humanizeLifecycleKey((string) ($row['retention_status'] ?? 'active')),
            'security_level' => (string) ($row['security_level'] ?? 'internal'),
            'security_level_label' => $this->humanizeLifecycleKey((string) ($row['security_level'] ?? 'internal')),
            'visibility' => (string) ($row['visibility'] ?? $row['confidentiality'] ?? 'Internal'),
            'is_generated' => !empty($row['is_generated']) ? 1 : 0,
            'template_key' => (string) ($row['template_key'] ?? ''),
            'preview_path' => (string) ($row['preview_path'] ?? ''),
            'generated_html_path' => (string) ($row['generated_html_path'] ?? ''),
            'generated_pdf_path' => (string) ($row['generated_pdf_path'] ?? ''),
            'generated_preview_status' => (string) ($row['generated_preview_status'] ?? (!empty($row['is_generated']) ? 'ready' : 'not_generated')),
            'generated_preview_format' => (string) ($row['generated_preview_format'] ?? (!empty($row['is_generated']) ? 'html' : '')),
            'template_version_no' => (string) ($row['template_version_no'] ?? '1.0'),
            'generated_at' => (string) ($row['generated_at'] ?? ''),
            'generated_label' => (!empty($row['is_generated']) || (string) ($row['document_scope'] ?? '') === 'template_generated') ? 'Generated Preview' : '',
            'preview_status' => (string) ($row['preview_status'] ?? 'not_checked'),
            'preview_status_label' => $this->humanizeLifecycleKey((string) ($row['preview_status'] ?? 'not_checked')),
            'preview_mode' => (string) ($row['preview_mode'] ?? ''),
            'preview_mime_type' => (string) ($row['preview_mime_type'] ?? $row['mime_type'] ?? $row['file_type'] ?? ''),
            'preview_last_checked_at' => (string) ($row['preview_last_checked_at'] ?? ''),
            'preview_error_message' => (string) ($row['preview_error_message'] ?? ''),
            'office_preview_status' => (string) ($row['office_preview_status'] ?? ''),
            'office_preview_html_path' => (string) ($row['office_preview_html_path'] ?? ''),
            'thumbnail_path' => (string) ($row['thumbnail_path'] ?? ''),
            'text_preview_excerpt' => (string) ($row['text_preview_excerpt'] ?? ''),
            'restricted_access_policy' => (string) ($row['restricted_access_policy'] ?? ''),
            'restricted_reason' => (string) ($row['restricted_reason'] ?? ''),
            'restricted_owner_user_id' => (int) ($row['restricted_owner_user_id'] ?? 0),
            'restricted_owner_name' => (string) ($row['restricted_owner_name'] ?? ''),
            'is_external_share_allowed' => isset($row['is_external_share_allowed']) ? (int) $row['is_external_share_allowed'] : 1,
            'is_download_allowed' => isset($row['is_download_allowed']) ? (int) $row['is_download_allowed'] : 1,
            'is_print_allowed' => isset($row['is_print_allowed']) ? (int) $row['is_print_allowed'] : 0,
            'require_access_reason' => isset($row['require_access_reason']) ? (int) $row['require_access_reason'] : 0,
            'watermark_required' => isset($row['watermark_required']) ? (int) $row['watermark_required'] : 0,
            'last_restricted_at' => (string) ($row['last_restricted_at'] ?? ''),
            'retention_rule_id' => (int) ($row['retention_rule_id'] ?? 0),
            'retention_policy_name' => (string) ($row['retention_policy_name'] ?? ''),
            'retention_period_months' => (int) ($row['retention_period_months'] ?? 0),
            'retention_start_date' => (string) ($row['retention_start_date'] ?? ''),
            'retention_due_date' => (string) ($row['retention_due_date'] ?? ''),
            'archive_due_date' => (string) ($row['archive_due_date'] ?? ''),
            'archived_at' => (string) ($row['archived_at'] ?? ''),
            'archived_by_name' => (string) ($row['archived_by_name'] ?? ''),
            'archive_reason' => (string) ($row['archive_reason'] ?? ''),
            'legal_hold_flag' => !empty($row['legal_hold_flag']) ? 1 : 0,
            'legal_hold_reason' => (string) ($row['legal_hold_reason'] ?? ''),
            'legal_hold_by_name' => (string) ($row['legal_hold_by_name'] ?? ''),
            'legal_hold_at' => (string) ($row['legal_hold_at'] ?? ''),
            'legal_hold_released_at' => (string) ($row['legal_hold_released_at'] ?? ''),
            'disposal_requested_at' => (string) ($row['disposal_requested_at'] ?? ''),
            'disposal_requested_by_name' => (string) ($row['disposal_requested_by_name'] ?? ''),
            'disposal_reason' => (string) ($row['disposal_reason'] ?? ''),
            'disposal_approval_status' => (string) ($row['disposal_approval_status'] ?? 'not_requested'),
            'disposal_approval_status_label' => $this->humanizeLifecycleKey((string) ($row['disposal_approval_status'] ?? 'not_requested')),
            'disposal_method' => (string) ($row['disposal_method'] ?? 'secure_delete'),
            'disposed_at' => (string) ($row['disposed_at'] ?? ''),
            'disposed_by_name' => (string) ($row['disposed_by_name'] ?? ''),
            'disposal_certificate_no' => (string) ($row['disposal_certificate_no'] ?? ''),
            'purge_after_date' => (string) ($row['purge_after_date'] ?? ''),
            'can_archive' => empty($row['legal_hold_flag']) && !in_array(strtolower((string) ($row['retention_status'] ?? '')), array('archived', 'disposed', 'legal_hold'), true),
            'can_request_disposal' => empty($row['legal_hold_flag']) && !in_array(strtolower((string) ($row['retention_status'] ?? '')), array('disposed', 'legal_hold'), true),
            'can_complete_disposal' => strtolower((string) ($row['disposal_approval_status'] ?? '')) === 'approved' && empty($row['legal_hold_flag']),
            'security_policy' => $this->getDocumentSecurityPolicy($row),
            'ocr_status' => (string) ($row['ocr_status'] ?? 'not_started'),
            'ocr_status_label' => $this->humanizeLifecycleKey((string) ($row['ocr_status'] ?? 'not_started')),
            'ocr_provider' => (string) ($row['ocr_provider'] ?? 'mock_ocr'),
            'ocr_confidence_score' => isset($row['ocr_confidence_score']) ? (float) $row['ocr_confidence_score'] : 0,
            'ocr_processed_at' => (string) ($row['ocr_processed_at'] ?? ''),
            'ai_metadata_status' => (string) ($row['ai_metadata_status'] ?? 'not_started'),
            'ai_metadata_status_label' => $this->humanizeLifecycleKey((string) ($row['ai_metadata_status'] ?? 'not_started')),
            'ai_classification_status' => (string) ($row['ai_classification_status'] ?? 'not_started'),
            'ocr_text_excerpt' => (string) ($row['ocr_text_excerpt'] ?? ''),
            'tags' => isset($meta['tags']) && is_array($meta['tags']) ? $meta['tags'] : $this->parseTags($row),
            'category' => (string) ($meta['category'] ?? $row['company_document_category'] ?? $row['document_type'] ?? 'General'),
        );

        if (($formatted['document_scope'] ?? '') === 'company_general') {
            $formatted = $this->normalizeCompanyDocumentFields($formatted + $row);
            if (!empty($formatted['company_document_type_label'])) {
                $formatted['document_type'] = (string) $formatted['company_document_type_label'];
                $formatted['type'] = (string) $formatted['company_document_type_label'];
            }
            if (!empty($formatted['company_document_category'])) {
                $formatted['category'] = (string) $formatted['company_document_category'];
            }
        }

        return $formatted;
    }

    /**
     * @param array $row
     * @return array
     */
    private function parseTags(array $row)
    {
        if (!empty($row['tags']) && is_string($row['tags'])) {
            $parts = array_map('trim', explode(',', $row['tags']));
            return array_values(array_filter($parts));
        }
        if (!empty($row['tags']) && is_array($row['tags'])) {
            return $row['tags'];
        }
        return array();
    }

    /**
     * @return array
     */
    private function mockVaultDocuments()
    {
        return array(
            $this->formatVaultDocument(array(
                'id' => 1, 'title' => 'Q2 Financial Report.pdf', 'file_name' => 'Q2 Financial Report.pdf',
                'module_name' => 'Finance', 'document_type' => 'Report', 'status' => 'Approved',
                'version' => '1.0', 'file_size' => '2.4 MB', 'linked_record_id' => 'FIN-Q2-2025',
                'linked_record_label' => 'Q2 2025 Financial Close', 'updated_at' => '2025-06-22',
            )),
            $this->formatVaultDocument(array(
                'id' => 2, 'title' => 'Vendor Contract - ABC Ltd.docx', 'file_name' => 'Vendor Contract - ABC Ltd.docx',
                'module_name' => 'Procurement', 'document_type' => 'Contract', 'status' => 'Pending Approval',
                'version' => '1.2', 'file_size' => '890 KB', 'linked_record_id' => 'VND-ABC-2025',
                'linked_record_label' => 'ABC Ltd Vendor Agreement', 'updated_at' => '2025-06-21',
            )),
            $this->formatVaultDocument(array(
                'id' => 3, 'title' => 'Employee Handbook v2.1.pdf', 'file_name' => 'Employee Handbook v2.1.pdf',
                'module_name' => 'HRMS', 'document_type' => 'Policy', 'status' => 'In Review',
                'version' => '2.1', 'file_size' => '3.1 MB', 'linked_record_id' => 'HR-POL-001',
                'linked_record_label' => 'Employee Policies', 'updated_at' => '2025-06-20',
            )),
            $this->formatVaultDocument(array(
                'id' => 4, 'title' => 'PO-2025-1456.pdf', 'file_name' => 'PO-2025-1456.pdf',
                'module_name' => 'Procurement', 'document_type' => 'Purchase Order', 'status' => 'Approved',
                'version' => '1.0', 'file_size' => '456 KB', 'linked_record_id' => 'PO-2025-1456',
                'linked_record_label' => 'Purchase Order 1456', 'updated_at' => '2025-06-19',
            )),
            $this->formatVaultDocument(array(
                'id' => 5, 'title' => 'Sales Quotation SQ-2025-118.pdf', 'file_name' => 'Sales Quotation SQ-2025-118.pdf',
                'module_name' => 'Sales', 'document_type' => 'Quotation', 'status' => 'Draft',
                'version' => '1.0', 'file_size' => '312 KB', 'linked_record_id' => 'SQ-2025-118',
                'linked_record_label' => 'Quotation 118', 'updated_at' => '2025-06-18',
            )),
            $this->formatVaultDocument(array(
                'id' => 6, 'title' => 'Asset Depreciation Schedule.xlsx', 'file_name' => 'Asset Depreciation Schedule.xlsx',
                'module_name' => 'Assets', 'document_type' => 'Schedule', 'status' => 'Signed',
                'version' => '1.0', 'file_size' => '1.8 MB', 'linked_record_id' => 'AST-DEP-2025',
                'linked_record_label' => 'FY2025 Depreciation', 'updated_at' => '2025-06-17',
            )),
            $this->formatVaultDocument(array(
                'id' => 7, 'title' => 'NDA - Partner Corp.docx', 'file_name' => 'NDA - Partner Corp.docx',
                'module_name' => 'Legal', 'document_type' => 'NDA', 'status' => 'Locked',
                'version' => '1.0', 'file_size' => '245 KB', 'linked_record_id' => 'LEG-NDA-042',
                'linked_record_label' => 'Partner Corp NDA', 'updated_at' => '2025-06-16',
            )),
        );
    }
}
