<?php

namespace App\Services\Dms\Processing;

/**
 * Dedicated processing search index + legacy dms_search_index sync.
 * PHP 7.4.33 compatible.
 */
class DmsSearchIndexService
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
    public function indexDocument($documentId, $versionId = 0)
    {
        $doc = $this->h->loadDocument($documentId);
        if (empty($doc)) {
            return array('success' => false, 'error_code' => 'DOC_MISSING', 'safe_error_message' => 'Document not found for indexing.');
        }

        $textSvc = new DmsTextExtractionService($this->h);
        $extracted = $textSvc->getExtractedText($documentId, $versionId);
        $ocrText = '';
        if ($this->h->tableExists('dms_ocr_results')) {
            try {
                $ocr = $this->h->db()->table('dms_ocr_results')->where('document_id', (int) $documentId)
                    ->orderBy('id', 'DESC')->get()->getRowArray();
                if (!empty($ocr)) {
                    $ocrText = (string) (($ocr['corrected_text'] ?? '') !== '' ? $ocr['corrected_text'] : ($ocr['raw_text'] ?? ''));
                }
            } catch (\Throwable $e) {
                $ocrText = '';
            }
        }

        $metaBits = array();
        foreach (array('document_type', 'category', 'department', 'module_name', 'related_record_no') as $k) {
            if (!empty($doc[$k])) {
                $metaBits[] = (string) $doc[$k];
            }
        }
        $title = (string) ($doc['document_title'] ?? $doc['title'] ?? '');
        $searchBlob = trim(implode("\n", array_filter(array(
            $title,
            (string) ($doc['document_no'] ?? ''),
            (string) ($doc['file_name'] ?? ''),
            implode(' ', $metaBits),
            $extracted,
            $ocrText,
        ))));

        $now = $this->h->now();
        $row = array(
            'document_id' => (int) $documentId,
            'version_id' => $versionId > 0 ? (int) $versionId : null,
            'company_id' => isset($doc['company_id']) ? (int) $doc['company_id'] : null,
            'brand_id' => isset($doc['brand_id']) ? (int) $doc['brand_id'] : null,
            'branch_id' => isset($doc['branch_id']) ? (int) $doc['branch_id'] : null,
            'title_text' => $title,
            'document_no' => (string) ($doc['document_no'] ?? ''),
            'file_name' => (string) ($doc['file_name'] ?? ''),
            'category_text' => (string) ($doc['category'] ?? ''),
            'document_type' => (string) ($doc['document_type'] ?? ''),
            'tags_text' => (string) ($doc['tags'] ?? ''),
            'metadata_text' => implode(' | ', $metaBits),
            'extracted_text' => $extracted,
            'ocr_text' => $ocrText,
            'owner_user_id' => isset($doc['owner_user_id']) ? (int) $doc['owner_user_id'] : (isset($doc['uploaded_by']) ? (int) $doc['uploaded_by'] : null),
            'subject_user_id' => isset($doc['subject_user_id']) ? (int) $doc['subject_user_id'] : null,
            'department' => (string) ($doc['department'] ?? ''),
            'security_level' => (string) ($doc['security_level'] ?? $doc['confidentiality'] ?? ''),
            'module_context' => (string) ($doc['module_name'] ?? ''),
            'source_record_no' => (string) ($doc['related_record_no'] ?? ''),
            'compliance_text' => (string) ($doc['compliance_area'] ?? ''),
            'lifecycle_status' => (string) ($doc['lifecycle_status'] ?? $doc['status'] ?? ''),
            'search_blob' => $searchBlob,
            'index_status' => 'indexed',
            'indexed_at' => $now,
            'updated_at' => $now,
        );

        try {
            if ($this->h->tableExists('dms_processing_search_index')) {
                $existing = $this->h->db()->table('dms_processing_search_index')->where('document_id', (int) $documentId)->get()->getRowArray();
                if (!empty($existing['id'])) {
                    $this->h->db()->table('dms_processing_search_index')->where('id', (int) $existing['id'])
                        ->update($this->h->filterColumns('dms_processing_search_index', $row));
                } else {
                    $row['created_at'] = $now;
                    $this->h->db()->table('dms_processing_search_index')->insert($this->h->filterColumns('dms_processing_search_index', $row));
                }
            }

            if ($this->h->tableExists('dms_search_index')) {
                $legacy = array(
                    'document_id' => (int) $documentId,
                    'title_text' => $title,
                    'document_no' => (string) ($doc['document_no'] ?? ''),
                    'search_text' => $searchBlob,
                    'metadata_text' => implode(' | ', $metaBits),
                    'erp_context_text' => (string) ($doc['module_name'] ?? '') . ' ' . (string) ($doc['related_record_no'] ?? ''),
                    'index_status' => 'indexed',
                    'indexed_at' => $now,
                    'updated_at' => $now,
                );
                $legacyExisting = $this->h->db()->table('dms_search_index')->where('document_id', (int) $documentId)->get()->getRowArray();
                if (!empty($legacyExisting['id'])) {
                    $this->h->db()->table('dms_search_index')->where('id', (int) $legacyExisting['id'])
                        ->update($this->h->filterColumns('dms_search_index', $legacy));
                } else {
                    $legacy['created_at'] = $now;
                    $this->h->db()->table('dms_search_index')->insert($this->h->filterColumns('dms_search_index', $legacy));
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'DmsSearchIndexService::indexDocument failed: ' . $e->getMessage());
            return array('success' => false, 'error_code' => 'INDEX_WRITE_FAILED', 'safe_error_message' => 'Unable to update search index.');
        }

        return array('success' => true, 'document_id' => (int) $documentId);
    }

    /**
     * @param int $limit
     * @return array
     */
    public function rebuildAll($limit = 500)
    {
        if (!$this->h->tableExists('dms_documents')) {
            return array('success' => false, 'message' => 'Documents table missing.', 'indexed' => 0);
        }
        $limit = max(1, min(5000, (int) $limit));
        $indexed = 0;
        $failed = 0;
        try {
            $rows = $this->h->db()->table('dms_documents')
                ->select('id')
                ->where('deleted_at', null)
                ->orderBy('id', 'ASC')
                ->limit($limit)
                ->get()->getResultArray();
            foreach ($rows as $row) {
                $res = $this->indexDocument((int) $row['id'], 0);
                if (!empty($res['success'])) {
                    $indexed++;
                } else {
                    $failed++;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'DmsSearchIndexService::rebuildAll failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Index rebuild failed.', 'indexed' => $indexed, 'failed' => $failed);
        }
        return array('success' => true, 'indexed' => $indexed, 'failed' => $failed);
    }
}
