<?php
/**
 * Shared ops list page shell.
 * Required: $opsType
 * Optional: $eyebrow, $title, $description, $ctaLabel, $ctaIcon, $is_staff, $skipPageHeader, $opsRepairOnly
 */
require_once __DIR__ . '/_helpers.php';
if (!isset($isStaffRole)) {
    $isStaffRole = !empty($is_staff);
}
$ctaLabel = isset($ctaLabel) ? $ctaLabel : 'New ticket';
$ctaIcon = isset($ctaIcon) ? $ctaIcon : 'plus';
$skipPageHeader = !empty($skipPageHeader);
$repairOnly = !empty($opsRepairOnly);
$ctaHidden = !empty($ctaHidden);
$hasFinance = !empty($has_finance);
$finLabels = \App\Models\AssetManagement\AmsModuleCapabilities::labels($hasFinance);
if (!$skipPageHeader) {
    ams_page_header(
        $eyebrow ?? 'Operations',
        $title ?? 'Tickets',
        $description ?? '',
        '<div class="ams-head-actions"><button type="button" class="ams-btn ams-btn-primary" id="ams-ops-open"' . ($ctaHidden ? ' hidden' : '') . '><span data-icon="' . ams_safe($ctaIcon) . '"></span>' . ams_safe($ctaLabel) . '</button></div>'
    );
}
?>
<div id="ams-ops-root" data-ams-ops-type="<?= ams_safe($opsType) ?>" data-ams-ops-role="<?= $isStaffRole ? (isset($module_user['role']) && $module_user['role'] === 'operator' ? 'operator' : 'staff') : 'admin' ?>"<?= $repairOnly ? ' data-ams-repair-only="1"' : '' ?>>
    <?php if ($opsType === 'exit_clearance'): ?>
    <section class="ams-integration-row is-error ams-exit-integration" id="ams-exit-hrms-state" role="status" aria-live="polite">
        <span class="ams-integration-icon"><span data-icon="users"></span></span>
        <div>
            <strong id="ams-exit-hrms-title">Checking HRMS status…</strong>
            <small id="ams-exit-hrms-message">Verifying the ERP common-request connection.</small>
        </div>
        <div class="ams-exit-integration-actions">
            <span class="ams-integration-state" id="ams-exit-hrms-label">Checking</span>
            <button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" id="ams-exit-hrms-sync" hidden><span data-icon="refresh-cw"></span><span>Sync</span></button>
        </div>
    </section>
    <?php endif; ?>
    <?php if ($repairOnly): ?>
    <div class="ams-stat-row ams-stat-row-4">
        <article class="ams-stat-card"><span class="ams-stat-icon total"><span data-icon="ticket"></span></span><div><small>Active repairs</small><strong data-ams-ops-stat="active">0</strong></div></article>
        <article class="ams-stat-card"><span class="ams-stat-icon pending"><span data-icon="file-clock"></span></span><div><small><?= ams_safe($finLabels['pending_kpi']) ?></small><strong data-ams-ops-stat="finance_pending">0</strong></div></article>
        <article class="ams-stat-card"><span class="ams-stat-icon approved"><span data-icon="circle-check-big"></span></span><div><small>Completed (History)</small><strong data-ams-ops-stat="completed">0</strong></div></article>
        <article class="ams-stat-card"><span class="ams-stat-icon pending"><span data-icon="x-circle"></span></span><div><small>Rejected / Cancelled</small><strong data-ams-ops-stat="rejected">0</strong></div></article>
    </div>
    <div class="ams-filterbar-wide" id="ams-ops-filters">
        <label class="ams-search"><span data-icon="search"></span><input type="search" id="ams-ops-search" placeholder="Search request, asset or employee"></label>
        <select id="ams-ops-status" aria-label="Current status">
            <option value="">All active statuses</option>
            <option value="pending_lead">Pending Lead Review</option>
            <option value="submitted">Pending Admin Review</option>
            <option value="approved">Approved</option>
            <option value="under_repair">In Repair</option>
            <option value="repair_work_completed"><?= ams_safe($finLabels['handoff_pending']) ?></option>
        </select>
        <input type="date" id="ams-ops-date-from" aria-label="From date">
        <input type="date" id="ams-ops-date-to" aria-label="To date">
        <button type="button" class="ams-btn ams-btn-secondary" id="ams-ops-reset">Reset Filters</button>
        <button type="button" class="ams-btn ams-btn-secondary" id="ams-ops-refresh"><span data-icon="refresh-cw"></span>Refresh</button>
    </div>
    <?php else: ?>
    <div class="ams-stat-row ams-stat-row-4">
        <article class="ams-stat-card"><span class="ams-stat-icon total"><span data-icon="ticket"></span></span><div><small>Total</small><strong data-ams-ops-stat="total">0</strong></div></article>
        <article class="ams-stat-card"><span class="ams-stat-icon pending"><span data-icon="file-clock"></span></span><div><small>Submitted</small><strong data-ams-ops-stat="submitted">0</strong></div></article>
        <article class="ams-stat-card"><span class="ams-stat-icon pending"><span data-icon="loader"></span></span><div><small>In progress</small><strong data-ams-ops-stat="in_progress">0</strong></div></article>
        <article class="ams-stat-card"><span class="ams-stat-icon approved"><span data-icon="circle-check-big"></span></span><div><small>Completed</small><strong data-ams-ops-stat="completed">0</strong></div></article>
    </div>
    <div class="ams-filterbar-wide">
        <label class="ams-search"><span data-icon="search"></span><input type="search" id="ams-ops-search" placeholder="Search ticket, asset or employee"></label>
        <select id="ams-ops-status" aria-label="Status">
            <option value="">All statuses</option>
            <option value="submitted">Submitted</option>
            <option value="in_progress">In progress</option>
            <option value="approved">Approved</option>
            <option value="completed">Completed</option>
            <option value="rejected">Rejected</option>
            <option value="cancelled">Cancelled</option>
        </select>
        <input type="date" id="ams-ops-date-from" aria-label="From date">
        <input type="date" id="ams-ops-date-to" aria-label="To date">
        <button type="button" class="ams-btn ams-btn-secondary" id="ams-ops-reset">Reset Filters</button>
        <button type="button" class="ams-btn ams-btn-secondary" id="ams-ops-refresh"><span data-icon="refresh-cw"></span>Refresh</button>
    </div>
    <?php endif; ?>
    <?php if ($opsType === 'exit_clearance'): ?>
        <?php ams_table_shell('ams-ops-rows', array('Employee / HRMS Exit', 'Last Working / Outstanding', 'Issue', 'Clearance / Sync', 'Updated', 'Actions')); ?>
    <?php else: ?>
        <?php ams_table_shell('ams-ops-rows', array('Ticket', 'Asset', 'Employee', 'Priority', 'Status', 'Created', 'Actions')); ?>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/_ops-ticket-dialog.php'; ?>
