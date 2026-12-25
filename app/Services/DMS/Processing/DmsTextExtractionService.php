<?php

namespace App\Services\Dms\Processing;

use App\Services\Dms\Processing\Providers\DmsPdfToTextExtractor;

/**
 * Text extraction persistence service.
 * PHP 7.4.33 compatible.
 */
class DmsTextExtractionService
{
    /** @var DmsProcessingDb */
    protected $h;

    public function __construct(DmsProcessingDb $helper = null)
    {
        $this->h = $helper ? $helper : new DmsProcessingDb();
    }

    /**
     * @param int $documentId
     * @param int $versionId
     * @return array
     */
    public function extractForDocument($documentId, $versionId)
    {
        if (!$this->h->tableExists('dms_text_extractions')) {
            return array('success' => false, 'error_code' => 'TABLE_MISSING', 'safe_error_message' => 'Text extraction storage is not installed.');
        }
        $doc = $this->h->loadDocument($documentId);
        $ver = $versionId > 0 ? $this->h->loadVersion($versionId) : array();
        $relative = (string) ($ver['file_path'] ?? $doc['storage_path'] ?? $doc['file_path'] ?? '');
        $absolute = $this->h->resolveAbsolutePath($relative);
        $name = (string) ($ver['file_name'] ?? $doc['file_name'] ?? '');
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $mime = (string) ($ver['mime_type'] ?? $doc['mime_type'] ?? '');

        $extractor = new DmsPdfToTextExtractor($this->h);
        $result = $extractor->extract($absolute, $mime, $ext, array());
        $now = $this->h->now();

        try {
            // Replace prior extraction for this version when re-run.
            if ($versionId > 0) {
                $this->h->db()->table('dms_text_extractions')->where('document_id', (int) $documentId)->where('version_id', (int) $versionId)->delete();
            }
            $this->h->db()->table('dms_text_extractions')->insert($this->h->filterColumns('dms_text_extractions', array(
                'document_id' => (int) $documentId,
                'version_id' => $versionId > 0 ? (int) $versionId : null,
                'extractor_name' => (string) ($result['extractor_name'] ?? 'unknown'),
                'extractor_version' => (string) ($result['extractor_version'] ?? ''),
                'status' => (string) ($result['status'] ?? (!empty($result['success']) ? 'completed' : 'failed')),
                'page_count' => isset($result['page_count']) ? (int) $result['page_count'] : null,
                'character_count' => isset($result['character_count']) ? (int) $result['character_count'] : strlen((string) ($result['text'] ?? '')),
                'extracted_text' => (string) ($result['text'] ?? ''),
                'error_code' => $result['error_code'] ?? null,
                'safe_error_message' => $result['safe_error_message'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            )));
        } catch (\Throwable $e) {
            log_message('error', 'DmsTextExtractionService persist failed: ' . $e->getMessage());
            return array('success' => false, 'error_code' => 'PERSIST_FAILED', 'safe_error_message' => 'Unable to store extracted text.');
        }

        return $result;
    }

    /**
     * @param int $documentId
     * @param int $versionId
     * @return string
     */
    public function getExtractedText($documentId, $versionId = 0)
    {
        if (!$this->h->tableExists('dms_text_extractions')) {
            return '';
        }
        try {
            $builder = $this->h->db()->table('dms_text_extractions')->where('document_id', (int) $documentId)->where('status', 'completed');
            if ($versionId > 0) {
                $builder->where('version_id', (int) $versionId);
            }
            $row = $builder->orderBy('id', 'DESC')->get()->getRowArray();
            return is_array($row) ? (string) ($row['extracted_text'] ?? '') : '';
        } catch (\Throwable $e) {
            return '';
        }
    }
}
