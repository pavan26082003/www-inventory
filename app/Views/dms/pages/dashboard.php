<?php
$dmsUi = isset($dms_ui) && $dms_ui instanceof \App\Services\Dms\DmsUiDataService
    ? $dms_ui
    : new \App\Services\Dms\DmsUiDataService();
$demo = isset($demo) && is_array($demo) ? $demo : $dmsUi->emptyPageData();

$demo = isset($demo) && is_array($demo) ? $demo : array();
$docs = isset($demo['documents']) && is_array($demo['documents']) ? $demo['documents'] : array();
$stats = isset($demo['dashboard_stats']) && is_array($demo['dashboard_stats']) ? $demo['dashboard_stats'] : array();
$tasks = isset($demo['assigned_tasks']) && is_array($demo['assigned_tasks']) ? $demo['assigned_tasks'] : array();
$activity = isset($demo['activity_feed']) && is_array($demo['activity_feed']) ? $demo['activity_feed'] : array();
$context = isset($dms_context) && is_array($dms_context) ? $dms_context : array();
$permissions = isset($dms_permissions) && is_array($dms_permissions) ? $dms_permissions : array();
$role = strtolower((string) ($context['role_key'] ?? 'employee'));
$isAdmin = !empty($is_dms_admin) || !empty($context['is_admin']) || in_array('*', $permissions, true);
$can = function ($key) use ($permissions, $isAdmin) { return $isAdmin || in_array($key, $permissions, true); };

$roleCopy = array(
    'employee' => array('eyebrow' => 'My Workspace', 'title' => 'My DMS Dashboard', 'desc' => 'Documents assigned, uploaded, shared, approved, or awaiting action for your account.', 'docs' => 'My Related Documents'),
    'dms_hr' => array('eyebrow' => 'HR Workspace', 'title' => 'HR Document Dashboard', 'desc' => 'Manage HR and employee records, uploads, lifecycle actions, and document delivery.', 'docs' => 'HR & Employee Documents'),
    'dms_manager' => array('eyebrow' => 'Management', 'title' => 'Management Dashboard', 'desc' => 'Review approvals and manage document operations across the selected company and branch.', 'docs' => 'Managed Documents'),
    'auditor' => array('eyebrow' => 'Governance', 'title' => 'Audit Dashboard', 'desc' => 'Read-only access to tenant documents, versions, audit evidence, and reports.', 'docs' => 'Auditable Documents'),
);
$copy = $isAdmin
    ? array('eyebrow' => 'Organization', 'title' => 'DMS Administration Dashboard', 'desc' => 'Complete visibility and control across documents, workflows, governance, users, and settings.', 'docs' => 'Organization Documents')
    : ($roleCopy[$role] ?? $roleCopy['employee']);

$uploadButton = $can('dms.documents.upload')
    ? '<button type="button" class="dms-btn dms-btn-primary" data-dms-goto="upload-center">Upload Document</button>'
    : '';
$recentDocs = array_slice($docs, 0, 8);
$moduleCounts = array();
$statusCounts = array('Approved' => 0, 'Pending' => 0, 'Draft' => 0, 'Other' => 0);
$totalBytes = 0;
$toBytes = function ($value) {
    if (is_numeric($value)) { return (int) $value; }
    $value = trim((string) $value);
    if ($value === '') { return 0; }
    if (!preg_match('/([0-9.]+)\s*(B|KB|MB|GB|TB)?/i', $value, $m)) { return 0; }
    $number = (float) $m[1];
    $unit = strtoupper((string) ($m[2] ?? 'B'));
    $powers = array('B' => 0, 'KB' => 1, 'MB' => 2, 'GB' => 3, 'TB' => 4);
    return (int) round($number * pow(1024, (int) ($powers[$unit] ?? 0)));
};
foreach ($docs as $document) {
    $module = trim((string) ($document['module'] ?? $document['business_module'] ?? $document['department'] ?? 'General'));
    if ($module === '') { $module = 'General'; }
    $moduleCounts[$module] = (int) ($moduleCounts[$module] ?? 0) + 1;
    $status = strtolower(trim((string) ($document['status'] ?? '')));
    $approval = strtolower(trim((string) ($document['approval_status'] ?? '')));
    if (strpos($status, 'approv') !== false || $approval === 'approved' || strpos($status, 'publish') !== false || strpos($status, 'sign') !== false) {
        $statusCounts['Approved']++;
    } elseif (strpos($status, 'pending') !== false || strpos($status, 'review') !== false || strpos($approval, 'pending') !== false) {
        $statusCounts['Pending']++;
    } elseif ($status === 'draft' || $status === 'uploaded' || $status === '') {
        $statusCounts['Draft']++;
    } else {
        $statusCounts['Other']++;
    }
    $totalBytes += $toBytes($document['file_size'] ?? 0);
}
arsort($moduleCounts);
$maxModuleCount = !empty($moduleCounts) ? max($moduleCounts) : 1;
$formatStorage = function ($bytes) {
    $bytes = max(0, (int) $bytes);
    $units = array('B','KB','MB','GB','TB');
    $index = 0; $value = (float) $bytes;
    while ($value >= 1024 && $index < count($units) - 1) { $value /= 1024; $index++; }
    return ($index === 0 ? (string) (int) $value : number_format($value, 1)) . ' ' . $units[$index];
};
?>
<section class="dms-page" data-dms-page="dashboard">
<?= $dmsUi->pageHeader($copy['eyebrow'], $copy['title'], $copy['desc'], $uploadButton); ?>

<div class="dms-kpi-grid">
    <?= $dmsUi->kpiCard($copy['docs'], (string) ($stats['total'] ?? count($docs)), 'Visible in your current access scope', 'primary', 'document-library'); ?>
    <?php if ($can('dms.approvals.review') || $can('dms.approvals.approve') || $can('dms.esign.sign')): ?>
    <?= $dmsUi->kpiCard($role === 'dms_manager' || $isAdmin ? 'Pending Operations' : 'My Assigned Tasks', (string) ($stats['pending_tasks'] ?? count($tasks)), 'Approvals and signatures requiring action', 'warning', 'approvals'); ?>
    <?php endif; ?>
    <?= $dmsUi->kpiCard('Approved', (string) ($stats['approved'] ?? 0), 'Approved documents in this scope', 'success', 'document-library', array('status' => 'Approved')); ?>
    <?= $dmsUi->kpiCard('Confidential', (string) ($stats['confidential'] ?? 0), 'Unlock vault — then open Confidential Vault module', 'info', '', array(), 'confidential'); ?>
    <?= $dmsUi->kpiCard('Active Shares', (string) ($stats['shared'] ?? 0), 'Shares connected to visible documents', 'info', 'shared-documents'); ?>
    <?php if ($role === 'dms_hr'): ?>
    <?= $dmsUi->kpiCard('Employee Documents', (string) ($stats['employee_documents'] ?? 0), 'HR and employee document records', 'primary', 'document-library'); ?>
    <?php elseif ($isAdmin || $role === 'dms_manager'): ?>
    <?= $dmsUi->kpiCard('Company Documents', (string) ($stats['company_documents'] ?? 0), 'Company-wide records in this tenant', 'primary', 'document-library'); ?>
    <?php endif; ?>
</div>

<style>
[data-dms-page="dashboard"] .dms-dashboard-insights{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(300px,.8fr);gap:16px;margin:16px 0}
[data-dms-page="dashboard"] .dms-dashboard-metric-row{display:grid;grid-template-columns:minmax(120px,1fr) minmax(100px,2fr) 42px;align-items:center;gap:12px;padding:9px 0;border-bottom:1px solid var(--dms-border-soft)}
[data-dms-page="dashboard"] .dms-dashboard-metric-row:last-child{border-bottom:0}
[data-dms-page="dashboard"] .dms-dashboard-bar{height:7px;border-radius:999px;background:var(--dms-surface-soft);overflow:hidden}
[data-dms-page="dashboard"] .dms-dashboard-bar>span{display:block;height:100%;border-radius:inherit;background:var(--dms-primary);min-width:3px}
[data-dms-page="dashboard"] .dms-dashboard-summary{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
[data-dms-page="dashboard"] .dms-dashboard-summary-item{padding:12px;border:1px solid var(--dms-border-soft);border-radius:8px;background:var(--dms-surface-soft)}
[data-dms-page="dashboard"] .dms-dashboard-summary-value{font-size:22px;font-weight:700;line-height:1.1;color:var(--dms-text)}
[data-dms-page="dashboard"] .dms-dashboard-summary-label{margin-top:5px;font-size:11px;color:var(--dms-text-muted)}
[data-dms-page="dashboard"] .dms-dashboard-progress{width:100%;height:7px;border:0;border-radius:999px;overflow:hidden;background:var(--dms-surface-soft);appearance:none}
[data-dms-page="dashboard"] .dms-dashboard-progress::-webkit-progress-bar{background:var(--dms-surface-soft);border-radius:999px}
[data-dms-page="dashboard"] .dms-dashboard-progress::-webkit-progress-value{background:var(--dms-primary);border-radius:999px}
[data-dms-page="dashboard"] .dms-dashboard-progress::-moz-progress-bar{background:var(--dms-primary);border-radius:999px}
[data-dms-page="dashboard"] .dms-dashboard-count{text-align:right}
[data-dms-page="dashboard"] .dms-dashboard-task{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px solid var(--dms-border-soft)}
[data-dms-page="dashboard"] .dms-dashboard-task-title{font-size:13px}
[data-dms-page="dashboard"] .dms-dashboard-activity{margin-top:16px}
[data-dms-page="dashboard"] .dms-dashboard-activity-body{max-height:280px;overflow-y:auto;overscroll-behavior:contain}
[data-dms-page="dashboard"] .dms-dashboard-event{padding:9px 0;border-bottom:1px solid var(--dms-border-soft);font-size:12px}
@media(max-width:980px){[data-dms-page="dashboard"] .dms-dashboard-insights{grid-template-columns:1fr}}
</style>

<div class="dms-dashboard-insights">
    <div class="dms-section-card">
        <div class="dms-section-card-head">
            <div><h3 class="dms-section-card-title">Documents by Module</h3><p class="dms-section-card-desc">Real documents visible in your current company, branch, role and share scope.</p></div>
            <span class="dms-text-muted-sm"><?= $dmsUi->escape((string) count($moduleCounts)); ?> modules</span>
        </div>
        <div class="dms-section-card-body">
            <?php if (empty($moduleCounts)): ?>
                <div class="dms-empty-state"><div class="dms-empty-state-title">No visible documents</div><p class="dms-empty-state-text">Upload, receive or link a document to begin dashboard analysis.</p></div>
            <?php else: foreach (array_slice($moduleCounts, 0, 8, true) as $moduleName => $moduleCount): ?>
                <div class="dms-dashboard-metric-row">
                    <strong><?= $dmsUi->escape((string) $moduleName); ?></strong>
                    <progress class="dms-dashboard-progress" max="<?= $dmsUi->escape((string) max(1, $maxModuleCount)); ?>" value="<?= $dmsUi->escape((string) $moduleCount); ?>"></progress>
                    <span class="dms-text-muted-sm dms-dashboard-count"><?= $dmsUi->escape((string) $moduleCount); ?></span>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>

    <div class="dms-section-card">
        <div class="dms-section-card-head"><div><h3 class="dms-section-card-title">Workspace Snapshot</h3><p class="dms-section-card-desc">Current permission-scoped operational state.</p></div></div>
        <div class="dms-section-card-body">
            <div class="dms-dashboard-summary">
                <?php foreach ($statusCounts as $summaryLabel => $summaryValue): ?>
                <div class="dms-dashboard-summary-item"><div class="dms-dashboard-summary-value"><?= $dmsUi->escape((string) $summaryValue); ?></div><div class="dms-dashboard-summary-label"><?= $dmsUi->escape((string) $summaryLabel); ?></div></div>
                <?php endforeach; ?>
                <div class="dms-dashboard-summary-item"><div class="dms-dashboard-summary-value"><?= $dmsUi->escape($formatStorage($totalBytes)); ?></div><div class="dms-dashboard-summary-label">Visible file storage</div></div>
                <div class="dms-dashboard-summary-item"><div class="dms-dashboard-summary-value"><?= $dmsUi->escape((string) count($tasks)); ?></div><div class="dms-dashboard-summary-label">Open assigned actions</div></div>
            </div>
        </div>
    </div>
</div>

<div class="dms-grid-2">
    <div class="dms-section-card">
        <div class="dms-section-card-head">
            <div>
                <h3 class="dms-section-card-title">Recent <?= $dmsUi->escape($copy['docs']); ?></h3>
                <p class="dms-section-card-desc">Only documents permitted for your role and identity are shown.</p>
            </div>
            <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-goto="document-library">View all</button>
        </div>
        <div class="dms-section-card-body is-flush">
            <div class="dms-table-wrap">
                <table class="dms-table dms-table-stack">
                    <thead><tr><th>Document</th><th>Department</th><th>Status</th><th>Updated</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php if (empty($recentDocs)): ?>
                        <tr><td colspan="5" class="dms-empty-hint">No documents are currently linked, assigned, or shared with this account.</td></tr>
                    <?php else: foreach ($recentDocs as $doc): ?>
                        <tr data-dms-doc-row data-doc-id="<?= $dmsUi->escape((string) ($doc['id'] ?? '')); ?>">
                            <td data-label="Document"><strong><?= $dmsUi->escape((string) ($doc['title'] ?? 'Document')); ?></strong><br><span class="dms-text-muted-sm"><?= $dmsUi->escape((string) ($doc['document_no'] ?? '')); ?></span></td>
                            <td data-label="Department"><?= $dmsUi->escape((string) ($doc['department'] ?? '—')); ?></td>
                            <td data-label="Status"><?= $dmsUi->chip((string) ($doc['status'] ?? 'Uploaded')); ?></td>
                            <td data-label="Updated"><?= $dmsUi->escape((string) ($doc['updated_at'] ?? '')); ?></td>
                            <td data-label="Actions"><?= view('dms/components/role_document_actions', array('doc' => $doc, 'dms_permissions' => $permissions, 'dms_context' => $context, 'is_dms_admin' => $isAdmin, 'compact' => true)); ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if ($can('dms.approvals.review') || $can('dms.approvals.approve') || $can('dms.esign.sign')): ?>
    <div class="dms-section-card">
        <div class="dms-section-card-head">
            <div>
                <h3 class="dms-section-card-title"><?= $role === 'dms_manager' || $isAdmin ? 'Pending Approvals & Signatures' : 'My Assigned Actions'; ?></h3>
                <p class="dms-section-card-desc"><?= $dmsUi->escape((string) count($tasks)); ?> open tasks in your access scope</p>
            </div>
            <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-goto="approvals">Review queue</button>
        </div>
        <div class="dms-section-card-body is-scroll">
            <?php if (empty($tasks)): ?>
                <div class="dms-empty-state"><div class="dms-empty-state-title">All caught up</div><p class="dms-empty-state-text">No approval or signature task is assigned in this scope.</p></div>
            <?php else: foreach (array_slice($tasks, 0, 12) as $task): ?>
                <div class="dms-dashboard-task">
                    <div><strong class="dms-dashboard-task-title"><?= $dmsUi->escape((string) ($task['title'] ?? 'Document')); ?></strong><br><span class="dms-text-muted-sm"><?= $dmsUi->escape(ucfirst((string) ($task['kind'] ?? 'approval')) . ' · ' . (string) ($task['status'] ?? 'Pending')); ?></span></div>
                    <button type="button" class="dms-btn dms-btn-sm" data-dms-action="preview" data-doc-id="<?= $dmsUi->escape((string) ($task['document_id'] ?? 0)); ?>">Open</button>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="dms-section-card dms-dashboard-activity">
    <div class="dms-section-card-head">
        <div><h3 class="dms-section-card-title">Scoped Activity</h3><p class="dms-section-card-desc">Events connected only to documents visible in this workspace.</p></div>
    </div>
    <div class="dms-section-card-body is-scroll dms-dashboard-activity-body">
        <?php if (empty($activity)): ?>
            <div class="dms-empty-state"><div class="dms-empty-state-title">No related activity</div><p class="dms-empty-state-text">Document events will appear after you upload, receive, approve, sign, or share a record.</p></div>
        <?php else: foreach ($activity as $event): ?>
            <div class="dms-dashboard-event">
                <strong><?= $dmsUi->escape((string) ($event['user'] ?? 'DMS User')); ?></strong>
                — <?= $dmsUi->escape(str_replace('_', ' ', (string) ($event['action'] ?? 'updated'))); ?>:
                <?= $dmsUi->escape((string) ($event['description'] ?? 'Document activity')); ?>
                <div class="dms-text-muted-sm"><?= $dmsUi->escape((string) ($event['created_at'] ?? $event['time'] ?? '')); ?></div>
            </div>
        <?php endforeach; endif; ?>
    </div>
</div>
</section>
