<?php
$dmsUi = isset($dms_ui) && $dms_ui instanceof \App\Services\Dms\DmsUiDataService
    ? $dms_ui
    : new \App\Services\Dms\DmsUiDataService();
$demo = isset($demo) && is_array($demo) ? $demo : $dmsUi->emptyPageData();
?>
<?php   ?>
<?php
$pageData = isset($governance_page_data) && is_array($governance_page_data) ? $governance_page_data : array();
if (empty($demo['archived_documents']) && isset($pageData['documents']) && is_array($pageData['documents'])) {
    $demo['archived_documents'] = $dmsUi->normalizeDocumentRows($pageData['documents']);
}
$archiveView = $dmsUi->archiveView($demo);
$archived = $archiveView['documents'];
?>
<section class="dms-page" data-dms-page="archive">
<?= $dmsUi->pageHeader('Governance', 'Archive', 'Cold-storage documents removed from active workflows but retained for compliance.', '<button type="button" class="dms-btn dms-btn-ghost" data-dms-goto="document-library">Browse library</button>'); ?>

<div class="dms-kpi-grid" style="grid-template-columns:repeat(2,1fr);max-width:480px;">
    <div class="dms-kpi-card">
        <div class="dms-kpi-card-label">Archived documents</div>
        <div class="dms-kpi-card-value"><?= $dmsUi->escape((string) $archiveView['count']); ?></div>
    </div>
    <div class="dms-kpi-card">
        <div class="dms-kpi-card-label">Storage used</div>
        <div class="dms-kpi-card-value"><?= $dmsUi->escape((string) $archiveView['total_size']); ?></div>
    </div>
</div>

<div class="dms-section-card">
    <div class="dms-filter-bar">
        <input type="search" class="dms-input" placeholder="Search archive…" data-dms-filter="search">
        <select class="dms-select" data-dms-filter="department">
            <option value="">All departments</option>
            <?php foreach ($demo['departments'] as $dept): ?>
            <option value="<?= $dmsUi->escape($dept); ?>"><?= $dmsUi->escape($dept); ?></option>
            <?php endforeach; ?>
        </select>
        <button type="button" class="dms-btn dms-btn-ghost" data-dms-filter="reset">Reset</button>
    </div>
    <div class="dms-section-card-body is-flush">
        <?php if (empty($archived)): ?>
        <div class="dms-empty-state">
            <div class="dms-empty-state-icon">📦</div>
            <div class="dms-empty-state-title">Archive is empty</div>
            <p class="dms-empty-state-text">Archived documents will appear here.</p>
        </div>
        <?php else: ?>
        <div class="dms-table-wrap">
            <table class="dms-table dms-table-stack" data-dms-table="documents">
                <thead>
                    <tr>
                        <th>Document</th>
                        <th>Department</th>
                        <th>Category</th>
                        <th>Archived on</th>
                        <th>Retention</th>
                        <th>Legal hold</th>
                        <th>Size</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($archived as $doc):
                        $sizeLabel = is_numeric(preg_replace('/[^0-9]/', '', (string) ($doc['file_size'] ?? '')))
                            ? $dmsUi->formatBytes((int) preg_replace('/[^0-9]/', '', (string) ($doc['file_size'] ?? '0')))
                            : (string) ($doc['file_size'] ?? '—');
                    ?>
                    <tr data-dms-doc-row data-doc-id="<?= $dmsUi->escape(($doc['id'] ?? $doc['db_id'] ?? '')); ?>"
                        data-title="<?= $dmsUi->escape(($doc['title'] ?? $doc['document_title'] ?? $doc['file_name'] ?? 'Untitled')); ?>"
                        data-department="<?= $dmsUi->escape(($doc['department'] ?? $doc['department_name'] ?? $doc['module_name'] ?? 'DMS')); ?>">
                        <td data-label="Document">
                            <strong><?= $dmsUi->escape(($doc['title'] ?? $doc['document_title'] ?? $doc['file_name'] ?? 'Untitled')); ?></strong><br>
                            <span style="font-size:11px;color:var(--dms-text-muted);"><?= $dmsUi->escape(($doc['document_no'] ?? ('DMS-' . ($doc['id'] ?? '')))); ?></span>
                        </td>
                        <td data-label="Department"><?= $dmsUi->escape(($doc['department'] ?? $doc['department_name'] ?? $doc['module_name'] ?? 'DMS')); ?></td>
                        <td data-label="Category"><?= $dmsUi->escape(($doc['category'] ?? $doc['company_document_category'] ?? $doc['document_type'] ?? '—')); ?></td>
                        <td data-label="Archived on"><?= $dmsUi->escape($doc['archived_at'] ?? $doc['archived_on'] ?? $doc['updated_at'] ?? '—'); ?></td>
                        <td data-label="Retention">
                            <?= $dmsUi->chip($doc['retention_status'] ?? 'archived'); ?><br>
                            <span style="font-size:11px;color:var(--dms-text-muted);">Purge: <?= $dmsUi->escape($doc['purge_after_date'] ?? '—'); ?></span>
                        </td>
                        <td data-label="Legal hold"><?= !empty($doc['legal_hold_flag']) || (($doc['retention_status'] ?? '') === 'legal_hold') ? $dmsUi->chip('Legal Hold') : $dmsUi->chip('Clear'); ?></td>
                        <td data-label="Size"><?= $dmsUi->escape($sizeLabel); ?></td>
                        <td data-label="Actions">
                            <div class="dms-table-actions">
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-doc-action="restore" data-doc-id="<?= $dmsUi->escape(($doc['id'] ?? $doc['db_id'] ?? '')); ?>">Restore</button>
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-doc-action="legal_hold" data-doc-id="<?= $dmsUi->escape(($doc['id'] ?? $doc['db_id'] ?? '')); ?>">Legal Hold</button>
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-danger" data-dms-doc-action="request_disposal" data-doc-id="<?= $dmsUi->escape(($doc['id'] ?? $doc['db_id'] ?? '')); ?>">Request Disposal</button>
                                <?= $dmsUi->documentActions(($doc['id'] ?? $doc['db_id'] ?? '')); ?>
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
</section>
