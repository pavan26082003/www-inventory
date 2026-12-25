<?php

namespace App\Services\Dms\Processing;

/**
 * Shared DMS ingestion entrypoint used by manual upload and future ERP modules.
 * Queues async processing only after document + version are safely stored.
 * PHP 7.4.33 compatible.
 */
class DmsIngestionService
{
    /** @var DmsProcessingDb */
    protected $h;

    /** @var DmsQueueService */
    protected $queue;

    public function __construct(DmsProcessingDb $helper = null, DmsQueueService $queue = null)
    {
        $this->h = $helper ? $helper : new DmsProcessingDb();
        $this->queue = $queue ? $queue : new DmsQueueService($this->h);
    }

    /**
     * Primary hook after safe storage.
     *
     * @param int   $documentId
     * @param int   $versionId
     * @param array $userContext
     * @param array $integrationContext
     * @return array
     */
    public function afterStorageEnqueue($documentId, $versionId, array $userContext = array(), array $integrationContext = array())
    {
        $documentId = (int) $documentId;
        $versionId = (int) $versionId;
        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'Document ID is required.', 'processing_status' => 'failed');
        }

        if (!$this->h->tableExists('dms_ingestion_jobs') || !$this->h->tableExists('dms_processing_queue')) {
            return array(
                'success' => true,
                'document_id' => $documentId,
                'version_id' => $versionId,
                'processing_status' => 'skipped_tables_missing',
                'job_id' => null,
                'message' => 'Document stored. Processing tables not installed yet.',
            );
        }

        $now = $this->h->now();
        $doc = $this->h->loadDocument($documentId);
        $brandId = (int) ($integrationContext['brand_id'] ?? $userContext['brand_id'] ?? $doc['brand_id'] ?? 0);
        $branchId = (int) ($integrationContext['branch_id'] ?? $userContext['branch_id'] ?? $doc['branch_id'] ?? 0);
        $companyId = (int) ($integrationContext['company_id'] ?? $userContext['company_id'] ?? $doc['company_id'] ?? 0);
        $createdBy = (int) ($integrationContext['uploaded_by_user_id'] ?? $userContext['user_id'] ?? 0);

        $this->persistIntegrationRefs($documentId, $versionId, $userContext, $integrationContext, $doc);

        try {
            $this->h->db()->table('dms_ingestion_jobs')->insert($this->h->filterColumns('dms_ingestion_jobs', array(
                'document_id' => $documentId,
                'version_id' => $versionId > 0 ? $versionId : null,
                'company_id' => $companyId > 0 ? $companyId : null,
                'brand_id' => $brandId > 0 ? $brandId : null,
                'branch_id' => $branchId > 0 ? $branchId : null,
                'source_channel' => (string) ($integrationContext['source_module'] ?? 'manual_upload'),
                'processing_status' => 'received',
                'priority' => 100,
                'context_json' => $this->h->jsonEncode(array(
                    'user' => array(
                        'user_id' => $createdBy,
                        'brand_id' => $brandId,
                        'branch_id' => $branchId,
                    ),
                    'integration' => $integrationContext,
                )),
                'created_by' => $createdBy > 0 ? $createdBy : null,
                'created_at' => $now,
                'updated_at' => $now,
            )));
            $ingestionJobId = (int) $this->h->db()->insertID();
        } catch (\Throwable $e) {
            log_message('error', 'DmsIngestionService::afterStorageEnqueue insert failed: ' . $e->getMessage());
            return array(
                'success' => true,
                'document_id' => $documentId,
                'version_id' => $versionId,
                'processing_status' => 'received',
                'job_id' => null,
                'message' => 'Document stored. Ingestion job could not be created.',
            );
        }

        $this->h->setDocumentProcessingStatus($documentId, 'queued', array(
            'ingestion_job_id' => $ingestionJobId,
        ));

        $this->addEvent($ingestionJobId, $documentId, $versionId, 'ingestion_queued', 'queued', 'Ingestion queued for background processing.', $createdBy);

        $pipeline = array(
            array('malware_scan', 10),
            array('duplicate_check', 20),
            array('text_extract', 30),
            array('ocr', 40),
            array('metadata_prepare', 50),
            array('search_index', 60),
        );
        $firstQueueId = null;
        foreach ($pipeline as $step) {
            $enqueue = $this->queue->enqueue($step[0], array(
                'document_id' => $documentId,
                'version_id' => $versionId > 0 ? $versionId : null,
                'ingestion_job_id' => $ingestionJobId,
                'company_id' => $companyId > 0 ? $companyId : null,
                'brand_id' => $brandId > 0 ? $brandId : null,
                'branch_id' => $branchId > 0 ? $branchId : null,
                'priority' => $step[1],
                'created_by' => $createdBy > 0 ? $createdBy : null,
                'payload' => array(
                    'skip_if_new_version_flow' => !empty($integrationContext['is_new_version_upload']),
                ),
            ));
            if ($firstQueueId === null && !empty($enqueue['job_id'])) {
                $firstQueueId = (int) $enqueue['job_id'];
            }
        }

        $this->updateIngestionStatus($ingestionJobId, 'queued');
        $this->h->writeAudit(array(
            'document_id' => $documentId,
            'action' => 'ingestion_queued',
            'description' => 'Document processing queued after safe storage',
            'created_by' => $createdBy > 0 ? $createdBy : null,
        ));

        return array(
            'success' => true,
            'document_id' => $documentId,
            'version_id' => $versionId,
            'processing_status' => 'queued',
            'job_id' => $ingestionJobId,
            'queue_job_id' => $firstQueueId,
            'message' => 'Document stored and processing queued.',
        );
    }

    /**
     * Alias for future API / ERP callers after they store via existing upload services.
     *
     * @param array $args
     * @return array
     */
    public function acceptStoredDocument(array $args)
    {
        return $this->afterStorageEnqueue(
            (int) ($args['document_id'] ?? 0),
            (int) ($args['version_id'] ?? 0),
            is_array($args['user_context'] ?? null) ? $args['user_context'] : array(),
            is_array($args['integration_context'] ?? null) ? $args['integration_context'] : array()
        );
    }

    /**
     * @param int    $ingestionJobId
     * @param string $status
     * @param array  $extra
     * @return void
     */
    public function updateIngestionStatus($ingestionJobId, $status, array $extra = array())
    {
        if (!$this->h->tableExists('dms_ingestion_jobs')) {
            return;
        }
        $payload = array_merge(array(
            'processing_status' => (string) $status,
            'updated_at' => $this->h->now(),
        ), $extra);
        if (in_array($status, array('completed', 'failed', 'quarantined', 'cancelled'), true)) {
            $payload['completed_at'] = $this->h->now();
        }
        try {
            $this->h->db()->table('dms_ingestion_jobs')->where('id', (int) $ingestionJobId)
                ->update($this->h->filterColumns('dms_ingestion_jobs', $payload));
        } catch (\Throwable $e) {
            log_message('error', 'DmsIngestionService::updateIngestionStatus failed: ' . $e->getMessage());
        }
    }

    /**
     * @param int    $ingestionJobId
     * @param int    $documentId
     * @param int    $versionId
     * @param string $eventType
     * @param string $eventStatus
     * @param string $safeMessage
     * @param int    $createdBy
     * @param array  $detail
     * @return void
     */
    public function addEvent($ingestionJobId, $documentId, $versionId, $eventType, $eventStatus, $safeMessage, $createdBy = 0, array $detail = array())
    {
        if (!$this->h->tableExists('dms_ingestion_events')) {
            return;
        }
        try {
            $this->h->db()->table('dms_ingestion_events')->insert($this->h->filterColumns('dms_ingestion_events', array(
                'ingestion_job_id' => (int) $ingestionJobId,
                'document_id' => (int) $documentId,
                'version_id' => $versionId > 0 ? (int) $versionId : null,
                'event_type' => (string) $eventType,
                'event_status' => (string) $eventStatus,
                'safe_message' => $this->h->safeError($safeMessage, 'Processing event'),
                'detail_json' => $this->h->jsonEncode($detail),
                'created_by' => $createdBy > 0 ? (int) $createdBy : null,
                'created_at' => $this->h->now(),
            )));
        } catch (\Throwable $e) {
            log_message('error', 'DmsIngestionService::addEvent failed: ' . $e->getMessage());
        }
    }

    /**
     * @param int   $documentId
     * @param int   $versionId
     * @param array $userContext
     * @param array $integrationContext
     * @param array $doc
     * @return void
     */
    protected function persistIntegrationRefs($documentId, $versionId, array $userContext, array $integrationContext, array $doc)
    {
        $now = $this->h->now();
        $trusted = isset($integrationContext['trusted_metadata']) && is_array($integrationContext['trusted_metadata'])
            ? $integrationContext['trusted_metadata']
            : array();

        if ($this->h->tableExists('dms_documents')) {
            $docUpdate = $this->h->filterColumns('dms_documents', array(
                'source_system' => $integrationContext['source_system'] ?? null,
                'source_event' => $integrationContext['source_event'] ?? null,
                'erp_request_id' => $integrationContext['erp_request_id'] ?? null,
                'module_exchange_id' => $integrationContext['module_exchange_id'] ?? null,
                'trusted_metadata_json' => !empty($trusted) ? $this->h->jsonEncode($trusted) : null,
                'updated_at' => $now,
            ));
            // Drop nulls to avoid wiping existing values on manual upload.
            foreach ($docUpdate as $k => $v) {
                if ($v === null || $v === '') {
                    unset($docUpdate[$k]);
                }
            }
            if (!empty($docUpdate)) {
                try {
                    $this->h->db()->table('dms_documents')->where('id', (int) $documentId)->update($docUpdate);
                } catch (\Throwable $e) {
                    log_message('error', 'DmsIngestionService persist doc refs failed: ' . $e->getMessage());
                }
            }
        }

        if (!$this->h->tableExists('dms_document_integration_refs')) {
            return;
        }
        $hasModule = trim((string) ($integrationContext['source_module'] ?? '')) !== ''
            || trim((string) ($integrationContext['source_record_id'] ?? '')) !== ''
            || trim((string) ($integrationContext['erp_request_id'] ?? '')) !== ''
            || !empty($trusted);
        if (!$hasModule) {
            return;
        }
        try {
            $this->h->db()->table('dms_document_integration_refs')->insert($this->h->filterColumns('dms_document_integration_refs', array(
                'document_id' => (int) $documentId,
                'version_id' => $versionId > 0 ? (int) $versionId : null,
                'source_module' => $integrationContext['source_module'] ?? null,
                'source_record_type' => $integrationContext['source_record_type'] ?? null,
                'source_record_id' => $integrationContext['source_record_id'] ?? null,
                'source_record_no' => $integrationContext['source_record_no'] ?? null,
                'erp_request_id' => $integrationContext['erp_request_id'] ?? null,
                'module_exchange_id' => $integrationContext['module_exchange_id'] ?? null,
                'source_system' => $integrationContext['source_system'] ?? null,
                'source_event' => $integrationContext['source_event'] ?? null,
                'company_id' => $integrationContext['company_id'] ?? ($userContext['company_id'] ?? null),
                'brand_id' => $integrationContext['brand_id'] ?? ($userContext['brand_id'] ?? ($doc['brand_id'] ?? null)),
                'branch_id' => $integrationContext['branch_id'] ?? ($userContext['branch_id'] ?? ($doc['branch_id'] ?? null)),
                'department_id' => $integrationContext['department_id'] ?? ($userContext['department_id'] ?? null),
                'subject_user_id' => $integrationContext['subject_user_id'] ?? null,
                'owner_user_id' => $integrationContext['owner_user_id'] ?? null,
                'uploaded_by_user_id' => $integrationContext['uploaded_by_user_id'] ?? ($userContext['user_id'] ?? null),
                'trusted_metadata_json' => !empty($trusted) ? $this->h->jsonEncode($trusted) : null,
                'created_by' => $userContext['user_id'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            )));
        } catch (\Throwable $e) {
            log_message('error', 'DmsIngestionService persist integration refs failed: ' . $e->getMessage());
        }
    }
}
