<?php

namespace App\Models\Dms;

/**
 * DMS Approvals & E-Sign data provider.
 * PHP 7.4.33 compatible.
 */
class ApprovalsEsignModel extends DmsBaseModel
{
    /**
     * @return array
     */
    public function getApprovalStats()
    {
        $stats = array(
            'pending' => 0,
            'in_review' => 0,
            'approved' => 0,
            'rejected' => 0,
            'signed' => 0,
            'overdue_sla' => 0,
        );

        $hasData = false;

        $workflowCounts = $this->getWorkflowEngineCounts();
        if (!empty($workflowCounts['pending_tasks']) || !empty($workflowCounts['active_instances']) || !empty($workflowCounts['overdue_tasks'])) {
            $stats['pending'] += (int) ($workflowCounts['pending_tasks'] ?? 0);
            $stats['in_review'] += (int) ($workflowCounts['active_instances'] ?? 0);
            $stats['overdue_sla'] += (int) ($workflowCounts['overdue_tasks'] ?? 0);
            $hasData = true;
        }

        if (!$this->isTableEmpty('dms_approvals')) {
            try {
                $rows = $this->dmsDb()->table('dms_approvals')
                    ->select('approval_status, COUNT(*) AS total')
                    ->groupBy('approval_status')
                    ->get()
                    ->getResultArray();

                foreach ($rows as $row) {
                    $hasData = true;
                    $status = strtolower((string) ($row['approval_status'] ?? ''));
                    $total = (int) ($row['total'] ?? 0);
                    if (strpos($status, 'pending') !== false) {
                        $stats['pending'] += $total;
                    } elseif (strpos($status, 'review') !== false) {
                        $stats['in_review'] += $total;
                    } elseif (strpos($status, 'approved') !== false) {
                        $stats['approved'] += $total;
                    } elseif (strpos($status, 'rejected') !== false) {
                        $stats['rejected'] += $total;
                    }
                }

                $overdue = 0;
                $stats['overdue_sla'] = (int) $overdue;
            } catch (\Throwable $e) {
                log_message('error', 'ApprovalsEsignModel::getApprovalStats approvals failed: ' . $e->getMessage());
            }
        }

        if (!$this->isTableEmpty('dms_esign_requests')) {
            try {
                $signed = $this->dmsDb()->table('dms_esign_requests')
                    ->whereIn('esign_status', array('Signed', 'signed'))
                    ->countAllResults();
                $pendingSign = $this->dmsDb()->table('dms_esign_requests')
                    ->whereIn('esign_status', array('Pending', 'Pending Approval', 'awaiting_signature'))
                    ->countAllResults();
                $stats['signed'] = (int) $signed;
                $stats['pending'] += (int) $pendingSign;
                if ($signed > 0 || $pendingSign > 0) {
                    $hasData = true;
                }
            } catch (\Throwable $e) {
                log_message('error', 'ApprovalsEsignModel::getApprovalStats esign failed: ' . $e->getMessage());
            }
        }

        if ($hasData) {
            return array('source' => 'database', 'stats' => $stats);
        }

        return array(
            'source' => 'database',
            'stats' => array(
                'pending' => 0,
                'in_review' => 0,
                'approved' => 0,
                'rejected' => 0,
                'signed' => 0,
                'overdue_sla' => 0,
            ),
            'empty' => true,
        );
    }

    /**
     * @param array $row
     * @return array
     */
    /**
     * @param array      $doc
     * @param array|null $approvalRows
     * @param array|null $esignRows
     * @return array{stage:string,display:string,queue_tab:string}
     */
    private function resolveWorkflowStatus(array $doc, $approvalRows = null, $esignRows = null)
    {
        $approvalRows = is_array($approvalRows) ? $approvalRows : array();
        $esignRows = is_array($esignRows) ? $esignRows : array();

        $docStatus = strtolower(trim((string) ($doc['status'] ?? '')));
        $docApproval = strtolower(trim((string) ($doc['approval_status'] ?? '')));
        $docEsign = strtolower(trim((string) ($doc['esign_status'] ?? '')));

        if ($docStatus === 'locked') {
            return array('stage' => 'locked', 'display' => 'Locked', 'queue_tab' => 'locked');
        }
        if ($docStatus === 'signed' || $docEsign === 'signed') {
            return array('stage' => 'signed', 'display' => 'Signed', 'queue_tab' => 'signed');
        }

        foreach ($esignRows as $esignRow) {
            $esignStatus = strtolower(trim((string) ($esignRow['esign_status'] ?? $esignRow['status'] ?? '')));
            if (in_array($esignStatus, array('pending', 'pending approval', 'awaiting_signature', 'in review'), true)) {
                return array('stage' => 'esign', 'display' => 'Pending Signature', 'queue_tab' => 'esign');
            }
        }
        if ($docEsign !== '' && strpos($docEsign, 'pending') !== false) {
            return array('stage' => 'esign', 'display' => 'Pending Signature', 'queue_tab' => 'esign');
        }

        $hasPendingApproval = false;
        $hasInReview = false;
        $hasApproved = false;
        $hasRejected = false;
        foreach ($approvalRows as $approvalRow) {
            $approvalStatus = strtolower(trim((string) ($approvalRow['approval_status'] ?? $approvalRow['status'] ?? '')));
            if (strpos($approvalStatus, 'pending') !== false) {
                $hasPendingApproval = true;
            } elseif (strpos($approvalStatus, 'review') !== false) {
                $hasInReview = true;
            } elseif (strpos($approvalStatus, 'approved') !== false) {
                $hasApproved = true;
            } elseif (strpos($approvalStatus, 'reject') !== false || strpos($approvalStatus, 'declin') !== false) {
                $hasRejected = true;
            }
        }

        if ($docStatus === 'rejected' || $docApproval === 'rejected' || $hasRejected) {
            return array('stage' => 'rejected', 'display' => 'Rejected', 'queue_tab' => 'rejected');
        }
        if ($docApproval === 'approved' || $docStatus === 'approved' || $hasApproved) {
            return array('stage' => 'approved', 'display' => 'Approved', 'queue_tab' => 'approved');
        }
        if ($hasInReview || $docStatus === 'in review') {
            return array('stage' => 'review', 'display' => 'In Review', 'queue_tab' => 'approval');
        }
        if ($hasPendingApproval || $docStatus === 'pending approval' || $docStatus === 'draft') {
            return array('stage' => 'pending_approval', 'display' => 'Pending Approval', 'queue_tab' => 'approval');
        }

        $fallback = trim((string) ($doc['status'] ?? 'Draft'));
        if ($fallback === '') {
            $fallback = 'Draft';
        }

        return array('stage' => 'uploaded', 'display' => $fallback, 'queue_tab' => 'approval');
    }

    /**
     * @param array $row
     * @return array{stage:string,display:string,queue_tab:string}
     */
    private function resolveWorkflowStatusFromRow(array $row)
    {
        $doc = array(
            'status' => (string) ($row['doc_status'] ?? $row['status'] ?? ''),
            'approval_status' => (string) ($row['doc_approval_status'] ?? ''),
            'esign_status' => (string) ($row['doc_esign_status'] ?? ''),
        );

        return $this->resolveWorkflowStatus(
            $doc,
            array(array('approval_status' => (string) ($row['approval_status'] ?? ''))),
            array()
        );
    }

    /**
     * @param array $row
     * @return array
     */
    private function formatApprovalRow(array $row)
    {
        $workflow = $this->resolveWorkflowStatusFromRow($row);

        return array(
            'id' => (int) ($row['id'] ?? 0),
            'workflow_instance_id' => (int) ($row['workflow_instance_id'] ?? 0),
            'workflow_task_id' => (int) ($row['workflow_task_id'] ?? 0),
            'step_no' => (int) ($row['step_no'] ?? 0),
            'step_type' => (string) ($row['step_type'] ?? ''),
            'workflow_name' => (string) ($row['workflow_name'] ?? ''),
            'document_id' => (int) ($row['document_id'] ?? 0),
            'title' => $this->documentTitle($row),
            'module' => (string) ($row['module_name'] ?? 'Admin'),
            'document_type' => (string) ($row['document_type'] ?? 'General'),
            'status' => (string) $workflow['display'],
            'workflow_stage' => (string) $workflow['stage'],
            'queue_tab' => (string) $workflow['queue_tab'],
            'approver_name' => (string) ($row['approver_name'] ?? ''),
            'requested_at' => (string) ($row['created_at'] ?? ''),
            'sla_due_at' => (string) ($row['sla_due_at'] ?? ''),
            'comments' => (string) ($row['comments'] ?? ''),
        );
    }

    /**
     * @param array $filters
     * @return array
     */
    public function getApprovalQueue($filters = array())
    {
        return $this->getApprovalQueueInternal($filters, array('Pending Approval', 'In Review', 'pending', 'in_review'));
    }

    /**
     * @return array
     */
    public function getApprovedDocuments()
    {
        return $this->getApprovalQueueInternal(array(), array('Approved', 'approved'));
    }

    /**
     * @return array
     */
    public function getRejectedDeclined()
    {
        $approvals = $this->getApprovalQueueInternal(array(), array('Rejected', 'rejected', 'Declined', 'declined'));
        return $approvals;
    }

    /**
     * @return array
     */
    public function getSignedDocuments()
    {
        $queue = array();
        $seen = array();

        if (!$this->isTableEmpty('dms_esign_requests')) {
            try {
                $rows = $this->dmsDb()->table('dms_esign_requests e')
                    ->select('e.*, d.document_title, d.file_name, d.module_name, d.document_type, d.status AS doc_status')
                    ->join('dms_documents d', 'd.id = e.document_id', 'left')
                    ->whereIn('e.esign_status', array('Signed', 'signed'))
                    ->orderBy('e.signed_at', 'DESC')
                    ->limit(50)
                    ->get()
                    ->getResultArray();

                foreach ($rows as $row) {
                    $docStatus = strtolower((string) ($row['doc_status'] ?? ''));
                    if ($docStatus === 'locked') {
                        continue;
                    }
                    $documentId = (int) ($row['document_id'] ?? 0);
                    $seen[$documentId] = true;
                    $queue[] = array(
                        'id' => (int) ($row['id'] ?? 0),
                        'document_id' => $documentId,
                        'title' => $this->documentTitle($row),
                        'module' => (string) ($row['module_name'] ?? 'Admin'),
                        'document_type' => (string) ($row['document_type'] ?? 'General'),
                        'signer_name' => (string) ($row['signer_name'] ?? ''),
                        'status' => 'Signed',
                        'workflow_stage' => 'signed',
                        'queue_tab' => 'signed',
                        'signed_at' => (string) ($row['signed_at'] ?? ''),
                    );
                }
            } catch (\Throwable $e) {
                log_message('error', 'ApprovalsEsignModel::getSignedDocuments esign failed: ' . $e->getMessage());
            }
        }

        if (!$this->isTableEmpty('dms_documents')) {
            try {
                $rows = $this->dmsDb()->table('dms_documents')
                    ->whereIn('status', array('Signed', 'signed'))
                    ->orderBy('updated_at', 'DESC')
                    ->limit(50)
                    ->get()
                    ->getResultArray();

                foreach ($rows as $row) {
                    $documentId = (int) ($row['id'] ?? 0);
                    if ($documentId <= 0 || isset($seen[$documentId])) {
                        continue;
                    }
                    $queue[] = array(
                        'id' => $documentId,
                        'document_id' => $documentId,
                        'title' => $this->documentTitle($row),
                        'module' => (string) ($row['module_name'] ?? 'Admin'),
                        'document_type' => (string) ($row['document_type'] ?? 'General'),
                        'signer_name' => (string) ($row['uploaded_by_name'] ?? ''),
                        'status' => 'Signed',
                        'workflow_stage' => 'signed',
                        'queue_tab' => 'signed',
                        'signed_at' => (string) ($row['updated_at'] ?? ''),
                    );
                }
            } catch (\Throwable $e) {
                log_message('error', 'ApprovalsEsignModel::getSignedDocuments documents failed: ' . $e->getMessage());
            }
        }

        if (!empty($queue)) {
            return array('source' => 'database', 'queue' => $queue, 'total' => count($queue));
        }

        return array('source' => 'database', 'total' => 0, 'queue' => array(), 'empty' => true);
    }

    /**
     * @return array
     */
    public function getLockedDocuments()
    {
        if (!$this->isTableEmpty('dms_documents')) {
            try {
                $rows = $this->dmsDb()->table('dms_documents')
                    ->whereIn('status', array('Locked', 'locked'))
                    ->orderBy('updated_at', 'DESC')
                    ->limit(50)
                    ->get()
                    ->getResultArray();

                if (!empty($rows)) {
                    $queue = array();
                    foreach ($rows as $row) {
                        $queue[] = array(
                            'id' => (int) ($row['id'] ?? 0),
                            'document_id' => (int) ($row['id'] ?? 0),
                            'title' => $this->documentTitle($row),
                            'module' => (string) ($row['module_name'] ?? 'Admin'),
                            'document_type' => (string) ($row['document_type'] ?? 'General'),
                            'signer_name' => (string) ($row['uploaded_by_name'] ?? ''),
                            'status' => 'Locked',
                            'workflow_stage' => 'locked',
                            'queue_tab' => 'locked',
                            'locked_at' => (string) ($row['updated_at'] ?? ''),
                        );
                    }
                    return array('source' => 'database', 'queue' => $queue, 'total' => count($queue));
                }
            } catch (\Throwable $e) {
                log_message('error', 'ApprovalsEsignModel::getLockedDocuments failed: ' . $e->getMessage());
            }
        }

        return array('source' => 'database', 'queue' => array(), 'total' => 0);
    }

    /**
     * @param int    $documentId
     * @param string $status
     * @return array
     */
    public function updateApprovalStatus($documentId, $status)
    {
        return $this->saveApprovalAction(array(
            'document_id' => (int) $documentId,
            'action' => strtolower($status) === 'approved' ? 'approve' : 'reject',
        ));
    }

    /**
     * @param int    $documentId
     * @param string $status
     * @return array
     */
    public function updateEsignStatus($documentId, $status)
    {
        return $this->saveEsignAction(array(
            'document_id' => (int) $documentId,
            'action' => strtolower($status) === 'signed' ? 'sign' : 'reject',
        ));
    }

    /**
     * @param array $data
     * @return bool
     */
    public function createAuditLog(array $data)
    {
        return $this->writeAuditLog($data);
    }

    /**
     * @param array $statuses
     * @return string
     */
    private function queueTabForApprovalStatuses(array $statuses)
    {
        $normalized = array();
        foreach ($statuses as $status) {
            $normalized[] = strtolower((string) $status);
        }

        if (in_array('approved', $normalized, true)) {
            return 'approved';
        }
        if (in_array('rejected', $normalized, true) || in_array('declined', $normalized, true)) {
            return 'rejected';
        }
        if (in_array('pending approval', $normalized, true) || in_array('pending', $normalized, true)
            || in_array('in review', $normalized, true) || in_array('in_review', $normalized, true)) {
            return 'approval';
        }

        return '';
    }

    /**
     * @param array $filters
     * @param array $statuses
     * @return array
     */
    private function getApprovalQueueInternal(array $filters, array $statuses)
    {
        $targetTab = $this->queueTabForApprovalStatuses($statuses);
        if ($targetTab === 'approval') {
            $workflowQueue = $this->getWorkflowTaskQueue($filters);
            if (!empty($workflowQueue['queue'])) {
                return $workflowQueue;
            }
        }

        if (!$this->isTableEmpty('dms_approvals')) {
            try {
                $builder = $this->dmsDb()->table('dms_approvals a')
                    ->select('a.*, d.document_title, d.file_name, d.module_name, d.document_type, d.status AS doc_status, d.approval_status AS doc_approval_status, d.esign_status AS doc_esign_status, d.updated_at AS doc_updated_at')
                    ->join('dms_documents d', 'd.id = a.document_id', 'left')
                    ->whereIn('a.approval_status', $statuses)
                    ->orderBy('a.created_at', 'DESC')
                    ->limit(100);

                if (!empty($filters['module'])) {
                    $builder->where('d.module_name', (string) $filters['module']);
                }
                if (!empty($filters['search'])) {
                    $search = (string) $filters['search'];
                    $builder->groupStart()
                        ->like('d.document_title', $search)
                        ->orLike('d.file_name', $search)
                        ->groupEnd();
                }

                $rows = $builder->get()->getResultArray();

                if (!empty($rows)) {
                    $queue = array();
                    $targetTab = $this->queueTabForApprovalStatuses($statuses);
                    foreach ($rows as $row) {
                        $item = $this->formatApprovalRow($row);
                        if ($targetTab !== '' && (string) ($item['queue_tab'] ?? '') !== $targetTab) {
                            continue;
                        }
                        $queue[] = $item;
                    }
                    if (!empty($queue)) {
                        return array('source' => 'database', 'queue' => $queue, 'total' => count($queue));
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', 'ApprovalsEsignModel::getApprovalQueueInternal failed: ' . $e->getMessage());
            }
        }

        return array('source' => 'database', 'total' => 0, 'queue' => array(), 'empty' => true);
    }

    /**
     * @return array
     */
    public function getSignatureQueue()
    {
        if (!$this->isTableEmpty('dms_esign_requests')) {
            try {
                $rows = $this->dmsDb()->table('dms_esign_requests e')
                    ->select('e.*, d.document_title, d.file_name, d.module_name, d.document_type, d.status AS doc_status, d.approval_status AS doc_approval_status, d.esign_status AS doc_esign_status')
                    ->join('dms_documents d', 'd.id = e.document_id', 'left')
                    ->whereIn('e.esign_status', array('Pending', 'Pending Approval', 'awaiting_signature'))
                    ->orderBy('e.created_at', 'ASC')
                    ->limit(100)
                    ->get()
                    ->getResultArray();

                if (!empty($rows)) {
                    $queue = array();
                    foreach ($rows as $row) {
                        $workflow = $this->resolveWorkflowStatus(
                            array(
                                'status' => (string) ($row['doc_status'] ?? ''),
                                'approval_status' => (string) ($row['doc_approval_status'] ?? ''),
                                'esign_status' => (string) ($row['doc_esign_status'] ?? $row['esign_status'] ?? ''),
                            ),
                            array(),
                            array($row)
                        );
                        if ((string) ($workflow['queue_tab'] ?? '') !== 'esign') {
                            continue;
                        }
                        $queue[] = array(
                            'id' => (int) ($row['id'] ?? 0),
                            'document_id' => (int) ($row['document_id'] ?? 0),
                            'title' => $this->documentTitle($row),
                            'module' => (string) ($row['module_name'] ?? 'Admin'),
                            'document_type' => (string) ($row['document_type'] ?? 'General'),
                            'signer_name' => (string) ($row['signer_name'] ?? ''),
                            'signer_email' => (string) ($row['signer_email'] ?? ''),
                            'status' => (string) $workflow['display'],
                            'workflow_stage' => (string) $workflow['stage'],
                            'queue_tab' => (string) $workflow['queue_tab'],
                            'requested_at' => (string) ($row['created_at'] ?? ''),
                            'due_at' => (string) ($row['signed_at'] ?? ''),
                        );
                    }
                    if (!empty($queue)) {
                        return array('source' => 'database', 'queue' => $queue, 'total' => count($queue));
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', 'ApprovalsEsignModel::getSignatureQueue failed: ' . $e->getMessage());
            }
        }

        return array('source' => 'database', 'total' => 0, 'queue' => array(), 'empty' => true);
    }

    /**
     * @param int $documentId
     * @return array
     */
    public function getApprovalDetails($documentId)
    {
        $documentId = (int) $documentId;

        if ($documentId > 0 && !$this->isTableEmpty('dms_approvals')) {
            try {
                $db = $this->dmsDb();
                $doc = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
                $approvals = $db->table('dms_approvals')
                    ->where('document_id', $documentId)
                    ->orderBy('id', 'ASC')
                    ->get()
                    ->getResultArray();

                $esign = array();
                if (!$this->isTableEmpty('dms_esign_requests')) {
                    $esign = $db->table('dms_esign_requests')
                        ->where('document_id', $documentId)
                        ->orderBy('id', 'ASC')
                        ->get()
                        ->getResultArray();
                }

                if (!empty($doc) || !empty($approvals)) {
                    $steps = array();
                    foreach ($approvals as $row) {
                        $merged = array_merge($row, array(
                            'document_title' => (string) ($doc['document_title'] ?? ''),
                            'file_name' => (string) ($doc['file_name'] ?? ''),
                            'module_name' => (string) ($doc['module_name'] ?? ''),
                            'document_type' => (string) ($doc['document_type'] ?? ''),
                            'doc_status' => (string) ($doc['status'] ?? ''),
                            'doc_approval_status' => (string) ($doc['approval_status'] ?? ''),
                            'doc_esign_status' => (string) ($doc['esign_status'] ?? ''),
                        ));
                        $steps[] = $this->formatApprovalRow($merged);
                    }
                    $signers = array();
                    foreach ($esign as $row) {
                        $signers[] = array(
                            'id' => (int) ($row['id'] ?? 0),
                            'signer_name' => (string) ($row['signer_name'] ?? ''),
                            'signer_email' => (string) ($row['signer_email'] ?? ''),
                            'status' => (string) ($row['esign_status'] ?? $row['status'] ?? ''),
                            'signed_at' => (string) ($row['signed_at'] ?? ''),
                        );
                    }

                    $workflow = $this->resolveWorkflowStatus(
                        is_array($doc) ? $doc : array(),
                        $approvals,
                        $esign
                    );

                    $workflowEngine = $this->getWorkflowTimelineForDocument($documentId);
                    $esignEvidence = array('events' => array(), 'certificates' => array(), 'hashes' => array(), 'identity' => array());
                    try {
                        $esignEvidenceModel = new DmsEsignEvidenceModel();
                        $esignEvidence = $esignEvidenceModel->getDocumentEvidence($documentId);
                    } catch (\Throwable $e) {
                        log_message('error', 'ApprovalsEsignModel::getApprovalDetails evidence failed: ' . $e->getMessage());
                    }

                    return array(
                        'source' => 'database',
                        'workflow' => $workflow,
                        'workflow_engine' => $workflowEngine,
                        'document' => array(
                            'id' => $documentId,
                            'title' => $this->documentTitle($doc),
                            'module' => (string) ($doc['module_name'] ?? ''),
                            'document_type' => (string) ($doc['document_type'] ?? 'General'),
                            'status' => (string) $workflow['display'],
                            'workflow_stage' => (string) $workflow['stage'],
                            'queue_tab' => (string) $workflow['queue_tab'],
                            'raw_status' => (string) ($doc['status'] ?? ''),
                            'approval_status' => (string) ($doc['approval_status'] ?? ''),
                            'esign_status' => (string) ($doc['esign_status'] ?? ''),
                        ),
                        'approval_steps' => $steps,
                        'esign_signers' => $signers,
                        'esign_evidence' => $esignEvidence,
                    );
                }
            } catch (\Throwable $e) {
                log_message('error', 'ApprovalsEsignModel::getApprovalDetails failed: ' . $e->getMessage());
            }
        }

        return array(
            'source' => 'database',
            'empty' => true,
            'document' => null,
            'approval_steps' => array(),
            'esign_signers' => array(),
            'message' => 'Approval details not found. Demo approval payloads are disabled.',
        );
    }

    /**
     * @param array $data
     * @return array
     */
    public function saveApprovalAction(array $data)
    {
        $approvalId = (int) ($data['approval_id'] ?? $data['id'] ?? 0);
        $workflowTaskId = (int) ($data['workflow_task_id'] ?? 0);
        $documentId = (int) ($data['document_id'] ?? 0);
        $action = strtolower(trim((string) ($data['action'] ?? '')));
        $comments = trim((string) ($data['comments'] ?? ''));

        if ($workflowTaskId > 0 && $this->tableExists('dms_approvals') && $this->tableHasColumn('dms_approvals', 'workflow_task_id')) {
            try {
                $linkedApproval = $this->dmsDb()->table('dms_approvals')->where('workflow_task_id', $workflowTaskId)->limit(1)->get()->getRowArray();
                if (!empty($linkedApproval['id'])) {
                    $approvalId = (int) $linkedApproval['id'];
                }
            } catch (\Throwable $e) {
                /* fallback to posted approval id */
            }
        }

        if ($action === '' || ($approvalId <= 0 && $documentId <= 0)) {
            return array('success' => false, 'message' => 'Invalid approval action payload.');
        }

        $newStatus = 'Approved';
        if ($action === 'reject' || $action === 'rejected') {
            $newStatus = 'Rejected';
        } elseif ($action === 'review' || $action === 'in_review' || $action === 'request_changes') {
            $newStatus = 'In Review';
        }

        if (!$this->tableExists('dms_approvals')) {
            return array(
                'success' => false,
                'disabled' => true,
                'status' => 'not_configured',
                'message' => 'dms_approvals table missing. Demo approval success is disabled.',
            );
        }

        try {
            $db = $this->dmsDb();
            $now = $this->nowDateTime();
            $update = array(
                'approval_status' => $newStatus,
                'comments' => $comments,
                'updated_at' => $now,
            );
            if ($newStatus === 'Approved') {
                $update['approved_at'] = $now;
            }

            if ($approvalId > 0) {
                $db->table('dms_approvals')->where('id', $approvalId)->update($update);
            } else {
                $db->table('dms_approvals')->where('document_id', $documentId)->update($update);
            }

            if ($documentId > 0 && $this->tableExists('dms_documents')) {
                $docStatus = $newStatus;
                if ($newStatus === 'Approved') {
                    $docStatus = 'Approved';
                } elseif ($newStatus === 'Rejected') {
                    $docStatus = 'Rejected';
                }
                $lifeStatus = $newStatus === 'Approved' ? 'approved' : ($newStatus === 'Rejected' ? 'changes_requested' : 'under_review');
                $workflowStatus = $newStatus === 'Approved' ? 'completed' : ($newStatus === 'Rejected' ? 'rejected' : 'in_progress');
                $docUpdate = $this->filterExistingColumns('dms_documents', array(
                    'status' => $docStatus,
                    'lifecycle_status' => $lifeStatus,
                    'workflow_status' => $workflowStatus,
                    'approval_status' => strtolower(str_replace(' ', '_', $newStatus)) === 'in_review' ? 'pending' : strtolower(str_replace(' ', '_', $newStatus)),
                    'updated_at' => $now,
                ));
                $db->table('dms_documents')->where('id', $documentId)->update($docUpdate);
            }

            $this->writeAuditLog(array(
                'document_id' => $documentId > 0 ? $documentId : null,
                'action' => $newStatus === 'Approved' ? 'approved' : ($newStatus === 'Rejected' ? 'rejected' : 'changes_requested'),
                'description' => $comments !== '' ? $comments : 'Approval ' . $newStatus,
                'severity' => $newStatus === 'Rejected' ? 'warning' : 'info',
                'created_at' => $now,
            ));

            $doc = array();
            if ($documentId > 0 && $this->tableExists('dms_documents')) {
                try {
                    $doc = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray() ?: array();
                } catch (\Throwable $e) {
                    $doc = array();
                }
            }

            $notify = $this;
            if ($newStatus === 'Approved') {
                $notify->notifyWorkflowEvent('approval_completed', array(
                    'document_id' => $documentId,
                    'target_user_id' => (int) ($doc['owner_user_id'] ?? $doc['uploaded_by_user_id'] ?? 0) ?: null,
                    'title' => 'Document approved',
                    'message' => 'Approval completed for ' . (string) ($doc['document_title'] ?? $doc['title'] ?? 'document') . '.',
                    'action_url' => 'dms#approvals',
                ));
            } elseif ($newStatus === 'Rejected') {
                $notify->notifyWorkflowEvent('approval_completed', array(
                    'document_id' => $documentId,
                    'target_user_id' => (int) ($doc['owner_user_id'] ?? $doc['uploaded_by_user_id'] ?? 0) ?: null,
                    'title' => 'Document rejected',
                    'message' => $comments !== '' ? $comments : 'Approval rejected.',
                    'priority' => 'high',
                    'action_url' => 'dms#approvals',
                ));
            } elseif ($action === 'request_changes' || $newStatus === 'In Review') {
                $notify->notifyWorkflowEvent('metadata_review_required', array(
                    'document_id' => $documentId,
                    'target_user_id' => (int) ($doc['owner_user_id'] ?? $doc['uploaded_by_user_id'] ?? 0) ?: null,
                    'title' => 'Changes requested',
                    'message' => $comments !== '' ? $comments : 'Approver requested changes.',
                    'action_url' => 'dms#approvals',
                ));
            }

            $workflowResult = array('skipped' => true);
            if ($documentId > 0) {
                $workflowResult = $this->applyWorkflowApprovalAction(
                    $documentId,
                    $action,
                    $comments,
                    $approvalId,
                    $workflowTaskId
                );
                $this->syncRequiredDocumentStatusForDocument($documentId);
            }

            return array(
                'success' => true,
                'message' => !empty($workflowResult['success']) && empty($workflowResult['skipped']) ? 'Workflow approval action saved.' : 'Approval action saved.',
                'status' => $newStatus,
                'workflow' => $workflowResult,
            );
        } catch (\Throwable $e) {
            log_message('error', 'ApprovalsEsignModel::saveApprovalAction failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to save approval action.');
        }
    }

    /**
     * @param int $documentId
     * @return void
     */
    protected function syncRequiredDocumentStatusForDocument($documentId)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0 || !$this->tableExists('dms_documents')) {
            return;
        }

        try {
            $row = $this->dmsDb()->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (empty($row['related_record_no']) || empty($row['module_name'])) {
                return;
            }
            $svc = $this;
            $svc->updateRequiredDocumentStatus(array(
                'module_name' => (string) $row['module_name'],
                'record_type' => (string) ($row['related_record_type'] ?? ''),
                'record_no' => (string) $row['related_record_no'],
                'record_id' => (string) ($row['related_record_id'] ?? ''),
            ));
        } catch (\Throwable $e) {
            log_message('error', 'ApprovalsEsignModel::syncRequiredDocumentStatusForDocument failed: ' . $e->getMessage());
        }
    }

    /**
     * @param array $data
     * @return array
     */
    public function saveEsignAction(array $data)
    {
        $esignId = (int) ($data['esign_id'] ?? $data['id'] ?? 0);
        $documentId = (int) ($data['document_id'] ?? 0);
        $action = strtolower(trim((string) ($data['action'] ?? '')));

        if ($action === '' || ($esignId <= 0 && $documentId <= 0)) {
            return array('success' => false, 'message' => 'Invalid e-sign action payload.');
        }

        $newStatus = 'Signed';
        if ($action === 'reject' || $action === 'rejected') {
            $newStatus = 'Rejected';
        } elseif ($action === 'send' || $action === 'request') {
            $newStatus = 'Pending Approval';
        } elseif ($action === 'send_reminder' || $action === 'reminder') {
            $newStatus = 'Pending';
        }

        if (!$this->tableExists('dms_esign_requests')) {
            return array(
                'success' => false,
                'disabled' => true,
                'status' => 'not_configured',
                'message' => 'dms_esign_requests table missing. Demo e-sign success is disabled.',
            );
        }

        try {
            $db = $this->dmsDb();
            $now = $this->nowDateTime();
            $update = array(
                'esign_status' => $newStatus,
                'updated_at' => $now,
            );
            if ($newStatus === 'Signed') {
                $update['signed_at'] = $now;
            }

            if ($action === 'send_reminder' || $action === 'reminder') {
                $this->writeAuditLog(array(
                    'document_id' => $documentId > 0 ? $documentId : null,
                    'action' => 'esign_reminder',
                    'description' => 'E-sign reminder sent',
                    'created_at' => $now,
                ));
                return array('success' => true, 'message' => 'Reminder sent.', 'status' => $newStatus);
            }

            if ($esignId > 0) {
                $db->table('dms_esign_requests')->where('id', $esignId)->update($update);
            } else {
                $db->table('dms_esign_requests')->where('document_id', $documentId)->update($update);
            }

            if ($documentId > 0 && $newStatus !== 'Signed' && $this->tableExists('dms_documents')) {
                $esignUpdate = $this->filterExistingColumns('dms_documents', array(
                    'esign_status' => $newStatus === 'Rejected' ? 'declined' : 'sent',
                    'updated_at' => $now,
                ));
                $db->table('dms_documents')->where('id', $documentId)->update($esignUpdate);
            }

            if ($documentId > 0 && $newStatus === 'Signed' && $this->tableExists('dms_documents')) {
                $signedUpdate = $this->filterExistingColumns('dms_documents', array(
                    'status' => 'Signed',
                    'lifecycle_status' => 'published',
                    'workflow_status' => 'completed',
                    'approval_status' => 'approved',
                    'esign_status' => 'signed',
                    'version_status' => 'current',
                    'updated_at' => $now,
                ));
                $db->table('dms_documents')->where('id', $documentId)->update($signedUpdate);

                if ($this->tableExists('dms_approvals')) {
                    $db->table('dms_approvals')
                        ->where('document_id', $documentId)
                        ->whereIn('approval_status', array('Pending Approval', 'In Review', 'pending', 'in_review'))
                        ->update(array(
                            'approval_status' => 'Approved',
                            'approved_at' => $now,
                            'updated_at' => $now,
                        ));
                }
            }

            $notify = $this;
            if ($action === 'send' || $action === 'request') {
                $notify->notifyWorkflowEvent('signature_requested', array(
                    'document_id' => $documentId,
                    'title' => 'Signature requested',
                    'message' => 'Document sent for e-sign.',
                    'queue_email' => true,
                ));
            }

            $this->writeAuditLog(array(
                'document_id' => $documentId > 0 ? $documentId : null,
                'action' => $newStatus === 'Signed' ? 'signed' : 'sent_for_esign',
                'description' => 'E-sign status: ' . $newStatus,
                'severity' => 'info',
                'created_at' => $now,
            ));

            if ($newStatus === 'Signed') {
                $evidenceResult = array('success' => false);
                try {
                    $evidenceModel = new DmsEsignEvidenceModel();
                    $evidenceResult = $evidenceModel->captureSignedDocument($documentId, array(
                        'esign_id' => $esignId,
                        'action' => $action,
                        'signer_name' => (string) ($data['signer_name'] ?? ''),
                        'signer_email' => (string) ($data['signer_email'] ?? ''),
                        'signer_user_id' => (int) ($data['signer_user_id'] ?? 0),
                        'signer_mobile' => (string) ($data['signer_mobile'] ?? ''),
                        'signer_role' => (string) ($data['signer_role'] ?? $data['signer_type'] ?? ''),
                        'signature_method' => (string) ($data['signature_method'] ?? $data['esign_method'] ?? 'internal_esign'),
                        'authentication_method' => (string) ($data['authentication_method'] ?? 'session_otp'),
                        'consent_text' => (string) ($data['consent_text'] ?? ''),
                        'consent_captured' => array_key_exists('consent_captured', $data) ? !empty($data['consent_captured']) : true,
                        'identity_verified' => array_key_exists('identity_verified', $data) ? !empty($data['identity_verified']) : true,
                        'otp_verified' => !empty($data['otp_verified']),
                    ));
                } catch (\Throwable $e) {
                    log_message('error', 'ApprovalsEsignModel::saveEsignAction evidence capture failed: ' . $e->getMessage());
                }
                $notify->notifyWorkflowEvent('signature_completed', array(
                    'document_id' => $documentId,
                    'title' => 'Document signed',
                    'message' => 'E-sign completed.',
                ));
            }

            if ($documentId > 0) {
                $this->syncRequiredDocumentStatusForDocument($documentId);
            }

            return array(
                'success' => true,
                'message' => 'E-sign action saved.',
                'status' => $newStatus,
                'evidence' => isset($evidenceResult) ? $evidenceResult : array('success' => false),
            );
        } catch (\Throwable $e) {
            log_message('error', 'ApprovalsEsignModel::saveEsignAction failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to save e-sign action.');
        }
    }

    /**
     * @param array $data
     * @return array
     */
    public function saveLockAction(array $data)
    {
        $documentId = (int) ($data['document_id'] ?? 0);
        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'Document ID is required.');
        }

        if (!$this->tableExists('dms_documents')) {
            return array(
                'success' => false,
                'disabled' => true,
                'status' => 'not_configured',
                'message' => 'dms_documents table missing. Demo lock success is disabled.',
            );
        }

        try {
            $db = $this->dmsDb();
            $doc = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (empty($doc)) {
                return array('success' => false, 'message' => 'Document not found.');
            }

            $docStatus = strtolower(trim((string) ($doc['status'] ?? '')));
            if ($docStatus !== 'signed' && strtolower(trim((string) ($doc['esign_status'] ?? ''))) !== 'signed') {
                return array('success' => false, 'message' => 'Only signed documents can be locked.');
            }

            $now = $this->nowDateTime();
            $lockUpdate = $this->filterExistingColumns('dms_documents', array(
                'status' => 'Locked',
                'lifecycle_status' => 'locked',
                'version_status' => 'locked',
                'smart_next_action' => 'Final version locked',
                'updated_at' => $now,
            ));
            $db->table('dms_documents')->where('id', $documentId)->update($lockUpdate);

            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => 'locked',
                'description' => 'Final version locked from Approvals & E-Sign',
                'severity' => 'info',
                'created_at' => $now,
            ));

            $notify = $this;
            $notify->createNotification(array(
                'target_user_id' => (int) ($doc['owner_user_id'] ?? 0) ?: null,
                'module_name' => (string) ($doc['module_name'] ?? ''),
                'document_id' => $documentId,
                'notification_type' => 'document_locked',
                'title' => 'Document locked',
                'message' => 'Final version locked for ' . (string) ($doc['document_title'] ?? 'document'),
                'action_url' => 'dms#document-vault',
            ));

            $this->syncRequiredDocumentStatusForDocument($documentId);

            return array(
                'success' => true,
                'message' => 'Document locked successfully.',
                'status' => 'Locked',
            );
        } catch (\Throwable $e) {
            log_message('error', 'ApprovalsEsignModel::saveLockAction failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to lock document.');
        }
    }

    /**
     * @param array $details
     * @return array
     */
    public function buildWorkflowTimeline(array $details)
    {
        $workflow = is_array($details['workflow'] ?? null) ? $details['workflow'] : array();
        $stage = (string) ($workflow['stage'] ?? '');
        $doc = is_array($details['document'] ?? null) ? $details['document'] : array();
        $approvals = is_array($details['approval_steps'] ?? null) ? $details['approval_steps'] : array();
        $esign = is_array($details['esign_signers'] ?? null) ? $details['esign_signers'] : array();

        $approvalDone = in_array($stage, array('approved', 'esign', 'signed', 'locked'), true);
        $reviewDone = $approvalDone || in_array($stage, array('review', 'pending_approval'), true);
        $esignSent = in_array($stage, array('esign', 'signed', 'locked'), true);
        $esignDone = in_array($stage, array('signed', 'locked'), true);
        $locked = $stage === 'locked';

        foreach ($approvals as $approvalRow) {
            $approvalStatus = strtolower((string) ($approvalRow['status'] ?? ''));
            if (strpos($approvalStatus, 'approved') !== false || strpos($approvalStatus, 'sign') !== false) {
                $approvalDone = true;
                $reviewDone = true;
            }
        }

        foreach ($esign as $esignRow) {
            $esignStatus = strtolower((string) ($esignRow['status'] ?? ''));
            if ($esignStatus !== '') {
                $esignSent = true;
            }
            if ($esignStatus === 'signed') {
                $esignDone = true;
            }
        }

        $docApproval = strtolower(trim((string) ($doc['approval_status'] ?? '')));
        $docEsign = strtolower(trim((string) ($doc['esign_status'] ?? '')));
        if ($docApproval === 'approved') {
            $approvalDone = true;
            $reviewDone = true;
        }
        if ($docEsign === 'signed') {
            $esignDone = true;
            $esignSent = true;
        }

        return array(
            array('step' => 'Uploaded', 'status' => 'completed'),
            array(
                'step' => 'Under Review',
                'status' => in_array($stage, array('pending_approval', 'review'), true) ? 'current' : ($reviewDone ? 'completed' : 'pending'),
            ),
            array(
                'step' => 'Approved',
                'status' => $approvalDone ? 'completed' : 'pending',
            ),
            array(
                'step' => 'Sent for E-Sign',
                'status' => $esignDone ? 'completed' : ($esignSent || $stage === 'esign' ? 'current' : 'pending'),
            ),
            array(
                'step' => 'Signed',
                'status' => $esignDone ? 'completed' : 'pending',
            ),
            array(
                'step' => 'Locked',
                'status' => $locked ? 'completed' : 'pending',
            ),
        );
    }
}
