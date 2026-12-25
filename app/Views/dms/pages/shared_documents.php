<?php
$dmsUi = isset($dms_ui) && $dms_ui instanceof \App\Services\Dms\DmsUiDataService
    ? $dms_ui
    : new \App\Services\Dms\DmsUiDataService();
$demo = isset($demo) && is_array($demo) ? $demo : $dmsUi->emptyPageData();
?>
<?php   ?>
<?php
$dmsContext = isset($dms_context) && is_array($dms_context) ? $dms_context : array();
$dmsPermissions = isset($dms_permissions) && is_array($dms_permissions) ? $dms_permissions : array();
$isAdmin = !empty($is_dms_admin) || !empty($dmsContext['is_admin']) || in_array('*', $dmsPermissions, true);
$roleKey = strtolower((string) ($dmsContext['role_key'] ?? 'employee'));
// Employees may share documents to HR / manager / owner (never to other employees).
// Peer enforcement lives in SharePeerPolicy on saveShare.
$canShare = $isAdmin
    || in_array('dms.sharing.share', $dmsPermissions, true)
    || in_array($roleKey, array('employee', 'dms_hr', 'dms_manager', 'approver'), true);
$shareHelp = $isAdmin || in_array($roleKey, array('dms_hr', 'dms_manager'), true) || $roleKey === 'dms_admin'
    ? 'Manage permitted internal shares, access levels, and link expiry.'
    : 'Share your documents with HR, a manager, or an owner. Sharing to another employee is not allowed.';
$pageData = isset($governance_page_data) && is_array($governance_page_data) ? $governance_page_data : array();

// Prefer page/contextual shares that already carry document_id/doc_id. Demo
// shares are used only when page data is empty (legacy path).
$shares = array();
if (isset($pageData['shares']) && is_array($pageData['shares']) && !empty($pageData['shares'])) {
    $shares = $pageData['shares'];
} elseif (isset($demo['shares']) && is_array($demo['shares']) && !empty($demo['shares'])) {
    $shares = $demo['shares'];
}
$shares = $dmsUi->normalizeShareRows(
    $shares,
    (int) ($dmsContext['user_id'] ?? 0),
    (string) ($dmsContext['email'] ?? '')
);

$incoming = array();
$outgoing = array();
$expiring = 0;
foreach ($shares as $s) {
    $isIncoming = (!empty($s['shared_with_me']))
        || (isset($s['direction']) && $s['direction'] === 'in');
    if ($isIncoming) {
        $incoming[] = $s;
    } else {
        $outgoing[] = $s;
    }
    $status = strtolower((string) ($s['status'] ?? ''));
    if ($status === 'expiring') {
        $expiring++;
    }
}
$defaultShareTab = empty($incoming) && !empty($outgoing) ? 'outgoing' : 'incoming';

/**
 * @param array<string,mixed> $share
 * @return string
 */
$shareExpiryDateValue = function (array $share) {
    $raw = trim((string) (($share['expires_at'] ?? '') ?: ($share['expiry'] ?? '')));
    if ($raw === '' || strcasecmp($raw, 'No expiry') === 0) {
        return '';
    }
    $ts = strtotime($raw);
    return $ts ? date('Y-m-d', $ts) : '';
};
?>
<section class="dms-page" data-dms-page="shared-documents">
<?= $dmsUi->pageHeader(
    'Collaboration',
    'Shared Documents',
    $shareHelp,
    $canShare ? '<button type="button" class="dms-btn dms-btn-primary" data-dms-modal-open="share">Share document</button>' : ''
); ?>

<div class="dms-kpi-grid" style="grid-template-columns:repeat(3,1fr);">
    <div class="dms-kpi-card dms-kpi-card--info">
        <div class="dms-kpi-card-label">Shared with me</div>
        <div class="dms-kpi-card-value"><?= $dmsUi->escape((string) count($incoming)); ?></div>
    </div>
    <div class="dms-kpi-card dms-kpi-card--primary">
        <div class="dms-kpi-card-label">Shared by me</div>
        <div class="dms-kpi-card-value"><?= $dmsUi->escape((string) count($outgoing)); ?></div>
    </div>
    <div class="dms-kpi-card dms-kpi-card--warning">
        <div class="dms-kpi-card-label">Expiring links</div>
        <div class="dms-kpi-card-value"><?= $dmsUi->escape((string) $expiring); ?></div>
    </div>
</div>

<div class="dms-tabs" role="tablist">
    <button type="button" class="dms-tab<?= $defaultShareTab === 'incoming' ? ' is-active' : ''; ?>" data-dms-tab="incoming" role="tab">Shared with me (<?= count($incoming); ?>)</button>
    <button type="button" class="dms-tab<?= $defaultShareTab === 'outgoing' ? ' is-active' : ''; ?>" data-dms-tab="outgoing" role="tab">Shared by me (<?= count($outgoing); ?>)</button>
    <button type="button" class="dms-tab" data-dms-tab="all" role="tab">All shares</button>
</div>

<div class="dms-tab-panel<?= $defaultShareTab === 'incoming' ? ' is-active' : ''; ?>" data-dms-tab-panel="incoming">
    <div class="dms-section-card">
        <div class="dms-section-card-body is-flush">
            <div class="dms-table-wrap">
                <table class="dms-table dms-table-stack">
                    <thead>
                        <tr><th>Document</th><th>Shared by</th><th>Access</th><th>Expires</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($incoming as $share): ?>
                        <?php $docId = (int) ($share['doc_id'] ?? $share['document_id'] ?? 0); ?>
                        <tr data-dms-share-row data-doc-id="<?= $dmsUi->escape((string) $docId); ?>" data-share-id="<?= $dmsUi->escape((string) ($share['id'] ?? 0)); ?>">
                            <td data-label="Document"><strong><?= $dmsUi->escape($share['doc']); ?></strong></td>
                            <td data-label="Shared by"><?= $dmsUi->escape($share['by']); ?></td>
                            <td data-label="Access"><?= $dmsUi->escape($share['access']); ?></td>
                            <td data-label="Expires"><?= $dmsUi->escape($share['expiry']); ?></td>
                            <td data-label="Status"><?= $dmsUi->chip($share['status']); ?></td>
                            <td data-label="Actions">
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="preview" data-doc-id="<?= $dmsUi->escape((string) $docId); ?>">Open</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($incoming)): ?><tr><td colspan="6"><div class="dms-empty-state"><p class="dms-empty-state-text">No documents have been shared with you.</p></div></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="dms-tab-panel<?= $defaultShareTab === 'outgoing' ? ' is-active' : ''; ?>" data-dms-tab-panel="outgoing">
    <div class="dms-section-card">
        <div class="dms-section-card-body is-flush">
            <div class="dms-table-wrap">
                <table class="dms-table dms-table-stack">
                    <thead>
                        <tr><th>Document</th><th>Shared with</th><th>Access</th><th>Expires</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($outgoing as $share): ?>
                        <?php
                            $docId = (int) ($share['doc_id'] ?? $share['document_id'] ?? 0);
                            $shareWith = (string) (($share['shared_with_email'] ?? '') ?: ($share['with'] ?? ''));
                            $shareExpiry = $shareExpiryDateValue($share);
                            $sharePerm = (string) (($share['permission_level'] ?? '') ?: ($share['access'] ?? 'Viewer'));
                        ?>
                        <tr data-dms-share-row data-doc-id="<?= $dmsUi->escape((string) $docId); ?>" data-share-id="<?= $dmsUi->escape((string) ($share['id'] ?? 0)); ?>">
                            <td data-label="Document"><strong><?= $dmsUi->escape($share['doc']); ?></strong></td>
                            <td data-label="Shared with"><?= $dmsUi->escape($share['with']); ?></td>
                            <td data-label="Access"><?= $dmsUi->escape($share['access']); ?></td>
                            <td data-label="Expires"><?= $dmsUi->escape($share['expiry']); ?></td>
                            <td data-label="Status"><?= $dmsUi->chip($share['status']); ?></td>
                            <td data-label="Actions">
                                <?php if ($canShare): ?>
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost"
                                    data-dms-modal-open="share"
                                    data-doc-id="<?= $dmsUi->escape((string) $docId); ?>"
                                    data-share-id="<?= $dmsUi->escape((string) ($share['id'] ?? 0)); ?>"
                                    data-share-with="<?= $dmsUi->escape($shareWith); ?>"
                                    data-share-expiry="<?= $dmsUi->escape($shareExpiry); ?>"
                                    data-share-perm="<?= $dmsUi->escape($sharePerm); ?>"
                                    data-share-download="<?= !empty($share['allow_download']) ? '1' : '0'; ?>"
                                    data-share-reshare="<?= !empty($share['allow_reshare']) ? '1' : '0'; ?>"
                                >Edit</button>
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-danger" data-dms-action="revoke-share" data-share-id="<?= $dmsUi->escape((string) ($share['id'] ?? 0)); ?>">Revoke</button>
                                <?php else: ?>
                                <span class="dms-text-muted-sm">View only</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($outgoing)): ?><tr><td colspan="6"><div class="dms-empty-state"><p class="dms-empty-state-text">You have not shared any documents.</p></div></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="dms-tab-panel" data-dms-tab-panel="all">
    <div class="dms-section-card">
        <div class="dms-section-card-body is-flush">
            <div class="dms-table-wrap">
                <table class="dms-table dms-table-stack">
                    <thead>
                        <tr><th>Document</th><th>With</th><th>By</th><th>Access</th><th>Direction</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($shares as $share): ?>
                        <tr>
                            <td><?= $dmsUi->escape($share['doc']); ?></td>
                            <td><?= $dmsUi->escape($share['with']); ?></td>
                            <td><?= $dmsUi->escape($share['by']); ?></td>
                            <td><?= $dmsUi->escape($share['access']); ?></td>
                            <td><?= $dmsUi->chip($share['direction'] === 'in' ? 'Incoming' : 'Outgoing'); ?></td>
                            <td><?= $dmsUi->chip($share['status']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</section>
