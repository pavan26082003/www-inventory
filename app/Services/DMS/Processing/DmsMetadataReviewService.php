<?php

namespace App\Services\Dms\Processing;

/**
 * Metadata suggestion / review foundation (no advanced AI).
 * Trusted ERP metadata is never overwritten automatically.
 * PHP 7.4.33 compatible.
 */
class DmsMetadataReviewService
{
    /** @var DmsProcessingDb */
    protected $h;

    public function __construct(DmsProcessingDb $helper = null)
    {
        $this->h = $helper ? $helper : new DmsProcessingDb();
    }

    /**
     * Create lightweight suggestions from extracted/OCR text (filename heuristics only).
     *
     * @param int $documentId
     * @param int $versionId
     * @return array
     */
    public function prepareSuggestionsFromExtraction($documentId, $versionId)
    {
        if (!$this->h->tableExists('dms_metadata_suggestions')) {
            return array('success' => true, 'created' => 0, 'review_required' => false);
        }
        $doc = $this->h->loadDocument($documentId);
        $trusted = array();
        if (!empty($doc['trusted_metadata_json'])) {
            $trusted = $this->h->jsonDecode($doc['trusted_metadata_json'], array());
        }
        if ($this->h->tableExists('dms_document_integration_refs')) {
            try {
                $ref = $this->h->db()->table('dms_document_integration_refs')
                    ->where('document_id', (int) $documentId)
                    ->orderBy('id', 'DESC')->get()->getRowArray();
                if (!empty($ref['trusted_metadata_json'])) {
                    $trusted = array_merge($trusted, $this->h->jsonDecode($ref['trusted_metadata_json'], array()));
                }
            } catch (\Throwable $e) {
                // ignore
            }
        }

        $textSvc = new DmsTextExtractionService($this->h);
        $text = $textSvc->getExtractedText($documentId, $versionId);
        if ($text === '' && $this->h->tableExists('dms_ocr_results')) {
            try {
                $ocr = $this->h->db()->table('dms_ocr_results')->where('document_id', (int) $documentId)
                    ->orderBy('id', 'DESC')->get()->getRowArray();
                $text = (string) (($ocr['corrected_text'] ?? '') !== '' ? $ocr['corrected_text'] : ($ocr['raw_text'] ?? ''));
            } catch (\Throwable $e) {
                $text = '';
            }
        }

        $suggestions = array();
        $fileName = (string) ($doc['original_file_name'] ?? $doc['file_name'] ?? '');
        if ($fileName !== '') {
            $suggestions['suggested_title'] = array(
                'value' => preg_replace('/\\.[^.]+$/', '', $fileName),
                'confidence' => 55.0,
                'source_type' => 'filename',
            );
        }
        if (preg_match('/\\b(20\\d{2}[-\\/]\\d{2}[-\\/]\\d{2}|\\d{2}[-\\/]\\d{2}[-\\/]20\\d{2})\\b/', $text, $m)) {
            $suggestions['detected_date'] = array(
                'value' => $m[1],
                'confidence' => 60.0,
                'source_type' => 'text_extract',
            );
        }

        $now = $this->h->now();
        $created = 0;
        $conflicts = 0;
        foreach ($suggestions as $fieldKey => $meta) {
            $suggested = (string) ($meta['value'] ?? '');
            $conflict = 0;
            if (array_key_exists($fieldKey, $trusted) && (string) $trusted[$fieldKey] !== '' && (string) $trusted[$fieldKey] !== $suggested) {
                $conflict = 1;
                $conflicts++;
                // Keep trusted value authoritative — still record warning suggestion.
            }
            try {
                $this->h->db()->table('dms_metadata_suggestions')->insert($this->h->filterColumns('dms_metadata_suggestions', array(
                    'document_id' => (int) $documentId,
                    'version_id' => $versionId > 0 ? (int) $versionId : null,
                    'field_key' => (string) $fieldKey,
                    'suggested_value' => $suggested,
                    'confidence' => (float) ($meta['confidence'] ?? 0),
                    'source_type' => (string) ($meta['source_type'] ?? 'heuristic'),
                    'source_page' => null,
                    'status' => 'suggested',
                    'conflict_with_trusted' => $conflict,
                    'created_at' => $now,
                    'updated_at' => $now,
                )));
                $created++;
            } catch (\Throwable $e) {
                log_message('error', 'DmsMetadataReviewService insert failed: ' . $e->getMessage());
            }
        }

        return array(
            'success' => true,
            'created' => $created,
            'conflicts_with_trusted' => $conflicts,
            'review_required' => $created > 0,
        );
    }

    /**
     * @param int $documentId
     * @return array
     */
    public function listSuggestions($documentId)
    {
        if (!$this->h->tableExists('dms_metadata_suggestions')) {
            return array();
        }
        try {
            return $this->h->db()->table('dms_metadata_suggestions')
                ->where('document_id', (int) $documentId)
                ->orderBy('id', 'ASC')
                ->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
    }

    /**
     * @param int    $suggestionId
     * @param string $action accept|correct|reject
     * @param int    $actorId
     * @param string $correctedValue
     * @return array
     */
    public function reviewSuggestion($suggestionId, $action, $actorId, $correctedValue = '')
    {
        if (!$this->h->tableExists('dms_metadata_suggestions')) {
            return array('success' => false, 'message' => 'Suggestions table missing.');
        }
        $action = strtolower((string) $action);
        if (!in_array($action, array('accept', 'correct', 'reject'), true)) {
            return array('success' => false, 'message' => 'Invalid review action.');
        }
        try {
            $row = $this->h->db()->table('dms_metadata_suggestions')->where('id', (int) $suggestionId)->get()->getRowArray();
            if (empty($row)) {
                return array('success' => false, 'message' => 'Suggestion not found.');
            }
            $doc = $this->h->loadDocument((int) $row['document_id']);
            $trusted = array();
            if (!empty($doc['trusted_metadata_json'])) {
                $trusted = $this->h->jsonDecode($doc['trusted_metadata_json'], array());
            }
            $fieldKey = (string) ($row['field_key'] ?? '');
            if (array_key_exists($fieldKey, $trusted) && (string) $trusted[$fieldKey] !== '') {
                // Trusted ERP metadata remains authoritative.
                $this->h->db()->table('dms_metadata_suggestions')->where('id', (int) $suggestionId)->update(array(
                    'status' => 'rejected',
                    'reviewer_id' => (int) $actorId,
                    'reviewed_at' => $this->h->now(),
                    'updated_at' => $this->h->now(),
                    'conflict_with_trusted' => 1,
                ));
                $this->h->writeAudit(array(
                    'document_id' => (int) $row['document_id'],
                    'action' => 'metadata_suggestion_rejected',
                    'description' => 'Suggestion rejected because trusted integration metadata exists for field',
                    'created_by' => (int) $actorId,
                ));
                return array('success' => true, 'message' => 'Trusted integration metadata preserved. Suggestion rejected.');
            }

            $now = $this->h->now();
            $update = array(
                'reviewer_id' => (int) $actorId,
                'reviewed_at' => $now,
                'updated_at' => $now,
            );
            if ($action === 'accept') {
                $update['status'] = 'accepted';
                $update['final_accepted_value'] = (string) ($row['suggested_value'] ?? '');
            } elseif ($action === 'correct') {
                $update['status'] = 'corrected';
                $update['corrected_value'] = (string) $correctedValue;
                $update['final_accepted_value'] = (string) $correctedValue;
            } else {
                $update['status'] = 'rejected';
            }
            $this->h->db()->table('dms_metadata_suggestions')->where('id', (int) $suggestionId)->update($this->h->filterColumns('dms_metadata_suggestions', $update));
            $this->h->writeAudit(array(
                'document_id' => (int) $row['document_id'],
                'action' => 'metadata_suggestion_' . ($action === 'correct' ? 'corrected' : ($action === 'accept' ? 'accepted' : 'rejected')),
                'description' => 'Metadata suggestion ' . $action,
                'created_by' => (int) $actorId,
            ));

            // Optionally mirror accepted values into document title only when empty / non-trusted.
            if (in_array($action, array('accept', 'correct'), true) && $fieldKey === 'suggested_title') {
                $title = (string) ($update['final_accepted_value'] ?? '');
                if ($title !== '' && $this->h->columnExists('dms_documents', 'document_title')) {
                    $currentTitle = trim((string) ($doc['document_title'] ?? ''));
                    if ($currentTitle === '') {
                        $this->h->db()->table('dms_documents')->where('id', (int) $row['document_id'])->update(array(
                            'document_title' => $title,
                            'updated_at' => $now,
                        ));
                    }
                }
            }

            return array('success' => true, 'message' => 'Suggestion updated.');
        } catch (\Throwable $e) {
            log_message('error', 'DmsMetadataReviewService::reviewSuggestion failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to review suggestion.');
        }
    }

    /**
     * @param int   $documentId
     * @param float $minConfidence
     * @param int   $actorId
     * @return array
     */
    public function acceptHighConfidence($documentId, $minConfidence, $actorId)
    {
        $items = $this->listSuggestions($documentId);
        $count = 0;
        foreach ($items as $item) {
            if ((string) ($item['status'] ?? '') !== 'suggested') {
                continue;
            }
            if ((float) ($item['confidence'] ?? 0) < (float) $minConfidence) {
                continue;
            }
            if (!empty($item['conflict_with_trusted'])) {
                continue;
            }
            $res = $this->reviewSuggestion((int) $item['id'], 'accept', $actorId);
            if (!empty($res['success'])) {
                $count++;
            }
        }
        return array('success' => true, 'accepted' => $count);
    }
}
