<?php

namespace App\Models\Dms;

/**
 * DMS Upload & Capture data provider.
 * PHP 7.4.33 compatible.
 */
class UploadDocumentsModel extends DmsBaseModel
{
    /**
     * @return array
     */
    public function getUploadBootstrap()
    {
        $fileRules = $this->getUploadFileRules();
        $companyDocuments = $this->getCompanyDocumentBootstrap();

        return array(
            'modules' => $this->dmsModules(),
            'statuses' => $this->dmsStatuses(),
            'document_types' => $this->getDocumentTypeCatalog(),
            'allowed_extensions' => isset($fileRules['allowed_extensions']) ? $fileRules['allowed_extensions'] : array('pdf', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg'),
            'max_file_size_mb' => (int) ($fileRules['max_file_size_mb'] ?? 25),
            'file_rules' => $fileRules,
            'ai_settings' => $this->getAiSettingsConfig(),
            'health' => $this->getDmsHealthStatus(),
            'classification_levels' => array('Public', 'Internal', 'Confidential', 'Restricted'),
            'current_user' => array(
                'id' => $this->currentUserId(),
                'name' => $this->currentUserName(),
            ),
            'linked_modules' => array(
                array('module' => 'Finance', 'record_types' => array('Invoice', 'Voucher', 'Journal Entry')),
                array('module' => 'Procurement', 'record_types' => array('Purchase Order', 'Vendor', 'RFQ')),
                array('module' => 'HRMS', 'record_types' => array('Employee', 'Leave Request', 'Policy')),
                array('module' => 'Sales', 'record_types' => array('Quotation', 'Sales Order', 'Customer')),
                array('module' => 'Inventory', 'record_types' => array('GRN', 'Stock Transfer', 'Item')),
                array('module' => 'Assets', 'record_types' => array('Asset Register', 'Depreciation', 'Warranty')),
                array('module' => 'Legal', 'record_types' => array('Contract', 'NDA', 'Compliance')),
                array('module' => 'Admin', 'record_types' => array('Notice', 'Circular', 'General')),
            ),
            'document_templates' => $this->getGenerationTemplateCatalog(),
            'erp_positioning' => 'Upload, approve, sign, share, and track every ERP document from one place.',
            'ai_note' => 'AI suggestions require human review before saving.',
            'document_type_catalog' => $this->getDocumentTypeCatalog(),
            'lifecycle' => $this->getLifecycleBootstrap(),
            'document_scopes' => $this->getLifecycleBootstrap()['document_scopes'],
            'source_types' => $this->getLifecycleBootstrap()['source_types'],
            'lifecycle_statuses' => $this->getLifecycleBootstrap()['lifecycle_statuses'],
            'security_levels' => $this->getLifecycleBootstrap()['security_levels'],
            'retention_statuses' => $this->getLifecycleBootstrap()['retention_statuses'],
            'company_documents' => $companyDocuments,
            'company_document_types' => $companyDocuments['types'],
            'company_document_categories' => $companyDocuments['categories'],
            'company_compliance_areas' => $companyDocuments['compliance_areas'],
            'company_renewal_statuses' => $companyDocuments['renewal_statuses'],
            'ocr' => class_exists('\\App\\Models\\Dms\\DmsOcrModel') ? (new \App\Models\Dms\DmsOcrModel())->getOcrBootstrap() : array(),
            'ocr_providers' => class_exists('\\App\\Models\\Dms\\DmsOcrModel') ? (new \App\Models\Dms\DmsOcrModel())->getOcrProviders() : array(),
            'ingestion' => class_exists('\\App\\Models\\Dms\\DmsIngestionModel') ? (new \App\Models\Dms\DmsIngestionModel())->getBootstrap() : array(),
            'intake_channels' => class_exists('\\App\\Models\\Dms\\DmsIngestionModel') ? (new \App\Models\Dms\DmsIngestionModel())->getChannels() : array(),
            'confidential_policies' => array(
                array('value' => 'confidential_standard', 'label' => 'Confidential Standard'),
                array('value' => 'restricted_explicit_only', 'label' => 'Restricted — Explicit Permission Only'),
                array('value' => 'board_legal_restricted', 'label' => 'Board / Legal Restricted'),
            ),
        );
    }

    /**
     * @param string $documentType
     * @return array
     */
    public function getMetadataFields($documentType)
    {
        $documentType = trim((string) $documentType);

        if ($documentType !== '' && $this->tableExists('dms_metadata_fields') && !$this->isTableEmpty('dms_metadata_fields')) {
            try {
                $rows = $this->dmsDb()->table('dms_metadata_fields')
                    ->where('document_type', $documentType)
                    ->where('status', 'Active')
                    ->orderBy('sort_order', 'ASC')
                    ->get()
                    ->getResultArray();

                if (!empty($rows)) {
                    return array('source' => 'database', 'document_type' => $documentType, 'fields' => $rows);
                }
            } catch (\Throwable $e) {
                log_message('error', 'UploadDocumentsModel::getMetadataFields failed: ' . $e->getMessage());
            }
        }

        $schema = $this->getMetadataFieldSchema($documentType);
        $fields = array();
        foreach ($schema as $i => $def) {
            $fields[] = array_merge($def, array('sort_order' => $i + 1, 'is_required' => 1, 'status' => 'Active'));
        }

        return array(
            'source' => $schema ? 'schema' : 'mock',
            'document_type' => $documentType,
            'fields' => $fields,
        );
    }

    /**
     * @param string $fileName
     * @return string
     */
    public function detectDocumentTypeFromFileName($fileName)
    {
        $classification = $this->classifyDocumentFromFileName($fileName);
        return (string) ($classification['document_type'] ?? 'Policy Document');
    }

    /**
     * @param string $fileName
     * @param string $documentType
     * @return array
     */
    public function extractMockMetadata($fileName, $documentType)
    {
        $documentType = trim((string) $documentType);
        if ($documentType === '') {
            $documentType = $this->detectDocumentTypeFromFileName($fileName);
        }

        return array(
            'source' => 'rule_engine',
            'document_type' => $documentType,
            'extracted_fields' => $this->mockExtractedFieldValues($documentType, $fileName),
        );
    }

    /**
     * @param array $data
     * @return array
     */
    public function saveAiExtraction(array $data)
    {
        $fileName = trim((string) ($data['file_name'] ?? ''));
        if ($fileName === '') {
            return array('success' => false, 'message' => 'File name is required.');
        }

        $suggestions = isset($data['suggestions']) && is_array($data['suggestions']) ? $data['suggestions'] : array();
        $now = $this->nowDateTime();

        if (!$this->tableExists('dms_ai_extractions')) {
            return array(
                'success' => true,
                'message' => 'AI extraction recorded (demo mode).',
                'extraction_id' => rand(100, 999),
                'mock' => true,
            );
        }

        try {
            $insert = array(
                'document_id' => !empty($data['document_id']) ? (int) $data['document_id'] : null,
                'file_name' => $fileName,
                'detected_document_type' => (string) ($suggestions['document_type'] ?? $data['document_type'] ?? ''),
                'detected_module' => (string) ($suggestions['module_name'] ?? $data['module_name'] ?? ''),
                'confidence_score' => (float) ($suggestions['overall_confidence'] ?? $data['confidence_score'] ?? 0),
                'extracted_json' => json_encode($suggestions),
                'suggestions_json' => json_encode($suggestions),
                'review_status' => 'pending_review',
                'created_at' => $now,
                'updated_at' => $now,
            );

            $this->dmsDb()->table('dms_ai_extractions')->insert($insert);
            $id = (int) $this->dmsDb()->insertID();

            return array('success' => true, 'message' => 'AI extraction saved.', 'extraction_id' => $id);
        } catch (\Throwable $e) {
            log_message('error', 'UploadDocumentsModel::saveAiExtraction failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to save AI extraction.');
        }
    }

    /**
     * @param int   $documentId
     * @param array $metadata
     * @return array
     */
    public function saveDocumentMetadataFields($documentId, array $metadata)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'Valid document ID is required.');
        }

        $fields = isset($metadata['fields']) && is_array($metadata['fields']) ? $metadata['fields'] : $metadata;
        $now = $this->nowDateTime();

        if (!$this->tableExists('dms_document_metadata')) {
            return array('success' => true, 'message' => 'Metadata saved (demo mode).', 'mock' => true);
        }

        try {
            $db = $this->dmsDb();
            $saved = 0;

            foreach ($fields as $field) {
                if (!is_array($field) || empty($field['field_key'])) {
                    continue;
                }

                $row = array(
                    'document_id' => $documentId,
                    'field_key' => (string) $field['field_key'],
                    'field_label' => (string) ($field['field_label'] ?? $field['field_key']),
                    'field_value' => (string) ($field['field_value'] ?? $field['suggested_value'] ?? $field['value'] ?? ''),
                    'field_type' => (string) ($field['field_type'] ?? 'text'),
                    'source' => (string) ($field['source'] ?? 'manual'),
                    'confidence_score' => isset($field['confidence_score']) ? (float) $field['confidence_score'] : null,
                    'is_ai_suggested' => !empty($field['is_ai_suggested']) ? 1 : 0,
                    'is_user_confirmed' => !empty($field['is_user_confirmed']) ? 1 : 1,
                    'updated_at' => $now,
                );

                $existing = $db->table('dms_document_metadata')
                    ->where('document_id', $documentId)
                    ->where('field_key', $row['field_key'])
                    ->get()
                    ->getRowArray();

                if (!empty($existing)) {
                    $db->table('dms_document_metadata')->where('id', (int) $existing['id'])->update($row);
                } else {
                    $row['created_at'] = $now;
                    $db->table('dms_document_metadata')->insert($row);
                }
                $saved++;
            }

            if ($this->tableExists('dms_documents')) {
                $db->table('dms_documents')->where('id', $documentId)->update(array(
                    'metadata_review_status' => (string) ($metadata['review_status'] ?? 'reviewed'),
                    'updated_at' => $now,
                ));
            }

            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => 'metadata_updated',
                'description' => 'Document metadata fields saved (' . $saved . ' fields)',
            ));

            return array('success' => true, 'message' => 'Metadata fields saved.', 'saved_count' => $saved);
        } catch (\Throwable $e) {
            log_message('error', 'UploadDocumentsModel::saveDocumentMetadataFields failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to save metadata fields.');
        }
    }

    /**
     * @param int   $documentId
     * @param array $suggestions
     * @return array
     */
    public function applyAiSuggestions($documentId, array $suggestions)
    {
        $documentId = (int) $documentId;
        $now = $this->nowDateTime();

        $core = isset($suggestions['suggestions']) ? $suggestions['suggestions'] : $suggestions;
        $extracted = isset($suggestions['extracted_fields']) ? $suggestions['extracted_fields'] : array();

        if ($documentId <= 0 && !$this->tableExists('dms_documents')) {
            return array(
                'success' => true,
                'message' => 'Suggestions applied (demo mode — no document ID).',
                'applied' => $core,
                'mock' => true,
            );
        }

        try {
            if ($documentId > 0 && $this->tableExists('dms_documents')) {
                $update = array('updated_at' => $now, 'metadata_review_status' => 'applied');
                if (!empty($core['document_type'])) {
                    $update['document_type'] = (string) $core['document_type'];
                    $update['ai_detected_type'] = (string) $core['document_type'];
                }
                if (!empty($core['module_name'])) {
                    $update['module_name'] = (string) $core['module_name'];
                }
                if (!empty($core['linked_record_no']) || !empty($core['linked_record_id'])) {
                    $update['related_record_no'] = (string) ($core['linked_record_no'] ?? $core['linked_record_id']);
                }
                if (!empty($core['classification']) || !empty($core['confidentiality'])) {
                    $update['confidentiality'] = (string) ($core['classification'] ?? $core['confidentiality']);
                }
                if (!empty($core['smart_next_action'])) {
                    $update['smart_next_action'] = (string) $core['smart_next_action'];
                }
                if (!empty($suggestions['overall_confidence'])) {
                    $update['ai_confidence_score'] = (float) $suggestions['overall_confidence'];
                }
                $this->dmsDb()->table('dms_documents')->where('id', $documentId)->update($update);
            }

            $fieldsToSave = array();
            foreach ($extracted as $field) {
                if (!is_array($field)) {
                    continue;
                }
                $fieldsToSave[] = array_merge($field, array(
                    'field_value' => (string) ($field['suggested_value'] ?? $field['field_value'] ?? ''),
                    'is_user_confirmed' => 1,
                    'source' => (string) ($field['source'] ?? 'ai_suggestion'),
                ));
            }

            if ($documentId > 0 && !empty($fieldsToSave)) {
                $this->saveDocumentMetadataFields($documentId, array(
                    'fields' => $fieldsToSave,
                    'review_status' => 'applied',
                ));
            }

            if ($this->tableExists('dms_ai_extractions') && $documentId > 0) {
                $this->dmsDb()->table('dms_ai_extractions')
                    ->where('document_id', $documentId)
                    ->update(array(
                        'review_status' => 'applied',
                        'reviewed_by' => $this->currentUserId(),
                        'reviewed_at' => $now,
                        'updated_at' => $now,
                    ));
            }

            $this->writeAuditLog(array(
                'document_id' => $documentId > 0 ? $documentId : null,
                'action' => 'ai_suggestions_applied',
                'description' => 'User applied AI metadata suggestions after review',
            ));

            $confidence = (float) ($suggestions['overall_confidence'] ?? 0);
            $notify = $this;
            if ($confidence > 0 && $confidence < 75) {
                $notify->notifyWorkflowEvent('low_confidence_ai', array(
                    'document_id' => $documentId,
                    'title' => 'Low confidence AI metadata',
                    'message' => 'Applied suggestions had ' . round($confidence) . '% confidence — please verify fields.',
                    'action_url' => 'dms#document-vault',
                ));
            } else {
                $notify->notifyWorkflowEvent('metadata_review_required', array(
                    'document_id' => $documentId,
                    'title' => 'Metadata review completed',
                    'message' => 'AI suggestions were applied and metadata updated.',
                    'action_url' => 'dms#document-vault',
                ));
            }

            return array(
                'success' => true,
                'message' => 'AI suggestions applied. Document metadata updated.',
                'document_id' => $documentId,
            );
        } catch (\Throwable $e) {
            log_message('error', 'UploadDocumentsModel::applyAiSuggestions failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to apply AI suggestions.');
        }
    }

    /**
     * @param string      $fileName
     * @param string|null $moduleName
     * @return array
     */
    public function getSmartMetadataSuggestions($fileName, $moduleName = null)
    {
        $fileName = trim((string) $fileName);
        $moduleName = $moduleName !== null ? trim((string) $moduleName) : '';

        if ($fileName === '') {
            return array('success' => false, 'message' => 'File name is required.');
        }

        $aiConfig = $this->getAiSettingsConfig();
        if (isset($aiConfig['enable_smart_metadata']) && $aiConfig['enable_smart_metadata'] === false) {
            return array(
                'success' => false,
                'message' => 'Smart metadata suggestions are disabled in settings.',
                'disabled' => true,
            );
        }

        $classification = $this->classifyDocumentFromFileName($fileName, $moduleName !== '' ? $moduleName : null);
        $documentType = (string) $classification['document_type'];
        $detectedModule = (string) $classification['module_name'];

        $dbRule = $this->matchDbAiRule($fileName, $documentType);
        if ($dbRule !== null) {
            $classification = array_merge($classification, $dbRule);
        }

        $extractedFields = $this->mockExtractedFieldValues($documentType, $fileName);
        if (!empty($aiConfig['enable_ocr_placeholder'])) {
            $extractedFields = array_merge($extractedFields, $this->mockOcrPlaceholderFields($documentType, $fileName));
        }
        $smartAction = $this->defaultSmartNextActionForType($documentType);

        $approvalRequired = in_array($documentType, array('Vendor Invoice', 'Offer Letter', 'Purchase Order', 'Customer Contract'), true) ? 'Yes' : 'No';
        $esignRequired = in_array($documentType, array('Offer Letter', 'Appointment Letter', 'Customer Contract'), true) ? 'Yes' : 'No';
        $confidentiality = in_array($documentType, array('Vendor Invoice', 'Customer Contract', 'Salary Slip'), true) ? 'Confidential' : 'Internal';

        $linkedRecord = (string) ($classification['linked_record_no'] ?? '');
        if ($linkedRecord === '' && $documentType === 'Vendor Invoice') {
            $linkedRecord = 'PO-2026-0008';
        }

        $suggestionItems = array(
            array('key' => 'document_type', 'label' => 'Document Type', 'value' => $documentType, 'confidence' => (float) ($classification['confidence'] ?? 94)),
            array('key' => 'module_name', 'label' => 'Module', 'value' => $detectedModule, 'confidence' => max(80, (float) ($classification['confidence'] ?? 91) - 3)),
            array('key' => 'linked_record_no', 'label' => 'Linked Record', 'value' => $linkedRecord, 'confidence' => 84),
            array('key' => 'smart_next_action', 'label' => 'Smart Next Action', 'value' => $smartAction, 'confidence' => 96),
            array('key' => 'approval_required', 'label' => 'Approval Required', 'value' => $approvalRequired, 'confidence' => 90),
            array('key' => 'esign_required', 'label' => 'E-Sign Required', 'value' => $esignRequired, 'confidence' => 88),
            array('key' => 'confidentiality', 'label' => 'Confidentiality', 'value' => $confidentiality, 'confidence' => 85),
        );

        $overallConfidence = (float) ($classification['confidence'] ?? 92);
        if (!empty($extractedFields)) {
            $sum = 0;
            foreach ($extractedFields as $f) {
                $sum += (float) ($f['confidence_score'] ?? 0);
            }
            $overallConfidence = round($sum / count($extractedFields), 2);
        }

        $payload = array(
            'source' => 'rule_engine',
            'file_name' => $fileName,
            'requires_human_review' => !empty($aiConfig['require_human_review']),
            'auto_apply_allowed' => !empty($aiConfig['auto_apply_high_confidence']),
            'overall_confidence' => $overallConfidence,
            'detected_document_type' => $documentType,
            'detected_module' => $detectedModule,
            'suggestion_items' => $suggestionItems,
            'extracted_fields' => $extractedFields,
            'suggestions' => array(
                'title' => preg_replace('/\.[^.]+$/', '', $fileName),
                'document_type' => $documentType,
                'module_name' => $detectedModule,
                'classification' => $confidentiality,
                'confidentiality' => $confidentiality,
                'linked_record_id' => $linkedRecord,
                'linked_record_no' => $linkedRecord,
                'linked_record_label' => $linkedRecord,
                'approval_required' => $approvalRequired,
                'esign_required' => $esignRequired,
                'smart_next_action' => $smartAction,
                'confidence' => $overallConfidence / 100,
            ),
            'smart_next_action' => array(
                'label' => $smartAction,
                'description' => $documentType . ' detected — recommended next step based on metadata.',
                'confidence' => 96,
            ),
        );

        $this->saveAiExtraction(array(
            'file_name' => $fileName,
            'suggestions' => $payload,
            'document_type' => $documentType,
            'module_name' => $detectedModule,
            'confidence_score' => $overallConfidence,
        ));

        if ($overallConfidence < 75) {
            $notify = $this;
            $notify->notifyWorkflowEvent('low_confidence_ai', array(
                'title' => 'Low confidence AI suggestion',
                'message' => $fileName . ' classified as ' . $documentType . ' with ' . round($overallConfidence) . '% confidence.',
                'action_url' => 'dms#upload-documents',
            ));
        }

        return $payload;
    }

    /**
     * @param string $fileName
     * @param string $documentType
     * @return array|null
     */
    private function matchDbAiRule($fileName, $documentType)
    {
        if (!$this->tableExists('dms_ai_rules') || $this->isTableEmpty('dms_ai_rules')) {
            return null;
        }

        try {
            $lower = strtolower($fileName);
            $rows = $this->dmsDb()->table('dms_ai_rules')
                ->where('status', 'Active')
                ->groupStart()
                    ->where('document_type', $documentType)
                    ->orWhere('document_type', null)
                ->groupEnd()
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $keywords = array_map('trim', explode(',', (string) ($row['match_keywords'] ?? '')));
                foreach ($keywords as $kw) {
                    if ($kw !== '' && strpos($lower, strtolower($kw)) !== false) {
                        $meta = json_decode((string) ($row['suggested_metadata_json'] ?? '{}'), true);
                        return array(
                            'smart_next_action' => (string) ($row['suggested_next_action'] ?? ''),
                            'confidence' => (float) ($row['confidence_score'] ?? 90),
                            'rule_metadata' => is_array($meta) ? $meta : array(),
                        );
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'UploadDocumentsModel::matchDbAiRule failed: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * @return array
     */
    public function getDocumentTemplates()
    {
        return array(
            'source' => $this->tableExists('dms_templates') ? 'database' : 'catalog',
            'templates' => $this->getGenerationTemplateCatalog(),
            'note' => 'DMS fills templates from ERP module data only. Business values are calculated by the source ERP module.',
        );
    }

    /**
     * Step 17: database-backed template catalog with safe fallback.
     *
     * @return array
     */
    protected function getGenerationTemplateCatalog()
    {
        if ($this->tableExists('dms_templates')) {
            try {
                $rows = $this->dmsDb()->table('dms_templates')
                    ->where('status !=', 'archived')
                    ->orderBy($this->tableHasColumn('dms_templates', 'updated_at') ? 'updated_at' : 'id', 'DESC')
                    ->limit(200)
                    ->get()->getResultArray();
                if (!empty($rows)) {
                    $out = array();
                    foreach ($rows as $row) {
                        $out[] = array(
                            'id' => (int) ($row['id'] ?? 0),
                            'key' => (string) ($row['template_key'] ?? ''),
                            'name' => (string) ($row['template_name'] ?? 'Template'),
                            'module' => (string) ($row['module_name'] ?? 'DMS'),
                            'record_type' => (string) ($row['record_type'] ?? $row['document_type'] ?? 'Record'),
                            'document_type' => (string) ($row['document_type'] ?? 'General'),
                            'erp_source' => (string) ($row['source_module'] ?? $row['module_name'] ?? 'DMS') . ' source data',
                            'status' => (string) ($row['status'] ?? 'draft'),
                            'version_no' => (string) ($row['template_version_no'] ?? '1.0'),
                            'requires_approval' => !empty($row['requires_approval']),
                            'requires_esign' => !empty($row['requires_esign']),
                            'template_body' => (string) ($row['template_body'] ?? ''),
                            'preview_css' => (string) ($row['preview_css'] ?? ''),
                            'header_html' => (string) ($row['header_html'] ?? ''),
                            'footer_html' => (string) ($row['footer_html'] ?? ''),
                            'watermark_text' => (string) ($row['watermark_text'] ?? 'DRAFT'),
                        );
                    }
                    return $out;
                }
            } catch (\Throwable $e) {
                log_message('warning', 'UploadDocumentsModel DB template catalog failed: ' . $e->getMessage());
            }
        }
        return $this->getDocumentTemplateCatalog();
    }

    /**
     * @param string $templateKey
     * @return array
     */
    protected function getDbTemplateDefinition($templateKey)
    {
        $templateKey = trim((string) $templateKey);
        if ($templateKey === '' || !$this->tableExists('dms_templates')) { return array(); }
        try {
            $row = $this->dmsDb()->table('dms_templates')
                ->where('template_key', $templateKey)
                ->get()->getRowArray();
            return $row ?: array();
        } catch (\Throwable $e) { return array(); }
    }

    /**
     * @param string $templateIdOrKey
     * @return string
     */
    public function resolveTemplateKey($templateIdOrKey)
    {
        $value = trim((string) $templateIdOrKey);
        if ($value === '') {
            return '';
        }

        $idMap = array(
            't1' => 'offer_letter',
            't2' => 'appointment_letter',
            't3' => 'purchase_order',
            't4' => 'vendor_agreement',
            't5' => 'sales_quotation',
            't6' => 'invoice_copy',
            't7' => 'payment_voucher',
            't8' => 'asset_handover',
            't9' => 'policy_ack',
        );

        if (isset($idMap[strtolower($value)])) {
            return $idMap[strtolower($value)];
        }

        foreach ($this->getGenerationTemplateCatalog() as $item) {
            if ($item['key'] === $value) {
                return $value;
            }
        }

        return $value;
    }

    /**
     * @param string $templateKey
     * @param string $moduleName
     * @param string $recordId
     * @return array
     */
    public function getTemplatePreviewHtml($templateKey, $moduleName = '', $recordId = '', array $manualFields = array())
    {
        $templateKey = $this->resolveTemplateKey($templateKey);
        $preview = $this->previewTemplateGeneration($templateKey, $moduleName, $recordId, $manualFields);
        if (empty($preview['success'])) {
            return $preview;
        }

        $previewData = isset($preview['preview']) ? $preview['preview'] : array();
        $fields = isset($previewData['fields_filled_from_erp']) ? $previewData['fields_filled_from_erp'] : array();
        $html = $this->renderTemplateHtml($templateKey, $fields, $preview);

        return array(
            'success' => true,
            'template_key' => $templateKey,
            'template_version_no' => (string) ($preview['template']['version_no'] ?? '1.0'),
            'preview_status' => 'ready',
            'preview_mode' => 'iframe',
            'mime_type' => 'text/html',
            'output_format' => 'HTML Preview',
            'html' => $html,
            'preview' => $previewData,
            'fields' => $fields,
            'template' => isset($preview['template']) ? $preview['template'] : array(),
        );
    }

    /**
     * @param string $templateKey
     * @param array  $fields
     * @param array  $preview
     * @return string
     */
    public function renderTemplateHtml($templateKey, array $fields, array $preview = array())
    {
        $templateKey = strtolower($this->resolveTemplateKey($templateKey));
        $templateName = (string) ($preview['template']['name'] ?? 'Generated Document');
        $title = (string) ($preview['preview']['title'] ?? $templateName);
        $company = (string) ($fields['company_name'] ?? 'Company');
        $documentNo = (string) ($fields['record_no'] ?? ($preview['preview']['related_record_no'] ?? 'DRAFT'));
        $moduleName = (string) ($preview['preview']['module_name'] ?? ($fields['module_name'] ?? 'DMS'));
        $recordType = (string) ($preview['preview']['related_record_type'] ?? ($fields['record_type'] ?? 'Record'));

        $dbTemplate = $this->getDbTemplateDefinition($templateKey);
        if (!empty($dbTemplate['template_body'])) {
            $body = $this->mergeTemplatePlaceholders((string) $dbTemplate['template_body'], $fields);
            return $this->renderGeneratedTemplateShell(
                $title,
                (string) ($dbTemplate['template_name'] ?? $templateName),
                $company,
                $documentNo,
                $moduleName,
                $recordType,
                $body,
                $fields,
                (string) ($dbTemplate['preview_css'] ?? ''),
                (string) ($dbTemplate['header_html'] ?? ''),
                (string) ($dbTemplate['footer_html'] ?? ''),
                (string) ($dbTemplate['watermark_text'] ?? 'DRAFT')
            );
        }

        if (strpos($templateKey, 'offer') !== false) {
            $body = $this->mergeTemplatePlaceholders(
                '<p>Date: {{current_date}}</p>'
                . '<p>Dear <strong>{{employee_name}}</strong>,</p>'
                . '<p>We are pleased to offer you employment with <strong>{{company_name}}</strong> for the position of '
                . '<strong>{{designation}}</strong> in the <strong>{{department}}</strong> department.</p>'
                . '<p>Your employee ID will be <strong>{{employee_id}}</strong> and your expected joining date is '
                . '<strong>{{joining_date}}</strong>. Compensation details will be governed by the approved HRMS salary structure '
                . '(CTC: <strong>{{salary_ctc}}</strong>).</p>'
                . '<p>This offer is subject to verification of submitted documents, policy acceptance, and successful completion of onboarding formalities.</p>'
                . '<p>We look forward to welcoming you to the team.</p>'
                . '<p class="signature-block">Sincerely,<br><strong>{{hr_signatory_name}}</strong><br>Human Resources<br>{{company_name}}</p>',
                $fields
            );
        } elseif (strpos($templateKey, 'appointment') !== false) {
            $body = $this->mergeTemplatePlaceholders(
                '<p>Date: {{current_date}}</p>'
                . '<p>To,<br><strong>{{employee_name}}</strong> ({{employee_id}})</p>'
                . '<p><strong>Subject: Appointment Letter — {{designation}}</strong></p>'
                . '<p>We confirm your appointment as <strong>{{designation}}</strong> in <strong>{{department}}</strong>, effective '
                . '<strong>{{joining_date}}</strong>, as per the approved HRMS joining record.</p>'
                . '<p>Your employment will be governed by company policies, confidentiality obligations, and any terms accepted during onboarding.</p>'
                . '<p class="signature-block">For {{company_name}}<br><strong>{{hr_signatory_name}}</strong><br>Human Resources</p>',
                $fields
            );
        } elseif (strpos($templateKey, 'purchase') !== false || strpos($templateKey, 'po') !== false) {
            $body = $this->mergeTemplatePlaceholders(
                '<p><strong>Purchase Order:</strong> {{po_number}}</p>'
                . '<p><strong>Vendor:</strong> {{vendor_name}}</p>'
                . '<p><strong>Date:</strong> {{current_date}}</p>'
                . '<p>Please supply materials/services as per the approved procurement terms and payment terms: <strong>{{payment_terms}}</strong>.</p>',
                $fields
            );
        } else {
            $body = '<p>This generated document was prepared from ERP/DMS source data. Review and complete approval before publishing.</p>';
        }

        $fieldRows = '';
        foreach ($fields as $key => $value) {
            $fieldRows .= '<tr><th>' . htmlspecialchars($this->humanizeLifecycleKey((string) $key), ENT_QUOTES, 'UTF-8') . '</th><td>'
                . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '</td></tr>';
        }
        if ($fieldRows === '') {
            $fieldRows = '<tr><th>Source</th><td>No ERP fields were available for this preview.</td></tr>';
        }

        return '<!DOCTYPE html><html><head><meta charset="utf-8"><title>'
            . htmlspecialchars($title, ENT_QUOTES, 'UTF-8')
            . '</title><style>'
            . 'html,body{margin:0;padding:0;background:#f4f6f8;color:#172033;font-family:Arial,Helvetica,sans-serif;}'
            . '.page{width:794px;min-height:1123px;margin:24px auto;background:#fff;box-shadow:0 20px 60px rgba(15,23,42,.14);position:relative;box-sizing:border-box;padding:54px 58px 60px;border:1px solid #e7ebf0;}'
            . '.watermark{position:absolute;top:46%;left:50%;transform:translate(-50%,-50%) rotate(-28deg);font-size:72px;letter-spacing:8px;color:rgba(100,116,139,.09);font-weight:700;pointer-events:none;}'
            . '.top{border-bottom:2px solid #172033;padding-bottom:18px;margin-bottom:30px;display:flex;justify-content:space-between;gap:24px;align-items:flex-start;}'
            . '.company{font-size:24px;font-weight:700;letter-spacing:.02em;margin:0 0 6px;}.docname{font-size:13px;color:#64748b;text-transform:uppercase;letter-spacing:.14em;margin:0;}'
            . '.meta{text-align:right;font-size:12px;color:#475569;line-height:1.55;}.title{font-size:21px;margin:0 0 22px;text-align:center;text-transform:uppercase;letter-spacing:.08em;}'
            . '.body{font-size:14px;line-height:1.74;color:#1f2937;}.body p{margin:0 0 14px;}.signature-block{margin-top:34px!important;}'
            . '.fieldbox{margin-top:34px;border:1px solid #d9e2ec;border-radius:8px;overflow:hidden;}.fieldbox h3{font-size:13px;margin:0;padding:10px 12px;background:#f8fafc;border-bottom:1px solid #d9e2ec;color:#334155;}'
            . 'table{width:100%;border-collapse:collapse;font-size:12px;}th,td{padding:9px 12px;border-bottom:1px solid #eef2f6;text-align:left;vertical-align:top;}th{width:32%;background:#fbfdff;color:#64748b;font-weight:600;}td{color:#1f2937;}'
            . '.foot{position:absolute;left:58px;right:58px;bottom:28px;border-top:1px solid #e5e7eb;padding-top:10px;font-size:11px;color:#64748b;display:flex;justify-content:space-between;gap:20px;}'
            . '@media print{body{background:#fff}.page{box-shadow:none;margin:0;width:auto;min-height:100vh;border:0;}}'
            . '</style></head><body><div class="page"><div class="watermark">DRAFT</div><div class="top"><div><h1 class="company">'
            . htmlspecialchars($company, ENT_QUOTES, 'UTF-8')
            . '</h1><p class="docname">' . htmlspecialchars($templateName, ENT_QUOTES, 'UTF-8') . '</p></div><div class="meta">'
            . '<strong>Document:</strong> ' . htmlspecialchars($documentNo, ENT_QUOTES, 'UTF-8') . '<br>'
            . '<strong>Module:</strong> ' . htmlspecialchars($moduleName, ENT_QUOTES, 'UTF-8') . '<br>'
            . '<strong>Record Type:</strong> ' . htmlspecialchars($recordType, ENT_QUOTES, 'UTF-8') . '<br>'
            . '<strong>Status:</strong> Draft Preview</div></div><h2 class="title">'
            . htmlspecialchars($templateName, ENT_QUOTES, 'UTF-8')
            . '</h2><div class="body">' . $body . '</div><div class="fieldbox"><h3>ERP / DMS fields used for generation</h3><table>'
            . $fieldRows
            . '</table></div><div class="foot"><span>Generated by DMS Template Engine</span><span>Review required before publish/e-sign</span></div></div></body></html>';
    }

    /**
     * @param string $content
     * @param array  $fields
     * @return string
     */
    /**
     * Step 17 shared HTML shell for database-authored templates.
     *
     * @return string
     */
    private function renderGeneratedTemplateShell($title, $templateName, $company, $documentNo, $moduleName, $recordType, $body, array $fields, $css = '', $headerHtml = '', $footerHtml = '', $watermarkText = 'DRAFT')
    {
        $fieldRows = '';
        foreach ($fields as $key => $value) {
            $fieldRows .= '<tr><th>' . htmlspecialchars($this->humanizeLifecycleKey((string) $key), ENT_QUOTES, 'UTF-8') . '</th><td>'
                . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '</td></tr>';
        }
        if ($fieldRows === '') { $fieldRows = '<tr><th>Source</th><td>No ERP fields were available for this preview.</td></tr>'; }
        $header = trim((string) $headerHtml) !== '' ? (string) $headerHtml : '<h1 class="company">' . htmlspecialchars((string) $company, ENT_QUOTES, 'UTF-8') . '</h1><p class="docname">' . htmlspecialchars((string) $templateName, ENT_QUOTES, 'UTF-8') . '</p>';
        $footer = trim((string) $footerHtml) !== '' ? (string) $footerHtml : '<span>Generated by DMS Template Engine</span><span>Review required before publish/e-sign</span>';
        return '<!DOCTYPE html><html><head><meta charset="utf-8"><title>'
            . htmlspecialchars((string) $title, ENT_QUOTES, 'UTF-8')
            . '</title><style>'
            . 'html,body{margin:0;padding:0;background:#f4f6f8;color:#172033;font-family:Arial,Helvetica,sans-serif;}'
            . '.page{width:794px;min-height:1123px;margin:24px auto;background:#fff;box-shadow:0 20px 60px rgba(15,23,42,.14);position:relative;box-sizing:border-box;padding:54px 58px 60px;border:1px solid #e7ebf0;}'
            . '.watermark{position:absolute;top:46%;left:50%;transform:translate(-50%,-50%) rotate(-28deg);font-size:72px;letter-spacing:8px;color:rgba(100,116,139,.09);font-weight:700;pointer-events:none;}'
            . '.top{border-bottom:2px solid #172033;padding-bottom:18px;margin-bottom:30px;display:flex;justify-content:space-between;gap:24px;align-items:flex-start;}'
            . '.company{font-size:24px;font-weight:700;letter-spacing:.02em;margin:0 0 6px;}.docname{font-size:13px;color:#64748b;text-transform:uppercase;letter-spacing:.14em;margin:0;}'
            . '.meta{text-align:right;font-size:12px;color:#475569;line-height:1.55;}.title{font-size:21px;margin:0 0 22px;text-align:center;text-transform:uppercase;letter-spacing:.08em;}'
            . '.body{font-size:14px;line-height:1.74;color:#1f2937;}.body p{margin:0 0 14px;}.signature-block{margin-top:34px!important;}'
            . '.fieldbox{margin-top:34px;border:1px solid #d9e2ec;border-radius:8px;overflow:hidden;}.fieldbox h3{font-size:13px;margin:0;padding:10px 12px;background:#f8fafc;border-bottom:1px solid #d9e2ec;color:#334155;}'
            . 'table{width:100%;border-collapse:collapse;font-size:12px;}th,td{padding:9px 12px;border-bottom:1px solid #eef2f6;text-align:left;vertical-align:top;}th{width:32%;background:#fbfdff;color:#64748b;font-weight:600;}td{color:#1f2937;}'
            . '.foot{position:absolute;left:58px;right:58px;bottom:28px;border-top:1px solid #e5e7eb;padding-top:10px;font-size:11px;color:#64748b;display:flex;justify-content:space-between;gap:20px;}'
            . '@media print{body{background:#fff}.page{box-shadow:none;margin:0;width:auto;min-height:100vh;border:0;}}'
            . (string) $css
            . '</style></head><body><div class="page"><div class="watermark">' . htmlspecialchars((string) $watermarkText, ENT_QUOTES, 'UTF-8') . '</div><div class="top"><div>'
            . $header . '</div><div class="meta"><strong>Document:</strong> ' . htmlspecialchars((string) $documentNo, ENT_QUOTES, 'UTF-8') . '<br><strong>Module:</strong> ' . htmlspecialchars((string) $moduleName, ENT_QUOTES, 'UTF-8') . '<br><strong>Record Type:</strong> ' . htmlspecialchars((string) $recordType, ENT_QUOTES, 'UTF-8') . '<br><strong>Status:</strong> Draft Preview</div></div><h2 class="title">'
            . htmlspecialchars((string) $templateName, ENT_QUOTES, 'UTF-8') . '</h2><div class="body">' . $body . '</div><div class="fieldbox"><h3>ERP merge fields</h3><table>' . $fieldRows . '</table></div><div class="foot">' . $footer . '</div></div></body></html>';
    }

    private function normalizeManualTemplateFields(array $fields, $moduleName = '', $recordId = '')
    {
        $out = array();
        foreach ($fields as $key => $value) {
            if (is_array($value) || is_object($value)) { continue; }
            $cleanKey = preg_replace('/[^a-zA-Z0-9_]/', '_', (string) $key);
            if ($cleanKey === '') { continue; }
            $out[$cleanKey] = trim((string) $value);
        }
        if (!isset($out['company_name']) || $out['company_name'] === '') { $out['company_name'] = getenv('DMS_COMPANY_NAME') ?: 'Acme Corp'; }
        if (!isset($out['current_date']) || $out['current_date'] === '') { $out['current_date'] = date('d M Y'); }
        if (!isset($out['offer_date']) || $out['offer_date'] === '') { $out['offer_date'] = $out['current_date']; }
        if (!isset($out['employee_id']) || $out['employee_id'] === '') { $out['employee_id'] = (string) ($out['employee_code'] ?? $recordId); }
        if (!isset($out['record_no']) || $out['record_no'] === '') { $out['record_no'] = (string) ($out['employee_code'] ?? $recordId); }
        if (!isset($out['record_type']) || $out['record_type'] === '') { $out['record_type'] = 'Employee'; }
        if (!isset($out['module_name']) || $out['module_name'] === '') { $out['module_name'] = $moduleName !== '' ? (string) $moduleName : 'HRMS'; }
        if (!isset($out['joining_date_formatted'])) { $out['joining_date_formatted'] = $this->formatTemplateDate((string) ($out['joining_date'] ?? '')); }
        if (!isset($out['offer_valid_until_formatted'])) { $out['offer_valid_until_formatted'] = $this->formatTemplateDate((string) ($out['offer_valid_until'] ?? '')); }
        if (!isset($out['salary_ctc_formatted'])) { $out['salary_ctc_formatted'] = $this->formatTemplateCurrency((string) ($out['salary_ctc'] ?? '')); }
        return $out;
    }

    private function formatTemplateDate($value)
    {
        $value = trim((string) $value);
        if ($value === '') { return ''; }
        $ts = strtotime($value);
        return $ts ? date('d M Y', $ts) : $value;
    }

    private function formatTemplateCurrency($value)
    {
        $value = trim((string) $value);
        if ($value === '') { return ''; }
        $plain = preg_replace('/[^0-9.]/', '', $value);
        if ($plain === '') { return $value; }
        return '₹' . number_format((float) $plain, 0, '.', ',');
    }

    private function mergeTemplatePlaceholders($content, array $fields)
    {
        return preg_replace_callback('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', function ($matches) use ($fields) {
            $key = $matches[1];
            if (isset($fields[$key]) && $fields[$key] !== '') {
                return htmlspecialchars((string) $fields[$key]);
            }

            return htmlspecialchars('{{' . $key . '}}');
        }, (string) $content);
    }

    public function previewTemplateGeneration($templateKey, $moduleName, $recordId, array $manualFields = array())
    {
        $templateKey = $this->resolveTemplateKey($templateKey);
        $moduleName = trim((string) $moduleName);
        $recordId = trim((string) $recordId);

        $template = null;
        foreach ($this->getGenerationTemplateCatalog() as $item) {
            if ($item['key'] === $templateKey) {
                $template = $item;
                break;
            }
        }

        if ($template === null) {
            return array('success' => false, 'message' => 'Template not found.');
        }

        if ($moduleName === '') {
            $moduleName = (string) ($template['module'] ?? '');
        }

        try {
            $templateFields = $this->resolveTemplateFields($template['key'], $recordId, $moduleName);
        } catch (\Throwable $e) {
            log_message('error', 'UploadDocumentsModel::previewTemplateGeneration ERP fields failed: ' . $e->getMessage());
            $templateFields = array();
        }

        if (!empty($manualFields)) {
            $templateFields = array_merge($templateFields, $this->normalizeManualTemplateFields($manualFields, $moduleName, $recordId));
        }

        return array(
            'success' => true,
            'template' => $template,
            'preview' => array(
                'title' => $template['name'] . ' — ' . ($recordId !== '' ? $recordId : 'Draft'),
                'module_name' => $moduleName,
                'related_record_type' => $template['record_type'],
                'related_record_no' => $recordId,
                'erp_source' => $template['erp_source'],
                'output_format' => 'HTML Preview',
                'status' => 'Draft',
                'fields_filled_from_erp' => $templateFields,
            ),
            'next_steps' => array('Save Draft', 'Submit for Approval', 'Send for E-Sign'),
        );
    }

    /**
     * @param array $data
     * @return array
     */
    public function generateFromTemplate(array $data)
    {
        $templateKey = trim((string) ($data['template_key'] ?? ''));
        if ($templateKey === '' && !empty($data['template_id'])) {
            $templateKey = $this->resolveTemplateKey((string) $data['template_id']);
        }
        $module = trim((string) ($data['module_name'] ?? $data['module'] ?? ''));
        $recordId = trim((string) ($data['record_id'] ?? $data['linked_record_id'] ?? ''));

        if ($templateKey === '') {
            return array('success' => false, 'message' => 'Template key is required.');
        }

        $manualFields = array();
        if (isset($data['manual_fields']) && is_array($data['manual_fields'])) {
            $manualFields = $data['manual_fields'];
        }
        foreach (array('company_name','employee_name','employee_code','employee_id','designation','department','joining_date','salary_ctc','work_location','reporting_manager','offer_valid_until','hr_signatory_name') as $manualKey) {
            if (isset($data[$manualKey]) && !isset($manualFields[$manualKey])) {
                $manualFields[$manualKey] = $data[$manualKey];
            }
        }
        if ($recordId === '' && !empty($manualFields['employee_code'])) {
            $recordId = (string) $manualFields['employee_code'];
        }

        if ($recordId === '' && empty($manualFields) && in_array($templateKey, array('offer_letter', 'offer_letter_standard', 'offer_letter_probation', 'offer_letter_fresher', 'appointment_letter', 'appointment_letter_standard'), true)) {
            return array('success' => false, 'message' => 'Select an employee or enter basic HR details before generating this template.');
        }

        $preview = $this->previewTemplateGeneration($templateKey, $module, $recordId, $manualFields);
        if (empty($preview['success'])) {
            return $preview;
        }

        if ($module === '' && !empty($preview['preview']['module_name'])) {
            $module = (string) $preview['preview']['module_name'];
        }

        $previewData = $preview['preview'];
        $save = $this->saveDocumentMetadata(array(
            'title' => (string) ($previewData['title'] ?? 'Generated Document'),
            'module_name' => (string) ($previewData['module_name'] ?? $module),
            'document_type' => (string) ($preview['template']['name'] ?? 'General'),
            'related_record_type' => (string) ($previewData['related_record_type'] ?? ''),
            'linked_module' => (string) ($previewData['module_name'] ?? $module),
            'linked_record_id' => $recordId,
            'linked_record_label' => $recordId,
            'status' => 'Draft',
            'classification' => 'Internal',
            'document_scope' => 'template_generated',
            'source_type' => 'generated_template',
            'lifecycle_status' => 'draft',
            'workflow_status' => 'not_started',
            'approval_status' => !empty($data['send_approval']) ? 'pending' : 'not_required',
            'esign_status' => !empty($data['request_esign']) ? 'pending' : 'not_required',
            'version_status' => 'draft',
            'retention_status' => 'active',
            'security_level' => 'internal',
            'is_generated' => 1,
            'template_key' => $templateKey,
            'tags' => array('generated', 'template', $templateKey),
        ));

        if (empty($save['success'])) {
            return $save;
        }

        $documentId = (int) ($save['document_id'] ?? 0);
        if ($documentId > 0 && $this->tableExists('dms_documents')) {
            try {
                $smartAction = $this->defaultSmartNextActionForType((string) ($preview['template']['name'] ?? ''));
                $safeTitle = strtolower((string) ($previewData['title'] ?? 'generated_document'));
                $safeTitle = preg_replace('/[^a-z0-9._-]+/', '_', $safeTitle);
                $safeTitle = trim((string) $safeTitle, '._-');
                if ($safeTitle === '') {
                    $safeTitle = 'generated_document';
                }
                $fileName = $safeTitle . '.html';
                $filePath = $this->writeGeneratedTemplateFile($documentId, $fileName, $preview, $previewData);
                $fieldsJson = json_encode(isset($previewData['fields_filled_from_erp']) ? $previewData['fields_filled_from_erp'] : array());
                $generatedAt = $this->nowDateTime();

                $absolutePath = $this->resolveDmsAbsolutePath($filePath);
                $templateUpdate = $this->filterExistingColumns('dms_documents', array(
                    'related_record_type' => (string) ($previewData['related_record_type'] ?? ''),
                    'related_record_no' => $recordId,
                    'smart_next_action' => $smartAction,
                    'file_name' => $fileName,
                    'file_path' => $filePath,
                    'preview_path' => $filePath,
                    'generated_html_path' => $filePath,
                    'generated_pdf_path' => null,
                    'generated_preview_status' => 'ready',
                    'generated_preview_format' => 'html',
                    'generated_at' => $generatedAt,
                    'generated_by' => $this->currentUserId(),
                    'generated_fields_json' => $fieldsJson,
                    'template_version_no' => '1.0',
                    'generated_source_record' => $recordId,
                    'file_type' => 'text/html',
                    'mime_type' => 'text/html',
                    'source_type' => 'generated_template',
                    'document_scope' => 'template_generated',
                    'lifecycle_status' => 'draft',
                    'version_status' => 'draft',
                    'is_generated' => 1,
                    'template_key' => $templateKey,
                    'file_size' => ($absolutePath !== '' && is_file($absolutePath)) ? filesize($absolutePath) : 0,
                    'updated_at' => $generatedAt,
                ));
                $this->dmsDb()->table('dms_documents')->where('id', $documentId)->update($templateUpdate);

                $this->persistGeneratedDocumentPreview($documentId, $templateKey, $filePath, $previewData, $generatedAt, $fieldsJson);
                $this->recordTemplateGenerationHistory($documentId, $templateKey, $filePath, $previewData, $generatedAt, $fieldsJson);
                $this->saveGeneratedTemplateMetadataFields($documentId, $previewData);

                if ($this->tableExists('dms_document_versions')) {
                    $this->dmsDb()->table('dms_document_versions')->insert(array(
                        'document_id' => $documentId,
                        'version_no' => '1.0',
                        'file_name' => $fileName,
                        'file_path' => $filePath,
                        'uploaded_by' => $this->currentUserId(),
                        'uploaded_at' => $generatedAt,
                        'change_reason' => 'Generated from ERP template with HTML preview',
                        'is_current' => 1,
                        'status' => 'Active',
                    ));
                }
            } catch (\Throwable $e) {
                log_message('error', 'UploadDocumentsModel::generateFromTemplate update failed: ' . $e->getMessage());
            }
        }

        if ($documentId > 0 && !empty($data['send_approval'])) {
            $workflowResult = $this->startDocumentWorkflow($documentId, 'template_generation', 'Generated document submitted for approval');
            if (!empty($workflowResult['success']) && empty($workflowResult['skipped'])) {
                $notify = $this;
                $notify->notifyWorkflowEvent('approval_requested', array(
                    'document_id' => $documentId,
                    'title' => 'Generated document routed for approval',
                    'message' => 'Generated document routed through workflow: ' . (string) ($workflowResult['workflow_name'] ?? 'Approval Workflow'),
                    'queue_email' => true,
                ));
            }
        }

        $this->writeAuditLog(array(
            'document_id' => $documentId > 0 ? $documentId : null,
            'action' => 'template_generated',
            'module_name' => $module,
            'description' => 'Generated ' . ($preview['template']['name'] ?? 'document') . ' from ERP template',
        ));

        return array(
            'success' => true,
            'message' => 'Document generated from template (draft).',
            'document_id' => $documentId,
            'template_key' => $templateKey,
            'preview' => $previewData,
            'view_url' => $documentId > 0 ? base_url('index.php/dms/document-vault/view/' . $documentId) : '',
            'preview_url' => $documentId > 0 ? base_url('index.php/dms/document-vault/preview/' . $documentId) : '',
            'generated_preview_status' => 'ready',
            'generated_preview_format' => 'html',
            'smart_next_action' => 'Review generated document and submit for approval',
        );
    }

    /**
     * @param string $templateKey
     * @param string $recordId
     * @return array
     */
    /**
     * @param string $templateKey
     * @param string $recordId
     * @param string $moduleName
     * @return array
     */
    private function resolveTemplateFields($templateKey, $recordId, $moduleName = '')
    {
        $result = $this->getTemplateFields($templateKey, $recordId, $moduleName);
        return isset($result['fields_filled_from_erp']) && is_array($result['fields_filled_from_erp'])
            ? $result['fields_filled_from_erp']
            : array();
    }

    /**
     * @deprecated Use resolveTemplateFields()
     * @param string $templateKey
     * @param string $recordId
     * @return array
     */
    private function mockTemplateFields($templateKey, $recordId)
    {
        return $this->resolveTemplateFields($templateKey, $recordId, '');
    }

    /**
     * @param array $data
     * @return array
     */
    protected function normalizeCompanyDocumentUploadPayload(array $data)
    {
        $scope = strtolower(trim((string) ($data['document_scope'] ?? '')));
        if ($scope !== 'company_general') {
            return $data;
        }

        $typeKey = (string) ($data['company_document_type'] ?? $data['document_type'] ?? 'company_document');
        $defaults = $this->resolveCompanyDocumentDefaults($typeKey);
        $meta = $this->companyDocumentMetadataPayload($data);

        $data['document_scope'] = 'company_general';
        $data['module_name'] = 'Company';
        $data['module'] = 'Company';
        $data['company_document_type'] = $meta['company_document_type'];
        $data['company_document_category'] = $meta['company_document_category'];
        $data['compliance_area'] = $meta['compliance_area'];

        if (empty($data['document_type'])) {
            $data['document_type'] = (string) ($meta['company_document_type_label'] ?? $defaults['type_label'] ?? 'Company Document');
        }
        if (empty($data['category'])) {
            $data['category'] = $meta['company_document_category'];
        }
        if (empty($data['department'])) {
            $data['department'] = (string) ($defaults['default_department'] ?? 'Administration');
        }
        if (empty($data['security_level'])) {
            $data['security_level'] = (string) ($defaults['default_security_level'] ?? 'internal');
        }
        if (empty($data['classification']) && empty($data['confidentiality'])) {
            $data['classification'] = $this->humanizeLifecycleKey((string) ($data['security_level'] ?? 'internal'));
        }
        if (empty($data['expiry_date']) && !empty($data['valid_to'])) {
            $data['expiry_date'] = (string) $data['valid_to'];
        }
        if (empty($data['renewal_reminder_days'])) {
            $data['renewal_reminder_days'] = (int) ($defaults['renewal_reminder_days'] ?? 30);
        }
        if (empty($data['criticality'])) {
            $data['criticality'] = (string) ($defaults['criticality'] ?? 'medium');
        }
        if (empty($data['renewal_status'])) {
            $data['renewal_status'] = !empty($data['valid_to']) ? 'not_due' : 'not_applicable';
        }

        $number = trim((string) ($data['company_document_no'] ?? $data['registration_no'] ?? $data['license_no'] ?? $data['policy_no'] ?? $data['external_document_no'] ?? $data['linked_record_id'] ?? ''));
        if ($number !== '') {
            $data['related_record_no'] = $number;
            $data['linked_record_id'] = $number;
            $data['external_document_no'] = $number;
        }
        $data['related_record_type'] = (string) ($meta['company_document_type_label'] ?? $data['document_type'] ?? 'Company Document');
        $data['source_type'] = (string) ($data['source_type'] ?? 'manual_upload');

        return $data;
    }

    /**
     * @param array $data
     * @return array
     */
    public function saveDocumentMetadata(array $data)
    {
        $data = $this->normalizeCompanyDocumentUploadPayload($data);
        $title = trim((string) ($data['title'] ?? ''));
        $module = trim((string) ($data['module_name'] ?? $data['module'] ?? 'Admin'));
        $status = trim((string) ($data['status'] ?? 'Draft'));

        if ($title === '') {
            return array('success' => false, 'message' => 'Document title is required.');
        }

        if (!$this->tableExists('dms_documents')) {
            return array(
                'success' => false,
                'message' => 'DMS database tables are missing. Import database/dms_tables.sql and try again.',
                'status' => 503,
            );
        }

        try {
            $now = $this->nowDateTime();
            $tags = $this->normalizeTags($data['tags'] ?? array());
            $metadata = array('tags' => $tags);
            if (!empty($data['expiry_date'])) {
                $metadata['expiry_date'] = (string) $data['expiry_date'];
            }
            if (!empty($data['description'])) {
                $metadata['description'] = trim((string) $data['description']);
            }
            if (($data['document_scope'] ?? '') === 'company_general') {
                $metadata['company_document'] = $this->companyDocumentMetadataPayload($data);
                $metadata['category'] = (string) ($metadata['company_document']['company_document_category'] ?? $data['category'] ?? 'Company Document');
                if (empty($metadata['expiry_date']) && !empty($metadata['company_document']['valid_to'])) {
                    $metadata['expiry_date'] = (string) $metadata['company_document']['valid_to'];
                }
            }

            $recordNo = trim((string) ($data['linked_record_label'] ?? $data['related_record_no'] ?? $data['linked_record_id'] ?? ''));
            $recordIdInt = null;
            if (!empty($data['linked_record_id']) && ctype_digit((string) $data['linked_record_id'])) {
                $recordIdInt = (int) $data['linked_record_id'];
            } elseif (!empty($data['related_record_id']) && ctype_digit((string) $data['related_record_id'])) {
                $recordIdInt = (int) $data['related_record_id'];
            }

            $dmsContext = $this->currentDmsContext();
            $subjectUserId = (int) ($data['subject_user_id'] ?? $data['factor_user_id'] ?? $data['employee_user_id'] ?? $data['external_user_id'] ?? 0);
            if ($subjectUserId <= 0 && ($data['document_scope'] ?? '') !== 'company_general') { $subjectUserId = $this->currentUserId(); }

            // Prefer cryptographically unique IDs (avoid weak DOC-YYYY-rand collision risk).
            if (empty($data['document_no'])) {
                $data['document_no'] = 'DMS-DOC-' . date('Ymd-His') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            }

            $insert = array(
                'document_no' => (string) $data['document_no'],
                'document_title' => $title,
                'file_name' => (string) ($data['file_name'] ?? $title),
                'module_name' => $module,
                'document_type' => (string) ($data['document_type'] ?? 'General'),
                'status' => in_array($status, $this->dmsStatuses(), true) ? $status : 'Draft',
                'confidentiality' => (string) ($data['classification'] ?? $data['confidentiality'] ?? 'Internal'),
                'related_record_type' => (string) ($data['related_record_type'] ?? $data['linked_module'] ?? $data['document_type'] ?? $module),
                'related_record_id' => $recordIdInt,
                'related_record_no' => $recordNo,
                'owner_user_id' => $this->currentUserId(),
                'owner_name' => $this->currentUserName(),
                'brand_id' => (int) ($data['brand_id'] ?? $dmsContext['brand_id'] ?? 0),
                'branch_id' => (int) ($data['branch_id'] ?? $dmsContext['branch_id'] ?? 0),
                'subject_user_id' => $subjectUserId > 0 ? $subjectUserId : null,
                'subject_user_source' => $subjectUserId > 0 ? 'main_user_api' : null,
                'uploaded_by_user_id' => $this->currentUserId(),
                'uploaded_by_user_source' => 'main_user_api',
                'department_id' => (int) ($data['department_id'] ?? $dmsContext['department_id'] ?? 0),
                'department' => (string) ($data['department'] ?? ''),
                'branch' => (string) ($data['branch'] ?? ''),
                'metadata_json' => json_encode($metadata),
                'created_by' => $this->currentUserId(),
                'created_at' => $now,
                'updated_at' => $now,
            );

            if (($data['document_scope'] ?? '') === 'company_general') {
                $insert = array_merge($insert, $this->prepareCompanyDocumentFields($data));
            }
            $insert = array_merge($insert, $this->prepareIngestionDocumentFields($data));
            $insert = array_merge($insert, $this->prepareLifecycleFieldsForDocument($data, !empty($data['is_generated']) || !empty($data['template_key']) ? 'template' : 'upload'));
            $insert = $this->filterExistingColumns('dms_documents', $insert);

            $db = $this->dmsDb();
            $db->table('dms_documents')->insert($insert);
            $documentId = (int) $db->insertID();

            $this->persistSubmittedMetadataFields($documentId, $data);

            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => 'metadata_saved',
                'module_name' => $module,
                'description' => 'Metadata saved for ' . $title,
                'created_at' => $now,
            ));

            if (($data['document_scope'] ?? '') === 'company_general') {
                $this->writeAuditLog(array(
                    'document_id' => $documentId,
                    'action' => 'company_document_registered',
                    'module_name' => 'Company',
                    'description' => 'Company-wide document registered: ' . $title,
                    'created_at' => $now,
                ));
            }
            $docRow = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray() ?: $insert;
            $this->syncErpAttachmentLink($documentId, $docRow, array_merge($data, array('link_source' => 'metadata_save')));
            if ($this->isConfidentialOrRestrictedDocument($docRow)) {
                $this->writeAuditLog(array(
                    'document_id' => $documentId,
                    'action' => 'confidential_document_registered',
                    'module_name' => $module,
                    'description' => 'Confidential/restricted document registered: ' . $title,
                    'severity' => 'warning',
                    'created_at' => $now,
                ));
                $this->logDocumentSecurityEvent($documentId, 'confidential_document_registered', 'Confidential/restricted document registered', 'warning', 'logged', array(
                    'permission_key' => 'create',
                    'decision' => 'logged',
                    'reason' => (string) ($data['restricted_reason'] ?? ''),
                ));
            }

            return array(
                'success' => true,
                'message' => 'Document metadata saved.',
                'document_id' => $documentId,
            );
        } catch (\Throwable $e) {
            log_message('error', 'UploadDocumentsModel::saveDocumentMetadata failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to save document metadata.');
        }
    }


    /**
     * Prepare Step 10 ingestion fields for dms_documents.
     *
     * @param array $data
     * @return array
     */
    protected function prepareIngestionDocumentFields(array $data)
    {
        $fields = array();
        $hasIntake = !empty($data['intake_channel']) || !empty($data['intake_batch_id']) || !empty($data['intake_item_id']);
        if (!$hasIntake) {
            return array('ingestion_status' => (string) ($data['ingestion_status'] ?? 'manual'));
        }

        $fields['intake_channel'] = (string) ($data['intake_channel'] ?? 'api_upload');
        $fields['intake_batch_id'] = !empty($data['intake_batch_id']) ? (int) $data['intake_batch_id'] : null;
        $fields['intake_item_id'] = !empty($data['intake_item_id']) ? (int) $data['intake_item_id'] : null;
        $fields['intake_source_reference'] = (string) ($data['intake_source_reference'] ?? $data['source_reference'] ?? $data['external_reference'] ?? '');
        $fields['intake_received_at'] = (string) ($data['intake_received_at'] ?? $this->nowDateTime());
        $fields['ingestion_status'] = (string) ($data['ingestion_status'] ?? 'document_created');
        if (!empty($data['ingestion_error_message'])) {
            $fields['ingestion_error_message'] = (string) $data['ingestion_error_message'];
        }

        return $fields;
    }

    /**
     * @param array $data
     * @return array
     */
    public function saveUploadedDocument(array $data)
    {
        if (!empty($data['file']) && is_object($data['file']) && method_exists($data['file'], 'isValid')) {
            $validation = $this->validateUploadFile($data['file']);
            if (empty($validation['success'])) {
                return $validation;
            }

            $file = $data['file'];
            if ($file->isValid() && !$file->hasMoved()) {
                $rules = $this->getUploadFileRules();
                $originalName = (string) $file->getClientName();
                $storedName = !empty($rules['generate_safe_filename'])
                    ? $file->getRandomName()
                    : preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);

                $relativePath = $this->buildDmsStorageRelativePath($data, $storedName);
                $uploadDir = $this->ensureDmsStorageDirectory($relativePath);
                $file->move($uploadDir, $storedName);

                $absolute = $uploadDir . DIRECTORY_SEPARATOR . $storedName;
                $storagePath = $relativePath;
                $fileHash = is_file($absolute) ? hash_file('sha256', $absolute) : (string) ($validation['file_hash'] ?? '');

                $data['file_name'] = !empty($rules['preserve_original_filename']) ? $originalName : $storedName;
                $data['original_file_name'] = $originalName;
                $data['safe_file_name'] = $storedName;
                $data['file_path'] = $storagePath;
                $data['storage_path'] = $storagePath;
                $data['storage_disk'] = 'local';
                $data['file_hash'] = $fileHash;
                $data['file_size'] = (int) $file->getSize();
                $data['mime_type'] = (string) ($validation['mime_type'] ?? $file->getClientMimeType());
                $data['file_type'] = (string) $data['mime_type'];
            }
            unset($data['file']);
        }

        $fileName = trim((string) ($data['file_name'] ?? ''));
        if ($fileName === '') {
            return array('success' => false, 'message' => 'File name is required.');
        }

        $metadata = is_array($data['metadata'] ?? null) ? $data['metadata'] : $data;
        if (empty($metadata['title']) && !empty($metadata['document_title'])) {
            $metadata['title'] = $metadata['document_title'];
        }
        if (empty($metadata['title']) && $fileName !== '') {
            $metadata['title'] = preg_replace('/\.[^.]+$/', '', $fileName);
        }
        $metadata['file_name'] = $fileName;
        $metadata['file_size'] = (string) ($data['file_size'] ?? '');
        $metadata['mime_type'] = (string) ($data['mime_type'] ?? '');
        $metadata['file_path'] = (string) ($data['file_path'] ?? '');
        $metadata['status'] = (string) ($metadata['status'] ?? 'Draft');
        $metadata['send_approval'] = $data['send_approval'] ?? '0';
        $metadata['request_esign'] = $data['request_esign'] ?? '0';

        if (!$this->tableExists('dms_documents')) {
            return array(
                'success' => false,
                'message' => 'DMS database tables are missing. Import database/dms_tables.sql and try again.',
                'status' => 503,
            );
        }

        try {
            $result = $this->saveDocumentMetadata($metadata);
            if (empty($result['success'])) {
                return $result;
            }

            $documentId = (int) ($result['document_id'] ?? 0);
            $now = $this->nowDateTime();

            $db = $this->dmsDb();
            $fileUpdate = $this->filterExistingColumns('dms_documents', array(
                'file_name' => $fileName,
                'file_size' => (int) ($data['file_size'] ?? 0),
                'file_type' => (string) ($data['mime_type'] ?? $data['file_type'] ?? ''),
                'file_path' => (string) ($data['file_path'] ?? ''),
                'file_hash' => (string) ($data['file_hash'] ?? ''),
                'mime_type' => (string) ($data['mime_type'] ?? ''),
                'storage_disk' => (string) ($data['storage_disk'] ?? 'local'),
                'storage_path' => (string) ($data['storage_path'] ?? $data['file_path'] ?? ''),
                'safe_file_name' => (string) ($data['safe_file_name'] ?? ''),
                'original_file_name' => (string) ($data['original_file_name'] ?? $fileName),
                'updated_at' => $now,
            ));
            $db->table('dms_documents')->where('id', $documentId)->update($fileUpdate);

            $versionId = 0;
            if ($this->tableExists('dms_document_versions')) {
                $versionInsert = $this->filterExistingColumns('dms_document_versions', array(
                    'document_id' => $documentId,
                    'version_no' => '1.0',
                    'file_name' => $fileName,
                    'file_path' => (string) ($data['file_path'] ?? ''),
                    'file_size' => (int) ($data['file_size'] ?? 0),
                    'file_hash' => (string) ($data['file_hash'] ?? ''),
                    'mime_type' => (string) ($data['mime_type'] ?? ''),
                    'uploaded_by' => $this->currentUserId(),
                    'uploaded_at' => $now,
                    'change_reason' => 'Initial upload',
                    'is_current' => 1,
                    'status' => 'Active',
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
                $db->table('dms_document_versions')->insert($versionInsert);
                $versionId = (int) $db->insertID();
            }

            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => 'uploaded',
                'description' => 'document uploaded securely',
                'severity' => 'info',
                'created_at' => $now,
            ));

            $notify = $this;
            if (!empty($data['send_approval']) && (string) $data['send_approval'] === '1') {
                $workflowResult = $this->startDocumentWorkflow($documentId, 'upload', 'Document sent for approval after upload');
                if (!empty($workflowResult['success']) && empty($workflowResult['skipped'])) {
                    $notify->notifyWorkflowEvent('approval_requested', array(
                        'document_id' => $documentId,
                        'title' => 'Workflow approval requested',
                        'message' => 'Document routed through workflow: ' . (string) ($workflowResult['workflow_name'] ?? 'Approval Workflow'),
                        'queue_email' => true,
                    ));
                } else {
                    $notify->notifyWorkflowEvent('approval_requested', array(
                        'document_id' => $documentId,
                        'title' => 'Approval requested',
                        'message' => 'Document sent for approval after upload.',
                        'queue_email' => true,
                    ));
                    $insertApproval = array(
                        'document_id' => $documentId,
                        'approval_no' => 'APR-' . date('Y') . '-' . str_pad((string) $documentId, 4, '0', STR_PAD_LEFT),
                        'approval_stage' => 'Review',
                        'approver_name' => 'Approver',
                        'approval_status' => 'Pending Approval',
                        'created_at' => $now,
                        'updated_at' => $now,
                    );
                    if ($this->tableExists('dms_approvals')) {
                        $db->table('dms_approvals')->insert($insertApproval);
                    }
                    $approvalLifecycle = $this->filterExistingColumns('dms_documents', array(
                        'status' => 'In Review',
                        'lifecycle_status' => 'under_review',
                        'workflow_status' => 'in_progress',
                        'approval_status' => 'pending',
                        'updated_at' => $now,
                    ));
                    $db->table('dms_documents')->where('id', $documentId)->update($approvalLifecycle);
                    $this->updateDocumentLifecycleFields($documentId, array(
                        'lifecycle_status' => 'under_review',
                        'workflow_status' => 'in_progress',
                        'approval_status' => 'pending',
                    ), 'Document sent for approval after upload');
                }
            }

            if (!empty($data['request_esign']) && (string) $data['request_esign'] === '1') {
                $notify->notifyWorkflowEvent('signature_requested', array(
                    'document_id' => $documentId,
                    'title' => 'Signature requested',
                    'message' => 'Document sent for e-sign after upload.',
                    'queue_email' => true,
                ));
                if ($this->tableExists('dms_esign_requests')) {
                    $db->table('dms_esign_requests')->insert(array(
                        'document_id' => $documentId,
                        'esign_no' => 'ESG-' . date('Y') . '-' . str_pad((string) $documentId, 4, '0', STR_PAD_LEFT),
                        'esign_status' => 'Pending',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ));
                }
                $esignLifecycle = $this->filterExistingColumns('dms_documents', array(
                    'esign_status' => 'pending',
                    'updated_at' => $now,
                ));
                $db->table('dms_documents')->where('id', $documentId)->update($esignLifecycle);
                $this->updateDocumentLifecycleFields($documentId, array('esign_status' => 'pending'), 'E-sign requested after upload');
            }

            $this->persistSubmittedMetadataFields($documentId, $data);

            $ocrResult = null;
            // OCR runs through the async processing pipeline (not the legacy mock OCR model).
            $requestOcr = !empty($data['request_ocr']) || !empty($data['auto_ocr']) || !empty($metadata['request_ocr']);
            if ($requestOcr) {
                $ocrResult = array(
                    'success' => true,
                    'queued' => true,
                    'ocr_status' => 'queued',
                    'message' => 'OCR queued in the DMS processing pipeline.',
                );
            }

            $docRow = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (!empty($docRow['related_record_no']) && !empty($docRow['module_name'])) {
                $reqSvc = $this;
                $reqSvc->updateRequiredDocumentStatus(array(
                    'module_name' => (string) $docRow['module_name'],
                    'record_type' => (string) ($docRow['related_record_type'] ?? ''),
                    'record_no' => (string) $docRow['related_record_no'],
                    'record_id' => (string) ($docRow['related_record_id'] ?? ''),
                ));
                $this->syncErpAttachmentLink($documentId, $docRow, array_merge($data, array('link_source' => 'upload_center')));
            }

            $processing = null;
            try {
                if (class_exists('\\App\\Services\\Dms\\Processing\\DmsIngestionService') && $versionId > 0) {
                    $ingestion = new \App\Services\Dms\Processing\DmsIngestionService();
                    $userCtx = array(
                        'user_id' => $this->currentUserId(),
                        'brand_id' => (int) ($data['brand_id'] ?? $metadata['brand_id'] ?? 0),
                        'branch_id' => (int) ($data['branch_id'] ?? $metadata['branch_id'] ?? 0),
                        'company_id' => (int) ($data['company_id'] ?? $metadata['company_id'] ?? 0),
                        'department_id' => (int) ($data['department_id'] ?? $metadata['department_id'] ?? 0),
                    );
                    $integrationCtx = array(
                        'source_module' => $data['source_module'] ?? $metadata['source_module'] ?? null,
                        'source_record_type' => $data['source_record_type'] ?? $metadata['source_record_type'] ?? ($metadata['related_record_type'] ?? null),
                        'source_record_id' => $data['source_record_id'] ?? $metadata['source_record_id'] ?? ($metadata['related_record_id'] ?? null),
                        'source_record_no' => $data['source_record_no'] ?? $metadata['source_record_no'] ?? ($metadata['related_record_no'] ?? null),
                        'erp_request_id' => $data['erp_request_id'] ?? $metadata['erp_request_id'] ?? null,
                        'module_exchange_id' => $data['module_exchange_id'] ?? $metadata['module_exchange_id'] ?? null,
                        'source_system' => $data['source_system'] ?? $metadata['source_system'] ?? null,
                        'source_event' => $data['source_event'] ?? $metadata['source_event'] ?? null,
                        'trusted_metadata' => isset($data['trusted_metadata']) && is_array($data['trusted_metadata']) ? $data['trusted_metadata'] : array(),
                        'uploaded_by_user_id' => $this->currentUserId(),
                        'document_type' => $metadata['document_type'] ?? null,
                        'security_level' => $metadata['security_level'] ?? $metadata['confidentiality'] ?? null,
                        'request_ocr' => !empty($requestOcr) ? 1 : 0,
                    );
                    $processing = $ingestion->afterStorageEnqueue($documentId, $versionId, $userCtx, $integrationCtx);
                }
            } catch (\Throwable $e) {
                log_message('error', 'UploadDocumentsModel processing enqueue failed: ' . $e->getMessage());
                $processing = array('success' => false, 'message' => 'Processing queue unavailable.', 'processing_status' => 'failed');
            }

            return array(
                'success' => true,
                'message' => 'Document uploaded successfully.',
                'document_id' => $documentId,
                'version_id' => $versionId,
                'processing_status' => is_array($processing) ? (string) ($processing['processing_status'] ?? 'queued') : 'queued',
                'job_id' => is_array($processing) ? ($processing['job_id'] ?? null) : null,
                'file_name' => $fileName,
                'ocr' => $ocrResult,
                'processing' => $processing,
            );
        } catch (\Throwable $e) {
            log_message('error', 'UploadDocumentsModel::saveUploadedDocument failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to save uploaded document.');
        }
    }

    /**
     * @param string $moduleName
     * @param string $recordId
     * @return array
     */
    public function getLinkedRecordPreview($moduleName, $recordId)
    {
        $moduleName = trim((string) $moduleName);
        $recordId = trim((string) $recordId);

        if ($moduleName === '' || $recordId === '') {
            return array('found' => false, 'message' => 'Module and record ID are required.');
        }

        $erpSummary = $this->buildErpRecordSummary($moduleName, $recordId);
        $recordType = (string) ($erpSummary['record_type'] ?? '');

        if (!$this->isTableEmpty('dms_documents')) {
            try {
                $rows = $this->dmsDb()->table('dms_documents')
                    ->where('module_name', $moduleName)
                    ->where('related_record_no', $recordId)
                    ->orderBy('updated_at', 'DESC')
                    ->limit(5)
                    ->get()
                    ->getResultArray();

                if (!empty($rows)) {
                    $documents = array();
                    $foundTypes = array();
                    foreach ($rows as $row) {
                        $documents[] = array(
                            'id' => (int) ($row['id'] ?? 0),
                            'title' => $this->documentTitle($row),
                            'status' => (string) ($row['status'] ?? 'Draft'),
                            'document_type' => (string) ($row['document_type'] ?? ''),
                        );
                        $docType = (string) ($row['document_type'] ?? '');
                        if ($docType !== '' && !in_array($docType, $foundTypes, true)) {
                            $foundTypes[] = $docType;
                        }
                        if ($recordType === '' && !empty($row['related_record_type'])) {
                            $recordType = (string) $row['related_record_type'];
                        }
                    }
                    $rowContext = array(
                        'module_name' => $moduleName,
                        'related_record_type' => $recordType,
                        'related_record_no' => $recordId,
                    );
                    return array(
                        'found' => true,
                        'source' => 'database',
                        'module' => $moduleName,
                        'record_id' => $recordId,
                        'record_type' => $recordType,
                        'record_label' => $recordId,
                        'record_summary' => $erpSummary,
                        'erp_summary' => $erpSummary,
                        'existing_documents' => $documents,
                        'completeness' => $this->calculateRecordCompleteness($rowContext, $foundTypes),
                        'suggested_document_types' => $this->getRequiredDocumentsForRecord($moduleName, $recordType),
                        'required_checklist' => $this->buildRequiredChecklistPayload($moduleName, $recordType, $recordId),
                    );
                }
            } catch (\Throwable $e) {
                log_message('error', 'UploadDocumentsModel::getLinkedRecordPreview failed: ' . $e->getMessage());
            }
        }

        return array(
            'found' => !empty($erpSummary['found']),
            'source' => (string) ($erpSummary['source'] ?? 'erp'),
            'module' => $moduleName,
            'record_id' => $recordId,
            'record_type' => $recordType !== '' ? $recordType : (string) ($erpSummary['record_type'] ?? ''),
            'record_label' => (string) ($erpSummary['display_label'] ?? $recordId),
            'record_summary' => $erpSummary,
            'erp_summary' => $erpSummary,
            'existing_documents' => array(),
            'completeness' => $this->calculateRecordCompleteness(array(
                'module_name' => $moduleName,
                'related_record_type' => $recordType !== '' ? $recordType : (string) ($erpSummary['record_type'] ?? ''),
                'related_record_no' => $recordId,
            ), array()),
            'suggested_document_types' => $this->getRequiredDocumentsForRecord($moduleName, $recordType !== '' ? $recordType : (string) ($erpSummary['record_type'] ?? '')),
            'required_checklist' => $this->buildRequiredChecklistPayload(
                $moduleName,
                $recordType !== '' ? $recordType : (string) ($erpSummary['record_type'] ?? ''),
                $recordId
            ),
        );
    }

    /**
     * @param string $moduleName
     * @param string $recordType
     * @param string $recordNo
     * @return array
     */
    protected function buildRequiredChecklistPayload($moduleName, $recordType, $recordNo)
    {
        if (!$this->tableExists('dms_required_document_rules') || $recordNo === '') {
            return array('items' => array());
        }

        try {
            $svc = $this;
            return $svc->getRecordDocumentChecklist($moduleName, $recordType, $recordNo);
        } catch (\Throwable $e) {
            return array('items' => array());
        }
    }

    /**
     * @param string $moduleName
     * @param string $recordId
     * @return string
     */
    private function mockRecordSummary($moduleName, $recordId)
    {
        $summaries = array(
            'Finance' => 'Invoice ' . $recordId . ' — Vendor payment due in 15 days',
            'Procurement' => 'Purchase Order ' . $recordId . ' — ABC Ltd, amount ₹2,45,000',
            'Sales' => 'Quotation ' . $recordId . ' — Acme Corp, valid until Jul 15, 2025',
            'HRMS' => 'Policy record ' . $recordId . ' — Employee handbook master',
            'Inventory' => 'GRN ' . $recordId . ' — Received 120 units from ABC Ltd',
        );

        return isset($summaries[$moduleName]) ? $summaries[$moduleName] : 'Record ' . $recordId . ' in ' . $moduleName;
    }

    /**
     * @param string $moduleName
     * @return array
     */
    private function suggestedTypesForModule($moduleName)
    {
        $map = array(
            'Finance' => array('Invoice', 'Receipt', 'Report'),
            'Procurement' => array('Purchase Order', 'Contract', 'GRN'),
            'HRMS' => array('Policy', 'Certificate', 'General'),
            'Sales' => array('Quotation', 'Contract', 'General'),
            'Inventory' => array('GRN', 'General'),
            'Assets' => array('Certificate', 'Report', 'General'),
            'Legal' => array('Contract', 'NDA', 'General'),
            'Admin' => array('General'),
        );

        return isset($map[$moduleName]) ? $map[$moduleName] : array('General');
    }

    /**
     * @param string $moduleName
     * @param string $recordId
     * @return array
     */
    public function getQuickAttachContext($moduleName, $recordId)
    {
        $preview = $this->getLinkedRecordPreview($moduleName, $recordId);
        $recordType = (string) ($preview['record_type'] ?? '');
        $preview['required_documents'] = $this->getRequiredDocumentsForRecord($moduleName, $recordType);
        if (empty($preview['completeness'])) {
            $preview['completeness'] = $this->calculateRecordCompleteness(array(
                'module_name' => $moduleName,
                'related_record_type' => $recordType,
                'related_record_no' => $recordId,
            ), array());
        }
        return $preview;
    }

    /**
     * @param array $data
     * @return array
     */
    public function saveBulkUploadItem(array $data)
    {
        return $this->saveUploadedDocument($data);
    }

    /**
     * @param array $items
     * @return array
     */
    public function processBulkUpload(array $items)
    {
        if (empty($items) || !is_array($items)) {
            return array('success' => false, 'message' => 'No files in bulk upload queue.');
        }

        $results = array();
        $successCount = 0;

        foreach ($items as $index => $item) {
            if (!is_array($item)) {
                continue;
            }
            if (!empty($item['file']) && is_object($item['file'])) {
                /* file object passed from multipart request */
            } elseif (!empty($item['file_name'])) {
                $item['document_title'] = (string) ($item['document_title'] ?? $item['title'] ?? preg_replace('/\.[^.]+$/', '', $item['file_name']));
                $item['title'] = $item['document_title'];
            }
            $item['queue_index'] = $index;
            $item['status'] = (string) ($item['status'] ?? 'Draft');
            $result = $this->saveBulkUploadItem($item);
            $results[] = $result;
            if (!empty($result['success'])) {
                $successCount++;
            }
        }

        return array(
            'success' => $successCount > 0,
            'message' => $successCount . ' of ' . count($items) . ' files uploaded.',
            'uploaded' => $successCount,
            'total' => count($items),
            'results' => $results,
        );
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
     * @param mixed $tags
     * @return array
     */
    private function normalizeTags($tags)
    {
        if (is_array($tags)) {
            return array_values(array_filter(array_map('trim', $tags)));
        }

        if (is_string($tags) && trim($tags) !== '') {
            return array_values(array_filter(array_map('trim', explode(',', $tags))));
        }

        return array();
    }

    /**
     * @param int   $documentId
     * @param array $data
     * @return void
     */
    private function persistSubmittedMetadataFields($documentId, array $data)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) {
            return;
        }

        $fields = array();
        if (!empty($data['metadata_fields']) && is_array($data['metadata_fields'])) {
            $fields = $data['metadata_fields'];
        } elseif (!empty($data['metadata_fields']) && is_string($data['metadata_fields'])) {
            $decoded = json_decode($data['metadata_fields'], true);
            if (is_array($decoded)) {
                $fields = $decoded;
            }
        }

        if (empty($fields) && !empty($data['extracted_fields']) && is_array($data['extracted_fields'])) {
            foreach ($data['extracted_fields'] as $field) {
                if (!is_array($field) || empty($field['field_key'])) {
                    continue;
                }
                $fields[] = array_merge($field, array(
                    'field_value' => (string) ($field['field_value'] ?? $field['suggested_value'] ?? ''),
                    'is_user_confirmed' => 1,
                ));
            }
        }

        if (!empty($fields)) {
            $this->saveDocumentMetadataFields($documentId, array(
                'fields' => $fields,
                'review_status' => 'reviewed',
            ));
        }
    }

    /**
     * @param mixed $file
     * @return array
     */
    public function validateUploadFile($file)
    {
        if (!is_object($file) || !method_exists($file, 'isValid')) {
            return array('success' => false, 'message' => 'Invalid upload file.');
        }

        if (!$file->isValid()) {
            $error = method_exists($file, 'getErrorString') ? $file->getErrorString() : 'Upload failed.';
            return array('success' => false, 'message' => 'Uploaded file is not valid: ' . $error);
        }

        if (method_exists($file, 'hasMoved') && $file->hasMoved()) {
            return array('success' => false, 'message' => 'Upload already processed.');
        }

        $rules = $this->getUploadFileRules();
        $maxMb = (int) ($rules['max_file_size_mb'] ?? 25);
        if ($maxMb < 1) { $maxMb = 1; }
        if ($maxMb > 100) { $maxMb = 100; }
        $maxBytes = $maxMb * 1024 * 1024;
        $size = (int) $file->getSize();
        if ($size <= 0) {
            return array('success' => false, 'message' => 'Uploaded file is empty.');
        }
        if ($size > $maxBytes) {
            return array('success' => false, 'message' => 'File exceeds maximum size of ' . $maxMb . ' MB.');
        }

        $clientName = (string) $file->getClientName();
        if ($clientName === '' || preg_match('/[\\\\\\/]|\\.\\./', $clientName)) {
            return array('success' => false, 'message' => 'Invalid file name.');
        }
        $ext = strtolower(pathinfo($clientName, PATHINFO_EXTENSION));
        // Block double-extension bypasses like invoice.pdf.php
        if (preg_match('/\\.(php|phtml|phar|exe|bat|cmd|sh|js)(\\.|$)/i', $clientName)) {
            return array('success' => false, 'message' => 'Blocked dangerous file name pattern.');
        }
        $allowed = isset($rules['allowed_extensions']) ? $rules['allowed_extensions'] : array();
        $blocked = isset($rules['blocked_extensions']) ? $rules['blocked_extensions'] : array();

        if ($ext === '' || (!empty($allowed) && !in_array($ext, $allowed, true))) {
            return array('success' => false, 'message' => 'File type .' . $ext . ' is not allowed.');
        }
        if (in_array($ext, $blocked, true) || in_array($ext, array('html', 'htm', 'svg', 'xhtml'), true)) {
            return array('success' => false, 'message' => 'Blocked file type .' . $ext . ' for security reasons.');
        }

        $mime = strtolower((string) $file->getClientMimeType());
        $mimeMap = array(
            'pdf' => array('application/pdf'),
            'doc' => array('application/msword'),
            'docx' => array('application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'),
            'xls' => array('application/vnd.ms-excel'),
            'xlsx' => array('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'),
            'ppt' => array('application/vnd.ms-powerpoint'),
            'pptx' => array('application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'),
            'jpg' => array('image/jpeg'),
            'jpeg' => array('image/jpeg'),
            'png' => array('image/png'),
            'txt' => array('text/plain'),
            'csv' => array('text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'),
        );
        if (isset($mimeMap[$ext]) && $mime !== '' && $mime !== 'application/octet-stream') {
            if (!in_array($mime, $mimeMap[$ext], true)) {
                return array('success' => false, 'message' => 'MIME type does not match file extension.');
            }
        }

        if (!empty($rules['duplicate_detection']) && $this->tableExists('dms_documents')) {
            try {
                $exists = $this->dmsDb()->table('dms_documents')
                    ->where('file_name', $clientName)
                    ->where('deleted_at', null)
                    ->countAllResults();
                if ($exists > 0) {
                    return array('success' => false, 'message' => 'A document with this file name already exists.');
                }
            } catch (\Throwable $e) {
                log_message('error', 'UploadDocumentsModel::validateUploadFile duplicate check failed: ' . $e->getMessage());
            }
        }

        $tmpPath = method_exists($file, 'getTempName') ? (string) $file->getTempName() : '';
        $hash = ($tmpPath !== '' && is_file($tmpPath)) ? hash_file('sha256', $tmpPath) : '';

        return array(
            'success' => true,
            'mime_type' => $mime,
            'file_hash' => $hash,
            'extension' => $ext,
            'security_status' => 'validated',
        );
    }

    /**
     * @param int    $documentId
     * @param string $fileName
     * @param array  $preview
     * @param array  $previewData
     * @return string
     */
    /**
     * Step 17 generation history.
     *
     * @return bool
     */
    private function recordTemplateGenerationHistory($documentId, $templateKey, $filePath, array $previewData, $generatedAt, $fieldsJson)
    {
        if (!$this->tableExists('dms_template_generation_history')) { return false; }
        try {
            $template = $this->getDbTemplateDefinition($templateKey);
            $this->dmsDb()->table('dms_template_generation_history')->insert($this->filterExistingColumns('dms_template_generation_history', array(
                'template_id' => isset($template['id']) ? (int) $template['id'] : null,
                'template_key' => (string) $templateKey,
                'template_version_no' => (string) ($template['template_version_no'] ?? '1.0'),
                'document_id' => (int) $documentId,
                'module_name' => (string) ($previewData['module_name'] ?? ''),
                'record_type' => (string) ($previewData['related_record_type'] ?? ''),
                'record_no' => (string) ($previewData['related_record_no'] ?? ''),
                'generated_file_path' => (string) $filePath,
                'generated_by' => $this->currentUserId(),
                'generated_by_name' => $this->currentUserName(),
                'generation_status' => 'generated',
                'merge_status' => 'completed',
                'fields_json' => (string) $fieldsJson,
                'generated_at' => (string) $generatedAt,
            )));
            if (!empty($template['id'])) {
                $this->dmsDb()->table('dms_templates')->where('id', (int) $template['id'])->update($this->filterExistingColumns('dms_templates', array(
                    'last_generated_at' => (string) $generatedAt,
                    'generation_count' => (int) ($template['generation_count'] ?? 0) + 1,
                    'updated_at' => (string) $generatedAt,
                )));
            }
            return true;
        } catch (\Throwable $e) {
            log_message('warning', 'Template generation history failed: ' . $e->getMessage());
            return false;
        }
    }

    private function writeGeneratedTemplateFile($documentId, $fileName, array $preview, array $previewData)
    {
        $baseName = preg_replace('/\.[^.]+$/', '', (string) $fileName);
        $baseName = preg_replace('/[^a-zA-Z0-9._-]/', '_', (string) $baseName);
        $baseName = trim((string) $baseName, '._-');
        if ($baseName === '') {
            $baseName = 'generated_document';
        }
        $storedName = 'gen_' . (int) $documentId . '_' . $baseName . '.html';
        $relativePath = $this->buildDmsStorageRelativePath($previewData + array(
            'module_name' => (string) ($previewData['module_name'] ?? 'DMS'),
            'related_record_type' => (string) ($previewData['related_record_type'] ?? 'template_generated'),
            'related_record_no' => (string) ($previewData['related_record_no'] ?? ''),
        ), $storedName);
        $uploadDir = $this->ensureDmsStorageDirectory($relativePath);
        $absolute = $uploadDir . DIRECTORY_SEPARATOR . $storedName;
        $fields = isset($previewData['fields_filled_from_erp']) ? $previewData['fields_filled_from_erp'] : array();
        $html = $this->renderTemplateHtml((string) ($preview['template']['key'] ?? ''), $fields, $preview);
        file_put_contents($absolute, $html);

        return $relativePath;
    }

    /**
     * @param int    $documentId
     * @param string $templateKey
     * @param string $htmlPath
     * @param array  $previewData
     * @param string $generatedAt
     * @param string $fieldsJson
     * @return void
     */
    private function persistGeneratedDocumentPreview($documentId, $templateKey, $htmlPath, array $previewData, $generatedAt, $fieldsJson)
    {
        if (!$this->tableExists('dms_generated_document_previews')) {
            return;
        }

        try {
            $row = array(
                'document_id' => (int) $documentId,
                'template_key' => (string) $templateKey,
                'template_version_no' => '1.0',
                'html_path' => (string) $htmlPath,
                'pdf_path' => null,
                'preview_status' => 'ready',
                'generated_fields_json' => $fieldsJson,
                'generated_by' => $this->currentUserId(),
                'generated_at' => $generatedAt,
                'updated_at' => $generatedAt,
            );
            $existing = $this->dmsDb()->table('dms_generated_document_previews')
                ->where('document_id', (int) $documentId)
                ->get()
                ->getRowArray();
            if (!empty($existing)) {
                $this->dmsDb()->table('dms_generated_document_previews')->where('id', (int) $existing['id'])->update($row);
            } else {
                $row['created_at'] = $generatedAt;
                $this->dmsDb()->table('dms_generated_document_previews')->insert($row);
            }
        } catch (\Throwable $e) {
            log_message('error', 'UploadDocumentsModel::persistGeneratedDocumentPreview failed: ' . $e->getMessage());
        }
    }

    /**
     * @param int   $documentId
     * @param array $previewData
     * @return void
     */
    private function saveGeneratedTemplateMetadataFields($documentId, array $previewData)
    {
        $fields = isset($previewData['fields_filled_from_erp']) && is_array($previewData['fields_filled_from_erp'])
            ? $previewData['fields_filled_from_erp']
            : array();
        if (empty($fields)) {
            return;
        }

        $metadata = array('fields' => array(), 'review_status' => 'reviewed');
        foreach ($fields as $key => $value) {
            $metadata['fields'][] = array(
                'field_key' => (string) $key,
                'field_label' => $this->humanizeLifecycleKey((string) $key),
                'field_value' => (string) $value,
                'field_type' => 'text',
                'source' => 'template_generation',
                'confidence_score' => 100,
                'is_ai_suggested' => 0,
                'is_user_confirmed' => 1,
            );
        }
        $this->saveDocumentMetadataFields((int) $documentId, $metadata);
    }

    /**
     * Synchronize ERP/document attachment bridge after upload or metadata save.
     *
     * @param int   $documentId
     * @param array $docRow
     * @param array $sourceData
     * @return void
     */
    private function syncErpAttachmentLink($documentId, array $docRow, array $sourceData = array())
    {
        $documentId = (int) $documentId;
        $module = trim((string) ($docRow['module_name'] ?? $sourceData['module_name'] ?? ''));
        $recordNo = trim((string) ($docRow['related_record_no'] ?? $sourceData['related_record_no'] ?? $sourceData['linked_record_id'] ?? ''));
        if ($documentId <= 0 || $module === '' || $recordNo === '' || $module === 'Company') {
            return;
        }

        $context = array(
            'module_name' => $module,
            'record_type' => (string) ($docRow['related_record_type'] ?? $sourceData['related_record_type'] ?? 'ERP Record'),
            'record_id' => (string) ($docRow['related_record_id'] ?? $sourceData['related_record_id'] ?? $recordNo),
            'record_no' => $recordNo,
            'record_title' => (string) ($sourceData['record_title'] ?? $sourceData['linked_record_label'] ?? $recordNo),
        );

        if (class_exists('\\App\\Models\\Dms\\DmsErpAttachmentModel')) {
            try {
                $bridge = new \App\Models\Dms\DmsErpAttachmentModel();
                $bridge->upsertLink($documentId, $context, array(
                    'link_source' => (string) ($sourceData['link_source'] ?? 'upload_center'),
                    'notes' => (string) ($sourceData['notes'] ?? ''),
                ));
                $bridge->writeAttachmentEvent($context, $documentId, 'document_attached', 'Document attached through DMS upload/save flow', array(
                    'document_type' => (string) ($docRow['document_type'] ?? $sourceData['document_type'] ?? ''),
                    'source' => (string) ($sourceData['link_source'] ?? 'upload_center'),
                ));
            } catch (\Throwable $e) {
                log_message('error', 'UploadDocumentsModel::syncErpAttachmentLink failed: ' . $e->getMessage());
            }
        }
    }

    /**
     * @return array
     */
    private function dmsModules()
    {
        return array('HRMS', 'Finance', 'Procurement', 'Inventory', 'AMSERP', 'Sales', 'Assets', 'Legal', 'Admin');
    }

    /**
     * @return array
     */
    private function dmsStatuses()
    {
        return array('Draft', 'In Review', 'Pending Approval', 'Approved', 'Rejected', 'Signed', 'Locked', 'Archived', 'Expired');
    }
}
