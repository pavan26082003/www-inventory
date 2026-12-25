<?php require_once __DIR__ . '/_helpers.php'; ?>

<div id="ams-my-assets-root">
    <header class="ams-my-assets-page-head">
        <div>
            <span class="ams-my-assets-eyebrow">Employee self service</span>
            <h1>My assets</h1>
            <p>View equipment and digital access assigned to you, including shared assets under your accountability.</p>
        </div>
        <button type="button" class="ams-btn ams-btn-secondary" id="ams-my-assets-refresh"><span data-icon="refresh-cw"></span>Refresh</button>
    </header>

    <section class="ams-my-assets-summary" aria-label="My asset summary">
        <article class="ams-my-assets-metric is-primary"><span class="ams-my-assets-metric-icon"><span data-icon="boxes"></span></span><div><small>Total assets</small><strong id="ams-my-assets-total">0</strong><span>All active custody</span></div></article>
        <article class="ams-my-assets-metric"><span class="ams-my-assets-metric-icon"><span data-icon="user-check"></span></span><div><small>Assigned to me</small><strong id="ams-my-assets-assigned">0</strong><span>Personal custody</span></div></article>
        <article class="ams-my-assets-metric is-warning"><span class="ams-my-assets-metric-icon"><span data-icon="building-2"></span></span><div><small>Accountability</small><strong id="ams-my-assets-accountable">0</strong><span>Shared assets</span></div></article>
        <article class="ams-my-assets-metric"><span class="ams-my-assets-metric-icon"><span data-icon="laptop"></span></span><div><small>Physical</small><strong id="ams-my-assets-physical">0</strong><span>Equipment and devices</span></div></article>
        <article class="ams-my-assets-metric"><span class="ams-my-assets-metric-icon"><span data-icon="cloud"></span></span><div><small>Digital</small><strong id="ams-my-assets-digital">0</strong><span>Licences and access</span></div></article>
    </section>

    <section class="ams-my-assets-panel">
        <header class="ams-my-assets-panel-head">
            <div class="ams-my-assets-panel-title">
                <span class="ams-my-assets-panel-icon"><span data-icon="clipboard-check"></span></span>
                <div><span class="ams-my-assets-kicker">Custody register</span><h2>Assets assigned to me</h2><p>Select a row to view the complete asset and assignment record.</p></div>
            </div>
            <span class="ams-my-assets-count" id="ams-my-assets-count">0 assets</span>
        </header>

        <div class="ams-my-assets-toolbar">
            <label class="ams-my-assets-search"><span data-icon="search"></span><input type="search" id="ams-my-assets-search" placeholder="Search asset, tag or serial" aria-label="Search my assets"></label>
            <label class="ams-my-assets-filter"><span>Custody</span><select id="ams-my-assets-custody" aria-label="Custody filter"><option value="">All my assets</option><option value="assigned">Assigned to me</option><option value="accountability">Accountability</option></select></label>
            <label class="ams-my-assets-filter"><span>Asset nature</span><select id="ams-my-assets-nature" aria-label="Asset nature"><option value="">All asset types</option><option value="physical">Physical</option><option value="digital">Digital</option></select></label>
            <button type="button" class="ams-btn ams-btn-secondary" id="ams-my-assets-filter-refresh"><span data-icon="refresh-cw"></span>Refresh</button>
        </div>

        <div class="ams-my-assets-table-wrap">
            <table class="ams-my-assets-table">
                <colgroup><col style="width:20%"><col style="width:15%"><col style="width:14%"><col style="width:17%"><col style="width:12%"><col style="width:22%"></colgroup>
                <thead><tr><th>Asset</th><th>Type &amp; category</th><th>Custody</th><th>Location</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody id="ams-my-assets-rows"><tr><td colspan="6" class="ams-empty">Loading assigned assets…</td></tr></tbody>
            </table>
        </div>
    </section>
</div>

<dialog class="ams-dialog ams-my-asset-dialog" id="ams-my-asset-dialog">
    <form method="dialog">
        <header class="ams-my-asset-dialog-head">
            <div><span class="ams-my-assets-eyebrow" id="ams-my-asset-detail-eyebrow">Assigned asset</span><h2 id="ams-my-asset-detail-title">Asset</h2><p id="ams-my-asset-detail-subtitle"></p></div>
            <button type="button" class="ams-icon-btn" data-my-asset-close aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-my-asset-dialog-body">
            <div class="ams-my-asset-status" id="ams-my-asset-detail-status"></div>
            <div class="ams-my-asset-detail-grid" id="ams-my-asset-detail-fields"></div>
            <section class="ams-my-asset-timeline-section"><h3>Asset history</h3><div class="ams-tracking-timeline" id="ams-my-asset-detail-timeline"></div></section>
        </div>
        <footer class="ams-my-asset-dialog-actions">
            <div class="ams-my-assets-actions" id="ams-my-asset-detail-actions"></div>
            <button type="button" class="ams-btn ams-btn-secondary" data-my-asset-close>Close</button>
        </footer>
    </form>
</dialog>
