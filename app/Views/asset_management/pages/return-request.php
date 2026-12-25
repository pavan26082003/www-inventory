<?php
require_once __DIR__ . '/_helpers.php';
$isTeamLead = strtolower((string) ($module_user['role'] ?? '')) === 'operator';
ams_page_header(
    'Asset services',
    'Return Request',
    $isTeamLead
        ? 'Request returns for your or your team’s assets. After Admin approves, only the asset holder can Submit.'
        : 'Request a return for assets assigned to you. After Admin approves, Submit the asset, then Admin marks Received.',
    '<div class="ams-head-actions">'
        . '<button type="button" class="ams-btn ams-btn-secondary" id="ams-return-refresh"><span data-icon="refresh-cw"></span>Refresh</button>'
        . '<button type="button" class="ams-btn ams-btn-primary" id="ams-return-open-request"><span data-icon="package-minus"></span>New return request</button>'
        . '</div>'
);
?>

<div class="ams-transfer-workspace" id="ams-return-root" data-return-mode="staff" data-return-lead="<?= $isTeamLead ? '1' : '0' ?>">
    <section class="ams-transfer-process" aria-label="Return approval flow">
        <div class="ams-transfer-process-copy">
            <span class="ams-transfer-process-icon"><span data-icon="package-minus"></span></span>
            <div>
                <strong><?= $isTeamLead ? 'Team Lead can request · Holder must submit' : 'Request → Approve → Submit → Received' ?></strong>
                <small><?= $isTeamLead
                    ? 'You may request returns for yourself or your team. After Admin approval, only the person holding the asset can Submit.'
                    : 'You request the return. After Admin approves, you Submit the asset. Admin then marks Received.' ?></small>
            </div>
        </div>
        <ol>
            <li class="is-current"><span>1</span><div><strong>Return request</strong><small><?= $isTeamLead ? 'Own or team asset' : 'Your assigned asset' ?></small></div></li>
            <li><span>2</span><div><strong>Admin approve</strong><small>Authorize the return</small></div></li>
            <li><span>3</span><div><strong>Holder submits</strong><small>Only the asset holder</small></div></li>
            <li><span>4</span><div><strong>Admin received</strong><small>Custody released</small></div></li>
        </ol>
    </section>

    <section class="ams-transfer-kpis ams-transfer-kpis-staff" aria-label="Return summary">
        <article><span class="ams-transfer-kpi-icon is-warning"><span data-icon="package-check"></span></span><div><small>Action needed</small><strong data-return-stat="action_needed">0</strong><em>Approved — submit asset</em></div></article>
        <article><span class="ams-transfer-kpi-icon is-info"><span data-icon="shield-check"></span></span><div><small>Awaiting Admin</small><strong data-return-stat="awaiting_admin">0</strong><em>Pending decision / receipt</em></div></article>
        <article><span class="ams-transfer-kpi-icon is-success"><span data-icon="circle-check-big"></span></span><div><small>Returned</small><strong data-return-stat="completed">0</strong><em>Custody released</em></div></article>
        <article><span class="ams-transfer-kpi-icon is-neutral"><span data-icon="files"></span></span><div><small>Total</small><strong data-return-stat="total">0</strong><em>All requests</em></div></article>
    </section>

    <section class="ams-transfer-register" id="ams-return-admin-notices" hidden>
        <header class="ams-transfer-register-head">
            <div>
                <h2>Ready to submit</h2>
                <p>Admin approved these returns. Submit only if you currently hold the asset.</p>
            </div>
            <span class="ams-transfer-count"><span data-return-count="notices">0</span> open</span>
        </header>
        <div class="ams-transfer-table-wrap">
            <table class="ams-transfer-table">
                <thead><tr><th>Notice</th><th>Asset</th><th>Reason</th><th>Status</th><th>Raised</th><th class="ams-transfer-action-col">Action</th></tr></thead>
                <tbody id="ams-return-notice-rows"></tbody>
            </table>
        </div>
    </section>

    <section class="ams-transfer-register">
        <header class="ams-transfer-register-head">
            <div>
                <h2>My return activity</h2>
                <p>Your own return requests and Admin notices that involve you.</p>
            </div>
            <span class="ams-transfer-count" id="ams-return-result-count">0 requests</span>
        </header>
        <div class="ams-transfer-toolbar ams-transfer-toolbar-staff">
            <label class="ams-transfer-search"><span data-icon="search"></span><input type="search" id="ams-return-search" placeholder="Search request, asset or holder"></label>
            <select id="ams-return-status-filter" aria-label="Filter by status">
                <option value="">All statuses</option>
                <option value="approved">Action needed</option>
                <option value="submitted">Awaiting Admin</option>
                <option value="in_progress">Submitted</option>
                <option value="completed">Returned</option>
                <option value="rejected">Rejected</option>
                <option value="cancelled">Cancelled</option>
            </select>
            <button type="button" class="ams-btn ams-btn-secondary" id="ams-return-clear-filters">Clear</button>
        </div>
        <div class="ams-transfer-table-wrap">
            <table class="ams-transfer-table">
                <thead><tr><th>Request</th><th>Asset</th><th>Current holder</th><th>Condition</th><th>Status</th><th>Updated</th><th class="ams-transfer-action-col">Action</th></tr></thead>
                <tbody id="ams-return-my-rows"></tbody>
            </table>
        </div>
    </section>
</div>

<dialog class="ams-transfer-dialog" id="ams-return-request-dialog">
    <form method="dialog" id="ams-return-request-form">
        <header class="ams-transfer-dialog-head">
            <div class="ams-transfer-dialog-title">
                <span class="ams-transfer-dialog-icon"><span data-icon="package-minus"></span></span>
                <div>
                    <span class="ams-eyebrow">Return request</span>
                    <h2>Request asset return</h2>
                    <p><?= $isTeamLead ? 'Select an asset assigned to you or a team member.' : 'Select an asset currently assigned to you.' ?></p>
                </div>
            </div>
            <button type="button" class="ams-icon-btn" data-return-close="request" aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-transfer-dialog-body">
            <section class="ams-transfer-form-section">
                <header><span>1</span><div><h3>Asset type</h3><p>Physical hardware or digital license seats.</p></div></header>
                <div class="ams-transfer-mode-cards" role="group" aria-label="Asset nature">
                    <button type="button" class="ams-transfer-mode-card is-active" data-return-nature=""><span data-icon="layers"></span><strong>All types</strong><small>Show every assigned asset</small></button>
                    <button type="button" class="ams-transfer-mode-card" data-return-nature="physical"><span data-icon="laptop"></span><strong>Physical</strong><small>Devices and equipment</small></button>
                    <button type="button" class="ams-transfer-mode-card" data-return-nature="digital"><span data-icon="cloud"></span><strong>Digital</strong><small>Licenses and subscriptions</small></button>
                </div>
            </section>
            <section class="ams-transfer-form-section">
                <header><span>2</span><div><h3>Assigned asset</h3><p><?= $isTeamLead ? 'Your assets and team assets are listed separately.' : 'Only assets in your custody appear here.' ?></p></div></header>
                <div class="ams-transfer-asset-options" id="ams-return-request-assets">
                    <div class="ams-transfer-inline-empty">Loading assigned assets…</div>
                </div>
            </section>
            <section class="ams-transfer-form-section" id="ams-return-condition-section" hidden>
                <header><span>3</span><div><h3>Return details</h3><p>Describe the asset condition and reason for return.</p></div></header>
                <label class="ams-transfer-field">
                    <span>Asset condition *</span>
                    <select id="ams-return-condition" required>
                        <option value="good">Good — fully functional</option>
                        <option value="fair">Fair — minor wear, usable</option>
                        <option value="damaged">Damaged — needs repair</option>
                        <option value="not_applicable">N/A — digital / license seat</option>
                    </select>
                </label>
                <label class="ams-transfer-field">
                    <span>Reason for return *</span>
                    <textarea id="ams-return-reason" rows="3" required placeholder="Explain why this asset should be returned (role change, project end, replacement, etc.)"></textarea>
                </label>
            </section>
        </div>
        <footer class="ams-transfer-dialog-footer">
            <span><span data-icon="info"></span>Custody stays with the holder until Admin approves.</span>
            <div>
                <button type="button" class="ams-btn ams-btn-secondary" data-return-close="request">Cancel</button>
                <button type="submit" class="ams-btn ams-btn-primary" id="ams-return-request-submit"><span data-icon="send"></span>Send to Admin</button>
            </div>
        </footer>
    </form>
</dialog>

<dialog class="ams-transfer-dialog ams-transfer-review-dialog" id="ams-return-detail-dialog">
    <form method="dialog">
        <header class="ams-transfer-dialog-head">
            <div class="ams-transfer-dialog-title">
                <span class="ams-transfer-dialog-icon"><span data-icon="eye"></span></span>
                <div><span class="ams-eyebrow">Return request</span><h2 id="ams-return-detail-title">Request</h2><p id="ams-return-detail-subtitle"></p></div>
            </div>
            <button type="button" class="ams-icon-btn" data-return-close="detail" aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-transfer-dialog-body">
            <div class="ams-transfer-status-track" id="ams-return-status-track"></div>
            <section class="ams-transfer-review-card">
                <header><h3>Request details</h3><span class="ams-chip" id="ams-return-detail-chip">Status</span></header>
                <div class="ams-transfer-review-grid" id="ams-return-detail-grid"></div>
            </section>
        </div>
        <footer class="ams-transfer-dialog-footer">
            <span id="ams-return-detail-note"><span data-icon="shield-check"></span>Admin releases custody after the holder submits and Admin marks Received.</span>
            <div>
                <button type="button" class="ams-btn ams-btn-secondary" data-return-close="detail">Close</button>
                <button type="button" class="ams-btn ams-btn-danger" id="ams-return-cancel-request" hidden>Cancel request</button>
                <button type="button" class="ams-btn ams-btn-primary" id="ams-return-staff-submit" hidden><span data-icon="package-check"></span>I’ve submitted the asset</button>
            </div>
        </footer>
    </form>
</dialog>
