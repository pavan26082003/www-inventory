<?php

namespace App\Models\Dms;

use App\Services\Dms\DmsDocumentLifecycleService;
use App\Services\Dms\DmsDocumentQueryService;

/**
 * Governance model.
 *
 * One model supports Shared Documents, Expiry & Retention, Archive, Trash and Audit Logs.
 * PHP 7.4.33 compatible.
 */
class DmsGovernanceModel extends DmsBaseModel
{

    /** @var DmsDocumentQueryService|null */
    protected $documentQueryService;

    /** @var DmsDocumentLifecycleService|null */
    protected $documentLifecycleService;

    protected function documentQueryService()
    {
        if (!$this->documentQueryService instanceof DmsDocumentQueryService) {
            $this->documentQueryService = new DmsDocumentQueryService();
        }
        return $this->documentQueryService;
    }

    protected function documentLifecycleService()
    {
        if (!$this->documentLifecycleService instanceof DmsDocumentLifecycleService) {
            $this->documentLifecycleService = new DmsDocumentLifecycleService();
        }
        return $this->documentLifecycleService;
    }

    protected $titles = array(
        'shared-documents' => 'Shared Documents',
        'expiry-retention' => 'Expiry & Retention',
        'archive' => 'Archive',
        'trash' => 'Trash',
        'audit-logs' => 'Audit Logs',
    );

    public function getPageData($pageSlug, array $filters = array())
    {
        $pageSlug = $this->normalizePageSlug($pageSlug);
        $data = array(
            'group' => 'governance',
            'page_slug' => $pageSlug,
            'title' => isset($this->titles[$pageSlug]) ? $this->titles[$pageSlug] : 'Governance',
            'filters' => $filters,
            'data_source' => 'database',
        );

        if ($pageSlug === 'shared-documents') {
            $shares = $this->getShares($filters);
            $data['shares'] = $shares;
            $data['internal_shares'] = $shares;
            $data['access_requests'] = $this->getAccessRequests($filters);
            $data['stats'] = $this->buildShareStats($shares, $data['access_requests']);
        } elseif ($pageSlug === 'expiry-retention') {
            $docs = $this->getExpiryDocuments($filters);
            $data['documents'] = $docs;
            $data['retention_rules'] = $this->getRetentionRules();
            $data['legal_hold_documents'] = $this->getLegalHoldDocuments($filters);
            $data['disposal_requests'] = $this->getDisposalRequests($filters);
            $data['disposal_certificates'] = $this->getDisposalCertificates($filters);
            $data['retention_events'] = $this->getRetentionEvents($filters);
            $data['stats'] = array_merge($this->buildExpiryStats($docs), $this->getRetentionDisposalCounters());
        } elseif ($pageSlug === 'archive') {
            $docs = $this->getArchiveDocuments($filters);
            $data['documents'] = $docs;
            $data['stats'] = $this->buildDocumentStats($docs);
        } elseif ($pageSlug === 'trash') {
            $docs = $this->getTrashDocuments($filters);
            $data['documents'] = $docs;
            $data['stats'] = $this->buildTrashStats($docs);
        } else {
            $logs = $this->getAuditLogs($filters);
            $data['logs'] = $logs;
            $data['audit_logs'] = $logs;
            $data['stats'] = $this->buildAuditStats($logs);
        }

        return $data;
    }

    public function getStatsOnly($pageSlug, array $filters = array())
    {
        $data = $this->getPageData($pageSlug, $filters);
        return isset($data['stats']) && is_array($data['stats']) ? $data['stats'] : array();
    }

    protected function normalizePageSlug($pageSlug)
    {
        $slug = strtolower(trim((string) $pageSlug));
        $legacy = array('sharing-access' => 'shared-documents');
        return isset($legacy[$slug]) ? $legacy[$slug] : $slug;
    }

    protected function getShares(array $filters = array())
    {
        foreach (array('dms_document_shares', 'dms_shares') as $table) {
            if ($this->tableExists($table)) {
                try {
                    $builder = $this->dmsDb()->table($table);
                    $this->applyCommonFilters($builder, $table, $filters);
                    return $builder->orderBy($this->hasColumn($table, 'created_at') ? 'created_at' : 'id', 'DESC')->limit(100)->get()->getResultArray();
                } catch (\Throwable $e) { /* try next */ }
            }
        }
        return array();
    }

    protected function getAccessRequests(array $filters = array())
    {
        if (!$this->tableExists('dms_access_requests')) { return array(); }
        try {
            $builder = $this->dmsDb()->table('dms_access_requests');
            $this->applyCommonFilters($builder, 'dms_access_requests', $filters);
            return $builder->orderBy($this->hasColumn('dms_access_requests', 'created_at') ? 'created_at' : 'id', 'DESC')->limit(100)->get()->getResultArray();
        } catch (\Throwable $e) { return array(); }
    }

    protected function getExpiryDocuments(array $filters = array())
    {
        // Return all active, actor-visible documents. The view calculates the
        // expiring/expired/no-expiry buckets and can therefore show accurate KPIs.
        $filters['include_active'] = true;
        $docs = $this->getDocuments($filters, 250);
        $today = strtotime(date('Y-m-d'));
        foreach ($docs as $index => $doc) {
            $retentionDue = (string) ($doc['retention_due_date'] ?? '');
            $archiveDue = (string) ($doc['archive_due_date'] ?? '');
            $docs[$index]['retention_due_label'] = $retentionDue !== '' ? $retentionDue : '—';
            $docs[$index]['archive_due_label'] = $archiveDue !== '' ? $archiveDue : '—';
            $docs[$index]['is_retention_overdue'] = $retentionDue !== ''
                && strtotime($retentionDue) !== false
                && strtotime($retentionDue) < $today;
        }
        return $docs;
    }

    protected function getArchiveDocuments(array $filters = array())
    {
        $filters['archive_only'] = true;
        return $this->getDocuments($filters, 150);
    }

    protected function getTrashDocuments(array $filters = array())
    {
        $filters['trash_only'] = true;
        return $this->getDocuments($filters, 150);
    }

    protected function getDocuments(array $filters = array(), $limit = 100)
    {
        $scope = 'active';
        if (!empty($filters['trash_only'])) { $scope = 'trash'; }
        elseif (!empty($filters['archive_only'])) { $scope = 'archived'; }
        return $this->documentQueryService()->query($filters, $scope, (int) $limit);
    }

    protected function getAuditLogs(array $filters = array())
    {
        $logs = array();
        if ($this->tableExists('dms_audit_logs')) {
            try {
                $builder = $this->dmsDb()->table('dms_audit_logs');
                $this->applyCommonFilters($builder, 'dms_audit_logs', $filters);
                if (!empty($filters['severity']) && $this->hasColumn('dms_audit_logs', 'severity')) { $builder->where('severity', $filters['severity']); }
                $logs = $builder->orderBy($this->hasColumn('dms_audit_logs', 'created_at') ? 'created_at' : 'id', 'DESC')->limit(150)->get()->getResultArray();
            } catch (\Throwable $e) {
                log_message('warning', 'DMS audit logs read failed: ' . $e->getMessage());
            }
        }

        if (!empty($logs)) { return $this->normalizeAuditLogRows($logs); }

        // Fallback: build a read-only audit stream from other operational tables
        // when dms_audit_logs is still empty or before the backfill SQL is run.
        return $this->buildAuditFallbackRows($filters);
    }

    protected function normalizeAuditLogRows(array $rows)
    {
        $normalized = array();
        foreach ($rows as $row) {
            $row['created_at'] = (string) ($row['created_at'] ?? $row['event_time'] ?? $row['updated_at'] ?? '');
            $row['user_name'] = (string) ($row['user_name'] ?? $row['created_by_name'] ?? 'System');
            $row['action'] = (string) ($row['action'] ?? $row['event_type'] ?? 'activity');
            $row['module_name'] = (string) ($row['module_name'] ?? $row['module'] ?? 'DMS');
            $row['status'] = (string) ($row['status'] ?? 'Success');
            $normalized[] = $row;
        }
        return $normalized;
    }

    protected function buildAuditFallbackRows(array $filters = array())
    {
        $rows = array();
        $this->appendDocumentAuditFallback($rows, $filters);
        $this->appendVersionAuditFallback($rows, $filters);
        $this->appendModuleExchangeAuditFallback($rows, $filters);
        $this->appendPermissionDecisionFallback($rows, $filters);
        usort($rows, function ($a, $b) {
            $ta = strtotime((string) ($a['created_at'] ?? '')) ?: 0;
            $tb = strtotime((string) ($b['created_at'] ?? '')) ?: 0;
            if ($ta === $tb) { return (int) ($b['id'] ?? 0) <=> (int) ($a['id'] ?? 0); }
            return $tb <=> $ta;
        });
        return array_slice($rows, 0, 150);
    }

    protected function appendDocumentAuditFallback(array &$rows, array $filters)
    {
        if (!$this->tableExists('dms_documents')) { return; }
        try {
            $builder = $this->dmsDb()->table('dms_documents');
            $this->applyCommonFilters($builder, 'dms_documents', $filters);
            $docs = $builder->orderBy($this->hasColumn('dms_documents', 'created_at') ? 'created_at' : 'id', 'DESC')->limit(80)->get()->getResultArray();
            foreach ($docs as $doc) {
                $rows[] = array(
                    'id' => (int) ($doc['id'] ?? 0),
                    'document_id' => (int) ($doc['id'] ?? 0),
                    'document_no' => (string) ($doc['document_no'] ?? ''),
                    'document_title' => (string) ($doc['document_title'] ?? $doc['title'] ?? $doc['file_name'] ?? ''),
                    'user_id' => (int) ($doc['created_by'] ?? $doc['uploaded_by'] ?? $doc['owner_user_id'] ?? 0),
                    'user_name' => (string) ($doc['created_by_name'] ?? $doc['uploaded_by_name'] ?? $doc['owner_name'] ?? 'System'),
                    'action' => 'document_registered',
                    'description' => 'Document record registered in DMS.',
                    'module_name' => (string) ($doc['source_module'] ?? $doc['module_name'] ?? 'DMS'),
                    'severity' => 'info',
                    'status' => (string) ($doc['status'] ?? 'Success'),
                    'created_at' => (string) ($doc['created_at'] ?? $doc['updated_at'] ?? ''),
                    'event_source' => 'dms_documents',
                );
            }
        } catch (\Throwable $e) { log_message('warning', 'DMS document audit fallback failed: ' . $e->getMessage()); }
    }

    protected function appendVersionAuditFallback(array &$rows, array $filters)
    {
        if (!$this->tableExists('dms_document_versions')) { return; }
        try {
            $builder = $this->dmsDb()->table('dms_document_versions v');
            if ($this->tableExists('dms_documents')) {
                $builder->join('dms_documents d', 'd.id = v.document_id', 'left');
            }
            if (!empty($filters['document_id'])) { $builder->where('v.document_id', (int) $filters['document_id']); }
            if (!empty($filters['search'])) {
                $search = (string) $filters['search'];
                $builder->groupStart()->like('v.file_name', $search);
                if ($this->tableExists('dms_documents')) { $builder->orLike('d.document_no', $search)->orLike('d.document_title', $search); }
                $builder->groupEnd();
            }
            $select = 'v.id, v.document_id, v.version_no, v.file_name, v.change_reason, v.uploaded_by, v.uploaded_at, v.created_at, v.status';
            if ($this->tableExists('dms_documents')) { $select .= ', d.document_no, d.document_title, d.module_name'; }
            $versions = $builder->select($select)->orderBy('v.id', 'DESC')->limit(80)->get()->getResultArray();
            foreach ($versions as $v) {
                $rows[] = array(
                    'id' => (int) ($v['id'] ?? 0),
                    'document_id' => (int) ($v['document_id'] ?? 0),
                    'document_no' => (string) ($v['document_no'] ?? ''),
                    'document_title' => (string) ($v['document_title'] ?? $v['file_name'] ?? ''),
                    'user_id' => (int) ($v['uploaded_by'] ?? 0),
                    'user_name' => 'User #' . (string) ((int) ($v['uploaded_by'] ?? 0)),
                    'action' => 'version_saved',
                    'description' => 'Version ' . (string) ($v['version_no'] ?? '') . ' saved. ' . (string) ($v['change_reason'] ?? ''),
                    'module_name' => (string) ($v['source_module'] ?? $v['module_name'] ?? 'DMS'),
                    'severity' => 'info',
                    'status' => (string) ($v['status'] ?? 'Success'),
                    'created_at' => (string) ($v['uploaded_at'] ?? $v['created_at'] ?? ''),
                    'event_source' => 'dms_document_versions',
                );
            }
        } catch (\Throwable $e) { log_message('warning', 'DMS version audit fallback failed: ' . $e->getMessage()); }
    }

    protected function appendModuleExchangeAuditFallback(array &$rows, array $filters)
    {
        if (!$this->tableExists('dms_module_document_exchange')) { return; }
        try {
            $builder = $this->dmsDb()->table('dms_module_document_exchange');
            if (!empty($filters['document_id'])) { $builder->where('document_id', (int) $filters['document_id']); }
            if (!empty($filters['module'])) { $builder->groupStart()->where('source_module', $filters['module'])->orWhere('target_module', $filters['module'])->groupEnd(); }
            if (!empty($filters['search'])) { $search = (string) $filters['search']; $builder->groupStart()->like('document_no', $search)->orLike('purpose', $search)->orLike('source_record_no', $search)->groupEnd(); }
            $rowsDb = $builder->orderBy($this->hasColumn('dms_module_document_exchange', 'created_at') ? 'created_at' : 'id', 'DESC')->limit(60)->get()->getResultArray();
            foreach ($rowsDb as $x) {
                $rows[] = array(
                    'id' => (int) ($x['id'] ?? 0),
                    'document_id' => (int) ($x['document_id'] ?? 0),
                    'document_no' => (string) ($x['document_no'] ?? ''),
                    'document_title' => (string) ($x['document_type'] ?? 'Module document exchange'),
                    'user_id' => (int) ($x['created_by'] ?? 0),
                    'user_name' => (string) ($x['created_by_name'] ?? 'System'),
                    'action' => 'module_document_exchange',
                    'description' => (string) ($x['source_module'] ?? '') . ' → ' . (string) ($x['target_module'] ?? '') . ' · ' . (string) ($x['purpose'] ?? ''),
                    'module_name' => (string) ($x['source_module'] ?? 'DMS'),
                    'severity' => 'info',
                    'status' => (string) ($x['transfer_status'] ?? 'registered'),
                    'created_at' => (string) ($x['created_at'] ?? ''),
                    'event_source' => 'dms_module_document_exchange',
                );
            }
        } catch (\Throwable $e) { log_message('warning', 'DMS exchange audit fallback failed: ' . $e->getMessage()); }
    }

    protected function appendPermissionDecisionFallback(array &$rows, array $filters)
    {
        if (!$this->tableExists('dms_permission_decisions')) { return; }
        try {
            $builder = $this->dmsDb()->table('dms_permission_decisions');
            if (!empty($filters['document_id'])) { $builder->where('document_id', (int) $filters['document_id']); }
            if (!empty($filters['user_id'])) { $builder->where('user_id', (int) $filters['user_id']); }
            if (!empty($filters['search'])) { $search = (string) $filters['search']; $builder->groupStart()->like('permission_key', $search)->orLike('user_name', $search)->orLike('reason', $search)->groupEnd(); }
            $rowsDb = $builder->orderBy($this->hasColumn('dms_permission_decisions', 'created_at') ? 'created_at' : 'id', 'DESC')->limit(60)->get()->getResultArray();
            foreach ($rowsDb as $d) {
                $rows[] = array(
                    'id' => (int) ($d['id'] ?? 0),
                    'document_id' => (int) ($d['document_id'] ?? 0),
                    'user_id' => (int) ($d['user_id'] ?? 0),
                    'user_name' => (string) ($d['user_name'] ?? 'System'),
                    'action' => 'permission_' . (string) ($d['decision'] ?? 'checked'),
                    'description' => (string) ($d['permission_key'] ?? '') . ' · ' . (string) ($d['reason'] ?? ''),
                    'module_name' => 'DMS Security',
                    'severity' => strtolower((string) ($d['decision'] ?? '')) === 'denied' ? 'warning' : 'info',
                    'status' => (string) ($d['decision'] ?? 'logged'),
                    'created_at' => (string) ($d['created_at'] ?? ''),
                    'event_source' => 'dms_permission_decisions',
                );
            }
        } catch (\Throwable $e) { log_message('warning', 'DMS permission fallback failed: ' . $e->getMessage()); }
    }

    protected function getRetentionRules()
    {
        return $this->getRetentionRulesList();
    }

    protected function buildShareStats(array $shares, array $requests)
    {
        $stats = array('active_shares' => 0, 'external_shares' => 0, 'internal_shares' => 0, 'pending_requests' => 0, 'expired_links' => 0);
        foreach ($shares as $share) {
            $status = strtolower((string) ($share['status'] ?? 'active'));
            if ($status === 'active' || $status === '') { $stats['active_shares']++; }
            $type = strtolower((string) ($share['share_type'] ?? $share['type'] ?? 'internal'));
            if (strpos($type, 'external') !== false || !empty($share['external_email'])) { $stats['external_shares']++; } else { $stats['internal_shares']++; }
            $expires = (string) ($share['expires_at'] ?? $share['expiry_date'] ?? '');
            if ($expires !== '' && strtotime($expires) !== false && strtotime($expires) < time()) { $stats['expired_links']++; }
        }
        foreach ($requests as $request) {
            if (strpos(strtolower((string) ($request['status'] ?? 'pending')), 'pending') !== false) { $stats['pending_requests']++; }
        }
        return $stats;
    }

    protected function buildExpiryStats(array $docs)
    {
        $stats = array('expiring_soon' => 0, 'expired' => 0, 'legal_hold' => 0, 'retention_due' => 0, 'archive_due' => 0, 'disposal_pending' => 0);
        $now = time();
        foreach ($docs as $doc) {
            $expiry = (string) ($doc['expiry_date'] ?? $doc['valid_to'] ?? '');
            $ts = $expiry !== '' ? strtotime($expiry) : false;
            if ($ts !== false && $ts < $now) { $stats['expired']++; }
            elseif ($ts !== false && $ts <= strtotime('+30 days')) { $stats['expiring_soon']++; }
            $retentionStatus = strtolower((string) ($doc['retention_status'] ?? ''));
            if ($retentionStatus === 'legal_hold' || !empty($doc['legal_hold_flag'])) { $stats['legal_hold']++; }
            if (strpos($retentionStatus, 'due') !== false || !empty($doc['is_retention_overdue'])) { $stats['retention_due']++; }
            if ($retentionStatus === 'archive_due') { $stats['archive_due']++; }
            if (in_array($retentionStatus, array('disposal_due', 'disposal_pending'), true)) { $stats['disposal_pending']++; }
        }
        return $stats;
    }

    protected function buildDocumentStats(array $docs)
    {
        return array('total_documents' => count($docs), 'confidential' => $this->countConfidential($docs), 'active' => count($docs), 'pending' => 0);
    }

    protected function buildTrashStats(array $docs)
    {
        return array('deleted_documents' => count($docs), 'recoverable' => count($docs), 'purge_due' => 0);
    }

    protected function buildAuditStats(array $logs)
    {
        $stats = array('total_events' => count($logs), 'warnings' => 0, 'failed' => 0, 'success' => 0);
        foreach ($logs as $log) {
            $severity = strtolower((string) ($log['severity'] ?? 'info'));
            $status = strtolower((string) ($log['status'] ?? 'success'));
            if ($severity === 'warning' || $severity === 'high') { $stats['warnings']++; }
            if (strpos($status, 'fail') !== false || strpos($status, 'denied') !== false) { $stats['failed']++; } else { $stats['success']++; }
        }
        return $stats;
    }

    protected function countConfidential(array $docs)
    {
        $count = 0;
        foreach ($docs as $doc) {
            $conf = strtolower((string) ($doc['confidentiality_level'] ?? $doc['confidentiality'] ?? ''));
            if (strpos($conf, 'confidential') !== false || strpos($conf, 'restricted') !== false || strpos($conf, 'legal') !== false) { $count++; }
        }
        return $count;
    }

    protected function demoDocuments()
    {
        return array();
    }


    protected function getLegalHoldDocuments(array $filters = array())
    {
        if (!$this->tableExists('dms_documents')) { return array(); }
        try {
            $builder = $this->dmsDb()->table('dms_documents');
            $builder->groupStart();
            if ($this->hasColumn('dms_documents', 'legal_hold_flag')) { $builder->where('legal_hold_flag', 1); }
            if ($this->hasColumn('dms_documents', 'retention_status')) { $builder->orWhere('retention_status', 'legal_hold'); }
            if ($this->hasColumn('dms_documents', 'lifecycle_status')) { $builder->orWhere('lifecycle_status', 'legal_hold'); }
            $builder->groupEnd();
            $this->applyCommonFilters($builder, 'dms_documents', $filters);
            return $builder->orderBy($this->hasColumn('dms_documents', 'legal_hold_at') ? 'legal_hold_at' : 'updated_at', 'DESC')->limit(100)->get()->getResultArray();
        } catch (\Throwable $e) { return array(); }
    }

    protected function getDisposalRequests(array $filters = array())
    {
        if (!$this->tableExists('dms_disposal_requests')) { return array(); }
        try {
            $builder = $this->dmsDb()->table('dms_disposal_requests');
            $this->applyCommonFilters($builder, 'dms_disposal_requests', $filters);
            return $builder->orderBy('requested_at', 'DESC')->limit(100)->get()->getResultArray();
        } catch (\Throwable $e) { return array(); }
    }

    protected function getDisposalCertificates(array $filters = array())
    {
        if (!$this->tableExists('dms_disposal_certificates')) { return array(); }
        try {
            $builder = $this->dmsDb()->table('dms_disposal_certificates');
            return $builder->orderBy('issued_at', 'DESC')->limit(50)->get()->getResultArray();
        } catch (\Throwable $e) { return array(); }
    }

    protected function getRetentionEvents(array $filters = array())
    {
        if (!$this->tableExists('dms_retention_events')) { return array(); }
        try {
            $builder = $this->dmsDb()->table('dms_retention_events');
            return $builder->orderBy('created_at', 'DESC')->limit(100)->get()->getResultArray();
        } catch (\Throwable $e) { return array(); }
    }

    public function applyRetentionRuleAction(array $payload)
    {
        return $this->applyRetentionRuleToDocument((int) ($payload['document_id'] ?? 0), (int) ($payload['rule_id'] ?? 0), (string) ($payload['reason'] ?? ''));
    }

    public function placeLegalHoldAction(array $payload)
    {
        return $this->placeDocumentLegalHold((int) ($payload['document_id'] ?? 0), (string) ($payload['reason'] ?? $payload['legal_hold_reason'] ?? ''));
    }

    public function releaseLegalHoldAction(array $payload)
    {
        return $this->releaseDocumentLegalHold((int) ($payload['document_id'] ?? 0), (string) ($payload['reason'] ?? $payload['release_reason'] ?? ''));
    }

    public function archiveRetentionAction(array $payload)
    {
        return $this->documentLifecycleService()->archiveDocument(
            (int) ($payload['document_id'] ?? 0),
            (string) ($payload['reason'] ?? $payload['archive_reason'] ?? ''),
            array('user_id' => $this->currentUserId(), 'user_name' => $this->currentUserName())
        );
    }

    public function restoreRetentionAction(array $payload)
    {
        return $this->documentLifecycleService()->restoreFromArchive(
            (int) ($payload['document_id'] ?? 0),
            (string) ($payload['reason'] ?? ''),
            array('user_id' => $this->currentUserId(), 'user_name' => $this->currentUserName())
        );
    }

    public function requestDisposalAction(array $payload)
    {
        return $this->requestDocumentDisposal((int) ($payload['document_id'] ?? 0), $payload);
    }

    public function approveDisposalAction(array $payload)
    {
        return $this->approveDocumentDisposal((int) ($payload['document_id'] ?? 0), (int) ($payload['disposal_request_id'] ?? 0), (string) ($payload['comments'] ?? $payload['reason'] ?? ''));
    }

    public function rejectDisposalAction(array $payload)
    {
        return $this->rejectDocumentDisposal((int) ($payload['document_id'] ?? 0), (int) ($payload['disposal_request_id'] ?? 0), (string) ($payload['comments'] ?? $payload['reason'] ?? ''));
    }

    public function completeDisposalAction(array $payload)
    {
        return $this->completeDocumentDisposal((int) ($payload['document_id'] ?? 0), $payload);
    }

    protected function applyCommonFilters($builder, $table, array $filters)
    {
        if (!empty($filters['search'])) {
            $search = (string) $filters['search'];
            $builder->groupStart();
            $used = false;
            foreach (array('title', 'document_title', 'file_name', 'document_no', 'action', 'description', 'action_reason', 'user_name', 'module_name', 'shared_with_name', 'shared_with_email', 'requester_name', 'source_module', 'target_module') as $column) {
                if ($this->hasColumn($table, $column)) {
                    $used ? $builder->orLike($column, $search) : $builder->like($column, $search);
                    $used = true;
                }
            }
            if (!$used && $this->hasColumn($table, 'id')) { $builder->like('id', $search); }
            $builder->groupEnd();
        }
        foreach (array('module' => 'module_name', 'status' => 'status', 'document_type' => 'document_type', 'retention_status' => 'retention_status', 'disposal_approval_status' => 'disposal_approval_status', 'document_id' => 'document_id', 'action' => 'action') as $filterKey => $column) {
            if (isset($filters[$filterKey]) && $filters[$filterKey] !== '' && $this->hasColumn($table, $column)) {
                $builder->where($column, $filters[$filterKey]);
            }
        }
        if (!empty($filters['from_date']) && $this->hasColumn($table, 'created_at')) { $builder->where('created_at >=', $filters['from_date'] . ' 00:00:00'); }
        if (!empty($filters['to_date']) && $this->hasColumn($table, 'created_at')) { $builder->where('created_at <=', $filters['to_date'] . ' 23:59:59'); }

        $this->applyGovernanceTenantScope($builder, $table, $filters);
        $this->applyGovernanceActorScope($builder, $table, $filters);
    }

    protected function applyGovernanceTenantScope($builder, $table, array $filters)
    {
        $brandId = (int) ($filters['brand_id'] ?? 0);
        $branchId = (int) ($filters['branch_id'] ?? 0);
        if ($brandId > 0 && $this->hasColumn($table, 'brand_id')) { $builder->where('brand_id', $brandId); }
        if ($branchId > 0 && $this->hasColumn($table, 'branch_id')) {
            $builder->groupStart()->where('branch_id', $branchId)->orWhere('branch_id', null)->orWhere('branch_id', 0)->groupEnd();
        }
    }

    protected function applyGovernanceActorScope($builder, $table, array $filters)
    {
        if (empty($filters['strict_actor_scope']) || $this->isGovernanceAdminActor($filters)) { return; }
        $userId = (int) ($filters['user_id'] ?? 0);
        $role = strtolower((string) ($filters['actor_role'] ?? 'employee'));
        if ($userId <= 0) { $builder->where('id', 0); return; }

        // Auditors with audit permission can inspect tenant audit evidence, but they do not
        // become DMS administrators and cannot see Settings or mutate documents.
        if ($table === 'dms_audit_logs' && in_array($role, array('auditor','dms_auditor'), true)) { return; }

        if ($table === 'dms_documents') {
            $this->applyGovernanceDocumentScope($builder, $filters);
            return;
        }

        if (in_array($table, array('dms_document_shares','dms_shares'), true)) {
            $ids = $this->governanceAccessibleDocumentIds($filters);
            $builder->groupStart();
            $used = false;
            foreach (array('shared_with_id','created_by') as $column) {
                if (!$this->hasColumn($table, $column)) { continue; }
                $used ? $builder->orWhere($column, $userId) : $builder->where($column, $userId); $used = true;
            }
            if (!empty($ids) && $this->hasColumn($table, 'document_id')) {
                $used ? $builder->orWhereIn('document_id', $ids) : $builder->whereIn('document_id', $ids); $used = true;
            }
            if (!$used) { $builder->where('id', 0); }
            $builder->groupEnd();
            return;
        }

        if ($table === 'dms_access_requests') {
            $ids = $this->governanceAccessibleDocumentIds($filters);
            $builder->groupStart();
            $used = false;
            if ($this->hasColumn($table, 'requester_user_id')) { $builder->where('requester_user_id', $userId); $used = true; }
            if (!empty($ids) && $this->hasColumn($table, 'document_id')) {
                $used ? $builder->orWhereIn('document_id', $ids) : $builder->whereIn('document_id', $ids); $used = true;
            }
            if (!$used) { $builder->where('id', 0); }
            $builder->groupEnd();
            return;
        }

        if ($this->hasColumn($table, 'document_id')) {
            $ids = $this->governanceAccessibleDocumentIds($filters);
            empty($ids) ? $builder->where('document_id', 0) : $builder->whereIn('document_id', $ids);
            return;
        }

        if ($this->hasColumn($table, 'user_id')) { $builder->where('user_id', $userId); }
        elseif ($this->hasColumn($table, 'requested_by')) { $builder->where('requested_by', $userId); }
        else { $builder->where('id', 0); }
    }

    protected function applyGovernanceDocumentScope($builder, array $filters)
    {
        $userId = (int) ($filters['user_id'] ?? 0);
        $role = strtolower((string) ($filters['actor_role'] ?? 'employee'));
        $departmentId = (int) ($filters['department_id'] ?? 0);
        $ids = $this->governanceAccessibleDocumentIds($filters);
        $builder->groupStart();
        $used = false;
        foreach (array('owner_user_id','created_by','uploaded_by','restricted_owner_user_id','renewal_owner_user_id') as $column) {
            if (!$this->hasColumn('dms_documents', $column)) { continue; }
            $used ? $builder->orWhere($column, $userId) : $builder->where($column, $userId); $used = true;
        }
        if ($role === 'dms_manager' && $departmentId > 0 && $this->hasColumn('dms_documents','department_id')) {
            $used ? $builder->orWhere('department_id', $departmentId) : $builder->where('department_id', $departmentId); $used = true;
        }
        if (!empty($ids)) {
            $used ? $builder->orWhereIn('id', $ids) : $builder->whereIn('id', $ids); $used = true;
        }
        if (!$used) { $builder->where('id', 0); }
        $builder->groupEnd();
    }

    protected function governanceAccessibleDocumentIds(array $filters)
    {
        $userId = (int) ($filters['user_id'] ?? 0);
        $role = strtolower((string) ($filters['actor_role'] ?? 'employee'));
        if ($userId <= 0) { return array(); }
        $ids = array();
        try {
            if ($this->tableExists('dms_documents')) {
                $b = $this->dmsDb()->table('dms_documents')->select('id');
                $b->groupStart(); $used = false;
                foreach (array('owner_user_id','created_by','uploaded_by','restricted_owner_user_id','renewal_owner_user_id') as $column) {
                    if (!$this->hasColumn('dms_documents', $column)) { continue; }
                    $used ? $b->orWhere($column, $userId) : $b->where($column, $userId); $used = true;
                }
                if ($role === 'dms_manager' && (int) ($filters['department_id'] ?? 0) > 0 && $this->hasColumn('dms_documents','department_id')) {
                    $used ? $b->orWhere('department_id', (int) $filters['department_id']) : $b->where('department_id', (int) $filters['department_id']); $used = true;
                }
                if (!$used) { $b->where('id', 0); }
                $b->groupEnd();
                foreach ($b->get()->getResultArray() as $row) { if (!empty($row['id'])) { $ids[] = (int) $row['id']; } }
            }
            if ($this->tableExists('dms_document_shares')) {
                $b = $this->dmsDb()->table('dms_document_shares')->select('document_id')
                    ->groupStart()->where('shared_with_id', $userId)->orWhere('created_by', $userId)->groupEnd();
                foreach ($b->get()->getResultArray() as $row) { if (!empty($row['document_id'])) { $ids[] = (int) $row['document_id']; } }
            }
            if ($this->tableExists('dms_approvals')) {
                foreach ($this->dmsDb()->table('dms_approvals')->select('document_id')->where('approver_user_id', $userId)->get()->getResultArray() as $row) { if (!empty($row['document_id'])) { $ids[] = (int) $row['document_id']; } }
            }
            if ($this->tableExists('dms_esign_requests')) {
                foreach ($this->dmsDb()->table('dms_esign_requests')->select('document_id')->where('signer_user_id', $userId)->get()->getResultArray() as $row) { if (!empty($row['document_id'])) { $ids[] = (int) $row['document_id']; } }
            }
        } catch (\Throwable $e) {
            log_message('warning', 'DMS governance actor scope failed: ' . $e->getMessage());
        }
        return array_values(array_unique($ids));
    }

    protected function isGovernanceAdminActor(array $filters)
    {
        $role = strtolower((string) ($filters['actor_role'] ?? 'employee'));
        return !empty($filters['actor_is_admin']) || in_array($role, array('dms_admin','admin','owner','erp_owner','brand_admin','super_admin'), true);
    }

    protected function hasColumn($table, $column)
    {
        try { return in_array($column, $this->dmsDb()->getFieldNames($table), true); } catch (\Throwable $e) { return false; }
    }
}
