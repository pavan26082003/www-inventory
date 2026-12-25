<?php
$dmsUi = isset($dms_ui) && $dms_ui instanceof \App\Services\Dms\DmsUiDataService
    ? $dms_ui
    : new \App\Services\Dms\DmsUiDataService();
$demo = isset($demo) && is_array($demo) ? $demo : $dmsUi->emptyPageData();
?>
<?php

$demo = isset($demo) && is_array($demo) ? $demo : array();
$docs = isset($demo['documents']) && is_array($demo['documents']) ? $demo['documents'] : array();
$context = isset($dms_context) && is_array($dms_context) ? $dms_context : array();
$permissions = isset($dms_permissions) && is_array($dms_permissions) ? $dms_permissions : array();
$role = strtolower((string) ($context['role_key'] ?? 'employee'));
$isAdmin = !empty($is_dms_admin) || !empty($context['is_admin']) || in_array('*', $permissions, true);
$can = function ($key) use ($permissions, $isAdmin) { return $isAdmin || in_array($key, $permissions, true); };

$copy = array(
    'employee' => array('eyebrow' => 'My Workspace', 'title' => 'My Related Documents', 'desc' => 'Search documents assigned, uploaded, shared, or explicitly linked to your verified account.'),
    'dms_hr' => array('eyebrow' => 'HR Workspace', 'title' => 'HR & Employee Document Library', 'desc' => 'Manage HR records and employee documents for the selected company and branch.'),
    'dms_manager' => array('eyebrow' => 'Management', 'title' => 'Managed Document Library', 'desc' => 'Review and manage all tenant documents, approvals, versions, and lifecycle operations.'),
    'auditor' => array('eyebrow' => 'Governance', 'title' => 'Audit Document Library', 'desc' => 'Read-only document and evidence access for the selected tenant.'),
);
$pageCopy = $isAdmin
    ? array('eyebrow' => 'Administration', 'title' => 'Organization Document Library', 'desc' => 'Complete tenant document control with workflow, lifecycle, retention, and governance actions.')
    : ($copy[$role] ?? $copy['employee']);

$headerActions = array();
if ($can('dms.documents.upload')) {
    $headerActions[] = '<button type="button" class="dms-btn dms-btn-primary" data-dms-goto="upload-center">Upload Document</button>';
}
if ($can('dms.reports.export')) {
    $headerActions[] = '<button type="button" class="dms-btn dms-btn-ghost" data-dms-action="export-documents">Export</button>';
}

$departments = array();
$types = array();
$folders = array();
foreach ($docs as $doc) {
    foreach (array('department' => &$departments, 'type' => &$types, 'folder' => &$folders) as $field => &$target) {
        $value = trim((string) ($doc[$field] ?? ''));
        if ($value !== '') { $target[$value] = true; }
    }
    unset($target);
}
ksort($departments); ksort($types); ksort($folders);
?>
<section class="dms-page" data-dms-page="document-library">
<?= $dmsUi->pageHeader($pageCopy['eyebrow'], $pageCopy['title'], $pageCopy['desc'], implode(' ', $headerActions)); ?>

<div class="dms-section-card">
    <div class="dms-section-card-body">
        <div style="display:grid;grid-template-columns:minmax(220px,2fr) repeat(4,minmax(140px,1fr)) auto;gap:8px;align-items:center;">
            <input type="search" class="dms-input" placeholder="Search permitted documents" data-dms-filter-search>
            <select class="dms-select" data-dms-filter="department">
                <option value="">All departments</option>
                <?php foreach (array_keys($departments) as $value): ?><option><?= $dmsUi->escape($value); ?></option><?php endforeach; ?>
            </select>
            <select class="dms-select" data-dms-filter="status">
                <option value="">All statuses</option>
                <option>Draft</option><option>Uploaded</option><option>Submitted</option><option>Under Review</option><option>Approved</option><option>Rejected</option><option>Archived</option>
            </select>
            <select class="dms-select" data-dms-filter="type">
                <option value="">All types</option>
                <?php foreach (array_keys($types) as $value): ?><option><?= $dmsUi->escape($value); ?></option><?php endforeach; ?>
            </select>
            <select class="dms-select" data-dms-filter="folder">
                <option value="">All folders</option>
                <?php foreach (array_keys($folders) as $value): ?><option><?= $dmsUi->escape($value); ?></option><?php endforeach; ?>
            </select>
            <button type="button" class="dms-btn dms-btn-ghost" data-dms-filter-reset>Reset</button>
        </div>
    </div>
</div>

<div class="dms-section-card" style="margin-top:14px;">
    <div class="dms-section-card-head">
        <div>
            <h3 class="dms-section-card-title"><?= $dmsUi->escape($pageCopy['title']); ?></h3>
            <p class="dms-section-card-desc"><?= $dmsUi->escape((string) count($docs)); ?> records available under the current role, company, branch, and identity scope.</p>
        </div>
        <?php if ($can('dms.documents.manage') || $can('dms.retention.archive')): ?>
        <div class="dms-table-actions">
            <?php if ($can('dms.documents.download')): ?><button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-bulk-action="download">Download selected</button><?php endif; ?>
            <?php if ($can('dms.retention.archive')): ?><button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-bulk-action="archive">Archive selected</button><?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    <div class="dms-section-card-body is-flush">
        <div class="dms-table-wrap dms-doc-library-table">
            <div class="dms-table-scroll" data-dms-table-scroll>
            <table class="dms-table" data-dms-table="documents">
                <thead>
                    <tr>
                        <?php if ($can('dms.documents.manage') || $can('dms.retention.archive')): ?><th style="width:40px;"><input type="checkbox" data-dms-select-all aria-label="Select all"></th><?php endif; ?>
                        <th>Document No.</th>
                        <th>Title</th>
                        <th>Type / Category</th>
                        <th>Department</th>
                        <th>Owner</th>
                        <th>Status</th>
                        <th>Version</th>
                        <th>Updated</th>
                        <th class="dms-col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($docs)): ?>
                    <tr><td colspan="10" class="dms-empty-hint">No document is linked, assigned, shared, or permitted for this account.</td></tr>
                <?php else: foreach ($docs as $doc):
                    $docId = (int) ($doc['db_id'] ?? $doc['id'] ?? 0);
                    $searchText = strtolower(implode(' ', array(
                        (string) ($doc['document_no'] ?? ''), (string) ($doc['title'] ?? ''),
                        (string) ($doc['type'] ?? ''), (string) ($doc['category'] ?? ''),
                        (string) ($doc['department'] ?? ''), (string) ($doc['owner'] ?? ''),
                        (string) ($doc['status'] ?? ''), (string) ($doc['folder'] ?? '')
                    )));
                ?>
                    <tr data-dms-doc-row data-doc-id="<?= $dmsUi->escape((string) $docId); ?>"
                        data-title="<?= $dmsUi->escape($searchText); ?>"
                        data-department="<?= $dmsUi->escape((string) ($doc['department'] ?? '')); ?>"
                        data-status="<?= $dmsUi->escape((string) ($doc['status'] ?? '')); ?>"
                        data-type="<?= $dmsUi->escape((string) ($doc['type'] ?? '')); ?>"
                        data-folder="<?= $dmsUi->escape((string) ($doc['folder'] ?? '')); ?>">
                        <?php if ($can('dms.documents.manage') || $can('dms.retention.archive')): ?><td data-label="Select"><input type="checkbox" data-dms-select-row value="<?= $dmsUi->escape((string) $docId); ?>"></td><?php endif; ?>
                        <td data-label="Document No."><span class="dms-doc-title"><?= $dmsUi->escape((string) ($doc['document_no'] ?? '—')); ?></span></td>
                        <td data-label="Title">
                            <span class="dms-doc-title"><?= $dmsUi->escape((string) ($doc['title'] ?? 'Document')); ?></span>
                            <span class="dms-doc-sub"><?= $dmsUi->escape((string) ($doc['document_scope_label'] ?? $doc['business_scope'] ?? '')); ?></span>
                        </td>
                        <td data-label="Type / Category">
                            <?= $dmsUi->escape((string) ($doc['type'] ?? 'Document')); ?>
                            <span class="dms-doc-sub"><?= $dmsUi->escape((string) ($doc['category'] ?? '—')); ?></span>
                        </td>
                        <td data-label="Department"><?= $dmsUi->escape((string) ($doc['department'] ?? '—')); ?></td>
                        <td data-label="Owner"><?= $dmsUi->escape((string) ($doc['owner'] ?? '—')); ?></td>
                        <td data-label="Status">
                            <?= $dmsUi->chip((string) ($doc['status'] ?? 'Uploaded')); ?>
                            <span class="dms-doc-sub"><?= $dmsUi->escape((string) ($doc['security_level_label'] ?? $doc['confidentiality'] ?? 'Internal')); ?></span>
                        </td>
                        <td data-label="Version"><strong><?= $dmsUi->escape((string) ($doc['version'] ?? '1.0')); ?></strong></td>
                        <td data-label="Updated"><span class="dms-doc-sub" style="margin:0;"><?= $dmsUi->escape((string) ($doc['updated_at'] ?? '')); ?></span></td>
                        <td class="dms-col-actions" data-label="Actions"><?= view('dms/components/role_document_actions', array('doc' => $doc, 'dms_permissions' => $permissions, 'dms_context' => $context, 'is_dms_admin' => $isAdmin)); ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
            </div>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 16px;border-top:1px solid var(--dms-border-soft);font-size:12px;">
            <span>Showing <?= $dmsUi->escape((string) count($docs)); ?> permitted document<?= count($docs) === 1 ? '' : 's'; ?></span>
            <span class="dms-text-muted-sm">Actions are controlled by the DMS role permission matrix.</span>
        </div>
    </div>
</div>
</section>
