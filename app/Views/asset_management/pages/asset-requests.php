<?php
require_once __DIR__ . '/_helpers.php';
?>
<div id="ams-asset-requests-root" data-ams-request-role="admin">
    <header class="ams-request-page-head">
        <div class="ams-request-page-title">
            <span class="ams-request-page-eyebrow">Administration workspace</span>
            <h1>Asset request inbox</h1>
            <p>Review staff requests, record decisions and continue fulfillment from a single operational queue.</p>
        </div>
        <button type="button" class="ams-btn ams-btn-primary" id="ams-admin-request-asset">
            <span data-icon="package-plus"></span>New request
        </button>
    </header>

    <section class="ams-request-summary ams-request-summary-admin" aria-label="Asset request queue summary">
        <article class="ams-request-metric ams-request-metric-primary">
            <span class="ams-request-metric-icon"><span data-icon="inbox"></span></span>
            <div><small>All requests</small><strong id="ams-admin-total">0</strong><span>Current request register</span></div>
        </article>
        <article class="ams-request-metric ams-request-metric-warning">
            <span class="ams-request-metric-icon"><span data-icon="shield-alert"></span></span>
            <div><small>Awaiting approval</small><strong id="ams-admin-pending">0</strong><span>Decision required</span></div>
        </article>
        <article class="ams-request-metric ams-request-metric-success">
            <span class="ams-request-metric-icon"><span data-icon="shield-check"></span></span>
            <div><small>Approved / routed</small><strong id="ams-admin-approved">0</strong><span>Ready for fulfillment</span></div>
        </article>
        <article class="ams-request-metric ams-request-metric-progress">
            <span class="ams-request-metric-icon"><span data-icon="refresh-cw"></span></span>
            <div><small>In progress</small><strong id="ams-admin-progress">0</strong><span>Acquisition or assignment</span></div>
        </article>
        <article class="ams-request-metric ams-request-metric-closed">
            <span class="ams-request-metric-icon"><span data-icon="x"></span></span>
            <div><small>Closed</small><strong id="ams-admin-closed">0</strong><span>Rejected or cancelled</span></div>
        </article>
    </section>

    <section class="ams-request-panel ams-admin-request-register">
        <header class="ams-request-panel-head ams-request-panel-head-register">
            <div class="ams-request-panel-title">
                <span class="ams-request-panel-icon"><span data-icon="clipboard-check"></span></span>
                <div><span class="ams-request-panel-kicker">Operational queue</span><h2>Requests requiring review or fulfillment</h2><p>Approve or reject first, then continue with assignment, procurement or digital acquisition.</p></div>
            </div>
            <span class="ams-request-register-count" id="ams-admin-request-count">0 requests</span>
        </header>

        <div class="ams-request-toolbar">
            <label class="ams-request-search">
                <span data-icon="search"></span>
                <input type="search" id="ams-admin-request-search" placeholder="Search request, employee or asset" aria-label="Search asset requests">
            </label>
            <label class="ams-request-filter">
                <span>Request status</span>
                <select id="ams-admin-request-status" aria-label="Request status">
                    <option value="">All statuses</option>
                    <option value="submitted">Submitted</option>
                    <option value="under_review">Under review</option>
                    <option value="rejected">Rejected</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="completed">Completed</option>
                </select>
            </label>
            <label class="ams-request-filter">
                <span>Asset type</span>
                <select id="ams-admin-request-type" aria-label="Asset type">
                    <option value="">All asset types</option>
                    <option value="physical">Physical</option>
                    <option value="digital">Digital</option>
                </select>
            </label>
            <button type="button" class="ams-btn ams-btn-secondary" id="ams-admin-request-refresh"><span data-icon="refresh-cw"></span>Refresh</button>
        </div>

        <div class="ams-request-table-wrap ams-admin-request-table-wrap">
            <table class="ams-request-table ams-asset-request-table">
                <colgroup>
                    <col style="width:12%">
                    <col style="width:14%">
                    <col style="width:17%">
                    <col style="width:22%">
                    <col style="width:8%">
                    <col style="width:12%">
                    <col style="width:15%">
                </colgroup>
                <thead><tr>
                    <th>Request</th><th>Requested by</th><th>Asset</th><th>Workflow</th><th>Priority</th><th>Fulfillment</th><th>Action</th>
                </tr></thead>
                <tbody id="ams-admin-request-rows"><tr><td colspan="7" class="ams-empty">Loading asset requests…</td></tr></tbody>
            </table>
        </div>
        <footer class="ams-request-table-footer"><span>Showing the current filtered queue</span><div class="ams-pager" id="ams-admin-request-pager"></div></footer>
    </section>
</div>

<dialog class="ams-dialog ams-review-dialog" id="ams-request-status-dialog">
    <form method="dialog">
        <header class="ams-review-dialog-header">
            <div><span class="ams-eyebrow">Asset request review</span><h2 id="ams-request-status-title">Asset request</h2><p id="ams-request-status-subtitle">Review and route only after approval.</p></div>
            <button type="button" class="ams-icon-btn" data-status-close aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-review-dialog-body">
            <div class="ams-route-status-banner" id="ams-admin-route-banner"></div>
            <div class="ams-detail-grid ams-review-detail-grid" id="ams-request-status-details"></div>

            <section class="ams-admin-review-box" id="ams-admin-fulfillment-actions" hidden></section>

            <section class="ams-admin-review-box" id="ams-admin-review-box" hidden>
                <div class="ams-admin-review-copy">
                    <strong>Admin decision</strong>
                    <p id="ams-admin-review-help">Approve or Reject only. After approval, Need Procurement and Assign become available.</p>
                </div>
                <label class="ams-admin-review-note">
                    <span>Review note</span>
                    <textarea id="ams-admin-review-comment" rows="3" placeholder="Required when rejecting; optional when approving"></textarea>
                </label>
            </section>

            <div class="ams-tracking-timeline-wrap">
                <h3>Request timeline</h3>
                <div class="ams-tracking-timeline" id="ams-request-status-timeline"></div>
            </div>
        </div>
        <footer class="ams-review-dialog-actions">
            <span class="ams-review-help" id="ams-admin-review-footer-help">Approve or Reject first. After approval, Need Procurement and Assign appear.</span>
            <div class="ams-admin-review-actions" id="ams-admin-review-actions" hidden>
                <button type="button" class="ams-btn ams-btn-danger" id="ams-admin-reject-request"><span data-icon="x"></span>Reject</button>
                <button type="button" class="ams-btn ams-btn-primary" id="ams-admin-approve-request"><span data-icon="shield-check"></span>Approve</button>
            </div>
            <div class="ams-admin-post-approval-actions" id="ams-admin-post-approval-actions" hidden>
                <button type="button" class="ams-btn ams-btn-secondary" id="ams-admin-need-procurement" hidden><span data-icon="shopping-cart"></span>Need procurement</button>
                <button type="button" class="ams-btn ams-btn-primary" id="ams-admin-goto-assignment" data-page="assignments" hidden><span data-icon="user-check"></span>Assign</button>
            </div>
            <button type="button" class="ams-btn ams-btn-secondary" data-status-close>Close</button>
        </footer>
    </form>
</dialog>

<?php include __DIR__ . '/_asset-request-dialog.php'; ?>
