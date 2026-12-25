<?php

namespace App\Services\Dms\Processing;

/**
 * Exact SHA-256 duplicate detection within tenant scope.
 * PHP 7.4.33 compatible.
 */
class DmsDuplicateDetectionService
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
     * @param array $file
     * @param array $scope
     * @return array
     */
    public function registerAndDetect($documentId, $versionId, array $file, array $scope = array())
    {
        $hash = (string) ($file['hash'] ?? '');
        if ($hash === '' || !$this->h->tableExists('dms_file_hashes')) {
            return array('duplicate_found' => false, 'registered' => false);
        }
        if (!empty($scope['skip_if_new_version'])) {
            // Existing "upload as new version" must not be treated as a blocking duplicate of itself.
            $this->registerHash($documentId, $versionId, $file, $scope);
            return array('duplicate_found' => false, 'registered' => true, 'skipped_new_version_flow' => true);
        }

        $brandId = (int) ($scope['brand_id'] ?? ($file['document']['brand_id'] ?? 0));
        $branchId = (int) ($scope['branch_id'] ?? ($file['document']['branch_id'] ?? 0));

        $matches = array();
        try {
            $builder = $this->h->db()->table('dms_file_hashes')->where('sha256', $hash)
                ->where('document_id !=', (int) $documentId);
            if ($brandId > 0) {
                $builder->where('brand_id', $brandId);
            }
            if ($branchId > 0) {
                $builder->where('branch_id', $branchId);
            }
            $matches = $builder->orderBy('id', 'ASC')->limit(10)->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DmsDuplicateDetectionService match failed: ' . $e->getMessage());
        }

        $this->registerHash($documentId, $versionId, $file, $scope);

        if (empty($matches)) {
            return array('duplicate_found' => false, 'registered' => true);
        }

        $visible = array();
        $restricted = false;
        foreach ($matches as $match) {
            $matchDocId = (int) ($match['document_id'] ?? 0);
            $matchDoc = $this->h->loadDocument($matchDocId);
            if (empty($matchDoc)) {
                continue;
            }
            if ($this->isRestricted($matchDoc)) {
                $restricted = true;
                continue;
            }
            $visible[] = array(
                'document_id' => $matchDocId,
                'version_id' => isset($match['version_id']) ? (int) $match['version_id'] : null,
                'title' => (string) ($matchDoc['document_title'] ?? $matchDoc['title'] ?? ''),
                'document_no' => (string) ($matchDoc['document_no'] ?? ''),
                'file_name' => (string) ($matchDoc['file_name'] ?? ''),
            );
        }

        if ($this->h->tableExists('dms_duplicate_decisions')) {
            $now = $this->h->now();
            $first = $matches[0];
            $this->h->db()->table('dms_duplicate_decisions')->insert($this->h->filterColumns('dms_duplicate_decisions', array(
                'document_id' => (int) $documentId,
                'version_id' => $versionId > 0 ? (int) $versionId : null,
                'matched_document_id' => isset($first['document_id']) ? (int) $first['document_id'] : null,
                'matched_version_id' => isset($first['version_id']) ? (int) $first['version_id'] : null,
                'sha256' => $hash,
                'decision' => null,
                'decision_status' => 'pending',
                'restricted_match' => $restricted && empty($visible) ? 1 : 0,
                'created_at' => $now,
                'updated_at' => $now,
            )));
        }

        return array(
            'duplicate_found' => true,
            'registered' => true,
            'restricted_only' => $restricted && empty($visible),
            'matches' => $visible,
            'message' => ($restricted && empty($visible))
                ? 'A restricted duplicate exists. Details are hidden. Routed for authorized review.'
                : 'Exact duplicate detected within your access scope.',
            'available_decisions' => array('cancel_upload', 'create_new_version', 'keep_separate', 'link_related'),
        );
    }

    /**
     * @param array $doc
     * @return bool
     */
    protected function isRestricted(array $doc)
    {
        $security = strtolower((string) ($doc['security_level'] ?? $doc['confidentiality'] ?? ''));
        $scope = strtolower((string) ($doc['document_scope'] ?? ''));
        return in_array($security, array('restricted', 'confidential'), true) || $scope === 'confidential';
    }

    /**
     * @param int   $documentId
     * @param int   $versionId
     * @param array $file
     * @param array $scope
     * @return void
     */
    protected function registerHash($documentId, $versionId, array $file, array $scope)
    {
        if (!$this->h->tableExists('dms_file_hashes')) {
            return;
        }
        $now = $this->h->now();
        try {
            $this->h->db()->table('dms_file_hashes')->insert($this->h->filterColumns('dms_file_hashes', array(
                'sha256' => (string) ($file['hash'] ?? ''),
                'file_size' => (int) ($file['size'] ?? 0),
                'mime_type' => (string) ($file['mime'] ?? ''),
                'document_id' => (int) $documentId,
                'version_id' => $versionId > 0 ? (int) $versionId : null,
                'company_id' => isset($scope['company_id']) ? (int) $scope['company_id'] : null,
                'brand_id' => isset($scope['brand_id']) ? (int) $scope['brand_id'] : null,
                'branch_id' => isset($scope['branch_id']) ? (int) $scope['branch_id'] : null,
                'created_by' => isset($scope['created_by']) ? (int) $scope['created_by'] : null,
                'created_at' => $now,
                'updated_at' => $now,
            )));
        } catch (\Throwable $e) {
            log_message('error', 'DmsDuplicateDetectionService::registerHash failed: ' . $e->getMessage());
        }
    }

    /**
     * @param int    $decisionId
     * @param string $decision
     * @param int    $actorId
     * @param string $notes
     * @return array
     */
    public function applyDecision($decisionId, $decision, $actorId, $notes = '')
    {
        if (!$this->h->tableExists('dms_duplicate_decisions')) {
            return array('success' => false, 'message' => 'Duplicate decisions table missing.');
        }
        $allowed = array('cancel_upload', 'create_new_version', 'keep_separate', 'link_related');
        if (!in_array($decision, $allowed, true)) {
            return array('success' => false, 'message' => 'Invalid duplicate decision.');
        }
        $now = $this->h->now();
        try {
            $this->h->db()->table('dms_duplicate_decisions')->where('id', (int) $decisionId)->update($this->h->filterColumns('dms_duplicate_decisions', array(
                'decision' => $decision,
                'decision_status' => 'decided',
                'decided_by' => (int) $actorId,
                'decided_at' => $now,
                'notes' => substr((string) $notes, 0, 500),
                'updated_at' => $now,
            )));
            $row = $this->h->db()->table('dms_duplicate_decisions')->where('id', (int) $decisionId)->get()->getRowArray();
            if (!empty($row['document_id'])) {
                $this->h->writeAudit(array(
                    'document_id' => (int) $row['document_id'],
                    'action' => 'duplicate_decision',
                    'description' => 'Duplicate decision: ' . $decision,
                    'created_by' => (int) $actorId,
                ));
                if ($decision === 'cancel_upload') {
                    // Soft cancel processing only — never delete stored original automatically.
                    $this->h->setDocumentProcessingStatus((int) $row['document_id'], 'cancelled');
                } else {
                    $this->h->setDocumentProcessingStatus((int) $row['document_id'], 'completed');
                }
            }
            return array('success' => true, 'message' => 'Duplicate decision saved.');
        } catch (\Throwable $e) {
            log_message('error', 'DmsDuplicateDetectionService::applyDecision failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to save duplicate decision.');
        }
    }
}
