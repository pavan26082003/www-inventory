<?php
$dmsUi = isset($dms_ui) && $dms_ui instanceof \App\Services\Dms\DmsUiDataService
    ? $dms_ui
    : new \App\Services\Dms\DmsUiDataService();
$demo = isset($demo) && is_array($demo) ? $demo : $dmsUi->emptyPageData();
?>
<?php   ?>

<?php

$pageData = isset($governance_page_data) && is_array($governance_page_data) ? $governance_page_data : array();
// $demo is already permission-scoped and normalized by DmsUiDataService.
// Raw governance payloads are retained only as a last-resort fallback.
if (empty($demo['documents']) && isset($pageData['documents']) && is_array($pageData['documents'])) {
    $demo['documents'] = $dmsUi->normalizeDocumentRows($pageData['documents']);
}
if (empty($demo['categories']) && isset($pageData['retention_rules']) && is_array($pageData['retention_rules'])) {
    $demo['categories'] = $pageData['retention_rules'];
}
$expiryView = $dmsUi->expiryRetentionView($demo, 60);

$expiringSoon = $expiryView['expiringSoon'];

$expired = $expiryView['expired'];

$documents = isset($expiryView['documents']) ? $expiryView['documents'] : $expiryView['withExpiry'];

$withExpiry = $expiryView['withExpiry'];

$categories = $expiryView['categories'];

$noExpiry = (int) $expiryView['noExpiryCount'];

?>

<section class="dms-page" data-dms-page="expiry-retention">

<?= $dmsUi->pageHeader('Governance', 'Expiry & Retention', 'Monitor document lifecycles, retention policies, and upcoming expirations.', '<button type="button" class="dms-btn dms-btn-ghost" data-dms-export data-dms-export-filename="expiry-report.csv">Export report</button>'); ?>



<div class="dms-kpi-grid" style="grid-template-columns:repeat(4,1fr);">

    <div class="dms-kpi-card dms-kpi-card--warning">

        <div class="dms-kpi-card-label">Expiring soon</div>

        <div class="dms-kpi-card-value"><?= $dmsUi->escape((string) count($expiringSoon)); ?></div>

        <div class="dms-kpi-card-delta">Within 60 days</div>

    </div>

    <div class="dms-kpi-card dms-kpi-card--danger">

        <div class="dms-kpi-card-label">Expired</div>

        <div class="dms-kpi-card-value"><?= $dmsUi->escape((string) count($expired)); ?></div>

    </div>

    <div class="dms-kpi-card">

        <div class="dms-kpi-card-label">No expiry set</div>

        <div class="dms-kpi-card-value"><?= $dmsUi->escape((string) $noExpiry); ?></div>

    </div>

    <div class="dms-kpi-card dms-kpi-card--info">

        <div class="dms-kpi-card-label">Retention policies</div>

        <div class="dms-kpi-card-value"><?= $dmsUi->escape((string) count($categories)); ?></div>

    </div>

</div>



<div class="dms-section-card">

    <div class="dms-filter-bar">

        <select class="dms-select" data-dms-filter="window">

            <option value="">All windows</option>

            <option value="30">Next 30 days</option>

            <option value="60">Next 60 days</option>

            <option value="90">Next 90 days</option>

            <option value="365">Next 12 months</option>

        </select>

        <select class="dms-select" data-dms-filter="department">

            <option value="">All departments</option>

            <?php foreach ($demo['departments'] as $dept): ?>

            <option value="<?= $dmsUi->escape($dept); ?>"><?= $dmsUi->escape($dept); ?></option>

            <?php endforeach; ?>

        </select>

        <select class="dms-select" data-dms-filter="status">

            <option value="">All statuses</option>

            <option value="Expiring Soon">Expiring Soon</option>

            <option value="Expired">Expired</option>

            <option value="Active">Active</option>

            <option value="No Expiry">No Expiry Set</option>

        </select>

        <input type="search" class="dms-input" placeholder="Search…" data-dms-filter="search">

        <button type="button" class="dms-btn dms-btn-ghost" data-dms-filter="reset">Reset</button>

    </div>

    <div class="dms-section-card-body is-flush">

        <div class="dms-table-wrap">

            <table class="dms-table dms-table-stack" data-dms-table="documents">

                <thead>

                    <tr>

                        <th>Document</th>

                        <th>Department</th>

                        <th>Category</th>

                        <th>Expiry date</th>

                        <th>Retention</th>

                        <th>Legal hold</th>

                        <th>Status</th>

                        <th>Actions</th>

                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($documents as $doc):

                        $expiryStatus = (string) ($doc['expiry_status'] ?? $dmsUi->documentExpiryStatus($doc, 60));

                        $daysUntil = $dmsUi->documentDaysUntilExpiry($doc);

                        $daysAttr = $daysUntil === null ? '' : (string) $daysUntil;
                        $expiryDate = trim((string) ($doc['expiry_date'] ?? ''));
                        $retentionStatus = trim((string) ($doc['retention_status'] ?? ''));
                        $displayStatus = $retentionStatus !== '' ? $retentionStatus : $expiryStatus;

                    ?>

                    <tr data-dms-doc-row data-doc-id="<?= $dmsUi->escape($doc['id']); ?>"

                        data-title="<?= $dmsUi->escape($doc['title']); ?>"

                        data-department="<?= $dmsUi->escape($doc['department']); ?>"

                        data-status="<?= $dmsUi->escape($expiryStatus); ?>"

                        data-expiry-days="<?= $dmsUi->escape($daysAttr); ?>"

                        data-expiry-date="<?= $dmsUi->escape($expiryDate); ?>">

                        <td data-label="Document">

                            <strong><?= $dmsUi->escape($doc['title']); ?></strong><br>

                            <span style="font-size:11px;color:var(--dms-text-muted);"><?= $dmsUi->escape($doc['document_no']); ?></span>

                        </td>

                        <td data-label="Department"><?= $dmsUi->escape($doc['department']); ?></td>

                        <td data-label="Category"><?= $dmsUi->escape($doc['category']); ?></td>

                        <td data-label="Expiry"><?= $dmsUi->escape($expiryDate !== '' ? $expiryDate : '—'); ?></td>

                        <td data-label="Retention">
                            <?= $dmsUi->escape($dmsUi->expiryRetentionLabel($categories, $doc)); ?><br>
                            <span style="font-size:11px;color:var(--dms-text-muted);">Due: <?= $dmsUi->escape($doc['retention_due_date'] ?? $doc['expiry_date'] ?? '—'); ?></span>
                        </td>

                        <td data-label="Legal hold"><?= !empty($doc['legal_hold_flag']) || (($doc['retention_status'] ?? '') === 'legal_hold') ? $dmsUi->chip('Legal Hold') : $dmsUi->chip('Clear'); ?></td>

                        <td data-label="Status"><?= $dmsUi->chip($displayStatus); ?></td>

                        <td data-label="Actions">

                            <div class="dms-table-actions">
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="preview" data-doc-id="<?= $dmsUi->escape($doc['id']); ?>">Review</button>
                                <button type="button" class="dms-btn dms-btn-sm" data-dms-doc-action="apply_retention_rule" data-doc-id="<?= $dmsUi->escape($doc['id']); ?>">Apply Rule</button>
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-doc-action="legal_hold" data-doc-id="<?= $dmsUi->escape($doc['id']); ?>">Legal Hold</button>
                                <?php if ($expiryDate !== ''): ?>
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-doc-action="renew" data-doc-id="<?= $dmsUi->escape($doc['id']); ?>">Renew</button>
                                <?php else: ?>
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-action="edit-metadata" data-doc-id="<?= $dmsUi->escape($doc['id']); ?>">Set Expiry</button>
                                <?php endif; ?>
                                <button type="button" class="dms-btn dms-btn-sm" data-dms-doc-action="archive" data-doc-id="<?= $dmsUi->escape($doc['id']); ?>">Archive</button>
                                <button type="button" class="dms-btn dms-btn-sm dms-btn-danger" data-dms-doc-action="request_disposal" data-doc-id="<?= $dmsUi->escape($doc['id']); ?>">Disposal</button>
                            </div>

                        </td>

                    </tr>

                    <?php endforeach; ?>

                    <?php if (empty($documents)): ?>

                    <tr data-dms-table-empty><td colspan="8"><div class="dms-empty-state"><p class="dms-empty-state-text">No active documents are available for expiry and retention review.</p></div></td></tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>



<div class="dms-section-card">

    <div class="dms-section-card-head">

        <h3 class="dms-section-card-title">Category retention rules</h3>

    </div>

    <div class="dms-section-card-body is-flush">

        <div class="dms-table-wrap">

            <table class="dms-table dms-table-stack">

                <thead><tr><th>Category</th><th>Department</th><th>Retention</th><th>Approval required</th></tr></thead>

                <tbody>

                    <?php foreach ($categories as $cat): ?>

                    <tr>

                        <td><?= $dmsUi->escape($cat['name']); ?></td>

                        <td><?= $dmsUi->escape($cat['dept']); ?></td>

                        <td><?= $dmsUi->escape($cat['retention']); ?></td>

                        <td><?= !empty($cat['approval']) ? 'Yes' : 'No'; ?></td>

                    </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</section>

