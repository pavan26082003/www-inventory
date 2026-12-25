<?php
$dmsUi = isset($dms_ui) && $dms_ui instanceof \App\Services\Dms\DmsUiDataService
    ? $dms_ui
    : new \App\Services\Dms\DmsUiDataService();
?>
<?php
$doc = isset($doc) && is_array($doc) ? $doc : array();
$permissions = isset($dms_permissions) && is_array($dms_permissions) ? $dms_permissions : array();
$context = isset($dms_context) && is_array($dms_context) ? $dms_context : array();
$isAdmin = !empty($is_dms_admin) || !empty($context['is_admin']) || in_array('*', $permissions, true);
$compact = !empty($compact);
$docId = (int) ($doc['db_id'] ?? $doc['id'] ?? 0);
$can = function ($key) use ($permissions, $isAdmin) {
    return $isAdmin || in_array($key, $permissions, true);
};
// Per-document capabilities (Viewer share → no download/edit) override global role keys.
$canDownloadDoc = array_key_exists('can_download', $doc) ? !empty($doc['can_download']) : $can('dms.documents.download');
$canEditDoc = array_key_exists('can_edit', $doc) ? !empty($doc['can_edit']) : ($can('dms.documents.edit') || $can('dms.documents.manage'));
$canShareDoc = array_key_exists('can_share', $doc) ? !empty($doc['can_share']) : $can('dms.sharing.share');
$canVersionDoc = array_key_exists('can_upload_version', $doc) ? !empty($doc['can_upload_version']) : ($can('dms.versions.checkin') || $can('dms.documents.manage'));
$canDeleteDoc = array_key_exists('can_delete', $doc) ? !empty($doc['can_delete']) : ($can('dms.documents.manage') || $can('dms.retention.dispose') || $can('dms.documents.delete'));
$canApproveDoc = array_key_exists('can_approve', $doc)
    ? !empty($doc['can_approve'])
    : ($can('dms.approvals.approve') || $can('dms.approvals.manage') || $canEditDoc || $can('dms.documents.manage'));
$canSignDoc = array_key_exists('can_sign', $doc)
    ? !empty($doc['can_sign'])
    : ($can('dms.esign.send') && $canEditDoc);
$canArchiveDoc = array_key_exists('can_archive', $doc)
    ? !empty($doc['can_archive'])
    : ($can('dms.retention.archive') || $can('dms.documents.manage'));
$canVaultDoc = $can('dms.vault.manage') || $can('dms.documents.manage') || $canEditDoc || $isAdmin;
// Show lifecycle actions whenever the actor can edit/manage the row (matches library JS).
if ($canEditDoc) {
    $canDeleteDoc = true;
    $canApproveDoc = true;
    $canVaultDoc = true;
    $canArchiveDoc = true;
}
$security = strtolower(trim((string) ($doc['security_level'] ?? $doc['confidentiality'] ?? '')));
$scope = strtolower(trim((string) ($doc['document_scope'] ?? '')));
$inVault = !empty($doc['in_confidential_vault'])
    || $security === 'confidential'
    || $security === 'restricted'
    || $scope === 'confidential';
$status = strtolower(trim((string) ($doc['status'] ?? '')));
$alreadyApproved = in_array($status, array('approved', 'published', 'active'), true);
?>
<div class="dms-table-actions" style="gap:6px;flex-wrap:wrap;align-items:center;">
    <?php if ($can('dms.documents.preview') || $can('dms.documents.view')): ?>
    <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-action="preview" data-doc-id="<?= $dmsUi->escape((string) $docId); ?>">Open</button>
    <?php endif; ?>

    <?php if ($canDownloadDoc): ?>
    <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="download" data-doc-id="<?= $dmsUi->escape((string) $docId); ?>">Download</button>
    <?php endif; ?>

    <?php if ($canEditDoc): ?>
    <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="edit-metadata" data-doc-id="<?= $dmsUi->escape((string) $docId); ?>">Edit</button>
    <?php endif; ?>

    <?php if ($canShareDoc): ?>
    <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="share" data-doc-id="<?= $dmsUi->escape((string) $docId); ?>">Share</button>
    <?php endif; ?>

    <?php if ($canApproveDoc && !$alreadyApproved): ?>
    <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="send-approval" data-doc-id="<?= $dmsUi->escape((string) $docId); ?>">Approve</button>
    <?php endif; ?>

    <?php if ($canVaultDoc && !$inVault): ?>
    <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="add-to-vault" data-doc-id="<?= $dmsUi->escape((string) $docId); ?>">Add to Vault</button>
    <?php endif; ?>

    <?php if ($canVersionDoc): ?>
    <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="new-version" data-doc-id="<?= $dmsUi->escape((string) $docId); ?>">New Version</button>
    <?php endif; ?>

    <?php if ($can('dms.versions.view') || $canEditDoc || $isAdmin): ?>
    <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="versions" data-doc-id="<?= $dmsUi->escape((string) $docId); ?>">History</button>
    <?php endif; ?>

    <?php if ($canSignDoc): ?>
    <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="request-sign" data-doc-id="<?= $dmsUi->escape((string) $docId); ?>">Send for Sign</button>
    <?php endif; ?>

    <?php if ($canArchiveDoc): ?>
    <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="archive" data-doc-id="<?= $dmsUi->escape((string) $docId); ?>">Archive</button>
    <?php endif; ?>

    <?php if (!empty($doc['is_checked_out']) && $canVersionDoc): ?>
    <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-action="checkin" data-doc-id="<?= $dmsUi->escape((string) $docId); ?>">Check In</button>
    <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="cancel-checkout" data-doc-id="<?= $dmsUi->escape((string) $docId); ?>">Cancel Checkout</button>
    <?php elseif (empty($doc['is_checked_out']) && ($can('dms.versions.checkout') || $canEditDoc)): ?>
    <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="checkout" data-doc-id="<?= $dmsUi->escape((string) $docId); ?>">Check Out</button>
    <?php endif; ?>

    <?php if ($canDeleteDoc): ?>
    <button type="button" class="dms-btn dms-btn-sm dms-btn-danger" data-dms-action="trash" data-doc-id="<?= $dmsUi->escape((string) $docId); ?>">Delete</button>
    <?php endif; ?>
</div>
