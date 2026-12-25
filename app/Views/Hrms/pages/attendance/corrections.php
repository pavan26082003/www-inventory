<?php
/**
 * HRMS Attendance Corrections & Regularization
 * Request-driven specialized review queue.
 * PHP 7.4.33 compatible.
 */
if (!function_exists('hrms_corr_esc')) {
    function hrms_corr_esc($value): string {
        return function_exists('esc')
            ? esc($value)
            : htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$payload = is_array($attendance_corrections ?? null) ? $attendance_corrections : array();
$lookups = is_array($attendance_filters ?? null) ? $attendance_filters : array();
$endpoints = is_array($attendance_endpoints ?? null) ? $attendance_endpoints : array();
$context = is_array($attendance_context ?? null) ? $attendance_context : array();
$filters = is_array($payload['filters'] ?? null) ? $payload['filters'] : array();
$rows = is_array($payload['rows'] ?? null) ? $payload['rows'] : array();
$stats = is_array($payload['stats'] ?? null) ? $payload['stats'] : array();
$canManage = !empty($can_manage_attendance_corrections);
$loadError = trim((string) ($attendance_load_error ?? ''));

$dateFrom = (string) ($filters['date_from'] ?? date('Y-m-01', strtotime('first day of last month')));
$dateTo = (string) ($filters['date_to'] ?? date('Y-m-d'));
$typeFilter = (string) ($filters['correction_type'] ?? '');
$branchFilter = \App\Services\HRMS\FactorOrganizationKey::id($filters['branch_id'] ?? '');
$departmentFilter = (int) ($filters['department_id'] ?? 0);
$searchFilter = (string) ($filters['search'] ?? '');
$viewFilter = strtolower((string) ($filters['view'] ?? 'queue'));
$limit = max(1, (int) ($filters['limit'] ?? 50));
$offset = max(0, (int) ($filters['offset'] ?? 0));

$branches = is_array($lookups['branches'] ?? null) ? $lookups['branches'] : array();
$departments = is_array($lookups['departments'] ?? null) ? $lookups['departments'] : array();

$typeOptions = array(
    '' => 'All correction types',
    'check_in' => 'Check-in',
    'check_out' => 'Check-out',
    'both' => 'Check-in & Check-out',
    'status' => 'Attendance status',
    'shift' => 'Shift',
    'full_day' => 'Full day',
);

$boot = array(
    'rows' => array_values($rows),
    'total' => (int) ($payload['total'] ?? count($rows)),
    'stats' => array(
        'pending' => (int) ($stats['pending'] ?? 0),
        'approved' => (int) ($stats['approved'] ?? 0),
        'rejected' => (int) ($stats['rejected'] ?? 0),
        'cancelled' => (int) ($stats['cancelled'] ?? 0),
        'total' => (int) ($stats['total'] ?? 0),
    ),
    'filters' => array(
        'view' => $viewFilter,
        'correction_type' => $typeFilter,
        'branch_id' => $branchFilter,
        'department_id' => $departmentFilter,
        'date_from' => $dateFrom,
        'date_to' => $dateTo,
        'search' => $searchFilter,
        'limit' => $limit,
        'offset' => $offset,
    ),
    'endpoints' => $endpoints,
    'can_manage' => $canManage,
    'load_error' => $loadError,
    'open_correction_id' => (int) ($context['open_correction_id'] ?? 0),
    'source_request_id' => (int) ($context['source_request_id'] ?? 0),
);
?>
<section class="erp-page corr-page" data-corr-page>
    <header class="erp-page-hero corr-header">
        <div class="erp-page-hero-copy corr-title-wrap">
            <span class="corr-title-icon"><i data-lucide="file-pen-line"></i></span>
            <div>
                <span class="erp-page-eyebrow">Attendance</span>
                <h1 class="erp-page-title">Corrections &amp; Regularization</h1>
                <p class="erp-page-desc">Review employee attendance correction requests, compare the original record with the requested change, and apply approved corrections with a complete audit trail.</p>
            </div>
        </div>
        <div class="erp-page-actions corr-header-actions">
            <a href="#daily-attendance" data-route="daily-attendance" class="corr-btn"><i data-lucide="calendar-check-2"></i><span>Daily Attendance</span></a>
            <?php if (!empty($endpoints['export_corrections'])): ?>
                <button type="button" class="corr-btn" data-action="export"><i data-lucide="download"></i><span>Export</span></button>
            <?php endif; ?>
            <button type="button" class="corr-btn corr-btn-primary" data-action="refresh"><i data-lucide="refresh-cw"></i><span>Refresh</span></button>
        </div>
    </header>

    <section class="erp-kpi-grid corr-kpis">
        <article class="erp-kpi corr-kpi"><div><span class="erp-kpi-label">Pending</span><strong class="erp-kpi-value" data-stat="pending">0</strong><span class="erp-kpi-note">Awaiting HR review</span></div><span class="corr-kpi-icon warning"><i data-lucide="hourglass"></i></span></article>
        <article class="erp-kpi corr-kpi"><div><span class="erp-kpi-label">Approved</span><strong class="erp-kpi-value" data-stat="approved">0</strong><span class="erp-kpi-note">Approved and applied</span></div><span class="corr-kpi-icon success"><i data-lucide="check-check"></i></span></article>
        <article class="erp-kpi corr-kpi"><div><span class="erp-kpi-label">Rejected</span><strong class="erp-kpi-value" data-stat="rejected">0</strong><span class="erp-kpi-note">Attendance unchanged</span></div><span class="corr-kpi-icon danger"><i data-lucide="circle-x"></i></span></article>
        <article class="erp-kpi corr-kpi"><div><span class="erp-kpi-label">Total Requests</span><strong class="erp-kpi-value" data-stat="total">0</strong><span class="erp-kpi-note">Within selected period</span></div><span class="corr-kpi-icon blue"><i data-lucide="files"></i></span></article>
    </section>

    <section class="corr-filter-panel">
        <div class="corr-filter-grid">
            <label class="corr-field corr-search-field"><span>Search</span><div class="corr-search"><i data-lucide="search"></i><input type="search" data-filter="search" value="<?= hrms_corr_esc($searchFilter); ?>" placeholder="Employee, code, request code, or reason"></div></label>
            <label class="corr-field"><span>Correction type</span><select data-filter="correction_type"><?php foreach ($typeOptions as $value => $label): ?><option value="<?= hrms_corr_esc($value); ?>"<?= $typeFilter === (string) $value ? ' selected' : ''; ?>><?= hrms_corr_esc($label); ?></option><?php endforeach; ?></select></label>
            <label class="corr-field"><span>Branch</span><select data-filter="branch_id"><option value="">All branches</option><?php foreach ($branches as $branch): ?><?php $branchOptionId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($branch['id'] ?? ''); ?><option value="<?= hrms_corr_esc($branchOptionId); ?>"<?= $branchFilter === $branchOptionId ? ' selected' : ''; ?>><?= hrms_corr_esc($branch['branch_name'] ?? 'Branch'); ?></option><?php endforeach; ?></select></label>
            <label class="corr-field"><span>Department</span><select data-filter="department_id"><option value="">All departments</option><?php foreach ($departments as $department): ?><option value="<?= (int) ($department['id'] ?? 0); ?>" data-branch-id="<?= \App\Services\HRMS\FactorOrganizationKey::id($department['branch_id'] ?? ''); ?>"<?= $departmentFilter === (int) ($department['id'] ?? 0) ? ' selected' : ''; ?>><?= hrms_corr_esc($department['department_name'] ?? 'Department'); ?></option><?php endforeach; ?></select></label>
            <label class="corr-field"><span>From</span><input type="date" data-filter="date_from" value="<?= hrms_corr_esc($dateFrom); ?>"></label>
            <label class="corr-field"><span>To</span><input type="date" data-filter="date_to" value="<?= hrms_corr_esc($dateTo); ?>"></label>
            <button type="button" class="corr-btn corr-clear-btn" data-action="clear-filters"><i data-lucide="filter-x"></i><span>Clear</span></button>
        </div>
    </section>

    <section class="corr-shell">
        <nav class="corr-tabs">
            <button type="button" class="corr-tab<?= $viewFilter !== 'history' ? ' is-active' : ''; ?>" data-view="queue"><i data-lucide="inbox"></i><span>Review Queue</span><span class="corr-tab-count" data-tab-count="queue">0</span></button>
            <button type="button" class="corr-tab<?= $viewFilter === 'history' ? ' is-active' : ''; ?>" data-view="history"><i data-lucide="history"></i><span>History</span></button>
        </nav>

        <div class="corr-workspace">
            <section class="corr-list-panel">
                <header class="corr-list-head"><div><strong data-list-title>Pending Correction Requests</strong><span data-list-count>Loading requests…</span></div></header>
                <div class="corr-request-list" data-request-list><?= view('Hrms/partials/route-loader', ['loader_compact' => true, 'loader_label' => 'Loading attendance correction requests']); ?></div>
                <footer class="corr-list-foot"><span data-page-label>—</span><div class="corr-pager"><button type="button" class="corr-icon-btn" data-action="previous-page" aria-label="Previous page"><i data-lucide="chevron-left"></i></button><button type="button" class="corr-icon-btn" data-action="next-page" aria-label="Next page"><i data-lucide="chevron-right"></i></button></div></footer>
            </section>

            <section class="corr-detail-panel">
                <div class="corr-detail-empty" data-detail-empty><i data-lucide="mouse-pointer-click"></i><strong>Select a correction request</strong><span>Choose a request to compare the original attendance with the requested correction.</span></div>

                <div class="corr-detail" data-detail hidden>
                    <header class="corr-detail-head">
                        <div class="corr-person"><span class="corr-avatar" data-detail-initials>—</span><div><span class="corr-detail-kicker" data-detail-request-code>Attendance correction</span><strong data-detail-name>Employee</strong><small data-detail-meta>—</small></div></div>
                        <span class="corr-status" data-detail-status>Pending</span>
                    </header>

                    <div class="corr-detail-scroll">
                        <section class="corr-meta-grid">
                            <div><span>Attendance date</span><strong data-detail-date>—</strong></div>
                            <div><span>Correction type</span><strong data-detail-type>—</strong></div>
                            <div><span>Request source</span><strong data-detail-source>—</strong></div>
                            <div><span>Request status</span><strong data-detail-request-status>—</strong></div>
                        </section>

                        <section class="corr-section">
                            <div class="corr-section-head"><div><strong>Attendance Comparison</strong><span>Original HRMS attendance versus the requested correction.</span></div><i data-lucide="git-compare-arrows"></i></div>
                            <div class="corr-compare">
                                <div class="corr-compare-head"><span>Field</span><strong>Original</strong><strong>Requested</strong></div>
                                <div class="corr-compare-row"><span>Check in</span><strong data-before="check_in">—</strong><strong data-after="check_in">—</strong></div>
                                <div class="corr-compare-row"><span>Check out</span><strong data-before="check_out">—</strong><strong data-after="check_out">—</strong></div>
                                <div class="corr-compare-row"><span>Status</span><strong data-before="status">—</strong><strong data-after="status">—</strong></div>
                                <div class="corr-compare-row"><span>Shift</span><strong data-before="shift">—</strong><strong data-after="shift">—</strong></div>
                            </div>
                        </section>

                        <section class="corr-section">
                            <div class="corr-section-head"><div><strong>Employee Request</strong><span>Reason and supporting reference supplied with the correction request.</span></div><i data-lucide="message-square-text"></i></div>
                            <div class="corr-request-copy">
                                <div><span>Reason</span><strong data-detail-reason>—</strong></div>
                                <div><span>Employee note</span><strong data-detail-employee-note>—</strong></div>
                                <div><span>Evidence / reference</span><strong data-detail-evidence>—</strong></div>
                            </div>
                        </section>

                        <section class="corr-section">
                            <div class="corr-section-head"><div><strong>Audit Trail</strong><span>Request, reviewer decision, and attendance notes.</span></div><i data-lucide="history"></i></div>
                            <div class="corr-timeline" data-detail-timeline></div>
                        </section>

                        <?php if ($canManage): ?>
                        <section class="corr-section corr-review-section">
                            <div class="corr-section-head"><div><strong>HR Review Note</strong><span>Add internal context before saving a note or making a decision.</span></div><i data-lucide="notebook-pen"></i></div>
                            <textarea class="corr-note" data-review-note placeholder="Internal HR note or rejection reason..."></textarea>
                            <div class="corr-note-actions"><button type="button" class="corr-btn" data-action="save-note"><i data-lucide="message-square-plus"></i><span>Save Note</span></button></div>
                        </section>
                        <?php endif; ?>
                    </div>

                    <?php if ($canManage): ?>
                    <footer class="corr-decision-bar" data-decision-bar><span data-decision-help>Review the requested changes before making a decision.</span><div><button type="button" class="corr-btn corr-btn-danger" data-action="reject"><i data-lucide="x"></i><span>Reject</span></button><button type="button" class="corr-btn corr-btn-primary" data-action="approve"><i data-lucide="check"></i><span>Approve &amp; Apply</span></button></div></footer>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </section>

    <script type="application/json" id="corrBoot"><?= json_encode($boot, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
    <div class="corr-toast" data-toast hidden role="status" aria-live="polite"></div>
</section>

<style>
.corr-page{--corr-accent:var(--ems-blue);--corr-accent-soft:var(--ems-blue-soft);width:100%;max-width:1440px;min-width:0;margin:0 auto;display:grid;gap:1rem;color:var(--ems-text);overflow-x:hidden}
.corr-page *,.corr-page *::before,.corr-page *::after{box-sizing:border-box}.corr-page [hidden]{display:none!important}.corr-page button,.corr-page input,.corr-page select,.corr-page textarea{font:inherit}.corr-page.is-loading .corr-shell,.corr-page.is-loading .corr-kpi{opacity:.7}
.corr-title-wrap{display:flex;align-items:center;gap:.875rem;min-width:0}.corr-title-icon{width:2.5rem;height:2.5rem;flex:0 0 2.5rem;display:grid;place-items:center;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);color:var(--corr-accent)}.corr-title-icon svg{width:1.05rem;height:1.05rem}.corr-header-actions{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}
.corr-btn,.corr-icon-btn{min-height:2.5rem;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text-deep)}.corr-btn{padding:0 .875rem;display:inline-flex;align-items:center;justify-content:center;gap:.45rem;font-size:.8125rem;font-weight:600;text-decoration:none;cursor:pointer}.corr-btn svg,.corr-icon-btn svg{width:1rem;height:1rem}.corr-btn:hover,.corr-icon-btn:hover{background:var(--ems-control-hover-bg)}.corr-btn:disabled,.corr-icon-btn:disabled{opacity:.48;cursor:not-allowed}.corr-btn-primary{border-color:var(--ems-primary);background:var(--ems-primary);color:var(--ems-on-primary)}.corr-btn-primary:hover{border-color:var(--ems-primary);background:var(--ems-primary);color:var(--ems-on-primary)}.corr-btn-danger{border-color:var(--ems-red);background:var(--ems-red-soft);color:var(--ems-red)}.corr-icon-btn{width:2.35rem;display:grid;place-items:center;cursor:pointer}
.corr-kpis{grid-template-columns:repeat(4,minmax(0,1fr));gap:.65rem}.corr-kpi{min-height:5.45rem;position:relative;padding:.8rem .85rem}.corr-kpi>div{min-width:0;display:grid;gap:.1rem;padding-right:2.45rem}.corr-kpi .erp-kpi-label{font-size:.65rem;font-weight:600;letter-spacing:.02em;text-transform:uppercase}.corr-kpi .erp-kpi-value{font-size:1.28rem;font-weight:600;letter-spacing:-.02em;line-height:1.1}.corr-kpi .erp-kpi-note{margin-top:.12rem;font-size:.67rem;line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.corr-kpi-icon{position:absolute;top:.82rem;right:.82rem;width:2rem;height:2rem;display:grid;place-items:center;border-radius:8px}.corr-kpi-icon svg{width:.92rem;height:.92rem}.corr-kpi-icon.blue{background:var(--ems-blue-soft);color:var(--ems-blue)}.corr-kpi-icon.success{background:var(--ems-green-soft);color:var(--ems-green)}.corr-kpi-icon.warning{background:var(--ems-orange-soft);color:var(--ems-orange)}.corr-kpi-icon.danger{background:var(--ems-red-soft);color:var(--ems-red)}
.corr-filter-panel{padding:.75rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface)}.corr-filter-grid{display:grid;grid-template-columns:minmax(14rem,1.55fr) repeat(5,minmax(0,1fr)) auto;gap:.6rem;align-items:end}.corr-field{display:grid;gap:.3rem;min-width:0}.corr-field>span{font-size:.6875rem;color:var(--ems-muted);font-weight:500}.corr-field select,.corr-field input,.corr-search{width:100%;min-width:0;height:2.5rem;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text);outline:0;font-size:.8125rem}.corr-field select,.corr-field input{padding:0 .7rem}.corr-search{display:flex;align-items:center;gap:.45rem;padding:0 .7rem;color:var(--ems-muted)}.corr-search svg{width:.95rem;height:.95rem;flex:0 0 auto}.corr-search input{width:100%;min-width:0;border:0;outline:0;background:transparent;color:var(--ems-text);font-size:.8125rem}.corr-clear-btn{align-self:end}
.corr-shell{min-width:0;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);overflow:hidden}.corr-tabs{min-height:3.2rem;padding:.38rem;display:flex;align-items:center;gap:.3rem;border-bottom:1px solid var(--ems-border-light);background:var(--ems-surface)}.corr-tab{min-height:2.35rem;padding:0 .8rem;border:1px solid transparent;border-radius:6px;background:transparent;color:var(--ems-muted);display:inline-flex;align-items:center;gap:.42rem;font-size:.75rem;font-weight:500;cursor:pointer}.corr-tab svg{width:.92rem;height:.92rem}.corr-tab:hover{background:var(--ems-control-hover-bg);color:var(--ems-text-deep)}.corr-tab.is-active{border-color:var(--ems-primary);background:var(--ems-primary);color:var(--ems-on-primary)}.corr-tab-count{min-width:1.3rem;height:1.3rem;padding:0 .28rem;border-radius:5px;display:inline-flex;align-items:center;justify-content:center;background:var(--ems-surface);color:var(--ems-primary);font-size:.62rem;font-weight:600}
.corr-workspace{min-width:0;height:clamp(31rem,calc(100vh - 19rem),36rem);display:grid;grid-template-columns:minmax(19rem,.78fr) minmax(0,1.5fr)}.corr-list-panel,.corr-detail-panel{min-width:0;min-height:0}.corr-list-panel{display:grid;grid-template-rows:auto minmax(0,1fr) auto;border-right:1px solid var(--ems-border-light)}.corr-list-head{min-height:3rem;padding:.65rem .75rem;border-bottom:1px solid var(--ems-border-light);display:flex;align-items:center;justify-content:space-between;gap:.65rem}.corr-list-head strong{display:block;color:var(--ems-text-deep);font-size:.8125rem;font-weight:600}.corr-list-head span{display:block;margin-top:.08rem;color:var(--ems-muted);font-size:.68rem}.corr-request-list{min-height:0;overflow-y:auto;overflow-x:hidden;scrollbar-width:thin}
.corr-request{width:100%;min-width:0;padding:.7rem .75rem;border:0;border-bottom:1px solid var(--ems-border-light);background:var(--ems-surface);color:inherit;text-align:left;display:grid;gap:.42rem;cursor:pointer}.corr-request:hover{background:var(--ems-control-hover-bg)}.corr-request.is-selected{background:var(--corr-accent-soft);box-shadow:inset 2px 0 0 var(--corr-accent)}.corr-request-top{display:flex;align-items:center;justify-content:space-between;gap:.55rem;min-width:0}.corr-request-person{display:flex;align-items:center;gap:.5rem;min-width:0}.corr-avatar{width:2rem;height:2rem;flex:0 0 2rem;display:grid;place-items:center;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft);color:var(--ems-text-deep);font-size:.63rem;font-weight:600}.corr-request-person>div,.corr-person>div{min-width:0}.corr-request-person strong{display:block;color:var(--ems-text-deep);font-size:.74rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.corr-request-person small{display:block;margin-top:.04rem;color:var(--ems-muted);font-size:.61rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.corr-request-mid{display:flex;align-items:center;gap:.35rem;flex-wrap:wrap}.corr-request-summary{color:var(--ems-text);font-size:.68rem;line-height:1.35;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.corr-request-source{display:flex;align-items:center;justify-content:space-between;gap:.55rem;color:var(--ems-muted);font-size:.61rem}.corr-request-source span{min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.corr-status,.corr-chip{min-height:1.45rem;padding:0 .4rem;border:1px solid var(--ems-border-light);border-radius:5px;background:var(--ems-surface-soft);display:inline-flex;align-items:center;color:var(--ems-muted);font-size:.62rem;font-weight:600;text-transform:capitalize;white-space:nowrap}.corr-status.is-pending,.corr-chip.is-warning{background:var(--ems-orange-soft);color:var(--ems-orange);border-color:transparent}.corr-status.is-approved,.corr-chip.is-success{background:var(--ems-green-soft);color:var(--ems-green);border-color:transparent}.corr-status.is-rejected,.corr-chip.is-danger{background:var(--ems-red-soft);color:var(--ems-red);border-color:transparent}.corr-chip.is-blue{background:var(--ems-blue-soft);color:var(--ems-blue);border-color:transparent}.corr-list-foot{min-height:2.75rem;padding:.5rem .7rem;border-top:1px solid var(--ems-border-light);display:flex;align-items:center;justify-content:space-between;gap:.55rem;color:var(--ems-muted);font-size:.65rem}.corr-pager{display:flex;gap:.3rem}.corr-pager .corr-icon-btn{width:2rem;min-height:2rem;height:2rem}
.corr-detail-panel{position:relative;background:var(--ems-surface)}.corr-detail-empty{height:100%;padding:2rem;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;gap:.4rem;color:var(--ems-muted)}.corr-detail-empty svg{width:1.6rem;height:1.6rem;color:var(--corr-accent)}.corr-detail-empty strong{color:var(--ems-text-deep);font-size:.82rem;font-weight:600}.corr-detail-empty span{max-width:22rem;font-size:.68rem;line-height:1.45}.corr-detail{height:100%;min-height:0;display:grid;grid-template-rows:auto minmax(0,1fr) auto}.corr-detail-head{min-height:4rem;padding:.7rem .8rem;border-bottom:1px solid var(--ems-border-light);display:flex;align-items:center;justify-content:space-between;gap:.7rem}.corr-person{display:flex;align-items:center;gap:.55rem;min-width:0}.corr-detail-kicker{display:block;color:var(--corr-accent);font-size:.61rem;font-weight:600;text-transform:uppercase;letter-spacing:.03em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.corr-person strong{display:block;margin-top:.05rem;color:var(--ems-text-deep);font-size:.86rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.corr-person small{display:block;margin-top:.04rem;color:var(--ems-muted);font-size:.64rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.corr-detail-scroll{min-height:0;padding:.7rem;overflow-y:auto;overflow-x:hidden;scrollbar-width:thin;display:grid;align-content:start;gap:.65rem}
.corr-meta-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));border:1px solid var(--ems-border-light);border-radius:8px;overflow:hidden}.corr-meta-grid>div{min-width:0;padding:.55rem .6rem;border-right:1px solid var(--ems-border-light)}.corr-meta-grid>div:last-child{border-right:0}.corr-meta-grid span,.corr-request-copy span{display:block;color:var(--ems-muted);font-size:.61rem}.corr-meta-grid strong,.corr-request-copy strong{display:block;margin-top:.08rem;color:var(--ems-text-deep);font-size:.69rem;font-weight:600;line-height:1.35;overflow-wrap:anywhere}
.corr-section{border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface);overflow:hidden}.corr-section-head{min-height:2.7rem;padding:.55rem .65rem;border-bottom:1px solid var(--ems-border-light);display:flex;align-items:center;justify-content:space-between;gap:.55rem}.corr-section-head strong{display:block;color:var(--ems-text-deep);font-size:.74rem;font-weight:600}.corr-section-head span{display:block;margin-top:.06rem;color:var(--ems-muted);font-size:.61rem}.corr-section-head svg{width:.9rem;height:.9rem;flex:0 0 .9rem;color:var(--corr-accent)}
.corr-compare{display:grid}.corr-compare-head,.corr-compare-row{display:grid;grid-template-columns:minmax(6rem,.72fr) repeat(2,minmax(0,1fr));align-items:stretch}.corr-compare-head>*{padding:.45rem .6rem;background:var(--ems-surface-soft);color:var(--ems-muted);font-size:.61rem;font-weight:600}.corr-compare-row>*{min-width:0;padding:.52rem .6rem;border-top:1px solid var(--ems-border-light);font-size:.68rem}.corr-compare-row>span{color:var(--ems-muted)}.corr-compare-row>strong{border-left:1px solid var(--ems-border-light);color:var(--ems-text-deep);font-weight:600;overflow-wrap:anywhere}.corr-compare-row>strong.is-changed{background:var(--ems-blue-soft);color:var(--ems-blue)}
.corr-request-copy{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.corr-request-copy>div{min-width:0;padding:.6rem .65rem;border-right:1px solid var(--ems-border-light);border-bottom:1px solid var(--ems-border-light)}.corr-request-copy>div:nth-child(2n){border-right:0}.corr-request-copy>div:last-child{grid-column:1/-1;border-right:0;border-bottom:0}
.corr-timeline{padding:.6rem .65rem;display:grid;gap:.55rem}.corr-time-item{display:grid;grid-template-columns:.7rem minmax(0,1fr);gap:.45rem}.corr-time-dot{width:.5rem;height:.5rem;margin-top:.28rem;border-radius:5px;background:var(--corr-accent)}.corr-time-copy span{display:block;color:var(--ems-muted);font-size:.6rem}.corr-time-copy strong{display:block;margin-top:.06rem;color:var(--ems-text-deep);font-size:.67rem;font-weight:500;line-height:1.4;overflow-wrap:anywhere}.corr-time-empty{padding:.6rem;color:var(--ems-muted);font-size:.66rem}
.corr-review-section{padding-bottom:.65rem}.corr-note{width:calc(100% - 1.2rem);min-height:4.5rem;margin:.6rem .6rem 0;padding:.55rem .6rem;resize:vertical;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text);font-size:.7rem;line-height:1.4;outline:0}.corr-note:focus{border-color:var(--ems-primary);box-shadow:var(--ems-shadow-focus)}.corr-note-actions{display:flex;justify-content:flex-end;padding:.5rem .6rem 0}.corr-decision-bar{min-height:3.8rem;padding:.6rem .75rem;border-top:1px solid var(--ems-border-light);background:var(--ems-surface);display:flex;align-items:center;justify-content:space-between;gap:.65rem}.corr-decision-bar>span{color:var(--ems-muted);font-size:.64rem}.corr-decision-bar>div{display:flex;align-items:center;gap:.45rem}.corr-decision-bar.is-closed>div{display:none}
.corr-empty{height:100%;min-height:10rem;padding:1.5rem;display:grid;place-items:center;text-align:center;color:var(--ems-muted);font-size:.7rem}.corr-toast{position:fixed;right:1.25rem;bottom:1.25rem;z-index:1220;max-width:25rem;padding:.7rem .85rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);color:var(--ems-text-deep);font-size:.76rem;box-shadow:var(--ems-shadow-card)}.corr-toast.is-error{border-color:var(--ems-red)}.corr-toast.is-warning{border-color:var(--ems-orange)}.corr-toast.is-success{border-color:var(--ems-green)}
@media(max-width:1180px){.corr-filter-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.corr-search-field{grid-column:1/-1}.corr-meta-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.corr-meta-grid>div{border-bottom:1px solid var(--ems-border-light)}.corr-meta-grid>div:nth-child(2n){border-right:0}}
@media(max-width:980px){.corr-workspace{height:auto;min-height:0;grid-template-columns:1fr}.corr-list-panel{height:24rem;border-right:0;border-bottom:1px solid var(--ems-border-light)}.corr-detail-panel{min-height:32rem}}
@media(max-width:820px){.corr-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.corr-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.corr-search-field{grid-column:1/-1}.corr-header-actions,.corr-header-actions .corr-btn{width:100%}}
@media(max-width:620px){.corr-kpis,.corr-filter-grid{grid-template-columns:1fr}.corr-tabs{flex-wrap:wrap}.corr-tab{flex:1 1 auto;justify-content:center}.corr-meta-grid,.corr-request-copy{grid-template-columns:1fr}.corr-meta-grid>div,.corr-request-copy>div{border-right:0}.corr-request-copy>div:last-child{grid-column:auto}.corr-compare-head,.corr-compare-row{grid-template-columns:4.6rem repeat(2,minmax(0,1fr))}.corr-decision-bar{align-items:flex-start;flex-direction:column}.corr-decision-bar>div,.corr-decision-bar>div .corr-btn{width:100%}}

/* Attendance Corrections V2 — detail-card visibility and layout stabilization */
.corr-workspace{
    height:clamp(34rem,calc(100vh - 13.5rem),42rem);
    min-height:34rem;
    grid-template-columns:minmax(18rem,.7fr) minmax(0,1.65fr)
}
.corr-list-panel,
.corr-detail-panel,
.corr-detail,
.corr-detail-scroll{
    min-width:0;
    min-height:0
}
.corr-detail-scroll{
    display:flex!important;
    flex-direction:column;
    align-items:stretch;
    gap:.65rem;
    padding:.7rem;
    overflow-y:auto;
    overflow-x:hidden
}
.corr-detail-scroll>.corr-meta-grid,
.corr-detail-scroll>.corr-section{
    flex:0 0 auto
}
.corr-section{
    display:block!important;
    width:100%;
    height:auto!important;
    min-height:0!important;
    max-height:none!important;
    overflow:visible!important
}
.corr-section-head{
    height:auto!important;
    min-height:2.7rem
}
.corr-compare,
.corr-request-copy,
.corr-timeline,
.corr-review-section{
    display:grid;
    height:auto!important;
    min-height:0!important;
    max-height:none!important;
    overflow:visible!important
}
.corr-compare-row{
    min-height:2.25rem
}
.corr-request-copy>div{
    min-height:3.15rem
}
.corr-timeline{
    min-height:3.25rem
}
.corr-review-section{
    display:block!important
}
.corr-review-section .corr-note{
    display:block;
    min-height:5rem
}
.corr-detail-head{
    flex:0 0 auto
}
.corr-decision-bar{
    flex:0 0 auto;
    position:relative;
    z-index:2
}

/* Keep content readable without making the right panel feel oversized. */
.corr-meta-grid{
    flex:0 0 auto
}
.corr-compare-head>*,
.corr-compare-row>*{
    min-height:2.2rem;
    display:flex;
    align-items:center
}
.corr-request-copy strong{
    white-space:normal
}
.corr-time-copy strong{
    white-space:normal
}

/* Avoid hidden overflow at common desktop widths. */
@media(max-width:1180px){
    .corr-workspace{
        grid-template-columns:minmax(17rem,.72fr) minmax(0,1.55fr)
    }
}
@media(max-width:980px){
    .corr-workspace{
        height:auto;
        min-height:0;
        grid-template-columns:1fr
    }
    .corr-list-panel{
        height:22rem
    }
    .corr-detail-panel{
        min-height:34rem
    }
    .corr-detail{
        min-height:34rem
    }
}

</style>

<script>
(function(){
'use strict';
var root=document.querySelector('[data-corr-page]');if(!root)return;
var bootNode=document.getElementById('corrBoot'),boot={};try{boot=JSON.parse(bootNode?bootNode.textContent:'{}')||{};}catch(e){boot={};}
var state={rows:Array.isArray(boot.rows)?boot.rows:[],total:Number(boot.total||0),stats:boot.stats||{},filters:boot.filters||{},endpoints:boot.endpoints||{},canManage:!!boot.can_manage,view:String((boot.filters||{}).view||'queue')==='history'?'history':'queue',offset:Number((boot.filters||{}).offset||0),limit:Number((boot.filters||{}).limit||50)||50,selectedId:0,directId:Number(boot.open_correction_id||0),directRequestId:Number(boot.source_request_id||0),requestId:0,searchTimer:null};

function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]);});}
function num(v){var n=Number(v||0);return Number.isFinite(n)?n:0;}
function label(v){var s=String(v||'').trim().replace(/_/g,' ');return s?s.replace(/\b\w/g,function(m){return m.toUpperCase();}):'—';}
function initials(n){return String(n||'NA').split(/\s+/).filter(Boolean).slice(0,2).map(function(p){return p.charAt(0).toUpperCase();}).join('')||'NA';}
function fmtDate(v){if(!v)return'—';var d=new Date(String(v).slice(0,10)+'T00:00:00');return Number.isNaN(d.getTime())?String(v):d.toLocaleDateString([], {year:'numeric',month:'short',day:'numeric'});}
function fmtDateTime(v){if(!v)return'—';var d=new Date(String(v).replace(' ','T'));return Number.isNaN(d.getTime())?String(v):d.toLocaleString([], {year:'numeric',month:'short',day:'numeric',hour:'2-digit',minute:'2-digit'});}
function fmtTime(v){if(!v)return'—';var d=new Date(String(v).replace(' ','T'));if(!Number.isNaN(d.getTime()))return d.toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'});var m=String(v).match(/(\d{2}:\d{2})/);return m?m[1]:String(v);}
function statusClass(v){v=String(v||'').toLowerCase();return v==='approved'?'is-approved':(v==='rejected'?'is-rejected':(v==='pending'?'is-pending':''));}
function parseRequestPayload(r){try{return JSON.parse(String((r||{}).request_payload||'{}'))||{};}catch(e){return{};}}
function requestSummary(r){var t=String(r.correction_type||'');if(t==='check_in')return'Check-in → '+fmtTime(r.after_check_in_at);if(t==='check_out')return'Check-out → '+fmtTime(r.after_check_out_at);if(t==='both')return'Time → '+fmtTime(r.after_check_in_at)+' / '+fmtTime(r.after_check_out_at);if(t==='status')return'Status → '+label(r.after_status);if(t==='shift')return'Shift → '+(r.after_shift_name||'Requested shift');return'Full attendance correction';}
function authUrl(base){var u=new URL(base,window.location.origin);try{var q=new URLSearchParams(window.location.search||'');['user_id','appuser','brand_id','hrms_brand_id'].forEach(function(k){if(q.has(k)&&!u.searchParams.has(k))u.searchParams.set(k,q.get(k));});}catch(e){}return u;}
function queryUrl(base,p){var u=authUrl(base);Object.keys(p||{}).forEach(function(k){var v=p[k];if(v!==''&&v!=null&&v!==0)u.searchParams.set(k,v);});return u.toString();}
function fetchJson(url,opt){return fetch(url,Object.assign({credentials:'same-origin',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}},opt||{})).then(function(res){return res.json().catch(function(){return{};}).then(function(j){if(!res.ok||j.success===false)throw new Error(j.message||('Request failed with status '+res.status));return j;});});}
function postJson(url,data){return fetchJson(url,{method:'POST',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest','Content-Type':'application/json'},body:JSON.stringify(data||{})});}
function payload(j){return j&&j.data?j.data:j||{};}
function toast(m,t){var e=root.querySelector('[data-toast]');if(!e)return;e.textContent=m||'';e.className='corr-toast'+(t?' '+t:'');e.hidden=false;clearTimeout(toast._t);toast._t=setTimeout(function(){e.hidden=true;},3400);}
function filters(includeDirect){var o={view:state.view,limit:state.limit,offset:state.offset};root.querySelectorAll('[data-filter]').forEach(function(e){var k=e.getAttribute('data-filter'),v=String(e.value||'').trim();if(v!=='')o[k]=v;});if(includeDirect&&state.directId>0)o.correction_id=state.directId;else if(includeDirect&&state.directRequestId>0)o.request_id=state.directRequestId;return o;}
function clearDirect(){state.directId=0;state.directRequestId=0;}
function dependent(){var b=String((root.querySelector('[data-filter="branch_id"]')||{}).value||''),d=root.querySelector('[data-filter="department_id"]');if(!d)return;Array.prototype.forEach.call(d.options,function(o,i){if(i===0){o.hidden=false;return;}var ob=String(o.getAttribute('data-branch-id')||''),hide=!!(b&&ob&&b!==ob);o.hidden=hide;if(hide&&o.selected)d.value='';});}

function renderStats(){['pending','approved','rejected','total'].forEach(function(k){var e=root.querySelector('[data-stat="'+k+'"]');if(e)e.textContent=String(num(state.stats[k]));});var q=root.querySelector('[data-tab-count="queue"]');if(q)q.textContent=String(num(state.stats.pending));}
function syncTabs(){root.querySelectorAll('[data-view]').forEach(function(b){b.classList.toggle('is-active',b.getAttribute('data-view')===state.view);});var t=root.querySelector('[data-list-title]');if(t)t.textContent=state.view==='queue'?'Pending Correction Requests':'Correction History';}
function showEmpty(){state.selectedId=0;var e=root.querySelector('[data-detail-empty]'),d=root.querySelector('[data-detail]');if(e){e.hidden=false;e.innerHTML='<i data-lucide="mouse-pointer-click"></i><strong>Select a correction request</strong><span>Choose a request to compare the original attendance with the requested correction.</span>';}if(d)d.hidden=true;if(window.lucide)window.lucide.createIcons();}
function renderList(){var l=root.querySelector('[data-request-list]'),c=root.querySelector('[data-list-count]'),p=root.querySelector('[data-page-label]'),prev=root.querySelector('[data-action="previous-page"]'),next=root.querySelector('[data-action="next-page"]');if(c)c.textContent=state.rows.length+' loaded · '+state.total+' matching request'+(state.total===1?'':'s');var start=state.total?state.offset+1:0,end=Math.min(state.offset+state.rows.length,state.total);if(p)p.textContent=state.total?(start+'–'+end+' of '+state.total):'0 requests';if(prev)prev.disabled=state.offset<=0;if(next)next.disabled=state.offset+state.limit>=state.total;if(!state.rows.length){l.innerHTML='<div class="corr-empty">'+esc(boot.load_error||(state.view==='queue'?'No pending attendance correction requests.':'No correction history matches the filters.'))+'</div>';showEmpty();return;}l.innerHTML=state.rows.map(function(r){var id=num(r.id),code=r.request_code||('COR-'+id),source=r.source_request_id?'Request Center':'Attendance Admin';return'<button type="button" class="corr-request'+(id===state.selectedId?' is-selected':'')+'" data-correction-id="'+id+'"><div class="corr-request-top"><div class="corr-request-person"><span class="corr-avatar">'+esc(initials(r.display_name))+'</span><div><strong>'+esc(r.display_name||'Employee')+'</strong><small>'+esc((r.employee_code||'')+(r.department_name?' · '+r.department_name:''))+'</small></div></div><span class="corr-status '+statusClass(r.status)+'">'+esc(label(r.status||'pending'))+'</span></div><div class="corr-request-mid"><span class="corr-chip is-blue">'+esc(fmtDate(r.attendance_date))+'</span><span class="corr-chip">'+esc(label(r.correction_type))+'</span></div><div class="corr-request-summary">'+esc(requestSummary(r))+'</div><div class="corr-request-source"><span>'+esc(code)+' · '+esc(source)+'</span><span>'+esc(fmtDateTime(r.created_at))+'</span></div></button>';}).join('');l.querySelectorAll('[data-correction-id]').forEach(function(b){b.addEventListener('click',function(){state.selectedId=num(b.getAttribute('data-correction-id'));l.querySelectorAll('[data-correction-id]').forEach(function(x){x.classList.toggle('is-selected',num(x.getAttribute('data-correction-id'))===state.selectedId);});loadDetail(state.selectedId);});});if(window.lucide)window.lucide.createIcons();}
function loadingDetail(){var e=root.querySelector('[data-detail-empty]'),d=root.querySelector('[data-detail]');if(e){e.hidden=false;e.innerHTML=hrmsLoadingHtml('panel','Loading correction');}if(d)d.hidden=true;if(window.lucide)window.lucide.createIcons();}
function changed(a,b){return String(a==null?'':a)!==String(b==null?'':b);}
function compare(k,a,b,ad,bd){var x=root.querySelector('[data-before="'+k+'"]'),y=root.querySelector('[data-after="'+k+'"]');if(x)x.textContent=ad||'—';if(y){y.textContent=bd||'—';y.classList.toggle('is-changed',changed(a,b));}}
function timeline(r,notes){var b=root.querySelector('[data-detail-timeline]'),items=[];items.push({time:r.created_at,text:'Correction requested by '+(r.requested_by_name||r.display_name||'employee')+'.'});(Array.isArray(notes)?notes:[]).forEach(function(n){items.push({time:n.created_at,text:(n.user_name||'HRMS')+': '+(n.note_text||'')});});if(r.reviewed_at)items.push({time:r.reviewed_at,text:label(r.status)+' by '+(r.reviewed_by_name||'HR reviewer')+(r.admin_note?' · '+r.admin_note:'')});b.innerHTML=items.length?items.map(function(i){return'<div class="corr-time-item"><span class="corr-time-dot"></span><div class="corr-time-copy"><span>'+esc(fmtDateTime(i.time))+'</span><strong>'+esc(i.text)+'</strong></div></div>';}).join(''):'<div class="corr-time-empty">No audit events recorded yet.</div>';}
function renderDetail(data){var r=data.correction||{},notes=data.notes||[];state.selectedId=num(r.id);var e=root.querySelector('[data-detail-empty]'),d=root.querySelector('[data-detail]');if(e)e.hidden=true;if(d)d.hidden=false;root.querySelector('[data-detail-initials]').textContent=initials(r.display_name);root.querySelector('[data-detail-request-code]').textContent=r.request_code||('Attendance correction #'+state.selectedId);root.querySelector('[data-detail-name]').textContent=r.display_name||'Employee';root.querySelector('[data-detail-meta]').textContent=[r.employee_code,r.department_name,r.branch_name].filter(Boolean).join(' · ')||'—';var s=root.querySelector('[data-detail-status]');s.textContent=label(r.status||'pending');s.className='corr-status '+statusClass(r.status);root.querySelector('[data-detail-date]').textContent=fmtDate(r.attendance_date);root.querySelector('[data-detail-type]').textContent=label(r.correction_type);root.querySelector('[data-detail-source]').textContent=r.source_request_id?'Request Center':'Attendance Admin';root.querySelector('[data-detail-request-status]').textContent=r.source_request_id?label(r.request_status||r.status):'Attendance-only';compare('check_in',r.before_check_in_at,r.after_check_in_at,fmtTime(r.before_check_in_at),fmtTime(r.after_check_in_at));compare('check_out',r.before_check_out_at,r.after_check_out_at,fmtTime(r.before_check_out_at),fmtTime(r.after_check_out_at));compare('status',r.before_status,r.after_status,label(r.before_status),label(r.after_status));compare('shift',r.before_shift_id,r.after_shift_id,r.before_shift_name||'—',r.after_shift_name||r.before_shift_name||'—');root.querySelector('[data-detail-reason]').textContent=r.reason||r.request_description||'—';root.querySelector('[data-detail-employee-note]').textContent=r.employee_note||r.request_description||'—';var rp=parseRequestPayload(r),ev=String(rp.attachment_note||rp.attachment_reference||'').trim();root.querySelector('[data-detail-evidence]').textContent=ev||'No evidence/reference supplied';timeline(r,notes);var n=root.querySelector('[data-review-note]');if(n)n.value='';var bar=root.querySelector('[data-decision-bar]');if(bar){var pending=String(r.status||'')==='pending';bar.classList.toggle('is-closed',!pending);var h=bar.querySelector('[data-decision-help]');if(h)h.textContent=pending?'Review the requested changes before making a decision.':'This correction is '+label(r.status)+'. Attendance decision actions are closed.';}var l=root.querySelector('[data-request-list]');if(l)l.querySelectorAll('[data-correction-id]').forEach(function(x){x.classList.toggle('is-selected',num(x.getAttribute('data-correction-id'))===state.selectedId);});if(window.lucide)window.lucide.createIcons();}
function loadDetail(id){if(!id||!state.endpoints.correction_detail){showEmpty();return Promise.resolve();}loadingDetail();return fetchJson(queryUrl(state.endpoints.correction_detail,{correction_id:id})).then(function(j){renderDetail(payload(j));}).catch(function(err){showEmpty();toast(err.message||'Unable to load correction details.','is-error');});}
function renderAll(){renderStats();syncTabs();renderList();if(state.rows.length){var preferred=state.directId||state.selectedId||num(state.rows[0].id),ok=state.rows.some(function(r){return num(r.id)===preferred;});state.selectedId=ok?preferred:num(state.rows[0].id);loadDetail(state.selectedId);}else showEmpty();if(window.lucide)window.lucide.createIcons();}
function load(o){o=o||{};var rid=++state.requestId;root.classList.add('is-loading');return fetchJson(queryUrl(state.endpoints.corrections_data,filters(!!o.preserveDirect))).then(function(j){if(rid!==state.requestId)return;var d=payload(j);state.rows=Array.isArray(d.rows)?d.rows:[];state.total=num(d.total);state.stats=d.stats||{};if(o.preserveDirect&&state.rows.length)state.view=String(state.rows[0].status||'')==='pending'?'queue':'history';renderAll();if(o.toast)toast('Attendance corrections refreshed.','is-success');}).catch(function(err){if(rid===state.requestId)toast(err.message||'Unable to load attendance corrections.','is-error');}).then(function(){if(rid===state.requestId)root.classList.remove('is-loading');});}
function note(){var e=root.querySelector('[data-review-note]');return e?String(e.value||'').trim():'';}
function decision(kind){if(!state.canManage||!state.selectedId)return;var n=note();if(kind==='reject'&&!n){toast('Add a short rejection reason before rejecting the correction.','is-error');return;}var b=root.querySelector('[data-action="'+kind+'"]');if(b)b.disabled=true;postJson(state.endpoints[kind],{correction_id:state.selectedId,admin_note:n}).then(function(j){toast(j.message||(kind==='approve'?'Correction approved and applied.':'Correction rejected.'),'is-success');clearDirect();state.offset=0;return load();}).catch(function(err){toast(err.message||'Unable to complete correction review.','is-error');}).then(function(){if(b)b.disabled=false;});}
function saveNote(){if(!state.canManage||!state.selectedId)return;var n=note();if(!n){toast('Enter an internal note first.','is-warning');return;}var b=root.querySelector('[data-action="save-note"]');if(b)b.disabled=true;postJson(state.endpoints.note,{correction_id:state.selectedId,note_text:n}).then(function(j){toast(j.message||'Correction note saved.','is-success');return loadDetail(state.selectedId);}).catch(function(err){toast(err.message||'Unable to save correction note.','is-error');}).then(function(){if(b)b.disabled=false;});}
function exportData(){if(state.endpoints.export_corrections)window.location.href=queryUrl(state.endpoints.export_corrections,filters(false));}
function reset(){root.querySelector('[data-filter="search"]').value='';root.querySelector('[data-filter="correction_type"]').value='';root.querySelector('[data-filter="branch_id"]').value='';root.querySelector('[data-filter="department_id"]').value='';root.querySelector('[data-filter="date_from"]').value='<?= hrms_corr_esc($dateFrom); ?>';root.querySelector('[data-filter="date_to"]').value='<?= hrms_corr_esc($dateTo); ?>';dependent();clearDirect();state.offset=0;load();}

root.querySelectorAll('[data-view]').forEach(function(b){b.addEventListener('click',function(){var v=b.getAttribute('data-view')==='history'?'history':'queue';if(v===state.view&&!state.directId&&!state.directRequestId)return;state.view=v;state.offset=0;state.selectedId=0;clearDirect();load();});});
root.querySelectorAll('[data-filter]').forEach(function(e){var k=e.getAttribute('data-filter');if(k==='search')e.addEventListener('input',function(){clearTimeout(state.searchTimer);state.searchTimer=setTimeout(function(){clearDirect();state.offset=0;load();},280);});else e.addEventListener('change',function(){dependent();clearDirect();state.offset=0;load();});});
root.querySelector('[data-action="refresh"]').addEventListener('click',function(){load({preserveDirect:!!(state.directId||state.directRequestId),toast:true});});
root.querySelector('[data-action="clear-filters"]').addEventListener('click',reset);
var exp=root.querySelector('[data-action="export"]');if(exp)exp.addEventListener('click',exportData);
root.querySelector('[data-action="previous-page"]').addEventListener('click',function(){state.offset=Math.max(0,state.offset-state.limit);clearDirect();load();});
root.querySelector('[data-action="next-page"]').addEventListener('click',function(){if(state.offset+state.limit<state.total){state.offset+=state.limit;clearDirect();load();}});
var app=root.querySelector('[data-action="approve"]');if(app)app.addEventListener('click',function(){decision('approve');});
var rej=root.querySelector('[data-action="reject"]');if(rej)rej.addEventListener('click',function(){decision('reject');});
var sn=root.querySelector('[data-action="save-note"]');if(sn)sn.addEventListener('click',saveNote);

dependent();
if(state.rows.length&&state.directId){var dr=state.rows.find(function(r){return num(r.id)===state.directId;});if(dr)state.view=String(dr.status||'')==='pending'?'queue':'history';}
renderAll();
})();
</script>
