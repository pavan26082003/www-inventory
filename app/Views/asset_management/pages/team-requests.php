<?php require_once __DIR__ . '/_helpers.php'; ?>

<div id="ams-asset-requests-root" class="ams-team-review-queue" data-ams-request-role="team-lead">
    <header class="ams-request-page-head">
        <div class="ams-request-page-title">
            <span class="ams-request-page-eyebrow">Team lead workspace</span>
            <h1>Review queue</h1>
            <p>Review team asset requests, repairs and digital renewals in one compact operational list. For repairs, Approve &amp; forward sends the request to Asset Admin.</p>
        </div>
        <button type="button" class="ams-btn ams-btn-secondary" id="ams-tl-refresh"><span data-icon="refresh-cw"></span>Refresh</button>
    </header>

    <section class="ams-request-summary ams-request-summary-admin" id="ams-tl-stats" aria-label="Team request summary">
        <article class="ams-request-metric ams-request-metric-primary"><span class="ams-request-metric-icon"><span data-icon="files"></span></span><div><small>Team requests</small><strong id="ams-tl-total">0</strong><span>Current department queue</span></div></article>
        <article class="ams-request-metric ams-request-metric-warning"><span class="ams-request-metric-icon"><span data-icon="user-check"></span></span><div><small>Awaiting review</small><strong id="ams-tl-pending">0</strong><span>Decision required</span></div></article>
        <article class="ams-request-metric ams-request-metric-success"><span class="ams-request-metric-icon"><span data-icon="forward"></span></span><div><small>Forwarded</small><strong id="ams-tl-forwarded">0</strong><span>Sent to Admin</span></div></article>
        <article class="ams-request-metric ams-request-metric-progress"><span class="ams-request-metric-icon"><span data-icon="loader-circle"></span></span><div><small>In progress</small><strong id="ams-tl-progress">0</strong><span>Approved or completing</span></div></article>
        <article class="ams-request-metric ams-request-metric-closed"><span class="ams-request-metric-icon"><span data-icon="circle-x"></span></span><div><small>Closed</small><strong id="ams-tl-closed">0</strong><span>Rejected or cancelled</span></div></article>
    </section>

    <section class="ams-request-panel" id="ams-tl-denied" hidden>
        <div class="ams-empty-state">
            <strong>Team Lead access required</strong>
            <span>This page is only available to Team Leads. Contact your Asset Management admin if you need lead permissions.</span>
        </div>
    </section>

    <section class="ams-request-panel" id="ams-tl-workspace">
        <header class="ams-request-panel-head">
            <div class="ams-request-panel-title">
                <span class="ams-request-panel-icon"><span data-icon="clipboard-check"></span></span>
                <div><span class="ams-request-panel-kicker">Review queue</span><h2>Team member requests</h2><p>Select a row to view complete details. Review actions remain available in the details window.</p></div>
            </div>
            <span class="ams-request-register-count" id="ams-tl-count">0 requests</span>
        </header>

        <div class="ams-request-toolbar">
            <label class="ams-request-search"><span data-icon="search"></span><input type="search" id="ams-tl-search" placeholder="Search request, employee or asset" autocomplete="off" aria-label="Search team requests"></label>
            <label class="ams-request-filter"><span>Request type</span><select id="ams-tl-request-type" aria-label="Request type">
                <option value="">All request types</option><option value="asset_request">Asset request</option><option value="repair">Physical repair</option><option value="digital_renewal">Digital renewal / upgrade</option>
            </select></label>
            <label class="ams-request-filter"><span>Approval stage</span><select id="ams-tl-status" aria-label="Approval stage">
                <option value="">All stages</option><option value="pending_lead">Awaiting your review</option><option value="forwarded">Forwarded to Admin</option><option value="in_progress">In progress</option><option value="completed">Completed</option><option value="rejected">Rejected / cancelled</option>
            </select></label>
            <label class="ams-request-filter"><span>Asset type</span><select id="ams-tl-type" aria-label="Asset type">
                <option value="">All asset types</option><option value="physical">Physical</option><option value="digital">Digital</option>
            </select></label>
            <button type="button" class="ams-btn ams-btn-secondary" id="ams-tl-filter-refresh"><span data-icon="refresh-cw"></span>Refresh</button>
        </div>

        <div class="ams-request-table-wrap">
            <table class="ams-request-table ams-team-request-table">
                <colgroup><col style="width:13%"><col style="width:15%"><col style="width:20%"><col style="width:13%"><col style="width:16%"><col style="width:13%"><col style="width:10%"></colgroup>
                <thead><tr><th>Request</th><th>Requester</th><th>Asset</th><th>Type &amp; priority</th><th>Lead stage</th><th>Fulfillment</th><th>Action</th></tr></thead>
                <tbody id="ams-tl-rows"><tr><td colspan="7" class="ams-empty">Loading team requests…</td></tr></tbody>
            </table>
        </div>
        <footer class="ams-request-table-footer"><span>Showing the current filtered queue</span><div class="ams-pager" id="ams-tl-pager"></div></footer>
    </section>
</div>

<dialog class="ams-dialog ams-review-dialog" id="ams-tl-review-dialog">
    <form method="dialog">
        <header class="ams-review-dialog-header">
            <div>
                <span class="ams-eyebrow">Team Lead review</span>
                <h2 id="ams-tl-review-title">Asset request</h2>
                <p id="ams-tl-review-subtitle">Review the request, then approve or reject.</p>
            </div>
            <button type="button" class="ams-icon-btn" data-tl-close aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-review-dialog-body">
            <div class="ams-route-status-banner" id="ams-tl-route-banner"></div>
            <div class="ams-detail-grid ams-review-detail-grid" id="ams-tl-review-details"></div>

            <section class="ams-admin-review-box" id="ams-tl-review-box" hidden>
                <div class="ams-admin-review-copy">
                    <strong>Your decision</strong>
                    <p>Approve forwards this request to Asset Management Admin. Reject requires a reason and closes the request.</p>
                </div>
                <label class="ams-admin-review-note">
                    <span>Review note</span>
                    <textarea id="ams-tl-review-comment" rows="3" placeholder="Optional for approve; required when rejecting"></textarea>
                </label>
            </section>

            <div class="ams-tracking-timeline-wrap">
                <h3>Request timeline</h3>
                <div class="ams-tracking-timeline" id="ams-tl-review-timeline"></div>
            </div>
        </div>
        <footer class="ams-review-dialog-actions">
            <span class="ams-review-help" id="ams-tl-review-footer-help">Approve to send to Admin, or reject with a reason.</span>
            <div class="ams-admin-review-actions" id="ams-tl-review-actions" hidden>
                <button type="button" class="ams-btn ams-btn-danger" id="ams-tl-reject"><span data-icon="x-circle"></span>Reject</button>
                <button type="button" class="ams-btn ams-btn-primary" id="ams-tl-approve"><span data-icon="check-circle-2"></span>Approve &amp; forward</button>
            </div>
            <button type="button" class="ams-btn ams-btn-secondary" data-tl-close>Close</button>
        </footer>
    </form>
</dialog>

<?php require __DIR__ . '/_wf-drawer.php'; ?>
