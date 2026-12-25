<?php
$dmsUi = isset($dms_ui) && $dms_ui instanceof \App\Services\Dms\DmsUiDataService
    ? $dms_ui
    : new \App\Services\Dms\DmsUiDataService();
$demo = isset($demo) && is_array($demo) ? $demo : $dmsUi->emptyPageData();
?>
<?php   ?>
<?php
$docs = isset($demo['documents']) && is_array($demo['documents']) ? $demo['documents'] : array();
$pageData = isset($workflow_page_data) && is_array($workflow_page_data) ? $workflow_page_data : array();
$approvalRows = isset($demo['approvals']) && is_array($demo['approvals'])
    ? $demo['approvals']
    : $dmsUi->normalizeApprovalRows((array) ($pageData['approvals'] ?? array()), $docs);
$pending = array();
$approvedRows = array();
$rejectedRows = array();
$overdue = 0;

foreach ($approvalRows as $d) {
    $ap = (string) ($d['approval_status'] ?? $d['status'] ?? '');
    if ($dmsUi->isPendingApproval($ap)) {
        $pending[] = $d;
        $due = (string) ($d['sla_due_at'] ?? $d['due_date'] ?? '');
        if ($due !== '' && strtotime($due) !== false && strtotime($due) < time()) { $overdue++; }
    } elseif (stripos($ap, 'approved') !== false) {
        $approvedRows[] = $d;
    } elseif (stripos($ap, 'reject') !== false) {
        $rejectedRows[] = $d;
    }
}
$approved = count($approvedRows);
$rejected = count($rejectedRows);
$pendingCount = count($pending);
$allApprovalRows = array_merge($pending, $approvedRows, $rejectedRows);
?>
<section class="dms-page" data-dms-page="approvals">
<?= $dmsUi->pageHeader('Workflows', 'Approvals', 'Review, approve, or reject documents in your approval queue.', '<button type="button" class="dms-btn dms-btn-ghost" data-dms-toast="Delegation settings (demo)">Delegate</button>'); ?>

<div class="dms-kpi-grid" style="grid-template-columns:repeat(4,1fr);">
    <div class="dms-kpi-card dms-kpi-card--warning">
        <div class="dms-kpi-card-label">Pending review</div>
        <div class="dms-kpi-card-value"><?= $dmsUi->escape((string) $pendingCount); ?></div>
    </div>
    <div class="dms-kpi-card dms-kpi-card--success">
        <div class="dms-kpi-card-label">Approved (all time)</div>
        <div class="dms-kpi-card-value"><?= $dmsUi->escape((string) $approved); ?></div>
    </div>
    <div class="dms-kpi-card dms-kpi-card--danger">
        <div class="dms-kpi-card-label">Rejected</div>
        <div class="dms-kpi-card-value"><?= $dmsUi->escape((string) $rejected); ?></div>
    </div>
    <div class="dms-kpi-card dms-kpi-card--danger">
        <div class="dms-kpi-card-label">Overdue</div>
        <div class="dms-kpi-card-value"><?= $dmsUi->escape((string) $overdue); ?></div>
    </div>
</div>

<div class="dms-tabs" role="tablist">
    <button type="button" class="dms-tab is-active" data-dms-tab="pending" role="tab">Pending (<?= (int) $pendingCount; ?>)</button>
    <button type="button" class="dms-tab" data-dms-tab="pending-signatures" role="tab">Pending Signatures (<span data-dms-esign-pending-count>0</span>)</button>
    <button type="button" class="dms-tab" data-dms-tab="approved" role="tab">Approved</button>
    <button type="button" class="dms-tab" data-dms-tab="rejected" role="tab">Rejected</button>
    <button type="button" class="dms-tab" data-dms-tab="all" role="tab">All</button>
</div>

<div class="dms-section-card">
    <div class="dms-filter-bar">
        <input type="search" class="dms-input" placeholder="Search approvals…" data-dms-filter="search">
        <select class="dms-select" data-dms-filter="department">
            <option value="">All departments</option>
            <?php foreach ($demo['departments'] as $dept): ?>
            <option value="<?= $dmsUi->escape($dept); ?>"><?= $dmsUi->escape($dept); ?></option>
            <?php endforeach; ?>
        </select>
        <select class="dms-select" data-dms-filter="priority">
            <option value="">All priorities</option>
            <option value="high">High</option>
            <option value="normal">Normal</option>
            <option value="low">Low</option>
        </select>
        <button type="button" class="dms-btn dms-btn-ghost" data-dms-filter="reset">Reset</button>
    </div>

    <div class="dms-tab-panel is-active" data-dms-tab-panel="pending">
        <div class="dms-section-card-body is-flush">
            <?php if (empty($pending)): ?>
            <div class="dms-empty-state">
                <div class="dms-empty-state-title">No pending approvals</div>
                <p class="dms-empty-state-text">Your approval queue is empty.</p>
            </div>
            <?php else: ?>
            <div class="dms-table-wrap">
                <table class="dms-table dms-table-stack" data-dms-table="documents">
                    <thead>
                        <tr>
                            <th>Document</th>
                            <th>Department</th>
                            <th>Owner</th>
                            <th>Submitted</th>
                            <th>Status</th>
                            <th>Priority</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody data-dms-approval-pending-body>
                        <?php foreach ($pending as $doc): $approvalDocId = (string) ($doc['document_id'] ?? $doc['doc_id'] ?? $doc['db_id'] ?? $doc['id'] ?? ''); ?>
                        <?php $dbId = !empty($doc['db_id']) ? (string) $doc['db_id'] : ''; ?>
                        <tr data-dms-doc-row data-doc-id="<?= $dmsUi->escape($approvalDocId); ?>" data-db-id="<?= $dmsUi->escape($dbId); ?>" data-department="<?= $dmsUi->escape($doc['department']); ?>" data-title="<?= $dmsUi->escape(strtolower($doc['title'])); ?>">
                            <td data-label="Document">
                                <strong><?= $dmsUi->escape($doc['title']); ?></strong><br>
                                <span style="font-size:11px;color:var(--dms-text-muted);"><?= $dmsUi->escape($doc['type']); ?> · <?= $dmsUi->escape($doc['document_no']); ?></span>
                            </td>
                            <td data-label="Department"><?= $dmsUi->escape($doc['department']); ?></td>
                            <td data-label="Owner"><?= $dmsUi->escape($doc['owner']); ?></td>
                            <td data-label="Submitted"><?= $dmsUi->escape($doc['updated_at']); ?></td>
                            <td data-label="Status"><?= $dmsUi->chip($doc['approval_status']); ?></td>
                            <td data-label="Priority"><?= $dmsUi->chip($doc['approval_status'] === 'Changes Requested' ? 'High' : 'Normal'); ?></td>
                            <td data-label="Actions">
                                <div class="dms-table-actions">
                                    <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-action="preview" data-doc-id="<?= $dmsUi->escape($approvalDocId); ?>">Review</button>
                                    <button type="button" class="dms-btn dms-btn-sm dms-btn-success" data-dms-approval-action="approve" data-doc-id="<?= $dmsUi->escape($approvalDocId); ?>" data-db-id="<?= $dmsUi->escape($dbId); ?>">Approve</button>
                                    <button type="button" class="dms-btn dms-btn-sm dms-btn-danger" data-dms-approval-action="reject" data-doc-id="<?= $dmsUi->escape($approvalDocId); ?>" data-db-id="<?= $dmsUi->escape($dbId); ?>">Reject</button>
                                    <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-approval-action="request_changes" data-doc-id="<?= $dmsUi->escape($approvalDocId); ?>" data-db-id="<?= $dmsUi->escape($dbId); ?>">Changes</button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="dms-tab-panel" data-dms-tab-panel="pending-signatures">
        <div class="dms-section-card-body is-flush">
            <p class="dms-text-muted-sm" style="padding:12px 16px 0;">Documents waiting for your electronic signature. Open the document, confirm consent, and sign to generate a stamped PDF version.</p>
            <div class="dms-table-wrap">
                <table class="dms-table dms-table-stack">
                    <thead>
                        <tr>
                            <th>Document</th>
                            <th>Signer</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody data-dms-esign-pending-body>
                        <tr><td colspan="4" class="dms-empty-hint">Loading pending signatures…</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="dms-tab-panel" data-dms-tab-panel="approved">
        <div class="dms-section-card-body is-flush">
            <div class="dms-table-wrap">
                <table class="dms-table dms-table-stack">
                    <tbody>
                        <?php if (empty($approvedRows)): ?>
                        <tr><td colspan="4" class="dms-empty-hint">No approved records in this queue.</td></tr>
                        <?php else: foreach ($approvedRows as $doc):
                            $approvalDocId = (string) ($doc['document_id'] ?? $doc['doc_id'] ?? $doc['db_id'] ?? '');
                        ?>
                        <tr data-dms-doc-row data-doc-id="<?= $dmsUi->escape($approvalDocId); ?>">
                            <td><strong><?= $dmsUi->escape((string) ($doc['title'] ?? 'Document')); ?></strong></td>
                            <td><?= $dmsUi->escape((string) ($doc['department'] ?? 'DMS')); ?></td>
                            <td><?= $dmsUi->chip('Approved'); ?></td>
                            <td><button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="preview" data-doc-id="<?= $dmsUi->escape($approvalDocId); ?>">Open</button></td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="dms-tab-panel" data-dms-tab-panel="rejected">
        <div class="dms-section-card-body is-flush">
            <div class="dms-table-wrap">
                <table class="dms-table dms-table-stack">
                    <tbody>
                        <?php if (empty($rejectedRows)): ?>
                        <tr><td colspan="4" class="dms-empty-hint">No rejected records in this queue.</td></tr>
                        <?php else: foreach ($rejectedRows as $doc):
                            $approvalDocId = (string) ($doc['document_id'] ?? $doc['doc_id'] ?? $doc['db_id'] ?? '');
                        ?>
                        <tr data-dms-doc-row data-doc-id="<?= $dmsUi->escape($approvalDocId); ?>">
                            <td><strong><?= $dmsUi->escape((string) ($doc['title'] ?? 'Document')); ?></strong></td>
                            <td><?= $dmsUi->escape((string) ($doc['department'] ?? 'DMS')); ?></td>
                            <td><?= $dmsUi->chip('Rejected'); ?></td>
                            <td><button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="preview" data-doc-id="<?= $dmsUi->escape($approvalDocId); ?>">Open</button></td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="dms-tab-panel" data-dms-tab-panel="all">
        <div class="dms-section-card-body is-flush">
            <div class="dms-table-wrap">
                <table class="dms-table dms-table-stack" data-dms-table="documents">
                    <thead><tr><th>Document</th><th>Department</th><th>Approval</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php if (empty($allApprovalRows)): ?>
                        <tr><td colspan="4" class="dms-empty-hint">No approval records are available.</td></tr>
                        <?php else: foreach ($allApprovalRows as $doc):
                            $approvalDocId = (string) ($doc['document_id'] ?? $doc['doc_id'] ?? $doc['db_id'] ?? '');
                        ?>
                        <tr data-dms-doc-row data-doc-id="<?= $dmsUi->escape($approvalDocId); ?>">
                            <td><?= $dmsUi->escape((string) ($doc['title'] ?? 'Document')); ?></td>
                            <td><?= $dmsUi->escape((string) ($doc['department'] ?? 'DMS')); ?></td>
                            <td><?= $dmsUi->chip((string) ($doc['approval_status'] ?? $doc['status'] ?? 'Pending')); ?></td>
                            <td><button type="button" class="dms-btn dms-btn-sm" data-dms-action="preview" data-doc-id="<?= $dmsUi->escape($approvalDocId); ?>">Review</button></td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</section>
