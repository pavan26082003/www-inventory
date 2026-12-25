<?php

namespace App\Services\Dms\Processing;

/**
 * Permission-aware search: index hits filtered through existing DMS access logic.
 * PHP 7.4.33 compatible.
 */
class DmsPermissionAwareSearchService
{
    /** @var DmsProcessingDb */
    protected $h;

    public function __construct(DmsProcessingDb $helper = null)
    {
        $this->h = $helper ? $helper : new DmsProcessingDb();
    }

    /**
     * @param string   $query
     * @param array    $userContext
     * @param callable $canViewDocument function(int $documentId): bool
     * @param array    $options
     * @return array
     */
    public function search($query, array $userContext, $canViewDocument, array $options = array())
    {
        $query = trim((string) $query);
        $limit = isset($options['limit']) ? max(1, min(100, (int) $options['limit'])) : 25;
        if ($query === '') {
            return array('success' => true, 'total' => 0, 'results' => array(), 'query' => '');
        }
        if (!is_callable($canViewDocument)) {
            return array('success' => false, 'message' => 'Permission callback required.', 'results' => array());
        }

        $candidates = array();
        $brandId = (int) ($userContext['brand_id'] ?? 0);
        $branchId = (int) ($userContext['branch_id'] ?? 0);

        try {
            if ($this->h->tableExists('dms_processing_search_index')) {
                $like = '%' . str_replace(array('%', '_'), array('\\%', '\\_'), $query) . '%';
                $sql = "SELECT document_id, title_text, document_no, file_name, security_level, department
                        FROM dms_processing_search_index
                        WHERE (title_text LIKE ? OR document_no LIKE ? OR file_name LIKE ? OR search_blob LIKE ? OR extracted_text LIKE ? OR ocr_text LIKE ?)";
                $binds = array($like, $like, $like, $like, $like, $like);
                if ($brandId > 0) {
                    $sql .= ' AND (brand_id = ? OR brand_id IS NULL OR brand_id = 0)';
                    $binds[] = $brandId;
                }
                if ($branchId > 0) {
                    $sql .= ' AND (branch_id = ? OR branch_id IS NULL OR branch_id = 0)';
                    $binds[] = $branchId;
                }
                $sql .= ' ORDER BY indexed_at DESC LIMIT 200';
                $candidates = $this->h->db()->query($sql, $binds)->getResultArray();
            } elseif ($this->h->tableExists('dms_search_index')) {
                $like = '%' . $this->h->db()->escapeLikeString($query) . '%';
                $candidates = $this->h->db()->table('dms_search_index')
                    ->groupStart()
                    ->like('title_text', $query)
                    ->orLike('document_no', $query)
                    ->orLike('search_text', $query)
                    ->groupEnd()
                    ->orderBy('indexed_at', 'DESC')
                    ->limit(200)
                    ->get()->getResultArray();
            }
        } catch (\Throwable $e) {
            log_message('error', 'DmsPermissionAwareSearchService query failed: ' . $e->getMessage());
            $candidates = array();
        }

        $results = array();
        foreach ($candidates as $row) {
            $docId = (int) ($row['document_id'] ?? 0);
            if ($docId <= 0) {
                continue;
            }
            if (!$canViewDocument($docId)) {
                continue;
            }
            $doc = $this->h->loadDocument($docId);
            if (empty($doc) || !empty($doc['deleted_at'])) {
                continue;
            }
            if (strtolower((string) ($doc['quarantine_status'] ?? '')) === 'quarantined') {
                // Quarantined docs must not appear in normal search snippets.
                continue;
            }
            $results[] = array(
                'document_id' => $docId,
                'title' => (string) ($row['title_text'] ?? $doc['document_title'] ?? ''),
                'document_no' => (string) ($row['document_no'] ?? $doc['document_no'] ?? ''),
                'file_name' => (string) ($row['file_name'] ?? $doc['file_name'] ?? ''),
                'department' => (string) ($row['department'] ?? $doc['department'] ?? ''),
                'security_level' => (string) ($row['security_level'] ?? $doc['security_level'] ?? ''),
            );
            if (count($results) >= $limit) {
                break;
            }
        }

        return array(
            'success' => true,
            'query' => $query,
            'total' => count($results),
            'results' => $results,
        );
    }
}
