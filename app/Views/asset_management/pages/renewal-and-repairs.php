<?php
/**
 * Requested repairs and digital renewals only.
 * Automatic physical maintenance lives on Maintenance. Digital has no maintenance.
 */
require_once __DIR__ . '/_helpers.php';
$isStaffRole = !empty($is_staff);
$hasFinance = !empty($has_finance);
$finLabels = \App\Models\AssetManagement\AmsModuleCapabilities::labels($hasFinance);
$pageTitle = 'Repairs & Renewals';
$pageDesc = $isStaffRole
    ? 'Request physical repairs or digital renewals for assets assigned to you (Team Leads may act for their team). Acknowledge returned repairs and confirm renewed access.'
    : 'Review requested physical repairs and due digital renewals. Assets appear from their reminder date. Auto-renew digital assets are not listed.';
$headActions = '<div class="ams-head-actions" id="ams-rr-actions">'
    . '<button type="button" class="ams-btn ams-btn-primary" id="ams-ops-open" data-rr-show="physical">'
    . '<span data-icon="wrench"></span>New repair</button>'
    . '<button type="button" class="ams-btn ams-btn-primary" id="ams-rr-renew-open" data-rr-show="digital" hidden>'
    . '<span data-icon="refresh-cw"></span>Request renewal / upgrade</button>';
if (!$isStaffRole) {
    $headActions .= '<button type="button" class="ams-btn ams-btn-secondary" id="ams-rnw-refresh" data-rr-show="digital" hidden>'
        . '<span data-icon="refresh-cw"></span>Refresh</button>';
}
$headActions .= '</div>';
?>
<div class="ams-page ams-rr-workspace" id="ams-rr-root" data-ams-role="<?= $isStaffRole ? 'staff' : 'admin' ?>">
    <?php ams_page_header(
        'Asset services',
        $pageTitle,
        $pageDesc,
        $headActions
    ); ?>

    <nav class="ams-subnav ams-rr-tabs" id="ams-rr-tabs" aria-label="Repairs and renewals sections">
        <button type="button" class="is-active" data-rr-tab="physical"><span data-icon="wrench"></span> Physical Repairs</button>
        <button type="button" data-rr-tab="digital"><span data-icon="refresh-cw"></span> Digital Renewals</button>
        <button type="button" data-rr-tab="ack"><span data-icon="circle-check-big"></span> Awaiting Acknowledgment</button>
        <button type="button" data-rr-tab="history"><span data-icon="history"></span> History</button>
    </nav>

    <div data-rr-panel="physical">
        <?php
        $skipPageHeader = true;
        $opsType = 'maintenance';
        $opsRepairOnly = true;
        require __DIR__ . '/_ops-page-shell.php';
        ?>
    </div>

    <div data-rr-panel="digital" hidden>
        <div id="ams-lifecycle-root" data-ams-lifecycle="renewals" data-ams-role="<?= $isStaffRole ? 'staff' : 'admin' ?>">
            <div class="ams-kpi-row" id="ams-rnw-kpis">
                <?php if ($isStaffRole): ?>
                <div class="ams-kpi"><span class="ams-kpi-label">Expiring (30d)</span><strong data-rnw-kpi="due_30">—</strong></div>
                <div class="ams-kpi"><span class="ams-kpi-label">Expired</span><strong data-rnw-kpi="expired">—</strong></div>
                <div class="ams-kpi"><span class="ams-kpi-label">Renewed</span><strong data-rnw-kpi="renewed">—</strong></div>
                <div class="ams-kpi"><span class="ams-kpi-label">Not approved</span><strong data-rnw-kpi="rejected">—</strong></div>
                <?php else: ?>
                <div class="ams-kpi"><span class="ams-kpi-label">Active renewals</span><strong data-rnw-kpi="active">—</strong></div>
                <div class="ams-kpi"><span class="ams-kpi-label">Due in 30 days</span><strong data-rnw-kpi="due_30">—</strong></div>
                <?php if ($hasFinance): ?>
                <div class="ams-kpi"><span class="ams-kpi-label"><?= ams_safe($finLabels['pending_kpi']) ?></span><strong data-rnw-kpi="finance_pending">—</strong></div>
                <?php endif; ?>
                <div class="ams-kpi"><span class="ams-kpi-label">Completed (History)</span><strong data-rnw-kpi="completed">—</strong></div>
                <div class="ams-kpi"><span class="ams-kpi-label">Rejected / Cancelled</span><strong data-rnw-kpi="rejected">—</strong></div>
                <?php endif; ?>
            </div>
            <nav class="ams-subnav" id="ams-rnw-tabs" aria-label="Renewal queues">
                <?php if ($isStaffRole): ?>
                <button type="button" class="is-active" data-rnw-tab="mine">My renewals</button>
                <?php else: ?>
                <button type="button" class="is-active" data-rnw-tab="upcoming">Renewal requests</button>
                <button type="button" data-rnw-tab="awaiting_ack">Access verification</button>
                <?php endif; ?>
            </nav>
            <div class="ams-filter-bar" id="ams-rnw-filters">
                <input type="search" id="ams-rnw-search" placeholder="Search request, asset, account or employee…">
                <select id="ams-rnw-status" aria-label="Current status">
                    <option value="">All active statuses</option>
                    <option value="pending_lead">Pending Lead Review</option>
                    <option value="pending_admin_review">Pending Admin Review</option>
                    <option value="approved">Approved</option>
                    <option value="renewal_in_progress">Renewal In Progress</option>
                    <option value="awaiting_access_confirm">Access Verification Pending</option>
                    <option value="payment_recorded"><?= ams_safe($finLabels['handoff_pending']) ?></option>
                    <option value="upcoming">Upcoming</option>
                    <option value="due">Due</option>
                    <option value="overdue">Overdue</option>
                </select>
                <select id="ams-rnw-due" aria-label="Due period">
                    <option value="">Any due period</option>
                    <option value="upcoming">Upcoming</option>
                    <option value="due">Due</option>
                    <option value="overdue">Overdue</option>
                </select>
                <input type="date" id="ams-rnw-date-from" aria-label="From date">
                <input type="date" id="ams-rnw-date-to" aria-label="To date">
                <button type="button" class="ams-btn ams-btn-secondary" id="ams-rnw-reset">Reset Filters</button>
                <button type="button" class="ams-btn ams-btn-secondary" id="ams-rnw-apply">Apply</button>
            </div>
            <p class="ams-muted ams-rr-digital-note">Digital renewal has no vendor selection, RFQ, quotation, PO, invoice, GRN, PRN, or serviceman details. Bills/receipts attach to the Finance Request only.</p>
            <div class="ams-table-wrap">
                <table class="ams-table">
                    <thead>
                        <tr>
                            <th>Asset</th>
                            <th>Nature / type</th>
                            <th>Plan</th>
                            <th>Expiry</th>
                            <th>Days</th>
                            <?php if (!$isStaffRole): ?>
                            <th>Est. amount</th>
                            <th>Finance</th>
                            <?php endif; ?>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="ams-rnw-rows">
                        <tr><td colspan="<?= $isStaffRole ? '7' : '9' ?>" class="ams-empty">Loading renewals…</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div data-rr-panel="ack" hidden>
        <div class="ams-filter-bar">
            <input type="search" id="ams-rr-ack-search" placeholder="Search ticket or asset…">
            <button type="button" class="ams-btn ams-btn-secondary" id="ams-rr-ack-refresh"><span data-icon="refresh-cw"></span>Refresh</button>
        </div>
        <div class="ams-table-wrap">
            <table class="ams-table">
                <thead>
                    <tr>
                        <th>Case</th>
                        <th>Asset</th>
                        <th>Assignee</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Updated</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="ams-rr-ack-rows">
                    <tr><td colspan="7" class="ams-empty">Loading…</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div data-rr-panel="history" hidden>
        <div class="ams-filter-bar" id="ams-rr-hist-filters">
            <input type="search" id="ams-rr-hist-search" placeholder="Search reference, asset, employee…">
            <select id="ams-rr-hist-workflow" aria-label="Workflow type">
                <option value="all">All workflows</option>
                <option value="repair">Physical Repair</option>
                <option value="renewal">Digital Renewal</option>
            </select>
            <select id="ams-rr-hist-outcome" aria-label="Final outcome">
                <option value="">All outcomes</option>
                <option value="completed">Completed</option>
                <option value="rejected">Rejected</option>
                <option value="cancelled">Cancelled</option>
                <option value="beyond_repair">Beyond Repair</option>
                <option value="do_not_renew">Discontinued / Skipped</option>
            </select>
            <input type="date" id="ams-rr-hist-date-from" aria-label="From date">
            <input type="date" id="ams-rr-hist-date-to" aria-label="To date">
            <button type="button" class="ams-btn ams-btn-secondary" id="ams-rr-hist-reset">Reset Filters</button>
            <button type="button" class="ams-btn ams-btn-secondary" id="ams-rr-hist-refresh"><span data-icon="refresh-cw"></span>Refresh</button>
        </div>
        <div class="ams-table-wrap">
            <table class="ams-table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Workflow</th>
                        <th>Asset</th>
                        <th>Employee / Requestor</th>
                        <th>Service / Plan</th>
                        <th>Outcome</th>
                        <th>Closed</th>
                        <th>Finance</th>
                        <th>Amount</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="ams-rr-hist-rows">
                    <tr><td colspan="10" class="ams-empty">Loading…</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/_wf-drawer.php'; ?>

<dialog class="ams-dialog ams-review-dialog" id="ams-rr-renew-dialog">
    <form method="dialog" id="ams-rr-renew-form">
        <header class="ams-review-dialog-header">
            <div>
                <span class="ams-eyebrow">Digital renewal / upgrade</span>
                <h2>Request renewal or upgrade</h2>
                <p>Renewal is for manual plans only. Auto-renew assets appear in the list — choose Upgrade to request a plan change.</p>
            </div>
            <button type="button" class="ams-icon-btn" data-ams-rr-renew-close aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-review-dialog-body">
            <div class="ams-form-grid">
                <label class="full"><span>Digital asset *</span>
                    <select id="ams-rr-renew-asset" required>
                        <option value="">Select asset…</option>
                    </select>
                    <small id="ams-rr-renew-auto-hint" class="ams-muted">Auto-renew assets show for Upgrade; they are not selectable for Renewal.</small>
                </label>
                <label><span>Request type *</span>
                    <select id="ams-rr-renew-kind" required>
                        <option value="renewal">Renewal (same / extend plan)</option>
                        <option value="upgrade">Upgrade / change plan</option>
                    </select>
                </label>
                <label><span>Estimated amount</span><input type="number" step="0.01" id="ams-rr-renew-amount" placeholder="0.00"></label>
                <label><span>Preferred duration</span><input type="text" id="ams-rr-renew-duration" placeholder="e.g. 12 months"></label>
                <label class="full"><span>Reason *</span><textarea id="ams-rr-renew-reason" rows="3" required placeholder="Why should this plan be renewed or upgraded?"></textarea></label>
            </div>
        </div>
        <footer class="ams-review-dialog-actions">
            <button type="button" class="ams-btn ams-btn-secondary" data-ams-rr-renew-close>Cancel</button>
            <button type="submit" class="ams-btn ams-btn-primary" id="ams-rr-renew-submit">Submit request</button>
        </footer>
    </form>
</dialog>
