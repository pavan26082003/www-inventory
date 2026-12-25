<?php
$dmsUi = isset($dms_ui) && $dms_ui instanceof \App\Services\Dms\DmsUiDataService
    ? $dms_ui
    : new \App\Services\Dms\DmsUiDataService();
$demo = isset($demo) && is_array($demo) ? $demo : $dmsUi->emptyPageData();
?>
<?php   ?>
<?php
$pageData = isset($workflow_page_data) && is_array($workflow_page_data) ? $workflow_page_data : array();
$versions = isset($demo['versions']) && is_array($demo['versions']) && !empty($demo['versions']) ? $demo['versions'] : $dmsUi->normalizeVersionRows((array) ($pageData['versions'] ?? array()));
$docs = isset($demo['documents']) && is_array($demo['documents']) ? $demo['documents'] : array();
$activeVersions = 0;
$currentVersions = 0;
$checkedOutDocuments = 0;
foreach ($versions as $v) {
    $status = strtolower((string) ($v['status'] ?? ''));
    if ($status === 'active' || $status === '') { $activeVersions++; }
    if (!empty($v['is_current'])) { $currentVersions++; }
    if (!empty($v['is_checked_out'])) { $checkedOutDocuments++; }
}
$docGroups = array();
foreach ($versions as $v) {
    $key = (string) ($v['doc_id'] ?? $v['document_id'] ?? $v['doc'] ?? '');
    if ($key === '') { $key = 'unknown'; }
    if (!isset($docGroups[$key])) { $docGroups[$key] = 0; }
    $docGroups[$key]++;
}
?>
<section class="dms-page" data-dms-page="versions">
<?= $dmsUi->pageHeader('Workflows', 'Version Control', 'Check out documents, check in revisions, compare versions, and restore previous releases.', '<button type="button" class="dms-btn dms-btn-primary" data-dms-goto="document-library">Open Document Library</button>'); ?>

<div class="dms-kpi-grid" style="grid-template-columns:repeat(4,1fr);">
    <div class="dms-kpi-card">
        <div class="dms-kpi-card-label">Total versions</div>
        <div class="dms-kpi-card-value"><?= $dmsUi->escape((string) count($versions)); ?></div>
    </div>
    <div class="dms-kpi-card dms-kpi-card--success">
        <div class="dms-kpi-card-label">Current versions</div>
        <div class="dms-kpi-card-value"><?= $dmsUi->escape((string) $currentVersions); ?></div>
    </div>
    <div class="dms-kpi-card">
        <div class="dms-kpi-card-label">Documents tracked</div>
        <div class="dms-kpi-card-value"><?= $dmsUi->escape((string) count($docGroups)); ?></div>
    </div>
    <div class="dms-kpi-card dms-kpi-card--warning">
        <div class="dms-kpi-card-label">Checked out</div>
        <div class="dms-kpi-card-value"><?= $dmsUi->escape((string) $checkedOutDocuments); ?></div>
    </div>
</div>

<div class="dms-section-card">
    <div class="dms-filter-bar">
        <input type="search" class="dms-input" placeholder="Search by document or version…" data-dms-filter="search">
        <select class="dms-select" data-dms-filter="status">
            <option value="">All statuses</option>
            <option value="Active">Active</option>
            <option value="Superseded">Superseded</option>
            <option value="Restored">Restored</option>
            <option value="Archived">Archived</option>
        </select>
        <button type="button" class="dms-btn dms-btn-ghost" data-dms-filter="reset">Reset</button>
    </div>
    <div class="dms-section-card-body is-flush">
        <div class="dms-table-wrap">
            <table class="dms-table dms-table-stack">
                <thead>
                    <tr>
                        <th>Document</th>
                        <th>Version</th>
                        <th>Uploaded by</th>
                        <th>Date</th>
                        <th>Change note</th>
                        <th>Size</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($versions)): ?>
                    <tr>
                        <td colspan="8" class="dms-empty-state-text" style="text-align:center;padding:24px;">No version history yet. Upload or check in documents to start tracking revisions.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($versions as $ver):
                        $verDocId = (string) ($ver['doc_id'] ?? $ver['document_id'] ?? '');
                        if ($verDocId === '') {
                            foreach ($docs as $d) {
                                if ((string) ($d['title'] ?? '') === (string) ($ver['doc'] ?? '')) {
                                    $verDocId = (string) ($d['id'] ?? '');
                                    break;
                                }
                            }
                        }
                        $versionId = (string) ($ver['version_id'] ?? $ver['id'] ?? '');
                        $status = (string) ($ver['version_status'] ?? $ver['status'] ?? 'Active');
                        $isCurrent = !empty($ver['is_current']);
                        $docTitle = (string) ($ver['doc'] ?? $ver['document_title'] ?? $ver['file_name'] ?? 'Document');
                        $uploadedBy = (string) ($ver['uploadedBy'] ?? $ver['uploaded_by'] ?? '');
                        $uploadedAt = (string) ($ver['uploadedAt'] ?? $ver['uploaded_at'] ?? $ver['created_at'] ?? '');
                        $note = (string) ($ver['note'] ?? $ver['change_reason'] ?? $ver['change_notes'] ?? '');
                        $size = (string) ($ver['size'] ?? $ver['file_size_label'] ?? $ver['file_size'] ?? '—');
                    ?>
                    <tr data-status="<?= $dmsUi->escape($status); ?>" data-dms-doc-row data-doc-id="<?= $dmsUi->escape($verDocId); ?>" data-version-id="<?= $dmsUi->escape($versionId); ?>">
                        <td data-label="Document"><strong><?= $dmsUi->escape($docTitle); ?></strong><?php if (!empty($ver['document_no'])): ?><br><span class="dms-text-muted-sm"><?= $dmsUi->escape($ver['document_no']); ?></span><?php endif; ?></td>
                        <td data-label="Version"><strong><?= $dmsUi->escape((string) ($ver['version'] ?? $ver['version_no'] ?? '1.0')); ?></strong><?php if ($isCurrent): ?> <span class="dms-chip dms-chip--approved">Current</span><?php endif; ?></td>
                        <td data-label="Uploaded by"><?= $dmsUi->escape($uploadedBy); ?></td>
                        <td data-label="Date"><?= $dmsUi->escape($uploadedAt); ?></td>
                        <td data-label="Note"><?= $dmsUi->escape($note); ?></td>
                        <td data-label="Size"><?= $dmsUi->escape($size); ?></td>
                        <td data-label="Status"><?= $dmsUi->chip($status); ?><?php if (!empty($ver['is_checked_out'])): ?><br><span class="dms-chip">Checked out<?= !empty($ver['checked_out_by_name']) ? ' · ' . $dmsUi->escape($ver['checked_out_by_name']) : ''; ?></span><?php endif; ?></td>
                        <td data-label="Actions">
                            <div class="dms-table-actions">
                                <?php if ($verDocId !== ''): ?>
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="versions" data-doc-id="<?= $dmsUi->escape($verDocId); ?>">History</button>
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="preview" data-doc-id="<?= $dmsUi->escape($verDocId); ?>">Preview</button>
                                <?php if (!$isCurrent && $versionId !== ''): ?>
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-version-restore data-doc-id="<?= $dmsUi->escape($verDocId); ?>" data-version-id="<?= $dmsUi->escape($versionId); ?>">Restore</button>
                                <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</section>
