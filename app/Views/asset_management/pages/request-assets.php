<?php
require_once __DIR__ . '/_helpers.php';
?>
<div id="ams-request-assets-root" data-ams-request-role="staff">
    <header class="ams-request-page-head">
        <div class="ams-request-page-title">
            <span class="ams-request-page-eyebrow">Employee self service</span>
            <h1>Asset requests</h1>
            <p>Request equipment or digital access, then follow approval and fulfillment from one place.</p>
        </div>
        <button type="button" class="ams-btn ams-btn-primary" id="ams-open-request">
            <span data-icon="package-plus"></span>New request
        </button>
    </header>

    <section class="ams-request-summary ams-request-summary-staff" aria-label="My request summary">
        <article class="ams-request-metric ams-request-metric-primary">
            <span class="ams-request-metric-icon"><span data-icon="inbox"></span></span>
            <div><small>Total requests</small><strong id="ams-self-total">0</strong><span>All submitted and draft records</span></div>
        </article>
        <article class="ams-request-metric ams-request-metric-warning">
            <span class="ams-request-metric-icon"><span data-icon="refresh-cw"></span></span>
            <div><small>Pending review</small><strong id="ams-self-pending">0</strong><span>Waiting for approval</span></div>
        </article>
        <article class="ams-request-metric ams-request-metric-success">
            <span class="ams-request-metric-icon"><span data-icon="shield-check"></span></span>
            <div><small>Approved</small><strong id="ams-self-approved">0</strong><span>Approved by Asset Management</span></div>
        </article>
        <article class="ams-request-metric ams-request-metric-closed">
            <span class="ams-request-metric-icon"><span data-icon="shield-alert"></span></span>
            <div><small>Closed without approval</small><strong id="ams-self-closed">0</strong><span>Rejected or cancelled</span></div>
        </article>
    </section>

    <section class="ams-request-panel" id="ams-lead-request-section" hidden>
        <header class="ams-request-panel-head">
            <div class="ams-request-panel-title">
                <span class="ams-request-panel-icon"><span data-icon="users"></span></span>
                <div><span class="ams-request-panel-kicker">Team lead queue</span><h2>Requests awaiting your review</h2><p>Approve requests for Admin review or reject them with a reason.</p></div>
            </div>
            <button type="button" class="ams-icon-btn" id="ams-refresh-lead-requests" title="Refresh team requests" aria-label="Refresh team requests"><span data-icon="refresh-cw"></span></button>
        </header>
        <div class="ams-request-table-wrap ams-request-table-wrap-lead">
            <table class="ams-request-table ams-request-lead-table">
                <thead>
                <tr>
                    <th>Request</th>
                    <th>Requester</th>
                    <th>Asset</th>
                    <th>Type &amp; priority</th>
                    <th>Requested</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody id="ams-lead-request-rows">
                <tr><td colspan="6" class="ams-empty">Loading team requests…</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="ams-request-panel ams-request-history-panel">
        <header class="ams-request-panel-head">
            <div class="ams-request-panel-title">
                <span class="ams-request-panel-icon"><span data-icon="clipboard-check"></span></span>
                <div><span class="ams-request-panel-kicker">Request history</span><h2>My requests</h2><p>Draft requests remain editable. Submitted requests can be cancelled until approval.</p></div>
            </div>
            <button type="button" class="ams-icon-btn" id="ams-refresh-my-requests" title="Refresh my requests" aria-label="Refresh my requests"><span data-icon="refresh-cw"></span></button>
        </header>
        <div class="ams-request-table-wrap">
            <table class="ams-request-table ams-request-self-table">
                <thead>
                <tr>
                    <th>Request</th>
                    <th>Asset</th>
                    <th>Type &amp; priority</th>
                    <th>Dates</th>
                    <th>Approval</th>
                    <th>Fulfillment</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody id="ams-my-request-rows">
                <tr><td colspan="7" class="ams-empty">Loading your recent asset requests…</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

<dialog class="ams-dialog ams-review-dialog ams-staff-request-detail-dialog" id="ams-staff-request-detail-dialog">
    <form method="dialog">
        <header class="ams-review-dialog-header">
            <div>
                <span class="ams-eyebrow" id="ams-staff-request-detail-eyebrow">My asset request</span>
                <h2 id="ams-staff-request-detail-title">Asset request</h2>
                <p id="ams-staff-request-detail-subtitle">Complete request details and progress.</p>
            </div>
            <button type="button" class="ams-icon-btn" data-staff-detail-close aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-review-dialog-body">
            <div class="ams-route-status-banner" id="ams-staff-request-detail-banner"></div>
            <div class="ams-detail-grid ams-review-detail-grid" id="ams-staff-request-detail-fields"></div>
            <div class="ams-tracking-timeline-wrap">
                <h3>Request timeline</h3>
                <div class="ams-tracking-timeline" id="ams-staff-request-detail-timeline"></div>
            </div>
        </div>
        <footer class="ams-review-dialog-actions">
            <span class="ams-review-help">Select a request row at any time to reopen these details.</span>
            <button type="button" class="ams-btn ams-btn-secondary" data-staff-detail-close>Close</button>
        </footer>
    </form>
</dialog>

<?php include __DIR__ . '/_asset-request-dialog.php'; ?>
