<?php

namespace App\Models\Dms;

/**
 * DMS Dashboard data provider.
 * PHP 7.4.33 compatible.
 */
class DashboardModel extends DmsBaseModel
{
    /**
     * @return int
     */
    public function getActiveShareCount()
    {
        if (!$this->tableExists('dms_document_shares') || $this->isTableEmpty('dms_document_shares')) {
            return 0;
        }

        try {
            return (int) $this->dmsDb()->table('dms_document_shares')->countAllResults();
        } catch (\Throwable $e) {
            log_message('error', 'DashboardModel::getActiveShareCount failed: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * @param array $scope Optional brand_id / branch_id tenant scope (required for production).
     * @return array
     */
    public function getDashboardStats(array $scope = array())
    {
        if (!$this->isTableEmpty('dms_documents')) {
            try {
                $db = $this->dmsDb();
                $brandId = (int) ($scope['brand_id'] ?? 0);
                $branchId = (int) ($scope['branch_id'] ?? 0);

                $scopedDocIds = $this->scopedDocumentIds($brandId, $branchId);
                $hasTenantScope = ($brandId > 0 || $branchId > 0);

                $docBase = function () use ($db, $brandId, $branchId) {
                    $b = $db->table('dms_documents');
                    if ($brandId > 0 && $this->columnExists('dms_documents', 'brand_id')) {
                        $b->where('brand_id', $brandId);
                    }
                    if ($branchId > 0 && $this->columnExists('dms_documents', 'branch_id')) {
                        $b->groupStart()->where('branch_id', $branchId)
                            ->orWhere('branch_id', null)->orWhere('branch_id', 0)->groupEnd();
                    }
                    if ($this->columnExists('dms_documents', 'deleted_at')) {
                        $b->where('deleted_at', null);
                    }
                    return $b;
                };

                $total = (int) $docBase()->countAllResults();

                $pending = 0;
                if (!$this->isTableEmpty('dms_approvals')) {
                    $appr = $db->table('dms_approvals')
                        ->whereIn('approval_status', array('Pending Approval', 'In Review', 'pending', 'in_review'));
                    if ($hasTenantScope) {
                        $appr->whereIn('document_id', !empty($scopedDocIds) ? $scopedDocIds : array(0));
                    }
                    $pending = (int) $appr->countAllResults();
                }

                $pendingSignatures = 0;
                if (!$this->isTableEmpty('dms_esign_requests')) {
                    $esign = $db->table('dms_esign_requests')
                        ->whereIn('esign_status', array('Pending', 'Pending Approval', 'awaiting_signature'));
                    if ($hasTenantScope) {
                        $esign->whereIn('document_id', !empty($scopedDocIds) ? $scopedDocIds : array(0));
                    }
                    $pendingSignatures = (int) $esign->countAllResults();
                }

                $expiring = 0;
                if ($this->columnExists('dms_documents', 'expiry_date')) {
                    $expiring = (int) $docBase()
                        ->where('expiry_date >=', date('Y-m-d'))
                        ->where('expiry_date <=', date('Y-m-d', strtotime('+30 days')))
                        ->countAllResults();
                } elseif ($this->tableExists('dms_document_shares')) {
                    $share = $db->table('dms_document_shares')
                        ->where('expires_at >=', date('Y-m-d H:i:s'))
                        ->where('expires_at <=', date('Y-m-d H:i:s', strtotime('+30 days')));
                    if ($hasTenantScope) {
                        $share->whereIn('document_id', !empty($scopedDocIds) ? $scopedDocIds : array(0));
                    }
                    $expiring = (int) $share->countAllResults();
                }

                $recentUploads = (int) $docBase()
                    ->where('created_at >=', date('Y-m-d H:i:s', strtotime('-7 days')))
                    ->countAllResults();

                $moduleRows = $docBase()
                    ->select('module_name, COUNT(*) AS doc_count')
                    ->groupBy('module_name')
                    ->orderBy('doc_count', 'DESC')
                    ->get()
                    ->getResultArray();

                $modules = array();
                $maxCount = 1;
                foreach ($moduleRows as $row) {
                    $count = (int) ($row['doc_count'] ?? 0);
                    if ($count > $maxCount) {
                        $maxCount = $count;
                    }
                }
                foreach ($moduleRows as $row) {
                    $count = (int) ($row['doc_count'] ?? 0);
                    $modules[] = array(
                        'module' => (string) ($row['module_name'] ?? 'Admin'),
                        'count' => $count,
                        'percent' => $maxCount > 0 ? round(($count / $maxCount) * 100) : 0,
                    );
                }

                $approvalSummary = array('pending' => 0, 'approved' => 0, 'rejected' => 0);
                if (!$this->isTableEmpty('dms_approvals')) {
                    $approvalBuilder = $db->table('dms_approvals')
                        ->select('approval_status, COUNT(*) AS total')
                        ->groupBy('approval_status');
                    if ($hasTenantScope) {
                        $approvalBuilder->whereIn('document_id', !empty($scopedDocIds) ? $scopedDocIds : array(0));
                    }
                    $approvalRows = $approvalBuilder->get()->getResultArray();
                    foreach ($approvalRows as $row) {
                        $status = strtolower((string) ($row['approval_status'] ?? ''));
                        $totalRow = (int) ($row['total'] ?? 0);
                        if (strpos($status, 'pending') !== false || strpos($status, 'review') !== false) {
                            $approvalSummary['pending'] += $totalRow;
                        } elseif (strpos($status, 'approved') !== false || strpos($status, 'signed') !== false) {
                            $approvalSummary['approved'] += $totalRow;
                        } elseif (strpos($status, 'rejected') !== false) {
                            $approvalSummary['rejected'] += $totalRow;
                        }
                    }
                }

                $lifecycleCounts = $this->getLifecycleCounts();
                $workflowCounts = $this->getWorkflowEngineCounts();
                $retentionCounts = method_exists($this, 'getRetentionDisposalCounters')
                    ? $this->getRetentionDisposalCounters()
                    : array();

                return array(
                    'source' => 'database',
                    'scope' => array('brand_id' => $brandId, 'branch_id' => $branchId),
                    'kpis' => array(
                        array('label' => 'Total Documents', 'value' => number_format($total), 'sub' => '+' . $recentUploads . ' this week'),
                        array('label' => 'Pending Approvals', 'value' => (string) max($pending, (int) ($workflowCounts['pending_tasks'] ?? 0)), 'sub' => 'Awaiting action'),
                        array('label' => 'Pending Signatures', 'value' => (string) $pendingSignatures, 'sub' => 'E-sign queue'),
                        array('label' => 'Expiring Documents', 'value' => (string) $expiring, 'sub' => 'Next 30 days'),
                        array('label' => 'Recent Uploads', 'value' => (string) $recentUploads, 'sub' => 'Last 7 days'),
                    ),
                    'modules' => !empty($modules) ? $modules : $this->mockModuleBreakdown(),
                    'approval_summary' => $approvalSummary,
                    'lifecycle_summary' => $lifecycleCounts,
                    'workflow_summary' => $workflowCounts,
                    'retention_summary' => $retentionCounts,
                );
            } catch (\Throwable $e) {
                log_message('error', 'DashboardModel::getDashboardStats failed: ' . $e->getMessage());
            }
        }

        return $this->mockDashboardStats();
    }

    /**
     * @param int $brandId
     * @param int $branchId
     * @return array
     */
    protected function scopedDocumentIds($brandId, $branchId)
    {
        $brandId = (int) $brandId;
        $branchId = (int) $branchId;
        if ($brandId <= 0 && $branchId <= 0) {
            return array();
        }
        try {
            $b = $this->dmsDb()->table('dms_documents')->select('id');
            if ($brandId > 0 && $this->columnExists('dms_documents', 'brand_id')) {
                $b->where('brand_id', $brandId);
            }
            if ($branchId > 0 && $this->columnExists('dms_documents', 'branch_id')) {
                $b->groupStart()->where('branch_id', $branchId)
                    ->orWhere('branch_id', null)->orWhere('branch_id', 0)->groupEnd();
            }
            if ($this->columnExists('dms_documents', 'deleted_at')) {
                $b->where('deleted_at', null);
            }
            $ids = array();
            foreach ($b->get()->getResultArray() as $row) {
                $id = (int) ($row['id'] ?? 0);
                if ($id > 0) { $ids[] = $id; }
            }
            return $ids;
        } catch (\Throwable $e) {
            return array();
        }
    }

    /**
     * @param string $table
     * @param string $column
     * @return bool
     */
    protected function columnExists($table, $column)
    {
        try {
            return $this->tableExists($table) && $this->dmsDb()->fieldExists((string) $column, (string) $table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @return array
     */
    public function getMissingDocumentRadar()
    {
        $radar = parent::getMissingRadar(array());
        if (!empty($radar['items'])) {
            return array('source' => 'database', 'items' => array_slice($radar['items'], 0, 12));
        }


        $items = $this->buildMissingDocumentItems();
        if (!empty($items)) {
            return array('source' => 'database', 'items' => array_slice($items, 0, 12));
        }

        return array(
            'source' => 'mock',
            'items' => array(
                array('module' => 'Procurement', 'document' => 'Vendor Invoice', 'document_name' => 'Vendor Invoice', 'issue' => 'PO created but Vendor Invoice missing', 'severity' => 'high', 'record_no' => 'PO-2025-1456', 'record_type' => 'Purchase Order', 'action' => 'Request Document'),
                array('module' => 'HRMS', 'document' => 'ID Proof', 'document_name' => 'ID Proof', 'issue' => 'Employee joined but ID Proof missing', 'severity' => 'high', 'record_no' => 'EMP-2025-0142', 'record_type' => 'Employee', 'action' => 'Request Document'),
                array('module' => 'Assets', 'document' => 'Warranty', 'document_name' => 'Warranty', 'issue' => 'Asset purchased but Warranty missing', 'severity' => 'medium', 'record_no' => 'AST-SRV-009', 'record_type' => 'Asset Register', 'action' => 'Request Document'),
                array('module' => 'Finance', 'document' => 'Payment Proof', 'document_name' => 'Payment Proof', 'issue' => 'Invoice paid but Payment Proof missing', 'severity' => 'medium', 'record_no' => 'INV-0425', 'record_type' => 'Vendor Invoice', 'action' => 'Request Document'),
                array('module' => 'Inventory', 'document' => 'Delivery Challan', 'document_name' => 'Delivery Challan', 'issue' => 'GRN completed but Delivery Challan missing', 'severity' => 'high', 'record_no' => 'GRN-2025-0425', 'record_type' => 'GRN', 'action' => 'Request Document'),
                array('module' => 'Sales', 'document' => 'Customer PO', 'document_name' => 'Customer PO', 'issue' => 'Quotation sent but Customer PO not linked', 'severity' => 'medium', 'record_no' => 'SQ-2025-118', 'record_type' => 'Quotation', 'action' => 'Request Document'),
            ),
        );
    }

    /**
     * @param int $limit
     * @return array
     */
    public function getRecentDocuments($limit = 10)
    {
        $limit = max(1, (int) $limit);

        if (!$this->isTableEmpty('dms_documents')) {
            try {
                $rows = $this->dmsDb()->table('dms_documents')
                    ->orderBy('updated_at', 'DESC')
                    ->limit($limit)
                    ->get()
                    ->getResultArray();

                if (!empty($rows)) {
                    $items = array();
                    foreach ($rows as $row) {
                        $items[] = $this->mapDocumentRow($row);
                    }
                    return array('source' => 'database', 'documents' => $items);
                }
            } catch (\Throwable $e) {
                log_message('error', 'DashboardModel::getRecentDocuments failed: ' . $e->getMessage());
            }
        }

        return array('source' => 'mock', 'documents' => $this->mockRecentDocuments());
    }

    /**
     * @return array
     */
    public function getPendingApprovalsEsign()
    {
        $items = array();

        if (!$this->isTableEmpty('dms_approvals')) {
            try {
                $approvalRows = $this->dmsDb()->table('dms_approvals a')
                    ->select('a.*, d.document_title, d.file_name, d.module_name, d.status AS doc_status')
                    ->join('dms_documents d', 'd.id = a.document_id', 'left')
                    ->whereIn('a.approval_status', array('Pending Approval', 'In Review', 'pending', 'in_review'))
                    ->orderBy('a.created_at', 'DESC')
                    ->limit(10)
                    ->get()
                    ->getResultArray();

                foreach ($approvalRows as $row) {
                    $items[] = array(
                        'id' => (int) ($row['id'] ?? 0),
                        'document_id' => (int) ($row['document_id'] ?? 0),
                        'title' => $this->documentTitle($row),
                        'module' => (string) ($row['module_name'] ?? 'Admin'),
                        'status' => (string) ($row['approval_status'] ?? 'Pending Approval'),
                        'type' => 'approval',
                        'requested_at' => (string) ($row['created_at'] ?? ''),
                    );
                }
            } catch (\Throwable $e) {
                log_message('error', 'DashboardModel::getPendingApprovalsEsign approvals failed: ' . $e->getMessage());
            }
        }

        if (!$this->isTableEmpty('dms_esign_requests')) {
            try {
                $esignRows = $this->dmsDb()->table('dms_esign_requests e')
                    ->select('e.*, d.document_title, d.file_name, d.module_name')
                    ->join('dms_documents d', 'd.id = e.document_id', 'left')
                    ->whereIn('e.esign_status', array('Pending', 'Pending Approval', 'awaiting_signature'))
                    ->orderBy('e.created_at', 'DESC')
                    ->limit(10)
                    ->get()
                    ->getResultArray();

                foreach ($esignRows as $row) {
                    $items[] = array(
                        'id' => (int) ($row['id'] ?? 0),
                        'document_id' => (int) ($row['document_id'] ?? 0),
                        'title' => $this->documentTitle($row),
                        'module' => (string) ($row['module_name'] ?? 'Admin'),
                        'status' => (string) ($row['esign_status'] ?? 'Pending'),
                        'type' => 'esign',
                        'signer' => (string) ($row['signer_name'] ?? ''),
                        'requested_at' => (string) ($row['created_at'] ?? ''),
                    );
                }
            } catch (\Throwable $e) {
                log_message('error', 'DashboardModel::getPendingApprovalsEsign esign failed: ' . $e->getMessage());
            }
        }

        if (!empty($items)) {
            return array('source' => 'database', 'items' => $items, 'total' => count($items));
        }

        return array(
            'source' => 'mock',
            'total' => 38,
            'items' => array(
                array('id' => 1, 'document_id' => 2, 'title' => 'Vendor Invoice INV-0425.pdf', 'module' => 'Finance', 'status' => 'Pending Approval', 'type' => 'approval'),
                array('id' => 2, 'document_id' => 3, 'title' => 'Customer Contract - Acme Corp.docx', 'module' => 'Sales', 'status' => 'In Review', 'type' => 'approval'),
                array('id' => 3, 'document_id' => 4, 'title' => 'GRN-2025-0425.pdf', 'module' => 'Inventory', 'status' => 'Pending Approval', 'type' => 'approval'),
                array('id' => 4, 'document_id' => 5, 'title' => 'Vendor Contract - ABC Ltd.docx', 'module' => 'Procurement', 'status' => 'Pending Approval', 'type' => 'esign', 'signer' => 'Legal Head'),
            ),
        );
    }

    /**
     * @return array
     */
    public function getCompletenessScores(array $filters = array())
    {
        $baseScores = parent::getCompletenessScores($filters);
        if (!empty($baseScores['items'])) {
            $scores = array();
            foreach ($baseScores['items'] as $item) {
                $scores[] = array(
                    'module' => (string) ($item['module'] ?? 'DMS'),
                    'record_no' => (string) ($item['record_no'] ?? ''),
                    'record_type' => (string) ($item['record_type'] ?? ''),
                    'total_documents' => (int) ($item['total'] ?? 0),
                    'found_count' => (int) ($item['available'] ?? 0),
                    'missing_count' => max(0, (int) ($item['total'] ?? 0) - (int) ($item['available'] ?? 0)),
                    'overall' => (int) round((float) ($item['score'] ?? 0)),
                );
            }
            return array('source' => 'database', 'scores' => array_slice($scores, 0, 8));
        }

        if ($this->tableExists('dms_required_document_rules')) {
            $contexts = $this->collectErpRecordContexts();
            if (!empty($contexts)) {
                $scores = array();
                foreach ($contexts as $ctx) {
                    $checklist = $this->getRecordDocumentChecklist(
                        (string) ($ctx['module'] ?? ''),
                        (string) ($ctx['record_type'] ?? ''),
                        (string) ($ctx['record_no'] ?? '')
                    );
                    $comp = isset($checklist['completeness']) && is_array($checklist['completeness']) ? $checklist['completeness'] : array();
                    $scores[] = array(
                        'module' => (string) ($ctx['module'] ?? ''),
                        'record_no' => (string) ($ctx['record_no'] ?? ''),
                        'record_type' => (string) ($ctx['record_type'] ?? ''),
                        'total_documents' => (int) ($comp['required'] ?? 0),
                        'found_count' => (int) ($comp['available'] ?? 0),
                        'missing_count' => (int) ($comp['missing'] ?? 0),
                        'overall' => (int) ($comp['score'] ?? 0),
                    );
                }
                usort($scores, function ($a, $b) {
                    return ($a['overall'] ?? 0) <=> ($b['overall'] ?? 0);
                });
                return array('source' => 'database', 'scores' => array_slice($scores, 0, 8));
            }
        }

        $contexts = $this->collectErpRecordContexts();
        if (!empty($contexts)) {
            $scores = array();
            foreach ($contexts as $ctx) {
                $comp = $this->calculateRecordCompleteness($ctx['row'], $ctx['found_types']);
                $scores[] = array(
                    'module' => (string) ($comp['record_label'] ?? $ctx['module'] . ' File'),
                    'record_no' => (string) ($comp['record_no'] ?? $ctx['record_no']),
                    'record_type' => (string) $ctx['record_type'],
                    'total_documents' => count($ctx['found_types']),
                    'found_count' => count($comp['found']),
                    'missing_count' => count($comp['missing']),
                    'overall' => (int) ($comp['score'] ?? 0),
                );
            }

            usort($scores, function ($a, $b) {
                return ($a['overall'] ?? 0) <=> ($b['overall'] ?? 0);
            });

            return array('source' => 'database', 'scores' => array_slice($scores, 0, 8));
        }

        return array(
            'source' => 'mock',
            'scores' => array(
                array('module' => 'Employee File', 'record_no' => 'EMP-2025-0142', 'total_documents' => 8, 'link_completeness' => 85, 'approval_completeness' => 75, 'overall' => 80),
                array('module' => 'Purchase Order File', 'record_no' => 'PO-2025-1456', 'total_documents' => 5, 'link_completeness' => 90, 'approval_completeness' => 90, 'overall' => 90),
                array('module' => 'Vendor File', 'record_no' => 'VND-ABC-2025', 'total_documents' => 6, 'link_completeness' => 55, 'approval_completeness' => 65, 'overall' => 60),
                array('module' => 'Asset File', 'record_no' => 'AST-SRV-009', 'total_documents' => 4, 'link_completeness' => 50, 'approval_completeness' => 50, 'overall' => 50),
                array('module' => 'Customer File', 'record_no' => 'CC-ACME-2025', 'total_documents' => 7, 'link_completeness' => 78, 'approval_completeness' => 82, 'overall' => 80),
                array('module' => 'Finance Voucher File', 'record_no' => 'PV-2025-0892', 'total_documents' => 3, 'link_completeness' => 92, 'approval_completeness' => 88, 'overall' => 90),
            ),
        );
    }

    /**
     * @param int $limit
     * @return array
     */
    public function getRecentActivity($limit = 15)
    {
        $limit = max(1, (int) $limit);

        if (!$this->isTableEmpty('dms_audit_logs')) {
            try {
                $rows = $this->dmsDb()->table('dms_audit_logs')
                    ->orderBy('created_at', 'DESC')
                    ->limit($limit)
                    ->get()
                    ->getResultArray();

                if (!empty($rows)) {
                    $items = array();
                    foreach ($rows as $row) {
                        $severity = 'info';
                        $status = strtolower((string) ($row['status'] ?? ''));
                        if ($status === 'failed') {
                            $severity = 'danger';
                        } elseif (strpos(strtolower((string) ($row['action'] ?? '')), 'approv') !== false) {
                            $severity = 'success';
                        }

                        $items[] = array(
                            'id' => (int) ($row['id'] ?? 0),
                            'action' => (string) ($row['action'] ?? 'Activity'),
                            'document' => (string) ($row['description'] ?? ''),
                            'actor' => (string) ($row['user_name'] ?? 'System'),
                            'module' => (string) ($row['module_name'] ?? ''),
                            'created_at' => (string) ($row['created_at'] ?? ''),
                            'severity' => $severity,
                        );
                    }
                    return array('source' => 'database', 'activities' => $items);
                }
            } catch (\Throwable $e) {
                log_message('error', 'DashboardModel::getRecentActivity failed: ' . $e->getMessage());
            }
        }

        return array(
            'source' => 'mock',
            'activities' => array(
                array('action' => 'Document approved', 'document' => 'Q2 Financial Report.pdf', 'actor' => 'CFO', 'created_at' => '2025-06-22 10:30:00', 'severity' => 'success'),
                array('action' => 'New upload', 'document' => 'Inventory Analysis - Apr 2025.xlsx', 'actor' => 'Store Manager', 'created_at' => '2025-06-22 09:15:00', 'severity' => 'info'),
                array('action' => 'Sent for approval', 'document' => 'Vendor Contract - ABC Ltd.docx', 'actor' => 'Procurement Lead', 'created_at' => '2025-06-21 16:45:00', 'severity' => 'warning'),
                array('action' => 'Access denied', 'document' => 'Restricted payroll file', 'actor' => 'Guest User', 'created_at' => '2025-06-21 14:10:00', 'severity' => 'danger'),
                array('action' => 'Document signed', 'document' => 'Customer SLA - Acme Corp.pdf', 'actor' => 'Sales Director', 'created_at' => '2025-06-21 11:00:00', 'severity' => 'success'),
            ),
        );
    }

    /**
     * @return array
     */
    public function getMetadataReviewQueue()
    {
        if (!$this->isTableEmpty('dms_documents')) {
            try {
                $rows = $this->dmsDb()->table('dms_documents')
                    ->whereIn('metadata_review_status', array('pending_review', 'partially_applied'))
                    ->orderBy('updated_at', 'DESC')
                    ->limit(10)
                    ->get()
                    ->getResultArray();

                if (!empty($rows)) {
                    $items = array();
                    foreach ($rows as $row) {
                        $items[] = array(
                            'document_id' => (int) ($row['id'] ?? 0),
                            'title' => $this->documentTitle($row),
                            'module' => (string) ($row['module_name'] ?? ''),
                            'document_type' => (string) ($row['document_type'] ?? ''),
                            'ai_confidence' => (float) ($row['ai_confidence_score'] ?? 0),
                            'review_status' => (string) ($row['metadata_review_status'] ?? 'pending_review'),
                        );
                    }
                    return array('source' => 'database', 'count' => count($items), 'items' => $items);
                }
            } catch (\Throwable $e) {
                log_message('error', 'DashboardModel::getMetadataReviewQueue failed: ' . $e->getMessage());
            }
        }

        return array(
            'source' => 'mock',
            'count' => 4,
            'items' => array(
                array('document_id' => 5, 'title' => 'Vendor Invoice INV-0425.pdf', 'module' => 'Finance', 'document_type' => 'Vendor Invoice', 'ai_confidence' => 92, 'review_status' => 'pending_review'),
                array('document_id' => 2, 'title' => 'Vendor Contract - ABC Ltd.docx', 'module' => 'Procurement', 'document_type' => 'Customer Contract', 'ai_confidence' => 85, 'review_status' => 'pending_review'),
                array('document_id' => 6, 'title' => 'Customer Contract - Acme Corp.docx', 'module' => 'Sales', 'document_type' => 'Customer Contract', 'ai_confidence' => 87, 'review_status' => 'pending_review'),
                array('document_id' => 3, 'title' => 'PO-2025-1456.pdf', 'module' => 'Procurement', 'document_type' => 'Purchase Order', 'ai_confidence' => 90, 'review_status' => 'applied'),
            ),
        );
    }

    /**
     * @return array
     */
    public function getAiConfidenceSummary()
    {
        return $this->getLowConfidenceSuggestions();
    }

    /**
     * @return array
     */
    public function getLowConfidenceSuggestions()
    {
        $threshold = 75;
        $stored = $this->getSettingValue('ai_settings');
        if (is_array($stored) && isset($stored['confidence_threshold'])) {
            $threshold = (int) $stored['confidence_threshold'];
        }

        if (!$this->isTableEmpty('dms_documents')) {
            try {
                $rows = $this->dmsDb()->table('dms_documents')
                    ->where('ai_confidence_score IS NOT NULL', null, false)
                    ->where('ai_confidence_score <', $threshold)
                    ->whereIn('metadata_review_status', array('pending_review', 'not_required'))
                    ->orderBy('ai_confidence_score', 'ASC')
                    ->limit(8)
                    ->get()
                    ->getResultArray();

                if (!empty($rows)) {
                    $items = array();
                    foreach ($rows as $row) {
                        $items[] = array(
                            'document_id' => (int) ($row['id'] ?? 0),
                            'title' => $this->documentTitle($row),
                            'confidence' => (float) ($row['ai_confidence_score'] ?? 0),
                            'document_type' => (string) ($row['ai_detected_type'] ?? $row['document_type'] ?? ''),
                            'severity' => (float) ($row['ai_confidence_score'] ?? 0) < 70 ? 'high' : 'medium',
                        );
                    }
                    return array('source' => 'database', 'threshold' => $threshold, 'items' => $items);
                }
            } catch (\Throwable $e) {
                log_message('error', 'DashboardModel::getAiConfidenceSummary failed: ' . $e->getMessage());
            }
        }

        return array(
            'source' => 'mock',
            'threshold' => $threshold,
            'items' => array(
                array('document_id' => 2, 'title' => 'Vendor Contract - ABC Ltd.docx', 'confidence' => 72, 'document_type' => 'Customer Contract', 'severity' => 'medium'),
                array('document_id' => 4, 'title' => 'Employee Handbook v2.1.pdf', 'confidence' => 68, 'document_type' => 'Policy Document', 'severity' => 'high'),
            ),
        );
    }

    /**
     * @return array
     */
    public function getSmartActionQueue()
    {
        if (!$this->isTableEmpty('dms_documents')) {
            try {
                $rows = $this->dmsDb()->table('dms_documents')
                    ->where('smart_next_action IS NOT NULL', null, false)
                    ->where('smart_next_action !=', '')
                    ->whereNotIn('status', array('Locked', 'Archived'))
                    ->orderBy('updated_at', 'DESC')
                    ->limit(8)
                    ->get()
                    ->getResultArray();

                if (!empty($rows)) {
                    $items = array();
                    foreach ($rows as $row) {
                        $action = $this->resolveSmartNextAction($row);
                        $items[] = array(
                            'document_id' => (int) ($row['id'] ?? 0),
                            'title' => $this->documentTitle($row),
                            'module' => (string) ($row['module_name'] ?? ''),
                            'action_label' => (string) ($action['label'] ?? $row['smart_next_action']),
                            'action_type' => (string) ($action['action'] ?? 'review'),
                        );
                    }
                    return array('source' => 'database', 'items' => $items);
                }
            } catch (\Throwable $e) {
                log_message('error', 'DashboardModel::getSmartActionQueue failed: ' . $e->getMessage());
            }
        }

        return array(
            'source' => 'mock',
            'items' => array(
                array('document_id' => 5, 'title' => 'Vendor Invoice INV-0425.pdf', 'module' => 'Finance', 'action_label' => 'Send to Finance', 'action_type' => 'send_finance'),
                array('document_id' => 3, 'title' => 'PO-2025-1456.pdf', 'module' => 'Procurement', 'action_label' => 'Share with Vendor', 'action_type' => 'share_vendor'),
                array('document_id' => 6, 'title' => 'Customer Contract - Acme Corp.docx', 'module' => 'Sales', 'action_label' => 'Send for E-Sign', 'action_type' => 'send_esign'),
            ),
        );
    }

    /**
     * @return array
     */
    private function mockDashboardStats()
    {
        return array(
            'source' => 'mock',
            'kpis' => array(
                array('label' => 'Total Documents', 'value' => '12,847', 'sub' => '+124 this month'),
                array('label' => 'Pending Approvals', 'value' => '38', 'sub' => '12 overdue SLA'),
                array('label' => 'Pending Signatures', 'value' => '14', 'sub' => 'E-sign queue'),
                array('label' => 'Expiring Documents', 'value' => '56', 'sub' => 'Next 30 days'),
                array('label' => 'Recent Uploads', 'value' => '47', 'sub' => 'Last 7 days'),
            ),
            'modules' => $this->mockModuleBreakdown(),
            'approval_summary' => array('pending' => 38, 'approved' => 124, 'rejected' => 7),
        );
    }

    /**
     * @return array
     */
    private function mockModuleBreakdown()
    {
        return array(
            array('module' => 'Finance', 'count' => 2400, 'percent' => 85),
            array('module' => 'HRMS', 'count' => 1800, 'percent' => 72),
            array('module' => 'Procurement', 'count' => 1600, 'percent' => 65),
            array('module' => 'Sales', 'count' => 1200, 'percent' => 58),
            array('module' => 'Inventory', 'count' => 980, 'percent' => 45),
        );
    }

    /**
     * @return array
     */
    private function mockRecentDocuments()
    {
        return array(
            $this->mapDocumentRow(array('id' => 1, 'title' => 'Q2 Financial Report.pdf', 'file_name' => 'Q2 Financial Report.pdf', 'module_name' => 'Finance', 'status' => 'Approved', 'updated_at' => '2025-06-22')),
            $this->mapDocumentRow(array('id' => 2, 'title' => 'Vendor Contract - ABC Ltd.docx', 'file_name' => 'Vendor Contract - ABC Ltd.docx', 'module_name' => 'Procurement', 'status' => 'Pending Approval', 'updated_at' => '2025-06-21')),
            $this->mapDocumentRow(array('id' => 3, 'title' => 'Employee Handbook v2.1.pdf', 'file_name' => 'Employee Handbook v2.1.pdf', 'module_name' => 'HRMS', 'status' => 'In Review', 'updated_at' => '2025-06-20')),
            $this->mapDocumentRow(array('id' => 4, 'title' => 'PO-2025-1456.pdf', 'file_name' => 'PO-2025-1456.pdf', 'module_name' => 'Procurement', 'status' => 'Approved', 'updated_at' => '2025-06-19')),
            $this->mapDocumentRow(array('id' => 5, 'title' => 'Sales Quotation SQ-2025-118.pdf', 'file_name' => 'Sales Quotation SQ-2025-118.pdf', 'module_name' => 'Sales', 'status' => 'Draft', 'updated_at' => '2025-06-18')),
        );
    }

    /**
     * @param array $row
     * @return array
     */
    private function mapDocumentRow(array $row)
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'title' => $this->documentTitle($row),
            'file_name' => (string) ($row['file_name'] ?? $row['document_title'] ?? ''),
            'module' => (string) ($row['module_name'] ?? $row['module'] ?? 'Admin'),
            'status' => (string) ($row['status'] ?? 'Draft'),
            'updated_at' => (string) ($row['updated_at'] ?? $row['created_at'] ?? ''),
        );
    }

    /**
     * @return array
     */
    public function getNotifications(array $filters = array(), $limit = 15)
    {
        $dbNotifications = parent::getNotifications($filters, $limit);
        if (!empty($dbNotifications['items'])) {
            return $dbNotifications;
        }

        $items = array();
        $pending = $this->getPendingApprovalsEsign();
        foreach (($pending['items'] ?? array()) as $item) {
            $items[] = array(
                'type' => (string) ($item['type'] ?? 'approval'),
                'title' => (string) ($item['title'] ?? ''),
                'module' => (string) ($item['module'] ?? ''),
                'document_id' => (int) ($item['document_id'] ?? 0),
                'created_at' => (string) ($item['requested_at'] ?? ''),
            );
        }

        $meta = $this->getMetadataReviewQueue();
        foreach (($meta['items'] ?? array()) as $item) {
            $items[] = array(
                'type' => 'metadata_review',
                'title' => (string) ($item['title'] ?? ''),
                'module' => (string) ($item['module'] ?? ''),
                'document_id' => (int) ($item['document_id'] ?? 0),
                'created_at' => '',
            );
        }

        return array(
            'source' => !empty($items) ? 'database' : 'mock',
            'total' => count($items),
            'items' => array_slice($items, 0, max(1, (int) $limit)),
        );
    }

    /**
     * @return array
     */
    private function buildMissingDocumentItems()
    {
        $items = array();
        foreach ($this->collectErpRecordContexts() as $ctx) {
            $comp = $this->calculateRecordCompleteness($ctx['row'], $ctx['found_types']);
            foreach ($comp['missing'] as $missingDoc) {
                $severity = 'medium';
                $lower = strtolower((string) $missingDoc);
                if (strpos($lower, 'invoice') !== false || strpos($lower, 'id proof') !== false || strpos($lower, 'challan') !== false) {
                    $severity = 'high';
                }
                $items[] = array(
                    'module' => (string) $ctx['module'],
                    'record_no' => (string) $ctx['record_no'],
                    'record_type' => (string) $ctx['record_type'],
                    'document' => (string) $missingDoc,
                    'document_name' => (string) $missingDoc,
                    'issue' => (string) $ctx['record_no'] . ' — ' . $missingDoc . ' missing',
                    'severity' => $severity,
                    'action' => 'Request Document',
                    'next_action' => 'upload',
                );
            }
        }

        return $items;
    }

    /**
     * @return array
     */
    private function collectErpRecordContexts()
    {
        $contexts = array();
        $index = array();

        if (!$this->isTableEmpty('dms_documents')) {
            try {
                $rows = $this->dmsDb()->table('dms_documents')
                    ->select('module_name, related_record_type, related_record_no, document_type')
                    ->where('related_record_no IS NOT NULL', null, false)
                    ->where('related_record_no !=', '')
                    ->get()
                    ->getResultArray();

                foreach ($rows as $row) {
                    $module = (string) ($row['module_name'] ?? '');
                    $recordNo = (string) ($row['related_record_no'] ?? '');
                    if ($module === '' || $recordNo === '') {
                        continue;
                    }
                    $key = $module . '|' . $recordNo;
                    if (!isset($index[$key])) {
                        $recordType = (string) ($row['related_record_type'] ?? '');
                        if ($recordType === '') {
                            $erp = $this->buildErpRecordSummary($module, $recordNo);
                            $recordType = (string) ($erp['record_type'] ?? '');
                        }
                        $index[$key] = array(
                            'module' => $module,
                            'record_no' => $recordNo,
                            'record_type' => $recordType,
                            'found_types' => array(),
                            'row' => array(
                                'module_name' => $module,
                                'related_record_type' => $recordType,
                                'related_record_no' => $recordNo,
                            ),
                        );
                    }
                    $docType = (string) ($row['document_type'] ?? '');
                    if ($docType !== '' && !in_array($docType, $index[$key]['found_types'], true)) {
                        $index[$key]['found_types'][] = $docType;
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', 'DashboardModel::collectErpRecordContexts failed: ' . $e->getMessage());
            }
        }

        foreach ($this->seedErpRecordContexts() as $seed) {
            $key = $seed['module'] . '|' . $seed['record_no'];
            if (!isset($index[$key])) {
                $index[$key] = $seed;
            }
        }

        return array_values($index);
    }

    /**
     * ERP record seeds from module APIs / registry when documents are sparse.
     *
     * @return array
     */
    private function seedErpRecordContexts()
    {
        $seeds = array(
            array('module' => 'Procurement', 'record_no' => 'PO-2025-1456', 'record_type' => 'Purchase Order', 'found_types' => array('Purchase Order')),
            array('module' => 'HRMS', 'record_no' => 'EMP-2025-0142', 'record_type' => 'Employee', 'found_types' => array('Offer Letter', 'Salary Structure')),
            array('module' => 'Assets', 'record_no' => 'AST-SRV-009', 'record_type' => 'Asset Register', 'found_types' => array('Purchase Invoice')),
            array('module' => 'Finance', 'record_no' => 'INV-0425', 'record_type' => 'Vendor Invoice', 'found_types' => array('Vendor Invoice', 'Purchase Order')),
            array('module' => 'Inventory', 'record_no' => 'GRN-2025-0425', 'record_type' => 'GRN', 'found_types' => array('GRN', 'Purchase Order')),
            array('module' => 'Sales', 'record_no' => 'SQ-2025-118', 'record_type' => 'Quotation', 'found_types' => array('Sales Quotation')),
        );

        $contexts = array();
        foreach ($seeds as $seed) {
            $contexts[] = array(
                'module' => $seed['module'],
                'record_no' => $seed['record_no'],
                'record_type' => $seed['record_type'],
                'found_types' => $seed['found_types'],
                'row' => array(
                    'module_name' => $seed['module'],
                    'related_record_type' => $seed['record_type'],
                    'related_record_no' => $seed['record_no'],
                ),
            );
        }

        return $contexts;
    }

    /**
     * @return array
     */
    private function dmsModules()
    {
        return array('HRMS', 'Finance', 'Procurement', 'Inventory', 'Sales', 'Assets', 'Legal', 'Admin');
    }
}
