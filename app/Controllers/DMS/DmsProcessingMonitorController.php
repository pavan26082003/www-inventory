<?php

namespace App\Controllers\Dms;

use App\Services\Dms\Processing\DmsDuplicateDetectionService;
use App\Services\Dms\Processing\DmsMetadataReviewService;
use App\Services\Dms\Processing\DmsOcrService;
use App\Services\Dms\Processing\DmsPermissionAwareSearchService;
use App\Services\Dms\Processing\DmsProcessingMonitorService;
use App\Services\Dms\Processing\DmsQueueService;
use App\Services\Dms\Processing\DmsSearchIndexService;

/**
 * Processing Monitor — permission-gated queue / review UI APIs.
 * PHP 7.4.33 compatible.
 */
class DmsProcessingMonitorController extends DmsBaseController
{
    public function page()
    {
        $denied = $this->requireDmsPageAccess('processing-monitor');
        if ($denied !== null) {
            return $denied;
        }
        return $this->renderPagePartial('dms/pages/processing_monitor', array(
            'page_slug' => 'processing-monitor',
            'page_title' => 'Processing Monitor',
            'module_group' => 'Governance',
        ));
    }

    public function data()
    {
        $denied = $this->requireDmsPermission('dms.processing.monitor', 'processing_monitor');
        if ($denied !== null) {
            return $denied;
        }
        return $this->safeJson(function () {
            $tab = trim((string) $this->request->getGet('tab'));
            if ($tab === '') {
                $tab = 'queue';
            }
            $filters = array(
                'job_type' => trim((string) $this->request->getGet('job_type')),
                'document_id' => (int) $this->request->getGet('document_id'),
                'date_from' => trim((string) $this->request->getGet('date_from')),
                'date_to' => trim((string) $this->request->getGet('date_to')),
                'min_attempts' => (int) $this->request->getGet('min_attempts'),
                'brand_id' => (int) ($this->userContext()['brand_id'] ?? 0),
                'branch_id' => (int) ($this->userContext()['branch_id'] ?? 0),
                'limit' => 50,
            );
            $svc = new DmsProcessingMonitorService();
            $list = $svc->listForTab($tab, $filters);
            return $this->jsonSuccess(array(
                'tab' => $tab,
                'stats' => $svc->stats(),
                'items' => $list['items'] ?? array(),
                'message' => $list['message'] ?? '',
                'runtime' => \Config\DmsProcessing::runtimeStatus(),
            ), 200, 'Processing monitor data loaded.');
        });
    }

    public function retry()
    {
        $denied = $this->requireDmsPermission('dms.processing.retry', 'processing_retry');
        if ($denied !== null) {
            return $denied;
        }
        return $this->safeJson(function () {
            $payload = $this->collectPayload();
            $jobId = (int) ($payload['job_id'] ?? 0);
            if ($jobId <= 0) {
                return $this->jsonError('Job ID is required.', 400);
            }
            if (!$this->canAccessQueueJob($jobId)) {
                return $this->permissionDenied('processing_retry', 0);
            }
            $res = (new DmsQueueService())->retry($jobId);
            $this->writeControllerAudit(array(
                'action' => 'job_retried',
                'description' => 'Processing job retried: #' . $jobId,
            ));
            return !empty($res['success'])
                ? $this->jsonSuccess($res, 200, (string) ($res['message'] ?? 'Retried.'))
                : $this->jsonError((string) ($res['message'] ?? 'Retry failed.'), 400);
        });
    }

    public function cancel()
    {
        $denied = $this->requireDmsPermission('dms.processing.cancel', 'processing_cancel');
        if ($denied !== null) {
            return $denied;
        }
        return $this->safeJson(function () {
            $payload = $this->collectPayload();
            $jobId = (int) ($payload['job_id'] ?? 0);
            if ($jobId <= 0) {
                return $this->jsonError('Job ID is required.', 400);
            }
            if (!$this->canAccessQueueJob($jobId)) {
                return $this->permissionDenied('processing_cancel', 0);
            }
            $res = (new DmsQueueService())->cancel($jobId);
            $this->writeControllerAudit(array(
                'action' => 'job_cancelled',
                'description' => 'Processing job cancelled: #' . $jobId,
            ));
            return !empty($res['success'])
                ? $this->jsonSuccess($res, 200, (string) ($res['message'] ?? 'Cancelled.'))
                : $this->jsonError((string) ($res['message'] ?? 'Cancel failed.'), 400);
        });
    }

    public function releaseQuarantine()
    {
        $denied = $this->requireDmsPermission('dms.quarantine.release', 'quarantine_release');
        if ($denied !== null) {
            return $denied;
        }
        return $this->safeJson(function () {
            $payload = $this->collectPayload();
            $documentId = (int) ($payload['document_id'] ?? 0);
            if ($documentId <= 0) {
                return $this->jsonError('Document ID is required.', 400);
            }
            if (!$this->hasDocumentPermission($documentId, 'manage')) {
                return $this->permissionDenied('quarantine_release', $documentId);
            }
            $ctx = $this->userContext();
            $res = (new DmsProcessingMonitorService())->releaseQuarantine($documentId, (int) ($ctx['user_id'] ?? 0));
            return !empty($res['success'])
                ? $this->jsonSuccess($res, 200, (string) ($res['message'] ?? 'Queued.'))
                : $this->jsonError((string) ($res['message'] ?? 'Release failed.'), 400);
        });
    }

    public function duplicateDecision()
    {
        $denied = $this->requireDmsPermission('dms.ingestion.manage', 'duplicate_decision');
        if ($denied !== null) {
            return $denied;
        }
        return $this->safeJson(function () {
            $payload = $this->collectPayload();
            $id = (int) ($payload['decision_id'] ?? 0);
            $decision = (string) ($payload['decision'] ?? '');
            $notes = (string) ($payload['notes'] ?? '');
            $ctx = $this->userContext();
            $res = (new DmsDuplicateDetectionService())->applyDecision($id, $decision, (int) ($ctx['user_id'] ?? 0), $notes);
            return !empty($res['success'])
                ? $this->jsonSuccess($res, 200, (string) ($res['message'] ?? 'Saved.'))
                : $this->jsonError((string) ($res['message'] ?? 'Failed.'), 400);
        });
    }

    public function reviewMetadata()
    {
        $denied = $this->requireDmsPermission('dms.metadata.review', 'metadata_review');
        if ($denied !== null) {
            return $denied;
        }
        return $this->safeJson(function () {
            $payload = $this->collectPayload();
            $suggestionId = (int) ($payload['suggestion_id'] ?? 0);
            $action = (string) ($payload['action'] ?? '');
            $corrected = (string) ($payload['corrected_value'] ?? '');
            $ctx = $this->userContext();
            $res = (new DmsMetadataReviewService())->reviewSuggestion($suggestionId, $action, (int) ($ctx['user_id'] ?? 0), $corrected);
            return !empty($res['success'])
                ? $this->jsonSuccess($res, 200, (string) ($res['message'] ?? 'Saved.'))
                : $this->jsonError((string) ($res['message'] ?? 'Failed.'), 400);
        });
    }

    public function correctOcr()
    {
        $denied = $this->requireDmsPermission('dms.ocr.review', 'ocr_review');
        if ($denied !== null) {
            return $denied;
        }
        return $this->safeJson(function () {
            $payload = $this->collectPayload();
            $ocrId = (int) ($payload['ocr_result_id'] ?? 0);
            $text = (string) ($payload['corrected_text'] ?? '');
            $ctx = $this->userContext();
            $res = (new DmsOcrService())->saveCorrection($ocrId, $text, (int) ($ctx['user_id'] ?? 0));
            return !empty($res['success'])
                ? $this->jsonSuccess($res, 200, (string) ($res['message'] ?? 'Saved.'))
                : $this->jsonError((string) ($res['message'] ?? 'Failed.'), 400);
        });
    }

    public function reprocessOcr()
    {
        $denied = $this->requireDmsPermission('dms.ocr.reprocess', 'ocr_reprocess');
        if ($denied !== null) {
            return $denied;
        }
        return $this->safeJson(function () {
            $payload = $this->collectPayload();
            $documentId = (int) ($payload['document_id'] ?? 0);
            $versionId = (int) ($payload['version_id'] ?? 0);
            $language = (string) ($payload['language'] ?? '');
            if ($documentId <= 0) {
                return $this->jsonError('Document ID is required.', 400);
            }
            if (!$this->hasDocumentPermission($documentId, 'edit') && !$this->hasDocumentPermission($documentId, 'manage')) {
                return $this->permissionDenied('ocr_reprocess', $documentId);
            }
            $opts = array('force' => true);
            if ($language !== '') {
                $opts['language'] = $language;
            }
            $res = (new DmsOcrService())->processDocument($documentId, $versionId, $opts);
            $this->writeControllerAudit(array(
                'document_id' => $documentId,
                'action' => 'ocr_reprocessed',
                'description' => 'OCR reprocessed',
            ));
            return !empty($res['success'])
                ? $this->jsonSuccess($res, 200, 'OCR reprocessed.')
                : $this->jsonError((string) ($res['safe_error_message'] ?? 'OCR failed.'), 400, array(
                    'error_code' => $res['error_code'] ?? 'OCR_FAILED',
                ));
        });
    }

    public function search()
    {
        $denied = $this->requireDmsPermission('dms.search.use', 'search_use');
        if ($denied !== null) {
            return $denied;
        }
        return $this->safeJson(function () {
            $q = trim((string) $this->request->getGet('q'));
            $ctx = $this->userContext();
            $self = $this;
            $res = (new DmsPermissionAwareSearchService())->search($q, $ctx, function ($documentId) use ($self) {
                return $self->hasDocumentPermission((int) $documentId, 'view');
            }, array('limit' => 25));
            return $this->jsonSuccess($res, 200, 'Search completed.');
        });
    }

    public function rebuildIndex()
    {
        $denied = $this->requireDmsPermission('dms.index.manage', 'index_manage');
        if ($denied !== null) {
            return $denied;
        }
        return $this->safeJson(function () {
            $res = (new DmsSearchIndexService())->rebuildAll(200);
            $this->writeControllerAudit(array(
                'action' => 'search_reindexed',
                'description' => 'Search index rebuild requested',
            ));
            return !empty($res['success'])
                ? $this->jsonSuccess($res, 200, 'Index rebuild completed.')
                : $this->jsonError((string) ($res['message'] ?? 'Rebuild failed.'), 400);
        });
    }

    /**
     * @param int $jobId
     * @return bool
     */
    protected function canAccessQueueJob($jobId)
    {
        $ctx = $this->userContext();
        if (!empty($ctx['is_admin']) || $this->isDmsAdminRole((string) ($ctx['role_key'] ?? ''))) {
            return true;
        }
        try {
            if (!$this->tableExists('dms_processing_queue')) {
                return false;
            }
            $db = $this->dmsDb();
            $row = $db->table('dms_processing_queue')->where('id', (int) $jobId)->get()->getRowArray();
            if (empty($row)) {
                return false;
            }
            $docId = (int) ($row['document_id'] ?? 0);
            if ($docId > 0) {
                return $this->hasDocumentPermission($docId, 'view');
            }
            $brandId = (int) ($ctx['brand_id'] ?? 0);
            $branchId = (int) ($ctx['branch_id'] ?? 0);
            if ($brandId > 0 && (int) ($row['brand_id'] ?? 0) > 0 && (int) $row['brand_id'] !== $brandId) {
                return false;
            }
            if ($branchId > 0 && (int) ($row['branch_id'] ?? 0) > 0 && (int) $row['branch_id'] !== $branchId) {
                return false;
            }
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
