<?php
require_once __DIR__ . '/_helpers.php';
ams_page_header(
    'Custody management',
    'Asset Transfers',
    'Review Team Lead-approved requests, fulfill asset requests by transfer, or move custody directly.',
    '<div class="ams-head-actions">'
        . '<button type="button" class="ams-btn ams-btn-secondary" id="ams-transfer-refresh"><span data-icon="refresh-cw"></span>Refresh</button>'
        . '<button type="button" class="ams-btn ams-btn-primary" id="ams-transfer-open-direct"><span data-icon="arrow-left-right"></span>New transfer</button>'
    . '</div>'
);
?>

<div class="ams-transfer-workspace" id="ams-transfer-root" data-transfer-mode="admin">
    <section class="ams-transfer-process" aria-label="Staff transfer approval flow">
        <div class="ams-transfer-process-copy">
            <span class="ams-transfer-process-icon"><span data-icon="route"></span></span>
            <div>
                <strong>Controlled custody workflow</strong>
                <small>Every staff request is checked by a Team Lead before it reaches this Admin queue.</small>
            </div>
        </div>
        <ol>
            <li><span>1</span><div><strong>Staff request</strong><small>Current holder proposes destination</small></div></li>
            <li><span>2</span><div><strong>Lead approval</strong><small>Department-level validation</small></div></li>
            <li class="is-current"><span>3</span><div><strong>Admin transfer</strong><small>Final review and custody update</small></div></li>
        </ol>
    </section>

    <section class="ams-transfer-kpis" aria-label="Transfer summary">
        <article><span class="ams-transfer-kpi-icon is-warning"><span data-icon="inbox"></span></span><div><small>Awaiting Admin</small><strong data-transfer-stat="awaiting_admin">0</strong><em>Lead-approved requests</em></div></article>
        <article><span class="ams-transfer-kpi-icon is-success"><span data-icon="circle-check-big"></span></span><div><small>Completed</small><strong data-transfer-stat="completed">0</strong><em>Custody updated</em></div></article>
        <article><span class="ams-transfer-kpi-icon is-physical"><span data-icon="laptop"></span></span><div><small>Physical</small><strong data-transfer-stat="physical">0</strong><em>Registered units</em></div></article>
        <article><span class="ams-transfer-kpi-icon is-digital"><span data-icon="cloud"></span></span><div><small>Digital</small><strong data-transfer-stat="digital">0</strong><em>License seats</em></div></article>
        <article><span class="ams-transfer-kpi-icon is-neutral"><span data-icon="history"></span></span><div><small>Total records</small><strong data-transfer-stat="total">0</strong><em>Requests and direct transfers</em></div></article>
    </section>

    <section class="ams-transfer-register">
        <header class="ams-transfer-register-head">
            <div>
                <h2>Transfer register</h2>
                <p>Review the active queue and retain a complete custody-change history.</p>
            </div>
            <span class="ams-transfer-count" id="ams-transfer-result-count">0 records</span>
        </header>

        <div class="ams-transfer-register-tabs" role="tablist" aria-label="Transfer register views">
            <button type="button" class="is-active" data-transfer-tab="review" role="tab" aria-selected="true">
                <span data-icon="clipboard-check"></span>Admin review
                <span class="ams-transfer-tab-count" data-transfer-count="review">0</span>
            </button>
            <button type="button" data-transfer-tab="history" role="tab" aria-selected="false">
                <span data-icon="history"></span>History
                <span class="ams-transfer-tab-count" data-transfer-count="history">0</span>
            </button>
        </div>

        <div class="ams-transfer-toolbar">
            <label class="ams-transfer-search">
                <span data-icon="search"></span>
                <input type="search" id="ams-transfer-search" placeholder="Search request, asset, holder or destination">
            </label>
            <select id="ams-transfer-nature-filter" aria-label="Filter by asset type">
                <option value="">All asset types</option>
                <option value="physical">Physical</option>
                <option value="digital">Digital</option>
            </select>
            <select id="ams-transfer-status-filter" aria-label="Filter by status">
                <option value="">All statuses</option>
                <option value="submitted">Awaiting Admin</option>
                <option value="completed">Completed</option>
                <option value="rejected">Rejected</option>
                <option value="cancelled">Cancelled</option>
            </select>
            <button type="button" class="ams-btn ams-btn-secondary" id="ams-transfer-clear-filters">Clear</button>
        </div>

        <div class="ams-transfer-table-wrap" data-transfer-panel="review">
            <table class="ams-transfer-table">
                <thead>
                    <tr>
                        <th>Request</th>
                        <th>Asset</th>
                        <th>Custody movement</th>
                        <th>Lead review</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th class="ams-transfer-action-col">Action</th>
                    </tr>
                </thead>
                <tbody id="ams-transfer-review-rows">
                    <tr><td colspan="7" class="ams-transfer-empty"><span data-icon="loader-circle"></span><strong>Loading transfer queue</strong><small>Fetching Team Lead-approved requests.</small></td></tr>
                </tbody>
            </table>
        </div>

        <div class="ams-transfer-table-wrap" data-transfer-panel="history" hidden>
            <table class="ams-transfer-table">
                <thead>
                    <tr>
                        <th>Record</th>
                        <th>Asset</th>
                        <th>Custody movement</th>
                        <th>Route</th>
                        <th>Status</th>
                        <th>Updated</th>
                        <th>Resolution</th>
                    </tr>
                </thead>
                <tbody id="ams-transfer-history-rows"></tbody>
            </table>
        </div>
    </section>
</div>

<dialog class="ams-transfer-dialog" id="ams-transfer-direct-dialog">
    <form method="dialog" id="ams-transfer-direct-form">
        <header class="ams-transfer-dialog-head">
            <div class="ams-transfer-dialog-title">
                <span class="ams-transfer-dialog-icon"><span data-icon="arrow-left-right"></span></span>
                <div><span class="ams-eyebrow">Admin transfer</span><h2>Transfer asset</h2><p>Choose how this custody change should run.</p></div>
            </div>
            <button type="button" class="ams-icon-btn" data-transfer-close="direct" aria-label="Close"><span data-icon="x"></span></button>
        </header>

        <div class="ams-transfer-dialog-body">
            <section class="ams-transfer-form-section">
                <header><span>1</span><div><h3>Transfer mode</h3><p>Pick the path that matches your situation.</p></div></header>
                <div class="ams-transfer-mode-grid" role="radiogroup" aria-label="Transfer mode">
                    <label class="ams-transfer-mode-card is-active">
                        <input type="radio" name="ams-transfer-mode" value="direct" checked>
                        <strong>Direct transfer</strong>
                        <small>Move custody with justification. Does not close an asset request.</small>
                    </label>
                    <label class="ams-transfer-mode-card">
                        <input type="radio" name="ams-transfer-mode" value="against_request">
                        <strong>Against asset request</strong>
                        <small>Move an asset to the requester and close their open asset request.</small>
                    </label>
                    <label class="ams-transfer-mode-card">
                        <input type="radio" name="ams-transfer-mode" value="for_transfer_request">
                        <strong>For transfer request</strong>
                        <small>Execute a staff → lead request waiting in the Admin queue.</small>
                    </label>
                </div>
            </section>

            <aside class="ams-transfer-guardrail" id="ams-transfer-mode-hint">
                <span data-icon="shield-check"></span>
                <div><strong>Direct transfer</strong><p>Moves custody with justification. Does not close an asset request.</p></div>
            </aside>

            <section class="ams-transfer-form-section" id="ams-transfer-request-pick-section" hidden>
                <header><span id="ams-transfer-request-step">2</span><div><h3>Open asset request</h3><p>Select the approved request this transfer will fulfill.</p></div></header>
                <div class="ams-transfer-asset-options" id="ams-transfer-open-request-options">
                    <div class="ams-transfer-inline-empty">Loading open asset requests…</div>
                </div>
                <div class="ams-transfer-selected-employee" id="ams-transfer-linked-request" hidden>
                    <span class="ams-transfer-avatar" id="ams-transfer-linked-avatar">R</span>
                    <div><strong id="ams-transfer-linked-title">Request</strong><small id="ams-transfer-linked-meta"></small></div>
                    <button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" id="ams-transfer-clear-request">Change</button>
                </div>
            </section>

            <section class="ams-transfer-form-section" id="ams-transfer-ticket-pick-section" hidden>
                <header><span id="ams-transfer-ticket-step">2</span><div><h3>Pending transfer request</h3><p>Select a Team Lead-approved transfer ticket to execute.</p></div></header>
                <div class="ams-transfer-asset-options" id="ams-transfer-ticket-options">
                    <div class="ams-transfer-inline-empty">Loading pending transfer requests…</div>
                </div>
            </section>

            <section class="ams-transfer-form-section" id="ams-transfer-asset-section">
                <header><span id="ams-transfer-asset-step">2</span><div><h3>Select assigned asset</h3><p>Includes API-linked, manually registered and digital assets.</p></div></header>
                <div class="ams-transfer-asset-toolbar">
                    <label class="ams-transfer-search"><span data-icon="search"></span><input type="search" id="ams-transfer-asset-search" placeholder="Search name, AMS ID, registration or holder"></label>
                    <select id="ams-transfer-asset-nature" aria-label="Asset type">
                        <option value="">All types</option>
                        <option value="physical">Physical</option>
                        <option value="digital">Digital</option>
                    </select>
                </div>
                <div class="ams-transfer-asset-options" id="ams-transfer-asset-options">
                    <div class="ams-transfer-inline-empty">Loading assigned assets…</div>
                </div>
            </section>

            <section class="ams-transfer-form-section" id="ams-transfer-holder-section" hidden>
                <header><span id="ams-transfer-holder-step">3</span><div><h3>Current assignment</h3><p>For a multi-seat digital license, select the seat being moved.</p></div></header>
                <label class="ams-transfer-field">
                    <span>Transfer from *</span>
                    <select id="ams-transfer-from-assignment" required>
                        <option value="">Select an asset first</option>
                    </select>
                </label>
            </section>

            <section class="ams-transfer-form-section" id="ams-transfer-destination-section" hidden>
                <header><span id="ams-transfer-destination-step">4</span><div><h3>Destination employee</h3><p id="ams-transfer-destination-help">Select an active employee in this company.</p></div></header>
                <label class="ams-transfer-field" id="ams-transfer-employee-picker-wrap">
                    <span>Search employee *</span>
                    <div class="ams-transfer-employee-picker">
                        <span data-icon="user-search"></span>
                        <input type="search" id="ams-transfer-employee-search" placeholder="Name, email or employee ID" autocomplete="off">
                    </div>
                    <input type="hidden" id="ams-transfer-to-user-id">
                    <div class="ams-transfer-employee-results" id="ams-transfer-employee-results" hidden></div>
                </label>
                <div class="ams-transfer-selected-employee" id="ams-transfer-selected-employee" hidden>
                    <span class="ams-transfer-avatar" id="ams-transfer-selected-avatar">E</span>
                    <div><strong id="ams-transfer-selected-name">Employee</strong><small id="ams-transfer-selected-meta"></small></div>
                    <button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" id="ams-transfer-change-employee">Change</button>
                </div>
            </section>

            <section class="ams-transfer-form-section" id="ams-transfer-justification-section" hidden>
                <header><span id="ams-transfer-justification-step">5</span><div><h3>Justification</h3><p>Explain why custody is changing.</p></div></header>
                <label class="ams-transfer-field">
                    <span>Transfer justification *</span>
                    <textarea id="ams-transfer-direct-reason" rows="3" minlength="10" required placeholder="Provide a clear business reason for this custody change"></textarea>
                    <small>Minimum 10 characters. This note becomes part of the audit history.</small>
                </label>
            </section>
        </div>

        <footer class="ams-transfer-dialog-footer">
            <span><span data-icon="info"></span>Custody updates immediately after confirmation.</span>
            <div>
                <button type="button" class="ams-btn ams-btn-secondary" data-transfer-close="direct">Cancel</button>
                <button type="submit" class="ams-btn ams-btn-primary" id="ams-transfer-direct-submit"><span data-icon="arrow-left-right"></span>Confirm transfer</button>
            </div>
        </footer>
    </form>
</dialog>

<dialog class="ams-transfer-dialog ams-transfer-review-dialog" id="ams-transfer-review-dialog">
    <form method="dialog" id="ams-transfer-review-form">
        <header class="ams-transfer-dialog-head">
            <div class="ams-transfer-dialog-title">
                <span class="ams-transfer-dialog-icon"><span data-icon="clipboard-check"></span></span>
                <div><span class="ams-eyebrow">Final Admin gate</span><h2 id="ams-transfer-review-title">Review transfer</h2><p id="ams-transfer-review-subtitle"></p></div>
            </div>
            <button type="button" class="ams-icon-btn" data-transfer-close="review" aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-transfer-dialog-body">
            <input type="hidden" id="ams-transfer-review-id">
            <div class="ams-transfer-review-flow">
                <div class="is-complete"><span data-icon="check"></span><strong>Staff request</strong><small>Submitted</small></div>
                <i></i>
                <div class="is-complete"><span data-icon="check"></span><strong>Lead review</strong><small>Approved</small></div>
                <i></i>
                <div class="is-current"><span>3</span><strong>Admin decision</strong><small>Transfer or reject</small></div>
            </div>
            <section class="ams-transfer-review-card">
                <header><h3>Transfer details</h3><span class="ams-chip warning" id="ams-transfer-review-status">Awaiting Admin</span></header>
                <div class="ams-transfer-review-grid" id="ams-transfer-review-details"></div>
            </section>
            <label class="ams-transfer-field">
                <span>Admin notes</span>
                <textarea id="ams-transfer-review-notes" rows="3" placeholder="Optional for approval; required when rejecting"></textarea>
            </label>
        </div>
        <footer class="ams-transfer-dialog-footer">
            <span><span data-icon="shield-check"></span>Approval executes the custody transfer immediately.</span>
            <div>
                <button type="button" class="ams-btn ams-btn-secondary" data-transfer-close="review">Cancel</button>
                <button type="button" class="ams-btn ams-btn-danger" id="ams-transfer-admin-reject">Reject</button>
                <button type="button" class="ams-btn ams-btn-primary" id="ams-transfer-admin-complete"><span data-icon="check"></span>Approve &amp; transfer</button>
            </div>
        </footer>
    </form>
</dialog>
