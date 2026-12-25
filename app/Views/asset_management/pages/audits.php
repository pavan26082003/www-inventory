<?php
require_once __DIR__ . '/_helpers.php';
$action = '<div class="ams-page-actions"><button type="button" class="ams-btn ams-btn-primary" id="ams-audit-plan-open"><span data-icon="calendar-plus"></span>Plan verification audit</button></div>';
ams_page_header(
    'Governance',
    'Asset Audits',
    'Review immutable Asset Management activity and run controlled physical and digital asset verification audits.',
    $action
);
?>
<div class="ams-governance-page ams-audits-page" id="ams-audits-root">
    <section class="ams-audit-kpis" aria-label="Audit summary">
        <article><span class="ams-kpi-icon"><span data-icon="activity"></span></span><div><small>Events · 30 days</small><strong data-audit-stat="events_30_days">0</strong><span>Immutable activity records</span></div></article>
        <article><span class="ams-kpi-icon"><span data-icon="shield-alert"></span></span><div><small>High-risk events</small><strong data-audit-stat="high_risk_events">0</strong><span>Requires governance attention</span></div></article>
        <article><span class="ams-kpi-icon"><span data-icon="calendar-check"></span></span><div><small>Events today</small><strong data-audit-stat="events_today">0</strong><span>Changes recorded today</span></div></article>
        <article><span class="ams-kpi-icon"><span data-icon="users"></span></span><div><small>Active actors</small><strong data-audit-stat="active_actors">0</strong><span>Unique users in 30 days</span></div></article>
        <article><span class="ams-kpi-icon"><span data-icon="clipboard-check"></span></span><div><small>Open audits</small><strong data-audit-stat="open_audits">0</strong><span>Scheduled or in progress</span></div></article>
    </section>

    <div class="ams-governance-tabs" role="tablist" aria-label="Audit workspace">
        <button type="button" class="active" role="tab" aria-selected="true" data-audit-tab="activity"><span data-icon="list-filter"></span>Activity log</button>
        <button type="button" role="tab" aria-selected="false" data-audit-tab="verification"><span data-icon="scan-search"></span>Verification audits</button>
    </div>

    <section class="ams-audit-panel active" data-audit-panel="activity">
        <div class="ams-filter-bar ams-audit-toolbar">
            <label class="ams-search-field ams-filter-search"><span data-icon="search"></span><input id="ams-audit-search" placeholder="Search action, asset, actor, or reference"></label>
            <select id="ams-audit-source" class="ams-filter-primary" aria-label="Source"><option value="">All sources</option><option value="registration">Registration</option><option value="assignment">Assignment</option><option value="request">Requests</option><option value="maintenance">Maintenance</option><option value="renewal">Renewal</option><option value="incident">Incidents</option><option value="disposal">Disposal</option><option value="finance">Finance</option><option value="audit">Audit</option><option value="system">System</option></select>
            <select id="ams-audit-risk" class="ams-filter-primary" aria-label="Risk"><option value="">All risk levels</option><option value="normal">Normal</option><option value="medium">Medium</option><option value="high">High</option><option value="critical">Critical</option></select>
            <input type="date" id="ams-audit-date-from" class="ams-filter-collapse-target" aria-label="From date">
            <input type="date" id="ams-audit-date-to" class="ams-filter-collapse-target" aria-label="To date">
            <button type="button" class="ams-btn ams-btn-secondary" id="ams-audit-filter-reset"><span data-icon="rotate-ccw"></span>Reset</button>
        </div>
        <div class="ams-table-card ams-audit-table-card ams-data-list">
            <div class="ams-table-wrap">
                <table class="ams-audit-table">
                    <colgroup class="ams-audit-colgroup">
                        <col style="width:13%"><col style="width:20%"><col style="width:10%"><col style="width:16%">
                        <col style="width:10%"><col style="width:12%"><col style="width:9%"><col style="width:10%">
                    </colgroup>
                    <thead><tr><th>Date and time</th><th>Action</th><th>Source</th><th>Asset / reference</th><th>Status</th><th>Actor</th><th>Risk</th><th></th></tr></thead>
                    <tbody id="ams-audit-log-rows"><tr><td colspan="8" class="ams-empty">Loading audit activity…</td></tr></tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="ams-audit-panel" data-audit-panel="verification" hidden>
        <div class="ams-audit-toolbar verification">
            <label class="ams-search-field"><span data-icon="search"></span><input id="ams-verification-search" placeholder="Search audit number, title, owner, or scope"></label>
            <select id="ams-verification-status" aria-label="Audit status"><option value="">All statuses</option><option value="scheduled">Scheduled</option><option value="in_progress">In progress</option><option value="findings_review">Findings review</option><option value="completed">Completed</option><option value="cancelled">Cancelled</option></select>
            <button type="button" class="ams-btn ams-btn-secondary" id="ams-verification-refresh"><span data-icon="refresh-cw"></span>Refresh</button>
        </div>
        <div class="ams-table-card ams-audit-table-card">
            <div class="ams-table-wrap">
                <table class="ams-audit-table verification-table">
                    <colgroup class="ams-audit-colgroup">
                        <col style="width:20%"><col style="width:11%"><col style="width:11%"><col style="width:14%">
                        <col style="width:15%"><col style="width:11%"><col style="width:10%"><col style="width:8%">
                    </colgroup>
                    <thead><tr><th>Audit</th><th>Scope</th><th>Scheduled</th><th>Audit owner</th><th>Progress</th><th>Status</th><th>Updated</th><th></th></tr></thead>
                    <tbody id="ams-verification-rows"><tr><td colspan="8" class="ams-empty">Loading verification audits…</td></tr></tbody>
                </table>
            </div>
        </div>
    </section>
</div>

<div class="ams-drawer-scrim" id="ams-audit-drawer-scrim" hidden></div>
<aside class="ams-governance-drawer" id="ams-audit-drawer" aria-hidden="true" aria-labelledby="ams-audit-drawer-title">
    <header><div><span class="ams-eyebrow" id="ams-audit-drawer-eyebrow">Audit record</span><h2 id="ams-audit-drawer-title">Details</h2><p id="ams-audit-drawer-subtitle"></p></div><button type="button" class="ams-icon-btn" id="ams-audit-drawer-close" aria-label="Close audit details"><span data-icon="x"></span></button></header>
    <div class="ams-governance-drawer-body" id="ams-audit-drawer-body"></div>
    <footer id="ams-audit-drawer-actions"></footer>
</aside>

<dialog class="ams-dialog ams-governance-dialog" id="ams-audit-plan-dialog">
    <form method="dialog" id="ams-audit-plan-form">
        <header><div><span class="ams-eyebrow">Verification programme</span><h2>Plan verification audit</h2><p>Define a controlled count and condition-verification exercise.</p></div><button type="button" class="ams-icon-btn" data-audit-dialog-close><span data-icon="x"></span></button></header>
        <div class="ams-dialog-content">
            <div class="ams-settings-fields two-column">
                <label class="wide"><span>Audit title *</span><input id="ams-plan-title" maxlength="180" required placeholder="Quarterly laptop and licence verification"></label>
                <label><span>Audit scope *</span><select id="ams-plan-scope" required><option value="">Select scope</option><option value="full_inventory">All Assets</option><option value="department">Department</option><option value="location">Location</option><option value="category">Category</option><option value="sample">Sample audit</option></select></label>
                <label><span>Asset nature</span><select id="ams-plan-nature"><option value="all">Physical and digital</option><option value="physical">Physical only</option><option value="digital">Digital only</option></select></label>
                <label><span>Scheduled date *</span><input type="date" id="ams-plan-date" required></label>
                <label><span>Audit owner *</span><input id="ams-plan-auditor" maxlength="180" required placeholder="Name or audit team"></label>
                <label><span>Priority</span><select id="ams-plan-priority"><option value="normal">Normal</option><option value="high">High</option></select></label>
                <label data-plan-scope-field="department"><span>Department</span><input id="ams-plan-department" placeholder="Department name"></label>
                <label data-plan-scope-field="location"><span>Location</span><input id="ams-plan-location" placeholder="Office, branch, floor, or store"></label>
                <label data-plan-scope-field="category"><span>Category</span><input id="ams-plan-category" placeholder="Laptop, furniture, software, etc."></label>
                <label data-plan-scope-field="sample"><span>Sample size</span><input type="number" min="1" id="ams-plan-sample-size" placeholder="50"></label>
                <label class="wide"><span>Audit objective *</span><textarea id="ams-plan-objective" required placeholder="Describe what the audit must verify and the expected outcome."></textarea></label>
            </div>
        </div>
        <footer><button type="button" class="ams-btn ams-btn-secondary" data-audit-dialog-close>Cancel</button><button type="submit" class="ams-btn ams-btn-primary" id="ams-plan-submit"><span data-icon="calendar-check"></span>Schedule audit</button></footer>
    </form>
</dialog>

<dialog class="ams-dialog ams-governance-dialog" id="ams-audit-action-dialog">
    <form method="dialog" id="ams-audit-action-form">
        <header><div><span class="ams-eyebrow">Verification audit</span><h2 id="ams-audit-action-title">Update audit</h2><p id="ams-audit-action-description"></p></div><button type="button" class="ams-icon-btn" data-audit-action-close><span data-icon="x"></span></button></header>
        <div class="ams-dialog-content" id="ams-audit-action-fields"></div>
        <footer><button type="button" class="ams-btn ams-btn-secondary" data-audit-action-close>Cancel</button><button type="submit" class="ams-btn ams-btn-primary" id="ams-audit-action-submit">Continue</button></footer>
    </form>
</dialog>


<style>
/* Asset Audits page hardening.
   Presentation only: does not alter audit APIs, workflow, persistence or permissions. */

/* The shared enterprise .ams-data-row utility is a CSS-grid row and must never
   control native audit table rows. Keep audit rows as real table rows on desktop. */
.ams-audits-page .ams-audit-table tbody tr.ams-audit-row {
    display: table-row;
    padding: 0;
    margin: 0;
    border: 0;
    background: transparent;
}

.ams-audits-page .ams-audit-table {
    width: 100%;
    max-width: 100%;
    min-width: 0;
    table-layout: fixed;
}

.ams-audits-page .ams-audit-table th,
.ams-audits-page .ams-audit-table td {
    min-width: 0;
    max-width: 100%;
    box-sizing: border-box;
    vertical-align: middle;
    white-space: normal;
    overflow-wrap: anywhere;
    word-break: normal;
}

.ams-audits-page .ams-audit-table td > *,
.ams-audits-page .ams-audit-table .ams-asset-cell,
.ams-audits-page .ams-audit-table .ams-audit-action,
.ams-audits-page .ams-audit-table .ams-progress-cell {
    min-width: 0;
    max-width: 100%;
}

.ams-audits-page .ams-audit-table .ams-chip,
.ams-audits-page .ams-audit-table .ams-source-chip,
.ams-audits-page .ams-audit-table .ams-risk-chip {
    max-width: 100%;
    height: auto;
    white-space: normal;
    line-height: 1.25;
    overflow-wrap: anywhere;
}

.ams-audits-page .ams-audit-table th:last-child,
.ams-audits-page .ams-audit-table td:last-child {
    text-align: right;
}

.ams-audits-page .ams-audit-table td:last-child .ams-btn {
    max-width: 100%;
    white-space: nowrap;
}

/* The drawer must be completely outside document flow while closed. This also
   protects the page if an older/shared governance stylesheet is cached/missing. */
#ams-audit-drawer {
    position: fixed !important;
    top: 0 !important;
    right: 0 !important;
    bottom: 0 !important;
    left: auto !important;
    z-index: 190 !important;
    width: min(880px, calc(100vw - 24px)) !important;
    max-width: 100vw !important;
    height: 100dvh !important;
    max-height: 100dvh !important;
    min-width: 0 !important;
    display: grid !important;
    grid-template-rows: auto minmax(0, 1fr) auto !important;
    overflow: hidden !important;
    background: var(--ams-surface) !important;
    border: 0 !important;
    border-left: 1px solid var(--ams-border) !important;
    border-radius: 0 !important;
    box-shadow: var(--ams-dialog-shadow) !important;
    transform: translateX(103%) !important;
    opacity: 0 !important;
    visibility: hidden !important;
    pointer-events: none !important;
}

#ams-audit-drawer.open {
    transform: translateX(0) !important;
    opacity: 1 !important;
    visibility: visible !important;
    pointer-events: auto !important;
}

#ams-audit-drawer > header {
    min-width: 0;
    padding: 18px 20px !important;
    display: flex !important;
    align-items: flex-start !important;
    justify-content: space-between !important;
    gap: 12px !important;
    border-bottom: 1px solid var(--ams-border) !important;
    background: var(--ams-surface) !important;
}

#ams-audit-drawer > header > div {
    min-width: 0;
}

#ams-audit-drawer-title,
#ams-audit-drawer-subtitle {
    max-width: 100%;
    overflow-wrap: anywhere;
}

#ams-audit-drawer-body {
    min-width: 0 !important;
    min-height: 0 !important;
    padding: 18px 20px !important;
    overflow-x: hidden !important;
    overflow-y: auto !important;
    overscroll-behavior: contain;
}

#ams-audit-drawer-actions {
    min-width: 0;
    min-height: 58px;
    padding: 10px 14px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: flex-end !important;
    gap: 8px !important;
    flex-wrap: wrap;
    border-top: 1px solid var(--ams-border) !important;
    background: var(--ams-surface-2) !important;
}

#ams-audit-drawer-scrim:not([hidden]) {
    position: fixed !important;
    inset: 0 !important;
    z-index: 189 !important;
    display: block !important;
    background: var(--ams-overlay-soft) !important;
}

#ams-audit-drawer .ams-audit-detail-grid,
#ams-audit-drawer .ams-audit-payload,
#ams-audit-drawer .ams-audit-items-table-wrap {
    min-width: 0;
    max-width: 100%;
}

#ams-audit-drawer .ams-audit-items-table-wrap {
    overflow-x: auto;
}

@media (max-width: 1024px) {
    .ams-audits-page .ams-audit-colgroup { display: none; }

    .ams-audits-page .ams-audit-table tbody tr.ams-audit-row {
        display: block;
        width: 100%;
        margin: 0 0 10px;
        padding: 4px 0;
        border: 1px solid var(--ams-border);
        border-radius: 8px;
        background: var(--ams-surface);
    }

    .ams-audits-page .ams-audit-table td:last-child {
        text-align: left;
    }
}

@media (max-width: 680px) {
    #ams-audit-drawer {
        width: 100vw !important;
        max-width: 100vw !important;
    }

    #ams-audit-drawer > header,
    #ams-audit-drawer-body {
        padding-left: 14px !important;
        padding-right: 14px !important;
    }

    #ams-audit-drawer .ams-audit-detail-grid {
        grid-template-columns: 1fr !important;
    }

    #ams-audit-drawer-actions {
        align-items: stretch !important;
    }

    #ams-audit-drawer-actions .ams-btn {
        flex: 1 1 140px;
    }
}
</style>