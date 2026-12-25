<?php

namespace App\Services\Dms\Processing;

/**
 * Processing Monitor data + actions.
 * PHP 7.4.33 compatible.
 */
class DmsProcessingMonitorService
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
     * @param string $tab
     * @param array  $filters
     * @return array
     */
    public function listForTab($tab, array $filters = array())
    {
        $tab = strtolower(trim((string) $tab));
        $limit = isset($filters['limit']) ? max(1, min(200, (int) $filters['limit'])) : 50;

        if ($tab === 'duplicate_review') {
            return array('items' => $this->listDuplicates($filters, $limit), 'tab' => $tab);
        }
        if ($tab === 'ocr_review') {
            return array('items' => $this->listOcrReview($filters, $limit), 'tab' => $tab);
        }
        if ($tab === 'metadata_review') {
            return array('items' => $this->listMetadataReview($filters, $limit), 'tab' => $tab);
        }
        if ($tab === 'quarantine') {
            return array('items' => $this->listQuarantine($filters, $limit), 'tab' => $tab);
        }

        if (!$this->h->tableExists('dms_processing_queue')) {
            return array('items' => array(), 'tab' => $tab, 'message' => 'Processing queue not installed.');
        }

        $statusMap = array(
            'queue' => array('pending'),
            'running' => array('running'),
            'completed' => array('completed'),
            'failed' => array('failed'),
            'retrying' => array('retrying'),
            'review_required' => array('pending', 'retrying', 'failed'),
        );
        $statuses = isset($statusMap[$tab]) ? $statusMap[$tab] : array('pending', 'running', 'retrying', 'failed', 'completed');

        try {
            $builder = $this->h->db()->table('dms_processing_queue')->whereIn('status', $statuses);
            if (!empty($filters['job_type'])) {
                $builder->where('job_type', (string) $filters['job_type']);
            }
            if (!empty($filters['document_id'])) {
                $builder->where('document_id', (int) $filters['document_id']);
            }
            if (!empty($filters['brand_id'])) {
                $builder->where('brand_id', (int) $filters['brand_id']);
            }
            if (!empty($filters['branch_id'])) {
                $builder->where('branch_id', (int) $filters['branch_id']);
            }
            if (!empty($filters['date_from'])) {
                $builder->where('created_at >=', (string) $filters['date_from'] . ' 00:00:00');
            }
            if (!empty($filters['date_to'])) {
                $builder->where('created_at <=', (string) $filters['date_to'] . ' 23:59:59');
            }
            if (isset($filters['min_attempts'])) {
                $builder->where('attempts >=', (int) $filters['min_attempts']);
            }
            $rows = $builder->orderBy('id', 'DESC')->limit($limit)->get()->getResultArray();
            $items = array();
            foreach ($rows as $row) {
                $items[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'job_type' => (string) ($row['job_type'] ?? ''),
                    'document_id' => isset($row['document_id']) ? (int) $row['document_id'] : null,
                    'version_id' => isset($row['version_id']) ? (int) $row['version_id'] : null,
                    'status' => (string) ($row['status'] ?? ''),
                    'attempts' => (int) ($row['attempts'] ?? 0),
                    'error_code' => (string) ($row['error_code'] ?? ''),
                    'safe_error_message' => (string) ($row['safe_error_message'] ?? ''),
                    'created_at' => (string) ($row['created_at'] ?? ''),
                    'updated_at' => (string) ($row['updated_at'] ?? ''),
                );
            }
            return array('items' => $items, 'tab' => $tab);
        } catch (\Throwable $e) {
            log_message('error', 'DmsProcessingMonitorService::listForTab failed: ' . $e->getMessage());
            return array('items' => array(), 'tab' => $tab, 'message' => 'Unable to load queue.');
        }
    }

    protected function listDuplicates(array $filters, $limit)
    {
        if (!$this->h->tableExists('dms_duplicate_decisions')) {
            return array();
        }
        try {
            $builder = $this->h->db()->table('dms_duplicate_decisions')->where('decision_status', 'pending');
            if (!empty($filters['document_id'])) {
                $builder->where('document_id', (int) $filters['document_id']);
            }
            return $builder->orderBy('id', 'DESC')->limit($limit)->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function listOcrReview(array $filters, $limit)
    {
        if (!$this->h->tableExists('dms_ocr_results')) {
            return array();
        }
        try {
            $builder = $this->h->db()->table('dms_ocr_results')->where('needs_review', 1);
            if (!empty($filters['document_id'])) {
                $builder->where('document_id', (int) $filters['document_id']);
            }
            return $builder->orderBy('id', 'DESC')->limit($limit)->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function listMetadataReview(array $filters, $limit)
    {
        if (!$this->h->tableExists('dms_metadata_suggestions')) {
            return array();
        }
        try {
            $builder = $this->h->db()->table('dms_metadata_suggestions')->where('status', 'suggested');
            if (!empty($filters['document_id'])) {
                $builder->where('document_id', (int) $filters['document_id']);
            }
            return $builder->orderBy('id', 'DESC')->limit($limit)->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function listQuarantine(array $filters, $limit)
    {
        if (!$this->h->tableExists('dms_documents')) {
            return array();
        }
        try {
            $builder = $this->h->db()->table('dms_documents')->where('quarantine_status', 'quarantined');
            if (!empty($filters['document_id'])) {
                $builder->where('id', (int) $filters['document_id']);
            }
            return $builder->orderBy('id', 'DESC')->limit($limit)->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
    }

    /**
     * @return array
     */
    public function stats()
    {
        $out = array(
            'pending' => 0,
            'running' => 0,
            'failed' => 0,
            'retrying' => 0,
            'completed' => 0,
            'quarantined' => 0,
            'duplicate_pending' => 0,
            'ocr_review' => 0,
        );
        try {
            if ($this->h->tableExists('dms_processing_queue')) {
                foreach (array('pending', 'running', 'failed', 'retrying', 'completed') as $st) {
                    $out[$st] = (int) $this->h->db()->table('dms_processing_queue')->where('status', $st)->countAllResults();
                }
            }
            if ($this->h->tableExists('dms_documents') && $this->h->columnExists('dms_documents', 'quarantine_status')) {
                $out['quarantined'] = (int) $this->h->db()->table('dms_documents')->where('quarantine_status', 'quarantined')->countAllResults();
            }
            if ($this->h->tableExists('dms_duplicate_decisions')) {
                $out['duplicate_pending'] = (int) $this->h->db()->table('dms_duplicate_decisions')->where('decision_status', 'pending')->countAllResults();
            }
            if ($this->h->tableExists('dms_ocr_results')) {
                $out['ocr_review'] = (int) $this->h->db()->table('dms_ocr_results')->where('needs_review', 1)->countAllResults();
            }
        } catch (\Throwable $e) {
            // keep zeros
        }
        return $out;
    }

    /**
     * @param int $documentId
     * @param int $actorId
     * @return array
     */
    public function releaseQuarantine($documentId, $actorId)
    {
        $documentId = (int) $documentId;
        $doc = $this->h->loadDocument($documentId);
        if (empty($doc) || strtolower((string) ($doc['quarantine_status'] ?? '')) !== 'quarantined') {
            return array('success' => false, 'message' => 'Document is not quarantined.');
        }
        // Require a clean rescan first.
        $ingestion = new DmsIngestionService($this->h, $this->queue);
        $versionId = 0;
        if ($this->h->tableExists('dms_document_versions')) {
            try {
                $ver = $this->h->db()->table('dms_document_versions')->where('document_id', $documentId)->where('is_current', 1)->get()->getRowArray();
                $versionId = (int) ($ver['id'] ?? 0);
            } catch (\Throwable $e) {
                $versionId = 0;
            }
        }
        $enqueue = $this->queue->enqueue('malware_scan', array(
            'document_id' => $documentId,
            'version_id' => $versionId > 0 ? $versionId : null,
            'priority' => 5,
            'created_by' => (int) $actorId,
            'payload' => array('release_attempt' => true),
        ));
        $this->h->writeAudit(array(
            'document_id' => $documentId,
            'action' => 'file_release_requested',
            'description' => 'Quarantine release requested; clean rescan queued',
            'created_by' => (int) $actorId,
        ));
        // Clear quarantine only after worker marks clean — here we mark pending_release.
        $this->h->setDocumentProcessingStatus($documentId, 'security_scanning', array('quarantine_status' => 'pending_release'));
        return array(
            'success' => true,
            'message' => 'Clean rescan queued. Quarantine clears only after a clean scan.',
            'queue_job_id' => $enqueue['job_id'] ?? null,
        );
    }
}
