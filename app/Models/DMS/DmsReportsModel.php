<?php

namespace App\Models\Dms;

use App\Services\Dms\DmsDocumentLifecycleService;
use App\Services\Dms\DmsDocumentQueryService;

/**
 * DMS Reports & Export Center model.
 * Step 12 converts reports from demo-only output to database-backed report runs,
 * exports, schedules, and enterprise governance reports.
 * PHP 7.4.33 compatible.
 */
class DmsReportsModel extends DmsBaseModel
{
    /** @var array<string,array> */
    protected $documentCache = array();

    /** @var array<string,array<int,int>> */
    protected $actorDocumentIdCache = array();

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

    /**
     * @param array<string,mixed> $filters
     * @return array<string,mixed>
     */
    public function getPageData(array $filters = array())
    {
        $catalog = $this->getReportCatalog();

        return array(
            'group' => 'reports',
            'page_slug' => 'reports',
            'title' => 'Reports & Export Center',
            'stats' => $this->getStatsOnly($filters),
            'report_catalog' => $catalog,
            'report_groups' => $this->groupCatalog($catalog),
            'recent_runs' => $this->getRecentReportRuns(10, $filters),
            'export_history' => $this->getExportHistory(10, $filters),
            'scheduled_reports' => $this->getScheduledReports(10, $filters),
            'filters' => $filters,
            'status_summary' => $this->documentStatusSummaryRows($filters),
            'module_summary' => $this->moduleSummary($filters),
            'security_summary' => $this->securitySummary($filters),
            'data_source' => $this->tableExists('dms_documents') ? 'database' : 'unavailable',
        );
    }

    /**
     * @param array<string,mixed> $filters
     * @return array<string,int>
     */
    public function getStatsOnly(array $filters = array())
    {
        $documentsAll = $this->getDocumentRows($filters, 10000, true);
        $documentsActive = array();
        $statusCounts = array();
        $securityCounts = array();
        $moduleCounts = array();

        $stats = array(
            'total_documents' => 0,
            'active_documents' => 0,
            'draft_documents' => 0,
            'in_review_documents' => 0,
            'approved_documents' => 0,
            'signed_documents' => 0,
            'pending_signature' => 0,
            'archived_documents' => 0,
            'trash_documents' => 0,
            'expired_documents' => 0,
            'expiring_30_days' => 0,
            'available_reports' => count($this->getReportCatalog()),
            'exports_generated' => $this->countRowsForActor('dms_report_exports', array(), $filters),
            'scheduled_reports' => $this->countRowsForActor('dms_report_schedules', array('schedule_status' => 'active'), $filters),
            'pending_approvals' => 0,
            'workflow_overdue' => 0,
            'ocr_review_pending' => 0,
            'retention_due' => 0,
            'legal_hold' => 0,
            'active_shares' => $this->countRowsForActor('dms_document_shares', array('share_status' => 'active'), $filters),
            'audit_events' => $this->countRowsForActor('dms_audit_logs', array(), $filters),
            'module_exchanges' => $this->countRowsForActor('dms_module_document_exchange', array(), $filters),
            'esign_pending' => 0,
            'esign_signed' => 0,
            'status_summary' => array(),
            'module_summary' => array(),
            'security_summary' => array(),
        );

        foreach ($documentsAll as $doc) {
            $bucket = $this->documentPrimaryStatus($doc);
            $module = $this->displayModule($doc);
            $security = $this->displaySecurity($doc);
            if (!isset($statusCounts[$bucket])) { $statusCounts[$bucket] = 0; }
            if (!isset($moduleCounts[$module])) { $moduleCounts[$module] = 0; }
            if (!isset($securityCounts[$security])) { $securityCounts[$security] = 0; }
            $statusCounts[$bucket]++;
            $moduleCounts[$module]++;
            $securityCounts[$security]++;

            if (!$this->isTrashDocument($doc)) {
                $documentsActive[] = $doc;
            }
        }

        $stats['total_documents'] = count($documentsAll);
        $stats['active_documents'] = count($documentsActive);
        $stats['draft_documents'] = (int) ($statusCounts['Draft'] ?? 0);
        $stats['in_review_documents'] = (int) ($statusCounts['In Review'] ?? 0);
        $stats['approved_documents'] = (int) ($statusCounts['Approved'] ?? 0);
        $stats['signed_documents'] = (int) ($statusCounts['Signed'] ?? 0);
        $stats['pending_signature'] = (int) ($statusCounts['Signature Pending'] ?? 0);
        $stats['archived_documents'] = (int) ($statusCounts['Archived'] ?? 0);
        $stats['trash_documents'] = (int) ($statusCounts['Trash'] ?? 0);
        $stats['esign_pending'] = $stats['pending_signature'];
        $stats['esign_signed'] = $stats['signed_documents'];

        foreach ($documentsActive as $doc) {
            $approval = strtolower((string) ($doc['approval_status'] ?? $doc['status'] ?? ''));
            $workflow = strtolower((string) ($doc['workflow_status'] ?? ''));
            $retention = strtolower((string) ($doc['retention_status'] ?? ''));
            $ocr = strtolower((string) ($doc['ocr_status'] ?? ''));
            $validTo = $this->val($doc, array('valid_to', 'expiry_date'), '');
            $expiry = $this->expiryStatus($validTo);

            if (strpos($approval, 'pending') !== false || strpos($workflow, 'in_progress') !== false || $this->documentPrimaryStatus($doc) === 'In Review') {
                $stats['pending_approvals']++;
            }
            if ($retention === 'retention_due' || $retention === 'archive_due' || $retention === 'disposal_due') {
                $stats['retention_due']++;
            }
            if ($retention === 'legal_hold' || (int) ($doc['legal_hold'] ?? 0) === 1 || (int) ($doc['is_legal_hold'] ?? 0) === 1) {
                $stats['legal_hold']++;
            }
            if (in_array($ocr, array('review_required', 'pending_review', 'failed'), true)) {
                $stats['ocr_review_pending']++;
            }
            if ($expiry === 'Expired') {
                $stats['expired_documents']++;
            }
            if ($expiry === 'Expiring 0-30 Days') {
                $stats['expiring_30_days']++;
            }
        }

        if ($this->tableExists('dms_esign_requests')) {
            try {
                $pending = $this->dmsDb()->table('dms_esign_requests');
                if ($this->hasColumn('dms_esign_requests', 'esign_status')) {
                    $pending->groupStart()->where('esign_status', 'pending')->orWhere('esign_status', 'requested')->orWhere('esign_status', 'in_progress')->groupEnd();
                    $stats['esign_pending'] = max($stats['esign_pending'], (int) $pending->countAllResults());
                }
            } catch (\Throwable $e) { /* keep calculated value */ }
            try {
                $signed = $this->dmsDb()->table('dms_esign_requests');
                if ($this->hasColumn('dms_esign_requests', 'esign_status')) {
                    $signed->groupStart()->where('esign_status', 'signed')->orWhere('esign_status', 'completed')->groupEnd();
                    $stats['esign_signed'] = max($stats['esign_signed'], (int) $signed->countAllResults());
                    $stats['signed_documents'] = max($stats['signed_documents'], $stats['esign_signed']);
                }
            } catch (\Throwable $e) { /* keep calculated value */ }
        }

        if ($this->tableExists('dms_workflow_tasks') && $this->hasColumn('dms_workflow_tasks', 'due_at')) {
            try {
                $stats['workflow_overdue'] = (int) $this->dmsDb()->table('dms_workflow_tasks')
                    ->where('due_at <', $this->nowDateTime())
                    ->whereIn('task_status', array('pending', 'in_progress', 'overdue', 'escalated'))
                    ->countAllResults();
            } catch (\Throwable $e) { /* keep zero */ }
        }

        $stats['status_summary'] = $this->mapCountsForResponse($statusCounts);
        $stats['module_summary'] = $this->mapCountsForResponse($moduleCounts);
        $stats['security_summary'] = $this->mapCountsForResponse($securityCounts);

        return $stats;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function getReportCatalog()
    {
        $fallback = $this->defaultReportCatalog();
        if (!$this->tableExists('dms_report_definitions')) {
            return $fallback;
        }

        try {
            $rows = $this->dmsDb()->table('dms_report_definitions')
                ->where('status', 'active')
                ->orderBy('sort_order', 'ASC')
                ->orderBy('report_name', 'ASC')
                ->get()
                ->getResultArray();
            if (empty($rows)) {
                return $fallback;
            }
            $catalog = array();
            foreach ($rows as $row) {
                $catalog[] = array(
                    'id' => (string) ($row['report_key'] ?? ''),
                    'key' => (string) ($row['report_key'] ?? ''),
                    'name' => (string) ($row['report_name'] ?? 'Report'),
                    'group' => (string) ($row['report_group'] ?? 'Reports'),
                    'desc' => (string) ($row['report_description'] ?? ''),
                    'default_format' => (string) ($row['default_format'] ?? 'csv'),
                    'supported_formats' => $this->splitCsv((string) ($row['supported_formats'] ?? 'csv,json,html')),
                    'permission' => (string) ($row['required_permission'] ?? 'reports.view'),
                );
            }
            $existingKeys = array();
            foreach ($catalog as $item) {
                $existingKeys[(string) ($item['key'] ?? $item['id'] ?? '')] = true;
            }
            foreach ($fallback as $fallbackReport) {
                $fallbackKey = (string) ($fallbackReport['key'] ?? $fallbackReport['id'] ?? '');
                if ($fallbackKey !== '' && !isset($existingKeys[$fallbackKey])) {
                    $catalog[] = $fallbackReport;
                }
            }
            return $catalog;
        } catch (\Throwable $e) {
            log_message('warning', 'DMS report catalog read failed: ' . $e->getMessage());
            return $fallback;
        }
    }

    /**
     * @param string $reportId
     * @param array<string,mixed> $filters
     * @return array<string,mixed>|null
     */
    public function runReport($reportId, array $filters = array())
    {
        $start = microtime(true);
        $reportKey = $this->normalizeReportKey($reportId);
        $definition = $this->definitionByKey($reportKey);
        if ($definition === null) {
            return null;
        }

        try {
            $built = $this->buildReport($reportKey, $definition, $filters);
            $duration = (int) round((microtime(true) - $start) * 1000);
            $runId = $this->logReportRun($reportKey, $built, $filters, 'success', $duration, '');
            $built['run_id'] = $runId;
            return $built;
        } catch (\Throwable $e) {
            $duration = (int) round((microtime(true) - $start) * 1000);
            $this->logReportRun($reportKey, array('name' => $definition['name'], 'row_count' => 0), $filters, 'failed', $duration, $e->getMessage());
            log_message('error', 'DMS report run failed: ' . $e->getMessage());
            return array(
                'id' => $reportKey,
                'name' => (string) ($definition['name'] ?? 'Report'),
                'desc' => (string) ($definition['desc'] ?? ''),
                'generated_at' => date('Y-m-d H:i'),
                'period' => $this->periodLabel($filters),
                'row_count' => 0,
                'columns' => array('Error'),
                'rows' => array(array('Error' => $e->getMessage())),
                'chart' => array(),
                'summary' => array('status' => 'failed'),
                'filters' => $filters,
            );
        }
    }

    /**
     * @param string $reportId
     * @param array<string,mixed> $filters
     * @return string
     */
    public function exportReportCsv($reportId, array $filters = array())
    {
        $report = $this->runReport($reportId, $filters);
        if ($report === null) {
            return '';
        }
        $csv = $this->toCsv((array) ($report['columns'] ?? array()), (array) ($report['rows'] ?? array()));
        $this->logReportExport((string) ($report['id'] ?? $reportId), $report, $filters, 'csv', $this->exportFileName($report, 'csv'));
        return $csv;
    }

    /**
     * @param string $reportId
     * @param array<string,mixed> $filters
     * @return string
     */
    public function exportReportJson($reportId, array $filters = array())
    {
        $report = $this->runReport($reportId, $filters);
        if ($report === null) {
            return '{}';
        }
        $this->logReportExport((string) ($report['id'] ?? $reportId), $report, $filters, 'json', $this->exportFileName($report, 'json'));
        return json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param string $reportId
     * @param array<string,mixed> $filters
     * @return string
     */
    public function exportReportHtml($reportId, array $filters = array())
    {
        $report = $this->runReport($reportId, $filters);
        if ($report === null) {
            return '<p>Report not found.</p>';
        }
        $html = $this->toHtml($report);
        $this->logReportExport((string) ($report['id'] ?? $reportId), $report, $filters, 'html', $this->exportFileName($report, 'html'));
        return $html;
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function scheduleReport(array $payload)
    {
        $reportKey = $this->normalizeReportKey((string) ($payload['report_id'] ?? $payload['report_key'] ?? ''));
        $definition = $this->definitionByKey($reportKey);
        if ($definition === null) {
            return array('success' => false, 'message' => 'Report not found.', 'status' => 404);
        }

        $frequency = strtolower(trim((string) ($payload['frequency'] ?? 'weekly')));
        if (!in_array($frequency, array('daily', 'weekly', 'monthly'), true)) {
            $frequency = 'weekly';
        }
        $format = strtolower(trim((string) ($payload['format'] ?? $payload['delivery_format'] ?? 'csv')));
        if (!in_array($format, array('csv', 'json', 'html'), true)) {
            $format = 'csv';
        }
        $email = trim((string) ($payload['email'] ?? $payload['delivery_email'] ?? ''));
        $filters = isset($payload['filters']) && is_array($payload['filters']) ? $payload['filters'] : array();
        $nextRun = $this->nextRunAt($frequency);
        $scheduleNo = 'RPT-SCH-' . strtoupper(substr(md5($reportKey . microtime(true)), 0, 10));

        $schedule = array(
            'schedule_no' => $scheduleNo,
            'report_key' => $reportKey,
            'report_id' => $reportKey,
            'report_name' => (string) $definition['name'],
            'frequency' => $frequency,
            'delivery_email' => $email !== '' ? $email : 'admin@company.com',
            'delivery_format' => $format,
            'filter_json' => json_encode($filters),
            'next_run_at' => $nextRun,
            'schedule_status' => 'active',
            'created_by' => $this->currentUserId(),
            'created_by_name' => $this->currentUserName(),
            'created_at' => $this->nowDateTime(),
            'updated_at' => $this->nowDateTime(),
        );

        if ($this->tableExists('dms_report_schedules')) {
            try {
                $insert = $schedule;
                unset($insert['report_id']);
                $this->dmsDb()->table('dms_report_schedules')->insert($this->filterToColumns('dms_report_schedules', $insert));
            } catch (\Throwable $e) {
                log_message('warning', 'DMS report schedule insert failed: ' . $e->getMessage());
            }
        }
        $this->logReportEvent($reportKey, 'report_scheduled', 'Report schedule created.', $schedule);

        return array(
            'schedule_id' => $scheduleNo,
            'schedule_no' => $scheduleNo,
            'report_id' => $reportKey,
            'report_name' => (string) $definition['name'],
            'frequency' => $frequency,
            'email' => $schedule['delivery_email'],
            'format' => $format,
            'next_run' => $nextRun,
            'status' => 'Scheduled',
        );
    }

    /**
     * @param int $limit
     * @return array<int,array<string,mixed>>
     */
    public function getRecentReportRuns($limit = 10, array $filters = array())
    {
        if (!$this->tableExists('dms_report_runs')) {
            return array();
        }
        try {
            $builder = $this->dmsDb()->table('dms_report_runs');
            $this->applyActorScope($builder, 'dms_report_runs', $filters);
            return $builder->orderBy('generated_at', 'DESC')->limit((int) $limit)->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
    }

    /**
     * @param int $limit
     * @return array<int,array<string,mixed>>
     */
    public function getExportHistory($limit = 10, array $filters = array())
    {
        if (!$this->tableExists('dms_report_exports')) {
            return array();
        }
        try {
            $builder = $this->dmsDb()->table('dms_report_exports');
            $this->applyActorScope($builder, 'dms_report_exports', $filters);
            return $builder->orderBy('exported_at', 'DESC')->limit((int) $limit)->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
    }

    /**
     * @param int $limit
     * @return array<int,array<string,mixed>>
     */
    public function getScheduledReports($limit = 10, array $filters = array())
    {
        if (!$this->tableExists('dms_report_schedules')) {
            return array();
        }
        try {
            $builder = $this->dmsDb()->table('dms_report_schedules');
            $this->applyActorScope($builder, 'dms_report_schedules', $filters);
            return $builder->orderBy('next_run_at', 'ASC')->limit((int) $limit)->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
    }

    /**
     * @return array<int,array<string,string>>
     */
    protected function defaultReportCatalog()
    {
        return array(
            array('id' => 'document_register', 'key' => 'document_register', 'name' => 'Document Register', 'group' => 'Workspace', 'desc' => 'Complete document register with lifecycle, security, approval, and retention details.', 'default_format' => 'csv', 'supported_formats' => array('csv', 'json', 'html'), 'permission' => 'reports.document_register.view'),
            array('id' => 'document_status_summary', 'key' => 'document_status_summary', 'name' => 'Document Count & Status Summary', 'group' => 'Workspace', 'desc' => 'Verified document counts by lifecycle/signature/archive/trash status from live DMS records.', 'default_format' => 'csv', 'supported_formats' => array('csv', 'json', 'html'), 'permission' => 'reports.document_status.view'),
            array('id' => 'compliance_expiry', 'key' => 'compliance_expiry', 'name' => 'Compliance Expiry Report', 'group' => 'Governance', 'desc' => 'Company licenses, certificates, policies, agreements, and compliance documents that are expired or expiring soon.', 'default_format' => 'csv', 'supported_formats' => array('csv', 'json', 'html'), 'permission' => 'reports.compliance_expiry.view'),
            array('id' => 'workflow_sla', 'key' => 'workflow_sla', 'name' => 'Workflow SLA Report', 'group' => 'Workflow', 'desc' => 'Workflow approval tasks by assignee, due date, SLA status, and completion state.', 'default_format' => 'csv', 'supported_formats' => array('csv', 'json', 'html'), 'permission' => 'reports.workflow_sla.view'),
            array('id' => 'ocr_review', 'key' => 'ocr_review', 'name' => 'OCR Review Report', 'group' => 'Intelligence', 'desc' => 'OCR jobs, review queue, extracted metadata confidence, and failed OCR records.', 'default_format' => 'csv', 'supported_formats' => array('csv', 'json', 'html'), 'permission' => 'reports.ocr_review.view'),
            array('id' => 'audit_security', 'key' => 'audit_security', 'name' => 'Audit & Security Report', 'group' => 'Governance', 'desc' => 'Audit trail and confidential/restricted access events.', 'default_format' => 'csv', 'supported_formats' => array('csv', 'json', 'html'), 'permission' => 'reports.audit_security.view'),
            array('id' => 'sharing_access', 'key' => 'sharing_access', 'name' => 'Sharing & Access Report', 'group' => 'Governance', 'desc' => 'Internal/external sharing, link expiry, restricted shares, and download activity.', 'default_format' => 'csv', 'supported_formats' => array('csv', 'json', 'html'), 'permission' => 'reports.sharing_access.view'),
            array('id' => 'archive_disposal', 'key' => 'archive_disposal', 'name' => 'Archive & Disposal Report', 'group' => 'Governance', 'desc' => 'Archive, retention, legal hold, disposal request, and disposal certificate status.', 'default_format' => 'csv', 'supported_formats' => array('csv', 'json', 'html'), 'permission' => 'reports.archive_disposal.view'),
            array('id' => 'erp_attachment', 'key' => 'erp_attachment', 'name' => 'ERP Attachment Completeness Report', 'group' => 'ERP Bridge', 'desc' => 'ERP-linked documents and required attachment completeness by record.', 'default_format' => 'csv', 'supported_formats' => array('csv', 'json', 'html'), 'permission' => 'reports.erp_attachment.view'),
            array('id' => 'version_control', 'key' => 'version_control', 'name' => 'Version Control Report', 'group' => 'Workflow', 'desc' => 'Version history, checked-out documents, restored versions, and locked documents.', 'default_format' => 'csv', 'supported_formats' => array('csv', 'json', 'html'), 'permission' => 'reports.version_control.view'),
            array('id' => 'ingestion_queue', 'key' => 'ingestion_queue', 'name' => 'Ingestion Queue Report', 'group' => 'Ingestion', 'desc' => 'Email, scanner, API, and mobile ingestion queue status.', 'default_format' => 'csv', 'supported_formats' => array('csv', 'json', 'html'), 'permission' => 'reports.ingestion_queue.view'),
        );
    }

    /**
     * @param array<int,array<string,mixed>> $catalog
     * @return array<string,array<int,array<string,mixed>>>
     */
    protected function groupCatalog(array $catalog)
    {
        $groups = array();
        foreach ($catalog as $report) {
            $group = (string) ($report['group'] ?? 'Reports');
            if (!isset($groups[$group])) {
                $groups[$group] = array();
            }
            $groups[$group][] = $report;
        }
        return $groups;
    }

    /**
     * @param string $key
     * @return array<string,mixed>|null
     */
    protected function definitionByKey($key)
    {
        $key = $this->normalizeReportKey($key);
        foreach ($this->getReportCatalog() as $definition) {
            if ((string) ($definition['key'] ?? $definition['id'] ?? '') === $key) {
                return $definition;
            }
        }
        return null;
    }

    protected function normalizeReportKey($reportId)
    {
        $reportId = trim((string) $reportId);
        $aliases = array(
            'r1' => 'document_register',
            'r2' => 'compliance_expiry',
            'r3' => 'workflow_sla',
            'r4' => 'audit_security',
            'r5' => 'sharing_access',
            'document-volume' => 'document_register',
            'document_volume' => 'document_register',
            'status' => 'document_status_summary',
            'document_status' => 'document_status_summary',
            'counts' => 'document_status_summary',
            'expiry' => 'compliance_expiry',
            'workflow' => 'workflow_sla',
            'audit' => 'audit_security',
        );
        return isset($aliases[$reportId]) ? $aliases[$reportId] : $reportId;
    }

    /**
     * @param string $reportKey
     * @param array<string,mixed> $definition
     * @param array<string,mixed> $filters
     * @return array<string,mixed>
     */
    protected function buildReport($reportKey, array $definition, array $filters)
    {
        switch ($reportKey) {
            case 'document_status_summary':
                $columns = array('Status', 'Count', 'Meaning');
                $rows = $this->documentStatusSummaryRows($filters);
                $chart = $this->chartFromRows($rows, 'Status');
                break;
            case 'compliance_expiry':
                $columns = array('Document No', 'Title', 'Company Type', 'Compliance Area', 'Authority', 'Registration / License No', 'Valid From', 'Valid To', 'Expiry Status', 'Renewal Status', 'Criticality', 'Owner');
                $rows = $this->complianceExpiryRows($filters);
                $chart = $this->chartFromRows($rows, 'Expiry Status');
                break;
            case 'workflow_sla':
                $columns = array('Task', 'Document', 'Module', 'Record No', 'Assignee', 'Role', 'Status', 'Due At', 'SLA', 'Completed At');
                $rows = $this->workflowSlaRows($filters);
                $chart = $this->chartFromRows($rows, 'SLA');
                break;
            case 'ocr_review':
                $columns = array('Document', 'OCR Status', 'Provider', 'Confidence', 'Review Status', 'Candidates', 'Error', 'Updated At');
                $rows = $this->ocrReviewRows($filters);
                $chart = $this->chartFromRows($rows, 'OCR Status');
                break;
            case 'audit_security':
                $columns = array('Event Source', 'Document ID', 'Action / Permission', 'User', 'Decision / Status', 'Severity', 'Description / Reason', 'Created At');
                $rows = $this->auditSecurityRows($filters);
                $chart = $this->chartFromRows($rows, 'Decision / Status');
                break;
            case 'sharing_access':
                $columns = array('Document', 'Shared With', 'Permission', 'External Link', 'Restricted', 'Downloads', 'Status', 'Expires At', 'Created At');
                $rows = $this->sharingAccessRows($filters);
                $chart = $this->chartFromRows($rows, 'Status');
                break;
            case 'archive_disposal':
                $columns = array('Document', 'Lifecycle', 'Retention', 'Legal Hold', 'Archive Date', 'Disposal Status', 'Certificate No', 'Owner', 'Updated At');
                $rows = $this->archiveDisposalRows($filters);
                $chart = $this->chartFromRows($rows, 'Retention');
                break;
            case 'erp_attachment':
                $columns = array('Module', 'Record Type', 'Record No', 'Record Title', 'Document', 'Document Type', 'Link Status', 'Completeness', 'Linked At');
                $rows = $this->erpAttachmentRows($filters);
                $chart = $this->chartFromRows($rows, 'Module');
                break;
            case 'version_control':
                $columns = array('Document', 'Version', 'Version Status', 'Current', 'Locked', 'Created By', 'Created At', 'Checkout Status', 'Source Action');
                $rows = $this->versionControlRows($filters);
                $chart = $this->chartFromRows($rows, 'Version Status');
                break;
            case 'ingestion_queue':
                $columns = array('Batch / Item', 'Channel', 'Source', 'Status', 'Document', 'File Name', 'Confidence', 'Error', 'Created At');
                $rows = $this->ingestionQueueRows($filters);
                $chart = $this->chartFromRows($rows, 'Status');
                break;
            case 'document_register':
            default:
                $columns = array('Document No', 'Title', 'Type', 'Scope', 'Module', 'Record No', 'Owner', 'Lifecycle', 'Approval', 'E-Sign', 'Security', 'Retention', 'Expiry Date', 'Updated At');
                $rows = $this->documentRegisterRows($filters);
                $chart = $this->chartFromRows($rows, 'Lifecycle');
                break;
        }

        return array(
            'id' => $reportKey,
            'key' => $reportKey,
            'name' => (string) ($definition['name'] ?? 'Report'),
            'desc' => (string) ($definition['desc'] ?? ''),
            'group' => (string) ($definition['group'] ?? 'Reports'),
            'generated_at' => date('Y-m-d H:i'),
            'period' => $this->periodLabel($filters),
            'row_count' => count($rows),
            'columns' => $columns,
            'rows' => $rows,
            'chart' => $chart,
            'summary' => $this->summaryForRows($rows, $columns),
            'filters' => $filters,
            'supported_formats' => (array) ($definition['supported_formats'] ?? array('csv', 'json', 'html')),
        );
    }

    /** @return array<int,array<string,string>> */
    protected function documentStatusSummaryRows(array $filters)
    {
        $documents = $this->getDocumentRows($filters, 10000, true);
        $counts = array();
        foreach ($documents as $doc) {
            $status = $this->documentPrimaryStatus($doc);
            if (!isset($counts[$status])) {
                $counts[$status] = 0;
            }
            $counts[$status]++;
        }

        $order = array('Active', 'Draft', 'In Review', 'Approved', 'Signature Pending', 'Signed', 'Archived', 'Trash', 'Expired');
        $rows = array();
        foreach ($order as $status) {
            if (!isset($counts[$status])) {
                continue;
            }
            $rows[] = array(
                'Status' => $status,
                'Count' => (string) (int) $counts[$status],
                'Meaning' => $this->statusMeaning($status),
            );
            unset($counts[$status]);
        }
        foreach ($counts as $status => $count) {
            $rows[] = array(
                'Status' => (string) $status,
                'Count' => (string) (int) $count,
                'Meaning' => $this->statusMeaning((string) $status),
            );
        }
        if (empty($rows)) {
            $rows[] = array('Status' => 'No documents', 'Count' => '0', 'Meaning' => 'No records matched the selected filters.');
        }
        return $rows;
    }

    /** @return array<int,array<string,string>> */
    protected function documentRegisterRows(array $filters)
    {
        $rows = array();
        foreach ($this->getDocuments($filters, 1000) as $doc) {
            $rows[] = array(
                'Document No' => $this->val($doc, array('document_no', 'document_number', 'id')),
                'Title' => $this->documentTitle($doc),
                'Type' => $this->val($doc, array('document_type', 'type'), 'General Document'),
                'Scope' => $this->displayScope($doc),
                'Module' => $this->displayModule($doc),
                'Record No' => $this->firstNonEmpty($doc, array('related_record_no', 'source_record_no', 'record_no')),
                'Owner' => $this->val($doc, array('owner_name', 'uploaded_by_name', 'created_by_name')),
                'Lifecycle' => $this->documentPrimaryStatus($doc),
                'Approval' => $this->displayApprovalStatus($doc),
                'E-Sign' => $this->displayEsignStatus($doc),
                'Security' => $this->displaySecurity($doc),
                'Retention' => $this->displayRetentionStatus($doc),
                'Expiry Date' => $this->val($doc, array('expiry_date', 'valid_to')),
                'Updated At' => $this->val($doc, array('updated_at', 'created_at')),
            );
        }
        return $rows;
    }

    /** @return array<int,array<string,string>> */
    protected function complianceExpiryRows(array $filters)
    {
        $docs = $this->companyDocuments($filters, 1000);
        $rows = array();
        foreach ($docs as $doc) {
            $validTo = $this->val($doc, array('valid_to', 'expiry_date'));
            $rows[] = array(
                'Document No' => $this->val($doc, array('document_no', 'document_number', 'id')),
                'Title' => $this->documentTitle($doc),
                'Company Type' => $this->val($doc, array('company_document_type', 'document_type'), 'Company Document'),
                'Compliance Area' => $this->val($doc, array('compliance_area'), 'General'),
                'Authority' => $this->val($doc, array('issuing_authority')),
                'Registration / License No' => $this->firstNonEmpty($doc, array('registration_no', 'license_no', 'policy_no', 'document_no')),
                'Valid From' => $this->val($doc, array('valid_from')),
                'Valid To' => $validTo,
                'Expiry Status' => $this->expiryStatus($validTo),
                'Renewal Status' => $this->val($doc, array('renewal_status'), 'not_started'),
                'Criticality' => $this->val($doc, array('criticality'), 'medium'),
                'Owner' => $this->val($doc, array('renewal_owner_name', 'owner_name')),
            );
        }
        return $rows;
    }

    /** @return array<int,array<string,string>> */
    protected function workflowSlaRows(array $filters)
    {
        $rows = array();
        if ($this->tableExists('dms_workflow_tasks')) {
            foreach ($this->tableRows('dms_workflow_tasks', $filters, 1000, 'created_at') as $task) {
                $doc = $this->documentById((int) ($task['document_id'] ?? 0));
                $dueAt = $this->val($task, array('due_at'));
                $status = $this->val($task, array('task_status'), 'pending');
                $rows[] = array(
                    'Task' => $this->val($task, array('task_name'), 'Workflow Task'),
                    'Document' => $this->documentTitle($doc),
                    'Module' => $this->val($doc, array('module_name'), ''),
                    'Record No' => $this->val($doc, array('related_record_no'), ''),
                    'Assignee' => $this->val($task, array('assigned_to_name'), ''),
                    'Role' => $this->val($task, array('assigned_to_role'), ''),
                    'Status' => $status,
                    'Due At' => $dueAt,
                    'SLA' => $this->slaStatus($dueAt, $status),
                    'Completed At' => $this->val($task, array('completed_at'), ''),
                );
            }
        }
        if (empty($rows)) {
            foreach ($this->getDocuments($filters, 1000) as $doc) {
                $approval = strtolower($this->val($doc, array('approval_status'), ''));
                if (strpos($approval, 'pending') === false && strpos(strtolower($this->val($doc, array('workflow_status'), '')), 'progress') === false) {
                    continue;
                }
                $rows[] = array(
                    'Task' => 'Document Approval',
                    'Document' => $this->documentTitle($doc),
                    'Module' => $this->val($doc, array('module_name'), ''),
                    'Record No' => $this->val($doc, array('related_record_no'), ''),
                    'Assignee' => $this->val($doc, array('owner_name'), ''),
                    'Role' => '',
                    'Status' => $approval !== '' ? $approval : 'pending',
                    'Due At' => $this->val($doc, array('approval_due_at', 'updated_at'), ''),
                    'SLA' => 'open',
                    'Completed At' => '',
                );
            }
        }
        return $rows;
    }

    /** @return array<int,array<string,string>> */
    protected function ocrReviewRows(array $filters)
    {
        $rows = array();
        if ($this->tableExists('dms_ocr_jobs')) {
            foreach ($this->tableRows('dms_ocr_jobs', $filters, 1000, 'created_at') as $job) {
                $doc = $this->documentById((int) ($job['document_id'] ?? 0));
                $rows[] = array(
                    'Document' => $this->documentTitle($doc),
                    'OCR Status' => $this->val($job, array('job_status'), $this->val($doc, array('ocr_status'), 'queued')),
                    'Provider' => $this->val($job, array('provider_key', 'provider_name'), 'mock'),
                    'Confidence' => $this->val($job, array('confidence_score', 'average_confidence'), ''),
                    'Review Status' => $this->val($doc, array('ocr_review_status'), 'pending_review'),
                    'Candidates' => (string) $this->candidateCount((int) ($job['id'] ?? 0), (int) ($job['document_id'] ?? 0)),
                    'Error' => $this->val($job, array('error_message'), ''),
                    'Updated At' => $this->val($job, array('updated_at', 'created_at'), ''),
                );
            }
        }
        if (empty($rows)) {
            foreach ($this->getDocuments($filters, 1000) as $doc) {
                if (!$this->hasAnyKey($doc, array('ocr_status', 'ocr_review_status', 'ocr_text'))) {
                    continue;
                }
                $rows[] = array(
                    'Document' => $this->documentTitle($doc),
                    'OCR Status' => $this->val($doc, array('ocr_status'), 'not_started'),
                    'Provider' => $this->val($doc, array('ocr_provider'), ''),
                    'Confidence' => $this->val($doc, array('ocr_confidence_score'), ''),
                    'Review Status' => $this->val($doc, array('ocr_review_status'), ''),
                    'Candidates' => '',
                    'Error' => $this->val($doc, array('ocr_error_message'), ''),
                    'Updated At' => $this->val($doc, array('updated_at', 'created_at'), ''),
                );
            }
        }
        return $rows;
    }

    /** @return array<int,array<string,string>> */
    protected function auditSecurityRows(array $filters)
    {
        $rows = array();
        if ($this->tableExists('dms_audit_logs')) {
            foreach ($this->tableRows('dms_audit_logs', $filters, 500, 'created_at') as $event) {
                $rows[] = array(
                    'Event Source' => 'Audit Log',
                    'Document ID' => $this->val($event, array('document_id'), ''),
                    'Action / Permission' => $this->val($event, array('action'), ''),
                    'User' => $this->val($event, array('user_name'), ''),
                    'Decision / Status' => $this->val($event, array('status'), 'Success'),
                    'Severity' => $this->val($event, array('severity'), ''),
                    'Description / Reason' => $this->val($event, array('description'), ''),
                    'Created At' => $this->val($event, array('created_at'), ''),
                );
            }
        }
        if ($this->tableExists('dms_confidential_access_audit')) {
            foreach ($this->tableRows('dms_confidential_access_audit', $filters, 500, 'created_at') as $event) {
                $rows[] = array(
                    'Event Source' => 'Confidential Access',
                    'Document ID' => $this->val($event, array('document_id'), ''),
                    'Action / Permission' => $this->val($event, array('permission_key'), ''),
                    'User' => $this->val($event, array('user_name'), ''),
                    'Decision / Status' => $this->val($event, array('decision'), 'logged'),
                    'Severity' => $this->val($event, array('security_level'), ''),
                    'Description / Reason' => $this->val($event, array('reason'), ''),
                    'Created At' => $this->val($event, array('created_at'), ''),
                );
            }
        }
        usort($rows, function ($a, $b) {
            return strcmp((string) ($b['Created At'] ?? ''), (string) ($a['Created At'] ?? ''));
        });
        return array_slice($rows, 0, 1000);
    }

    /** @return array<int,array<string,string>> */
    protected function sharingAccessRows(array $filters)
    {
        if (!$this->tableExists('dms_document_shares')) {
            return array();
        }
        $rows = array();
        foreach ($this->tableRows('dms_document_shares', $filters, 1000, 'created_at') as $share) {
            $doc = $this->documentById((int) ($share['document_id'] ?? 0));
            $rows[] = array(
                'Document' => $this->documentTitle($doc),
                'Shared With' => $this->firstNonEmpty($share, array('shared_with_name', 'shared_with_email', 'shared_with_type')),
                'Permission' => $this->firstNonEmpty($share, array('permission_level', 'access_level', 'permission_key')),
                'External Link' => ((int) ($share['external_link_enabled'] ?? 0) === 1) ? 'Yes' : 'No',
                'Restricted' => ((int) ($share['is_restricted_share'] ?? 0) === 1) ? 'Yes' : 'No',
                'Downloads' => $this->val($share, array('download_count'), '0'),
                'Status' => $this->firstNonEmpty($share, array('share_status', 'status'), 'active'),
                'Expires At' => $this->val($share, array('expires_at'), ''),
                'Created At' => $this->val($share, array('created_at'), ''),
            );
        }
        return $rows;
    }

    /** @return array<int,array<string,string>> */
    protected function archiveDisposalRows(array $filters)
    {
        $rows = array();
        foreach ($this->getDocuments($filters, 1000) as $doc) {
            $retention = strtolower($this->val($doc, array('retention_status'), 'active'));
            $life = strtolower($this->val($doc, array('lifecycle_status', 'status'), ''));
            $legalHold = ((int) ($doc['legal_hold'] ?? $doc['is_legal_hold'] ?? 0) === 1) || $retention === 'legal_hold';
            if (!in_array($retention, array('archive_due', 'archived', 'legal_hold', 'disposal_due', 'disposal_pending', 'disposed'), true)
                && !in_array($life, array('archived', 'legal_hold', 'disposal_pending', 'disposed'), true)
                && !$legalHold) {
                continue;
            }
            $rows[] = array(
                'Document' => $this->documentTitle($doc),
                'Lifecycle' => $this->val($doc, array('lifecycle_status', 'status'), ''),
                'Retention' => $this->displayRetentionStatus($doc),
                'Legal Hold' => $legalHold ? 'Yes' : 'No',
                'Archive Date' => $this->val($doc, array('archived_at'), ''),
                'Disposal Status' => $this->val($doc, array('disposal_status'), ''),
                'Certificate No' => $this->disposalCertificateNo((int) ($doc['id'] ?? 0)),
                'Owner' => $this->val($doc, array('owner_name', 'uploaded_by_name'), ''),
                'Updated At' => $this->val($doc, array('updated_at', 'created_at'), ''),
            );
        }
        if ($this->tableExists('dms_disposal_requests')) {
            foreach ($this->tableRows('dms_disposal_requests', $filters, 1000, 'created_at') as $req) {
                $doc = $this->documentById((int) ($req['document_id'] ?? 0));
                $rows[] = array(
                    'Document' => $this->documentTitle($doc),
                    'Lifecycle' => $this->val($doc, array('lifecycle_status', 'status'), ''),
                    'Retention' => $this->val($doc, array('retention_status'), ''),
                    'Legal Hold' => 'No',
                    'Archive Date' => $this->val($doc, array('archived_at'), ''),
                    'Disposal Status' => $this->firstNonEmpty($req, array('request_status', 'disposal_status', 'status')),
                    'Certificate No' => $this->disposalCertificateNo((int) ($req['document_id'] ?? 0)),
                    'Owner' => $this->val($req, array('requested_by_name'), ''),
                    'Updated At' => $this->val($req, array('updated_at', 'created_at'), ''),
                );
            }
        }
        return $rows;
    }

    /** @return array<int,array<string,string>> */
    protected function erpAttachmentRows(array $filters)
    {
        $rows = array();
        if ($this->tableExists('dms_erp_document_links')) {
            foreach ($this->tableRows('dms_erp_document_links', $filters, 1000, 'linked_at') as $link) {
                $doc = $this->documentById((int) ($link['document_id'] ?? 0));
                $rows[] = array(
                    'Module' => $this->val($link, array('module_name'), ''),
                    'Record Type' => $this->val($link, array('record_type'), ''),
                    'Record No' => $this->val($link, array('record_no'), ''),
                    'Record Title' => $this->val($link, array('record_title'), ''),
                    'Document' => $this->documentTitle($doc),
                    'Document Type' => $this->val($doc, array('document_type'), ''),
                    'Link Status' => $this->val($link, array('link_status'), 'active'),
                    'Completeness' => $this->recordCompletenessLabel($link),
                    'Linked At' => $this->val($link, array('linked_at', 'created_at'), ''),
                );
            }
        }
        if (empty($rows)) {
            foreach ($this->getDocuments($filters, 1000) as $doc) {
                $module = $this->val($doc, array('module_name'), '');
                $record = $this->val($doc, array('related_record_no'), '');
                if ($module === '' && $record === '') {
                    continue;
                }
                $rows[] = array(
                    'Module' => $module,
                    'Record Type' => $this->val($doc, array('related_record_type'), ''),
                    'Record No' => $record,
                    'Record Title' => '',
                    'Document' => $this->documentTitle($doc),
                    'Document Type' => $this->val($doc, array('document_type'), ''),
                    'Link Status' => 'document_context',
                    'Completeness' => '',
                    'Linked At' => $this->val($doc, array('created_at'), ''),
                );
            }
        }
        return $rows;
    }

    /** @return array<int,array<string,string>> */
    protected function versionControlRows(array $filters)
    {
        $rows = array();
        if ($this->tableExists('dms_document_versions')) {
            foreach ($this->tableRows('dms_document_versions', $filters, 1000, 'created_at') as $version) {
                $doc = $this->documentById((int) ($version['document_id'] ?? 0));
                $rows[] = array(
                    'Document' => $this->documentTitle($doc),
                    'Version' => $this->firstNonEmpty($version, array('version_no', 'version_number', 'version_label'), 'v1'),
                    'Version Status' => $this->val($version, array('version_status', 'status'), 'Active'),
                    'Current' => ((int) ($version['is_current'] ?? 0) === 1) ? 'Yes' : 'No',
                    'Locked' => ((int) ($version['is_locked'] ?? 0) === 1) ? 'Yes' : 'No',
                    'Created By' => $this->val($version, array('created_by_name'), ''),
                    'Created At' => $this->val($version, array('created_at'), ''),
                    'Checkout Status' => $this->val($doc, array('checkout_status'), ''),
                    'Source Action' => $this->val($version, array('source_action'), ''),
                );
            }
        }
        if (empty($rows)) {
            foreach ($this->getDocuments($filters, 1000) as $doc) {
                $rows[] = array(
                    'Document' => $this->documentTitle($doc),
                    'Version' => $this->val($doc, array('version_no', 'version'), 'v1'),
                    'Version Status' => $this->val($doc, array('version_status'), 'current'),
                    'Current' => 'Yes',
                    'Locked' => strtolower($this->val($doc, array('version_status'), '')) === 'locked' ? 'Yes' : 'No',
                    'Created By' => $this->val($doc, array('uploaded_by_name', 'created_by_name'), ''),
                    'Created At' => $this->val($doc, array('created_at'), ''),
                    'Checkout Status' => $this->val($doc, array('checkout_status'), ''),
                    'Source Action' => 'document_record',
                );
            }
        }
        return $rows;
    }

    /** @return array<int,array<string,string>> */
    protected function ingestionQueueRows(array $filters)
    {
        $rows = array();
        if ($this->tableExists('dms_ingestion_batches')) {
            foreach ($this->tableRows('dms_ingestion_batches', $filters, 300, 'created_at') as $batch) {
                $rows[] = array(
                    'Batch / Item' => $this->val($batch, array('batch_no'), ''),
                    'Channel' => $this->val($batch, array('channel_key'), ''),
                    'Source' => $this->val($batch, array('source_type', 'channel_type'), ''),
                    'Status' => $this->val($batch, array('batch_status'), ''),
                    'Document' => '',
                    'File Name' => '',
                    'Confidence' => '',
                    'Error' => '',
                    'Created At' => $this->val($batch, array('created_at'), ''),
                );
            }
        }
        if ($this->tableExists('dms_ingestion_items')) {
            foreach ($this->tableRows('dms_ingestion_items', $filters, 700, 'created_at') as $item) {
                $doc = $this->documentById((int) ($item['document_id'] ?? 0));
                $rows[] = array(
                    'Batch / Item' => $this->firstNonEmpty($item, array('source_reference', 'source_message_id', 'id')),
                    'Channel' => $this->val($item, array('channel_key'), ''),
                    'Source' => $this->val($item, array('source_type', 'channel_type'), ''),
                    'Status' => $this->val($item, array('item_status'), ''),
                    'Document' => $this->documentTitle($doc),
                    'File Name' => $this->val($item, array('original_file_name', 'safe_file_name'), ''),
                    'Confidence' => $this->val($item, array('confidence_score'), ''),
                    'Error' => $this->val($item, array('error_message'), ''),
                    'Created At' => $this->val($item, array('created_at'), ''),
                );
            }
        }
        return $rows;
    }

    /**
     * @param array<string,mixed> $filters
     * @param int $limit
     * @return array<int,array<string,mixed>>
     */
    protected function getDocuments(array $filters = array(), $limit = 500)
    {
        return $this->getDocumentRows($filters, $limit, false);
    }

    /**
     * @param array<string,mixed> $filters
     * @param int $limit
     * @param bool $includeDeleted
     * @return array<int,array<string,mixed>>
     */
    protected function getDocumentRows(array $filters = array(), $limit = 500, $includeDeleted = false)
    {
        try {
            $rows = $this->documentQueryService()->query($filters, 'all', (int) $limit);
            if ($includeDeleted) { return $rows; }
            $out = array();
            foreach ($rows as $row) {
                $state = $this->documentLifecycleService()->canonicalState($row);
                if (in_array($state, array(DmsDocumentLifecycleService::STATE_TRASHED, DmsDocumentLifecycleService::STATE_DISPOSED), true)) {
                    continue;
                }
                $out[] = $row;
            }
            return $out;
        } catch (\Throwable $e) {
            log_message('warning', 'DmsReportsModel central documents failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @param array<string,mixed> $filters
     * @param int $limit
     * @return array<int,array<string,mixed>>
     */
    protected function companyDocuments(array $filters, $limit)
    {
        $rows = $this->documentQueryService()->query($filters, 'active', max(1, (int) $limit * 4));
        $out = array();
        foreach ($rows as $row) {
            $scope = strtolower(trim((string) ($row['document_scope'] ?? '')));
            $companyType = trim((string) ($row['company_document_type'] ?? ''));
            $validTo = trim((string) ($row['valid_to'] ?? $row['expiry_date'] ?? ''));
            if ($scope !== 'company_general' && $companyType === '' && $validTo === '') { continue; }
            $out[] = $row;
        }
        usort($out, function ($a, $b) {
            $aDate = strtotime((string) ($a['valid_to'] ?? $a['expiry_date'] ?? $a['updated_at'] ?? '')) ?: PHP_INT_MAX;
            $bDate = strtotime((string) ($b['valid_to'] ?? $b['expiry_date'] ?? $b['updated_at'] ?? '')) ?: PHP_INT_MAX;
            return $aDate <=> $bDate;
        });
        return array_slice($out, 0, max(1, (int) $limit));
    }

    /**
     * @param string $table
     * @param array<string,mixed> $filters
     * @param int $limit
     * @param string $orderColumn
     * @return array<int,array<string,mixed>>
     */
    protected function tableRows($table, array $filters = array(), $limit = 500, $orderColumn = 'created_at')
    {
        if (!$this->tableExists($table)) {
            return array();
        }
        try {
            $builder = $this->dmsDb()->table($table);
            $this->applyFilters($builder, $table, $filters);
            $order = $this->hasColumn($table, $orderColumn) ? $orderColumn : ($this->hasColumn($table, 'id') ? 'id' : 'created_at');
            return $builder->orderBy($order, 'DESC')->limit((int) $limit)->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('warning', 'DMS report table rows failed for ' . $table . ': ' . $e->getMessage());
            return array();
        }
    }

    protected function applyFilters($builder, $table, array $filters)
    {
        $this->applyActorScope($builder, $table, $filters);

        if (!empty($filters['search'])) {
            $search = (string) $filters['search'];
            $columns = array('document_title', 'file_name', 'document_no', 'document_number', 'record_no', 'record_title', 'task_name', 'action', 'description', 'report_name');
            $used = false;
            foreach ($columns as $column) {
                if (!$this->hasColumn($table, $column)) {
                    continue;
                }
                if (!$used) {
                    $builder->groupStart()->like($column, $search);
                    $used = true;
                } else {
                    $builder->orLike($column, $search);
                }
            }
            if ($used) {
                $builder->groupEnd();
            }
        }

        $map = array(
            'module' => array('module_name'),
            'document_type' => array('document_type'),
            'status' => array('status', 'task_status', 'job_status', 'item_status', 'batch_status', 'share_status'),
            'document_scope' => array('document_scope'),
            'lifecycle_status' => array('lifecycle_status'),
            'workflow_status' => array('workflow_status'),
            'approval_status' => array('approval_status'),
            'security_level' => array('security_level'),
            'retention_status' => array('retention_status'),
            'compliance_area' => array('compliance_area'),
        );
        foreach ($map as $filterKey => $columns) {
            if (!isset($filters[$filterKey]) || (string) $filters[$filterKey] === '') {
                continue;
            }
            foreach ($columns as $column) {
                if ($this->hasColumn($table, $column)) {
                    $builder->where($column, (string) $filters[$filterKey]);
                    break;
                }
            }
        }

        $dateColumn = $this->hasColumn($table, 'created_at') ? 'created_at' : ($this->hasColumn($table, 'updated_at') ? 'updated_at' : '');
        if ($dateColumn !== '') {
            if (!empty($filters['from_date'])) {
                $builder->where($dateColumn . ' >=', $filters['from_date'] . ' 00:00:00');
            }
            if (!empty($filters['to_date'])) {
                $builder->where($dateColumn . ' <=', $filters['to_date'] . ' 23:59:59');
            }
        }
    }

    protected function applyActorScope($builder, $table, array $filters)
    {
        $context = $this->reportActorContext($filters);
        if (empty($context['strict_actor_scope'])) {
            return;
        }

        if (!empty($context['brand_id']) && $this->hasColumn($table, 'brand_id')) {
            $builder->where('brand_id', (int) $context['brand_id']);
        }
        if (!empty($context['branch_id']) && $this->hasColumn($table, 'branch_id')) {
            $builder->where('branch_id', (int) $context['branch_id']);
        }

        if (!empty($context['is_privileged'])) {
            return;
        }

        $userId = (int) ($context['user_id'] ?? 0);
        if ($userId <= 0) {
            $builder->where('1 = 0', null, false);
            return;
        }

        if ($table === 'dms_documents') {
            $ids = $this->accessibleDocumentIds($context);
            $builder->whereIn('id', !empty($ids) ? $ids : array(0));
            return;
        }

        if ($this->hasColumn($table, 'document_id')) {
            $ids = $this->accessibleDocumentIds($context);
            $builder->whereIn('document_id', !empty($ids) ? $ids : array(0));
            return;
        }

        foreach (array('generated_by', 'exported_by', 'created_by_user_id', 'created_by', 'requested_by_user_id', 'performed_by', 'user_id') as $column) {
            if ($this->hasColumn($table, $column)) {
                $builder->where($column, $userId);
                return;
            }
        }

        // A non-admin report must never fall through to a company-wide table.
        $builder->where('1 = 0', null, false);
    }

    protected function reportActorContext(array $filters)
    {
        $sessionContext = array();
        try {
            $session = session();
            $candidate = $session ? $session->get('dms_context') : null;
            $sessionContext = is_array($candidate) ? $candidate : array();
        } catch (\Throwable $e) {
            $sessionContext = array();
        }

        $role = strtolower(trim((string) ($filters['actor_role'] ?? $sessionContext['role_key'] ?? 'employee')));
        $isAdmin = !empty($filters['actor_is_admin']) || !empty($sessionContext['is_admin']);
        // Managers share tenant-wide visibility (brand/branch) with admins/auditors — matches dashboard/workspace scope.
        $isPrivileged = $isAdmin || in_array($role, array('dms_admin', 'admin', 'owner', 'auditor', 'dms_auditor'), true);

        return array(
            'strict_actor_scope' => array_key_exists('strict_actor_scope', $filters) ? !empty($filters['strict_actor_scope']) : !empty($sessionContext),
            'user_id' => (int) ($filters['user_id'] ?? $sessionContext['user_id'] ?? 0),
            'user_email' => (string) ($filters['user_email'] ?? $sessionContext['email'] ?? ''),
            'brand_id' => (int) ($filters['brand_id'] ?? $sessionContext['brand_id'] ?? 0),
            'branch_id' => (int) ($filters['branch_id'] ?? $sessionContext['branch_id'] ?? 0),
            'department_id' => (int) ($filters['department_id'] ?? $sessionContext['department_id'] ?? 0),
            'department_name' => (string) ($filters['department_name'] ?? $sessionContext['department_name'] ?? ''),
            'role_key' => $role,
            'role_keys' => (array) ($filters['role_keys'] ?? $sessionContext['role_keys'] ?? array($role)),
            'module_codes' => (array) ($filters['module_codes'] ?? $sessionContext['module_codes'] ?? $sessionContext['allowed_modules'] ?? array()),
            'team_ids' => (array) ($filters['team_ids'] ?? $sessionContext['team_ids'] ?? array()),
            'team_names' => (array) ($filters['team_names'] ?? $sessionContext['team_names'] ?? array()),
            'is_privileged' => $isPrivileged,
        );
    }

    /** @return array<int,int> */
    protected function accessibleDocumentIds(array $context)
    {
        $cacheKey = implode('|', array(
            (int) ($context['user_id'] ?? 0),
            strtolower((string) ($context['user_email'] ?? '')),
            (int) ($context['brand_id'] ?? 0),
            (int) ($context['branch_id'] ?? 0),
            strtolower((string) ($context['role_key'] ?? 'employee')),
        ));
        if (isset($this->actorDocumentIdCache[$cacheKey])) {
            return $this->actorDocumentIdCache[$cacheKey];
        }

        $filters = array(
            'user_id' => (int) ($context['user_id'] ?? 0),
            'actor_email' => (string) ($context['user_email'] ?? ''),
            'brand_id' => (int) ($context['brand_id'] ?? 0),
            'branch_id' => (int) ($context['branch_id'] ?? 0),
            'department_id' => (int) ($context['department_id'] ?? 0),
            'department_name' => (string) ($context['department_name'] ?? ''),
            'actor_role' => (string) ($context['role_key'] ?? 'employee'),
            'actor_is_admin' => !empty($context['is_privileged']) ? 1 : 0,
            'role_keys' => (array) ($context['role_keys'] ?? array()),
            'module_codes' => (array) ($context['module_codes'] ?? array()),
            'team_ids' => (array) ($context['team_ids'] ?? array()),
            'team_names' => (array) ($context['team_names'] ?? array()),
            'strict_actor_scope' => 1,
        );
        $ids = array();
        foreach ($this->documentQueryService()->query($filters, 'all', 1000) as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0) { $ids[] = $id; }
        }
        return $this->actorDocumentIdCache[$cacheKey] = array_values(array_unique($ids));
    }

    protected function countRowsForActor($table, array $where, array $filters)
    {
        if (!$this->tableExists($table)) {
            return 0;
        }
        try {
            $builder = $this->dmsDb()->table($table);
            $this->applyActorScope($builder, $table, $filters);
            foreach ($where as $key => $value) {
                if ($this->hasColumn($table, $key)) { $builder->where($key, $value); }
            }
            return (int) $builder->countAllResults();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /** @return array<string,mixed> */
    protected function documentById($documentId)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) {
            return array();
        }
        if (isset($this->documentCache[$documentId])) {
            return $this->documentCache[$documentId];
        }
        if (!$this->tableExists('dms_documents')) {
            $this->documentCache[$documentId] = array('id' => $documentId, 'document_title' => 'Document #' . $documentId);
            return $this->documentCache[$documentId];
        }
        try {
            $row = $this->dmsDb()->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            $this->documentCache[$documentId] = is_array($row) && !empty($row) ? $row : array('id' => $documentId, 'document_title' => 'Document #' . $documentId);
        } catch (\Throwable $e) {
            $this->documentCache[$documentId] = array('id' => $documentId, 'document_title' => 'Document #' . $documentId);
        }
        return $this->documentCache[$documentId];
    }

    protected function val(array $row, array $keys, $default = '')
    {
        foreach ($keys as $key) {
            if (isset($row[$key]) && $row[$key] !== null && (string) $row[$key] !== '') {
                return (string) $row[$key];
            }
        }
        return (string) $default;
    }

    protected function firstNonEmpty(array $row, array $keys, $default = '')
    {
        return $this->val($row, $keys, $default);
    }

    protected function hasAnyKey(array $row, array $keys)
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row)) {
                return true;
            }
        }
        return false;
    }

    /** @return array<int,array<string,mixed>> */
    protected function chartFromRows(array $rows, $key)
    {
        $out = array();
        foreach ($rows as $row) {
            $label = trim((string) ($row[$key] ?? 'Unknown'));
            if ($label === '') {
                $label = 'Unknown';
            }
            if (!isset($out[$label])) {
                $out[$label] = array('label' => $label, 'value' => 0);
            }
            $out[$label]['value']++;
        }
        return array_values($out);
    }

    /** @return array<string,mixed> */
    protected function summaryForRows(array $rows, array $columns)
    {
        return array(
            'rows' => count($rows),
            'columns' => count($columns),
            'generated_by' => $this->currentUserName(),
            'generated_at' => $this->nowDateTime(),
        );
    }

    protected function expiryStatus($date)
    {
        $date = trim((string) $date);
        if ($date === '' || strtotime($date) === false) {
            return 'No Expiry';
        }
        $ts = strtotime($date);
        $days = (int) floor(($ts - time()) / 86400);
        if ($days < 0) {
            return 'Expired';
        }
        if ($days <= 30) {
            return 'Expiring 0-30 Days';
        }
        if ($days <= 90) {
            return 'Expiring 31-90 Days';
        }
        return 'Valid';
    }

    protected function slaStatus($dueAt, $status)
    {
        $status = strtolower((string) $status);
        if (in_array($status, array('completed', 'approved', 'rejected', 'cancelled'), true)) {
            return 'completed';
        }
        if ($dueAt !== '' && strtotime((string) $dueAt) !== false && strtotime((string) $dueAt) < time()) {
            return 'overdue';
        }
        return 'within_sla';
    }

    protected function periodLabel(array $filters)
    {
        $from = trim((string) ($filters['from_date'] ?? ''));
        $to = trim((string) ($filters['to_date'] ?? ''));
        if ($from !== '' && $to !== '') {
            return $from . ' to ' . $to;
        }
        if ($from !== '') {
            return 'From ' . $from;
        }
        if ($to !== '') {
            return 'Until ' . $to;
        }
        return 'All available records';
    }

    /** @return array<int,array<string,string>> */
    protected function moduleSummary(array $filters)
    {
        $counts = array();
        foreach ($this->getDocumentRows($filters, 10000, true) as $doc) {
            $key = $this->displayModule($doc);
            if (!isset($counts[$key])) { $counts[$key] = 0; }
            $counts[$key]++;
        }
        $rows = array();
        arsort($counts);
        foreach ($counts as $module => $count) {
            $rows[] = array('Module' => (string) $module, 'Count' => (string) (int) $count);
        }
        return $rows;
    }

    /** @return array<int,array<string,string>> */
    protected function securitySummary(array $filters)
    {
        $counts = array();
        foreach ($this->getDocumentRows($filters, 10000, true) as $doc) {
            $key = $this->displaySecurity($doc);
            if (!isset($counts[$key])) { $counts[$key] = 0; }
            $counts[$key]++;
        }
        $rows = array();
        arsort($counts);
        foreach ($counts as $security => $count) {
            $rows[] = array('Security' => (string) $security, 'Count' => (string) (int) $count);
        }
        return $rows;
    }

    /** @return array<int,array<string,mixed>> */
    protected function mapCountsForResponse(array $counts)
    {
        $rows = array();
        foreach ($counts as $label => $count) {
            $rows[] = array('label' => (string) $label, 'value' => (int) $count);
        }
        usort($rows, function ($a, $b) { return (int) ($b['value'] ?? 0) <=> (int) ($a['value'] ?? 0); });
        return $rows;
    }

    protected function documentPrimaryStatus(array $doc)
    {
        if ($this->isTrashDocument($doc)) {
            return 'Trash';
        }
        $status = strtolower($this->firstNonEmpty($doc, array('status', 'lifecycle_status', 'document_status'), ''));
        $approval = strtolower($this->val($doc, array('approval_status'), ''));
        $esign = strtolower($this->firstNonEmpty($doc, array('esign_status', 'signature_status', 'signed_status'), ''));
        $retention = strtolower($this->val($doc, array('retention_status'), ''));
        $expiry = $this->expiryStatus($this->val($doc, array('valid_to', 'expiry_date'), ''));

        if ($retention === 'archived' || $status === 'archived' || $this->val($doc, array('archived_at'), '') !== '') {
            return 'Archived';
        }
        if (in_array($esign, array('signed', 'completed', 'complete'), true) || in_array($status, array('signed', 'signature_completed'), true)) {
            return 'Signed';
        }
        if (strpos($esign, 'pending') !== false || strpos($status, 'signature') !== false || strpos($status, 'sign') !== false) {
            return 'Signature Pending';
        }
        if (strpos($status, 'review') !== false || strpos($approval, 'pending') !== false || strpos($approval, 'review') !== false || strpos($status, 'pending') !== false) {
            return 'In Review';
        }
        if (in_array($status, array('approved', 'published', 'active'), true) || in_array($approval, array('approved', 'not_required'), true)) {
            return 'Approved';
        }
        if ($expiry === 'Expired') {
            return 'Expired';
        }
        if (in_array($status, array('draft', 'created', 'new'), true)) {
            return 'Draft';
        }
        return 'Active';
    }

    protected function isTrashDocument(array $doc)
    {
        $status = strtolower($this->firstNonEmpty($doc, array('status', 'lifecycle_status', 'retention_status'), ''));
        if (in_array($status, array('deleted', 'trash', 'trashed', 'disposed'), true)) {
            return true;
        }
        return $this->val($doc, array('deleted_at'), '') !== '' || (int) ($doc['is_deleted'] ?? 0) === 1;
    }

    protected function displayModule(array $doc)
    {
        $module = $this->firstNonEmpty($doc, array('module_name', 'source_module', 'module', 'module_key'), 'Company');
        if (strtolower($module) === 'assets') { return 'AMSERP'; }
        return $module;
    }

    protected function displayScope(array $doc)
    {
        $scope = $this->firstNonEmpty($doc, array('document_scope', 'scope'), 'company_general');
        $map = array('erp_record' => 'ERP Record', 'company_general' => 'Company / General', 'confidential' => 'Confidential');
        $key = strtolower($scope);
        return isset($map[$key]) ? $map[$key] : $scope;
    }

    protected function displaySecurity(array $doc)
    {
        $value = $this->firstNonEmpty($doc, array('security_level', 'confidentiality_level', 'confidentiality'), 'internal');
        return $this->humanizeStatus($value);
    }

    protected function displayApprovalStatus(array $doc)
    {
        return $this->humanizeStatus($this->firstNonEmpty($doc, array('approval_status'), 'not_required'));
    }

    protected function displayEsignStatus(array $doc)
    {
        return $this->humanizeStatus($this->firstNonEmpty($doc, array('esign_status', 'signature_status', 'signed_status'), 'not_required'));
    }

    protected function displayRetentionStatus(array $doc)
    {
        return $this->humanizeStatus($this->firstNonEmpty($doc, array('retention_status'), 'active'));
    }

    protected function humanizeStatus($value)
    {
        $value = trim((string) $value);
        if ($value === '') { return ''; }
        $value = str_replace(array('-', '_'), ' ', $value);
        return ucwords(strtolower($value));
    }

    protected function statusMeaning($status)
    {
        $map = array(
            'Active' => 'Usable document records that are not trashed or archived.',
            'Draft' => 'Documents still being prepared or corrected.',
            'In Review' => 'Documents pending approval, metadata review, or workflow review.',
            'Approved' => 'Approved or published documents available for normal use.',
            'Signature Pending' => 'Documents routed to e-sign but not signed yet.',
            'Signed' => 'Documents with completed internal e-sign evidence.',
            'Archived' => 'Documents moved out of active use but retained.',
            'Trash' => 'Soft-deleted documents available for restore or permanent delete.',
            'Expired' => 'Documents whose valid-to or expiry date has passed.',
        );
        return isset($map[$status]) ? $map[$status] : 'Custom document status from DMS records.';
    }

    protected function candidateCount($jobId, $documentId)
    {
        if (!$this->tableExists('dms_ocr_field_candidates')) {
            return 0;
        }
        try {
            $builder = $this->dmsDb()->table('dms_ocr_field_candidates');
            if ($jobId > 0 && $this->hasColumn('dms_ocr_field_candidates', 'ocr_job_id')) {
                $builder->where('ocr_job_id', $jobId);
            } elseif ($documentId > 0 && $this->hasColumn('dms_ocr_field_candidates', 'document_id')) {
                $builder->where('document_id', $documentId);
            } else {
                return 0;
            }
            return (int) $builder->countAllResults();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    protected function disposalCertificateNo($documentId)
    {
        if ($documentId <= 0 || !$this->tableExists('dms_disposal_certificates')) {
            return '';
        }
        try {
            $row = $this->dmsDb()->table('dms_disposal_certificates')
                ->where('document_id', (int) $documentId)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
            return $this->firstNonEmpty(is_array($row) ? $row : array(), array('certificate_no', 'certificate_number', 'id'), '');
        } catch (\Throwable $e) {
            return '';
        }
    }

    protected function recordCompletenessLabel(array $link)
    {
        $module = $this->val($link, array('module_name'), '');
        $recordType = $this->val($link, array('record_type'), '');
        $recordNo = $this->val($link, array('record_no'), '');
        if ($module === '' || $recordNo === '') {
            return '';
        }
        if (method_exists($this, 'getRecordDocumentChecklist')) {
            try {
                $check = $this->getRecordDocumentChecklist($module, $recordType, $recordNo);
                if (isset($check['completeness']['score'])) {
                    return (string) ((int) $check['completeness']['score']) . '%';
                }
            } catch (\Throwable $e) { /* ignore */ }
        }
        return 'linked';
    }

    /**
     * @param array<int,string> $columns
     * @param array<int,array<string,string>> $rows
     * @return string
     */
    protected function toCsv(array $columns, array $rows)
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return '';
        }
        fputcsv($handle, $columns);
        foreach ($rows as $row) {
            $line = array();
            foreach ($columns as $column) {
                $line[] = (string) ($row[$column] ?? '');
            }
            fputcsv($handle, $line);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);
        return (string) $csv;
    }

    /** @param array<string,mixed> $report */
    protected function toHtml(array $report)
    {
        $columns = (array) ($report['columns'] ?? array());
        $rows = (array) ($report['rows'] ?? array());
        $html = '<!doctype html><html><head><meta charset="utf-8"><title>' . htmlspecialchars((string) ($report['name'] ?? 'DMS Report'), ENT_QUOTES, 'UTF-8') . '</title>'
            . '<style>body{font-family:Arial,sans-serif;padding:24px;color:#111827}table{width:100%;border-collapse:collapse;font-size:12px}th,td{border-bottom:1px solid #e5e7eb;padding:8px;text-align:left}th{background:#f8fafc}.meta{color:#64748b;font-size:12px;margin-bottom:18px}</style></head><body>';
        $html .= '<h1>' . htmlspecialchars((string) ($report['name'] ?? 'DMS Report'), ENT_QUOTES, 'UTF-8') . '</h1>';
        $html .= '<div class="meta">Generated: ' . htmlspecialchars((string) ($report['generated_at'] ?? ''), ENT_QUOTES, 'UTF-8') . ' | Rows: ' . (int) ($report['row_count'] ?? 0) . ' | Period: ' . htmlspecialchars((string) ($report['period'] ?? ''), ENT_QUOTES, 'UTF-8') . '</div>';
        $html .= '<table><thead><tr>';
        foreach ($columns as $column) {
            $html .= '<th>' . htmlspecialchars((string) $column, ENT_QUOTES, 'UTF-8') . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($columns as $column) {
                $html .= '<td>' . htmlspecialchars((string) ($row[$column] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table></body></html>';
        return $html;
    }

    protected function splitCsv($value)
    {
        $parts = array();
        foreach (explode(',', (string) $value) as $part) {
            $part = trim($part);
            if ($part !== '') {
                $parts[] = $part;
            }
        }
        return !empty($parts) ? $parts : array('csv');
    }

    protected function exportFileName(array $report, $format)
    {
        $slug = preg_replace('/[^a-z0-9]+/i', '-', strtolower((string) ($report['name'] ?? 'dms-report')));
        $slug = trim((string) $slug, '-');
        if ($slug === '') {
            $slug = 'dms-report';
        }
        return $slug . '-' . date('Ymd-His') . '.' . $format;
    }

    protected function nextRunAt($frequency)
    {
        $map = array('daily' => '+1 day', 'weekly' => '+1 week', 'monthly' => '+1 month');
        return date('Y-m-d H:i:s', strtotime(isset($map[$frequency]) ? $map[$frequency] : '+1 week'));
    }

    /** @return int */
    protected function logReportRun($reportKey, array $report, array $filters, $status, $durationMs, $error)
    {
        if (!$this->tableExists('dms_report_runs')) {
            return 0;
        }
        try {
            $runNo = 'RPT-RUN-' . strtoupper(substr(md5($reportKey . microtime(true)), 0, 12));
            $payload = array(
                'run_no' => $runNo,
                'report_key' => $reportKey,
                'report_name' => (string) ($report['name'] ?? $reportKey),
                'run_status' => $status,
                'filter_json' => json_encode($filters),
                'row_count' => (int) ($report['row_count'] ?? 0),
                'generated_by' => $this->currentUserId(),
                'generated_by_name' => $this->currentUserName(),
                'generated_at' => $this->nowDateTime(),
                'completed_at' => $this->nowDateTime(),
                'duration_ms' => (int) $durationMs,
                'error_message' => $error !== '' ? $error : null,
            );
            $this->dmsDb()->table('dms_report_runs')->insert($this->filterToColumns('dms_report_runs', $payload));
            $id = (int) $this->dmsDb()->insertID();
            $this->logReportEvent($reportKey, 'report_run_' . $status, 'Report run completed with status ' . $status . '.', array('run_no' => $runNo, 'row_count' => (int) ($report['row_count'] ?? 0)));
            return $id;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    protected function logReportExport($reportKey, array $report, array $filters, $format, $fileName)
    {
        if ($this->tableExists('dms_report_exports')) {
            try {
                $exportNo = 'RPT-EXP-' . strtoupper(substr(md5($reportKey . $format . microtime(true)), 0, 12));
                $payload = array(
                    'export_no' => $exportNo,
                    'report_run_id' => (int) ($report['run_id'] ?? 0) ?: null,
                    'report_key' => $reportKey,
                    'report_name' => (string) ($report['name'] ?? $reportKey),
                    'export_format' => $format,
                    'export_status' => 'completed',
                    'file_name' => $fileName,
                    'file_path' => null,
                    'row_count' => (int) ($report['row_count'] ?? 0),
                    'exported_by' => $this->currentUserId(),
                    'exported_by_name' => $this->currentUserName(),
                    'exported_at' => $this->nowDateTime(),
                    'filter_json' => json_encode($filters),
                );
                $this->dmsDb()->table('dms_report_exports')->insert($this->filterToColumns('dms_report_exports', $payload));
            } catch (\Throwable $e) { /* ignore */ }
        }
        $this->logReportEvent($reportKey, 'report_exported', 'Report exported as ' . strtoupper($format) . '.', array('format' => $format, 'file_name' => $fileName));
    }

    protected function logReportEvent($reportKey, $eventType, $description, array $payload = array())
    {
        if (!$this->tableExists('dms_report_events')) {
            return false;
        }
        try {
            $this->dmsDb()->table('dms_report_events')->insert($this->filterToColumns('dms_report_events', array(
                'report_key' => $reportKey,
                'event_type' => $eventType,
                'event_description' => $description,
                'event_payload_json' => json_encode($payload),
                'performed_by' => $this->currentUserId(),
                'performed_by_name' => $this->currentUserName(),
                'created_at' => $this->nowDateTime(),
            )));
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function countRows($table, array $where = array())
    {
        if (!$this->tableExists($table)) {
            return 0;
        }
        try {
            $builder = $this->dmsDb()->table($table);
            foreach ($where as $key => $value) {
                if ($this->hasColumn($table, $key)) {
                    $builder->where($key, $value);
                }
            }
            return (int) $builder->countAllResults();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    protected function hasColumn($table, $column)
    {
        try {
            return in_array($column, $this->dmsDb()->getFieldNames($table), true);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** @return array<string,mixed> */
    protected function filterToColumns($table, array $payload)
    {
        if (!$this->tableExists($table)) {
            return $payload;
        }
        try {
            $columns = $this->dmsDb()->getFieldNames($table);
            $filtered = array();
            foreach ($payload as $key => $value) {
                if (in_array($key, $columns, true)) {
                    $filtered[$key] = $value;
                }
            }
            return $filtered;
        } catch (\Throwable $e) {
            return $payload;
        }
    }
}
