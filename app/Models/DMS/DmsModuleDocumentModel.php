<?php

namespace App\Models\Dms;

use App\Services\Dms\DmsDocumentLifecycleService;

/**
 * Multi-module DMS document registry model.
 *
 * Modules create their own business documents. DMS stores the final files,
 * controls access, tracks module-to-module exchange, versions files, previews,
 * downloads, audits and retains documents across HRMS, Finance, Procurement,
 * Inventory, AMSERP and company/confidential records.
 * PHP 7.4.33 compatible.
 */
class DmsModuleDocumentModel extends DmsBaseModel
{
    protected $moduleCatalog = array(
        'HRMS' => array(
            'record_types' => array('Employee', 'Candidate', 'Onboarding', 'Payroll Run', 'HR Policy'),
            'document_types' => array('Offer Letter', 'Appointment Letter', 'Joining Form', 'Employee Agreement', 'Employee KYC', 'Payslip', 'Policy Acknowledgement'),
            'default_department' => 'HR',
            'default_confidentiality' => 'Confidential',
        ),
        'Finance' => array(
            'record_types' => array('Vendor Invoice', 'Payment', 'Receipt', 'Voucher', 'Payroll Payment', 'Tax Filing', 'Bank Reconciliation'),
            'document_types' => array('Vendor Invoice', 'Payment Voucher', 'Receipt', 'Payroll Proof', 'Tax Document', 'Bank Statement', 'Reconciliation Proof'),
            'default_department' => 'Finance',
            'default_confidentiality' => 'Confidential',
        ),
        'Procurement' => array(
            'record_types' => array('RFQ', 'Vendor Quotation', 'Purchase Order', 'Vendor Invoice', 'Purchase Return'),
            'document_types' => array('RFQ', 'Vendor Quotation', 'Purchase Order', 'Vendor Invoice', 'Purchase Return Note', 'Vendor Contract'),
            'default_department' => 'Procurement',
            'default_confidentiality' => 'Internal',
        ),
        'Inventory' => array(
            'record_types' => array('GRN', 'Delivery Challan', 'Stock Transfer', 'Dispatch', 'Quality Check', 'Physical Count'),
            'document_types' => array('GRN', 'Delivery Challan', 'Stock Transfer Note', 'Dispatch Note', 'Quality Inspection Report', 'Warehouse Proof'),
            'default_department' => 'Inventory',
            'default_confidentiality' => 'Internal',
        ),
        'AMSERP' => array(
            'record_types' => array('Asset', 'Assignment', 'Maintenance', 'Damage/Lost', 'Retirement/Disposal'),
            'document_types' => array('Asset Handover', 'Asset Return', 'Maintenance Report', 'Damage Report', 'Insurance Claim', 'Disposal Certificate', 'Write-off Approval'),
            'default_department' => 'Asset Management',
            'default_confidentiality' => 'Confidential',
        ),
        'Admin' => array(
            'record_types' => array('Policy', 'Circular', 'Company License', 'Board Record', 'Confidential Record'),
            'document_types' => array('Company Policy', 'Circular', 'Board Resolution', 'License', 'Certificate', 'Insurance Policy', 'Confidential Memo'),
            'default_department' => 'Administration',
            'default_confidentiality' => 'Internal',
        ),
        'Legal' => array(
            'record_types' => array('Contract', 'Agreement', 'NDA', 'Legal Case', 'Compliance Record'),
            'document_types' => array('Legal Agreement', 'NDA', 'Contract', 'Compliance Certificate', 'Audit Report', 'Legal Notice'),
            'default_department' => 'Legal',
            'default_confidentiality' => 'Restricted',
        ),
        'IT' => array(
            'record_types' => array('Server', 'Device', 'Application', 'Incident', 'License', 'Infrastructure', 'Project'),
            'document_types' => array('Network Diagram', 'Architecture Diagram', 'SOP', 'IT Policy', 'Cybersecurity Report', 'Incident Report', 'Backup Procedure', 'Recovery Procedure', 'Software License', 'SSL Certificate', 'Vendor IT Contract', 'Configuration Export'),
            'default_department' => 'IT',
            'default_confidentiality' => 'Internal',
        ),
        'Company' => array(
            'record_types' => array('Company General', 'Policy', 'License', 'Certificate', 'Confidential Vault'),
            'document_types' => array('Company Policy', 'License', 'Certificate', 'Insurance Policy', 'Board Document', 'Confidential Document'),
            'default_department' => 'Administration',
            'default_confidentiality' => 'Internal',
        ),
    );

    public function getRegistryData(array $filters = array())
    {
        $documents = $this->getDocuments($filters, 150);
        return array(
            'scope' => 'multi_module',
            'documents' => $documents,
            'stats' => $this->buildStats($documents),
            'modules' => $this->getModules(),
            'module_catalog' => $this->moduleCatalog,
            'exchange_log' => $this->getExchangeLog($filters, 50),
            'usage' => array(
                'dms_role' => 'central_storage_access_control_exchange_monitor_version_audit_retention',
                'save_endpoint' => 'POST /dms/module-documents/save',
                'preview_endpoint' => 'GET /dms/module-documents/preview/{document_id}',
                'download_endpoint' => 'GET /dms/module-documents/download/{document_id}',
                'exchange_endpoint' => 'GET /dms/module-documents/exchange-log',
            ),
        );
    }

    public function getModules()
    {
        return array_keys($this->moduleCatalog);
    }

    public function getDocuments(array $filters = array(), $limit = 150)
    {
        if (!$this->tableExists('dms_documents')) {
            return array();
        }

        $strictScope = array_key_exists('visible_document_ids', $filters);
        $visibleDocumentIds = array_values(array_filter(array_unique(array_map('intval', (array) ($filters['visible_document_ids'] ?? array())))));
        if ($strictScope && empty($visibleDocumentIds)) {
            return array();
        }

        try {
            $builder = $this->dmsDb()->table('dms_documents');
            if ($strictScope) {
                $builder->whereIn('id', $visibleDocumentIds);
            }
            if (!empty($filters['trash_only'])) {
                $builder->groupStart();
                $usedTrashFilter = false;
                if ($this->hasColumn('dms_documents', 'deleted_at')) { $builder->where('deleted_at IS NOT NULL', null, false); $usedTrashFilter = true; }
                if ($this->hasColumn('dms_documents', 'status')) { $usedTrashFilter ? $builder->orWhereIn('status', array('Deleted', 'Trashed', 'Disposal Pending', 'Disposed')) : $builder->whereIn('status', array('Deleted', 'Trashed', 'Disposal Pending', 'Disposed')); $usedTrashFilter = true; }
                if ($this->hasColumn('dms_documents', 'retention_status')) { $usedTrashFilter ? $builder->orWhereIn('retention_status', array('trash', 'disposal_due', 'disposal_pending', 'disposed')) : $builder->whereIn('retention_status', array('trash', 'disposal_due', 'disposal_pending', 'disposed')); }
                $builder->groupEnd();
            } else {
                if ($this->hasColumn('dms_documents', 'deleted_at')) {
                    $builder->where('deleted_at', null);
                }
                if ($this->hasColumn('dms_documents', 'status')) {
                    $builder->whereNotIn('status', array('Deleted', 'Trashed', 'Disposed'));
                }
            }

            if (!empty($filters['module']) || !empty($filters['module_name'])) {
                $module = $this->normalizeModuleName((string) ($filters['module'] ?? $filters['module_name']));
                if ($module !== '' && $this->hasColumn('dms_documents', 'module_name')) {
                    $builder->where('module_name', $module);
                }
            }

            if (!empty($filters['search'])) {
                $search = (string) $filters['search'];
                $builder->groupStart();
                $first = true;
                $searchable = array('document_title', 'title', 'file_name', 'document_no', 'related_record_no', 'document_type', 'department_name');
                foreach ($searchable as $column) {
                    if ($this->hasColumn('dms_documents', $column)) {
                        if ($first) { $builder->like($column, $search); $first = false; }
                        else { $builder->orLike($column, $search); }
                    }
                }
                $builder->groupEnd();
            }

            $map = array(
                'record_type' => 'related_record_type',
                'record_no' => 'related_record_no',
                'document_type' => 'document_type',
                'status' => 'status',
                'confidentiality' => 'confidentiality',
                'document_scope' => 'document_scope',
                'source_module' => 'source_module',
                'target_module' => 'target_module',
            );
            foreach ($map as $filterKey => $column) {
                if (!empty($filters[$filterKey]) && $this->hasColumn('dms_documents', $column)) {
                    $value = in_array($filterKey, array('source_module', 'target_module'), true) ? $this->normalizeModuleName((string) $filters[$filterKey]) : (string) $filters[$filterKey];
                    $builder->where($column, $value);
                }
            }

            if (!empty($filters['from_date']) && $this->hasColumn('dms_documents', 'created_at')) {
                $builder->where('created_at >=', (string) $filters['from_date'] . ' 00:00:00');
            }
            if (!empty($filters['to_date']) && $this->hasColumn('dms_documents', 'created_at')) {
                $builder->where('created_at <=', (string) $filters['to_date'] . ' 23:59:59');
            }

            $order = $this->hasColumn('dms_documents', 'updated_at') ? 'updated_at' : ($this->hasColumn('dms_documents', 'created_at') ? 'created_at' : 'id');
            $rows = $builder->orderBy($order, 'DESC')->limit((int) $limit)->get()->getResultArray();
            $items = array();
            foreach ($rows as $row) {
                $items[] = $this->formatDocument($row);
            }
            return $items;
        } catch (\Throwable $e) {
            log_message('error', 'DMS multi-module document registry read failed: ' . $e->getMessage());
            return array();
        }
    }

    public function getDocument($documentId)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0 || !$this->tableExists('dms_documents')) {
            return array();
        }

        try {
            $row = $this->dmsDb()->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            return !empty($row) ? $this->formatDocument($row) : array();
        } catch (\Throwable $e) {
            log_message('error', 'DMS module document read failed: ' . $e->getMessage());
            return array();
        }
    }

    public function getVersions($documentId)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0 || !$this->tableExists('dms_document_versions')) {
            return array();
        }
        try {
            return $this->dmsDb()->table('dms_document_versions')
                ->where('document_id', $documentId)
                ->orderBy('id', 'DESC')
                ->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DMS module versions read failed: ' . $e->getMessage());
            return array();
        }
    }

    public function saveFromModule(array $payload, $file = null)
    {
        if (!$this->tableExists('dms_documents')) {
            return array('success' => false, 'status' => 503, 'message' => 'dms_documents table is missing. Import the DMS database first.');
        }

        // Capture version target before normalize (normalize returns a whitelist).
        $forcedExistingId = (int) ($payload['existing_document_id'] ?? $payload['dms_document_id'] ?? $payload['document_id'] ?? 0);

        $payload = $this->normalizeModulePayload($payload);
        if ($forcedExistingId > 0) {
            $payload['existing_document_id'] = $forcedExistingId;
            $payload['dms_document_id'] = $forcedExistingId;
            $payload['document_id'] = $forcedExistingId;
        }
        if ($payload['module_name'] === '') {
            return array('success' => false, 'message' => 'Source module is required.');
        }
        if ($payload['record_no'] === '' && $payload['document_scope'] === 'erp_record') {
            return array('success' => false, 'message' => 'Record number is required for module/ERP record documents.');
        }
        if ($payload['document_title'] === '') {
            return array('success' => false, 'message' => 'Document title is required.');
        }

        $now = $this->nowDateTime();
        $db = $this->dmsDb();

        // Prefer explicit existing Document ID (module re-sync / version update).
        // Resolve identity + version BEFORE writing the file so storage uses
        // .../{record}/version-N/{file} under files/companies/{brand}/DMS/docs/.
        $existing = null;
        $forcedId = (int) ($payload['existing_document_id'] ?? $payload['dms_document_id'] ?? $payload['document_id'] ?? 0);
        if ($forcedId > 0) {
            try {
                $existing = $db->table('dms_documents')->where('id', $forcedId)->get()->getRowArray();
                if (!empty($existing) && (int) ($payload['brand_id'] ?? 0) > 0
                    && (int) ($existing['brand_id'] ?? 0) > 0
                    && (int) $existing['brand_id'] !== (int) $payload['brand_id']) {
                    $existing = null; // tenant guard
                }
            } catch (\Throwable $e) {
                $existing = null;
            }
        }
        if (!$existing) {
            $existing = $this->findExistingModuleDocument($payload);
        }
        $versionNo = $existing ? $this->nextVersionNo((int) $existing['id']) : '1.0';
        $payload['version_no'] = $versionNo;
        $verDigits = preg_replace('/[^0-9]+/', '', (string) $versionNo);
        $payload['storage_version_folder'] = 'version-' . ($verDigits !== '' ? $verDigits : '1');

        $stored = $this->storeIncomingFile($payload, $file);
        if (empty($stored['success'])) {
            return $stored;
        }

        $metadata = array(
            'module_context' => array(
                'source_module' => $payload['module_name'],
                'target_module' => $payload['target_module'],
                'record_type' => $payload['record_type'],
                'record_no' => $payload['record_no'],
                'record_id' => $payload['record_id'],
                'record_title' => $payload['record_title'],
                'purpose' => $payload['purpose'],
                'source' => $payload['source'],
            ),
            'access_control' => array(
                'confidentiality' => $payload['confidentiality'],
                'access_policy' => $payload['access_policy'],
                'allowed_modules' => $payload['allowed_modules'],
            ),
            'tags' => array_values(array_filter(array(
                strtolower($payload['module_name']),
                strtolower(str_replace(' ', '_', $payload['document_type'])),
                strtolower($payload['record_no']),
                strtolower($payload['target_module']),
            ))),
        );

        $documentNo = $existing ? (string) ($existing['document_no'] ?? '') : $this->newDocumentNo($payload['module_name']);
        $dmsContext = $this->currentDmsContext();
        $subjectUserId = (int) ($payload['subject_user_id'] ?? $payload['factor_user_id'] ?? $payload['employee_user_id'] ?? $payload['external_user_id'] ?? 0);

        $documentFields = array(
            'document_no' => $documentNo,
            'document_title' => $payload['document_title'],
            'title' => $payload['document_title'],
            'file_name' => $stored['file_name'],
            'original_file_name' => $stored['original_file_name'],
            'safe_file_name' => $stored['safe_file_name'],
            'file_path' => $stored['file_path'],
            'storage_disk' => 'local',
            'storage_path' => $stored['file_path'],
            'file_type' => $stored['extension'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['file_size'],
            'file_hash' => $stored['file_hash'],
            'document_type' => $payload['document_type'],
            'module_name' => $payload['module_name'],
            'source_module' => $payload['module_name'],
            'target_module' => $payload['target_module'],
            'related_record_type' => $payload['record_type'],
            'related_record_id' => ctype_digit($payload['record_id']) ? (int) $payload['record_id'] : null,
            'related_record_no' => $payload['record_no'],
            'record_title' => $payload['record_title'],
            'owner_user_id' => $this->currentUserId(),
            'owner_name' => $this->currentUserName(),
            'brand_id' => (int) ($payload['brand_id'] ?? $dmsContext['brand_id'] ?? 0),
            'branch_id' => (int) ($payload['branch_id'] ?? $dmsContext['branch_id'] ?? 0),
            'subject_user_id' => $subjectUserId > 0 ? $subjectUserId : null,
            'subject_user_source' => $subjectUserId > 0 ? 'main_user_api' : null,
            'uploaded_by_user_id' => $this->currentUserId(),
            'uploaded_by_user_source' => 'main_user_api',
            'department_id' => (int) ($payload['department_id'] ?? $dmsContext['department_id'] ?? 0),
            'department' => $payload['department'],
            'department_name' => $payload['department'],
            'branch' => $payload['branch'],
            'document_scope' => $payload['document_scope'],
            'source_type' => $payload['source_type'],
            'access_policy' => $payload['access_policy'],
            'confidentiality' => $payload['confidentiality'],
            'confidentiality_level' => $payload['confidentiality'],
            'security_level' => $payload['confidentiality'],
            'status' => $payload['status'],
            'approval_status' => $payload['approval_status'],
            'esign_status' => $payload['esign_status'],
            'current_version' => $versionNo,
            'version_no' => $versionNo,
            'smart_next_action' => $payload['smart_next_action'],
            'description' => $payload['description'],
            'expiry_date' => $payload['expiry_date'] !== '' ? $payload['expiry_date'] : null,
            'metadata_json' => json_encode($metadata),
            'updated_by' => $this->currentUserId(),
            'updated_at' => $now,
        );

        if ((int) ($documentFields['brand_id'] ?? 0) <= 0) {
            return array(
                'success' => false,
                'status' => 422,
                'message' => 'A valid brand_id/company_id is required. Defaulting to company 1 is disabled.',
            );
        }

        try {
            if ($existing) {
                $documentId = (int) $existing['id'];
                $db->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', $documentFields));
                $action = 'module_document_version_saved';
                $message = 'New module document version saved into DMS.';
            } else {
                $documentFields['created_by'] = $this->currentUserId();
                $documentFields['created_at'] = $now;
                $db->table('dms_documents')->insert($this->filterExistingColumns('dms_documents', $documentFields));
                $documentId = (int) $db->insertID();
                $action = 'module_document_registered';
                $message = 'Module document registered into DMS.';
            }

            $this->insertVersion($documentId, $versionNo, $stored, $payload);
            $this->syncErpAttachmentLink($documentId, $payload);
            $this->registerModuleExchange($documentId, $payload, $documentNo !== '' ? $documentNo : ('DOC-' . $documentId));

            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => $action,
                'module_name' => $payload['module_name'],
                'description' => $message . ' ' . $payload['document_type'] . ' for ' . ($payload['record_no'] !== '' ? $payload['record_no'] : $payload['document_scope']),
                'severity' => $payload['confidentiality'] === 'Restricted' ? 'warning' : 'info',
                'created_at' => $now,
                'new_value_json' => array('source_module' => $payload['module_name'], 'target_module' => $payload['target_module'], 'version_no' => $versionNo),
            ));

            try {
                $eventName = $existing ? 'document.version.created' : 'document.created';
                (new \App\Services\Dms\DocumentEventService())->emit($eventName, array(
                    'document_id' => $documentId,
                    'document_no' => (string) ($documentNo ?: ('DOC-' . $documentId)),
                    'company_id' => (int) ($documentFields['brand_id'] ?? 0),
                    'brand_id' => (int) ($documentFields['brand_id'] ?? 0),
                    'source_module' => $payload['module_name'],
                    'source_record_type' => $payload['record_type'],
                    'source_record_id' => $payload['record_no'] !== '' ? $payload['record_no'] : (string) $payload['record_id'],
                    'document_type' => $payload['document_type'],
                    'version' => $versionNo,
                    'version_no' => $versionNo,
                ));
                // Auto-link to business context when record number present
                if ($payload['record_no'] !== '') {
                    (new \App\Services\Dms\DocumentRelationshipService())->link(array(
                        'document_id' => $documentId,
                        'brand_id' => (int) ($documentFields['brand_id'] ?? 0),
                        'context_type' => $payload['record_type'] !== '' ? $payload['record_type'] : 'erp_record',
                        'context_id' => $payload['record_no'],
                        'context_number' => $payload['record_no'],
                        'relation_type' => 'source_record',
                        'source_module' => $payload['module_name'],
                        'source_record_type' => $payload['record_type'],
                    ));
                }
            } catch (\Throwable $e) {
                log_message('warning', 'Module document event/link failed: ' . $e->getMessage());
            }

            // Queue shared ingestion/OCR/indexing pipeline (non-blocking).
            $processing = null;
            try {
                if (class_exists('\\App\\Services\\Dms\\Processing\\DmsIngestionService')) {
                    $versionId = 0;
                    try {
                        $ver = $db->table('dms_document_versions')->where('document_id', $documentId)->orderBy('id', 'DESC')->get(1)->getRowArray();
                        $versionId = (int) ($ver['id'] ?? 0);
                    } catch (\Throwable $e) {
                        $versionId = 0;
                    }
                    if ($versionId > 0) {
                        $processing = (new \App\Services\Dms\Processing\DmsIngestionService())->afterStorageEnqueue(
                            $documentId,
                            $versionId,
                            array(
                                'user_id' => $this->currentUserId(),
                                'brand_id' => (int) ($documentFields['brand_id'] ?? 0),
                                'branch_id' => (int) ($documentFields['branch_id'] ?? 0),
                            ),
                            array(
                                'source_module' => $payload['module_name'],
                                'source_record_type' => $payload['record_type'],
                                'source_record_id' => $payload['record_id'],
                                'source_record_no' => $payload['record_no'],
                                'request_ocr' => 1,
                                'uploaded_by_user_id' => $this->currentUserId(),
                            )
                        );
                    }
                }
            } catch (\Throwable $e) {
                log_message('warning', 'Module document processing enqueue failed: ' . $e->getMessage());
            }

            return array(
                'success' => true,
                'message' => $message,
                'document_id' => $documentId,
                'document_no' => (string) ($documentNo ?: ('DOC-' . $documentId)),
                // Spec-compatible aliases for ERP module clients (backward compatible).
                'version' => is_numeric($versionNo) ? (float) $versionNo : 1,
                'version_no' => $versionNo,
                'status' => 'stored',
                'processing_status' => is_array($processing) ? (string) ($processing['processing_status'] ?? 'queued') : null,
                'processing' => $processing,
                'module_name' => $payload['module_name'],
                'source_module' => $payload['module_name'],
                'target_module' => $payload['target_module'],
                'record_type' => $payload['record_type'],
                'record_no' => $payload['record_no'],
                'document_type' => $payload['document_type'],
                'document_scope' => $payload['document_scope'],
                'confidentiality' => $payload['confidentiality'],
                'file_name' => $stored['file_name'],
            );
        } catch (\Throwable $e) {
            log_message('error', 'DMS module document save failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to save module document into DMS.');
        }
    }



    public function updateMetadata($documentId, array $payload)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) { return array('success' => false, 'message' => 'Document ID is required.'); }
        if (!$this->tableExists('dms_documents')) { return array('success' => false, 'status' => 503, 'message' => 'dms_documents table is missing.'); }

        try {
            $db = $this->dmsDb();
            $old = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (empty($old)) { return array('success' => false, 'status' => 404, 'message' => 'Document not found.'); }

            $module = $this->normalizeModuleName((string) ($payload['module_name'] ?? $payload['source_module'] ?? $old['module_name'] ?? ''));
            $targetModule = $this->normalizeModuleName((string) ($payload['target_module'] ?? $old['target_module'] ?? ''));
            $confidentiality = $this->normalizeConfidentiality((string) ($payload['confidentiality'] ?? $payload['confidentiality_level'] ?? $payload['security_level'] ?? $old['confidentiality'] ?? $old['confidentiality_level'] ?? 'Internal'));
            $title = trim((string) ($payload['document_title'] ?? $payload['title'] ?? $old['document_title'] ?? $old['title'] ?? ''));
            $documentType = $this->normalizeDocumentType((string) ($payload['document_type'] ?? $old['document_type'] ?? 'Document'), $module);
            $recordType = trim((string) ($payload['record_type'] ?? $payload['related_record_type'] ?? $old['related_record_type'] ?? $old['record_type'] ?? ''));
            $recordNo = trim((string) ($payload['record_no'] ?? $payload['related_record_no'] ?? $old['related_record_no'] ?? $old['record_no'] ?? ''));
            $department = trim((string) ($payload['department'] ?? $payload['department_name'] ?? $old['department_name'] ?? $old['department'] ?? ''));
            $now = $this->nowDateTime();

            if ($title === '') { return array('success' => false, 'message' => 'Document title is required.'); }
            if ($module === '') { return array('success' => false, 'message' => 'Source module is required.'); }

            $update = array(
                'document_title' => $title,
                'title' => $title,
                'module_name' => $module,
                'source_module' => $module,
                'target_module' => $targetModule,
                'document_type' => $documentType,
                'related_record_type' => $recordType,
                'related_record_no' => $recordNo,
                'record_title' => trim((string) ($payload['record_title'] ?? $old['record_title'] ?? '')),
                'department' => $department,
                'department_name' => $department,
                'branch' => trim((string) ($payload['branch'] ?? $payload['branch_name'] ?? $old['branch'] ?? '')),
                'document_scope' => trim((string) ($payload['document_scope'] ?? $old['document_scope'] ?? 'erp_record')),
                'access_policy' => trim((string) ($payload['access_policy'] ?? $old['access_policy'] ?? 'module_role_based')),
                'confidentiality' => $confidentiality,
                'confidentiality_level' => $confidentiality,
                'security_level' => $confidentiality,
                'status' => trim((string) ($payload['status'] ?? $old['status'] ?? 'Approved')),
                'approval_status' => trim((string) ($payload['approval_status'] ?? $old['approval_status'] ?? '')),
                'expiry_date' => trim((string) ($payload['expiry_date'] ?? $old['expiry_date'] ?? '')) ?: null,
                'description' => trim((string) ($payload['description'] ?? $old['description'] ?? '')),
                'updated_by' => $this->currentUserId(),
                'updated_by_name' => $this->currentUserName(),
                'updated_at' => $now,
            );

            $db->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', $update));
            $new = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray();

            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => 'metadata_updated',
                'module_name' => $module,
                'description' => 'Document metadata updated from DMS action menu.',
                'severity' => 'info',
                'status' => 'Success',
                'created_at' => $now,
                'old_value_json' => $old,
                'new_value_json' => $new,
            ));

            return array('success' => true, 'message' => 'Document metadata updated.', 'document_id' => $documentId, 'document' => $this->formatDocument($new));
        } catch (\Throwable $e) {
            log_message('error', 'DMS module metadata update failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to update document metadata.');
        }
    }

    public function uploadNewVersion($documentId, array $payload, $file = null)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) { return array('success' => false, 'message' => 'Document ID is required.'); }
        if (!$this->tableExists('dms_documents')) { return array('success' => false, 'status' => 503, 'message' => 'dms_documents table is missing.'); }

        try {
            $db = $this->dmsDb();
            $old = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (empty($old)) { return array('success' => false, 'status' => 404, 'message' => 'Document not found.'); }

            $versionPayload = array(
                'module_name' => (string) ($old['module_name'] ?? $old['source_module'] ?? 'Company'),
                'target_module' => (string) ($old['target_module'] ?? ''),
                'record_id' => (string) ($old['related_record_id'] ?? ''),
                'record_no' => (string) ($old['related_record_no'] ?? ''),
                'record_type' => (string) ($old['related_record_type'] ?? 'ERP Record'),
                'record_title' => (string) ($old['record_title'] ?? ''),
                'document_type' => (string) ($old['document_type'] ?? 'Document'),
                'document_title' => (string) ($old['document_title'] ?? $old['title'] ?? 'Document'),
                'department' => (string) ($old['department_name'] ?? $old['department'] ?? ''),
                'branch' => (string) ($old['branch'] ?? ''),
                'document_scope' => (string) ($old['document_scope'] ?? 'erp_record'),
                'source_type' => 'manual_new_version',
                'access_policy' => (string) ($old['access_policy'] ?? 'module_role_based'),
                'confidentiality' => (string) ($old['confidentiality'] ?? $old['confidentiality_level'] ?? 'Internal'),
                'status' => (string) ($old['status'] ?? 'Approved'),
                'approval_status' => (string) ($old['approval_status'] ?? ''),
                'description' => (string) ($old['description'] ?? ''),
                'purpose' => 'Document version correction/update',
                'file_name' => (string) ($payload['file_name'] ?? ''),
                'base64_file' => (string) ($payload['base64_file'] ?? $payload['file_base64'] ?? ''),
                'html_content' => (string) ($payload['html_content'] ?? ''),
                'file_path' => (string) ($payload['file_path'] ?? ''),
                'version_reason' => trim((string) ($payload['version_reason'] ?? $payload['change_reason'] ?? 'Corrected file uploaded from Document Library')),
            );
            $versionPayload = $this->normalizeModulePayload($versionPayload);

            $stored = $this->storeIncomingFile($versionPayload, $file);
            if (empty($stored['success'])) { return $stored; }

            $versionNo = $this->nextVersionNo($documentId);
            $now = $this->nowDateTime();
            $update = array(
                'file_name' => $stored['file_name'],
                'original_file_name' => $stored['original_file_name'],
                'safe_file_name' => $stored['safe_file_name'],
                'file_path' => $stored['file_path'],
                'storage_disk' => 'local',
                'storage_path' => $stored['file_path'],
                'file_type' => $stored['extension'],
                'mime_type' => $stored['mime_type'],
                'file_size' => $stored['file_size'],
                'file_hash' => $stored['file_hash'],
                'current_version' => $versionNo,
                'version_no' => $versionNo,
                'version_status' => 'current',
                'last_versioned_at' => $now,
                'updated_by' => $this->currentUserId(),
                'updated_by_name' => $this->currentUserName(),
                'updated_at' => $now,
            );
            if ($this->hasColumn('dms_documents', 'deleted_at')) { $update['deleted_at'] = null; }

            $db->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', $update));
            $this->insertVersion($documentId, $versionNo, $stored, $versionPayload);

            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => 'new_version_uploaded',
                'module_name' => (string) ($old['module_name'] ?? ''),
                'description' => 'New document version uploaded: v' . $versionNo . '. Reason: ' . (string) $versionPayload['version_reason'],
                'severity' => 'info',
                'status' => 'Success',
                'created_at' => $now,
                'old_value_json' => array('file_path' => (string) ($old['file_path'] ?? ''), 'version' => (string) ($old['current_version'] ?? $old['version_no'] ?? '')),
                'new_value_json' => array('file_path' => $stored['file_path'], 'version' => $versionNo, 'file_hash' => $stored['file_hash']),
            ));

            return array('success' => true, 'message' => 'New version uploaded.', 'document_id' => $documentId, 'version_no' => $versionNo, 'file_name' => $stored['file_name']);
        } catch (\Throwable $e) {
            log_message('error', 'DMS module new version failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to upload new document version.');
        }
    }

    public function moveToTrash($documentId, $reason = '')
    {
        $actor = array(
            'user_id' => $this->currentUserId(),
            'user_name' => $this->currentUserName(),
        );
        $result = (new DmsDocumentLifecycleService())->moveToTrash((int) $documentId, (string) $reason, $actor);
        if (!empty($result['success'])) {
            $result['message'] = 'Document moved to Trash.';
        }
        return $result;
    }

    public function restoreFromTrash($documentId, $reason = '')
    {
        $actor = array(
            'user_id' => $this->currentUserId(),
            'user_name' => $this->currentUserName(),
        );
        $result = (new DmsDocumentLifecycleService())->restoreFromTrash((int) $documentId, (string) $reason, $actor);
        if (!empty($result['success'])) {
            $result['message'] = 'Document restored from Trash.';
        }
        return $result;
    }

    public function permanentDelete($documentId, $reason = '')
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) { return array('success' => false, 'message' => 'Document ID is required.'); }
        if (!$this->tableExists('dms_documents')) { return array('success' => false, 'status' => 503, 'message' => 'dms_documents table is missing.'); }
        try {
            $db = $this->dmsDb();
            $doc = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (empty($doc)) { return array('success' => false, 'status' => 404, 'message' => 'Document not found.'); }
            if (method_exists($this, 'isDocumentUnderLegalHold') && $this->isDocumentUnderLegalHold($doc)) {
                return array('success' => false, 'status' => 409, 'message' => 'Document is under legal hold and cannot be permanently deleted.');
            }
            $now = $this->nowDateTime();
            $reason = trim((string) $reason) !== '' ? trim((string) $reason) : 'Permanent delete from Trash';
            $files = $this->collectDocumentFilePaths($documentId, $doc);
            $deletedFiles = 0;
            foreach ($files as $path) {
                $absolute = $this->resolveDmsAbsolutePath($path);
                if ($absolute !== '' && is_file($absolute) && $this->isSecureDmsStoragePath($absolute)) {
                    @unlink($absolute);
                    $deletedFiles++;
                }
            }
            $this->writeAuditLog(array('document_id' => $documentId, 'action' => 'permanent_delete', 'module_name' => (string) ($doc['module_name'] ?? ''), 'description' => $reason . ' Physical files removed: ' . $deletedFiles, 'severity' => 'critical', 'status' => 'Success', 'created_at' => $now, 'old_value_json' => $doc, 'new_value_json' => array('permanent_delete' => true, 'deleted_files' => $deletedFiles)));
            foreach (array('dms_document_versions', 'dms_module_document_exchange', 'dms_erp_document_links', 'dms_document_shares', 'dms_document_metadata') as $table) {
                if ($this->tableExists($table) && $this->hasColumn($table, 'document_id')) { $db->table($table)->where('document_id', $documentId)->delete(); }
            }
            $db->table('dms_documents')->where('id', $documentId)->delete();
            return array('success' => true, 'message' => 'Document permanently deleted.', 'document_id' => $documentId, 'deleted_files' => $deletedFiles);
        } catch (\Throwable $e) {
            log_message('error', 'DMS module permanent delete failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to permanently delete document.');
        }
    }

    protected function collectDocumentFilePaths($documentId, array $document)
    {
        $paths = array();
        foreach (array('file_path', 'storage_path') as $key) {
            if (!empty($document[$key])) { $paths[] = (string) $document[$key]; }
        }
        if ($this->tableExists('dms_document_versions')) {
            try {
                $rows = $this->dmsDb()->table('dms_document_versions')->where('document_id', (int) $documentId)->get()->getResultArray();
                foreach ($rows as $row) {
                    if (!empty($row['file_path'])) { $paths[] = (string) $row['file_path']; }
                    if (!empty($row['storage_path'])) { $paths[] = (string) $row['storage_path']; }
                }
            } catch (\Throwable $e) { /* keep collected paths */ }
        }
        return array_values(array_unique(array_filter($paths)));
    }

    public function getReadableFile($documentId)
    {
        $document = $this->getDocument((int) $documentId);
        if (empty($document)) {
            return array('success' => false, 'status' => 404, 'message' => 'Document not found.');
        }

        $path = (string) ($document['file_path'] ?? $document['storage_path'] ?? '');
        $absolute = $this->resolveDmsAbsolutePath($path);
        if ($absolute === '' || !is_file($absolute)) {
            return array('success' => false, 'status' => 404, 'message' => 'The physical document file is missing from DMS storage.');
        }
        if (!$this->isSecureDmsStoragePath($absolute)) {
            return array('success' => false, 'status' => 403, 'message' => 'The file path is outside approved DMS storage.');
        }

        return array(
            'success' => true,
            'absolute_path' => $absolute,
            'file_name' => (string) ($document['file_name'] ?? basename($absolute)),
            'mime_type' => (string) ($document['mime_type'] ?? $this->detectMimeType($absolute)),
            'module_name' => (string) ($document['module_name'] ?? ''),
        );
    }

    public function auditDocumentView($documentId, $action)
    {
        $document = $this->getDocument((int) $documentId);
        if (empty($document)) { return; }
        $this->writeAuditLog(array(
            'document_id' => (int) $documentId,
            'action' => (string) $action,
            'module_name' => (string) ($document['module_name'] ?? ''),
            'description' => 'DMS module document ' . (string) $action,
            'severity' => 'info',
            'created_at' => $this->nowDateTime(),
        ));
    }


    public function getPermissionSnapshot($documentId)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) { return array('success' => false, 'message' => 'Document ID is required.'); }
        $document = $this->getDocument($documentId);
        if (empty($document)) { return array('success' => false, 'status' => 404, 'message' => 'Document not found.'); }

        $rules = array();
        if ($this->tableExists('dms_document_permissions')) {
            try {
                $rows = $this->dmsDb()->table('dms_document_permissions')
                    ->where('document_id', $documentId)
                    ->orderBy($this->hasColumn('dms_document_permissions', 'updated_at') ? 'updated_at' : 'id', 'DESC')
                    ->get()->getResultArray();
                foreach ($rows as $row) {
                    $row['source_table'] = 'dms_document_permissions';
                    $row['source_label'] = 'Permission Rule';
                    $row['subject_label'] = $this->permissionSubjectLabel($row);
                    $rules[] = $row;
                }
            } catch (\Throwable $e) { log_message('error', 'DMS permission rules read failed: ' . $e->getMessage()); }
        }

        if ($this->tableExists('dms_document_access')) {
            try {
                $rows = $this->dmsDb()->table('dms_document_access')
                    ->where('document_id', $documentId)
                    ->orderBy($this->hasColumn('dms_document_access', 'updated_at') ? 'updated_at' : 'id', 'DESC')
                    ->get()->getResultArray();
                foreach ($rows as $row) {
                    $row['source_table'] = 'dms_document_access';
                    $row['source_label'] = 'Access Matrix';
                    $row['subject_label'] = $this->permissionSubjectLabel($row);
                    $rules[] = $row;
                }
            } catch (\Throwable $e) { log_message('error', 'DMS access matrix read failed: ' . $e->getMessage()); }
        }

        $summary = array(
            'document_id' => $documentId,
            'document_no' => (string) ($document['document_no'] ?? ''),
            'document_title' => (string) ($document['document_title'] ?? $document['title'] ?? ''),
            'source_module' => (string) ($document['source_module'] ?? $document['module_name'] ?? ''),
            'target_module' => (string) ($document['target_module'] ?? ''),
            'confidentiality' => (string) ($document['confidentiality_level'] ?? $document['confidentiality'] ?? ''),
            'security_level' => (string) ($document['security_level'] ?? ''),
            'access_policy' => (string) ($document['access_policy'] ?? 'module_role_based'),
            'owner_user_id' => (int) ($document['owner_user_id'] ?? 0),
            'owner_name' => (string) ($document['owner_name'] ?? ''),
        );

        return array(
            'success' => true,
            'document' => $document,
            'summary' => $summary,
            'rules' => $rules,
            'catalog' => array(
                'subject_types' => array('role' => 'Role', 'user' => 'User', 'module' => 'Module', 'department' => 'Department'),
                'permission_levels' => array('view' => 'View / Preview', 'download' => 'View + Download', 'edit' => 'Edit Metadata / Version', 'share' => 'Share', 'manage' => 'Full Manage'),
                'modules' => $this->getModules(),
            ),
        );
    }

    public function saveDocumentPermission($documentId, array $payload)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) { return array('success' => false, 'message' => 'Document ID is required.'); }
        $document = $this->getDocument($documentId);
        if (empty($document)) { return array('success' => false, 'status' => 404, 'message' => 'Document not found.'); }
        if (!$this->tableExists('dms_document_permissions') && !$this->tableExists('dms_document_access')) {
            return array('success' => false, 'status' => 503, 'message' => 'Permission tables are missing. Run the DMS permissions SQL patch.');
        }

        $subjectType = strtolower(trim((string) ($payload['subject_type'] ?? $payload['grantee_type'] ?? 'role')));
        if (!in_array($subjectType, array('role', 'user', 'module', 'department'), true)) { $subjectType = 'role'; }
        $subjectValue = trim((string) ($payload['subject_value'] ?? $payload['grantee'] ?? $payload['role_key'] ?? $payload['user_id'] ?? ''));
        $permissionLevel = $this->normalizePermissionLevel((string) ($payload['permission_level'] ?? $payload['access_level'] ?? $payload['permission_key'] ?? 'view'));
        $isAllowed = !isset($payload['is_allowed']) || (string) $payload['is_allowed'] === '1' || $payload['is_allowed'] === true || strtolower((string) $payload['is_allowed']) === 'yes';
        $expiresAt = trim((string) ($payload['expires_at'] ?? ''));
        $reason = trim((string) ($payload['reason'] ?? $payload['notes'] ?? 'Permission updated from DMS Document Library'));
        $now = $this->nowDateTime();

        if ($subjectValue === '') { return array('success' => false, 'message' => 'Permission subject is required.'); }

        $roleKey = null; $userId = null; $userName = null; $moduleName = null; $departmentName = null;
        if ($subjectType === 'role') { $roleKey = strtolower($subjectValue); }
        elseif ($subjectType === 'user') { $userId = (int) $subjectValue; $userName = trim((string) ($payload['user_name'] ?? $payload['subject_name'] ?? '')); }
        elseif ($subjectType === 'module') { $moduleName = $this->normalizeModuleName($subjectValue); }
        elseif ($subjectType === 'department') { $departmentName = $subjectValue; }

        $keys = $this->permissionKeysForLevel($permissionLevel);
        $inserted = 0;
        $db = $this->dmsDb();
        try {
            if ($this->tableExists('dms_document_permissions')) {
                foreach ($keys as $key) {
                    $row = array(
                        'document_id' => $documentId,
                        'permission_key' => $key,
                        'access_level' => $permissionLevel,
                        'subject_type' => $subjectType,
                        'subject_value' => $subjectValue,
                        'role_key' => $roleKey,
                        'user_id' => $userId,
                        'user_name' => $userName,
                        'module_name' => $moduleName,
                        'department_name' => $departmentName,
                        'is_allowed' => $isAllowed ? 1 : 0,
                        'status' => $isAllowed ? 'active' : 'blocked',
                        'expires_at' => $expiresAt !== '' ? $expiresAt : null,
                        'notes' => $reason,
                        'created_by' => $this->currentUserId(),
                        'created_by_name' => $this->currentUserName(),
                        'created_at' => $now,
                        'updated_at' => $now,
                    );
                    $db->table('dms_document_permissions')->insert($this->filterExistingColumns('dms_document_permissions', $row));
                    $inserted++;
                }
            }

            if ($this->tableExists('dms_document_access')) {
                $accessRow = array(
                    'document_id' => $documentId,
                    'access_level' => $permissionLevel,
                    'permission_key' => implode(',', $keys),
                    'subject_type' => $subjectType,
                    'subject_value' => $subjectValue,
                    'role_key' => $roleKey,
                    'user_id' => $userId,
                    'user_name' => $userName,
                    'module_name' => $moduleName,
                    'department_name' => $departmentName,
                    'can_view' => in_array('view', $keys, true) ? 1 : 0,
                    'can_preview' => in_array('preview', $keys, true) ? 1 : 0,
                    'can_download' => in_array('download', $keys, true) ? 1 : 0,
                    'can_edit' => in_array('edit', $keys, true) ? 1 : 0,
                    'can_share' => in_array('share', $keys, true) ? 1 : 0,
                    'can_manage' => in_array('manage', $keys, true) ? 1 : 0,
                    'status' => $isAllowed ? 'active' : 'blocked',
                    'expires_at' => $expiresAt !== '' ? $expiresAt : null,
                    'notes' => $reason,
                    'created_by' => $this->currentUserId(),
                    'created_by_name' => $this->currentUserName(),
                    'created_at' => $now,
                    'updated_at' => $now,
                );
                $db->table('dms_document_access')->insert($this->filterExistingColumns('dms_document_access', $accessRow));
                $inserted++;
            }

            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => $isAllowed ? 'permission_granted' : 'permission_blocked',
                'module_name' => (string) ($document['module_name'] ?? ''),
                'description' => ucfirst($permissionLevel) . ' permission saved for ' . $subjectType . ': ' . $subjectValue,
                'severity' => 'warning',
                'status' => 'Success',
                'created_at' => $now,
                'action_reason' => $reason,
                'new_value_json' => array('subject_type' => $subjectType, 'subject_value' => $subjectValue, 'permission_level' => $permissionLevel, 'permission_keys' => $keys, 'is_allowed' => $isAllowed),
            ));

            return array('success' => true, 'message' => 'Permission saved.', 'document_id' => $documentId, 'inserted' => $inserted, 'snapshot' => $this->getPermissionSnapshot($documentId));
        } catch (\Throwable $e) {
            log_message('error', 'DMS permission save failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to save document permission.');
        }
    }

    public function revokeDocumentPermission($documentId, array $payload)
    {
        $documentId = (int) $documentId;
        $permissionId = (int) ($payload['permission_id'] ?? $payload['rule_id'] ?? 0);
        $sourceTable = trim((string) ($payload['source_table'] ?? 'dms_document_permissions'));
        $reason = trim((string) ($payload['reason'] ?? 'Permission revoked from DMS Document Library'));
        if ($documentId <= 0 || $permissionId <= 0) { return array('success' => false, 'message' => 'Document ID and permission ID are required.'); }
        if (!in_array($sourceTable, array('dms_document_permissions', 'dms_document_access'), true)) { $sourceTable = 'dms_document_permissions'; }
        if (!$this->tableExists($sourceTable)) { return array('success' => false, 'status' => 404, 'message' => 'Permission table not found.'); }

        try {
            $db = $this->dmsDb();
            $old = $db->table($sourceTable)->where('id', $permissionId)->where('document_id', $documentId)->get()->getRowArray();
            if (empty($old)) { return array('success' => false, 'status' => 404, 'message' => 'Permission rule not found.'); }
            $update = array('is_allowed' => 0, 'status' => 'revoked', 'revoked_at' => $this->nowDateTime(), 'revoked_by' => $this->currentUserId(), 'revoked_by_name' => $this->currentUserName(), 'notes' => $reason, 'updated_at' => $this->nowDateTime());
            $filtered = $this->filterExistingColumns($sourceTable, $update);
            if (!empty($filtered)) { $db->table($sourceTable)->where('id', $permissionId)->update($filtered); }
            else { $db->table($sourceTable)->where('id', $permissionId)->delete(); }

            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => 'permission_revoked',
                'module_name' => (string) ($old['module_name'] ?? ''),
                'description' => 'Permission revoked: ' . $this->permissionSubjectLabel($old),
                'severity' => 'warning',
                'status' => 'Success',
                'created_at' => $this->nowDateTime(),
                'action_reason' => $reason,
                'old_value_json' => $old,
                'new_value_json' => $update,
            ));
            return array('success' => true, 'message' => 'Permission revoked.', 'document_id' => $documentId, 'snapshot' => $this->getPermissionSnapshot($documentId));
        } catch (\Throwable $e) {
            log_message('error', 'DMS permission revoke failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to revoke document permission.');
        }
    }

    public function getAuditTrail($documentId, $limit = 120)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) { return array('success' => false, 'message' => 'Document ID is required.'); }
        $document = $this->getDocument($documentId);
        if (empty($document)) { return array('success' => false, 'status' => 404, 'message' => 'Document not found.'); }
        $limit = max(20, min(250, (int) $limit));

        $events = array();
        if ($this->tableExists('dms_audit_logs')) {
            try {
                $rows = $this->dmsDb()->table('dms_audit_logs')->where('document_id', $documentId)->orderBy('id', 'DESC')->limit($limit)->get()->getResultArray();
                foreach ($rows as $row) { $row['event_source'] = 'audit_log'; $events[] = $row; }
            } catch (\Throwable $e) { log_message('error', 'DMS audit trail read failed: ' . $e->getMessage()); }
        }
        if ($this->tableExists('dms_permission_decisions')) {
            try {
                $rows = $this->dmsDb()->table('dms_permission_decisions')->where('document_id', $documentId)->orderBy('id', 'DESC')->limit(60)->get()->getResultArray();
                foreach ($rows as $row) {
                    $row['event_source'] = 'permission_decision';
                    $row['action'] = 'permission_' . (string) ($row['decision'] ?? 'checked');
                    $row['description'] = (string) ($row['permission_key'] ?? '') . ' · ' . (string) ($row['reason'] ?? '');
                    $row['created_at'] = (string) ($row['created_at'] ?? '');
                    $events[] = $row;
                }
            } catch (\Throwable $e) { log_message('error', 'DMS permission decision read failed: ' . $e->getMessage()); }
        }
        if ($this->tableExists('dms_confidential_access_audit')) {
            try {
                $rows = $this->dmsDb()->table('dms_confidential_access_audit')->where('document_id', $documentId)->orderBy('id', 'DESC')->limit(60)->get()->getResultArray();
                foreach ($rows as $row) {
                    $row['event_source'] = 'confidential_access';
                    $row['action'] = 'confidential_access_' . (string) ($row['decision'] ?? 'logged');
                    $row['description'] = (string) ($row['permission_key'] ?? '') . ' · ' . (string) ($row['reason'] ?? '');
                    $row['created_at'] = (string) ($row['created_at'] ?? '');
                    $events[] = $row;
                }
            } catch (\Throwable $e) { log_message('error', 'DMS confidential access read failed: ' . $e->getMessage()); }
        }
        usort($events, function ($a, $b) {
            $aTime = strtotime((string) ($a['created_at'] ?? '')) ?: 0;
            $bTime = strtotime((string) ($b['created_at'] ?? '')) ?: 0;
            if ($aTime === $bTime) { return (int) ($b['id'] ?? 0) <=> (int) ($a['id'] ?? 0); }
            return $bTime <=> $aTime;
        });
        $events = array_slice($events, 0, $limit);

        return array('success' => true, 'document' => $document, 'events' => $events, 'total' => count($events));
    }

    protected function normalizePermissionLevel($level)
    {
        $level = strtolower(trim((string) $level));
        $map = array('preview' => 'view', 'read' => 'view', 'viewer' => 'view', 'downloader' => 'download', 'write' => 'edit', 'editor' => 'edit', 'admin' => 'manage', 'owner' => 'manage', 'full' => 'manage');
        if (isset($map[$level])) { return $map[$level]; }
        return in_array($level, array('view', 'download', 'edit', 'share', 'manage'), true) ? $level : 'view';
    }

    protected function permissionKeysForLevel($level)
    {
        $level = $this->normalizePermissionLevel($level);
        if ($level === 'manage') { return array('view', 'preview', 'download', 'edit', 'share', 'manage'); }
        if ($level === 'edit') { return array('view', 'preview', 'download', 'edit'); }
        if ($level === 'share') { return array('view', 'preview', 'share'); }
        if ($level === 'download') { return array('view', 'preview', 'download'); }
        return array('view', 'preview');
    }

    protected function permissionSubjectLabel(array $row)
    {
        if (!empty($row['user_id'])) { return 'User #' . (int) $row['user_id'] . (!empty($row['user_name']) ? ' · ' . (string) $row['user_name'] : ''); }
        if (!empty($row['role_key'])) { return 'Role · ' . (string) $row['role_key']; }
        if (!empty($row['module_name'])) { return 'Module · ' . (string) $row['module_name']; }
        if (!empty($row['department_name'])) { return 'Department · ' . (string) $row['department_name']; }
        if (!empty($row['subject_type']) || !empty($row['subject_value'])) { return ucfirst((string) ($row['subject_type'] ?? 'Subject')) . ' · ' . (string) ($row['subject_value'] ?? ''); }
        return 'Permission rule #' . (string) ($row['id'] ?? '');
    }

    public function getExchangeLog(array $filters = array(), $limit = 100)
    {
        if (!$this->tableExists('dms_module_document_exchange')) {
            return array();
        }
        try {
            $builder = $this->dmsDb()->table('dms_module_document_exchange');
            if (array_key_exists('visible_document_ids', $filters)) {
                $visibleDocumentIds = array_values(array_filter(array_unique(array_map('intval', (array) ($filters['visible_document_ids'] ?? array())))));
                if (empty($visibleDocumentIds)) {
                    return array();
                }
                if ($this->hasColumn('dms_module_document_exchange', 'document_id')) {
                    $builder->whereIn('document_id', $visibleDocumentIds);
                } else {
                    return array();
                }
            }
            foreach (array('source_module', 'target_module', 'document_type', 'transfer_status', 'approval_status') as $key) {
                if (!empty($filters[$key]) && $this->hasColumn('dms_module_document_exchange', $key)) {
                    $builder->where($key, in_array($key, array('source_module', 'target_module'), true) ? $this->normalizeModuleName((string) $filters[$key]) : (string) $filters[$key]);
                }
            }
            if (!empty($filters['module'])) {
                $module = $this->normalizeModuleName((string) $filters['module']);
                $builder->groupStart()->where('source_module', $module)->orWhere('target_module', $module)->groupEnd();
            }
            if (!empty($filters['search'])) {
                $search = (string) $filters['search'];
                $builder->groupStart()->like('document_no', $search)->orLike('source_record_no', $search)->orLike('target_record_no', $search)->orLike('purpose', $search)->groupEnd();
            }
            return $builder->orderBy($this->hasColumn('dms_module_document_exchange', 'created_at') ? 'created_at' : 'id', 'DESC')->limit((int) $limit)->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DMS module exchange log read failed: ' . $e->getMessage());
            return array();
        }
    }

    protected function normalizeModulePayload(array $payload)
    {
        $module = $this->normalizeModuleName((string) ($payload['module_name'] ?? $payload['source_module'] ?? $payload['module'] ?? $payload['owner_module'] ?? ''));
        $targetModule = $this->normalizeModuleName((string) ($payload['target_module'] ?? $payload['sent_to_module'] ?? $payload['receiver_module'] ?? ''));
        $recordNo = trim((string) ($payload['record_no'] ?? $payload['related_record_no'] ?? $payload['linked_record_id'] ?? $payload['employee_code'] ?? $payload['invoice_no'] ?? $payload['po_no'] ?? $payload['asset_code'] ?? ''));
        $recordId = trim((string) ($payload['record_id'] ?? $payload['related_record_id'] ?? ''));
        if ($recordNo === '' && $recordId !== '') { $recordNo = $recordId; }
        if ($recordId === '' && $recordNo !== '') { $recordId = $recordNo; }
        $recordType = trim((string) ($payload['record_type'] ?? $payload['related_record_type'] ?? 'ERP Record'));
        $documentType = $this->normalizeDocumentType((string) ($payload['document_type'] ?? $payload['doc_type'] ?? 'Document'), $module);
        $department = trim((string) ($payload['department'] ?? $payload['department_name'] ?? $this->defaultForModule($module, 'default_department')));
        $confidentiality = $this->normalizeConfidentiality((string) ($payload['confidentiality'] ?? $payload['confidentiality_level'] ?? $payload['security_level'] ?? $this->defaultForModule($module, 'default_confidentiality')));
        $scope = trim((string) ($payload['document_scope'] ?? ''));
        if ($scope === '') {
            $scope = $recordNo !== '' && $module !== 'Company' ? 'erp_record' : ($confidentiality === 'Restricted' ? 'confidential' : 'company_general');
        }
        $title = trim((string) ($payload['document_title'] ?? $payload['title'] ?? ''));
        if ($title === '') {
            $title = trim($documentType . ($recordNo !== '' ? ' - ' . $recordNo : ''));
        }
        $status = trim((string) ($payload['status'] ?? 'Approved'));
        if ($status === '') { $status = 'Approved'; }

        $allowedModules = $payload['allowed_modules'] ?? array();
        if (is_string($allowedModules)) {
            $decoded = json_decode($allowedModules, true);
            if (is_array($decoded)) { $allowedModules = $decoded; }
            else { $allowedModules = array_filter(array_map('trim', explode(',', $allowedModules))); }
        }
        if (!is_array($allowedModules)) { $allowedModules = array(); }
        if ($targetModule !== '' && !in_array($targetModule, $allowedModules, true)) { $allowedModules[] = $targetModule; }

        return array(
            'module_name' => $module,
            'target_module' => $targetModule,
            'record_id' => $recordId,
            'record_no' => $recordNo,
            'record_type' => $recordType !== '' ? $recordType : 'ERP Record',
            'record_title' => trim((string) ($payload['record_title'] ?? $payload['linked_record_label'] ?? $recordNo)),
            'document_type' => $documentType,
            'document_title' => $title,
            'department' => $department !== '' ? $department : 'Administration',
            'branch' => trim((string) ($payload['branch'] ?? $payload['branch_name'] ?? '')),
            'brand_id' => (int) ($payload['brand_id'] ?? $payload['company_id'] ?? 0),
            'branch_id' => (int) ($payload['branch_id'] ?? 0),
            'department_id' => (int) ($payload['department_id'] ?? 0),
            'subject_user_id' => (int) ($payload['subject_user_id'] ?? $payload['factor_user_id'] ?? $payload['employee_user_id'] ?? $payload['external_user_id'] ?? 0),
            'subject_user_source' => 'main_user_api',
            'factor_user_id' => (int) ($payload['factor_user_id'] ?? 0),
            'employee_user_id' => (int) ($payload['employee_user_id'] ?? 0),
            'external_user_id' => (int) ($payload['external_user_id'] ?? 0),
            'document_scope' => $scope,
            'source_type' => trim((string) ($payload['source_type'] ?? $payload['source'] ?? 'module_generated')),
            'access_policy' => trim((string) ($payload['access_policy'] ?? ($confidentiality === 'Restricted' ? 'explicit_permission_only' : 'module_role_based'))),
            'allowed_modules' => array_values($allowedModules),
            'confidentiality' => $confidentiality,
            'status' => $status,
            'approval_status' => trim((string) ($payload['approval_status'] ?? ($status === 'Approved' ? 'Approved' : 'Pending Approval'))),
            'esign_status' => trim((string) ($payload['esign_status'] ?? '')),
            'smart_next_action' => trim((string) ($payload['smart_next_action'] ?? 'DMS controls preview, version, access and retention. Business generation stays inside source module.')),
            'description' => trim((string) ($payload['description'] ?? 'Stored by DMS from module-owned document flow.')),
            'purpose' => trim((string) ($payload['purpose'] ?? $payload['exchange_purpose'] ?? 'Module document storage')),
            'expiry_date' => trim((string) ($payload['expiry_date'] ?? '')),
            'source' => trim((string) ($payload['source'] ?? 'erp_module')),
            'file_name' => trim((string) ($payload['file_name'] ?? '')),
            'file_path' => trim((string) ($payload['file_path'] ?? $payload['storage_path'] ?? '')),
            'base64_file' => (string) ($payload['base64_file'] ?? $payload['file_base64'] ?? ''),
            'html_content' => (string) ($payload['html_content'] ?? ''),
            'version_reason' => trim((string) ($payload['version_reason'] ?? 'Saved from module')),
            'existing_document_id' => (int) ($payload['existing_document_id'] ?? $payload['dms_document_id'] ?? $payload['document_id'] ?? 0),
            'dms_document_id' => (int) ($payload['existing_document_id'] ?? $payload['dms_document_id'] ?? $payload['document_id'] ?? 0),
            'document_id' => (int) ($payload['existing_document_id'] ?? $payload['dms_document_id'] ?? $payload['document_id'] ?? 0),
        );
    }

    protected function normalizeDocumentType($type, $module)
    {
        $type = trim((string) $type);
        $key = strtolower(str_replace(array('-', ' '), '_', $type));
        $map = array(
            'offer_letter' => 'Offer Letter', 'appointment_letter' => 'Appointment Letter', 'joining_form' => 'Joining Form',
            'vendor_invoice' => 'Vendor Invoice', 'payment_voucher' => 'Payment Voucher', 'purchase_order' => 'Purchase Order',
            'vendor_quotation' => 'Vendor Quotation', 'stock_transfer' => 'Stock Transfer Note', 'dispatch_note' => 'Dispatch Note',
            'asset_handover' => 'Asset Handover', 'asset_return' => 'Asset Return', 'asset_disposal' => 'Disposal Certificate',
            'legal_agreement' => 'Legal Agreement', 'company_policy' => 'Company Policy', 'board_confidential' => 'Confidential Document',
            'grn' => 'GRN', 'rfq' => 'RFQ', 'payslip' => 'Payslip',
        );
        if (isset($map[$key])) { return $map[$key]; }
        $module = $this->normalizeModuleName($module);
        if (isset($this->moduleCatalog[$module]['document_types'])) {
            foreach ($this->moduleCatalog[$module]['document_types'] as $allowed) {
                if (strcasecmp($allowed, $type) === 0) { return $allowed; }
            }
        }
        return $type !== '' ? $type : 'Document';
    }

    protected function normalizeConfidentiality($value)
    {
        $value = strtolower(trim((string) $value));
        if (in_array($value, array('restricted', 'very confidential', 'strict', 'explicit'), true)) { return 'Restricted'; }
        if (in_array($value, array('confidential', 'private', 'sensitive'), true)) { return 'Confidential'; }
        if (in_array($value, array('public', 'public_internal'), true)) { return 'Public Internal'; }
        return 'Internal';
    }

    protected function defaultForModule($module, $key)
    {
        $module = $this->normalizeModuleName($module);
        return (string) ($this->moduleCatalog[$module][$key] ?? $this->moduleCatalog['Company'][$key] ?? '');
    }

    protected function storeIncomingFile(array $payload, $file = null)
    {
        if ($file && is_object($file) && method_exists($file, 'isValid') && $file->isValid() && !$file->hasMoved()) {
            return $this->storeUploadedFile($payload, $file);
        }
        if ($payload['base64_file'] !== '') { return $this->storeBase64File($payload); }
        if ($payload['html_content'] !== '') { return $this->storeTextFile($payload, $payload['html_content'], 'html', 'text/html'); }
        if ($payload['file_path'] !== '') { return $this->copyExistingModuleFile($payload); }
        return array('success' => false, 'message' => 'A real PDF/DOCX/image/spreadsheet file is required. Send multipart file, base64_file, html_content, or a readable file_path.');
    }

    protected function storeUploadedFile(array $payload, $file)
    {
        $originalName = (string) $file->getClientName();
        $extension = strtolower((string) $file->getClientExtension());
        if ($extension === '') { $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION)); }
        if ($this->isBlockedExtension($extension)) { return array('success' => false, 'message' => 'Blocked file type.'); }
        $safeName = $this->safeStoredFileName($payload, $extension);
        $relative = $this->buildDmsStorageRelativePath($payload, $safeName);
        $dir = $this->ensureDmsStorageDirectory($relative);
        $file->move($dir, $safeName);
        $absolute = $dir . DIRECTORY_SEPARATOR . $safeName;
        return $this->storedFileResult($absolute, $relative, $originalName, $safeName, $extension, (string) $file->getClientMimeType());
    }

    protected function storeBase64File(array $payload)
    {
        $encoded = trim((string) $payload['base64_file']);
        $mime = '';
        if (preg_match('/^data:([^;]+);base64,(.*)$/', $encoded, $m)) { $mime = (string) $m[1]; $encoded = (string) $m[2]; }
        $raw = base64_decode($encoded, true);
        if ($raw === false || $raw === '') { return array('success' => false, 'message' => 'Invalid base64 document content.'); }
        $extension = $this->extensionFromMime($mime, $payload['file_name']);
        if ($this->isBlockedExtension($extension)) { return array('success' => false, 'message' => 'Blocked file type.'); }
        $safeName = $this->safeStoredFileName($payload, $extension);
        $relative = $this->buildDmsStorageRelativePath($payload, $safeName);
        $dir = $this->ensureDmsStorageDirectory($relative);
        $absolute = $dir . DIRECTORY_SEPARATOR . $safeName;
        file_put_contents($absolute, $raw);
        return $this->storedFileResult($absolute, $relative, (string) ($payload['file_name'] ?: $safeName), $safeName, $extension, $mime);
    }

    protected function storeTextFile(array $payload, $content, $extension, $mime)
    {
        if ($this->isBlockedExtension($extension)) { return array('success' => false, 'message' => 'Blocked file type.'); }
        $safeName = $this->safeStoredFileName($payload, $extension);
        $relative = $this->buildDmsStorageRelativePath($payload, $safeName);
        $dir = $this->ensureDmsStorageDirectory($relative);
        $absolute = $dir . DIRECTORY_SEPARATOR . $safeName;
        file_put_contents($absolute, (string) $content);
        return $this->storedFileResult($absolute, $relative, (string) ($payload['file_name'] ?: $safeName), $safeName, $extension, $mime);
    }

    protected function copyExistingModuleFile(array $payload)
    {
        $source = $this->resolveDmsAbsolutePath($payload['file_path']);
        if ($source === '' || !is_file($source)) {
            $direct = (string) $payload['file_path'];
            if (is_file($direct)) { $source = $direct; }
        }
        if ($source === '' || !is_file($source)) {
            return array('success' => false, 'message' => 'Provided file_path is not readable from this server.');
        }
        $extension = strtolower(pathinfo($source, PATHINFO_EXTENSION));
        if ($this->isBlockedExtension($extension)) { return array('success' => false, 'message' => 'Blocked file type.'); }
        $safeName = $this->safeStoredFileName($payload, $extension);
        $relative = $this->buildDmsStorageRelativePath($payload, $safeName);
        $dir = $this->ensureDmsStorageDirectory($relative);
        $absolute = $dir . DIRECTORY_SEPARATOR . $safeName;
        copy($source, $absolute);
        return $this->storedFileResult($absolute, $relative, (string) ($payload['file_name'] ?: basename($source)), $safeName, $extension, $this->detectMimeType($source));
    }

    protected function safeStoredFileName(array $payload, $extension)
    {
        $extension = strtolower(trim((string) $extension, '.'));
        if ($extension === '') { $extension = 'pdf'; }
        $name = strtolower((string) $payload['module_name'] . '-' . (string) $payload['document_type'] . '-' . (string) $payload['record_no'] . '-' . date('Ymd-His'));
        $name = preg_replace('/[^a-z0-9]+/', '-', $name);
        $name = trim((string) $name, '-');
        if ($name === '') { $name = 'dms-document-' . date('Ymd-His'); }
        return $name . '.' . $extension;
    }

    protected function storedFileResult($absolute, $relative, $originalName, $safeName, $extension, $mime)
    {
        $mime = $mime !== '' ? $mime : $this->detectMimeType($absolute);
        return array(
            'success' => true,
            'absolute_path' => $absolute,
            'file_path' => $relative,
            'file_name' => $originalName !== '' ? $originalName : $safeName,
            'original_file_name' => $originalName !== '' ? $originalName : $safeName,
            'safe_file_name' => $safeName,
            'extension' => $extension,
            'mime_type' => $mime,
            'file_size' => is_file($absolute) ? (int) filesize($absolute) : 0,
            'file_hash' => is_file($absolute) ? hash_file('sha256', $absolute) : '',
        );
    }

    /**
     * Resolve whether an incoming file is a new document or a new version.
     *
     * Enterprise rule:
     * - ERP/module-record documents are versioned by module + record type + record no + document type.
     * - Company/general documents usually do not have a record no, so they are versioned by
     *   module + document type + normalized title + department/branch context.
     *
     * This prevents the same policy/certificate/license from becoming separate document rows
     * just because a new DOC number was generated during upload.
     */
    protected function findExistingModuleDocument(array $payload)
    {
        if (!$this->tableExists('dms_documents')) { return null; }

        try {
            $builder = $this->dmsDb()->table('dms_documents');

            if ($this->hasColumn('dms_documents', 'module_name')) {
                $builder->where('module_name', (string) $payload['module_name']);
            }
            if ($this->hasColumn('dms_documents', 'document_type')) {
                $builder->where('document_type', (string) $payload['document_type']);
            }
            if (!empty($payload['brand_id']) && $this->hasColumn('dms_documents', 'brand_id')) {
                $builder->where('brand_id', (int) $payload['brand_id']);
            }

            if ($this->hasColumn('dms_documents', 'deleted_at')) {
                $builder->where('deleted_at', null);
            }
            if ($this->hasColumn('dms_documents', 'status')) {
                $builder->whereNotIn('status', array('Deleted', 'Trashed', 'Disposed'));
            }

            if ((string) $payload['record_no'] !== '') {
                // Always scope by business record number when present (idempotent module sync).
                $builder->where('related_record_no', (string) $payload['record_no']);
                if ((string) $payload['record_type'] !== '') {
                    $builder->where('related_record_type', (string) $payload['record_type']);
                }
                $row = $builder->orderBy('id', 'ASC')->get()->getRowArray();
                return !empty($row) ? $row : null;
            }

            if ((string) $payload['record_type'] !== '' && $this->hasColumn('dms_documents', 'related_record_type')) {
                $builder->where('related_record_type', (string) $payload['record_type']);
            }

            $rows = $builder->orderBy('id', 'DESC')->limit(100)->get()->getResultArray();
            if (empty($rows)) { return null; }

            $incomingTitle = $this->normalizeDocumentIdentityText((string) $payload['document_title']);
            $incomingDepartment = $this->normalizeDocumentIdentityText((string) $payload['department']);
            $incomingBranch = $this->normalizeDocumentIdentityText((string) $payload['branch']);

            foreach ($rows as $row) {
                $rowTitle = $this->normalizeDocumentIdentityText((string) ($row['document_title'] ?? $row['title'] ?? ''));
                if ($incomingTitle === '' || $rowTitle === '' || $incomingTitle !== $rowTitle) {
                    continue;
                }

                $rowDepartment = $this->normalizeDocumentIdentityText((string) ($row['department_name'] ?? $row['department'] ?? ''));
                if ($incomingDepartment !== '' && $rowDepartment !== '' && $incomingDepartment !== $rowDepartment) {
                    continue;
                }

                $rowBranch = $this->normalizeDocumentIdentityText((string) ($row['branch'] ?? ''));
                if ($incomingBranch !== '' && $rowBranch !== '' && $incomingBranch !== $rowBranch) {
                    continue;
                }

                return $row;
            }

            return null;
        } catch (\Throwable $e) {
            log_message('error', 'DMS duplicate/version identity lookup failed: ' . $e->getMessage());
            return null;
        }
    }

    protected function normalizeDocumentIdentityText($value)
    {
        $value = strtolower(trim((string) $value));
        $value = preg_replace('/[^a-z0-9]+/', ' ', $value);
        $value = preg_replace('/\s+/', ' ', (string) $value);
        return trim((string) $value);
    }

    protected function insertVersion($documentId, $versionNo, array $stored, array $payload)
    {
        if (!$this->tableExists('dms_document_versions')) { return; }
        try {
            if ($this->hasColumn('dms_document_versions', 'is_current')) {
                $this->dmsDb()->table('dms_document_versions')->where('document_id', (int) $documentId)->update(array('is_current' => 0));
            }
            $this->dmsDb()->table('dms_document_versions')->insert($this->filterExistingColumns('dms_document_versions', array(
                'document_id' => (int) $documentId,
                'version_no' => (string) $versionNo,
                'file_name' => (string) $stored['file_name'],
                'file_path' => (string) $stored['file_path'],
                'file_size' => (int) $stored['file_size'],
                'file_hash' => (string) $stored['file_hash'],
                'change_reason' => (string) ($payload['version_reason'] ?? 'Saved from module'),
                'uploaded_by' => $this->currentUserId(),
                'uploaded_at' => $this->nowDateTime(),
                'is_current' => 1,
                'status' => 'Active',
                'created_at' => $this->nowDateTime(),
                'updated_at' => $this->nowDateTime(),
            )));
        } catch (\Throwable $e) { log_message('error', 'DMS module version insert failed: ' . $e->getMessage()); }
    }

    protected function nextVersionNo($documentId)
    {
        if (!$this->tableExists('dms_document_versions')) { return '1.1'; }
        try {
            $row = $this->dmsDb()->table('dms_document_versions')->where('document_id', (int) $documentId)->orderBy('id', 'DESC')->get()->getRowArray();
            $last = (string) ($row['version_no'] ?? '1.0');
            if (preg_match('/^(\d+)\.(\d+)$/', $last, $m)) { return $m[1] . '.' . ((int) $m[2] + 1); }
        } catch (\Throwable $e) { /* keep default */ }
        return '1.1';
    }

    protected function registerModuleExchange($documentId, array $payload, $documentNo)
    {
        if (!$this->tableExists('dms_module_document_exchange')) { return; }
        if ($payload['target_module'] === '' && empty($payload['allowed_modules'])) { return; }
        try {
            $target = $payload['target_module'] !== '' ? $payload['target_module'] : implode(',', $payload['allowed_modules']);
            $this->dmsDb()->table('dms_module_document_exchange')->insert($this->filterExistingColumns('dms_module_document_exchange', array(
                'document_id' => (int) $documentId,
                'document_no' => (string) $documentNo,
                'document_type' => (string) $payload['document_type'],
                'source_module' => (string) $payload['module_name'],
                'target_module' => (string) $target,
                'source_record_type' => (string) $payload['record_type'],
                'source_record_no' => (string) $payload['record_no'],
                'target_record_type' => (string) ($payload['target_record_type'] ?? ''),
                'target_record_no' => (string) ($payload['target_record_no'] ?? ''),
                'purpose' => (string) $payload['purpose'],
                'access_policy' => (string) $payload['access_policy'],
                'confidentiality_level' => (string) $payload['confidentiality'],
                'transfer_status' => 'registered',
                'approval_status' => (string) $payload['approval_status'],
                'payload_json' => json_encode(array('allowed_modules' => $payload['allowed_modules'], 'source_type' => $payload['source_type'])),
                'created_by' => $this->currentUserId(),
                'created_at' => $this->nowDateTime(),
                'updated_at' => $this->nowDateTime(),
            )));
        } catch (\Throwable $e) { log_message('error', 'DMS module exchange write failed: ' . $e->getMessage()); }
    }

    protected function syncErpAttachmentLink($documentId, array $payload)
    {
        if ($payload['record_no'] === '' || $payload['module_name'] === '' || $payload['module_name'] === 'Company') { return; }
        if (!class_exists('\\App\\Models\\Dms\\DmsErpAttachmentModel')) { return; }
        try {
            $bridge = new \App\Models\Dms\DmsErpAttachmentModel();
            if (method_exists($bridge, 'upsertLink')) {
                $bridge->upsertLink((int) $documentId, array(
                    'module_name' => $payload['module_name'],
                    'record_type' => $payload['record_type'],
                    'record_id' => $payload['record_id'] !== '' ? $payload['record_id'] : $payload['record_no'],
                    'record_no' => $payload['record_no'],
                    'record_title' => $payload['record_title'] !== '' ? $payload['record_title'] : $payload['record_no'],
                ), array('link_source' => 'module_generated_document', 'notes' => 'Stored by DMS from module-owned document flow.'));
            }
        } catch (\Throwable $e) { log_message('error', 'DMS module attachment sync failed: ' . $e->getMessage()); }
    }

    protected function buildStats(array $documents)
    {
        $stats = array('total' => count($documents), 'by_module' => array(), 'confidential' => 0, 'restricted' => 0, 'approved' => 0, 'pending' => 0, 'missing_files' => 0, 'module_exchange_ready' => $this->tableExists('dms_module_document_exchange') ? 1 : 0);
        foreach ($documents as $doc) {
            $module = (string) ($doc['module_name'] ?? 'General');
            if (!isset($stats['by_module'][$module])) { $stats['by_module'][$module] = 0; }
            $stats['by_module'][$module]++;
            $status = strtolower((string) ($doc['status'] ?? ''));
            $conf = strtolower((string) ($doc['confidentiality'] ?? $doc['confidentiality_level'] ?? ''));
            if (strpos($conf, 'confidential') !== false) { $stats['confidential']++; }
            if (strpos($conf, 'restricted') !== false) { $stats['restricted']++; }
            if (strpos($status, 'approved') !== false) { $stats['approved']++; }
            if (strpos($status, 'pending') !== false || strpos($status, 'review') !== false) { $stats['pending']++; }
            if (empty($doc['file_exists'])) { $stats['missing_files']++; }
        }
        return $stats;
    }

    protected function formatDocument(array $row)
    {
        $id = (int) ($row['id'] ?? 0);
        $row['module_name'] = (string) ($row['module_name'] ?? $row['source_module'] ?? 'Company');
        $row['source_module'] = (string) ($row['source_module'] ?? $row['module_name']);
        $row['target_module'] = (string) ($row['target_module'] ?? '');
        $row['title'] = (string) ($row['title'] ?? $row['document_title'] ?? $row['file_name'] ?? 'Document');
        $row['document_title'] = (string) ($row['document_title'] ?? $row['title']);
        $row['record_type'] = (string) ($row['related_record_type'] ?? 'ERP Record');
        $row['record_no'] = (string) ($row['related_record_no'] ?? '');
        $row['preview_url'] = function_exists('site_url') ? site_url('dms/module-documents/preview/' . $id) : '/dms/module-documents/preview/' . $id;
        $row['download_url'] = function_exists('site_url') ? site_url('dms/module-documents/download/' . $id) : '/dms/module-documents/download/' . $id;
        $absolute = $this->resolveDmsAbsolutePath((string) ($row['file_path'] ?? $row['storage_path'] ?? ''));
        $row['file_exists'] = ($absolute !== '' && is_file($absolute)) ? 1 : 0;
        return $row;
    }

    protected function newDocumentNo($prefix)
    {
        $prefix = preg_replace('/[^A-Z0-9]+/', '', strtoupper((string) $prefix));
        if ($prefix === '') { $prefix = 'DOC'; }
        return 'DMS-' . $prefix . '-' . date('Ymd-His') . '-' . strtoupper(substr(md5(uniqid('', true)), 0, 4));
    }

    protected function normalizeModuleName($module)
    {
        $module = trim((string) $module);
        $lower = strtolower($module);
        $map = array(
            'hr' => 'HRMS', 'hrms' => 'HRMS', 'human resources' => 'HRMS',
            'finance' => 'Finance', 'accounts' => 'Finance', 'accounting' => 'Finance',
            'procurement' => 'Procurement', 'purchase' => 'Procurement',
            'inventory' => 'Inventory', 'warehouse' => 'Inventory',
            'asset' => 'AMSERP', 'assets' => 'AMSERP', 'asset management' => 'AMSERP', 'amserp' => 'AMSERP',
            'admin' => 'Admin', 'administration' => 'Admin',
            'legal' => 'Legal', 'company' => 'Company', 'company general' => 'Company', 'general' => 'Company',
            'it' => 'IT', 'information technology' => 'IT', 'infra' => 'IT', 'infrastructure' => 'IT',
        );
        return isset($map[$lower]) ? $map[$lower] : $module;
    }

    protected function extensionFromMime($mime, $fallbackName)
    {
        $mime = strtolower(trim((string) $mime));
        $map = array('application/pdf' => 'pdf', 'application/msword' => 'doc', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx', 'application/vnd.ms-excel' => 'xls', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx', 'text/html' => 'html', 'text/plain' => 'txt', 'image/jpeg' => 'jpg', 'image/png' => 'png');
        if (isset($map[$mime])) { return $map[$mime]; }
        $ext = strtolower(pathinfo((string) $fallbackName, PATHINFO_EXTENSION));
        return $ext !== '' ? $ext : 'pdf';
    }

    protected function detectMimeType($absolute)
    {
        if (function_exists('finfo_open') && is_file($absolute)) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = finfo_file($finfo, $absolute);
                finfo_close($finfo);
                if (is_string($mime) && $mime !== '') { return $mime; }
            }
        }
        $ext = strtolower(pathinfo((string) $absolute, PATHINFO_EXTENSION));
        $map = array('pdf' => 'application/pdf', 'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'xls' => 'application/vnd.ms-excel', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'html' => 'text/html', 'txt' => 'text/plain', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png');
        return isset($map[$ext]) ? $map[$ext] : 'application/octet-stream';
    }

    protected function isBlockedExtension($extension)
    {
        $extension = strtolower(trim((string) $extension, '.'));
        return in_array($extension, array('php', 'php3', 'php4', 'php5', 'phtml', 'exe', 'bat', 'cmd', 'sh', 'js', 'jar', 'msi', 'com', 'scr'), true);
    }

    protected function hasColumn($table, $column)
    {
        return $this->tableHasColumn($table, $column);
    }
}
