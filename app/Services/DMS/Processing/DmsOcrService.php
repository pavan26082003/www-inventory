<?php

namespace App\Services\Dms\Processing;

use App\Services\Dms\Processing\Providers\DmsPdfToTextExtractor;
use App\Services\Dms\Processing\Providers\DmsTesseractOcrProvider;

/**
 * OCR orchestration with review thresholds from config (not hardcoded in controllers).
 * PHP 7.4.33 compatible.
 */
class DmsOcrService
{
    /** @var DmsProcessingDb */
    protected $h;

    public function __construct(DmsProcessingDb $helper = null)
    {
        $this->h = $helper ? $helper : new DmsProcessingDb();
    }

    /**
     * @param int   $documentId
     * @param int   $versionId
     * @param array $options
     * @return array
     */
    public function processDocument($documentId, $versionId, array $options = array())
    {
        if (!$this->h->tableExists('dms_ocr_results')) {
            return array('success' => false, 'status' => 'ocr_unavailable', 'error_code' => 'TABLE_MISSING', 'safe_error_message' => 'OCR storage is not installed.');
        }

        $doc = $this->h->loadDocument($documentId);
        $ver = $versionId > 0 ? $this->h->loadVersion($versionId) : array();
        $relative = (string) ($ver['file_path'] ?? $doc['storage_path'] ?? $doc['file_path'] ?? '');
        $absolute = $this->h->resolveAbsolutePath($relative);
        $name = (string) ($ver['file_name'] ?? $doc['file_name'] ?? '');
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $mime = strtolower((string) ($ver['mime_type'] ?? $doc['mime_type'] ?? ''));

        $imageExt = array('png', 'jpg', 'jpeg', 'tif', 'tiff', 'bmp', 'gif', 'webp');
        $isImage = in_array($ext, $imageExt, true) || strpos($mime, 'image/') === 0;
        $isPdf = ($ext === 'pdf' || $mime === 'application/pdf');

        // Skip OCR for searchable PDFs.
        if ($isPdf && empty($options['force'])) {
            $textSvc = new DmsTextExtractionService($this->h);
            $existing = $textSvc->getExtractedText($documentId, $versionId);
            $probe = new DmsPdfToTextExtractor($this->h);
            if ($probe->hasMeaningfulText($existing)) {
                return array('success' => true, 'skipped' => true, 'reason' => 'searchable_pdf', 'needs_review' => false);
            }
        }

        if (!$isImage && !$isPdf) {
            return array('success' => true, 'skipped' => true, 'reason' => 'not_ocr_candidate');
        }

        $provider = new DmsTesseractOcrProvider($this->h);
        $ocr = $provider->recognize($absolute, array(
            'language' => (string) ($options['language'] ?? $this->h->cfg('ocr_languages', 'eng')),
        ));
        if (empty($ocr['success'])) {
            return $ocr;
        }

        $avg = (float) ($ocr['avg_confidence'] ?? 0);
        $reviewThreshold = (float) $this->h->cfg('ocr_review_confidence', 70);
        $needsReview = $avg < $reviewThreshold;
        $now = $this->h->now();

        try {
            if ($versionId > 0) {
                $old = $this->h->db()->table('dms_ocr_results')->where('document_id', (int) $documentId)->where('version_id', (int) $versionId)->get()->getResultArray();
                foreach ($old as $oldRow) {
                    // Preserve original OCR output historically by keeping rows; mark superseded via status.
                    $this->h->db()->table('dms_ocr_results')->where('id', (int) $oldRow['id'])->update(array(
                        'status' => 'superseded',
                        'updated_at' => $now,
                    ));
                }
            }
            $this->h->db()->table('dms_ocr_results')->insert($this->h->filterColumns('dms_ocr_results', array(
                'document_id' => (int) $documentId,
                'version_id' => $versionId > 0 ? (int) $versionId : null,
                'provider_name' => (string) ($ocr['provider_name'] ?? 'tesseract'),
                'language' => (string) ($ocr['language'] ?? ''),
                'status' => $needsReview ? 'review_required' : 'completed',
                'avg_confidence' => $avg,
                'needs_review' => $needsReview ? 1 : 0,
                'raw_text' => (string) ($ocr['text'] ?? ''),
                'created_at' => $now,
                'updated_at' => $now,
            )));
            $ocrId = (int) $this->h->db()->insertID();
            if ($this->h->tableExists('dms_ocr_pages') && !empty($ocr['pages']) && is_array($ocr['pages'])) {
                foreach ($ocr['pages'] as $page) {
                    $this->h->db()->table('dms_ocr_pages')->insert($this->h->filterColumns('dms_ocr_pages', array(
                        'ocr_result_id' => $ocrId,
                        'document_id' => (int) $documentId,
                        'version_id' => $versionId > 0 ? (int) $versionId : null,
                        'page_number' => (int) ($page['page_number'] ?? 1),
                        'page_text' => (string) ($page['page_text'] ?? ''),
                        'confidence' => isset($page['confidence']) ? (float) $page['confidence'] : null,
                        'orientation' => $page['orientation'] ?? null,
                        'rotation' => isset($page['rotation']) ? (int) $page['rotation'] : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    )));
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'DmsOcrService persist failed: ' . $e->getMessage());
            return array('success' => false, 'error_code' => 'OCR_PERSIST_FAILED', 'safe_error_message' => 'Unable to store OCR results.', 'retryable' => true);
        }

        return array(
            'success' => true,
            'ocr_result_id' => $ocrId,
            'avg_confidence' => $avg,
            'needs_review' => $needsReview,
            'status' => $needsReview ? 'review_required' : 'completed',
        );
    }

    /**
     * @param int    $ocrResultId
     * @param string $correctedText
     * @param int    $actorId
     * @return array
     */
    public function saveCorrection($ocrResultId, $correctedText, $actorId)
    {
        if (!$this->h->tableExists('dms_ocr_results')) {
            return array('success' => false, 'message' => 'OCR storage missing.');
        }
        $now = $this->h->now();
        try {
            $row = $this->h->db()->table('dms_ocr_results')->where('id', (int) $ocrResultId)->get()->getRowArray();
            if (empty($row)) {
                return array('success' => false, 'message' => 'OCR result not found.');
            }
            $this->h->db()->table('dms_ocr_results')->where('id', (int) $ocrResultId)->update($this->h->filterColumns('dms_ocr_results', array(
                'corrected_text' => (string) $correctedText,
                'corrected_by' => (int) $actorId,
                'corrected_at' => $now,
                'needs_review' => 0,
                'status' => 'corrected',
                'updated_at' => $now,
            )));
            $this->h->writeAudit(array(
                'document_id' => (int) ($row['document_id'] ?? 0),
                'action' => 'ocr_corrected',
                'description' => 'OCR text corrected by authorized user',
                'created_by' => (int) $actorId,
            ));
            return array('success' => true, 'message' => 'OCR correction saved.');
        } catch (\Throwable $e) {
            log_message('error', 'DmsOcrService::saveCorrection failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to save OCR correction.');
        }
    }
}
