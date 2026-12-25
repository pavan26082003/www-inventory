<?php
require_once __DIR__ . '/_helpers.php';
$isTeamLead = strtolower((string) ($module_user['role'] ?? '')) === 'operator';
ams_page_header(
    'Asset services',
    'Transfer Request',
    $isTeamLead
        ? 'As Team Lead, request Admin to transfer assets assigned to you or your team members.'
        : 'Only your Team Lead can request asset transfers for the team. You can track requests that affect you here.',
    '<div class="ams-head-actions">'
        . '<button type="button" class="ams-btn ams-btn-secondary" id="ams-transfer-refresh"><span data-icon="refresh-cw"></span>Refresh</button>'
        . ($isTeamLead
            ? '<button type="button" class="ams-btn ams-btn-primary" id="ams-transfer-open-request"><span data-icon="plus"></span>New request</button>'
            : '')
        . '</div>'
);
?>

<div class="ams-transfer-workspace" id="ams-transfer-root" data-transfer-mode="staff" data-transfer-lead="<?= $isTeamLead ? '1' : '0' ?>">
    <section class="ams-transfer-process" aria-label="Transfer request approval flow">
        <div class="ams-transfer-process-copy">
            <span class="ams-transfer-process-icon"><span data-icon="route"></span></span>
            <div>
                <strong><?= $isTeamLead ? 'Team Lead → Admin transfer' : 'Team transfers only' ?></strong>
                <small><?= $isTeamLead
                    ? 'You request on behalf of yourself or your team. Admin completes the custody change.'
                    : 'Members cannot raise transfer requests. Ask your Team Lead to request a transfer.' ?></small>
            </div>
        </div>
        <ol>
            <?php if ($isTeamLead): ?>
            <li class="is-current"><span>1</span><div><strong>Team Lead request</strong><small>Own or team asset → destination</small></div></li>
            <li><span>2</span><div><strong>Admin</strong><small>Review and transfer custody</small></div></li>
            <?php else: ?>
            <li class="is-current"><span>1</span><div><strong>Team Lead</strong><small>Requests transfer for the team</small></div></li>
            <li><span>2</span><div><strong>Admin</strong><small>Approves and moves custody</small></div></li>
            <?php endif; ?>
        </ol>
    </section>

    <?php if (!$isTeamLead): ?>
    <aside class="ams-transfer-guardrail" style="margin:0 0 1rem">
        <span data-icon="shield-check"></span>
        <div><strong>Members cannot request transfers</strong><p>Only your Team Lead can ask Admin to transfer assets assigned to you or other team members.</p></div>
    </aside>
    <?php endif; ?>

    <section class="ams-transfer-kpis ams-transfer-kpis-staff" aria-label="My transfer summary">
        <article><span class="ams-transfer-kpi-icon is-info"><span data-icon="shield-check"></span></span><div><small>Awaiting Admin</small><strong data-transfer-stat="awaiting_admin">0</strong><em>Sent for Admin review</em></div></article>
        <article><span class="ams-transfer-kpi-icon is-success"><span data-icon="circle-check-big"></span></span><div><small>Completed</small><strong data-transfer-stat="completed">0</strong><em>Custody transferred</em></div></article>
        <article><span class="ams-transfer-kpi-icon is-danger"><span data-icon="x-circle"></span></span><div><small>Rejected</small><strong data-transfer-stat="rejected">0</strong><em>Not approved</em></div></article>
        <article><span class="ams-transfer-kpi-icon is-neutral"><span data-icon="files"></span></span><div><small><?= $isTeamLead ? 'My requests' : 'Related transfers' ?></small><strong data-transfer-stat="total">0</strong><em><?= $isTeamLead ? 'Complete history' : 'Lead or Admin activity on your assets' ?></em></div></article>
    </section>

    <section class="ams-transfer-register">
        <header class="ams-transfer-register-head">
            <div><h2><?= $isTeamLead ? 'My transfer requests' : 'Transfer activity' ?></h2><p><?= $isTeamLead ? 'Track Admin decisions for requests you raised for yourself or your team.' : 'Transfers your Team Lead or Admin raised for assets you hold, or that are coming to you — including completed, pending, and rejected.' ?></p></div>
            <span class="ams-transfer-count" id="ams-transfer-result-count">0 requests</span>
        </header>
        <div class="ams-transfer-toolbar ams-transfer-toolbar-staff">
            <label class="ams-transfer-search"><span data-icon="search"></span><input type="search" id="ams-transfer-search" placeholder="Search request, asset or destination"></label>
            <select id="ams-transfer-status-filter" aria-label="Filter by status">
                <option value="">All statuses</option>
                <option value="submitted">Awaiting Admin</option>
                <option value="completed">Completed</option>
                <option value="rejected">Rejected</option>
                <option value="cancelled">Cancelled</option>
            </select>
            <button type="button" class="ams-btn ams-btn-secondary" id="ams-transfer-clear-filters">Clear</button>
        </div>
        <div class="ams-transfer-table-wrap">
            <table class="ams-transfer-table">
                <thead><tr><th>Request</th><th>Asset</th><th><?= $isTeamLead ? 'Destination' : 'Movement' ?></th><th>Workflow stage</th><th>Status</th><th>Updated</th><th class="ams-transfer-action-col">Action</th></tr></thead>
                <tbody id="ams-transfer-my-rows"></tbody>
            </table>
        </div>
    </section>
</div>

<dialog class="ams-transfer-dialog" id="ams-transfer-request-dialog">
    <form method="dialog" id="ams-transfer-request-form">
        <header class="ams-transfer-dialog-head">
            <div class="ams-transfer-dialog-title">
                <span class="ams-transfer-dialog-icon"><span data-icon="send"></span></span>
                <div><span class="ams-eyebrow">Team Lead request</span><h2>Request asset transfer</h2><p>Choose an asset assigned to you or a team member, then the destination employee.</p></div>
            </div>
            <button type="button" class="ams-icon-btn" data-transfer-close="request" aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-transfer-dialog-body">
            <section class="ams-transfer-form-section">
                <header><span>1</span><div><h3>Assigned assets</h3><p>Your assets and team assets are listed separately.</p></div></header>
                <div class="ams-transfer-type-switch" id="ams-transfer-request-nature" role="radiogroup" aria-label="Asset type">
                    <button type="button" class="is-active" data-request-nature=""><span data-icon="layers-3"></span>All</button>
                    <button type="button" data-request-nature="physical"><span data-icon="laptop"></span>Physical</button>
                    <button type="button" data-request-nature="digital"><span data-icon="cloud"></span>Digital</button>
                </div>
                <div class="ams-transfer-asset-options" id="ams-transfer-request-assets">
                    <div class="ams-transfer-inline-empty">Loading team assigned assets…</div>
                </div>
            </section>
            <section class="ams-transfer-form-section" id="ams-transfer-request-destination" hidden>
                <header><span>2</span><div><h3>Destination employee</h3><p>Search and select the proposed new holder.</p></div></header>
                <label class="ams-transfer-field">
                    <span>Search employee *</span>
                    <div class="ams-transfer-employee-picker"><span data-icon="user-search"></span><input type="search" id="ams-transfer-request-employee-search" placeholder="Name, email or employee ID" autocomplete="off"></div>
                    <input type="hidden" id="ams-transfer-request-to-user-id">
                    <div class="ams-transfer-employee-results" id="ams-transfer-request-employee-results" hidden></div>
                </label>
                <div class="ams-transfer-selected-employee" id="ams-transfer-request-selected-employee" hidden>
                    <span class="ams-transfer-avatar" id="ams-transfer-request-selected-avatar">E</span>
                    <div><strong id="ams-transfer-request-selected-name">Employee</strong><small id="ams-transfer-request-selected-meta"></small></div>
                    <button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" id="ams-transfer-request-change-employee">Change</button>
                </div>
            </section>
            <section class="ams-transfer-form-section" id="ams-transfer-request-reason-section" hidden>
                <header><span>3</span><div><h3>Business reason</h3><p>Give Admin enough context to approve the custody change.</p></div></header>
                <label class="ams-transfer-field">
                    <span>Reason for transfer *</span>
                    <textarea id="ams-transfer-request-reason" rows="3" required placeholder="Explain why this asset should move to the selected employee"></textarea>
                </label>
            </section>
        </div>
        <footer class="ams-transfer-dialog-footer">
            <span><span data-icon="info"></span>No custody change happens until Admin approval.</span>
            <div><button type="button" class="ams-btn ams-btn-secondary" data-transfer-close="request">Cancel</button><button type="submit" class="ams-btn ams-btn-primary" id="ams-transfer-request-submit"><span data-icon="send"></span>Send to Admin</button></div>
        </footer>
    </form>
</dialog>

<dialog class="ams-transfer-dialog ams-transfer-review-dialog" id="ams-transfer-lead-dialog">
    <form method="dialog">
        <header class="ams-transfer-dialog-head">
            <div class="ams-transfer-dialog-title"><span class="ams-transfer-dialog-icon"><span data-icon="user-check"></span></span><div><span class="ams-eyebrow">Team Lead gate</span><h2 id="ams-transfer-lead-title">Review request</h2><p id="ams-transfer-lead-subtitle"></p></div></div>
            <button type="button" class="ams-icon-btn" data-transfer-close="lead" aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-transfer-dialog-body">
            <input type="hidden" id="ams-transfer-lead-id">
            <section class="ams-transfer-review-card">
                <header><h3>Request details</h3><span class="ams-chip warning">Awaiting Team Lead</span></header>
                <div class="ams-transfer-review-grid" id="ams-transfer-lead-details"></div>
            </section>
            <label class="ams-transfer-field"><span>Review notes</span><textarea id="ams-transfer-lead-notes" rows="3" placeholder="Optional when approving; required when rejecting"></textarea></label>
        </div>
        <footer class="ams-transfer-dialog-footer">
            <span><span data-icon="shield-check"></span>Approval forwards the request to Admin; it does not move custody.</span>
            <div><button type="button" class="ams-btn ams-btn-secondary" data-transfer-close="lead">Cancel</button><button type="button" class="ams-btn ams-btn-danger" id="ams-transfer-lead-reject">Reject</button><button type="button" class="ams-btn ams-btn-primary" id="ams-transfer-lead-approve"><span data-icon="send"></span>Approve &amp; send to Admin</button></div>
        </footer>
    </form>
</dialog>

<dialog class="ams-transfer-dialog ams-transfer-review-dialog" id="ams-transfer-detail-dialog">
    <form method="dialog">
        <header class="ams-transfer-dialog-head">
            <div class="ams-transfer-dialog-title"><span class="ams-transfer-dialog-icon"><span data-icon="file-text"></span></span><div><span class="ams-eyebrow">Transfer record</span><h2 id="ams-transfer-detail-title">Request details</h2><p id="ams-transfer-detail-subtitle"></p></div></div>
            <button type="button" class="ams-icon-btn" data-transfer-close="detail" aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-transfer-dialog-body"><div class="ams-transfer-status-track" id="ams-transfer-status-track"></div><section class="ams-transfer-review-card"><div class="ams-transfer-review-grid" id="ams-transfer-detail-grid"></div></section></div>
        <footer class="ams-transfer-dialog-footer"><span></span><div><button type="button" class="ams-btn ams-btn-secondary" data-transfer-close="detail">Close</button><button type="button" class="ams-btn ams-btn-danger" id="ams-transfer-cancel-request" hidden>Cancel request</button></div></footer>
    </form>
</dialog>
