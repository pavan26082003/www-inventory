<?php
$dmsUi = isset($dms_ui) && $dms_ui instanceof \App\Services\Dms\DmsUiDataService
    ? $dms_ui
    : new \App\Services\Dms\DmsUiDataService();
$demo = isset($demo) && is_array($demo) ? $demo : $dmsUi->emptyPageData();
?>
<?php   ?>
<?php
$pageData = isset($governance_page_data) && is_array($governance_page_data) ? $governance_page_data : array();
$trash = isset($demo['trash_documents']) && is_array($demo['trash_documents']) && !empty($demo['trash_documents']) ? $demo['trash_documents'] : (isset($pageData['documents']) && is_array($pageData['documents']) ? $dmsUi->normalizeDocumentRows($pageData['documents']) : array());
if (empty($trash)) {
    $trashView = $dmsUi->trashView($demo);
    $trash = $trashView['documents'];
} else {
    $trashView = array('count' => count($trash));
}
$trashValue = static function ($doc, $keys, $default = '') {
    foreach ((array) $keys as $key) {
        if (isset($doc[$key]) && $doc[$key] !== '') { return $doc[$key]; }
    }
    return $default;
};
?>
<section class="dms-page" data-dms-page="trash">
<?= $dmsUi->pageHeader('Governance', 'Trash', 'Recover wrongly uploaded documents or permanently delete items after admin review.', '<button type="button" class="dms-btn dms-btn-primary" data-dms-goto="document-library">Open Library</button>'); ?>

<div class="dms-kpi-grid" style="grid-template-columns:repeat(2,1fr);max-width:520px;">
    <div class="dms-kpi-card dms-kpi-card--danger">
        <div class="dms-kpi-card-label">Items in trash</div>
        <div class="dms-kpi-card-value"><?= $dmsUi->escape((string) $trashView['count']); ?></div>
    </div>
    <div class="dms-kpi-card">
        <div class="dms-kpi-card-label">Action policy</div>
        <div class="dms-kpi-card-value" style="font-size:18px;">Restore / Purge</div>
        <div class="dms-kpi-card-delta">Permanent delete is admin controlled</div>
    </div>
</div>

<div class="dms-section-card">
    <div class="dms-section-card-header">
        <div>
            <h3>Deleted Documents</h3>
            <p>Soft-deleted documents remain in DMS with audit history. Restore them if details were wrong, or permanently delete only after review.</p>
        </div>
    </div>
    <div class="dms-section-card-body is-flush">
        <?php if (empty($trash)): ?>
        <div class="dms-empty-state">
            <div class="dms-empty-state-icon">🗑</div>
            <div class="dms-empty-state-title">Trash is empty</div>
            <p class="dms-empty-state-text">Documents moved to trash will appear here.</p>
        </div>
        <?php else: ?>
        <div class="dms-table-wrap">
            <table class="dms-table dms-table-stack" data-dms-table="documents">
                <thead>
                    <tr>
                        <th>Document</th>
                        <th>Module</th>
                        <th>Deleted by</th>
                        <th>Deleted on</th>
                        <th>Reason</th>
                        <th>Original status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($trash as $doc): ?>
                    <?php
                    $docId = $trashValue($doc, array('id', 'db_id'), '');
                    $title = $trashValue($doc, array('title', 'document_title', 'file_name'), 'Untitled');
                    $docNo = $trashValue($doc, array('document_no'), 'DMS-' . $docId);
                    $module = $trashValue($doc, array('module_name', 'module', 'source_module', 'department'), 'DMS');
                    $deletedBy = $trashValue($doc, array('deleted_by_name', 'deleted_by', 'owner_name', 'owner'), '—');
                    $deletedAt = $trashValue($doc, array('deleted_at', 'deleted_on', 'updated_at'), '—');
                    $reason = $trashValue($doc, array('delete_reason', 'disposal_reason'), '—');
                    $originalStatus = $trashValue($doc, array('original_status', 'status'), 'Active');
                    ?>
                    <tr data-dms-doc-row data-doc-id="<?= $dmsUi->escape($docId); ?>" data-title="<?= $dmsUi->escape(strtolower((string) $title)); ?>">
                        <td data-label="Document">
                            <strong><?= $dmsUi->escape($title); ?></strong><br>
                            <span style="font-size:11px;color:var(--dms-text-muted);"><?= $dmsUi->escape($docNo); ?></span>
                        </td>
                        <td data-label="Module"><?= $dmsUi->escape($module); ?></td>
                        <td data-label="Deleted by"><?= $dmsUi->escape((string) $deletedBy); ?></td>
                        <td data-label="Deleted on"><?= $dmsUi->escape((string) $deletedAt); ?></td>
                        <td data-label="Reason"><?= $dmsUi->escape((string) $reason); ?></td>
                        <td data-label="Status"><?= $dmsUi->chip($originalStatus); ?></td>
                        <td data-label="Actions">
                            <div class="dms-table-actions">
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="preview" data-doc-id="<?= $dmsUi->escape($docId); ?>">Preview</button>
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-action="restore" data-doc-id="<?= $dmsUi->escape($docId); ?>">Restore</button>
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-danger" data-dms-action="permanent-delete" data-doc-id="<?= $dmsUi->escape($docId); ?>">Permanent Delete</button>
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
