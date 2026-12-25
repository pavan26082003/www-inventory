<?php
require_once __DIR__ . '/_helpers.php';
ams_page_header(
    'Operations',
    'Returns & Recovery',
    'Approve return requests, wait for the asset holder to submit, then mark Received to release custody.',
    '<div class="ams-head-actions">'
        . '<button type="button" class="ams-btn ams-btn-secondary" id="ams-return-refresh"><span data-icon="refresh-cw"></span>Refresh</button>'
        . '<button type="button" class="ams-btn ams-btn-primary" id="ams-return-open-recovery"><span data-icon="bell"></span>Notify staff to return</button>'
        . '</div>'
);
?>

<div class="ams-transfer-workspace" id="ams-return-root" data-return-mode="admin">
    <section class="ams-transfer-process" aria-label="Return approval flow">
        <div class="ams-transfer-process-copy">
            <span class="ams-transfer-process-icon"><span data-icon="package-minus"></span></span>
            <div>
                <strong>Controlled return workflow</strong>
                <small>Approve the request, wait for the holder to submit the asset, then mark Received to unassign.</small>
            </div>
        </div>
        <ol>
            <li><span>1</span><div><strong>Return request</strong><small>Staff, Team Lead or Admin</small></div></li>
            <li class="is-current"><span>2</span><div><strong>Admin approve</strong><small>Authorize the return</small></div></li>
            <li><span>3</span><div><strong>Holder submits</strong><small>Only the asset holder</small></div></li>
            <li><span>4</span><div><strong>Admin received</strong><small>Release custody</small></div></li>
        </ol>
    </section>

    <section class="ams-transfer-kpis" aria-label="Return summary">
        <article><span class="ams-transfer-kpi-icon is-warning"><span data-icon="inbox"></span></span><div><small>Open returns</small><strong data-return-stat="awaiting_admin">0</strong><em>Awaiting approval or receipt</em></div></article>
        <article><span class="ams-transfer-kpi-icon is-success"><span data-icon="circle-check-big"></span></span><div><small>Returned</small><strong data-return-stat="completed">0</strong><em>Custody released</em></div></article>
        <article><span class="ams-transfer-kpi-icon is-physical"><span data-icon="laptop"></span></span><div><small>Physical</small><strong data-return-stat="physical">0</strong><em>Hardware returns</em></div></article>
        <article><span class="ams-transfer-kpi-icon is-digital"><span data-icon="cloud"></span></span><div><small>Digital</small><strong data-return-stat="digital">0</strong><em>License seats</em></div></article>
        <article><span class="ams-transfer-kpi-icon is-neutral"><span data-icon="history"></span></span><div><small>Total records</small><strong data-return-stat="total">0</strong><em>Requests and recoveries</em></div></article>
    </section>

    <section class="ams-transfer-register">
        <header class="ams-transfer-register-head">
            <div>
                <h2>Return register</h2>
                <p>Review pending returns and retain a complete custody-release history.</p>
            </div>
            <span class="ams-transfer-count" id="ams-return-result-count">0 records</span>
        </header>

        <div class="ams-transfer-register-tabs" role="tablist" aria-label="Return register views">
            <button type="button" class="is-active" data-return-tab="review" role="tab" aria-selected="true">
                <span data-icon="clipboard-check"></span>Admin review
                <span class="ams-transfer-tab-count" data-return-count="review">0</span>
            </button>
            <button type="button" data-return-tab="history" role="tab" aria-selected="false">
                <span data-icon="history"></span>History
                <span class="ams-transfer-tab-count" data-return-count="history">0</span>
            </button>
        </div>

        <div class="ams-transfer-toolbar">
            <label class="ams-transfer-search">
                <span data-icon="search"></span>
                <input type="search" id="ams-return-search" placeholder="Search request, asset, holder or requester">
            </label>
            <select id="ams-return-nature-filter" aria-label="Filter by asset type">
                <option value="">All asset types</option>
                <option value="physical">Physical</option>
                <option value="digital">Digital</option>
            </select>
            <select id="ams-return-status-filter" aria-label="Filter by status">
                <option value="">All statuses</option>
                <option value="submitted">Awaiting review</option>
                <option value="completed">Returned</option>
                <option value="rejected">Rejected</option>
                <option value="cancelled">Cancelled</option>
            </select>
            <button type="button" class="ams-btn ams-btn-secondary" id="ams-return-clear-filters">Clear</button>
        </div>

        <div class="ams-transfer-table-wrap" data-return-panel="review">
            <table class="ams-transfer-table">
                <thead>
                    <tr>
                        <th>Request</th>
                        <th>Asset</th>
                        <th>Holder</th>
                        <th>Requested by</th>
                        <th>Condition</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th class="ams-transfer-action-col">Action</th>
                    </tr>
                </thead>
                <tbody id="ams-return-review-rows">
                    <tr><td colspan="8" class="ams-transfer-empty"><span data-icon="loader-circle"></span><strong>Loading return queue</strong><small>Fetching pending return requests.</small></td></tr>
                </tbody>
            </table>
        </div>

        <div class="ams-transfer-table-wrap" data-return-panel="history" hidden>
            <table class="ams-transfer-table">
                <thead>
                    <tr>
                        <th>Record</th>
                        <th>Asset</th>
                        <th>Holder</th>
                        <th>Route</th>
                        <th>Status</th>
                        <th>Updated</th>
                        <th>Resolution</th>
                    </tr>
                </thead>
                <tbody id="ams-return-history-rows"></tbody>
            </table>
        </div>
    </section>
</div>

<dialog class="ams-transfer-dialog ams-transfer-review-dialog" id="ams-return-review-dialog">
    <form method="dialog">
        <header class="ams-transfer-dialog-head">
            <div class="ams-transfer-dialog-title">
                <span class="ams-transfer-dialog-icon"><span data-icon="clipboard-check"></span></span>
                <div>
                    <span class="ams-eyebrow">Admin review</span>
                    <h2 id="ams-return-review-title">Return request</h2>
                    <p id="ams-return-review-subtitle"></p>
                </div>
            </div>
            <button type="button" class="ams-icon-btn" data-return-close="review" aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-transfer-dialog-body">
            <div class="ams-transfer-review-status">
                <span class="ams-chip is-info" id="ams-return-review-status">Awaiting review</span>
            </div>
            <div class="ams-transfer-review-grid" id="ams-return-review-details"></div>
            <label class="ams-transfer-field">
                <span>Admin notes</span>
                <textarea id="ams-return-review-notes" rows="3" placeholder="Optional approval note or required rejection reason"></textarea>
            </label>
        </div>
        <footer class="ams-transfer-dialog-footer">
            <span id="ams-return-review-footer-note"><span data-icon="shield-check"></span>Approve first. Received unassigns only after staff submits.</span>
            <div>
                <button type="button" class="ams-btn ams-btn-secondary" data-return-close="review">Close</button>
                <button type="button" class="ams-btn ams-btn-danger" id="ams-return-admin-reject">Reject</button>
                <button type="button" class="ams-btn ams-btn-primary" id="ams-return-admin-approve" hidden><span data-icon="circle-check-big"></span>Approve</button>
                <button type="button" class="ams-btn ams-btn-primary" id="ams-return-admin-receive" hidden><span data-icon="package-check"></span>Received and unassign</button>
            </div>
        </footer>
    </form>
</dialog>

<dialog class="ams-transfer-dialog" id="ams-return-recovery-dialog">
    <form method="dialog" id="ams-return-recovery-form">
        <header class="ams-transfer-dialog-head">
            <div class="ams-transfer-dialog-title">
                <span class="ams-transfer-dialog-icon"><span data-icon="package-minus"></span></span>
                <div>
                    <span class="ams-eyebrow">Admin return notice</span>
                    <h2>Notify staff to return</h2>
                    <p>Create a return ticket for the current holder. They will see it under Return Request and can confirm hand-in.</p>
                </div>
            </div>
            <button type="button" class="ams-icon-btn" data-return-close="recovery" aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-transfer-dialog-body">
            <section class="ams-transfer-form-section">
                <header><span>1</span><div><h3>Find assigned asset</h3><p>Search by asset ID, name or holder.</p></div></header>
                <label class="ams-transfer-field">
                    <span>Search</span>
                    <div class="ams-transfer-employee-picker"><span data-icon="search"></span><input type="search" id="ams-return-recovery-search" placeholder="Asset ID, name or employee" autocomplete="off"></div>
                </label>
                <div class="ams-transfer-asset-options" id="ams-return-recovery-assets">
                    <div class="ams-transfer-inline-empty">Search to find assigned assets.</div>
                </div>
            </section>
            <section class="ams-transfer-form-section" id="ams-return-recovery-details" hidden>
                <header><span>2</span><div><h3>Notice details</h3><p>Explain why the holder must return this asset.</p></div></header>
                <label class="ams-transfer-field">
                    <span>Expected condition</span>
                    <select id="ams-return-recovery-condition">
                        <option value="good">Good</option>
                        <option value="fair">Fair</option>
                        <option value="damaged">Damaged</option>
                        <option value="not_applicable">N/A — digital</option>
                    </select>
                </label>
                <label class="ams-transfer-field">
                    <span>Reason for staff *</span>
                    <textarea id="ams-return-recovery-reason" rows="3" required placeholder="Tell the employee why this asset must be returned"></textarea>
                </label>
            </section>
        </div>
        <footer class="ams-transfer-dialog-footer">
            <span><span data-icon="bell"></span>The holder sees this notice immediately on Return Request.</span>
            <div>
                <button type="button" class="ams-btn ams-btn-secondary" data-return-close="recovery">Cancel</button>
                <button type="submit" class="ams-btn ams-btn-primary" id="ams-return-recovery-submit"><span data-icon="send"></span>Send notice to staff</button>
            </div>
        </footer>
    </form>
</dialog>
