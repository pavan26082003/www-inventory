<?php
/**
 * Admin Dashboard — operational command workspace.
 * Data: dashboard/admin/stats (real AMS aggregates only).
 */
require_once __DIR__ . '/_helpers.php';
?>
<div id="ams-dashboard-root" data-ams-role="admin" aria-busy="true">
    <header class="ams-ad-head">
        <div class="ams-ad-title-block">
            <span class="ams-ad-eyebrow">Administration workspace</span>
            <h1>Asset operations</h1>
            <p>Portfolio position, service workload and actions requiring review.</p>
        </div>
        <div class="ams-ad-head-actions">
            <button type="button" class="ams-btn ams-btn-secondary" id="ams-ad-refresh" aria-label="Refresh dashboard">
                <span data-icon="refresh-cw"></span>Refresh
            </button>
            <button type="button" class="ams-btn ams-btn-primary" data-page-jump="assignments">
                <span data-icon="user-check"></span>Assign asset
            </button>
        </div>
    </header>

    <section class="ams-ad-kpi-grid" id="ams-ad-kpis" aria-label="Asset operations summary">
        <article class="ams-ad-kpi ams-ad-kpi-primary" data-kpi="total_assets"><span class="ams-ad-kpi-icon info"><span data-icon="boxes"></span></span><div><small>Total assets</small><strong>—</strong><span class="ams-ad-kpi-meta">Registered portfolio</span></div></article>
        <article class="ams-ad-kpi" data-kpi="assigned_assets"><span class="ams-ad-kpi-icon ok"><span data-icon="user-check"></span></span><div><small>Assigned</small><strong>—</strong><span class="ams-ad-kpi-meta">In custody</span></div></article>
        <article class="ams-ad-kpi" data-kpi="available_assets"><span class="ams-ad-kpi-icon info"><span data-icon="box"></span></span><div><small>Available</small><strong>—</strong><span class="ams-ad-kpi-meta">Ready to assign</span></div></article>
        <article class="ams-ad-kpi" data-kpi="attention"><span class="ams-ad-kpi-icon warn"><span data-icon="shield-alert"></span></span><div><small>Attention</small><strong>—</strong><span class="ams-ad-kpi-meta">Actionable signals</span></div></article>
        <article class="ams-ad-kpi" data-kpi="open_requests"><span class="ams-ad-kpi-icon info"><span data-icon="inbox"></span></span><div><small>Open requests</small><strong>—</strong><span class="ams-ad-kpi-meta">Pending / in progress</span></div></article>
        <article class="ams-ad-kpi" data-kpi="active_incidents"><span class="ams-ad-kpi-icon crit"><span data-icon="shield-alert"></span></span><div><small>Incidents</small><strong>—</strong><span class="ams-ad-kpi-meta">Unresolved cases</span></div></article>
    </section>

    <div class="ams-ad-layout">
        <section class="ams-ad-panel ams-ad-panel-attention" id="ams-ad-attention-panel">
            <header class="ams-ad-panel-head"><div><span class="ams-ad-panel-kicker">Action queue</span><h2>Attention required</h2><p>Conditions that need an operational response.</p></div></header>
            <div class="ams-ad-panel-body" id="ams-ad-attention">
                <div class="ams-ad-skeleton" aria-hidden="true"></div>
            </div>
        </section>

        <section class="ams-ad-panel" id="ams-ad-workload-panel">
            <header class="ams-ad-panel-head"><div><span class="ams-ad-panel-kicker">Service desk</span><h2>Operational workload</h2><p>Open versus total records by workflow.</p></div></header>
            <div class="ams-ad-panel-body" id="ams-ad-workload">
                <div class="ams-ad-skeleton" aria-hidden="true"></div>
            </div>
        </section>

        <section class="ams-ad-panel" id="ams-ad-portfolio-panel">
            <header class="ams-ad-panel-head"><div><span class="ams-ad-panel-kicker">Inventory</span><h2>Asset portfolio</h2><p>Nature, availability and category distribution.</p></div></header>
            <div class="ams-ad-panel-body ams-ad-portfolio" id="ams-ad-portfolio">
                <div class="ams-ad-skeleton" aria-hidden="true"></div>
            </div>
        </section>

        <section class="ams-ad-panel" id="ams-ad-lifecycle-panel">
            <header class="ams-ad-panel-head"><div><span class="ams-ad-panel-kicker">Position</span><h2>Asset lifecycle</h2><p>Current lifecycle status distribution.</p></div></header>
            <div class="ams-ad-panel-body" id="ams-ad-lifecycle">
                <div class="ams-ad-skeleton" aria-hidden="true"></div>
            </div>
        </section>

        <section class="ams-ad-panel" id="ams-ad-upcoming-panel">
            <header class="ams-ad-panel-head"><div><span class="ams-ad-panel-kicker">Schedule</span><h2>Upcoming &amp; overdue</h2><p>Maintenance and renewal signals by due date.</p></div></header>
            <div class="ams-ad-panel-body" id="ams-ad-upcoming">
                <div class="ams-ad-skeleton" aria-hidden="true"></div>
            </div>
        </section>

        <section class="ams-ad-panel" id="ams-ad-ops-panel">
            <header class="ams-ad-panel-head"><div><span class="ams-ad-panel-kicker">Navigation</span><h2>Quick operations</h2><p>Frequent administration workflows.</p></div></header>
            <div class="ams-ad-panel-body">
                <div class="ams-ad-shortcuts" id="ams-ad-shortcuts">
                    <button type="button" class="ams-ad-shortcut" data-page-jump="asset-registration"><span data-icon="barcode"></span><span><strong>Register asset</strong><small>Create a portfolio record</small></span></button>
                    <button type="button" class="ams-ad-shortcut" data-page-jump="assignments"><span data-icon="user-check"></span><span><strong>Assign asset</strong><small>Set active custody</small></span></button>
                    <button type="button" class="ams-ad-shortcut" data-page-jump="transfers"><span data-icon="arrow-left-right"></span><span><strong>Transfer</strong><small>Move current custody</small></span></button>
                    <button type="button" class="ams-ad-shortcut" data-page-jump="returns-recovery"><span data-icon="package-minus"></span><span><strong>Return / recovery</strong><small>Recover assigned assets</small></span></button>
                    <button type="button" class="ams-ad-shortcut" data-page-jump="maintenance"><span data-icon="wrench"></span><span><strong>Maintenance</strong><small>Review service work</small></span></button>
                    <button type="button" class="ams-ad-shortcut" data-page-jump="incidents"><span data-icon="shield-alert"></span><span><strong>Incidents</strong><small>Review damage or loss</small></span></button>
                    <button type="button" class="ams-ad-shortcut" data-page-jump="disposal"><span data-icon="trash-2"></span><span><strong>Disposal</strong><small>Manage retirement</small></span></button>
                    <button type="button" class="ams-ad-shortcut" data-page-jump="audits"><span data-icon="clipboard-check"></span><span><strong>Audit</strong><small>Review verification work</small></span></button>
                </div>
            </div>
        </section>

        <section class="ams-ad-panel" id="ams-ad-activity-panel">
            <header class="ams-ad-panel-head"><div><span class="ams-ad-panel-kicker">Audit trail</span><h2>Recent activity</h2><p>Latest recorded asset events.</p></div></header>
            <div class="ams-ad-panel-body" id="ams-ad-activity">
                <div class="ams-ad-skeleton" aria-hidden="true"></div>
            </div>
        </section>
    </div>
</div>
