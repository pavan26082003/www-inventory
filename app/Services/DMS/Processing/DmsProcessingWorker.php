<?php

namespace App\Services\Dms\Processing;

use App\Services\Dms\Processing\Providers\DmsClamAvScanner;
use App\Services\Dms\Processing\Providers\DmsPdfToTextExtractor;
use App\Services\Dms\Processing\Providers\DmsTesseractOcrProvider;

/**
 * Executes claimed processing jobs idempotently.
 * PHP 7.4.33 compatible.
 */
class DmsProcessingWorker
{
    /** @var DmsProcessingDb */
    protected $h;

    /** @var DmsQueueService */
    protected $queue;

    /** @var DmsIngestionService */
    protected $ingestion;

    public function __construct(DmsProcessingDb $helper = null, DmsQueueService $queue = null, DmsIngestionService $ingestion = null)
    {
        $this->h = $helper ? $helper : new DmsProcessingDb();
        $this->queue = $queue ? $queue : new DmsQueueService($this->h);
        $this->ingestion = $ingestion ? $ingestion : new DmsIngestionService($this->h, $this->queue);
    }

    /**
     * @param string $workerToken
     * @return array
     */
    public function workOnce($workerToken = '')
    {
        $job = $this->queue->claimNextSafe($workerToken !== '' ? $workerToken : ('cli_' . gethostname() . '_' . getmypid()));
        if (!$job) {
            return array('success' => true, 'processed' => false, 'message' => 'No jobs available.');
        }
        return $this->processJob($job);
    }

    /**
     * @param array $job
     * @return array
     */
    public function processJob(array $job)
    {
        $jobId = (int) ($job['id'] ?? 0);
        $type = (string) ($job['job_type'] ?? '');
        $documentId = (int) ($job['document_id'] ?? 0);
        $versionId = (int) ($job['version_id'] ?? 0);
        $ingestionJobId = (int) ($job['ingestion_job_id'] ?? 0);

        try {
            switch ($type) {
                case 'malware_scan':
                    $result = $this->handleMalwareScan($documentId, $versionId, $ingestionJobId);
                    break;
                case 'duplicate_check':
                    $result = $this->handleDuplicateCheck($documentId, $versionId, $ingestionJobId, $job);
                    break;
                case 'text_extract':
                    $result = $this->handleTextExtract($documentId, $versionId, $ingestionJobId);
                    break;
                case 'ocr':
                    $result = $this->handleOcr($documentId, $versionId, $ingestionJobId);
                    break;
                case 'metadata_prepare':
                    $result = $this->handleMetadataPrepare($documentId, $versionId, $ingestionJobId);
                    break;
                case 'search_index':
                    $result = $this->handleSearchIndex($documentId, $versionId, $ingestionJobId);
                    break;
                default:
                    $result = array('success' => false, 'error_code' => 'UNKNOWN_JOB', 'safe_error_message' => 'Unknown job type.', 'retryable' => false);
            }
        } catch (\Throwable $e) {
            log_message('error', 'DmsProcessingWorker::processJob exception: ' . $e->getMessage());
            $result = array(
                'success' => false,
                'error_code' => 'WORKER_EXCEPTION',
                'safe_error_message' => 'Processing failed unexpectedly.',
                'retryable' => true,
            );
        }

        if (!empty($result['success'])) {
            $this->queue->complete($jobId, isset($result['summary']) ? $result['summary'] : array('status' => 'ok'));
            return array('success' => true, 'processed' => true, 'job_id' => $jobId, 'job_type' => $type, 'result' => $result);
        }

        $retryable = !isset($result['retryable']) || !empty($result['retryable']);
        $this->queue->fail(
            $jobId,
            (string) ($result['error_code'] ?? 'PROCESSING_FAILED'),
            (string) ($result['safe_error_message'] ?? 'Processing failed.'),
            $retryable
        );
        if ($ingestionJobId > 0 && empty($result['soft_fail'])) {
            $this->ingestion->updateIngestionStatus($ingestionJobId, !empty($result['ingestion_status']) ? $result['ingestion_status'] : 'failed', array(
                'error_code' => $result['error_code'] ?? null,
                'safe_error_message' => $result['safe_error_message'] ?? null,
            ));
        }
        return array('success' => false, 'processed' => true, 'job_id' => $jobId, 'job_type' => $type, 'result' => $result);
    }

    /**
     * @param int $documentId
     * @param int $versionId
     * @return array
     */
    protected function resolveFile($documentId, $versionId)
    {
        $doc = $this->h->loadDocument($documentId);
        $ver = $versionId > 0 ? $this->h->loadVersion($versionId) : array();
        $relative = '';
        if (!empty($ver['file_path'])) {
            $relative = (string) $ver['file_path'];
        } elseif (!empty($doc['storage_path'])) {
            $relative = (string) $doc['storage_path'];
        } elseif (!empty($doc['file_path'])) {
            $relative = (string) $doc['file_path'];
        }
        $absolute = $this->h->resolveAbsolutePath($relative);
        $hash = (string) ($ver['file_hash'] ?? $doc['file_hash'] ?? '');
        if ($hash === '' && $absolute !== '' && is_file($absolute)) {
            $hash = hash_file('sha256', $absolute);
        }
        $mime = (string) ($ver['mime_type'] ?? $doc['mime_type'] ?? $doc['file_type'] ?? '');
        $name = (string) ($ver['file_name'] ?? $doc['file_name'] ?? '');
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        return array(
            'document' => $doc,
            'version' => $ver,
            'relative' => $relative,
            'absolute' => $absolute,
            'hash' => $hash,
            'mime' => $mime,
            'extension' => $ext,
            'size' => (int) ($ver['file_size'] ?? $doc['file_size'] ?? 0),
        );
    }

    protected function handleMalwareScan($documentId, $versionId, $ingestionJobId)
    {
        $this->h->setDocumentProcessingStatus($documentId, 'security_scanning');
        $this->ingestion->updateIngestionStatus($ingestionJobId, 'security_scanning');
        $file = $this->resolveFile($documentId, $versionId);
        $scanner = new DmsClamAvScanner($this->h);
        $scan = $scanner->scan($file['absolute']);
        $status = (string) ($scan['status'] ?? 'failed');
        $now = $this->h->now();

        if ($this->h->tableExists('dms_file_security_scans')) {
            $this->h->db()->table('dms_file_security_scans')->insert($this->h->filterColumns('dms_file_security_scans', array(
                'document_id' => $documentId,
                'version_id' => $versionId > 0 ? $versionId : null,
                'scan_provider' => (string) ($scan['provider'] ?? 'clamav'),
                'scan_status' => $status,
                'threat_name' => $scan['threat_name'] ?? null,
                'safe_message' => $scan['safe_message'] ?? null,
                'scanned_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            )));
        }

        if ($status === 'clean') {
            $docRow = $this->h->loadDocument($documentId);
            $qStatus = strtolower((string) ($docRow['quarantine_status'] ?? ''));
            if (in_array($qStatus, array('quarantined', 'pending_release'), true)) {
                $this->h->setDocumentProcessingStatus($documentId, 'completed', array('quarantine_status' => null));
                $this->h->writeAudit(array('document_id' => $documentId, 'action' => 'file_released', 'description' => 'Released from quarantine after clean rescan'));
            }
            $this->ingestion->addEvent($ingestionJobId, $documentId, $versionId, 'malware_scan_clean', 'clean', 'Malware scan clean.');
            $this->h->writeAudit(array('document_id' => $documentId, 'action' => 'malware_scan_clean', 'description' => 'Malware scan clean'));
            return array('success' => true, 'summary' => array('scan_status' => 'clean'));
        }

        if (in_array($status, array('disabled', 'not_configured'), true)) {
            $enabled = (bool) $this->h->cfg('malware_scan_enabled', false);
            $required = (bool) $this->h->cfg('malware_scan_required', false);
            $this->ingestion->addEvent($ingestionJobId, $documentId, $versionId, 'malware_scanner_unavailable', $status, (string) ($scan['safe_message'] ?? 'Scanner not configured.'));
            $this->h->writeAudit(array('document_id' => $documentId, 'action' => 'malware_scanner_unavailable', 'description' => 'Malware scanner not configured or disabled', 'severity' => 'warning'));
            // Fail closed whenever malware scanning is enabled or required.
            if ($enabled || $required) {
                $this->h->setDocumentProcessingStatus($documentId, 'scanner_unavailable');
                $this->ingestion->updateIngestionStatus($ingestionJobId, 'scanner_unavailable');
                return array(
                    'success' => false,
                    'error_code' => 'SCANNER_REQUIRED_UNAVAILABLE',
                    'safe_error_message' => 'Malware scanning is enabled but ClamAV is not configured/available. Mock clean scans are not allowed.',
                    'retryable' => true,
                    'ingestion_status' => 'scanner_unavailable',
                    'soft_fail' => true,
                );
            }
            // Explicitly disabled and not required: continue without falsely marking clean.
            return array('success' => true, 'summary' => array('scan_status' => $status));
        }

        if ($status === 'scanner_unavailable') {
            $this->h->setDocumentProcessingStatus($documentId, 'scanner_unavailable');
            $this->ingestion->updateIngestionStatus($ingestionJobId, 'scanner_unavailable');
            $this->h->notify(array(
                'target_role_key' => 'dms_admin',
                'document_id' => $documentId,
                'title' => 'Malware scanner unavailable',
                'message' => 'A document is waiting because the malware scanner is unavailable.',
                'notification_type' => 'warning',
            ));
            return array(
                'success' => false,
                'error_code' => 'SCANNER_UNAVAILABLE',
                'safe_error_message' => (string) ($scan['safe_message'] ?? 'Malware scanner is unavailable.'),
                'retryable' => true,
                'ingestion_status' => 'scanner_unavailable',
                'soft_fail' => true,
            );
        }

        if (in_array($status, array('infected', 'suspicious'), true)) {
            $this->h->setDocumentProcessingStatus($documentId, 'quarantined', array('quarantine_status' => 'quarantined'));
            $this->ingestion->updateIngestionStatus($ingestionJobId, 'quarantined');
            $this->queue->cancelPendingForIngestion($ingestionJobId);
            $this->ingestion->addEvent($ingestionJobId, $documentId, $versionId, 'file_quarantined', 'quarantined', 'File quarantined after malware scan.');
            $this->h->writeAudit(array('document_id' => $documentId, 'action' => 'file_quarantined', 'description' => 'File quarantined', 'severity' => 'critical'));
            $this->h->notify(array(
                'target_role_key' => 'dms_admin',
                'document_id' => $documentId,
                'title' => 'Document quarantined',
                'message' => 'A document was quarantined after a malware scan.',
                'notification_type' => 'danger',
                'priority' => 'high',
            ));
            return array(
                'success' => false,
                'error_code' => 'MALWARE_DETECTED',
                'safe_error_message' => 'File quarantined due to malware detection.',
                'retryable' => false,
                'ingestion_status' => 'quarantined',
            );
        }

        return array(
            'success' => false,
            'error_code' => 'SCAN_FAILED',
            'safe_error_message' => (string) ($scan['safe_message'] ?? 'Malware scan failed.'),
            'retryable' => true,
        );
    }

    protected function handleDuplicateCheck($documentId, $versionId, $ingestionJobId, array $job)
    {
        $this->h->setDocumentProcessingStatus($documentId, 'duplicate_check');
        $this->ingestion->updateIngestionStatus($ingestionJobId, 'duplicate_check');
        $file = $this->resolveFile($documentId, $versionId);
        $svc = new DmsDuplicateDetectionService($this->h);
        $result = $svc->registerAndDetect($documentId, $versionId, $file, array(
            'brand_id' => $job['brand_id'] ?? null,
            'branch_id' => $job['branch_id'] ?? null,
            'company_id' => $job['company_id'] ?? null,
            'created_by' => $job['created_by'] ?? null,
            'skip_if_new_version' => !empty($job['payload_decoded']['skip_if_new_version_flow']),
        ));
        if (!empty($result['duplicate_found'])) {
            $this->ingestion->updateIngestionStatus($ingestionJobId, 'duplicate_pending_decision');
            $this->h->setDocumentProcessingStatus($documentId, 'duplicate_pending_decision');
            $this->ingestion->addEvent($ingestionJobId, $documentId, $versionId, 'duplicate_detected', 'pending', 'Exact duplicate detected. Review required.');
            $this->h->writeAudit(array('document_id' => $documentId, 'action' => 'duplicate_detected', 'description' => 'Exact duplicate detected'));
            $this->h->notify(array(
                'target_role_key' => 'dms_admin',
                'document_id' => $documentId,
                'title' => 'Duplicate review required',
                'message' => 'An exact duplicate was detected and needs a decision.',
            ));
        }
        return array('success' => true, 'summary' => $result);
    }

    protected function handleTextExtract($documentId, $versionId, $ingestionJobId)
    {
        $this->h->setDocumentProcessingStatus($documentId, 'text_extracting');
        $this->ingestion->updateIngestionStatus($ingestionJobId, 'text_extracting');
        $svc = new DmsTextExtractionService($this->h);
        $result = $svc->extractForDocument($documentId, $versionId);
        if (empty($result['success'])) {
            $this->ingestion->addEvent($ingestionJobId, $documentId, $versionId, 'text_extraction_failed', 'failed', (string) ($result['safe_error_message'] ?? 'Text extraction failed.'));
            // Soft continue — OCR may still help.
            return array('success' => true, 'summary' => $result, 'soft' => true);
        }
        $this->ingestion->addEvent($ingestionJobId, $documentId, $versionId, 'text_extraction_completed', 'completed', 'Text extraction completed.');
        $this->h->writeAudit(array('document_id' => $documentId, 'action' => 'text_extraction_completed', 'description' => 'Text extraction completed'));
        return array('success' => true, 'summary' => $result);
    }

    protected function handleOcr($documentId, $versionId, $ingestionJobId)
    {
        $this->h->setDocumentProcessingStatus($documentId, 'ocr_processing');
        $this->ingestion->updateIngestionStatus($ingestionJobId, 'ocr_processing');
        $svc = new DmsOcrService($this->h);
        $result = $svc->processDocument($documentId, $versionId);
        if (!empty($result['skipped'])) {
            return array('success' => true, 'summary' => $result);
        }
        if (empty($result['success'])) {
            if (($result['status'] ?? '') === 'ocr_unavailable') {
                $this->h->setDocumentProcessingStatus($documentId, 'ocr_unavailable');
                $this->ingestion->updateIngestionStatus($ingestionJobId, 'ocr_unavailable');
                return array('success' => true, 'summary' => $result); // Do not fail upload pipeline
            }
            $this->ingestion->addEvent($ingestionJobId, $documentId, $versionId, 'ocr_failed', 'failed', (string) ($result['safe_error_message'] ?? 'OCR failed.'));
            return array(
                'success' => false,
                'error_code' => $result['error_code'] ?? 'OCR_FAILED',
                'safe_error_message' => $result['safe_error_message'] ?? 'OCR failed.',
                'retryable' => !empty($result['retryable']),
                'soft_fail' => true,
            );
        }
        if (!empty($result['needs_review'])) {
            $this->h->setDocumentProcessingStatus($documentId, 'metadata_review');
            $this->ingestion->updateIngestionStatus($ingestionJobId, 'metadata_review');
            $this->h->notify(array(
                'target_role_key' => 'dms_admin',
                'document_id' => $documentId,
                'title' => 'OCR review required',
                'message' => 'OCR completed with low confidence and needs review.',
            ));
        }
        $this->ingestion->addEvent($ingestionJobId, $documentId, $versionId, 'ocr_completed', 'completed', 'OCR completed.');
        $this->h->writeAudit(array('document_id' => $documentId, 'action' => 'ocr_completed', 'description' => 'OCR completed'));
        return array('success' => true, 'summary' => $result);
    }

    protected function handleMetadataPrepare($documentId, $versionId, $ingestionJobId)
    {
        $this->h->setDocumentProcessingStatus($documentId, 'metadata_review');
        $svc = new DmsMetadataReviewService($this->h);
        $result = $svc->prepareSuggestionsFromExtraction($documentId, $versionId);
        if (!empty($result['review_required'])) {
            $this->ingestion->updateIngestionStatus($ingestionJobId, 'metadata_review');
            $this->h->notify(array(
                'target_role_key' => 'dms_admin',
                'document_id' => $documentId,
                'title' => 'Metadata review required',
                'message' => 'Suggested metadata is ready for review.',
            ));
        }
        return array('success' => true, 'summary' => $result);
    }

    protected function handleSearchIndex($documentId, $versionId, $ingestionJobId)
    {
        $this->h->setDocumentProcessingStatus($documentId, 'indexing');
        $this->ingestion->updateIngestionStatus($ingestionJobId, 'indexing');
        $svc = new DmsSearchIndexService($this->h);
        $result = $svc->indexDocument($documentId, $versionId);
        if (empty($result['success'])) {
            return array(
                'success' => false,
                'error_code' => $result['error_code'] ?? 'INDEX_FAILED',
                'safe_error_message' => $result['safe_error_message'] ?? 'Search indexing failed.',
                'retryable' => true,
                'soft_fail' => true,
            );
        }
        $doc = $this->h->loadDocument($documentId);
        $finalStatus = 'completed';
        if (strtolower((string) ($doc['quarantine_status'] ?? '')) === 'quarantined') {
            $finalStatus = 'quarantined';
        } elseif (strtolower((string) ($doc['processing_status'] ?? '')) === 'duplicate_pending_decision') {
            $finalStatus = 'duplicate_pending_decision';
        }
        $this->h->setDocumentProcessingStatus($documentId, $finalStatus);
        $this->ingestion->updateIngestionStatus($ingestionJobId, $finalStatus);
        $this->ingestion->addEvent($ingestionJobId, $documentId, $versionId, 'search_indexed', 'completed', 'Search index updated.');
        $this->h->writeAudit(array('document_id' => $documentId, 'action' => 'search_indexed', 'description' => 'Search index updated'));
        return array('success' => true, 'summary' => $result);
    }
}
