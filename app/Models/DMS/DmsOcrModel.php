<?php

namespace App\Models\Dms;

/**
 * DMS OCR and metadata intelligence foundation.
 *
 * This is intentionally provider-ready but does not require external OCR binaries.
 * The default provider is mock_ocr, which creates reviewable extracted text,
 * metadata candidates, and search index records so the lifecycle can be tested now.
 * PHP 7.4.33 compatible.
 */
class DmsOcrModel extends DmsBaseModel
{
    /**
     * @param string $table
     * @param array  $where
     * @return int
     */
    protected function countRows($table, array $where = array())
    {
        if (!$this->tableExists($table)) {
            return 0;
        }
        try {
            $builder = $this->dmsDb()->table((string) $table);
            foreach ($where as $key => $value) {
                $builder->where((string) $key, $value);
            }
            return (int) $builder->countAllResults();
        } catch (\Throwable $e) {
            log_message('error', 'DMS OCR count failed for ' . $table . ': ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * @return array
     */
    public function getOcrBootstrap()
    {
        return array(
            'providers' => $this->getOcrProviders(),
            'statuses' => array(
                array('value' => 'not_started', 'label' => 'Not Started'),
                array('value' => 'queued', 'label' => 'Queued'),
                array('value' => 'processing', 'label' => 'Processing'),
                array('value' => 'completed', 'label' => 'Completed'),
                array('value' => 'review_required', 'label' => 'Review Required'),
                array('value' => 'failed', 'label' => 'Failed'),
                array('value' => 'skipped', 'label' => 'Skipped'),
            ),
            'summary' => $this->getOcrSummary(),
            'review_queue' => $this->getPendingReviewQueue(20),
            'note' => 'Step 8 enables OCR job tracking, extracted text, field candidates, metadata review, and search indexing. External OCR providers can be connected later.',
        );
    }

    /**
     * @return array
     */
    public function getOcrProviders()
    {
        $fallback = array(
            array('provider_key' => 'mock_ocr', 'provider_name' => 'Internal Mock OCR', 'provider_type' => 'internal', 'is_enabled' => 1, 'is_default' => 1, 'status' => 'active'),
            array('provider_key' => 'tesseract_placeholder', 'provider_name' => 'Tesseract OCR Placeholder', 'provider_type' => 'local_binary', 'is_enabled' => 0, 'is_default' => 0, 'status' => 'inactive'),
            array('provider_key' => 'cloud_ocr_placeholder', 'provider_name' => 'Cloud OCR Placeholder', 'provider_type' => 'cloud_api', 'is_enabled' => 0, 'is_default' => 0, 'status' => 'inactive'),
        );

        if (!$this->tableExists('dms_ocr_providers')) {
            return $fallback;
        }

        try {
            $rows = $this->dmsDb()->table('dms_ocr_providers')
                ->orderBy('is_default', 'DESC')
                ->orderBy('provider_name', 'ASC')
                ->get()
                ->getResultArray();
            return !empty($rows) ? $rows : $fallback;
        } catch (\Throwable $e) {
            log_message('error', 'DmsOcrModel::getOcrProviders failed: ' . $e->getMessage());
            return $fallback;
        }
    }

    /**
     * @return array
     */
    public function getOcrSummary()
    {
        $summary = array(
            'total_jobs' => 0,
            'queued' => 0,
            'processing' => 0,
            'completed' => 0,
            'review_required' => 0,
            'failed' => 0,
            'documents_not_started' => 0,
            'documents_ocr_completed' => 0,
            'pending_field_candidates' => 0,
        );

        try {
            if ($this->tableExists('dms_ocr_jobs')) {
                $rows = $this->dmsDb()->table('dms_ocr_jobs')
                    ->select('job_status, COUNT(*) AS cnt')
                    ->groupBy('job_status')
                    ->get()
                    ->getResultArray();
                foreach ($rows as $row) {
                    $status = (string) ($row['job_status'] ?? '');
                    $count = (int) ($row['cnt'] ?? 0);
                    $summary['total_jobs'] += $count;
                    if (isset($summary[$status])) {
                        $summary[$status] = $count;
                    }
                }
            }
            if ($this->tableExists('dms_documents') && $this->tableHasColumn('dms_documents', 'ocr_status')) {
                $summary['documents_not_started'] = $this->countRows('dms_documents', array('ocr_status' => 'not_started'));
                $summary['documents_ocr_completed'] = $this->countRows('dms_documents', array('ocr_status' => 'completed'));
            }
            if ($this->tableExists('dms_ocr_field_candidates')) {
                $summary['pending_field_candidates'] = $this->countRows('dms_ocr_field_candidates', array('review_status' => 'pending_review'));
            }
        } catch (\Throwable $e) {
            log_message('error', 'DmsOcrModel::getOcrSummary failed: ' . $e->getMessage());
        }

        return $summary;
    }

    /**
     * @param int   $documentId
     * @param array $options
     * @return array
     */
    public function queueOcrJob($documentId, array $options = array())
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0 || !$this->tableExists('dms_documents')) {
            return array('success' => false, 'message' => 'Valid document ID is required.');
        }

        $doc = $this->dmsDb()->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
        if (empty($doc)) {
            return array('success' => false, 'message' => 'Document not found.');
        }

        if (!$this->tableExists('dms_ocr_jobs')) {
            return array(
                'success' => false,
                'disabled' => true,
                'status' => 'not_configured',
                'message' => 'OCR job table is missing. Demo/mock OCR success is disabled. Import processing SQL and use the real queue pipeline.',
            );
        }

        $provider = trim((string) ($options['provider_key'] ?? $options['ocr_provider'] ?? ''));
        if ($provider === '') {
            $provider = (string) $this->getSettingValue('ocr_default_provider', '');
        }
        if ($provider === '' || $provider === 'mock_ocr' || strpos($provider, 'placeholder') !== false) {
            return array(
                'success' => false,
                'disabled' => true,
                'status' => 'use_processing_pipeline',
                'message' => 'Legacy mock OCR is disabled. Queue OCR through the DMS processing pipeline (Tesseract).',
            );
        }

        $now = $this->nowDateTime();
        $jobNo = 'OCR-' . date('Ymd-His') . '-' . str_pad((string) $documentId, 5, '0', STR_PAD_LEFT) . '-' . rand(100, 999);
        $payload = array(
            'job_no' => $jobNo,
            'document_id' => $documentId,
            'provider_key' => $provider,
            'extraction_mode' => $provider === 'mock_ocr' ? 'mock' : 'provider_placeholder',
            'job_status' => 'queued',
            'source_file_path' => (string) ($doc['storage_path'] ?? $doc['file_path'] ?? ''),
            'request_payload_json' => json_encode($options),
            'queued_by' => $this->currentUserId(),
            'queued_by_name' => $this->currentUserName(),
            'queued_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        );

        try {
            $db = $this->dmsDb();
            $db->table('dms_ocr_jobs')->insert($this->filterExistingColumns('dms_ocr_jobs', $payload));
            $jobId = (int) $db->insertID();

            $docUpdate = $this->filterExistingColumns('dms_documents', array(
                'ocr_status' => 'queued',
                'ocr_job_id' => $jobId,
                'ocr_provider' => $provider,
                'ai_metadata_status' => 'queued',
                'updated_at' => $now,
            ));
            if (!empty($docUpdate)) {
                $db->table('dms_documents')->where('id', $documentId)->update($docUpdate);
            }
            $this->updateDocumentLifecycleFields($documentId, array('lifecycle_status' => 'ocr_processing'), 'OCR job queued');
            $this->logOcrEvent($documentId, $jobId, 'ocr_job_queued', 'OCR job queued', 'Provider: ' . $provider, $options);

            return array('success' => true, 'message' => 'OCR job queued.', 'job_id' => $jobId, 'job_no' => $jobNo, 'provider_key' => $provider);
        } catch (\Throwable $e) {
            log_message('error', 'DmsOcrModel::queueOcrJob failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to queue OCR job.');
        }
    }

    /**
     * @param int   $documentId
     * @param array $options
     * @return array
     */
    public function processDocumentOcr($documentId, array $options = array())
    {
        $queued = $this->queueOcrJob($documentId, $options);
        if (empty($queued['success']) || empty($queued['job_id'])) {
            return $queued;
        }
        return $this->runOcrJob((int) $queued['job_id']);
    }

    /**
     * @param int $jobId
     * @return array
     */
    public function runOcrJob($jobId)
    {
        $jobId = (int) $jobId;
        if ($jobId <= 0 || !$this->tableExists('dms_ocr_jobs')) {
            return array('success' => false, 'message' => 'Valid OCR job ID is required.');
        }

        try {
            $db = $this->dmsDb();
            $job = $db->table('dms_ocr_jobs')->where('id', $jobId)->get()->getRowArray();
            if (empty($job)) {
                return array('success' => false, 'message' => 'OCR job not found.');
            }

            $documentId = (int) ($job['document_id'] ?? 0);
            $doc = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (empty($doc)) {
                return array('success' => false, 'message' => 'Document not found for OCR job.');
            }

            $now = $this->nowDateTime();
            $db->table('dms_ocr_jobs')->where('id', $jobId)->update($this->filterExistingColumns('dms_ocr_jobs', array(
                'job_status' => 'processing',
                'started_at' => $now,
                'updated_at' => $now,
            )));
            $db->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', array(
                'ocr_status' => 'processing',
                'ai_metadata_status' => 'processing',
                'updated_at' => $now,
            )));

            $extraction = $this->performMockExtraction($doc, $job);
            $text = (string) ($extraction['text'] ?? '');
            $fields = isset($extraction['fields']) && is_array($extraction['fields']) ? $extraction['fields'] : array();
            $confidence = (float) ($extraction['confidence_score'] ?? 82.0);
            $reviewStatus = $confidence >= 80 ? 'completed' : 'review_required';
            $metadataStatus = !empty($fields) ? 'pending_review' : 'not_required';
            $excerpt = $this->shortenText($text, 950);

            if ($this->tableExists('dms_ocr_pages')) {
                $db->table('dms_ocr_pages')->insert($this->filterExistingColumns('dms_ocr_pages', array(
                    'job_id' => $jobId,
                    'document_id' => $documentId,
                    'page_no' => 1,
                    'page_status' => 'completed',
                    'text_content' => $text,
                    'text_excerpt' => $excerpt,
                    'confidence_score' => $confidence,
                    'language_code' => 'en',
                    'page_payload_json' => json_encode(array('source' => 'mock_ocr')),
                    'created_at' => $now,
                    'updated_at' => $now,
                )));
            }

            $savedCandidates = 0;
            if ($this->tableExists('dms_ocr_field_candidates')) {
                foreach ($fields as $field) {
                    if (empty($field['field_key'])) {
                        continue;
                    }
                    $candidate = array(
                        'job_id' => $jobId,
                        'document_id' => $documentId,
                        'page_no' => 1,
                        'field_key' => (string) $field['field_key'],
                        'field_label' => (string) ($field['field_label'] ?? $field['field_key']),
                        'candidate_value' => (string) ($field['candidate_value'] ?? $field['suggested_value'] ?? ''),
                        'normalized_value' => (string) ($field['normalized_value'] ?? $field['candidate_value'] ?? $field['suggested_value'] ?? ''),
                        'confidence_score' => (float) ($field['confidence_score'] ?? $confidence),
                        'source_provider' => (string) ($job['provider_key'] ?? 'mock_ocr'),
                        'extraction_method' => (string) ($field['extraction_method'] ?? 'rule_engine'),
                        'review_status' => 'pending_review',
                        'created_at' => $now,
                        'updated_at' => $now,
                    );
                    $db->table('dms_ocr_field_candidates')->insert($this->filterExistingColumns('dms_ocr_field_candidates', $candidate));
                    $savedCandidates++;
                }
            }

            $finalJobStatus = $savedCandidates > 0 ? 'review_required' : $reviewStatus;
            $db->table('dms_ocr_jobs')->where('id', $jobId)->update($this->filterExistingColumns('dms_ocr_jobs', array(
                'job_status' => $finalJobStatus,
                'page_count' => 1,
                'field_candidate_count' => $savedCandidates,
                'confidence_score' => $confidence,
                'response_payload_json' => json_encode($extraction),
                'completed_at' => $now,
                'updated_at' => $now,
            )));

            $docUpdate = $this->filterExistingColumns('dms_documents', array(
                'ocr_status' => $finalJobStatus,
                'ocr_job_id' => $jobId,
                'ocr_provider' => (string) ($job['provider_key'] ?? 'mock_ocr'),
                'ocr_confidence_score' => $confidence,
                'ocr_text_excerpt' => $excerpt,
                'ocr_processed_at' => $now,
                'ai_metadata_status' => $metadataStatus,
                'ai_classification_status' => 'classified',
                'ai_detected_module' => (string) ($extraction['detected_module'] ?? ($doc['module_name'] ?? '')),
                'ai_detected_type' => (string) ($extraction['detected_document_type'] ?? ($doc['document_type'] ?? '')),
                'ai_detected_fields_count' => $savedCandidates,
                'metadata_review_status' => $savedCandidates > 0 ? 'pending_ocr_review' : 'not_required',
                'searchable_text' => $text,
                'updated_at' => $now,
            ));
            if (!empty($docUpdate)) {
                $db->table('dms_documents')->where('id', $documentId)->update($docUpdate);
            }

            $this->updateSearchIndex($documentId, $doc, $text, $jobId);
            $this->updateDocumentLifecycleFields($documentId, array('lifecycle_status' => $savedCandidates > 0 ? 'metadata_review' : 'classified'), 'OCR completed');
            $this->logOcrEvent($documentId, $jobId, 'ocr_job_completed', 'OCR job completed', 'Fields detected: ' . $savedCandidates, $extraction);
            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => 'ocr_completed',
                'description' => 'OCR completed with ' . $savedCandidates . ' metadata candidate(s)',
                'new_value_json' => array('ocr_status' => $finalJobStatus, 'confidence_score' => $confidence),
                'created_at' => $now,
            ));

            return array(
                'success' => true,
                'message' => 'OCR completed. Review extracted metadata candidates.',
                'document_id' => $documentId,
                'job_id' => $jobId,
                'ocr_status' => $finalJobStatus,
                'confidence_score' => $confidence,
                'field_candidate_count' => $savedCandidates,
                'text_excerpt' => $excerpt,
            );
        } catch (\Throwable $e) {
            log_message('error', 'DmsOcrModel::runOcrJob failed: ' . $e->getMessage());
            try {
                $this->dmsDb()->table('dms_ocr_jobs')->where('id', $jobId)->update($this->filterExistingColumns('dms_ocr_jobs', array(
                    'job_status' => 'failed',
                    'error_message' => $e->getMessage(),
                    'completed_at' => $this->nowDateTime(),
                    'updated_at' => $this->nowDateTime(),
                )));
            } catch (\Throwable $ignored) { /* ignore */ }
            return array('success' => false, 'message' => 'OCR processing failed.');
        }
    }

    /**
     * @param int $documentId
     * @return array
     */
    public function getDocumentOcr($documentId)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0 || !$this->tableExists('dms_documents')) {
            return array('success' => false, 'message' => 'Valid document ID is required.');
        }

        $doc = $this->dmsDb()->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
        if (empty($doc)) {
            return array('success' => false, 'message' => 'Document not found.');
        }

        $job = array();
        $pages = array();
        $candidates = array();
        if ($this->tableExists('dms_ocr_jobs')) {
            $job = $this->dmsDb()->table('dms_ocr_jobs')->where('document_id', $documentId)->orderBy('id', 'DESC')->limit(1)->get()->getRowArray() ?: array();
        }
        if (!empty($job) && $this->tableExists('dms_ocr_pages')) {
            $pages = $this->dmsDb()->table('dms_ocr_pages')->where('job_id', (int) $job['id'])->orderBy('page_no', 'ASC')->get()->getResultArray();
        }
        if ($this->tableExists('dms_ocr_field_candidates')) {
            $candidates = $this->dmsDb()->table('dms_ocr_field_candidates')->where('document_id', $documentId)->orderBy('id', 'DESC')->get()->getResultArray();
        }

        return array(
            'success' => true,
            'document' => array(
                'id' => $documentId,
                'document_no' => (string) ($doc['document_no'] ?? ''),
                'title' => (string) ($doc['document_title'] ?? $doc['file_name'] ?? ''),
                'ocr_status' => (string) ($doc['ocr_status'] ?? 'not_started'),
                'ocr_provider' => (string) ($doc['ocr_provider'] ?? 'mock_ocr'),
                'ocr_confidence_score' => (float) ($doc['ocr_confidence_score'] ?? 0),
                'ai_metadata_status' => (string) ($doc['ai_metadata_status'] ?? 'not_started'),
                'ai_classification_status' => (string) ($doc['ai_classification_status'] ?? 'not_started'),
                'ocr_text_excerpt' => (string) ($doc['ocr_text_excerpt'] ?? ''),
            ),
            'latest_job' => $job,
            'pages' => $pages,
            'field_candidates' => $candidates,
        );
    }

    /**
     * @param int $limit
     * @return array
     */
    public function getPendingReviewQueue($limit = 50)
    {
        if (!$this->tableExists('dms_ocr_field_candidates')) {
            return array();
        }
        try {
            return $this->dmsDb()->table('dms_ocr_field_candidates c')
                ->select('c.*, d.document_no, d.document_title, d.file_name, d.module_name, d.document_type')
                ->join('dms_documents d', 'd.id = c.document_id', 'left')
                ->where('c.review_status', 'pending_review')
                ->orderBy('c.created_at', 'DESC')
                ->limit((int) $limit)
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DmsOcrModel::getPendingReviewQueue failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @param int   $documentId
     * @param array $candidateIds
     * @return array
     */
    public function applyFieldCandidates($documentId, array $candidateIds = array())
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0 || !$this->tableExists('dms_ocr_field_candidates')) {
            return array('success' => false, 'message' => 'Valid document and OCR candidate table are required.');
        }

        try {
            $db = $this->dmsDb();
            $builder = $db->table('dms_ocr_field_candidates')->where('document_id', $documentId)->where('review_status', 'pending_review');
            if (!empty($candidateIds)) {
                $builder->whereIn('id', array_map('intval', $candidateIds));
            }
            $rows = $builder->get()->getResultArray();
            if (empty($rows)) {
                return array('success' => false, 'message' => 'No pending OCR field candidates found.');
            }

            $now = $this->nowDateTime();
            $saved = 0;
            if ($this->tableExists('dms_document_metadata')) {
                foreach ($rows as $row) {
                    $fieldKey = (string) ($row['field_key'] ?? '');
                    if ($fieldKey === '') {
                        continue;
                    }
                    $metaRow = array(
                        'document_id' => $documentId,
                        'field_key' => $fieldKey,
                        'field_label' => (string) ($row['field_label'] ?? $fieldKey),
                        'field_value' => (string) ($row['normalized_value'] ?? $row['candidate_value'] ?? ''),
                        'field_type' => 'text',
                        'source' => 'ocr_candidate',
                        'confidence_score' => (float) ($row['confidence_score'] ?? 0),
                        'is_ai_suggested' => 1,
                        'is_user_confirmed' => 1,
                        'updated_at' => $now,
                    );
                    $existing = $db->table('dms_document_metadata')->where('document_id', $documentId)->where('field_key', $fieldKey)->get()->getRowArray();
                    if (!empty($existing)) {
                        $db->table('dms_document_metadata')->where('id', (int) $existing['id'])->update($this->filterExistingColumns('dms_document_metadata', $metaRow));
                    } else {
                        $metaRow['created_at'] = $now;
                        $db->table('dms_document_metadata')->insert($this->filterExistingColumns('dms_document_metadata', $metaRow));
                    }
                    $saved++;
                }
            }

            $ids = array_map(function ($r) { return (int) $r['id']; }, $rows);
            $db->table('dms_ocr_field_candidates')->whereIn('id', $ids)->update($this->filterExistingColumns('dms_ocr_field_candidates', array(
                'review_status' => 'applied',
                'reviewed_by' => $this->currentUserId(),
                'reviewed_by_name' => $this->currentUserName(),
                'reviewed_at' => $now,
                'updated_at' => $now,
            )));
            $db->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', array(
                'ai_metadata_status' => 'applied',
                'metadata_review_status' => 'reviewed',
                'lifecycle_status' => 'classified',
                'updated_at' => $now,
            )));
            $this->updateDocumentLifecycleFields($documentId, array('lifecycle_status' => 'classified'), 'OCR metadata candidates applied');
            $this->logOcrEvent($documentId, 0, 'ocr_candidates_applied', 'OCR metadata candidates applied', 'Applied fields: ' . $saved, array('candidate_ids' => $ids));
            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => 'ocr_candidates_applied',
                'description' => 'OCR metadata candidates applied (' . $saved . ' fields)',
                'created_at' => $now,
            ));

            return array('success' => true, 'message' => 'OCR metadata candidates applied.', 'saved_count' => $saved);
        } catch (\Throwable $e) {
            log_message('error', 'DmsOcrModel::applyFieldCandidates failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to apply OCR candidates.');
        }
    }

    /**
     * @param int   $documentId
     * @param array $candidateIds
     * @return array
     */
    public function rejectFieldCandidates($documentId, array $candidateIds = array())
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0 || !$this->tableExists('dms_ocr_field_candidates')) {
            return array('success' => false, 'message' => 'Valid document and OCR candidate table are required.');
        }

        try {
            $builder = $this->dmsDb()->table('dms_ocr_field_candidates')->where('document_id', $documentId)->where('review_status', 'pending_review');
            if (!empty($candidateIds)) {
                $builder->whereIn('id', array_map('intval', $candidateIds));
            }
            $builder->update($this->filterExistingColumns('dms_ocr_field_candidates', array(
                'review_status' => 'rejected',
                'reviewed_by' => $this->currentUserId(),
                'reviewed_by_name' => $this->currentUserName(),
                'reviewed_at' => $this->nowDateTime(),
                'updated_at' => $this->nowDateTime(),
            )));
            $this->logOcrEvent($documentId, 0, 'ocr_candidates_rejected', 'OCR metadata candidates rejected', '', array('candidate_ids' => $candidateIds));
            return array('success' => true, 'message' => 'OCR metadata candidates rejected.');
        } catch (\Throwable $e) {
            log_message('error', 'DmsOcrModel::rejectFieldCandidates failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to reject OCR candidates.');
        }
    }

    /**
     * @param array $doc
     * @param array $job
     * @return array
     */
    protected function performMockExtraction(array $doc, array $job)
    {
        $fileName = (string) ($doc['file_name'] ?? $doc['original_file_name'] ?? $doc['document_title'] ?? 'document');
        $documentType = (string) ($doc['document_type'] ?? 'General Document');
        $module = (string) ($doc['module_name'] ?? 'DMS');
        $title = (string) ($doc['document_title'] ?? preg_replace('/\.[^.]+$/', '', $fileName));
        $textFromFile = $this->readTextFromStoredFile($doc);
        $baseText = trim($textFromFile);
        if ($baseText === '') {
            $baseText = implode("\n", array(
                'Document Title: ' . $title,
                'File Name: ' . $fileName,
                'Document Type: ' . $documentType,
                'Module: ' . $module,
                'Related Record: ' . (string) ($doc['related_record_no'] ?? ''),
                'Department: ' . (string) ($doc['department'] ?? ''),
                'Owner: ' . (string) ($doc['owner_name'] ?? ''),
            ));
        }

        $fields = $this->buildFieldCandidatesFromText($doc, $baseText);
        $confidence = !empty($fields) ? 87.0 : 78.0;
        foreach ($fields as $field) {
            $confidence = min($confidence, (float) ($field['confidence_score'] ?? $confidence));
        }

        return array(
            'provider' => (string) ($job['provider_key'] ?? 'mock_ocr'),
            'detected_module' => $module,
            'detected_document_type' => $documentType,
            'confidence_score' => $confidence,
            'text' => $baseText,
            'fields' => $fields,
        );
    }

    /**
     * @param array $doc
     * @return string
     */
    protected function readTextFromStoredFile(array $doc)
    {
        $path = (string) ($doc['storage_path'] ?? $doc['file_path'] ?? $doc['generated_html_path'] ?? '');
        $absolute = $this->resolveDmsAbsolutePath($path);
        if ($absolute === '' || !is_file($absolute)) {
            return '';
        }
        $ext = strtolower(pathinfo($absolute, PATHINFO_EXTENSION));
        if (!in_array($ext, array('txt', 'csv', 'html', 'htm', 'json', 'xml'), true)) {
            return '';
        }
        $content = @file_get_contents($absolute);
        if (!is_string($content) || $content === '') {
            return '';
        }
        if (in_array($ext, array('html', 'htm', 'xml'), true)) {
            $content = trim(strip_tags($content));
        }
        return $this->shortenText(preg_replace('/\s+/', ' ', $content), 8000);
    }

    /**
     * @param array  $doc
     * @param string $text
     * @return array
     */
    protected function buildFieldCandidatesFromText(array $doc, $text)
    {
        $type = strtolower((string) ($doc['document_type'] ?? ''));
        $module = strtolower((string) ($doc['module_name'] ?? ''));
        $file = strtolower((string) ($doc['file_name'] ?? $doc['document_title'] ?? ''));
        $fields = array();

        $add = function ($key, $label, $value, $confidence = 84.0) use (&$fields) {
            $value = trim((string) $value);
            if ($value === '') { return; }
            $fields[] = array('field_key' => $key, 'field_label' => $label, 'candidate_value' => $value, 'confidence_score' => $confidence, 'extraction_method' => 'rule_engine');
        };

        $number = $this->firstPattern($text . ' ' . $file, array('/\bINV[-_\s]?[0-9]{3,}\b/i', '/\bPO[-_\s]?[0-9]{3,}\b/i', '/\b[A-Z]{2,5}[-_][0-9]{3,}\b/i'));
        $amount = $this->firstPattern($text, array('/(?:amount|total|net payable)\s*[:\-]?\s*(?:rs\.?|inr|₹)?\s*([0-9,]+(?:\.\d{1,2})?)/i'));
        $date = $this->firstPattern($text, array('/\b(\d{4}-\d{2}-\d{2})\b/', '/\b(\d{2}[\/\-]\d{2}[\/\-]\d{4})\b/'));

        if (strpos($type, 'invoice') !== false || strpos($file, 'invoice') !== false) {
            $add('invoice_no', 'Invoice No', $number ?: (string) ($doc['related_record_no'] ?? ''), 88);
            $add('vendor_name', 'Vendor', $this->firstPattern($text, array('/vendor\s*[:\-]?\s*([A-Za-z0-9 .,&-]{3,80})/i')) ?: 'Vendor Name', 77);
            $add('amount', 'Amount', $amount, 82);
            $add('due_date', 'Due Date', $date, 76);
            $add('gst_no', 'GST No', $this->firstPattern($text, array('/\b[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]\b/i')), 84);
        } elseif (strpos($type, 'offer') !== false || strpos($type, 'appointment') !== false || $module === 'hrms') {
            $add('employee_name', 'Employee Name', $this->firstPattern($text, array('/employee\s*name\s*[:\-]?\s*([A-Za-z .]{3,80})/i')) ?: 'Employee Name', 76);
            $add('employee_code', 'Employee Code', $this->firstPattern($text . ' ' . $file, array('/\bEMP[-_\s]?[0-9]{3,}\b/i')), 86);
            $add('designation', 'Designation', $this->firstPattern($text, array('/designation\s*[:\-]?\s*([A-Za-z .-]{3,80})/i')), 78);
            $add('joining_date', 'Joining Date', $date, 75);
        } elseif (strpos($type, 'purchase') !== false || strpos($file, 'po') !== false || $module === 'procurement') {
            $add('po_no', 'PO No', $number ?: (string) ($doc['related_record_no'] ?? ''), 88);
            $add('vendor_name', 'Vendor', $this->firstPattern($text, array('/vendor\s*[:\-]?\s*([A-Za-z0-9 .,&-]{3,80})/i')) ?: 'Vendor Name', 76);
            $add('amount', 'Amount', $amount, 80);
        } elseif ((string) ($doc['document_scope'] ?? '') === 'company_general') {
            $add('registration_no', 'Registration / License No', $number ?: (string) ($doc['registration_no'] ?? $doc['license_no'] ?? $doc['policy_no'] ?? ''), 86);
            $add('issuing_authority', 'Issuing Authority', (string) ($doc['issuing_authority'] ?? 'Issuing Authority'), 72);
            $add('valid_to', 'Valid To', $date ?: (string) ($doc['valid_to'] ?? $doc['expiry_date'] ?? ''), 82);
        } else {
            $add('document_no', 'Document No', $number ?: (string) ($doc['document_no'] ?? ''), 80);
            $add('department', 'Department', (string) ($doc['department'] ?? $doc['module_name'] ?? ''), 74);
            $add('related_record_no', 'Related Record', (string) ($doc['related_record_no'] ?? ''), 78);
        }

        return $fields;
    }

    /**
     * @param string $text
     * @param array  $patterns
     * @return string
     */
    protected function firstPattern($text, array $patterns)
    {
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, (string) $text, $m)) {
                return trim((string) ($m[1] ?? $m[0]));
            }
        }
        return '';
    }

    /**
     * @param int    $documentId
     * @param array  $doc
     * @param string $text
     * @param int    $jobId
     * @return bool
     */
    protected function updateSearchIndex($documentId, array $doc, $text, $jobId)
    {
        if (!$this->tableExists('dms_search_index')) {
            return false;
        }
        try {
            $now = $this->nowDateTime();
            $payload = array(
                'document_id' => (int) $documentId,
                'index_status' => 'active',
                'title_text' => (string) ($doc['document_title'] ?? $doc['file_name'] ?? ''),
                'module_name' => (string) ($doc['module_name'] ?? ''),
                'document_type' => (string) ($doc['document_type'] ?? ''),
                'search_text' => $text,
                'keyword_json' => json_encode($this->keywordsFromText($text)),
                'last_ocr_job_id' => (int) $jobId,
                'indexed_at' => $now,
                'updated_at' => $now,
            );
            $existing = $this->dmsDb()->table('dms_search_index')->where('document_id', (int) $documentId)->get()->getRowArray();
            if (!empty($existing)) {
                $this->dmsDb()->table('dms_search_index')->where('id', (int) $existing['id'])->update($this->filterExistingColumns('dms_search_index', $payload));
            } else {
                $payload['created_at'] = $now;
                $this->dmsDb()->table('dms_search_index')->insert($this->filterExistingColumns('dms_search_index', $payload));
            }
            return true;
        } catch (\Throwable $e) {
            log_message('error', 'DmsOcrModel::updateSearchIndex failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * @param string $text
     * @return array
     */
    protected function keywordsFromText($text)
    {
        $words = preg_split('/[^a-zA-Z0-9]+/', strtolower((string) $text));
        $out = array();
        foreach ($words as $word) {
            if (strlen($word) < 4) { continue; }
            $out[$word] = isset($out[$word]) ? $out[$word] + 1 : 1;
        }
        arsort($out);
        return array_slice($out, 0, 60, true);
    }

    /**
     * @param int    $documentId
     * @param int    $jobId
     * @param string $eventType
     * @param string $title
     * @param string $description
     * @param array  $payload
     * @return bool
     */
    protected function logOcrEvent($documentId, $jobId, $eventType, $title, $description = '', array $payload = array())
    {
        if (!$this->tableExists('dms_ocr_events')) {
            return false;
        }
        try {
            $row = array(
                'document_id' => (int) $documentId > 0 ? (int) $documentId : null,
                'job_id' => (int) $jobId > 0 ? (int) $jobId : null,
                'event_type' => (string) $eventType,
                'event_title' => (string) $title,
                'event_description' => (string) $description,
                'event_payload_json' => json_encode($payload),
                'performed_by' => $this->currentUserId(),
                'performed_by_name' => $this->currentUserName(),
                'created_at' => $this->nowDateTime(),
            );
            $this->dmsDb()->table('dms_ocr_events')->insert($this->filterExistingColumns('dms_ocr_events', $row));
            return true;
        } catch (\Throwable $e) {
            log_message('error', 'DMS OCR event write failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * @param string $text
     * @param int    $max
     * @return string
     */
    protected function shortenText($text, $max)
    {
        $text = trim(preg_replace('/\s+/', ' ', (string) $text));
        if (strlen($text) <= (int) $max) {
            return $text;
        }
        return substr($text, 0, (int) $max - 3) . '...';
    }
}
