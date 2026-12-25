<?php

namespace App\Models\Dms;

/**
 * Full indexed search provider for the DMS vault.
 * Uses OCR/search index when available and safely falls back to dms_documents.
 * PHP 7.4.33 compatible.
 */
class DmsSearchModel extends DmsBaseModel
{
    /**
     * @param array $filters
     * @return array
     */
    public function search(array $filters = array())
    {
        $started = microtime(true);
        $query = trim((string) ($filters['q'] ?? $filters['search'] ?? ''));
        $limit = isset($filters['limit']) ? max(1, min(100, (int) $filters['limit'])) : 25;
        $offset = isset($filters['offset']) ? max(0, (int) $filters['offset']) : 0;
        $sort = (string) ($filters['sort'] ?? 'relevance');

        if (!$this->tableExists('dms_documents')) {
            return array(
                'success' => true,
                'source' => 'empty',
                'query' => $query,
                'total' => 0,
                'results' => array(),
                'facets' => array(),
                'suggestions' => array(),
                'elapsed_ms' => 0,
            );
        }

        $hasIndex = $this->tableExists('dms_search_index');
        $builder = $this->dmsDb()->table('dms_documents d');
        $select = 'd.*';
        if ($hasIndex) {
            $indexCols = array('search_text', 'keyword_json', 'indexed_at', 'index_status', 'title_text');
            $optional = array('metadata_text', 'version_text', 'erp_context_text', 'document_no', 'hit_count');
            foreach ($optional as $col) {
                if ($this->tableHasColumn('dms_search_index', $col)) {
                    $indexCols[] = $col;
                }
            }
            foreach ($indexCols as $col) {
                if ($this->tableHasColumn('dms_search_index', $col)) {
                    $select .= ', si.' . $col . ' AS search_' . $col;
                }
            }
            $builder->join('dms_search_index si', 'si.document_id = d.id', 'left');
        }
        $builder->select($select, false);

        $this->applyDocumentFilters($builder, $filters, $hasIndex);
        $this->applyQueryFilter($builder, $query, $hasIndex, $filters);

        if ($sort === 'newest') {
            $builder->orderBy('d.created_at', 'DESC');
        } elseif ($sort === 'updated') {
            $builder->orderBy('d.updated_at', 'DESC');
        } elseif ($sort === 'expiry' && $this->tableHasColumn('dms_documents', 'expiry_date')) {
            $builder->orderBy('d.expiry_date', 'ASC');
        } else {
            $builder->orderBy('d.updated_at', 'DESC');
        }

        try {
            $rows = $builder->limit($limit, $offset)->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DmsSearchModel::search failed: ' . $e->getMessage());
            $rows = array();
        }

        $results = array();
        foreach ($rows as $row) {
            $results[] = $this->formatSearchResult($row, $query);
        }

        if ($sort === 'relevance' && $query !== '') {
            usort($results, function ($a, $b) {
                return (float) ($b['score'] ?? 0) <=> (float) ($a['score'] ?? 0);
            });
        }

        $this->logSearchEvent($query, $filters, count($results));

        return array(
            'success' => true,
            'source' => $hasIndex ? 'indexed' : 'documents',
            'query' => $query,
            'total' => count($results),
            'limit' => $limit,
            'offset' => $offset,
            'results' => $results,
            'facets' => $this->facets($filters),
            'suggestions' => $this->suggestions($query),
            'elapsed_ms' => (int) round((microtime(true) - $started) * 1000),
        );
    }

    /**
     * @param object $builder
     * @param array  $filters
     * @param bool   $hasIndex
     * @return void
     */
    protected function applyDocumentFilters($builder, array $filters, $hasIndex)
    {
        if (!empty($filters['strict_actor_scope'])) {
            $ids = isset($filters['accessible_document_ids']) && is_array($filters['accessible_document_ids'])
                ? array_values(array_filter(array_map('intval', $filters['accessible_document_ids'])))
                : array();
            $builder->whereIn('d.id', !empty($ids) ? $ids : array(0));
        }

        $map = array(
            'module' => 'module_name',
            'module_name' => 'module_name',
            'document_type' => 'document_type',
            'type' => 'document_type',
            'document_scope' => 'document_scope',
            'lifecycle_status' => 'lifecycle_status',
            'workflow_status' => 'workflow_status',
            'approval_status' => 'approval_status',
            'esign_status' => 'esign_status',
            'version_status' => 'version_status',
            'retention_status' => 'retention_status',
            'security_level' => 'security_level',
            'ocr_status' => 'ocr_status',
            'company_document_type' => 'company_document_type',
            'compliance_area' => 'compliance_area',
            'related_record_type' => 'related_record_type',
            'related_record_no' => 'related_record_no',
        );

        foreach ($map as $filterKey => $column) {
            $value = trim((string) ($filters[$filterKey] ?? ''));
            if ($value === '') {
                continue;
            }
            if ($this->tableHasColumn('dms_documents', $column)) {
                $builder->where('d.' . $column, $value);
            }
        }

        if (!empty($filters['owner']) && $this->tableHasColumn('dms_documents', 'owner_name')) {
            $builder->like('d.owner_name', (string) $filters['owner']);
        }
        if (!empty($filters['department']) && $this->tableHasColumn('dms_documents', 'department')) {
            $builder->like('d.department', (string) $filters['department']);
        }
        if (!empty($filters['date_from'])) {
            $builder->where('d.created_at >=', (string) $filters['date_from'] . ' 00:00:00');
        }
        if (!empty($filters['date_to'])) {
            $builder->where('d.created_at <=', (string) $filters['date_to'] . ' 23:59:59');
        }
        if (!empty($filters['expiry_from']) && $this->tableHasColumn('dms_documents', 'expiry_date')) {
            $builder->where('d.expiry_date >=', (string) $filters['expiry_from']);
        }
        if (!empty($filters['expiry_to']) && $this->tableHasColumn('dms_documents', 'expiry_date')) {
            $builder->where('d.expiry_date <=', (string) $filters['expiry_to']);
        }
    }

    /**
     * @param object $builder
     * @param string $query
     * @param bool   $hasIndex
     * @param array  $filters
     * @return void
     */
    protected function applyQueryFilter($builder, $query, $hasIndex, array $filters)
    {
        if ($query === '') {
            return;
        }

        $exact = !empty($filters['exact_match']);
        $method = $exact ? 'where' : 'like';
        $orMethod = $exact ? 'orWhere' : 'orLike';

        $builder->groupStart();
        $builder->{$method}('d.document_title', $query);
        $builder->{$orMethod}('d.file_name', $query);
        $builder->{$orMethod}('d.document_type', $query);
        if ($this->tableHasColumn('dms_documents', 'document_no')) { $builder->{$orMethod}('d.document_no', $query); }
        if ($this->tableHasColumn('dms_documents', 'module_name')) { $builder->{$orMethod}('d.module_name', $query); }
        if ($this->tableHasColumn('dms_documents', 'related_record_no')) { $builder->{$orMethod}('d.related_record_no', $query); }
        if ($this->tableHasColumn('dms_documents', 'searchable_text')) { $builder->{$orMethod}('d.searchable_text', $query); }
        if ($this->tableHasColumn('dms_documents', 'metadata_json')) { $builder->{$orMethod}('d.metadata_json', $query); }
        if ($this->tableHasColumn('dms_documents', 'ocr_text_excerpt')) { $builder->{$orMethod}('d.ocr_text_excerpt', $query); }
        if ($this->tableHasColumn('dms_documents', 'issuing_authority')) { $builder->{$orMethod}('d.issuing_authority', $query); }
        if ($this->tableHasColumn('dms_documents', 'registration_no')) { $builder->{$orMethod}('d.registration_no', $query); }
        if ($this->tableHasColumn('dms_documents', 'license_no')) { $builder->{$orMethod}('d.license_no', $query); }
        if ($this->tableHasColumn('dms_documents', 'policy_no')) { $builder->{$orMethod}('d.policy_no', $query); }

        if ($hasIndex) {
            if ($this->tableHasColumn('dms_search_index', 'search_text')) { $builder->{$orMethod}('si.search_text', $query); }
            if ($this->tableHasColumn('dms_search_index', 'title_text')) { $builder->{$orMethod}('si.title_text', $query); }
            if ($this->tableHasColumn('dms_search_index', 'keyword_json')) { $builder->{$orMethod}('si.keyword_json', $query); }
            if ($this->tableHasColumn('dms_search_index', 'metadata_text')) { $builder->{$orMethod}('si.metadata_text', $query); }
            if ($this->tableHasColumn('dms_search_index', 'version_text')) { $builder->{$orMethod}('si.version_text', $query); }
            if ($this->tableHasColumn('dms_search_index', 'erp_context_text')) { $builder->{$orMethod}('si.erp_context_text', $query); }
        }
        $builder->groupEnd();
    }

    /**
     * @param array  $row
     * @param string $query
     * @return array
     */
    protected function formatSearchResult(array $row, $query)
    {
        $title = (string) ($row['document_title'] ?? $row['title'] ?? $row['file_name'] ?? 'Untitled');
        $docNo = (string) ($row['document_no'] ?? ('DMS-' . (int) ($row['id'] ?? 0)));
        $searchText = (string) ($row['search_search_text'] ?? $row['searchable_text'] ?? $row['ocr_text_excerpt'] ?? '');
        $metadataText = (string) ($row['search_metadata_text'] ?? $row['metadata_json'] ?? '');
        $versionText = (string) ($row['search_version_text'] ?? '');
        $erpText = (string) ($row['search_erp_context_text'] ?? ($row['module_name'] ?? '') . ' ' . ($row['related_record_type'] ?? '') . ' ' . ($row['related_record_no'] ?? ''));
        $haystack = trim($title . ' ' . $docNo . ' ' . ($row['file_name'] ?? '') . ' ' . ($row['document_type'] ?? '') . ' ' . $searchText . ' ' . $metadataText . ' ' . $versionText . ' ' . $erpText);
        $score = $this->scoreText($haystack, $query, $title, $docNo);

        return array(
            'id' => (int) ($row['id'] ?? 0),
            'document_id' => (int) ($row['id'] ?? 0),
            'document_no' => $docNo,
            'title' => $title,
            'file_name' => (string) ($row['file_name'] ?? ''),
            'document_type' => (string) ($row['document_type'] ?? 'Document'),
            'module_name' => (string) ($row['module_name'] ?? ''),
            'related_record_type' => (string) ($row['related_record_type'] ?? ''),
            'related_record_no' => (string) ($row['related_record_no'] ?? ''),
            'document_scope' => (string) ($row['document_scope'] ?? 'erp_record'),
            'lifecycle_status' => (string) ($row['lifecycle_status'] ?? 'uploaded'),
            'approval_status' => (string) ($row['approval_status'] ?? 'not_required'),
            'esign_status' => (string) ($row['esign_status'] ?? 'not_required'),
            'security_level' => (string) ($row['security_level'] ?? 'internal'),
            'retention_status' => (string) ($row['retention_status'] ?? 'active'),
            'ocr_status' => (string) ($row['ocr_status'] ?? 'not_started'),
            'owner_name' => (string) ($row['owner_name'] ?? ''),
            'department' => (string) ($row['department'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? $row['created_at'] ?? ''),
            'indexed_at' => (string) ($row['search_indexed_at'] ?? ''),
            'score' => $score,
            'score_label' => $score > 0 ? round($score) . '%' : 'Matched',
            'snippet' => $this->snippet($haystack, $query),
            'matches' => $this->matchAreas($row, $query),
            'view_url' => base_url('index.php/dms/document-vault/view/' . (int) ($row['id'] ?? 0)),
            'passport_url' => base_url('index.php/dms/document-vault/passport/' . (int) ($row['id'] ?? 0)),
        );
    }

    /**
     * @param string $text
     * @param string $query
     * @param string $title
     * @param string $docNo
     * @return float
     */
    protected function scoreText($text, $query, $title, $docNo)
    {
        $query = strtolower(trim((string) $query));
        if ($query === '') {
            return 0;
        }
        $text = strtolower((string) $text);
        $title = strtolower((string) $title);
        $docNo = strtolower((string) $docNo);
        $score = 10;
        if ($title === $query || $docNo === $query) { $score += 85; }
        if (strpos($title, $query) !== false) { $score += 45; }
        if (strpos($docNo, $query) !== false) { $score += 40; }
        if (strpos($text, $query) !== false) { $score += 25; }
        $tokens = preg_split('/\s+/', $query);
        foreach ($tokens as $token) {
            $token = trim((string) $token);
            if (strlen($token) < 2) { continue; }
            if (strpos($title, $token) !== false) { $score += 8; }
            if (strpos($text, $token) !== false) { $score += 4; }
        }
        return min(100, $score);
    }

    /**
     * @param string $text
     * @param string $query
     * @return string
     */
    protected function snippet($text, $query)
    {
        $text = preg_replace('/\s+/', ' ', trim((string) $text));
        if ($text === '') { return ''; }
        $query = trim((string) $query);
        $pos = $query !== '' ? stripos($text, $query) : false;
        if ($pos === false) { return substr($text, 0, 220); }
        $start = max(0, $pos - 80);
        $snippet = substr($text, $start, 240);
        return ($start > 0 ? '…' : '') . $snippet . (strlen($text) > $start + 240 ? '…' : '');
    }

    /**
     * @param array  $row
     * @param string $query
     * @return array
     */
    protected function matchAreas(array $row, $query)
    {
        $query = strtolower(trim((string) $query));
        $areas = array();
        if ($query === '') { return $areas; }
        $check = array(
            'Title' => (string) ($row['document_title'] ?? $row['title'] ?? ''),
            'File' => (string) ($row['file_name'] ?? ''),
            'Document No' => (string) ($row['document_no'] ?? ''),
            'ERP Record' => (string) (($row['module_name'] ?? '') . ' ' . ($row['related_record_type'] ?? '') . ' ' . ($row['related_record_no'] ?? '')),
            'OCR Text' => (string) ($row['search_search_text'] ?? $row['ocr_text_excerpt'] ?? $row['searchable_text'] ?? ''),
            'Metadata' => (string) ($row['search_metadata_text'] ?? $row['metadata_json'] ?? ''),
            'Versions' => (string) ($row['search_version_text'] ?? ''),
        );
        foreach ($check as $label => $value) {
            if ($value !== '' && strpos(strtolower($value), $query) !== false) {
                $areas[] = $label;
            }
        }
        return $areas;
    }

    /**
     * @param array $filters
     * @return array
     */
    public function facets(array $filters = array())
    {
        if (!$this->tableExists('dms_documents')) { return array(); }
        $facetCols = array(
            'module_name' => 'Modules',
            'document_type' => 'Document Types',
            'document_scope' => 'Scopes',
            'security_level' => 'Security',
            'lifecycle_status' => 'Lifecycle',
            'ocr_status' => 'OCR',
            'retention_status' => 'Retention',
        );
        $facets = array();
        foreach ($facetCols as $col => $label) {
            if (!$this->tableHasColumn('dms_documents', $col)) { continue; }
            try {
                $builder = $this->dmsDb()->table('dms_documents')
                    ->select($col . ' AS value, COUNT(*) AS total', false)
                    ->where($col . ' IS NOT NULL', null, false);
                if (!empty($filters['strict_actor_scope'])) {
                    $ids = isset($filters['accessible_document_ids']) && is_array($filters['accessible_document_ids'])
                        ? array_values(array_filter(array_map('intval', $filters['accessible_document_ids'])))
                        : array();
                    $builder->whereIn('id', !empty($ids) ? $ids : array(0));
                }
                $rows = $builder->groupBy($col)->orderBy('total', 'DESC')->limit(12)->get()->getResultArray();
                $facets[$col] = array('label' => $label, 'items' => $rows);
            } catch (\Throwable $e) {
                log_message('error', 'DMS search facet failed for ' . $col . ': ' . $e->getMessage());
            }
        }
        return $facets;
    }

    /**
     * @param string $term
     * @return array
     */
    public function suggestions($term = '', array $filters = array())
    {
        $term = trim((string) $term);
        if (!$this->tableExists('dms_documents')) { return array(); }
        try {
            $builder = $this->dmsDb()->table('dms_documents')->select('document_title, file_name, document_type, module_name, related_record_no')->limit(10);
            if (!empty($filters['strict_actor_scope'])) {
                $ids = isset($filters['accessible_document_ids']) && is_array($filters['accessible_document_ids'])
                    ? array_values(array_filter(array_map('intval', $filters['accessible_document_ids'])))
                    : array();
                $builder->whereIn('id', !empty($ids) ? $ids : array(0));
            }
            if ($term !== '') {
                $builder->groupStart()->like('document_title', $term)->orLike('file_name', $term)->orLike('document_type', $term)->groupEnd();
            }
            $rows = $builder->orderBy('updated_at', 'DESC')->get()->getResultArray();
            $out = array();
            foreach ($rows as $row) {
                foreach (array('document_title', 'file_name', 'document_type', 'module_name', 'related_record_no') as $key) {
                    $value = trim((string) ($row[$key] ?? ''));
                    if ($value !== '' && !in_array($value, $out, true)) {
                        $out[] = $value;
                    }
                    if (count($out) >= 10) { break 2; }
                }
            }
            return $out;
        } catch (\Throwable $e) {
            log_message('error', 'DmsSearchModel::suggestions failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * Rebuild dms_search_index from dms_documents and related metadata/version text.
     *
     * @param int $documentId
     * @return array
     */
    public function rebuildIndex($documentId = 0)
    {
        if (!$this->tableExists('dms_documents')) {
            return array('success' => false, 'message' => 'dms_documents table not found.');
        }
        if (!$this->tableExists('dms_search_index')) {
            return array('success' => false, 'message' => 'dms_search_index table not found. Import Step 8 and Step 11 SQL first.');
        }

        $builder = $this->dmsDb()->table('dms_documents');
        if ((int) $documentId > 0) { $builder->where('id', (int) $documentId); }
        $rows = $builder->get()->getResultArray();
        $count = 0;
        foreach ($rows as $row) {
            if ($this->upsertIndexRow($row)) { $count++; }
        }

        $this->writeAuditLog(array(
            'action' => 'search_index_rebuilt',
            'description' => 'DMS search index rebuilt for ' . $count . ' document(s).',
            'severity' => 'info',
        ));

        return array('success' => true, 'indexed' => $count, 'message' => 'Search index rebuilt.');
    }

    /**
     * @param array $row
     * @return bool
     */
    protected function upsertIndexRow(array $row)
    {
        try {
            $documentId = (int) ($row['id'] ?? 0);
            if ($documentId <= 0) { return false; }
            $metadataText = $this->metadataPlainText($row);
            $versionText = $this->versionPlainText($documentId);
            $erpText = trim((string) ($row['module_name'] ?? '') . ' ' . (string) ($row['related_record_type'] ?? '') . ' ' . (string) ($row['related_record_no'] ?? ''));
            $searchText = trim(implode(' ', array(
                (string) ($row['document_title'] ?? ''),
                (string) ($row['file_name'] ?? ''),
                (string) ($row['document_type'] ?? ''),
                (string) ($row['document_no'] ?? ''),
                (string) ($row['ocr_text_excerpt'] ?? ''),
                (string) ($row['searchable_text'] ?? ''),
                $metadataText,
                $versionText,
                $erpText,
            )));

            $payload = array(
                'document_id' => $documentId,
                'index_status' => 'active',
                'title_text' => (string) ($row['document_title'] ?? $row['file_name'] ?? ''),
                'module_name' => (string) ($row['module_name'] ?? ''),
                'document_type' => (string) ($row['document_type'] ?? ''),
                'search_text' => $searchText,
                'keyword_json' => json_encode($this->keywordsFromPlainText($searchText)),
                'indexed_at' => $this->nowDateTime(),
                'updated_at' => $this->nowDateTime(),
            );
            $optional = array(
                'document_no' => (string) ($row['document_no'] ?? ''),
                'file_name' => (string) ($row['file_name'] ?? ''),
                'related_record_type' => (string) ($row['related_record_type'] ?? ''),
                'related_record_no' => (string) ($row['related_record_no'] ?? ''),
                'document_scope' => (string) ($row['document_scope'] ?? 'erp_record'),
                'lifecycle_status' => (string) ($row['lifecycle_status'] ?? 'uploaded'),
                'security_level' => (string) ($row['security_level'] ?? 'internal'),
                'retention_status' => (string) ($row['retention_status'] ?? 'active'),
                'ocr_status' => (string) ($row['ocr_status'] ?? 'not_started'),
                'owner_name' => (string) ($row['owner_name'] ?? ''),
                'department' => (string) ($row['department'] ?? ''),
                'branch' => (string) ($row['branch'] ?? ''),
                'company_document_type' => (string) ($row['company_document_type'] ?? ''),
                'compliance_area' => (string) ($row['compliance_area'] ?? ''),
                'metadata_text' => $metadataText,
                'version_text' => $versionText,
                'erp_context_text' => $erpText,
            );
            foreach ($optional as $key => $value) {
                if ($this->tableHasColumn('dms_search_index', $key)) { $payload[$key] = $value; }
            }
            $payload = $this->filterExistingColumns('dms_search_index', $payload);
            $existing = $this->dmsDb()->table('dms_search_index')->where('document_id', $documentId)->get()->getRowArray();
            if (!empty($existing)) {
                $this->dmsDb()->table('dms_search_index')->where('id', (int) $existing['id'])->update($payload);
            } else {
                $payload['created_at'] = $this->nowDateTime();
                $payload = $this->filterExistingColumns('dms_search_index', $payload);
                $this->dmsDb()->table('dms_search_index')->insert($payload);
            }
            return true;
        } catch (\Throwable $e) {
            log_message('error', 'DmsSearchModel::upsertIndexRow failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * @param array $row
     * @return string
     */
    protected function metadataPlainText(array $row)
    {
        $parts = array();
        foreach (array('metadata_json', 'request_payload_json', 'response_payload_json') as $key) {
            if (!empty($row[$key])) { $parts[] = $this->flattenJsonText($row[$key]); }
        }
        if ($this->tableExists('dms_document_metadata')) {
            try {
                $fields = $this->dmsDb()->table('dms_document_metadata')->where('document_id', (int) $row['id'])->get()->getResultArray();
                foreach ($fields as $field) {
                    $parts[] = trim((string) ($field['field_key'] ?? '') . ' ' . (string) ($field['field_label'] ?? '') . ' ' . (string) ($field['field_value'] ?? $field['value'] ?? ''));
                }
            } catch (\Throwable $e) { /* ignore */ }
        }
        return trim(implode(' ', $parts));
    }

    /**
     * @param int $documentId
     * @return string
     */
    protected function versionPlainText($documentId)
    {
        if (!$this->tableExists('dms_document_versions')) { return ''; }
        try {
            $rows = $this->dmsDb()->table('dms_document_versions')->where('document_id', (int) $documentId)->get()->getResultArray();
            $parts = array();
            foreach ($rows as $row) {
                $parts[] = trim((string) ($row['version_no'] ?? '') . ' ' . (string) ($row['file_name'] ?? '') . ' ' . (string) ($row['change_reason'] ?? '') . ' ' . (string) ($row['version_label'] ?? ''));
            }
            return trim(implode(' ', $parts));
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * @param mixed $json
     * @return string
     */
    protected function flattenJsonText($json)
    {
        $decoded = is_string($json) ? json_decode($json, true) : $json;
        if (!is_array($decoded)) { return (string) $json; }
        $out = array();
        $walk = function ($value) use (&$walk, &$out) {
            if (is_array($value)) {
                foreach ($value as $k => $v) {
                    $out[] = (string) $k;
                    $walk($v);
                }
            } elseif (is_scalar($value)) {
                $out[] = (string) $value;
            }
        };
        $walk($decoded);
        return trim(implode(' ', $out));
    }

    /**
     * @param string $text
     * @return array
     */
    protected function keywordsFromPlainText($text)
    {
        $words = preg_split('/[^a-zA-Z0-9]+/', strtolower((string) $text));
        $out = array();
        foreach ($words as $word) {
            if (strlen($word) < 4) { continue; }
            $out[$word] = isset($out[$word]) ? $out[$word] + 1 : 1;
        }
        arsort($out);
        return array_slice($out, 0, 80, true);
    }

    /**
     * @param array $payload
     * @return array
     */
    public function saveQuery(array $payload)
    {
        if (!$this->tableExists('dms_search_queries')) {
            return array('success' => false, 'message' => 'dms_search_queries table not found. Import Step 11 SQL first.');
        }
        $name = trim((string) ($payload['query_name'] ?? $payload['name'] ?? 'Saved Search'));
        $query = trim((string) ($payload['query_text'] ?? $payload['q'] ?? $payload['search'] ?? ''));
        if ($query === '') {
            return array('success' => false, 'message' => 'Search text is required.');
        }
        try {
            $row = array(
                'query_name' => $name,
                'query_text' => $query,
                'filter_json' => json_encode($payload),
                'created_by' => $this->currentUserId(),
                'created_by_name' => $this->currentUserName(),
                'created_at' => $this->nowDateTime(),
                'updated_at' => $this->nowDateTime(),
                'status' => 'active',
            );
            $this->dmsDb()->table('dms_search_queries')->insert($this->filterExistingColumns('dms_search_queries', $row));
            return array('success' => true, 'message' => 'Search query saved.');
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    /**
     * @return array
     */
    public function savedQueries()
    {
        if (!$this->tableExists('dms_search_queries')) { return array(); }
        try {
            return $this->dmsDb()->table('dms_search_queries')->where('status', 'active')->orderBy('updated_at', 'DESC')->limit(25)->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
    }

    /**
     * @param string $query
     * @param array  $filters
     * @param int    $results
     * @return bool
     */
    protected function logSearchEvent($query, array $filters, $results)
    {
        if (!$this->tableExists('dms_search_events')) { return false; }
        try {
            $this->dmsDb()->table('dms_search_events')->insert($this->filterExistingColumns('dms_search_events', array(
                'query_text' => $query,
                'filter_json' => json_encode($filters),
                'result_count' => (int) $results,
                'performed_by' => $this->currentUserId(),
                'performed_by_name' => $this->currentUserName(),
                'created_at' => $this->nowDateTime(),
            )));
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
