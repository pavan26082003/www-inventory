<?php
$dmsUi = isset($dms_ui) && $dms_ui instanceof \App\Services\Dms\DmsUiDataService
    ? $dms_ui
    : new \App\Services\Dms\DmsUiDataService();
$demo = isset($demo) && is_array($demo) ? $demo : $dmsUi->emptyPageData();
?>
<?php   ?>
<?php
$reports = isset($reportCatalog) && is_array($reportCatalog) && !empty($reportCatalog)
    ? $reportCatalog
    : (isset($reportPageData['report_catalog']) && is_array($reportPageData['report_catalog']) ? $reportPageData['report_catalog'] : ($demo['reports'] ?? array()));
if (empty($reports)) {
    $reports = array(array('id' => 'document_register', 'key' => 'document_register', 'name' => 'Document Register', 'group' => 'Workspace', 'desc' => 'Complete document register.', 'supported_formats' => array('csv', 'json', 'html')));
}
$selectedReport = !empty($reports) ? $reports[0] : array('id' => 'document_register', 'name' => 'Document Register', 'desc' => '');
if (!isset($initialReport) || !is_array($initialReport)) {
    $initialReport = array(
        'id' => (string) ($selectedReport['id'] ?? $selectedReport['key'] ?? 'document_register'),
        'name' => (string) ($selectedReport['name'] ?? 'Report'),
        'desc' => (string) ($selectedReport['desc'] ?? ''),
        'generated_at' => date('Y-m-d H:i'),
        'period' => 'All available records',
        'row_count' => count($demo['documents'] ?? array()),
        'chart' => array(),
        'rows' => array(),
        'columns' => array(),
    );
}
$stats = isset($reportPageData['stats']) && is_array($reportPageData['stats']) ? $reportPageData['stats'] : array();
$recentRuns = isset($reportPageData['recent_runs']) && is_array($reportPageData['recent_runs']) ? $reportPageData['recent_runs'] : array();
$exportHistory = isset($reportPageData['export_history']) && is_array($reportPageData['export_history']) ? $reportPageData['export_history'] : array();
$scheduledReports = isset($reportPageData['scheduled_reports']) && is_array($reportPageData['scheduled_reports']) ? $reportPageData['scheduled_reports'] : array();
$selectedId = (string) ($initialReport['id'] ?? $selectedReport['id'] ?? $selectedReport['key'] ?? 'document_register');
?>
<section class="dms-page" data-dms-page="reports" data-dms-selected-report="<?= $dmsUi->escape($selectedId); ?>">
<?= $dmsUi->pageHeader('Reports', 'Reports & Export Center', 'Production-ready reports for document register, compliance, workflow SLA, OCR, audit, sharing, retention, ERP attachments, versions, and ingestion.', '<button type="button" class="dms-btn dms-btn-primary" data-dms-schedule-report>Schedule report</button>'); ?>

<script>
window.DMS_REPORT_CATALOG = <?= json_encode(array_values($reports), JSON_UNESCAPED_SLASHES); ?>;
</script>

<?php
$reportStats = is_array($stats) ? $stats : array();
$reportStatusSummary = isset($reportStats['status_summary']) && is_array($reportStats['status_summary']) ? $reportStats['status_summary'] : array();
$reportModuleSummary = isset($reportStats['module_summary']) && is_array($reportStats['module_summary']) ? $reportStats['module_summary'] : array();
$reportValue = function ($key, $fallback = 0) use ($reportStats) {
    return isset($reportStats[$key]) ? (int) $reportStats[$key] : (int) $fallback;
};
$reportStatusValue = function ($label, $fallbackKey = null) use ($reportStatusSummary, $reportStats) {
    foreach ($reportStatusSummary as $row) {
        $rowLabel = strtolower(trim((string) ($row['label'] ?? $row['name'] ?? $row['status'] ?? '')));
        if ($rowLabel === strtolower($label)) {
            return (int) ($row['value'] ?? $row['count'] ?? 0);
        }
    }
    return $fallbackKey !== null && isset($reportStats[$fallbackKey]) ? (int) $reportStats[$fallbackKey] : 0;
};
$moduleChips = array();
foreach ($reportModuleSummary as $row) {
    $label = (string) ($row['label'] ?? $row['name'] ?? $row['module'] ?? 'Module');
    $value = (int) ($row['value'] ?? $row['count'] ?? 0);
    if ($label !== '' && $value > 0) {
        $moduleChips[] = array('label' => $label, 'value' => $value);
    }
}
if (empty($moduleChips)) {
    $fallbackModuleCounts = array();
    foreach (($demo['documents'] ?? array()) as $doc) {
        $module = (string) ($doc['module_name'] ?? $doc['source_module'] ?? 'Company');
        if ($module === '') { $module = 'Company'; }
        if (!isset($fallbackModuleCounts[$module])) { $fallbackModuleCounts[$module] = 0; }
        $fallbackModuleCounts[$module]++;
    }
    foreach ($fallbackModuleCounts as $module => $value) {
        $moduleChips[] = array('label' => $module, 'value' => (int) $value);
    }
}
$moduleChips = array_slice($moduleChips, 0, 8);
$archivedTrashCount = $reportValue('archived_documents') + $reportValue('trash_documents');
$summaryTiles = array(
    array('label' => 'Approved', 'value' => $reportStatusValue('Approved', 'approved_documents'), 'tone' => 'success', 'icon' => 'approved'),
    array('label' => 'Trash', 'value' => $reportStatusValue('Trash', 'trash_documents'), 'tone' => 'danger', 'icon' => 'trash'),
    array('label' => 'In Review', 'value' => $reportStatusValue('In Review', 'in_review_documents'), 'tone' => 'warning', 'icon' => 'review'),
    array('label' => 'Archived', 'value' => $reportStatusValue('Archived', 'archived_documents'), 'tone' => 'info', 'icon' => 'archive'),
    array('label' => 'Signed', 'value' => $reportStatusValue('Signed', 'signed_documents'), 'tone' => 'primary', 'icon' => 'signed'),
    array('label' => 'Signature Pending', 'value' => $reportStatusValue('Signature Pending', 'pending_signature'), 'tone' => 'warning', 'icon' => 'pen'),
);
$kpiCards = array(
    array('label' => 'Total Documents', 'value' => $reportValue('total_documents', count($demo['documents'] ?? array())), 'caption' => 'All documents in DMS', 'tone' => 'primary', 'icon' => 'documents'),
    array('label' => 'Active Documents', 'value' => $reportValue('active_documents'), 'caption' => 'Excluding trash', 'tone' => 'success', 'icon' => 'active'),
    array('label' => 'In Review', 'value' => $reportValue('in_review_documents'), 'caption' => 'Approval / metadata review', 'tone' => 'warning', 'icon' => 'review'),
    array('label' => 'Signed Documents', 'value' => $reportValue('signed_documents'), 'caption' => 'Completed e-sign', 'tone' => 'info', 'icon' => 'signed'),
    array('label' => 'Archived / Trash', 'value' => $archivedTrashCount, 'caption' => 'Governance cleanup', 'tone' => 'danger', 'icon' => 'trash'),
);
$dmsReportIcon = function ($icon) {
    $icons = array(
        'documents' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h7l4 4v14H7z"></path><path d="M14 3v5h5"></path><path d="M10 13h6"></path><path d="M10 17h4"></path></svg>',
        'active' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3h8l3 3v15H8z"></path><path d="M16 3v4h4"></path><path d="M9 12l2 2 4-5"></path></svg>',
        'review' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"></circle><path d="M12 7v5l3 2"></path></svg>',
        'signed' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20c4-7 7-7 9-4 2 3 4 3 7-1"></path><path d="M15 4l5 5"></path><path d="M14 10l-5 5-3 1 1-3 5-5z"></path></svg>',
        'trash' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16"></path><path d="M9 7V4h6v3"></path><path d="M7 7l1 14h8l1-14"></path><path d="M10 11v6"></path><path d="M14 11v6"></path></svg>',
        'approved' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"></circle><path d="M8.5 12.5l2.2 2.2 4.8-5.4"></path></svg>',
        'archive' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16v4H4z"></path><path d="M6 11v8h12v-8"></path><path d="M9 15h6"></path></svg>',
        'pen' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 4l5 5"></path><path d="M14 10l-7 7-3 1 1-3 7-7z"></path><path d="M5 20h14"></path></svg>',
        'exchange' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7h13l-3-3"></path><path d="M17 17H4l3 3"></path></svg>',
        'expiry' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"></circle><path d="M12 8v4l2.5 2"></path></svg>',
    );
    return $icons[$icon] ?? $icons['documents'];
};
?>

<style>
.dms-report-kpi-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(150px, 1fr));
    gap: 12px;
    margin-bottom: 16px;
}
.dms-report-kpi-card,
.dms-report-snapshot-card,
.dms-report-snapshot-tile,
.dms-reports-filter-card {
    background: var(--dms-surface);
    border: 1px solid var(--dms-border);
    box-shadow: var(--dms-shadow-sm);
}
.dms-report-kpi-card {
    position: relative;
    display: flex;
    align-items: center;
    gap: 14px;
    min-height: 112px;
    padding: 18px;
    border-radius: var(--dms-radius-lg);
    overflow: hidden;
}
.dms-report-kpi-card::after,
.dms-report-snapshot-tile::after {
    content: '';
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    height: 2px;
    background: var(--report-accent, var(--dms-primary));
}
.dms-report-iconbox {
    width: 48px;
    height: 48px;
    border-radius: var(--dms-radius-lg);
    display: grid;
    place-items: center;
    flex: 0 0 48px;
    color: var(--report-accent, var(--dms-primary));
    background: var(--report-soft, var(--dms-primary-soft));
}
.dms-report-iconbox svg {
    width: 24px;
    height: 24px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.9;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.dms-report-kpi-content {
    min-width: 0;
}
.dms-report-kpi-label {
    display: block;
    color: var(--dms-text);
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 5px;
}
.dms-report-kpi-value {
    display: block;
    color: var(--dms-text);
    font-size: 30px;
    font-weight: 800;
    line-height: 1;
    letter-spacing: -.02em;
}
.dms-report-kpi-caption {
    display: block;
    color: var(--dms-text-muted);
    font-size: 12px;
    margin-top: 8px;
}
.dms-report-tone-primary { --report-accent: var(--dms-primary); --report-soft: var(--dms-primary-soft); }
.dms-report-tone-success { --report-accent: var(--dms-success); --report-soft: var(--dms-success-soft); }
.dms-report-tone-warning { --report-accent: var(--dms-warning); --report-soft: var(--dms-warning-soft); }
.dms-report-tone-danger { --report-accent: var(--dms-danger); --report-soft: var(--dms-danger-soft); }
.dms-report-tone-info { --report-accent: var(--dms-info); --report-soft: var(--dms-info-soft); }
.dms-report-snapshot-card {
    border-radius: var(--dms-radius-lg);
    margin-bottom: 16px;
    overflow: hidden;
}
.dms-report-snapshot-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    padding: 18px 20px 14px;
    border-bottom: 1px solid var(--dms-border-soft);
}
.dms-report-snapshot-title {
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--dms-text);
    font-size: 16px;
    font-weight: 800;
    margin: 0 0 6px;
}
.dms-report-info-dot {
    width: 18px;
    height: 18px;
    display: inline-grid;
    place-items: center;
    border: 1px solid var(--dms-border);
    border-radius: 50%;
    color: var(--dms-text-muted);
    font-size: 11px;
    font-weight: 800;
}
.dms-report-snapshot-desc {
    margin: 0;
    color: var(--dms-text-muted);
    font-size: 12.5px;
}
.dms-report-snapshot-badges {
    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 8px;
}
.dms-report-highlight-badge,
.dms-report-module-chip {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    min-height: 30px;
    padding: 6px 12px;
    border-radius: 999px;
    border: 1px solid var(--report-accent, var(--dms-border));
    background: var(--report-soft, var(--dms-surface-soft));
    color: var(--report-accent, var(--dms-primary));
    font-size: 12px;
    font-weight: 800;
    white-space: nowrap;
}
.dms-report-highlight-badge svg {
    width: 15px;
    height: 15px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.dms-report-snapshot-body {
    padding: 18px 20px;
}
.dms-report-status-grid {
    display: grid;
    grid-template-columns: repeat(6, minmax(120px, 1fr));
    gap: 12px;
}
.dms-report-snapshot-tile {
    position: relative;
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: 78px;
    padding: 14px;
    border-radius: var(--dms-radius-lg);
    overflow: hidden;
}
.dms-report-snapshot-tile .dms-report-iconbox {
    width: 38px;
    height: 38px;
    flex-basis: 38px;
}
.dms-report-snapshot-tile .dms-report-iconbox svg {
    width: 20px;
    height: 20px;
}
.dms-report-tile-label {
    color: var(--dms-text-muted);
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 4px;
}
.dms-report-tile-value {
    color: var(--dms-text);
    font-size: 21px;
    font-weight: 800;
    line-height: 1;
}
.dms-report-module-strip {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 16px;
    padding: 12px;
    border: 1px solid var(--dms-border-soft);
    border-radius: var(--dms-radius-lg);
    background: var(--dms-surface-soft);
}
.dms-report-module-label {
    color: var(--dms-text);
    font-size: 12px;
    font-weight: 800;
    margin-right: 4px;
}
.dms-report-module-chip {
    min-height: 26px;
    padding: 4px 10px;
    background: var(--dms-primary-soft);
    border-color: var(--dms-border);
    color: var(--dms-primary);
}
.dms-reports-filter-card {
    margin-bottom: 16px;
    border-radius: var(--dms-radius-lg);
}
.dms-reports-filter-card .dms-section-card-body {
    padding: 10px;
}
.dms-report-filter-toolbar {
    display: grid;
    grid-template-columns: minmax(220px, 1.6fr) minmax(130px, .8fr) minmax(130px, .7fr) minmax(130px, .7fr) auto auto;
    gap: 8px;
    align-items: center;
}
.dms-report-filter-toolbar .dms-input,
.dms-report-filter-toolbar .dms-select,
.dms-report-advanced-grid .dms-select {
    min-height: 34px;
}
.dms-report-filter-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    white-space: nowrap;
}
.dms-report-more-filters {
    margin-top: 8px;
    border-top: 1px solid var(--dms-border);
    padding-top: 8px;
}
.dms-report-more-filters > summary {
    cursor: pointer;
    list-style: none;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    color: var(--dms-text-muted);
    font-size: 12px;
    font-weight: 600;
    user-select: none;
}
.dms-report-more-filters > summary::-webkit-details-marker {
    display: none;
}
.dms-report-more-filters > summary::after {
    content: '+';
    width: 20px;
    height: 20px;
    border: 1px solid var(--dms-border);
    border-radius: var(--dms-radius-md);
    display: grid;
    place-items: center;
    color: var(--dms-text-muted);
}
.dms-report-more-filters[open] > summary::after {
    content: '−';
}
.dms-report-advanced-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(140px, 1fr));
    gap: 8px;
    margin-top: 8px;
}
@media (max-width: 1280px) {
    .dms-report-kpi-grid,
    .dms-report-status-grid {
        grid-template-columns: repeat(3, minmax(150px, 1fr));
    }
}
@media (max-width: 1180px) {
    .dms-report-filter-toolbar {
        grid-template-columns: minmax(220px, 1fr) repeat(2, minmax(130px, .6fr)) auto;
    }
    .dms-report-filter-actions {
        grid-column: span 4;
        justify-content: flex-start;
    }
    .dms-report-advanced-grid {
        grid-template-columns: repeat(2, minmax(140px, 1fr));
    }
}
@media (max-width: 760px) {
    .dms-report-kpi-grid,
    .dms-report-status-grid,
    .dms-report-filter-toolbar,
    .dms-report-advanced-grid {
        grid-template-columns: 1fr;
    }
    .dms-report-snapshot-head {
        flex-direction: column;
    }
    .dms-report-filter-actions {
        grid-column: auto;
        justify-content: stretch;
    }
    .dms-report-filter-actions .dms-btn {
        flex: 1;
    }
}
</style>

<div class="dms-report-kpi-grid" aria-label="Reports KPI summary">
    <?php foreach ($kpiCards as $kpi): ?>
    <div class="dms-report-kpi-card dms-report-tone-<?= $dmsUi->escape((string) ($kpi['tone'] ?? 'primary')); ?>">
        <div class="dms-report-iconbox"><?= $dmsReportIcon((string) ($kpi['icon'] ?? 'documents')); ?></div>
        <div class="dms-report-kpi-content">
            <span class="dms-report-kpi-label"><?= $dmsUi->escape((string) ($kpi['label'] ?? 'KPI')); ?></span>
            <span class="dms-report-kpi-value"><?= $dmsUi->escape((string) ($kpi['value'] ?? 0)); ?></span>
            <span class="dms-report-kpi-caption"><?= $dmsUi->escape((string) ($kpi['caption'] ?? '')); ?></span>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="dms-report-snapshot-card">
    <div class="dms-report-snapshot-head">
        <div>
            <h3 class="dms-report-snapshot-title">Document count &amp; status snapshot <span class="dms-report-info-dot">i</span></h3>
            <p class="dms-report-snapshot-desc">Counts are calculated from live DMS tables, including active, review, signed, archived, trash, expiry and module movement status.</p>
        </div>
        <div class="dms-report-snapshot-badges">
            <span class="dms-report-highlight-badge dms-report-tone-primary"><?= $dmsReportIcon('exchange'); ?> <?= $dmsUi->escape((string) $reportValue('module_exchanges')); ?> Module exchanges</span>
            <span class="dms-report-highlight-badge dms-report-tone-warning"><?= $dmsReportIcon('expiry'); ?> <?= $dmsUi->escape((string) $reportValue('expiring_30_days')); ?> Expiring soon</span>
        </div>
    </div>
    <div class="dms-report-snapshot-body">
        <div class="dms-report-status-grid">
            <?php foreach ($summaryTiles as $tile): ?>
            <div class="dms-report-snapshot-tile dms-report-tone-<?= $dmsUi->escape((string) ($tile['tone'] ?? 'primary')); ?>">
                <div class="dms-report-iconbox"><?= $dmsReportIcon((string) ($tile['icon'] ?? 'documents')); ?></div>
                <div>
                    <div class="dms-report-tile-label"><?= $dmsUi->escape((string) ($tile['label'] ?? 'Status')); ?></div>
                    <div class="dms-report-tile-value"><?= $dmsUi->escape((string) ($tile['value'] ?? 0)); ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="dms-report-module-strip">
            <span class="dms-report-module-label">By Module</span>
            <?php if (empty($moduleChips)): ?>
                <span class="dms-report-module-chip">No module data</span>
            <?php else: foreach ($moduleChips as $chip): ?>
                <span class="dms-report-module-chip"><?= $dmsUi->escape((string) ($chip['label'] ?? 'Module')); ?>: <?= $dmsUi->escape((string) ($chip['value'] ?? 0)); ?></span>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>

<div class="dms-section-card dms-reports-filter-card">
    <div class="dms-section-card-body">
        <div class="dms-report-filter-toolbar">
            <input type="search" class="dms-input" placeholder="Search reports, documents, record no, audit text" data-dms-report-filter="search">
            <select class="dms-select" data-dms-report-filter="module" title="Module">
                <option value="">All modules</option><option>HRMS</option><option>Finance</option><option>Procurement</option><option>Inventory</option><option>Assets</option><option>AMSERP</option><option>Company</option>
            </select>
            <input type="date" class="dms-input" data-dms-report-filter="from_date" title="From date">
            <input type="date" class="dms-input" data-dms-report-filter="to_date" title="To date">
            <div class="dms-report-filter-actions">
                <button type="button" class="dms-btn dms-btn-primary" data-dms-report-apply-filters>Run</button>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-report-reset-filters>Reset</button>
            </div>
        </div>

        <details class="dms-report-more-filters">
            <summary>More filters: scope, security, retention, lifecycle and approval</summary>
            <div class="dms-report-advanced-grid">
                <select class="dms-select" data-dms-report-filter="document_scope">
                    <option value="">All scopes</option><option value="erp_record">ERP Record</option><option value="company_general">Company / General</option><option value="confidential">Confidential</option>
                </select>
                <select class="dms-select" data-dms-report-filter="security_level">
                    <option value="">All security</option><option value="public_internal">Public Internal</option><option value="internal">Internal</option><option value="confidential">Confidential</option><option value="restricted">Restricted</option>
                </select>
                <select class="dms-select" data-dms-report-filter="retention_status">
                    <option value="">All retention</option><option value="active">Active</option><option value="archive_due">Archive Due</option><option value="archived">Archived</option><option value="legal_hold">Legal Hold</option><option value="disposal_pending">Disposal Pending</option><option value="disposed">Disposed</option>
                </select>
                <select class="dms-select" data-dms-report-filter="lifecycle_status">
                    <option value="">All lifecycle</option><option value="uploaded">Uploaded</option><option value="under_review">Under Review</option><option value="approved">Approved</option><option value="published">Published</option><option value="archived">Archived</option><option value="locked">Locked</option>
                </select>
                <select class="dms-select" data-dms-report-filter="approval_status">
                    <option value="">All approval</option><option value="pending">Pending</option><option value="approved">Approved</option><option value="rejected">Rejected</option><option value="changes_requested">Changes Requested</option>
                </select>
            </div>
        </details>
    </div>
</div>

<div class="dms-split" style="grid-template-columns:1fr 400px;">
    <div>
        <div class="dms-grid-2" style="margin-bottom:0;">
            <?php foreach ($reports as $i => $report):
                $rid = (string) ($report['id'] ?? $report['key'] ?? 'document_register');
                $group = (string) ($report['group'] ?? 'Reports');
            ?>
            <div class="dms-section-card" style="cursor:pointer;<?= $rid === $selectedId ? 'border-color:var(--dms-primary);' : ''; ?>" data-dms-report-select="<?= $dmsUi->escape($rid); ?>" role="button" tabindex="0">
                <div class="dms-section-card-body">
                    <div style="display:flex;align-items:flex-start;gap:12px;">
                        <div style="width:40px;height:40px;border-radius:8px;background:var(--dms-primary-soft);display:grid;place-items:center;flex-shrink:0;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--dms-primary)" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                        </div>
                        <div>
                            <div class="dms-badge dms-badge-soft" style="margin-bottom:8px;"><?= $dmsUi->escape($group); ?></div>
                            <h3 class="dms-section-card-title" style="margin-bottom:4px;"><?= $dmsUi->escape((string) ($report['name'] ?? 'Report')); ?></h3>
                            <p class="dms-section-card-desc" style="margin:0;"><?= $dmsUi->escape((string) ($report['desc'] ?? $report['report_description'] ?? '')); ?></p>
                        </div>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;">
                        <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-report-run="<?= $dmsUi->escape($rid); ?>">Run</button>
                        <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-report-export-format="csv" data-dms-report-export-id="<?= $dmsUi->escape($rid); ?>">CSV</button>
                        <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-report-export-format="json" data-dms-report-export-id="<?= $dmsUi->escape($rid); ?>">JSON</button>
                        <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-report-export-pdf="<?= $dmsUi->escape($rid); ?>">Print/PDF</button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="dms-section-card" data-dms-report-preview>
        <div class="dms-section-card-head">
            <div>
                <h3 class="dms-section-card-title" data-dms-report-preview-title><?= $dmsUi->escape((string) ($initialReport['name'] ?? 'Report')); ?></h3>
                <p class="dms-section-card-desc">Live report preview</p>
            </div>
        </div>
        <div class="dms-section-card-body">
            <p style="font-size:13px;color:var(--dms-text-muted);margin:0 0 16px;" data-dms-report-preview-desc><?= $dmsUi->escape((string) ($initialReport['desc'] ?? '')); ?></p>

            <div class="dms-preview-card">
                <div class="dms-preview-card-head">Report distribution</div>
                <div class="dms-preview-card-body">
                    <div class="dms-bar-chart" style="width:100%;text-align:left;" data-dms-report-chart>
                        <?php
                        $chartData = isset($initialReport['chart']) && is_array($initialReport['chart']) ? $initialReport['chart'] : array();
                        $maxP = 1;
                        foreach ($chartData as $item) { $maxP = max($maxP, (int) ($item['value'] ?? 0)); }
                        if (empty($chartData)):
                        ?>
                        <p class="dms-empty-state-text" style="margin:0;">Run a report to load preview data.</p>
                        <?php else: foreach ($chartData as $item):
                            $label = (string) ($item['label'] ?? '');
                            $val = (int) ($item['value'] ?? 0);
                            $pct = $maxP > 0 ? round(($val / $maxP) * 100) : 0;
                        ?>
                        <div class="dms-bar-row"><span><?= $dmsUi->escape($label); ?></span><div class="dms-bar-track"><div class="dms-bar-fill" style="width:<?= (int) $pct; ?>%"></div></div><span><?= (int) $val; ?></span></div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
            </div>

            <div style="margin-top:16px;font-size:12px;color:var(--dms-text-muted);" data-dms-report-meta>
                <p style="margin:0 0 8px;"><strong>Period:</strong> <span data-dms-report-period><?= $dmsUi->escape((string) ($initialReport['period'] ?? 'All available records')); ?></span></p>
                <p style="margin:0 0 8px;"><strong>Generated:</strong> <span data-dms-report-generated><?= $dmsUi->escape((string) ($initialReport['generated_at'] ?? date('Y-m-d H:i'))); ?></span></p>
                <p style="margin:0;"><strong>Rows:</strong> <span data-dms-report-rows><?= $dmsUi->escape((string) ($initialReport['row_count'] ?? 0)); ?></span></p>
            </div>

            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:16px;">
                <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-report-open>Open results</button>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-report-export>Export CSV</button>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-report-export-json>Export JSON</button>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-report-export-html>HTML</button>
            </div>
        </div>
    </div>
</div>

<div class="dms-grid-3" style="margin-top:16px;">
    <div class="dms-section-card">
        <div class="dms-section-card-head"><h3 class="dms-section-card-title">Recent Runs</h3></div>
        <div class="dms-section-card-body">
            <?php if (empty($recentRuns)): ?><p class="dms-empty-state-text">No report runs yet.</p><?php else: ?>
            <?php foreach (array_slice($recentRuns, 0, 5) as $run): ?>
                <div class="dms-mini-row"><strong><?= $dmsUi->escape((string) ($run['report_name'] ?? $run['report_key'] ?? 'Report')); ?></strong><span><?= $dmsUi->escape((string) ($run['generated_at'] ?? '')); ?> · <?= $dmsUi->escape((string) ($run['row_count'] ?? 0)); ?> rows</span></div>
            <?php endforeach; endif; ?>
        </div>
    </div>
    <div class="dms-section-card">
        <div class="dms-section-card-head"><h3 class="dms-section-card-title">Export History</h3></div>
        <div class="dms-section-card-body">
            <?php if (empty($exportHistory)): ?><p class="dms-empty-state-text">No exports generated yet.</p><?php else: ?>
            <?php foreach (array_slice($exportHistory, 0, 5) as $export): ?>
                <div class="dms-mini-row"><strong><?= $dmsUi->escape((string) ($export['file_name'] ?? $export['report_name'] ?? 'Export')); ?></strong><span><?= $dmsUi->escape((string) ($export['export_format'] ?? 'csv')); ?> · <?= $dmsUi->escape((string) ($export['exported_at'] ?? '')); ?></span></div>
            <?php endforeach; endif; ?>
        </div>
    </div>
    <div class="dms-section-card">
        <div class="dms-section-card-head"><h3 class="dms-section-card-title">Scheduled</h3></div>
        <div class="dms-section-card-body">
            <?php if (empty($scheduledReports)): ?><p class="dms-empty-state-text">No active schedules.</p><?php else: ?>
            <?php foreach (array_slice($scheduledReports, 0, 5) as $schedule): ?>
                <div class="dms-mini-row"><strong><?= $dmsUi->escape((string) ($schedule['report_name'] ?? $schedule['report_key'] ?? 'Report')); ?></strong><span><?= $dmsUi->escape((string) ($schedule['frequency'] ?? 'weekly')); ?> · next <?= $dmsUi->escape((string) ($schedule['next_run_at'] ?? '')); ?></span></div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>
</section>
