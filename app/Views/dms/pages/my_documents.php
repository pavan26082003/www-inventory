<?php
$dmsUi = isset($dms_ui) && $dms_ui instanceof \App\Services\Dms\DmsUiDataService
    ? $dms_ui
    : new \App\Services\Dms\DmsUiDataService();
$demo = isset($demo) && is_array($demo) ? $demo : $dmsUi->emptyPageData();
?>
<?php

$demo = isset($demo) && is_array($demo) ? $demo : array();
$docs = isset($demo['documents']) && is_array($demo['documents']) ? $demo['documents'] : array();
$shares = isset($demo['shares']) && is_array($demo['shares']) ? $demo['shares'] : array();
$context = isset($dms_context) && is_array($dms_context) ? $dms_context : array();
$permissions = isset($dms_permissions) && is_array($dms_permissions) ? $dms_permissions : array();
$isAdmin = !empty($is_dms_admin) || !empty($context['is_admin']) || in_array('*', $permissions, true);
$userId = (int) ($context['user_id'] ?? 0);
$trustedSources = array('factor_user', 'main_user_api', 'main_user_api_verified');
$can = function ($key) use ($permissions, $isAdmin) { return $isAdmin || in_array($key, $permissions, true); };

$shareIds = array();
foreach ($shares as $share) {
    if (($share['direction'] ?? '') === 'in' && (int) ($share['doc_id'] ?? 0) > 0) {
        $shareIds[] = (int) $share['doc_id'];
    }
}
$shareIds = array_values(array_unique($shareIds));

$filters = array(
    'related' => function ($doc) { return true; },
    'assigned' => function ($doc) use ($userId, $trustedSources) {
        return (int) ($doc['subject_user_id'] ?? 0) === $userId
            && in_array(strtolower((string) ($doc['subject_user_source'] ?? '')), $trustedSources, true);
    },
    'uploaded' => function ($doc) use ($userId, $trustedSources) {
        return (int) ($doc['uploaded_by_user_id'] ?? 0) === $userId
            && in_array(strtolower((string) ($doc['uploaded_by_user_source'] ?? '')), $trustedSources, true);
    },
    'shared' => function ($doc) use ($shareIds) {
        return in_array((int) ($doc['db_id'] ?? $doc['id'] ?? 0), $shareIds, true);
    },
    'pending' => function ($doc) {
        $status = strtolower((string) (($doc['status'] ?? '') . ' ' . ($doc['approval_status'] ?? '') . ' ' . ($doc['esign_status'] ?? '')));
        return strpos($status, 'pending') !== false || strpos($status, 'submitted') !== false || strpos($status, 'review') !== false;
    },
    'drafts' => function ($doc) {
        return strpos(strtolower((string) ($doc['status'] ?? '')), 'draft') !== false;
    },
);
$labels = array(
    'related' => 'All related',
    'assigned' => 'Assigned to me',
    'uploaded' => 'Uploaded by me',
    'shared' => 'Shared with me',
    'pending' => 'Pending action',
    'drafts' => 'Drafts',
);
$upload = $can('dms.documents.upload')
    ? '<button type="button" class="dms-btn dms-btn-primary" data-dms-goto="upload-center">Upload Document</button>'
    : '';
?>
<section class="dms-page" data-dms-page="my-documents">
<?= $dmsUi->pageHeader('My Workspace', 'My Documents', 'Only documents linked to your verified Factor identity, assigned tasks, or explicit shares are included.', $upload); ?>

<div class="dms-tabs" role="tablist">
<?php $first = true; foreach ($labels as $key => $label):
    $count = count(array_filter($docs, $filters[$key]));
?>
    <button type="button" class="dms-tab<?= $first ? ' is-active' : ''; ?>" data-dms-tab="<?= $dmsUi->escape($key); ?>" role="tab" aria-selected="<?= $first ? 'true' : 'false'; ?>">
        <?= $dmsUi->escape($label); ?> <span style="opacity:.7;">(<?= (int) $count; ?>)</span>
    </button>
<?php $first = false; endforeach; ?>
</div>

<?php $first = true; foreach ($labels as $key => $label):
    $filtered = array_values(array_filter($docs, $filters[$key]));
?>
<div class="dms-tab-panel<?= $first ? ' is-active' : ''; ?>" data-dms-tab-panel="<?= $dmsUi->escape($key); ?>" role="tabpanel">
    <?php if (empty($filtered)): ?>
    <div class="dms-empty-state">
        <div class="dms-empty-state-title">No <?= $dmsUi->escape(strtolower($label)); ?></div>
        <p class="dms-empty-state-text">This list updates when a document is linked, uploaded, assigned, or shared with your account.</p>
        <?php if ($can('dms.documents.upload')): ?><button type="button" class="dms-btn dms-btn-primary" data-dms-goto="upload-center">Upload Document</button><?php endif; ?>
    </div>
    <?php else: ?>
    <div class="dms-section-card">
        <div class="dms-section-card-body is-flush">
            <div class="dms-table-wrap">
                <table class="dms-table dms-table-stack">
                    <thead><tr><th>Document</th><th>Type</th><th>Department</th><th>Status</th><th>Approval / Sign</th><th>Updated</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($filtered as $doc): ?>
                        <tr data-dms-doc-row data-doc-id="<?= $dmsUi->escape((string) ($doc['id'] ?? '')); ?>">
                            <td data-label="Document"><strong><?= $dmsUi->escape((string) ($doc['title'] ?? 'Document')); ?></strong><br><span class="dms-text-muted-sm"><?= $dmsUi->escape((string) ($doc['document_no'] ?? '')); ?></span></td>
                            <td data-label="Type"><?= $dmsUi->escape((string) ($doc['type'] ?? 'Document')); ?></td>
                            <td data-label="Department"><?= $dmsUi->escape((string) ($doc['department'] ?? '—')); ?></td>
                            <td data-label="Status"><?= $dmsUi->chip((string) ($doc['status'] ?? 'Uploaded')); ?></td>
                            <td data-label="Approval / Sign"><?= $dmsUi->escape((string) ($doc['approval_status_label'] ?? $doc['approval_status'] ?? 'Not required')); ?><br><span class="dms-text-muted-sm"><?= $dmsUi->escape((string) ($doc['esign_status_label'] ?? $doc['esign_status'] ?? 'Not required')); ?></span></td>
                            <td data-label="Updated"><?= $dmsUi->escape((string) ($doc['updated_at'] ?? '')); ?></td>
                            <td data-label="Actions"><?= view('dms/components/role_document_actions', array('doc' => $doc, 'dms_permissions' => $permissions, 'dms_context' => $context, 'is_dms_admin' => $isAdmin)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php $first = false; endforeach; ?>
</section>
