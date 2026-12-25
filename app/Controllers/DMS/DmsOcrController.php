<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsOcrModel;

/**
 * OCR / metadata intelligence controller.
 * PHP 7.4.33 compatible.
 */
class DmsOcrController extends DmsBaseController
{
    /** @var DmsOcrModel */
    protected $ocrModel;

    /**
     * @return DmsOcrModel
     */
    protected function model()
    {
        if (!$this->ocrModel) {
            $this->ocrModel = new DmsOcrModel();
        }
        return $this->ocrModel;
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function data()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.ocr.view', 'ocr_view');
            if ($denied !== null) { return $denied; }
            return $this->jsonSuccess($this->model()->getOcrBootstrap());
        });
    }

    /**
     * @param int $documentId
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function document($documentId)
    {
        return $this->safeJson(function () use ($documentId) {
            $denied = $this->requireDmsPermission('dms.ocr.view', 'ocr_document', (int) $documentId);
            if ($denied !== null) { return $denied; }
            return $this->respondModelResult($this->model()->getDocumentOcr((int) $documentId));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function reviewQueue()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.ocr.view', 'ocr_review_queue');
            if ($denied !== null) { return $denied; }
            return $this->jsonSuccess(array('items' => $this->model()->getPendingReviewQueue(100)));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function queue()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }
        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? 0);
            $denied = $this->requireDmsPermission('dms.ocr.run', 'ocr_queue', $documentId);
            if ($denied !== null) { return $denied; }
            return $this->respondModelResult($this->model()->queueOcrJob($documentId, $payload));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function process()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }
        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? 0);
            $denied = $this->requireDmsPermission('dms.ocr.run', 'ocr_process', $documentId);
            if ($denied !== null) { return $denied; }
            return $this->respondModelResult($this->model()->processDocumentOcr($documentId, $payload));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function run()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }
        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $denied = $this->requireDmsPermission('dms.ocr.run', 'ocr_run');
            if ($denied !== null) { return $denied; }
            return $this->respondModelResult($this->model()->runOcrJob((int) ($payload['job_id'] ?? 0)));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function applyCandidates()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }
        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $denied = $this->requireDmsPermission('dms.ocr.apply', 'ocr_apply_metadata', (int) ($payload['document_id'] ?? 0));
            if ($denied !== null) { return $denied; }
            $ids = isset($payload['candidate_ids']) && is_array($payload['candidate_ids']) ? $payload['candidate_ids'] : array();
            return $this->respondModelResult($this->model()->applyFieldCandidates((int) ($payload['document_id'] ?? 0), $ids));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function rejectCandidates()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }
        return $this->safeJson(function () {
            $payload = $this->collectPostPayload();
            $denied = $this->requireDmsPermission('dms.ocr.apply', 'ocr_reject_metadata', (int) ($payload['document_id'] ?? 0));
            if ($denied !== null) { return $denied; }
            $ids = isset($payload['candidate_ids']) && is_array($payload['candidate_ids']) ? $payload['candidate_ids'] : array();
            return $this->respondModelResult($this->model()->rejectFieldCandidates((int) ($payload['document_id'] ?? 0), $ids));
        });
    }
}
